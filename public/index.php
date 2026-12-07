<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Env;
use App\Core\ErrorHandler;
use App\Core\Router;
use App\Core\Session;
use App\Modules\Auth\Controllers\AuthController;
use App\Modules\Dashboard\Controllers\DashboardController;
use App\Modules\Barang\Controllers\BarangController;
use App\Modules\Kategori\Controllers\KategoriController;
use App\Modules\Transaksi\Controllers\TransaksiController;
use App\Modules\Laporan\Controllers\LaporanController;
use App\Modules\Users\Controllers\UserController;
use App\Modules\Profile\Controllers\ProfileController;
use App\Modules\Users\Controllers\BackupController;
use App\Modules\Users\Controllers\AuditLogController;
use App\Modules\Supplier\Controllers\SupplierController;
use App\Modules\Dashboard\Controllers\SearchController;

Env::load(dirname(__DIR__) . '/.env');

$isProduction = Env::get('APP_ENV', 'local') === 'production';

ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(static function (\Throwable $e) use ($isProduction): void {
    error_log(sprintf(
        '[%s] %s in %s:%d',
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    if ($isProduction) {
        ErrorHandler::abort(500);
    }

    throw $e;
});

Session::start();

$router = new Router();

// Routes Autentikasi
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'authenticate']);
$router->post('/logout', [AuthController::class, 'logout']);

// Routes Terproteksi
$router->get('/', [DashboardController::class, 'index']);

// Routes Barang
$router->get('/barang', [BarangController::class, 'index']);
$router->get('/barang/create', [BarangController::class, 'create']);
$router->post('/barang/store', [BarangController::class, 'store']);
$router->get('/barang/edit/{id}', [BarangController::class, 'edit']);
$router->post('/barang/update/{id}', [BarangController::class, 'update']);
$router->post('/barang/delete/{id}', [BarangController::class, 'delete']);

// Routes Kategori
$router->get('/kategori', [KategoriController::class, 'index']);
$router->get('/kategori/create', [KategoriController::class, 'create']);
$router->post('/kategori/store', [KategoriController::class, 'store']);
$router->get('/kategori/edit/{id}', [KategoriController::class, 'edit']);
$router->post('/kategori/update/{id}', [KategoriController::class, 'update']);
$router->post('/kategori/delete/{id}', [KategoriController::class, 'delete']);

// Routes Transaksi Stok
$router->get('/transaksi', [TransaksiController::class, 'index']);
$router->get('/transaksi/create', [TransaksiController::class, 'create']);
$router->post('/transaksi/store', [TransaksiController::class, 'store']);

// Routes Laporan
$router->get('/laporan', [LaporanController::class, 'index']);
$router->get('/laporan/export-mutasi', [LaporanController::class, 'exportMutasiCsv']);
$router->get('/laporan/export-stok', [LaporanController::class, 'exportStokOpnameCsv']);

// Route Cetak Laporan & Bukti Transaksi
$router->get('/laporan/print-mutasi', [LaporanController::class, 'printMutasi']);
$router->get('/transaksi/print/{id}', [TransaksiController::class, 'printBukti']);

// Routes Manajemen Pengguna (Superadmin Only)
$router->get('/users', [UserController::class, 'index']);
$router->get('/users/create', [UserController::class, 'create']);
$router->post('/users/store', [UserController::class, 'store']);
$router->get('/users/edit/{id}', [UserController::class, 'edit']);
$router->post('/users/update/{id}', [UserController::class, 'update']);
$router->post('/users/toggle-status/{id}', [UserController::class, 'toggleStatus']);

// Routes Profil
$router->get('/profile', [ProfileController::class, 'index']);
$router->post('/profile/update', [ProfileController::class, 'updateProfile']);
$router->post('/profile/password', [ProfileController::class, 'updatePassword']);

// Routes Stock Opname
$router->get('/transaksi/opname', [TransaksiController::class, 'opname']);
$router->post('/transaksi/opname/store', [TransaksiController::class, 'storeOpname']);

// Routes Impor Massal Barang
$router->get('/barang/import', [BarangController::class, 'import']);
$router->get('/barang/import/template', [BarangController::class, 'downloadTemplate']);
$router->post('/barang/import', [BarangController::class, 'processImport']);

// Route Backup Database SQL (Superadmin Only)
$router->post('/users/backup-sql', [BackupController::class, 'downloadSql']);

// Routes Cetak Label & QR Code Barang
$router->get('/barang/labels', [BarangController::class, 'labels']);
$router->get('/barang/labels/print', [BarangController::class, 'printLabels']);

// Routes Audit Log Sistem (Superadmin Only)
$router->get('/audit-logs', [AuditLogController::class, 'index']);
$router->post('/audit-logs/prune', [AuditLogController::class, 'prune']);

// Routes Master Supplier
$router->get('/supplier', [SupplierController::class, 'index']);
$router->get('/supplier/create', [SupplierController::class, 'create']);
$router->post('/supplier/store', [SupplierController::class, 'store']);
$router->get('/supplier/edit/{id}', [SupplierController::class, 'edit']);
$router->post('/supplier/update/{id}', [SupplierController::class, 'update']);
$router->post('/supplier/delete/{id}', [SupplierController::class, 'delete']);

// Route Global Quick Search (JSON)
$router->get('/search/quick', [SearchController::class, 'quick']);

$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);