@extends('layouts.app')

@section('title', 'API & Webhooks — NCD Labs WhatsApp CRM')
@section('page_title', 'Developer API & Webhook Logs')
@section('page_subtitle', 'Connect your website or LIMS lab report system via REST API & inspect incoming Meta webhooks')

@section('content')
@if(session('new_api_key'))
<div class="alert alert-success">
    <div class="fw-bold mb-1">Copy your new API key now (shown only once):</div>
    <code class="fs-6 user-select-all">{{ session('new_api_key') }}</code>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">API Keys</div>
            <div class="card-body">
                <form method="POST" action="{{ route('developers.keys.store') }}" class="d-flex gap-2 mb-3">
                    @csrf
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Key name (e.g. LIMS Lab Reports)" required>
                    <button type="submit" class="btn btn-sm btn-ncd text-nowrap">Generate Key</button>
                </form>
                <div class="table-responsive">
                    <table class="table table-sm small mb-0">
                        <thead class="table-light"><tr><th>Name</th><th>Prefix</th><th>Status</th><th>Last Used</th><th class="text-end"></th></tr></thead>
                        <tbody>
                            @forelse($apiKeys as $k)
                                <tr>
                                    <td class="fw-semibold">{{ $k->name }}</td>
                                    <td><code>{{ $k->token_prefix }}…</code></td>
                                    <td><span class="badge {{ $k->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $k->is_active ? 'Active' : 'Revoked' }}</span></td>
                                    <td>{{ $k->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                    <td class="text-end">
                                        @if($k->is_active)
                                            <form method="POST" action="{{ route('developers.keys.revoke', $k) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-warning py-0">Revoke</button></form>
                                        @endif
                                        <form method="POST" action="{{ route('developers.keys.destroy', $k) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted text-center py-3">No API keys generated yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">REST API Quick Start</div>
            <div class="card-body small">
                <div class="fw-semibold mb-1">POST <code>{{ url('/api/v1/messages/send-template') }}</code></div>
<pre class="bg-dark text-light p-3 rounded-3 mb-2" style="font-size:11.5px;overflow-x:auto;">curl -X POST "{{ url('/api/v1/messages/send-template') }}" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "phone": "919876543210",
    "name": "Patient Name",
    "template_name": "lab_report_ready",
    "params": ["Patient Name"]
  }'</pre>
                <div class="text-muted">Also available: <code>POST /api/v1/messages/send-text</code> and <code>POST /api/v1/contacts</code></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Webhook Event Logs</span>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-1">
                <select name="event" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Events</option>
                    @foreach(['inbound', 'status', 'verify', 'error'] as $ev)
                        <option value="{{ $ev }}" @selected($eventType === $ev)>{{ ucfirst($ev) }}</option>
                    @endforeach
                </select>
            </form>
            <form method="POST" action="{{ route('developers.logs.clear') }}" onsubmit="return confirm('Clear all webhook logs?')">@csrf<button class="btn btn-sm btn-outline-danger">Clear Logs</button></form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover small mb-0">
            <thead class="table-light"><tr><th>Time</th><th>Event</th><th>Phone</th><th>Result</th><th>Payload</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at?->format('d M, h:i:s A') }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $log->event_type }}</span></td>
                        <td>{{ $log->phone ?: '—' }}</td>
                        <td><span class="badge {{ $log->processed_ok ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $log->processed_ok ? 'OK' : 'ERR' }}</span></td>
                        <td><code style="font-size:11px;">{{ \Illuminate\Support\Str::limit(json_encode($log->payload), 120) }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No webhook events logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer bg-white">{{ $logs->links() }}</div>@endif
</div>
@endsection
