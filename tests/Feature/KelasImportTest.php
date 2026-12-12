<?php

use App\Models\Gtk;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\PenugasanMengajar;
use App\Models\School;
use App\Models\SubMenu;
use App\Models\TahunAjaran;
use App\Models\Tingkatan;
use App\Models\User;
use App\Models\UserMenuPermission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->withoutVite();
});

/** @return array{school: School, user: User, tahun: TahunAjaran, tingkatan: Tingkatan} */
function kelasImportContext(): array
{
    $school = School::factory()->smk()->create();
    $user = User::factory()->create(['school_id' => $school->id, 'user_type' => 'super_admin']);
    $tahun = TahunAjaran::factory()->create(['school_id' => $school->id, 'tahun' => '2026/2027']);
    $tingkatan = Tingkatan::factory()->create(['school_id' => $school->id, 'kode' => 'X', 'nama' => 'Kelas X', 'tingkat_angka' => 10]);

    return compact('school', 'user', 'tahun', 'tingkatan');
}

/** @param array<int, array<int, mixed>> $rows */
function kelasImportSpreadsheet(array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
    $path = tempnam(sys_get_temp_dir(), 'infora-kelas-');
    (new Xlsx($spreadsheet))->save($path);
    $contents = file_get_contents($path);
    unlink($path);
    $spreadsheet->disconnectWorksheets();

    return UploadedFile::fake()->createWithContent('kelas.xlsx', $contents);
}

/** @param array<string, bool> $permissions */
function grantKelasImportAccess(User $user, array $permissions): void
{
    $user->update(['user_type' => 'admin']);
    $submenu = SubMenu::factory()->create([
        'route_name' => 'rombel.kelas', 'dev_progress' => 100, 'dev_stage' => 'Selesai',
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
        ...$permissions,
    ]);
}

test('guests must log in before downloading a class template or importing classes', function () {
    $this->get(route('rombel.kelas.template'))->assertRedirect(route('login'));
    $this->post(route('rombel.kelas.import'))->assertRedirect(route('login'));
});

test('users without class menu access receive 403 for template and import requests', function () {
    $user = User::factory()->create(['user_type' => 'admin']);

    $this->actingAs($user)->getJson(route('rombel.kelas.template'))->assertForbidden();
    $this->postJson(route('rombel.kelas.import'))->assertForbidden();
    $this->assertDatabaseCount('kelas', 0);
});

test('readers can download the class template while only creators can import', function () {
    ['user' => $user] = kelasImportContext();
    grantKelasImportAccess($user, ['can_view' => true]);

    $this->actingAs($user)->get(route('rombel.kelas.template'))->assertOk();
    $this->get(route('rombel.kelas.index'))->assertOk()
        ->assertDontSee('id="btnOpenImportKelas"', false)->assertSee('id="modalImportKelas"', false);
    $this->postJson(route('rombel.kelas.import'))->assertForbidden();
    $this->assertDatabaseCount('kelas', 0);
});

test('edit permission alone does not authorize a class import', function () {
    ['user' => $user] = kelasImportContext();
    grantKelasImportAccess($user, ['can_view' => true, 'can_edit' => true]);

    $this->actingAs($user)->postJson(route('rombel.kelas.import'))->assertForbidden();
    $this->assertDatabaseCount('kelas', 0);
});

test('the class page provides an import modal with a school year field inside its form', function () {
    ['user' => $user] = kelasImportContext();

    $this->actingAs($user)->get(route('rombel.kelas.index'))->assertOk()
        ->assertSee('aria-label="Import Data Kelas dari Excel"', false)
        ->assertSee(route('rombel.kelas.template'))
        ->assertSeeInOrder(['id="formImportKelas"', 'id="import_tahun_ajaran_id"', 'id="modalImportKelas_file"'], false);
});

test('the class template contains seven columns and scoped active references', function () {
    ['school' => $school, 'user' => $user] = kelasImportContext();
    Jurusan::factory()->create(['school_id' => $school->id, 'kode' => 'PPLG']);
    Gtk::factory()->create(['school_id' => $school->id, 'nip' => '001985010120100101', 'nama_lengkap' => 'Budi Santoso']);
    Tingkatan::factory()->create(['kode' => 'ASING']);
    Tingkatan::factory()->create(['school_id' => $school->id, 'kode' => 'NONAKTIF', 'tingkat_angka' => 11, 'is_active' => false]);

    $response = $this->actingAs($user)->get(route('rombel.kelas.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
    $spreadsheet = IOFactory::load($file->getRealPath());

    expect($spreadsheet->getSheet(0)->rangeToArray('A1:G1')[0])->toBe([
        'Kode Kelas*', 'Nama Kelas*', 'Kode Tingkatan*', 'Kode Jurusan', 'Ruangan', 'Kapasitas', 'NIP Wali Kelas',
    ]);
    expect($spreadsheet->getSheet(0)->getHighestDataColumn())->toBe('G');
    expect($spreadsheet->getSheetCount())->toBe(2);
    expect($spreadsheet->getSheet(1)->getCell('A2')->getValue())->toBe('X');
    expect($spreadsheet->getSheet(1)->getCell('A3')->getValue())->toBeNull();
    expect($spreadsheet->getSheet(1)->getCell('C2')->getValue())->toBe('PPLG');
    expect($spreadsheet->getSheet(1)->getCell('E2')->getValue())->toBe('001985010120100101');
    $spreadsheet->disconnectWorksheets();
});

test('the generated template imports an active class into the selected school year', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun, 'tingkatan' => $tingkatan] = kelasImportContext();
    $response = $this->actingAs($user)->get(route('rombel.kelas.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());

    $this->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertRedirect(route('rombel.kelas.index', ['tahun_ajaran_id' => $tahun->id]))
        ->assertSessionHas('success', 'Impor kelas selesai: 1 data baru, 0 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseHas('kelas', [
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'tingkatan_id' => $tingkatan->id,
        'kode' => 'X-1', 'kapasitas' => 36, 'is_active' => true,
    ]);
});

test('class imports resolve department and homeroom teacher codes without losing leading zeroes', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $jurusan = Jurusan::factory()->create(['school_id' => $school->id, 'kode' => 'PPLG']);
    $wali = Gtk::factory()->create(['school_id' => $school->id, 'nip' => '001985010120100101']);
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan', 'Kode Jurusan', 'Ruangan', 'Kapasitas', 'NIP Wali Kelas'],
        ['x-pplg-1', 'X PPLG 1', 'x', 'pplg', 'ruang 101', 40, '001985010120100101'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('kelas', [
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'kode' => 'X-PPLG-1',
        'jurusan_id' => $jurusan->id, 'wali_kelas_id' => $wali->id, 'ruangan' => 'Ruang 101', 'kapasitas' => 40, 'is_active' => true,
    ]);
});

test('minimal CSV imports use the existing capacity default and ignore status and notes', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $file = UploadedFile::fake()->createWithContent('kelas.csv', "Kode Kelas,Nama Kelas,Kode Tingkatan,Status Aktif,is_active,Keterangan\nX-1,Kelas X 1,X,Nonaktif,0,Catatan impor\n");

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('kelas', [
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'kode' => 'X-1',
        'kapasitas' => 36, 'is_active' => true, 'keterangan' => null,
    ]);
});

test('updating by class code preserves its identity optional values and teaching references', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun, 'tingkatan' => $tingkatan] = kelasImportContext();
    $jurusan = Jurusan::factory()->create(['school_id' => $school->id]);
    $wali = Gtk::factory()->create(['school_id' => $school->id]);
    $kelas = Kelas::factory()->nonaktif()->create([
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'tingkatan_id' => $tingkatan->id,
        'kode' => 'X-1', 'nama' => 'Kelas Lama', 'jurusan_id' => $jurusan->id, 'wali_kelas_id' => $wali->id,
        'ruangan' => 'Ruang Lama', 'kapasitas' => 38, 'keterangan' => 'Catatan lama',
    ]);
    $penugasan = PenugasanMengajar::factory()->create([
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'kelas_id' => $kelas->id,
    ]);
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan', 'Kode Jurusan', 'Ruangan', 'Kapasitas', 'NIP Wali Kelas', 'Status Aktif', 'Keterangan'],
        ['X-1', 'Kelas Baru', 'X', '', '', '', '', 'Aktif', 'Catatan baru'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor kelas selesai: 0 data baru, 1 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('kelas', 1);
    $this->assertDatabaseHas('kelas', [
        'id' => $kelas->id, 'nama' => 'Kelas Baru', 'jurusan_id' => $jurusan->id, 'wali_kelas_id' => $wali->id,
        'ruangan' => 'Ruang Lama', 'kapasitas' => 38, 'is_active' => false, 'keterangan' => 'Catatan lama',
    ]);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'kelas_id' => $kelas->id]);
});

test('matching class codes in other school years create a separate class', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun, 'tingkatan' => $tingkatan] = kelasImportContext();
    $otherYear = TahunAjaran::factory()->create(['school_id' => $school->id, 'tahun' => '2025/2026']);
    $existing = Kelas::factory()->create([
        'school_id' => $school->id, 'tahun_ajaran_id' => $otherYear->id, 'tingkatan_id' => $tingkatan->id,
        'kode' => 'X-1', 'nama' => 'Kelas Tahun Lama',
    ]);
    $file = kelasImportSpreadsheet([['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan'], ['X-1', 'Kelas Tahun Baru', 'X']]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor kelas selesai: 1 data baru, 0 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('kelas', 2);
    $this->assertDatabaseHas('kelas', ['id' => $existing->id, 'nama' => 'Kelas Tahun Lama']);
    $this->assertDatabaseHas('kelas', ['tahun_ajaran_id' => $tahun->id, 'kode' => 'X-1', 'nama' => 'Kelas Tahun Baru']);
});

test('create only access skips existing classes while importing new ones', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun, 'tingkatan' => $tingkatan] = kelasImportContext();
    $existing = Kelas::factory()->create([
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'tingkatan_id' => $tingkatan->id,
        'kode' => 'X-1', 'nama' => 'Kelas Lama',
    ]);
    grantKelasImportAccess($user, ['can_view' => true, 'can_create' => true]);
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan'],
        ['X-1', 'Kelas Baru', 'X'], ['X-2', 'Kelas Kedua', 'X'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor kelas selesai: 1 data baru, 0 data diperbarui, 1 data dilewati.')
        ->assertSessionHas('kelas_import_errors', fn ($errors) => str_contains($errors[0], 'izin ubah'));
    $this->assertDatabaseHas('kelas', ['id' => $existing->id, 'nama' => 'Kelas Lama']);
    $this->assertDatabaseHas('kelas', ['kode' => 'X-2', 'nama' => 'Kelas Kedua']);
});

test('invalid class values are reported without inserting records', function (string $field, mixed $value, string $message) {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $row = ['Kode Kelas' => 'X-1', 'Nama Kelas' => 'Kelas X 1', 'Kode Tingkatan' => 'X', 'Kapasitas' => 36];
    $row[$field] = $value;
    $file = kelasImportSpreadsheet([array_keys($row), array_values($row)]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('error')->assertSessionHas('kelas_import_errors', fn ($errors) => str_contains($errors[0], $message));
    $this->assertDatabaseCount('kelas', 0);
})->with([
    'missing code' => ['Kode Kelas', '', 'Kode kelas wajib diisi.'],
    'missing name' => ['Nama Kelas', '', 'Nama rombongan belajar / kelas wajib diisi.'],
    'missing grade' => ['Kode Tingkatan', '', 'Kode tingkatan wajib diisi.'],
    'long code' => ['Kode Kelas', str_repeat('X', 51), '50 karakter'],
    'long name' => ['Nama Kelas', str_repeat('A', 101), '100 karakter'],
    'capacity below minimum' => ['Kapasitas', 0, 'rentang 1 sampai 100'],
    'capacity above maximum' => ['Kapasitas', 101, 'rentang 1 sampai 100'],
    'fractional capacity' => ['Kapasitas', 1.5, 'angka bulat'],
    'long room' => ['Ruangan', str_repeat('A', 101), '100 karakter'],
    'unknown grade' => ['Kode Tingkatan', 'ASING', 'Kode tingkatan tidak ditemukan'],
    'unknown department' => ['Kode Jurusan', 'ASING', 'Kode jurusan tidak ditemukan'],
    'unknown teacher' => ['NIP Wali Kelas', '999999999999999999', 'NIP wali kelas tidak ditemukan'],
]);

test('foreign school reference codes cannot be used by a class import', function () {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $foreign = School::factory()->create();
    Tingkatan::factory()->create(['school_id' => $foreign->id, 'kode' => 'ASING']);
    Jurusan::factory()->create(['school_id' => $foreign->id, 'kode' => 'ASING']);
    Gtk::factory()->create(['school_id' => $foreign->id, 'nip' => '123456789012345678']);
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan', 'Kode Jurusan', 'NIP Wali Kelas'],
        ['X-1', 'Kelas Pertama', 'ASING', '', ''],
        ['X-2', 'Kelas Kedua', 'X', 'ASING', ''],
        ['X-3', 'Kelas Ketiga', 'X', '', '123456789012345678'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['school_id' => $foreign->id, 'tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('error', 'Impor kelas selesai: 0 data baru, 0 data diperbarui, 3 data dilewati.')
        ->assertSessionHas('kelas_import_errors', fn ($errors) => count($errors) === 3);
    $this->assertDatabaseCount('kelas', 0);
});

test('inactive reference codes cannot be assigned through a class import', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun] = kelasImportContext();
    Tingkatan::factory()->create(['school_id' => $school->id, 'kode' => 'NONAKTIF', 'tingkat_angka' => 11, 'is_active' => false]);
    Jurusan::factory()->create(['school_id' => $school->id, 'kode' => 'NONAKTIF', 'is_active' => false]);
    Gtk::factory()->create(['school_id' => $school->id, 'nip' => '123456789012345678', 'is_active' => false]);
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan', 'Kode Jurusan', 'NIP Wali Kelas'],
        ['X-1', 'Kelas Pertama', 'NONAKTIF', '', ''],
        ['X-2', 'Kelas Kedua', 'X', 'NONAKTIF', ''],
        ['X-3', 'Kelas Ketiga', 'X', '', '123456789012345678'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('error', 'Impor kelas selesai: 0 data baru, 0 data diperbarui, 3 data dilewati.');
    $this->assertDatabaseCount('kelas', 0);
});

test('ambiguous reference codes are rejected instead of selecting an arbitrary record', function (string $model, string $attribute, string $column, string $code) {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $model::factory()->count(2)->create(['school_id' => $school->id, $attribute => $code]);
    $row = ['Kode Kelas' => 'X-1', 'Nama Kelas' => 'Kelas X 1', 'Kode Tingkatan' => 'X'];
    $row[$column] = $code;
    $file = kelasImportSpreadsheet([array_keys($row), array_values($row)]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('error')->assertSessionHas('kelas_import_errors', fn ($errors) => str_contains($errors[0], 'tidak unik'));
    $this->assertDatabaseCount('kelas', 0);
})->with([
    'department' => [Jurusan::class, 'kode', 'Kode Jurusan', 'DUP'],
    'teacher' => [Gtk::class, 'nip', 'NIP Wali Kelas', '123456789012345678'],
]);

test('a matching grade code in another school does not make the local grade ambiguous', function () {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun, 'tingkatan' => $tingkatan] = kelasImportContext();
    Tingkatan::factory()->create(['kode' => 'X']);
    $file = kelasImportSpreadsheet([['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan'], ['X-1', 'Kelas X 1', 'X']]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor kelas selesai: 1 data baru, 0 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseHas('kelas', ['school_id' => $school->id, 'tingkatan_id' => $tingkatan->id, 'kode' => 'X-1']);
});

test('ambiguous class codes and duplicate names are rejected within the selected year', function (bool $duplicateCode) {
    ['school' => $school, 'user' => $user, 'tahun' => $tahun, 'tingkatan' => $tingkatan] = kelasImportContext();
    Kelas::factory()->create([
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'tingkatan_id' => $tingkatan->id,
        'kode' => 'X-1', 'nama' => 'Kelas Pertama',
    ]);
    Kelas::factory()->create([
        'school_id' => $school->id, 'tahun_ajaran_id' => $tahun->id, 'tingkatan_id' => $tingkatan->id,
        'kode' => $duplicateCode ? 'X-1' : 'X-2', 'nama' => 'Kelas Kedua',
    ]);
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan'],
        [$duplicateCode ? 'X-1' : 'X-3', $duplicateCode ? 'Kelas Baru' : 'Kelas Pertama', 'X'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('error')->assertSessionHas('kelas_import_errors', fn ($errors) => str_contains($errors[0], $duplicateCode ? 'lebih dari satu data' : 'Nama kelas sudah terdaftar'));
    $this->assertDatabaseCount('kelas', 2);
    $this->assertDatabaseMissing('kelas', ['nama' => 'Kelas Baru']);
})->with(['ambiguous code' => true, 'duplicate name' => false]);

test('a foreign school year is rejected before reading the uploaded rows', function () {
    ['user' => $user] = kelasImportContext();
    $foreignYear = TahunAjaran::factory()->create();
    $file = kelasImportSpreadsheet([['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan'], ['X-1', 'Kelas X 1', 'X']]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $foreignYear->id, 'file' => $file])
        ->assertSessionHasErrors(['tahun_ajaran_id' => 'Tahun ajaran yang dipilih tidak valid untuk unit sekolah ini.']);
    $this->assertDatabaseCount('kelas', 0);
});

test('missing school year and upload produce localized validation errors', function () {
    ['user' => $user] = kelasImportContext();

    $this->actingAs($user)->post(route('rombel.kelas.import'))
        ->assertSessionHasErrors(['file' => 'Pilih berkas Excel atau CSV yang akan diimpor.', 'tahun_ajaran_id' => 'Tahun ajaran wajib dipilih.']);
    $this->assertDatabaseCount('kelas', 0);
});

test('unsupported or oversized class uploads are rejected', function (bool $oversized) {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $file = $oversized
        ? UploadedFile::fake()->create('kelas.xlsx', 5121, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        : UploadedFile::fake()->create('kelas.pdf', 1, 'application/pdf');

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => $oversized ? 'Ukuran berkas maksimal 5 MB.' : 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV (.csv).']);
    $this->assertDatabaseCount('kelas', 0);
})->with(['unsupported' => false, 'oversized' => true]);

test('unreadable class spreadsheets produce a validation error instead of a server error', function () {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $file = UploadedFile::fake()->createWithContent('rusak.xlsx', "\x00\xFF\x01\x00")
        ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => 'Berkas spreadsheet tidak dapat dibaca. Unggah ulang berkas Excel atau CSV yang valid.']);
    $this->assertDatabaseCount('kelas', 0);
});

test('empty class spreadsheets and missing required headers are rejected', function (bool $empty) {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $file = kelasImportSpreadsheet($empty
        ? [['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan']]
        : [['Nama Kelas'], ['Kelas X 1']]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => $empty
            ? 'Berkas spreadsheet kosong atau tidak berisi data kelas.'
            : 'Kolom wajib adalah Kode Kelas, Nama Kelas, dan Kode Tingkatan. Gunakan template yang tersedia.']);
    $this->assertDatabaseCount('kelas', 0);
})->with(['empty' => true, 'missing headers' => false]);

test('valid class rows continue importing while row errors remain escaped on the page', function () {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $file = kelasImportSpreadsheet([
        ['Kode Kelas', 'Nama Kelas', 'Kode Tingkatan'],
        ['X-1', 'Kelas Pertama', 'X'], ['<script>alert(1)</script>', 'Kelas Salah', 'ASING'], ['X-2', 'Kelas Kedua', 'X'],
    ]);

    $this->actingAs($user)->post(route('rombel.kelas.import'), ['tahun_ajaran_id' => $tahun->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor kelas selesai: 2 data baru, 0 data diperbarui, 1 data dilewati.');
    $this->get(route('rombel.kelas.index', ['tahun_ajaran_id' => $tahun->id]))->assertOk()
        ->assertSee('&lt;SCRIPT&gt;', false)->assertDontSee('<SCRIPT>ALERT(1)</SCRIPT>', false);
    $this->assertDatabaseCount('kelas', 2);
});

test('the class import modal reopens for upload validation errors', function () {
    ['user' => $user, 'tahun' => $tahun] = kelasImportContext();
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['file' => 'Pilih berkas Excel atau CSV yang akan diimpor.']));
    $this->withSession(['errors' => $errors, '_old_input' => ['_modal_id' => 'modalImportKelas', 'tahun_ajaran_id' => $tahun->id]]);
    session()->save();

    $this->actingAs($user)->withCookie(config('session.cookie'), session()->getId())
        ->get(route('rombel.kelas.index'))->assertOk()->assertSessionHasErrors(['file'])
        ->assertSee('data-modal-reopen', false)
        ->assertSee('window.hasValidationErrors = true;', false)
        ->assertDontSee("InforaModals.open('modalImportKelas')", false);
});
