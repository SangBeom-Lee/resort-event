{{-- 리조트 빙고 화면들이 공유하는 기본 HTML 레이아웃과 공통 스타일입니다. --}}
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '리조트 빙고')</title>
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --accent: #38bdf8;
            --accent-2: #f472b6;
            --text: #f8fafc;
            --muted: #94a3b8;
            --success: #4ade80;
            --border: #334155;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Pretendard", "Apple SD Gothic Neo", sans-serif;
            background: radial-gradient(circle at top, #1d4ed8 0%, var(--bg) 45%);
            color: var(--text);
            min-height: 100vh;
        }
        .container { max-width: 960px; margin: 0 auto; padding: 24px 16px 48px; }
        .card {
            background: color-mix(in srgb, var(--card) 92%, transparent);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            backdrop-filter: blur(8px);
        }
        h1 { margin: 0 0 8px; font-size: 1.75rem; }
        .muted { color: var(--muted); font-size: 0.95rem; }
        label { display: block; margin-bottom: 6px; font-weight: 600; }
        input[type="text"], input[type="file"] {
            width: 100%;
            padding: 12px 14px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #0b1220;
            color: var(--text);
            margin-bottom: 14px;
        }
        .btn {
            display: inline-block;
            border: none;
            border-radius: 10px;
            padding: 12px 18px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            color: #0f172a;
            background: linear-gradient(135deg, var(--accent), #818cf8);
        }
        .btn-secondary {
            background: transparent;
            color: var(--text);
            border: 1px solid var(--border);
        }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            background: #14532d;
            border: 1px solid #166534;
        }
        .error {
            background: #450a0a;
            border-color: #7f1d1d;
            color: #fecaca;
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
    </style>
    @yield('styles')
    @yield('head')
</head>
<body>
    <div class="container">
        @if (session('status'))
            <div class="alert">{{ session('status') }}</div>
        @endif
        @yield('content')
    </div>
</body>
</html>
