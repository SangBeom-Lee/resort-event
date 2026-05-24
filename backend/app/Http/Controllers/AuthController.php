<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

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

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('member_id');

        return redirect()->route('login');
    }
}
