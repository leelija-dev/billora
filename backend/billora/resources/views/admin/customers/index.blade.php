@extends('admin.main-layout')
@section('title', 'All Customers')
@section('content')

    @php
        // keep the search term when switching between All / Active / Inactive
        $q = request()->filled('search') ? ['search' => request('search')] : [];
        $current = request()->filled('status') ? (string) request('status') : 'all';
    @endphp

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* Everything is scoped to .cm so it can't leak into your admin layout */
        .cm {
            --ink: #17202b;
            --muted: #64707d;
            --faint: #94a0ac;
            --line: #e3e8ee;
            --paper: #f3f5f8;
            --surface: #ffffff;
            --accent: #0f766e;
            --accent-soft: #e0f2ef;
            --danger: #d1344a;
            --danger-soft: #fdeaed;
            --warn-soft: #fff4dc;
            --warn: #8a5a00;
            font-family: 'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--ink);
            padding: 28px 32px 96px;
            background: var(--paper);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .cm *,
        .cm *::before,
        .cm *::after {
            box-sizing: border-box;
            font-family: inherit;
        }

        .cm a { text-decoration: none; color: inherit; }
        .cm svg.i { width: 16px; height: 16px; flex: none; }

        /* ---------- Page head ---------- */
        .cm-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .cm-head h1 { font-size: 26px; font-weight: 800; letter-spacing: -.5px; line-height: 1.15; }
        .cm-head p { margin-top: 4px; font-size: 14px; color: var(--muted); }

        /* ---------- Buttons ---------- */
        .cm-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 38px;
            padding: 0 16px;
            border-radius: 10px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--ink);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, border-color .15s;
        }
        .cm-btn:hover { background: #f8fafb; border-color: #cfd6de; }

        .cm-btn-solid { background: var(--accent); border-color: var(--accent); color: #fff; }
        .cm-btn-solid:hover { background: #0b5f58; border-color: #0b5f58; }

        /* higher specificity than ".cm a" so the text stays white */
        .cm a.cm-btn-danger,
        .cm button.cm-btn-danger {
            background: var(--danger);
            border-color: var(--danger);
            color: #fff;
        }
        .cm a.cm-btn-danger:hover,
        .cm button.cm-btn-danger:hover {
            background: #b82a3e;
            border-color: #b82a3e;
            color: #fff;
        }
        .cm-btn-danger .cm-count {
            background: rgba(255, 255, 255, .22);
            padding: 1px 8px;
            border-radius: 999px;
            font-size: 12px;
        }

        .cm-btn:focus-visible,
        .cm-icon:focus-visible,
        .cm-tab:focus-visible,
        .cm-search input:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        /* ---------- Colour stat cards ---------- */
        .cm-stats { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 16px; }
        .cm-stat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            border-radius: 14px;
            background: var(--bg);
            border: 1px solid var(--bd);
            transition: transform .15s, box-shadow .15s;
        }
        a.cm-stat:hover { transform: translateY(-1px); box-shadow: 0 8px 18px rgba(23, 32, 43, .08); }
        .cm-stat-ico {
            width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center;
            background: var(--fg); color: #fff; flex: none;
        }
        .cm-stat-ico svg { width: 20px; height: 20px; }
        .cm-stat-label { font-size: 13px; font-weight: 600; color: var(--fg-dark); opacity: .85; }
        .cm-stat-num { margin-top: 2px; font-size: 28px; font-weight: 800; letter-spacing: -1px; line-height: 1.1; color: var(--fg-dark); }

        .s-total    { --bg: #eef0ff; --bd: #dcdffb; --fg: #4f46e5; --fg-dark: #2f2a9e; }
        .s-active   { --bg: #e6f6ec; --bd: #cdebd8; --fg: #16a34a; --fg-dark: #0f6b33; }
        .s-inactive { --bg: #fff3e0; --bd: #fbe2b8; --fg: #d97706; --fg-dark: #8a5a00; }
        .s-verified { --bg: #e3f4fb; --bd: #c6e6f4; --fg: #0284c7; --fg-dark: #0b5a85; }
        .s-deleted  { --bg: #fdeaed; --bd: #f8cfd6; --fg: #d1344a; --fg-dark: #a3243a; }

        /* ---------- Table panel ---------- */
        .cm-panel { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; overflow: hidden; }
        .cm-bar {
            display: flex; justify-content: space-between; align-items: center; gap: 14px;
            flex-wrap: wrap; padding: 14px 18px; border-bottom: 1px solid var(--line);
        }

        .cm-tabs { display: inline-flex; background: var(--paper); padding: 4px; border-radius: 10px; gap: 2px; }
        .cm-tab { padding: 6px 14px; border-radius: 7px; font-size: 13px; font-weight: 600; color: var(--muted); transition: background .15s, color .15s; }
        .cm-tab:hover { color: var(--ink); }
        .cm-tab.on { background: var(--surface); color: var(--ink); box-shadow: 0 1px 2px rgba(23, 32, 43, .12); }

        .cm-search { position: relative; width: 320px; max-width: 100%; }
        .cm-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--faint); pointer-events: none; }
        .cm-search input {
            width: 100%; height: 38px; padding: 0 12px 0 36px; border: 1px solid var(--line); border-radius: 10px;
            font-size: 13px; background: var(--paper); color: var(--ink); transition: background .15s, border-color .15s;
        }
        .cm-search input::placeholder { color: var(--faint); }
        .cm-search input:focus { background: var(--surface); border-color: var(--accent); outline-offset: 0; }

        .cm-scroll { overflow-x: auto; }
        .cm table { width: 100%; border-collapse: collapse; min-width: 860px; }
        .cm th {
            text-align: left; padding: 11px 16px; font-size: 12.5px; font-weight: 600; color: var(--muted);
            background: #fafbfc; border-bottom: 1px solid var(--line); white-space: nowrap;
        }
        .cm td { padding: 14px 16px; border-bottom: 1px solid #eef1f4; font-size: 14px; vertical-align: middle; }
        .cm th.center, .cm td.center { text-align: center; }
        .cm td.center .cm-actions { justify-content: center; }

        .cm tbody tr { transition: background .12s; }
        .cm tbody tr:hover { background: #fafbfc; }
        .cm tbody tr.picked { background: var(--accent-soft); }
        .cm tbody tr:last-child td { border-bottom: 0; }
        .cm .col-check { width: 44px; padding-right: 0; }
        .cm .col-num { width: 52px; color: var(--faint); font-weight: 600; }
        .cm input[type=checkbox] { width: 17px; height: 17px; accent-color: var(--accent); cursor: pointer; }

        /* customer cell */
        .cm-who { display: flex; align-items: center; gap: 12px; min-width: 220px; }
        .cm-av { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; font-size: 15px; font-weight: 700; flex: none; }
        .av-0 { background: #dff1ee; color: #0b5f58; }
        .av-1 { background: #e4e9fb; color: #3347a8; }
        .av-2 { background: #fbe6ea; color: #a3243a; }
        .av-3 { background: #fdf0d3; color: #8a5a00; }
        .av-4 { background: #ece4f8; color: #6a3fa8; }
        .av-5 { background: #e3eef8; color: #1c5c91; }
        .cm-name { font-weight: 700; line-height: 1.3; }
        .cm-mail { font-size: 12.5px; color: var(--muted); line-height: 1.3; word-break: break-all; }

        /* pills */
        .cm-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
        .cm-pill.plan { background: var(--paper); color: var(--ink); }
        .cm-pill.on { background: #e1f5e8; color: #14693a; }
        .cm-pill.off { background: var(--danger-soft); color: #a3243a; }
        .cm-pill.ok { color: #14693a; padding-left: 0; }
        .cm-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--faint); }
        .cm-dot.green { background: #16a34a; }
        .cm-dot.red { background: var(--danger); }
        .cm-none { color: var(--faint); }
        .cm-verify {
            display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px;
            font-size: 12.5px; font-weight: 600; background: var(--warn-soft); color: var(--warn); transition: filter .15s;
        }
        .cm-verify:hover { filter: brightness(.96); }

        .cm-date { white-space: nowrap; font-weight: 600; }
        .cm-time { font-size: 12.5px; color: var(--muted); font-weight: 500; }

        /* row actions */
        .cm-actions { display: flex; gap: 4px; justify-content: flex-end; }
        .cm-icon {
            width: 34px; height: 34px; display: grid; place-items: center; border-radius: 9px; border: 0;
            background: transparent; color: var(--muted); cursor: pointer; position: relative; transition: background .15s, color .15s;
        }
        .cm-icon:hover { background: var(--paper); color: var(--ink); }
        .cm-icon.danger { color: var(--danger); }
        .cm-icon.danger:hover { background: var(--danger); color: #fff; }
        .cm-icon[data-tip]::after {
            content: attr(data-tip); position: absolute; bottom: calc(100% + 6px); left: 50%; transform: translateX(-50%);
            background: var(--ink); color: #fff; font-size: 12px; font-weight: 600; padding: 4px 8px; border-radius: 6px;
            white-space: nowrap; opacity: 0; pointer-events: none; transition: opacity .12s; z-index: 5;
        }
        .cm-icon:hover::after, .cm-icon:focus-visible::after { opacity: 1; }

        /* empty */
        .cm-empty { text-align: center; padding: 64px 20px; }
        .cm-empty .ring { width: 56px; height: 56px; border-radius: 50%; background: var(--paper); display: grid; place-items: center; margin: 0 auto 14px; color: var(--faint); }
        .cm-empty .ring svg { width: 24px; height: 24px; }
        .cm-empty strong { display: block; font-size: 15px; }
        .cm-empty span { font-size: 13px; color: var(--muted); }

        .cm-foot {
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
            padding: 14px 18px; border-top: 1px solid var(--line); font-size: 13px; color: var(--muted);
        }

        /* ---------- Selection bar ---------- */
        .cm-selbar {
            position: fixed; left: 50%; bottom: 24px; transform: translate(-50%, 24px); opacity: 0; pointer-events: none;
            display: flex; align-items: center; gap: 14px; padding: 10px 12px 10px 18px; background: var(--ink); color: #fff;
            border-radius: 14px; box-shadow: 0 12px 32px rgba(23, 32, 43, .28); z-index: 50;
            transition: opacity .2s, transform .2s;
        }
        .cm-selbar.show { opacity: 1; transform: translate(-50%, 0); pointer-events: auto; }
        .cm-selbar b { font-weight: 800; }
        .cm-selbar .cm-btn { height: 34px; }
        .cm-selbar .ghost { background: transparent; border-color: rgba(255, 255, 255, .25); color: #fff; }
        .cm-selbar .ghost:hover { background: rgba(255, 255, 255, .1); }

        /* ---------- Details modal ---------- */
        .cm-modal { position: fixed; inset: 0; z-index: 100; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .cm-modal[hidden] { display: none; }
        .cm-modal-backdrop { position: absolute; inset: 0; background: rgba(23, 32, 43, .5); }
        .cm-modal-card {
            position: relative; width: 100%; max-width: 680px; max-height: calc(100vh - 40px);
            display: flex; flex-direction: column; background: var(--surface); border-radius: 16px;
            box-shadow: 0 24px 60px rgba(23, 32, 43, .3); overflow: hidden; animation: cmPop .18s ease-out;
        }
        @keyframes cmPop { from { opacity: 0; transform: translateY(10px) scale(.98); } to { opacity: 1; transform: none; } }
        .cm-modal-head { display: flex; align-items: flex-start; gap: 14px; padding: 20px 22px; border-bottom: 1px solid var(--line); }
        .cm-modal-pills { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
        .cm-modal-body { padding: 6px 22px 10px; overflow-y: auto; }
        .cm-sec { padding: 16px 0; border-bottom: 1px solid #eef1f4; }
        .cm-sec:last-child { border-bottom: 0; }
        .cm-sec h3 { font-size: 13px; font-weight: 700; color: var(--muted); margin-bottom: 12px; }
        .cm-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px 20px; }
        .cm-grid .full { grid-column: 1 / -1; }
        .cm-field dt { font-size: 12.5px; color: var(--muted); margin-bottom: 2px; }
        .cm-field dd { font-size: 14px; font-weight: 600; word-break: break-word; }
        .cm-field dd.empty { color: var(--faint); font-weight: 500; }
        .cm-field dd a { color: var(--accent); text-decoration: underline; }
        .cm-modal-foot {
            display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap;
            padding: 14px 22px; border-top: 1px solid var(--line); background: #fafbfc;
        }
        .cm-modal-foot [hidden] { display: none; }

        @media (prefers-reduced-motion: reduce) {
            .cm * { transition: none !important; animation: none !important; }
        }

        @media (hover: none) {
            .cm-icon[data-tip]::after { display: none; }
        }

        /* ---------- Tablet ---------- */
        @media (max-width: 1280px) {
            .cm-stats { grid-template-columns: repeat(3, 1fr); }
        }

        /* ---------- Mobile: rows become cards ---------- */
        @media (max-width: 768px) {
            .cm { padding: 16px 12px 96px; }

            /* header */
            .cm-head { align-items: stretch; }
            .cm-head > div { width: 100%; }
            .cm-head h1 { font-size: 22px; }
            .cm-head .cm-btn { width: 100%; justify-content: center; }

            /* stat cards: two per row, last one full width */
            .cm-stats { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .cm-stat { padding: 12px; gap: 10px; }
            .cm-stat:last-child { grid-column: 1 / -1; }
            .cm-stat-ico { width: 36px; height: 36px; border-radius: 10px; }
            .cm-stat-ico svg { width: 18px; height: 18px; }
            .cm-stat-label { font-size: 12px; }
            .cm-stat-num { font-size: 22px; }

            /* toolbar */
            .cm-search { width: 100%; }
            .cm-bar > * { width: 100%; }
            .cm-tabs { display: flex; }
            .cm-tab { flex: 1; text-align: center; }

            /* table -> cards */
            .cm-scroll { overflow-x: visible; }
            .cm table, .cm thead, .cm tbody, .cm tr, .cm td { display: block; width: 100%; min-width: 0; }

            /* keep only "select all" from the header */
            .cm thead tr { display: flex; align-items: center; padding: 10px 14px; background: #fafbfc; border-bottom: 1px solid var(--line); }
            .cm thead th { display: none; }
            .cm thead th.col-check { display: flex; align-items: center; width: auto; padding: 0; border: 0; background: transparent; }
            .cm thead th.col-check::after { content: "Select all"; margin-left: 10px; font-size: 13px; font-weight: 600; color: var(--muted); }

            .cm tbody tr { position: relative; padding: 14px 14px 12px; border-bottom: 8px solid var(--paper); }
            .cm tbody tr:last-child { border-bottom: 0; }

            .cm td {
                display: flex; align-items: center; justify-content: space-between; gap: 12px;
                padding: 9px 0; border-bottom: 1px dashed #eef1f4; text-align: left;
            }
            .cm td[data-label]::before { content: attr(data-label); flex: none; font-size: 12.5px; font-weight: 600; color: var(--muted); }
            .cm td.col-num { display: none; }
            .cm td.col-check { position: absolute; top: 16px; right: 14px; width: auto; padding: 0; border: 0; }
            .cm td.cm-main { padding: 0 34px 12px 0; border-bottom: 1px solid #eef1f4; }
            .cm td.cm-act { border-bottom: 0; padding: 12px 0 0; }
            .cm td.cm-act .cm-actions { width: 100%; justify-content: flex-start; gap: 8px; }
            .cm .cm-val { text-align: right; }
            .cm-who { min-width: 0; }

            /* bigger tap targets */
            .cm .cm-icon { width: 40px; height: 40px; background: var(--paper); }
            .cm .cm-icon.danger { background: var(--danger-soft); }
            .cm .cm-icon.danger:hover { background: var(--danger); color: #fff; }

            .cm-empty { width: 100%; }

            /* footer + pagination */
            .cm-foot { flex-direction: column; align-items: stretch; text-align: center; }
            .cm-foot nav { max-width: 100%; }

            /* selection bar */
            .cm-selbar { width: calc(100% - 24px); justify-content: space-between; }

            /* details modal becomes a bottom sheet */
            .cm-modal { padding: 0; align-items: flex-end; }
            .cm-modal-card { max-width: none; max-height: 92vh; border-radius: 18px 18px 0 0; }
            .cm-modal-head { padding: 16px; }
            .cm-modal-body { padding: 4px 16px 8px; }
            .cm-modal-foot { padding: 12px 16px; }
            .cm-modal-foot .cm-btn { flex: 1 1 100%; justify-content: center; }
        }

        @media (max-width: 560px) {
            .cm-grid { grid-template-columns: 1fr; }
        }
    </style>

    {{-- icon sprite --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <defs>
            <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></symbol>
            <symbol id="i-edit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></symbol>
            <symbol id="i-layers" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l10 5-10 5L2 7l10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></symbol>
            <symbol id="i-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 6L2 7"/></symbol>
            <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></symbol>
            <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></symbol>
            <symbol id="i-archive" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v11a2 2 0 002 2h12a2 2 0 002-2V8"/><path d="M10 12h4"/></symbol>
            <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></symbol>
            <symbol id="i-pause" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M10 15V9M14 15V9"/></symbol>
            <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></symbol>
        </defs>
    </svg>

    <div class="cm">

        {{-- Page head --}}
        <div class="cm-head">
            <div>
                <h1>Customers</h1>
                <p>Search, filter and manage everyone who has signed up.</p>
            </div>
            <a href="{{ route('admin.customers.trash') }}" class="cm-btn cm-btn-danger">
                <svg class="i"><use href="#i-trash" /></svg>
                Deleted customers
                @if (($deletedCustomers ?? 0) > 0)
                    <span class="cm-count">{{ $deletedCustomers }}</span>
                @endif
            </a>
        </div>

        {{-- Overview --}}
        <div class="cm-stats">
            <a href="{{ route('admin.customers.index', $q) }}" class="cm-stat s-total">
                <span class="cm-stat-ico"><svg class="i"><use href="#i-users" /></svg></span>
                <div>
                    <div class="cm-stat-label">Total customers</div>
                    <div class="cm-stat-num">{{ $totalCustomers ?? 0 }}</div>
                </div>
            </a>

            <a href="{{ route('admin.customers.index', $q + ['status' => 1]) }}" class="cm-stat s-active">
                <span class="cm-stat-ico"><svg class="i"><use href="#i-check" /></svg></span>
                <div>
                    <div class="cm-stat-label">Active</div>
                    <div class="cm-stat-num">{{ $activeCustomers ?? 0 }}</div>
                </div>
            </a>

            <a href="{{ route('admin.customers.index', $q + ['status' => 0]) }}" class="cm-stat s-inactive">
                <span class="cm-stat-ico"><svg class="i"><use href="#i-pause" /></svg></span>
                <div>
                    <div class="cm-stat-label">Inactive</div>
                    <div class="cm-stat-num">{{ $inactiveCustomers ?? 0 }}</div>
                </div>
            </a>

            <div class="cm-stat s-verified">
                <span class="cm-stat-ico"><svg class="i"><use href="#i-shield" /></svg></span>
                <div>
                    <div class="cm-stat-label">Email verified</div>
                    <div class="cm-stat-num">{{ $verifiedCustomers ?? 0 }}</div>
                </div>
            </div>

            <a href="{{ route('admin.customers.trash') }}" class="cm-stat s-deleted">
                <span class="cm-stat-ico"><svg class="i"><use href="#i-trash" /></svg></span>
                <div>
                    <div class="cm-stat-label">Deleted</div>
                    <div class="cm-stat-num">{{ $deletedCustomers ?? 0 }}</div>
                </div>
            </a>
        </div>

        {{-- Table --}}
        <div class="cm-panel">
            <div class="cm-bar">
                <nav class="cm-tabs" aria-label="Filter customers">
                    <a href="{{ route('admin.customers.index', $q) }}" class="cm-tab {{ $current === 'all' ? 'on' : '' }}">All</a>
                    <a href="{{ route('admin.customers.index', $q + ['status' => 1]) }}" class="cm-tab {{ $current === '1' ? 'on' : '' }}">Active</a>
                    <a href="{{ route('admin.customers.index', $q + ['status' => 0]) }}" class="cm-tab {{ $current === '0' ? 'on' : '' }}">Inactive</a>
                </nav>

                <form action="{{ route('admin.customers.index') }}" method="GET" class="cm-search" role="search">
                    @if (request()->filled('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <svg class="i"><use href="#i-search" /></svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search by name or email" aria-label="Search customers">
                </form>
            </div>

            <div class="cm-scroll">
                <table>
                    <thead>
                        <tr>
                            <th class="col-check"><input type="checkbox" id="select_all" aria-label="Select all customers"></th>
                            <th class="col-num">#</th>
                            <th>Customer</th>
                            <th class="center">Plan</th>
                            <th class="center">Status</th>
                            <th class="center">Email</th>
                            <th class="center">Joined</th>
                            <th class="center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            @php
                                $details = [
                                    'id' => $customer->id,
                                    'name' => $customer->name,
                                    'email' => $customer->email,
                                    'phone' => $customer->phone,
                                    'company_name' => $customer->company_name,
                                    'gst_number' => $customer->gst_number,
                                    'address' => $customer->address,
                                    'city' => $customer->city,
                                    'state' => $customer->state,
                                    'country' => $customer->country,
                                    'pincode' => $customer->pincode,
                                    'created_by' => $customer->created_by,
                                    'plan' => optional($customer->plan)->name,
                                    'business_type' => optional($customer->businessType)->name,
                                    'plan_mode' => $customer->plan_mode,
                                    'is_active' => (bool) $customer->is_active,
                                    'is_trial' => (bool) $customer->is_trial,
                                    'products_qr' => $customer->products_qr,
                                    'verified_at' => $customer->email_verified_at
                                        ? $customer->email_verified_at->format('d M Y, h:i A')
                                        : null,
                                    'joined_at' => $customer->created_at->format('d M Y, h:i A'),
                                    'verify_mail_url' => route('customer.sendVerificationMail', $customer->id),
                                ];
                            @endphp
                            <tr>
                                <td class="col-check">
                                    <input type="checkbox" name="select_customer[]" value="{{ $customer['id'] }}"
                                        class="customer_checkbox" aria-label="Select {{ $customer['name'] }}">
                                </td>
                                <td class="col-num">
                                    {{ $loop->iteration + ($customers->currentPage() - 1) * $customers->perPage() }}
                                </td>

                                <td class="cm-main">
                                    <div class="cm-who">
                                        <div class="cm-av av-{{ ord(strtolower(substr($customer['name'], 0, 1))) % 6 }}">
                                            {{ strtoupper(mb_substr($customer['name'], 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="cm-name">{{ $customer['name'] }}</div>
                                            <div class="cm-mail">{{ $customer['email'] }}</div>
                                        </div>
                                    </div>
                                </td>

                                <td class="center" data-label="Plan">
                                    @if (optional($customer->plan)->name)
                                        <span class="cm-pill plan">{{ $customer->plan->name }}</span>
                                    @else
                                        <span class="cm-none">No plan</span>
                                    @endif
                                </td>

                                <td class="center" data-label="Status">
                                    @if ($customer->is_active)
                                        <span class="cm-pill on"><span class="cm-dot green"></span>Active</span>
                                    @else
                                        <span class="cm-pill off"><span class="cm-dot red"></span>Inactive</span>
                                    @endif
                                </td>

                                <td class="center" data-label="Email">
                                    @if ($customer->email_verified_at)
                                        <span class="cm-pill ok"><svg class="i"><use href="#i-check" /></svg>Verified</span>
                                    @else
                                        <a href="{{ route('customer.sendVerificationMail', $customer->id) }}" class="cm-verify">
                                            <svg class="i" style="width:14px;height:14px"><use href="#i-mail" /></svg>
                                            Send verification
                                        </a>
                                    @endif
                                </td>

                                <td class="center" data-label="Joined">
                                    <div class="cm-val">
                                        <div class="cm-date">{{ $customer['created_at']->format('d M Y') }}</div>
                                        <div class="cm-time">{{ $customer['created_at']->format('h:i A') }}</div>
                                    </div>
                                </td>

                                <td class="center cm-act">
                                    <div class="cm-actions">
                                        <button type="button" class="cm-icon" data-tip="View details"
                                            aria-label="View details" data-customer="{{ json_encode($details) }}"
                                            onclick="viewCustomer(this)">
                                            <svg class="i"><use href="#i-eye" /></svg>
                                        </button>

                                        @unless ($customer->email_verified_at)
                                            <button type="button" class="cm-icon" data-tip="Verify email"
                                                aria-label="Verify email manually"
                                                onclick="verifyCustomer({{ $customer->id }}, @js($customer->name))">
                                                <svg class="i"><use href="#i-check" /></svg>
                                            </button>
                                        @endunless

                                        <a href="{{ route('admin.customers.plans', $customer->id) }}" class="cm-icon"
                                            data-tip="Plans" aria-label="View plans">
                                            <svg class="i"><use href="#i-layers" /></svg>
                                        </a>

                                        <button type="button" class="cm-icon danger" data-tip="Delete"
                                            aria-label="Delete customer"
                                            onclick="deleteCustomer({{ $customer['id'] }}, @js($customer['name']))">
                                            <svg class="i"><use href="#i-trash" /></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="cm-empty">
                                        <div class="ring"><svg class="i"><use href="#i-users" /></svg></div>
                                        <strong>No customers found</strong>
                                        <span>Try a different search term or switch the filter to All.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="cm-foot">
                <span>Showing {{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }}</span>
                {{ $customers->onEachSide(1)->links('pagination::tailwind') }}
            </div>
        </div>

        {{-- Details modal --}}
        <div class="cm-modal" id="cmModal" hidden role="dialog" aria-modal="true" aria-labelledby="mName">
            <div class="cm-modal-backdrop" onclick="closeCustomerModal()"></div>
            <div class="cm-modal-card">
                <div class="cm-modal-head">
                    <div class="cm-av" id="mAvatar" style="width:52px;height:52px;font-size:20px"></div>
                    <div style="flex:1;min-width:0">
                        <div class="cm-name" id="mName" style="font-size:18px"></div>
                        <div class="cm-mail" id="mEmail"></div>
                        <div class="cm-modal-pills" id="mPills"></div>
                    </div>
                    <button type="button" class="cm-icon" onclick="closeCustomerModal()" aria-label="Close">
                        <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M18 6L6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="cm-modal-body" id="mBody"></div>

                <div class="cm-modal-foot">
                    <a href="#" id="mSendMail" class="cm-btn" hidden>
                        <svg class="i"><use href="#i-mail" /></svg>Send verification mail
                    </a>
                    <button type="button" id="mVerify" class="cm-btn cm-btn-solid" hidden>
                        <svg class="i"><use href="#i-check" /></svg>Verify email manually
                    </button>
                    <button type="button" class="cm-btn" onclick="closeCustomerModal()">Close</button>
                </div>
            </div>
        </div>

        <form id="verifyForm" method="POST" style="display:none;">@csrf</form>

        {{-- Selection bar (appears when customers are ticked) --}}
        <div class="cm-selbar" id="selBar" role="region" aria-live="polite">
            <span><b id="selectedCount">0</b> selected</span>
            <button type="button" class="cm-btn cm-btn-solid" onclick="handleSendMail()">
                <svg class="i"><use href="#i-mail" /></svg>Send mail
            </button>
            <button type="button" class="cm-btn ghost" onclick="clearSelection()">Clear</button>
        </div>
    </div>

    <form id="deleteForm" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // ---------- Selection state (kept in localStorage) ----------
        let selectedCustomers = JSON.parse(localStorage.getItem('selectedCustomers')) || [];
        let isAllSelected = localStorage.getItem('isAllSelected') === 'true';

        function updateSelectedCount() {
            const count = isAllSelected ? {{ $customers->total() }} : selectedCustomers.length;
            document.getElementById('selectedCount').innerText = count;
            document.getElementById('selBar').classList.toggle('show', count > 0);

            document.querySelectorAll('.customer_checkbox').forEach(cb => {
                cb.closest('tr').classList.toggle('picked', cb.checked);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('.customer_checkbox');
            const selectAll = document.getElementById('select_all');

            checkboxes.forEach(cb => {
                if (isAllSelected || selectedCustomers.includes(cb.value)) cb.checked = true;

                cb.addEventListener('change', function() {
                    if (isAllSelected) {
                        isAllSelected = false;
                        localStorage.setItem('isAllSelected', 'false');
                        selectedCustomers = [];
                        selectAll.checked = false;
                    }
                    if (this.checked) {
                        if (!selectedCustomers.includes(this.value)) selectedCustomers.push(this.value);
                    } else {
                        selectedCustomers = selectedCustomers.filter(id => id !== this.value);
                    }
                    localStorage.setItem('selectedCustomers', JSON.stringify(selectedCustomers));
                    updateSelectedCount();
                });
            });

            selectAll.checked = isAllSelected;
            selectAll.addEventListener('change', function() {
                if (this.checked) {
                    isAllSelected = true;
                    localStorage.setItem('isAllSelected', 'true');
                    localStorage.removeItem('selectedCustomers');
                    selectedCustomers = [];
                    checkboxes.forEach(cb => cb.checked = true);
                } else {
                    isAllSelected = false;
                    localStorage.setItem('isAllSelected', 'false');
                    selectedCustomers = [];
                    localStorage.setItem('selectedCustomers', JSON.stringify(selectedCustomers));
                    checkboxes.forEach(cb => cb.checked = false);
                }
                updateSelectedCount();
            });

            updateSelectedCount();
        });

        function clearSelection() {
            localStorage.removeItem('selectedCustomers');
            localStorage.removeItem('isAllSelected');
            location.reload();
        }

        function handleSendMail() {
            const selected = JSON.parse(localStorage.getItem('selectedCustomers')) || [];
            const isAll = localStorage.getItem('isAllSelected') === 'true';

            if (!isAll && selected.length === 0) {
                Swal.fire({ icon: 'warning', title: 'No customer selected', text: 'Select at least one customer first.' });
                return;
            }

            let url = "{{ route('admin.customers.customer-mail') }}";
            const params = new URLSearchParams(window.location.search);
            const search = params.get('search');
            const status = params.get('status');

            if (isAll) {
                url += '?all=true';
                if (search) url += '&search=' + encodeURIComponent(search);
                else if (status) url += '&status=' + encodeURIComponent(status);
            } else {
                url += '?ids=' + selected.join(',');
            }
            window.location.href = url;
        }

        // ---------- Details modal ----------
        const cmModal = document.getElementById('cmModal');
        let modalCustomer = null;

        function pill(text, cls) {
            const s = document.createElement('span');
            s.className = 'cm-pill ' + cls;
            s.textContent = text;
            return s;
        }

        function viewCustomer(btn) {
            const c = JSON.parse(btn.dataset.customer);
            modalCustomer = c;

            const av = document.getElementById('mAvatar');
            av.textContent = (c.name || '?').charAt(0).toUpperCase();
            av.className = 'cm-av av-' + ((c.name || 'a').toLowerCase().charCodeAt(0) % 6);
            document.getElementById('mName').textContent = c.name;
            document.getElementById('mEmail').textContent = c.email;

            const pills = document.getElementById('mPills');
            pills.replaceChildren(
                pill(c.is_active ? 'Active' : 'Inactive', c.is_active ? 'on' : 'off'),
                pill(c.verified_at ? 'Email verified' : 'Email not verified', c.verified_at ? 'on' : 'off')
            );
            if (c.is_trial) pills.appendChild(pill('Trial', 'plan'));

            const sections = [
                ['Contact', [['Phone', c.phone], ['Email', c.email]]],
                ['Company', [['Company name', c.company_name], ['GST number', c.gst_number], ['Business type', c.business_type]]],
                ['Address', [['Address', c.address, 'full'], ['City', c.city], ['State', c.state], ['Country', c.country], ['Pincode', c.pincode]]],
                ['Subscription', [['Plan', c.plan], ['Plan mode', c.plan_mode], ['Trial', c.is_trial ? 'Yes' : 'No'], ['Products QR', c.products_qr, 'link']]],
                ['Account', [['Created by', c.created_by], ['Joined', c.joined_at], ['Email verified on', c.verified_at]]]
            ];

            const body = document.getElementById('mBody');
            body.replaceChildren();
            sections.forEach(([title, fields]) => {
                const sec = document.createElement('div');
                sec.className = 'cm-sec';
                const h = document.createElement('h3');
                h.textContent = title;
                const grid = document.createElement('dl');
                grid.className = 'cm-grid';

                fields.forEach(([label, value, mode]) => {
                    const box = document.createElement('div');
                    box.className = 'cm-field' + (mode === 'full' ? ' full' : '');
                    const dt = document.createElement('dt');
                    dt.textContent = label;
                    const dd = document.createElement('dd');
                    const has = value !== null && value !== undefined && value !== '';
                    if (!has) {
                        dd.className = 'empty';
                        dd.textContent = '—';
                    } else if (mode === 'link' && /^https?:\/\//i.test(value)) {
                        const a = document.createElement('a');
                        a.href = value;
                        a.target = '_blank';
                        a.rel = 'noopener';
                        a.textContent = 'Open QR';
                        dd.appendChild(a);
                    } else {
                        dd.textContent = value;
                    }
                    box.append(dt, dd);
                    grid.appendChild(box);
                });
                sec.append(h, grid);
                body.appendChild(sec);
            });

            const unverified = !c.verified_at;
            const sendBtn = document.getElementById('mSendMail');
            sendBtn.hidden = !unverified;
            sendBtn.href = c.verify_mail_url;
            document.getElementById('mVerify').hidden = !unverified;

            cmModal.hidden = false;
            document.body.style.overflow = 'hidden';
        }

        function closeCustomerModal() {
            cmModal.hidden = true;
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && !cmModal.hidden) closeCustomerModal();
        });
        document.getElementById('mVerify').addEventListener('click', () => {
            if (modalCustomer) verifyCustomer(modalCustomer.id, modalCustomer.name);
        });

        // ---------- Manual email verification ----------
        function verifyCustomer(id, name) {
            Swal.fire({
                title: 'Verify email manually?',
                text: name + "'s email will be marked as verified without sending a mail.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#0f766e',
                cancelButtonColor: '#64707d',
                confirmButtonText: 'Yes, verify',
                reverseButtons: true
            }).then(result => {
                if (!result.isConfirmed) return;
                const form = document.getElementById('verifyForm');
                form.action = "{{ url('admin/customers') }}/" + id + "/verify-email";
                form.submit();
            });
        }

        // ---------- Delete ----------
        function deleteCustomer(id, name) {
            Swal.fire({
                title: 'Delete this customer?',
                text: name + ' will move to Deleted customers. You can restore them later.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d1344a',
                cancelButtonColor: '#64707d',
                confirmButtonText: 'Delete customer',
                cancelButtonText: 'Keep',
                reverseButtons: true,
                focusCancel: true
            }).then((result) => {
                if (!result.isConfirmed) return;

                // drop the deleted id from the saved selection
                selectedCustomers = selectedCustomers.filter(x => x !== String(id));
                localStorage.setItem('selectedCustomers', JSON.stringify(selectedCustomers));

                const form = document.getElementById('deleteForm');
                form.action = "{{ url('admin/customers') }}/" + id;
                form.submit();
            });
        }
    </script>

    @if (session('success'))
        <script>
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: @js(session('success')), showConfirmButton: false, timer: 3000, backdrop: false });
        </script>
    @endif
    @if (session('error'))
        <script>
            Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: @js(session('error')), showConfirmButton: false, timer: 3000, backdrop: false });
        </script>
    @endif

@endsection