<?php
use App\Config\App;
use App\Core\Auth;

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = dirname($_SERVER['SCRIPT_NAME']);
if ($basePath !== '/' && str_starts_with($requestPath, $basePath)) {
    $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
}

$isActive = static function (string $prefix) use ($requestPath): string {
    $matched = $prefix === '/'
        ? $requestPath === '/'
        : ($requestPath === $prefix || str_starts_with($requestPath, $prefix . '/'));

    return $matched
        ? 'bg-indigo-600 text-white shadow-sm'
        : 'text-slate-300 hover:bg-slate-800 hover:text-white';
};
?>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-slate-300 transform -translate-x-full transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col">
    <div class="flex items-center justify-between h-16 px-6 bg-slate-950 text-white font-bold text-lg tracking-wider">
        <span><?= App::NAME ?></span>
        <button id="closeSidebar" class="lg:hidden text-slate-400 hover:text-white">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
        <a href="<?= App::BASE_URL ?>/" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/') ?>">
            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard
        </a>

        <a href="<?= App::BASE_URL ?>/barang" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/barang') ?>">
            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            Data Barang
        </a>

        <?php if (Auth::hasRole('superadmin', 'admin')): ?>
        <a href="<?= App::BASE_URL ?>/kategori" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/kategori') ?>">
            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            Kategori
        </a>

        <a href="<?= App::BASE_URL ?>/supplier" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/supplier') ?>">
            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Supplier
        </a>
        <?php endif; ?>

        <a href="<?= App::BASE_URL ?>/transaksi" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/transaksi') ?>">
            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
            Stok Masuk / Keluar
        </a>

        <?php if (Auth::hasRole('superadmin', 'admin')): ?>
        <a href="<?= App::BASE_URL ?>/laporan" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/laporan') ?>">
            <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Laporan & Ekspor
        </a>
        <?php endif; ?>

        <?php if (Auth::hasRole('superadmin')): ?>
        <div class="pt-4 mt-4 border-t border-slate-800">
            <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Administrasi</p>
            <a href="<?= App::BASE_URL ?>/users" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/users') ?>">
                <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Manajemen Pengguna
            </a>

            <a href="<?= App::BASE_URL ?>/audit-logs" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition <?= $isActive('/audit-logs') ?>">
                <svg class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Audit Log Sistem
            </a>
        </div>
        <?php endif; ?>
    </nav>
</aside>    