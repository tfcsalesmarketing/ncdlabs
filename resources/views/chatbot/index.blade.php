@extends('layouts.app')

@section('title', 'Chatbot & Auto-Reply — NCD Labs WhatsApp CRM')

@section('content')
<h4 class="fw-bold mb-3">Chatbot Rules, Welcome &amp; Away Messages</h4>

{{-- Welcome & Away Messages --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Welcome &amp; Away Auto-Replies</div>
    <div class="card-body">
        <form action="{{ route('chatbot.auto-replies') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="welcome_enabled" value="1" id="welcomeEnabled" {{ $auto['welcome_enabled'] ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold small" for="welcomeEnabled">Enable Welcome Message (First Contact)</label>
                    </div>
                    <textarea name="welcome_message" rows="3" class="form-control form-control-sm">{{ $auto['welcome_message'] }}</textarea>
                </div>

                <div class="col-md-6">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="away_enabled" value="1" id="awayEnabled" {{ $auto['away_enabled'] ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold small" for="awayEnabled">Enable Away Message (Outside Business Hours)</label>
                    </div>
                    <textarea name="away_message" rows="3" class="form-control form-control-sm mb-2">{{ $auto['away_message'] }}</textarea>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-0">Hours Start</label>
                            <input type="time" name="business_hours_start" class="form-control form-control-sm" value="{{ $auto['business_hours_start'] }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-0">Hours End</label>
                            <input type="time" name="business_hours_end" class="form-control form-control-sm" value="{{ $auto['business_hours_end'] }}">
                        </div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm mt-3 px-4 fw-semibold">Save Auto-Replies</button>
        </form>
    </div>
</div>

{{-- Add Keyword Rule --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Add Keyword Chatbot Rule</div>
    <div class="card-body">
        <form action="{{ route('chatbot.rules.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Rule Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Lab Report Inquiry" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Keywords (comma-separated) *</label>
                    <input type="text" name="keywords" class="form-control form-control-sm" placeholder="report, result, pdf" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Match Type</label>
                    <select name="match_type" class="form-select form-select-sm">
                        <option value="contains">Contains</option>
                        <option value="exact">Exact</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Priority</label>
                    <input type="number" name="priority" class="form-control form-control-sm" value="10" min="0" max="999">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Reply Message *</label>
                    <textarea name="reply_text" rows="2" class="form-control form-control-sm" placeholder="Please share your Patient ID or registered mobile number to fetch your report." required></textarea>
                </div>
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ruleActiveNew" checked>
                        <label class="form-check-label small" for="ruleActiveNew">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">Add Rule</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Existing Rules --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Active &amp; Saved Rules ({{ $rules->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Rule</th>
                    <th>Keywords</th>
                    <th>Match</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rules as $rule)
                    <tr>
                        <td class="fw-semibold">{{ $rule->name }}</td>
                        <td><code>{{ $rule->keywords }}</code></td>
                        <td>{{ ucfirst($rule->match_type) }}</td>
                        <td>{{ $rule->priority }}</td>
                        <td><span class="badge {{ $rule->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $rule->is_active ? 'Active' : 'Paused' }}</span></td>
                        <td class="text-end">
                            <form action="{{ route('chatbot.rules.destroy', $rule) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this rule?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No chatbot rules added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
