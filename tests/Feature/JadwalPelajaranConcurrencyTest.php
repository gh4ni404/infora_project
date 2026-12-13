<?php

use App\Models\JadwalPelajaran;
use App\Models\Murid;
use App\Models\PenugasanMengajar;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

test('concurrent schedule and scanner requests keep one session and one attendance record', function () {
    $this->travelTo(Carbon::parse('2026-12-14 07:30:00'));
    $directory = storage_path('framework/testing/jadwal-'.Str::uuid());
    File::ensureDirectoryExists($directory);
    $database = $directory.'/jadwal.sqlite';
    File::put($database, '');
    $originalConnection = DB::getDefaultConnection();
    config()->set('database.connections.jadwal-concurrency', ['driver' => 'sqlite', 'database' => $database, 'busy_timeout' => 5000, 'foreign_key_constraints' => true]);
    $connection = DB::connection('jadwal-concurrency');
    $schema = DB::connection($originalConnection)->select("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL AND type IN ('table', 'index') AND name NOT LIKE 'sqlite_%' ORDER BY CASE type WHEN 'table' THEN 0 ELSE 1 END");
    foreach ($schema as $item) {
        $connection->statement($item->sql);
    }
    $gate = fopen($directory.'/gate', 'c+');
    flock($gate, LOCK_EX);
    $workers = [];
    $workerCode = <<<'PHP'
        putenv('APP_ENV=testing');
        require $argv[1].'/vendor/autoload.php';
        $app = require $argv[1].'/bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $app->instance('env', 'testing');
        config()->set('database.default', 'jadwal-concurrency');
        config()->set('database.connections.jadwal-concurrency', [
            'driver' => 'sqlite', 'database' => $argv[2].'/jadwal.sqlite', 'busy_timeout' => 5000, 'foreign_key_constraints' => true,
        ]);
        config()->set('cache.default', 'jadwal-concurrency');
        config()->set('cache.stores.jadwal-concurrency', [
            'driver' => 'file', 'path' => $argv[2].'/cache', 'lock_path' => $argv[2].'/cache',
        ]);
        Illuminate\Support\Facades\Date::setTestNow(Illuminate\Support\Carbon::parse('2026-12-14 07:30:00'));
        $user = App\Models\User::findOrFail($argv[3]);
        $jadwal = App\Models\JadwalPelajaran::with('penugasan')->findOrFail($argv[4]);
        $murid = App\Models\Murid::findOrFail($argv[5]);
        $service = $app->make(App\Services\SesiPelajaranService::class);
        $gate = fopen($argv[2].'/gate', 'r');
        fwrite(STDOUT, "ready\n");
        flock($gate, LOCK_SH);
        for ($iteration = 0; $iteration < 10; $iteration++) {
            $sesi = (int) $argv[6] % 2 === 0
                ? $service->open($jadwal, '2026-12-14', $user)
                : $service->openManual([
                    'kelas_id' => $jadwal->penugasan->kelas_id, 'mapel_id' => $jadwal->penugasan->mapel_id,
                    'tanggal' => '2026-12-14', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30',
                ], $jadwal->school_id, $user);
            Illuminate\Support\Facades\Auth::setUser($user);
            $request = Illuminate\Http\Request::create('/absensi-kbm/qrscan', 'POST', [
                'qr_code' => 'INFORA:QR:'.$murid->qr_token, 'cakupan' => 'pelajaran', 'sesi_id' => $sesi->id,
            ]);
            $request->headers->set('Accept', 'application/json');
            $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
            $response = $kernel->handle($request);
            if (! in_array($response->getStatusCode(), [200, 201], true)) {
                fwrite(STDERR, $response->getContent());
                exit(1);
            }
            $kernel->terminate($request, $response);
        }
        fclose($gate);
        PHP;

    try {
        DB::setDefaultConnection('jadwal-concurrency');
        $penugasan = PenugasanMengajar::factory()->create();
        $user = User::factory()->create(['school_id' => $penugasan->school_id, 'user_type' => 'super_admin']);
        $jadwal = JadwalPelajaran::factory()->create(['penugasan_mengajar_id' => $penugasan->id]);
        $murid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
        for ($worker = 0; $worker < 3; $worker++) {
            $process = new Process([PHP_BINARY, '-r', $workerCode, base_path(), $directory, (string) $user->id, (string) $jadwal->id, (string) $murid->id, (string) $worker]);
            $workers[] = $process;
            $process->start();
            expect($process->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'ready')))->toBeTrue();
        }
        flock($gate, LOCK_UN);
        foreach ($workers as $process) {
            $process->wait();
            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput());
        }
        expect($connection->table('sesi_absensi_murids')->count())->toBe(1)
            ->and($connection->table('absensi_pelajaran_murids')->count())->toBe(1);
    } finally {
        flock($gate, LOCK_UN);
        fclose($gate);
        foreach ($workers as $process) {
            $process->stop();
        }
        DB::setDefaultConnection($originalConnection);
        DB::purge('jadwal-concurrency');
        File::deleteDirectory($directory);
    }
});
