<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'NCD Labs WhatsApp CRM')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --ncd-navy: #06357A; --ncd-navy-dark: #042556; }
        body { background: #f2f5fa; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
        .ncd-sidebar { width: 245px; min-height: 100vh; background: linear-gradient(180deg, #06357A 0%, #042556 100%); color: #ffffff; flex-shrink: 0; }
        .ncd-sidebar .nav-link { color: rgba(255,255,255,0.82); padding: 10px 16px; border-radius: 8px; margin: 2px 10px; font-size: 0.92rem; display: flex; align-items: center; gap: 10px; }
        .ncd-sidebar .nav-link:hover, .ncd-sidebar .nav-link.active { background: rgba(255,255,255,0.16); color: #ffffff; font-weight: 600; }
        .ncd-main { flex: 1; min-width: 0; padding: 24px; }
        @media (max-width: 991.98px) {
            .ncd-main { padding: 14px; }
        }
        .btn-success, .btn-primary { background-color: #06357A !important; border-color: #06357A !important; }
        .btn-success:hover, .btn-primary:hover { background-color: #042556 !important; border-color: #042556 !important; }
        .btn-outline-success { color: #06357A !important; border-color: #06357A !important; }
        .btn-outline-success:hover { background-color: #06357A !important; color: #ffffff !important; }
        .text-success { color: #06357A !important; }
        .list-group-item.active { background-color: #06357A !important; border-color: #06357A !important; }
    </style>
</head>
<body>
{{-- Mobile Top Navbar --}}
<nav class="navbar navbar-dark d-lg-none px-3 py-2" style="background:#06357A;">
    <div class="d-flex align-items-center gap-2">
        <img src="{{ asset('images/logo.jpg') }}" alt="NCD Laboratories" class="rounded bg-white p-1" style="width:32px;height:32px;object-fit:contain;">
        <span class="navbar-brand mb-0 fw-bold fs-6">NCD Laboratories</span>
    </div>
    <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#ncdMobileSidebar" aria-label="Menu">
        <i class="bi bi-list fs-5"></i>
    </button>
</nav>

{{-- Mobile Offcanvas Sidebar --}}
<div class="offcanvas offcanvas-start text-white d-lg-none" tabindex="-1" id="ncdMobileSidebar" style="background:linear-gradient(180deg, #06357A 0%, #042556 100%);width:250px;">
    <div class="offcanvas-header border-bottom border-white border-opacity-10">
        <h6 class="offcanvas-title fw-bold">NCD Laboratories</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0 py-2 ncd-sidebar" style="width:100%;min-height:auto;">
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('inbox.*') ? 'active' : '' }}" href="{{ route('inbox.index') }}"><i class="bi bi-chat-dots"></i> Live Inbox</a>
            <a class="nav-link {{ request()->routeIs('contacts.*') ? 'active' : '' }}" href="{{ route('contacts.index') }}"><i class="bi bi-people"></i> Contacts</a>
            <a class="nav-link {{ request()->routeIs('templates.*') ? 'active' : '' }}" href="{{ route('templates.index') }}"><i class="bi bi-file-earmark-text"></i> Templates</a>
            <a class="nav-link {{ request()->routeIs('campaigns.*') ? 'active' : '' }}" href="{{ route('campaigns.index') }}"><i class="bi bi-megaphone"></i> Campaigns</a>
            <a class="nav-link {{ request()->routeIs('chatbot.*') ? 'active' : '' }}" href="{{ route('chatbot.index') }}"><i class="bi bi-robot"></i> Chatbot &amp; Auto-Reply</a>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}"><i class="bi bi-gear"></i> API &amp; Settings</a>
        </nav>
        <div class="mt-auto px-3 pt-3 border-top border-white border-opacity-10">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light w-100"><i class="bi bi-box-arrow-right me-1"></i> Logout</button>
            </form>
        </div>
    </div>
</div>

<div class="d-flex">
    <aside class="ncd-sidebar d-none d-lg-flex flex-column py-3">
        <div class="px-3 pb-3 mb-2 border-bottom border-white border-opacity-10 d-flex align-items-center gap-2">
            <img src="{{ asset('images/logo.jpg') }}" alt="NCD Laboratories" class="rounded bg-white p-1" style="width:38px;height:38px;object-fit:contain;">
            <div>
                <div class="fw-bold fs-6 lh-sm">NCD Laboratories</div>
                <div class="small text-white-50" style="font-size:11px;">WhatsApp Business CRM</div>
            </div>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link {{ request()->routeIs('inbox.*') ? 'active' : '' }}" href="{{ route('inbox.index') }}"><i class="bi bi-chat-dots"></i> Live Inbox</a>
            <a class="nav-link {{ request()->routeIs('contacts.*') ? 'active' : '' }}" href="{{ route('contacts.index') }}"><i class="bi bi-people"></i> Contacts</a>
            <a class="nav-link {{ request()->routeIs('templates.*') ? 'active' : '' }}" href="{{ route('templates.index') }}"><i class="bi bi-file-earmark-text"></i> Templates</a>
            <a class="nav-link {{ request()->routeIs('campaigns.*') ? 'active' : '' }}" href="{{ route('campaigns.index') }}"><i class="bi bi-megaphone"></i> Campaigns</a>
            <a class="nav-link {{ request()->routeIs('chatbot.*') ? 'active' : '' }}" href="{{ route('chatbot.index') }}"><i class="bi bi-robot"></i> Chatbot &amp; Auto-Reply</a>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}"><i class="bi bi-gear"></i> API &amp; Settings</a>
        </nav>
        <div class="mt-auto px-3 pt-3 border-top border-white border-opacity-10">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light w-100"><i class="bi bi-box-arrow-right me-1"></i> Logout</button>
            </form>
        </div>
    </aside>

    <main class="ncd-main">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
