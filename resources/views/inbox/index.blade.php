@extends('layouts.app')

@section('title', 'Team Inbox — NCD Labs WhatsApp CRM')
@section('page_title', 'Team Live Inbox')
@section('page_subtitle', 'Multi-agent shared WhatsApp inbox with 24h window tracking, notes & quick replies')
@section('main_class', 'p-flush')

@push('styles')
<style>
    .wa-grid { display: grid; grid-template-columns: 310px 1fr 295px; height: calc(100vh - 61px); background: #fff; }
    .wa-col-left { border-right: 1px solid #E5E9F2; display: flex; flex-direction: column; min-height: 0; }
    .wa-col-center { display: flex; flex-direction: column; min-height: 0; background: #EFEAE2; }
    .wa-col-right { border-left: 1px solid #E5E9F2; display: flex; flex-direction: column; min-height: 0; overflow-y: auto; background: #fff; }
    .wa-list { flex: 1; overflow-y: auto; }
    .wa-chat-row { display: flex; gap: 10px; padding: 12px 14px; border-bottom: 1px solid #F1F5F9; text-decoration: none; color: inherit; transition: background .12s; }
    .wa-chat-row:hover { background: #F8FAFC; }
    .wa-chat-row.active { background: #EFF6FF; border-left: 3px solid #06357A; }
    .wa-messages { flex: 1; overflow-y: auto; padding: 18px 20px; display: flex; flex-direction: column; gap: 8px; }
    .wa-bubble { max-width: 72%; padding: 8px 12px; border-radius: 12px; font-size: 0.87rem; line-height: 1.45; box-shadow: 0 1px 1px rgba(0,0,0,0.06); word-wrap: break-word; }
    .wa-bubble.in { align-self: flex-start; background: #fff; border-top-left-radius: 3px; }
    .wa-bubble.out { align-self: flex-end; background: #D9FDD3; border-top-right-radius: 3px; }
    .wa-bubble.note { align-self: center; max-width: 82%; background: #FEF3C7; border: 1px solid #FCD34D; color: #78350F; }
    .wa-bubble.fail { background: #FEE2E2; border: 1px solid #FCA5A5; }
    .wa-meta { font-size: 10.5px; color: #64748B; display: flex; align-items: center; justify-content: flex-end; gap: 4px; margin-top: 3px; }
    .wa-tick-read { color: #0284C7; }
    .wa-composer { background: #fff; border-top: 1px solid #E5E9F2; padding: 10px 14px; }
    .wa-composer.note-mode { background: #FFFBEB; }
    .wa-filter-pills { display: flex; gap: 4px; overflow-x: auto; padding: 8px 10px; border-bottom: 1px solid #F1F5F9; }
    .wa-filter-pill { font-size: 11px; padding: 3px 9px; border-radius: 999px; border: 1px solid #E2E8F0; color: #475569; text-decoration: none; white-space: nowrap; }
    .wa-filter-pill.active { background: #06357A; border-color: #06357A; color: #fff; font-weight: 600; }
    @media (max-width: 1199.98px) { .wa-grid { grid-template-columns: 280px 1fr; } .wa-col-right { display: none; } }
    @media (max-width: 767.98px) { .wa-grid { grid-template-columns: 1fr; height: auto; min-height: calc(100vh - 61px); } .wa-col-left { max-height: 280px; } .wa-messages { min-height: 360px; max-height: 55vh; } }
</style>
@endpush

@section('content')
<div class="wa-grid">
    {{-- LEFT: Conversation List --}}
    <div class="wa-col-left">
        <div class="p-2 border-bottom">
            <form method="GET" action="{{ route('inbox.index') }}" class="d-flex gap-1">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, phone, tag...">
                <select name="tag" class="form-select form-select-sm" style="max-width:96px;" onchange="this.form.submit()">
                    <option value="">All tags</option>
                    @foreach($allTags as $t)
                        <option value="{{ $t->name }}" @selected($tagFilter === $t->name)>{{ $t->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="wa-filter-pills">
            @foreach(['all' => 'All ('.$counts['all'].')', 'open' => 'Open ('.$counts['open'].')', 'unread' => 'Unread ('.$counts['unread'].')', 'mine' => 'Mine ('.$counts['mine'].')', 'unassigned' => 'Unassigned', 'resolved' => 'Resolved'] as $fk => $fl)
                <a href="{{ route('inbox.index', ['filter' => $fk, 'q' => $search, 'tag' => $tagFilter]) }}" class="wa-filter-pill {{ $filter === $fk ? 'active' : '' }}">{{ $fl }}</a>
            @endforeach
        </div>
        <div class="wa-list">
            @forelse($contacts as $c)
                <a href="{{ route('inbox.index', ['contact_id' => $c->id, 'filter' => $filter, 'q' => $search, 'tag' => $tagFilter]) }}"
                   class="wa-chat-row {{ $activeContact && $activeContact->id === $c->id ? 'active' : '' }}">
                    <div class="position-relative">
                        <span class="ncd-avatar" style="background:{{ $c->conversation_status === 'resolved' ? '#64748B' : '#06357A' }};">{{ strtoupper(substr($c->name ?: $c->phone, 0, 1)) }}</span>
                        @if($c->isWindowOpen())
                            <span class="position-absolute bottom-0 end-0 bg-success border border-white rounded-circle" style="width:10px;height:10px;" title="24h window open"></span>
                        @endif
                    </div>
                    <div class="flex-grow-1 min-width-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-truncate small">{{ $c->name ?: $c->phone }}</span>
                            <span class="text-muted" style="font-size:10.5px;">{{ $c->last_message_at?->format('d M') }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="text-muted text-truncate" style="font-size:12px;">{{ $c->last_message_preview ?: $c->phone }}</span>
                            @if($c->unread_count > 0)
                                <span class="badge rounded-pill bg-success" style="font-size:10px;">{{ $c->unread_count }}</span>
                            @endif
                        </div>
                        @if($c->assignee)
                            <div class="text-primary" style="font-size:10px;"><i class="bi bi-person-fill"></i> {{ $c->assignee->name }}</div>
                        @endif
                    </div>
                </a>
            @empty
                <div class="p-4 text-center text-muted small">No conversations match this filter.</div>
            @endforelse
        </div>
    </div>

    {{-- CENTER: Active Chat --}}
    <div class="wa-col-center">
        @if($activeContact)
            <div class="bg-white border-bottom px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="ncd-avatar" style="background:#06357A;">{{ strtoupper(substr($activeContact->name ?: $activeContact->phone, 0, 1)) }}</span>
                    <div>
                        <div class="fw-bold small lh-sm">{{ $activeContact->name ?: $activeContact->phone }}</div>
                        <div class="text-muted d-flex align-items-center gap-2" style="font-size:11px;">
                            <span>+{{ ltrim($activeContact->phone, '+') }}</span>
                            @if($activeContact->isWindowOpen())
                                <span class="badge bg-success-subtle text-success"><i class="bi bi-clock"></i> {{ $activeContact->windowRemainingLabel() }}</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis">24h Expired · Template Only</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <select id="chatAssignSelect" class="form-select form-select-sm" style="width:140px;">
                        <option value="">Unassigned</option>
                        @foreach($agents as $ag)
                            <option value="{{ $ag->id }}" @selected($activeContact->assigned_to === $ag->id)>{{ $ag->name }}</option>
                        @endforeach
                    </select>
                    <select id="chatStatusSelect" class="form-select form-select-sm" style="width:120px;">
                        <option value="open" @selected($activeContact->conversation_status === 'open')>Open</option>
                        <option value="pending" @selected($activeContact->conversation_status === 'pending')>Pending</option>
                        <option value="resolved" @selected($activeContact->conversation_status === 'resolved')>Resolved</option>
                    </select>
                </div>
            </div>

            <div class="wa-messages" id="waMessages">
                @foreach($messages as $m)
                    <div class="wa-bubble {{ $m->is_internal_note ? 'note' : ($m->direction === 'inbound' ? 'in' : ($m->status === 'failed' ? 'out fail' : 'out')) }}" data-msg-id="{{ $m->id }}">
                        @if($m->is_internal_note)
                            <div class="fw-bold mb-1" style="font-size:10.5px;"><i class="bi bi-sticky-fill me-1"></i>Internal Team Note · {{ $m->sender?->name ?? 'Agent' }}</div>
                        @endif
                        @if($m->media_url)
                            @if($m->type === 'image')
                                <a href="{{ $m->media_url }}" target="_blank"><img src="{{ $m->media_url }}" class="rounded mb-1 d-block" style="max-width:220px;max-height:220px;object-fit:cover;"></a>
                            @elseif($m->type === 'video')
                                <video src="{{ $m->media_url }}" controls class="rounded mb-1 d-block" style="max-width:240px;"></video>
                            @else
                                <a href="{{ $m->media_url }}" target="_blank" class="d-inline-flex align-items-center gap-1 small fw-semibold mb-1"><i class="bi bi-file-earmark-arrow-down"></i> {{ $m->media_filename ?: 'Download file' }}</a>
                            @endif
                        @endif
                        <div style="white-space:pre-wrap;">{{ $m->body }}</div>
                        @if($m->error_message)
                            <div class="text-danger mt-1" style="font-size:11px;"><i class="bi bi-exclamation-circle"></i> {{ $m->error_message }}</div>
                        @endif
                        <div class="wa-meta">
                            @if($m->direction === 'outbound' && !$m->is_internal_note && $m->sender)
                                <span>{{ $m->sender->name }} ·</span>
                            @endif
                            <span>{{ $m->created_at?->format('h:i A') }}</span>
                            @if($m->direction === 'outbound' && !$m->is_internal_note)
                                <span class="js-msg-tick" data-status="{{ $m->status }}">
                                    @if($m->status === 'read') <i class="bi bi-check2-all wa-tick-read"></i>
                                    @elseif($m->status === 'delivered') <i class="bi bi-check2-all"></i>
                                    @elseif($m->status === 'failed') <i class="bi bi-x-circle-fill text-danger"></i>
                                    @else <i class="bi bi-check2"></i>
                                    @endif
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="wa-composer" id="waComposer">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-success active" id="modeReplyBtn"><i class="bi bi-whatsapp me-1"></i>Reply</button>
                        <button type="button" class="btn btn-outline-warning" id="modeNoteBtn"><i class="bi bi-sticky me-1"></i>Internal Note</button>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-lightning-charge text-warning"></i> Quick</button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="max-height:240px;overflow-y:auto;">
                                @forelse($quickReplies as $qr)
                                    <li><button type="button" class="dropdown-item small js-insert-qr" data-body="{{ $qr->body }}"><strong>/{{ $qr->shortcut }}</strong> — {{ $qr->title }}</button></li>
                                @empty
                                    <li class="px-3 py-2 text-muted small">No quick replies yet.</li>
                                @endforelse
                            </ul>
                        </div>
                        <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#mediaModal"><i class="bi bi-paperclip"></i></button>
                        <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#buttonsModal" title="Send Interactive Buttons"><i class="bi bi-ui-radios-grid"></i></button>
                        <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#templateModal"><i class="bi bi-file-earmark-text"></i> Template</button>
                    </div>
                </div>
                <form id="sendTextForm" class="d-flex gap-2">
                    <textarea id="msgInput" class="form-control form-control-sm" rows="2" placeholder="Type a message... (Ctrl+Enter to send)"></textarea>
                    <button type="submit" class="btn btn-wa px-3" id="sendBtn"><i class="bi bi-send-fill"></i></button>
                </form>
            </div>
        @else
            <div class="h-100 d-flex flex-column align-items-center justify-content-center text-muted p-4">
                <i class="bi bi-chat-square-text fs-1 mb-2 opacity-50"></i>
                <div class="fw-semibold">Select a conversation to start messaging</div>
            </div>
        @endif
    </div>

    {{-- RIGHT: Contact CRM Profile --}}
    @if($activeContact)
    <div class="wa-col-right p-3">
        <div class="text-center pb-3 border-bottom mb-3">
            <span class="ncd-avatar mx-auto mb-2" style="width:52px;height:52px;font-size:1.2rem;background:#06357A;">{{ strtoupper(substr($activeContact->name ?: $activeContact->phone, 0, 1)) }}</span>
            <div class="fw-bold">{{ $activeContact->name ?: $activeContact->phone }}</div>
            <div class="text-muted small">+{{ ltrim($activeContact->phone, '+') }}</div>
            <div class="mt-2">
                <span class="badge {{ $activeContact->opted_in ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                    {{ $activeContact->opted_in ? 'Opted In' : 'Opted Out' }}
                </span>
                <span class="badge bg-light text-dark border text-capitalize">{{ $activeContact->source ?? 'manual' }}</span>
            </div>
        </div>

        <form id="contactMetaForm" class="mb-3">
            <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Full Name</label>
                <input type="text" id="metaName" class="form-control form-control-sm" value="{{ $activeContact->name }}">
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Email</label>
                <input type="email" id="metaEmail" class="form-control form-control-sm" value="{{ $activeContact->email }}">
            </div>
            <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Tags (comma-separated)</label>
                <input type="text" id="metaTags" class="form-control form-control-sm" value="{{ $activeContact->tags }}">
            </div>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="metaOpted" @checked($activeContact->opted_in)>
                <label class="form-check-label small" for="metaOpted">Marketing Opt-in</label>
            </div>
            <button type="submit" class="btn btn-sm btn-ncd w-100">Save Contact Details</button>
        </form>

        <hr class="my-3">
        <div class="fw-semibold small mb-2"><i class="bi bi-journal-text me-1"></i>CRM Notes Timeline</div>
        <form id="addNoteForm" class="mb-2">
            <textarea id="noteInput" class="form-control form-control-sm mb-1" rows="2" placeholder="Add internal note..."></textarea>
            <button type="submit" class="btn btn-sm btn-outline-secondary w-100">Add Note</button>
        </form>
        <div id="notesTimeline" class="d-flex flex-column gap-2">
            @foreach($activeContact->activityNotes as $n)
                <div class="p-2 rounded bg-light border small">
                    <div>{{ $n->note }}</div>
                    <div class="text-muted mt-1" style="font-size:10.5px;">{{ $n->user?->name ?? 'Agent' }} · {{ $n->created_at?->diffForHumans() }}</div>
                </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

@if($activeContact)
{{-- Send Template Modal --}}
<div class="modal fade" id="templateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="sendTemplateForm">
                <div class="modal-header"><h6 class="modal-title fw-bold">Send Approved Template</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Template</label>
                        <select id="tplSelect" class="form-select form-select-sm" required>
                            @foreach($templates as $t)
                                <option value="{{ $t->name }}" data-lang="{{ $t->language }}">{{ $t->name }} ({{ $t->language }} · {{ $t->category }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Variable {{ '{' }}{1{{ '}' }} (Optional)</label><input type="text" id="tplP1" class="form-control form-control-sm" value="{{ $activeContact->name }}"></div>
                    <div class="mb-2"><label class="form-label small">Variable {{ '{' }}{2{{ '}' }} (Optional)</label><input type="text" id="tplP2" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small">Header Image URL (Optional)</label><input type="url" id="tplMedia" class="form-control form-control-sm" placeholder="https://..."></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-wa">Send Template</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Send Media Modal --}}
<div class="modal fade" id="mediaModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="sendMediaForm">
                <div class="modal-header"><h6 class="modal-title fw-bold">Send Image / Document / Video</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">File (max 16MB)</label><input type="file" id="mediaFile" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Caption (Optional)</label><input type="text" id="mediaCaption" class="form-control form-control-sm"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-wa">Upload &amp; Send</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Interactive Buttons Modal --}}
<div class="modal fade" id="buttonsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="sendButtonsForm">
                <div class="modal-header"><h6 class="modal-title fw-bold">Send Interactive Reply Buttons</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">Message Body *</label><textarea id="btnBody" class="form-control form-control-sm" rows="3" required></textarea></div>
                    <div class="mb-2"><label class="form-label small">Button 1 *</label><input type="text" id="btn1" class="form-control form-control-sm" maxlength="20" placeholder="e.g. Book Test" required></div>
                    <div class="mb-2"><label class="form-label small">Button 2</label><input type="text" id="btn2" class="form-control form-control-sm" maxlength="20" placeholder="e.g. Call Us"></div>
                    <div class="mb-2"><label class="form-label small">Button 3</label><input type="text" id="btn3" class="form-control form-control-sm" maxlength="20" placeholder="e.g. Lab Hours"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-wa">Send Buttons</button></div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@if($activeContact)
@push('scripts')
<script>
(function() {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const msgBox = document.getElementById('waMessages');
    let noteMode = false;
    let lastId = {{ $messages->last()?->id ?? 0 }};

    function scrollBottom() { if (msgBox) msgBox.scrollTop = msgBox.scrollHeight; }
    scrollBottom();

    function tickHtml(status) {
        if (status === 'read') return '<i class="bi bi-check2-all wa-tick-read"></i>';
        if (status === 'delivered') return '<i class="bi bi-check2-all"></i>';
        if (status === 'failed') return '<i class="bi bi-x-circle-fill text-danger"></i>';
        return '<i class="bi bi-check2"></i>';
    }

    function appendMsg(m) {
        if (document.querySelector('[data-msg-id="' + m.id + '"]')) return;
        const div = document.createElement('div');
        div.className = 'wa-bubble ' + (m.is_internal_note ? 'note' : (m.direction === 'inbound' ? 'in' : (m.status === 'failed' ? 'out fail' : 'out')));
        div.dataset.msgId = m.id;
        let html = '';
        if (m.is_internal_note) html += '<div class="fw-bold mb-1" style="font-size:10.5px;"><i class="bi bi-sticky-fill me-1"></i>Internal Team Note</div>';
        if (m.media_url && m.type === 'image') html += '<a href="' + m.media_url + '" target="_blank"><img src="' + m.media_url + '" class="rounded mb-1 d-block" style="max-width:220px;"></a>';
        const bodyEl = document.createElement('div');
        bodyEl.style.whiteSpace = 'pre-wrap';
        bodyEl.textContent = m.body || '';
        html += bodyEl.outerHTML;
        if (m.error_message) {
            const err = document.createElement('div');
            err.className = 'text-danger mt-1';
            err.style.fontSize = '11px';
            err.textContent = m.error_message;
            html += err.outerHTML;
        }
        const t = new Date(m.created_at || Date.now()).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        html += '<div class="wa-meta"><span>' + t + '</span>' + (m.direction === 'outbound' && !m.is_internal_note ? '<span class="js-msg-tick" data-status="' + m.status + '">' + tickHtml(m.status) + '</span>' : '') + '</div>';
        div.innerHTML = html;
        msgBox.appendChild(div);
        if (m.id > lastId) lastId = m.id;
        scrollBottom();
    }

    document.getElementById('modeReplyBtn')?.addEventListener('click', function() {
        noteMode = false;
        this.classList.add('active');
        document.getElementById('modeNoteBtn').classList.remove('active');
        document.getElementById('waComposer').classList.remove('note-mode');
        document.getElementById('msgInput').placeholder = 'Type a WhatsApp reply...';
    });
    document.getElementById('modeNoteBtn')?.addEventListener('click', function() {
        noteMode = true;
        this.classList.add('active');
        document.getElementById('modeReplyBtn').classList.remove('active');
        document.getElementById('waComposer').classList.add('note-mode');
        document.getElementById('msgInput').placeholder = 'Write an internal note (only visible to your team)...';
    });

    document.querySelectorAll('.js-insert-qr').forEach(b => b.addEventListener('click', () => {
        const inp = document.getElementById('msgInput');
        inp.value = b.dataset.body || '';
        inp.focus();
    }));

    document.getElementById('msgInput')?.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            document.getElementById('sendTextForm').requestSubmit();
        }
    });

    document.getElementById('sendTextForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const inp = document.getElementById('msgInput');
        const body = inp.value.trim();
        if (!body) return;
        const btn = document.getElementById('sendBtn');
        btn.disabled = true;
        const res = await fetch('{{ route('inbox.send-text', $activeContact) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ body, is_internal_note: noteMode })
        });
        const data = await res.json();
        btn.disabled = false;
        if (data.message) appendMsg(data.message);
        if (data.ok) { inp.value = ''; } else { ncdToast(data.error || 'Failed to send', 'danger'); }
    });

    document.getElementById('sendTemplateForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const sel = document.getElementById('tplSelect');
        const opt = sel.options[sel.selectedIndex];
        const res = await fetch('{{ route('inbox.send-template', $activeContact) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                template_name: sel.value,
                language: opt?.dataset.lang || 'en',
                params: [document.getElementById('tplP1').value, document.getElementById('tplP2').value],
                header_media_url: document.getElementById('tplMedia').value || null
            })
        });
        const data = await res.json();
        if (data.message) appendMsg(data.message);
        bootstrap.Modal.getInstance(document.getElementById('templateModal'))?.hide();
        ncdToast(data.ok ? 'Template sent!' : (data.error || 'Failed'), data.ok ? 'success' : 'danger');
    });

    document.getElementById('sendMediaForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('file', document.getElementById('mediaFile').files[0]);
        fd.append('caption', document.getElementById('mediaCaption').value);
        const res = await fetch('{{ route('inbox.send-media', $activeContact) }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd
        });
        const data = await res.json();
        if (data.message) appendMsg(data.message);
        bootstrap.Modal.getInstance(document.getElementById('mediaModal'))?.hide();
        ncdToast(data.ok ? 'Media sent!' : (data.error || 'Failed'), data.ok ? 'success' : 'danger');
    });

    document.getElementById('sendButtonsForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const buttons = ['btn1', 'btn2', 'btn3'].map(id => document.getElementById(id).value.trim()).filter(Boolean);
        const res = await fetch('{{ route('inbox.send-buttons', $activeContact) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ body: document.getElementById('btnBody').value.trim(), buttons })
        });
        const data = await res.json();
        if (data.message) appendMsg(data.message);
        bootstrap.Modal.getInstance(document.getElementById('buttonsModal'))?.hide();
        ncdToast(data.ok ? 'Interactive buttons sent!' : (data.error || 'Failed'), data.ok ? 'success' : 'danger');
    });

    async function saveMeta(payload) {
        const res = await fetch('{{ route('inbox.meta', $activeContact) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (res.ok) ncdToast('Updated!');
    }

    document.getElementById('chatAssignSelect')?.addEventListener('change', e => saveMeta({ assigned_to: e.target.value || null }));
    document.getElementById('chatStatusSelect')?.addEventListener('change', e => saveMeta({ conversation_status: e.target.value }));
    document.getElementById('contactMetaForm')?.addEventListener('submit', e => {
        e.preventDefault();
        saveMeta({
            name: document.getElementById('metaName').value,
            email: document.getElementById('metaEmail').value,
            tags: document.getElementById('metaTags').value,
            opted_in: document.getElementById('metaOpted').checked
        });
    });

    document.getElementById('addNoteForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const inp = document.getElementById('noteInput');
        if (!inp.value.trim()) return;
        const res = await fetch('{{ route('inbox.notes', $activeContact) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ note: inp.value.trim() })
        });
        const data = await res.json();
        if (data.ok && data.note) {
            const box = document.createElement('div');
            box.className = 'p-2 rounded bg-light border small';
            box.innerHTML = '<div></div><div class="text-muted mt-1" style="font-size:10.5px;">Just now</div>';
            box.firstChild.textContent = data.note.note;
            document.getElementById('notesTimeline').prepend(box);
            inp.value = '';
        }
    });

    setInterval(async () => {
        try {
            const res = await fetch('{{ route('inbox.poll', $activeContact) }}?after_id=' + lastId);
            const data = await res.json();
            (data.messages || []).forEach(appendMsg);
            (data.statuses || []).forEach(s => {
                const tick = document.querySelector('[data-msg-id="' + s.id + '"] .js-msg-tick');
                if (tick && tick.dataset.status !== s.status) {
                    tick.dataset.status = s.status;
                    tick.innerHTML = tickHtml(s.status);
                }
            });
        } catch (e) {}
    }, 4500);
})();
</script>
@endpush
@endif
