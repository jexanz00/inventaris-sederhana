<?php

declare(strict_types=1);

namespace App\Modules\Transaksi\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

final class TransaksiModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countAll(string $search = '', string $tipe = ''): int
    {
        $sql = 'SELECT COUNT(t.id)
                FROM transaksi_stok t
                INNER JOIN barang b ON t.barang_id = b.id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (t.kode_transaksi LIKE :search_trx OR b.kode_barang LIKE :search_kode OR b.nama_barang LIKE :search_nama)';
            $keyword = '%' . $search . '%';
            $params['search_trx'] = $keyword;
            $params['search_kode'] = $keyword;
            $params['search_nama'] = $keyword;
        }

        if (in_array($tipe, ['masuk', 'keluar'], true)) {
            $sql .= ' AND t.tipe = :tipe';
            $params['tipe'] = $tipe;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAll(string $search = '', string $tipe = '', int $limit = 15, int $offset = 0): array
    {
        $sql = 'SELECT t.*, b.kode_barang, b.nama_barang, b.satuan, u.nama_lengkap AS operator
                FROM transaksi_stok t
                INNER JOIN barang b ON t.barang_id = b.id
                INNER JOIN users u ON t.user_id = u.id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (t.kode_transaksi LIKE :search_trx OR b.kode_barang LIKE :search_kode OR b.nama_barang LIKE :search_nama)';
            $keyword = '%' . $search . '%';
            $params['search_trx'] = $keyword;
            $params['search_kode'] = $keyword;
            $params['search_nama'] = $keyword;
        }

        if (in_array($tipe, ['masuk', 'keluar'], true)) {
            $sql .= ' AND t.tipe = :tipe';
            $params['tipe'] = $tipe;
        }

        $sql .= ' ORDER BY t.tanggal_transaksi DESC, t.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getAllBarang(): array
    {
        $stmt = $this->db->query(
            'SELECT id, kode_barang, nama_barang, stok, satuan 
             FROM barang 
             ORDER BY nama_barang ASC'
        );
        return $stmt->fetchAll();
    }

    public function generateKodeTransaksi(string $tipe): string
    {
        $prefix = $tipe === 'masuk' ? 'TRX-IN' : 'TRX-OUT';
        $datePart = date('Ymd');
        $randomPart = strtoupper(bin2hex(random_bytes(3)));

        return "{$prefix}-{$datePart}-{$randomPart}";
    }

    /**
     * Mencatat mutasi stok dan memperbarui saldo stok master barang secara atomik.
     *
     * @throws RuntimeException jika stok tidak mencukupi atau barang tidak ditemukan.
     */
    public function recordTransaction(array $data): void
    {
        $this->db->beginTransaction();

        try {
            // Kunci baris barang selama transaksi berlangsung (Pessimistic Locking)
            $stmtLock = $this->db->prepare(
                'SELECT id, nama_barang, stok FROM barang WHERE id = :id FOR UPDATE'
            );
            $stmtLock->execute(['id' => $data['barang_id']]);
            $barang = $stmtLock->fetch();

            if (!$barang) {
                throw new RuntimeException('Data barang tidak ditemukan.');
            }

            $stokSebelum = (int) $barang['stok'];
            $jumlah = (int) $data['jumlah'];
            $tipe = $data['tipe'];

            if ($tipe === 'keluar' && $stokSebelum < $jumlah) {
                throw new RuntimeException(
                    "Stok '{$barang['nama_barang']}' tidak mencukupi (Tersedia: {$stokSebelum}, Diminta: {$jumlah})."
                );
            }

            $stokSesudah = $tipe === 'masuk'
                ? $stokSebelum + $jumlah
                : $stokSebelum - $jumlah;

            // 1. Update saldo stok pada tabel master barang
            $stmtUpdate = $this->db->prepare(
                'UPDATE barang SET stok = :stok_sesudah WHERE id = :id'
            );
            $stmtUpdate->execute([
                'stok_sesudah' => $stokSesudah,
                'id' => $data['barang_id'],
            ]);

            // 2. Simpan riwayat mutasi ke tabel transaksi_stok
           $stmtInsert = $this->db->prepare(
                'INSERT INTO transaksi_stok 
                (kode_transaksi, barang_id, user_id, supplier_id, tipe, jumlah, stok_sebelum, stok_sesudah, keterangan, tanggal_transaksi)
                VALUES 
                (:kode_transaksi, :barang_id, :user_id, :supplier_id, :tipe, :jumlah, :stok_sebelum, :stok_sesudah, :keterangan, :tanggal_transaksi)'
            );

            $stmtInsert->execute([
                'kode_transaksi' => $data['kode_transaksi'],
                'barang_id' => $data['barang_id'],
                'user_id' => $data['user_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'tipe' => $data['tipe'],
                'jumlah' => $data['jumlah'],
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'keterangan' => $data['keterangan'] ?? null,
                'tanggal_transaksi' => $data['tanggal_transaksi'],
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, b.kode_barang, b.nama_barang, b.satuan, b.lokasi_rak,
                    k.nama_kategori, u.nama_lengkap AS operator, u.role AS operator_role
             FROM transaksi_stok t
             INNER JOIN barang b ON t.barang_id = b.id
             INNER JOIN kategori k ON b.kategori_id = k.id
             INNER JOIN users u ON t.user_id = u.id
             WHERE t.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Menyelaraskan stok sistem dengan hasil hitung fisik gudang (Stock Opname).
     *
     * @throws RuntimeException jika stok sistem sudah sama dengan fisik atau barang tidak ditemukan.
     */
    public function recordOpname(array $data): array
    {
        $this->db->beginTransaction();

        try {
            $stmtLock = $this->db->prepare(
                'SELECT id, kode_barang, nama_barang, satuan, stok FROM barang WHERE id = :id FOR UPDATE'
            );
            $stmtLock->execute(['id' => $data['barang_id']]);
            $barang = $stmtLock->fetch();

            if (!$barang) {
                throw new RuntimeException('Data barang tidak ditemukan.');
            }

            $stokSistem = (int) $barang['stok'];
            $stokFisik = (int) $data['stok_fisik'];
            $selisih = $stokFisik - $stokSistem;

            if ($selisih === 0) {
                throw new RuntimeException(
                    "Tidak ada selisih untuk '{$barang['nama_barang']}'. Stok fisik sudah sesuai dengan sistem ({$stokSistem} {$barang['satuan']})."
                );
            }

            $tipe = $selisih > 0 ? 'masuk' : 'keluar';
            $jumlahPenyesuaian = abs($selisih);
            $kodeTransaksi = $this->generateKodeOpname();

            $alasan = trim((string) ($data['alasan'] ?? ''));
            $keteranganFormatted = sprintf(
                '[STOCK OPNAME - %s] Sistem: %d, Fisik: %d.%s',
                strtoupper($data['kategori_selisih']),
                $stokSistem,
                $stokFisik,
                $alasan !== '' ? ' Catatan: ' . $alasan : ''
            );

            // 1. Perbarui saldo stok master barang agar sama dengan stok fisik
            $stmtUpdate = $this->db->prepare(
                'UPDATE barang SET stok = :stok_fisik WHERE id = :id'
            );
            $stmtUpdate->execute([
                'stok_fisik' => $stokFisik,
                'id' => $data['barang_id'],
            ]);

            // 2. Catat jejak penyesuaian ke buku besar transaksi_stok
            $stmtInsert = $this->db->prepare(
                'INSERT INTO transaksi_stok
                 (kode_transaksi, barang_id, user_id, tipe, jumlah, stok_sebelum, stok_sesudah, keterangan, tanggal_transaksi)
                 VALUES
                 (:kode_transaksi, :barang_id, :user_id, :tipe, :jumlah, :stok_sebelum, :stok_sesudah, :keterangan, :tanggal_transaksi)'
            );
            $stmtInsert->execute([
                'kode_transaksi' => $kodeTransaksi,
                'barang_id' => $data['barang_id'],
                'user_id' => $data['user_id'],
                'tipe' => $tipe,
                'jumlah' => $jumlahPenyesuaian,
                'stok_sebelum' => $stokSistem,
                'stok_sesudah' => $stokFisik,
                'keterangan' => mb_substr($keteranganFormatted, 0, 255),
                'tanggal_transaksi' => $data['tanggal_transaksi'],
            ]);

            $this->db->commit();

            return [
                'kode_transaksi' => $kodeTransaksi,
                'nama_barang' => $barang['nama_barang'],
                'satuan' => $barang['satuan'],
                'stok_sebelum' => $stokSistem,
                'stok_sesudah' => $stokFisik,
                'selisih' => $selisih,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function generateKodeOpname(): string
    {
        return sprintf('OPN-%s-%s', date('Ymd'), strtoupper(bin2hex(random_bytes(3))));
    }
}