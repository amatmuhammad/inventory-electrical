<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class GeneratePasskeyEnrollmentLink extends Command
{
    protected $signature = 'passkeys:enroll-link {email : Email pengguna} {--minutes=1440 : Masa berlaku link dalam menit}';

    protected $description = 'Buat link pendaftaran passkey sekali pakai untuk pengguna';

    public function handle(): int
    {
        $user = User::query()
            ->where('email', $this->argument('email'))
            ->first();

        if (! $user) {
            $this->error('Pengguna dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $user->is_active) {
            $this->error('Akun pengguna sedang nonaktif.');

            return self::FAILURE;
        }

        $minutes = max(1, (int) $this->option('minutes'));

        $url = URL::temporarySignedRoute(
            'passkeys.enroll',
            now()->addMinutes($minutes),
            ['user' => $user],
        );

        $this->info("Link pendaftaran passkey untuk {$user->name} ({$user->email}):");
        $this->line($url);
        $this->newLine();
        $this->comment("Link berlaku {$minutes} menit. Buka di browser dengan HTTPS/localhost lalu daftarkan passkey.");

        return self::SUCCESS;
    }
}
