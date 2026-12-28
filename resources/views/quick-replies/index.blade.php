@extends('layouts.app')

@section('title', 'Quick Replies — NCD Labs WhatsApp CRM')
@section('page_title', 'Quick Replies (/shortcuts)')
@section('page_subtitle', 'Reusable canned responses agents can insert into Team Inbox in one click')

@section('content')
<div class="card mb-4">
    <div class="card-header">Add Quick Reply</div>
    <div class="card-body">
        <form method="POST" action="{{ route('quick-replies.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-2"><label class="form-label small fw-semibold">Shortcut *</label><input type="text" name="shortcut" class="form-control form-control-sm" placeholder="hours" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control form-control-sm" placeholder="Lab Opening Hours" required></div>
                <div class="col-md-2"><label class="form-label small">Category</label><input type="text" name="category" class="form-control form-control-sm" value="General"></div>
                <div class="col-md-5"><label class="form-label small fw-semibold">Message Body *</label><input type="text" name="body" class="form-control form-control-sm" placeholder="We are open Mon–Sat, 7 AM – 8 PM." required></div>
                <div class="col-12"><button type="submit" class="btn btn-sm btn-ncd px-4">Add Quick Reply</button></div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>Shortcut</th><th>Title</th><th>Category</th><th>Message</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse($replies as $qr)
                    <tr>
                        <td><code>/{{ $qr->shortcut }}</code></td>
                        <td class="fw-semibold">{{ $qr->title }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $qr->category }}</span></td>
                        <td class="text-muted">{{ \Illuminate\Support\Str::limit($qr->body, 90) }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('quick-replies.destroy', $qr) }}" class="d-inline" onsubmit="return confirm('Delete quick reply?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No quick replies created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
