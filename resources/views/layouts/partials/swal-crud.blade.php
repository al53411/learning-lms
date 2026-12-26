<!-- Shared Animated SweetAlert2 CRUD Confirmation & Micro-Animations -->
<style>
    /* Animasi otomatis untuk semua popup SweetAlert2 (termasuk AJAX/manual) */
    .swal2-show.swal-crud-anim {
        animation: swalCrudPopIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    .swal2-hide.swal-crud-anim {
        animation: swalCrudPopOut 0.18s ease-in forwards;
    }

    @keyframes swalCrudPopIn {
        0% {
            opacity: 0;
            transform: scale(0.86) translateY(-10px);
        }
        65% {
            opacity: 1;
            transform: scale(1.02) translateY(0);
        }
        100% {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes swalCrudPopOut {
        0% {
            opacity: 1;
            transform: scale(1);
        }
        100% {
            opacity: 0;
            transform: scale(0.92) translateY(6px);
        }
    }

    /* Animasi halus saat tombol aksi (Tambah / Edit / Hapus / Simpan) disentuh */
    main button,
    main a[href*="/create"],
    main a[href*="/edit"],
    main a[href*="edit="] {
        transition: transform 0.14s ease, box-shadow 0.14s ease, background-color 0.15s ease, color 0.15s ease;
    }

    main button:not(:disabled):active,
    main a[href*="/create"]:active,
    main a[href*="/edit"]:active,
    main a[href*="edit="]:active {
        transform: scale(0.96);
    }

    .swal2-popup {
        border-radius: 0.75rem !important;
        box-shadow: 0 20px 45px -12px rgba(15, 23, 42, 0.35) !important;
    }
</style>

<script>
(function () {
    if (window.__swalCrudInitialized) return;
    window.__swalCrudInitialized = true;

    function extractConfirmMessage(onsubmitAttr) {
        if (!onsubmitAttr) return null;
        const singleMatch = onsubmitAttr.match(/confirm\s*\(\s*'((?:\\'|[^'])*)'\s*\)/i);
        if (singleMatch && singleMatch[1]) {
            return singleMatch[1].replace(/\\'/g, "'");
        }
        const doubleMatch = onsubmitAttr.match(/confirm\s*\(\s*"((?:\\"|[^"])*)"\s*\)/i);
        if (doubleMatch && doubleMatch[1]) {
            return doubleMatch[1].replace(/\\"/g, '"');
        }
        return null;
    }

    function upgradeInlineConfirmForms(root) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('main form[onsubmit]').forEach(function (form) {
            const raw = form.getAttribute('onsubmit') || '';
            if (!/confirm\s*\(/i.test(raw)) return;
            const msg = extractConfirmMessage(raw);
            if (msg && !form.dataset.confirmText) {
                form.dataset.confirmText = msg;
            }
            form.removeAttribute('onsubmit');
        });
    }

    function detectFormAction(form) {
        const methodInput = form.querySelector('input[name="_method"]');
        const spoofed = methodInput ? methodInput.value.trim().toUpperCase() : '';
        const httpMethod = (form.getAttribute('method') || 'GET').trim().toUpperCase();
        const effectiveMethod = spoofed || httpMethod;
        const actionUrl = (form.getAttribute('action') || '').toLowerCase();

        if (effectiveMethod === 'DELETE') {
            return {
                type: 'delete',
                title: 'Konfirmasi Hapus Data',
                text: form.dataset.confirmText || 'Yakin ingin menghapus data ini? Data yang dihapus tidak dapat dikembalikan.',
                icon: 'warning',
                confirmText: '<i class="fa-solid fa-trash-can mr-1.5"></i> Ya, Hapus',
                confirmColor: '#e11d48',
                loadingTitle: 'Menghapus Data...',
                loadingText: 'Mohon tunggu sebentar.',
                showAnim: 'animate__animated animate__zoomIn animate__faster',
                hideAnim: 'animate__animated animate__zoomOut animate__faster'
            };
        }

        if (effectiveMethod === 'PUT' || effectiveMethod === 'PATCH') {
            return {
                type: 'update',
                title: 'Simpan Perubahan?',
                text: form.dataset.confirmText || 'Apakah Anda yakin ingin menyimpan perubahan data ini?',
                icon: 'question',
                confirmText: '<i class="fa-solid fa-floppy-disk mr-1.5"></i> Ya, Simpan Perubahan',
                confirmColor: '#2563eb',
                loadingTitle: 'Menyimpan Perubahan...',
                loadingText: 'Sedang memperbarui data.',
                showAnim: 'animate__animated animate__zoomIn animate__faster',
                hideAnim: 'animate__animated animate__zoomOut animate__faster'
            };
        }

        if (effectiveMethod === 'POST') {
            if (actionUrl.includes('logout')) return null;

            return {
                type: 'create',
                title: 'Simpan Data?',
                text: form.dataset.confirmText || 'Pastikan data yang Anda masukkan sudah benar sebelum disimpan.',
                icon: 'question',
                confirmText: '<i class="fa-solid fa-check mr-1.5"></i> Ya, Simpan',
                confirmColor: '#059669',
                loadingTitle: 'Menyimpan Data...',
                loadingText: 'Mohon tunggu sebentar.',
                showAnim: 'animate__animated animate__zoomIn animate__faster',
                hideAnim: 'animate__animated animate__zoomOut animate__faster'
            };
        }

        return null;
    }

    function showAnimatedLoading(title, text) {
        if (typeof hidePageLoader === 'function') {
            hidePageLoader();
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title || 'Memproses Data...',
                text: text || 'Mohon tunggu sebentar.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                customClass: { popup: 'swal-crud-anim' },
                didOpen: function () {
                    Swal.showLoading();
                }
            });
        } else if (typeof showPageLoader === 'function') {
            showPageLoader(title || 'Memproses data...');
        }
    }

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-swal-confirmed="true"]').forEach(function (form) {
            delete form.dataset.swalConfirmed;
        });
    });

    function bindAllForms() {
        upgradeInlineConfirmForms(document);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindAllForms);
    } else {
        bindAllForms();
    }

    // Pantau perubahan DOM jika ada tabel/form dimuat ulang dinamis
    const observer = new MutationObserver(function (mutations) {
        for (const m of mutations) {
            if (m.addedNodes && m.addedNodes.length) {
                upgradeInlineConfirmForms(document);
                break;
            }
        }
    });
    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    } else {
        document.addEventListener('DOMContentLoaded', function () {
            observer.observe(document.body, { childList: true, subtree: true });
        });
    }

    // Global submit interceptor untuk semua form di dalam <main>
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        if (!form.closest('main')) return;

        // Lewati jika sudah dikonfirmasi, AJAX (data-no-loader), atau eksplisit data-no-confirm
        if (form.dataset.swalConfirmed === 'true') {
            return;
        }
        if (form.dataset.noConfirm === 'true' || form.dataset.noLoader === 'true') {
            return;
        }

        const config = detectFormAction(form);
        if (!config) return; // mis. GET filter/pencarian atau logout

        if (typeof Swal === 'undefined') return;

        e.preventDefault();
        e.stopImmediatePropagation();

        // Pastikan loader global tidak menutupi popup konfirmasi
        if (typeof hidePageLoader === 'function') {
            hidePageLoader();
        }

        const submitter = e.submitter || null;

        Swal.fire({
            icon: config.icon,
            title: config.title,
            text: config.text,
            showCancelButton: true,
            confirmButtonText: config.confirmText,
            cancelButtonText: 'Batal',
            confirmButtonColor: config.confirmColor,
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: config.type === 'delete',
            customClass: { popup: 'swal-crud-anim' },
            showClass: { popup: config.showAnim },
            hideClass: { popup: config.hideAnim }
        }).then(function (result) {
            if (!result.isConfirmed) return;

            form.dataset.swalConfirmed = 'true';
            showAnimatedLoading(config.loadingTitle, config.loadingText);

            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
            } else {
                form.submit();
            }
        });
    }, true);

    // Animasi halus saat klik link menuju halaman Tambah / Edit
    document.addEventListener('click', function (e) {
        const link = e.target.closest('main a[href]');
        if (!link) return;
        if (link.target === '_blank' || link.hasAttribute('download')) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;

        const href = (link.getAttribute('href') || '').trim();
        if (!href || href === '#' || href.startsWith('javascript:')) return;

        const isEditLink = /\/edit(\b|\?|#|$)/i.test(href) || /[?&]edit=/i.test(href);
        const isCreateLink = /\/create(\b|\?|#|$)/i.test(href);

        if (isEditLink && typeof showPageLoader === 'function') {
            showPageLoader('Membuka form edit...');
        } else if (isCreateLink && typeof showPageLoader === 'function') {
            showPageLoader('Membuka form tambah data...');
        }
    });

    // Helper global opsional jika view ingin memanggil notifikasi toast / confirm kustom
    window.swalConfirmAction = function (options) {
        const opts = options || {};
        return Swal.fire({
            icon: opts.icon || 'warning',
            title: opts.title || 'Konfirmasi Tindakan',
            text: opts.text || 'Apakah Anda yakin ingin melanjutkan?',
            showCancelButton: true,
            confirmButtonText: opts.confirmText || 'Ya, Lanjutkan',
            cancelButtonText: opts.cancelText || 'Batal',
            confirmButtonColor: opts.confirmColor || '#2563eb',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            customClass: { popup: 'swal-crud-anim' },
            showClass: { popup: 'animate__animated animate__zoomIn animate__faster' },
            hideClass: { popup: 'animate__animated animate__zoomOut animate__faster' }
        });
    };
})();
</script>
