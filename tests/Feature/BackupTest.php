<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_backup_creates_zip_with_database_and_prunes_old_copies(): void
    {
        $private = Storage::fake('local');
        Storage::fake('public')->put('demo.jpg', 'ficticio');
        $dir = $private->path('backups');
        $private->put('patients/demo.pdf', 'paciente');
        $private->put('lab-results/demo.pdf', 'laboratorio');
        $key = bin2hex(random_bytes(20));
        config(['security.backup_password' => $key]);
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('CREATE TABLE backup_probe (item TEXT)');
        DB::statement("INSERT INTO backup_probe VALUES ('demo')");
        File::ensureDirectoryExists($dir);
        $before = glob("$dir/respaldo-*.zip");
        touch("$dir/respaldo-2000-01-01_000000.zip");

        $this->artisan('clinic:backup --keep=1')->assertSuccessful();

        $new = array_values(array_diff(glob("$dir/respaldo-*.zip"), $before));
        $this->assertCount(1, $new);
        $this->assertFileDoesNotExist("$dir/respaldo-2000-01-01_000000.zip");
        $zip = new \ZipArchive;
        $zip->open($new[0]);
        $this->assertMatchesRegularExpression('/^db-.*\.(sqlite|sql)$/', $zip->getNameIndex(0));
        $this->assertFalse($zip->getFromName('private/patients/demo.pdf'));
        $zip->setPassword($key);
        $this->assertSame('paciente', $zip->getFromName('private/patients/demo.pdf'));
        $this->assertSame('laboratorio', $zip->getFromName('private/lab-results/demo.pdf'));
        $this->assertSame('ficticio', $zip->getFromName('uploads/demo.jpg'));
        $private->put('restore.sqlite', $zip->getFromIndex(0));
        $copy = new \PDO('sqlite:'.$private->path('restore.sqlite'));
        $this->assertSame('ok', $copy->query('PRAGMA integrity_check')->fetchColumn());
        $this->assertSame('demo', $copy->query('SELECT item FROM backup_probe')->fetchColumn());
        unset($copy);
        $zip->close();
        @unlink($new[0]);
    }
}
