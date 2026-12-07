<?php

declare(strict_types=1);

namespace App\Modules\Barang\Controllers;

use App\Core\ActivityLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Modules\Barang\Models\BarangModel;

final class BarangController extends Controller
{
    private BarangModel $model;

    public function __construct()
    {
        Auth::requireAuth();
        $this->model = new BarangModel();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $kategoriId = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? (int) $_GET['kategori'] : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $totalItems = $this->model->countAll($search, $kategoriId);
        $paginator = new \App\Core\Paginator($totalItems, 15, $page);

        $this->view('Barang/index', [
            'title' => 'Data Master Barang',
            'items' => $this->model->getAll($search, $kategoriId, $paginator->perPage, $paginator->offset),
            'kategoris' => $this->model->getAllKategori(),
            'paginator' => $paginator,
            'search' => $search,
            'selectedKategori' => $kategoriId,
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('superadmin', 'admin');

        $kategoris = $this->model->getAllKategori();
        if (empty($kategoris)) {
            Session::flash('error', 'Data kategori masih kosong. Tambahkan minimal 1 kategori sebelum menambah barang.');
            $this->redirect('/barang');
        }

        $this->view('Barang/create', [
            'title' => 'Tambah Barang Baru',
            'kategoris' => $kategoris,
            'error' => Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('superadmin', 'admin');
        $this->verifyCsrf();

        $data = $this->validateInput($_POST, isCreate: true);
        if ($data === null) {
            $this->redirect('/barang/create');
        }

        if ($this->model->isKodeExists($data['kode_barang'])) {
            Session::flash('error', "Kode barang '{$data['kode_barang']}' sudah digunakan.");
            $this->redirect('/barang/create');
        }

        $data['created_by'] = Auth::id();
        $this->model->create($data);

        ActivityLogger::record('BARANG', 'CREATE', "Menambahkan barang baru '{$data['kode_barang']} - {$data['nama_barang']}'.");

        Session::flash('success', 'Data barang berhasil ditambahkan.');
        $this->redirect('/barang');
    }

    public function edit(string $id): void
    {
        Auth::requireRole('superadmin', 'admin');

        $barang = $this->model->findById((int) $id);
        if ($barang === null) {
            Session::flash('error', 'Data barang tidak ditemukan.');
            $this->redirect('/barang');
        }

        $this->view('Barang/edit', [
            'title' => 'Edit Data Barang',
            'barang' => $barang,
            'kategoris' => $this->model->getAllKategori(),
            'error' => Session::flash('error'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('superadmin', 'admin');
        $this->verifyCsrf();

        $barangId = (int) $id;
        if ($this->model->findById($barangId) === null) {
            Session::flash('error', 'Data barang tidak ditemukan.');
            $this->redirect('/barang');
        }

        $data = $this->validateInput($_POST, isCreate: false);
        if ($data === null) {
            $this->redirect("/barang/edit/{$barangId}");
        }

        if ($this->model->isKodeExists($data['kode_barang'], $barangId)) {
            Session::flash('error', "Kode barang '{$data['kode_barang']}' sudah digunakan barang lain.");
            $this->redirect("/barang/edit/{$barangId}");
        }

        $this->model->update($barangId, $data);

        ActivityLogger::record('BARANG', 'UPDATE', "Memperbarui data barang '{$data['kode_barang']} - {$data['nama_barang']}'.");

        Session::flash('success', 'Data barang berhasil diperbarui.');
        $this->redirect('/barang');
    }

    public function delete(string $id): void
    {
        Auth::requireRole('superadmin', 'admin');
        $this->verifyCsrf();

        $barangId = (int) $id;
        if ($this->model->findById($barangId) === null) {
            Session::flash('error', 'Data barang tidak ditemukan.');
            $this->redirect('/barang');
        }

        if ($this->model->hasTransaksi($barangId)) {
            Session::flash('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi stok.');
            $this->redirect('/barang');
        }

        $this->model->delete($barangId);

        ActivityLogger::record('BARANG', 'DELETE', "Menghapus barang ID #{$id}.");

        Session::flash('success', 'Data barang berhasil dihapus.');
        $this->redirect('/barang');
    }

    private function validateInput(array $input, bool $isCreate): ?array
    {
        $kategoriId = (int) ($input['kategori_id'] ?? 0);
        $kodeBarang = strtoupper(trim((string) ($input['kode_barang'] ?? '')));
        $namaBarang = trim((string) ($input['nama_barang'] ?? ''));
        $satuan = trim((string) ($input['satuan'] ?? ''));
        $stok = (int) ($input['stok'] ?? 0);
        $stokMinimum = (int) ($input['stok_minimum'] ?? 0);
        $hargaSatuan = (float) ($input['harga_satuan'] ?? 0);
        $lokasiRak = trim((string) ($input['lokasi_rak'] ?? ''));

        if ($kategoriId <= 0 || $kodeBarang === '' || $namaBarang === '' || $satuan === '') {
            Session::flash('error', 'Kategori, Kode Barang, Nama Barang, dan Satuan wajib diisi.');
            return null;
        }

        if (($isCreate && $stok < 0) || $stokMinimum < 0 || $hargaSatuan < 0) {
            Session::flash('error', 'Nilai stok dan harga tidak boleh negatif.');
            return null;
        }

        return [
            'kategori_id' => $kategoriId,
            'kode_barang' => $kodeBarang,
            'nama_barang' => $namaBarang,
            'satuan' => $satuan,
            'stok' => $stok,
            'stok_minimum' => $stokMinimum,
            'harga_satuan' => $hargaSatuan,
            'lokasi_rak' => $lokasiRak !== '' ? $lokasiRak : null,
        ];
    }

    public function import(): void
    {
        Auth::requireRole('superadmin', 'admin');

        $kategoris = $this->model->getAllKategori();
        if (empty($kategoris)) {
            Session::flash('error', 'Tambahkan minimal 1 kategori terlebih dahulu sebelum melakukan impor barang.');
            $this->redirect('/barang');
        }

        $importErrors = $_SESSION['_flash_import_errors'] ?? [];
        unset($_SESSION['_flash_import_errors']);

        $this->view('Barang/import', [
            'title' => 'Impor Massal Barang (CSV)',
            'kategoris' => $kategoris,
            'error' => Session::flash('error'),
            'importErrors' => Session::flash('import_errors'),
        ]);
    }

    public function downloadTemplate(): never
    {
        Auth::requireRole('superadmin', 'admin');

        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        $kategoris = $this->model->getAllKategori();
        $sampleKategori = $kategoris[0]['kode_kategori'] ?? 'KAT-ELK';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_impor_barang.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fwrite($output, "sep=;\r\n");

        $headers = [
            'kode_barang',
            'kode_kategori',
            'nama_barang',
            'satuan',
            'stok_awal',
            'stok_minimum',
            'harga_satuan',
            'lokasi_rak',
        ];
        fputcsv($output, $headers, separator: ';', enclosure: '"', escape: '');

        $samples = [
            ['BRG-101', $sampleKategori, 'Monitor LED 24 Inch IPS', 'unit', '12', '3', '1850000', 'Rak A-01'],
            ['BRG-102', $sampleKategori, 'Keyboard Mekanikal Wireless', 'pcs', '25', '5', '450000', 'Rak A-02'],
        ];
        foreach ($samples as $sample) {
            fputcsv($output, $sample, separator: ';', enclosure: '"', escape: '');
        }

        fclose($output);
        exit;
    }

    public function processImport(): void
    {
        Auth::requireRole('superadmin', 'admin');
        $this->verifyCsrf();

        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Pilih file CSV yang valid untuk diunggah.');
            $this->redirect('/barang/import');
        }

        $file = $_FILES['csv_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            Session::flash('error', 'Format file ditolak. Hanya file berekstensi .csv yang diperbolehkan.');
            $this->redirect('/barang/import');
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            Session::flash('error', 'Ukuran file maksimal adalah 2 MB.');
            $this->redirect('/barang/import');
        }

        $handle = fopen($file['tmp_name'], 'rb');
        if ($handle === false) {
            Session::flash('error', 'Gagal membaca file CSV yang diunggah.');
            $this->redirect('/barang/import');
        }

        // Deteksi separator (; atau ,) dan lewati baris instruksi "sep=;" jika ada
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            Session::flash('error', 'File CSV kosong.');
            $this->redirect('/barang/import');
        }

        $firstLineClean = preg_replace('/^\xEF\xBB\xBF/', '', trim($firstLine));
        $delimiter = ';';

        if (str_starts_with(strtolower($firstLineClean), 'sep=')) {
            $delimiter = substr($firstLineClean, 4, 1) ?: ';';
            $headerRow = fgetcsv($handle, 0, separator: $delimiter, enclosure: '"', escape: '');
        } else {
            $delimiter = substr_count($firstLineClean, ';') >= substr_count($firstLineClean, ',') ? ';' : ',';
            rewind($handle);
            $headerRow = fgetcsv($handle, 0, separator: $delimiter, enclosure: '"', escape: '');
            if (isset($headerRow[0])) {
                $headerRow[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headerRow[0]);
            }
        }

        $expectedHeaders = ['kode_barang', 'kode_kategori', 'nama_barang', 'satuan', 'stok_awal', 'stok_minimum', 'harga_satuan', 'lokasi_rak'];
        $normalizedHeaders = array_map(static fn($h): string => strtolower(trim((string) $h)), $headerRow ?: []);

        if (array_slice($normalizedHeaders, 0, 8) !== $expectedHeaders) {
            fclose($handle);
            Session::flash('error', 'Struktur kolom header CSV tidak sesuai dengan template standar.');
            $this->redirect('/barang/import');
        }

        $kategoriMap = $this->model->getKategoriMapByKode();
        $existingKodes = $this->model->getExistingKodeSet();
        $seenInCsv = [];
        $validRows = [];
        $rowErrors = [];
        $lineNumber = 1;
        $userId = Auth::id();

        while (($cols = fgetcsv($handle, 0, separator: $delimiter, enclosure: '"', escape: '')) !== false) {
            $lineNumber++;

            // Lewati baris kosong
            if (count($cols) === 1 && trim((string) $cols[0]) === '') {
                continue;
            }

            $kodeBarang = strtoupper(trim((string) ($cols[0] ?? '')));
            $kodeKategori = strtoupper(trim((string) ($cols[1] ?? '')));
            $namaBarang = trim((string) ($cols[2] ?? ''));
            $satuan = trim((string) ($cols[3] ?? ''));
            $stokRaw = trim((string) ($cols[4] ?? '0'));
            $stokMinRaw = trim((string) ($cols[5] ?? '0'));
            $hargaRaw = str_replace([',', ' '], ['', ''], trim((string) ($cols[6] ?? '0')));
            $lokasiRak = trim((string) ($cols[7] ?? ''));

            if ($kodeBarang === '' || $kodeKategori === '' || $namaBarang === '' || $satuan === '') {
                $rowErrors[] = "Baris {$lineNumber}: Kode Barang, Kode Kategori, Nama Barang, dan Satuan wajib diisi.";
                continue;
            }

            if (!isset($kategoriMap[$kodeKategori])) {
                $rowErrors[] = "Baris {$lineNumber}: Kode Kategori '{$kodeKategori}' tidak ditemukan di master kategori.";
                continue;
            }

            if (isset($existingKodes[$kodeBarang])) {
                $rowErrors[] = "Baris {$lineNumber}: Kode Barang '{$kodeBarang}' sudah terdaftar di database.";
                continue;
            }

            if (isset($seenInCsv[$kodeBarang])) {
                $rowErrors[] = "Baris {$lineNumber}: Duplikat Kode Barang '{$kodeBarang}' di dalam file CSV.";
                continue;
            }

            if (!ctype_digit($stokRaw) || !ctype_digit($stokMinRaw) || !is_numeric($hargaRaw) || (float) $hargaRaw < 0) {
                $rowErrors[] = "Baris {$lineNumber}: Nilai stok awal, stok minimum, atau harga satuan harus berupa angka valid >= 0.";
                continue;
            }

            $seenInCsv[$kodeBarang] = true;
            $validRows[] = [
                'kategori_id' => $kategoriMap[$kodeKategori],
                'kode_barang' => $kodeBarang,
                'nama_barang' => $namaBarang,
                'satuan' => $satuan,
                'stok' => (int) $stokRaw,
                'stok_minimum' => (int) $stokMinRaw,
                'harga_satuan' => (float) $hargaRaw,
                'lokasi_rak' => $lokasiRak !== '' ? $lokasiRak : null,
                'created_by' => $userId,
            ];
        }

        fclose($handle);

        if (!empty($rowErrors)) {
            Session::flash('error', 'Impor dibatalkan. Perbaiki kesalahan pada baris berikut:');
            Session::set('_flash_import_errors', array_slice($rowErrors, 0, 15));
            $this->redirect('/barang/import');
        }

        if (empty($validRows)) {
            Session::flash('error', 'Tidak ditemukan baris data barang untuk diimpor.');
            $this->redirect('/barang/import');
        }

        try {
            $count = $this->model->bulkInsert($validRows);
            ActivityLogger::record('BARANG', 'IMPORT', "Mengimpor {$count} data master barang via CSV.");

            Session::flash('success', "Berhasil mengimpor {$count} data barang baru ke sistem.");
            $this->redirect('/barang');
        } catch (\Throwable $e) {
            Session::flash('error', 'Terjadi kesalahan database saat menyimpan data impor.');
            $this->redirect('/barang/import');
        }
    }

    public function labels(): void
    {
        $selectedBarangId = isset($_GET['barang_id']) && $_GET['barang_id'] !== '' ? (int) $_GET['barang_id'] : null;

        $this->view('Barang/labels', [
            'title' => 'Konfigurasi Cetak Label & QR Code',
            'barangs' => $this->model->getForLabels(),
            'kategoris' => $this->model->getAllKategori(),
            'selectedBarangId' => $selectedBarangId,
        ]);
    }

    public function printLabels(): void
    {
        $mode = trim((string) ($_GET['mode'] ?? 'single'));
        $barangId = isset($_GET['barang_id']) && $_GET['barang_id'] !== '' ? (int) $_GET['barang_id'] : null;
        $kategoriId = isset($_GET['kategori_id']) && $_GET['kategori_id'] !== '' ? (int) $_GET['kategori_id'] : null;
        $copies = max(1, min(60, (int) ($_GET['copies'] ?? 1)));
        $columns = in_array((int) ($_GET['cols'] ?? 3), [2, 3, 4], true) ? (int) $_GET['cols'] : 3;

        $rawItems = match ($mode) {
            'single' => $barangId ? $this->model->getForLabels($barangId, null) : [],
            'category' => $this->model->getForLabels(null, $kategoriId),
            default => $this->model->getForLabels(),
        };

        $labelQueue = [];
        foreach ($rawItems as $item) {
            $repeat = $mode === 'single' ? $copies : 1;
            for ($i = 0; $i < $repeat; $i++) {
                $labelQueue[] = $item;
            }
        }

        $this->view('Barang/print_labels', [
            'title' => 'Cetak Label Stiker Inventaris',
            'labels' => $labelQueue,
            'columns' => $columns,
        ], 'print');
    }
}