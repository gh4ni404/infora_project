<?php

use App\Models\AbsensiMurid;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\School;
use App\Models\SesiAbsensiMurid;
use App\Models\SubMenu;
use App\Models\User;
use App\Models\UserMenuPermission;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(Carbon::parse('2026-12-11 07:30:00'));
    $this->school = School::factory()->create();
    $this->operator = User::factory()->create(['school_id' => $this->school->id, 'user_type' => 'super_admin']);
    $this->kelas = Kelas::factory()->create(['school_id' => $this->school->id]);
    $this->student = Murid::factory()->denganQr()->create(['school_id' => $this->school->id, 'kelas_id' => $this->kelas->id]);
    $this->qr = 'INFORA:QR:'.$this->student->qr_token;
});

test('guests cannot scan a student QR', function () {
    $this->get(route('absensi-kbm.qrscan.index'))->assertRedirect(route('login'));
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'])->assertUnauthorized();
});

test('the kiosk displays daily and lesson attendance controls', function () {
    $this->actingAs($this->operator)->get(route('absensi-kbm.qrscan.index'))->assertOk()
        ->assertSee('Harian: Masuk / Pulang')->assertSee('Per Jam Pelajaran')->assertSee('Scanner USB')->assertSee('Tes Suara');
});

test('daily scans record arrival and departure once and announce the student name', function () {
    $data = ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'];
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), $data)->assertCreated()
        ->assertJsonPath('already_recorded', false)->assertJsonPath('greeting', $this->student->nama_lengkap.', hadir.');
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertOk()->assertJsonPath('already_recorded', true);
    $this->assertDatabaseCount('absensi_murids', 1);
    $this->assertDatabaseHas('absensi_murids', ['murid_id' => $this->student->id, 'metode' => 'qr_code', 'status' => 'hadir']);

    $this->travelTo(Carbon::parse('2026-12-11 14:00:00'));
    $data['mode'] = 'pulang';
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertOk()->assertJsonPath('already_recorded', false);
    $departure = AbsensiMurid::first()->jam_pulang;
    $this->travelTo(Carbon::parse('2026-12-11 14:15:00'));
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertOk()->assertJsonPath('already_recorded', true);
    expect(AbsensiMurid::first()->jam_pulang->equalTo($departure))->toBeTrue();
});

test('daily attendance is independent for each date and supports the arrival cutoff', function () {
    $data = ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk', 'jam_batas_masuk' => '07:00'];
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), $data)->assertCreated()->assertJsonPath('attendance.status', 'terlambat');
    $this->travelTo(Carbon::parse('2026-12-12 06:45:00'));
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertCreated()->assertJsonPath('attendance.status', 'hadir');
    $this->assertDatabaseCount('absensi_murids', 2);
});

test('a QR scan uses the existing daily record created by face recognition', function () {
    AbsensiMurid::factory()->create(['school_id' => $this->school->id, 'murid_id' => $this->student->id]);

    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'])
        ->assertOk()->assertJsonPath('already_recorded', true);
    $this->assertDatabaseCount('absensi_murids', 1);
});

test('departure without arrival is rejected without creating attendance', function () {
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'pulang'])
        ->assertUnprocessable()->assertJsonValidationErrors(['qr_code']);
    $this->assertDatabaseCount('absensi_murids', 0);
});

test('an absence record is not counted as present and scanning updates it instead of duplicating it', function () {
    $attendance = AbsensiMurid::factory()->create([
        'school_id' => $this->school->id, 'murid_id' => $this->student->id, 'status' => 'izin', 'jam_masuk' => null,
    ]);

    $this->actingAs($this->operator)->get(route('absensi-kbm.qrscan.index'))->assertOk()->assertViewHas('hadir', 0);
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'])
        ->assertCreated()->assertJsonPath('recorded_count', 1);
    $this->assertDatabaseHas('absensi_murids', ['id' => $attendance->id, 'status' => 'hadir', 'metode' => 'qr_code']);
    $this->assertDatabaseCount('absensi_murids', 1);
});

test('malformed or unknown QR payloads do not record attendance', function (string $code) {
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $code, 'cakupan' => 'harian', 'mode' => 'masuk'])
        ->assertUnprocessable()->assertJsonValidationErrors(['qr_code']);
    $this->assertDatabaseCount('absensi_murids', 0);
})->with(['foreign QR' => 'https://example.test', 'unknown token' => 'INFORA:QR:'.str_repeat('a', 48)]);

test('inactive, deleted, or foreign school students cannot record attendance', function (string $state) {
    if ($state === 'inactive') {
        $this->student->update(['is_active' => false]);
    } elseif ($state === 'deleted') {
        $this->student->delete();
    } else {
        $this->student->update(['school_id' => School::factory()->create()->id]);
    }

    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'])
        ->assertUnprocessable()->assertJsonValidationErrors(['qr_code']);
    $this->assertDatabaseCount('absensi_murids', 0);
})->with(['inactive', 'deleted', 'foreign']);

test('regenerated and revoked QR codes cannot be used and attendance history is retained', function () {
    $data = ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'];
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), $data)->assertCreated();
    $this->patch(route('konfigurasi-sekolah.regis-qr.update', $this->student))->assertSessionHas('success');
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertUnprocessable();
    $data['qr_code'] = 'INFORA:QR:'.$this->student->fresh()->qr_token;
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertOk()->assertJsonPath('already_recorded', true);
    $this->delete(route('konfigurasi-sekolah.regis-qr.destroy', $this->student))->assertSessionHas('success');
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertUnprocessable();
    $this->assertDatabaseCount('absensi_murids', 1);
});

test('the same QR records daily attendance and multiple lesson sessions without duplicates', function () {
    $session = SesiAbsensiMurid::factory()->create(['school_id' => $this->school->id, 'kelas_id' => $this->kelas->id]);
    $data = ['qr_code' => $this->qr, 'cakupan' => 'pelajaran', 'sesi_id' => $session->id];
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), $data)->assertCreated()->assertJsonPath('already_recorded', false);
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertOk()->assertJsonPath('already_recorded', true);
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'])->assertCreated();
    $second = SesiAbsensiMurid::factory()->create(['school_id' => $this->school->id, 'kelas_id' => $this->kelas->id, 'jam_mulai' => '08:00', 'jam_selesai' => '09:00']);
    $this->travelTo(Carbon::parse('2026-12-11 08:15:00'));
    $data['sesi_id'] = $second->id;
    $this->postJson(route('absensi-kbm.qrscan.store'), $data)->assertCreated();
    $this->assertDatabaseCount('absensi_pelajaran_murids', 2);
    $this->assertDatabaseCount('absensi_murids', 1);
    $this->get(route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'sesi_id' => $second->id]))
        ->assertOk()->assertSee($this->student->nama_lengkap)->assertSee($second->mapel->nama);
});

test('a lesson scan rejects a student from a different class', function () {
    $session = SesiAbsensiMurid::factory()->create(['school_id' => $this->school->id]);

    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'pelajaran', 'sesi_id' => $session->id])
        ->assertUnprocessable()->assertJsonPath('errors.qr_code.0', 'Murid bukan anggota kelas pada sesi pelajaran ini.');
    $this->assertDatabaseCount('absensi_pelajaran_murids', 0);
});

test('a lesson scan is rejected outside the session time window', function (string $time) {
    $session = SesiAbsensiMurid::factory()->create(['school_id' => $this->school->id, 'kelas_id' => $this->kelas->id]);
    $this->travelTo(Carbon::parse($time));

    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'pelajaran', 'sesi_id' => $session->id])
        ->assertUnprocessable()->assertJsonPath('errors.sesi_id.0', 'Sesi pelajaran belum dimulai atau sudah selesai.');
    $this->assertDatabaseCount('absensi_pelajaran_murids', 0);
})->with(['before start' => '2026-12-11 06:59:00', 'after end' => '2026-12-11 08:01:00']);

test('a lesson scan rejects a missing or foreign school session', function () {
    $session = SesiAbsensiMurid::factory()->create();
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'pelajaran'])
        ->assertUnprocessable()->assertJsonValidationErrors(['sesi_id']);
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'pelajaran', 'sesi_id' => $session->id])
        ->assertUnprocessable()->assertJsonValidationErrors(['sesi_id']);
    $this->assertDatabaseCount('absensi_pelajaran_murids', 0);
});

test('a lesson session is created from the existing school class and subject', function () {
    $mapel = Mapel::factory()->create(['school_id' => $this->school->id]);

    $this->actingAs($this->operator)->post(route('absensi-kbm.qrscan.sesi.store'), [
        'kelas_id' => $this->kelas->id, 'mapel_id' => $mapel->id, 'tanggal' => '2026-12-11', 'jam_mulai' => '07:00', 'jam_selesai' => '08:00',
    ])->assertRedirect()->assertSessionHas('success');
    $this->assertDatabaseHas('sesi_absensi_murids', ['school_id' => $this->school->id, 'kelas_id' => $this->kelas->id, 'mapel_id' => $mapel->id]);
});

test('creating a session rejects reversed times and foreign school class or subject', function () {
    $mapel = Mapel::factory()->create(['school_id' => $this->school->id]);
    $data = ['kelas_id' => $this->kelas->id, 'mapel_id' => $mapel->id, 'tanggal' => '2026-12-11', 'jam_mulai' => '08:00', 'jam_selesai' => '07:00'];
    $this->actingAs($this->operator)->postJson(route('absensi-kbm.qrscan.sesi.store'), $data)
        ->assertUnprocessable()->assertJsonPath('errors.jam_selesai.0', 'Jam selesai harus setelah jam mulai.');
    $data['jam_selesai'] = '09:00';
    $data['kelas_id'] = Kelas::factory()->create()->id;
    $data['mapel_id'] = Mapel::factory()->create()->id;
    $this->postJson(route('absensi-kbm.qrscan.sesi.store'), $data)->assertUnprocessable()->assertJsonValidationErrors(['kelas_id', 'mapel_id']);
    $this->assertDatabaseCount('sesi_absensi_murids', 0);
});

test('view permission does not permit recording attendance or creating lesson sessions', function () {
    $submenu = SubMenu::factory()->create(['route_name' => 'absensi-kbm.qrscan', 'dev_progress' => 100]);
    $viewer = User::factory()->create(['school_id' => $this->school->id, 'user_type' => 'guru']);
    UserMenuPermission::create(['user_id' => $viewer->id, 'sub_menu_id' => $submenu->id, 'can_view' => true]);

    $this->actingAs($viewer)->getJson(route('absensi-kbm.qrscan.index'))->assertOk();
    $this->postJson(route('absensi-kbm.qrscan.store'), ['qr_code' => $this->qr, 'cakupan' => 'harian', 'mode' => 'masuk'])->assertForbidden();
    $this->postJson(route('absensi-kbm.qrscan.sesi.store'), [])->assertForbidden();
});
