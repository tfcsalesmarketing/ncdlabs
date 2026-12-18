@extends('layouts.app')

@section('title', 'Templates — NCD Labs WhatsApp CRM')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">WhatsApp Templates</h4>
    <form action="{{ route('templates.sync') }}" method="POST">
        @csrf
        <button class="btn btn-sm btn-success fw-semibold"><i class="bi bi-arrow-repeat me-1"></i> Sync from Meta</button>
    </form>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Create &amp; Submit New Template to Meta</div>
    <div class="card-body">
        <form action="{{ route('templates.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Template Name (lowercase_underscore) *</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="lab_report_ready" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Category *</label>
                    <select name="category" class="form-select form-select-sm" required>
                        <option value="UTILITY">UTILITY</option>
                        <option value="MARKETING">MARKETING</option>
                        <option value="AUTHENTICATION">AUTHENTICATION</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Language *</label>
                    <input type="text" name="language" class="form-control form-control-sm" value="en" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Body Text *</label>
                    <textarea name="body_text" rows="3" class="form-control form-control-sm" placeholder="Hello {{1}}, your NCD Laboratories report is ready." required></textarea>
                </div>
                <div class="col-md-9">
                    <label class="form-label small fw-semibold">Footer Text (Optional)</label>
                    <input type="text" name="footer_text" class="form-control form-control-sm" placeholder="NCD Laboratories">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">Submit to Meta</button>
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
                    <th>Category</th>
                    <th>Language</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $tpl)
                    <tr>
                        <td class="fw-semibold">{{ $tpl->name }}</td>
                        <td>{{ $tpl->category }}</td>
                        <td>{{ $tpl->language }}</td>
                        <td><span class="badge {{ $tpl->status === 'APPROVED' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $tpl->status }}</span></td>
                        <td class="text-end">
                            <form action="{{ route('templates.destroy', $tpl) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove template?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No templates yet. Click "Sync from Meta" after configuring your API.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
