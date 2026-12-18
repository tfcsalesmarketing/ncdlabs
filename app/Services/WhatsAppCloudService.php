<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\WhatsAppTemplate;
use Illuminate\Support\Facades\Http;

class WhatsAppCloudService
{
    protected string $graphVersion = 'v21.0';

    public function phoneNumberId(): string
    {
        return (string) Setting::getValue('phone_number_id', '');
    }

    public function wabaId(): string
    {
        return (string) Setting::getValue('waba_id', '');
    }

    public function accessToken(): string
    {
        return (string) Setting::getValue('access_token', '');
    }

    public function isConfigured(): bool
    {
        return $this->phoneNumberId() !== '' && $this->accessToken() !== '';
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }
        return $digits;
    }

    public function sendText(string $to, string $text): array
    {
        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizePhone($to),
            'type' => 'text',
            'text' => ['preview_url' => true, 'body' => $text],
        ]);
    }

    public function sendTemplate(string $to, string $templateName, string $language = 'en', array $components = []): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $this->normalizePhone($to),
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language],
            ],
        ];

        if ($components !== []) {
            $payload['template']['components'] = $components;
        }

        return $this->postMessage($payload);
    }

    public function sendMedia(string $to, string $type, string $mediaUrl, string $caption = ''): array
    {
        $mediaObj = ['link' => $mediaUrl];
        if ($caption !== '' && in_array($type, ['image', 'video', 'document'], true)) {
            $mediaObj['caption'] = $caption;
        }

        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'to' => $this->normalizePhone($to),
            'type' => $type,
            $type => $mediaObj,
        ]);
    }

    protected function postMessage(array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'WhatsApp Cloud API credentials are not configured in Settings.'];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->phoneNumberId()}/messages";
        $res = Http::withToken($this->accessToken())->timeout(20)->post($url, $payload);
        $json = $res->json() ?? [];

        if ($res->successful() && ! empty($json['messages'][0]['id'])) {
            return ['ok' => true, 'wa_message_id' => $json['messages'][0]['id'], 'raw' => $json];
        }

        return [
            'ok' => false,
            'error' => $json['error']['message'] ?? ('HTTP ' . $res->status()),
            'raw' => $json,
        ];
    }

    public function syncTemplates(): array
    {
        if ($this->wabaId() === '' || $this->accessToken() === '') {
            return ['ok' => false, 'error' => 'WABA ID and Access Token are required to sync templates.'];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->wabaId()}/message_templates?limit=100";
        $res = Http::withToken($this->accessToken())->timeout(25)->get($url);
        $json = $res->json() ?? [];

        if (! $res->successful()) {
            return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
        }

        $count = 0;
        foreach ($json['data'] ?? [] as $tpl) {
            WhatsAppTemplate::updateOrCreate(
                ['name' => $tpl['name'], 'language' => $tpl['language'] ?? 'en'],
                [
                    'meta_template_id' => $tpl['id'] ?? null,
                    'category' => $tpl['category'] ?? 'UTILITY',
                    'status' => $tpl['status'] ?? 'PENDING',
                    'components_json' => $tpl['components'] ?? [],
                ]
            );
            $count++;
        }

        return ['ok' => true, 'count' => $count];
    }

    public function createTemplate(array $data): array
    {
        if ($this->wabaId() === '' || $this->accessToken() === '') {
            return ['ok' => false, 'error' => 'WABA ID and Access Token are required.'];
        }

        $components = [
            ['type' => 'BODY', 'text' => $data['body_text']],
        ];
        if (! empty($data['footer_text'])) {
            $components[] = ['type' => 'FOOTER', 'text' => $data['footer_text']];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->wabaId()}/message_templates";
        $res = Http::withToken($this->accessToken())->timeout(25)->post($url, [
            'name' => $data['name'],
            'language' => $data['language'] ?? 'en',
            'category' => $data['category'] ?? 'UTILITY',
            'components' => $components,
        ]);

        $json = $res->json() ?? [];
        if ($res->successful()) {
            WhatsAppTemplate::updateOrCreate(
                ['name' => $data['name'], 'language' => $data['language'] ?? 'en'],
                [
                    'meta_template_id' => $json['id'] ?? null,
                    'category' => $data['category'] ?? 'UTILITY',
                    'status' => $json['status'] ?? 'PENDING',
                    'components_json' => $components,
                ]
            );
            return ['ok' => true];
        }

        return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
    }

    public function getBusinessProfile(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'Phone Number ID and Access Token are required.'];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->phoneNumberId()}/whatsapp_business_profile?fields=about,address,description,email,profile_picture_url,websites,vertical";
        $res = Http::withToken($this->accessToken())->timeout(20)->get($url);
        $json = $res->json() ?? [];

        if ($res->successful() && ! empty($json['data'][0])) {
            return ['ok' => true, 'profile' => $json['data'][0]];
        }

        return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
    }

    public function updateBusinessProfile(array $data): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'Phone Number ID and Access Token are required.'];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->phoneNumberId()}/whatsapp_business_profile";
        $res = Http::withToken($this->accessToken())->timeout(20)->post($url, array_filter([
            'messaging_product' => 'whatsapp',
            'about' => $data['business_about'] ?? null,
            'address' => $data['business_address'] ?? null,
            'email' => $data['business_email'] ?? null,
            'websites' => ! empty($data['business_website']) ? [$data['business_website']] : null,
        ]));

        $json = $res->json() ?? [];
        if ($res->successful()) {
            return ['ok' => true];
        }

        return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
    }
}
