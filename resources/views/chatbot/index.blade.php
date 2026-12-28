@extends('layouts.app')

@section('title', 'Chatbot & Flows — NCD Labs WhatsApp CRM')
@section('page_title', 'Chatbot, Auto-Replies & Flows')
@section('page_subtitle', 'Automate replies with keywords, interactive buttons, templates, flows & business hours')

@section('content')
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabRules">Keyword Rules ({{ $rules->count() }})</button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabFlows">Conversation Flows ({{ $flows->count() }})</button></li>
    <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabAuto">Auto-Replies &amp; Hours</button></li>
</ul>

<div class="tab-content">
    {{-- TAB 1: Keyword Rules --}}
    <div class="tab-pane fade show active" id="tabRules">
        <div class="card mb-4">
            <div class="card-header">Add Keyword Chatbot Rule</div>
            <div class="card-body">
                <form method="POST" action="{{ route('chatbot.rules.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label small fw-semibold">Rule Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Lab Timings" required></div>
                        <div class="col-md-3"><label class="form-label small fw-semibold">Keywords (comma-separated)</label><input type="text" name="keywords" class="form-control form-control-sm" placeholder="timing, hours, open"></div>
                        <div class="col-md-2"><label class="form-label small fw-semibold">Match Type</label><select name="match_type" class="form-select form-select-sm"><option value="contains">Contains</option><option value="exact">Exact</option></select></div>
                        <div class="col-md-2"><label class="form-label small fw-semibold">Reply Type</label><select name="reply_type" class="form-select form-select-sm"><option value="text">Text</option><option value="buttons">Interactive Buttons</option><option value="template">Template</option><option value="media">Image + Caption</option></select></div>
                        <div class="col-md-2"><label class="form-label small fw-semibold">Priority</label><input type="number" name="priority" class="form-control form-control-sm" value="10" min="1" max="100"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Reply Text *</label><textarea name="reply_text" class="form-control form-control-sm" rows="2" required placeholder="Our lab is open Mon–Sat, 7 AM to 8 PM."></textarea></div>
                        <div class="col-md-3"><label class="form-label small">Buttons (comma-sep, max 3)</label><input type="text" name="buttons_raw" class="form-control form-control-sm" placeholder="Book Test, Call Lab"></div>
                        <div class="col-md-3"><label class="form-label small">Template / Image URL (Optional)</label><input type="text" name="template_name" class="form-control form-control-sm mb-1" placeholder="Template name"><input type="url" name="media_url" class="form-control form-control-sm" placeholder="https:// image URL"></div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center">
                            <div class="d-flex gap-3">
                                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label small">Active</label></div>
                                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_fallback" value="1"><label class="form-check-label small">Fallback (when nothing matches)</label></div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-ncd px-4">Add Rule</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Rule</th><th>Keywords</th><th>Type</th><th>Hits</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $r)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $r->name }} @if($r->is_fallback)<span class="badge bg-warning-subtle text-warning-emphasis ms-1">Fallback</span>@endif</div>
                                    <div class="text-muted text-truncate" style="max-width:260px;font-size:11px;">{{ $r->reply_text }}</div>
                                </td>
                                <td><code>{{ $r->keywords ?: '—' }}</code> <span class="text-muted">({{ $r->match_type }})</span></td>
                                <td><span class="badge bg-light text-dark border text-capitalize">{{ $r->reply_type ?? 'text' }}</span></td>
                                <td>{{ $r->hit_count ?? 0 }}</td>
                                <td><span class="badge {{ $r->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $r->is_active ? 'Active' : 'Paused' }}</span></td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('chatbot.rules.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Delete rule?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No chatbot rules configured yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: Multi-Step Flows --}}
    <div class="tab-pane fade" id="tabFlows">
        <div class="card mb-4">
            <div class="card-header">Create Multi-Step Flow</div>
            <div class="card-body">
                <form method="POST" action="{{ route('chatbot.flows.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label small fw-semibold">Flow Name *</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Home Sample Collection" required></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">Trigger Keyword *</label><input type="text" name="trigger_keyword" class="form-control form-control-sm" placeholder="home collection" required></div>
                        <div class="col-md-4"><label class="form-label small">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Step 1 Message *</label><textarea name="step_1_text" class="form-control form-control-sm" rows="2" required placeholder="Welcome! Which test package are you looking for?"></textarea><input type="text" name="step_1_buttons" class="form-control form-control-sm mt-1" placeholder="Optional buttons: Full Body, Thyroid, CBC"></div>
                        <div class="col-md-6"><label class="form-label small">Step 2 Message (Optional)</label><textarea name="step_2_text" class="form-control form-control-sm" rows="2" placeholder="Please share your preferred date & address."></textarea><input type="text" name="step_2_buttons" class="form-control form-control-sm mt-1" placeholder="Optional buttons"></div>
                        <div class="col-12"><button class="btn btn-sm btn-wa px-4">Create Flow</button></div>
                    </div>
                </form>
            </div>
        </div>
        <div class="row g-3">
            @forelse($flows as $f)
                <div class="col-md-6">
                    <div class="card p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold">{{ $f->name }}</div>
                                <small class="text-muted">Trigger: <code>{{ $f->trigger_keyword }}</code> · {{ $f->runs_count }} runs</small>
                            </div>
                            <span class="badge {{ $f->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $f->is_active ? 'Active' : 'Paused' }}</span>
                        </div>
                        @foreach((array)$f->steps_json as $si => $st)
                            <div class="bg-light rounded p-2 mb-1 small"><strong>Step {{ $si + 1 }}:</strong> {{ $st['text'] ?? '' }}</div>
                        @endforeach
                        <div class="mt-2 d-flex gap-2">
                            <form method="POST" action="{{ route('chatbot.flows.toggle', $f) }}">@csrf<button class="btn btn-sm btn-outline-secondary py-0">{{ $f->is_active ? 'Pause' : 'Enable' }}</button></form>
                            <form method="POST" action="{{ route('chatbot.flows.destroy', $f) }}" onsubmit="return confirm('Delete flow?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0">Delete</button></form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="card p-4 text-center text-muted small">No automation flows yet.</div></div>
            @endforelse
        </div>
    </div>

    {{-- TAB 3: Auto-Replies & Business Hours --}}
    <div class="tab-pane fade" id="tabAuto">
        <div class="card">
            <div class="card-header">Welcome, Out-of-Office &amp; Working Hours</div>
            <div class="card-body">
                <form method="POST" action="{{ route('chatbot.auto-replies') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="welcome_enabled" value="1" @checked($settings['welcome_enabled'] === '1')>
                                <label class="form-check-label fw-semibold small">Enable First-Time Welcome Message</label>
                            </div>
                            <textarea name="welcome_message" class="form-control form-control-sm" rows="3">{{ $settings['welcome_message'] }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="ooo_enabled" value="1" @checked($settings['ooo_enabled'] === '1')>
                                <label class="form-check-label fw-semibold small">Enable Out-of-Office Auto-Reply</label>
                            </div>
                            <textarea name="ooo_message" class="form-control form-control-sm" rows="3">{{ $settings['ooo_message'] }}</textarea>
                        </div>
                        <div class="col-12"><hr class="my-1"></div>
                        <div class="col-md-4">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="working_hours_enabled" value="1" @checked($settings['working_hours_enabled'] === '1')>
                                <label class="form-check-label fw-semibold small">Enforce Working Hours</label>
                            </div>
                        </div>
                        <div class="col-md-4"><label class="form-label small">Opens At</label><input type="time" name="working_hours_start" class="form-control form-control-sm" value="{{ $settings['working_hours_start'] }}"></div>
                        <div class="col-md-4"><label class="form-label small">Closes At</label><input type="time" name="working_hours_end" class="form-control form-control-sm" value="{{ $settings['working_hours_end'] }}"></div>
                        <div class="col-12"><button type="submit" class="btn btn-sm btn-ncd px-4">Save Auto-Replies</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
