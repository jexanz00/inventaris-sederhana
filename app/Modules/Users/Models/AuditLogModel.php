<?php

declare(strict_types=1);

namespace App\Modules\Users\Models;

use App\Core\Database;
use PDO;

final class AuditLogModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function countAll(string $search = '', string $module = '', string $action = ''): int
    {
        $sql = 'SELECT COUNT(id) FROM activity_logs WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (username_snapshot LIKE :q_user OR description LIKE :q_desc OR ip_address LIKE :q_ip)';
            $keyword = '%' . $search . '%';
            $params['q_user'] = $keyword;
            $params['q_desc'] = $keyword;
            $params['q_ip'] = $keyword;
        }

        if ($module !== '') {
            $sql .= ' AND module = :module';
            $params['module'] = strtoupper($module);
        }

        if ($action !== '') {
            $sql .= ' AND action = :action';
            $params['action'] = strtoupper($action);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getAll(string $search = '', string $module = '', string $action = '', int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT l.*, u.nama_lengkap, u.role
                FROM activity_logs l
                LEFT JOIN users u ON l.user_id = u.id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (l.username_snapshot LIKE :q_user OR l.description LIKE :q_desc OR l.ip_address LIKE :q_ip)';
            $keyword = '%' . $search . '%';
            $params['q_user'] = $keyword;
            $params['q_desc'] = $keyword;
            $params['q_ip'] = $keyword;
        }

        if ($module !== '') {
            $sql .= ' AND l.module = :module';
            $params['module'] = strtoupper($module);
        }

        if ($action !== '') {
            $sql .= ' AND l.action = :action';
            $params['action'] = strtoupper($action);
        }

        $sql .= ' ORDER BY l.created_at DESC, l.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getDistinctModules(): array
    {
        return $this->db->query('SELECT DISTINCT module FROM activity_logs ORDER BY module ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function pruneOlderThanDays(int $days = 90): int
    {
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        $stmt = $this->db->prepare('DELETE FROM activity_logs WHERE created_at < :cutoff');
        $stmt->execute(['cutoff' => $cutoff]);

        return $stmt->rowCount();
    }
}