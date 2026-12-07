<?php use App\Config\App; use App\Core\Csrf; use App\Core\View; ?>

<div class="max-w-2xl bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <?php if (!empty($error)): ?>
        <div class="mb-5 p-3.5 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            <?= View::escape($error) ?>
        </div>
    <?php endif; ?>

    <form action="<?= App::BASE_URL ?>/supplier/store" method="POST" class="space-y-5">
        <?= Csrf::field() ?>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kode Supplier *</label>
                <input type="text" name="kode_supplier" required maxlength="30" placeholder="SUP-001"
                    class="w-full px-3.5 py-2 text-sm font-mono uppercase rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Perusahaan / Vendor *</label>
                <input type="text" name="nama_supplier" required maxlength="120" placeholder="PT. Nusantara Teknologi Utama"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kontak (PIC)</label>
                <input type="text" name="kontak_person" maxlength="100" placeholder="Bapak Hendra"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. Telepon / WA</label>
                <input type="text" name="telepon" maxlength="30" placeholder="0812-3456-7890"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email Vendor</label>
                <input type="email" name="email" maxlength="100" placeholder="sales@vendor.co.id"
                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap</label>
            <textarea name="alamat" rows="3" placeholder="Jl. Industri Raya No. 45, Kawasan Pergudangan..."
                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-600"></textarea>
        </div>

        <div class="flex items-center gap-2.5">
            <input type="checkbox" id="is_active" name="is_active" value="1" checked
                class="w-4 h-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-600">
            <label for="is_active" class="text-sm text-slate-700">Supplier aktif (tampilkan pada pilihan transaksi barang masuk)</label>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="<?= App::BASE_URL ?>/supplier" class="px-4 py-2 text-sm font-medium text-slate-700 bg-slate-100 rounded-lg hover:bg-slate-200 transition">
                Batal
            </a>
            <button type="submit" class="px-5 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition cursor-pointer">
                Simpan Supplier
            </button>
        </div>
    </form>
</div>