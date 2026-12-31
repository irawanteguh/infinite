(function () {
    'use strict';
    const selector = '#dataraweklaim_table';
    if (!document.querySelector(selector)) {
        const form = document.querySelector('#review-filters');
        if (!form) return;
        setupCodingReferences(document.querySelector('#review-coding-references'));

        const reviewModal = document.getElementById('ek-review-modal');
        const reviewSyncState = {active:false};
        if (reviewModal) {
            let trigger = null;
            $(document).on('click.reviewDetail', '.ek-review-open', function () {
                    const button = this;
                    const row = reviewTable?.row(button.closest('tr')).data();
                    if (!row || !reviewPayload) return;
                    trigger = button;
                    reviewModal.querySelector('.modal-body').innerHTML = renderReviewDetail(row, reviewPayload);
                    bootstrap.Modal.getOrCreateInstance(reviewModal).show(button);
            });
            reviewModal.addEventListener('hidden.bs.modal', () => {
                $(reviewModal).find('.review-status-select.select2-hidden-accessible').select2('destroy');
                reviewModal.querySelector('.modal-body').replaceChildren();
                if (trigger?.isConnected) trigger.focus();
                trigger = null;
            });
        }
        let reviewRequest = null, reviewGeneration = 0, reviewTable = null;
        let reviewEndpoint = new URL(window.location.href);
        let reviewPayload = null;
        const fetchReview = async (data, callback) => {
            if (reviewSyncState.active && reviewTable) { callback({data:reviewTable.rows().data().toArray()}); return; }
            const generation = ++reviewGeneration;
            if (reviewRequest) reviewRequest.abort();
            let succeeded = false;
            $('#review-search').prop('disabled', true);
            try {
                const endpoint = new URL(reviewEndpoint);
                ['after','q','start','length'].forEach(key => endpoint.searchParams.delete(key));
                endpoint.searchParams.set('format', 'json');
                reviewRequest = $.ajax({url:endpoint.toString(), type:'GET', dataType:'json', timeout:60000,
                    beforeSend:xhr => showDataLoading('Menyiapkan Review E-Klaim', 'Memuat seluruh episode sesuai filter.', xhr)});
                const response = await reviewRequest;
                if (generation !== reviewGeneration) return;
                if (!Array.isArray(response.rows) || response.rows.length !== response.recordsFiltered ||
                    new Set(response.rows.map(row => row.sep)).size !== response.rows.length) {
                    throw new Error('Data Review belum lengkap atau berubah selama pemuatan. Silakan muat ulang.');
                }
                reviewPayload = response;
                document.querySelector('.ek-review .ek-panel [data-review-error]')?.remove();
                callback({data:response.rows});
                succeeded = true;
            } catch (error) {
                if (generation !== reviewGeneration) return;
                const failure = error instanceof Error ? error.message
                    : error.statusText === 'timeout' ? 'Pemuatan Review melewati batas waktu. Silakan coba kembali.'
                    : error.status === 0 ? 'Koneksi ke server terputus saat memuat Review. Periksa koneksi lalu muat ulang halaman.'
                    : 'Server belum dapat memuat Review (HTTP ' + error.status + '). Periksa sesi dan coba kembali.';
                reviewPayload = null;
                showReviewError(error.responseJSON?.message || failure);
                callback({data:[]});
            } finally {
                if (generation === reviewGeneration) {
                    reviewRequest = null;
                    $('#review-search').prop('disabled', !succeeded || reviewSyncState.active);
                }
            }
        };
        const showReviewError = message => {
            const panel = document.querySelector('.ek-review .ek-panel');
            if (!panel) return;
            let status = panel.querySelector('[data-review-error]');
            if (!status) { status = document.createElement('div'); status.className = 'ek-status is-error'; status.setAttribute('role', 'alert'); status.dataset.reviewError = ''; panel.prepend(status); }
            status.textContent = message;
        };
        const loadReview = (endpoint, updateUrl = true) => {
            endpoint.searchParams.delete('after');
            reviewEndpoint = endpoint;
            reviewTable?.search('');
            $('#review-search').val('');
            if (updateUrl) history.replaceState(null, '', endpoint.toString());
            reviewTable?.ajax.reload(null, true);
        };
        if (reviewModal) {
            reviewTable = initDataTable('#ek-review-table', '#review-search', 10, {
                serverSide:false, processing:false, ordering:false, deferRender:true,
                ajax:(data, callback) => { fetchReview(data, callback); }, columns:reviewTableColumns(), columnDefs:[{targets:8, searchable:false, orderable:false}],
                language:{emptyTable:'Belum ada hasil pemeriksaan untuk filter ini. Jalankan Automated Flag jika data belum diperiksa atau telah berubah.'}
            });
            form.addEventListener('submit', event => {
                event.preventDefault();
                if (reviewSyncState.active) return;
                const endpoint = new URL(form.action);
                endpoint.search = new URLSearchParams(new FormData(form)).toString();
                loadReview(endpoint);
            });
        }
        const reviewConfig = document.getElementById('review-status-config');
        let writingReview = false;
        const postReview = async (endpoint, data, showLoader = false) => {
            data[reviewConfig.dataset.csrfName] = reviewConfig.dataset.csrfHash;
            const token = response => {
                if (response?.csrfName && response?.csrfHash) {
                    reviewConfig.dataset.csrfName = response.csrfName;
                    reviewConfig.dataset.csrfHash = response.csrfHash;
                    const button = document.querySelector('#ek-sync');
                    if (button) {
                        button.dataset.csrfName = response.csrfName;
                        button.dataset.csrfHash = response.csrfHash;
                    }
                }
            };
            try {
                const response = await $.ajax({url:endpoint, type:'POST', dataType:'json', timeout:120000, data, beforeSend:xhr => { if (showLoader) showActionLoading('Menyimpan status review', 'Memperbarui status temuan terpilih.', xhr); }});
                token(response);
                if (response?.responseCode !== '00') throw new Error(response?.responseDesc || 'Respons pemeriksaan tidak valid.');
                return response.result;
            } catch (error) {
                token(error.responseJSON);
                throw new Error(error.responseJSON?.responseDesc || error.message || 'Koneksi terputus. Periksa hasil sebelum mencoba lagi.');
            }
        };
        if (reviewConfig) {
            $(document).on('change.reviewStatus', '#ek-review-modal .review-status-select', async function () {
                const control=this, previous=control.dataset.savedStatus;
                if (writingReview || reviewSyncState.active) { control.value=previous; $(control).trigger('change.select2'); return; }
                writingReview=true;
                control.disabled=true;
                const message=control.parentElement.querySelector('.review-status-message');
                message.textContent='Menyimpan…';
                try {
                    await postReview(reviewConfig.dataset.statusEndpoint,{finding_id:control.dataset.findingId,review_status:control.value},true);
                    control.dataset.savedStatus=control.value;
                    reviewTable.rows().data().each(row => {
                        row.findings.forEach(finding => { if (finding.finding_id === control.dataset.findingId) finding.review_status = control.value; });
                    });
                    message.textContent='Tersimpan';
                } catch (error) { control.value=previous; message.textContent=error.message; }
                finally { control.disabled=false; $(control).trigger('change.select2'); writingReview=false; }
            });
        }
        const reviewSyncButton = document.querySelector('#ek-sync');
        setupAutomatedFlag(reviewSyncButton, reviewSyncState, {
            year:() => $('#review-year').val() || form.elements.namedItem('year').value,
            controls:'#review-filters select,#review-filters button,#review-year,#review-search,.ek-panel .dataTables_length select,#ek-refresh,[data-bs-target="#modal_upload_txt_eklaim"]',
            isBlocked:() => writingReview,
            beforeStart:() => {
                if (reviewRequest) { ++reviewGeneration; reviewRequest.abort(); reviewRequest = null; }
                if (reviewConfig) {
                    reviewSyncButton.dataset.csrfName = reviewConfig.dataset.csrfName;
                    reviewSyncButton.dataset.csrfHash = reviewConfig.dataset.csrfHash;
                }
            },
            onToken:response => {
                if (reviewConfig) {
                    reviewConfig.dataset.csrfName = response.csrfName;
                    reviewConfig.dataset.csrfHash = response.csrfHash;
                }
            },
            onComplete:() => {
                if (reviewModal) {
                    const endpoint = new URL(window.location.href);
                    endpoint.searchParams.delete('after');
                    loadReview(endpoint);
                } else if (section) window.location.reload();
            }
        });
        const updateCategoryInfo = () => {
            const selected = $('#review-category').val() || '';
            document.querySelectorAll('[data-review-category]').forEach(card => {
                card.hidden = card.dataset.reviewCategory !== selected;
            });
            const general = document.querySelector('[data-review-category-all]');
            if (general) general.hidden = selected !== '';
        };
        $('#review-category').on('change', updateCategoryInfo);
        updateCategoryInfo();
        $('#review-filters select').on('change', () => form.requestSubmit());
        const section = document.querySelector('#review-trends');
        if (section) setupReviewTrends(section);
        return;
    }
    function reviewEscape(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    }
    function reviewText(value) { return value === null || value === undefined || value === '' ? '—' : reviewEscape(value); }
    function reviewDate(value) {
        const date = String(value || '').slice(0, 10);
        return /^\d{4}-\d{2}-\d{2}$/.test(date) ? date.split('-').reverse().join('.') : date || '—';
    }
    function reviewTableColumns() {
        const text = value => reviewText(value);
        return [
            {data:null, render:(value, type, row) => type === 'display'
                ? '<strong class="ek-patient">' + reviewText(row.sep) + '</strong><span class="ek-mrn">' + reviewText(row.nama_pasien) + '</span>'
                : String(row.sep || '') + ' ' + String(row.nama_pasien || ''), className:'ek-sep'},
            {data:'mrn', render:text, className:'ek-rm'},
            {data:'discharge_date', render:value => reviewEscape(reviewDate(value)), className:'ek-date'},
            {data:'ptd', render:(value, type) => {
                const label = String(value) === '1' ? 'Rawat inap' : String(value) === '2' ? 'Rawat jalan' : '—';
                return type === 'display' && label !== '—' ? '<span class="ek-service ek-service-' + (String(value) === '1' ? 'inpatient' : 'outpatient') + '">' + label + '</span>' : label;
            }},
            {data:'dpjp', render:text, className:'ek-dpjp'},
            {data:'los', render:text},
            {data:'inacbg', render:text},
            {data:'sl', render:(value, type) => type === 'display' && value !== null && value !== ''
                ? '<span class="badge badge-light-primary">' + reviewText(value) + '</span>' : reviewText(value)},
            {data:null, className:'text-end text-nowrap', render:(value, type) => type === 'display' ? '<button type="button" class="btn btn-sm btn-light-primary ek-review-open d-inline-flex align-items-center gap-2 text-nowrap" aria-haspopup="dialog" aria-controls="ek-review-modal"><i class="bi bi-eye" aria-hidden="true"></i><span>Detail</span></button>' : ''}
        ];
    }
    function renderReviewDetail(row, payload) {
        const text = reviewText, escape = reviewEscape;
        const lines = value => escape(value).replace(/\r?\n/g, '<br>');
        const nf = new Intl.NumberFormat('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2});
        const money = value => value === null || value === undefined || value === '' || !Number.isFinite(Number(value)) ? '—' : nf.format(Number(value));
        const field = (label, content, classes = '') => '<div class="ek-detail-field ' + classes + '"><dt>' + escape(label) + '</dt><dd>' + content + '</dd></div>';
        const heading = (title, icon) => '<h3 class="ek-detail-heading fs-6"><i class="bi ' + icon + '" aria-hidden="true"></i>' + title + '</h3>';
        const section = (title, icon, content) => '<section class="border-top pt-5 mt-5">' + heading(title, icon) + content + '</section>';
        const accordion = (id, title, content) => '<div class="accordion ek-trigger-accordion"><div class="accordion-item"><h5 class="accordion-header" id="' + escape(id) + '-heading"><button class="accordion-button collapsed fw-bold fs-7" type="button" data-bs-toggle="collapse" data-bs-target="#' + escape(id) + '" aria-expanded="false" aria-controls="' + escape(id) + '">' + title + '</button></h5><div class="accordion-collapse collapse" id="' + escape(id) + '" aria-labelledby="' + escape(id) + '-heading"><div class="accordion-body">' + content + '</div></div></div></div>';
        const fields = [['nama_pasien','Pasien'],['mrn','No. RM'],['sep','Nomor SEP'],['dpjp','DPJP'],['admission_date','Tanggal masuk'],['discharge_date','Tanggal pulang'],['inacbg','INA-CBG'],['sl','Severity'],['los','LOS (hari)'],['vent_hour','Ventilator (jam)'],['icu_indikator','Indikator ICU'],['icu_los','LOS ICU (hari)']];
        let html = '<div class="ek-detail my-2"><div class="d-flex flex-wrap gap-3 mb-4 text-muted fs-8"><span>Diperiksa: ' + text(row.checked_at) + '</span><span>Versi: ' + text(row.rule_version?.slice(0,12)) + '</span></div>';
        html += '<section aria-label="Data pasien dan episode">' + heading('Data pasien dan episode', 'bi-person-vcard') +
            '<dl class="row g-3 mb-0 ek-review-episode-fields">' + fields.map(([key,label]) => field(label,
                ['admission_date','discharge_date'].includes(key) ? escape(reviewDate(row[key])) : text(row[key]), 'col-6 col-md-3')).join('') + '</dl></section>';
        html += section('Diagnosis dan prosedur', 'bi-journal-medical', '<dl class="row g-3 mb-0 ek-review-code-fields">' +
            field('Diagnosis',text(row.diaglist), 'col-12 col-md-6') + field('Prosedur',text(row.proclist), 'col-12 col-md-6') + '</dl>');
        const flag = value => {
            const tone = {'Sama':'info','Lebih tinggi':'success','Lebih rendah':'danger'}[value];
            return tone ? '<span class="badge badge-light-' + tone + '">' + text(value) + '</span>' : text(value);
        };
        html += '<section class="ek-detail-tariffs"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h3 class="fs-6 fw-semibold mb-1">Perbandingan tarif</h3><p class="m-0 text-muted">Selisih dan flag berdasarkan hasil Automated Flag tersimpan.</p></div><div class="ek-detail-rs"><span>Tarif RS</span><strong>' + money(row.tarif_rs) + '</strong></div></div><div class="row g-3">';
        html += [['inacbg','INA-CBG','total_tarif'],['idrg','iDRG','idrg_total_tarif']].map(([key,label,tariff]) => '<div class="col-12 col-md-6"><div class="ek-detail-comparison h-100"><h4 class="fs-6 fw-semibold mb-3">' + label + '</h4><dl class="ek-detail-comparison-grid mb-0">' + field('Tarif',money(row[tariff])) + field('Selisih terhadap Tarif RS',money(row['selisih_' + key])) + field('Flag',flag(row['flag_' + key])) + '</dl></div></div>').join('') + '</div></section>';
        const tones = {data:'danger', koding:'warning', topup:'success', klinis:'info', klaim:'danger'};
        let findings = '<span class="badge badge-light-info mb-4">' + row.findings.length + ' temuan</span>';
        if (!row.findings.length) findings += '<div class="alert alert-info mb-0" role="status">Tidak ada temuan pada hasil pemeriksaan tersimpan yang masih berlaku.</div>';
        findings += '<ul class="list-unstyled row g-3 mb-0">' + row.findings.map(finding => {
            const guide = payload.guides[finding.rule_code];
            const catalog = finding.category === 'koding' && finding.rule_code.startsWith('auditkoding.');
            const reason = catalog ? String(finding.note || '').trim() || 'Rekomendasi belum dicantumkan pada hasil pemeriksaan tersimpan.' : guide.reason;
            let content = '<span class="badge badge-light-' + tones[finding.category] + ' align-self-start">' + text(payload.categories[finding.category]) + '</span>';
            if (!catalog) content += '<h4 class="fs-6 fw-semibold mb-0">' + text(finding.title) + '</h4>';
            content += '<div><span class="d-block fs-8 fw-semibold text-muted mb-1">Parameter yang diperiksa</span><p class="mb-0">' + text(payload.parameters[finding.category]) + '</p></div>';
            content += accordion('finding-reason-' + finding.finding_id, 'Alasan perlu ditinjau', '<ol class="mb-0 ps-5"><li>' + lines(reason) + '</li></ol>');
            if (finding.category === 'topup') content += '<div><span class="d-block fs-8 fw-semibold text-muted mb-1">Status entry saat pemeriksaan</span><p class="mb-0">' + text(finding.entry_status) + '</p></div>';
            if (!catalog) content += '<div class="border-top pt-3"><span class="d-block fs-8 fw-semibold text-muted mb-1">Catatan hasil pemeriksaan</span><p class="mb-0">' + lines(finding.note) + '</p></div>';
            const actions = (catalog ? '<li class="mb-2">' + lines(finding.title) + '</li>' : '') + guide.actions.map(action => '<li class="mb-2">' + text(action) + '</li>').join('');
            content += accordion('finding-actions-' + finding.finding_id, 'Tindak lanjut', '<ol class="mb-0 ps-5">' + actions + '</ol>');
            content += '<div class="d-flex flex-wrap align-items-center gap-2 border-top pt-3"><label class="fs-8" for="review-status-' + escape(finding.finding_id) + '">Status review</label><select class="form-select form-select-sm w-auto review-status-select" data-control="select2" data-hide-search="true" data-dropdown-parent="#ek-review-modal" id="review-status-' + escape(finding.finding_id) + '" data-finding-id="' + escape(finding.finding_id) + '" data-saved-status="' + escape(finding.review_status) + '">' + Object.entries(payload.statuses).map(([value,label]) => '<option value="' + escape(value) + '"' + (value === finding.review_status ? ' selected' : '') + '>' + text(label) + '</option>').join('') + '</select><span class="review-status-message fs-8" role="status" aria-live="polite"></span></div>';
            return '<li class="col-12 col-lg-6"><article class="ek-review-finding border rounded bg-white p-4 h-100">' + content + '</article></li>';
        }).join('') + '</ul>';
        html += section('Temuan dan tindak lanjut', 'bi-clipboard-check', findings);
        const history = payload.history[row.sep] || [];
        if (history.length) html += section('Riwayat BAHV', 'bi-clock-history', '<ul class="mb-0">' + history.map(entry => '<li>' + text(String(entry.verified_at || '').slice(0,10)) + ' · ' + text(entry.status) + ' · ' + text(entry.reason) + (String(entry.verification_note || '').trim() ? '<div class="text-muted">' + text(entry.verification_note) + '</div>' : '') + '</li>').join('') + '</ul>');
        return html + '</div>';
    }
    function setupAutomatedFlag(syncButton, syncState, options) {
        const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        const numeric = value => Number.isFinite(Number(value)) ? Number(value) : 0;
        if (syncButton) syncButton.addEventListener('click', async () => {
            if (syncState.active || (options.isBlocked && options.isBlocked())) return;
            const year = String(options.year() || '');
            if (!/^[0-9]{4}$/.test(year)) {
                await Swal.fire({icon:'warning', titleText:'Pilih tahun pemeriksaan temuan yang valid.'});
                return;
            }
            if (options.beforeStart) options.beforeStart();
            syncState.active = true;
            const choice = await Swal.fire({
                titleText:'Automated Flag · Tahun ' + year,
                width:'min(760px, calc(100vw - 32px))',
                html:'<p>Tarif dan temuan mengikuti tahun ' + year + ' serta status pilihan pada rumah sakit akun. Temuan juga dibatasi provider akun. Belum diproses mencakup episode tanpa hasil pemeriksaan atau hasil kedaluwarsa. Sudah diproses mencakup hasil yang masih berlaku. Filter bulan, layanan, dan kategori tidak membatasi proses. Data tanpa tanggal pulang tidak masuk tahun terpilih.</p><div class="app-filter-options ek-sync-options" role="group" aria-label="Cakupan Automated Flag">' +
                    [['unsynced','Belum diproses'],['synced','Sudah diproses'],['all','Semua baris']].map(([value,label]) =>
                        '<button type="button" class="btn btn-sm app-filter-option" data-sync-selection="' + value + '" aria-pressed="' + (value === 'unsynced') + '">' + label + '</button>').join('') + '</div>',
                showCancelButton:true, confirmButtonText:'Mulai Automated Flag', cancelButtonText:'Batal',
                buttonsStyling:false,
                customClass:{popup:'ek-sync-choice', confirmButton:'btn btn-primary', cancelButton:'btn btn-light-primary ms-3'},
                didOpen:popup => {
                    popup.querySelectorAll('[data-sync-selection]').forEach(button => {
                        button.addEventListener('click', () => {
                            popup.querySelectorAll('[data-sync-selection]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
                        });
                    });
                },
                preConfirm:() => Swal.getPopup().querySelector('[data-sync-selection][aria-pressed="true"]').dataset.syncSelection
            });
            if (!choice.isConfirmed) { syncState.active = false; return; }
            const controls = $(options.controls);
            const disabled = controls.toArray().map(control => control.disabled);
            const data = {selection:choice.value, year};
            const selectionLabels = {unsynced:'Hanya baris belum diproses', synced:'Hanya baris sudah diproses', all:'Semua baris'};
            const updateToken = response => {
                if (response?.csrfName && response?.csrfHash) {
                    syncButton.dataset.csrfName = response.csrfName;
                    syncButton.dataset.csrfHash = response.csrfHash;
                    if (options.onToken) options.onToken(response);
                }
            };
            let succeeded = false;
            syncState.active = true;
            controls.prop('disabled', true);
            syncButton.disabled = true;
            syncButton.setAttribute('aria-busy', 'true');
            syncButton.querySelector('span').textContent = 'Automated Flag · Memproses…';
            $('#ek-sync-status').removeClass('is-error').text('Memperbarui flag tarif dan hasil temuan tahun ' + year + '…');
            const send = async extra => {
                const payload = {...data, ...extra};
                payload[syncButton.dataset.csrfName] = syncButton.dataset.csrfHash;
                try {
                    const response = await $.ajax({url:syncButton.dataset.endpoint, type:'POST', dataType:'json', timeout:120000, data:payload});
                    updateToken(response);
                    if (response?.responseCode !== '00') throw new Error(response?.responseDesc || 'Respons tidak valid.');
                    return response;
                } catch (error) {
                    updateToken(error.responseJSON);
                    throw new Error(error.responseJSON?.responseDesc || error.message || 'Koneksi terputus. Periksa hasil sebelum menjalankan Automated Flag lagi.');
                }
            };
            (async () => {
                let processed = 0, updated = 0, reviewed = 0, computed = 0, stopRequested = false;
                await Swal.fire({
                    titleText:'Automated Flag · ' + selectionLabels[data.selection],
                    width:'min(560px, calc(100vw - 32px))',
                    customClass:{popup:'report-progress-popup', confirmButton:'btn btn-primary'},
                    buttonsStyling:false,
                    allowOutsideClick:false, allowEscapeKey:false, showConfirmButton:false,
                    html:'<div class="report-progress"><div class="report-progress-step is-current"><span class="report-progress-icon"><span class="spinner-border spinner-border-sm"></span></span><span data-sync-stage>Menyiapkan cakupan data</span></div></div><div class="text-center mt-3" data-sync-count role="status" aria-live="polite">Menghitung jumlah baris…</div><div class="progress report-progress-meter mt-3"><div class="progress-bar" data-sync-bar role="progressbar" aria-label="Progres Automated Flag" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width:0%"></div></div><div class="mt-4"><button type="button" class="btn btn-danger" data-sync-stop>Force Stop</button><p class="small text-muted mt-3 mb-0" data-sync-stop-note>Berhenti setelah batch aktif selesai. Hasil yang sudah tersimpan tetap dipertahankan.</p></div>',
                    didOpen:async () => {
                        const popup = Swal.getPopup();
                        const stopButton = popup.querySelector('[data-sync-stop]');
                        stopButton.addEventListener('click', () => {
                            stopRequested = true;
                            stopButton.disabled = true;
                            stopButton.textContent = 'Menghentikan…';
                            popup.querySelector('[data-sync-stop-note]').textContent = 'Permintaan berhenti diterima. Menunggu respons aktif; tidak ada batch berikutnya yang dikirim.';
                        });
                        try {
                            const {plan, reviewPlan} = await send({mode:'plan'});
                            if (!Array.isArray(plan) || !Array.isArray(reviewPlan)) throw new Error('Cakupan tidak valid.');
                            if (reviewPlan.some(job => String(job.year) !== year)) throw new Error('Tahun temuan tidak sesuai pilihan.');
                            const tariffTotal = plan.reduce((sum, batch) => sum + Number(batch.total), 0);
                            const reviewTotal = reviewPlan.reduce((sum, batch) => sum + Number(batch.total), 0);
                            const total = tariffTotal + reviewTotal;
                            const render = () => {
                                const percent = total ? Math.min(100, Math.round((processed + reviewed) / total * 100)) : 100;
                                popup.querySelector('[data-sync-count]').textContent = 'Tarif: ' + nf.format(processed) + '/' + nf.format(tariffTotal) + ' baris · Temuan: ' + nf.format(reviewed) + '/' + nf.format(reviewTotal) + ' episode (' + percent + '%)';
                                const bar = popup.querySelector('[data-sync-bar]');
                                bar.style.width = percent + '%'; bar.setAttribute('aria-valuenow', String(percent));
                            };
                            render();
                            for (const batch of plan) {
                                if (stopRequested) break;
                                popup.querySelector('[data-sync-stage]').textContent = batch.day === 'undated' ? 'Memproses baris tanpa tanggal pulang' : 'Memproses tanggal pulang ' + batch.day;
                                const response = await send({day:batch.day});
                                processed += Number(batch.total); updated += numeric(response.updated); render();
                            }
                            for (const job of reviewPlan) {
                                if (stopRequested) break;
                                let after = '';
                                do {
                                    if (stopRequested) break;
                                    popup.querySelector('[data-sync-stage]').textContent = 'Memeriksa temuan tahun ' + job.year;
                                    const response = await send({mode:'review', year:String(job.year), after});
                                    if (!response.review) throw new Error('Respons pemeriksaan temuan tidak valid.');
                                    reviewed += numeric(response.review.processed);
                                    computed += numeric(response.review.computed);
                                    render();
                                    if (!response.review.next) break;
                                    if (response.review.next === after) throw new Error('Cursor temuan tidak bergerak. Jalankan Automated Flag kembali.');
                                    after = response.review.next;
                                } while (true);
                            }
                            succeeded = !stopRequested;
                            popup.querySelector('[data-sync-stage]').textContent = stopRequested ? 'Automated Flag dihentikan oleh pengguna' : 'Automated Flag selesai';
                            popup.querySelector('.report-progress-step').classList.replace('is-current', 'is-complete');
                            popup.querySelector('.report-progress-icon').innerHTML = stopRequested ? '<i class="bi bi-stop-fill" aria-hidden="true"></i>' : '<i class="bi bi-check-lg" aria-hidden="true"></i>';
                            $('#ek-sync-status').text((stopRequested ? 'Automated Flag dihentikan. ' : 'Automated Flag selesai. ') + nf.format(updated) + ' baris tarif diperbarui; ' + nf.format(reviewed) + ' episode ditinjau sistem, ' + nf.format(computed) + ' diperiksa ulang.');
                        } catch (error) {
                            popup.querySelector('[data-sync-stage]').textContent = 'Proses terhenti: ' + error.message;
                            $('#ek-sync-status').addClass('is-error').text('Automated Flag terhenti setelah ' + nf.format(processed) + ' baris tarif dan ' + nf.format(reviewed) + ' episode temuan. ' + error.message);
                        } finally {
                            stopButton.remove();
                            popup.querySelector('[data-sync-stop-note]').textContent = stopRequested ? 'Batch yang sudah selesai tetap tersimpan. Automated Flag dapat dijalankan kembali.' : '';
                            // SweetAlert re-renders HTML on update: preserve the completed progress.
                            Swal.update({showConfirmButton:true, confirmButtonText:'Tutup', html:popup.querySelector('.swal2-html-container').innerHTML});
                            Swal.hideLoading();
                        }
                    }
                });
                syncState.active = false;
                controls.each((index, control) => { control.disabled = disabled[index]; });
                syncButton.disabled = false;
                syncButton.setAttribute('aria-busy', 'false');
                syncButton.querySelector('span').textContent = 'Automated Flag';
                options.onComplete();
            })();
        });
    }
    function setupCodingReferences(section) {
        if (!section) return;
        const search = section.querySelector('input[type="search"]');
        const searchForm = section.querySelector('[data-coding-search-form]');
        const status = section.querySelector('[data-coding-status]');
        const results = section.querySelector('[data-coding-results]');
        const pagination = section.querySelector('[data-coding-pagination]');
        const previous = section.querySelector('[data-coding-prev]');
        const next = section.querySelector('[data-coding-next]');
        const retry = section.querySelector('[data-coding-retry]');
        const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
        let references = null, loading = false, page = 0;
        const render = () => {
            const term = search.value.trim().toLocaleLowerCase('id-ID');
            const matches = references.filter(rule => [rule.primary, rule.secondary, rule.procedure, rule.description, rule.recommendation]
                .some(value => value.toLocaleLowerCase('id-ID').includes(term)));
            const pages = Math.ceil(matches.length / 10);
            page = Math.max(0, Math.min(page, pages - 1));
            status.textContent = matches.length + ' dari ' + references.length + ' referensi' + (matches.length ? '.' : '. Tidak ada referensi yang cocok.');
            results.innerHTML = matches.slice(page * 10, page * 10 + 10).map(rule => {
                const id = 'coding-reference-' + rule.number;
                const fields = [['Diagnosis utama', rule.primary], ['Diagnosis sekunder', rule.secondary], ['Prosedur', rule.procedure]]
                    .map(([label, value]) => '<dt class="fw-semibold mt-2">' + label + '</dt><dd class="mb-0">' + (value ? escape(value.split(';').join(', ')) : 'Tidak dibatasi oleh parameter ini.') + '</dd>').join('');
                return '<div class="accordion-item"><h5 class="accordion-header" id="' + id + '-heading"><button class="accordion-button collapsed fw-bold fs-7" type="button" data-bs-toggle="collapse" data-bs-target="#' + id + '" aria-expanded="false" aria-controls="' + id + '">' + escape(rule.number + '. ' + (rule.description || 'Deskripsi belum dicantumkan.')) + '</button></h5>' +
                    '<div class="accordion-collapse collapse" id="' + id + '" aria-labelledby="' + id + '-heading"><div class="accordion-body"><dl class="mb-3">' + fields + '</dl><strong class="d-block mb-1">Rekomendasi katalog</strong><p class="mb-0">' + (rule.recommendation ? escape(rule.recommendation).replace(/\n/g, '<br>') : 'Rekomendasi belum dicantumkan dalam katalog; tinjau deskripsi aturan dan dokumentasi episode.') + '</p>' +
                    (!rule.active ? '<p class="text-muted mt-3 mb-0">Entri ini tidak dievaluasi karena diagnosis utama dan prosedur sama-sama tidak ditentukan.</p>' : '') + '</div></div></div>';
            }).join('');
            pagination.hidden = pages <= 1;
            previous.disabled = page === 0;
            next.disabled = page + 1 >= pages;
            section.querySelector('[data-coding-page]').textContent = pages ? 'Halaman ' + (page + 1) + ' dari ' + pages : '';
        };
        const load = async () => {
            if (loading || references) return;
            loading = true;
            retry.hidden = true;
            status.textContent = 'Memuat referensi Audit Koding…';
            try {
                const response = await $.ajax({url:section.dataset.endpoint, type:'GET', dataType:'json', timeout:45000,
                    beforeSend:xhr => showDataLoading('Memuat referensi Audit Koding', 'Menyiapkan parameter dan rekomendasi katalog.', xhr)});
                if (!Array.isArray(response.references)) throw new Error('Invalid reference response');
                references = response.references;
                search.disabled = false;
                searchForm.querySelector('button').disabled = false;
                render();
            } catch (error) {
                status.textContent = 'Referensi Audit Koding belum dapat dimuat. Silakan coba kembali.';
                retry.hidden = false;
            } finally { loading = false; }
        };
        section.addEventListener('show.bs.collapse', event => { if (event.target === section) load(); });
        retry.addEventListener('click', load);
        searchForm.addEventListener('submit', event => { event.preventDefault(); if (references) { page = 0; render(); } });
        search.addEventListener('input', () => { if (references) { page = 0; render(); } });
        previous.addEventListener('click', () => { --page; render(); });
        next.addEventListener('click', () => { ++page; render(); });
    }
    function setupReviewTrends(section) {
        const status = section.querySelector('#review-trend-status');
        const chartGrid = section.querySelector('#review-trend-charts');
        const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const number = new Intl.NumberFormat('id-ID');
        const currentMonth = Number(section.dataset.currentMonth);

        const loadTrends = async () => {
            status.textContent = 'Memuat tren hasil pemeriksaan tersimpan…';
            const counts = Array.from({length:12}, () => ({}));
            const endpoint = new URL(section.dataset.endpoint);
            endpoint.searchParams.set('year', section.dataset.year);
            endpoint.searchParams.set('service', section.dataset.service);
            try {
                const {months} = await $.ajax({
                    url:endpoint.toString(), type:'GET', dataType:'json', cache:false, timeout:45000,
                    beforeSend:xhr => showDataLoading('Menyiapkan tren Review E-Klaim', 'Memuat tren temuan sesuai periode dan layanan terpilih.', xhr)
                });
                if (!months || typeof months !== 'object') throw new Error('Hasil tren tidak valid.');
                for (let month = 1; month <= 12; month++) {
                    counts[month - 1] = months[month] || {};
                }

                const last = counts.reduce((latest, month, index) => month.episodes ? index : latest, -1);
                if (last < 0) {
                    status.textContent = 'Belum ada pemeriksaan tersimpan untuk tahun dan layanan ini. Jalankan Automated Flag pada Data E-Klaim.';
                    return;
                }

                chartGrid.hidden = false;
                const monthLabels = labels.map((label, index) => index + 1 === currentMonth ? label + '*' : label);
                for (const el of chartGrid.querySelectorAll('[data-trend-category]')) {
                    const key = el.dataset.trendCategory;
                    const values = counts.map(month => month.episodes ? (month[key] || 0) : null);
                    const change = chartGrid.querySelector('[data-trend-change="' + key + '"]');
                    if (last > 0 && values[last - 1] !== null) {
                        const delta = values[last] - values[last - 1];
                        const direction = delta < 0 ? 'Turun ' + number.format(-delta)
                            : delta > 0 ? 'Naik ' + number.format(delta) : 'Tetap';
                        change.textContent = labels[last - 1] + ' → ' + monthLabels[last] + ' · ' + direction
                            + ' (' + number.format(values[last - 1]) + ' → ' + number.format(values[last]) + ' SEP)';
                    } else {
                        change.textContent = 'Belum ada dua bulan berurutan untuk dibandingkan.';
                    }

                    const available = values.map((value, index) => value === null ? null
                        : monthLabels[index] + ' ' + number.format(value) + ' SEP').filter(Boolean);
                    el.replaceChildren();
                    el.setAttribute('aria-label', available.join(', '));
                    if (typeof ApexCharts === 'undefined') {
                        el.textContent = available.join(' · ');
                        continue;
                    }
                    const chart = new ApexCharts(el, {
                        chart:{type:'bar', height:200, toolbar:{show:false}, animations:{enabled:false}, fontFamily:'inherit'},
                        series:[{name:'SEP dengan temuan', data:values}],
                        xaxis:{categories:monthLabels}, yaxis:{min:0, decimalsInFloat:0, forceNiceScale:true},
                        colors:['#087e82'], plotOptions:{bar:{borderRadius:3}}, dataLabels:{enabled:false},
                        noData:{text:'Tidak ada data'}
                    });
                    await chart.render();
                }
                status.textContent = currentMonth ? '* Bulan berjalan. Data masih dapat bertambah.' : '';
            } catch (error) {
                chartGrid.hidden = true;
                status.textContent = 'Tren gagal dimuat. Muat ulang halaman untuk mencoba kembali.';
            }
        };
        loadTrends();
    }

    const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const currency = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const numeric = value => Number.isFinite(Number(value)) ? Number(value) : 0;
    const money = value => value === null || value === undefined || value === '' || !Number.isFinite(Number(value))
        ? '—' : 'Rp ' + currency.format(Number(value));
    const text = value => esc(value || '—');
    const codes = value => value ? esc(value).split(';').join(', ') : '—';
    let request = null, generation = 0, tableApi = null, refreshSummary = false;
    let pageCache = null;
    const syncState = {active:false};
    const syncButton = document.querySelector('#ek-sync');
    const status = (message, error = false) => $('#ek-status').text(message).toggleClass('is-error', error);

    function summary(value) {
        [['cbg', 'total_tarif'], ['idrg', 'idrg_total_tarif']].forEach(([id, key]) => {
            const difference = value ? numeric(value[key]) - numeric(value.tarif_rs) : 0;
            $('#ek-' + id + '-difference')
                .text(value ? 'Selisih terhadap tarif RS ' + (difference > 0 ? '+' : '') + money(difference) : '')
                .toggleClass('is-negative', !!value && difference < 0)
                .toggleClass('is-positive', !!value && difference > 0);
        });
        $('#ek-count').text(value ? nf.format(numeric(value.episodes)) : '—');
        [['hospital','tarif_rs'],['cbg','total_tarif'],['idrg','idrg_total_tarif']].forEach(([id, key]) => $('#ek-' + id).text(value ? money(value[key]) : '—'));
    }

    function service(row) {
        return String(row.ptd) === '1' ? '<span class="ek-service ek-service-inpatient">Rawat inap</span>' : String(row.ptd) === '2' ? '<span class="ek-service ek-service-outpatient">Rawat jalan</span>' : '—';
    }

    function difference(value) {
        return value === null || value === undefined ? '—'
            : (Number(value) > 0 ? '+' : '') + money(value);
    }

    function flag(value) {
        const tones = {'Sama':'info', 'Lebih tinggi':'success', 'Lebih rendah':'danger'};
        return Object.prototype.hasOwnProperty.call(tones, value)
            ? '<span class="badge badge-light-' + tones[value] + '">' + esc(value) + '</span>'
            : '<span class="text-muted">Belum tersedia</span>';
    }

    function details(row, index) {
        const field = (label, value) => '<div class="ek-detail-field"><dt>' + label + '</dt><dd>' + value + '</dd></div>';
        return '<div class="ek-detail" id="ek-detail-' + index + '"><div class="ek-detail-heading"><i class="bi bi-file-earmark-medical" aria-hidden="true"></i> Rincian episode · ' + text(row.nama_pasien) + '</div><dl class="ek-detail-grid">' +
            field('Nomor SEP', text(row.sep)) + field('Nomor kartu', text(row.nokartu)) + field('Nomor rekam medis', text(row.mrn)) + field('DPJP', text(row.dpjp)) +
            field('Tanggal masuk', text(row.admission_date)) + field('Tanggal pulang', text(row.discharge_date)) + field('Lama perawatan (LOS)', esc(row.los ?? '—') + ' hari') + field('Jenis layanan', service(row)) +
            field('Diagnosis', codes(row.diaglist)) + field('Prosedur', codes(row.proclist)) + '</dl>' +
            '<section class="ek-detail-tariffs" aria-label="Perbandingan tarif"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">' +
            '<div><h3 class="fs-6 fw-semibold mb-1">Perbandingan tarif</h3><p class="m-0">Selisih masing-masing tarif terhadap Tarif RS, berdasarkan hasil Automated Flag tersimpan.</p></div>' +
            '<div class="ek-detail-rs"><span>Tarif RS</span><strong>' + money(row.tarif_rs) + '</strong></div></div>' +
            '<div class="row g-3">' + [['INA-CBG', row.total_tarif, row.selisih_inacbg, row.flag_inacbg], ['iDRG', row.idrg_total_tarif, row.selisih_idrg, row.flag_idrg]].map(([name, tariff, gap, status]) =>
                '<div class="col-12 col-md-6"><div class="ek-detail-comparison h-100"><h4 class="fs-6 fw-semibold mb-3">' + name + '</h4>' +
                '<dl class="ek-detail-comparison-grid mb-0">' + field('Tarif', money(tariff)) + field('Selisih terhadap Tarif RS', difference(gap)) + field('Flag', flag(status)) +
                '</dl></div></div>').join('') + '</div></section></div>';

    }

    function loadPage(data, callback) {
        const current = ++generation;
        if (request) request.abort();
        const period = $('#selectperiode').val();
        const selectedService = $('#ek-service').val() || '';
        const serviceLabel = selectedService === '1' ? 'Rawat inap' : selectedService === '2' ? 'Rawat jalan' : 'Semua layanan';
        const key = JSON.stringify([period, selectedService, $('#ek-month').val() || '', $('#ek-flag-inacbg').val() || '', $('#ek-flag-idrg').val() || '', data.search, data.order, data.length]);
        const start = Number(data.start), length = Number(data.length);
        if (!refreshSummary && pageCache && pageCache.key === key &&
            Date.now() - pageCache.time < 120000 && start >= pageCache.start &&
            start + length <= pageCache.end) {
            const response = {...pageCache.response, draw:data.draw,
                data:pageCache.response.data.slice(start - pageCache.start, start - pageCache.start + length)};
            request = null;
            $(selector).attr('aria-busy', 'false');
            $('#ek-refresh').prop('disabled', false);
            $('#ek-sync').prop('disabled', syncState.active);
            summary(response.summary);
            callback(response);
            return;
        }
        const batchStart = Math.floor(start / 100) * 100;
        const fresh = refreshSummary;
        refreshSummary = false;
        $('#ek-refresh').prop('disabled', true);
        $('#ek-sync').prop('disabled', true);
        $(selector).attr('aria-busy', 'true');
        status('');
        request = $.ajax({
            beforeSend: xhr => showDataLoading('Menyiapkan Data E-Klaim', 'Memuat rincian data E-Klaim.', xhr),
            url:url + 'ur/dataeklaim/dataraweklaim', type:'POST', dataType:'json', timeout:90000,
            data:Object.assign({}, data, {start:batchStart, length:100, selectperiode:period, service:selectedService, month:$('#ek-month').val() || '', flag_inacbg:$('#ek-flag-inacbg').val() || '', flag_idrg:$('#ek-flag-idrg').val() || '', refreshSummary:fresh ? '1' : '0'}),
            success:function(response) {
                if (current !== generation) return;
                if (!response || response.responseCode !== '00' || !Array.isArray(response.data)) {
                    fail('Respons data tidak dapat dibaca. Silakan muat ulang.'); return;
                }
                summary(response.summary);
                status('');
                pageCache = {key, start:batchStart, end:batchStart + 100, time:Date.now(), response};
                callback({...response, draw:data.draw, data:response.data.slice(start - batchStart, start - batchStart + length)});
            },
            error:function(xhr, state) {
                if (state === 'abort' || current !== generation) return;
                const message = xhr.responseJSON?.responseDesc || (state === 'timeout' ? 'Pemuatan data terlalu lama. Silakan coba muat ulang.' : xhr.status === 200 ? 'Sesi atau respons server tidak valid. Silakan masuk kembali.' : 'Gagal memuat data. Silakan coba muat ulang.');
                fail(message);
            },
            complete:function() {
                if (current !== generation) return;
                $(selector).attr('aria-busy', 'false');
                $('#ek-refresh').prop('disabled', false);
                $('#ek-sync').prop('disabled', syncState.active);
                request = null;
            }
        });
        function fail(message) {
            summary(null); refreshSummary = false;
            status(message, true);
            callback({draw:data.draw,recordsTotal:0,recordsFiltered:0,data:[]});
        }
    }

    function load(refresh = false) {
        if (syncState.active) return;
        refreshSummary = refresh === true;
        pageCache = null;
        summary(null);
        if (tableApi) { tableApi.ajax.reload(null, true); return; }
        tableApi = initDataTable(selector, '#searchtable', 10, {
            serverSide:true, processing:false, deferRender:true, searchDelay:400,
            lengthMenu:[10,25,50,100], ordering:false,
            dom:"<'ek-datatable-scroll't><'app-table-footer'<'app-table-meta'li>p>",
            ajax:loadPage,
            initComplete:function() {
                $(this.api().table().container()).find('.ek-datatable-scroll').attr({tabindex:0,role:'region','aria-label':'Tabel e-klaim, geser untuk melihat seluruh kolom'});
            },
            columns:[
                {data:null,render:(value,type,row,meta)=>meta.settings._iDisplayStart + meta.row + 1},
                {data:'nama_pasien',render:value=>'<span class="ek-patient">' + text(value) + '</span>'},
                {data:'sep',className:'ek-sep',render:value=>text(value)},
                {data:'discharge_date',className:'ek-date',render:value=>text(value)},
                {data:null,render:(value,type,row)=>service(row)},
                {data:'tarif_rs',className:'text-end',render:value=>money(value)},
                {data:null,className:'text-end',searchable:false,orderable:false,render:(value,type,row,meta)=>'<button type="button" class="btn btn-sm btn-light-primary ek-toggle" aria-haspopup="dialog" aria-controls="ek-detail-modal" aria-label="Lihat rincian ' + text(row.nama_pasien) + '"><i class="bi bi-eye" aria-hidden="true"></i><span>Detail</span></button>'}
            ],
            language:{emptyTable:'Belum ada data pada periode ini.',zeroRecords:'Tidak ada data yang sesuai pencarian.',processing:'Memuat data…'}
        });
    }
    $(selector).on('click', '.ek-toggle', function () {
        if (!tableApi) return;
        const button = $(this), row = tableApi.row(button.closest('tr'));
        if (!row.data()) return;
        const modalElement = document.getElementById('ek-detail-modal');
        if (!modalElement) return;
        modalElement.querySelector('.modal-body').innerHTML = details(row.data(), row.index());
        modalElement._detailTrigger = this;
        bootstrap.Modal.getOrCreateInstance(modalElement).show(this);

    });
    document.getElementById('ek-detail-modal')?.addEventListener('hidden.bs.modal', event => {
        event.target.querySelector('.modal-body').replaceChildren();
        if (event.target._detailTrigger?.isConnected) event.target._detailTrigger.focus();
        event.target._detailTrigger = null;
    });
    if ($.fn.select2) {
        $('#selectperiode,#ek-service,#ek-month,#ek-flag-inacbg,#ek-flag-idrg').each(function () {
            const control = $(this);
            if (!control.data('select2')) {
                control.select2({width: '100%', minimumResultsForSearch: Infinity});
            }
        });
    }
    window.dataraweklaim = load;
    $('#selectperiode,#ek-service,#ek-month,#ek-flag-inacbg,#ek-flag-idrg').on('change', () => {
        $('#ek-sync-status').empty().removeClass('is-error');
        load();
    });
    $('#ek-refresh').on('click', () => load(true));
    setupAutomatedFlag(syncButton, syncState, {
        year:() => $('#selectperiode').val(),
        controls:'#selectperiode,#ek-service,#ek-month,#ek-flag-inacbg,#ek-flag-idrg,#searchtable,[data-bs-target="#modal_upload_txt_eklaim"]',
        onComplete:() => { pageCache = null; load(true); }
    });
    if (syncButton && window.location.hash === '#automated-flag') queueMicrotask(() => syncButton.click());
    const reviewLink = document.querySelector('#ek-review-link');
    if (reviewLink) {
        const reviewUrl = new URL(reviewLink.href);
        const updateReviewLink = () => {
            reviewUrl.search = new URLSearchParams({
                year: $('#selectperiode').val() || '',
                month: $('#ek-month').val() || '',
                service: $('#ek-service').val() || ''
            }).toString();
            reviewLink.href = reviewUrl.toString();
        };
        $('#selectperiode,#ek-service,#ek-month').on('change', updateReviewLink);
        updateReviewLink();
    }
    load();
})();
