@extends('layouts.app')

@section('title', 'Campaign Report — ' . $campaign->name)
@section('page_title', $campaign->name)
@section('page_subtitle', 'Template: ' . $campaign->template_name . ' · Launched ' . $campaign->created_at?->format('d M Y, h:i A'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('campaigns.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i>Back to Campaigns</a>
    <div class="d-flex gap-2">
        @if($campaign->failed_count > 0)
            <form method="POST" action="{{ route('campaigns.retry', $campaign) }}" onsubmit="return confirm('Retry all failed recipients?')">
                @csrf
                <button class="btn btn-sm btn-warning fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Retry {{ $campaign->failed_count }} Failed</button>
            </form>
        @endif
        <a href="{{ route('campaigns.export', $campaign) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV Report</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Total</div><div class="fs-4 fw-bold">{{ $campaign->total_recipients }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Sent</div><div class="fs-4 fw-bold text-info">{{ $campaign->sent_count }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Delivered</div><div class="fs-4 fw-bold text-success">{{ $campaign->delivered_count }}</div><small class="text-muted">{{ $campaign->deliveryRate() }}%</small></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Read</div><div class="fs-4 fw-bold text-primary">{{ $campaign->read_count }}</div><small class="text-muted">{{ $campaign->readRate() }}%</small></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Replied</div><div class="fs-4 fw-bold text-dark">{{ $campaign->replied_count }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Failed</div><div class="fs-4 fw-bold text-danger">{{ $campaign->failed_count }}</div></div></div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <span>Recipient Breakdown</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name/phone...">
            <select name="status" class="form-select form-select-sm" style="width:130px;">
                <option value="">All Statuses</option>
                @foreach(['sent', 'delivered', 'read', 'replied', 'failed'] as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Sent</th>
                    <th>Delivered</th>
                    <th>Read</th>
                    <th>Error</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recipients as $r)
                    @php
                        $sc = match($r->status) {
                            'read', 'replied' => 'bg-primary-subtle text-primary',
                            'delivered' => 'bg-success-subtle text-success',
                            'failed' => 'bg-danger-subtle text-danger',
                            default => 'bg-light text-dark border',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $r->name ?: '—' }}</td>
                        <td><code>+{{ ltrim($r->phone, '+') }}</code></td>
                        <td><span class="badge {{ $sc }} text-capitalize">{{ $r->status }}</span></td>
                        <td>{{ $r->sent_at?->format('d M, h:i A') ?? '—' }}</td>
                        <td>{{ $r->delivered_at?->format('d M, h:i A') ?? '—' }}</td>
                        <td>{{ $r->read_at?->format('d M, h:i A') ?? '—' }}</td>
                        <td class="text-danger">{{ $r->error_message ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No recipients found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($recipients->hasPages())
        <div class="card-footer bg-white">{{ $recipients->links() }}</div>
    @endif
</div>
@endsection
