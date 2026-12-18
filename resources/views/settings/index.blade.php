@extends('layouts.app')

@section('title', 'API & Settings — NCD Labs WhatsApp CRM')

@section('content')
<h4 class="fw-bold mb-3">WhatsApp Cloud API &amp; Business Profile</h4>

<div class="alert alert-info small">
    <div class="fw-semibold mb-1">Meta Webhook Configuration</div>
    <div><strong>Callback URL:</strong> <code>{{ url('/webhook/whatsapp') }}</code></div>
    <div><strong>Verify Token:</strong> <code>{{ $settings['verify_token'] }}</code></div>
</div>

<form action="{{ route('settings.update') }}" method="POST">
    @csrf
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Meta Cloud API Credentials</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">WhatsApp Business Account ID (WABA ID)</label>
                    <input type="text" name="waba_id" class="form-control form-control-sm" value="{{ $settings['waba_id'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phone Number ID</label>
                    <input type="text" name="phone_number_id" class="form-control form-control-sm" value="{{ $settings['phone_number_id'] }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Permanent Access Token</label>
                    <input type="password" name="access_token" class="form-control form-control-sm" value="{{ $settings['access_token'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Webhook Verify Token</label>
                    <input type="text" name="verify_token" class="form-control form-control-sm" value="{{ $settings['verify_token'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Meta App Secret</label>
                    <input type="password" name="app_secret" class="form-control form-control-sm" value="{{ $settings['app_secret'] }}">
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span>NCD Laboratories Business Profile</span>
            <button type="submit" form="syncProfileForm" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-arrow-repeat me-1"></i> Sync from Meta
            </button>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Business Name</label>
                    <input type="text" name="business_name" class="form-control form-control-sm" value="{{ $settings['business_name'] ?: 'NCD Laboratories' }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">About</label>
                    <input type="text" name="business_about" class="form-control form-control-sm" value="{{ $settings['business_about'] }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Address</label>
                    <input type="text" name="business_address" class="form-control form-control-sm" value="{{ $settings['business_address'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="business_email" class="form-control form-control-sm" value="{{ $settings['business_email'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Website</label>
                    <input type="url" name="business_website" class="form-control form-control-sm" value="{{ $settings['business_website'] }}">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="sync_profile_to_meta" value="1" id="syncProfileMeta">
                        <label class="form-check-label small" for="syncProfileMeta">Also sync Business Profile to Meta Cloud API</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-success px-4 fw-semibold">Save Settings</button>
</form>

<form id="syncProfileForm" action="{{ route('settings.sync-profile') }}" method="POST" class="d-none">
    @csrf
</form>
@endsection
