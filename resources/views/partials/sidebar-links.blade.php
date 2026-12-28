<nav class="nav flex-column flex-grow-1 pb-3">
    <div class="ncd-nav-group">Workspace</div>
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
    </a>
    <a class="nav-link {{ request()->routeIs('inbox.*') ? 'active' : '' }}" href="{{ route('inbox.index') }}">
        <i class="bi bi-chat-left-text"></i><span class="flex-grow-1">Team Inbox</span>
        @if(($navUnread ?? 0) > 0)
            <span class="badge rounded-pill bg-success">{{ $navUnread }}</span>
        @endif
    </a>

    <div class="ncd-nav-group">Audience</div>
    <a class="nav-link {{ request()->routeIs('contacts.*') ? 'active' : '' }}" href="{{ route('contacts.index') }}">
        <i class="bi bi-people"></i><span>Contacts &amp; Tags</span>
    </a>

    <div class="ncd-nav-group">Broadcast</div>
    <a class="nav-link {{ request()->routeIs('campaigns.*') ? 'active' : '' }}" href="{{ route('campaigns.index') }}">
        <i class="bi bi-megaphone"></i><span>Campaigns</span>
    </a>
    <a class="nav-link {{ request()->routeIs('templates.*') ? 'active' : '' }}" href="{{ route('templates.index') }}">
        <i class="bi bi-file-earmark-richtext"></i><span>Templates</span>
    </a>

    <div class="ncd-nav-group">Automation</div>
    <a class="nav-link {{ request()->routeIs('chatbot.*') ? 'active' : '' }}" href="{{ route('chatbot.index') }}">
        <i class="bi bi-robot"></i><span>Chatbot &amp; Flows</span>
    </a>
    <a class="nav-link {{ request()->routeIs('quick-replies.*') ? 'active' : '' }}" href="{{ route('quick-replies.index') }}">
        <i class="bi bi-lightning-charge"></i><span>Quick Replies</span>
    </a>

    <div class="ncd-nav-group">System</div>
    <a class="nav-link {{ request()->routeIs('team.*') ? 'active' : '' }}" href="{{ route('team.index') }}">
        <i class="bi bi-person-badge"></i><span>Team &amp; Agents</span>
    </a>
    <a class="nav-link {{ request()->routeIs('developers.*') ? 'active' : '' }}" href="{{ route('developers.index') }}">
        <i class="bi bi-code-slash"></i><span>API &amp; Webhooks</span>
    </a>
    <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
        <i class="bi bi-gear"></i><span>Settings</span>
    </a>

    <div class="mt-auto px-3 pt-3 border-top border-white border-opacity-10">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light w-100 rounded-3">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </button>
        </form>
    </div>
</nav>
