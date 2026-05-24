<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\BingoCell;
use App\Models\Member;
use App\Models\MemberBingoProgress;
use App\Models\Program;
use Illuminate\Support\Collection;

class BingoEvaluator
{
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
            'attended_programs' => $records->map(fn (AttendanceRecord $r) => [
                'id' => $r->program_id,
                'name' => $r->program->name,
                'category' => $r->program->category,
                'confidence' => (float) $r->confidence,
            ])->values()->all(),
        ];
    }

    private function isSatisfied(BingoCell $cell, Collection $records): bool
    {
        $config = $cell->condition_config ?? [];

        return match ($cell->condition_type) {
            'program' => $this->hasProgram($records, $config['program_slug'] ?? ''),
            'category' => $this->categoryCount($records, $config['category'] ?? '') >= ($config['min_count'] ?? 1),
            'category_count' => $this->categoryCount($records, $config['category'] ?? '') >= ($config['min_count'] ?? 2),
            'total_count' => $records->unique('program_id')->count() >= ($config['min_count'] ?? 1),
            'combo' => $this->hasCombo($records, $config['categories'] ?? []),
            default => false,
        };
    }

    private function hasProgram(Collection $records, string $slug): bool
    {
        if ($slug === '') {
            return false;
        }

        $programId = Program::query()->where('slug', $slug)->value('id');

        return $programId && $records->contains('program_id', $programId);
    }

    private function categoryCount(Collection $records, string $category): int
    {
        return $records
            ->filter(fn (AttendanceRecord $r) => $r->program->category === $category)
            ->unique('program_id')
            ->count();
    }

    private function hasCombo(Collection $records, array $categories): bool
    {
        foreach ($categories as $category) {
            if ($this->categoryCount($records, $category) < 1) {
                return false;
            }
        }

        return count($categories) > 0;
    }

    private function detectLines(Collection $cells): array
    {
        $grid = [];
        foreach ($cells as $cell) {
            $grid[$cell['row']][$cell['col']] = $cell['completed'];
        }

        $lines = [];
        for ($i = 0; $i < 5; $i++) {
            if ($this->lineComplete(array_column($grid, $i))) {
                $lines[] = "row_{$i}";
            }
            if ($this->lineComplete($grid[$i] ?? [])) {
                $lines[] = "col_{$i}";
            }
        }

        $diag1 = [$grid[0][0] ?? false, $grid[1][1] ?? false, $grid[2][2] ?? false, $grid[3][3] ?? false, $grid[4][4] ?? false];
        $diag2 = [$grid[0][4] ?? false, $grid[1][3] ?? false, $grid[2][2] ?? false, $grid[3][1] ?? false, $grid[4][0] ?? false];

        if ($this->lineComplete($diag1)) {
            $lines[] = 'diag_main';
        }
        if ($this->lineComplete($diag2)) {
            $lines[] = 'diag_anti';
        }

        return $lines;
    }

    private function lineComplete(array $line): bool
    {
        return count($line) === 5 && ! in_array(false, $line, true);
    }
}
