<?php

declare(strict_types=1);

namespace App\Modules\Auth\Controllers;

use App\Core\ActivityLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Modules\Auth\Models\UserModel;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
        }

        $this->view('Auth/login', [
            'title' => 'Login Sistem',
            'error' => Session::flash('error'),
        ], 'auth');
    }

    public function authenticate(): void
    {
        $this->verifyCsrf();

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            Session::flash('error', 'Username/Email dan password wajib diisi.');
            $this->redirect('/login');
        }

        $userModel = new UserModel();
        $user = $userModel->findByUsernameOrEmail($identifier);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            ActivityLogger::record('AUTH', 'LOGIN_FAILED', "Percobaan login gagal untuk identitas '{$identity}'.", null, $identity);

            Session::flash('error', 'Kredensial tidak valid.');
            $this->redirect('/login');
        }

        if ((int) $user['is_active'] !== 1) {
            ActivityLogger::record('AUTH', 'LOGIN_FAILED', "Percobaan login gagal untuk identitas '{$identity}'.", null, $identity);

            Session::flash('error', 'Akun Anda dinonaktifkan. Hubungi Superadmin.');
            $this->redirect('/login');
        }

        ActivityLogger::record('AUTH', 'LOGIN_SUCCESS', "Pengguna '{$user['username']}' berhasil masuk ke sistem.", (int) $user['id'], $user['username']);

        $userModel->updateLastLogin((int) $user['id']);
        Auth::login($user);

        $this->redirect('/');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        Auth::logout();
        $this->redirect('/login');
    }
}