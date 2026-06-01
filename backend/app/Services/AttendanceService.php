<?php

namespace App\Services;

use App\Models\AttendanceCapture;
use App\Models\AttendanceRecord;
use App\Models\Member;
use App\Models\Program;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AttendanceService
{
    public function __construct(
        private readonly AnalyzerClient $analyzer,
        private readonly BingoEvaluator $bingoEvaluator,
    ) {}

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

            $matched = [];
            foreach ($analysis['matched_programs'] ?? [] as $item) {
                $program = Program::query()
                    ->where('slug', $item['program_slug'] ?? '')
                    ->first();

                if (! $program) {
                    continue;
                }

                AttendanceRecord::query()->create([
                    'member_id' => $member->id,
                    'program_id' => $program->id,
                    'capture_id' => $capture->id,
                    'confidence' => $item['confidence'] ?? 0,
                    'verified_at' => now(),
                ]);

                $matched[] = [
                    'program_id' => $program->id,
                    'name' => $program->name,
                    'confidence' => $item['confidence'] ?? 0,
                    'session_date' => $analysis['session_date'] ?? null,
                    'room_text' => $analysis['room_text'] ?? null,
                ];
            }

            $bingo = $this->bingoEvaluator->evaluate($member);

            return [
                'capture_id' => $capture->id,
                'raw_text' => $capture->raw_text,
                'verified' => true,
                'session_date' => $analysis['session_date'] ?? null,
                'room_text' => $analysis['room_text'] ?? null,
                'matched_programs' => $matched,
                'bingo' => $bingo,
            ];
        });
    }
}
