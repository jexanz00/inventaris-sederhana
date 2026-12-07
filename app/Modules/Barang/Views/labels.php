<?php use App\Config\App; use App\Core\View; ?>

<div class="max-w-2xl bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <div class="mb-5 pb-4 border-b border-slate-200">
        <h2 class="text-base font-semibold text-slate-900">Pengaturan Cetak Label Stiker & QR Code</h2>
        <p class="text-xs text-slate-500 mt-0.5">QR Code memuat informasi kode SKU, nama barang, dan lokasi rak untuk pemindaian cepat.</p>
    </div>

    <form action="<?= App::BASE_URL ?>/barang/labels/print" method="GET" target="_blank" class="space-y-5">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Mode Pencetakan *</label>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="cursor-pointer">
                    <input type="radio" name="mode" value="single" class="peer sr-only" checked>
                    <div class="p-3 text-center text-xs font-semibold rounded-lg border border-slate-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 transition">
                        Per Barang (Multi-Copy)
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="mode" value="category" class="peer sr-only">
                    <div class="p-3 text-center text-xs font-semibold rounded-lg border border-slate-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 transition">
                        Per Kategori (1x/SKU)
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="mode" value="all" class="peer sr-only">
                    <div class="p-3 text-center text-xs font-semibold rounded-lg border border-slate-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 transition">
                        Semua Barang (Label Rak)
                    </div>
                </label>
            </div>
        </div>

        <!-- Opsi Mode: Single Barang -->
        <div id="boxSingle" class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 bg-slate-50 rounded-xl border border-slate-200">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Pilih Barang *</label>
                <select name="barang_id" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                    <?php foreach ($barangs as $brg): ?>
                        <option value="<?= (int) $brg['id'] ?>" <?= $selectedBarangId === (int) $brg['id'] ? 'selected' : '' ?>>
                            <?= View::escape($brg['kode_barang'] . ' - ' . $brg['nama_barang']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Jumlah Stiker</label>
                <input type="number" name="copies" min="1" max="60" value="6"
                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>
        </div>

        <!-- Opsi Mode: Per Kategori -->
        <div id="boxCategory" class="hidden p-4 bg-slate-50 rounded-xl border border-slate-200">
            <label class="block text-xs font-semibold text-slate-700 uppercase mb-1">Pilih Kategori</label>
            <select name="kategori_id" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <?php foreach ($kategoris as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>">
                        <?= View::escape($kat['kode_kategori'] . ' - ' . $kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Layout Kolom Kertas A4</label>
            <select name="cols" class="w-full sm:w-64 px-3.5 py-2 text-sm rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600">
                <option value="3" selected>3 Kolom (Ukuran Sedang - Standar)</option>
                <option value="2">2 Kolom (Ukuran Besar - Label Rak)</option>
                <option value="4">4 Kolom (Ukuran Kecil - Aksesoris)</option>
            </select>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="<?= App::BASE_URL ?>/barang" class="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 rounded-lg hover:bg-slate-200 transition">
                Kembali
            </a>
            <button type="submit" class="px-5 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition cursor-pointer">
                Buka Pratinjau Cetak
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const radios = document.querySelectorAll('input[name="mode"]');
    const boxSingle = document.getElementById('boxSingle');
    const boxCategory = document.getElementById('boxCategory');

    function toggleMode() {
        const selected = document.querySelector('input[name="mode"]:checked')?.value;
        boxSingle.classList.toggle('hidden', selected !== 'single');
        boxCategory.classList.toggle('hidden', selected !== 'category');
    }

    radios.forEach(r => r.addEventListener('change', toggleMode));
    toggleMode();
});
</script>