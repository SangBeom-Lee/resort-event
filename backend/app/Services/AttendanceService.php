<?php

namespace App\Services;

use App\Models\AttendanceCapture;
use App\Models\AttendanceRecord;
use App\Models\Member;
use App\Models\Program;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 캡처 저장, OCR 분석, 출석 기록 생성, 빙고 재계산을 묶어 처리합니다.
 */
class AttendanceService
{
    /**
     * OCR 분석 클라이언트와 빙고 평가 서비스를 주입받습니다.
     *
     * @param AnalyzerClient $analyzer
     * @param BingoEvaluator $bingoEvaluator
     * @return void
     */
    public function __construct(
        private readonly AnalyzerClient $analyzer,
        private readonly BingoEvaluator $bingoEvaluator,
    ) {}

    /**
     * 캡처 사진 처리 및 출석 기록 생성
     *
     * @param Member $member
     * @param UploadedFile $file
     * @return array
     */
    public function processCapture(Member $member, UploadedFile $file): array
    {
        return DB::transaction(function () use ($member, $file) {
            $path = $file->store('captures/'.$member->id, 'public');

            $capture = AttendanceCapture::query()->create([
                'member_id' => $member->id,
                'image_path' => $path,
                'status' => 'processing',
            ]);

            $analysis = $this->analyzer->analyze($file);

            $verified = (bool) ($analysis['verified'] ?? false);
            $reason = $analysis['reason'] ?? null;

            $capture->update([
                'raw_text' => $analysis['raw_text'] ?? null,
                'status' => $verified ? 'completed' : 'rejected',
                'analyzed_at' => now(),
            ]);

            if (! $verified) {
                throw new RuntimeException($reason ?? '출석 인증에 실패했습니다.');
            }

            $sessionDate = $analysis['session_date'] ?? null;
            $roomText = $analysis['room_text'] ?? null;

            if (! $sessionDate) {
                throw new RuntimeException('예약 날짜를 찾지 못했습니다. 날짜가 보이게 다시 캡처해 주세요.');
            }

            $matched = [];
            foreach ($analysis['matched_programs'] ?? [] as $item) {
                $program = Program::query()
                    ->where('slug', $item['program_slug'] ?? '')
                    ->first();

                if (! $program) {
                    continue;
                }

                $record = AttendanceRecord::query()->firstOrCreate(
                    [
                        'member_id' => $member->id,
                        'program_id' => $program->id,
                        'session_date' => $sessionDate,
                    ],
                    [
                        'capture_id' => $capture->id,
                        'room_text' => $roomText,
                        'confidence' => $item['confidence'] ?? 0,
                        'verified_at' => now(),
                    ],
                );

                if (! $record->wasRecentlyCreated) {
                    throw new RuntimeException("이미 {$sessionDate} {$program->name} 출석이 인정되었습니다.");
                }

                $matched[] = [
                    'program_id' => $program->id,
                    'name' => $program->name,
                    'confidence' => $item['confidence'] ?? 0,
                    'session_date' => $sessionDate,
                    'room_text' => $roomText,
                ];
            }

            if ($matched === []) {
                throw new RuntimeException('인식된 프로그램을 시스템에서 찾지 못했습니다.');
            }

            $bingo = $this->bingoEvaluator->evaluate($member);

            return [
                'capture_id' => $capture->id,
                'raw_text' => $capture->raw_text,
                'verified' => true,
                'session_date' => $sessionDate,
                'room_text' => $roomText,
                'matched_programs' => $matched,
                'bingo' => $bingo,
            ];
        });
    }
}
