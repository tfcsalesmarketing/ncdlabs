@extends('layouts.app')

@section('title', 'Contacts — NCD Labs WhatsApp CRM')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Contacts</h4>
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name or phone...">
        <button class="btn btn-sm btn-outline-secondary">Search</button>
    </form>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Add Contact</div>
    <div class="card-body">
        <form action="{{ route('contacts.store') }}" method="POST">
            @csrf
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Name</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Patient / Client Name">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Phone (with country code) *</label>
                    <input type="text" name="phone" class="form-control form-control-sm" placeholder="919876543210" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Tags</label>
                    <input type="text" name="tags" class="form-control form-control-sm" placeholder="vip, lab">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">Add Contact</button>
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
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Tags</th>
                    <th>Opted In</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contacts as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->name ?: '—' }}</td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ $c->tags ?: '—' }}</td>
                        <td><span class="badge {{ $c->opted_in ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $c->opted_in ? 'Yes' : 'No' }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('inbox.index', ['contact_id' => $c->id]) }}" class="btn btn-sm btn-outline-success me-1"><i class="bi bi-chat-dots"></i> Chat</a>
                            <form action="{{ route('contacts.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete contact?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No contacts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $contacts->links() }}</div>
</div>
@endsection
