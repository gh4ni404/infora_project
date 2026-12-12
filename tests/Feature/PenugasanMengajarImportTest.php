<?php

use App\Models\Gtk;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PenugasanMengajar;
use App\Models\School;
use App\Models\Semester;
use App\Models\SubMenu;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\UserMenuPermission;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->withoutVite();
});

/** @return array{user: User, data: array<string, mixed>, guru: Gtk, kelas: Kelas, mapel: Mapel} */
function penugasanImportContext(): array
{
    $data = PenugasanMengajar::factory()->make()->getAttributes();
    $user = User::factory()->create(['school_id' => $data['school_id'], 'user_type' => 'super_admin']);
    $guru = Gtk::findOrFail($data['gtk_id']);
    $guru->update(['nip' => '001985010120100101', 'nuptk' => '0012345678901234', 'nik' => '0012345678901235', 'nama_lengkap' => 'Budi Santoso']);
    $kelas = Kelas::findOrFail($data['kelas_id']);
    $kelas->update(['kode' => 'X-1']);
    $mapel = Mapel::findOrFail($data['mapel_id']);
    $mapel->update(['kode' => 'BIND', 'beban_jam' => 6]);

    return compact('user', 'data', 'guru', 'kelas', 'mapel');
}

/** @param array<int, array<int, mixed>> $rows */
function penugasanImportSpreadsheet(array $rows, string $format = 'xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
    $path = tempnam(sys_get_temp_dir(), 'infora-penugasan-');
    $writer = $format === 'xls' ? new Xls($spreadsheet) : new Xlsx($spreadsheet);
    $writer->save($path);
    $contents = file_get_contents($path);
    unlink($path);
    $spreadsheet->disconnectWorksheets();

    return UploadedFile::fake()->createWithContent('penugasan.'.$format, $contents);
}

/** @param array<string, bool> $permissions */
function grantPenugasanImportAccess(User $user, array $permissions): void
{
    $user->update(['user_type' => 'admin']);
    $submenu = SubMenu::factory()->create(['route_name' => 'rombel.penugasan-mengajar', 'dev_progress' => 100, 'dev_stage' => 'Selesai']);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
        ...$permissions,
    ]);
}

/** @param array<string, mixed> $data
 * @return array<string, mixed>
 */
function penugasanImportPayload(array $data, UploadedFile $file): array
{
    return ['tahun_ajaran_id' => $data['tahun_ajaran_id'], 'semester_id' => $data['semester_id'], 'file' => $file];
}

test('guests must log in before downloading the teaching assignment template or importing', function () {
    $this->get(route('rombel.penugasan-mengajar.template'))->assertRedirect(route('login'));
    $this->post(route('rombel.penugasan-mengajar.import'))->assertRedirect(route('login'));
});

test('users without teaching assignment access cannot download the template or import', function () {
    $user = User::factory()->create(['user_type' => 'admin']);

    $this->actingAs($user)->getJson(route('rombel.penugasan-mengajar.template'))->assertForbidden();
    $this->postJson(route('rombel.penugasan-mengajar.import'))->assertForbidden();
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('view or edit access does not authorize an import', function (bool $canEdit) {
    ['user' => $user] = penugasanImportContext();
    grantPenugasanImportAccess($user, ['can_view' => true, 'can_edit' => $canEdit]);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.template'))->assertOk();
    $this->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertDontSee('id="btnOpenImportPenugasan"', false)->assertSee('id="modalImportPenugasan"', false);
    $this->postJson(route('rombel.penugasan-mengajar.import'))->assertForbidden();
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with(['reader' => false, 'editor' => true]);

test('the page renders import period fields and the preset footer inside its form', function () {
    ['user' => $user] = penugasanImportContext();

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertSee('aria-label="Import Penugasan Mengajar dari Excel"', false)
        ->assertSee(route('rombel.penugasan-mengajar.template'))
        ->assertSeeInOrder([
            'id="formImportPenugasan"', 'name="_modal_id" value="modalImportPenugasan"',
            'id="import_tahun_ajaran_id"', 'id="import_semester_id"', 'id="modalImportPenugasan_file"',
            'id="btnCancelImportPenugasan"', 'id="btnSubmitImportPenugasan"',
        ], false);
});

test('the template provides six columns and only active references from the current school', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    Gtk::factory()->create(['nama_lengkap' => 'Guru Asing']);
    Gtk::factory()->nonaktif()->create(['school_id' => $data['school_id'], 'nama_lengkap' => 'Guru Nonaktif']);
    Gtk::factory()->tendik()->create(['school_id' => $data['school_id'], 'nama_lengkap' => 'Staf Sekolah']);
    Mapel::factory()->create(['kode' => 'ASING']);
    Mapel::factory()->nonaktif()->create(['school_id' => $data['school_id'], 'kode' => 'NONAKTIF']);

    $response = $this->actingAs($user)->get(route('rombel.penugasan-mengajar.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
    $spreadsheet = IOFactory::load($file->getRealPath());

    expect($spreadsheet->getSheet(0)->rangeToArray('A1:F1')[0])->toBe([
        'Identitas Guru*', 'Kode Kelas*', 'Kode Mapel*', 'JP per Minggu', 'Tanggal Mulai', 'Tanggal Selesai',
    ]);
    expect($spreadsheet->getSheet(0)->getHighestDataColumn())->toBe('F');
    expect($spreadsheet->getSheetCount())->toBe(2);
    expect($spreadsheet->getSheet(0)->getCell('A2')->getValue())->toBe('0012345678901235');
    expect($spreadsheet->getSheet(1)->getCell('A2')->getValue())->toBe('0012345678901235');
    expect($spreadsheet->getSheet(1)->getCell('B2')->getValue())->toBe('Budi Santoso');
    expect($spreadsheet->getSheet(1)->getCell('B3')->getValue())->toBeNull();
    expect($spreadsheet->getSheet(1)->getCell('F2')->getValue())->toBe('BIND');
    expect($spreadsheet->getSheet(1)->getCell('F3')->getValue())->toBeNull();
    foreach ([
        'A2' => ['0012345678901235'],
        'B2' => ['X-1'],
        'C2' => ['BIND'],
    ] as $cell => $choices) {
        $validation = $spreadsheet->getSheet(0)->getDataValidation($cell);
        expect($validation->getType())->toBe(DataValidation::TYPE_LIST);
        expect($validation->getShowDropDown())->toBeTrue();
        expect(str_getcsv(trim($validation->getFormula1(), '"'), ',', '"', ''))->toBe($choices);
    }
    $spreadsheet->disconnectWorksheets();
});

test('teacher dropdowns use reference ranges when the identity list exceeds the inline Excel limit', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    Gtk::factory()->count(20)->sequence(fn (Sequence $sequence): array => [
        'school_id' => $data['school_id'], 'nama_lengkap' => 'Guru '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
        'nip' => '19850101201001'.str_pad((string) $sequence->index, 4, '0', STR_PAD_LEFT),
        'nuptk' => null, 'nik' => '730810'.str_pad((string) $sequence->index, 10, '0', STR_PAD_LEFT),
    ])->create();

    $response = $this->actingAs($user)->get(route('rombel.penugasan-mengajar.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
    $spreadsheet = IOFactory::load($file->getRealPath());

    $source = $spreadsheet->getNamedRange($spreadsheet->getSheet(0)->getDataValidation('A500')->getFormula1());
    expect($source)->not->toBeNull();
    [, $range] = Worksheet::extractSheetTitle($source->getRange(), true);
    $choices = array_column($source->getWorksheet()->rangeToArray(str_replace('$', '', $range)), 0);
    expect($choices)->toBe([
        '0012345678901235',
        ...array_map(fn (int $index): string => '730810'.str_pad((string) $index, 10, '0', STR_PAD_LEFT), range(0, 19)),
    ]);
    expect($source->getWorksheet()->getSheetState())->toBe('hidden');
    $spreadsheet->disconnectWorksheets();
});

test('class dropdowns include zero as a valid text code', function () {
    ['user' => $user, 'kelas' => $kelas] = penugasanImportContext();
    $kelas->update(['kode' => '0']);

    $response = $this->actingAs($user)->get(route('rombel.penugasan-mengajar.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
    $spreadsheet = IOFactory::load($file->getRealPath());

    expect($spreadsheet->getSheet(0)->getDataValidation('B2')->getType())->toBe(DataValidation::TYPE_LIST);
    expect($spreadsheet->getSheet(1)->getCell('C2')->getValue())->toBe('0');
    $spreadsheet->disconnectWorksheets();
});

test('the generated template imports an active assignment using the subject load and semester dates', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $response = $this->actingAs($user)->get(route('rombel.penugasan-mengajar.template'))->assertOk();
    $file = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());

    $this->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasNoErrors()->assertRedirect(route('rombel.penugasan-mengajar.index', [
            'tahun_ajaran_id' => $data['tahun_ajaran_id'], 'semester_id' => $data['semester_id'],
        ]))->assertSessionHas('success', 'Impor penugasan mengajar selesai: 1 data baru, 0 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseHas('penugasan_mengajar', [
        'school_id' => $data['school_id'], 'gtk_id' => $data['gtk_id'], 'kelas_id' => $data['kelas_id'],
        'mapel_id' => $data['mapel_id'], 'semester_id' => $data['semester_id'], 'jp_per_minggu' => 6,
        'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31', 'is_active' => true, 'lock_version' => 1,
    ]);
});

test('selecting the exported dropdown choices imports the intended teacher class and subject', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $response = $this->actingAs($user)->get(route('rombel.penugasan-mengajar.template'))->assertOk();
    $template = UploadedFile::fake()->createWithContent('template.xlsx', $response->streamedContent());
    $spreadsheet = IOFactory::load($template->getRealPath());
    $sheet = $spreadsheet->getSheet(0);
    $rows = $sheet->rangeToArray('A1:F2');
    foreach (['A2' => [0, 0], 'B2' => [1, 0], 'C2' => [2, 0]] as $cell => [$column, $choice]) {
        $choices = str_getcsv(trim($sheet->getDataValidation($cell)->getFormula1(), '"'), ',', '"', '');
        $rows[1][$column] = $choices[$choice];
    }
    $spreadsheet->disconnectWorksheets();
    $file = penugasanImportSpreadsheet($rows);

    $this->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', [
        'gtk_id' => $data['gtk_id'], 'kelas_id' => $data['kelas_id'], 'mapel_id' => $data['mapel_id'], 'jp_per_minggu' => 6,
    ]);
});

test('imports resolve teachers by NIK and preserve leading zeroes', function (string $format) {
    ['user' => $user, 'data' => $data, 'guru' => $guru] = penugasanImportContext();
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', 'JP per Minggu', 'Tanggal Mulai', 'Tanggal Selesai'],
        [$guru->nik, 'x-1', 'bind', 8, '2026-08-01', '2026-11-30'],
    ], $format);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', [
        'gtk_id' => $guru->id, 'kelas_id' => $data['kelas_id'], 'mapel_id' => $data['mapel_id'],
        'jp_per_minggu' => 8, 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2026-11-30',
    ]);
})->with(['XLSX' => 'xlsx', 'XLS' => 'xls']);

test('NIP and NUPTK cannot identify a teacher during teaching assignment imports', function (string $field) {
    ['user' => $user, 'data' => $data, 'guru' => $guru] = penugasanImportContext();
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], [$guru->{$field}, 'X-1', 'BIND'],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('error')->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], 'NIK guru tidak ditemukan'));
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with(['nip', 'nuptk']);

test('minimal CSV imports ignore status notes and unexpected ownership fields', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $file = UploadedFile::fake()->createWithContent('penugasan.csv', "Identitas Guru,Kode Kelas,Kode Mapel,Status Aktif,is_active,Keterangan,school_id,lock_version\n0012345678901235,X-1,BIND,Nonaktif,0,Catatan impor,98765,50\n");

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', [
        'school_id' => $data['school_id'], 'jp_per_minggu' => 6, 'is_active' => true, 'keterangan' => null, 'lock_version' => 1,
    ]);
});

test('Excel serial dates and a blank end date resolve inside the chosen semester', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', 'Tanggal Mulai'],
        ['0012345678901235', 'X-1', 'BIND', SpreadsheetDate::PHPToExcel('2026-08-01')],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', ['tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2026-12-31']);
});

test('updates preserve assignment identity status notes and a blank JP value', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $existing = PenugasanMengajar::factory()->nonaktif()->create([...$data, 'is_active' => false, 'jp_per_minggu' => 8, 'keterangan' => 'Catatan lama']);
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', 'JP per Minggu', 'Status Aktif', 'Keterangan'],
        ['0012345678901235', 'X-1', 'BIND', '', 'Aktif', 'Catatan baru'],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('success', 'Impor penugasan mengajar selesai: 0 data baru, 1 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('penugasan_mengajar', 1);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $existing->id, 'is_active' => false, 'jp_per_minggu' => 8, 'keterangan' => 'Catatan lama', 'lock_version' => 2]);
});

test('create only access skips existing assignments while importing new ones', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $existing = PenugasanMengajar::factory()->create($data);
    Mapel::factory()->create(['school_id' => $data['school_id'], 'kode' => 'MAT']);
    grantPenugasanImportAccess($user, ['can_view' => true, 'can_create' => true]);
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', 'JP per Minggu'],
        ['0012345678901235', 'X-1', 'BIND', 8], ['0012345678901235', 'X-1', 'MAT', 4],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('success', 'Impor penugasan mengajar selesai: 1 data baru, 0 data diperbarui, 1 data dilewati.')
        ->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], 'izin ubah'));
    $this->assertDatabaseCount('penugasan_mengajar', 2);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $existing->id, 'jp_per_minggu' => 4, 'lock_version' => 1]);
});

test('repeated rows update the same assignment with edit access', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    grantPenugasanImportAccess($user, ['can_view' => true, 'can_create' => true, 'can_edit' => true]);
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', 'JP per Minggu'],
        ['0012345678901235', 'X-1', 'BIND', 6], ['0012345678901235', 'X-1', 'BIND', 8],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('success', 'Impor penugasan mengajar selesai: 1 data baru, 1 data diperbarui, 0 data dilewati.');
    $this->assertDatabaseCount('penugasan_mengajar', 1);
    $this->assertDatabaseHas('penugasan_mengajar', ['jp_per_minggu' => 8, 'lock_version' => 2]);
});

test('overlapping assignments are skipped while disjoint date ranges are accepted', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $existing = PenugasanMengajar::factory()->create([...$data, 'tanggal_selesai' => '2026-07-14']);
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', 'Tanggal Mulai', 'Tanggal Selesai'],
        ['0012345678901235', 'X-1', 'BIND', '2026-07-10', '2026-07-20'],
        ['0012345678901235', 'X-1', 'BIND', '2026-07-15', '2026-07-31'],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('success', 'Impor penugasan mengajar selesai: 1 data baru, 0 data diperbarui, 1 data dilewati.')
        ->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], 'bertumpang tindih'));
    $this->assertDatabaseCount('penugasan_mengajar', 2);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $existing->id, 'tanggal_selesai' => '2026-07-14', 'lock_version' => 1]);
});

test('invalid row values report the existing Indonesian messages without writing data', function (string $header, mixed $value, string $message) {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $file = penugasanImportSpreadsheet([
        ['Identitas Guru', 'Kode Kelas', 'Kode Mapel', $header], ['0012345678901235', 'X-1', 'BIND', $value],
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('error')->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], $message));
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with([
    'zero JP' => ['JP per Minggu', 0, 'Jumlah JP per minggu harus antara 1 dan 255.'],
    'large JP' => ['JP per Minggu', 256, 'Jumlah JP per minggu harus antara 1 dan 255.'],
    'fractional JP' => ['JP per Minggu', 2.5, 'Jumlah JP per minggu harus berupa angka bulat.'],
    'invalid date' => ['Tanggal Mulai', '2026-09-31', 'Tanggal mulai harus berupa tanggal yang valid.'],
    'outside semester' => ['Tanggal Mulai', '2026-06-30', 'Masa berlaku penugasan harus berada dalam rentang tanggal semester'],
    'excessive Excel date' => ['Tanggal Mulai', 1e100, 'Masa berlaku penugasan harus berada dalam rentang tanggal semester'],
    'reversed dates' => ['Tanggal Selesai', '2026-06-30', 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.'],
]);

test('blank required references are rejected', function (int $column) {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $row = ['0012345678901235', 'X-1', 'BIND'];
    $row[$column] = '';
    $file = penugasanImportSpreadsheet([['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], $row]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('error')->assertSessionHas('penugasan_import_errors');
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with(['teacher' => 0, 'class' => 1, 'subject' => 2]);

test('a blank class code cannot resolve a class without a code', function () {
    ['user' => $user, 'data' => $data, 'kelas' => $kelas] = penugasanImportContext();
    $kelas->update(['kode' => null]);
    $file = penugasanImportSpreadsheet([['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], ['0012345678901235', '', 'BIND']]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('error')->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], 'Kode kelas'));
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('foreign inactive ambiguous or wrongly scoped references are rejected', function (string $referenceCase) {
    ['user' => $user, 'data' => $data, 'guru' => $guru, 'kelas' => $kelas, 'mapel' => $mapel] = penugasanImportContext();
    match ($referenceCase) {
        'foreign teacher' => $guru->update(['school_id' => School::factory()->create()->id]),
        'inactive teacher' => $guru->update(['is_active' => false]),
        'staff teacher' => $guru->update(['jenis_ptk' => ['Tenaga Administrasi Sekolah (Staf TU)']]),
        'ambiguous teacher' => Gtk::factory()->create(['school_id' => $data['school_id'], 'nik' => $guru->nik]),
        'inactive class' => $kelas->update(['is_active' => false]),
        'other year class' => $kelas->update(['tahun_ajaran_id' => TahunAjaran::factory()->create(['school_id' => $data['school_id'], 'tahun' => '2025/2026'])->id]),
        'ambiguous class' => Kelas::factory()->create(['school_id' => $data['school_id'], 'tahun_ajaran_id' => $data['tahun_ajaran_id'], 'tingkatan_id' => $kelas->tingkatan_id, 'kode' => 'X-1']),
        'foreign subject' => $mapel->update(['school_id' => School::factory()->create()->id]),
        'inactive subject' => $mapel->update(['is_active' => false]),
        'ambiguous subject' => Mapel::factory()->create(['school_id' => $data['school_id'], 'kode' => 'BIND']),
    };
    $file = penugasanImportSpreadsheet([['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], ['0012345678901235', 'X-1', 'BIND']]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('error')->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], 'tidak ditemukan atau tidak unik'));
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with([
    'foreign teacher', 'inactive teacher', 'staff teacher', 'ambiguous teacher', 'inactive class',
    'other year class', 'ambiguous class', 'foreign subject', 'inactive subject', 'ambiguous subject',
]);

test('ambiguous existing assignments are skipped without changing either record', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    PenugasanMengajar::factory()->count(2)->create($data);
    $file = penugasanImportSpreadsheet([['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], ['0012345678901235', 'X-1', 'BIND']]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('error')->assertSessionHas('penugasan_import_errors', fn ($errors) => str_contains($errors[0], 'Lebih dari satu penugasan'));
    $this->assertDatabaseCount('penugasan_mengajar', 2);
    $this->assertDatabaseMissing('penugasan_mengajar', ['lock_version' => 2]);
});

test('missing import period and file return localized messages', function () {
    ['user' => $user] = penugasanImportContext();

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'))
        ->assertSessionHasErrors([
            'file' => 'Pilih berkas Excel atau CSV yang akan diimpor.',
            'tahun_ajaran_id' => 'Tahun ajaran tujuan wajib diisi.', 'semester_id' => 'Semester tujuan wajib diisi.',
        ]);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('a foreign year or a semester from a different year is rejected before importing', function (bool $foreignYear) {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $otherYear = TahunAjaran::factory()->create(['tahun' => '2025/2026']);
    $otherSemester = Semester::create([
        'tahun_ajaran_id' => $otherYear->id, 'semester' => 'genap',
        'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-06-30',
    ]);
    $file = penugasanImportSpreadsheet([['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], ['0012345678901235', 'X-1', 'BIND']]);
    $payload = penugasanImportPayload($data, $file);
    $payload[$foreignYear ? 'tahun_ajaran_id' : 'semester_id'] = $foreignYear ? $otherYear->id : $otherSemester->id;

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), $payload)
        ->assertSessionHasErrors([$foreignYear ? 'tahun_ajaran_id' : 'semester_id']);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with(['foreign year' => true, 'wrong semester' => false]);

test('unsupported oversized or unreadable files return upload errors', function (string $fileCase, string $message) {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $file = match ($fileCase) {
        'unsupported' => UploadedFile::fake()->create('penugasan.pdf', 1, 'application/pdf'),
        'oversized' => UploadedFile::fake()->create('penugasan.xlsx', 5121, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        'unreadable' => UploadedFile::fake()->createWithContent('penugasan.xlsx', "\x00\xFF\x01\x00")->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
    };

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasErrors(['file' => $message]);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with([
    'unsupported' => ['unsupported', 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV (.csv).'],
    'oversized' => ['oversized', 'Ukuran berkas maksimal 5 MB.'],
    'unreadable' => ['unreadable', 'Berkas spreadsheet tidak dapat dibaca. Unggah ulang berkas Excel atau CSV yang valid.'],
]);

test('empty files or missing required columns return upload errors', function (bool $empty) {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $file = penugasanImportSpreadsheet($empty ? [['Identitas Guru', 'Kode Kelas', 'Kode Mapel']] : [['Kode Kelas'], ['X-1']]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHasErrors(['file' => $empty
            ? 'Berkas spreadsheet kosong atau tidak berisi data penugasan mengajar.'
            : 'Kolom wajib adalah Identitas Guru, Kode Kelas, dan Kode Mapel. Gunakan template yang tersedia.']);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with(['empty' => true, 'missing headers' => false]);

test('valid rows continue importing and only ten escaped row errors are displayed', function () {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $rows = [['Identitas Guru', 'Kode Kelas', 'Kode Mapel'], ['0012345678901235', 'X-1', 'BIND']];
    for ($index = 0; $index < 12; $index++) {
        $rows[] = ['0012345678901235', '<script>alert(1)</script>', 'BIND'];
    }
    $file = penugasanImportSpreadsheet($rows);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.import'), penugasanImportPayload($data, $file))
        ->assertSessionHas('success', 'Impor penugasan mengajar selesai: 1 data baru, 0 data diperbarui, 12 data dilewati.')
        ->assertSessionHas('penugasan_import_errors', fn ($errors) => count($errors) === 10);
    $this->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertSee('&lt;SCRIPT&gt;', false)->assertDontSee('<SCRIPT>ALERT(1)</SCRIPT>', false);
    $this->assertDatabaseCount('penugasan_mengajar', 1);
});

test('import validation marks the originating modal for the existing recovery helper', function (string $errorField) {
    ['user' => $user, 'data' => $data] = penugasanImportContext();
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag([$errorField => 'Periksa data impor.']));
    $this->withSession(['errors' => $errors, '_old_input' => [
        '_modal_id' => 'modalImportPenugasan', 'tahun_ajaran_id' => $data['tahun_ajaran_id'], 'semester_id' => $data['semester_id'],
    ]]);
    session()->save();

    $this->actingAs($user)->withCookie(config('session.cookie'), session()->getId())
        ->get(route('rombel.penugasan-mengajar.index'))->assertOk()->assertSessionHasErrors([$errorField])
        ->assertSee('data-modal-reopen', false)->assertSee('window.hasValidationErrors = true;', false)
        ->assertDontSee("InforaModals.open('modalImportPenugasan')", false);
})->with(['file', 'semester_id']);
