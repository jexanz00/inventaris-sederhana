<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Models;

use App\Core\Database;
use PDO;

final class GlobalSearchModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function searchAll(string $keyword, bool $canViewSupplier = false, int $limitPerGroup = 5): array
    {
        $like = '%' . $keyword . '%';

        // 1. Cari Master Barang
        $stmtBarang = $this->db->prepare(
            'SELECT b.id, b.kode_barang, b.nama_barang, b.stok, b.satuan, b.lokasi_rak, k.nama_kategori
             FROM barang b
             INNER JOIN kategori k ON b.kategori_id = k.id
             WHERE b.kode_barang LIKE :q1 OR b.nama_barang LIKE :q2 OR b.lokasi_rak LIKE :q3
             ORDER BY b.nama_barang ASC
             LIMIT :lim'
        );
        $stmtBarang->bindValue(':q1', $like);
        $stmtBarang->bindValue(':q2', $like);
        $stmtBarang->bindValue(':q3', $like);
        $stmtBarang->bindValue(':lim', $limitPerGroup, PDO::PARAM_INT);
        $stmtBarang->execute();
        $barang = $stmtBarang->fetchAll();

        // 2. Cari Riwayat Transaksi Stok
        $stmtTrx = $this->db->prepare(
            'SELECT t.id, t.kode_transaksi, t.tipe, t.jumlah, t.tanggal_transaksi, b.nama_barang, b.satuan
             FROM transaksi_stok t
             INNER JOIN barang b ON t.barang_id = b.id
             WHERE t.kode_transaksi LIKE :q1 OR b.nama_barang LIKE :q2 OR t.keterangan LIKE :q3
             ORDER BY t.tanggal_transaksi DESC
             LIMIT :lim'
        );
        $stmtTrx->bindValue(':q1', $like);
        $stmtTrx->bindValue(':q2', $like);
        $stmtTrx->bindValue(':q3', $like);
        $stmtTrx->bindValue(':lim', $limitPerGroup, PDO::PARAM_INT);
        $stmtTrx->execute();
        $transaksi = $stmtTrx->fetchAll();

        // 3. Cari Master Supplier (Hanya untuk Superadmin & Admin)
        $supplier = [];
        if ($canViewSupplier) {
            $stmtSup = $this->db->prepare(
                'SELECT id, kode_supplier, nama_supplier, kontak_person, telepon, is_active
                 FROM supplier
                 WHERE kode_supplier LIKE :q1 OR nama_supplier LIKE :q2 OR kontak_person LIKE :q3
                 ORDER BY nama_supplier ASC
                 LIMIT :lim'
            );
            $stmtSup->bindValue(':q1', $like);
            $stmtSup->bindValue(':q2', $like);
            $stmtSup->bindValue(':q3', $like);
            $stmtSup->bindValue(':lim', $limitPerGroup, PDO::PARAM_INT);
            $stmtSup->execute();
            $supplier = $stmtSup->fetchAll();
        }

        return [
            'barang' => $barang,
            'transaksi' => $transaksi,
            'supplier' => $supplier,
        ];
    }
}