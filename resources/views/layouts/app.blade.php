<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NCD Labs WhatsApp CRM')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --ncd-navy: #06357A;
            --ncd-navy-dark: #042556;
            --ncd-emerald: #16A34A;
            --ncd-bg: #F4F6FA;
            --ncd-border: #E5E9F2;
            --ncd-text: #0F172A;
            --ncd-muted: #64748B;
        }
        * { box-sizing: border-box; }
        body { background: var(--ncd-bg); font-family: 'Inter', system-ui, -apple-system, sans-serif; color: var(--ncd-text); font-size: 0.9rem; overflow-x: clip; }
        .ncd-shell { display: flex; min-height: 100vh; }
        .ncd-sidebar { width: 252px; background: linear-gradient(180deg, #06357A 0%, #031B42 100%); color: #fff; flex-shrink: 0; position: sticky; top: 0; height: 100vh; overflow-y: auto; display: flex; flex-direction: column; }
        .ncd-nav-group { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(255,255,255,0.45); font-weight: 700; padding: 14px 18px 4px; }
        .ncd-sidebar .nav-link { color: rgba(255,255,255,0.82); padding: 9px 14px; border-radius: 10px; margin: 2px 10px; font-size: 0.87rem; font-weight: 500; display: flex; align-items: center; gap: 10px; transition: background .15s, color .15s; }
        .ncd-sidebar .nav-link i { font-size: 1rem; width: 20px; text-align: center; }
        .ncd-sidebar .nav-link:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .ncd-sidebar .nav-link.active { background: rgba(255,255,255,0.18); color: #fff; font-weight: 600; box-shadow: inset 3px 0 0 #22C55E; }
        .ncd-content-wrap { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .ncd-topbar { background: #fff; border-bottom: 1px solid var(--ncd-border); padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px; position: sticky; top: 0; z-index: 20; }
        .ncd-main { flex: 1; padding: 22px 24px; min-width: 0; }
        .ncd-main.p-flush { padding: 0; }
        .card { border: 1px solid var(--ncd-border); border-radius: 14px; box-shadow: 0 1px 3px rgba(15,23,42,0.03); }
        .card-header { background: #fff; border-bottom: 1px solid var(--ncd-border); font-weight: 600; padding: 14px 18px; border-radius: 14px 14px 0 0 !important; }
        .btn-ncd { background: var(--ncd-navy); border-color: var(--ncd-navy); color: #fff; }
        .btn-ncd:hover { background: var(--ncd-navy-dark); border-color: var(--ncd-navy-dark); color: #fff; }
        .btn-wa { background: #16A34A; border-color: #16A34A; color: #fff; }
        .btn-wa:hover { background: #15803D; border-color: #15803D; color: #fff; }
        .btn-primary { background-color: var(--ncd-navy); border-color: var(--ncd-navy); }
        .btn-primary:hover { background-color: var(--ncd-navy-dark); border-color: var(--ncd-navy-dark); }
        .ncd-avatar { width: 34px; height: 34px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.78rem; color: #fff; flex-shrink: 0; }
        .ncd-pill-live { font-size: 0.74rem; padding: 5px 10px; border-radius: 999px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .ncd-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
        @media (max-width: 991.98px) {
            .ncd-main { padding: 14px; }
            .ncd-topbar { padding: 10px 14px; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $navUnread = 0;
    $waConnected = false;
    try {
        $navUnread = \App\Models\Contact::where('unread_count', '>', 0)->count();
        $waConnected = \App\Models\Setting::getValue('phone_number_id', '') !== '' && \App\Models\Setting::getValue('access_token', '') !== '';
    } catch (\Throwable $e) {}
@endphp

<div class="offcanvas offcanvas-start text-white d-lg-none" tabindex="-1" id="ncdMobileSidebar" style="background:linear-gradient(180deg, #06357A 0%, #031B42 100%);width:260px;">
    <div class="offcanvas-header border-bottom border-white border-opacity-10">
        <div class="d-flex align-items-center gap-2">
            <img src="{{ asset('images/logo.jpg') }}" alt="NCD Labs" class="rounded bg-white p-1" style="width:30px;height:30px;object-fit:contain;">
            <span class="fw-bold">NCD Laboratories</span>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column ncd-sidebar" style="width:100%;height:auto;position:static;">
        @include('partials.sidebar-links', ['navUnread' => $navUnread])
    </div>
</div>

<div class="ncd-shell">
    <aside class="ncd-sidebar d-none d-lg-flex">
        <div class="px-3 py-3 border-bottom border-white border-opacity-10 d-flex align-items-center gap-2">
            <img src="{{ asset('images/logo.jpg') }}" alt="NCD Labs" class="rounded bg-white p-1" style="width:38px;height:38px;object-fit:contain;">
            <div>
                <div class="fw-bold fs-6 lh-sm">NCD Laboratories</div>
                <div class="text-white-50" style="font-size:11px;">WhatsApp Business CRM</div>
            </div>
        </div>
        @include('partials.sidebar-links', ['navUnread' => $navUnread])
    </aside>

    <div class="ncd-content-wrap">
        <header class="ncd-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#ncdMobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h6 class="mb-0 fw-bold">@yield('page_title', 'Dashboard')</h6>
                    @hasSection('page_subtitle')
                        <div class="text-muted" style="font-size:11.5px;">@yield('page_subtitle')</div>
                    @endif
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('settings.index') }}" class="text-decoration-none d-none sm-block d-sm-inline-flex">
                    @if($waConnected)
                        <span class="ncd-pill-live bg-success-subtle text-success border border-success-subtle">
                            <span class="ncd-dot bg-success"></span> API Connected
                        </span>
                    @else
                        <span class="ncd-pill-live bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                            <span class="ncd-dot bg-warning"></span> Setup API
                        </span>
                    @endif
                </a>
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border rounded-pill d-flex align-items-center gap-2 pe-3 ps-1 py-1" data-bs-toggle="dropdown">
                        <span class="ncd-avatar" style="width:28px;height:28px;font-size:11px;background:{{ auth()->user()->avatar_color ?? '#06357A' }};">{{ auth()->user()->initials() }}</span>
                        <span class="small fw-semibold d-none d-md-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                            <div class="text-muted" style="font-size:11px;">{{ ucfirst(auth()->user()->role ?? 'admin') }} · {{ auth()->user()->email }}</div>
                        </li>
                        <li><a class="dropdown-item small" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        <li><a class="dropdown-item small" href="{{ route('developers.index') }}"><i class="bi bi-code-slash me-2"></i>API &amp; Webhooks</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item small text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="ncd-main @yield('main_class')">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show small mb-3" role="alert">
                    <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show small mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger small mb-3">
                    <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="ncdToastContainer" style="z-index:2000;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
window.ncdToast = function (msg, type) {
    const c = document.getElementById('ncdToastContainer');
    if (!c) return;
    const bg = type === 'danger' ? 'text-bg-danger' : (type === 'warning' ? 'text-bg-warning' : 'text-bg-success');
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0 ' + bg;
    el.innerHTML = '<div class="d-flex"><div class="toast-body small"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
    el.querySelector('.toast-body').textContent = msg;
    c.appendChild(el);
    const t = new bootstrap.Toast(el, { delay: 3200 });
    t.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
};
</script>
@stack('scripts')
</body>
</html>
