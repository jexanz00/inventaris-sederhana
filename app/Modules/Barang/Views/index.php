<?php use App\Config\App; use App\Core\Auth; use App\Core\Csrf; use App\Core\View; ?>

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
    <!-- Toolbar Filter & Tambah -->
    <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form action="<?= App::BASE_URL ?>/barang" method="GET" class="flex flex-col sm:flex-row gap-3 flex-1">
            <input type="text" name="q" value="<?= View::escape($search) ?>"
                placeholder="Cari kode, nama barang, atau rak..."
                class="w-full sm:w-64 px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">

            <select name="kategori" onchange="this.form.submit()"
                class="px-3.5 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoris as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= $selectedKategori === (int) $kat['id'] ? 'selected' : '' ?>>
                        <?= View::escape($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-800 text-white rounded-lg hover:bg-slate-700 transition cursor-pointer">
                Filter
            </button>
            <?php if ($search !== '' || $selectedKategori !== null): ?>
                <a href="<?= App::BASE_URL ?>/barang" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 text-center">
                    Reset
                </a>
            <?php endif; ?>
        </form>

        <?php if (Auth::hasRole('superadmin', 'admin')): ?>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="<?= App::BASE_URL ?>/barang/import"
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium bg-slate-100 text-slate-700 border border-slate-300 rounded-lg hover:bg-slate-200 transition">
                    Impor CSV
                </a>
                <a href="<?= App::BASE_URL ?>/barang/create"
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                    + Tambah Barang
                </a>
            </div>
        <?php endif; ?>

        <a href="<?= App::BASE_URL ?>/barang/labels"
            class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium bg-slate-800 text-white rounded-lg hover:bg-slate-700 transition">
            Label QR
        </a>
    </div>

    <!-- Tabel Data -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                    <th class="py-3.5 px-4">Kode</th>
                    <th class="py-3.5 px-4">Nama Barang</th>
                    <th class="py-3.5 px-4">Kategori</th>
                    <th class="py-3.5 px-4">Lokasi Rak</th>
                    <th class="py-3.5 px-4 text-right">Stok</th>
                    <th class="py-3.5 px-4 text-right">Harga Satuan</th>
                    <?php if (Auth::hasRole('superadmin', 'admin')): ?>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 text-sm">
                <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-500">Belum ada data barang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php $isLowStock = (int) $item['stok'] <= (int) $item['stok_minimum']; ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-4 font-mono text-xs font-semibold text-slate-700">
                                <?= View::escape($item['kode_barang']) ?>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-900">
                                <?= View::escape($item['nama_barang']) ?>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                    <?= View::escape($item['nama_kategori']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                <?= View::escape($item['lokasi_rak'] ?? '-') ?>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $isLowStock ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                    <?= (int) $item['stok'] ?> <?= View::escape($item['satuan']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-medium text-slate-700">
                                Rp <?= number_format((float) $item['harga_satuan'], 0, ',', '.') ?>
                            </td>
                            <?php if (Auth::hasRole('superadmin', 'admin')): ?>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="<?= App::BASE_URL ?>/barang/edit/<?= (int) $item['id'] ?>"
                                            class="px-2.5 py-1 text-xs font-medium text-indigo-600 bg-indigo-50 rounded hover:bg-indigo-100 transition">
                                            Edit
                                        </a>
                                        <form action="<?= App::BASE_URL ?>/barang/delete/<?= (int) $item['id'] ?>" method="POST"
                                            onsubmit="return confirm('Hapus barang <?= View::escape($item['nama_barang']) ?>?');">
                                            <?= Csrf::field() ?>
                                            <button type="submit"
                                                class="px-2.5 py-1 text-xs font-medium text-red-600 bg-red-50 rounded hover:bg-red-100 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= $paginator->render(['q' => $search, 'kategori' => $selectedKategori]) ?>
</div>