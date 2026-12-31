/* Executive UR dashboard: all calculations use server-side monthly aggregates. */
(function () {
    'use strict';
    const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const fullMonths = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 2 });
    const money = value => 'Rp ' + compact.format(value);
    const percent = (part, whole) => whole ? (part / whole * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%' : '—';
    const number = value => Number(value) || 0;
    const fields = ['jumlah_kasus','tarif_rs','total_tarif','idrg_total_tarif','negative_cases','positive_cases','selisih_inacbg','selisih_idrg','negative_gap','total_los','los_cases','short_stay','long_sl1','short_sl3'];
    const components = {prosedur_non_bedah:'Prosedur nonbedah',prosedur_bedah:'Prosedur bedah',konsultasi:'Konsultasi',tenaga_ahli:'Tenaga ahli',keperawatan:'Keperawatan',penunjang:'Penunjang',radiologi:'Radiologi',laboratorium:'Laboratorium',pelayanan_darah:'Pelayanan darah',rehabilitasi:'Rehabilitasi',kamar_akomodasi:'Kamar & akomodasi',rawat_intensif:'Rawat intensif',obat:'Obat',alkes:'Alat kesehatan',bmhp:'BMHP',sewa_alat:'Sewa alat',obat_kronis:'Obat kronis',obat_kemo:'Obat kemoterapi'};
    let rows = [], request = null, codeRows = [], codeRequest = null, codeState = 'loading';
    let cmiRows = [], cmiRequest = null, cmiState = 'loading', cmiError = '';
    const charts = {};
    let crrSource = 'inacbg';
    let financeSource = 'inacbg';
    let monthlyService = 'all', costService = 'all';
    const codeServices = {diagnosis:'all', procedure:'all'};
    const codePages = {diagnosis:{key:'',page:1}, procedure:{key:'',page:1}};
    function financeChart() {
        const field = financeSource === 'idrg' ? 'idrg_total_tarif' : 'total_tarif';
        const label = financeSource === 'idrg' ? 'iDRG' : 'INA-CBG';
        const month = $('#ur-month').val(), service = $('#ur-service').val();
        const data = rows.filter(row => (month === 'all' || number(row.periode) === number(month)) && (service === 'all' || String(row.ptd) === service));
        const monthly = fullMonths.map((name, index) => data.filter(row => number(row.periode) === index + 1));
        const total = (subset, key) => subset.some(row => row[key] !== null && row[key] !== undefined && row[key] !== '') ? sum(subset, key) : null;
        $('#ur-finance-description').text('Perbandingan tarif RS dengan ' + label + ' per bulan pada cakupan terpilih.');
        $('#ur-finance-total-rs').text(total(data,'tarif_rs') === null ? '—' : money(total(data,'tarif_rs')));
        $('#ur-finance-total-label').text('Total ' + label);
        $('#ur-finance-total-selected').text(total(data,field) === null ? '—' : money(total(data,field)));
        document.getElementById('ur-finance-chart').setAttribute('aria-label', 'Tren tarif RS dan ' + label + ' per bulan');
        chart('ur-finance-chart', [
            {name:'Tarif RS',data:monthly.map(subset => total(subset, 'tarif_rs'))},
            {name:'Total ' + label,data:monthly.map(subset => total(subset, field))}
        ], months, true);
    }
    function sum(data, field) { return data.reduce((total, row) => total + number(row[field]), 0); }
    function status(message) { $('#ur-status').text(message).prop('hidden', false); }
    function date(value) { return value ? new Date(value.slice(0,10) + 'T00:00:00').toLocaleDateString('id-ID', {day:'numeric',month:'short',year:'numeric'}) : '—'; }
    function meter(label, value, total, color) {
        return '<div class="ur-meter-row"><div class="ur-meter-label"><span>' + label + '</span><strong>' + nf.format(value) + ' · ' + percent(value,total) + '</strong></div><div class="ur-meter"><span style="width:' + (total ? Math.max(0, Math.min(100,value/total*100)) : 0) + '%;background:' + color + '"></span></div></div>';
    }
    function chart(id, series, labels, currency, palette) {
        const el = document.getElementById(id);
        if (charts[id]) { charts[id].destroy(); delete charts[id]; }
        if (typeof ApexCharts === 'undefined') { el.innerHTML = '<p class="ur-empty">Grafik tidak tersedia. Ringkasan tetap dapat dibaca pada tabel.</p>'; return; }
        charts[id] = new ApexCharts(el, {
            chart:{type:currency?'line':'bar',height:300,fontFamily:'inherit',toolbar:{show:false},zoom:{enabled:false},animations:{enabled:false},stacked:!currency},
            series:series,colors:palette || (currency?['#087e82','#A63C45']:['#087e82','#93b6c3']),
            stroke:{width:currency?4:0,curve:'straight',dashArray:currency?[0,5]:0},
            plotOptions:{bar:{columnWidth:'45%',borderRadius:3}},dataLabels:{enabled:false},
            grid:{borderColor:'#edf2f4',strokeDashArray:3,padding:{left:8,right:12}},xaxis:{categories:labels,axisBorder:{show:false},axisTicks:{show:false},labels:{style:{colors:'#7b8a9e',fontSize:'11px'}}},
            yaxis:{min:0,tickAmount:4,title:{text:currency?'Rupiah':undefined,style:{color:'#62858b',fontSize:'11px',fontWeight:500}},labels:{formatter:value=>compact.format(value),style:{colors:'#7b8a9e',fontSize:'11px'}}},
            legend:{position:'top',horizontalAlign:'left',fontSize:'12px',itemMargin:{horizontal:12,vertical:6},markers:{radius:3}},
            tooltip:{shared:true,intersect:false,theme:'light',x:{formatter:(value,context)=>currency?fullMonths[context.dataPointIndex]:value},y:{formatter:value=>value===null||value===undefined?'Belum tersedia':currency?'Rp '+nf.format(value):nf.format(value)+' episode'}},
            noData:{text:'Tidak ada data'},markers:{size:currency?2.5:0,strokeWidth:2,hover:{size:5}},responsive:[{breakpoint:600,options:{chart:{height:280},legend:{fontSize:'11px'}}}]
        });
        charts[id].render();
    }
    function crrChart(data) {
        const tariffField = crrSource === 'idrg' ? 'idrg_total_tarif' : 'total_tarif';
        const tariffLabel = crrSource === 'idrg' ? 'iDRG' : 'INA-CBG';
        $('#ur-crr-description').text('Rasio ' + tariffLabel + ' terhadap tarif RS per layanan, dengan acuan 100%.');
        const id = 'ur-crr-chart', el = document.getElementById(id);
        if (charts[id]) { charts[id].destroy(); delete charts[id]; }
        const selected = $('#ur-month').val();
        const periods = fullMonths.map((name, i) => i + 1);
        const format = value => value == null || !Number.isFinite(value) ? '—' : value.toLocaleString('id-ID', {maximumFractionDigits:1}) + '%';
        const selectedService = $('#ur-service').val();
        const services = [{code:'2',name:'Rawat jalan',color:'#BBA967'},{code:'1',name:'Rawat inap',color:'#087e82'}].filter(service => selectedService === 'all' || service.code === selectedService);
        const ratio = subset => {
            const totalRS = sum(subset, 'tarif_rs');
            const available = subset.some(row => row[tariffField] !== null && row[tariffField] !== undefined && row[tariffField] !== '');
            return totalRS > 0 && available ? sum(subset, tariffField) / totalRS * 100 : null;
        };
        const series = services.map(service => ({name:service.name,data:periods.map(month => ratio(data.filter(row => String(row.ptd) === service.code && number(row.periode) === month)))}));
        const values = series.flatMap(item => item.data).filter(value => value !== null && Number.isFinite(value));
        const low = Math.min(100, ...values), high = Math.max(100, ...values);
        const padding = Math.max(5, (high - low) * 0.12);
        const axisMin = Math.max(0, Math.floor((low - padding) / 5) * 5);
        const axisMax = Math.ceil((high + padding) / 5) * 5;
        $('#ur-crr-summary').text(services.map(service => service.name + ': ' + format(ratio(data.filter(row => String(row.ptd) === service.code)))).join(' · '));
        $('#ur-crr-outpatient').text(selectedService === '1' ? '—' : format(ratio(data.filter(row => String(row.ptd) === '2'))));
        $('#ur-crr-inpatient').text(selectedService === '2' ? '—' : format(ratio(data.filter(row => String(row.ptd) === '1'))));
        el.setAttribute('aria-label', 'CRR ' + tariffLabel + ' bulanan per layanan. ' + series.map(item => item.name + '. ' + periods.map((month, i) => fullMonths[month - 1] + ': ' + format(item.data[i])).join('; ')).join('. '));
        if (typeof ApexCharts === 'undefined') { el.innerHTML = '<p class="ur-empty">Grafik tidak tersedia. Rasio cakupan dapat dibaca pada tabel bulanan.</p>'; return; }
        charts[id] = new ApexCharts(el, {
            chart:{type:'line',height:300,fontFamily:'inherit',toolbar:{show:false},zoom:{enabled:false},animations:{enabled:false}},
            series:series,colors:services.map(service=>service.color),
            stroke:{width:4,curve:'straight',dashArray:0},markers:{size:3.5,strokeWidth:2,hover:{size:6}},dataLabels:{enabled:false},
            grid:{borderColor:'#edf2f4',strokeDashArray:3,padding:{left:8,right:18}},
            xaxis:{categories:months,axisBorder:{show:false},axisTicks:{show:false},labels:{rotate:0,hideOverlappingLabels:true,style:{colors:'#7b8a9e',fontSize:'11px'}}},
            yaxis:{min:axisMin,max:axisMax,labels:{formatter:format,style:{colors:'#7b8a9e',fontSize:'11px'}}},
            annotations:{yaxis:[{y:100,borderColor:'#A63C45',borderWidth:3,strokeDashArray:7,label:{text:'Acuan 100%',borderColor:'#A63C45',borderWidth:1,style:{background:'#FDE9E9',color:'#A63C45',fontSize:'11px',fontWeight:700}}}]},
            tooltip:{shared:true,intersect:false,theme:'light',x:{formatter:(value,context)=>fullMonths[context.dataPointIndex]},y:{formatter:format}},legend:{show:true,position:'top',horizontalAlign:'left',fontSize:'12px',itemMargin:{horizontal:12,vertical:6}},
            noData:{text:'Belum ada rasio yang dapat dihitung'},
            responsive:[{breakpoint:600,options:{chart:{height:280},xaxis:{labels:{rotate:-45}}}}]
        });
        charts[id].render();
    }
    function renderSeverityComposition(data) {
        const id = 'ur-severity-monthly-chart';
        const inpatient = data.filter(row => String(row.ptd) === '1');
        const total = sum(inpatient, 'jumlah_kasus');
        const mix = $('#ur-severity-monthly-mix').empty();
        if (!total) {
            if (charts[id]) { charts[id].destroy(); delete charts[id]; }
            $('#' + id).empty().append($('<p>', {class:'ur-empty',text:'Tidak ada episode rawat inap pada filter ini.'}));
            return;
        }
        const groups = [['I','SL I'],['II','SL II'],['III','SL III'],['other','Lainnya']];
        const matches = (row,key) => key === 'other' ? !['I','II','III'].includes(String(row.sl)) : String(row.sl) === key;
        const monthly = months.map((_,index) => inpatient.filter(row => number(row.periode) === index + 1));
        const series = groups.map(([key,name]) => ({name:name,data:monthly.map(subset =>
            subset.length ? sum(subset.filter(row => matches(row,key)), 'jumlah_kasus') : null)}));
        chart(id, series, months, false, ['#087e82','#75b5a0','#d3ad69','#94a7ac']);
        groups.forEach(([key,name]) => {
            const count = sum(inpatient.filter(row => matches(row,key)), 'jumlah_kasus');
            $('<span>', {class:'badge badge-light-primary',text:name + ': ' + nf.format(count) + ' · ' + percent(count,total)}).appendTo(mix);
        });
        document.getElementById(id).setAttribute('aria-label', 'Komposisi severity rawat inap per bulan. ' + series.map(item => item.name + ': ' + item.data.map((value,index) => months[index] + ' ' + (value === null ? 'belum tersedia' : nf.format(value))).join('; ')).join('. '));
    }
    function renderCmi() {
        const id = 'ur-cmi-chart', element = document.getElementById(id);
        if (charts[id]) { charts[id].destroy(); delete charts[id]; }
        element.textContent = '';
        const message = text => $('<p>', {class:'ur-empty', text:text}).appendTo(element);
        if (cmiState !== 'ready') {
            message(cmiState === 'error' ? cmiError : 'Memuat Casemix Index…');
            return;
        }
        const month = $('#ur-month').val(), service = $('#ur-service').val();
        const values = new Map(cmiRows.map(row => [String(row.ptd) + ':' + number(row.month),
            row.cmi === null || row.cmi === '' || !Number.isFinite(Number(row.cmi)) ? null : Number(row.cmi)]));
        const series = [{code:'1',name:'Rawat inap',color:'#087e82'}, {code:'2',name:'Rawat jalan',color:'#3569a8'}]
            .filter(item => service === 'all' || item.code === service)
            .map(item => ({name:item.name, color:item.color, data:months.map((_, index) =>
                month !== 'all' && number(month) !== index + 1 ? null : (values.get(item.code + ':' + (index + 1)) ?? null))}));
        if (!series.some(item => item.data.some(value => value !== null))) {
            message('Belum ada episode yang cocok dengan tabel bobot INA-CBG pada filter ini.');
            return;
        }
        if (typeof ApexCharts === 'undefined') { message('Grafik Casemix Index tidak tersedia.'); return; }
        const format = value => value == null ? '—' : Number(value).toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2});
        element.setAttribute('aria-label', 'Casemix Index bulanan. ' + series.map((item,index) => item.name + ' pada sumbu ' + (index === 1 ? 'kanan' : 'kiri') + ': ' + item.data.map((value,index) => months[index] + ' ' + format(value)).join('; ')).join('. '));
        charts[id] = new ApexCharts(element, {
            chart:{type:'line',height:300,fontFamily:'inherit',toolbar:{show:false},animations:{enabled:false}},
            series:series, stroke:{width:3,curve:'straight'}, markers:{size:4},
            grid:{borderColor:'#c5d8d9',strokeDashArray:3,xaxis:{lines:{show:false}},yaxis:{lines:{show:true}},padding:{left:8,right:12}},
            xaxis:{categories:months},
            yaxis:series.map((item,index) => {
                const data = item.data.filter(value => value !== null && Number.isFinite(value));
                const low = data.length ? Math.min(...data) : null;
                const high = data.length ? Math.max(...data) : null;
                return {
                    seriesName:item.name, opposite:index === 1, show:data.length > 0,
                    min:low === null ? undefined : low - Math.abs(low) * 0.1,
                    max:high === null ? undefined : high + (Math.abs(high) * 0.1 || 0.01),
                    forceNiceScale:false,
                    title:{text:'CMI ' + item.name,style:{color:item.color,fontWeight:600}},
                    labels:{formatter:format,style:{colors:item.color}},
                    axisBorder:{show:true,color:item.color},
                    axisTicks:{show:true,color:item.color}
                };
            }),
            legend:{position:'top',horizontalAlign:'left',showForSingleSeries:true},
            tooltip:{shared:true,intersect:false,y:{formatter:format}}
        });
        charts[id].render();
    }
    function loadCmi(refresh) {
        cmiRequest = $.ajax({
            beforeSend:xhr => showDataLoading('Memuat Casemix Index', 'Menyiapkan grafik bobot INA-CBG bulanan.', xhr),
            url:url+'ur/casemixindex/cmi', type:'POST', dataType:'json',
            data:{selectperiode:$('#selectperiode').val(),refresh:refresh === true ? '1' : '0'}
        }).done(function(response) {
            if (response.responseCode !== '00') {
                cmiState='error'; cmiError=response.responseDesc || 'Casemix Index gagal dimuat. Klik Perbarui untuk mencoba kembali.';
            } else {
                cmiRows=Array.isArray(response.responseResult) ? response.responseResult : [];
                cmiState='ready';
            }
            renderCmi();
        }).fail(function(xhr,state) {
            if (state === 'abort') return;
            cmiState='error'; cmiError=xhr.responseJSON?.responseDesc || 'Casemix Index gagal dimuat. Klik Perbarui untuk mencoba kembali.';
            renderCmi();
        });
    }
    function renderCodeRankings() {
        const month = $('#ur-month').val(), service = $('#ur-service').val();
        ['diagnosis', 'procedure'].forEach(kind => {
            if (service !== 'all') codeServices[kind] = service;
            const selectedService = codeServices[kind];
            const pageState = codePages[kind];
            const pageKey = [$('#selectperiode').val(), month, service, selectedService].join('|');
            if (pageState.key !== pageKey || codeState !== 'ready') {
                pageState.key = pageKey;
                pageState.page = 1;
            }
            const footer = $('#ur-' + kind + '-pagination').empty().prop('hidden', true);
            document.querySelectorAll('#ur-' + kind + '-tabs [role="tab"]').forEach(tab => {
                const active = tab.dataset.service === selectedService;
                tab.disabled = service !== 'all' && tab.dataset.service !== service;
                tab.classList.toggle('active', active);
                tab.setAttribute('aria-selected', String(active));
                tab.tabIndex = active ? 0 : -1;
            });
            document.getElementById('ur-' + kind + '-panel').setAttribute('aria-labelledby', 'ur-' + kind + '-tab-' + selectedService);
            const matches = row => (month === 'all' || number(row.periode) === number(month))
                && (service === 'all' || String(row.ptd) === service)
                && (selectedService === 'all' || String(row.ptd) === selectedService);
            const episodeTotal = sum(rows.filter(matches), 'jumlah_kasus');
            const target = $('#ur-' + kind + '-ranking').empty();
            if (codeState !== 'ready') {
                $('<p>', {class:'ur-empty', text:codeState === 'error'
                    ? 'Peringkat gagal dimuat. Klik Perbarui untuk mencoba kembali.' : 'Memuat peringkat…'}).appendTo(target);
                return;
            }
            const totals = new Map();
            const names = new Map();
            codeRows.filter(row => row.kind === kind && matches(row)).forEach(row => {
                totals.set(String(row.code), (totals.get(String(row.code)) || 0) + number(row.count));
                if (row.name) names.set(String(row.code), String(row.name));
            });
            const ranking = Array.from(totals, ([code, count]) => ({code, count}))
                .sort((a,b) => b.count - a.count || a.code.localeCompare(b.code)).slice(0,20);
            if (!ranking.length) { $('<p>', {class:'ur-empty',text:'Belum ada kode tercatat untuk filter ini.'}).appendTo(target); return; }
            const list = $('<ul>', {class:'ur-code-list'}).appendTo(target);
            const maximum = ranking[0].count;
            const pageCount = Math.ceil(ranking.length / 10);
            pageState.page = Math.min(pageState.page, pageCount);
            const start = (pageState.page - 1) * 10;
            ranking.slice(start, start + 10).forEach(row => {
                const item = $('<li>').appendTo(list);
                const heading = $('<div>', {class:'ur-code-heading'}).appendTo(item);
                $('<span>', {class:'ur-code-label', text:row.code + ' - ' + (names.get(row.code) || '')}).appendTo(heading);
                const valueLabel = nf.format(row.count) + ' episode · ' + percent(row.count, episodeTotal);
                $('<strong>', {text:valueLabel}).appendTo(heading);
                const bar = $('<div>', {class:'ur-meter', role:'meter','aria-label':'Frekuensi ' + row.code + (names.has(row.code) ? ' — ' + names.get(row.code) : ''),
                    'aria-valuemin':0, 'aria-valuemax':maximum, 'aria-valuenow':row.count,
                    'aria-valuetext':valueLabel + ' dari seluruh episode sesuai filter dan tab aktif'}).appendTo(item);
                $('<span>').css('width', (row.count / maximum * 100) + '%').appendTo(bar);
            });
            footer.prop('hidden', false);
            $('<span>', {class:'text-muted fs-8', text:(start + 1) + '–' + Math.min(start + 10, ranking.length) + ' dari ' + ranking.length}).appendTo(footer);
            const navigation = $('<nav>', {'aria-label':'Halaman peringkat ' + (kind === 'diagnosis' ? 'diagnosis' : 'prosedur')}).appendTo(footer);
            const pages = $('<ul>', {class:'pagination pagination-sm mb-0'}).appendTo(navigation);
            const addPage = (label, page, disabled, active) => {
                const item = $('<li>', {class:'page-item' + (active ? ' active' : '') + (disabled ? ' disabled' : '')}).appendTo(pages);
                const button = $('<button>', {type:'button', class:'page-link', text:label, disabled:disabled,
                    'aria-controls':'ur-' + kind + '-ranking'}).appendTo(item);
                if (active) button.attr('aria-current', 'page');
                button.on('click', () => {
                    pageState.page = page;
                    renderCodeRankings();
                    $('#ur-' + kind + '-pagination button').filter(function(){return $(this).attr('aria-current') === 'page';}).trigger('focus');
                });
            };
            addPage('‹', pageState.page - 1, pageState.page === 1, false);
            for (let page = 1; page <= pageCount; page++) addPage(String(page), page, false, page === pageState.page);
            addPage('›', pageState.page + 1, pageState.page === pageCount, false);
        });
    }
    function loadCodeRankings(refresh) {
        codeRequest = $.ajax({
            beforeSend:xhr => showDataLoading('Memuat diagnosis dan prosedur', 'Menyiapkan peringkat kode sesuai tahun terpilih.', xhr),
            url:url+'ur/dashboard/dataraweklaim', type:'POST', dataType:'json',
            data:{selectperiode:$('#selectperiode').val(), dataset:'rankings', refresh:refresh === true ? '1' : '0'}
        }).done(function(response) {
            codeRows = Array.isArray(response.responseResult) ? response.responseResult : [];
            codeState = 'ready'; renderCodeRankings();
        }).fail(function(xhr,state) {
            if (state !== 'abort') { codeState = 'error'; renderCodeRankings(); }
        });
    }
    function render() {
        const selectedMonth = $('#ur-month').val(), selectedService = $('#ur-service').val();
        const month = selectedMonth === 'all' ? '' : selectedMonth;
        const service = selectedService === 'all' ? '' : selectedService;
        const data = rows.filter(row => (!month || number(row.periode) === number(month)) && (!service || String(row.ptd) === service));
        $('#ur-content').prop('hidden', true);
        if (!data.length) { status('Belum ada data untuk filter ini. Ubah periode, bulan, atau jenis layanan.'); $('#ur-coverage').text('Tidak ada data pada cakupan terpilih'); return; }
        $('#ur-status').prop('hidden', true); $('#ur-content').prop('hidden', false);
        const totals = {};
        fields.forEach(field => { totals[field] = sum(data,field); });
        const inpatient = data.filter(row => String(row.ptd)==='1'), outpatient = data.filter(row => String(row.ptd)==='2');
        const storedGap = field => data.some(row => row[field] !== null && row[field] !== undefined && row[field] !== '') ? sum(data,field) : null;
        const gap = storedGap('selisih_inacbg'), idrgGap = storedGap('selisih_idrg');
        const gapValue = value => value === null ? '—' : money(value);
        const gapTone = value => value === null ? '' : value < 0 ? 'ur-negative' : 'ur-positive';
        const dates = data.map(row=>row.last_discharge).filter(Boolean).sort();
        const starts = data.map(row=>row.first_discharge).filter(Boolean).sort();
        const last = dates[dates.length-1];
        $('#ur-coverage').text(date(starts[0]) + ' — ' + date(last) + '  /  ' + (service==='1'?'Rawat inap':service==='2'?'Rawat jalan':'Semua layanan') + '  /  ' + nf.format(totals.jumlah_kasus) + ' episode');
        const kpis = [
            ['Total tarif RS',money(totals.tarif_rs),'Rata-rata '+money(totals.tarif_rs/totals.jumlah_kasus)+' / episode','bi-hospital',''],
            ['Episode pelayanan',nf.format(totals.jumlah_kasus),nf.format(sum(inpatient,'jumlah_kasus'))+' RI · '+nf.format(sum(outpatient,'jumlah_kasus'))+' RJ','bi-people',''],
            ['Episode selisih positif',nf.format(totals.positive_cases),'Flag INA-CBG lebih tinggi · '+percent(totals.positive_cases,totals.jumlah_kasus),'bi-graph-up-arrow','ur-positive'],
            ['Episode selisih negatif',nf.format(totals.negative_cases),'Flag INA-CBG lebih rendah · '+percent(totals.negative_cases,totals.jumlah_kasus),'bi-graph-down-arrow','ur-negative'],
            ['Total INA-CBG',money(totals.total_tarif),'Akumulasi tarif INA-CBG','bi-receipt','accent'],
            ['Selisih INA-CBG − RS',gapValue(gap),'Akumulasi selisih tersimpan','bi-arrow-left-right',gapTone(gap)],
            ['Nilai iDRG',money(totals.idrg_total_tarif),'Akumulasi tarif iDRG','bi-bar-chart',''],
            ['Selisih iDRG − RS',gapValue(idrgGap),'Akumulasi selisih tersimpan','bi-arrow-left-right',gapTone(idrgGap)]
        ];
        const exactValues = [totals.tarif_rs,totals.jumlah_kasus,totals.positive_cases,totals.negative_cases,totals.total_tarif,gap,totals.idrg_total_tarif,idrgGap];
        $('#ur-kpis').html(kpis.map((k,index) => {
            const exact = exactValues[index] === null ? 'Belum tersedia' : (index >= 1 && index <= 3 ? nf.format(exactValues[index]) + ' episode' : 'Rp ' + nf.format(exactValues[index]));
            const tone = k[4] === 'ur-negative' ? 'negative' : k[4] === 'ur-positive' ? 'positive' : 'neutral';
            return '<article class="prem-card pe-kpi ur-kpi ur-kpi-modern" data-tone="' + tone + '"><div class="pe-kpi-top"><span>' + k[0] + '</span><i class="bi ' + k[3] + '" aria-hidden="true"></i></div><strong class="ur-kpi-value" title="' + exact + '" aria-label="' + exact + '">' + k[1] + '</strong><div class="ur-kpi-footer"><p>' + k[2] + '</p>' + (index === 2 || index === 3 ? '<span class="ur-kpi-indicator">' + (index === 2 ? 'Lebih tinggi dari RS' : 'Lebih rendah dari RS') + '</span>' : index === 5 || index === 7 ? '<span class="ur-kpi-indicator">' + (exactValues[index] === null ? 'Belum tersedia' : exactValues[index] < 0 ? 'Di bawah Tarif RS' : exactValues[index] > 0 ? 'Di atas Tarif RS' : 'Sama dengan Tarif RS') + '</span>' : '') + '</div></article>';
        }).join(''));
        const monthly = [...new Set(data.map(row=>number(row.periode)))].sort((a,b)=>a-b).map(m=>{
            const subset=data.filter(row=>number(row.periode)===m), item={month:m};
            fields.forEach(field=>item[field]=sum(subset,field));
            item.ri=sum(subset.filter(row=>String(row.ptd)==='1'),'jumlah_kasus'); item.rj=sum(subset.filter(row=>String(row.ptd)==='2'),'jumlah_kasus'); return item;
        });
        crrChart(data);
        renderSeverityComposition(data);
        renderCmi();
        const labels=monthly.map(row=>months[row.month-1]);
        financeChart();
        chart('ur-visit-chart',[{name:'Rawat inap',data:monthly.map(r=>r.ri)},{name:'Rawat jalan',data:monthly.map(r=>r.rj)}],labels,false);
        const ri=sum(inpatient,'jumlah_kasus');
        $('#ur-severity').html(ri ? ['I','II','III'].map((sl,i)=>meter('Severity '+sl,sum(inpatient.filter(row=>String(row.sl)===sl),'jumlah_kasus'),ri,['#087e82','#75bdb5','#c0d8e3'][i])).join('') : '<p class="ur-empty">Tidak ada episode rawat inap pada filter ini.</p>');
        const alos=totals.los_cases?(totals.total_los/totals.los_cases).toLocaleString('id-ID',{maximumFractionDigits:1}):'—';
        $('#ur-clinical').html([['ALOS rawat inap',alos==='—'?alos:alos+' hari'],['LOS < 2 hari',nf.format(totals.short_stay)],['SL III · LOS < 4',nf.format(totals.short_sl3)]].map(item=>'<div class="ur-mini"><strong>'+item[1]+'</strong>'+item[0]+'</div>').join(''));
        renderServiceCards();
        renderCodeRankings();
    }
    function renderServiceCards() {
        const month = $('#ur-month').val(), service = $('#ur-service').val();
        const scoped = rows.filter(row => (month === 'all' || number(row.periode) === number(month)) && (service === 'all' || String(row.ptd) === service));
        const monthlyData = scoped.filter(row => monthlyService === 'all' || String(row.ptd) === monthlyService);
        const monthly = [...new Set(monthlyData.map(row => number(row.periode)))].sort((a,b)=>a-b).map(month => {
            const subset = monthlyData.filter(row => number(row.periode) === month), result = {month};
            fields.forEach(field => { result[field] = sum(subset,field); });
            return result;
        });
        if ($.fn.DataTable.isDataTable('#ur-monthly-table')) $('#ur-monthly-table').DataTable().destroy();
        $('#ur-monthly').html(monthly.map(r=>{const diff=r.total_tarif-r.tarif_rs;return '<tr><td>'+fullMonths[r.month-1]+'</td><td>'+nf.format(r.jumlah_kasus)+'</td><td>'+money(r.tarif_rs)+'</td><td>'+money(r.total_tarif)+'</td><td class="'+(diff<0?'ur-negative':'ur-positive')+'">'+money(diff)+'</td><td>'+percent(r.total_tarif,r.tarif_rs)+'</td></tr>';}).join(''));
        initDataTable('#ur-monthly-table', null, 12, {paging:false, searching:false, info:false, lengthChange:false, dom:'t'});
        const data = scoped.filter(row => costService === 'all' || String(row.ptd) === costService);
        const costs=Object.keys(components).map(key=>({name:components[key],value:sum(data,key)})).filter(c=>c.value>0).sort((a,b)=>b.value-a.value);
        const costTotal=costs.reduce((total,c)=>total+c.value,0);
        $('#ur-components').html(costs.length?costs.slice(0,6).map(c=>'<div class="ur-meter-row"><div class="ur-meter-label"><span>'+c.name+'</span><strong>'+money(c.value)+'</strong></div><div class="ur-meter"><span style="width:'+(c.value/costTotal*100)+'%"></span></div><div class="text-muted mt-1" style="font-size:10px">'+percent(c.value,costTotal)+' dari jumlah komponen tercatat</div></div>').join(''):'<p class="ur-empty">Komponen tarif belum tersedia.</p>');
    }
    window.dataraweklaim = function (refresh = false) {
        if(request) request.abort();
        if(codeRequest) codeRequest.abort();
        if(cmiRequest) cmiRequest.abort();
        cmiRows=[]; cmiState='loading'; cmiError=''; renderCmi();
        codeRows=[]; codeState='loading'; renderCodeRankings();
        rows=[]; $('#ur-content').prop('hidden',true); $('#ur-coverage').text('Memuat cakupan data…'); $('#ur-status').prop('hidden',true);
        $('#ur-executive').attr('aria-busy','true'); $('#ur-refresh').prop('disabled',true);
        request=$.ajax({
            beforeSend: xhr => showDataLoading('Menyiapkan dashboard UR', 'Memuat ringkasan dan grafik E-Klaim.', xhr),
            url:url+'ur/dashboard/dataraweklaim',type:'POST',dataType:'json',data:{selectperiode:$('#selectperiode').val(),refresh:refresh===true?'1':'0'}
        })
            .done(function(response){rows=Array.isArray(response.responseResult)?response.responseResult:[];render();if(rows.length){loadCodeRankings(refresh);loadCmi(refresh);}})
            .fail(function(xhr,state){if(state!=='abort'){status(xhr.responseJSON?.responseDesc || 'Data gagal dimuat. Klik Perbarui untuk mencoba kembali.');$('#ur-coverage').text('Data belum tersedia');}})
            .always(function(){ $('#ur-executive').attr('aria-busy','false');$('#ur-refresh').prop('disabled',false); });
    };
    $(function () {
        $('#selectperiode,#ur-month,#ur-service').each(function () {
            const select = $(this);
            if (select.data('select2')) {
                select.data('select2').options.set('minimumResultsForSearch', 0);
            } else {
                select.select2({minimumResultsForSearch: 0, width: '100%'});
            }
        });
    });
    [['ur-monthly', value => { monthlyService = value; }], ['ur-cost', value => { costService = value; }]].forEach(([id, select]) => {
        const tabs = Array.from(document.querySelectorAll('#' + id + '-tabs [role="tab"]'));
        tabs.forEach((tab,index) => {
            tab.addEventListener('click', () => {
                select(tab.dataset.service);
                tabs.forEach(item => { const active = item === tab; item.classList.toggle('active',active); item.setAttribute('aria-selected',String(active)); item.tabIndex = active ? 0 : -1; });
                document.getElementById(id + '-panel').setAttribute('aria-labelledby',tab.id);
                renderServiceCards();
            });
            tab.addEventListener('keydown', event => {
                const next = event.key === 'ArrowRight' ? (index+1)%tabs.length : event.key === 'ArrowLeft' ? (index+tabs.length-1)%tabs.length : event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length-1 : -1;
                if(next<0)return; event.preventDefault(); tabs[next].focus(); tabs[next].click();
            });
        });
    });
    ['diagnosis', 'procedure'].forEach(kind => {
        const tabs = Array.from(document.querySelectorAll('#ur-' + kind + '-tabs [role="tab"]'));
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                if (tab.disabled) return;
                codeServices[kind] = tab.dataset.service;
                renderCodeRankings();
            });
            tab.addEventListener('keydown', event => {
                const enabled = tabs.filter(item => !item.disabled), index = enabled.indexOf(tab);
                const next = event.key === 'ArrowRight' ? (index + 1) % enabled.length
                    : event.key === 'ArrowLeft' ? (index + enabled.length - 1) % enabled.length
                    : event.key === 'Home' ? 0 : event.key === 'End' ? enabled.length - 1 : -1;
                if (next < 0) return;
                event.preventDefault(); enabled[next].focus(); enabled[next].click();
            });
        });
    });
    const financeTabs = Array.from(document.querySelectorAll('#ur-finance-tabs [role="tab"]'));
    financeTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            financeSource = tab.dataset.financeSource;
            financeTabs.forEach(item => {
                const active = item === tab;
                item.classList.toggle('active', active);
                item.setAttribute('aria-selected', String(active));
                item.tabIndex = active ? 0 : -1;
            });
            document.getElementById('ur-finance-panel').setAttribute('aria-labelledby', tab.id);
            financeChart();
        });
        tab.addEventListener('keydown', event => {
            const next = event.key === 'ArrowRight' ? (index + 1) % financeTabs.length
                : event.key === 'ArrowLeft' ? (index + financeTabs.length - 1) % financeTabs.length
                : event.key === 'Home' ? 0 : event.key === 'End' ? financeTabs.length - 1 : -1;
            if (next < 0) return;
            event.preventDefault(); financeTabs[next].focus(); financeTabs[next].click();
        });
    });
    const crrTabs = Array.from(document.querySelectorAll('#ur-crr-tabs [role="tab"]'));
    crrTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            crrSource = tab.dataset.crrSource;
            crrTabs.forEach(item => {
                const active = item === tab;
                item.classList.toggle('active', active);
                item.setAttribute('aria-selected', String(active));
                item.tabIndex = active ? 0 : -1;
            });
            document.getElementById('ur-crr-panel').setAttribute('aria-labelledby', tab.id);
            const month = $('#ur-month').val(), service = $('#ur-service').val();
            crrChart(rows.filter(row => (month === 'all' || number(row.periode) === number(month)) && (service === 'all' || String(row.ptd) === service)));
        });
        tab.addEventListener('keydown', event => {
            const next = event.key === 'ArrowRight' ? (index + 1) % crrTabs.length
                : event.key === 'ArrowLeft' ? (index + crrTabs.length - 1) % crrTabs.length
                : event.key === 'Home' ? 0 : event.key === 'End' ? crrTabs.length - 1 : -1;
            if (next < 0) return;
            event.preventDefault();
            crrTabs[next].focus();
            crrTabs[next].click();
        });
    });
    $('#selectperiode').on('change',window.dataraweklaim);
    $('#ur-month,#ur-service').on('change',render);
    $('#ur-refresh').on('click',function(){window.dataraweklaim(true);});
    $('#ur-print').on('click',function(){window.print();});
    window.dataraweklaim();
})();
