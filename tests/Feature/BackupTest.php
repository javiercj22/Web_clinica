<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupTest extends TestCase
{

    public function test_backup_creates_zip_with_database_and_prunes_old_copies(): void
    {
        $dir = storage_path('app/private/backups');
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
        $zip->close();
        @unlink($new[0]);
    }
}
