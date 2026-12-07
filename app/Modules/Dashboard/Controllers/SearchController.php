<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Controllers;

use App\Config\App;
use App\Core\Auth;
use App\Core\Controller;
use App\Modules\Dashboard\Models\GlobalSearchModel;

final class SearchController extends Controller
{
    public function __construct()
    {
        Auth::requireAuth();
    }

    public function quick(): never
    {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            echo json_encode(['results' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $canManageMaster = Auth::hasRole('superadmin', 'admin');
        $model = new GlobalSearchModel();
        $data = $model->searchAll($q, $canManageMaster, 5);

        $grouped = [];

        foreach ($data['barang'] as $b) {
            $grouped[] = [
                'group' => 'Barang',
                'code' => $b['kode_barang'],
                'title' => $b['nama_barang'],
                'meta' => sprintf('Stok: %d %s • Rak: %s', (int) $b['stok'], $b['satuan'], $b['lokasi_rak'] ?? '-'),
                'url' => App::BASE_URL . '/barang?q=' . urlencode($b['kode_barang']),
            ];
        }

        foreach ($data['transaksi'] as $t) {
            $sign = $t['tipe'] === 'masuk' ? '+' : '-';
            $grouped[] = [
                'group' => 'Transaksi',
                'code' => $t['kode_transaksi'],
                'title' => $t['nama_barang'] . " ({$sign}{$t['jumlah']} {$t['satuan']})",
                'meta' => date('d/m/Y H:i', strtotime($t['tanggal_transaksi'])),
                'url' => App::BASE_URL . '/transaksi?q=' . urlencode($t['kode_transaksi']),
            ];
        }

        foreach ($data['supplier'] as $s) {
            $grouped[] = [
                'group' => 'Supplier',
                'code' => $s['kode_supplier'],
                'title' => $s['nama_supplier'],
                'meta' => ($s['kontak_person'] ?? '-') . (!empty($s['telepon']) ? ' • ' . $s['telepon'] : ''),
                'url' => App::BASE_URL . '/supplier?q=' . urlencode($s['kode_supplier']),
            ];
        }

        echo json_encode(['results' => $grouped], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}