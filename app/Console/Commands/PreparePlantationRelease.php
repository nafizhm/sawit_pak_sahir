<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

class PreparePlantationRelease extends Command
{
    protected $signature = 'plantation:prepare-release';

    protected $description = 'Siapkan ZIP kode dan aset produksi tanpa kredensial, database, atau lampiran privat';

    public function handle(): int
    {
        $missing = collect(['vendor/autoload.php', 'bootstrap/app.php', 'composer.lock', 'public/build/manifest.json'])
            ->reject(fn (string $file): bool => File::isFile(base_path($file)));
        if ($missing->isNotEmpty()) {
            $this->error('Pemeriksaan kesiapan rilis gagal. File wajib tidak ditemukan: '.$missing->implode(', '));

            return self::FAILURE;
        }

        if (File::exists(base_path('public/hot'))) {
            $this->error('Pemeriksaan kesiapan rilis gagal. Hentikan server Vite sebelum menyiapkan paket produksi.');

            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        $disk->makeDirectory('releases');
        $path = $disk->path('releases/plantation-revision-'.now()->format('Ymd-His').'-'.Str::random(8).'.zip');
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            $this->error('Paket rilis tidak dapat dibuat.');

            return self::FAILURE;
        }
        try {
            $hashes = [];
            foreach (['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes'] as $folder) {
                foreach (File::allFiles(base_path($folder)) as $file) {
                    $relative = str_replace('\\', '/', $folder.'/'.$file->getRelativePathname());
                    if ($file->isLink() || str_starts_with($relative, 'public/storage/') || str_starts_with($relative, 'bootstrap/cache/') || in_array($relative, ['public/hot', 'public/vendor.zip'], true)) {
                        continue;
                    }
                    if (in_array(strtolower($file->getExtension()), ['sql', 'sqlite', 'sqlite3', 'zip', 'cnf', 'pem', 'key'], true) || str_starts_with($file->getFilename(), '.env')) {
                        continue;
                    }
                    $this->add($archive, $file->getPathname(), $relative, $hashes);
                }
            }
            foreach (['artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', '.env.example', 'PANDUAN_REVISI_KLIEN.md'] as $file) {
                if (File::isFile(base_path($file))) {
                    $this->add($archive, base_path($file), $file, $hashes);
                }
            }
            foreach (['bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
                $archive->addEmptyDir($directory);
            }
            $manifest = ['created_at' => now()->toIso8601String(), 'php' => '^8.3', 'requires_composer_install' => true, 'includes_vendor' => false, 'includes_private_data' => false, 'files' => $hashes];
            $archive->addFromString('release-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            if (! $archive->close()) {
                throw new \RuntimeException('Paket tidak dapat diselesaikan.');
            }
            File::put($path.'.sha256', hash_file('sha256', $path).'  '.basename($path).PHP_EOL);
            $this->info('Paket rilis: '.$path);
            $this->line('Paket tidak memuat vendor. Jalankan composer install --no-dev --optimize-autoloader pada target atau direktori staging.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            try {
                $archive->close();
            } catch (Throwable) {
            }
            File::delete($path);
            $this->error('Pembuatan paket gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    /** @param array<string, string> $hashes */
    private function add(ZipArchive $archive, string $source, string $relative, array &$hashes): void
    {
        if (! $archive->addFile($source, $relative)) {
            throw new \RuntimeException('File rilis tidak dapat ditambahkan: '.$relative);
        }
        $hashes[$relative] = hash_file('sha256', $source);
    }
}
