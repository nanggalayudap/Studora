<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AppSetting;
use App\Services\AI\OpenRouterException;
use App\Services\AI\OpenRouterService;
use App\Services\AI\StudoraAiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiController extends Controller
{
    public function index(
        Request $request,
        OpenRouterService $openRouter,
        StudoraAiService $aiService,
    ): View {
        $conversations = AiConversation::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $selectedId = $request->filled('conversation_id')
            ? $request->integer('conversation_id')
            : $conversations->first()?->id;

        $activeConversation = $selectedId
            ? AiConversation::query()->with('messages')->find($selectedId)
            : null;

        return view('ai.index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'modeOptions' => AiConversation::modeOptions(),
            'presetModels' => OpenRouterService::presetModels(),
            'fallbackModels' => $openRouter->candidateModels(),
            'activeModel' => $openRouter->activeModel(),
            'aiEnabled' => $aiService->isEnabled(),
            'openRouterConfigured' => $openRouter->isConfigured(),
        ]);
    }

    public function storeConversation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'assistant_mode' => ['nullable', 'string', Rule::in(array_keys(AiConversation::modeOptions()))],
            'model_name' => ['nullable', 'string', 'max:120'],
        ]);

        $selectedModel = isset($validated['model_name']) && trim($validated['model_name']) !== '' && $validated['model_name'] !== 'auto'
            ? trim($validated['model_name'])
            : null;

        $conversation = AiConversation::query()->create([
            'title' => 'Percakapan Baru',
            'assistant_mode' => $validated['assistant_mode'] ?? 'general',
            'model_name' => $selectedModel,
        ]);

        return Redirect::route('ai.index', ['conversation_id' => $conversation->id]);
    }

    public function send(
        Request $request,
        StudoraAiService $aiService,
    ): RedirectResponse {
        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer', 'exists:ai_conversations,id'],
            'assistant_mode' => ['nullable', 'string', Rule::in(array_keys(AiConversation::modeOptions()))],
            'model_name' => ['nullable', 'string', 'max:120'],
            'prompt' => ['required', 'string', 'max:3000'],
        ]);

        $selectedModel = isset($validated['model_name']) && trim($validated['model_name']) !== '' && $validated['model_name'] !== 'auto'
            ? trim($validated['model_name'])
            : null;

        $conversation = ! empty($validated['conversation_id'])
            ? AiConversation::query()->findOrFail((int) $validated['conversation_id'])
            : AiConversation::query()->create([
                'title' => 'Percakapan Baru',
                'assistant_mode' => $validated['assistant_mode'] ?? 'general',
                'model_name' => $selectedModel,
            ]);

        if (! empty($validated['assistant_mode']) && $conversation->assistant_mode !== $validated['assistant_mode']) {
            $conversation->update(['assistant_mode' => $validated['assistant_mode']]);
        }

        try {
            $aiService->sendMessage(
                conversation: $conversation,
                prompt: $validated['prompt'],
                userId: (int) $request->user()->id,
                modelOverride: $selectedModel ?? $conversation->model_name,
            );
        } catch (OpenRouterException $e) {
            return Redirect::route('ai.index', ['conversation_id' => $conversation->id])
                ->withInput(['prompt' => $validated['prompt']])
                ->withErrors(['ai' => $e->getMessage()]);
        }

        return Redirect::route('ai.index', ['conversation_id' => $conversation->id]);
    }

    public function confirmAction(
        Request $request,
        AiMessage $aiMessage,
        StudoraAiService $aiService,
    ): RedirectResponse {
        $validated = $request->validate([
            'action_id' => ['required', 'string', 'max:80'],
        ]);

        try {
            $aiService->confirmAction($aiMessage, $validated['action_id']);
        } catch (OpenRouterException $e) {
            return Redirect::route('ai.index', ['conversation_id' => $aiMessage->ai_conversation_id])
                ->withErrors(['ai' => $e->getMessage()]);
        }

        return Redirect::route('ai.index', ['conversation_id' => $aiMessage->ai_conversation_id])
            ->with('status', 'Tindakan yang diusulkan Studora AI telah disetujui dan dijalankan.');
    }

    public function cancelAction(
        Request $request,
        AiMessage $aiMessage,
        StudoraAiService $aiService,
    ): RedirectResponse {
        $validated = $request->validate([
            'action_id' => ['required', 'string', 'max:80'],
        ]);

        $aiService->cancelAction($aiMessage, $validated['action_id']);

        return Redirect::route('ai.index', ['conversation_id' => $aiMessage->ai_conversation_id])
            ->with('status', 'Usulan tindakan dibatalkan tanpa mengubah data.');
    }

    public function destroyConversation(AiConversation $aiConversation): RedirectResponse
    {
        $aiConversation->delete();

        return Redirect::route('ai.index')
            ->with('status', 'Riwayat percakapan dihapus.');
    }

    public function clearHistory(): RedirectResponse
    {
        AiConversation::query()->delete();

        return Redirect::route('ai.index')
            ->with('status', 'Seluruh riwayat percakapan Studora AI berhasil dihapus.');
    }

    public function toggle(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('ai_enabled');
        AppSetting::setValue('ai_enabled', $enabled, 'boolean');

        return Redirect::route('ai.index')
            ->with('status', $enabled ? 'Studora AI diaktifkan.' : 'Studora AI dinonaktifkan.');
    }
}
