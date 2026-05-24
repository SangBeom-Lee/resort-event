import json
import os
from io import BytesIO
from pathlib import Path

import pytesseract
from fastapi import FastAPI, File, HTTPException, UploadFile
from PIL import Image
from rapidfuzz import fuzz, process

app = FastAPI(title="Resort Bingo Analyzer", version="1.0.0")

PROGRAMS_PATH = Path(os.getenv("PROGRAMS_FILE", "programs.json"))


def load_programs() -> list[dict]:
    if not PROGRAMS_PATH.exists():
        return []
    with PROGRAMS_PATH.open(encoding="utf-8") as f:
        return json.load(f)


def extract_text(image_bytes: bytes) -> str:
    image = Image.open(BytesIO(image_bytes))
    if image.mode not in ("RGB", "L"):
        image = image.convert("RGB")
    kor = pytesseract.image_to_string(image, lang="kor+eng")
    return kor.strip()


def match_programs(text: str, programs: list[dict], threshold: int = 55) -> list[dict]:
    if not text:
        return []

    lines = [line.strip() for line in text.splitlines() if line.strip()]
    blob = " ".join(lines)
    matches: list[dict] = []
    seen_ids: set[int] = set()

    for program in programs:
        candidates = [program["name"], *program.get("keywords", [])]
        best_score = 0
        best_label = program["name"]

        for candidate in candidates:
            score = max(
                fuzz.partial_ratio(candidate.lower(), blob.lower()),
                fuzz.token_set_ratio(candidate.lower(), blob.lower()),
            )
            if lines:
                line_score, _ = process.extractOne(
                    candidate,
                    lines,
                    scorer=fuzz.token_set_ratio,
                ) or (0, None)
                score = max(score, line_score)

            if score > best_score:
                best_score = score
                best_label = candidate

        if best_score >= threshold and program["id"] not in seen_ids:
            seen_ids.add(program["id"])
            matches.append(
                {
                    "program_id": program["id"],
                    "program_name": program["name"],
                    "confidence": round(best_score / 100, 2),
                    "matched_text": best_label,
                }
            )

    return sorted(matches, key=lambda m: m["confidence"], reverse=True)


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/analyze")
async def analyze(file: UploadFile = File(...)):
    if not file.content_type or not file.content_type.startswith("image/"):
        raise HTTPException(status_code=400, detail="이미지 파일만 업로드할 수 있습니다.")

    image_bytes = await file.read()
    if len(image_bytes) > 10 * 1024 * 1024:
        raise HTTPException(status_code=400, detail="파일 크기는 10MB 이하여야 합니다.")

    programs = load_programs()
    raw_text = extract_text(image_bytes)
    matched = match_programs(raw_text, programs)

    return {
        "raw_text": raw_text,
        "matched_programs": matched,
        "program_count": len(matched),
    }
