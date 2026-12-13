<?php

use App\Models\AbsensiPelajaranMurid;
use App\Models\Gtk;
use App\Models\JadwalPelajaran;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\PenugasanMengajar;
use App\Models\SesiAbsensiMurid;
use App\Models\SubMenu;
use App\Models\User;
use App\Models\UserMenuPermission;
use Database\Seeders\JadwalPelajaranSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(Carbon::parse('2026-12-14 07:30:00'));
});

/** @return array{user: User, penugasan: PenugasanMengajar, data: array<string, mixed>} */
function jadwalPelajaranContext(): array
{
    $penugasan = PenugasanMengajar::factory()->create();
    $penugasan->kelas->update(['ruangan' => 'Ruang 1']);
    $user = User::factory()->create(['school_id' => $penugasan->school_id, 'user_type' => 'super_admin']);
    $data = JadwalPelajaran::factory()->make(['penugasan_mengajar_id' => $penugasan->id])->getAttributes();
    $data['jam_mulai'] = '07:00';
    $data['jam_selesai'] = '08:30';

    return compact('user', 'penugasan', 'data');
}

/** @param array<string, bool> $permissions */
function grantJadwalAccess(User $user, array $permissions, string $route = 'pembelajaran.jadwal-ajar'): SubMenu
{
    $submenu = SubMenu::factory()->create(['name' => 'Jadwal Pelajaran', 'route_name' => $route, 'dev_progress' => 100]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false, ...$permissions,
    ]);

    return $submenu;
}

function jadwalHoliday(PenugasanMengajar $penugasan, string $tanggal): void
{
    KalenderAkademik::create([
        'school_id' => $penugasan->school_id, 'judul_kegiatan' => 'Libur Sekolah', 'tanggal_mulai' => $tanggal,
        'tanggal_selesai' => $tanggal, 'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil', 'kategori' => 'libur',
        'warna' => 'rose', 'libur_kbm' => true,
    ]);
}

test('guests must log in before opening or managing schedules', function (string $method, string $action, array $parameters) {
    $this->{$method}(route('pembelajaran.jadwal-ajar.'.$action, $parameters))->assertRedirect(route('login'));
})->with([
    'list' => ['get', 'index', []], 'create' => ['post', 'store', []],
    'update' => ['put', 'update', [1]], 'delete' => ['delete', 'destroy', [1]],
    'open' => ['post', 'sesi.store', [1]], 'change meeting' => ['patch', 'sesi.update', [1]],
]);

test('a user without schedule access receives 403', function () {
    ['user' => $user] = jadwalPelajaranContext();
    $user->update(['user_type' => 'admin']);
    $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertForbidden();
});

test('readers see schedules and keep all modal forms without mutation buttons', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $user->update(['user_type' => 'admin']);
    grantJadwalAccess($user, ['can_view' => true]);
    $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertOk()
        ->assertSee('Agenda Pertemuan')->assertSee('modalCreateJadwal')->assertSee('modalEditJadwal')->assertSee('modalChangeSesi')
        ->assertSee('aria-label="Lihat Detail Jadwal"', false)->assertSee('modalShowJadwal')
        ->assertDontSee('id="btnOpenCreateJadwal"', false)->assertDontSee('aria-label="Ubah Jadwal Pelajaran"', false)
        ->assertDontSee('aria-label="Buka Pertemuan"', false)
        ->assertViewHas('jadwals', fn ($items) => $items->modelKeys() === [$jadwal->id]);
});

test('readers cannot call schedule or meeting mutations directly', function (string $method, string $action) {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $sesi = SesiAbsensiMurid::factory()->create(['school_id' => $user->school_id, 'jadwal_pelajaran_id' => $jadwal->id]);
    $user->update(['user_type' => 'admin']);
    grantJadwalAccess($user, ['can_view' => true]);
    $parameter = match ($action) {
        'store' => [], 'sesi.update', 'sesi.buka' => [$sesi], default => [$jadwal]
    };
    $this->actingAs($user)->withHeaders(['Accept' => 'application/json'])->{$method}(route('pembelajaran.jadwal-ajar.'.$action, $parameter), $data)->assertForbidden();
})->with([
    'create' => ['post', 'store'], 'update' => ['put', 'update'], 'delete' => ['delete', 'destroy'],
    'open' => ['post', 'sesi.store'], 'change' => ['patch', 'sesi.update'], 'open replacement' => ['post', 'sesi.buka'],
]);

test('an operator creates a schedule from an existing assignment and ignores extra attributes', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $user->update(['user_type' => 'admin']);
    grantJadwalAccess($user, ['can_view' => true, 'can_create' => true]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'ruangan' => 'RUANG PALSU', 'id' => 999, 'lock_version' => 500])
        ->assertSessionHasNoErrors()->assertRedirect(route('pembelajaran.jadwal-ajar.index', ['semester_id' => $penugasan->semester_id]));
    $this->assertDatabaseHas('jadwal_pelajaran', ['school_id' => $penugasan->school_id, 'ruangan' => 'RUANG 1', 'lock_version' => 1]);
    $this->assertDatabaseMissing('jadwal_pelajaran', ['id' => 999]);
});

test('a schedule takes its room from the assignment class without manual room input', function (array $roomInput) {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    unset($data['ruangan']);

    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, ...$roomInput])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('jadwal_pelajaran', ['penugasan_mengajar_id' => $data['penugasan_mengajar_id'], 'ruangan' => 'RUANG 1']);
})->with([
    'no room input' => [[]], 'empty room input' => [['ruangan' => '']],
    'long room input' => [['ruangan' => str_repeat('x', 101)]],
]);

test('regular schedule forms display the automatic room while replacements allow another room', function () {
    ['user' => $user] = jadwalPelajaranContext();

    $response = $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertOk();

    foreach (['create', 'edit', 'change'] as $prefix) {
        preg_match('/<input\b[^>]*id="'.$prefix.'_ruangan"[^>]*>/s', $response->getContent(), $input);
        expect($input[0])->toContain('name="ruangan"');
        if ($prefix === 'change') {
            expect($input[0])->not->toContain('disabled');
        } else {
            expect($input[0])->toContain('disabled')->not->toContain('required');
        }
    }
});

test('a schedule cannot be created before its class room is filled in Data Kelas', function (?string $room) {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $penugasan->kelas->update(['ruangan' => $room]);

    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), $data)
        ->assertSessionHasErrors(['penugasan_mengajar_id' => 'Ruangan kelas belum diisi. Lengkapi ruangan pada Data Kelas sebelum menyimpan jadwal.']);

    $this->assertDatabaseCount('jadwal_pelajaran', 0);
})->with(['missing' => [null], 'empty' => [''], 'whitespace' => ['   ']]);

test('schedule and replacement forms provide the application time picker', function () {
    ['user' => $user] = jadwalPelajaranContext();

    $response = $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertOk();

    foreach (['create', 'edit', 'change'] as $prefix) {
        foreach (['jam_mulai', 'jam_selesai'] as $field) {
            preg_match('/<input\b[^>]*id="'.$prefix.'_'.$field.'"[^>]*>/s', $response->getContent(), $input);
            expect($input[0])->toContain('data-time-value', 'readonly');
            $response->assertSee('aria-controls="'.$prefix.'_'.$field.'_picker"', false)
                ->assertSee('id="'.$prefix.'_'.$field.'_picker"', false);
        }
    }
});

test('an afternoon schedule is stored using the 24 hour format', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();

    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'jam_mulai' => '13:30', 'jam_selesai' => '15:00'])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('jadwal_pelajaran', ['penugasan_mengajar_id' => $data['penugasan_mengajar_id'], 'jam_mulai' => '13:30:00', 'jam_selesai' => '15:00:00']);
});

test('changing an unused schedule assignment takes the room from the new class', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $other = PenugasanMengajar::factory()->create([
        'school_id' => $penugasan->school_id, 'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id,
    ]);
    $other->kelas->update(['ruangan' => 'Ruang 2']);
    unset($data['ruangan']);

    $this->actingAs($user)->put(route('pembelajaran.jadwal-ajar.update', $jadwal), [
        ...$data, 'penugasan_mengajar_id' => $other->id, 'lock_version' => 1,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('jadwal_pelajaran', ['id' => $jadwal->id, 'penugasan_mengajar_id' => $other->id, 'ruangan' => 'RUANG 2', 'lock_version' => 2]);
});

test('a missing class room blocks schedule updates and preserves the previous slot', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $penugasan->kelas->update(['ruangan' => null]);

    $this->actingAs($user)->put(route('pembelajaran.jadwal-ajar.update', $jadwal), [...$data, 'hari' => 2, 'lock_version' => 1])
        ->assertSessionHasErrors('penugasan_mengajar_id');

    $this->assertDatabaseHas('jadwal_pelajaran', ['id' => $jadwal->id, 'hari' => 1, 'ruangan' => 'RUANG 1', 'lock_version' => 1]);
});

test('the schedule page renders prerequisites without a school', function () {
    $user = User::factory()->create(['school_id' => null, 'user_type' => 'super_admin']);
    $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertOk()->assertSee('Siapkan Penugasan Mengajar');
});

test('forged school and foreign assignments are rejected', function () {
    ['user' => $user] = jadwalPelajaranContext();
    ['data' => $foreign] = jadwalPelajaranContext();
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), $foreign)->assertSessionHasErrors('penugasan_mengajar_id');
    $this->assertDatabaseCount('jadwal_pelajaran', 0);
});

test('invalid schedule values return errors without saving', function (string $field, mixed $value, string $error) {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, $field => $value])->assertSessionHasErrors($error);
    $this->assertDatabaseCount('jadwal_pelajaran', 0);
})->with([
    'no assignment' => ['penugasan_mengajar_id', null, 'penugasan_mengajar_id'],
    'invalid day' => ['hari', 8, 'hari'], 'zero JP' => ['jumlah_jp', 0, 'jumlah_jp'],
    'fractional JP' => ['jumlah_jp', 1.5, 'jumlah_jp'], 'too many JP' => ['jumlah_jp', 256, 'jumlah_jp'],
    'reversed times' => ['jam_selesai', '06:00', 'jam_selesai'], 'invalid time' => ['jam_mulai', '25:00', 'jam_mulai'],
    'AM PM time' => ['jam_mulai', '01:30 PM', 'jam_mulai'], 'invalid minutes' => ['jam_mulai', '12:60', 'jam_mulai'],
    'invalid date' => ['tanggal_mulai', '2026-02-30', 'tanggal_mulai'],
    'outside assignment start' => ['tanggal_mulai', '2026-06-30', 'tanggal_mulai'],
    'outside assignment end' => ['tanggal_selesai', '2027-01-01', 'tanggal_mulai'],
    'invalid status' => ['is_active', 'yes', 'is_active'],
]);

test('an active schedule requires active assignment references', function (string $relation) {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    ($relation === 'penugasan' ? $penugasan : $penugasan->{$relation})->update(['is_active' => false]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), $data)->assertSessionHasErrors('penugasan_mengajar_id');
})->with(['penugasan', 'gtk', 'kelas', 'mapel']);

test('a range without the selected weekday is rejected', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-15', 'hari' => 1])
        ->assertSessionHasErrors('hari');
});

test('teacher class and shared room conflicts are rejected', function (string $resource) {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create($data);
    $other = PenugasanMengajar::factory()->create([
        'school_id' => $penugasan->school_id, 'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id,
        'gtk_id' => $resource === 'guru' ? $penugasan->gtk_id : Gtk::factory()->create(['school_id' => $penugasan->school_id])->id,
        'kelas_id' => $resource === 'kelas' ? $penugasan->kelas_id : Kelas::factory()->create([
            'school_id' => $penugasan->school_id, 'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'tingkatan_id' => $penugasan->kelas->tingkatan_id,
        ])->id,
        'mapel_id' => Mapel::factory()->create(['school_id' => $penugasan->school_id])->id,
    ]);
    if ($resource !== 'kelas') {
        $other->kelas->update(['ruangan' => $resource === 'ruang' ? ' ruang 1 ' : 'RUANG 2']);
    }
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [
        ...$data, 'penugasan_mengajar_id' => $other->id, 'ruangan' => 'RUANG PALSU',
    ])->assertSessionHasErrors('jam_mulai');
    $this->assertDatabaseCount('jadwal_pelajaran', 1);
})->with(['guru', 'kelas', 'ruang']);

test('adjacent slots are valid and count toward weekly allocation', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'jam_mulai' => '08:30', 'jam_selesai' => '10:00'])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('jadwal_pelajaran', 2);
});

test('slots on different days do not conflict', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'hari' => 2])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('jadwal_pelajaran', 2);
});

test('date overlap without a shared weekday occurrence is allowed', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create([...$data, 'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-20']);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-21'])
        ->assertSessionHasNoErrors();
});

test('weekly JP overflow is rejected while incomplete allocation is allowed', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create([...$data, 'jumlah_jp' => 3]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'hari' => 2])->assertSessionHasErrors('jumlah_jp');
    $this->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'hari' => 2, 'jumlah_jp' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('jadwal_pelajaran', 2);
});

test('disjoint effective allocations are not summed together', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create([...$data, 'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2026-09-30']);
    JadwalPelajaran::factory()->create([...$data, 'tanggal_mulai' => '2026-10-01', 'tanggal_selesai' => '2026-10-31']);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'hari' => 2, 'jumlah_jp' => 2])->assertSessionHasNoErrors();
});

test('an inactive slot does not reserve a teacher class or room', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), [...$data, 'is_active' => false])->assertSessionHasNoErrors();
});

test('updates and deletes require the current schedule version', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->put(route('pembelajaran.jadwal-ajar.update', $jadwal), [...$data, 'hari' => 2, 'lock_version' => 1])->assertSessionHasNoErrors();
    $this->put(route('pembelajaran.jadwal-ajar.update', $jadwal), [...$data, 'hari' => 3, 'lock_version' => 1])->assertSessionHasErrors('lock_version');
    $this->delete(route('pembelajaran.jadwal-ajar.destroy', $jadwal), ['lock_version' => 1])->assertSessionHasErrors('lock_version');
    $this->delete(route('pembelajaran.jadwal-ajar.destroy', $jadwal), ['lock_version' => 2])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('jadwal_pelajaran', 0);
});

test('foreign schedules and sessions cannot be changed by another school', function () {
    ['user' => $user] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create();
    $this->actingAs($user)->putJson(route('pembelajaran.jadwal-ajar.update', $jadwal), [])->assertForbidden();
    $this->deleteJson(route('pembelajaran.jadwal-ajar.destroy', $jadwal), ['lock_version' => 1])->assertForbidden();
    $this->postJson(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertForbidden();
});

test('filters select schedules by actual semester class teacher and room keys', function (string $field) {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    JadwalPelajaran::factory()->create();
    $value = $field === 'ruangan' ? 'RUANG 1' : $penugasan->{$field};
    $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index', [$field => $value]))->assertOk()
        ->assertViewHas('jadwals', fn ($items) => $items->modelKeys() === [$jadwal->id]);
})->with(['semester_id', 'kelas_id', 'gtk_id', 'ruangan']);

test('an assigned teacher opens the same session used by QR attendance', function () {
    ['user' => $operator, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $this->actingAs($operator)->post(route('pembelajaran.jadwal-ajar.store'), $data)->assertSessionHasNoErrors();
    $jadwal = JadwalPelajaran::first();
    $teacher = User::factory()->create(['school_id' => $penugasan->school_id, 'user_type' => 'guru']);
    $penugasan->gtk->update(['user_id' => $teacher->id]);
    grantJadwalAccess($teacher, ['can_view' => true, 'can_create' => true]);
    $murid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $this->actingAs($teacher)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    $sesi = SesiAbsensiMurid::first();
    $this->actingAs($operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => 'INFORA:QR:'.$murid->qr_token, 'cakupan' => 'pelajaran', 'sesi_id' => $sesi->id])->assertCreated();
    $this->assertDatabaseHas('absensi_pelajaran_murids', ['sesi_absensi_murid_id' => $sesi->id, 'murid_id' => $murid->id]);
    expect($sesi->jadwal_pelajaran_id)->toBe($jadwal->id)->and($sesi->gtk_id)->toBe($penugasan->gtk_id);
});

test('another teacher cannot open an assignment they do not teach', function () {
    ['penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $teacher = User::factory()->create(['school_id' => $penugasan->school_id, 'user_type' => 'guru']);
    Gtk::factory()->create(['school_id' => $penugasan->school_id, 'user_id' => $teacher->id]);
    grantJadwalAccess($teacher, ['can_view' => true, 'can_create' => true]);
    $this->actingAs($teacher)->postJson(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertForbidden();
    $this->assertDatabaseCount('sesi_absensi_murids', 0);
});

test('opening repeatedly from schedule and manual scanner does not duplicate a session', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    $id = SesiAbsensiMurid::first()->id;
    $this->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    $this->post(route('absensi-kbm.qrscan.sesi.store'), [
        'kelas_id' => $penugasan->kelas_id, 'mapel_id' => $penugasan->mapel_id, 'tanggal' => '2026-12-14', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30',
    ])->assertRedirect(route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'sesi_id' => $id, 'tanggal' => '2026-12-14']));
    $this->assertDatabaseCount('sesi_absensi_murids', 1);
});

test('a matching manual session and its attendance are reused when a schedule is added', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $manual = SesiAbsensiMurid::factory()->create([
        'school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id, 'mapel_id' => $penugasan->mapel_id,
        'tanggal' => '2026-12-14', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30',
    ]);
    $murid = Murid::factory()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $attendance = AbsensiPelajaranMurid::factory()->create(['sesi_absensi_murid_id' => $manual->id, 'murid_id' => $murid->id, 'jam_hadir' => '2026-12-14 07:20:00']);
    $murid->update(['kelas_id' => null]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.store'), $data)->assertSessionHasNoErrors();
    $this->post(route('pembelajaran.jadwal-ajar.sesi.store', JadwalPelajaran::first()), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('sesi_absensi_murids', 1);
    expect($manual->fresh()->jadwal_pelajaran_id)->toBe(JadwalPelajaran::first()->id)
        ->and($manual->fresh()->peserta_murid_ids)->toBe([$murid->id])->and($attendance->fresh()->jam_hadir->format('H:i'))->toBe('07:20');
    $this->assertDatabaseCount('absensi_pelajaran_murids', 1);
});

test('holidays prevent opening and recording lesson attendance', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $murid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    jadwalHoliday($penugasan, '2026-12-14');
    $this->get(route('pembelajaran.jadwal-ajar.index'))->assertOk()->assertSee('Libur KBM')->assertViewHas('libur', fn ($event) => $event->judul_kegiatan === 'Libur Sekolah');
    $this->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasErrors('tanggal');
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => 'INFORA:QR:'.$murid->qr_token, 'cakupan' => 'pelajaran', 'sesi_id' => SesiAbsensiMurid::first()->id])->assertUnprocessable()->assertJsonValidationErrors('tanggal');
    $this->assertDatabaseCount('absensi_pelajaran_murids', 0);
});

test('a new meeting cannot be opened for the past future or wrong weekday', function (string $tanggal, int $hari) {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create([...$data, 'hari' => $hari]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => $tanggal])->assertSessionHasErrors('tanggal');
    $this->assertDatabaseCount('sesi_absensi_murids', 0);
})->with([['2026-12-13', 1], ['2026-12-15', 1], ['2026-12-14', 2]]);

test('participants original timing and room survive class transfers and schedule changes', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $murid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    $sesi = SesiAbsensiMurid::first();
    $murid->update(['kelas_id' => null]);
    $newMurid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $penugasan->kelas->update(['ruangan' => 'Ruang Baru']);
    $this->put(route('pembelajaran.jadwal-ajar.update', $jadwal), [...$data, 'jam_mulai' => '13:00', 'jam_selesai' => '14:30', 'lock_version' => 1])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('jadwal_pelajaran', ['id' => $jadwal->id, 'ruangan' => 'RUANG BARU']);
    $this->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    expect($sesi->fresh()->jam_mulai)->toBe('07:00:00')->and($sesi->fresh()->peserta_murid_ids)->toBe([$murid->id]);
    expect($sesi->fresh()->ruangan)->toBe('RUANG 1')->and($sesi->fresh()->jadwal_snapshot['ruangan'])->toBe('RUANG 1');
    $payload = ['cakupan' => 'pelajaran', 'sesi_id' => $sesi->id];
    $this->postJson(route('absensi-kbm.qrscan.store'), [...$payload, 'qr_code' => 'INFORA:QR:'.$murid->qr_token])->assertCreated()->assertJsonPath('attendance.kelas_nama', $penugasan->kelas->nama);
    $this->postJson(route('absensi-kbm.qrscan.store'), [...$payload, 'qr_code' => 'INFORA:QR:'.$newMurid->qr_token])->assertUnprocessable();
    $this->get(route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'sesi_id' => $sesi->id]))->assertViewHas('totalMurid', 1);
    $this->delete(route('pembelajaran.jadwal-ajar.destroy', $jadwal), ['lock_version' => 2])->assertSessionHasErrors('jadwal');
    $this->assertDatabaseCount('absensi_pelajaran_murids', 1);
});

test('cancellation keeps the original meeting and blocks reopening and QR', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $murid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14']);
    $sesi = SesiAbsensiMurid::first();
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), ['tindakan' => 'batal', 'alasan_perubahan' => 'Guru berhalangan'])->assertSessionHasNoErrors();
    $this->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasErrors('tanggal');
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => 'INFORA:QR:'.$murid->qr_token, 'cakupan' => 'pelajaran', 'sesi_id' => $sesi->id])->assertUnprocessable()->assertJsonValidationErrors('sesi_id');
    $this->assertDatabaseCount('sesi_absensi_murids', 1);
    $this->assertDatabaseCount('absensi_pelajaran_murids', 0);
    expect($sesi->fresh()->status)->toBe('dibatalkan');
});

test('a replacement preserves its origin and gets participants when the actual teacher opens it', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $guru = Gtk::factory()->create(['school_id' => $penugasan->school_id]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14']);
    $sesi = SesiAbsensiMurid::first();
    $change = ['tindakan' => 'ganti', 'alasan_perubahan' => 'Guru berhalangan', 'gtk_id' => $guru->id, 'tanggal' => '2026-12-15', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30', 'ruangan' => 'RUANG 2'];
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), $change)->assertSessionHasNoErrors();
    $replacement = SesiAbsensiMurid::where('sesi_asal_id', $sesi->id)->first();
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), $change)->assertSessionHasErrors('tindakan');
    expect($sesi->fresh()->status)->toBe('dibatalkan')->and($replacement->status)->toBe('direncanakan')->and($replacement->peserta_murid_ids)->toBeNull();
    $this->travelTo(Carbon::parse('2026-12-15 07:30'));
    $murid = Murid::factory()->denganQr()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $teacher = User::factory()->create(['school_id' => $penugasan->school_id, 'user_type' => 'guru']);
    $guru->update(['user_id' => $teacher->id]);
    grantJadwalAccess($teacher, ['can_view' => true, 'can_create' => true]);
    $this->actingAs($teacher)->post(route('pembelajaran.jadwal-ajar.sesi.buka', $replacement), ['tanggal' => '2026-12-15'])->assertSessionHasNoErrors();
    $this->actingAs($user)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => 'INFORA:QR:'.$murid->qr_token, 'cakupan' => 'pelajaran', 'sesi_id' => $replacement->id])->assertCreated();
    expect($replacement->fresh()->peserta_murid_ids)->toBe([$murid->id])->and($replacement->fresh()->gtk_id)->toBe($guru->id);
    $this->assertDatabaseCount('sesi_absensi_murids', 2);
});

test('replacement conflicts roll back without cancelling the source', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    JadwalPelajaran::factory()->create([...$data, 'hari' => 2]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14']);
    $sesi = SesiAbsensiMurid::first();
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), [
        'tindakan' => 'ganti', 'alasan_perubahan' => 'Pindah waktu', 'gtk_id' => $penugasan->gtk_id,
        'tanggal' => '2026-12-15', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30', 'ruangan' => 'RUANG 2',
    ])->assertSessionHasErrors('jam_mulai');
    expect($sesi->fresh()->status)->toBe('dibuka');
    $this->assertDatabaseCount('sesi_absensi_murids', 1);
});

test('a meeting with recorded attendance cannot be cancelled', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $murid = Murid::factory()->create(['school_id' => $penugasan->school_id, 'kelas_id' => $penugasan->kelas_id]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14']);
    $sesi = SesiAbsensiMurid::first();
    AbsensiPelajaranMurid::factory()->create(['sesi_absensi_murid_id' => $sesi->id, 'murid_id' => $murid->id]);
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), ['tindakan' => 'batal', 'alasan_perubahan' => 'Tidak jadi'])->assertSessionHasErrors('tindakan');
    expect($sesi->fresh()->status)->toBe('dibuka');
    $this->assertDatabaseCount('absensi_pelajaran_murids', 1);
});

test('assignments referenced by schedules keep their identity but permit status changes', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create($data);
    $payload = $penugasan->refresh()->attributesToArray();
    $this->actingAs($user)->put(route('rombel.penugasan-mengajar.update', $penugasan), [...$payload, 'jp_per_minggu' => 1])->assertSessionHasErrors('jp_per_minggu');
    $this->put(route('rombel.penugasan-mengajar.update', $penugasan), [...$payload, 'is_active' => false])->assertSessionHasNoErrors();
    $this->delete(route('rombel.penugasan-mengajar.destroy', $penugasan), ['lock_version' => 2])->assertSessionHasErrors('jadwal');
    $this->assertDatabaseCount('penugasan_mengajar', 1);
});

test('validation reopens only the originating meeting modal and preserves other form metadata', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14']);
    $sesi = SesiAbsensiMurid::first();
    $this->from(route('pembelajaran.jadwal-ajar.index'))->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), [
        '_modal_id' => 'modalChangeSesi', '_sesi_id' => $sesi->id, 'tindakan' => 'ganti',
    ])->assertSessionHasErrors(['alasan_perubahan', 'tanggal', 'gtk_id'])->assertSessionHasInput('_modal_id', 'modalChangeSesi');
    $response = $this->withCookie(session()->getName(), session()->getId())->get(route('pembelajaran.jadwal-ajar.index'))->assertOk();
    preg_match_all('/id="([^"]+)"[^>]*data-modal-reopen/', $response->getContent(), $matches);
    expect($matches[1])->toBe(['modalChangeSesi']);
    foreach (['modalCreateJadwal', 'modalEditJadwal', 'modalChangeSesi', 'modalDeleteJadwal'] as $modal) {
        $response->assertSee('name="_modal_id" value="'.$modal.'"', false);
    }
});

test('the schedule seeder activates existing navigation without replacing permissions or adding menus', function () {
    ['user' => $user] = jadwalPelajaranContext();
    $submenu = grantJadwalAccess($user, ['can_view' => true]);
    $submenu->update(['dev_progress' => 0]);
    $permission = UserMenuPermission::where('user_id', $user->id)->first()->getAttributes();
    $this->seed(JadwalPelajaranSeeder::class);
    $this->assertDatabaseCount('sub_menus', 1);
    expect($submenu->fresh()->dev_progress)->toBe(100)->and(UserMenuPermission::first()->getAttributes())->toBe($permission);
});

test('each granted schedule mutation works independently of other permissions', function (string $permission, string $method, string $action) {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $user->update(['user_type' => 'admin']);
    grantJadwalAccess($user, ['can_view' => true, $permission => true]);
    $this->actingAs($user)->{$method}(route('pembelajaran.jadwal-ajar.'.$action, $action === 'store' ? [] : [$jadwal]),
        [...$data, 'hari' => 2, 'lock_version' => 1])->assertSessionHasNoErrors()->assertSessionHas('success');
})->with([
    'create' => ['can_create', 'post', 'store'], 'edit' => ['can_edit', 'put', 'update'], 'delete' => ['can_delete', 'delete', 'destroy'],
]);

test('one granted mutation never permits a different action', function (string $permission, string $method, string $action) {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $user->update(['user_type' => 'admin']);
    grantJadwalAccess($user, ['can_view' => true, $permission => true]);
    $this->actingAs($user)->withHeaders(['Accept' => 'application/json'])->{$method}(
        route('pembelajaran.jadwal-ajar.'.$action, $action === 'store' ? [] : [$jadwal]), [...$data, 'lock_version' => 1])->assertForbidden();
})->with([
    'create does not edit' => ['can_create', 'put', 'update'], 'edit does not delete' => ['can_edit', 'delete', 'destroy'], 'delete does not create' => ['can_delete', 'post', 'store'],
]);

test('a planned replacement cannot open after its teacher becomes inactive', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14']);
    $sesi = SesiAbsensiMurid::first();
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $sesi), [
        'tindakan' => 'ganti', 'alasan_perubahan' => 'Guru berhalangan', 'gtk_id' => $penugasan->gtk_id,
        'tanggal' => '2026-12-15', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30', 'ruangan' => 'RUANG 1',
    ])->assertSessionHasNoErrors();
    $replacement = SesiAbsensiMurid::where('sesi_asal_id', $sesi->id)->first();
    $penugasan->gtk->update(['is_active' => false]);
    $this->travelTo(Carbon::parse('2026-12-15 07:30'));
    $this->post(route('pembelajaran.jadwal-ajar.sesi.buka', $replacement), ['tanggal' => '2026-12-15'])->assertSessionHasErrors('tanggal');
    expect($replacement->fresh()->status)->toBe('direncanakan')->and($replacement->fresh()->peserta_murid_ids)->toBeNull();
});

test('schedule room names are escaped in the weekly and meeting views', function () {
    ['user' => $user, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create([...$data, 'ruangan' => '<script>alert(1)</script>']);
    $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertOk()
        ->assertDontSee('<SCRIPT>ALERT(1)</SCRIPT>', false)->assertSee('&lt;SCRIPT&gt;ALERT(1)&lt;/SCRIPT&gt;', false);
});

test('reactivating a weekly slot reuses its planned replacement and preserves the actual teacher', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    $jadwal = JadwalPelajaran::factory()->create($data);
    $teacher = User::factory()->create(['school_id' => $penugasan->school_id, 'user_type' => 'guru']);
    $guru = Gtk::factory()->create(['school_id' => $penugasan->school_id, 'user_id' => $teacher->id]);
    $this->actingAs($user)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-14'])->assertSessionHasNoErrors();
    $original = SesiAbsensiMurid::first();
    $jadwal->update(['is_active' => false]);
    $this->patch(route('pembelajaran.jadwal-ajar.sesi.update', $original), [
        'tindakan' => 'ganti', 'alasan_perubahan' => 'Pengganti minggu berikutnya', 'gtk_id' => $guru->id,
        'tanggal' => '2026-12-21', 'jam_mulai' => '07:00', 'jam_selesai' => '08:30', 'ruangan' => 'RUANG 1',
    ])->assertSessionHasNoErrors();
    $replacement = SesiAbsensiMurid::where('sesi_asal_id', $original->id)->first();
    $this->put(route('pembelajaran.jadwal-ajar.update', $jadwal), [...$data, 'is_active' => true, 'lock_version' => 1])->assertSessionHasNoErrors();
    $this->travelTo(Carbon::parse('2026-12-21 07:30'));
    grantJadwalAccess($teacher, ['can_view' => true, 'can_create' => true]);
    $this->actingAs($teacher)->post(route('pembelajaran.jadwal-ajar.sesi.store', $jadwal), ['tanggal' => '2026-12-21'])
        ->assertSessionHasNoErrors()->assertRedirect(route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'sesi_id' => $replacement->id, 'tanggal' => '2026-12-21']));
    expect($replacement->fresh()->gtk_id)->toBe($guru->id)->and($replacement->fresh()->jadwal_snapshot['guru'])->toBe($guru->nama_lengkap);
    $this->assertDatabaseCount('sesi_absensi_murids', 2);
    $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index', ['tanggal' => '2026-12-21']))->assertViewHas('agenda', fn ($agenda) => count($agenda) === 1 && $agenda[0]['sesi']->id === $replacement->id);
});

test('the schedule table keeps essential columns and supplies full detail for the selected row', function () {
    ['user' => $user, 'penugasan' => $penugasan, 'data' => $data] = jadwalPelajaranContext();
    JadwalPelajaran::factory()->create([...$data, 'ruangan' => 'LAB IPA']);
    $response = $this->actingAs($user)->get(route('pembelajaran.jadwal-ajar.index'))->assertOk();
    preg_match('/<thead>(.*?)<\/thead>/s', $response->getContent(), $head);
    preg_match_all('/<th\b[^>]*>(.*?)<\/th>/s', $head[1], $columns);
    $labels = array_map(fn (string $value): string => trim(html_entity_decode(strip_tags($value))), $columns[1]);
    expect($labels)->toBe(['Hari & Waktu', 'Kelas & Mata Pelajaran', 'Guru', 'Aksi']);

    preg_match('/data-view-jadwal[^>]*data-jadwal="([^"]+)"/s', $response->getContent(), $attributes);
    $detail = json_decode(html_entity_decode($attributes[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);
    expect($detail)->toBe([
        'kelas' => $penugasan->kelas->nama, 'mapel' => $penugasan->mapel->nama,
        'guru' => $penugasan->gtk->nama_lengkap, 'hari' => 'Senin', 'waktu' => '07:00–08:30',
        'ruangan' => 'LAB IPA', 'jumlah_jp' => 2, 'jp_per_minggu' => 4,
        'tahun_ajaran' => '2026/2027', 'semester' => $penugasan->semester->label_semester,
        'masa_berlaku' => '01/07/2026 s.d. 31/12/2026', 'status' => 'Aktif',
    ]);
    $response->assertSee('id="show_jadwal_ruangan"', false)
        ->assertSee('id="show_jadwal_jp_per_minggu"', false)
        ->assertSee('id="btnCloseShowJadwal"', false);
});
