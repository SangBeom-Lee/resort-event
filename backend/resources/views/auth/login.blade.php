{{-- 이름과 회원번호로 member 세션을 시작하는 로그인 화면입니다. --}}
@extends('layouts.app')

@section('title', '로그인 · 리조트 빙고')

@section('content')
<div class="card" style="max-width: 420px; margin: 48px auto;">
    <h1>리조트 빙고</h1>
    <p class="muted">이름과 회원번호로 로그인한 뒤, 참석한 프로그램 화면을 캡처해 업로드하세요.</p>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('login') }}">
        @csrf
        <label for="name">이름</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name">

        <label for="member_number">회원번호</label>
        <input id="member_number" name="member_number" type="text" value="{{ old('member_number') }}" required>

        <button class="btn" type="submit">접속하기</button>
    </form>

    <p class="muted" style="margin-top: 20px;">
        데모 계정: 김리조트 / 1001 · 이바다 / 1002
    </p>
</div>
@endsection
