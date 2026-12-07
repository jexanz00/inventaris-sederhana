<?php use App\Config\App; use App\Core\Auth; use App\Core\Csrf; use App\Core\View; ?>

<?php $currentUser = Auth::user(); ?>

<header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 gap-4">
    <!-- Kiri: Tombol Sidebar Mobile & Judul Halaman -->
    <div class="flex items-center gap-3 min-w-0">
        <button id="openSidebar" class="lg:hidden text-slate-500 hover:text-slate-700 focus:outline-none shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="text-base sm:text-lg font-semibold text-slate-800 truncate"><?= View::escape($title ?? 'Dashboard') ?></h1>
    </div>

    <!-- Tengah: Global Quick Search -->
    <div class="relative flex-1 max-w-md" id="globalSearchContainer">
        <div class="flex items-center w-full h-9 px-3 bg-slate-100 border border-slate-200 rounded-lg focus-within:bg-white focus-within:ring-2 focus-within:ring-indigo-600 focus-within:border-transparent transition">
            <svg class="w-4 h-4 text-slate-400 shrink-0 mr-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
            </svg>
            <input type="text"
                id="globalSearchInput"
                autocomplete="off"
                placeholder="Cari SKU barang, kode transaksi, supplier..."
                class="w-full bg-transparent text-sm text-slate-800 placeholder-slate-400 focus:outline-none">
            <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 ml-2 text-[10px] font-mono font-semibold text-slate-500 bg-white border border-slate-200 rounded shrink-0">
                Ctrl K
            </kbd>
        </div>

        <!-- Dropdown Hasil Pencarian Instan -->
        <div id="globalSearchDropdown"
            class="hidden absolute left-0 right-0 top-full mt-2 bg-white rounded-xl border border-slate-200 shadow-lg overflow-hidden z-50 max-h-96 overflow-y-auto">
        </div>
    </div>

    <!-- Kanan: Profil Pengguna & Tombol Keluar -->
    <div class="flex items-center gap-4 shrink-0">
        <a href="<?= App::BASE_URL ?>/profile" title="Pengaturan Profil" class="text-right hidden sm:block group">
            <p class="text-sm font-medium text-slate-800 group-hover:text-indigo-600 transition">
                <?= View::escape($currentUser['nama_lengkap'] ?? 'Guest') ?>
            </p>
            <span class="inline-block text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-indigo-50 text-indigo-700">
                <?= View::escape($currentUser['role'] ?? '') ?>
            </span>
        </a>
        <form action="<?= App::BASE_URL ?>/logout" method="POST">
            <?= Csrf::field() ?>
            <button type="submit" class="text-xs font-medium px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('globalSearchContainer');
    const input = document.getElementById('globalSearchInput');
    const dropdown = document.getElementById('globalSearchDropdown');
    if (!container || !input || !dropdown) return;

    const endpoint = <?= json_encode(App::BASE_URL . '/search/quick') ?>;
    let debounceTimer = null;
    let activeIndex = -1;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function getBadgeStyle(group) {
        if (group === 'Barang') return 'bg-indigo-50 text-indigo-700 border-indigo-200';
        if (group === 'Transaksi') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        return 'bg-amber-50 text-amber-700 border-amber-200';
    }

    function renderResults(items, query) {
        activeIndex = -1;
        if (!items.length) {
            dropdown.innerHTML = `<div class="px-4 py-6 text-center text-xs text-slate-500">Tidak ditemukan hasil untuk "<strong>${escapeHtml(query)}</strong>"</div>`;
            dropdown.classList.remove('hidden');
            return;
        }

        dropdown.innerHTML = items.map((item, idx) => `
            <a href="${escapeHtml(item.url)}"
               data-search-idx="${idx}"
               class="search-result-item flex items-start justify-between gap-3 px-4 py-2.5 hover:bg-slate-50 border-b border-slate-100 last:border-b-0 transition">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-slate-900">${escapeHtml(item.code)}</span>
                        <span class="text-xs font-medium text-slate-800 truncate">${escapeHtml(item.title)}</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">${escapeHtml(item.meta)}</p>
                </div>
                <span class="shrink-0 px-2 py-0.5 text-[10px] font-semibold rounded border ${getBadgeStyle(item.group)}">
                    ${escapeHtml(item.group)}
                </span>
            </a>
        `).join('');

        dropdown.classList.remove('hidden');
    }

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const q = input.value.trim();

        if (q.length < 2) {
            dropdown.classList.add('hidden');
            dropdown.innerHTML = '';
            return;
        }

        debounceTimer = setTimeout(async () => {
            try {
                const res = await fetch(`${endpoint}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                renderResults(data.results || [], q);
            } catch (_) {
                // Abaikan error jaringan sementara
            }
        }, 250);
    });

    input.addEventListener('keydown', (e) => {
        const items = dropdown.querySelectorAll('.search-result-item');
        if (!items.length || dropdown.classList.contains('hidden')) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % items.length;
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + items.length) % items.length;
        } else if (e.key === 'Enter' && activeIndex >= 0) {
            e.preventDefault();
            items[activeIndex].click();
            return;
        } else if (e.key === 'Escape') {
            dropdown.classList.add('hidden');
            return;
        } else {
            return;
        }

        items.forEach((el, idx) => {
            el.classList.toggle('bg-indigo-50', idx === activeIndex);
        });
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            input.focus();
            input.select();
        }
    });

    document.addEventListener('click', (e) => {
        if (!container.contains(e.target)) {
            dropdown.classList.add('hidden');
        }
    });
});
</script>