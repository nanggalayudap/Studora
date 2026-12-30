<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AppSetting;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Models\User;
use App\Services\AI\AiToolRegistryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudoraAiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    public function test_ai_disabled_blocks_requests_and_api_key_never_leaks_to_ui(): void
    {
        config(['services.openrouter.api_key' => 'sk-or-super-secret-value-999']);
        AppSetting::setValue('ai_enabled', false, 'boolean');

        Http::fake();

        $this->actingAs($this->owner)
            ->get(route('ai.index'))
            ->assertOk()
            ->assertDontSee('sk-or-super-secret-value-999');

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'assistant_mode' => 'general',
                'prompt' => 'Halo Studora',
            ])
            ->assertSessionHasErrors('ai');

        Http::assertNothingSent();
    }

    public function test_openrouter_errors_are_handled_gracefully(): void
    {
        config(['services.openrouter.api_key' => 'sk-or-test-key']);
        AppSetting::setValue('ai_enabled', true, 'boolean');

        // 1. Rate limit 429
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response(['error' => ['message' => 'Rate limited']], 429),
        ]);

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'assistant_mode' => 'academic',
                'prompt' => 'Analisis IPK saya',
            ])
            ->assertSessionHasErrors('ai');

        // 2. Empty response
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response(['choices' => []], 200),
        ]);

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'assistant_mode' => 'academic',
                'prompt' => 'Analisis IPK saya',
            ])
            ->assertSessionHasErrors('ai');
    }

    public function test_practicum_tools_strictly_anonymize_practicants_and_no_grade_mutation_tool_exists(): void
    {
        config(['services.openrouter.api_key' => 'sk-or-test-key']);
        AppSetting::setValue('ai_enabled', true, 'boolean');

        // Verify no tool mutates practicum scores/grades
        $toolNames = collect(app(AiToolRegistryService::class)->toolDefinitions())
            ->pluck('function.name')
            ->all();
        $this->assertNotContains('update_score', $toolNames);
        $this->assertNotContains('delete_score', $toolNames);
        $this->assertNotContains('finalize_grades', $toolNames);

        // Seed sensitive practicant data
        $period = PracticumPeriod::query()->create(['name' => 'Ganjil', 'academic_year' => '2026/2027', 'status' => 'active']);
        $subject = PracticumSubject::query()->create(['practicum_period_id' => $period->id, 'name' => 'Basis Data']);
        $class = PracticumClass::query()->create(['practicum_subject_id' => $subject->id, 'name' => 'BD A']);
        $practicant = Practicant::query()->create(['nim' => '2405999111', 'full_name' => 'Rahasia Praktikan']);
        $enrollment = Enrollment::query()->create(['practicum_class_id' => $class->id, 'practicant_id' => $practicant->id, 'status' => 'active']);
        $uts = Assessment::query()->create([
            'practicum_class_id' => $class->id,
            'name' => 'UTS Praktikum',
            'assessment_type' => 'uts',
            'max_score' => 100,
            'is_required' => true,
            'included_in_final' => true,
            'status' => 'active',
        ]);
        AssessmentScore::query()->create(['enrollment_id' => $enrollment->id, 'assessment_id' => $uts->id, 'score' => 88]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push([
                    'model' => 'openrouter/free',
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [
                                [
                                    'id' => 'call_stats_1',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'get_practicum_class_statistics',
                                        'arguments' => json_encode(['class_name' => 'BD A']),
                                    ],
                                ],
                                [
                                    'id' => 'call_inc_1',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'get_incomplete_assessments',
                                        'arguments' => json_encode(['class_name' => 'BD A']),
                                    ],
                                ],
                            ],
                        ],
                    ]],
                ], 200)
                ->push([
                    'model' => 'openrouter/free',
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Ringkasan kelas BD A sudah siap dalam bentuk statistik agregat.',
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'assistant_mode' => 'practicum',
                'prompt' => 'Analisis statistik kelas BD A',
            ])
            ->assertRedirect();

        // Crucial privacy assertion: neither NIM nor full_name EVER sent in OpenRouter HTTP payloads
        Http::assertSent(function (HttpRequest $request): bool {
            $body = json_encode($request->data());

            return $body !== false
                && ! str_contains($body, '2405999111')
                && ! str_contains($body, 'Rahasia Praktikan');
        });

        $conversation = AiConversation::query()->firstOrFail();
        $assistantMsg = $conversation->messages()->where('role', 'assistant')->firstOrFail();
        $this->assertContains('get_practicum_class_statistics', $assistantMsg->metadata['tools_used'] ?? []);

        $this->actingAs($this->owner)
            ->get(route('ai.index', ['conversation_id' => $conversation->id]))
            ->assertOk()
            ->assertSee('Ringkasan kelas BD A sudah siap dalam bentuk statistik agregat.');
    }

    public function test_write_tool_stages_preview_and_executes_only_after_explicit_confirmation(): void
    {
        config(['services.openrouter.api_key' => 'sk-or-test-key']);
        AppSetting::setValue('ai_enabled', true, 'boolean');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push([
                    'model' => 'openrouter/free',
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Saya usulkan pembuatan tugas sesuai permintaan Anda. Silakan konfirmasi.',
                            'tool_calls' => [[
                                'id' => 'call_create_task_1',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'create_task',
                                    'arguments' => json_encode([
                                        'title' => 'Tugas Basis Data Jumat',
                                        'due_at' => '2026-10-09 23:59',
                                        'priority' => 'high',
                                        'category' => 'kuliah',
                                    ]),
                                ],
                            ]],
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'assistant_mode' => 'productivity',
                'prompt' => 'Tambahkan tugas Basis Data untuk Jumat.',
            ])
            ->assertRedirect();

        // Must NOT create task automatically before user confirmation
        $this->assertDatabaseCount('tasks', 0);

        $assistantMsg = AiMessage::query()->where('role', 'assistant')->firstOrFail();
        $actionId = $assistantMsg->metadata['pending_actions'][0]['id'];

        $this->actingAs($this->owner)
            ->get(route('ai.index', ['conversation_id' => $assistantMsg->ai_conversation_id]))
            ->assertOk()
            ->assertSee('Tugas Basis Data Jumat')
            ->assertSee('Setujui &amp; Jalankan', false);

        // Confirm action -> NOW task is persisted
        $this->actingAs($this->owner)
            ->post(route('ai.actions.confirm', $assistantMsg), [
                'action_id' => $actionId,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Tugas Basis Data Jumat',
            'priority' => 'high',
            'status' => 'todo',
        ]);
    }

    public function test_ai_automatically_falls_back_across_model_array_when_busy_and_controller_never_locks_model(): void
    {
        config([
            'services.openrouter.api_key' => 'sk-or-test-key',
            'services.openrouter.model' => null,
            'services.openrouter.models' => [
                'model/primary-busy:free',
                'model/secondary-down:free',
                'model/healthy-fallback:free',
            ],
        ]);
        AppSetting::setValue('ai_enabled', true, 'boolean');

        // Creating a conversation without choosing a model leaves model_name null (dynamic selection)
        $this->actingAs($this->owner)
            ->post(route('ai.conversations.store'), ['assistant_mode' => 'general'])
            ->assertRedirect();

        $conversation = AiConversation::query()->firstOrFail();
        $this->assertNull($conversation->model_name);

        // Model 1 returns 429 (busy), Model 2 returns 503 (unavailable), Model 3 answers 200
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Model 1 busy']], 429)
                ->push(['error' => ['message' => 'Model 2 unavailable']], 503)
                ->push([
                    'model' => 'model/healthy-fallback:free',
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Berhasil dijawab oleh model fallback ketiga.',
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'conversation_id' => $conversation->id,
                'prompt' => 'Tes fallback otomatis',
            ])
            ->assertRedirect(route('ai.index', ['conversation_id' => $conversation->id]))
            ->assertSessionHasNoErrors();

        $sentModels = [];
        Http::assertSent(function (HttpRequest $request) use (&$sentModels): bool {
            $sentModels[] = $request->data()['model'] ?? null;

            return true;
        });

        $this->assertSame([
            'model/primary-busy:free',
            'model/secondary-down:free',
            'model/healthy-fallback:free',
        ], $sentModels);

        $assistantMsg = AiMessage::query()->where('role', 'assistant')->firstOrFail();
        $this->assertSame('model/healthy-fallback:free', $assistantMsg->metadata['model']);
        $this->assertCount(3, $assistantMsg->metadata['attempted_models']);
        $this->assertNull($conversation->fresh()->model_name);
    }

    public function test_ai_retries_without_tools_when_model_rejects_tool_calling_schema(): void
    {
        config([
            'services.openrouter.api_key' => 'sk-or-test-key',
            'services.openrouter.model' => null,
            'services.openrouter.models' => ['model/no-tools-support:free'],
        ]);
        AppSetting::setValue('ai_enabled', true, 'boolean');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'No endpoints found that support tool use']], 404)
                ->push([
                    'model' => 'model/no-tools-support:free',
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Studora adalah aplikasi manajemen kuliah dan praktikum.',
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($this->owner)
            ->post(route('ai.send'), [
                'assistant_mode' => 'general',
                'prompt' => 'Aplikasi tentang apa ini?',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ai_messages', [
            'role' => 'assistant',
            'content' => 'Studora adalah aplikasi manajemen kuliah dan praktikum.',
        ]);
    }
}
