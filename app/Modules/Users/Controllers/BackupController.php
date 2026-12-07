<?php

declare(strict_types=1);

namespace App\Modules\Users\Controllers;

use App\Config\Database as DbConfig;
use App\Core\Auth;
use App\Core\Controller;
use App\Modules\Users\Models\DatabaseBackupModel;

final class BackupController extends Controller
{
    public function __construct()
    {
        Auth::requireRole('superadmin');
    }

    public function downloadSql(): never
    {
        $this->verifyCsrf();

        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        $filename = sprintf('backup_%s_%s.sql', DbConfig::NAME, date('Ymd_His'));

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $stream = fopen('php://output', 'wb');
        $model = new DatabaseBackupModel();
        $model->streamSqlDump($stream);
        fclose($stream);
        exit;

        ActivityLogger::record('SYSTEM', 'BACKUP', "Mengunduh full backup database SQL ({$filename}).");
    }
}