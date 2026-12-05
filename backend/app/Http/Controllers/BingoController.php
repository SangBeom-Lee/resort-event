<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCapture;
use App\Services\AttendanceService;
use App\Services\BingoEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 회원의 빙고판 조회와 캡처 업로드 요청을 처리합니다.
 */
class BingoController extends Controller
{
    /**
     * 현재 회원의 빙고 상태와 최근 업로드 내역을 화면에 전달합니다.
     *
     * @param Request $request
     * @param BingoEvaluator $evaluator
     * @return View
     */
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

    /**
     * 업로드된 캡처 이미지를 검증하고 출석/빙고 갱신 결과를 반환합니다.
     *
     * @param Request $request
     * @param AttendanceService $attendance
     * @return RedirectResponse
     */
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
        $sessionDate = $result['session_date'] ?? null;
        $roomText = $result['room_text'] ?? null;

        $message = "출석 인정 · {$matchedNames}";
        if ($sessionDate) {
            $message .= " · 날짜 {$sessionDate}";
        }
        if ($roomText) {
            $message .= " · 장소 {$roomText}";
        }

        if (! empty($result['bingo']['newly_completed'])) {
            $message .= ' · 새로 완료: '.implode(', ', $result['bingo']['newly_completed']);
        }

        return back()->with('status', $message);
    }
}
