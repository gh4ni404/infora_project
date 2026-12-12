<?php

use App\Models\Jurusan;
use App\Models\Mapel;
use App\Models\PenugasanMengajar;
use App\Models\School;
use App\Models\SubMenu;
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

/** @return array{school: School, user: User} */
function mapelImportContext(): array
{
    $school = School::factory()->create();
    $user = User::factory()->create(['school_id' => $school->id, 'user_type' => 'super_admin']);

    return compact('school', 'user');
}

/** @param array<int, array<int, mixed>> $rows */
function mapelImportSpreadsheet(array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
    $path = tempnam(sys_get_temp_dir(), 'infora-mapel-');
    (new Xlsx($spreadsheet))->save($path);
    $contents = file_get_contents($path);
    unlink($path);
    $spreadsheet->disconnectWorksheets();

    return UploadedFile::fake()->createWithContent('mapel.xlsx', $contents);
}

/** @param array<string, bool> $permissions */
function grantMapelImportAccess(User $user, array $permissions): void
{
    $user->update(['user_type' => 'admin']);
    $submenu = SubMenu::factory()->create([
        'name' => 'Data Mata Pelajaran', 'route_name' => 'master.data-mapel',
        'dev_progress' => 100, 'dev_stage' => 'Selesai',
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
        ...$permissions,
    ]);
}

test('guests must log in before downloading the template or importing subjects', function () {
    $this->get(route('master.data-mapel.template'))->assertRedirect(route('login'));
    $this->post(route('master.data-mapel.import'))->assertRedirect(route('login'));
});

test('a user without menu access receives 403 when importing subjects', function () {
    ['user' => $user] = mapelImportContext();
    $user->update(['user_type' => 'admin']);

    $this->actingAs($user)->postJson(route('master.data-mapel.import'))->assertForbidden();
    $this->assertDatabaseCount('mapel', 0);
});

test('a reader may download the template but cannot import subjects', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    grantMapelImportAccess($user, ['can_view' => true]);

    $this->actingAs($user)->get(route('master.data-mapel.index'))->assertOk()
        ->assertDontSee('id="btnOpenImportMapel"', false)->assertSee('modalImportMapel');
    $this->get(route('master.data-mapel.template'))->assertOk();
    $this->postJson(route('master.data-mapel.import'), ['school_id' => $school->id])->assertForbidden();
});

test('the subject page provides an import button and template download modal', function () {
    ['user' => $user] = mapelImportContext();

    $this->actingAs($user)->get(route('master.data-mapel.index'))->assertOk()
        ->assertSee('aria-label="Import Mata Pelajaran dari Excel"', false)->assertSee('id="btnOpenImportMapel"', false)
        ->assertSee('id="modalImportMapel"', false)->assertSee(route('master.data-mapel.template'));
});

test('the template contains the required columns and school scoped references', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    Jurusan::factory()->create(['school_id' => $school->id, 'kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam']);
    Jurusan::factory()->create(['kode' => 'ASING', 'nama' => 'Jurusan Sekolah Lain']);

    $response = $this->actingAs($user)->get(route('master.data-mapel.template'))->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('Template_Import_Mata_Pelajaran_INFORA.xlsx');
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
    $spreadsheet = IOFactory::load($file->getRealPath());

    expect($spreadsheet->getSheet(0)->rangeToArray('A1:E1')[0])->toBe([
        'Kode*', 'Nama Mata Pelajaran*', 'Kelompok*', 'Beban Jam (JP)*', 'Kode Jurusan',
    ]);
    expect($spreadsheet->getSheet(0)->getHighestDataColumn())->toBe('E');
    expect($spreadsheet->getSheetCount())->toBe(2);
    expect($spreadsheet->getSheet(0)->getDataValidation('C2')->getFormula1())
        ->toBe('"Umum,Kejuruan / Peminatan,Muatan Lokal,Pilihan"');
    expect($spreadsheet->getSheet(1)->getCell('B2')->getValue())->toBe('IPA');
    expect($spreadsheet->getSheet(1)->getCell('B3')->getValue())->toBeNull();
    $spreadsheet->disconnectWorksheets();
});

test('the generated template can be imported through the upload endpoint', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $response = $this->actingAs($user)->get(route('master.data-mapel.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());

    $this->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertRedirect(route('master.data-mapel.index'))
        ->assertSessionHas('success', 'Impor mata pelajaran selesai: 2 data baru, 0 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('mapel', 2);
    $this->assertDatabaseHas('mapel', ['school_id' => $school->id, 'kode' => 'MTK', 'beban_jam' => 4, 'is_active' => true]);
});

test('valid Excel rows import active subjects with an optional department code', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $jurusan = Jurusan::factory()->create(['school_id' => $school->id, 'kode' => 'PPLG']);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama Mata Pelajaran', 'Kelompok', 'Beban Jam (JP)', 'Kode Jurusan'],
        ['PROG', 'dasar pemrograman', 'Kejuruan / Peminatan', 6, 'pplg'],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('mapel', [
        'school_id' => $school->id, 'kode' => 'PROG', 'nama' => 'Dasar Pemrograman',
        'kelompok' => 'Kejuruan / Peminatan', 'beban_jam' => 6, 'singkatan' => null,
        'jurusan_id' => $jurusan->id, 'is_active' => true, 'keterangan' => null,
    ]);
});

test('CSV files with model column names can be imported', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = UploadedFile::fake()->createWithContent('mapel.csv', "kode,nama,kelompok,beban_jam\nFIS,Fisika,Umum,3\n");

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('mapel', ['school_id' => $school->id, 'kode' => 'FIS', 'nama' => 'Fisika', 'beban_jam' => 3, 'is_active' => true]);
});

test('updating a subject by code preserves its identity and empty optional values', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $jurusan = Jurusan::factory()->create(['school_id' => $school->id]);
    $mapel = Mapel::factory()->create([
        'school_id' => $school->id, 'kode' => 'MTK', 'nama' => 'Matematika Lama',
        'singkatan' => 'MT', 'jurusan_id' => $jurusan->id, 'keterangan' => 'Catatan lama', 'is_active' => false,
    ]);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama Mata Pelajaran', 'Kelompok', 'Beban Jam (JP)', 'Kode Jurusan'],
        ['mtk', 'Matematika Baru', 'Umum', 5, ''],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor mata pelajaran selesai: 0 data baru, 1 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('mapel', 1);
    $this->assertDatabaseHas('mapel', [
        'id' => $mapel->id, 'nama' => 'Matematika Baru', 'beban_jam' => 5,
        'singkatan' => 'MT', 'jurusan_id' => $jurusan->id, 'keterangan' => 'Catatan lama', 'is_active' => false,
    ]);
});

test('unused spreadsheet columns do not set abbreviations notes or subject status', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $existing = Mapel::factory()->create([
        'school_id' => $school->id, 'kode' => 'MTK', 'singkatan' => 'MT',
        'keterangan' => 'Catatan lama', 'is_active' => false,
    ]);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam', 'Singkatan', 'Status Aktif', 'is_active', 'Keterangan'],
        ['FIS', 'Fisika', 'Umum', 3, 'FS', 'Mungkin', 0, 'Catatan impor'],
        ['MTK', 'Matematika Baru', 'Umum', 5, 'MTK', 'Aktif', 1, 'Catatan baru'],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Impor mata pelajaran selesai: 1 data baru, 1 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseHas('mapel', [
        'school_id' => $school->id, 'kode' => 'FIS', 'is_active' => true, 'singkatan' => null, 'keterangan' => null,
    ]);
    $this->assertDatabaseHas('mapel', [
        'id' => $existing->id, 'nama' => 'Matematika Baru', 'is_active' => false,
        'singkatan' => 'MT', 'keterangan' => 'Catatan lama',
    ]);
});

test('create permission does not authorize updating existing subjects during import', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $existing = Mapel::factory()->create(['school_id' => $school->id, 'kode' => 'MTK', 'nama' => 'Matematika Lama']);
    grantMapelImportAccess($user, ['can_view' => true, 'can_create' => true]);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam'],
        ['MTK', 'Matematika Baru', 'Umum', 5],
        ['BIO', 'Biologi', 'Umum', 3],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor mata pelajaran selesai: 1 data baru, 0 data diperbarui, 1 data dilewati.')
        ->assertSessionHas('mapel_import_errors', fn ($errors) => str_contains($errors[0], 'izin ubah'));
    $this->assertDatabaseHas('mapel', ['id' => $existing->id, 'nama' => 'Matematika Lama']);
    $this->assertDatabaseHas('mapel', ['school_id' => $school->id, 'kode' => 'BIO']);
});

test('edit permission permits updating existing subjects through import', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $existing = Mapel::factory()->create(['school_id' => $school->id, 'kode' => 'BIO']);
    grantMapelImportAccess($user, ['can_view' => true, 'can_create' => true, 'can_edit' => true]);
    $file = mapelImportSpreadsheet([['Kode', 'Nama', 'Kelompok', 'Beban Jam'], ['BIO', 'Biologi Baru', 'Umum', 3]]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('success');
    $this->assertDatabaseHas('mapel', ['id' => $existing->id, 'nama' => 'Biologi Baru']);
});

test('forged school and record identifiers cannot redirect the import to another school', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $foreignSchool = School::factory()->create();
    $foreignMapel = Mapel::factory()->create(['school_id' => $foreignSchool->id, 'kode' => 'MTK', 'nama' => 'Mapel Sekolah Lain']);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam', 'school_id', 'id'],
        ['MTK', 'Matematika Sekolah Sendiri', 'Umum', 4, $foreignSchool->id, $foreignMapel->id],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $foreignSchool->id, 'file' => $file])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('mapel', ['school_id' => $school->id, 'kode' => 'MTK', 'nama' => 'Matematika Sekolah Sendiri']);
    $this->assertDatabaseHas('mapel', ['id' => $foreignMapel->id, 'school_id' => $foreignSchool->id, 'nama' => 'Mapel Sekolah Lain']);
});

test('a super admin without an assigned school cannot switch import context through the payload', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $foreignSchool = School::factory()->create();
    $user->update(['school_id' => null]);
    $file = mapelImportSpreadsheet([['Kode', 'Nama', 'Kelompok', 'Beban Jam'], ['MTK', 'Matematika', 'Umum', 4]]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $foreignSchool->id, 'file' => $file])
        ->assertSessionHasErrors(['school_id']);
    $this->assertDatabaseCount('mapel', 0);
});

test('invalid rows are skipped while valid rows are imported', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam'],
        ['MTK', 'Matematika', 'Umum', 4],
        ['SALAH', 'Data Salah', 'Kelompok Asing', 4],
        ['BIO', 'Biologi', 'Umum', 3],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor mata pelajaran selesai: 2 data baru, 0 data diperbarui, 1 data dilewati.')
        ->assertSessionHas('mapel_import_errors', fn ($errors) => str_contains($errors[0], 'SALAH'));
    $this->assertDatabaseCount('mapel', 2);
    $this->assertDatabaseMissing('mapel', ['kode' => 'SALAH']);
});

test('invalid subject values are reported without creating records', function (string $field, mixed $value, string $message) {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $row = ['Kode' => 'MTK', 'Nama' => 'Matematika', 'Kelompok' => 'Umum', 'Beban Jam' => 4];
    $row[$field] = $value;
    $file = mapelImportSpreadsheet([array_keys($row), array_values($row)]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('error')
        ->assertSessionHas('mapel_import_errors', fn ($errors) => str_contains($errors[0], $message));
    $this->assertDatabaseCount('mapel', 0);
})->with([
    'missing code' => ['Kode', '', 'Kode mata pelajaran wajib diisi.'],
    'missing name' => ['Nama', '', 'Nama mata pelajaran wajib diisi.'],
    'JP below minimum' => ['Beban Jam', 0, 'rentang 1 sampai 20 JP'],
    'JP above maximum' => ['Beban Jam', 21, 'rentang 1 sampai 20 JP'],
    'fractional JP' => ['Beban Jam', 1.5, 'bilangan bulat'],
    'missing JP' => ['Beban Jam', '', 'Beban jam (JP) wajib diisi.'],
]);

test('unknown or foreign school department codes are rejected', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    Jurusan::factory()->create(['kode' => 'ASING']);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam', 'Kode Jurusan'],
        ['PROG', 'Pemrograman', 'Kejuruan / Peminatan', 6, 'ASING'],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('error')
        ->assertSessionHas('mapel_import_errors', fn ($errors) => str_contains($errors[0], 'Kode jurusan tidak ditemukan'));
    $this->assertDatabaseCount('mapel', 0);
});

test('ambiguous department codes are not assigned arbitrarily', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    Jurusan::factory()->count(2)->create(['school_id' => $school->id, 'kode' => 'PPLG']);
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam', 'Kode Jurusan'],
        ['PROG', 'Pemrograman', 'Kejuruan / Peminatan', 6, 'PPLG'],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('error');
    $this->assertDatabaseCount('mapel', 0);
});

test('ambiguous subject codes are reported without altering existing subjects', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    Mapel::factory()->count(2)->create(['school_id' => $school->id, 'kode' => 'MTK', 'nama' => 'Matematika Lama']);
    $file = mapelImportSpreadsheet([['Kode', 'Nama', 'Kelompok', 'Beban Jam'], ['MTK', 'Matematika Baru', 'Umum', 4]]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('error')
        ->assertSessionHas('mapel_import_errors', fn ($errors) => str_contains($errors[0], 'lebih dari satu data'));
    $this->assertDatabaseCount('mapel', 2);
    $this->assertDatabaseMissing('mapel', ['nama' => 'Matematika Baru']);
});

test('repeated codes in a file update the subject instead of inserting a duplicate', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = mapelImportSpreadsheet([
        ['Kode', 'Nama', 'Kelompok', 'Beban Jam'],
        ['MTK', 'Matematika', 'Umum', 4],
        ['MTK', 'Matematika Lanjutan', 'Umum', 5],
    ]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('success', 'Impor mata pelajaran selesai: 1 data baru, 1 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('mapel', 1);
    $this->assertDatabaseHas('mapel', ['kode' => 'MTK', 'nama' => 'Matematika Lanjutan', 'beban_jam' => 5]);
});

test('a missing upload returns a validation error', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();

    $this->actingAs($user)->from(route('master.data-mapel.index'))
        ->post(route('master.data-mapel.import'), ['school_id' => $school->id])
        ->assertRedirect(route('master.data-mapel.index'))->assertSessionHasErrors(['file']);
    $this->assertDatabaseCount('mapel', 0);
});

test('the import modal reopens when returning with upload validation errors', function () {
    ['user' => $user] = mapelImportContext();
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['file' => 'Pilih berkas Excel atau CSV yang akan diimpor.']));

    $this->withSession(['errors' => $errors, '_old_input' => ['_modal_id' => 'modalImportMapel']]);
    session()->save();

    $this->actingAs($user)->withCookie(config('session.cookie'), session()->getId())
        ->get(route('master.data-mapel.index'))->assertOk()->assertSessionHasErrors(['file'])
        ->assertSee('Pilih berkas Excel atau CSV yang akan diimpor.')
        ->assertSee('data-modal-reopen', false)
        ->assertSee('window.hasValidationErrors = true;', false)
        ->assertDontSee("InforaModals.open('modalImportMapel')", false);
});

test('unsupported uploads are rejected before importing data', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = UploadedFile::fake()->create('mapel.pdf', 1, 'application/pdf');

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV (.csv).']);
    $this->assertDatabaseCount('mapel', 0);
});

test('uploads larger than 5 MB are rejected', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = UploadedFile::fake()->create('mapel.xlsx', 5121, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => 'Ukuran berkas maksimal 5 MB.']);
    $this->assertDatabaseCount('mapel', 0);
});

test('unreadable spreadsheet uploads produce an actionable validation error', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = UploadedFile::fake()->createWithContent('rusak.xlsx', "\x00\xFF\x01\x00")
        ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => 'Berkas spreadsheet tidak dapat dibaca. Unggah ulang berkas Excel atau CSV yang valid.']);
    $this->assertDatabaseCount('mapel', 0);
});

test('spreadsheets without data rows are rejected', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = mapelImportSpreadsheet([['Kode', 'Nama', 'Kelompok', 'Beban Jam']]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasErrors(['file' => 'Berkas spreadsheet kosong atau tidak berisi data mata pelajaran.']);
    $this->assertDatabaseCount('mapel', 0);
});

test('spreadsheets without required headers are rejected', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $file = mapelImportSpreadsheet([['Nama', 'Beban Jam'], ['Matematika', 4]]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHasErrors(['file']);
    $this->assertDatabaseCount('mapel', 0);
});

test('updating subjects through import keeps teaching assignment references intact', function () {
    ['school' => $school, 'user' => $user] = mapelImportContext();
    $mapel = Mapel::factory()->create(['school_id' => $school->id, 'kode' => 'MTK']);
    $penugasan = PenugasanMengajar::factory()->create(['school_id' => $school->id, 'mapel_id' => $mapel->id]);
    $file = mapelImportSpreadsheet([['Kode', 'Nama', 'Kelompok', 'Beban Jam'], ['MTK', 'Matematika Baru', 'Umum', 4]]);

    $this->actingAs($user)->post(route('master.data-mapel.import'), ['school_id' => $school->id, 'file' => $file])
        ->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'mapel_id' => $mapel->id]);
    $this->assertDatabaseHas('mapel', ['id' => $mapel->id, 'nama' => 'Matematika Baru']);
});
