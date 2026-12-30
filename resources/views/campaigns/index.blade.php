@extends('layouts.app')

@section('title', 'Campaigns — NCD Labs WhatsApp CRM')
@section('page_title', 'Broadcast Campaigns')
@section('page_subtitle', 'Send targeted WhatsApp template broadcasts with live delivery, read & reply analytics')

@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-megaphone me-1 text-primary"></i>Create New Broadcast Campaign</span>
        <span class="badge bg-success-subtle text-success">{{ number_format($optedInCount) }} opted-in contacts</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('campaigns.store') }}" id="launchCampaignForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Campaign Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Health Checkup Promo Jan" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Approved Template *</label>
                    <select name="template_name" id="campTplSel" class="form-select form-select-sm" required>
                        @forelse($templates as $t)
                            <option value="{{ $t->name }}" data-lang="{{ $t->language }}">{{ $t->name }} ({{ $t->language }} · {{ $t->category }})</option>
                        @empty
                            <option value="">No approved templates — sync first</option>
                        @endforelse
                    </select>
                    <input type="hidden" name="language" id="campLangInput" value="{{ $templates->first()?->language ?? 'en' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Target Audience</label>
                    <select name="target_type" id="campTargetType" class="form-select form-select-sm">
                        <option value="all">All Opted-in Contacts ({{ $optedInCount }})</option>
                        <option value="tags">Filter by Tag(s)</option>
                    </select>
                </div>
                <div class="col-md-4 d-none" id="campTagsWrap">
                    <label class="form-label small fw-semibold">Target Tags (comma-separated)</label>
                    <input type="text" name="target_tags" class="form-control form-control-sm" placeholder="VIP, Corporate" list="tagDatalist">
                    <datalist id="tagDatalist">@foreach($tags as $t)<option value="{{ $t->name }}">@endforeach</datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Variable &#123;&#123;1&#125;&#125; <span class="text-muted">(use {name}, {phone})</span></label>
                    <input type="text" name="param_1" class="form-control form-control-sm" placeholder="{name}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Variable &#123;&#123;2&#125;&#125; (Optional)</label>
                    <input type="text" name="param_2" class="form-control form-control-sm" placeholder="Custom text">
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Header Image URL (Optional)</label>
                    <input type="url" name="header_media_url" class="form-control form-control-sm" placeholder="https://...">
                </div>
                <div class="col-12">
                    <button type="submit" id="launchCampaignBtn" class="btn btn-sm btn-wa px-4 fw-semibold"><i class="bi bi-send me-1"></i>Launch Broadcast</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">Campaign History &amp; Analytics</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Campaign</th>
                    <th>Audience</th>
                    <th>Recipients</th>
                    <th>Sent</th>
                    <th>Delivered</th>
                    <th>Read</th>
                    <th>Replied</th>
                    <th>Failed</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th class="text-end">Report</th>
                </tr>
            </thead>
            <tbody>
                @forelse($campaigns as $camp)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $camp->name }}</div>
                            <div class="text-muted" style="font-size:11px;">{{ $camp->template_name }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $camp->target_type === 'tags' ? ($camp->target_tags ?: 'Tags') : 'All' }}</span></td>
                        <td>{{ $camp->total_recipients }}</td>
                        <td>{{ $camp->sent_count }}</td>
                        <td class="text-success fw-semibold">{{ $camp->delivered_count }} ({{ $camp->deliveryRate() }}%)</td>
                        <td class="text-primary fw-semibold">{{ $camp->read_count }} ({{ $camp->readRate() }}%)</td>
                        <td>{{ $camp->replied_count }}</td>
                        <td class="text-danger fw-semibold">{{ $camp->failed_count }}</td>
                        <td>{{ $camp->created_at?->format('d M Y, h:i A') }}</td>
                        <td>
                            <span class="badge {{ $camp->status === 'completed' ? 'bg-success-subtle text-success' : ($camp->status === 'sending' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary') }} text-capitalize">{{ $camp->status }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('campaigns.show', $camp) }}" class="btn btn-sm btn-outline-primary py-0">Full Report</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">No campaigns launched yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('campTplSel')?.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (opt) document.getElementById('campLangInput').value = opt.dataset.lang || 'en';
});
document.getElementById('campTargetType')?.addEventListener('change', function() {
    document.getElementById('campTagsWrap')?.classList.toggle('d-none', this.value !== 'tags');
});
document.getElementById('launchCampaignForm')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('launchCampaignBtn');
    if (btn?.dataset.submitted === '1') {
        e.preventDefault();
        return;
    }
    if (!confirm('Send this broadcast campaign once to every unique contact?')) {
        e.preventDefault();
        return;
    }
    if (btn) {
        btn.dataset.submitted = '1';
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Launching...';
    }
});
</script>
@endpush
