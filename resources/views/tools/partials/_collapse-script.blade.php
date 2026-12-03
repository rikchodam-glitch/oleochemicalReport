<script>
(function () {
    if (window.__collapseAlatTerpasang) {
        return;
    }

    window.__collapseAlatTerpasang = true;

    const KUNCI_SIMPAN = 'management-tools-collapse';

    function bacaStatus() {
        try {
            return JSON.parse(localStorage.getItem(KUNCI_SIMPAN) || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function simpanStatus(id, buka) {
        try {
            const data = bacaStatus();
            data[id] = buka;
            localStorage.setItem(KUNCI_SIMPAN, JSON.stringify(data));
        } catch (e) {
            // localStorage tidak tersedia; abaikan.
        }
    }

    function atur(tombol, buka, simpan) {
        const id = tombol.getAttribute('aria-controls');
        const target = id ? document.getElementById(id) : null;

        if (!target) {
            return;
        }

        target.classList.toggle('hidden', !buka);
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');

        const chevron = tombol.querySelector('[data-collapse-chevron]');

        if (chevron) {
            chevron.style.transform = buka ? 'rotate(90deg)' : '';
        }

        if (simpan && id) {
            simpanStatus(id, buka);
        }
    }

    window.bukaSemuaCollapse = function () {
        document.querySelectorAll('[data-collapse-toggle]').forEach(function (tombol) {
            atur(tombol, true, true);
        });
    };

    document.addEventListener('click', function (event) {
        const semua = event.target.closest('[data-collapse-all]');

        if (semua) {
            const buka = semua.getAttribute('data-collapse-all') === 'buka';

            document.querySelectorAll('[data-collapse-toggle]').forEach(function (tombol) {
                atur(tombol, buka, true);
            });

            return;
        }

        const tombol = event.target.closest('[data-collapse-toggle]');

        if (!tombol) {
            return;
        }

        atur(tombol, tombol.getAttribute('aria-expanded') !== 'true', true);
    });

    // Tampilan awal mengikuti status tersimpan; bila belum ada, gunakan
    // kondisi server (dashboard Tools memulai semua rak/kelompok tertutup).
    const tersimpan = bacaStatus();

    document.querySelectorAll('[data-collapse-toggle]').forEach(function (tombol) {
        const id = tombol.getAttribute('aria-controls');

        if (id && Object.prototype.hasOwnProperty.call(tersimpan, id)) {
            atur(tombol, tersimpan[id], false);
        } else {
            const target = id ? document.getElementById(id) : null;
            atur(tombol, target ? !target.classList.contains('hidden') : true, false);
        }
    });
})();
</script>
