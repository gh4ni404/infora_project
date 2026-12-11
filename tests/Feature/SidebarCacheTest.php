<?php

use App\Support\SidebarCache;
use Illuminate\Cache\FileStore;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->cacheDirectory = storage_path('framework/testing/sidebar-'.Str::uuid());
    File::ensureDirectoryExists($this->cacheDirectory);
    config()->set('cache.stores.sidebar-test', [
        'driver' => 'file',
        'path' => $this->cacheDirectory,
        'lock_path' => $this->cacheDirectory,
    ]);
    config()->set('cache.default', 'sidebar-test');
});

afterEach(function () {
    File::deleteDirectory($this->cacheDirectory);
});

test('concurrent invalidations each advance the sidebar version from an uninitialized cache', function () {
    $gate = fopen($this->cacheDirectory.'/gate', 'c+');
    flock($gate, LOCK_EX);
    $workers = [];
    $workerCode = <<<'PHP'
        require $argv[1].'/vendor/autoload.php';
        $app = require $argv[1].'/bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        config()->set('cache.default', 'sidebar-test');
        config()->set('cache.prefix', $argv[3]);
        config()->set('cache.stores.sidebar-test', [
            'driver' => 'file',
            'path' => $argv[2],
            'lock_path' => $argv[2],
        ]);
        $gate = fopen($argv[2].'/gate', 'r');
        fwrite(STDOUT, "ready\n");
        flock($gate, LOCK_SH);
        for ($iteration = 0; $iteration < 100; $iteration++) {
            App\Support\SidebarCache::flushGlobal();
        }
        fclose($gate);
        PHP;

    try {
        for ($worker = 0; $worker < 4; $worker++) {
            $process = new Process([PHP_BINARY, '-r', $workerCode, base_path(), $this->cacheDirectory, config('cache.prefix')]);
            $workers[] = $process;
            $process->start();
            expect($process->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'ready')))->toBeTrue();
        }

        flock($gate, LOCK_UN);

        foreach ($workers as $process) {
            $process->wait();
            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
        }

        expect(SidebarCache::version())->toBe(401);
    } finally {
        fclose($gate);

        foreach ($workers as $process) {
            $process->stop();
        }
    }
});

test('a busy invalidation lock fails without silently advancing the sidebar version', function () {
    Cache::forever(SidebarCache::VERSION_KEY, 9);
    $lock = Cache::lock(SidebarCache::VERSION_KEY.'_lock', 10);
    expect($lock->get())->toBeTrue();

    try {
        expect(fn () => SidebarCache::flushGlobal())->toThrow(LockTimeoutException::class);
        expect(SidebarCache::version())->toBe(9);
    } finally {
        $lock->release();
    }
});

test('a failed cache write reports that the sidebar was not invalidated', function () {
    $directory = $this->cacheDirectory;
    Cache::extend('failed-sidebar-write', fn () => Cache::repository(new class(new Filesystem, $directory) extends FileStore
    {
        public function forever(mixed $key, mixed $value): bool
        {
            return false;
        }
    }));
    config()->set('cache.stores.failed-sidebar-write', ['driver' => 'failed-sidebar-write']);
    config()->set('cache.default', 'failed-sidebar-write');

    expect(fn () => SidebarCache::flushGlobal())->toThrow(RuntimeException::class, 'Versi cache sidebar gagal diperbarui.');

    expect(SidebarCache::version())->toBe(1);
});
