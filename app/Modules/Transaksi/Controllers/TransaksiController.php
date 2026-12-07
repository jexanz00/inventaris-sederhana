<?php

declare(strict_types=1);

namespace App\Modules\Transaksi\Controllers;

use App\Core\ActivityLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Modules\Transaksi\Models\TransaksiModel;
use RuntimeException;
use Throwable;

final class TransaksiController extends Controller
{
    private TransaksiModel $model;

    public function __construct()
    {
        Auth::requireAuth();
        $this->model = new TransaksiModel();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $tipe = trim((string) ($_GET['tipe'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $totalItems = $this->model->countAll($search, $tipe);
        $paginator = new \App\Core\Paginator($totalItems, 15, $page);

        $this->view('Transaksi/index', [
            'title' => 'Riwayat Transaksi Stok',
            'items' => $this->model->getAll($search, $tipe, $paginator->perPage, $paginator->offset),
            'paginator' => $paginator,
            'search' => $search,
            'selectedTipe' => $tipe,
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function create(): void
    {
        $barangs = $this->model->getAllBarang();
        if (empty($barangs)) {
            Session::flash('error', 'Data master barang masih kosong. Tambahkan barang terlebih dahulu.');
            $this->redirect('/transaksi');
        }

        $defaultTipe = in_array($_GET['tipe'] ?? '', ['masuk', 'keluar'], true)
            ? $_GET['tipe']
            : 'masuk';

        $supplierModel = new \App\Modules\Supplier\Models\SupplierModel();

        $this->view('Transaksi/create', [
            'title' => 'Catat Transaksi Stok',
            'barangs' => $barangs,
            'defaultTipe' => $defaultTipe,
            'suppliers' => $supplierModel->getActiveList(),
            'error' => Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();

        $barangId = (int) ($_POST['barang_id'] ?? 0);
        $tipe = trim((string) ($_POST['tipe'] ?? ''));
        $jumlah = (int) ($_POST['jumlah'] ?? 0);
        $tanggalInput = trim((string) ($_POST['tanggal_transaksi'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        $supplierIdRaw = isset($_POST['supplier_id']) && $_POST['supplier_id'] !== ''
            ? (int) $_POST['supplier_id']
            : null;
        $supplierId = ($tipe === 'masuk' && $supplierIdRaw !== null && $supplierIdRaw > 0)
            ? $supplierIdRaw
            : null;

        if ($barangId <= 0 || !in_array($tipe, ['masuk', 'keluar'], true) || $jumlah <= 0) {
            Session::flash('error', 'Barang, jenis transaksi, dan jumlah (minimal 1) wajib diisi dengan benar.');
            $this->redirect('/transaksi/create?tipe=' . ($tipe === 'keluar' ? 'keluar' : 'masuk'));
        }

        if ($supplierId !== null) {
            $supplierModel = new \App\Modules\Supplier\Models\SupplierModel();
            if ($supplierModel->findById($supplierId) === null) {
                Session::flash('error', 'Supplier yang dipilih tidak valid atau tidak ditemukan.');
                $this->redirect('/transaksi/create?tipe=masuk');
            }
        }

        $tanggalTransaksi = $tanggalInput !== ''
            ? date('Y-m-d H:i:s', strtotime($tanggalInput))
            : date('Y-m-d H:i:s');

        $kodeTransaksi = $this->model->generateKodeTransaksi($tipe);

        try {
            $this->model->recordTransaction([
                'kode_transaksi' => $kodeTransaksi,
                'barang_id' => $barangId,
                'user_id' => Auth::id(),
                'supplier_id' => $supplierId,
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'tanggal_transaksi' => $tanggalTransaksi,
            ]);

            ActivityLogger::record('TRANSAKSI', 'CREATE', "Mencatat transaksi {$tipe} ({$kodeTransaksi}) sebanyak {$jumlah} unit.");

            Session::flash('success', 'Transaksi stok berhasil dicatat dan saldo barang telah diperbarui.');
            $this->redirect('/transaksi');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/transaksi/create?tipe=' . $tipe);
        } catch (Throwable $e) {
            Session::flash('error', 'Terjadi kesalahan sistem saat memproses transaksi stok.');
            $this->redirect('/transaksi/create?tipe=' . $tipe);
        }
    }

    public function printBukti(string $id): void
    {
        $transaksi = $this->model->findById((int) $id);
        if ($transaksi === null) {
            Session::flash('error', 'Data transaksi tidak ditemukan.');
            $this->redirect('/transaksi');
        }

        $this->view('Transaksi/print_bukti', [
            'title' => 'Bukti Transaksi ' . $transaksi['kode_transaksi'],
            'trx' => $transaksi,
        ], 'print');
    }

    public function opname(): void
    {
        Auth::requireRole('superadmin', 'admin');

        $barangs = $this->model->getAllBarang();
        if (empty($barangs)) {
            Session::flash('error', 'Data master barang masih kosong.');
            $this->redirect('/transaksi');
        }

        $this->view('Transaksi/opname', [
            'title' => 'Stock Opname / Penyesuaian Stok',
            'barangs' => $barangs,
            'error' => Session::flash('error'),
        ]);
    }

    public function storeOpname(): void
    {
        Auth::requireRole('superadmin', 'admin');
        $this->verifyCsrf();

        $barangId = (int) ($_POST['barang_id'] ?? 0);
        $stokFisikRaw = trim((string) ($_POST['stok_fisik'] ?? ''));
        $kategoriSelisih = trim((string) ($_POST['kategori_selisih'] ?? ''));
        $alasan = trim((string) ($_POST['alasan'] ?? ''));

        $allowedKategori = ['hitung_ulang', 'barang_rusak', 'kedaluwarsa', 'hilang', 'lainnya'];

        if ($barangId <= 0 || $stokFisikRaw === '' || !ctype_digit($stokFisikRaw) || !in_array($kategoriSelisih, $allowedKategori, true)) {
            Session::flash('error', 'Pilih barang, masukkan jumlah stok fisik valid (minimal 0), dan pilih penyebab selisih.');
            $this->redirect('/transaksi/opname');
        }

        try {
            $result = $this->model->recordOpname([
                'barang_id' => $barangId,
                'stok_fisik' => (int) $stokFisikRaw,
                'kategori_selisih' => $kategoriSelisih,
                'alasan' => $alasan,
                'user_id' => Auth::id(),
                'tanggal_transaksi' => date('Y-m-d H:i:s'),
            ]);

            ActivityLogger::record('TRANSAKSI', 'OPNAME', "Stock Opname {$result['kode_transaksi']} pada {$result['nama_barang']} ({$result['stok_sebelum']} -> {$result['stok_sesudah']}).");

            $tanda = $result['selisih'] > 0 ? '+' : '';
            Session::flash(
                'success',
                "Stock Opname ({$result['kode_transaksi']}) berhasil: {$result['nama_barang']} disesuaikan dari {$result['stok_sebelum']} menjadi {$result['stok_sesudah']} {$result['satuan']} ({$tanda}{$result['selisih']})."
            );
            $this->redirect('/transaksi');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/transaksi/opname');
        } catch (Throwable $e) {
            Session::flash('error', 'Terjadi kesalahan sistem saat memproses Stock Opname.');
            $this->redirect('/transaksi/opname');
        }
    }
}