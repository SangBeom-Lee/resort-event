<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Member;
use App\Models\Program;
use App\Services\AnalyzerClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceUploadTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 같은 회원이 같은 날짜의 같은 프로그램을 두 번 출석 인정받을 수 없는지 확인합니다.
     *
     * @return void
     */
    public function test_member_cannot_register_same_program_twice_on_same_date(): void
    {
        Storage::fake('public');
        $this->fakeAnalyzerResult('yoga', '2026-05-24', '요가룸');

        $member = Member::query()->create([
            'name' => '김리조트',
            'member_number' => '1001',
        ]);

        Program::query()->create([
            'name' => '요가',
            'slug' => 'yoga',
            'category' => 'fitness',
            'keywords' => ['요가룸'],
        ]);

        $this
            ->withSession(['member_id' => $member->id])
            ->post(route('bingo.upload'), [
                'capture' => UploadedFile::fake()->image('first.jpg'),
            ])
            ->assertSessionHas('status');

        $programId = Program::query()->where('slug', 'yoga')->value('id');

        $this->assertDatabaseHas('attendance_records', [
            'member_id' => $member->id,
            'program_id' => $programId,
        ]);
        $this->assertSame('2026-05-24', AttendanceRecord::query()->first()->session_date->toDateString());

        $this
            ->withSession(['member_id' => $member->id])
            ->post(route('bingo.upload'), [
                'capture' => UploadedFile::fake()->image('second.jpg'),
            ])
            ->assertSessionHasErrors('capture');

        $this->assertSame(1, AttendanceRecord::query()->count());
    }

    /**
     * 테스트 중 실제 analyzer 서버를 부르지 않도록 가짜 OCR 결과를 등록합니다.
     *
     * @param string $programSlug
     * @param string $sessionDate
     * @param string $roomText
     * @return void
     */
    private function fakeAnalyzerResult(string $programSlug, string $sessionDate, string $roomText): void
    {
        $this->app->bind(AnalyzerClient::class, function () use ($programSlug, $sessionDate, $roomText) {
            return new class($programSlug, $sessionDate, $roomText) extends AnalyzerClient
            {
                /**
                 * 가짜 analyzer 응답에 사용할 프로그램/날짜/장소 값을 저장합니다.
                 *
                 * @param string $programSlug
                 * @param string $sessionDate
                 * @param string $roomText
                 * @return void
                 */
                public function __construct(
                    private readonly string $programSlug,
                    private readonly string $sessionDate,
                    private readonly string $roomText,
                ) {}

                /**
                 * 실제 OCR 대신 고정된 분석 성공 결과를 반환합니다.
                 *
                 * @param UploadedFile $file
                 * @return array
                 */
                public function analyze(UploadedFile $file): array
                {
                    return [
                        'raw_text' => "출석\n예약날짜 {$this->sessionDate}\n수업장소 {$this->roomText}",
                        'verified' => true,
                        'reason' => null,
                        'session_date' => $this->sessionDate,
                        'room_text' => $this->roomText,
                        'matched_programs' => [
                            [
                                'program_slug' => $this->programSlug,
                                'program_name' => '요가',
                                'confidence' => 1,
                                'matched_text' => $this->roomText,
                                'matched_keyword' => $this->roomText,
                            ],
                        ],
                        'program_count' => 1,
                    ];
                }
            };
        });
    }
}
