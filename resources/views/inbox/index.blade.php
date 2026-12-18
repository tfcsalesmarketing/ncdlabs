@extends('layouts.app')

@section('title', 'Live Inbox — NCD Labs WhatsApp CRM')

@section('content')
<div class="card border-0 shadow-sm overflow-hidden" style="min-height: 520px; height: calc(100vh - 90px);">
    <div class="row g-0 h-100">
        {{-- Left: Contacts List --}}
        <div class="col-md-4 col-lg-3 border-end h-100 d-flex flex-column bg-white">
            <div class="p-3 border-bottom fw-semibold">Conversations ({{ $contacts->count() }})</div>
            <div class="list-group list-group-flush overflow-auto flex-grow-1">
                @forelse($contacts as $c)
                    <a href="{{ route('inbox.index', ['contact_id' => $c->id]) }}"
                       class="list-group-item list-group-item-action {{ $activeContact && $activeContact->id === $c->id ? 'active' : '' }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-truncate">{{ $c->name ?: $c->phone }}</span>
                            @if($c->unread_count > 0)
                                <span class="badge bg-success rounded-pill">{{ $c->unread_count }}</span>
                            @endif
                        </div>
                        <small class="{{ $activeContact && $activeContact->id === $c->id ? 'text-white-50' : 'text-muted' }}">{{ $c->phone }}</small>
                    </a>
                @empty
                    <div class="p-3 text-muted small">No contacts yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Right: Chat Window --}}
        <div class="col-md-8 col-lg-9 h-100 d-flex flex-column" style="background: #efeae2;">
            @if($activeContact)
                <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">{{ $activeContact->name ?: $activeContact->phone }}</div>
                        <div class="small text-muted">{{ $activeContact->phone }}</div>
                    </div>
                    @if($templates->isNotEmpty())
                        <div class="d-flex gap-2">
                            <select id="waTemplateSelect" class="form-select form-select-sm" style="width:auto;">
                                @foreach($templates as $tpl)
                                    <option value="{{ $tpl->name }}" data-lang="{{ $tpl->language }}">{{ $tpl->name }} ({{ $tpl->language }})</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-success" id="waSendTemplateBtn">Send Template</button>
                        </div>
                    @endif
                </div>

                <div class="flex-grow-1 overflow-auto p-3" id="waChatMessages">
                    @foreach($messages as $m)
                        <div class="d-flex mb-2 {{ $m->direction === 'outbound' ? 'justify-content-end' : 'justify-content-start' }}" data-msg-id="{{ $m->id }}">
                            <div class="p-2 px-3 rounded-3 shadow-sm small" style="max-width: 72%; background: {{ $m->direction === 'outbound' ? '#d9fdd3' : '#ffffff' }};">
                                <div>{{ $m->body }}</div>
                                <div class="text-muted text-end mt-1" style="font-size: 10px;">
                                    {{ $m->created_at?->format('H:i') }}
                                    @if($m->direction === 'outbound')
                                        · {{ ucfirst($m->status) }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form id="waSendTextForm" class="p-3 bg-white border-top d-flex gap-2">
                    <input type="text" id="waTextInput" class="form-control" placeholder="Type a WhatsApp message..." required>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-send"></i></button>
                </form>
            @else
                <div class="m-auto text-center text-muted">
                    <i class="bi bi-chat-dots fs-1 d-block mb-2"></i>
                    Select a conversation or add a contact to start messaging.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@if($activeContact)
@push('scripts')
<script>
(function() {
    const csrf = '{{ csrf_token() }}';
    const chatBox = document.getElementById('waChatMessages');
    if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

    function appendMsg(m) {
        const div = document.createElement('div');
        div.className = 'd-flex mb-2 ' + (m.direction === 'outbound' ? 'justify-content-end' : 'justify-content-start');
        div.dataset.msgId = m.id;
        div.innerHTML = `<div class="p-2 px-3 rounded-3 shadow-sm small" style="max-width:72%;background:${m.direction === 'outbound' ? '#d9fdd3' : '#ffffff'};"><div></div><div class="text-muted text-end mt-1" style="font-size:10px;">${m.status || 'sent'}</div></div>`;
        div.querySelector('div > div').textContent = m.body;
        chatBox.appendChild(div);
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    document.getElementById('waSendTextForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const input = document.getElementById('waTextInput');
        const body = input.value.trim();
        if (!body) return;
        input.value = '';
        const res = await fetch(@json(route('inbox.send-text', $activeContact)), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ body })
        });
        const data = await res.json();
        if (data.message) appendMsg(data.message);
        if (!res.ok && data.error) alert(data.error);
    });

    document.getElementById('waSendTemplateBtn')?.addEventListener('click', async () => {
        const sel = document.getElementById('waTemplateSelect');
        const opt = sel.options[sel.selectedIndex];
        const res = await fetch(@json(route('inbox.send-template', $activeContact)), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ template_name: sel.value, language: opt.dataset.lang || 'en' })
        });
        const data = await res.json();
        if (data.message) appendMsg(data.message);
        if (!res.ok && data.error) alert(data.error);
    });

    setInterval(async () => {
        const last = chatBox.querySelector('[data-msg-id]:last-child');
        const afterId = last ? last.dataset.msgId : 0;
        const res = await fetch(@json(route('inbox.poll', $activeContact)) + '?after_id=' + afterId);
        const data = await res.json();
        (data.messages || []).forEach(appendMsg);
    }, 5000);
})();
</script>
@endpush
@endif
