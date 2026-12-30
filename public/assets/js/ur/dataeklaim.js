(function () {
    'use strict';
    const selector = '#dataraweklaim_table';
    if (!document.querySelector(selector)) {
        const form = document.querySelector('#review-filters');
        if (!form) return;

        const reviewModal = document.getElementById('ek-review-modal');
        if (reviewModal) {
            let trigger = null;
            $(document).on('click.reviewDetail', '.ek-review-open', function () {
                    const button = this;
                    const template = document.getElementById(button.dataset.reviewTemplate);
                    if (!template) return;
                    trigger = button;
                    reviewModal.querySelector('.modal-body').replaceChildren(template.content.cloneNode(true));
                    bootstrap.Modal.getOrCreateInstance(reviewModal).show(button);
            });
            reviewModal.addEventListener('hidden.bs.modal', () => {
                reviewModal.querySelector('.modal-body').replaceChildren();
                if (trigger?.isConnected) trigger.focus();
                trigger = null;
            });
        }
        let reviewRequest = null, reviewGeneration = 0;
        const loadReview = (endpoint, updateUrl = true) => {
            const generation = ++reviewGeneration;
            if (reviewRequest) reviewRequest.abort();
            reviewRequest = $.ajax({
                url:endpoint.toString(), type:'GET', dataType:'html', timeout:60000,
                beforeSend:xhr => showDataLoading('Menyiapkan Review E-Klaim', 'Memuat episode dan temuan sesuai filter terpilih.', xhr),
                success:html => {
                    if (generation !== reviewGeneration) return;
                    const parsed = new DOMParser().parseFromString(html, 'text/html');
                    const panel = parsed.querySelector('.ek-review .ek-panel');
                    const current = document.querySelector('.ek-review .ek-panel');
                    if (!panel || !current) { showReviewError('Respons tidak valid. Periksa sesi lalu muat ulang halaman.'); return; }
                    current.replaceWith(document.importNode(panel, true));
                    if (updateUrl) history.replaceState(null, '', endpoint.toString());
                },
                error:(xhr, state) => {
                    if (state !== 'abort' && generation === reviewGeneration) {
                        const parsed = new DOMParser().parseFromString(xhr.responseText || '', 'text/html');
                        const message = parsed.querySelector('.ek-review .ek-status[role="alert"]')?.textContent;
                        showReviewError(message || 'Review belum dapat dimuat. Ubah filter atau muat ulang halaman untuk mencoba kembali.');
                    }
                },
                complete:() => { if (generation === reviewGeneration) reviewRequest = null; }
            });
        };
        const showReviewError = message => {
            const panel = document.querySelector('.ek-review .ek-panel');
            if (!panel) return;
            let status = panel.querySelector('[data-review-error]');
            if (!status) { status = document.createElement('div'); status.className = 'ek-status is-error'; status.setAttribute('role', 'alert'); status.dataset.reviewError = ''; panel.prepend(status); }
            status.textContent = message;
        };
        if (reviewModal) {
            form.addEventListener('submit', event => {
                event.preventDefault();
                const endpoint = new URL(form.action);
                endpoint.search = new URLSearchParams(new FormData(form)).toString();
                loadReview(endpoint);
            });
            $(document).on('click.reviewPage', '.ek-review .ek-table-footer a', function (event) {
                if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                loadReview(new URL(this.href));
            });
            loadReview(new URL(window.location.href), false);
        }
        const reviewConfig = document.getElementById('review-status-config');
        let writingReview = false;
        const postReview = async (endpoint, data, showLoader = false) => {
            data[reviewConfig.dataset.csrfName] = reviewConfig.dataset.csrfHash;
            const token = response => {
                if (response?.csrfName && response?.csrfHash) {
                    reviewConfig.dataset.csrfName = response.csrfName;
                    reviewConfig.dataset.csrfHash = response.csrfHash;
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
                if (writingReview) { control.value=previous; return; }
                writingReview=true;
                control.disabled=true;
                const message=control.parentElement.querySelector('.review-status-message');
                message.textContent='Menyimpan…';
                try {
                    await postReview(reviewConfig.dataset.statusEndpoint,{finding_id:control.dataset.findingId,review_status:control.value},true);
                    control.dataset.savedStatus=control.value;
                    document.querySelectorAll('template[id^="review-detail-"]').forEach(template => {
                        const stored=template.content.querySelector('[data-finding-id="'+control.dataset.findingId+'"]');
                        if (stored) {
                            stored.dataset.savedStatus=control.value;
                            stored.querySelectorAll('option').forEach(option=>{option.selected=option.value===control.value;option.toggleAttribute('selected',option.selected);});
                        }
                    });
                    message.textContent='Tersimpan';
                } catch (error) { control.value=previous; message.textContent=error.message; }
                finally { control.disabled=false; writingReview=false; }
            });
        }
        document.querySelector('#ek-sync')?.addEventListener('click', () => { window.location.assign(url + 'ur/dataeklaim#automated-flag'); });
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
        $('#review-year').on('change', () => form.requestSubmit());
        $('#review-filters select').on('change', () => form.requestSubmit());
        const section = document.querySelector('#review-trends');
        if (section) setupReviewTrends(section);
        return;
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
    let request = null, generation = 0, tableApi = null, refreshSummary = true;
    let pageCache = null;
    let syncing = false;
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
            $('#ek-sync').prop('disabled', syncing);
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
            beforeSend: xhr => { if (fresh) showDataLoading('Menyiapkan Data E-Klaim', 'Memuat rincian data E-Klaim.', xhr); },
            url:url + 'ur/dataeklaim/dataraweklaim', type:'POST', dataType:'json', timeout:45000,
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
                $('#ek-sync').prop('disabled', syncing);
                request = null;
            }
        });
        function fail(message) {
            summary(null); refreshSummary = true;
            status(message, true);
            callback({draw:data.draw,recordsTotal:0,recordsFiltered:0,data:[]});
        }
    }

    function load() {
        if (syncing) return;
        refreshSummary = true;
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
    $('#ek-refresh').on('click', load);
    if (syncButton) syncButton.addEventListener('click', async () => {
        if (syncing) return;
        syncing = true;
        const choice = await Swal.fire({
            titleText:'Pilih cakupan Automated Flag',
            width:'min(760px, calc(100vw - 32px))',
            html:'<p>Memperbarui flag tarif dan hasil temuan untuk seluruh periode rumah sakit akun. Pilihan di bawah membatasi baris tarif; pemeriksaan temuan memakai seluruh episode dan menggunakan kembali hasil yang belum berubah. Filter halaman diabaikan.</p><div class="app-filter-options ek-sync-options" role="group" aria-label="Cakupan Automated Flag">' +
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
        if (!choice.isConfirmed) { syncing = false; return; }
        const controls = $('#selectperiode,#ek-service,#ek-month,#ek-flag-inacbg,#ek-flag-idrg,#searchtable,[data-bs-target="#modal_upload_txt_eklaim"]');
        const disabled = controls.toArray().map(control => control.disabled);
        const data = {selection:choice.value};
        const selectionLabels = {unsynced:'Hanya baris belum diproses', synced:'Hanya baris sudah diproses', all:'Semua baris'};
        const updateToken = response => {
            if (response?.csrfName && response?.csrfHash) {
                syncButton.dataset.csrfName = response.csrfName;
                syncButton.dataset.csrfHash = response.csrfHash;
            }
        };
        let succeeded = false;
        syncing = true;
        controls.prop('disabled', true);
        syncButton.disabled = true;
        syncButton.setAttribute('aria-busy', 'true');
        syncButton.querySelector('span').textContent = 'Automated Flag · Memproses…';
        $('#ek-sync-status').removeClass('is-error').text('Memperbarui flag tarif dan hasil temuan untuk seluruh periode rumah sakit akun…');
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
            syncing = false;
            controls.each((index, control) => { control.disabled = disabled[index]; });
            syncButton.disabled = false;
            syncButton.setAttribute('aria-busy', 'false');
            syncButton.querySelector('span').textContent = 'Automated Flag';
            pageCache = null;
            load();
        })();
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
