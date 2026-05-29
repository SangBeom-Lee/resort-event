# 리조트 이벤트 · 출석 빙고

PHP **Laravel** 웹 앱과 **Python** 이미지 분석 서비스로 구성된, Docker 기반 출석 빙고 시스템입니다.

## 흐름

1. **로그인**: 이름 + 회원번호로 세션 로그인
2. **캡처 업로드**: 참석한 프로그램 화면 스크린샷 업로드
3. **분석**: Python(FastAPI + Tesseract OCR)이 텍스트 추출 후 프로그램 매칭
4. **빙고**: 3×3 칸마다 프로그램별·총 출석 횟수 조건을 자동 판정 (가운데 OPEN)

## 아키텍처

```
[브라우저] → nginx:8080 → Laravel (PHP-FPM)
                              ↓ HTTP
                         analyzer:8000 (Python OCR)
                              ↓
                         MySQL
```

| 서비스 | 역할 |
|--------|------|
| `nginx` | 웹 서버 |
| `app` | Laravel API/UI, 세션, 빙고 로직 |
| `analyzer` | 캡처 OCR + 프로그램 퍼지 매칭 |
| `db` | MySQL (회원, 출석, 빙고 상태) |

## 실행

```bash
docker compose up --build
```

- 웹: http://localhost:8080
- 분석 API: http://localhost:8000/health

최초 기동 시 마이그레이션·시드가 자동 실행됩니다.

### 데모 계정

| 이름 | 회원번호 |
|------|----------|
| 김리조트 | 1001 |
| 이바다 | 1002 |

## 빙고 조건 타입

`bingo_cells.condition_type` 기준:

| 타입 | 설명 |
|------|------|
| `program` | 특정 프로그램 1회 출석 |
| `program_count` | 특정 프로그램 N회 출석 |
| `total_attendance` | 전체 출석 N회 (중복 포함) |
| `category` | 카테고리 프로그램 최소 1회 |
| `category_count` | 같은 카테고리 N종 이상 |
| `total_count` | 서로 다른 프로그램 N개 이상 |
| `combo` | 여러 카테고리 각 1회 이상 |
| `free` | 무료 칸 (항상 완료) |

조건·프로그램 목록은 `backend/database/seeders/ResortBingoSeeder.php`와 `analyzer/programs.json`에서 수정할 수 있습니다. **두 곳의 프로그램 ID/이름을 맞춰 주세요.**

## 디렉터리

```
resort-event/
├── docker-compose.yml
├── docker/           # nginx, php-fpm
├── backend/          # Laravel
└── analyzer/         # Python FastAPI
```

## 커스터마이징

- **회원 등록**: DB에 `members` 행 추가 또는 관리 화면 구현
- **OCR 정확도**: 캡처 UI 가이드, `analyzer/main.py`의 `threshold` 조정, 필요 시 EasyOCR/클라우드 Vision API로 교체
- **수동 검수**: `attendance_records`에 `pending` 상태와 관리자 승인 플로우 추가 권장

## 개발 메모

```bash
# Laravel만 로컬에서 (DB/분석기는 Docker)
cd backend && composer install
php artisan migrate --seed
```

환경 변수 `ANALYZER_URL`은 Laravel이 분석 서비스를 호출할 때 사용합니다 (Docker 기본값: `http://analyzer:8000`).
