<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

class BackupPlantation extends Command
{
    protected $signature = 'plantation:backup {--binary=mysqldump : Lokasi executable mysqldump}';

    protected $description = 'Cadangkan database MySQL dan lampiran kebun ke penyimpanan privat';

    public function handle(): int
    {
        $connection = DB::connection()->getConfig();
        if (($connection['driver'] ?? '') !== 'mysql') {
            $this->error('Backup ini mendukung MySQL. Gunakan backup native penyedia untuk koneksi lain.');

            return self::FAILURE;
        }
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $prefix = 'backups/plantation-'.now()->format('Ymd-His').'-'.Str::random(8);
        $sqlPath = $disk->path($prefix.'.sql');
        $zipPath = $disk->path($prefix.'-files.zip');
        $credentialsPath = $disk->path('backups/.credentials-'.Str::uuid().'.cnf');
        $quote = static fn (string $value): string => '"'.str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '\\r', '\\n'], $value).'"';
        $lines = ['[client]'];
        foreach (['host', 'port', 'username', 'password'] as $key) {
            $name = $key === 'username' ? 'user' : $key;
            if (isset($connection[$key])) {
                $lines[] = $name.'='.$quote((string) $connection[$key]);
            }
        }
        $archive = new ZipArchive;
        try {
            File::put($credentialsPath, implode("\n", $lines)."\n");
            $result = Process::timeout(300)->run([
                (string) $this->option('binary'), '--defaults-extra-file='.$credentialsPath,
                '--single-transaction', '--quick', '--routines', '--triggers', '--events', '--no-tablespaces', '--set-gtid-purged=OFF',
                '--result-file='.$sqlPath, (string) $connection['database'],
            ]);
            if (! $result->successful() || ! File::exists($sqlPath) || File::size($sqlPath) === 0) {
                throw new \RuntimeException('Dump database tidak berhasil. Periksa executable, koneksi, dan hak backup database.');
            }
            if ($archive->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new \RuntimeException('Arsip lampiran tidak dapat dibuat.');
            }
            $fileCount = 0;
            foreach (['harvest-attachments', 'sale-attachments', 'transaction-attachments'] as $folder) {
                foreach ($disk->allFiles($folder) as $file) {
                    if (! $archive->addFile($disk->path($file), $file)) {
                        throw new \RuntimeException('Lampiran tidak dapat dimasukkan ke backup.');
                    }
                    $fileCount++;
                }
            }
            $manifest = ['created_at' => now()->toIso8601String(), 'driver' => 'mysql', 'database' => $connection['database'], 'sql_file' => basename($sqlPath), 'sql_sha256' => hash_file('sha256', $sqlPath), 'attachment_files' => $fileCount];
            $archive->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            if (! $archive->close()) {
                throw new \RuntimeException('Arsip backup tidak dapat diselesaikan.');
            }
            $this->info('Database: '.$sqlPath);
            $this->info('Lampiran: '.$zipPath);
            $this->line('SHA256 database: '.$manifest['sql_sha256']);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if ($archive->status === ZipArchive::ER_OK) {
                try {
                    $archive->close();
                } catch (Throwable) {
                }
            }
            File::delete([$sqlPath, $zipPath]);
            $this->error('Backup gagal: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            File::delete($credentialsPath);
        }
    }
}
