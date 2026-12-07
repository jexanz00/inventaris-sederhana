<?php use App\Config\App; use App\Core\View; ?>

<?php
$gridClass = match ($columns) {
    2 => 'grid-cols-2',
    4 => 'grid-cols-4',
    default => 'grid-cols-3',
};
?>

<style>
    @media print {
        .label-card {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

<?php if (empty($labels)): ?>
    <div class="py-12 text-center text-sm text-slate-500">
        Tidak ada data barang yang dipilih untuk dicetak.
    </div>
<?php else: ?>
    <div class="grid <?= $gridClass ?> gap-3">
        <?php foreach ($labels as $idx => $item): ?>
            <?php
            $qrPayload = json_encode([
                'app' => App::NAME,
                'sku' => $item['kode_barang'],
                'nama' => $item['nama_barang'],
                'rak' => $item['lokasi_rak'] ?? '-',
            ], JSON_UNESCAPED_UNICODE);
            ?>
            <div class="label-card border border-dashed border-slate-400 rounded-lg p-3 flex items-center gap-3 bg-white">
                <!-- Wadah QR Code -->
                <div class="qr-box shrink-0 w-16 h-16 flex items-center justify-center bg-white"
                     data-qr="<?= View::escape($qrPayload) ?>">
                </div>

                <!-- Detail Teks Stiker -->
                <div class="min-w-0 flex-1">
                    <div class="text-[9px] font-bold uppercase tracking-wider text-slate-500 truncate">
                        <?= App::NAME ?> &bull; <?= View::escape($item['nama_kategori']) ?>
                    </div>
                    <div class="font-mono text-xs font-extrabold text-slate-900 mt-0.5 truncate">
                        <?= View::escape($item['kode_barang']) ?>
                    </div>
                    <div class="text-[11px] font-medium text-slate-800 leading-tight line-clamp-2 mt-0.5">
                        <?= View::escape($item['nama_barang']) ?>
                    </div>
                    <div class="mt-1.5 inline-block px-1.5 py-0.5 bg-slate-100 border border-slate-300 rounded text-[9px] font-mono font-semibold text-slate-700">
                        RAK: <?= View::escape($item['lokasi_rak'] ?? 'UMUM') ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.qr-box').forEach((el) => {
        const text = el.getAttribute('data-qr') || '';
        new QRCode(el, {
            text: text,
            width: 64,
            height: 64,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    });
});
</script>