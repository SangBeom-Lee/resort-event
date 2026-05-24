<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCapture;
use App\Services\AttendanceService;
use App\Services\BingoEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BingoController extends Controller
{
    public function index(Request $request, BingoEvaluator $evaluator): View
    {
        $member = $request->attributes->get('member');
        $bingo = $evaluator->evaluate($member);

        $captures = AttendanceCapture::query()
            ->where('member_id', $member->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('bingo.index', [
            'member' => $member,
            'bingo' => $bingo,
            'captures' => $captures,
        ]);
    }

    public function upload(Request $request, AttendanceService $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'capture' => ['required', 'image', 'max:10240'],
        ]);

        $member = $request->attributes->get('member');

        try {
            $result = $attendance->processCapture($member, $validated['capture']);
        } catch (\Throwable $e) {
            return back()->withErrors(['capture' => $e->getMessage()]);
        }

        $matchedNames = collect($result['matched_programs'])->pluck('name')->join(', ');
        $message = $matchedNames
            ? "인식된 프로그램: {$matchedNames}"
            : '프로그램을 인식하지 못했습니다. 화면에 프로그램명이 잘 보이도록 다시 촬영해 주세요.';

        if (! empty($result['bingo']['newly_completed'])) {
            $message .= ' · 새로 완료: '.implode(', ', $result['bingo']['newly_completed']);
        }

        return back()->with('status', $message);
    }
}
