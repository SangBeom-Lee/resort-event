<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * 회원 이름과 회원번호 기반의 간단 로그인 흐름을 처리합니다.
 */
class AuthController extends Controller
{
    /**
     * 로그인 입력 화면을 보여줍니다.
     *
     * @return View
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * 입력된 이름과 회원번호가 일치하면 세션에 member_id를 저장합니다.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'member_number' => ['required', 'string', 'max:50'],
        ]);

        $member = Member::query()
            ->where('member_number', $validated['member_number'])
            ->where('name', $validated['name'])
            ->first();

        if (! $member) {
            return back()
                ->withInput()
                ->withErrors(['member_number' => '이름과 회원번호가 일치하지 않습니다.']);
        }

        $request->session()->put('member_id', $member->id);

        return redirect()->route('bingo.index');
    }

    /**
     * 세션의 member_id를 제거하고 로그인 화면으로 돌려보냅니다.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('member_id');

        return redirect()->route('login');
    }
}
