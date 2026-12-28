@extends('layouts.app')

@section('title', 'Team & Agents — NCD Labs WhatsApp CRM')
@section('page_title', 'Team & Agents')
@section('page_subtitle', 'Add support agents, assign roles, and monitor active chat workload')

@section('content')
<div class="card mb-4">
    <div class="card-header">Add Team Member</div>
    <div class="card-body">
        <form method="POST" action="{{ route('team.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Password *</label><input type="password" name="password" class="form-control form-control-sm" required minlength="6"></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Role</label><select name="role" class="form-select form-select-sm"><option value="agent">Agent</option><option value="admin">Admin</option></select></div>
                <div class="col-md-1"><label class="form-label small">Color</label><input type="color" name="avatar_color" class="form-control form-control-sm form-control-color w-100" value="#06357A"></div>
                <div class="col-md-1 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-ncd w-100">Add</button></div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>Member</th><th>Email</th><th>Role</th><th>Assigned Chats</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @foreach($members as $m)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="ncd-avatar" style="width:30px;height:30px;font-size:11px;background:{{ $m->avatar_color ?? '#06357A' }};">{{ $m->initials() }}</span>
                                <span class="fw-semibold">{{ $m->name }}</span>
                            </div>
                        </td>
                        <td>{{ $m->email }}</td>
                        <td><span class="badge {{ $m->role === 'admin' ? 'bg-primary-subtle text-primary' : 'bg-light text-dark border' }} text-capitalize">{{ $m->role ?? 'admin' }}</span></td>
                        <td>{{ $m->assigned_contacts_count }}</td>
                        <td><span class="badge {{ ($m->is_active ?? true) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ ($m->is_active ?? true) ? 'Active' : 'Disabled' }}</span></td>
                        <td class="text-end">
                            @if($m->id !== auth()->id())
                                <form method="POST" action="{{ route('team.destroy', $m) }}" class="d-inline" onsubmit="return confirm('Remove member?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
