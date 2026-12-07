<?php

declare(strict_types=1);

namespace App\Modules\Users\Controllers;

use App\Core\ActivityLogger;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Session;
use App\Modules\Users\Models\AuditLogModel;

final class AuditLogController extends Controller
{
    private AuditLogModel $model;

    public function __construct()
    {
        Auth::requireRole('superadmin');
        $this->model = new AuditLogModel();
    }

    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $module = trim((string) ($_GET['module'] ?? ''));
        $action = trim((string) ($_GET['action'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $totalItems = $this->model->countAll($search, $module, $action);
        $paginator = new Paginator($totalItems, 20, $page);

        $this->view('Users/logs', [
            'title' => 'Audit Log Aktivitas Sistem',
            'logs' => $this->model->getAll($search, $module, $action, $paginator->perPage, $paginator->offset),
            'modules' => $this->model->getDistinctModules(),
            'paginator' => $paginator,
            'search' => $search,
            'selectedModule' => $module,
            'selectedAction' => $action,
            'success' => Session::flash('success'),
        ]);
    }

    public function prune(): void
    {
        $this->verifyCsrf();

        $deleted = $this->model->pruneOlderThanDays(90);
        ActivityLogger::record('SYSTEM', 'PRUNE_LOGS', "Membersihkan {$deleted} catatan audit log yang berusia > 90 hari.");

        Session::flash('success', "Berhasil membersihkan {$deleted} catatan log lama (> 90 hari).");
        $this->redirect('/audit-logs');
    }
}