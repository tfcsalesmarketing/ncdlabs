@extends('layouts.app')

@section('title', 'API & Settings — NCD Labs WhatsApp CRM')
@section('page_title', 'WhatsApp Cloud API & Settings')
@section('page_subtitle', 'Configure Meta credentials, webhook verification, and business profile')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Meta WhatsApp Cloud API Credentials</span>
                <button type="button" class="btn btn-sm btn-outline-success" id="btnTestWa"><i class="bi bi-wifi me-1"></i>Test Connection</button>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.update') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-semibold">Phone Number ID</label><input type="text" name="phone_number_id" class="form-control form-control-sm" value="{{ $settings['phone_number_id'] }}"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">WhatsApp Business Account (WABA) ID</label><input type="text" name="waba_id" class="form-control form-control-sm" value="{{ $settings['waba_id'] }}"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Permanent Access Token</label><input type="password" name="access_token" class="form-control form-control-sm" placeholder="{{ $settings['access_token'] ? '•••••••• (leave blank to keep)' : 'EAAG…' }}"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Meta App Secret <span class="text-muted fw-normal">(for webhook signature)</span></label><input type="password" name="app_secret" class="form-control form-control-sm" placeholder="{{ $settings['app_secret'] ? '•••••••• (leave blank to keep)' : 'Optional' }}"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Webhook Verify Token</label><input type="text" name="verify_token" class="form-control form-control-sm" value="{{ $settings['verify_token'] }}"></div>
                        <div class="col-12"><button type="submit" class="btn btn-sm btn-ncd px-4">Save Credentials</button></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>WhatsApp Business Profile</span>
                <form method="POST" action="{{ route('settings.sync-profile') }}">@csrf<button class="btn btn-sm btn-outline-secondary py-0"><i class="bi bi-arrow-repeat me-1"></i>Sync from Meta</button></form>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.update') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small">About Text</label><input type="text" name="business_about" class="form-control form-control-sm" value="{{ $settings['business_about'] }}"></div>
                        <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="business_email" class="form-control form-control-sm" value="{{ $settings['business_email'] }}"></div>
                        <div class="col-md-6"><label class="form-label small">Website</label><input type="url" name="business_website" class="form-control form-control-sm" value="{{ $settings['business_website'] }}"></div>
                        <div class="col-md-6"><label class="form-label small">Address</label><input type="text" name="business_address" class="form-control form-control-sm" value="{{ $settings['business_address'] }}"></div>
                        <div class="col-12"><label class="form-label small">Description</label><textarea name="business_description" class="form-control form-control-sm" rows="2">{{ $settings['business_description'] }}</textarea></div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center">
                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="push_profile_to_meta" value="1" id="pushMetaChk"><label class="form-check-label small" for="pushMetaChk">Also push changes to Meta</label></div>
                            <button type="submit" class="btn btn-sm btn-ncd px-4">Save Profile</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Meta Webhook Setup</div>
            <div class="card-body small">
                <div class="text-muted mb-1">Callback URL</div>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" class="form-control font-monospace" id="waWebhookUrl" value="{{ $webhookUrl }}" readonly>
                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard?.writeText(document.getElementById('waWebhookUrl').value);ncdToast('Copied!');"><i class="bi bi-clipboard"></i></button>
                </div>
                <div class="text-muted mb-1">Verify Token</div>
                <code class="d-block bg-light p-2 rounded border mb-3">{{ $settings['verify_token'] }}</code>
                <div class="text-muted">In Meta App Dashboard → WhatsApp → Configuration, subscribe to the <strong>messages</strong> webhook field.</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('btnTestWa')?.addEventListener('click', async function() {
    const btn = this;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Testing…';
    try {
        const res = await fetch('{{ route('settings.test') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (data.ok) {
            ncdToast('Connected: ' + (data.data?.verified_name || data.data?.display_phone_number || 'OK'), 'success');
        } else {
            ncdToast(data.error || 'Connection failed', 'danger');
        }
    } catch (e) {
        ncdToast('Network error', 'danger');
    }
    btn.disabled = false;
    btn.innerHTML = orig;
});
</script>
@endpush
