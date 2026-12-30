@extends('layouts.app')

@section('title', 'Campaign Report — ' . $campaign->name)
@section('page_title', $campaign->name)
@section('page_subtitle', 'Template: ' . $campaign->template_name . ' · Launched ' . $campaign->created_at?->format('d M Y, h:i A'))

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('campaigns.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i>Back to Campaigns</a>
    <div class="d-flex gap-2">
        @if($campaign->status === 'sending' && $queuedCount > 0)
            <form method="POST" action="{{ route('campaigns.stop', $campaign) }}" onsubmit="return confirm('Stop sending remaining queued contacts?')">
                @csrf
                <button class="btn btn-sm btn-danger fw-semibold"><i class="bi bi-stop-circle me-1"></i>Stop Sending</button>
            </form>
        @endif
        @if($campaign->status !== 'sending' && $campaign->failed_count > 0)
            <form method="POST" action="{{ route('campaigns.retry', $campaign) }}" onsubmit="return confirm('Retry failed recipients (skips any already sent phone)?')">
                @csrf
                <button class="btn btn-sm btn-warning fw-semibold"><i class="bi bi-arrow-repeat me-1"></i>Retry {{ $campaign->failed_count }} Failed</button>
            </form>
        @endif
        <a href="{{ route('campaigns.export', $campaign) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i>Export CSV Report</a>
    </div>
</div>

@if($campaign->status === 'sending' && $queuedCount > 0)
<div class="card border-primary mb-4" id="campProgressCard">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold text-primary">
                <span class="spinner-border spinner-border-sm me-2" role="status"></span>
                Sending campaign (each unique contact receives <strong>1 message only</strong>)...
            </div>
            <span class="badge bg-primary" id="campProgPct">0%</span>
        </div>
        <div class="progress" style="height: 10px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" id="campProgBar" style="width: 0%;"></div>
        </div>
        <div class="small text-muted mt-2" id="campProgText">
            {{ $queuedCount }} queued · {{ $campaign->sent_count }} sent · {{ $campaign->failed_count }} failed
        </div>
    </div>
</div>
@elseif($campaign->status === 'completed')
<div class="alert alert-success small d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <span><strong>Campaign completed!</strong> Each unique contact was processed once. Final delivery report is shown below.</span>
</div>
@elseif($campaign->status === 'cancelled')
<div class="alert alert-warning small d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <span><strong>Campaign stopped.</strong> Remaining queued contacts were cancelled and will not receive further messages.</span>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Unique Contacts</div><div class="fs-4 fw-bold" id="statTotal">{{ $campaign->total_recipients }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Sent</div><div class="fs-4 fw-bold text-info" id="statSent">{{ $campaign->sent_count }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Delivered</div><div class="fs-4 fw-bold text-success" id="statDelivered">{{ $campaign->delivered_count }}</div><small class="text-muted">{{ $campaign->deliveryRate() }}%</small></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Read</div><div class="fs-4 fw-bold text-primary" id="statRead">{{ $campaign->read_count }}</div><small class="text-muted">{{ $campaign->readRate() }}%</small></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Replied</div><div class="fs-4 fw-bold text-dark" id="statReplied">{{ $campaign->replied_count }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 text-center"><div class="text-muted small">Failed</div><div class="fs-4 fw-bold text-danger" id="statFailed">{{ $campaign->failed_count }}</div></div></div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
        <span>Final Recipient Report ({{ $recipients->total() }} rows)</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name/phone...">
            <select name="status" class="form-select form-select-sm" style="width:140px;">
                <option value="">All Statuses</option>
                @foreach(['queued', 'processing', 'sent', 'delivered', 'read', 'replied', 'failed'] as $st)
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
                            'queued', 'processing' => 'bg-warning-subtle text-warning-emphasis',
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

@if($campaign->status === 'sending' && $queuedCount > 0)
@push('scripts')
<script>
(function () {
    const endpoint = @json(route('campaigns.send-batch', $campaign));
    const csrf = @json(csrf_token());
    let running = false;

    async function runNextBatch() {
        if (running) return;
        running = true;

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await res.json();

            const bar = document.getElementById('campProgBar');
            const pct = document.getElementById('campProgPct');
            const txt = document.getElementById('campProgText');
            if (bar) bar.style.width = (data.percent || 0) + '%';
            if (pct) pct.textContent = (data.percent || 0) + '%';
            if (txt) txt.textContent = `${data.queued} queued · ${data.sent} sent · ${data.failed} failed`;

            const sSent = document.getElementById('statSent');
            const sFailed = document.getElementById('statFailed');
            if (sSent) sSent.textContent = data.sent;
            if (sFailed) sFailed.textContent = data.failed;

            if (data.done) {
                window.location.reload();
                return;
            }

            running = false;
            setTimeout(runNextBatch, 250);
        } catch (err) {
            running = false;
            const txt = document.getElementById('campProgText');
            if (txt) txt.textContent = 'Connection paused — refresh page to see latest progress.';
        }
    }

    runNextBatch();
})();
</script>
@endpush
@endif
