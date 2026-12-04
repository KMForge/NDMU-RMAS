<?php

namespace App\Modules\Administration\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

final class MySqlBackupClient
{
    public function dump(string $target): void
    {
        $process = $this->process('mysqldump_binary', 'mysqldump', [
            '--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--set-gtid-purged=OFF',
            '--hex-blob', '--triggers', '--result-file='.$target, '--', DB::connection()->getDatabaseName(),
        ]);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($target) || filesize($target) === 0) {
            throw new RuntimeException('MySQL backup failed. Check the mysqldump path, connection, and database permissions.');
        }
    }

    public function restore(string $dump): void
    {
        $input = fopen($dump, 'rb');
        if ($input === false) {
            throw new RuntimeException('The MySQL dump could not be opened.');
        }

        try {
            $process = $this->process('mysql_binary', 'mysql', [
                '--binary-mode', '--local-infile=0', '--batch', '--database='.DB::connection()->getDatabaseName(),
            ]);
            $process->setInput($input);
            $process->run();
        } finally {
            fclose($input);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('MySQL restore failed. The database may be partially restored. The pre-restore safety backup remains available.');
        }
    }

    /** @param list<string> $arguments */
    private function process(string $configKey, string $binary, array $arguments): Process
    {
        $connection = DB::connection()->getConfig();

        $process = new Process([
            (string) config('backups.'.$configKey, $binary),
            '--no-defaults', '--no-login-paths', '--protocol=tcp', '--default-character-set=utf8mb4',
            '--host='.(string) $connection['host'],
            '--port='.(string) $connection['port'],
            '--user='.(string) $connection['username'],
            ...$arguments,
        ], null, ['MYSQL_PWD' => (string) ($connection['password'] ?? '')]);

        $process->setTimeout((int) config('backups.timeout_seconds', 600));

        return $process;
    }
}
