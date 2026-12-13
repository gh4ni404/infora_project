<?php

use App\Models\Mapel;
use App\Models\School;
use App\Models\SubMenu;
use App\Models\User;
use App\Models\UserMenuPermission;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

test('alert renders success message with success styling', function () {
    $view = $this->blade('<x-alert type="success" message="Data berhasil disimpan" />');

    $view->assertSee('alert-success', false);
    $view->assertSee('Data berhasil disimpan');
    $view->assertDontSee('alert-danger', false);
});

test('alert renders error message with danger styling', function () {
    $view = $this->blade('<x-alert type="error" message="Gagal menghapus data" />');

    $view->assertSee('alert-danger', false);
    $view->assertSee('Gagal menghapus data');
});

test('alert renders nothing when no message is provided', function () {
    $view = $this->blade('<x-alert type="success" />');

    expect((string) $view)->not->toContain('alert-success');
});

test('alert renders custom slot content and title', function () {
    $view = $this->blade(
        '<x-alert type="error" title="Peringatan!">
            <span>Pesan khusus slot</span>
        </x-alert>'
    );

    $view->assertSee('alert-danger', false);
    $view->assertSee('Peringatan!');
    $view->assertSee('<span>Pesan khusus slot</span>', false);
});

test('page header renders title, subtitle, and unescaped action slot', function () {
    $view = $this->blade(
        '<x-page-header title="Wilayah Provinsi" subtitle="Kelola data provinsi">
            <x-slot:actions><a href="/tambah" class="btn-primary">Tambah</a></x-slot:actions>
        </x-page-header>'
    );

    $view->assertSee('page-header', false);
    $view->assertSee('Wilayah Provinsi');
    $view->assertSee('Kelola data provinsi');
    $view->assertSee('btn-primary', false);
    $view->assertSee('href="/tambah"', false);
});

test('search toolbar renders the filter form with search input and per-page selector', function () {
    $view = $this->blade(
        '<x-search-toolbar action="/wilayah/provinsi" search-placeholder="Cari provinsi..." per-page="15" />'
    );

    $view->assertSee('table-toolbar-form', false);
    $view->assertSee('action="/wilayah/provinsi"', false);
    $view->assertSee('Cari provinsi...');
    $view->assertSee('per-page-selector', false);
    $view->assertSee('name="search"', false);
});

test('search toolbar renders customizable total prefix', function () {
    $defaultView = $this->blade(
        '<x-search-toolbar :total="10" total-label="murid" />'
    );
    $defaultView->assertSee('Total:');
    $defaultView->assertSee('10');
    $defaultView->assertSee('murid');

    $customView = $this->blade(
        '<x-search-toolbar :total="10" total-label="murid" total-prefix="Jumlah Keseluruhan:" />'
    );
    $customView->assertSee('Jumlah Keseluruhan:');
    $customView->assertDontSee('Total:');
});

test('data table renders custom filters slot inside search toolbar', function () {
    $view = $this->blade(
        '<x-data-table route="/test-route" :per-page="15">
            <x-slot:filters>
                <select name="kategori"><option value="ujian">Ujian</option></select>
            </x-slot:filters>
            <thead><tr><th>Nama</th></tr></thead>
            <tbody><tr><td>Data</td></tr></tbody>
        </x-data-table>'
    );

    $view->assertSee('table-toolbar-form', false);
    $view->assertSee('name="kategori"', false);
    $view->assertSee('value="ujian"', false);
    $view->assertSee('Ujian');
    $view->assertSee('table-responsive', false);
    $view->assertSee('data-table', false);
});

test('data table renders custom toolbar slot when provided', function () {
    $view = $this->blade(
        '<x-data-table id="customCardTable">
            <x-slot:toolbar>
                <span class="custom-title">Judul Tabel Khusus</span>
                <button type="button" class="btn-primary">Tambah</button>
            </x-slot:toolbar>
            <thead><tr><th>Nama</th></tr></thead>
            <tbody><tr><td>Data</td></tr></tbody>
        </x-data-table>'
    );

    $view->assertSee('id="customCardTable"', false);
    $view->assertSee('table-toolbar', false);
    $view->assertSee('Judul Tabel Khusus');
    $view->assertSee('Tambah');
    $view->assertDontSee('table-toolbar-form', false);
    $view->assertSee('table-responsive', false);
    $view->assertSee('data-table', false);
});

test('data table renders title preset toolbar with total and actions slot', function () {
    $view = $this->blade(
        '<x-data-table title="Daftar Guru" :total="25" total-label="Orang">
            <x-slot:actions>
                <button type="button" class="btn-primary">Tambah Guru</button>
            </x-slot:actions>
            <thead><tr><th>Nama</th></tr></thead>
            <tbody><tr><td>Data</td></tr></tbody>
        </x-data-table>'
    );

    $view->assertSee('table-toolbar', false);
    $view->assertSee('Daftar Guru');
    $view->assertSee('25 Orang');
    $view->assertSee('Tambah Guru');
    $view->assertDontSee('table-toolbar-form', false);
});

test('data table renders title preset toolbar with subtitle slot', function () {
    $view = $this->blade(
        '<x-data-table title="Daftar Semester">
            <x-slot:subtitle>
                Tahun: <strong>2026/2027</strong>
            </x-slot:subtitle>
            <thead><tr><th>Semester</th></tr></thead>
            <tbody><tr><td>Ganjil</td></tr></tbody>
        </x-data-table>'
    );

    $view->assertSee('table-toolbar', false);
    $view->assertSee('Daftar Semester');
    $view->assertSee('Tahun: <strong>2026/2027</strong>', false);
    $view->assertDontSee('table-toolbar-form', false);
});

test('data table preserves supplied headers and cells without parsing their contents', function (string $headerClass) {
    $this->actingAs(User::factory()->make(['user_type' => 'admin']));
    $name = 'École 日本 <script>alert("xss")</script>';

    $view = $this->blade(
        '<x-data-table title="Daftar Data">
            <x-slot:actions><button type="button">Tambah Data</button></x-slot:actions>
            <thead><tr><th>Nama</th><th class="{{ $headerClass }}"> Aksi </th><th>Status</th></tr></thead>
            <tbody>
                <tr>
                    <td data-name="{{ $name }}">{{ $name }}<x-icon name="check" size="16" /></td>
                    <td><x-table-actions><form method="POST" action="/ubah">@csrf<button>Ubah Data</button></form></x-table-actions></td>
                    <td>Aktif</td>
                </tr>
                <x-empty-state colspan="3" text="Tidak ada hasil" />
            </tbody>
            <tfoot><tr><td colspan="3">Total Data</td></tr></tfoot>
            <x-slot:footer><span>Halaman 1</span></x-slot:footer>
        </x-data-table>',
        compact('name', 'headerClass')
    );

    $view->assertSee('<th class="'.$headerClass.'"> Aksi </th>', false);
    $view->assertSee('Ubah Data');
    $view->assertSee('action="/ubah"', false);
    $view->assertSee('table-actions', false);
    $view->assertSee('<th>Status</th>', false);
    $view->assertSee('<td>Aktif</td>', false);
    $view->assertSee('colspan="3"', false);
    $view->assertDontSee('colspan="2"', false);
    $view->assertSee($name);
    $view->assertDontSee('<script>alert("xss")</script>', false);
    $view->assertSee('viewBox="0 0 24 24"', false);
    $view->assertSee('Tambah Data');
    $view->assertSee('Halaman 1');
    $view->assertSee('data-table-hide-actions', false);
})->with(['standard' => 'col-w-actions', 'aligned' => 'text-right', 'fixed width' => 'text-right w-36']);

test('data table preserves action cells merged columns and nested tables', function () {
    $this->actingAs(User::factory()->make(['user_type' => 'admin']));

    $view = $this->blade(
        '<x-data-table>
            <thead><tr><th>No</th><th>Nama</th><th>Aksi</th><th>Status</th></tr></thead>
            <tbody><tr>
                <td colspan="2"><table><thead><tr><th>Aksi</th></tr></thead><tbody><tr><td>Detail</td></tr></tbody></table></td>
                <td><button>Hapus Data</button></td><td>Aktif</td>
            </tr></tbody>
        </x-data-table>'
    );

    $view->assertSee('Hapus Data');
    $view->assertSee('<th>Status</th>', false);
    $view->assertSee('<td>Aktif</td>', false);
    $view->assertSee('<td colspan="2"><table>', false);
    $view->assertSee('<th>Aksi</th>', false);
    $view->assertSee('<td>Detail</td>', false);
});

test('data table preserves columns and empty state spans when there is no action header', function () {
    $this->actingAs(User::factory()->make(['user_type' => 'admin']));

    $view = $this->blade(
        '<x-data-table><thead><tr><th>Nama</th><th>Status</th></tr></thead>
            <tbody><x-empty-state colspan="2" text="Belum ada data" /></tbody>
        </x-data-table>'
    );

    $view->assertSee('<th>Nama</th>', false);
    $view->assertSee('<th>Status</th>', false);
    $view->assertSee('colspan="2"', false);
    $view->assertDontSee('colspan="1"', false);
});

test('data table preserves actions for a super admin', function () {
    $this->actingAs(User::factory()->make(['user_type' => 'super_admin']));

    $view = $this->blade(
        '<x-data-table><thead><tr><th>Nama</th><th>Aksi</th></tr></thead>
            <tbody><tr><td>Data</td><td><button>Ubah Data</button></td></tr><x-empty-state colspan="2" /></tbody>
        </x-data-table>'
    );

    $view->assertSee('<th>Aksi</th>', false);
    $view->assertSee('<td><button>Ubah Data</button></td>', false);
    $view->assertSee('colspan="2"', false);
    $view->assertDontSee('data-table-hide-actions', false);
});

test('data table preserves static actions when rendered without an authenticated user', function () {
    $view = $this->blade(
        '<x-data-table><thead><tr><th>Nama</th><th>Aksi</th></tr></thead>
            <tbody><tr><td>Data</td><td><a href="/detail">Detail Data</a></td></tr></tbody>
        </x-data-table>'
    );

    $view->assertSee('<th>Aksi</th>', false);
    $view->assertSee('<td><a href="/detail">Detail Data</a></td>', false);
    $view->assertDontSee('data-table-hide-actions', false);
});

test('shared data tables enable action column hiding with view only access', function (string $routeName, int $columnCount, int $tableCount) {
    $school = School::factory()->smk()->create();
    $user = User::factory()->create(['school_id' => $school->id, 'user_type' => 'admin']);
    $submenu = SubMenu::factory()->create([
        'route_name' => $routeName, 'dev_progress' => 100, 'dev_stage' => 'Selesai',
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
    ]);

    $response = $this->actingAs($user)->get(route($routeName.'.index'));

    $response->assertOk();
    $response->assertSee('>Aksi</th>', false);
    $response->assertSee('colspan="'.$columnCount.'"', false);
    $response->assertSee('data-table-hide-actions', false);
    expect(substr_count($response->getContent(), '<script data-table-hide-actions>'))->toBe($tableCount);
})->with([
    'mapel' => ['master.data-mapel', 9, 1],
    'jurusan' => ['master.data-jurusan', 7, 1],
    'rombel' => ['rombel.kelas', 7, 1],
    'penugasan mengajar' => ['rombel.penugasan-mengajar', 8, 1],
    'tahun ajaran and semester' => ['konfigurasi-sekolah.tahun-ajaran', 5, 2],
    'qr registration' => ['konfigurasi-sekolah.regis-qr', 6, 1],
]);

test('shared data table retains subject columns while crud buttons enforce permissions', function () {
    $school = School::factory()->smk()->create();
    $user = User::factory()->create(['school_id' => $school->id, 'user_type' => 'admin']);
    $mapel = Mapel::factory()->create(['school_id' => $school->id, 'nama' => 'Bahasa Indonesia']);
    $submenu = SubMenu::factory()->create([
        'route_name' => 'master.data-mapel', 'dev_progress' => 100, 'dev_stage' => 'Selesai',
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => true, 'can_create' => true, 'can_edit' => false, 'can_delete' => false,
    ]);

    $response = $this->actingAs($user)->get(route('master.data-mapel.index'));

    $response->assertOk();
    $response->assertSee($mapel->nama);
    $response->assertSee('id="btnOpenCreateMapel"', false);
    $response->assertSee('>Aksi</th>', false);
    $response->assertSee('class="col-w-actions"', false);
    $response->assertDontSee('aria-label="Ubah Data Mapel', false);
    $response->assertDontSee('aria-label="Hapus Data Mapel', false);
    $response->assertDontSee('data-table-hide-actions', false);
});

test('data table keeps the action column for each permission beyond viewing', function (string $permission) {
    $school = School::factory()->smk()->create();
    $user = User::factory()->create(['school_id' => $school->id, 'user_type' => 'admin']);
    $submenu = SubMenu::factory()->create([
        'route_name' => 'master.data-mapel', 'dev_progress' => 100, 'dev_stage' => 'Selesai',
    ]);
    UserMenuPermission::create([
        'user_id' => $user->id, 'menu_id' => $submenu->menu_id, 'sub_menu_id' => $submenu->id,
        'can_view' => true, 'can_create' => false, 'can_edit' => false, 'can_delete' => false,
        $permission => true,
    ]);

    $response = $this->actingAs($user)->get(route('master.data-mapel.index'));

    $response->assertOk();
    $response->assertSee('>Aksi</th>', false);
    $response->assertDontSee('data-table-hide-actions', false);
})->with(['create' => 'can_create', 'edit' => 'can_edit', 'delete' => 'can_delete']);

test('import modals identify only the form that failed validation and preserve their own origin values', function (string $origin, ?string $errorField, array $expectedIds) {
    $errors = new ViewErrorBag;
    if ($errorField !== null) {
        $errors->put('default', new MessageBag([$errorField => 'Data tidak valid.']));
    }
    view()->share('errors', $errors);
    $this->withSession(['_old_input' => ['_modal_id' => $origin]]);
    request()->setLaravelSession(session()->driver());

    $view = $this->blade(
        '<x-modal name="import" id="modalImportFirst" action="/import/first" />
         <x-modal name="import" id="modalImportSecond" action="/import/second" />'
    );

    $view->assertSee('name="_modal_id" value="modalImportFirst"', false);
    $view->assertSee('name="_modal_id" value="modalImportSecond"', false);
    preg_match_all('/<div\b[^>]*\bid="([^"]+)"[^>]*\bdata-modal-reopen\b[^>]*>/s', (string) $view, $matches);
    expect($matches[1])->toBe($expectedIds);
})->with([
    'first import file error' => ['modalImportFirst', 'file', ['modalImportFirst']],
    'second import field error' => ['modalImportSecond', 'tahun_ajaran_id', ['modalImportSecond']],
    'unknown form' => ['anotherForm', 'file', []],
    'successful validation' => ['modalImportFirst', null, []],
]);

test('modal reopening requires a nonempty originating identifier', function (string $variant, ?string $modalId, ?string $origin, bool $shouldReopen) {
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['field' => 'Data tidak valid.']));
    view()->share('errors', $errors);
    $this->withSession(['_old_input' => $origin === null ? [] : ['_modal_id' => $origin]]);
    request()->setLaravelSession(session()->driver());

    $idAttribute = $modalId === null ? '' : 'id="'.$modalId.'"';
    $view = $this->blade('<x-modal name="'.$variant.'" '.$idAttribute.' action="/save" />');
    if ($shouldReopen) {
        $view->assertSee('data-modal-reopen', false);
    } else {
        $view->assertDontSee('data-modal-reopen', false);
    }
})->with(function (): array {
    $cases = [];
    foreach (['default', 'import', 'delete', 'confirm'] as $variant) {
        $cases[$variant.' missing identifier'] = [$variant, null, null, false];
        $cases[$variant.' empty identifier'] = [$variant, '', '', false];
        $cases[$variant.' matching identifier'] = [$variant, 'modalKnown', 'modalKnown', true];
    }

    return $cases;
});

test('modal renders delete form with csrf method override and html body and footer slots', function () {
    $view = $this->blade(
        '<x-modal id="modalDelete" title="Konfirmasi Hapus" method="DELETE">
            <p>Yakin ingin menghapus <b>provinsi</b> ini?</p>
            <x-slot:footer>
                <button type="button" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-delete">Hapus</button>
            </x-slot:footer>
        </x-modal>'
    );

    $view->assertSee('modal-backdrop', false);
    $view->assertSee('id="modalDelete"', false);
    $view->assertSee('name="_method" value="DELETE"', false);
    $view->assertSee('Yakin ingin menghapus');
    $view->assertSee('<b>provinsi</b>', false);
    $view->assertSee('btn-delete', false);
    $view->assertDontSee('&lt;button', false);
});

test('modal renders delete variant with preset danger, size sm, alert, and footer buttons', function () {
    $view = $this->blade(
        '<x-modal
            name="delete"
            id="modalDeleteTest"
            form-id="formDeleteTest"
            cancel-btn-id="btnCancelDeleteTest"
            confirm-btn-id="btnConfirmDeleteTest"
            title="Hapus Data Test"
            message-id="deleteTestMessage"
            badge-id="deleteTestBadge"
            item-title-id="deleteTestTitle"
        />'
    );

    $view->assertSee('modal-backdrop', false);
    $view->assertSee('id="modalDeleteTest"', false);
    $view->assertSee('modal-sm', false);
    $view->assertSee('text-danger', false);
    $view->assertSee('name="_method" value="DELETE"', false);
    $view->assertSee('id="formDeleteTest"', false);
    $view->assertSee('id="btnCancelDeleteTest"', false);
    $view->assertSee('id="btnConfirmDeleteTest"', false);
    $view->assertSee('id="deleteTestMessage"', false);
    $view->assertSee('id="deleteTestBadge"', false);
    $view->assertSee('id="deleteTestTitle"', false);
    $view->assertSee('Hapus Data Test');
    $view->assertSee('Tindakan ini tidak dapat dibatalkan.');
    $view->assertSee('btn-delete', false);
    $view->assertSee('Batal');
    $view->assertSee('Hapus');
});

test('modal renders confirm variant with preset info halo, size sm, and action button', function () {
    $view = $this->blade(
        '<x-modal
            name="confirm"
            id="modalConfirmTest"
            form-id="formConfirmTest"
            cancel-btn-id="btnCancelConfirmTest"
            confirm-btn-id="btnSubmitConfirmTest"
            title="Konfirmasi Tindakan"
            message-id="confirmTestMessage"
            badge-id="confirmTestBadge"
            item-title-id="confirmTestTitle"
            hint-id="confirmTestHint"
        />'
    );

    $view->assertSee('modal-backdrop', false);
    $view->assertSee('id="modalConfirmTest"', false);
    $view->assertSee('modal-sm', false);
    $view->assertSee('text-slate-900', false);
    $view->assertSee('id="formConfirmTest"', false);
    $view->assertSee('id="btnCancelConfirmTest"', false);
    $view->assertSee('id="btnSubmitConfirmTest"', false);
    $view->assertSee('id="confirmTestMessage"', false);
    $view->assertSee('id="confirmTestBadge"', false);
    $view->assertSee('id="confirmTestTitle"', false);
    $view->assertSee('id="confirmTestHint"', false);
    $view->assertSee('Konfirmasi Tindakan');
    $view->assertSee('Pastikan data dan tindakan yang Anda ambil sudah benar.');
    $view->assertSee('btn-primary', false);
    $view->assertSee('Batal');
    $view->assertSee('Lanjutkan');
});

test('modal renders confirm variant with custom PUT method', function () {
    $view = $this->blade(
        '<x-modal
            name="confirm"
            id="modalConfirmPutTest"
            method="PUT"
            title="Konfirmasi Update"
        />'
    );

    $view->assertSee('name="_method" value="PUT"', false);
    $view->assertSee('Konfirmasi Update');
    $view->assertSee('btn-primary', false);
    $view->assertSee('Lanjutkan');
});

test('modal renders confirm variant with custom PATCH method', function () {
    $view = $this->blade(
        '<x-modal
            name="confirm"
            id="modalConfirmPatchTest"
            method="PATCH"
            title="Konfirmasi Patch"
        />'
    );

    $view->assertSee('name="_method" value="PATCH"', false);
    $view->assertSee('Konfirmasi Patch');
    $view->assertSee('btn-primary', false);
    $view->assertSee('Lanjutkan');
});

test('modal renders delete variant always with DELETE method', function () {
    $view = $this->blade(
        '<x-modal
            name="delete"
            id="modalDeleteAlwaysTest"
            title="Hapus Data"
        />'
    );

    $view->assertSee('name="_method" value="DELETE"', false);
});

test('modal renders a plain dialog when no form method is given', function () {
    $view = $this->blade(
        '<x-modal id="modalInfo" title="Informasi"><p>Konten dialog biasa.</p></x-modal>'
    );

    $view->assertSee('modal-header', false);
    $view->assertSee('Informasi');
    $view->assertDontSee('<form', false);
});

test('empty state renders icon, title, and text inside a table row', function () {
    $view = $this->blade(
        '<x-empty-state colspan="6" title="Belum Ada Data" text="Silakan tambahkan data baru." />'
    );

    $view->assertSee('colspan="6"', false);
    $view->assertSee('empty-state', false);
    $view->assertSee('Belum Ada Data');
    $view->assertSee('Silakan tambahkan data baru.');
});

test('table actions renders the action container with given alignment', function () {
    $view = $this->blade(
        '<x-table-actions align="right"><button class="btn-edit">Edit</button></x-table-actions>'
    );

    $view->assertSee('table-actions table-actions-right', false);
    $view->assertSee('btn-edit', false);
});

test('pagination summary renders the shared pagination component inside a table footer', function () {
    $paginator = new LengthAwarePaginator(collect(range(1, 15)), 50, 15, 1, [
        'path' => route('system.modules.index'),
    ]);

    $view = $this->blade('<x-pagination-summary :paginator="$paginator" />', ['paginator' => $paginator]);

    $view->assertSee('table-footer', false);
    $view->assertSee('pagination-wrapper', false);
    $view->assertSee('pagination-nav', false);
    $view->assertSee('Menampilkan', false);
});

test('form-input renders label, hint, required star, and native input attributes', function () {
    $view = $this->blade(
        '<x-form-input
            name="kode"
            label="Kode Jurusan"
            placeholder="Contoh: RPL"
            value="RPL"
            hint="Kode unik pengenal jurusan."
            required
            maxlength="20"
        />'
    );

    $view->assertSee('form-group', false);
    $view->assertSee('Kode Jurusan');
    $view->assertSee('<span class="text-danger">*</span>', false);
    $view->assertSee('name="kode"', false);
    $view->assertSee('id="kode"', false);
    $view->assertSee('value="RPL"', false);
    $view->assertSee('placeholder="Contoh: RPL"', false);
    $view->assertSee('maxlength="20"', false);
    $view->assertSee('required', false);
    $view->assertSee('Kode unik pengenal jurusan.');
    $view->assertDontSee('border-danger', false);
});

test('form-input renders validation error message and error border when session has error', function () {
    $errors = new ViewErrorBag;
    $messageBag = new MessageBag(['kode' => ['Kode jurusan wajib diisi.']]);
    $errors->put('default', $messageBag);
    view()->share('errors', $errors);

    $view = $this->blade(
        '<x-form-input name="kode" label="Kode Jurusan" />'
    );

    $view->assertSee('border-danger', false);
    $view->assertSee('form-error', false);
    $view->assertSee('Kode jurusan wajib diisi.');
});

test('form-input renders hidden input cleanly without form-group wrapper', function () {
    $view = $this->blade('<x-form-input type="hidden" name="school_id" value="5" />');

    $view->assertSee('type="hidden"', false);
    $view->assertSee('name="school_id"', false);
    $view->assertSee('value="5"', false);
    $view->assertDontSee('form-group', false);
});

test('form-input places a suffix action beside the input', function () {
    $view = $this->blade('<x-form-input name="jam" value="13:30"><x-slot:suffix><button type="button" id="pickerButton">Pilih</button></x-slot:suffix></x-form-input>');

    $view->assertSee('toolbar-nav', false)->assertSee('value="13:30"', false)->assertSee('id="pickerButton"', false);
});

test('time picker renders a clock action and complete 24 hour and minute choices', function () {
    $view = $this->blade('<x-time-picker name="jam_mulai" id="create_jam_mulai" label="Jam Mulai" value="13:30" required />');

    $view->assertSee('value="13:30"', false)->assertSee('data-time-value', false)->assertSee('readonly', false)
        ->assertSee('required', false)->assertSee('aria-controls="create_jam_mulai_picker"', false)
        ->assertSee('role="dialog"', false)->assertSee('data-time-done', false)->assertSee('picker-panel', false);
    preg_match_all('/data-time-hour="([^\"]+)"/', (string) $view, $hours);
    preg_match_all('/data-time-minute="([^\"]+)"/', (string) $view, $minutes);
    expect($hours[1])->toHaveCount(24)->toContain('00', '13', '23')->not->toContain('24');
    expect($minutes[1])->toHaveCount(60)->toContain('00', '30', '59')->not->toContain('60');
});

test('time picker restores the submitted value and validation message', function () {
    $this->withSession(['_old_input' => ['jam_mulai' => '23:59']]);
    request()->setLaravelSession(session()->driver());
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['jam_mulai' => ['Jam mulai tidak valid.']]));
    view()->share('errors', $errors);

    $view = $this->blade('<x-time-picker name="jam_mulai" label="Jam Mulai" value="13:30" />');

    $view->assertSee('value="23:59"', false)->assertSee('Jam mulai tidak valid.')->assertSee('border-danger', false);
});

test('form-select renders options, placeholder, label, and required indicator', function () {
    $view = $this->blade(
        '<x-form-select name="jenjang" label="Jenjang Pendidikan" placeholder="Pilih Jenjang" required>
            <option value="SMK">SMK</option>
            <option value="SMA">SMA</option>
        </x-form-select>'
    );

    $view->assertSee('form-select', false);
    $view->assertSee('Jenjang Pendidikan');
    $view->assertSee('<span class="text-danger">*</span>', false);
    $view->assertSee('name="jenjang"', false);
    $view->assertSee('Pilih Jenjang');
    $view->assertSee('<option value="SMK">SMK</option>', false);
    $view->assertSee('<option value="SMA">SMA</option>', false);
});

test('form-select renders options from options array prop and marks selected', function () {
    $options = ['smk' => 'SMK Negeri 1', 'sma' => 'SMA Negeri 2'];

    $view = $this->blade(
        '<x-form-select name="unit" :options="$options" selected="sma" />',
        ['options' => $options]
    );

    $view->assertSee('value="smk"', false);
    $view->assertSee('SMK Negeri 1');
    $view->assertSee('value="sma"', false);
    $view->assertSee('selected', false);
    $view->assertSee('SMA Negeri 2');
});

test('form-select renders options from nested array with label key', function () {
    $options = [
        'kbm' => ['label' => 'KBM Efektif', 'color' => 'blue'],
        'ujian' => ['label' => 'Ujian Akhir', 'color' => 'red'],
    ];

    $view = $this->blade(
        '<x-form-select name="kategori" :options="$options" selected="kbm" placeholder="Semua Kategori" />',
        ['options' => $options]
    );

    $view->assertSee('Semua Kategori');
    $view->assertSee('value="kbm"', false);
    $view->assertSee('selected', false);
    $view->assertSee('KBM Efektif');
    $view->assertSee('value="ujian"', false);
    $view->assertSee('Ujian Akhir');
});

test('form-select renders option attributes from optionAttributes callable', function () {
    $options = [
        ['id' => 1, 'name' => 'Modul 1'],
        ['id' => 2, 'name' => 'Modul 2'],
    ];

    $view = $this->blade(
        '<x-form-select name="module_id" :options="$options" :option-attributes="fn($item) => [\'data-next-order\' => $item[\'id\'] * 5]" />',
        ['options' => $options]
    );

    $view->assertSee('data-next-order="5"', false);
    $view->assertSee('data-next-order="10"', false);
});

test('form-textarea renders multiline text, rows, and hint', function () {
    $view = $this->blade(
        '<x-form-textarea
            name="deskripsi"
            label="Deskripsi Jurusan"
            rows="5"
            value="Catatan kurikulum"
            hint="Maksimal 1000 karakter."
        />'
    );

    $view->assertSee('form-textarea', false);
    $view->assertSee('rows="5"', false);
    $view->assertSee('Deskripsi Jurusan');
    $view->assertSee('Catatan kurikulum');
    $view->assertSee('Maksimal 1000 karakter.');
});

test('form-checkbox renders check input with label and checked state', function () {
    $view = $this->blade(
        '<x-form-checkbox
            name="is_active"
            label="Status Jurusan Aktif"
            value="1"
            :checked="true"
        />'
    );

    $view->assertSee('form-check', false);
    $view->assertSee('form-check-input', false);
    $view->assertSee('form-check-label', false);
    $view->assertSee('Status Jurusan Aktif');
    $view->assertSee('name="is_active"', false);
    $view->assertSee('value="1"', false);
    $view->assertSee('checked', false);
});

test('tab-pills renders wrapper with tablist role and accessible label', function () {
    $view = $this->blade(
        '<x-tab-pills label="Pilihan Tampilan">
            <x-tab-pill id="btnTab1" :active="true" icon="calendar">Kalender</x-tab-pill>
            <x-tab-pill id="btnTab2" :active="false" icon="list-bullet">Tabel Agenda</x-tab-pill>
        </x-tab-pills>'
    );

    $view->assertSee('class="tab-pills"', false);
    $view->assertSee('role="tablist"', false);
    $view->assertSee('aria-label="Pilihan Tampilan"', false);
    $view->assertSee('<button type="button"', false);
    $view->assertSee('id="btnTab1"', false);
    $view->assertSee('class="tab-pill active"', false);
    $view->assertSee('aria-selected="true"', false);
    $view->assertSee('Kalender');
    $view->assertSee('id="btnTab2"', false);
    $view->assertSee('class="tab-pill"', false);
    $view->assertSee('aria-selected="false"', false);
    $view->assertSee('Tabel Agenda');
});

test('tab-pill renders anchor tag when href is provided and supports badge', function () {
    $view = $this->blade(
        '<x-tab-pill href="/pengguna" :active="true" badge="12" badge-class="badge-blue">
            Daftar Pengguna
        </x-tab-pill>'
    );

    $view->assertSee('<a href="/pengguna"', false);
    $view->assertSee('class="tab-pill active"', false);
    $view->assertSee('role="tab"', false);
    $view->assertSee('aria-selected="true"', false);
    $view->assertSee('aria-current="page"', false);
    $view->assertSee('Daftar Pengguna');
    $view->assertSee('class="badge badge-blue"', false);
    $view->assertSee('12');
});

test('image-upload renders dropzone, hidden base64 input, file input, and placeholder', function () {
    $view = $this->blade(
        '<x-image-upload
            name="logo"
            id="create_logo"
            label="Logo Sekolah"
            placeholder="Klik untuk unggah logo"
            hint="Format PNG atau JPG."
        />'
    );

    $view->assertSee('image-upload-component', false);
    $view->assertSee('Logo Sekolah');
    $view->assertSee('name="logo"', false);
    $view->assertSee('id="create_logo_base64"', false);
    $view->assertSee('id="create_logo_file"', false);
    $view->assertSee('dropzone-upload', false);
    $view->assertSee('Klik untuk unggah logo');
    $view->assertSee('Format PNG atau JPG.');
});

test('image-upload renders remove input and visible preview when value is present', function () {
    $view = $this->blade(
        '<x-image-upload
            name="logo"
            id="edit_logo"
            value="https://example.com/logo.png"
            remove-name="remove_logo"
            remove-id="edit_remove_logo"
        />'
    );

    $view->assertSee('name="remove_logo"', false);
    $view->assertSee('id="edit_remove_logo"', false);
    $view->assertSee('src="https://example.com/logo.png"', false);
    $view->assertSee('id="edit_logo_preview"', false);
    $view->assertDontSee('id="edit_logo_preview" class="dropzone-upload-preview hidden"', false);
});

test('status-banner renders default info styling, icon, title, message, and badge', function () {
    $view = $this->blade(
        '<x-status-banner
            title="Unit Sekolah Belum Dikonfigurasi:"
            message="Akun Anda belum terhubung dengan unit sekolah manapun."
            badge="Perlu Konfigurasi"
        />'
    );

    $view->assertSee('alert-info', false);
    $view->assertSee('Unit Sekolah Belum Dikonfigurasi:');
    $view->assertSee('Akun Anda belum terhubung dengan unit sekolah manapun.');
    $view->assertSee('badge badge-warning', false);
    $view->assertSee('Perlu Konfigurasi');
});

test('status-banner renders custom slot, badge-color, and action slot', function () {
    $view = $this->blade(
        '<x-status-banner
            type="warning"
            title="Peringatan:"
            badge="Perhatian"
            badge-color="amber"
        >
            <span>Isi peringatan khusus slot</span>
            <x-slot:actions>
                <a href="/konfigurasi" class="btn-secondary btn-sm">Atur Sekarang</a>
            </x-slot:actions>
        </x-status-banner>'
    );

    $view->assertSee('alert-warning', false);
    $view->assertSee('Peringatan:');
    $view->assertSee('<span>Isi peringatan khusus slot</span>', false);
    $view->assertSee('badge badge-amber', false);
    $view->assertSee('Perhatian');
    $view->assertSee('alert-actions', false);
    $view->assertSee('Atur Sekarang');
});

test('status-banner renders built-in link action with action-href and icon', function () {
    $view = $this->blade(
        '<x-status-banner
            title="Tahun Ajaran Belum Dikonfigurasi:"
            badge="Perlu Konfigurasi"
            action-title="Konfigurasi Sekarang"
            action-href="/konfigurasi-sekolah/tahun-ajaran"
            action-icon="settings"
        >
            Deskripsi teks banner.
        </x-status-banner>'
    );

    $view->assertSee('alert-actions', false);
    $view->assertSee('badge badge-warning', false);
    $view->assertSee('href="/konfigurasi-sekolah/tahun-ajaran"', false);
    $view->assertSee('btn-secondary btn-sm', false);
    $view->assertSee('Konfigurasi Sekarang');
});

test('status-banner renders built-in button action when action-type is button', function () {
    $view = $this->blade(
        '<x-status-banner
            title="Diagnostik Sistem"
            badge="Siap"
            action-title="Jalankan Diagnostik"
            action-type="button"
            action-id="btnRunDiagnostic"
            action-icon="play"
            message="Klik tombol untuk mulai."
        />'
    );

    $view->assertSee('alert-actions', false);
    $view->assertSee('<button type="button"', false);
    $view->assertSee('id="btnRunDiagnostic"', false);
    $view->assertSee('btn-primary', false);
    $view->assertSee('Jalankan Diagnostik');
});

test('avatar component renders initials from name when no image is provided', function () {
    $view = $this->blade(
        '<x-avatar name="Nurul Fajrin" />'
    );

    $view->assertSee('user-avatar-circle');
    $view->assertSee('NU');
    $view->assertDontSee('<img', false);
});

test('avatar component renders image when src is provided', function () {
    $view = $this->blade(
        '<x-avatar src="photos/avatar/avatar_sample.jpg" name="Ahmad Dani" size="sm" />'
    );

    $view->assertSee('user-avatar-circle avatar-sm has-image', false);
    $view->assertSee('/storage/photos/avatar/avatar_sample.jpg', false);
    $view->assertSee('alt="Ahmad Dani"', false);
    $view->assertDontSee('<span>AH</span>', false);
});

test('avatar component accepts custom classes and attributes', function () {
    $view = $this->blade(
        '<x-avatar name="Budi" size="lg" class="mx-auto mb-3" id="profileAvatar" />'
    );

    $view->assertSee('user-avatar-circle avatar-lg mx-auto mb-3', false);
    $view->assertSee('id="profileAvatar"', false);
    $view->assertSee('BU');
});
