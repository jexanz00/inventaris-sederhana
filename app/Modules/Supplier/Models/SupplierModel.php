<?php

declare(strict_types=1);

namespace App\Modules\Supplier\Models;

use App\Core\Database;
use PDO;

final class SupplierModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countAll(string $search = '', string $status = ''): int
    {
        $sql = 'SELECT COUNT(id) FROM supplier WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (kode_supplier LIKE :q_kode OR nama_supplier LIKE :q_nama OR kontak_person LIKE :q_pic OR telepon LIKE :q_telp)';
            $keyword = '%' . $search . '%';
            $params['q_kode'] = $keyword;
            $params['q_nama'] = $keyword;
            $params['q_pic'] = $keyword;
            $params['q_telp'] = $keyword;
        }

        if ($status === '1' || $status === '0') {
            $sql .= ' AND is_active = :status';
            $params['status'] = (int) $status;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAll(string $search = '', string $status = '', int $limit = 15, int $offset = 0): array
    {
        $sql = 'SELECT s.*,
                       COUNT(t.id) AS total_pasokan,
                       COALESCE(SUM(t.jumlah), 0) AS total_unit_dipasok
                FROM supplier s
                LEFT JOIN transaksi_stok t ON t.supplier_id = s.id AND t.tipe = "masuk"
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (s.kode_supplier LIKE :q_kode OR s.nama_supplier LIKE :q_nama OR s.kontak_person LIKE :q_pic OR s.telepon LIKE :q_telp)';
            $keyword = '%' . $search . '%';
            $params['q_kode'] = $keyword;
            $params['q_nama'] = $keyword;
            $params['q_pic'] = $keyword;
            $params['q_telp'] = $keyword;
        }

        if ($status === '1' || $status === '0') {
            $sql .= ' AND s.is_active = :status';
            $params['status'] = (int) $status;
        }

        $sql .= ' GROUP BY s.id ORDER BY s.is_active DESC, s.nama_supplier ASC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getActiveList(): array
    {
        return $this->db->query(
            'SELECT id, kode_supplier, nama_supplier FROM supplier WHERE is_active = 1 ORDER BY nama_supplier ASC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM supplier WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function isKodeTaken(string $kode, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT COUNT(id) FROM supplier WHERE kode_supplier = :kode' . ($ignoreId !== null ? ' AND id != :id' : '');
        $stmt = $this->db->prepare($sql);
        $params = ['kode' => $kode];
        if ($ignoreId !== null) {
            $params['id'] = $ignoreId;
        }
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO supplier (kode_supplier, nama_supplier, kontak_person, telepon, email, alamat, is_active)
             VALUES (:kode_supplier, :nama_supplier, :kontak_person, :telepon, :email, :alamat, :is_active)'
        );

        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE supplier
             SET kode_supplier = :kode_supplier,
                 nama_supplier = :nama_supplier,
                 kontak_person = :kontak_person,
                 telepon = :telepon,
                 email = :email,
                 alamat = :alamat,
                 is_active = :is_active
             WHERE id = :id'
        );

        return $stmt->execute($data);
    }

    public function hasTransactions(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(id) FROM transaksi_stok WHERE supplier_id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM supplier WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}