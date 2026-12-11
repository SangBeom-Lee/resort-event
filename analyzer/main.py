"""캡처 이미지에서 출석 여부, 예약 날짜, 수업장소를 OCR로 분석하는 FastAPI 서비스."""

import json
import os
import re
from io import BytesIO
from pathlib import Path

import numpy as np
import pytesseract
from fastapi import FastAPI, File, HTTPException, UploadFile
from PIL import Image, ImageEnhance, ImageOps
from pytesseract import Output
from rapidfuzz import fuzz

app = FastAPI(title="Resort Bingo Analyzer", version="1.3.0")

PROGRAMS_PATH = Path(os.getenv("PROGRAMS_FILE", "programs.json"))

DATE_PATTERN = re.compile(
    r"(20\d{2})\s*[\.\-/년]\s*(\d{1,2})\s*[\.\-/월]\s*(\d{1,2})"
)

ATTENDANCE_PATTERN = re.compile(r"[출충][\s\.·]*[석쇅]")

_easyocr_reader = None


def load_programs() -> list[dict]:
    """
    프로그램 slug와 장소 키워드 매칭 정보를 JSON 파일에서 읽습니다.

    Returns:
        list[dict]: 프로그램 매칭 정보 목록
    """
    if not PROGRAMS_PATH.exists():
        return []
    with PROGRAMS_PATH.open(encoding="utf-8") as f:
        return json.load(f)


def normalize_text(text: str) -> str:
    """
    OCR 비교를 쉽게 하려고 공백을 제거하고 소문자로 정규화합니다.

    Args:
        text: OCR 원문 또는 비교할 텍스트

    Returns:
        str: 정규화된 텍스트
    """
    return re.sub(r"\s+", "", text.lower())


def get_easyocr_reader():
    """
    필요할 때 한 번만 EasyOCR reader를 생성해 재사용합니다.

    Returns:
        easyocr.Reader: 한국어 OCR reader
    """
    global _easyocr_reader
    if _easyocr_reader is None:
        import easyocr

        # ARM64 환경에서 양자화 RNN 연산의 Illegal instruction 오류를 방지합니다.
        _easyocr_reader = easyocr.Reader(
            ["ko"], gpu=False, verbose=False, quantize=False
        )

    return _easyocr_reader


def preprocess_image(image: Image.Image) -> Image.Image:
    """
    Tesseract가 읽기 쉽도록 이미지 크기, 흑백, 대비, 선명도를 보정합니다.

    Args:
        image: 업로드된 원본 이미지

    Returns:
        Image.Image: OCR에 사용할 전처리 이미지
    """
    if image.mode not in ("RGB", "L"):
        image = image.convert("RGB")

    width, height = image.size
    if width < 1400:
        scale = 1400 / width
        image = image.resize(
            (int(width * scale), int(height * scale)),
            Image.Resampling.LANCZOS,
        )

    gray = ImageOps.grayscale(image)
    gray = ImageEnhance.Contrast(gray).enhance(1.6)
    gray = ImageEnhance.Sharpness(gray).enhance(1.4)

    return gray


def extract_text_tesseract(image: Image.Image) -> str:
    """
    여러 PSM 모드로 Tesseract OCR을 실행해 텍스트 후보를 모읍니다.

    Args:
        image: 업로드된 원본 이미지

    Returns:
        str: Tesseract가 추출한 텍스트
    """
    processed = preprocess_image(image)
    chunks: list[str] = []

    for psm in (6, 11, 3):
        text = pytesseract.image_to_string(
            processed,
            lang="kor+eng",
            config=f"--psm {psm}",
        )
        if text.strip():
            chunks.append(text.strip())

    return "\n".join(chunks).strip()


def extract_text_tesseract_data(image: Image.Image) -> str:
    """
    단어 단위 OCR로 작은 글씨(출석 배지)를 보완합니다.

    Args:
        image: 업로드된 원본 이미지

    Returns:
        str: 신뢰도 기준을 통과한 단어 텍스트
    """
    big = image.convert("RGB")
    width, height = big.size
    if width < 1600:
        scale = 1600 / width
        big = big.resize(
            (int(width * scale), int(height * scale)),
            Image.Resampling.LANCZOS,
        )

    data = pytesseract.image_to_data(
        big,
        lang="kor+eng",
        output_type=Output.DICT,
        config="--psm 11",
    )

    words: list[str] = []
    for index, word in enumerate(data["text"]):
        if not word or not word.strip():
            continue
        if int(data["conf"][index]) < 25:
            continue
        words.append(word.strip())

    return " ".join(words)


def extract_text_easyocr(image: Image.Image) -> str:
    """
    Tesseract가 놓치는 배지 글자를 EasyOCR로 보완합니다.

    Args:
        image: 업로드된 원본 이미지

    Returns:
        str: EasyOCR이 추출한 텍스트
    """
    reader = get_easyocr_reader()
    results = reader.readtext(np.array(image.convert("RGB")))

    return " ".join(text for _, text, confidence in results if confidence >= 0.45)


def extract_text(image_bytes: bytes) -> str:
    """
    이미지 바이트에서 OCR 텍스트를 추출하고 필요하면 EasyOCR로 보완합니다.

    Args:
        image_bytes: 업로드 이미지의 바이트 데이터

    Returns:
        str: 분석에 사용할 전체 OCR 텍스트
    """
    image = Image.open(BytesIO(image_bytes))
    tesseract_text = extract_text_tesseract(image)
    word_text = extract_text_tesseract_data(image)

    parts = [tesseract_text, word_text]
    combined = "\n".join(part for part in parts if part)

    if not has_attendance_mark(combined):
        try:
            easy_text = extract_text_easyocr(image)
            if easy_text:
                combined = f"{combined}\n{easy_text}"
        except Exception:
            pass

    return combined.strip()


def has_attendance_mark(text: str) -> bool:
    """
    OCR 텍스트 안에 출석 배지로 볼 수 있는 표현이 있는지 확인합니다.

    Args:
        text: OCR로 추출한 전체 텍스트

    Returns:
        bool: 출석 표현을 찾으면 true
    """
    compact = normalize_text(text)

    if "출석" in compact or "충석" in compact:
        return True

    if ATTENDANCE_PATTERN.search(compact):
        return True

    for line in text.splitlines():
        line = line.strip()
        if not line:
            continue
        if fuzz.partial_ratio("출석", line) >= 75:
            return True
        if "충석" in line:
            return True

    return False


def extract_session_date(text: str) -> str | None:
    """
    OCR 텍스트에서 예약 날짜를 YYYY-MM-DD 형식으로 추출합니다.

    Args:
        text: OCR로 추출한 전체 텍스트

    Returns:
        str | None: 찾은 예약 날짜 또는 None
    """
    for line in text.splitlines():
        if "예약날짜" in line or "날짜" in line:
            match = DATE_PATTERN.search(line)
            if match:
                y, m, d = match.groups()
                return f"{y}-{int(m):02d}-{int(d):02d}"

    match = DATE_PATTERN.search(text)
    if match:
        y, m, d = match.groups()
        return f"{y}-{int(m):02d}-{int(d):02d}"

    return None


def extract_room_text(lines: list[str]) -> str:
    """
    OCR 라인 목록에서 수업장소로 보이는 텍스트를 찾습니다.

    Args:
        lines: OCR 원문을 줄 단위로 나눈 목록

    Returns:
        str: 수업장소 후보 텍스트
    """
    for index, line in enumerate(lines):
        if "수업장소" in line:
            same_line = re.sub(r".*수업장소\s*", "", line).strip()
            if same_line and len(same_line) >= 2:
                return same_line
            if index + 1 < len(lines):
                return lines[index + 1].strip()

    room_markers = ("룸", "롬", "리포머", "바렐", "체어", "요가", "필라테스")
    for line in lines:
        if any(marker in line for marker in room_markers):
            if "예약" not in line and "이용권" not in line:
                return line.strip()

    return ""


def match_program_from_room(room_text: str, programs: list[dict]) -> dict | None:
    """
    수업장소 텍스트를 프로그램별 장소 키워드와 fuzzy matching합니다.

    Args:
        room_text: OCR에서 추출한 수업장소 텍스트
        programs: 프로그램 slug와 장소 키워드 목록

    Returns:
        dict | None: 가장 잘 맞는 프로그램 정보 또는 None
    """
    if not room_text:
        return None

    compact_room = normalize_text(room_text)
    best: dict | None = None
    best_score = 0

    for program in programs:
        for keyword in program.get("room_keywords", []):
            compact_key = normalize_text(keyword)
            if len(compact_key) < 2:
                continue

            if compact_key in compact_room:
                score = 100
            else:
                score = fuzz.partial_ratio(compact_key, compact_room)

            if score > best_score:
                best_score = score
                best = {
                    "program_slug": program["slug"],
                    "program_name": program["name"],
                    "confidence": round(score / 100, 2),
                    "matched_text": room_text.strip(),
                    "matched_keyword": keyword,
                }

    if best and best_score >= 70:
        return best

    return None


def analyze_schedule(text: str, programs: list[dict]) -> dict:
    """
    OCR 원문을 출석 인증 결과와 프로그램 매칭 결과로 변환합니다.

    Args:
        text: OCR로 추출한 전체 텍스트
        programs: 프로그램 slug와 장소 키워드 목록

    Returns:
        dict: Laravel에 반환할 분석 결과
    """
    lines = [line.strip() for line in text.splitlines() if line.strip()]

    if not has_attendance_mark(text):
        return {
            "verified": False,
            "reason": "'출석' 글자를 찾지 못했습니다. 출석 배지가 보이는 스케줄 상세 화면을 다시 캡처해 주세요.",
            "session_date": extract_session_date(text),
            "room_text": extract_room_text(lines),
            "matched_programs": [],
            "program_count": 0,
        }

    session_date = extract_session_date(text)
    if not session_date:
        return {
            "verified": False,
            "reason": "예약 날짜를 찾지 못했습니다. 날짜가 보이게 다시 캡처해 주세요.",
            "session_date": None,
            "room_text": extract_room_text(lines),
            "matched_programs": [],
            "program_count": 0,
        }

    room_text = extract_room_text(lines)
    program = match_program_from_room(room_text, programs)

    if not program:
        return {
            "verified": False,
            "reason": f"수업장소를 인식하지 못했습니다. (OCR: {room_text or '없음'})",
            "session_date": session_date,
            "room_text": room_text,
            "matched_programs": [],
            "program_count": 0,
        }

    program["session_date"] = session_date

    return {
        "verified": True,
        "reason": None,
        "session_date": session_date,
        "room_text": room_text,
        "matched_programs": [program],
        "program_count": 1,
    }


@app.get("/health")
def health():
    """
    컨테이너와 분석 API가 살아 있는지 확인하는 상태 체크입니다.

    Returns:
        dict: API 상태 정보
    """
    return {"status": "ok"}


@app.post("/analyze")
async def analyze(file: UploadFile = File(...)):
    """
    업로드 이미지를 분석하고 Laravel이 저장할 수 있는 JSON 결과를 반환합니다.

    Args:
        file: 사용자가 업로드한 캡처 이미지

    Returns:
        dict: OCR 원문, 인증 여부, 날짜, 장소, 매칭 프로그램 정보
    """
    if not file.content_type or not file.content_type.startswith("image/"):
        raise HTTPException(status_code=400, detail="이미지 파일만 업로드할 수 있습니다.")

    image_bytes = await file.read()
    if len(image_bytes) > 10 * 1024 * 1024:
        raise HTTPException(status_code=400, detail="파일 크기는 10MB 이하여야 합니다.")

    programs = load_programs()
    raw_text = extract_text(image_bytes)
    result = analyze_schedule(raw_text, programs)

    return {
        "raw_text": raw_text,
        "verified": result["verified"],
        "reason": result["reason"],
        "session_date": result["session_date"],
        "room_text": result["room_text"],
        "matched_programs": result["matched_programs"],
        "program_count": result["program_count"],
    }
