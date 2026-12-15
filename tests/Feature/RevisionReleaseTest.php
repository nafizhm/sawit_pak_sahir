<?php

namespace Tests\Feature;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevisionReleaseTest extends TestCase
{
    public function test_release_fails_before_creating_an_archive_when_production_assets_are_missing(): void
    {
        Storage::fake('local');

        $this->artisan('plantation:prepare-release')
            ->expectsOutputToContain('Pemeriksaan kesiapan rilis gagal')
            ->assertFailed();

        $this->assertSame([], Storage::disk('local')->allFiles('releases'));
    }

    public function test_release_contains_required_code_assets_and_hashes_without_local_secrets_or_private_data(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $manifestExisted = is_file($manifestPath);
        if (! $manifestExisted) {
            mkdir(dirname($manifestPath), 0777, true);
            file_put_contents($manifestPath, '{}');
        }
        Storage::fake('local');
        Storage::disk('local')->put('sale-attachments/private-note.pdf', 'private attachment');

        try {
            $this->artisan('plantation:prepare-release')->assertSuccessful();
        } finally {
            if (! $manifestExisted) {
                unlink($manifestPath);
                rmdir(dirname($manifestPath));
            }
        }

        $files = Storage::disk('local')->files('releases');
        $package = collect($files)->first(fn ($file) => str_ends_with($file, '.zip'));
        $this->assertNotNull($package);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($package)));
        try {
            $this->assertNotFalse($zip->locateName('app/PlantationAnalytics.php'));
            $this->assertNotFalse($zip->locateName('public/whatsapp-share.js'));
            $this->assertNotFalse($zip->locateName('composer.lock'));
            $this->assertNotFalse($zip->locateName('.env.example'));
            $this->assertFalse($zip->locateName('.env'));
            $this->assertFalse($zip->locateName('vendor.zip'));
            $this->assertFalse($zip->locateName('bootstrap/cache/config.php'));
            $this->assertFalse($zip->locateName('storage/app/private/sale-attachments/private-note.pdf'));
            $manifest = json_decode($zip->getFromName('release-manifest.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertFalse($manifest['includes_vendor']);
            $this->assertTrue($manifest['requires_composer_install']);
            $this->assertSame(hash_file('sha256', base_path('composer.lock')), $manifest['files']['composer.lock']);
            $this->assertStringStartsWith(hash_file('sha256', Storage::disk('local')->path($package)), Storage::disk('local')->get($package.'.sha256'));
        } finally {
            $zip->close();
        }
    }

    public function test_backup_keeps_password_out_of_arguments_and_cleans_temporary_credentials(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('sale-attachments/receipt.pdf', 'pdf fixture');
        config(['database.default' => 'backup_test', 'database.connections.backup_test' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306, 'username' => 'backup_user', 'password' => 'test-only-secret', 'database' => 'test_database']]);
        Process::preventStrayProcesses();
        Process::fake(function (PendingProcess $process) {
            $this->assertSame('mysqldump', $process->command[0]);
            $this->assertStringNotContainsString('test-only-secret', implode(' ', $process->command));
            $destination = collect($process->command)->first(fn ($argument) => str_starts_with($argument, '--result-file='));
            file_put_contents(substr($destination, strlen('--result-file=')), '-- test database dump');

            return Process::result();
        });

        $this->artisan('plantation:backup')->assertSuccessful();

        Process::assertRan(fn (PendingProcess $process) => $process->command[0] === 'mysqldump');
        $files = Storage::disk('local')->allFiles('backups');
        $this->assertSame(0, collect($files)->filter(fn ($file) => str_ends_with($file, '.cnf'))->count());
        $sql = collect($files)->first(fn ($file) => str_ends_with($file, '.sql'));
        $archive = collect($files)->first(fn ($file) => str_ends_with($file, '.zip'));
        $this->assertNotNull($sql);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('local')->path($archive)));
        try {
            $this->assertSame('pdf fixture', $zip->getFromName('sale-attachments/receipt.pdf'));
            $metadata = json_decode($zip->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame(1, $metadata['attachment_files']);
            $this->assertSame(hash_file('sha256', Storage::disk('local')->path($sql)), $metadata['sql_sha256']);
        } finally {
            $zip->close();
        }
    }

    public function test_failed_backup_removes_partial_dump_and_credentials(): void
    {
        Storage::fake('local');
        config(['database.default' => 'backup_test', 'database.connections.backup_test' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'username' => 'test', 'password' => 'test-secret', 'database' => 'test_database']]);
        Process::preventStrayProcesses();
        Process::fake(fn (PendingProcess $process) => Process::result(exitCode: 1));

        $this->artisan('plantation:backup')->assertFailed();

        $this->assertSame([], Storage::disk('local')->allFiles('backups'));
        Process::assertRan(fn (PendingProcess $process) => $process->command[0] === 'mysqldump');
    }
}
