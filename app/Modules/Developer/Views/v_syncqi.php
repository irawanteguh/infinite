<div id="syncqi-config" data-url="<?= esc(site_url('developer/syncqi'), 'attr') ?>" data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>"></div>
<header class="app-geometric-banner app-module-banner rounded-4 p-6 p-md-8 mb-5">
    <div class="app-banner-heading">
        <h1 class="mb-2">Sinkronisasi Indikator Mutu</h1>
        <p>Sinkronkan indikator dan penilaian IMUT ke Infinite per unit dan periode, dengan preview sebelum eksekusi.</p>
    </div>
</header>
<section class="app-filter-card mb-5" aria-labelledby="syncqi-filter-title">
    <div class="app-filter-heading">
        <h2 id="syncqi-filter-title"><i class="bi bi-arrow-repeat me-2" aria-hidden="true"></i>Sumber dan tujuan</h2>
        <p>IMUT 192.168.200.79 → Infinite 10.12.120.58. Pilih pemetaan unit secara eksplisit.</p>
    </div>
    <form id="syncqi-form" class="app-filter-fields">
        <?php foreach (['source_unit'=>'Unit IMUT','department'=>'Unit Infinite','period'=>'Periode Infinite','pic'=>'PIC tujuan'] as $id=>$label): ?>
            <div>
                <label class="form-label required" for="syncqi-<?= esc($id) ?>"><?= esc($label) ?></label>
                <select class="form-select form-select-sm form-select-solid" data-control="select2" data-width="100%" data-placeholder="Pilih <?= esc($label, 'attr') ?>" id="syncqi-<?= esc($id) ?>" name="<?= esc($id) ?>" required><option value=""></option></select>
            </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-sm btn-primary" id="syncqi-load" disabled><i class="bi bi-search"></i> Muat indikator</button>
        <label class="form-check form-check-custom form-check-solid d-flex align-items-center gap-3 w-100">
            <input class="form-check-input flex-shrink-0" type="checkbox" id="syncqi-replace">
            <span class="form-check-label">Izinkan pembaruan nilai tujuan yang berbeda (ditinjau pada preview)</span>
        </label>
        <label class="form-check form-check-custom form-check-solid d-flex align-items-center gap-3 w-100">
            <input class="form-check-input flex-shrink-0" type="checkbox" id="syncqi-reactivate">
            <span class="form-check-label">Aktifkan kembali data tujuan nonaktif pada indikator terpilih (ditinjau pada preview)</span>
        </label>
    </form>
    <div class="app-filter-scope" id="syncqi-status" role="status" aria-live="polite">Menyiapkan koneksi…</div>
</section>
<div class="alert alert-info mb-5">
    Nilai numerator dan denominator dijumlahkan mengikuti frekuensi tujuan; capaian dihitung oleh Infinite.
    Alasan dan RTL disalin dengan label periode bila digabung. Lampiran tidak disalin.
    Waktu sinkronisasi tidak digunakan sebagai waktu submit pertama. Pengajuan baru berstatus Submitted dan mengikuti approval QI.
    Indikator tujuan yang sudah ada memakai definisi masternya; pilih Buat indikator baru untuk menyalin nama, definisi, numerator, dan denominator dari IMUT.
</div>
<section id="syncqi-mapping-card" class="card app-table-card mb-5 d-none">
    <div class="card-header app-table-heading"><div><h2 class="app-table-title">Pemetaan indikator</h2><p class="app-table-description">Pilih indikator, tujuan, dan target numerik. Periksa rekomendasi frekuensi dari kamus IMUT dan pola tanggal pengisian. Select Frekuensi laporan langsung memperbarui master tujuan saat diubah; perubahan berlaku pada seluruh unit/periode pemakai. Indikator baru disimpan saat eksekusi sinkronisasi.</p></div></div>
    <div class="card-body">
        <div id="syncqi-mappings"></div>
        <button type="button" class="btn btn-sm btn-primary mt-4" id="syncqi-preview"><i class="bi bi-eye"></i> Preview sinkronisasi</button>
    </div>
</section>
<section id="syncqi-preview-card" class="card app-table-card mb-5 d-none">
    <div class="card-header app-table-heading"><div><h2 class="app-table-title">Preview perubahan</h2><p class="app-table-description">Periksa nilai sebelum dan sesudah. Preview berlaku 20 menit. Data sumber dibekukan sesuai preview ini.</p></div></div>
    <div class="card-body">
        <div id="syncqi-summary" class="alert alert-info"></div>
        <div class="table-responsive">
            <table id="syncqi-table" class="table align-middle table-row-dashed fs-8 gy-2" data-datatable="manual">
                <thead><tr><th>Indikator</th><th>Tujuan / Frekuensi</th><th>Rincian perubahan</th></tr></thead><tbody></tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-primary mt-4" id="syncqi-execute" disabled><i class="bi bi-arrow-repeat"></i> Eksekusi sinkronisasi</button>
        <p class="text-muted mt-3 mb-0">Setiap indikator disimpan dalam satu transaksi. Jika gagal, batch tersebut dibatalkan; indikator yang telah selesai tetap tersimpan. Jalankan preview ulang untuk melanjutkan dengan aman.</p>
    </div>
</section>
