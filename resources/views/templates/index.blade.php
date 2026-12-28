@extends('layouts.app')

@section('title', 'Templates — NCD Labs WhatsApp CRM')
@section('page_title', 'WhatsApp Message Templates')
@section('page_subtitle', 'Sync, create with live preview, and submit templates to Meta')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-1">
        <a href="{{ route('templates.index') }}" class="btn btn-sm {{ !$status ? 'btn-ncd' : 'btn-light border' }}">All</a>
        @foreach(['APPROVED', 'PENDING', 'REJECTED'] as $st)
            <a href="{{ route('templates.index', ['status' => $st]) }}" class="btn btn-sm {{ strtoupper($status) === $st ? 'btn-ncd' : 'btn-light border' }}">{{ ucfirst(strtolower($st)) }}</a>
        @endforeach
    </div>
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('templates.sync') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>Sync from Meta</button>
        </form>
        <button class="btn btn-sm btn-wa" data-bs-toggle="modal" data-bs-target="#createTplModal"><i class="bi bi-plus-lg me-1"></i>New Template</button>
    </div>
</div>

<div class="row g-3">
    @forelse($templates as $t)
        @php
            $comps = collect($t->components_json ?? []);
            $header = $comps->firstWhere('type', 'HEADER');
            $body = $comps->firstWhere('type', 'BODY');
            $footer = $comps->firstWhere('type', 'FOOTER');
            $buttons = $comps->firstWhere('type', 'BUTTONS')['buttons'] ?? [];
            $stClass = match($t->status) {
                'APPROVED' => 'bg-success-subtle text-success',
                'PENDING' => 'bg-warning-subtle text-warning-emphasis',
                default => 'bg-danger-subtle text-danger',
            };
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 d-flex flex-column">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="fw-bold small">{{ $t->name }}</div>
                        <div class="text-muted" style="font-size:11px;">{{ $t->category }} · {{ $t->language }}</div>
                    </div>
                    <span class="badge {{ $stClass }}">{{ $t->status }}</span>
                </div>
                <div class="card-body flex-grow-1" style="background:#EFEAE2;">
                    <div class="bg-white rounded-3 p-3 shadow-sm small">
                        @if($header && !empty($header['text']))
                            <div class="fw-bold mb-1">{{ $header['text'] }}</div>
                        @endif
                        <div style="white-space:pre-wrap;">{{ $body['text'] ?? 'No body preview.' }}</div>
                        @if($footer && !empty($footer['text']))
                            <div class="text-muted mt-2" style="font-size:11px;">{{ $footer['text'] }}</div>
                        @endif
                        @if($buttons)
                            <hr class="my-2">
                            @foreach($buttons as $btn)
                                <div class="text-center text-primary fw-semibold py-1" style="font-size:12px;">{{ $btn['text'] ?? 'Button' }}</div>
                            @endforeach
                        @endif
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2 py-2">
                    <form method="POST" action="{{ route('templates.destroy', $t) }}" onsubmit="return confirm('Delete this template locally?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i> Delete</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card p-5 text-center text-muted">
                <i class="bi bi-file-earmark-text fs-1 mb-2 opacity-50"></i>
                <div>No templates yet. Click <strong>Sync from Meta</strong> or create a new template.</div>
            </div>
        </div>
    @endforelse
</div>

{{-- Create Template Modal with Live Preview --}}
<div class="modal fade" id="createTplModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('templates.store') }}">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Create WhatsApp Template</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Name (lowercase_underscore) *</label>
                                    <input type="text" name="name" class="form-control form-control-sm" pattern="[a-z0-9_]+" placeholder="lab_report_ready" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Category *</label>
                                    <select name="category" class="form-select form-select-sm" required>
                                        <option value="UTILITY">Utility</option>
                                        <option value="MARKETING">Marketing</option>
                                        <option value="AUTHENTICATION">Auth</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Language</label>
                                    <input type="text" name="language" class="form-control form-control-sm" value="en" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small">Header Text (Optional)</label>
                                    <input type="text" name="header_text" id="prevHeaderIn" class="form-control form-control-sm" maxlength="60" placeholder="e.g. NCD Laboratories Update">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Body Text * <span class="text-muted fw-normal">(use &#123;&#123;1&#125;&#125;, &#123;&#123;2&#125;&#125; for variables)</span></label>
                                    <textarea name="body_text" id="prevBodyIn" class="form-control form-control-sm" rows="4" required placeholder="Hello &#123;&#123;1&#125;&#125;, your lab report is now ready!"></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small">Footer Text (Optional)</label>
                                    <input type="text" name="footer_text" id="prevFooterIn" class="form-control form-control-sm" maxlength="60" placeholder="Reply STOP to unsubscribe">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Quick Reply Button 1</label>
                                    <input type="text" name="button_1_text" class="form-control form-control-sm" maxlength="25" placeholder="Download Report">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Quick Reply Button 2</label>
                                    <input type="text" name="button_2_text" class="form-control form-control-sm" maxlength="25" placeholder="Book Home Visit">
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small">URL Button Text</label>
                                    <input type="text" name="button_url_text" class="form-control form-control-sm" maxlength="25" placeholder="Visit Website">
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label small">URL</label>
                                    <input type="url" name="button_url" class="form-control form-control-sm" placeholder="https://ncdlabs.in">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="small fw-semibold mb-2 text-muted">Live WhatsApp Preview</div>
                            <div class="rounded-4 p-3 h-100" style="background:#EFEAE2;">
                                <div class="bg-white rounded-3 p-3 shadow-sm small">
                                    <div class="fw-bold mb-1" id="prevHeaderOut"></div>
                                    <div style="white-space:pre-wrap;" id="prevBodyOut">Your message preview will appear here...</div>
                                    <div class="text-muted mt-2" style="font-size:11px;" id="prevFooterOut"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-wa">Submit to Meta</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('prevHeaderIn')?.addEventListener('input', e => document.getElementById('prevHeaderOut').textContent = e.target.value);
document.getElementById('prevBodyIn')?.addEventListener('input', e => document.getElementById('prevBodyOut').textContent = e.target.value || 'Your message preview will appear here...');
document.getElementById('prevFooterIn')?.addEventListener('input', e => document.getElementById('prevFooterOut').textContent = e.target.value);
</script>
@endpush
