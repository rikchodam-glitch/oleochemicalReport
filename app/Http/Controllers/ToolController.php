<?php

namespace App\Http\Controllers;

use App\Exports\ToolsExport;
use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolKelengkapan;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\ToolType;
use App\Services\PencarianToolService;
use App\Services\ToolLendingService;
use App\Services\ToolPhotoService;
use App\Support\DepartemenNonTeknisi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Management Tools untuk administrator.
 *
 * Berisi dashboard card kompak per Lokasi > Rak > Kelompok, master
 * Kelompok/Lokasi/Rak, pengajuan pengembalian, dan data pendukung form
 * Pinjamkan.
 */
class ToolController extends Controller
{
    public function __construct(
        private PencarianToolService $pencarian,
        private ToolLendingService $peminjaman,
        private ToolPhotoService $fotoAlat
    ) {
    }

    /**
     * Dashboard alat: card kompak dikelompokkan per lokasi dan rak.
     */
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('search', $request->query('q', '')));
        $filter    = $this->filterDariRequest($request);
        $pengguna  = auth()->user();
        $bolehTulis = (bool) $pengguna?->bolehMenulisTools();
        $modeTeknisi = (bool) $pengguna?->hanyaBacaTools();

        // Tampilkan semua unit pada satu halaman supaya satu rak tidak
        // terpecah ke halaman berikutnya.
        $semua  = $this->queryAlat($request)->get();
        $daftar = new LengthAwarePaginator(
            $semua,
            $semua->count(),
            max($semua->count(), 1),
            1,
            ['path' => route('tools.index'), 'query' => $request->query()]
        );
        $grup   = $this->grupDariKoleksi($semua);

        return view('tools.index', [
            'grup'             => $grup,
            'daftar'           => $daftar,
            'kataKunci'        => $kataKunci,
            'filter'           => $filter,
            'daftarLokasi'     => ToolLocation::query()->orderBy('name')->get(['id', 'name']),
            'daftarRak'        => ToolRack::query()->with('location')->orderBy('name')->get(),
            'daftarKelompok'   => ToolGroup::query()->withCount('tools')->orderBy('name')->get(),
            // Data modal Pinjamkan hanya diperlukan akun yang boleh menulis.
            'jumlahCheckout'   => $bolehTulis ? app(\App\Services\ToolCheckoutService::class)->jumlah() : 0,
            'daftarTeknisi'    => $bolehTulis ? $this->teknisiPerBagian() : [],
            'daftarDepartemen' => $bolehTulis ? DepartemenNonTeknisi::DAFTAR : [],
            'bolehTulis'       => $bolehTulis,
            'modeTeknisi'      => $modeTeknisi,
            'opsiKolom'        => ToolsExport::OPSIONAL,
        ]);
    }

    /**
     * Export Excel A4 daftar alat sesuai filter aktif dan pengaturan popup.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'group_by' => ['nullable', Rule::in(['kelompok', 'lokasi'])],
            'kolom'    => ['nullable', 'array'],
            'kolom.*'  => ['nullable', Rule::in(array_keys(ToolsExport::OPSIONAL))],
        ]);

        $groupBy = ($data['group_by'] ?? 'kelompok') === 'lokasi' ? 'lokasi' : 'kelompok';
        $kolom   = array_values(array_unique($data['kolom'] ?? []));
        $daftar  = $this->queryAlat($request)->with(['kelengkapans', 'keterangans'])->get();

        return app(ToolsExport::class)->export(
            $daftar,
            $groupBy,
            $kolom,
            $this->ringkasanFilterExport($request)
        );
    }

    /**
     * Query daftar alat dengan pencarian dan filter dashboard yang sama.
     *
     * @return Builder<Tool>
     */
    private function queryAlat(Request $request): Builder
    {
        $kataKunci = trim((string) $request->query('search', $request->query('q', '')));
        $filter    = $this->filterDariRequest($request);

        $query = Tool::query()->with([
            'group',
            'rack.location',
            'pinjamanAktif.technician',
            'pinjamanAktif.borrowerDepartment',
            'pinjamanTerakhir.technician',
            'pinjamanTerakhir.borrowerDepartment',
        ]);

        $this->pencarian->terapkan($query, $kataKunci);
        $this->terapkanFilter($query, $filter);

        if ($kataKunci !== '') {
            $this->pencarian->terapkanUrutan($query, $kataKunci);
        } else {
            $query->orderBy('name')->orderBy('code');
        }

        return $query;
    }

    /**
     * Ringkasan filter untuk baris keterangan berkas export.
     */
    private function ringkasanFilterExport(Request $request): string
    {
        $bagian = [];
        $cari   = trim((string) $request->query('search', $request->query('q', '')));
        $filter = $this->filterDariRequest($request);

        if ($cari !== '') {
            $bagian[] = 'Cari: ' . $cari;
        }

        if ($filter['lokasi'] !== null) {
            $bagian[] = 'Lemari/Lokasi: ' . (ToolLocation::query()->find($filter['lokasi'])?->name ?? $filter['lokasi']);
        }

        if ($filter['rak'] !== null) {
            $bagian[] = 'Rak: ' . (ToolRack::query()->find($filter['rak'])?->name ?? $filter['rak']);
        }

        if ($filter['grup'] !== null) {
            $bagian[] = 'Kelompok: ' . (ToolGroup::query()->find($filter['grup'])?->name ?? $filter['grup']);
        }

        if ($filter['status'] !== null) {
            $bagian[] = 'Status: ' . (Tool::STATUS[$filter['status']] ?? $filter['status']);
        }

        return $bagian === [] ? 'Semua alat' : implode(', ', $bagian);
    }

    /**
     * Halaman Setting: kelompok, lokasi, dan rak dalam satu halaman.
     */
    public function lokasiRak(): View
    {
        return $this->katalog();
    }

    /**
     * Halaman Setting: kelompok, lokasi, dan rak dalam satu halaman.
     */
    public function katalog(): View
    {
        return view('tools.katalog', [
            'daftarKelompok' => ToolGroup::query()->with(['tools.rack.location'])->withCount('tools')->orderBy('name')->get(),
            'daftarLokasi'   => ToolLocation::query()
                ->withCount('racks')
                ->with(['racks' => fn ($query) => $query
                    ->withCount('tools')
                    ->with(['tools.group', 'tools.rack.location'])])
                ->orderBy('name')
                ->get(),
            'totalAlat'      => Tool::query()->count(),
            'bolehTulis'     => (bool) auth()->user()?->bolehMenulisTools(),
        ]);
    }

    /**
     * Detail satu kelompok beserta daftar alatnya.
     */
    public function detailKelompok(ToolGroup $toolGroup): View
    {
        $toolGroup->load(['tools.rack.location']);

        return view('tools.group-detail', [
            'kelompok'   => $toolGroup,
            'bolehTulis' => (bool) auth()->user()?->bolehMenulisTools(),
        ]);
    }

    /**
     * Halaman Barang Kembali: pengajuan yang belum diterima keeper.
     */
    public function returns(Request $request): View
    {
        $kataKunci = trim((string) $request->query('search', ''));
        $filter    = $this->filterDariRequest($request);

        $query = ToolLoan::query()
            ->menungguKembali()
            ->with([
                'tool.group',
                'tool.rack.location',
                'technician',
                'borrowerDepartment',
                'returnRequesterTechnician',
            ]);

        if ($kataKunci !== '') {
            $query->where(function ($sub) use ($kataKunci): void {
                $pola = '%' . $kataKunci . '%';
                $sub->where('tool_name', 'like', $pola)
                    ->orWhere('tool_code', 'like', $pola)
                    ->orWhere('borrower_name', 'like', $pola)
                    ->orWhereHas('technician', fn ($t) => $t->where('name', 'like', $pola)->orWhere('nik', 'like', $pola));
            });
        }

        if ($filter['lokasi'] !== null) {
            $query->whereHas('tool.rack', fn ($rak) => $rak->where('tool_location_id', $filter['lokasi']));
        }

        if ($filter['rak'] !== null) {
            $query->whereHas('tool', fn ($alat) => $alat->where('tool_rack_id', $filter['rak']));
        }

        if ($filter['jenis'] !== null) {
            $query->whereHas('tool.group', fn ($grup) => $grup->where('tool_type_id', $filter['jenis']));
        }

        if ($filter['grup'] !== null) {
            $query->whereHas('tool', fn ($alat) => $alat->where('tool_group_id', $filter['grup']));
        }

        $daftar = $query->orderByDesc('return_requested_at')->paginate(36)->withQueryString();

        return view('tools.returns', [
            'daftar'        => $daftar,
            'grup'          => $this->grupKembaliDariKoleksi($daftar->getCollection()),
            'kataKunci'     => $kataKunci,
            'filter'        => $filter,
            'bolehTulis'    => (bool) auth()->user()?->bolehMenulisTools(),
            'tampilTabs'    => true,
            'daftarLokasi'   => ToolLocation::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Terima pengembalian dari halaman admin.
     */
    public function terimaKembali(Request $request, ToolLoan $toolLoan): RedirectResponse
    {
        $this->peminjaman->terimaKembali($toolLoan, ToolLoan::HANDLED_ADMIN, null, $request->user());

        return back()->with('success', 'Alat ' . $toolLoan->tool_name . ' (' . $toolLoan->tool_code . ') diterima kembali.');
    }

    /**
     * Simpan lokasi baru.
     */
    public function simpanLokasi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150', 'unique:tool_locations,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        ToolLocation::create([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active'   => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Lemari berhasil ditambahkan.');
    }

    /**
     * Ubah lokasi.
     */
    public function ubahLokasi(Request $request, ToolLocation $toolLocation): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150', Rule::unique('tool_locations', 'name')->ignore($toolLocation->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $toolLocation->update([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? $toolLocation->description,
            'is_active'   => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : $toolLocation->is_active,
        ]);

        return back()->with('success', 'Lemari berhasil diperbarui.');
    }

    /**
     * Hapus lokasi bila belum punya rak.
     */
    public function hapusLokasi(ToolLocation $toolLocation): RedirectResponse
    {
        if ($toolLocation->racks()->exists()) {
            return back()->withErrors(['lokasi' => 'Lemari masih punya rak. Pindahkan atau hapus raknya lebih dulu.']);
        }

        $toolLocation->delete();

        return back()->with('success', 'Lemari berhasil dihapus.');
    }

    /**
     * Simpan rak baru pada satu lokasi.
     */
    public function simpanRak(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tool_location_id' => ['required', 'exists:tool_locations,id'],
            'name'             => ['required', 'string', 'max:150'],
            'description'      => ['nullable', 'string', 'max:2000'],
        ]);

        $sudahAda = ToolRack::query()
            ->where('tool_location_id', $data['tool_location_id'])
            ->where('name', trim($data['name']))
            ->exists();

        if ($sudahAda) {
            return back()->withErrors(['name' => 'Nama rak sudah dipakai di lemari ini.']);
        }

        ToolRack::create([
            'tool_location_id' => $data['tool_location_id'],
            'name'             => trim($data['name']),
            'description'      => $data['description'] ?? null,
        ]);

        return redirect()
            ->route('tools.locations.index', ['lokasi' => $data['tool_location_id']])
            ->with('success', 'Rak berhasil ditambahkan.');
    }

    /**
     * Ubah rak.
     */
    public function ubahRak(Request $request, ToolRack $toolRack): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $sudahAda = ToolRack::query()
            ->where('tool_location_id', $toolRack->tool_location_id)
            ->where('name', trim($data['name']))
            ->whereKeyNot($toolRack->id)
            ->exists();

        if ($sudahAda) {
            return back()->withErrors(['name' => 'Nama rak sudah dipakai di lemari ini.']);
        }

        $toolRack->update([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? $toolRack->description,
        ]);

        return back()->with('success', 'Rak berhasil diperbarui.');
    }

    /**
     * Hapus rak bila belum berisi alat.
     */
    public function hapusRak(ToolRack $toolRack): RedirectResponse
    {
        if ($toolRack->tools()->exists()) {
            return back()->withErrors(['rak' => 'Rak masih berisi alat. Pindahkan atau hapus alatnya lebih dulu.']);
        }

        $lokasiId = $toolRack->tool_location_id;
        $toolRack->delete();

        return redirect()
            ->route('tools.locations.index', ['lokasi' => $lokasiId])
            ->with('success', 'Rak berhasil dihapus.');
    }

    /**
     * Simpan jenis alat baru.
     */
    public function simpanJenis(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', 'unique:tool_types,name'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        ToolType::create([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active'   => (bool) ($data['is_active'] ?? true),
        ]);

        return back()->with('success', 'Jenis alat berhasil ditambahkan.');
    }

    /**
     * Ubah jenis alat.
     */
    public function ubahJenis(Request $request, ToolType $toolType): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('tool_types', 'name')->ignore($toolType->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $toolType->update([
            'name'        => trim($data['name']),
            'description' => $data['description'] ?? null,
            'is_active'   => (bool) ($data['is_active'] ?? false),
        ]);

        return back()->with('success', 'Jenis alat berhasil diperbarui.');
    }

    /**
     * Hapus jenis bila belum dipakai kelompok.
     */
    public function hapusJenis(ToolType $toolType): RedirectResponse
    {
        if ($toolType->groups()->exists()) {
            return back()->withErrors(['jenis' => 'Jenis masih dipakai kelompok. Pindahkan kelompoknya lebih dulu.']);
        }

        $toolType->delete();

        return back()->with('success', 'Jenis alat berhasil dihapus.');
    }

    /**
     * Simpan kelompok alat baru.
     */
    public function simpanKelompok(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tool_type_id' => ['nullable', 'exists:tool_types,id'],
            'name'         => ['required', 'string', 'max:150', 'unique:tool_groups,name'],
            'description'  => ['nullable', 'string', 'max:2000'],
        ]);

        ToolGroup::create([
            'tool_type_id' => $data['tool_type_id'] ?? null,
            'name'         => trim($data['name']),
            'description'  => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Kelompok alat berhasil ditambahkan.');
    }

    /**
     * Ubah kelompok alat. Nama unit TIDAK diubah karena setiap unit punya nama
     * sendiri.
     */
    public function ubahKelompok(Request $request, ToolGroup $toolGroup): RedirectResponse
    {
        $data = $request->validate([
            'tool_type_id' => ['nullable', 'exists:tool_types,id'],
            'name'         => ['required', 'string', 'max:150', Rule::unique('tool_groups', 'name')->ignore($toolGroup->id)],
            'description'  => ['nullable', 'string', 'max:2000'],
        ]);

        $toolGroup->update([
            'tool_type_id' => $data['tool_type_id'] ?? $toolGroup->tool_type_id,
            'name'         => trim($data['name']),
            'description'  => $data['description'] ?? $toolGroup->description,
        ]);

        return back()->with('success', 'Kelompok alat berhasil diperbarui.');
    }

    /**
     * Hapus kelompok bila belum berisi unit.
     */
    public function hapusKelompok(ToolGroup $toolGroup): RedirectResponse
    {
        if ($toolGroup->tools()->exists()) {
            return back()->withErrors(['kelompok' => 'Kelompok masih berisi unit alat. Pindahkan atau hapus unitnya lebih dulu.']);
        }

        $toolGroup->delete();

        return back()->with('success', 'Kelompok alat berhasil dihapus.');
    }

    /**
     * Simpan unit alat baru beserta fotonya.
     */
    public function simpanTool(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tool_rack_id'  => ['required', 'exists:tool_racks,id'],
            'tool_group_id' => ['required', 'exists:tool_groups,id'],
            'name'          => ['required', 'string', 'max:150'],
            'code'          => ['required', 'string', 'max:50', 'unique:tools,code'],
            'status'        => ['nullable', Rule::in([Tool::STATUS_TERSEDIA, Tool::STATUS_TIDAK_LENGKAP, Tool::STATUS_RUSAK])],
            'note'          => ['nullable', 'string', 'max:2000'],
            'kelengkapan'   => ['nullable', 'array'],
            'kelengkapan_kondisi' => ['nullable', 'array'],
            'kelengkapan_kondisi.*' => ['nullable', Rule::in(array_keys(ToolKelengkapan::KONDISI))],
            'kelengkapan_keterangan' => ['nullable', 'array'],
            'kelengkapan_keterangan.*' => ['nullable', 'string', 'max:500'],
            'photo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $foto = $request->file('photo');
        $path = null;

        if ($foto instanceof UploadedFile) {
            $path = $this->fotoAlat->simpanUpload($foto)
                ?? $foto->store('tools/photos', 'public');
        }

        $status = $data['status'] ?? Tool::STATUS_TERSEDIA;
        $daftarKelengkapan = $this->normalisasiKelengkapan($request);

        $alat = DB::transaction(function () use ($data, $path, $status, $daftarKelengkapan): Tool {
            $alat = Tool::create([
                'tool_rack_id'  => $data['tool_rack_id'],
                'tool_group_id' => $data['tool_group_id'],
                'name'          => trim($data['name']),
                'code'          => strtoupper(trim($data['code'])),
                'photo_path'    => $path,
                'status'        => $status,
                'kondisi'       => $status === Tool::STATUS_TIDAK_LENGKAP
                    ? Tool::KONDISI_TIDAK_LENGKAP
                    : Tool::KONDISI_LENGKAP,
                'note'          => $data['note'] ?? null,
            ]);

            $this->simpanKelengkapan($alat, $daftarKelengkapan);

            return $alat;
        });

        // Tombol "Tambah" menyimpan alat lalu membuka kembali form dengan rak,
        // kelompok, nama, dan status yang sama agar input beberapa unit
        // berikutnya tidak perlu mengulang data.
        if ($request->input('aksi') === 'tambah') {
            return redirect()
                ->to($this->tujuanKembali($request))
                ->withInput($request->only([
                    'tool_rack_id',
                    'tool_group_id',
                    'name',
                    'status',
                ]))
                ->with('buka_modal_alat', true)
                ->with('success', 'Alat berhasil ditambahkan. Form tetap terbuka untuk menambah alat berikutnya.');
        }

        return back()->with('success', 'Alat berhasil ditambahkan.');
    }

    /**
     * Ubah unit alat, termasuk ganti/hapus foto dan kelompok.
     */
    public function ubahTool(Request $request, Tool $tool): RedirectResponse
    {
        $data = $request->validate([
            'tool_rack_id'  => ['required', 'exists:tool_racks,id'],
            'tool_group_id' => ['required', 'exists:tool_groups,id'],
            'name'          => ['required', 'string', 'max:150'],
            'code'          => ['required', 'string', 'max:50', Rule::unique('tools', 'code')->ignore($tool->id)],
            'status'        => ['nullable', Rule::in([Tool::STATUS_TERSEDIA, Tool::STATUS_TIDAK_LENGKAP, Tool::STATUS_RUSAK])],
            'note'          => ['nullable', 'string', 'max:2000'],
            'kelengkapan'   => ['nullable', 'array'],
            'kelengkapan_kondisi' => ['nullable', 'array'],
            'kelengkapan_kondisi.*' => ['nullable', Rule::in(array_keys(ToolKelengkapan::KONDISI))],
            'kelengkapan_keterangan' => ['nullable', 'array'],
            'kelengkapan_keterangan.*' => ['nullable', 'string', 'max:500'],
            'photo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'hapus_foto'    => ['nullable', 'boolean'],
        ]);

        $sedangDipinjam = $tool->loans()->whereNull('returned_at')->exists();
        $statusBaru     = $data['status'] ?? Tool::STATUS_TERSEDIA;

        if ($sedangDipinjam && $statusBaru === Tool::STATUS_RUSAK) {
            return back()->withErrors(['status' => 'Alat sedang dipinjam; tandai rusak setelah dikembalikan.']);
        }

        $path = $tool->photo_path;

        if ($request->boolean('hapus_foto') && $path !== null) {
            Storage::disk('public')->delete($path);
            $path = null;
        }

        $foto = $request->file('photo');

        if ($foto instanceof UploadedFile) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            $path = $this->fotoAlat->simpanUpload($foto)
                ?? $foto->store('tools/photos', 'public');
        }

        $daftarKelengkapan = $this->normalisasiKelengkapan($request);

        DB::transaction(function () use ($tool, $data, $path, $statusBaru, $sedangDipinjam, $daftarKelengkapan): void {
            $tool->update([
                'tool_rack_id'  => $data['tool_rack_id'],
                'tool_group_id' => $data['tool_group_id'],
                'name'          => trim($data['name']),
                'code'          => strtoupper(trim($data['code'])),
                'photo_path'    => $path,
                'status'        => $sedangDipinjam ? Tool::STATUS_DIPAKAI : $statusBaru,
                'kondisi'       => $sedangDipinjam
                    ? $tool->kondisi
                    : ($statusBaru === Tool::STATUS_TIDAK_LENGKAP
                        ? Tool::KONDISI_TIDAK_LENGKAP
                        : Tool::KONDISI_LENGKAP),
                'note'          => $data['note'] ?? null,
            ]);

            $this->simpanKelengkapan($tool, $daftarKelengkapan);
        });

        return redirect()
            ->to($this->tujuanKembali($request))
            ->with('success', 'Alat berhasil diperbarui.');
    }

    /**
     * Normalisasi isian kelengkapan dari form Tambah/Edit Alat.
     *
     * Mendukung dua bentuk isian:
     * 1. Form saat ini: `kelengkapan[]`, `kelengkapan_kondisi[]`,
     *    `kelengkapan_keterangan[]` (array paralel).
     * 2. Bentuk terstruktur: `kelengkapan[][nama|kondisi|keterangan]`.
     *
     * Keterangan otomatis memakai default kondisi bila dikosongkan, dan
     * kondisi Lengkap tidak menyimpan keterangan.
     *
     * @return array<int, array{nama:string,kondisi:string,keterangan:string|null}>
     */
    private function normalisasiKelengkapan(Request $request): array
    {
        $daftarNama       = $request->input('kelengkapan', []);
        $daftarKondisi    = $request->input('kelengkapan_kondisi', []);
        $daftarKeterangan = $request->input('kelengkapan_keterangan', []);

        $daftarNama       = is_array($daftarNama) ? $daftarNama : [];
        $daftarKondisi    = is_array($daftarKondisi) ? $daftarKondisi : [];
        $daftarKeterangan = is_array($daftarKeterangan) ? $daftarKeterangan : [];
        $hasil            = [];

        foreach ($daftarNama as $index => $entri) {
            if (is_array($entri)) {
                $nama       = $entri['nama'] ?? $entri['name'] ?? '';
                $kondisi    = (string) ($entri['kondisi'] ?? $entri['status'] ?? ToolKelengkapan::KONDISI_LENGKAP);
                $keterangan = $entri['keterangan'] ?? $entri['catatan'] ?? '';
            } else {
                $nama       = $entri;
                $kondisi    = (string) ($daftarKondisi[$index] ?? ToolKelengkapan::KONDISI_LENGKAP);
                $keterangan = $daftarKeterangan[$index] ?? '';
            }

            $nama = trim((string) $nama);

            if ($nama === '') {
                continue;
            }

            if (mb_strlen($nama) > 150) {
                throw ValidationException::withMessages([
                    'kelengkapan' => 'Nama kelengkapan maksimal 150 karakter.',
                ]);
            }

            if (! array_key_exists($kondisi, ToolKelengkapan::KONDISI)) {
                $kondisi = ToolKelengkapan::KONDISI_LENGKAP;
            }

            $keterangan = trim((string) ($keterangan ?? ''));

            if ($kondisi === ToolKelengkapan::KONDISI_LENGKAP) {
                $keterangan = null;
            } elseif ($keterangan === '') {
                $keterangan = ToolKelengkapan::keteranganDefault($kondisi);
            }

            if ($keterangan !== null && mb_strlen($keterangan) > 500) {
                $keterangan = mb_substr($keterangan, 0, 500);
            }

            $hasil[] = [
                'nama'       => $nama,
                'kondisi'    => $kondisi,
                'keterangan' => $keterangan,
            ];
        }

        return $hasil;
    }

    /**
     * Ganti daftar kelengkapan unit dengan isian terbaru dari form.
     *
     * @param  array<int, array{nama:string,kondisi:string,keterangan:string|null}> $daftarKelengkapan
     */
    private function simpanKelengkapan(Tool $alat, array $daftarKelengkapan): void
    {
        $alat->kelengkapans()->delete();

        foreach ($daftarKelengkapan as $item) {
            $nama = trim((string) ($item['nama'] ?? ''));

            if ($nama === '') {
                continue;
            }

            $kondisi = (string) ($item['kondisi'] ?? ToolKelengkapan::KONDISI_LENGKAP);

            if (! array_key_exists($kondisi, ToolKelengkapan::KONDISI)) {
                $kondisi = ToolKelengkapan::KONDISI_LENGKAP;
            }

            $keterangan = $kondisi === ToolKelengkapan::KONDISI_LENGKAP
                ? null
                : trim((string) ($item['keterangan'] ?? ''));

            if ($kondisi !== ToolKelengkapan::KONDISI_LENGKAP && $keterangan === '') {
                $keterangan = ToolKelengkapan::keteranganDefault($kondisi);
            }

            $alat->kelengkapans()->create([
                'nama'       => $nama,
                'kondisi'    => $kondisi,
                'keterangan' => $keterangan,
            ]);
        }
    }

    /**
     * Hapus unit alat yang tidak sedang dipinjam.
     */
    public function hapusTool(Tool $tool): RedirectResponse
    {
        if ($tool->loans()->whereNull('returned_at')->exists()) {
            return back()->withErrors(['alat' => 'Alat sedang dipinjam dan belum bisa dihapus.']);
        }

        $tool->delete();

        return redirect()->route('tools.index')->with('success', 'Alat berhasil dihapus.');
    }

    /**
     * Tujuan setelah edit: dashboard dengan filter yang sedang aktif bila
     * permintaan datang dari dashboard. Selain itu kembali ke dashboard biasa.
     */
    private function tujuanKembali(Request $request): string
    {
        $tujuan = (string) $request->input('kembali', '');

        if (preg_match('#^/tools(?:[/?]|$)#', $tujuan) !== 1) {
            return route('tools.index');
        }

        return $tujuan;
    }

    /**
     * @return array{lokasi:int|null,rak:int|null,jenis:int|null,grup:int|null,status:string|null}
     */
    private function filterDariRequest(Request $request): array
    {
        $status = (string) $request->query('status', '');

        return [
            'lokasi' => (int) $request->query('lokasi', 0) ?: null,
            'rak'    => (int) $request->query('rak', 0) ?: null,
            'jenis'  => (int) $request->query('jenis', 0) ?: null,
            'grup'   => (int) $request->query('grup', 0) ?: null,
            'status' => in_array($status, ['tersedia', 'tidak_lengkap', 'dipakai', 'rusak'], true) ? $status : null,
        ];
    }

    /**
     * Terapkan filter lokasi/rak/jenis/kelompok/status ke query alat.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Tool> $query
     * @param  array<string,mixed> $filter
     */
    private function terapkanFilter($query, array $filter): void
    {
        $query->when($filter['lokasi'] !== null, fn ($q) => $q->whereHas('rack', fn ($rak) => $rak->where('tool_location_id', $filter['lokasi'])))
            ->when($filter['rak'] !== null, fn ($q) => $q->where('tool_rack_id', $filter['rak']))
            ->when($filter['jenis'] !== null, fn ($q) => $q->whereHas('group', fn ($grup) => $grup->where('tool_type_id', $filter['jenis'])))
            ->when($filter['grup'] !== null, fn ($q) => $q->where('tool_group_id', $filter['grup']))
            ->when($filter['status'] !== null, fn ($q) => $q->where('status', $filter['status']));
    }

    /**
     * Bentuk grup dari koleksi alat (halaman/paginator).
     *
     * @param  Collection<int,Tool> $alat
     * @return array<int,array<string,mixed>>
     */
    private function grupDariKoleksi(Collection $alat): array
    {
        $hasil = [];

        foreach ($alat as $unit) {
            $rak    = $unit->rack;
            $lokasi = $rak?->location;
            $idLokasi = $lokasi?->id ?? 0;
            $idRak    = $rak?->id ?? 0;

            $idKelompok = $unit->group?->id ?? 0;

            $hasil[$idLokasi] ??= ['id' => $idLokasi, 'name' => $lokasi?->name ?? 'Tanpa Lokasi', 'rak' => []];
            $hasil[$idLokasi]['rak'][$idRak] ??= ['id' => $idRak, 'name' => $rak?->name ?? 'Tanpa Rak', 'kelompok' => []];
            $hasil[$idLokasi]['rak'][$idRak]['kelompok'][$idKelompok] ??= [
                'id'     => $idKelompok,
                'name'   => $unit->group?->name ?? 'Tanpa Kelompok',
                'tools'  => [],
            ];
            $hasil[$idLokasi]['rak'][$idRak]['kelompok'][$idKelompok]['tools'][] = $this->dataKartu($unit);
        }

        $daftarLokasi = array_values($hasil);
        usort($daftarLokasi, fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return array_map(function (array $lokasi): array {
            $lokasi['rak'] = array_values($lokasi['rak']);
            usort($lokasi['rak'], fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

            foreach ($lokasi['rak'] as &$rak) {
                $rak['kelompok'] = array_values($rak['kelompok']);
                usort($rak['kelompok'], fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
            }
            unset($rak);

            return $lokasi;
        }, $daftarLokasi);
    }

    /**
     * Bentuk grup pengajuan pengembalian per lokasi/rak.
     *
     * @param  Collection<int,ToolLoan> $daftar
     * @return array<int,array<string,mixed>>
     */
    private function grupKembaliDariKoleksi(Collection $daftar): array
    {
        $hasil = [];

        foreach ($daftar as $pinjaman) {
            $rak    = $pinjaman->tool?->rack;
            $lokasi = $rak?->location;
            $idLokasi = $lokasi?->id ?? 0;
            $idRak    = $rak?->id ?? 0;

            $hasil[$idLokasi] ??= ['id' => $idLokasi, 'name' => $lokasi?->name ?? 'Tanpa Lokasi', 'rak' => []];
            $hasil[$idLokasi]['rak'][$idRak] ??= ['id' => $idRak, 'name' => $rak?->name ?? 'Tanpa Rak', 'loans' => []];
            $hasil[$idLokasi]['rak'][$idRak]['loans'][] = $this->dataKembali($pinjaman);
        }

        return array_values(array_map(function (array $lokasi): array {
            $lokasi['rak'] = array_values($lokasi['rak']);

            return $lokasi;
        }, $hasil));
    }

    /**
     * @return array<string,mixed>
     */
    private function dataKembali(ToolLoan $pinjaman): array
    {
        return [
            'id'          => $pinjaman->id,
            'tool_id'     => $pinjaman->tool_id,
            'tool'        => $pinjaman->tool_name,
            'code'        => $pinjaman->tool_code,
            'group'       => $pinjaman->tool?->group?->name ?? $pinjaman->tool_name,
            'type'        => $pinjaman->tool?->group?->type?->name,
            'foto_url'    => $pinjaman->tool?->foto_url,
            'peminjam'    => $pinjaman->peminjamLabel(),
            'diminta'     => $pinjaman->return_requested_at?->format('d/m/Y H:i'),
            'durasi'      => $pinjaman->durasiTeks(),
            'pengaju'     => $pinjaman->returnRequesterTechnician?->name
                ?? $pinjaman->returnRequesterUser?->name
                ?? $pinjaman->peminjamLabel(),
        ];
    }

    /**
     * Bentuk data satu kartu alat untuk Blade.
     *
     * @return array<string,mixed>
     */
    private function dataKartu(Tool $alat): array
    {
        $aktif    = $alat->pinjamanAktif;
        $terakhir = $alat->pinjamanTerakhir;
        $menunggu = $aktif?->menungguPenerimaan() ?? false;

        return [
            'id'                => $alat->id,
            'name'              => $alat->name,
            'group_name'        => $alat->group?->name ?? $alat->name,
            'group_id'          => $alat->tool_group_id,
            'code'              => $alat->code,
            'status'            => $alat->status,
            'bisa_dipinjam'     => $alat->bisaDipinjam(),
            'status_label'      => $menunggu ? 'Menunggu diterima' : $alat->statusLabel(),
            'menunggu_kembali'  => $menunggu,
            'kondisi'           => $alat->kondisi,
            'foto_url'          => $alat->foto_url,
            'note'              => $alat->note,
            'peminjam'          => $aktif?->peminjamLabel(),
            'peminjam_terakhir' => $aktif === null && $terakhir !== null ? $terakhir->peminjamLabel() : null,
            'pinjaman_aktif_id' => $aktif?->id,
            'bisa_dihapus'      => $aktif === null,
        ];
    }

    /**
     * Daftar teknisi aktif dikelompokkan per Bagian untuk pemilih peminjam.
     *
     * @return array<int,array{kode:string,label:string,items:array<int,array<string,mixed>>}>
     */
    private function teknisiPerBagian(): array
    {
        return Technician::query()
            ->active()
            ->with('department')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Technician $teknisi): string => $teknisi->section ?: 'lainnya')
            ->map(function ($daftar, string $kode): array {
                return [
                    'kode'  => $kode,
                    'label' => Technician::SECTIONS[$kode] ?? ucfirst($kode),
                    'items' => $daftar->map(fn (Technician $teknisi): array => [
                        'id'         => $teknisi->id,
                        'name'       => $teknisi->name,
                        'nik'        => $teknisi->nik,
                        'section'    => $teknisi->section,
                        'group'      => $teknisi->group,
                        'department' => $teknisi->department?->name,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }
}
