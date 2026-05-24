<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $memberId = $request->session()->get('member_id');

        if (! $memberId) {
            return redirect()->route('login');
        }

        $member = Member::query()->find($memberId);

        if (! $member) {
            $request->session()->forget('member_id');

            return redirect()->route('login');
        }

        $request->attributes->set('member', $member);

        return $next($request);
    }
}
