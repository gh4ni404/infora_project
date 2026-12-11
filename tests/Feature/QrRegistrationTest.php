<?php

use App\Models\Murid;
use App\Models\School;
use App\Models\SubMenu;
use App\Models\User;
use App\Models\UserMenuPermission;
use Database\Seeders\QrAttendanceMenuSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->school = School::factory()->create();
    $this->operator = User::factory()->create(['school_id' => $this->school->id, 'user_type' => 'super_admin']);
});

test('guests must sign in before viewing or registering a QR', function () {
    $this->get(route('konfigurasi-sekolah.regis-qr.index'))->assertRedirect(route('login'));
    $this->post(route('konfigurasi-sekolah.regis-qr.store'))->assertRedirect(route('login'));
});

test('registration lists active students from the current school and filters registration status', function () {
    $registered = Murid::factory()->denganQr()->create(['school_id' => $this->school->id, 'nama_lengkap' => 'Murid Terdaftar']);
    Murid::factory()->create(['school_id' => $this->school->id, 'nama_lengkap' => 'Murid Belum']);
    Murid::factory()->create(['nama_lengkap' => 'Sekolah Lain']);
    Murid::factory()->nonaktif()->create(['school_id' => $this->school->id, 'nama_lengkap' => 'Murid Nonaktif']);

    $this->actingAs($this->operator)->get(route('konfigurasi-sekolah.regis-qr.index', ['qr_status' => 'terdaftar']))
        ->assertOk()->assertSee('Murid Terdaftar')->assertDontSee('Murid Nonaktif')->assertDontSee('Sekolah Lain');
    expect($registered->toArray())->not->toHaveKey('qr_token');
});

test('registering a student issues one stable QR exposed through the card endpoint', function () {
    $student = Murid::factory()->create(['school_id' => $this->school->id]);

    $this->actingAs($this->operator)->post(route('konfigurasi-sekolah.regis-qr.store'), ['murid_id' => $student->id])
        ->assertRedirect(route('konfigurasi-sekolah.regis-qr.index'))->assertSessionHas('success');
    $token = $student->fresh()->qr_token;
    expect($token)->toHaveLength(48);
    $this->assertDatabaseHas('murids', ['id' => $student->id, 'qr_token' => $token]);
    $this->getJson(route('konfigurasi-sekolah.regis-qr.show', $student))
        ->assertOk()->assertJsonPath('qr_code', 'INFORA:QR:'.$token)
        ->assertJsonPath('nama_lengkap', $student->nama_lengkap)->assertHeader('Cache-Control', 'no-store, private');

    $this->post(route('konfigurasi-sekolah.regis-qr.store'), ['murid_id' => $student->id])->assertSessionHas('success');
    expect($student->fresh()->qr_token)->toBe($token);
});

test('registration rejects inactive and foreign school students', function () {
    $inactive = Murid::factory()->nonaktif()->create(['school_id' => $this->school->id]);
    $foreign = Murid::factory()->create();

    foreach ([$inactive, $foreign] as $student) {
        $this->actingAs($this->operator)->postJson(route('konfigurasi-sekolah.regis-qr.store'), ['murid_id' => $student->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['murid_id'])
            ->assertJsonPath('errors.murid_id.0', 'Murid aktif tidak ditemukan pada sekolah ini.');
        expect($student->fresh()->qr_token)->toBeNull();
    }
});

test('regeneration replaces the QR and revocation preserves the student', function () {
    $student = Murid::factory()->denganQr()->create(['school_id' => $this->school->id]);
    $oldToken = $student->qr_token;

    $this->actingAs($this->operator)->patch(route('konfigurasi-sekolah.regis-qr.update', $student))->assertSessionHas('success');
    expect($student->fresh()->qr_token)->not->toBe($oldToken);
    $this->delete(route('konfigurasi-sekolah.regis-qr.destroy', $student))->assertSessionHas('success');
    $this->assertDatabaseHas('murids', ['id' => $student->id, 'qr_token' => null, 'qr_registered_at' => null]);
    $this->getJson(route('konfigurasi-sekolah.regis-qr.show', $student))->assertNotFound();
});

test('an operator cannot read, regenerate, or revoke another school QR', function () {
    $student = Murid::factory()->denganQr()->create();

    $this->actingAs($this->operator)->getJson(route('konfigurasi-sekolah.regis-qr.show', $student))->assertNotFound();
    $this->patchJson(route('konfigurasi-sekolah.regis-qr.update', $student))->assertNotFound();
    $this->deleteJson(route('konfigurasi-sekolah.regis-qr.destroy', $student))->assertNotFound();
    expect($student->fresh()->qr_token)->toBe($student->qr_token);
});

test('view permission permits viewing a QR but does not permit registering or revoking one', function () {
    $submenu = SubMenu::factory()->create(['route_name' => 'konfigurasi-sekolah.regis-qr', 'dev_progress' => 100]);
    $viewer = User::factory()->create(['school_id' => $this->school->id, 'user_type' => 'guru']);
    UserMenuPermission::create(['user_id' => $viewer->id, 'sub_menu_id' => $submenu->id, 'can_view' => true]);
    $student = Murid::factory()->denganQr()->create(['school_id' => $this->school->id]);

    $this->actingAs($viewer)->getJson(route('konfigurasi-sekolah.regis-qr.show', $student))->assertOk();
    $this->postJson(route('konfigurasi-sekolah.regis-qr.store'), ['murid_id' => $student->id])->assertForbidden();
    $this->deleteJson(route('konfigurasi-sekolah.regis-qr.destroy', $student))->assertForbidden();
});

test('the QR menu seeder activates the existing menu items and keeps their identities', function () {
    $registration = SubMenu::factory()->create(['route_name' => 'konfigurasi-sekolah.regis-qr', 'dev_progress' => 0]);
    $scan = SubMenu::factory()->create(['route_name' => 'absensi-kbm.qrscan', 'dev_progress' => 0]);

    $this->seed(QrAttendanceMenuSeeder::class);

    expect($registration->fresh()->resolveRegisteredUrl())->toBe(route('konfigurasi-sekolah.regis-qr.index'));
    expect($scan->fresh()->resolveRegisteredUrl())->toBe(route('absensi-kbm.qrscan.index'));
});
