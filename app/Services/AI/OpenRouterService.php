<?php

namespace App\Services\AI;

use App\Models\AppSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OpenRouterService
{
    /**
     * Preset models selectable in Settings & Studora AI (merged with config('services.openrouter.models')).
     *
     * @return array<string, string>
     */
    public static function presetModels(): array
    {
        $catalog = [
            'openrouter/free' => 'OpenRouter Auto Free Router (Gratis)',
            'meta-llama/llama-3.3-70b-instruct:free' => 'Llama 3.3 70B Instruct (Gratis)',
            'qwen/qwen-2.5-72b-instruct:free' => 'Qwen 2.5 72B Instruct (Gratis)',
            'google/gemini-2.0-flash-exp:free' => 'Gemini 2.0 Flash Experimental (Gratis)',
            'deepseek/deepseek-chat-v3-0324:free' => 'DeepSeek V3 0324 (Gratis)',
            'mistralai/mistral-small-3.1-24b-instruct:free' => 'Mistral Small 3.1 24B (Gratis)',
            'openai/gpt-4o-mini' => 'OpenAI GPT-4o Mini (Kredit OpenRouter)',
            'anthropic/claude-3.5-haiku' => 'Claude 3.5 Haiku (Kredit OpenRouter)',
        ];

        $configuredList = config('services.openrouter.models', []);
        if (is_array($configuredList)) {
            foreach ($configuredList as $modelId) {
                if (is_string($modelId) && trim($modelId) !== '' && ! array_key_exists(trim($modelId), $catalog)) {
                    $catalog[trim($modelId)] = 'Konfigurasi Server';
                }
            }
        }

        return $catalog;
    }

    public function isConfigured(): bool
    {
        return filled(config('services.openrouter.api_key'));
    }

    /**
     * Ordered array of candidate models so requests never depend on a single hardcoded model.
     *
     * @return array<int, string>
     */
    public function candidateModels(?string $preferred = null): array
    {
        $candidates = [];

        $add = static function (?string $model) use (&$candidates): void {
            if ($model === null) {
                return;
            }
            $trimmed = trim($model);
            if ($trimmed === '' || $trimmed === 'auto' || in_array($trimmed, $candidates, true)) {
                return;
            }
            $candidates[] = $trimmed;
        };

        // 1. Explicit conversation/prompt preference (tried first, still falls back if busy)
        $add($preferred);

        // 2. Saved application preference
        $settingModel = (string) AppSetting::getValue('ai_model', '');
        $add($settingModel);

        // 3. Optional primary model from .env
        $envModel = (string) config('services.openrouter.model', '');
        $add($envModel);

        // 4. Configured fallback pool array from config/services.php
        $configuredPool = config('services.openrouter.models', []);
        if (is_array($configuredPool)) {
            foreach ($configuredPool as $poolModel) {
                $add(is_string($poolModel) ? $poolModel : null);
            }
        }

        // 5. Free tier models from preset catalog as final fallback safety net
        foreach (array_keys(self::presetModels()) as $presetId) {
            if (str_contains($presetId, ':free') || $presetId === 'openrouter/free') {
                $add($presetId);
            }
        }

        return $candidates;
    }

    public function activeModel(?string $override = null): string
    {
        $candidates = $this->candidateModels($override);

        return $candidates[0] ?? 'openrouter/free';
    }

    /**
     * Send a chat completion request strictly from the Laravel backend with automatic multi-model fallback.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @return array{
     *     content: string,
     *     tool_calls: array<int, array{id: string, name: string, arguments: array<string, mixed>}>,
     *     model: string,
     *     attempted_models: array<int, string>,
     *     usage: array<string, mixed>
     * }
     *
     * @throws OpenRouterException
     */
    public function chatCompletion(array $messages, array $tools = [], ?string $modelOverride = null): array
    {
        $apiKey = (string) config('services.openrouter.api_key', '');

        if ($apiKey === '') {
            throw new OpenRouterException('OPENROUTER_API_KEY belum diatur pada file .env server.');
        }

        $baseUrl = rtrim((string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        $candidates = $this->candidateModels($modelOverride);
        $attempted = [];
        $lastErrorMessage = 'Semua model OpenRouter sedang sibuk atau tidak tersedia.';

        foreach ($candidates as $model) {
            $attempted[] = $model;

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
                    ->timeout(25)
                    ->post("{$baseUrl}/chat/completions", $payload);
            } catch (ConnectionException) {
                $lastErrorMessage = "Model '{$model}' timeout saat dihubungi.";

                continue;
            }

            if ($response->status() === 401 || $response->status() === 403) {
                throw new OpenRouterException('Kredensial OpenRouter ditolak. Periksa OPENROUTER_API_KEY di .env.');
            }

            if ($response->status() === 429) {
                $lastErrorMessage = "Batas permintaan (rate limit) tercapai pada model '{$model}'.";

                continue;
            }

            if (! $response->successful()) {
                $providerMsg = (string) ($response->json('error.message') ?? "HTTP {$response->status()}");
                $lastErrorMessage = "Model '{$model}' gagal merespons: {$providerMsg}";

                continue;
            }

            $data = $response->json();
            $choice = $data['choices'][0]['message'] ?? null;

            if (! is_array($choice)) {
                $lastErrorMessage = "Model '{$model}' mengembalikan respons kosong.";

                continue;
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
                $lastErrorMessage = "Model '{$model}' mengembalikan respons kosong.";

                continue;
            }

            return [
                'content' => $content,
                'tool_calls' => $parsedToolCalls,
                'model' => (string) ($data['model'] ?? $model),
                'attempted_models' => $attempted,
                'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
            ];
        }

        throw new OpenRouterException($lastErrorMessage.' Semua model alternatif telah dicoba ('.count($attempted).' model).');
    }
}
