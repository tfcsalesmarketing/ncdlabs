@extends('layouts.app')

@section('title', 'Dashboard — NCD Labs WhatsApp CRM')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0">Dashboard</h4>
        <small class="text-muted">NCD Laboratories WhatsApp Cloud API Overview</small>
    </div>
    @if(!$stats['is_configured'])
        <a href="{{ route('settings.index') }}" class="btn btn-warning btn-sm fw-semibold">
            <i class="bi bi-exclamation-triangle me-1"></i> Configure WhatsApp API
        </a>
    @else
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
            <i class="bi bi-check-circle me-1"></i> Cloud API Connected
        </span>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Total Contacts</div>
            <div class="fs-3 fw-bold">{{ $stats['contacts'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Unread Chats</div>
            <div class="fs-3 fw-bold text-success">{{ $stats['unread_chats'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Messages Today</div>
            <div class="fs-3 fw-bold">{{ $stats['messages_today'] }}</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm p-3">
            <div class="text-muted small">Templates / Campaigns</div>
            <div class="fs-3 fw-bold">{{ $stats['templates'] }} / {{ $stats['campaigns'] }}</div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>Recent Conversations</span>
        <a href="{{ route('inbox.index') }}" class="btn btn-sm btn-outline-success">Open Inbox</a>
    </div>
    <div class="list-group list-group-flush">
        @forelse($recentContacts as $c)
            <a href="{{ route('inbox.index', ['contact_id' => $c->id]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold">{{ $c->name ?: $c->phone }}</div>
                    <div class="small text-muted">{{ $c->phone }}</div>
                </div>
                <div class="text-end">
                    @if($c->unread_count > 0)
                        <span class="badge bg-success rounded-pill">{{ $c->unread_count }}</span>
                    @endif
                    <div class="small text-muted">{{ $c->last_message_at?->diffForHumans() ?? 'No messages' }}</div>
                </div>
            </a>
        @empty
            <div class="p-4 text-center text-muted small">No conversations yet. Add a contact or connect your Meta Webhook.</div>
        @endforelse
    </div>
</div>
@endsection
