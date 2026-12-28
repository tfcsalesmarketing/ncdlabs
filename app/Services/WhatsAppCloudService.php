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

    public function sendMedia(string $to, string $type, string $mediaUrl, string $caption = '', ?string $filename = null): array
    {
        $mediaObj = ['link' => $mediaUrl];
        if ($caption !== '' && in_array($type, ['image', 'video', 'document'], true)) {
            $mediaObj['caption'] = $caption;
        }
        if ($type === 'document' && $filename) {
            $mediaObj['filename'] = $filename;
        }

        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'to' => $this->normalizePhone($to),
            'type' => $type,
            $type => $mediaObj,
        ]);
    }

    public function sendMediaById(string $to, string $type, string $mediaId, string $caption = '', ?string $filename = null): array
    {
        $mediaObj = ['id' => $mediaId];
        if ($caption !== '' && in_array($type, ['image', 'video', 'document'], true)) {
            $mediaObj['caption'] = $caption;
        }
        if ($type === 'document' && $filename) {
            $mediaObj['filename'] = $filename;
        }

        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'to' => $this->normalizePhone($to),
            'type' => $type,
            $type => $mediaObj,
        ]);
    }

    public function uploadMedia(string $localPath, string $mimeType, string $filename): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'WhatsApp Cloud API credentials are not configured.'];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->phoneNumberId()}/media";
        $res = Http::withToken($this->accessToken())
            ->timeout(30)
            ->attach('file', file_get_contents($localPath), $filename, ['Content-Type' => $mimeType])
            ->post($url, ['messaging_product' => 'whatsapp']);

        $json = $res->json() ?? [];
        if ($res->successful() && ! empty($json['id'])) {
            return ['ok' => true, 'media_id' => $json['id']];
        }

        return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
    }

    /**
     * Send interactive quick-reply buttons (up to 3 buttons).
     *
     * @param  array<int, array{id?: string, title: string}>  $buttons
     */
    public function sendInteractiveButtons(string $to, string $bodyText, array $buttons, ?string $header = null, ?string $footer = null): array
    {
        $formatted = [];
        foreach (array_slice($buttons, 0, 3) as $idx => $btn) {
            $title = is_string($btn) ? trim($btn) : trim((string) ($btn['title'] ?? ''));
            if ($title === '') continue;
            $id = is_array($btn) && ! empty($btn['id']) ? (string) $btn['id'] : ('btn_' . ($idx + 1));
            $formatted[] = [
                'type' => 'reply',
                'reply' => [
                    'id' => substr($id, 0, 256),
                    'title' => substr($title, 0, 20),
                ],
            ];
        }

        if ($formatted === []) {
            return $this->sendText($to, $bodyText);
        }

        $interactive = [
            'type' => 'button',
            'body' => ['text' => $bodyText],
            'action' => ['buttons' => $formatted],
        ];
        if ($header) {
            $interactive['header'] = ['type' => 'text', 'text' => substr($header, 0, 60)];
        }
        if ($footer) {
            $interactive['footer'] = ['text' => substr($footer, 0, 60)];
        }

        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizePhone($to),
            'type' => 'interactive',
            'interactive' => $interactive,
        ]);
    }

    public function buildTemplateComponents(array $bodyParams = [], ?string $headerMediaUrl = null, string $headerType = 'IMAGE'): array
    {
        $components = [];
        if ($headerMediaUrl) {
            $mediaKey = strtolower($headerType);
            $components[] = [
                'type' => 'header',
                'parameters' => [[
                    'type' => $mediaKey,
                    $mediaKey => ['link' => $headerMediaUrl],
                ]],
            ];
        }
        if ($bodyParams !== []) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], array_values($bodyParams)),
            ];
        }
        return $components;
    }

    public function verifySignature(string $rawBody, ?string $signatureHeader): bool
    {
        $appSecret = (string) Setting::getValue('app_secret', '');
        if ($appSecret === '') {
            return true; // Optional: enforce only when app_secret is configured
        }
        if (! $signatureHeader || ! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }
        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $appSecret);
        return hash_equals($expected, $signatureHeader);
    }

    public function testConnection(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'Please enter Phone Number ID and Access Token first.'];
        }

        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->phoneNumberId()}?fields=verified_name,display_phone_number,quality_rating";
        $res = Http::withToken($this->accessToken())->timeout(15)->get($url);
        $json = $res->json() ?? [];

        if ($res->successful() && ! empty($json['id'])) {
            return ['ok' => true, 'data' => $json];
        }

        return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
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

        $components = [];
        if (! empty($data['header_text'])) {
            $components[] = [
                'type' => 'HEADER',
                'format' => 'TEXT',
                'text' => $data['header_text'],
            ];
        }
        $components[] = ['type' => 'BODY', 'text' => $data['body_text']];
        if (! empty($data['footer_text'])) {
            $components[] = ['type' => 'FOOTER', 'text' => $data['footer_text']];
        }
        if (! empty($data['buttons']) && is_array($data['buttons'])) {
            $btns = [];
            foreach (array_slice($data['buttons'], 0, 3) as $b) {
                $lbl = trim((string) ($b['text'] ?? ''));
                if ($lbl === '') continue;
                $bType = strtoupper((string) ($b['type'] ?? 'QUICK_REPLY'));
                if ($bType === 'URL' && ! empty($b['url'])) {
                    $btns[] = ['type' => 'URL', 'text' => $lbl, 'url' => $b['url']];
                } elseif ($bType === 'PHONE_NUMBER' && ! empty($b['phone_number'])) {
                    $btns[] = ['type' => 'PHONE_NUMBER', 'text' => $lbl, 'phone_number' => $b['phone_number']];
                } else {
                    $btns[] = ['type' => 'QUICK_REPLY', 'text' => $lbl];
                }
            }
            if ($btns !== []) {
                $components[] = ['type' => 'BUTTONS', 'buttons' => $btns];
            }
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

    public function deleteTemplateOnMeta(string $name): array
    {
        if ($this->wabaId() === '' || $this->accessToken() === '') {
            return ['ok' => false, 'error' => 'WABA ID and Access Token are required.'];
        }
        $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->wabaId()}/message_templates?name=" . urlencode($name);
        $res = Http::withToken($this->accessToken())->timeout(20)->delete($url);
        $json = $res->json() ?? [];
        return $res->successful() ? ['ok' => true] : ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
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
            'description' => $data['business_description'] ?? null,
            'websites' => ! empty($data['business_website']) ? [$data['business_website']] : null,
        ]));

        $json = $res->json() ?? [];
        if ($res->successful()) {
            return ['ok' => true];
        }

        return ['ok' => false, 'error' => $json['error']['message'] ?? ('HTTP ' . $res->status())];
    }
}
