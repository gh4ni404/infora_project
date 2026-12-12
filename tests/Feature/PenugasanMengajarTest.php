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
use Database\Seeders\PenugasanMengajarMenuSeeder;

beforeEach(function () {
    $this->withoutVite();
});

/** @return array{user: User, data: array<string, mixed>} */
function penugasanMengajarContext(): array
{
    $data = PenugasanMengajar::factory()->make()->getAttributes();
    $user = User::factory()->create(['school_id' => $data['school_id'], 'user_type' => 'super_admin']);

    return compact('user', 'data');
}

/** @param array<string, bool> $permissions */
function grantPenugasanMengajarAccess(User $user, array $permissions): SubMenu
{
    $submenu = SubMenu::factory()->create([
        'name' => 'Penugasan Mengajar', 'route_name' => 'rombel.penugasan-mengajar',
        'dev_progress' => 100, 'dev_stage' => 'Selesai',
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
        ...$permissions,
    ]);

    return $submenu;
}

test('guests must log in before managing teaching assignments', function (string $method, string $action, array $parameters) {
    $this->{$method}(route('rombel.penugasan-mengajar.'.$action, $parameters))
        ->assertRedirect(route('login'));
})->with([
    'list' => ['get', 'index', []],
    'create' => ['post', 'store', []],
    'update' => ['put', 'update', [1]],
    'delete' => ['delete', 'destroy', [1]],
]);

test('a user without menu access receives 403', function () {
    ['user' => $user] = penugasanMengajarContext();
    $user->update(['user_type' => 'admin']);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index'))->assertForbidden();
});

test('a reader sees assignments without create edit or delete buttons', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $user->update(['user_type' => 'admin']);
    $penugasan = PenugasanMengajar::factory()->create($data);
    grantPenugasanMengajarAccess($user, ['can_view' => true]);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertViewHas('penugasans', fn ($items) => $items->modelKeys() === [$penugasan->id])
        ->assertDontSee('id="btnOpenCreatePenugasan"', false)
        ->assertDontSee('aria-label="Ubah Penugasan Mengajar"', false)
        ->assertDontSee('aria-label="Hapus Penugasan Mengajar"', false);
});

test('view permission receives 403 for assignment mutations requested as JSON', function (string $method, string $action) {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $user->update(['user_type' => 'admin']);
    $penugasan = PenugasanMengajar::factory()->create($data);
    grantPenugasanMengajarAccess($user, ['can_view' => true]);
    $parameters = $action === 'store' ? [] : [$penugasan];
    $payload = [...$data, 'jp_per_minggu' => 8, 'lock_version' => 1];

    $this->actingAs($user)->withHeaders(['Accept' => 'application/json'])->{$method}(route('rombel.penugasan-mengajar.'.$action, $parameters), $payload)
        ->assertForbidden();
    $this->assertDatabaseCount('penugasan_mengajar', 1);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'jp_per_minggu' => 4]);
})->with([
    'create' => ['post', 'store'],
    'update' => ['put', 'update'],
    'delete' => ['delete', 'destroy'],
]);

test('an operator with create permission can create an assignment', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $user->update(['user_type' => 'admin']);
    grantPenugasanMengajarAccess($user, ['can_view' => true, 'can_create' => true]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), $data)
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', ['gtk_id' => $data['gtk_id'], 'school_id' => $data['school_id']]);
});

test('the page renders assignment details and modal forms', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create([...$data, 'keterangan' => 'Pembagian tugas semester ganjil']);
    $penugasan->mapel->update(['beban_jam' => 6]);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertSee('Penugasan Mengajar')->assertSee('Pembagian tugas semester ganjil')
        ->assertSee('modalCreatePenugasan')->assertSee('modalEditPenugasan')->assertSee('modalDeletePenugasan')
        ->assertSeeInOrder(['id="create_mapel_id"', 'data-beban-jam="6"', 'id="edit_mapel_id"', 'data-beban-jam="6"'], false)
        ->assertSeeInOrder([
            'id="formCreatePenugasan"', 'id="btnCancelCreatePenugasan"', 'id="btnSubmitCreatePenugasan"',
            'id="formEditPenugasan"', 'id="btnCancelEditPenugasan"', 'id="btnSubmitEditPenugasan"',
        ], false)
        ->assertViewHas('selectedSemesterId', $penugasan->semester_id);
});

test('an empty school context displays the prerequisite instructions', function () {
    $user = User::factory()->create(['user_type' => 'super_admin', 'school_id' => null]);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertSee('Lengkapi Data Dasar')->assertViewHas('totalCount', 0);
});

test('creating an assignment preserves the chosen period and ignores unexpected fields', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [
        ...$data, 'id' => 98765, 'lock_version' => 999, 'created_at' => '2000-01-01',
    ])->assertSessionHasNoErrors()->assertRedirect(route('rombel.penugasan-mengajar.index', [
        'tahun_ajaran_id' => $data['tahun_ajaran_id'], 'semester_id' => $data['semester_id'],
    ]));
    $this->assertDatabaseHas('penugasan_mengajar', [
        'gtk_id' => $data['gtk_id'], 'kelas_id' => $data['kelas_id'], 'mapel_id' => $data['mapel_id'],
        'jp_per_minggu' => 4, 'tanggal_mulai' => '2026-07-01', 'lock_version' => 1,
    ]);
    $this->assertDatabaseMissing('penugasan_mengajar', ['id' => 98765]);
});

test('required assignment data cannot be omitted', function () {
    ['user' => $user] = penugasanMengajarContext();

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [])
        ->assertSessionHasErrors([
            'tahun_ajaran_id', 'semester_id', 'kelas_id', 'gtk_id', 'mapel_id',
            'jp_per_minggu', 'tanggal_mulai', 'tanggal_selesai',
        ]);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('invalid values return Indonesian messages without creating assignments', function (string $field, mixed $value, string $message) {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [...$data, $field => $value])
        ->assertSessionHasErrors([$field => $message]);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with([
    'zero JP' => ['jp_per_minggu', 0, 'Jumlah JP per minggu harus antara 1 dan 255.'],
    'JP exceeds storage limit' => ['jp_per_minggu', 256, 'Jumlah JP per minggu harus antara 1 dan 255.'],
    'fractional JP' => ['jp_per_minggu', 2.5, 'Jumlah JP per minggu harus berupa angka bulat.'],
    'invalid date' => ['tanggal_mulai', '2026-02-30', 'Tanggal mulai harus berupa tanggal yang valid.'],
    'start outside semester' => ['tanggal_mulai', '2026-06-30', 'Masa berlaku penugasan harus berada dalam rentang tanggal semester yang dipilih.'],
    'end outside semester' => ['tanggal_selesai', '2027-01-01', 'Masa berlaku penugasan harus berada dalam rentang tanggal semester yang dipilih.'],
    'end before start' => ['tanggal_selesai', '2026-06-30', 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.'],
    'invalid status' => ['is_active', 'yes', 'Status penugasan harus berupa aktif atau nonaktif.'],
    'long notes' => ['keterangan', str_repeat('a', 1001), 'Keterangan maksimal 1000 karakter.'],
]);

test('a one day assignment within the semester is valid', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [
        ...$data, 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-07-01',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseCount('penugasan_mengajar', 1);
});

test('references from another school are rejected even when school input is forged', function () {
    ['user' => $user] = penugasanMengajarContext();
    ['data' => $foreignData] = penugasanMengajarContext();

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), $foreignData)
        ->assertSessionHasErrors(['tahun_ajaran_id', 'kelas_id', 'gtk_id', 'mapel_id']);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('a semester must belong to the selected academic year', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $year = TahunAjaran::factory()->create(['school_id' => $data['school_id']]);
    $semester = Semester::create([
        'tahun_ajaran_id' => $year->id, 'semester' => 'ganjil',
        'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31',
    ]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [...$data, 'semester_id' => $semester->id])
        ->assertSessionHasErrors(['semester_id' => 'Semester harus berasal dari tahun ajaran yang dipilih.']);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('a class must belong to the selected academic year', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $year = TahunAjaran::factory()->create(['school_id' => $data['school_id']]);
    Kelas::findOrFail($data['kelas_id'])->update(['tahun_ajaran_id' => $year->id]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), $data)
        ->assertSessionHasErrors(['kelas_id']);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('staff without an educator role cannot be assigned as a teacher', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    Gtk::findOrFail($data['gtk_id'])->update(['jenis_ptk' => ['Tenaga Administrasi Sekolah (Staf TU)']]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), $data)
        ->assertSessionHasErrors(['gtk_id' => 'GTK yang dipilih harus memiliki penugasan sebagai pendidik.']);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
});

test('active assignments cannot use inactive master records', function (string $field, string $model) {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $model::findOrFail($data[$field])->update(['is_active' => false]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), $data)
        ->assertSessionHasErrors([$field]);
    $this->assertDatabaseCount('penugasan_mengajar', 0);
})->with([
    'teacher' => ['gtk_id', Gtk::class],
    'class' => ['kelas_id', Kelas::class],
    'subject' => ['mapel_id', Mapel::class],
]);

test('overlapping active assignments for the same teacher subject and class are rejected', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    PenugasanMengajar::factory()->create([...$data, 'tanggal_selesai' => '2026-07-15']);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [...$data, 'tanggal_mulai' => '2026-07-15'])
        ->assertSessionHasErrors(['gtk_id']);
    $this->assertDatabaseCount('penugasan_mengajar', 1);
});

test('nonoverlapping assignment dates preserve both records', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $first = PenugasanMengajar::factory()->create([...$data, 'tanggal_selesai' => '2026-07-14']);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [...$data, 'tanggal_mulai' => '2026-07-15'])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseCount('penugasan_mengajar', 2);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $first->id, 'tanggal_selesai' => '2026-07-14']);
});

test('a different teacher may teach the same subject and class', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    PenugasanMengajar::factory()->create($data);
    $teacher = Gtk::factory()->create(['school_id' => $data['school_id']]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), [...$data, 'gtk_id' => $teacher->id])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseCount('penugasan_mengajar', 2);
});

test('an inactive assignment does not block a new active assignment', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    PenugasanMengajar::factory()->nonaktif()->create([...$data, 'is_active' => false]);

    $this->actingAs($user)->post(route('rombel.penugasan-mengajar.store'), $data)
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseCount('penugasan_mengajar', 2);
});

test('an assignment can be updated without treating itself as a duplicate', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);

    $this->actingAs($user)->put(route('rombel.penugasan-mengajar.update', $penugasan), [...$data, 'jp_per_minggu' => 6, 'lock_version' => 1])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'jp_per_minggu' => 6, 'lock_version' => 2]);
});

test('an old edit form cannot overwrite the latest assignment', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);
    $penugasan->forceFill(['jp_per_minggu' => 6, 'lock_version' => 2])->save();

    $this->actingAs($user)->put(route('rombel.penugasan-mengajar.update', $penugasan), [...$data, 'jp_per_minggu' => 8, 'lock_version' => 1])
        ->assertSessionHasErrors(['lock_version']);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'jp_per_minggu' => 6, 'lock_version' => 2]);
});

test('activating an overlapping inactive assignment is rejected', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    PenugasanMengajar::factory()->create($data);
    $inactive = PenugasanMengajar::factory()->create([...$data, 'is_active' => false]);

    $this->actingAs($user)->put(route('rombel.penugasan-mengajar.update', $inactive), [...$data, 'lock_version' => 1])
        ->assertSessionHasErrors(['gtk_id']);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $inactive->id, 'is_active' => false, 'lock_version' => 1]);
});

test('an inactive assignment retains its teacher reference after the teacher is deactivated', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);
    Gtk::findOrFail($data['gtk_id'])->update(['is_active' => false]);

    $this->actingAs($user)->put(route('rombel.penugasan-mengajar.update', $penugasan), [...$data, 'is_active' => false, 'lock_version' => 1])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'gtk_id' => $data['gtk_id'], 'is_active' => false]);
});

test('an assignment can be deleted with its current version', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);

    $this->actingAs($user)->delete(route('rombel.penugasan-mengajar.destroy', $penugasan), ['lock_version' => 1])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertModelMissing($penugasan);
});

test('an old delete dialog cannot remove an updated assignment', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);
    $penugasan->forceFill(['lock_version' => 2])->save();

    $this->actingAs($user)->delete(route('rombel.penugasan-mengajar.destroy', $penugasan), ['lock_version' => 1])
        ->assertSessionHasErrors(['lock_version']);
    $this->assertModelExists($penugasan);
});

test('mutation requests must supply the version from the rendered assignment', function (string $method, string $action) {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);

    $this->actingAs($user)->{$method}(route('rombel.penugasan-mengajar.'.$action, $penugasan), $data)
        ->assertSessionHasErrors(['lock_version']);
    $this->assertDatabaseHas('penugasan_mengajar', ['id' => $penugasan->id, 'lock_version' => 1]);
})->with(['edit' => ['put', 'update'], 'delete' => ['delete', 'destroy']]);

test('another schools assignment cannot be changed deleted or opened for editing', function (string $method, string $action) {
    ['user' => $user] = penugasanMengajarContext();
    ['data' => $foreignData] = penugasanMengajarContext();
    $foreign = PenugasanMengajar::factory()->create($foreignData);

    $this->actingAs($user)->{$method}(route('rombel.penugasan-mengajar.'.$action, $foreign), [...$foreignData, 'lock_version' => 1])
        ->assertForbidden();
    $this->assertModelExists($foreign);
})->with([
    'edit bookmark' => ['get', 'edit'],
    'update' => ['put', 'update'],
    'delete' => ['delete', 'destroy'],
]);

test('a forged school filter does not expose another schools assignments', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $own = PenugasanMengajar::factory()->create($data);
    ['data' => $foreignData] = penugasanMengajarContext();
    PenugasanMengajar::factory()->create($foreignData);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index', ['school_id' => $foreignData['school_id']]))
        ->assertOk()->assertViewHas('penugasans', fn ($items) => $items->modelKeys() === [$own->id])
        ->assertViewHas('totalCount', 1);
});

test('search and status filters also constrain the summary figures', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $target = PenugasanMengajar::factory()->create($data);
    $teacher = Gtk::factory()->create(['school_id' => $data['school_id'], 'nama_lengkap' => 'Guru Pembanding']);
    PenugasanMengajar::factory()->create([...$data, 'gtk_id' => $teacher->id, 'is_active' => false]);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index', ['status' => 'aktif', 'search' => $target->gtk->nama_lengkap]))
        ->assertOk()->assertViewHas('penugasans', fn ($items) => $items->modelKeys() === [$target->id])
        ->assertViewHas('totalCount', 1)->assertViewHas('activeCount', 1)->assertViewHas('guruCount', 1);
});

test('the all semesters filter retains assignments from each semester', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $ganjil = PenugasanMengajar::factory()->create($data);
    $genap = Semester::create([
        'tahun_ajaran_id' => $data['tahun_ajaran_id'], 'semester' => 'genap',
        'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-06-30', 'is_active' => false,
    ]);
    $second = PenugasanMengajar::factory()->create([
        ...$data, 'semester_id' => $genap->id, 'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-06-30',
    ]);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index', ['semester_id' => 'semua']))
        ->assertOk()->assertViewHas('penugasans', fn ($items) => $items->modelKeys() === [$second->id, $ganjil->id]);
});

test('assignment notes are escaped in the page', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    PenugasanMengajar::factory()->create([...$data, 'keterangan' => '<script>alert(1)</script>']);

    $this->actingAs($user)->get(route('rombel.penugasan-mengajar.index'))->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('referenced master data cannot be deleted and assignment history remains', function (string $field, string $model, string $route) {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);
    $record = $model::findOrFail($data[$field]);
    TahunAjaran::findOrFail($data['tahun_ajaran_id'])->update(['is_active' => false]);
    Semester::findOrFail($data['semester_id'])->update(['is_active' => false]);

    $this->actingAs($user)->delete(route($route, $record))->assertRedirect()->assertSessionHas('error');
    $this->assertModelExists($record);
    $this->assertModelExists($penugasan);
})->with([
    'class' => ['kelas_id', Kelas::class, 'rombel.kelas.destroy'],
    'teacher' => ['gtk_id', Gtk::class, 'master.data-gtk.destroy'],
    'subject' => ['mapel_id', Mapel::class, 'master.data-mapel.destroy'],
    'academic year' => ['tahun_ajaran_id', TahunAjaran::class, 'konfigurasi-sekolah.tahun-ajaran.destroy'],
]);

test('a referenced semester cannot be deleted', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);
    $semester = $penugasan->semester;
    $semester->update(['is_active' => false]);

    $this->actingAs($user)->delete(route('konfigurasi-sekolah.tahun-ajaran.semester.destroy', [$penugasan->tahun_ajaran_id, $semester]))
        ->assertRedirect()->assertSessionHas('error');
    $this->assertModelExists($semester);
    $this->assertModelExists($penugasan);
});

test('rejecting deletion of a referenced teacher preserves the teachers account', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    PenugasanMengajar::factory()->create($data);
    $account = User::factory()->create(['school_id' => $data['school_id'], 'user_type' => 'guru']);
    $teacher = Gtk::findOrFail($data['gtk_id']);
    $teacher->update(['user_id' => $account->id]);

    $this->actingAs($user)->delete(route('master.data-gtk.destroy', $teacher))->assertSessionHas('error');
    $this->assertModelExists($account);
    $this->assertModelExists($teacher);
});

test('menu activation preserves the user created submenu and its permissions', function () {
    ['user' => $user] = penugasanMengajarContext();
    $submenu = grantPenugasanMengajarAccess($user, ['can_view' => true]);
    $submenu->update(['dev_progress' => 0, 'dev_stage' => 'Persiapan']);
    $permission = UserMenuPermission::where('sub_menu_id', $submenu->id)->firstOrFail();

    $this->seed(PenugasanMengajarMenuSeeder::class);
    $this->seed(PenugasanMengajarMenuSeeder::class);

    $this->assertDatabaseHas('sub_menus', [
        'id' => $submenu->id, 'name' => 'Penugasan Mengajar',
        'route_name' => 'rombel.penugasan-mengajar', 'dev_progress' => 100,
    ]);
    $this->assertModelExists($permission);
    $this->actingAs($user)->get(route('system.under-development', ['type' => 'submenu', 'id' => $submenu->id]))
        ->assertRedirect(route('rombel.penugasan-mengajar.index'));
});

test('deleting the entire school also removes its teaching assignments', function () {
    ['user' => $user, 'data' => $data] = penugasanMengajarContext();
    $penugasan = PenugasanMengajar::factory()->create($data);
    $school = School::findOrFail($data['school_id']);

    $this->actingAs($user)->delete(route('master.data-sekolah.destroy', $school))
        ->assertRedirect(route('master.data-sekolah.index'))->assertSessionHas('success');
    $this->assertModelMissing($school);
    $this->assertModelMissing($penugasan);
});
