<?php

declare(strict_types=1);

namespace App\Modules\Barang\Models;

use App\Core\Database;
use PDO;

final class BarangModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

   public function countAll(string $search = '', ?int $kategoriId = null): int
    {
        $sql = 'SELECT COUNT(b.id) FROM barang b WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (b.kode_barang LIKE :search_kode OR b.nama_barang LIKE :search_nama OR b.lokasi_rak LIKE :search_rak)';
            $keyword = '%' . $search . '%';
            $params['search_kode'] = $keyword;
            $params['search_nama'] = $keyword;
            $params['search_rak'] = $keyword;
        }

        if ($kategoriId !== null && $kategoriId > 0) {
            $sql .= ' AND b.kategori_id = :kategori_id';
            $params['kategori_id'] = $kategoriId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAll(string $search = '', ?int $kategoriId = null, int $limit = 15, int $offset = 0): array
    {
        $sql = 'SELECT b.*, k.nama_kategori, k.kode_kategori, u.nama_lengkap AS pembuat
                FROM barang b
                INNER JOIN kategori k ON b.kategori_id = k.id
                LEFT JOIN users u ON b.created_by = u.id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (b.kode_barang LIKE :search_kode OR b.nama_barang LIKE :search_nama OR b.lokasi_rak LIKE :search_rak)';
            $keyword = '%' . $search . '%';
            $params['search_kode'] = $keyword;
            $params['search_nama'] = $keyword;
            $params['search_rak'] = $keyword;
        }

        if ($kategoriId !== null && $kategoriId > 0) {
            $sql .= ' AND b.kategori_id = :kategori_id';
            $params['kategori_id'] = $kategoriId;
        }

        $sql .= ' ORDER BY b.created_at DESC, b.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, k.nama_kategori 
             FROM barang b 
             INNER JOIN kategori k ON b.kategori_id = k.id 
             WHERE b.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function getAllKategori(): array
    {
        $stmt = $this->db->query('SELECT id, kode_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
        return $stmt->fetchAll();
    }

    public function isKodeExists(string $kodeBarang, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(id) FROM barang WHERE kode_barang = :kode';
        $params = ['kode' => $kodeBarang];

        if ($ignoreId !== null) {
            $sql .= ' AND id != :ignore_id';
            $params['ignore_id'] = $ignoreId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function hasTransaksi(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(id) FROM transaksi_stok WHERE barang_id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO barang (kategori_id, kode_barang, nama_barang, satuan, stok, stok_minimum, harga_satuan, lokasi_rak, created_by)
             VALUES (:kategori_id, :kode_barang, :nama_barang, :satuan, :stok, :stok_minimum, :harga_satuan, :lokasi_rak, :created_by)'
        );

        return $stmt->execute([
            'kategori_id' => $data['kategori_id'],
            'kode_barang' => $data['kode_barang'],
            'nama_barang' => $data['nama_barang'],
            'satuan' => $data['satuan'],
            'stok' => $data['stok'],
            'stok_minimum' => $data['stok_minimum'],
            'harga_satuan' => $data['harga_satuan'],
            'lokasi_rak' => $data['lokasi_rak'],
            'created_by' => $data['created_by'],
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE barang 
             SET kategori_id = :kategori_id,
                 kode_barang = :kode_barang,
                 nama_barang = :nama_barang,
                 satuan = :satuan,
                 stok_minimum = :stok_minimum,
                 harga_satuan = :harga_satuan,
                 lokasi_rak = :lokasi_rak
             WHERE id = :id'
        );

        return $stmt->execute([
            'id' => $id,
            'kategori_id' => $data['kategori_id'],
            'kode_barang' => $data['kode_barang'],
            'nama_barang' => $data['nama_barang'],
            'satuan' => $data['satuan'],
            'stok_minimum' => $data['stok_minimum'],
            'harga_satuan' => $data['harga_satuan'],
            'lokasi_rak' => $data['lokasi_rak'],
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM barang WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function getKategoriMapByKode(): array
    {
        $stmt = $this->db->query('SELECT id, UPPER(kode_kategori) AS kode FROM kategori');
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[$row['kode']] = (int) $row['id'];
        }
        return $map;
    }

    public function getExistingKodeSet(): array
    {
        $stmt = $this->db->query('SELECT UPPER(kode_barang) FROM barang');
        return array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Menyimpan banyak baris barang sekaligus secara atomik (All-or-Nothing).
     */
    public function bulkInsert(array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO barang 
                 (kategori_id, kode_barang, nama_barang, satuan, stok, stok_minimum, harga_satuan, lokasi_rak, created_by)
                 VALUES 
                 (:kategori_id, :kode_barang, :nama_barang, :satuan, :stok, :stok_minimum, :harga_satuan, :lokasi_rak, :created_by)'
            );

            $inserted = 0;
            foreach ($rows as $row) {
                $stmt->execute([
                    'kategori_id' => $row['kategori_id'],
                    'kode_barang' => $row['kode_barang'],
                    'nama_barang' => $row['nama_barang'],
                    'satuan' => $row['satuan'],
                    'stok' => $row['stok'],
                    'stok_minimum' => $row['stok_minimum'],
                    'harga_satuan' => $row['harga_satuan'],
                    'lokasi_rak' => $row['lokasi_rak'],
                    'created_by' => $row['created_by'],
                ]);
                $inserted++;
            }

            $this->db->commit();
            return $inserted;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getForLabels(?int $barangId = null, ?int $kategoriId = null): array
    {
        $sql = 'SELECT b.id, b.kode_barang, b.nama_barang, b.satuan, b.lokasi_rak, k.nama_kategori
                FROM barang b
                INNER JOIN kategori k ON b.kategori_id = k.id
                WHERE 1=1';
        $params = [];

        if ($barangId !== null && $barangId > 0) {
            $sql .= ' AND b.id = :barang_id';
            $params['barang_id'] = $barangId;
        }

        if ($kategoriId !== null && $kategoriId > 0) {
            $sql .= ' AND b.kategori_id = :kategori_id';
            $params['kategori_id'] = $kategoriId;
        }

        $sql .= ' ORDER BY b.kode_barang ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}