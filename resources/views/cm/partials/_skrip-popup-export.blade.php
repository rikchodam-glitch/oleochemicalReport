@push('scripts')
<script>
/**
 * Skrip bersama popup export modul CM.
 *
 * Menangani buka/tutup modal, pilihan cepat rentang tanggal, centang
 * "Seluruh data", dan penukaran tanggal terbalik sebelum form dikirim.
 */
(function () {
    function formatTanggal(tanggal) {
        var tahun = tanggal.getFullYear();
        var bulan = String(tanggal.getMonth() + 1).padStart(2, '0');
        var hari = String(tanggal.getDate()).padStart(2, '0');

        return tahun + '-' + bulan + '-' + hari;
    }

    function bukaModal(modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function tutupModal(modal) {
        modal.classList.add('hidden');

        if (document.querySelectorAll('[data-popup-export]:not(.hidden)').length === 0) {
            document.body.classList.remove('overflow-hidden');
        }
    }

    document.querySelectorAll('[data-buka-export]').forEach(function (tombol) {
        tombol.addEventListener('click', function (event) {
            if (tombol.tagName === 'A') {
                event.preventDefault();
            }

            var modal = document.getElementById(tombol.getAttribute('data-buka-export'));

            if (modal) {
                bukaModal(modal);
            }
        });
    });

    document.querySelectorAll('[data-popup-export]').forEach(function (modal) {
        modal.querySelectorAll('[data-tutup-export]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                tutupModal(modal);
            });
        });

        var form = modal.querySelector('form');
        if (!form) {
            return;
        }

        var dari = form.querySelector('[data-export-dari]');
        var sampai = form.querySelector('[data-export-sampai]');
        var tanpaBatas = form.querySelector('[data-export-tanpa-batas]');
        var catatan = form.querySelector('[data-export-catatan]');

        function perbaruiCatatan() {
            if (!catatan || !dari || !sampai) {
                return;
            }

            if (tanpaBatas && tanpaBatas.checked) {
                catatan.textContent = 'Periode: seluruh data (semua tanggal).';
            } else if (dari.value || sampai.value) {
                catatan.textContent = 'Periode: ' + (dari.value || 'awal data') + ' s.d. ' + (sampai.value || 'akhir data') + '.';
            } else {
                catatan.textContent = 'Periode: seluruh data (semua tanggal).';
            }
        }

        if (tanpaBatas) {
            tanpaBatas.addEventListener('change', function () {
                if (tanpaBatas.checked) {
                    if (dari) dari.value = '';
                    if (sampai) sampai.value = '';
                }
                perbaruiCatatan();
            });
        }

        form.querySelectorAll('[data-export-cepat]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                var pilihan = tombol.getAttribute('data-export-cepat');

                if (!dari || !sampai) {
                    return;
                }

                if (pilihan === 'semua') {
                    dari.value = '';
                    sampai.value = '';
                    if (tanpaBatas) tanpaBatas.checked = true;
                    perbaruiCatatan();
                    return;
                }

                var hariIni = new Date();
                hariIni.setHours(0, 0, 0, 0);
                var awal = new Date(hariIni);
                var akhir = new Date(hariIni);

                if (pilihan === '7hari') {
                    awal.setDate(hariIni.getDate() - 6);
                } else if (pilihan === 'bulan-ini') {
                    awal = new Date(hariIni.getFullYear(), hariIni.getMonth(), 1);
                    akhir = new Date(hariIni.getFullYear(), hariIni.getMonth() + 1, 0);
                } else if (pilihan === 'bulan-lalu') {
                    awal = new Date(hariIni.getFullYear(), hariIni.getMonth() - 1, 1);
                    akhir = new Date(hariIni.getFullYear(), hariIni.getMonth(), 0);
                }

                dari.value = formatTanggal(awal);
                sampai.value = formatTanggal(akhir);
                if (tanpaBatas) tanpaBatas.checked = false;
                perbaruiCatatan();
            });
        });

        if (dari) dari.addEventListener('change', perbaruiCatatan);
        if (sampai) sampai.addEventListener('change', perbaruiCatatan);

        form.addEventListener('submit', function () {
            if (tanpaBatas && tanpaBatas.checked) {
                if (dari) dari.value = '';
                if (sampai) sampai.value = '';
                return;
            }

            if (dari && sampai && dari.value && sampai.value && dari.value > sampai.value) {
                var sementara = dari.value;
                dari.value = sampai.value;
                sampai.value = sementara;
            }
        });

        perbaruiCatatan();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        document.querySelectorAll('[data-popup-export]:not(.hidden)').forEach(function (modal) {
            tutupModal(modal);
        });
    });
})();
</script>
@endpush
