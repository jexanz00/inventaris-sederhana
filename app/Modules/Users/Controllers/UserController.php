<?php

declare(strict_types=1);

namespace App\Modules\Users\Controllers;

use App\Core\ActivityLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Modules\Users\Models\UserManagementModel;

final class UserController extends Controller
{
    private UserManagementModel $model;

    public function __construct()
    {
        Auth::requireRole('superadmin');
        $this->model = new UserManagementModel();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $role = trim((string) ($_GET['role'] ?? ''));

        $this->view('Users/index', [
            'title' => 'Manajemen Pengguna',
            'users' => $this->model->getAll($search, $role),
            'search' => $search,
            'selectedRole' => $role,
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function create(): void
    {
        $this->view('Users/create', [
            'title' => 'Tambah Pengguna Baru',
            'error' => Session::flash('error'),
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();

        $data = $this->validateInput($_POST, isCreate: true);
        if ($data === null) {
            $this->redirect('/users/create');
        }

        $duplicateError = $this->model->isCredentialTaken($data['username'], $data['email']);
        if ($duplicateError !== null) {
            Session::flash('error', $duplicateError);
            $this->redirect('/users/create');
        }

        $this->model->create($data);

        ActivityLogger::record('USERS', 'CREATE', "Membuat akun pengguna baru '{$data['username']}' dengan role {$data['role']}.");

        Session::flash('success', "Akun pengguna '{$data['nama_lengkap']}' berhasil dibuat.");
        $this->redirect('/users');
    }

    public function edit(string $id): void
    {
        $user = $this->model->findById((int) $id);
        if ($user === null) {
            Session::flash('error', 'Data pengguna tidak ditemukan.');
            $this->redirect('/users');
        }

        $this->view('Users/edit', [
            'title' => 'Edit Akun Pengguna',
            'user' => $user,
            'error' => Session::flash('error'),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();

        $targetId = (int) $id;
        $existingUser = $this->model->findById($targetId);
        if ($existingUser === null) {
            Session::flash('error', 'Data pengguna tidak ditemukan.');
            $this->redirect('/users');
        }

        $data = $this->validateInput($_POST, isCreate: false);
        if ($data === null) {
            $this->redirect("/users/edit/{$targetId}");
        }

        // Cegah Superadmin menonaktifkan atau menurunkan role akunnya sendiri
        if ($targetId === Auth::id() && ($data['role'] !== 'superadmin' || $data['is_active'] !== 1)) {
            Session::flash('error', 'Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.');
            $this->redirect("/users/edit/{$targetId}");
        }

        $duplicateError = $this->model->isCredentialTaken($data['username'], $data['email'], $targetId);
        if ($duplicateError !== null) {
            Session::flash('error', $duplicateError);
            $this->redirect("/users/edit/{$targetId}");
        }

        $this->model->update($targetId, $data);

        ActivityLogger::record('USERS', 'UPDATE', "Memperbarui profil/role akun '{$data['username']}'.");

        Session::flash('success', "Data pengguna '{$data['nama_lengkap']}' berhasil diperbarui.");
        $this->redirect('/users');
    }

    public function toggleStatus(string $id): void
    {
        $this->verifyCsrf();

        $targetId = (int) $id;
        $targetUser = $this->model->findById($targetId);
        if ($targetUser === null) {
            Session::flash('error', 'Data pengguna tidak ditemukan.');
            $this->redirect('/users');
        }

        if ($targetId === Auth::id()) {
            Session::flash('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
            $this->redirect('/users');
        }

        $newStatus = (int) $targetUser['is_active'] === 1 ? 0 : 1;

        if ($targetUser['role'] === 'superadmin' && $newStatus === 0 && $this->model->countActiveSuperadmins() <= 1) {
            Session::flash('error', 'Sistem harus memiliki minimal satu Superadmin aktif.');
            $this->redirect('/users');
        }

        $this->model->toggleStatus($targetId, $newStatus);

        $statusLabel = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';

        ActivityLogger::record('USERS', 'UPDATE', "Mengubah status akun '{$targetUser['username']}' menjadi {$statusLabel}.");

        Session::flash('success', "Akun '{$targetUser['username']}' berhasil {$statusLabel}.");
        $this->redirect('/users');
    }

    private function validateInput(array $input, bool $isCreate): ?array
    {
        $namaLengkap = trim((string) ($input['nama_lengkap'] ?? ''));
        $username = strtolower(trim((string) ($input['username'] ?? '')));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $role = trim((string) ($input['role'] ?? 'user'));
        $isActive = isset($input['is_active']) && (int) $input['is_active'] === 1 ? 1 : 0;

        if ($namaLengkap === '' || $username === '' || $email === '') {
            Session::flash('error', 'Nama Lengkap, Username, dan Email wajib diisi.');
            return null;
        }

        if (!preg_match('/^[a-z0-9_.-]{3,50}$/', $username)) {
            Session::flash('error', 'Username hanya boleh berisi huruf kecil, angka, titik, underscore, atau tanda hubung (3-50 karakter).');
            return null;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Format alamat email tidak valid.');
            return null;
        }

        if (!in_array($role, ['superadmin', 'admin', 'user'], true)) {
            Session::flash('error', 'Role pengguna tidak valid.');
            return null;
        }

        if ($isCreate && strlen($password) < 8) {
            Session::flash('error', 'Password wajib diisi minimal 8 karakter.');
            return null;
        }

        if (!$isCreate && $password !== '' && strlen($password) < 8) {
            Session::flash('error', 'Password baru minimal harus 8 karakter.');
            return null;
        }

        return [
            'nama_lengkap' => $namaLengkap,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'is_active' => $isActive,
        ];
    }
}