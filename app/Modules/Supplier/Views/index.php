<?php use App\Config\App; use App\Core\Csrf; use App\Core\View; ?>

<?php if (!empty($success)): ?>
    <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm text-emerald-800">
        <?= View::escape($success) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="mb-4 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-800">
        <?= View::escape($error) ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form action="<?= App::BASE_URL ?>/supplier" method="GET" class="flex flex-col sm:flex-row gap-3 flex-1">
            <input type="text" name="q" value="<?= View::escape($search) ?>"
                placeholder="Cari kode, nama vendor, PIC, telepon..."
                class="w-full sm:w-72 px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">

            <select name="status" onchange="this.form.submit()"
                class="px-3.5 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="">Semua Status</option>
                <option value="1" <?= $selectedStatus === '1' ? 'selected' : '' ?>>Aktif</option>
                <option value="0" <?= $selectedStatus === '0' ? 'selected' : '' ?>>Nonaktif</option>
            </select>

            <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-800 text-white rounded-lg hover:bg-slate-700 transition cursor-pointer">
                Filter
            </button>
            <?php if ($search !== '' || $selectedStatus !== ''): ?>
                <a href="<?= App::BASE_URL ?>/supplier" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 text-center">
                    Reset
                </a>
            <?php endif; ?>
        </form>

        <a href="<?= App::BASE_URL ?>/supplier/create"
            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition shrink-0">
            + Tambah Supplier
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                    <th class="py-3.5 px-4">Kode & Nama Supplier</th>
                    <th class="py-3.5 px-4">Kontak PIC</th>
                    <th class="py-3.5 px-4">Alamat</th>
                    <th class="py-3.5 px-4 text-center">Riwayat Pasokan</th>
                    <th class="py-3.5 px-4 text-center">Status</th>
                    <th class="py-3.5 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-sm">
                <?php if (empty($suppliers)): ?>
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-500">Belum ada data supplier terdaftar.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($suppliers as $sup): ?>
                        <?php $isActive = (int) $sup['is_active'] === 1; ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-4">
                                <span class="font-mono text-xs font-semibold text-indigo-600"><?= View::escape($sup['kode_supplier']) ?></span>
                                <div class="font-medium text-slate-900"><?= View::escape($sup['nama_supplier']) ?></div>
                            </td>
                            <td class="py-3.5 px-4 text-xs">
                                <div class="font-medium text-slate-800"><?= View::escape($sup['kontak_person'] ?? '-') ?></div>
                                <div class="text-slate-500"><?= View::escape($sup['telepon'] ?? '') ?></div>
                                <?php if (!empty($sup['email'])): ?>
                                    <div class="text-slate-400"><?= View::escape($sup['email']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-600 max-w-xs truncate">
                                <?= View::escape($sup['alamat'] ?? '-') ?>
                            </td>
                            <td class="py-3.5 px-4 text-center text-xs">
                                <span class="font-semibold text-slate-800"><?= (int) $sup['total_pasokan'] ?>x</span> transaksi
                                <div class="text-slate-500">(<?= number_format((int) $sup['total_unit_dipasok'], 0, ',', '.') ?> unit)</div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' ?>">
                                    <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <a href="<?= App::BASE_URL ?>/supplier/edit/<?= (int) $sup['id'] ?>"
                                        class="px-2.5 py-1 text-xs font-medium text-indigo-600 bg-indigo-50 rounded hover:bg-indigo-100 transition">
                                        Edit
                                    </a>
                                    <form action="<?= App::BASE_URL ?>/supplier/delete/<?= (int) $sup['id'] ?>" method="POST"
                                        onsubmit="return confirm('Hapus supplier <?= View::escape($sup['nama_supplier']) ?>?');">
                                        <?= Csrf::field() ?>
                                        <button type="submit"
                                            class="px-2.5 py-1 text-xs font-medium text-red-600 bg-red-50 rounded hover:bg-red-100 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= $paginator->render(['q' => $search, 'status' => $selectedStatus]) ?>
</div>