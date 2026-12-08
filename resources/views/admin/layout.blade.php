<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>
        :root {
            --bg: #faf9f5; --surface: #ffffff; --sunken: #f3f1ea; --line: #e8e5da; --line-strong: #d9d5c7;
            --text: #1f1e1d; --muted: #6f6d64; --accent: #c96442; --accent-hover: #b3563a; --accent-soft: #f6e6df;
            --ok: #3f6b4b; --ok-soft: #e4efe5; --warn: #8a6516; --warn-soft: #f6ecd2; --bad: #a33a2e; --bad-soft: #f6dfdb; --info: #3b5b86; --info-soft: #e1e9f3;
            --serif: ui-serif, "Iowan Old Style", "Palatino Linotype", Georgia, Cambria, serif;
            --sans: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #262624; --surface: #30302e; --sunken: #2b2b29; --line: #3d3d3a; --line-strong: #4b4b47;
                --text: #f0eee6; --muted: #a8a69c; --accent: #d97757; --accent-hover: #e48b6d; --accent-soft: #4a3028;
                --ok: #8fc29b; --ok-soft: #29392d; --warn: #e2bf72; --warn-soft: #3d3420; --bad: #e69083; --bad-soft: #432a26; --info: #9fbbe0; --info-soft: #28364a;
            }
        }
        * { box-sizing: border-box; }
        [x-cloak] { display: none !important; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: var(--sans); font-size: 15px; line-height: 1.55; -webkit-font-smoothing: antialiased; }
        a { color: inherit; text-decoration: none; }
        h1, h2, h3, .serif { font-family: var(--serif); font-weight: 500; letter-spacing: -0.01em; }
        h1 { font-size: 1.9rem; line-height: 1.2; margin: 0; }
        h2 { font-size: 1.2rem; margin: 0 0 .75rem; }
        .muted { color: var(--muted); }
        .small { font-size: .85rem; }

        .shell { display: flex; min-height: 100vh; }
        .side { width: 15rem; flex-shrink: 0; padding: 1.5rem 1rem; border-right: 1px solid var(--line); background: var(--sunken); position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; gap: .15rem; }
        .brand { display: flex; align-items: center; gap: .6rem; padding: 0 .6rem 1.25rem; font-family: var(--serif); font-size: 1.15rem; }
        .brand-mark { width: 1.9rem; height: 1.9rem; border-radius: .6rem; background: var(--accent); color: #fff; display: grid; place-items: center; font-size: 1.05rem; }
        .nav a { display: block; padding: .5rem .7rem; border-radius: .6rem; color: var(--muted); }
        .nav a:hover { background: var(--line); color: var(--text); }
        .nav a.on { background: var(--surface); color: var(--text); box-shadow: 0 0 0 1px var(--line); }
        .topbar { display: flex; align-items: center; gap: 1rem; padding: 1rem 2rem; border-bottom: 1px solid var(--line); }
        .main { flex: 1; min-width: 0; }
        .content { padding: 2rem; max-width: 72rem; }

        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 1rem; padding: 1.25rem 1.4rem; }
        .stack > * + * { margin-top: 1.25rem; }
        .btn { display: inline-flex; align-items: center; gap: .4rem; border: 1px solid var(--line-strong); background: var(--surface); color: var(--text); padding: .5rem .95rem; border-radius: .65rem; font: inherit; font-size: .9rem; cursor: pointer; transition: background .12s, border-color .12s; }
        .btn:hover { background: var(--sunken); }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); }
        .btn-danger { color: var(--bad); }
        .btn-link { background: none; border: 0; padding: 0; color: var(--accent); cursor: pointer; font: inherit; }
        .btn-link:hover { text-decoration: underline; }
        .input, select.input, textarea.input { width: 100%; border: 1px solid var(--line-strong); background: var(--surface); color: var(--text); border-radius: .65rem; padding: .55rem .75rem; font: inherit; }
        .input:focus { outline: 2px solid var(--accent-soft); border-color: var(--accent); }
        .field { display: block; }
        .field > span { display: block; font-size: .82rem; color: var(--muted); margin-bottom: .3rem; }
        .grid2 { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); }

        table.tbl { width: 100%; border-collapse: collapse; font-size: .92rem; }
        .tbl th { text-align: left; font-weight: 500; color: var(--muted); font-size: .8rem; padding: .7rem 1rem; border-bottom: 1px solid var(--line); }
        .tbl td { padding: .8rem 1rem; border-bottom: 1px solid var(--line); }
        .tbl tr:last-child td { border-bottom: 0; }
        .tbl tbody tr:hover { background: var(--sunken); }
        .table-card { padding: 0; overflow: hidden; overflow-x: auto; }

        .badge { display: inline-block; padding: .12rem .6rem; border-radius: 999px; font-size: .78rem; background: var(--sunken); color: var(--muted); }
        .badge.ok { background: var(--ok-soft); color: var(--ok); } .badge.warn { background: var(--warn-soft); color: var(--warn); }
        .badge.bad { background: var(--bad-soft); color: var(--bad); } .badge.info { background: var(--info-soft); color: var(--info); }

        .stat { background: var(--surface); border: 1px solid var(--line); border-radius: 1rem; padding: 1rem 1.2rem; }
        .stat .n { font-family: var(--serif); font-size: 2.1rem; line-height: 1.1; margin-top: .2rem; }
        .flash { border-radius: .8rem; padding: .7rem 1rem; margin-bottom: 1rem; border: 1px solid var(--line); }
        .flash.ok { background: var(--ok-soft); color: var(--ok); border-color: transparent; }
        .flash.bad { background: var(--bad-soft); color: var(--bad); border-color: transparent; }
        .secret { border: 1px solid var(--accent); background: var(--accent-soft); border-radius: 1rem; padding: 1rem 1.25rem; margin-bottom: 1.25rem; }
        code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; background: var(--sunken); padding: .1rem .4rem; border-radius: .4rem; }
        .row { display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
        .between { justify-content: space-between; }
        .pill-tabs { display: flex; gap: .4rem; flex-wrap: wrap; }
        .pill-tabs a { padding: .35rem .85rem; border-radius: 999px; border: 1px solid var(--line-strong); color: var(--muted); font-size: .88rem; }
        .pill-tabs a.on { background: var(--text); color: var(--bg); border-color: var(--text); }
        .pager nav svg { width: 1rem; display: inline; }
        @media (max-width: 800px) { .side { display: none; } .content, .topbar { padding: 1rem; } }
    </style>
</head>
<body>
@auth
<div class="shell">
    <aside class="side">
        <div class="brand"><span class="brand-mark">✝</span><span>Amen Bible College</span></div>
        <nav class="nav">
            @foreach ([
                ['admin.dashboard', 'Dashboard', 'admin.dashboard'], ['admin.students.index', 'Students', 'admin.students.*'],
                ['admin.courses.index', 'Courses', 'admin.courses.*'], ['admin.payments.index', 'Payments', 'admin.payments.*'],
                ['admin.announcements.index', 'Announcements', 'admin.announcements.*'],
            ] as [$route, $label, $match])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'on' : '' }}">{{ $label }}</a>
            @endforeach
            @if (auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'on' : '' }}">Settings</a>
            @endif
        </nav>
    </aside>
    <div class="main">
        <header class="topbar">
            <form action="{{ route('admin.search') }}" method="get" style="flex:1; max-width:34rem">
                <input class="input" name="q" value="{{ request('q') }}" placeholder="Search students by name, code or phone — or a payment reference">
            </form>
            <span class="muted small" style="margin-left:auto">{{ auth()->user()->name }}</span>
            <form action="{{ route('admin.logout') }}" method="post">@csrf<button class="btn">Log out</button></form>
        </header>
        <main class="content">
            @if (session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="flash bad">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
            @yield('content')
        </main>
    </div>
</div>
@else
<main style="min-height:100vh; display:grid; place-items:center; padding:1.5rem">
    <div style="width:100%; max-width:24rem">
        <div style="text-align:center; margin-bottom:1.5rem">
            <div class="brand-mark" style="margin:0 auto .8rem; width:2.6rem; height:2.6rem; font-size:1.4rem">✝</div>
            <div class="serif" style="font-size:1.4rem">Amen Bible College</div>
        </div>
        @yield('content')
    </div>
</main>
@endauth
</body>
</html>
