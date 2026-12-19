<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateOwnerCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'studora:create-owner
                            {--name= : Nama lengkap pemilik}
                            {--username= : Username opsional untuk login}
                            {--email= : Alamat email pemilik}
                            {--generate-password : Buat kata sandi acak yang aman tanpa prompt}';

    /**
     * The console command description.
     */
    protected $description = 'Membuat akun pemilik tunggal Studora secara aman tanpa password bawaan di repository.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->error('Akun pemilik sudah ada. Studora hanya mendukung satu pengguna pemilik.');
            $this->line('Gunakan perintah `php artisan studora:reset-password` jika perlu mengatur ulang kata sandi.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Nama lengkap pemilik');
        $username = $this->option('username') ?: $this->ask('Username (opsional, tekan Enter untuk melewati)', '');
        $email = $this->option('email') ?: $this->ask('Alamat email pemilik');

        $username = trim((string) $username) !== '' ? trim((string) $username) : null;
        $email = Str::lower(trim((string) $email));

        $generatedPassword = null;

        if ($this->option('generate-password')) {
            $generatedPassword = Str::password(16);
            $password = $generatedPassword;
        } else {
            $password = (string) $this->secret('Kata sandi (minimal 8 karakter)');
            $confirmation = (string) $this->secret('Konfirmasi kata sandi');

            if ($password !== $confirmation) {
                $this->error('Konfirmasi kata sandi tidak cocok.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:64', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => trim((string) $name),
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);

        ActivityLog::record(
            action: 'owner.created',
            description: 'Akun pemilik Studora dibuat melalui Artisan CLI.',
            entityType: 'user',
            entityId: $user->id,
        );

        $this->info("Akun pemilik berhasil dibuat untuk {$user->email}.");

        if ($generatedPassword !== null) {
            $this->warn("Kata sandi sementara (simpan dan segera ubah di Pengaturan): {$generatedPassword}");
        }

        return self::SUCCESS;
    }
}
