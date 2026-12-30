<x-app-layout title="Studora AI">
    <x-slot name="header">
        <x-ui.page-header
            title="Studora AI Workspace"
            subtitle="Asisten analitik akademik, praktikum teranonimisasi, produktivitas, dan penyusun draft evaluasi berbasis OpenRouter."
        >
            <x-slot name="actions">
                <form method="POST" action="{{ route('ai.toggle') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="ai_enabled" value="{{ $aiEnabled ? 0 : 1 }}">
                    <button type="submit"
                            class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                        {{ $aiEnabled ? 'Nonaktifkan AI' : 'Aktifkan AI' }}
                    </button>
                </form>
                <a href="{{ route('settings.index') }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Model &amp; Pengaturan
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="danger" class="mb-4">
            <ul class="list-inside list-disc space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if (! $aiEnabled)
        <x-ui.alert type="warning" class="mb-4">
            Studora AI saat ini dalam status <strong>nonaktif</strong>. Aktifkan melalui tombol di kanan atas atau di halaman Pengaturan untuk mulai mengirim prompt.
        </x-ui.alert>
    @elseif (! $openRouterConfigured)
        <x-ui.alert type="warning" class="mb-4">
            <code>OPENROUTER_API_KEY</code> belum diatur pada file <code>.env</code> server. Tambahkan API key OpenRouter di <code>.env</code> untuk terhubung ke model (riwayat chat &amp; pratinjau kontrol tetap tersedia).
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
        {{-- Left Sidebar: Conversations & Modes --}}
        <div class="space-y-4">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Percakapan Baru</h2>
                <form method="POST" action="{{ route('ai.conversations.store') }}" class="mt-3 space-y-2.5">
                    @csrf
                    <div>
                        <x-input-label for="new_mode" value="Mode Asisten" />
                        <select id="new_mode" name="assistant_mode" class="mt-1 block h-9 w-full">
                            @foreach ($modeOptions as $modeKey => $modeLabel)
                                <option value="{{ $modeKey }}" @selected(($activeConversation?->assistant_mode ?? 'general') === $modeKey)>
                                    {{ $modeLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <x-primary-button type="submit" class="w-full justify-center">+ Mulai Percakapan Baru</x-primary-button>
                </form>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink">Riwayat Chat</h2>
                    @if ($conversations->isNotEmpty())
                        <form method="POST" action="{{ route('ai.conversations.clear') }}" onsubmit="return confirm('Hapus seluruh riwayat percakapan Studora AI?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] font-medium text-danger hover:underline">Hapus Semua</button>
                        </form>
                    @endif
                </div>

                @if ($conversations->isEmpty())
                    <p class="mt-3 text-xs text-muted">Belum ada percakapan tersimpan.</p>
                @else
                    <div class="mt-3 space-y-1.5">
                        @foreach ($conversations as $conv)
                            <div class="flex items-center justify-between gap-2 rounded-md border px-2.5 py-2 {{ $activeConversation?->id === $conv->id ? 'border-accent bg-subtle' : 'border-line bg-surface hover:bg-subtle/60' }}">
                                <a href="{{ route('ai.index', ['conversation_id' => $conv->id]) }}" class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-ink">{{ $conv->title }}</p>
                                    <p class="truncate text-[10px] text-secondary">{{ $conv->modeLabel() }}</p>
                                </a>
                                <form method="POST" action="{{ route('ai.conversations.destroy', $conv) }}" onsubmit="return confirm('Hapus percakapan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] text-muted hover:text-danger" title="Hapus percakapan">&times;</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-secondary">Batasan &amp; Privasi</h2>
                <ul class="mt-2 space-y-1.5 text-[11px] text-secondary">
                    <li>• API key hanya diproses di backend Laravel.</li>
                    <li>• Data praktikan dikirim teranonimisasi (tanpa NIM/nama/nilai individu).</li>
                    <li>• Perhitungan IPS, IPK, &amp; nilai akhir selalu dihitung Laravel, bukan AI.</li>
                    <li>• Aksi tulis (buat task/jadwal) wajib konfirmasi pemilik.</li>
                </ul>
            </x-ui.card>
        </div>

        {{-- Main Workspace --}}
        <div class="space-y-4 lg:col-span-3">
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">
                            {{ $activeConversation ? $activeConversation->title : 'Workspace Asisten Studora' }}
                        </h2>
                        <p class="mt-0.5 text-xs text-secondary">
                            Model aktif: <span class="font-mono font-medium text-ink">{{ $activeConversation?->model_name ?: $activeModel }}</span>
                            • Ketersediaan &amp; limit model gratis dapat berubah mengikuti kebijakan OpenRouter.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="{{ $aiEnabled ? 'success' : 'neutral' }}">
                            {{ $aiEnabled ? 'AI Aktif' : 'AI Nonaktif' }}
                        </x-ui.badge>
                        @if ($activeConversation)
                            <x-ui.badge variant="primary">{{ $activeConversation->modeLabel() }}</x-ui.badge>
                        @endif
                    </div>
                </div>

                {{-- Messages Thread --}}
                <div class="mt-4 max-h-[540px] space-y-3 overflow-y-auto pr-1">
                    @if (! $activeConversation || $activeConversation->messages->isEmpty())
                        <div class="rounded-md border border-dashed border-line bg-subtle/40 p-6 text-center">
                            <p class="text-sm font-medium text-ink">Mulai konsultasi dengan Studora AI</p>
                            <p class="mt-1 text-xs text-secondary">
                                Pilih topik cepat di bawah atau tulis pertanyaan Anda sendiri.
                            </p>
                            <div class="mt-4 flex flex-wrap justify-center gap-2"
                                 x-data>
                                @foreach ([
                                    'Ringkas performa IPS/IPK saya dan identifikasi mata kuliah yang nilainya relatif rendah.',
                                    'Analisis statistik kelas praktikum terbaru beserta modul dengan rata-rata terendah.',
                                    'Susun prioritas tugas dan agenda hari ini beserta saran sesi Pomodoro.',
                                    'Buatkan draft ringkasan evaluasi praktikum yang rapi untuk ditinjau.',
                                ] as $samplePrompt)
                                    <button type="button"
                                            onclick="document.getElementById('ai-prompt-input').value = this.dataset.prompt; document.getElementById('ai-prompt-input').focus();"
                                            data-prompt="{{ $samplePrompt }}"
                                            class="rounded-md border border-line bg-surface px-2.5 py-1.5 text-left text-[11px] text-ink transition-colors hover:bg-subtle">
                                        {{ $samplePrompt }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @foreach ($activeConversation->messages as $msg)
                            @php
                                $isUser = $msg->role === 'user';
                                $isToolLog = $msg->role === 'tool';
                                $meta = $msg->metadata ?? [];
                                $toolsUsed = is_array($meta['tools_used'] ?? null) ? $meta['tools_used'] : [];
                                $pendingActions = is_array($meta['pending_actions'] ?? null) ? $meta['pending_actions'] : [];
                            @endphp

                            <div class="rounded-md border px-4 py-3 {{ $isUser ? 'border-accent/40 bg-subtle/70' : ($isToolLog ? 'border-line bg-subtle/30' : 'border-line bg-surface') }}">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span class="font-semibold text-ink">
                                        {{ $isUser ? 'Anda' : ($isToolLog ? 'Eksekusi Sistem Laravel' : 'Studora AI') }}
                                    </span>
                                    <span class="text-muted tabular-nums">{{ $msg->created_at?->translatedFormat('d M H:i') }}</span>
                                </div>

                                <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $msg->content }}</div>

                                @if ($toolsUsed !== [])
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 border-t border-line pt-2 text-[10px] text-secondary">
                                        <span>Data tervalidasi dari Laravel:</span>
                                        @foreach ($toolsUsed as $toolName)
                                            <code class="rounded border border-line bg-subtle px-1.5 py-0.5 text-[10px]">{{ $toolName }}</code>
                                        @endforeach
                                    </div>
                                @endif

                                @if (! $isUser && ! $isToolLog && $activeConversation->assistant_mode === 'report')
                                    <div class="mt-2.5 border-t border-line pt-2" x-data="{ editing: false }">
                                        <button type="button" @click="editing = !editing" class="text-[11px] font-medium text-accent hover:underline">
                                            <span x-text="editing ? 'Tutup Editor Draft' : 'Tinjau & Sunting Draft'"></span>
                                        </button>
                                        <div x-show="editing" class="mt-2">
                                            <textarea rows="6" class="block w-full text-xs">{{ $msg->content }}</textarea>
                                            <p class="mt-1 text-[10px] text-muted">Sunting seperlunya sebelum menyalin draft. Export dokumen resmi tetap dilakukan melalui menu Export Laporan.</p>
                                        </div>
                                    </div>
                                @endif

                                @foreach ($pendingActions as $action)
                                    @php
                                        $actionStatus = $action['status'] ?? 'pending';
                                        $args = is_array($action['arguments'] ?? null) ? $action['arguments'] : [];
                                    @endphp
                                    <div class="mt-3 rounded-md border border-line bg-subtle/60 p-3 text-xs">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-semibold text-ink">Pratinjau Tindakan: {{ $action['label'] ?? $action['tool'] }}</span>
                                            <x-ui.badge variant="{{ $actionStatus === 'executed' ? 'success' : ($actionStatus === 'cancelled' ? 'neutral' : 'warning') }}">
                                                {{ $actionStatus === 'executed' ? 'Dijalankan' : ($actionStatus === 'cancelled' ? 'Dibatalkan' : 'Menunggu Konfirmasi') }}
                                            </x-ui.badge>
                                        </div>
                                        <dl class="mt-2 grid grid-cols-1 gap-1 text-[11px] sm:grid-cols-2">
                                            @foreach ($args as $k => $v)
                                                @if ($v !== null && $v !== '')
                                                    <div>
                                                        <span class="text-secondary">{{ $k }}:</span>
                                                        <span class="font-medium text-ink">{{ is_scalar($v) ? $v : json_encode($v) }}</span>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </dl>

                                        @if ($actionStatus === 'pending')
                                            <div class="mt-3 flex items-center gap-2">
                                                <form method="POST" action="{{ route('ai.actions.confirm', $msg) }}">
                                                    @csrf
                                                    <input type="hidden" name="action_id" value="{{ $action['id'] }}">
                                                    <x-primary-button type="submit">Setujui &amp; Jalankan</x-primary-button>
                                                </form>
                                                <form method="POST" action="{{ route('ai.actions.cancel', $msg) }}">
                                                    @csrf
                                                    <input type="hidden" name="action_id" value="{{ $action['id'] }}">
                                                    <button type="submit" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-secondary hover:bg-subtle hover:text-ink">
                                                        Batalkan
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- Prompt Input Form --}}
                <form method="POST" action="{{ route('ai.send') }}"
                      class="mt-4 border-t border-line pt-4"
                      x-data="{ submitting: false }"
                      @submit="submitting = true">
                    @csrf
                    <input type="hidden" name="conversation_id" value="{{ $activeConversation?->id }}">

                    <div class="mb-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <select name="assistant_mode" class="block h-8 w-full text-xs">
                                @foreach ($modeOptions as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}" @selected(old('assistant_mode', $activeConversation?->assistant_mode ?? 'general') === $modeKey)>
                                        Mode: {{ $modeLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <select name="model_name" class="block h-8 w-full font-mono text-xs">
                                <option value="">Default Sistem ({{ $activeModel }})</option>
                                @foreach ($presetModels as $modelId => $modelDesc)
                                    <option value="{{ $modelId }}" @selected(old('model_name', $activeConversation?->model_name) === $modelId)>
                                        {{ $modelId }} — {{ $modelDesc }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <textarea id="ai-prompt-input"
                              name="prompt"
                              rows="3"
                              required
                              placeholder="Tulis pertanyaan akademik, analisis praktikum, perencanaan tugas, atau permintaan draft laporan..."
                              class="block w-full">{{ old('prompt') }}</textarea>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] text-muted" x-show="!submitting">
                            Tekan Kirim untuk memproses via backend Laravel &amp; OpenRouter.
                        </span>
                        <span class="text-[11px] font-medium text-accent" x-show="submitting" style="display: none;">
                            Memproses permintaan dan memverifikasi data melalui backend Laravel...
                        </span>
                        <x-primary-button type="submit" x-bind:disabled="submitting">
                            Kirim Prompt
                        </x-primary-button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
