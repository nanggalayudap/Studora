<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ResetOwnerPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'studora:reset-password
                            {--email= : Email akun pemilik (opsional jika hanya ada satu akun)}
                            {--generate-password : Buat kata sandi acak yang aman tanpa prompt}';

    /**
     * The console command description.
     */
    protected $description = 'Mengatur ulang kata sandi pemilik Studora secara aman dari terminal lokal/server.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->option('email');

        $user = $email
            ? User::query()->where('email', Str::lower(trim((string) $email)))->first()
            : User::query()->first();

        if (! $user) {
            $this->error('Akun pemilik tidak ditemukan.');

            return self::FAILURE;
        }

        $generatedPassword = null;

        if ($this->option('generate-password')) {
            $generatedPassword = Str::password(16);
            $password = $generatedPassword;
        } else {
            $password = (string) $this->secret("Kata sandi baru untuk {$user->email} (minimal 8 karakter)");
            $confirmation = (string) $this->secret('Konfirmasi kata sandi baru');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi kata sandi tidak cocok.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
        ])->save();

        ActivityLog::record(
            action: 'owner.password_reset',
            description: 'Kata sandi pemilik diatur ulang melalui Artisan CLI.',
            entityType: 'user',
            entityId: $user->id,
        );

        $this->info("Kata sandi untuk {$user->email} berhasil diperbarui.");

        if ($generatedPassword !== null) {
            $this->warn("Kata sandi baru (simpan dan segera ubah di Pengaturan): {$generatedPassword}");
        }

        return self::SUCCESS;
    }
}
