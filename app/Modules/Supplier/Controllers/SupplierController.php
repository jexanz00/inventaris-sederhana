<?php

declare(strict_types=1);

namespace App\Modules\Supplier\Controllers;

use App\Core\ActivityLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Session;
use App\Modules\Supplier\Models\SupplierModel;

final class SupplierController extends Controller
{
    private SupplierModel $model;

    public function __construct()
    {
        Auth::requireRole('superadmin', 'admin');
        $this->model = new SupplierModel();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $totalItems = $this->model->countAll($search, $status);
        $paginator = new Paginator($totalItems, 15, $page);

        $this->view('Supplier/index', [
            'title' => 'Master Supplier / Pemasok',
            'suppliers' => $this->model->getAll($search, $status, $paginator->perPage, $paginator->offset),
            'paginator' => $paginator,
            'search' => $search,
            'selectedStatus' => $status,
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function create(): void
    {
        $this->view('Supplier/create', [
            'title' => 'Tambah Supplier Baru',
            'error' => Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();

        $data = $this->validateInput($_POST);
        if ($data === null) {
            $this->redirect('/supplier/create');
        }

        if ($this->model->isKodeTaken($data['kode_supplier'])) {
            Session::flash('error', "Kode supplier '{$data['kode_supplier']}' sudah terdaftar.");
            $this->redirect('/supplier/create');
        }

        $this->model->create($data);
        ActivityLogger::record('SUPPLIER', 'CREATE', "Menambahkan supplier '{$data['kode_supplier']} - {$data['nama_supplier']}'.");

        Session::flash('success', "Supplier '{$data['nama_supplier']}' berhasil ditambahkan.");
        $this->redirect('/supplier');
    }

    public function edit(string $id): void
    {
        $supplier = $this->model->findById((int) $id);
        if ($supplier === null) {
            Session::flash('error', 'Data supplier tidak ditemukan.');
            $this->redirect('/supplier');
        }

        $this->view('Supplier/edit', [
            'title' => 'Edit Data Supplier',
            'supplier' => $supplier,
            'error' => Session::flash('error'),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();

        $targetId = (int) $id;
        $existing = $this->model->findById($targetId);
        if ($existing === null) {
            Session::flash('error', 'Data supplier tidak ditemukan.');
            $this->redirect('/supplier');
        }

        $data = $this->validateInput($_POST);
        if ($data === null) {
            $this->redirect("/supplier/edit/{$targetId}");
        }

        if ($this->model->isKodeTaken($data['kode_supplier'], $targetId)) {
            Session::flash('error', "Kode supplier '{$data['kode_supplier']}' sudah digunakan supplier lain.");
            $this->redirect("/supplier/edit/{$targetId}");
        }

        $this->model->update($targetId, $data);
        ActivityLogger::record('SUPPLIER', 'UPDATE', "Memperbarui supplier '{$data['kode_supplier']} - {$data['nama_supplier']}'.");

        Session::flash('success', "Data supplier '{$data['nama_supplier']}' berhasil diperbarui.");
        $this->redirect('/supplier');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();

        $targetId = (int) $id;
        $supplier = $this->model->findById($targetId);
        if ($supplier === null) {
            Session::flash('error', 'Data supplier tidak ditemukan.');
            $this->redirect('/supplier');
        }

        if ($this->model->hasTransactions($targetId)) {
            Session::flash('error', "Supplier '{$supplier['nama_supplier']}' tidak dapat dihapus karena memiliki riwayat transaksi. Ubah statusnya menjadi Nonaktif.");
            $this->redirect('/supplier');
        }

        $this->model->delete($targetId);
        ActivityLogger::record('SUPPLIER', 'DELETE', "Menghapus supplier '{$supplier['kode_supplier']} - {$supplier['nama_supplier']}'.");

        Session::flash('success', "Supplier '{$supplier['nama_supplier']}' berhasil dihapus.");
        $this->redirect('/supplier');
    }

    private function validateInput(array $input): ?array
    {
        $kode = strtoupper(trim((string) ($input['kode_supplier'] ?? '')));
        $nama = trim((string) ($input['nama_supplier'] ?? ''));
        $pic = trim((string) ($input['kontak_person'] ?? ''));
        $telepon = trim((string) ($input['telepon'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $alamat = trim((string) ($input['alamat'] ?? ''));
        $isActive = isset($input['is_active']) && (int) $input['is_active'] === 1 ? 1 : 0;

        if ($kode === '' || $nama === '') {
            Session::flash('error', 'Kode Supplier dan Nama Supplier wajib diisi.');
            return null;
        }

        if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $kode)) {
            Session::flash('error', 'Kode Supplier hanya boleh huruf kapital, angka, strip (-), atau underscore (_).');
            return null;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Format email supplier tidak valid.');
            return null;
        }

        return [
            'kode_supplier' => $kode,
            'nama_supplier' => $nama,
            'kontak_person' => $pic !== '' ? $pic : null,
            'telepon' => $telepon !== '' ? $telepon : null,
            'email' => $email !== '' ? $email : null,
            'alamat' => $alamat !== '' ? $alamat : null,
            'is_active' => $isActive,
        ];
    }
}