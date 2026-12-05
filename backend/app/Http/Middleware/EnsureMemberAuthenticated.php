<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * member_id 세션이 유효한 요청만 빙고 기능에 접근시키는 미들웨어입니다.
 */
class EnsureMemberAuthenticated
{
    /**
     * 세션에서 회원을 찾아 request attribute에 member 객체로 붙입니다.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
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
