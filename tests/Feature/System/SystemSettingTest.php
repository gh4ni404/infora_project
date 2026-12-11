<?php

use App\Models\SystemSetting;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->testDirectory = sys_get_temp_dir().'/infora-settings-test-'.Str::uuid();
    File::ensureDirectoryExists($this->testDirectory);
    config()->set('cache.stores.settings-test', [
        'driver' => 'file',
        'path' => $this->testDirectory.'/cache',
        'lock_path' => $this->testDirectory.'/cache',
    ]);
    config()->set('cache.default', 'settings-test');
});

afterEach(function () {
    DB::purge('settings-concurrency');
    File::deleteDirectory($this->testDirectory);
});

test('updating a setting preserves one row per key and accepts a null value', function () {
    $setting = SystemSetting::setValue('school_name', 'Sekolah Awal');
    SystemSetting::setValue('timezone', 'Asia/Makassar');

    $updated = SystemSetting::setValue('school_name', null);

    expect($updated->id)->toBe($setting->id)
        ->and(SystemSetting::getValue('school_name', 'Belum diisi'))->toBe('Belum diisi')
        ->and(SystemSetting::getValue('timezone'))->toBe('Asia/Makassar');
    $this->assertDatabaseCount('system_settings', 2);
    $this->assertDatabaseHas('system_settings', ['id' => $setting->id, 'setting_value' => null]);
});

test('the database accepts duplicate setting keys from imported data', function () {
    SystemSetting::setValue('school_name', 'Sekolah Awal');

    DB::table('system_settings')->insert([
        'setting_key' => 'school_name',
        'setting_value' => 'Sekolah Lain',
    ]);

    $this->assertDatabaseCount('system_settings', 2);
    $this->assertDatabaseHas('system_settings', ['setting_key' => 'school_name', 'setting_value' => 'Sekolah Awal']);
    $this->assertDatabaseHas('system_settings', ['setting_key' => 'school_name', 'setting_value' => 'Sekolah Lain']);
});

test('a busy setting lock fails without inserting a duplicate row', function () {
    $lock = Cache::lock('infora_system_setting_'.hash('sha256', 'school_name'), 10);
    expect($lock->get())->toBeTrue();

    try {
        expect(fn () => SystemSetting::setValue('school_name', 'Sekolah Awal'))->toThrow(LockTimeoutException::class);
        $this->assertDatabaseCount('system_settings', 0);
    } finally {
        $lock->release();
    }
});

test('a lock for one setting key does not block writing a different key', function () {
    $lock = Cache::lock('infora_system_setting_'.hash('sha256', 'school_name'), 10);
    expect($lock->get())->toBeTrue();

    try {
        SystemSetting::setValue('timezone', 'Asia/Makassar');

        $this->assertDatabaseHas('system_settings', ['setting_key' => 'timezone', 'setting_value' => 'Asia/Makassar']);
    } finally {
        $lock->release();
    }
});

test('updating a setting does not delete or merge imported duplicate rows', function () {
    DB::table('system_settings')->insert([
        ['setting_key' => 'school_name', 'setting_value' => 'Sekolah Awal'],
        ['setting_key' => 'school_name', 'setting_value' => 'Sekolah Lain'],
    ]);

    $updated = SystemSetting::setValue('school_name', 'Sekolah Diperbarui');

    $this->assertDatabaseCount('system_settings', 2);
    $this->assertDatabaseHas('system_settings', ['id' => $updated->id, 'setting_value' => 'Sekolah Diperbarui']);
    expect(SystemSetting::query()->where('id', '!=', $updated->id)->value('setting_value'))
        ->toBeIn(['Sekolah Awal', 'Sekolah Lain']);
});

test('concurrent application writes to the same setting key create only one row without a unique constraint', function () {
    $databasePath = $this->testDirectory.'/settings.sqlite';
    File::put($databasePath, '');
    config()->set('database.connections.settings-concurrency', [
        'driver' => 'sqlite',
        'database' => $databasePath,
        'busy_timeout' => 5000,
    ]);
    $connection = DB::connection('settings-concurrency');
    $connection->getSchemaBuilder()->create('system_settings', function (Blueprint $table): void {
        $table->id();
        $table->string('setting_key')->index();
        $table->text('setting_value')->nullable();
        $table->timestamps();
    });
    $gate = fopen($this->testDirectory.'/gate', 'c+');
    flock($gate, LOCK_EX);
    $workers = [];
    $workerCode = <<<'PHP'
        require $argv[1].'/vendor/autoload.php';
        $app = require $argv[1].'/bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        config()->set('database.default', 'settings-concurrency');
        config()->set('database.connections.settings-concurrency', [
            'driver' => 'sqlite',
            'database' => $argv[2].'/settings.sqlite',
            'busy_timeout' => 5000,
        ]);
        config()->set('cache.default', 'settings-test');
        config()->set('cache.prefix', $argv[3]);
        config()->set('cache.stores.settings-test', [
            'driver' => 'file',
            'path' => $argv[2].'/cache',
            'lock_path' => $argv[2].'/cache',
        ]);
        $gate = fopen($argv[2].'/gate', 'r');
        fwrite(STDOUT, "ready\n");
        flock($gate, LOCK_SH);
        for ($iteration = 0; $iteration < 25; $iteration++) {
            App\Models\SystemSetting::setValue('school_name', 'worker-'.$argv[4]);
        }
        fclose($gate);
        PHP;

    try {
        for ($worker = 0; $worker < 4; $worker++) {
            $process = new Process([PHP_BINARY, '-r', $workerCode, base_path(), $this->testDirectory, config('cache.prefix'), (string) $worker]);
            $workers[] = $process;
            $process->start();
            expect($process->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'ready')))->toBeTrue();
        }

        flock($gate, LOCK_UN);

        foreach ($workers as $process) {
            $process->wait();
            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
        }

        expect($connection->table('system_settings')->count())->toBe(1)
            ->and($connection->table('system_settings')->value('setting_value'))->toBeIn(['worker-0', 'worker-1', 'worker-2', 'worker-3']);
    } finally {
        fclose($gate);

        foreach ($workers as $process) {
            $process->stop();
        }
    }
});
