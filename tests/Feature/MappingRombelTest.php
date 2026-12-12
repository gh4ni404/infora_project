<?php

use App\Models\Kelas;
use App\Models\Murid;
use App\Models\School;
use App\Models\SubMenu;
use App\Models\User;
use App\Models\UserMenuPermission;
use Database\Seeders\MappingRombelMenuSeeder;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->withoutVite();
});

/** @return array{user: User, kelas: Kelas} */
function mappingRombelContext(): array
{
    $school = School::factory()->create();
    $kelas = Kelas::factory()->recycle($school)->create();
    $user = User::factory()->create(['school_id' => $school->id, 'user_type' => 'super_admin']);

    return compact('user', 'kelas');
}

/** @param array<string, bool> $permissions */
function grantMappingRombelAccess(User $user, array $permissions): void
{
    $submenu = SubMenu::factory()->create([
        'name' => 'Mapping Rombel', 'route_name' => 'rombel.mapping-rombel', 'dev_progress' => 100,
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
        ...$permissions,
    ]);
}

test('guests must log in before viewing or saving a mapping', function (string $method, string $action) {
    $this->{$method}(route('rombel.mapping-rombel.'.$action))->assertRedirect(route('login'));
})->with(['view' => ['get', 'index'], 'save' => ['patch', 'update']]);

test('a user without mapping menu access receives 403', function () {
    ['user' => $user] = mappingRombelContext();
    $user->update(['user_type' => 'admin']);

    $this->actingAs($user)->get(route('rombel.mapping-rombel.index'))->assertForbidden();
});

test('the initial page asks the user to select a class', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();

    $this->actingAs($user)->get(route('rombel.mapping-rombel.index'))->assertOk()
        ->assertSee('Pilih Kelas Tujuan')->assertSee($kelas->nama)
        ->assertViewHas('selectedKelas', null)->assertViewHas('murids', fn ($murids) => $murids->isEmpty())
        ->assertDontSee('id="btnSaveMappingRombel"', false);
});

test('a school without active classes sees prerequisite instructions', function () {
    $user = User::factory()->create(['user_type' => 'super_admin', 'school_id' => null]);

    $this->actingAs($user)->get(route('rombel.mapping-rombel.index'))->assertOk()
        ->assertSee('Belum Ada Kelas Aktif')->assertSee('Tambahkan atau aktifkan data kelas');
});

test('selecting a class lists active school students and checks its existing members', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $member = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);
    $available = Murid::factory()->create(['school_id' => $kelas->school_id]);
    $inactive = Murid::factory()->nonaktif()->create(['school_id' => $kelas->school_id]);
    $deleted = Murid::factory()->create(['school_id' => $kelas->school_id]);
    $deleted->delete();
    $foreign = Murid::factory()->create();
    $inactiveClass = Kelas::factory()->nonaktif()->recycle($kelas->school)->create();

    $response = $this->actingAs($user)->get(route('rombel.mapping-rombel.index', ['kelas_id' => $kelas->id]))
        ->assertOk()->assertSee($member->nama_lengkap)->assertSee($available->nama_lengkap)
        ->assertDontSee($inactive->nama_lengkap)->assertDontSee($deleted->nama_lengkap)->assertDontSee($foreign->nama_lengkap)
        ->assertDontSee($inactiveClass->nama)->assertViewHas('selectedMuridIds', [$member->id])
        ->assertSee('id="btnSaveMappingRombel"', false);

    preg_match('/<input\b[^>]*id="mappingMurid'.$member->id.'"[^>]*>/', $response->getContent(), $memberInput);
    preg_match('/<input\b[^>]*id="mappingMurid'.$available->id.'"[^>]*>/', $response->getContent(), $availableInput);
    expect($memberInput[0])->toContain('checked', 'form="formMappingRombel"');
    expect($availableInput[0])->not->toContain('checked');
});

test('permissions other than edit cannot change the mapping', function (array $permissions) {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $user->update(['user_type' => 'admin']);
    grantMappingRombelAccess($user, $permissions);
    $murid = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);

    $this->actingAs($user)->get(route('rombel.mapping-rombel.index', ['kelas_id' => $kelas->id]))->assertOk()
        ->assertDontSee('id="btnSaveMappingRombel"', false)->assertSee('disabled', false);
    $this->patchJson(route('rombel.mapping-rombel.update'), ['kelas_id' => $kelas->id, 'murid_ids' => []])->assertForbidden();
    $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => $kelas->id]);
})->with([
    'view only' => [[]],
    'create only' => [['can_create' => true]],
    'delete only' => [['can_delete' => true]],
]);

test('an operator with edit permission can assign students', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $user->update(['user_type' => 'admin']);
    grantMappingRombelAccess($user, ['can_edit' => true]);
    $murid = Murid::factory()->create(['school_id' => $kelas->school_id]);

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), ['kelas_id' => $kelas->id, 'murid_ids' => [$murid->id]])
        ->assertSessionHasNoErrors()->assertSessionHas('success')
        ->assertRedirect(route('rombel.mapping-rombel.index', ['kelas_id' => $kelas->id]));
    $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => $kelas->id]);
});

test('saving synchronizes selected members while preserving unrelated and inactive students', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $otherClass = Kelas::factory()->recycle($kelas->school)->create();
    $retained = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);
    $removed = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);
    $added = Murid::factory()->create(['school_id' => $kelas->school_id]);
    $moved = Murid::factory()->denganKelas($otherClass)->create(['school_id' => $kelas->school_id]);
    $unrelated = Murid::factory()->denganKelas($otherClass)->create(['school_id' => $kelas->school_id]);
    $inactive = Murid::factory()->nonaktif()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);
    $deleted = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);
    $deleted->delete();

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), [
        'kelas_id' => $kelas->id, 'murid_ids' => [$retained->id, $added->id, $moved->id],
        'school_id' => 999999, 'is_active' => false, 'nama_lengkap' => 'Tidak Boleh Berubah',
    ])->assertSessionHasNoErrors()->assertSessionHas('success');

    foreach ([$retained, $added, $moved, $inactive, $deleted] as $murid) {
        $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => $kelas->id, 'nama_lengkap' => $murid->nama_lengkap]);
    }
    $this->assertDatabaseHas('murids', ['id' => $removed->id, 'kelas_id' => null]);
    $this->assertDatabaseHas('murids', ['id' => $unrelated->id, 'kelas_id' => $otherClass->id]);
});

test('deselecting every student clears the active class members', function (array $selection) {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $murid = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), ['kelas_id' => $kelas->id, ...$selection])
        ->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => null]);
})->with(['empty list' => [['murid_ids' => []]], 'unchecked HTML inputs' => [[]]]);

test('school query parameters cannot expose foreign classes or students', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $foreignClass = Kelas::factory()->create();

    $this->actingAs($user)->get(route('rombel.mapping-rombel.index', [
        'kelas_id' => $foreignClass->id, 'school_id' => $foreignClass->school_id,
    ]))->assertOk()->assertDontSee($foreignClass->nama)
        ->assertViewHas('selectedKelas', null)->assertViewHas('murids', fn ($murids) => $murids->isEmpty())
        ->assertViewHas('kelasList', fn ($items) => $items->modelKeys() === [$kelas->id]);
});

test('foreign and inactive destination classes are rejected', function (string $state) {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $invalidClass = $state === 'foreign'
        ? Kelas::factory()->create()
        : Kelas::factory()->nonaktif()->recycle($kelas->school)->create();
    $murid = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), [
        'school_id' => $invalidClass->school_id, 'kelas_id' => $invalidClass->id, 'murid_ids' => [$murid->id],
    ])->assertSessionHasErrors(['kelas_id' => 'Kelas aktif tidak ditemukan pada sekolah ini.']);
    $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => $kelas->id]);
})->with(['foreign', 'inactive']);

test('invalid student selections leave the entire mapping unchanged', function (string $state) {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $member = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);
    $invalid = match ($state) {
        'foreign' => Murid::factory()->create(),
        'inactive' => Murid::factory()->nonaktif()->create(['school_id' => $kelas->school_id]),
        default => Murid::factory()->create(['school_id' => $kelas->school_id]),
    };
    if ($state === 'deleted') {
        $invalid->delete();
    }

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), [
        'kelas_id' => $kelas->id, 'murid_ids' => [$invalid->id],
    ])->assertSessionHasErrors(['murid_ids.0' => 'Murid aktif tidak ditemukan pada sekolah ini.']);
    $this->assertDatabaseHas('murids', ['id' => $member->id, 'kelas_id' => $kelas->id]);
    $this->assertDatabaseHas('murids', ['id' => $invalid->id, 'kelas_id' => null]);
})->with(['foreign', 'inactive', 'deleted']);

test('malformed mapping payloads return Indonesian validation errors without changes', function (array $input, array $errors) {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $member = Murid::factory()->denganKelas($kelas)->create(['school_id' => $kelas->school_id]);

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), ['kelas_id' => $kelas->id, ...$input])
        ->assertSessionHasErrors($errors);
    $this->assertDatabaseHas('murids', ['id' => $member->id, 'kelas_id' => $kelas->id]);
})->with([
    'missing class' => [['kelas_id' => null], ['kelas_id' => 'Pilih kelas tujuan terlebih dahulu.']],
    'invalid class' => [['kelas_id' => 'kelas'], ['kelas_id' => 'Pilihan kelas tidak valid.']],
    'unknown class' => [['kelas_id' => 999999], ['kelas_id' => 'Kelas aktif tidak ditemukan pada sekolah ini.']],
    'scalar students' => [['murid_ids' => 'murid'], ['murid_ids' => 'Pilihan murid harus berupa daftar.']],
    'null students' => [['murid_ids' => null], ['murid_ids' => 'Pilihan murid harus berupa daftar.']],
    'associative students' => [['murid_ids' => ['nama' => 999999]], ['murid_ids' => 'Format daftar pilihan murid tidak valid.']],
    'invalid student ID' => [['murid_ids' => ['murid']], ['murid_ids.0' => 'Pilihan murid tidak valid.']],
    'empty student ID' => [['murid_ids' => [null]], ['murid_ids.0' => 'Pilihan murid tidak boleh kosong.']],
    'unknown student' => [['murid_ids' => [999999]], ['murid_ids.0' => 'Murid aktif tidak ditemukan pada sekolah ini.']],
]);

test('duplicate students are rejected before changing membership', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $murid = Murid::factory()->create(['school_id' => $kelas->school_id]);

    $this->actingAs($user)->patch(route('rombel.mapping-rombel.update'), [
        'kelas_id' => $kelas->id, 'murid_ids' => [$murid->id, (string) $murid->id],
    ])->assertSessionHasErrors(['murid_ids.0' => 'Murid yang sama tidak boleh dipilih lebih dari sekali.']);
    $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => null]);
});

test('validation recovery restores the chosen class and student selection', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $murid = Murid::factory()->create(['school_id' => $kelas->school_id]);
    $url = route('rombel.mapping-rombel.index', ['kelas_id' => $kelas->id]);

    $this->actingAs($user)->from($url)->patch(route('rombel.mapping-rombel.update'), [
        'kelas_id' => $kelas->id, 'murid_ids' => [$murid->id, 999999],
    ])->assertRedirect($url)->assertSessionHasErrors('murid_ids.1');
    $response = $this->get($url)->assertOk()->assertViewHas('selectedKelas', fn ($selected) => $selected->is($kelas));
    preg_match('/<input\b[^>]*id="mappingMurid'.$murid->id.'"[^>]*>/', $response->getContent(), $input);
    expect($input[0])->toContain('checked');
    $this->assertDatabaseHas('murids', ['id' => $murid->id, 'kelas_id' => null]);
});

test('student names are escaped in labels and search data', function () {
    ['user' => $user, 'kelas' => $kelas] = mappingRombelContext();
    $murid = Murid::factory()->create(['school_id' => $kelas->school_id, 'nama_lengkap' => '<img src=x onerror=alert(1)>']);

    $this->actingAs($user)->get(route('rombel.mapping-rombel.index', ['kelas_id' => $kelas->id]))->assertOk()
        ->assertSee($murid->nama_lengkap)->assertDontSee($murid->nama_lengkap, false);
});

test('the menu seeder activates existing mapping navigation without adding records', function (string $routeName) {
    $submenu = SubMenu::factory()->create(['route_name' => $routeName, 'dev_progress' => 0]);
    $cacheKey = SubMenu::developmentCacheKey('submenu', $submenu->id);
    Cache::put($cacheKey, ['dev_progress' => 0]);

    $this->seed(MappingRombelMenuSeeder::class);

    expect($submenu->refresh()->route_url)->toBe(route('rombel.mapping-rombel.index'));
    expect(Cache::has($cacheKey))->toBeFalse();
    $this->assertDatabaseHas('sub_menus', ['id' => $submenu->id, 'dev_progress' => 100, 'dev_stage' => 'Selesai']);
    $this->assertDatabaseCount('sub_menus', 1);
})->with(['rombel.mapping-rombel', 'rombel.mapping-rombel.index']);
