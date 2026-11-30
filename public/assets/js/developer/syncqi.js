(function () {
    'use strict';
    const config = document.getElementById('syncqi-config');
    if (!config) return;
    let csrfName = config.dataset.csrfName, csrfHash = config.dataset.csrfHash;
    let options = {}, plan = null, busy = false, candidates = [];
    const status = message => $('#syncqi-status').text(message);
    const escape = value => $('<div>').text(value == null ? 'NULL' : String(value)).html();
    const context = () => Object.fromEntries(['source_unit', 'department', 'period', 'pic'].map(key => [key, $('#syncqi-' + key).val() || '']));
    function fill(select, rows, label = 'Pilih') {
        select.empty().append(new Option(label, ''));
        rows.forEach(row => select.append(new Option(row.name, row.id)));
        select.trigger('change.select2');
    }
    function invalidate() {
        plan = null;
        $('#syncqi-preview-card').addClass('d-none');
        $('#syncqi-execute').prop('disabled', true);
    }
    function setBusy(value) {
        busy = value;
        $('#syncqi-form :input, #syncqi-mapping-card :input').prop('disabled', value);
    }
    async function request(action, data = {}) {
        data[csrfName] = csrfHash;
        try {
            const response = await $.ajax({url: config.dataset.url + '/' + action, type: 'POST', dataType: 'json', timeout: 180000, data});
            if (response.csrfHash) { csrfName = response.csrfName; csrfHash = response.csrfHash; }
            if (response.responseCode !== '00') throw new Error(response.responseDesc);
            return response.responseResult;
        } catch (error) {
            const response = error.responseJSON;
            if (response && response.csrfHash) { csrfName = response.csrfName; csrfHash = response.csrfHash; }
            throw new Error(response ? response.responseDesc : (error.message || 'Koneksi terputus. Buat preview ulang sebelum melanjutkan.'));
        }
    }
    const loading = (title, message) => showDataLoading(title, message);
    const failed = error => { status(error.message); Swal.fire({icon: 'error', title: 'Proses dihentikan', text: error.message}); };
    const makeSelect = (name, rows) => {
        const select = $('<select>', {class: 'form-select form-select-sm form-select-solid', 'data-field': name, 'aria-label': name});
        fill(select, rows);
        return select;
    };
    function renderMapping(rows) {
        const container = $('#syncqi-mappings').empty();
        rows.forEach(row => {
            const card = $('<div>', {class: 'border rounded p-4 mb-4', 'data-source': row.id_indikator});
            const heading = $('<label>', {class: 'form-check form-check-custom form-check-solid mb-3'});
            heading.append($('<input>', {type: 'checkbox', class: 'form-check-input', 'data-field': 'selected'}));
            heading.append($('<span>', {class: 'form-check-label fw-bold'}).text(row.id_indikator + ' · ' + row.nama_indikator));
            card.append(heading);
            const pattern = row.input_pattern || {};
            card.append($('<p>', {class: 'text-muted mb-2', text: 'Pola IMUT: ' + (pattern.records || 0) + ' catatan pada ' + (pattern.days || 0) + ' tanggal, tersebar di ' + (pattern.months || 0) + ' bulan.'}));
            const collection = (row.collection_periods || []).join(' | '), analysis = (row.analysis_periods || []).join(' | ');
            if (collection) card.append($('<p>', {class: 'text-muted text-break mb-2', text: 'Pengumpulan IMUT: ' + collection}));
            if (analysis) card.append($('<p>', {class: 'text-muted text-break mb-2', text: 'Analisis IMUT: ' + analysis}));
            card.append($('<p>', {class: row.frequency_suggestion ? 'text-primary mb-3' : 'text-warning mb-3', text: row.frequency_suggestion ? 'Rekomendasi: ' + row.frequency_suggestion + ' · ' + row.frequency_basis + '. Periksa sebelum eksekusi.' : 'Frekuensi belum dapat ditentukan dari kamus. Pilih sesuai aturan pelaporan; jarak antarinput tidak dipakai sebagai frekuensi otomatis.'}));
            if (row.source_error) card.append($('<p>', {class: 'text-warning', text: row.source_error}));
            card.append($('<p>', {class: 'text-muted mb-3'}).text('Target sumber: ' + (row.target == null ? 'NULL' : row.target)));
            const fields = $('<div>', {class: 'row g-3'});
            const targets = options.indicators.map(item => ({id: item.id, name: item.name + ' · ' + (item.frequency || 'Frekuensi belum diatur')}));
            const target = makeSelect('target', [...(row.source_error ? [] : [{id: 'new', name: 'Buat indikator baru'}]), ...targets]);
            const frequencyHint = $('<div>', {class: 'fs-8 mt-2', role: 'status'});
            const targetWrap = $('<div>', {class: 'col-md-8'}).append($('<label>', {class: 'form-label', text: 'Indikator tujuan'}), target, frequencyHint);
            const targetValue = $('<input>', {type: 'text', class: 'form-control form-control-sm', 'data-field': 'value', 'aria-label': 'Target numerik', placeholder: 'Target bilangan bulat'});
            // Source target is free text; never parse or infer a numeric threshold.
            fields.append(targetWrap, $('<div>', {class: 'col-md-4'}).append($('<label>', {class: 'form-label', text: 'Target numerik tujuan'}), targetValue));
            const extra = $('<div>', {class: 'row g-3 mt-1 d-none', 'data-new-fields': ''});
            [['type','Jenis',options.types],['frequency','Frekuensi laporan',options.frequencies],['unit','Satuan',options.units],['direction','Arah target',options.directions.map(row => ({id: row.value, name: row.label}))]].forEach(([key,label,list]) => {
                extra.append($('<div>', {class: 'col-md-6 col-xl-3', 'data-new-only': key === 'frequency' ? '0' : '1'}).append($('<label>', {class: 'form-label', text: label}), makeSelect(key,list)));
            });
            const frequencySelect = extra.find('[data-field="frequency"]');
            const suggested = options.frequencies.find(item => row.frequency_suggestion && item.name.toLowerCase() === row.frequency_suggestion.toLowerCase());
            if (suggested) frequencySelect.val(suggested.id);
            const frequencyStatus = $('<div>', {class: 'fs-8 text-muted mt-2', role: 'status'});
            frequencySelect.parent().append(frequencyStatus);
            frequencySelect.on('change', async function () {
                if (busy) return;
                const selected = options.indicators.find(item => item.id === target.val());
                if (!selected) return;
                if (!frequencySelect.val()) { frequencyStatus.text('Pilih frekuensi laporan.'); return; }
                setBusy(true); invalidate();
                loading('Memperbarui frekuensi laporan', 'Menyimpan perubahan pada master indikator tujuan.');
                try {
                    const result = await request('updatefrequency', {indicator: selected.id, frequency: frequencySelect.val(), expected: selected.frequency_id || ''});
                    Object.assign(selected, result);
                    $('#syncqi-mappings [data-field="target"]').each(function () {
                        const select = $(this);
                        select.find('option').each(function () {
                            if (this.value === result.id) this.textContent = selected.name + ' · ' + result.frequency;
                        });
                        select.trigger('change.select2');
                        if (select.val() === result.id) select.trigger('change');
                    });
                    frequencyStatus.text('Frekuensi laporan berhasil diperbarui menjadi ' + result.frequency + '.');
                    status('Master indikator diperbarui. Buat preview baru sebelum sinkronisasi penilaian.');
                } catch (error) {
                    frequencySelect.val(selected.frequency_id || '').trigger('change.select2');
                    failed(error);
                } finally { setBusy(false); }
            });
            card.append(fields, extra);
            container.append(card);
            target.on('change', () => {
                const selected = options.indicators.find(item => item.id === target.val());
                const isNew = target.val() === 'new';
                extra.toggleClass('d-none', !isNew && !selected);
                frequencyStatus.text(selected ? 'Pilihan langsung disimpan ke master dan berlaku pada seluruh unit/periode yang memakai indikator ini.' : 'Frekuensi indikator baru disimpan saat eksekusi sinkronisasi.');
                if (selected) frequencySelect.val(options.frequencies.some(item => item.id === selected.frequency_id) ? selected.frequency_id : '').trigger('change.select2');
                extra.find('[data-new-only="1"]').toggleClass('d-none', !isNew);
                frequencyHint.empty().removeClass('text-warning text-muted');
                if (!selected) return;
                if (selected.frequency) frequencyHint.addClass('text-muted').text('Frekuensi tujuan: ' + selected.frequency);
                else {
                    frequencyHint.addClass('text-warning').text('Frekuensi tujuan belum diatur. Pilih Frekuensi laporan di bawah; pilihan langsung disimpan ke master tanpa pindah halaman.');
                }
            });
            // Require explicit confirmation even when a target has an identical name.
            card.find('select').select2({width: '100%'});
        });
        $('#syncqi-mapping-card').removeClass('d-none');
    }
    $('#syncqi-form select').on('change', function () {
        invalidate();
        $('#syncqi-mapping-card').addClass('d-none');
    });
    $('#syncqi-department').on('change', async function () {
        const department = this.value;
        fill($('#syncqi-pic'), []);
        if (!department || busy) return;
        setBusy(true);
        try { fill($('#syncqi-pic'), await request('users', {department})); }
        catch (error) { failed(error); }
        finally { setBusy(false); }
    });
    $('#syncqi-replace, #syncqi-reactivate').on('change', invalidate);
    $('#syncqi-mappings').on('change input', ':input', invalidate);
    $('#syncqi-form').on('submit', async function (event) {
        event.preventDefault();
        if (busy) return;
        invalidate(); setBusy(true); loading('Menyiapkan indikator IMUT', 'Membaca data unit dan periode terpilih.');
        try {
            const result = await request('candidates', context());
            candidates = result.indicators;
            renderMapping(candidates);
            status(candidates.length + ' indikator sumber tersedia pada tahun ' + result.context.year + '. Lengkapi pemetaan untuk preview.');
        } catch (error) { failed(error); }
        finally { setBusy(false); }
    });
    $('#syncqi-preview').on('click', async function () {
        if (busy) return;
        invalidate();
        const mapping = [];
        $('#syncqi-mappings > [data-source]').each(function () {
            const card = $(this);
            if (!card.find('[data-field="selected"]').prop('checked')) return;
            const row = {source: String(card.data('source'))};
            ['target','value','type','frequency','unit','direction'].forEach(key => { row[key] = card.find('[data-field="' + key + '"]').val() || ''; });
            mapping.push(row);
        });
        setBusy(true); loading('Menyiapkan preview sinkronisasi', 'Membandingkan sumber dengan data Infinite. Belum ada data yang disimpan.');
        try {
            plan = await request('preview', {...context(), mapping: JSON.stringify(mapping), replace: $('#syncqi-replace').prop('checked') ? '1' : '0', reactivate: $('#syncqi-reactivate').prop('checked') ? '1' : '0'});
            const totals = {insert: 0, update: 0, same: 0, conflict: 0};
            let blockedIndicators = 0;
            if ($.fn.DataTable.isDataTable('#syncqi-table')) $('#syncqi-table').DataTable().destroy();
            const body = $('#syncqi-table tbody').empty();
            const labels = {insert: 'Tambah', update: 'Perbarui', same: 'Sama', conflict: 'Konflik'};
            plan.items.forEach(item => {
                const details = $('<div>');
                if (item.operations.some(op => op.blocked)) {
                    blockedIndicators++;
                    details.append($('<div>', {class: 'alert alert-warning mb-3', text: 'Indikator ini memiliki data tujuan nonaktif dan tidak dapat dieksekusi. Centang Aktifkan kembali data tujuan nonaktif lalu buat preview ulang, atau lewati indikator ini untuk melanjutkan indikator lainnya.'}));
                    details.append($('<button>', {type: 'button', class: 'btn btn-sm btn-light-warning mb-3', 'data-skip-source': item.source, text: 'Lewati indikator ini'}));
                }
                if (item.frequencyChange) details.append($('<div>', {class: 'alert alert-warning mb-3', text: 'Frekuensi master yang kosong/tidak aktif akan dilengkapi menjadi ' + item.frequency + '. Master ini dipakai oleh ' + item.affectedAssignments + ' pengajuan aktif, termasuk unit/periode lain. Tinjau dampaknya sebelum eksekusi.'}));
                item.operations.forEach(op => {
                    totals[op.action]++;
                    const label = op.table.replace('dt01_qi_', '') + (op.where.bulan ? ' · ' + op.where.bulan : '') + (op.where.tanggal ? ' · ' + op.where.tanggal : '');
                    const block = $('<details>', {class: 'mb-2'});
                    const color = {insert: 'success', update: 'warning', same: 'info', conflict: 'danger'}[op.action];
                    block.append($('<summary>').html('<span class="badge badge-light-' + color + ' me-2">' + (op.blocked ? 'Nonaktif · diblokir' : (op.reactivating && op.action === 'update' ? 'Aktifkan kembali' : labels[op.action])) + '</span>' + escape(label)));
                    if (op.blocked) block.append($('<p>', {class: 'text-danger mb-2', text: 'Record tujuan nonaktif. Perubahan di bawah tidak akan dijalankan; opsi pembaruan nilai tidak mengaktifkan kembali record ini.'}));
                    const fields = Object.keys(op.changes);
                    if (!fields.length) block.append($('<p>', {class: 'text-muted mb-0', text: 'Tidak ada perubahan.'}));
                    fields.forEach(key => {
                        const change = op.changes[key];
                        block.append($('<div>', {class: 'border-top py-2'}).append($('<strong>').text(key), $('<div>', {class: 'text-muted text-break'}).text('Sebelum: ' + (change.before == null ? 'NULL' : change.before)), $('<div>', {class: 'text-break'}).text('Sesudah: ' + (change.after == null ? 'NULL' : change.after))));
                    });
                    details.append(block);
                });
                body.append($('<tr>').append($('<td>').text(item.name), $('<td>').text(item.targetName + ' / ' + item.frequency), $('<td>').append(details)));
            });
            $('#syncqi-summary').text(plan.items.length + ' indikator · ' + totals.insert + ' tambah · ' + totals.update + ' perbarui · ' + totals.same + ' sama · ' + totals.conflict + ' konflik. ' + (blockedIndicators ? blockedIndicators + ' indikator memiliki data nonaktif. Centang Aktifkan kembali data tujuan nonaktif lalu buat preview ulang, atau klik Lewati indikator ini.' : (totals.conflict ? 'Aktifkan pembaruan atau ubah pemetaan, lalu buat preview ulang.' : 'Periksa rincian sebelum eksekusi.')));
            $('#syncqi-preview-card').removeClass('d-none');
            $('#syncqi-execute').prop('disabled', totals.conflict > 0 || totals.insert + totals.update === 0);
            initDataTable('#syncqi-table', null, 10);
            status('Preview siap. Belum ada perubahan pada database.');
        } catch (error) { failed(error); }
        finally { setBusy(false); }
    });
    $('#syncqi-table').on('click', '[data-skip-source]', function () {
        if (busy) return;
        const source = String($(this).attr('data-skip-source'));
        $('#syncqi-mappings > [data-source]').each(function () {
            if (String($(this).attr('data-source')) === source) $(this).find('[data-field="selected"]').prop('checked', false);
        });
        invalidate();
        $('#syncqi-preview').trigger('click');
    });
    $('#syncqi-execute').on('click', async function () {
        if (busy || !plan) return;
        setBusy(true); $('#syncqi-execute').prop('disabled', true);
        const total = plan.items.length;
        Swal.fire({title: 'Sinkronisasi sedang berjalan', html: '<div class="report-progress"><p id="syncqi-progress-label">0 / ' + total + ' indikator</p><div class="progress report-progress-meter"><div id="syncqi-progress-bar" class="progress-bar" role="progressbar" aria-label="Progres sinkronisasi" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width:0%"></div></div></div>', customClass: {popup: 'report-progress-popup'}, allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false});
        let completed = 0;
        try {
            for (let index = 0; index < total; index++) {
                const result = await request('execute', {token: plan.token, index: String(index)});
                completed = result.completed;
                const percent = Math.round(completed / total * 100);
                $('#syncqi-progress-label').text(completed + ' / ' + total + ' indikator · ' + result.name);
                $('#syncqi-progress-bar').css('width', percent + '%').attr('aria-valuenow', percent);
            }
            status(completed + ' indikator selesai disinkronkan. Buat preview ulang untuk memeriksa hasil.');
            Swal.fire({icon: 'success', title: 'Sinkronisasi selesai', text: completed + ' indikator berhasil diproses.'});
        } catch (error) {
            failed(new Error(completed + ' dari ' + total + ' indikator telah selesai. ' + error.message + ' Buat preview ulang untuk melanjutkan.'));
        } finally { invalidate(); setBusy(false); }
    });
    (async function () {
        setBusy(true); loading('Menyiapkan sinkronisasi QI', 'Memuat unit, periode, dan master tujuan.');
        try {
            options = await request('options');
            fill($('#syncqi-source_unit'), options.sourceUnits);
            fill($('#syncqi-department'), options.departments);
            fill($('#syncqi-period'), options.periods);
            status('Pilih unit IMUT, unit Infinite, periode, dan PIC untuk memulai.');
        } catch (error) { failed(error); }
        finally { setBusy(false); }
    })();
})();
