<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudoraFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_private_routes_redirect_guests_to_login(): void
    {
        $routes = [
            route('dashboard'),
            route('settings.index'),
            route('profile.edit'),
            route('academic.overview'),
            route('academic.semesters'),
            route('academic.courses'),
            route('academic.schedules'),
            route('academic.grades'),
            route('academic.gpa-target'),
            route('tasks.index'),
            route('calendar.index'),
            route('practicum.overview'),
            route('practicum.periods'),
            route('practicum.subjects'),
            route('practicum.classes'),
            route('practicum.practicants'),
            route('practicum.modules'),
            route('practicum.scores'),
            route('practicum.analytics'),
            route('practicum.adjustments'),
            route('practicum.exports'),
            route('pomodoro.index'),
            route('ai.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_owner_can_access_dashboard_and_all_navigation_modules(): void
    {
        $user = User::factory()->create(['name' => 'Farhan']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Farhan')
            ->assertSee('Jadwal Kuliah Hari Ini')
            ->assertDontSee('Studora AI Daily Briefing');

        $this->actingAs($user)
            ->get(route('academic.overview'))
            ->assertOk()
            ->assertSee('Overview Akademik');

        $this->actingAs($user)
            ->get(route('practicum.scores'))
            ->assertOk()
            ->assertSee('Input Nilai Praktikum');
    }

    public function test_owner_can_update_application_settings_and_record_activity(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch(route('settings.update'), [
            'timezone' => 'Asia/Jakarta',
            'theme' => 'dark',
            'ai_enabled' => '1',
            'practicum_default_max_score' => 100,
            'pomodoro_focus_minutes' => 30,
            'pomodoro_short_break_minutes' => 5,
            'pomodoro_long_break_minutes' => 15,
            'pomodoro_sessions_before_long_break' => 4,
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('status', 'settings-updated');

        $this->assertTrue((bool) AppSetting::getValue('ai_enabled'));
        $this->assertSame('dark', AppSetting::getValue('theme'));
        $this->assertSame(30, AppSetting::getValue('pomodoro_focus_minutes'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'settings.updated',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Studora AI Daily Briefing')
            ->assertSee('Pengaturan aplikasi Studora diperbarui.');
    }

    public function test_create_owner_command_creates_single_owner_and_blocks_second_user(): void
    {
        $this->artisan('studora:create-owner', [
            '--name' => 'Pemilik Utama',
            '--username' => 'owner',
            '--email' => 'owner@studora.test',
            '--generate-password' => true,
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'owner@studora.test',
            'username' => 'owner',
        ]);

        $this->artisan('studora:create-owner', [
            '--name' => 'User Kedua',
            '--email' => 'second@studora.test',
            '--generate-password' => true,
        ])->assertFailed();

        $this->assertSame(1, User::query()->count());
        $this->assertGreaterThanOrEqual(1, ActivityLog::query()->where('action', 'owner.created')->count());
    }

    public function test_reset_owner_password_command_updates_password(): void
    {
        $user = User::factory()->create([
            'email' => 'owner@studora.test',
            'password' => Hash::make('old-password-123'),
        ]);

        $oldHash = $user->password;

        $this->artisan('studora:reset-password', [
            '--email' => 'owner@studora.test',
            '--generate-password' => true,
        ])->assertSuccessful();

        $user->refresh();
        $this->assertNotSame($oldHash, $user->password);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'owner.password_reset',
        ]);
    }
}
