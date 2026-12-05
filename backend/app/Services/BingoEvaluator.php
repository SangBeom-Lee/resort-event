<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\BingoCell;
use App\Models\Member;
use App\Models\MemberBingoProgress;
use App\Models\Program;
use Illuminate\Support\Collection;

/**
 * 회원의 출석 기록을 읽어 빙고 칸 완료 여부와 완성 라인을 계산합니다.
 */
class BingoEvaluator
{
    private const GRID_SIZE = 3;

    /**
     * 현재 회원의 빙고 상태를 평가하고 새로 완료된 칸을 저장합니다.
     *
     * @param Member $member
     * @return array
     */
    public function evaluate(Member $member): array
    {
        $records = $member->attendanceRecords()
            ->with('program')
            ->get();

        $cells = BingoCell::query()->orderBy('row')->orderBy('col')->get();
        $completedIds = $member->bingoProgress()->pluck('bingo_cell_id')->all();

        $results = [];
        $newlyCompleted = [];

        foreach ($cells as $cell) {
            $satisfied = $cell->is_free || $this->isSatisfied($cell, $records);

            if ($satisfied && ! in_array($cell->id, $completedIds, true)) {
                MemberBingoProgress::query()->updateOrCreate(
                    [
                        'member_id' => $member->id,
                        'bingo_cell_id' => $cell->id,
                    ],
                    ['completed_at' => now()],
                );
                $completedIds[] = $cell->id;
                $newlyCompleted[] = $cell->label;
            }

            $results[] = [
                'id' => $cell->id,
                'row' => $cell->row,
                'col' => $cell->col,
                'label' => $cell->label,
                'completed' => in_array($cell->id, $completedIds, true),
                'satisfied' => $satisfied,
                'is_free' => $cell->is_free,
            ];
        }

        return [
            'cells' => $results,
            'lines' => $this->detectLines(collect($results)),
            'newly_completed' => $newlyCompleted,
            'attended_programs' => $this->summarizeAttendance($records),
        ];
    }

    /**
     * 빙고 칸의 condition_type과 condition_config에 따라 완료 여부를 판단합니다.
     *
     * @param BingoCell $cell
     * @param Collection $records
     * @return bool
     */
    private function isSatisfied(BingoCell $cell, Collection $records): bool
    {
        $config = $cell->condition_config ?? [];

        return match ($cell->condition_type) {
            'program' => $this->hasProgram($records, $config['program_slug'] ?? ''),
            'program_count' => $this->programCount($records, $config['program_slug'] ?? '')
                >= ($config['min_count'] ?? 1),
            'programs_count_sum' => $this->programsCountSum(
                $records,
                $config['program_slugs'] ?? [],
            ) >= ($config['min_count'] ?? 1),
            'programs_each' => $this->programsEach($records, $config['program_slugs'] ?? []),
            'total_attendance' => $records->count() >= ($config['min_count'] ?? 1),
            'category' => $this->categoryCount($records, $config['category'] ?? '') >= ($config['min_count'] ?? 1),
            'category_count' => $this->categoryCount($records, $config['category'] ?? '') >= ($config['min_count'] ?? 2),
            'total_count' => $records->unique('program_id')->count() >= ($config['min_count'] ?? 1),
            'combo' => $this->hasCombo($records, $config['categories'] ?? []),
            default => false,
        };
    }

    /**
     * 특정 프로그램을 1회 이상 출석했는지 확인합니다.
     *
     * @param Collection $records
     * @param string $slug
     * @return bool
     */
    private function hasProgram(Collection $records, string $slug): bool
    {
        return $this->programCount($records, $slug) >= 1;
    }

    /**
     * 특정 프로그램 slug에 해당하는 출석 횟수를 계산합니다.
     *
     * @param Collection $records
     * @param string $slug
     * @return int
     */
    private function programCount(Collection $records, string $slug): int
    {
        if ($slug === '') {
            return 0;
        }

        $programId = Program::query()->where('slug', $slug)->value('id');

        if (! $programId) {
            return 0;
        }

        return $records->where('program_id', $programId)->count();
    }

    /**
     * 여러 프로그램 slug의 출석 횟수를 합산합니다.
     *
     * @param Collection $records
     * @param array $slugs
     * @return int
     */
    private function programsCountSum(Collection $records, array $slugs): int
    {
        $programIds = Program::query()->whereIn('slug', $slugs)->pluck('id');

        return $records->whereIn('program_id', $programIds)->count();
    }

    /**
     * 지정된 프로그램들을 각각 최소 1회씩 출석했는지 확인합니다.
     *
     * @param Collection $records
     * @param array $slugs
     * @return bool
     */
    private function programsEach(Collection $records, array $slugs): bool
    {
        if ($slugs === []) {
            return false;
        }

        foreach ($slugs as $slug) {
            if ($this->programCount($records, $slug) < 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * 특정 카테고리에서 서로 다른 프로그램을 몇 개 출석했는지 계산합니다.
     *
     * @param Collection $records
     * @param string $category
     * @return int
     */
    private function categoryCount(Collection $records, string $category): int
    {
        return $records
            ->filter(fn (AttendanceRecord $r) => $r->program->category === $category)
            ->unique('program_id')
            ->count();
    }

    /**
     * 여러 카테고리를 각각 최소 1개 이상 충족했는지 확인합니다.
     *
     * @param Collection $records
     * @param array $categories
     * @return bool
     */
    private function hasCombo(Collection $records, array $categories): bool
    {
        foreach ($categories as $category) {
            if ($this->categoryCount($records, $category) < 1) {
                return false;
            }
        }

        return count($categories) > 0;
    }

    /**
     * 화면 표시용으로 프로그램별 출석 횟수와 최고 신뢰도를 요약합니다.
     *
     * @param Collection $records
     * @return array
     */
    private function summarizeAttendance(Collection $records): array
    {
        return $records
            ->groupBy('program_id')
            ->map(function (Collection $group) {
                /** @var AttendanceRecord $first */
                $first = $group->first();

                return [
                    'id' => $first->program_id,
                    'name' => $first->program->name,
                    'category' => $first->program->category,
                    'count' => $group->count(),
                    'confidence' => (float) $group->max('confidence'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * 3x3 빙고판에서 완성된 가로/세로/대각선 라인을 찾습니다.
     *
     * @param Collection $cells
     * @return array
     */
    private function detectLines(Collection $cells): array
    {
        $size = self::GRID_SIZE;
        $grid = [];

        foreach ($cells as $cell) {
            $grid[$cell['row']][$cell['col']] = $cell['completed'];
        }

        $lines = [];

        for ($i = 0; $i < $size; $i++) {
            if ($this->lineComplete(array_column($grid, $i), $size)) {
                $lines[] = "row_{$i}";
            }
            if ($this->lineComplete($grid[$i] ?? [], $size)) {
                $lines[] = "col_{$i}";
            }
        }

        $diagMain = [];
        $diagAnti = [];
        for ($i = 0; $i < $size; $i++) {
            $diagMain[] = $grid[$i][$i] ?? false;
            $diagAnti[] = $grid[$i][$size - 1 - $i] ?? false;
        }

        if ($this->lineComplete($diagMain, $size)) {
            $lines[] = 'diag_main';
        }
        if ($this->lineComplete($diagAnti, $size)) {
            $lines[] = 'diag_anti';
        }

        return $lines;
    }

    /**
     * 한 줄의 모든 칸이 완료됐는지 확인합니다.
     *
     * @param array $line
     * @param int $size
     * @return bool
     */
    private function lineComplete(array $line, int $size): bool
    {
        return count($line) === $size && ! in_array(false, $line, true);
    }
}
