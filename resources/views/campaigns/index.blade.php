@extends('layouts.app')

@section('title', 'Campaigns — NCD Labs WhatsApp CRM')

@section('content')
<h4 class="fw-bold mb-3">Broadcast Campaigns</h4>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Send New Campaign (to {{ $optedInCount }} opted-in contacts)</div>
    <div class="card-body">
        <form action="{{ route('campaigns.store') }}" method="POST">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Campaign Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Health Checkup Offer" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Approved Template *</label>
                    <select name="template_name" class="form-select form-select-sm" required>
                        @forelse($templates as $tpl)
                            <option value="{{ $tpl->name }}">{{ $tpl->name }} ({{ $tpl->language }})</option>
                        @empty
                            <option value="">No approved templates — sync first</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Language</label>
                    <input type="text" name="language" class="form-control form-control-sm" value="en">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">Send Now</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Campaign</th>
                    <th>Template</th>
                    <th>Recipients</th>
                    <th>Sent</th>
                    <th>Failed</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($campaigns as $camp)
                    <tr>
                        <td class="fw-semibold">{{ $camp->name }}</td>
                        <td>{{ $camp->template_name }}</td>
                        <td>{{ $camp->total_recipients }}</td>
                        <td class="text-success fw-semibold">{{ $camp->sent_count }}</td>
                        <td class="text-danger">{{ $camp->failed_count }}</td>
                        <td class="text-muted">{{ $camp->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No campaigns sent yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
