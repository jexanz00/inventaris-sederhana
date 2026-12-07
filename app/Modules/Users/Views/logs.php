<?php use App\Config\App; use App\Core\Csrf; use App\Core\View; ?>

<?php if (!empty($success)): ?>
    <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
        <?= View::escape($success) ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <!-- Toolbar Filter & Prune -->
    <div class="p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <form action="<?= App::BASE_URL ?>/audit-logs" method="GET" class="flex flex-col sm:flex-row gap-3 flex-1">
            <input type="text" name="q" value="<?= View::escape($search) ?>"
                placeholder="Cari username, deskripsi, atau IP..."
                class="w-full sm:w-64 px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">

            <select name="module" onchange="this.form.submit()"
                class="px-3.5 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="">Semua Modul</option>
                <?php foreach ($modules as $mod): ?>
                    <option value="<?= View::escape($mod) ?>" <?= strtoupper($selectedModule) === $mod ? 'selected' : '' ?>>
                        <?= View::escape($mod) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="action" onchange="this.form.submit()"
                class="px-3.5 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="">Semua Aksi</option>
                <option value="LOGIN_SUCCESS" <?= $selectedAction === 'LOGIN_SUCCESS' ? 'selected' : '' ?>>LOGIN_SUCCESS</option>
                <option value="LOGIN_FAILED" <?= $selectedAction === 'LOGIN_FAILED' ? 'selected' : '' ?>>LOGIN_FAILED</option>
                <option value="CREATE" <?= $selectedAction === 'CREATE' ? 'selected' : '' ?>>CREATE</option>
                <option value="UPDATE" <?= $selectedAction === 'UPDATE' ? 'selected' : '' ?>>UPDATE</option>
                <option value="DELETE" <?= $selectedAction === 'DELETE' ? 'selected' : '' ?>>DELETE</option>
                <option value="IMPORT" <?= $selectedAction === 'IMPORT' ? 'selected' : '' ?>>IMPORT</option>
                <option value="OPNAME" <?= $selectedAction === 'OPNAME' ? 'selected' : '' ?>>OPNAME</option>
                <option value="BACKUP" <?= $selectedAction === 'BACKUP' ? 'selected' : '' ?>>BACKUP</option>
            </select>

            <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-800 text-white rounded-lg hover:bg-slate-700 transition cursor-pointer">
                Filter
            </button>
            <?php if ($search !== '' || $selectedModule !== '' || $selectedAction !== ''): ?>
                <a href="<?= App::BASE_URL ?>/audit-logs" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 text-center">
                    Reset
                </a>
            <?php endif; ?>
        </form>

        <form action="<?= App::BASE_URL ?>/audit-logs/prune" method="POST"
            onsubmit="return confirm('Hapus seluruh log aktivitas yang berusia lebih dari 90 hari?');" class="shrink-0">
            <?= Csrf::field() ?>
            <button type="submit" class="px-4 py-2 text-sm font-medium text-amber-800 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 transition cursor-pointer">
                Bersihkan Log &gt; 90 Hari
            </button>
        </form>
    </div>

    <!-- Tabel Audit Log -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                    <th class="py-3.5 px-4">Waktu</th>
                    <th class="py-3.5 px-4">Pelaku</th>
                    <th class="py-3.5 px-4 text-center">Modul</th>
                    <th class="py-3.5 px-4 text-center">Aksi</th>
                    <th class="py-3.5 px-4">Keterangan Aktivitas</th>
                    <th class="py-3.5 px-4">Alamat IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-sm">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada catatan aktivitas sistem.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $badgeColor = match ($log['action']) {
                            'LOGIN_FAILED', 'DELETE' => 'bg-red-100 text-red-800',
                            'LOGIN_SUCCESS', 'CREATE', 'IMPORT' => 'bg-emerald-100 text-emerald-800',
                            'UPDATE', 'OPNAME' => 'bg-amber-100 text-amber-800',
                            'BACKUP' => 'bg-purple-100 text-purple-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                        ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 text-xs text-slate-500 whitespace-nowrap font-mono">
                                <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900 text-xs">
                                    <?= View::escape($log['nama_lengkap'] ?? $log['username_snapshot']) ?>
                                </div>
                                <div class="text-[11px] font-mono text-slate-500">
                                    @<?= View::escape($log['username_snapshot']) ?>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-slate-100 text-slate-700">
                                    <?= View::escape($log['module']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded <?= $badgeColor ?>">
                                    <?= View::escape($log['action']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 max-w-md">
                                <?= View::escape($log['description']) ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-500 whitespace-nowrap">
                                <?= View::escape($log['ip_address']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= $paginator->render(['q' => $search, 'module' => $selectedModule, 'action' => $selectedAction]) ?>
</div>