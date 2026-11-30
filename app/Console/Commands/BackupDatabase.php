<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--prune-only : Hanya hapus file backup yang melewati masa retensi}';

    protected $description = 'Buat backup harian database MySQL menggunakan mysqldump dan bersihkan backup lama';

    public function handle(): int
    {
        $directory = $this->backupDirectory();

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error("Tidak dapat membuat direktori backup: {$directory}");

            return self::FAILURE;
        }

        if ($this->option('prune-only')) {
            $deleted = $this->prune($directory);
            $this->info("Pembersihan selesai. {$deleted} file backup lama dihapus.");

            return self::SUCCESS;
        }

        try {
            $file = $this->dump();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $deleted = $this->prune($directory);

        $this->info("Backup database berhasil: {$file}");
        $this->info("Pembersihan selesai. {$deleted} file backup lama dihapus.");

        return self::SUCCESS;
    }

    private function backupDirectory(): string
    {
        $path = (string) config('backup.path', 'backups');

        return str_starts_with($path, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1
            ? $path
            : storage_path('app/'.$path);
    }

    private function dump(): string
    {
        $connection = DB::connection();
        $config = $connection->getConfig();
        $driver = $config['driver'] ?? '';

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Perintah db:backup hanya mendukung koneksi database MySQL/MariaDB.');
        }

        $database = (string) ($config['database'] ?? '');
        $binary = (string) config('backup.mysqldump', 'mysqldump');
        $timestamp = Carbon::now()->format('Y-m-d_His');
        $filename = sprintf('backup-%s-%s.sql', $database ?: 'database', $timestamp);
        $target = $this->backupDirectory().DIRECTORY_SEPARATOR.$filename;
        $temporary = $target.'.tmp';

        $command = [
            $binary,
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? '3306'),
            '--user='.($config['username'] ?? 'root'),
            '--single-transaction',
            '--quick',
            '--routines',
            '--skip-lock-tables',
            '--default-character-set='.($config['charset'] ?? 'utf8mb4'),
            $database,
        ];

        $environment = getenv();
        $environment = is_array($environment) ? $environment : [];

        if (($config['password'] ?? '') !== '') {
            $environment['MYSQL_PWD'] = (string) $config['password'];
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $temporary, 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes, null, $environment);

        if (! is_resource($process)) {
            @unlink($temporary);

            throw new RuntimeException("Tidak dapat menjalankan mysqldump. Pastikan binary '{$binary}' tersedia di server.");
        }

        fclose($pipes[0]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            @unlink($temporary);

            throw new RuntimeException('Backup gagal: '.trim((string) $stderr));
        }

        if (! @rename($temporary, $target)) {
            @unlink($temporary);

            throw new RuntimeException("Backup selesai tetapi gagal disimpan ke {$target}.");
        }

        return $target;
    }

    private function prune(string $directory): int
    {
        $retentionDays = max(1, (int) config('backup.retention_days', 30));
        $threshold = Carbon::now()->subDays($retentionDays)->getTimestamp();
        $deleted = 0;

        foreach (glob($directory.DIRECTORY_SEPARATOR.'backup-*.sql*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $threshold && @unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
