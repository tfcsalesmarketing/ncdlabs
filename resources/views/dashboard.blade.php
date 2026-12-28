@extends('layouts.app')

@section('title', 'Dashboard — NCD Labs WhatsApp CRM')
@section('page_title', 'Overview Dashboard')
@section('page_subtitle', 'Real-time WhatsApp messaging, campaigns & agent performance')

@section('content')
@if(!$apiConfigured)
<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 border-warning-subtle">
    <div class="small">
        <strong><i class="bi bi-plug me-1"></i>Meta WhatsApp Cloud API not connected yet.</strong>
        Add your Phone Number ID, WABA ID, and Permanent Access Token to start sending messages.
    </div>
    <a href="{{ route('settings.index') }}" class="btn btn-sm btn-dark">Configure API</a>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2 col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Contacts</span>
                <span class="badge bg-primary-subtle text-primary p-2"><i class="bi bi-people"></i></span>
            </div>
            <div class="fs-4 fw-bold">{{ number_format($totalContacts) }}</div>
            <div class="text-muted" style="font-size:11.5px;">{{ $optInRate }}% opted in</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Open Chats</span>
                <span class="badge bg-success-subtle text-success p-2"><i class="bi bi-chat-dots"></i></span>
            </div>
            <div class="fs-4 fw-bold">{{ number_format($openChats) }}</div>
            <div class="text-muted" style="font-size:11.5px;">{{ $unreadChats }} unread</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Sent</span>
                <span class="badge bg-info-subtle text-info p-2"><i class="bi bi-send"></i></span>
            </div>
            <div class="fs-4 fw-bold">{{ number_format($totalSent) }}</div>
            <div class="text-muted" style="font-size:11.5px;">{{ number_format($totalInbound) }} received</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Delivered</span>
                <span class="badge bg-success-subtle text-success p-2"><i class="bi bi-check2-all"></i></span>
            </div>
            <div class="fs-4 fw-bold">{{ $deliveryRate }}%</div>
            <div class="text-muted" style="font-size:11.5px;">{{ number_format($totalDelivered) }} msgs</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Read Rate</span>
                <span class="badge bg-primary-subtle text-primary p-2"><i class="bi bi-eye"></i></span>
            </div>
            <div class="fs-4 fw-bold">{{ $readRate }}%</div>
            <div class="text-muted" style="font-size:11.5px;">{{ number_format($totalRead) }} read</div>
        </div>
    </div>
    <div class="col-6 col-xl-2 col-md-4">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Automation</span>
                <span class="badge bg-warning-subtle text-warning-emphasis p-2"><i class="bi bi-robot"></i></span>
            </div>
            <div class="fs-4 fw-bold">{{ $activeRules }}</div>
            <div class="text-muted" style="font-size:11.5px;">{{ $approvedTemplates }} approved tpls</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Message Volume (Last 14 Days)</span>
                <span class="badge bg-light text-muted border fw-normal">Live Analytics</span>
            </div>
            <div class="card-body">
                <canvas id="ncdVolumeChart" height="105"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Delivery Funnel</div>
            <div class="card-body d-flex flex-column justify-content-center">
                <canvas id="ncdStatusChart" height="185"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Conversations</span>
                <a href="{{ route('inbox.index') }}" class="btn btn-sm btn-outline-secondary py-0">Open Inbox</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($recentContacts as $c)
                    <a href="{{ route('inbox.index', ['contact_id' => $c->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
                        <span class="ncd-avatar" style="background:#06357A;">{{ strtoupper(substr($c->name ?: $c->phone, 0, 1)) }}</span>
                        <div class="flex-grow-1 min-width-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold text-truncate">{{ $c->name ?: $c->phone }}</span>
                                <small class="text-muted ms-2">{{ $c->last_message_at?->diffForHumans(null, true) }}</small>
                            </div>
                            <div class="small text-muted text-truncate">{{ $c->last_message_preview ?: $c->phone }}</div>
                        </div>
                        @if($c->unread_count > 0)
                            <span class="badge rounded-pill bg-success">{{ $c->unread_count }}</span>
                        @endif
                    </a>
                @empty
                    <div class="p-4 text-center text-muted small">No conversations yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Broadcast Campaigns</span>
                <a href="{{ route('campaigns.index') }}" class="btn btn-sm btn-outline-secondary py-0">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Campaign</th>
                            <th>Sent</th>
                            <th>Delivered</th>
                            <th>Read</th>
                            <th class="text-end">Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentCampaigns as $camp)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $camp->name }}</div>
                                    <div class="text-muted" style="font-size:11px;">{{ $camp->template_name }}</div>
                                </td>
                                <td>{{ $camp->sent_count }}/{{ $camp->total_recipients }}</td>
                                <td><span class="text-success fw-semibold">{{ $camp->deliveryRate() }}%</span></td>
                                <td><span class="text-primary fw-semibold">{{ $camp->readRate() }}%</span></td>
                                <td class="text-end"><a href="{{ route('campaigns.show', $camp) }}" class="btn btn-sm btn-light border py-0">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No campaigns sent yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('ncdVolumeChart'), {
    type: 'line',
    data: {
        labels: @json($chartLabels),
        datasets: [
            {
                label: 'Outbound',
                data: @json($chartOutbound),
                borderColor: '#06357A',
                backgroundColor: 'rgba(6,53,122,0.08)',
                fill: true,
                tension: 0.35
            },
            {
                label: 'Inbound',
                data: @json($chartInbound),
                borderColor: '#16A34A',
                backgroundColor: 'rgba(22,163,74,0.08)',
                fill: true,
                tension: 0.35
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});

new Chart(document.getElementById('ncdStatusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Read', 'Delivered', 'Sent', 'Failed'],
        datasets: [{
            data: [{{ $totalRead }}, {{ max(0, $totalDelivered - $totalRead) }}, {{ max(0, $totalSent - $totalDelivered - $totalFailed) }}, {{ $totalFailed }}],
            backgroundColor: ['#06357A', '#16A34A', '#94A3B8', '#DC2626'],
            borderWidth: 0
        }]
    },
    options: { responsive: true, cutout: '68%', plugins: { legend: { position: 'bottom' } } }
});
</script>
@endpush
