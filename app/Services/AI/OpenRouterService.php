<?php

namespace App\Services\AI;

use App\Models\AppSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenRouterService
{
    /**
     * Preset models selectable in Settings & Studora AI (never hardcoded as immutable).
     *
     * @return array<string, string>
     */
    public static function presetModels(): array
    {
        return [
            'openrouter/free' => 'OpenRouter Auto Free Router (Gratis, batas & ketersediaan dinamis)',
            'meta-llama/llama-3.3-70b-instruct:free' => 'Llama 3.3 70B Instruct (Free Tier)',
            'qwen/qwen-2.5-72b-instruct:free' => 'Qwen 2.5 72B Instruct (Free Tier)',
            'google/gemini-2.0-flash-exp:free' => 'Gemini 2.0 Flash Experimental (Free Tier)',
            'deepseek/deepseek-chat-v3-0324:free' => 'DeepSeek V3 0324 (Free Tier)',
            'openai/gpt-4o-mini' => 'OpenAI GPT-4o Mini (Berbayar / Kredit OpenRouter)',
            'anthropic/claude-3.5-haiku' => 'Claude 3.5 Haiku (Berbayar / Kredit OpenRouter)',
        ];
    }

    public function isConfigured(): bool
    {
        return filled(config('services.openrouter.api_key'));
    }

    public function activeModel(?string $override = null): string
    {
        if ($override !== null && trim($override) !== '') {
            return trim($override);
        }

        $configuredSetting = (string) AppSetting::getValue('ai_model', '');

        if ($configuredSetting !== '') {
            return $configuredSetting;
        }

        $envModel = (string) config('services.openrouter.model', '');

        return $envModel !== '' ? $envModel : 'openrouter/free';
    }

    /**
     * Send a chat completion request strictly from the Laravel backend.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @return array{
     *     content: string,
     *     tool_calls: array<int, array{id: string, name: string, arguments: array<string, mixed>}>,
     *     model: string,
     *     usage: array<string, mixed>
     * }
     */
    public function chatCompletion(array $messages, array $tools = [], ?string $modelOverride = null): array
    {
        $apiKey = (string) config('services.openrouter.api_key', '');

        if ($apiKey === '') {
            throw new OpenRouterException('OPENROUTER_API_KEY belum diatur pada file .env server.');
        }

        $baseUrl = rtrim((string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        $model = $this->activeModel($modelOverride);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.3,
            'max_tokens' => 1400,
        ];

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->withHeaders([
                    'HTTP-Referer' => config('app.url', 'http://localhost'),
                    'X-Title' => 'Studora',
                ])
                ->timeout(35)
                ->post("{$baseUrl}/chat/completions", $payload);
        } catch (ConnectionException) {
            throw new OpenRouterException('Koneksi ke OpenRouter timeout atau tidak dapat dijangkau. Silakan coba lagi.');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new OpenRouterException('Kredensial OpenRouter ditolak. Periksa OPENROUTER_API_KEY di .env.');
        }

        if ($response->status() === 429) {
            throw new OpenRouterException('Batas permintaan (rate limit) OpenRouter tercapai. Tunggu beberapa saat atau ganti model pada Pengaturan.');
        }

        if ($response->status() === 404 || $response->status() === 400) {
            $providerMsg = (string) ($response->json('error.message') ?? 'Model atau parameter tidak tersedia.');

            throw new OpenRouterException("Permintaan ke model '{$model}' gagal: {$providerMsg}");
        }

        if (! $response->successful()) {
            throw new OpenRouterException("Layanan OpenRouter sedang bermasalah (HTTP {$response->status()}).");
        }

        $data = $response->json();
        $choice = $data['choices'][0]['message'] ?? null;

        if (! is_array($choice)) {
            throw new OpenRouterException('OpenRouter mengembalikan respons kosong tanpa konten.');
        }

        $content = trim((string) ($choice['content'] ?? ''));
        $rawToolCalls = is_array($choice['tool_calls'] ?? null) ? $choice['tool_calls'] : [];
        $parsedToolCalls = [];

        foreach ($rawToolCalls as $call) {
            if (! is_array($call)) {
                continue;
            }

            $name = (string) ($call['function']['name'] ?? '');
            $argsJson = (string) ($call['function']['arguments'] ?? '{}');
            $decodedArgs = json_decode($argsJson, true);

            $parsedToolCalls[] = [
                'id' => (string) ($call['id'] ?? 'call_'.uniqid()),
                'name' => $name,
                'arguments' => is_array($decodedArgs) ? $decodedArgs : [],
            ];
        }

        if ($content === '' && $parsedToolCalls === []) {
            throw new OpenRouterException('Model mengembalikan respons kosong. Silakan ulangi atau pilih model lain.');
        }

        return [
            'content' => $content,
            'tool_calls' => $parsedToolCalls,
            'model' => (string) ($data['model'] ?? $model),
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
        ];
    }
}
