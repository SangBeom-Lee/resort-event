{{-- 회원별 빙고 상태, 출석 요약, 캡처 업로드 폼을 보여주는 메인 화면입니다. --}}
@extends('layouts.app')

@section('title', '빙고 · '.$member->name)

@section('styles')
<style>
    .bingo-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        grid-auto-flow: row;
        gap: 8px;
        margin-top: 16px;
        width: 100%;
    }
    @media (max-width: 640px) {
        .bingo-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 4px;
        }
        .bingo-cell {
            font-size: 0.55rem;
            padding: 4px;
        }
    }
    .bingo-cell {
        aspect-ratio: 1;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: #0b1220;
        padding: 8px;
        font-size: 0.72rem;
        line-height: 1.3;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
    }
    .bingo-cell.done {
        background: linear-gradient(145deg, #065f46, #134e4a);
        border-color: var(--success);
        box-shadow: 0 0 0 1px #4ade80 inset;
    }
    .bingo-cell.free { background: #312e81; font-weight: 700; font-size: 1rem; }
    .stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin: 16px 0;
    }
    .stat {
        background: #0b1220;
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 12px;
    }
    .stat strong { display: block; font-size: 1.4rem; }
    .programs { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .tag {
        background: #1e3a5f;
        border: 1px solid #2563eb;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 0.85rem;
    }
    .upload-box {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid var(--border);
    }
    ul.captures { padding-left: 18px; color: var(--muted); }
</style>
@endsection

@section('content')
<div class="header">
    <div>
        <h1>{{ $member->name }}님의 빙고</h1>
        <p class="muted">회원번호 {{ $member->member_number }}</p>
    </div>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-secondary" type="submit">로그아웃</button>
    </form>
</div>

@if ($errors->any())
    <div class="error">{{ $errors->first() }}</div>
@endif

<div class="card">
    <h2 style="margin-top:0;">3×3 출석 빙고</h2>
        <p class="muted">출석 완료된 <strong>스케줄 상세</strong> 화면을 올려 주세요. <strong>출석</strong> 글자, <strong>예약 날짜</strong>, <strong>수업장소</strong>(예: 콤비리포머룸)로 인정합니다. 수업명(필라테스)은 사용하지 않습니다.</p>

    @php
        $completed = collect($bingo['cells'])->where('completed', true)->count();
        $lines = $bingo['lines'] ?? [];
    @endphp

    <div class="stats">
        <div class="stat">
            <span class="muted">완료 칸</span>
            <strong>{{ $completed }} / 9</strong>
        </div>
        <div class="stat">
            <span class="muted">빙고 라인</span>
            <strong>{{ count($lines) }}</strong>
        </div>
        <div class="stat">
            <span class="muted">인식된 프로그램</span>
            <strong>{{ count($bingo['attended_programs'] ?? []) }}</strong>
        </div>
    </div>

    <div class="bingo-grid">
        @foreach ($bingo['cells'] as $cell)
            <div class="bingo-cell {{ $cell['completed'] ? 'done' : '' }} {{ $cell['is_free'] ? 'free' : '' }}">
                {{ $cell['label'] }}
            </div>
        @endforeach
    </div>

    @if (count($bingo['attended_programs'] ?? []) > 0)
        <p class="muted" style="margin-top:16px;">출석 인정 프로그램</p>
        <div class="programs">
            @foreach ($bingo['attended_programs'] as $program)
                <span class="tag">{{ $program['name'] }} {{ $program['count'] ?? 1 }}회</span>
            @endforeach
        </div>
    @endif

    <div class="upload-box">
        <h3 style="margin-top:0;">프로그램 화면 캡처 업로드</h3>
        <p class="muted">앱/키오스크에 표시된 프로그램명이 선명하게 보이도록 촬영해 주세요.</p>
        <form method="post" action="{{ route('bingo.upload') }}" enctype="multipart/form-data">
            @csrf
            <input type="file" name="capture" accept="image/*" capture="environment" required>
            <button class="btn" type="submit">분석하고 빙고 갱신</button>
        </form>
    </div>
</div>

@if ($captures->isNotEmpty())
<div class="card" style="margin-top: 16px;">
    <h3 style="margin-top:0;">최근 업로드</h3>
    <ul class="captures">
        @foreach ($captures as $capture)
            <li>
                #{{ $capture->id }} · {{ $capture->status }}
                @if ($capture->analyzed_at)
                    · {{ $capture->analyzed_at->format('m/d H:i') }}
                @endif
                @if ($capture->raw_text)
                    <br><span style="font-size:0.8rem;">{{ \Illuminate\Support\Str::limit($capture->raw_text, 120) }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</div>
@endif
@endsection
