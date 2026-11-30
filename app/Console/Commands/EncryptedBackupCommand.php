<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EncryptedBackupCommand extends Command
{
    protected $signature = 'schoolos:backup';

    protected $description = 'Create an encrypted snapshot backup of critical SchoolOS tables in private storage.';

    public function handle(): int
    {
        $tables = ['schools', 'users', 'students', 'guardians', 'fee_invoices', 'fee_payments', 'exam_results', 'audit_logs'];
        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'connection' => config('database.default'),
            'tables' => [],
        ];

        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $snapshot['tables'][$table] = DB::table($table)->get()->toArray();
            }
        }

        $json = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $compressed = gzencode($json, 6) ?: $json;

        $key = (string) (config('schoolos.security.backup_encryption_key') ?: config('app.key'));
        $derivedKey = hash('sha256', $key, true);
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($compressed, 'aes-256-cbc', $derivedKey, OPENSSL_RAW_DATA, $iv);

        if ($cipher === false) {
            $this->error('Encryption failed.');

            return self::FAILURE;
        }

        $filename = 'backups/schoolos-backup-'.now()->format('Y-m-d_His').'.enc';
        Storage::disk('local')->put($filename, $iv.$cipher);

        $this->info("Encrypted backup stored privately at [{$filename}].");

        return self::SUCCESS;
    }
}
