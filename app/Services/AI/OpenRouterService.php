<?php

namespace App\Services\AI;

use App\Models\AppSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenRouterService
{
    /**
     * Preset models selectable in Settings & Studora AI (merged with live & configured OpenRouter models).
     *
     * @return array<string, string>
     */
    public static function presetModels(): array
    {
        $catalog = [
            'openrouter/free' => 'OpenRouter Auto Free Router (Gratis)',
            'z-ai/glm-5.3:free' => 'Z.ai GLM 5.3 (Gratis)',
            'openai/gpt-4o-mini' => 'OpenAI GPT-4o Mini (Kredit OpenRouter)',
            'anthropic/claude-3.5-haiku' => 'Claude 3.5 Haiku (Kredit OpenRouter)',
            'google/gemini-2.5-flash' => 'Gemini 2.5 Flash (Kredit OpenRouter)',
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
     * Query currently active zero-cost chat models from OpenRouter API (cached for 10 minutes).
     *
     * @return array<int, string>
     */
    public function discoverLiveFreeModels(): array
    {
        if (app()->runningUnitTests() || ! $this->isConfigured()) {
            return [];
        }

        try {
            /** @var array<int, string> $live */
            $live = Cache::remember('studora.openrouter.live_free_models', now()->addMinutes(10), function (): array {
                $baseUrl = rtrim((string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
                $apiKey = (string) config('services.openrouter.api_key', '');

                $response = Http::withToken($apiKey)->timeout(10)->get("{$baseUrl}/models");
                if (! $response->successful()) {
                    return [];
                }

                $found = [];
                foreach ($response->json('data', []) as $model) {
                    if (! is_array($model) || empty($model['id'])) {
                        continue;
                    }

                    $id = (string) $model['id'];
                    // scaledown/toolcall:free rejects plain chat and only emits tool choices
                    if (str_contains($id, 'toolcall') || str_starts_with($id, '~')) {
                        continue;
                    }

                    $promptPrice = (float) ($model['pricing']['prompt'] ?? 1);
                    $completionPrice = (float) ($model['pricing']['completion'] ?? 1);

                    if (($promptPrice == 0.0 && $completionPrice == 0.0) || str_ends_with($id, ':free')) {
                        $found[] = $id;
                    }
                }

                return array_values(array_unique($found));
            });

            return $live;
        } catch (\Throwable) {
            return [];
        }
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

        // 5. Live zero-cost chat models discovered dynamically from OpenRouter API
        foreach ($this->discoverLiveFreeModels() as $liveModel) {
            $add($liveModel);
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
        $rateLimitedAll = true;
        $lastErrorMessage = 'Semua model OpenRouter sedang sibuk atau tidak tersedia.';

        foreach ($candidates as $model) {
            $attempted[] = $model;

            $result = $this->requestModel($baseUrl, $apiKey, $model, $messages, $tools);

            // If model rejected tool-calling schema specifically, retry this model once without tools
            if ($result['error'] !== null && $tools !== [] && $result['tool_unsupported']) {
                $result = $this->requestModel($baseUrl, $apiKey, $model, $messages, []);
            }

            if ($result['auth_failed']) {
                throw new OpenRouterException('Kredensial OpenRouter ditolak. Periksa OPENROUTER_API_KEY di .env.');
            }

            if ($result['error'] !== null) {
                if (! $result['rate_limited']) {
                    $rateLimitedAll = false;
                }
                $lastErrorMessage = $result['error'];

                continue;
            }

            return [
                'content' => $result['content'],
                'tool_calls' => $result['tool_calls'],
                'model' => $result['model'],
                'attempted_models' => $attempted,
                'usage' => $result['usage'],
            ];
        }

        if ($rateLimitedAll && $attempted !== []) {
            throw new OpenRouterException(
                'Server model gratis OpenRouter saat ini sedang penuh / rate-limit dari penyedia (429). Coba lagi beberapa saat atau pilih model berbayar jika memiliki kredit OpenRouter.'
            );
        }

        throw new OpenRouterException($lastErrorMessage.' ('.count($attempted).' model dicoba).');
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @return array{
     *     content: string,
     *     tool_calls: array<int, array{id: string, name: string, arguments: array<string, mixed>}>,
     *     model: string,
     *     usage: array<string, mixed>,
     *     error: ?string,
     *     auth_failed: bool,
     *     rate_limited: bool,
     *     tool_unsupported: bool
     * }
     */
    private function requestModel(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $messages,
        array $tools,
    ): array {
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
            return $this->errorResult("Model '{$model}' timeout saat dihubungi.");
        }

        if ($response->status() === 401 || $response->status() === 403) {
            return $this->errorResult('Unauthorized', authFailed: true);
        }

        if ($response->status() === 429) {
            return $this->errorResult("Model '{$model}' sedang penuh (rate limit 429).", rateLimited: true);
        }

        if (! $response->successful()) {
            $providerMsg = (string) ($response->json('error.message') ?? "HTTP {$response->status()}");
            $rawMsg = (string) ($response->json('error.metadata.raw') ?? $providerMsg);
            $toolUnsupported = str_contains(strtolower($rawMsg), 'tool') || str_contains(strtolower($providerMsg), 'tool');

            return $this->errorResult(
                "Model '{$model}' gagal merespons: {$providerMsg}",
                toolUnsupported: $toolUnsupported,
            );
        }

        $data = $response->json();
        $choice = $data['choices'][0]['message'] ?? null;

        if (! is_array($choice)) {
            return $this->errorResult("Model '{$model}' mengembalikan respons kosong.");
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
            return $this->errorResult("Model '{$model}' mengembalikan respons kosong.");
        }

        return [
            'content' => $content,
            'tool_calls' => $parsedToolCalls,
            'model' => (string) ($data['model'] ?? $model),
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
            'error' => null,
            'auth_failed' => false,
            'rate_limited' => false,
            'tool_unsupported' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function errorResult(
        string $message,
        bool $authFailed = false,
        bool $rateLimited = false,
        bool $toolUnsupported = false,
    ): array {
        return [
            'content' => '',
            'tool_calls' => [],
            'model' => '',
            'usage' => [],
            'error' => $message,
            'auth_failed' => $authFailed,
            'rate_limited' => $rateLimited,
            'tool_unsupported' => $toolUnsupported,
        ];
    }
}
