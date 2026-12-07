<?php use App\Config\App; use App\Core\Csrf; use App\Core\View; ?>

<div class="max-w-xl bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <?php if (!empty($error)): ?>
        <div class="mb-5 p-3.5 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            <?= View::escape($error) ?>
        </div>
    <?php endif; ?>

    <form action="<?= App::BASE_URL ?>/transaksi/store" method="POST" class="space-y-5">
        <?= Csrf::field() ?>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Jenis Transaksi *</label>
            <div class="grid grid-cols-2 gap-3">
                <label class="cursor-pointer">
                    <input type="radio" name="tipe" value="masuk" class="peer sr-only" <?= $defaultTipe === 'masuk' ? 'checked' : '' ?>>
                    <div class="p-3 text-center text-sm font-semibold rounded-lg border border-slate-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition">
                        Stok Masuk (+)
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="tipe" value="keluar" class="peer sr-only" <?= $defaultTipe === 'keluar' ? 'checked' : '' ?>>
                    <div class="p-3 text-center text-sm font-semibold rounded-lg border border-slate-300 peer-checked:border-amber-600 peer-checked:bg-amber-50 peer-checked:text-amber-700 transition">
                        Stok Keluar (-)
                    </div>
                </label>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Barang *</label>
            <select name="barang_id" required
                class="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="">-- Pilih Barang --</option>
                <?php foreach ($barangs as $brg): ?>
                    <option value="<?= (int) $brg['id'] ?>">
                        <?= View::escape($brg['kode_barang'] . ' - ' . $brg['nama_barang']) ?> (Sisa Stok: <?= (int) $brg['stok'] ?> <?= View::escape($brg['satuan']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="supplierWrapper" class="<?= ($defaultTipe ?? 'masuk') === 'masuk' ? '' : 'hidden' ?>">
            <label class="block text-sm font-medium text-slate-700 mb-1">Supplier / Pemasok (Opsional)</label>
            <select name="supplier_id"
                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="">-- Tanpa Supplier / Penerimaan Internal --</option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="<?= (int) $sup['id'] ?>">
                        <?= \App\Core\View::escape($sup['kode_supplier'] . ' - ' . $sup['nama_supplier']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah *</label>
                <input type="number" name="jumlah" min="1" required placeholder="1"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal & Waktu *</label>
                <input type="datetime-local" name="tanggal_transaksi" value="<?= date('Y-m-d\TH:i') ?>" required
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan / Referensi</label>
            <textarea name="keterangan" rows="3" placeholder="Contoh: Penerimaan PO #402 dari Supplier PT Maju atau Permintaan Divisi IT"
                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600"></textarea>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="<?= App::BASE_URL ?>/transaksi" class="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 rounded-lg hover:bg-slate-200 transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition cursor-pointer">
                Proses Transaksi
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const supplierWrapper = document.getElementById('supplierWrapper');
    const supplierSelect = supplierWrapper ? supplierWrapper.querySelector('select[name="supplier_id"]') : null;
    const tipeInputs = document.querySelectorAll('input[name="tipe"], select[name="tipe"]');

    function toggleSupplierField() {
        if (!supplierWrapper) return;

        let currentTipe = 'masuk';
        tipeInputs.forEach((el) => {
            if (el.type === 'radio') {
                if (el.checked) currentTipe = el.value;
            } else {
                currentTipe = el.value;
            }
        });

        const isMasuk = currentTipe === 'masuk';
        supplierWrapper.classList.toggle('hidden', !isMasuk);

        if (!isMasuk && supplierSelect) {
            supplierSelect.value = '';
        }
    }

    tipeInputs.forEach((el) => el.addEventListener('change', toggleSupplierField));
    toggleSupplierField();
});
</script>