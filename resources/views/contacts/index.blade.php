@extends('layouts.app')

@section('title', 'Contacts & Tags — NCD Labs WhatsApp CRM')
@section('page_title', 'Contacts & Tags')
@section('page_subtitle', 'Import, segment, tag, and manage your WhatsApp audience')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" style="width:210px;" placeholder="Search name, phone, email...">
        <select name="tag" class="form-select form-select-sm" style="width:140px;">
            <option value="">All Tags</option>
            @foreach($tags as $t)
                <option value="{{ $t->name }}" @selected($tag === $t->name)>{{ $t->name }}</option>
            @endforeach
        </select>
        <select name="opted" class="form-select form-select-sm" style="width:125px;">
            <option value="">All Opt-in</option>
            <option value="1" @selected($optFilter === '1')>Opted In</option>
            <option value="0" @selected($optFilter === '0')>Opted Out</option>
        </select>
        <button class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('contacts.sample-csv') }}" class="btn btn-sm btn-light border"><i class="bi bi-file-earmark-arrow-down me-1"></i>Sample CSV</a>
        <a href="{{ route('contacts.export-csv') }}" class="btn btn-sm btn-light border"><i class="bi bi-download me-1"></i>Export CSV</a>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importModal"><i class="bi bi-upload me-1"></i>Import CSV</button>
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#tagsModal"><i class="bi bi-tags me-1"></i>Manage Tags</button>
        <button class="btn btn-sm btn-ncd" data-bs-toggle="modal" data-bs-target="#addContactModal"><i class="bi bi-person-plus me-1"></i>Add Contact</button>
    </div>
</div>

<div class="card">
    <form method="POST" action="{{ route('contacts.bulk') }}">
        @csrf
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span class="small text-muted">{{ $contacts->total() }} total contact(s)</span>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select name="action" class="form-select form-select-sm" style="width:150px;" required>
                    <option value="">Bulk Action...</option>
                    <option value="add_tag">Add Tag</option>
                    <option value="opt_in">Mark Opted In</option>
                    <option value="opt_out">Mark Opted Out</option>
                    <option value="delete">Delete Selected</option>
                </select>
                <input type="text" name="tag_name" class="form-control form-control-sm" style="width:130px;" placeholder="Tag (if Add Tag)">
                <button type="submit" class="btn btn-sm btn-dark">Apply</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width:36px;"><input type="checkbox" class="form-check-input" id="selectAllContacts"></th>
                        <th>Contact</th>
                        <th>Phone</th>
                        <th>Tags</th>
                        <th>Agent</th>
                        <th>Status</th>
                        <th>Opt-in</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contacts as $c)
                        <tr>
                            <td><input type="checkbox" class="form-check-input js-contact-chk" name="ids[]" value="{{ $c->id }}"></td>
                            <td>
                                <div class="fw-semibold">{{ $c->name ?: '—' }}</div>
                                @if($c->email)<div class="text-muted" style="font-size:11px;">{{ $c->email }}</div>@endif
                            </td>
                            <td><code>+{{ ltrim($c->phone, '+') }}</code></td>
                            <td>
                                @foreach($c->tagList() as $tl)
                                    <span class="badge bg-primary-subtle text-primary me-1">{{ $tl }}</span>
                                @endforeach
                            </td>
                            <td>{{ $c->assignee?->name ?? '—' }}</td>
                            <td><span class="badge bg-light text-dark border text-capitalize">{{ $c->conversation_status ?? 'open' }}</span></td>
                            <td>
                                <span class="badge {{ $c->opted_in ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $c->opted_in ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('inbox.index', ['contact_id' => $c->id]) }}" class="btn btn-sm btn-outline-success py-0 px-2" title="Chat"><i class="bi bi-whatsapp"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editContact{{ $c->id }}"><i class="bi bi-pencil"></i></button>
                                <button type="submit" form="delContact{{ $c->id }}" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="return confirm('Delete contact?')"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No contacts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
    @if($contacts->hasPages())
        <div class="card-footer bg-white">{{ $contacts->links() }}</div>
    @endif
</div>

@foreach($contacts as $c)
    <form id="delContact{{ $c->id }}" action="{{ route('contacts.destroy', $c) }}" method="POST" class="d-none">@csrf @method('DELETE')</form>
    <div class="modal fade" id="editContact{{ $c->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('contacts.update', $c) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h6 class="modal-title fw-bold">Edit Contact</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body row g-2">
                        <div class="col-md-6"><label class="form-label small">Name</label><input type="text" name="name" class="form-control form-control-sm" value="{{ $c->name }}"></div>
                        <div class="col-md-6"><label class="form-label small">Phone *</label><input type="text" name="phone" class="form-control form-control-sm" value="{{ $c->phone }}" required></div>
                        <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm" value="{{ $c->email }}"></div>
                        <div class="col-md-6"><label class="form-label small">Tags</label><input type="text" name="tags" class="form-control form-control-sm" value="{{ $c->tags }}"></div>
                        <div class="col-md-6"><label class="form-label small">Assign Agent</label>
                            <select name="assigned_to" class="form-select form-select-sm">
                                <option value="">Unassigned</option>
                                @foreach($agents as $a)<option value="{{ $a->id }}" @selected($c->assigned_to === $a->id)>{{ $a->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small">Status</label>
                            <select name="conversation_status" class="form-select form-select-sm">
                                <option value="open" @selected($c->conversation_status === 'open')>Open</option>
                                <option value="pending" @selected($c->conversation_status === 'pending')>Pending</option>
                                <option value="resolved" @selected($c->conversation_status === 'resolved')>Resolved</option>
                            </select>
                        </div>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="opted_in" value="1" @checked($c->opted_in)><label class="form-check-label small">Opted in for broadcasts</label></div></div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-sm btn-ncd">Save</button></div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- Add Contact Modal --}}
<div class="modal fade" id="addContactModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('contacts.store') }}">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Add Contact</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2">
                    <div class="col-md-6"><label class="form-label small">Name</label><input type="text" name="name" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">WhatsApp Phone *</label><input type="text" name="phone" class="form-control form-control-sm" placeholder="919876543210" required></div>
                    <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">Tags</label><input type="text" name="tags" class="form-control form-control-sm" placeholder="VIP, Lab Report"></div>
                    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="opted_in" value="1" checked><label class="form-check-label small">Opted in for WhatsApp broadcasts</label></div></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-ncd">Add Contact</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Import CSV Modal --}}
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('contacts.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Import Contacts (CSV)</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">CSV File (columns: name, phone, email, tags)</label><input type="file" name="file" class="form-control form-control-sm" accept=".csv,.txt" required></div>
                    <div class="mb-2"><label class="form-label small">Apply Default Tag(s) to All Imported</label><input type="text" name="default_tags" class="form-control form-control-sm" placeholder="e.g. Camp2026"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-wa">Import Contacts</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Manage Tags Modal --}}
<div class="modal fade" id="tagsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title fw-bold">Manage Tags</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST" action="{{ route('tags.store') }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Tag name" required></div>
                    <div class="col-3"><input type="color" name="color" class="form-control form-control-sm form-control-color w-100" value="#06357A"></div>
                    <div class="col-3"><button type="submit" class="btn btn-sm btn-ncd w-100">Add</button></div>
                </form>
                <div class="d-flex flex-wrap gap-2">
                    @forelse($tags as $t)
                        <span class="badge d-inline-flex align-items-center gap-1 py-2 px-2" style="background:{{ $t->color }};">
                            {{ $t->name }}
                            <form action="{{ route('tags.destroy', $t) }}" method="POST" class="d-inline">@csrf @method('DELETE')<button class="btn-close btn-close-white" style="font-size:8px;"></button></form>
                        </span>
                    @empty
                        <span class="text-muted small">No tags created yet.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('selectAllContacts')?.addEventListener('change', function() {
    document.querySelectorAll('.js-contact-chk').forEach(c => c.checked = this.checked);
});
</script>
@endpush
