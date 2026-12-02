(function () {
    'use strict';
    document.querySelectorAll('.pe-filter select').forEach((select) => {
        const control = jQuery(select);
        if (!control.data('select2')) control.select2({width: '100%', minimumResultsForSearch: 0});
    });
    document.querySelectorAll('#pe-monthly-score-table, #pe-monthly-response-table').forEach((table) => {
        if (typeof initDataTable === 'function') initDataTable(table, null, 12, {searching: false, paging: false, info: false, lengthChange: false, ordering: false, dom: 't'});
    });
    const questionSelect = document.getElementById('pe-distribution-question');
    if (questionSelect) {
        const syncQuestion = () => document.querySelectorAll('[data-distribution-index]').forEach(panel => panel.classList.toggle('d-none', panel.dataset.distributionIndex !== questionSelect.value));
        if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
            const control = jQuery(questionSelect);
            if (!control.data('select2')) control.select2({width: '100%', minimumResultsForSearch: 0});
            control.on('change', syncQuestion);
        } else questionSelect.addEventListener('change', syncQuestion);
        syncQuestion();
    }

    const domainTable = document.getElementById('pe-domain-table');
    if (domainTable) {
        const rows = Array.from(domainTable.tBodies[0].rows).filter(row => row.cells.length === 6);
        const controls = document.createElement('section');
        controls.className = 'prem-card app-filter-card mb-6';
        controls.setAttribute('aria-labelledby', 'pe-domain-filter-title');
        controls.innerHTML = '<div class="app-filter-heading"><h2 id="pe-domain-filter-title">Filter penilaian domain PROM</h2><p>Pilih instrumen untuk melihat penilaian domain sesuai periode dan layanan aktif.</p></div><div id="pe-domain-filter" class="app-filter-fields"><div><label for="pe-domain-instrument" class="form-label">Instrumen PROM</label><select id="pe-domain-instrument" class="form-select"></select></div></div>';
        const panel = domainTable.parentElement;
        panel.id = 'pe-domain-panel';
        panel.setAttribute('role', 'tabpanel');
        domainTable.closest('.pe-insight-row').before(controls);
        const select = controls.querySelector('select');
        const names = [...new Set(rows.filter(row => row.cells[1].textContent.trim() === 'PROM').map(row => row.cells[0].querySelector('small').textContent))];
        names.forEach(name => select.add(new Option(name, name)));
        let type = 'PROM';
        const empty = document.createElement('tr');
        const emptyCell = document.createElement('td');
        emptyCell.colSpan = 6;
        emptyCell.className = 'text-center';
        emptyCell.innerHTML = dataTableEmptyState();
        empty.append(emptyCell);
        domainTable.tBodies[0].append(empty);
        const sync = () => {
            let count = 0;
            rows.forEach(row => {
                const visible = row.cells[1].textContent.trim() === type && (type === 'PREM' || row.cells[0].querySelector('small').textContent === select.value);
                row.classList.toggle('d-none', !visible);
                if (visible) count++;
            });
            Array.from(domainTable.rows).forEach(row => {
                if (row.cells.length !== 6) return;
                [1, 2, 3, 4].forEach(index => row.cells[index].classList.toggle('d-none', index === 1 || (type === 'PREM' ? index !== 2 : index === 2)));
            });
            empty.cells[0].colSpan = type === 'PROM' ? 4 : 3;
            domainTable.tHead.rows[0].cells[5].textContent = type === 'PROM' ? 'Perubahan' : 'Jumlah pengisian';
            empty.classList.toggle('d-none', count > 0);
            panel.setAttribute('aria-labelledby', type === 'PREM' ? 'pe-domain-prem' : 'pe-domain-prom');
            controls.querySelector('#pe-domain-filter').classList.toggle('d-none', type !== 'PROM');
        };
        const tabs = Array.from(controls.querySelectorAll('[role="tab"]'));
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => {
                type = tab.textContent;
                tabs.forEach(button => {
                    button.classList.toggle('active', button === tab);
                    button.setAttribute('aria-selected', String(button === tab));
                    button.tabIndex = button === tab ? 0 : -1;
                });
                sync();
            });
            tab.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                const next = tabs[event.key === 'Home' ? 0 : event.key === 'End' ? 1 : 1 - index];
                next.click();
                next.focus();
            });
        });
        domainTable.querySelector('colgroup')?.remove();
        domainTable.tBodies[0].querySelectorAll('tr').forEach(row => {
            if (row !== empty && row.cells.length !== 6) row.remove();
        });
        jQuery(select).select2({width: '100%'}).on('change', sync);
        sync();
    }
    const source = document.getElementById('pe-chart-data');
    if (!source) return;
    const data = JSON.parse(source.textContent);
    if (!data) return;
    if (typeof ApexCharts === 'undefined') {
        ['pe-skm-count-chart', 'pe-skm-score-chart', 'pe-score-chart', 'pe-trend-chart', 'pe-service-chart'].forEach((id) => { const node = document.getElementById(id); if (node) node.textContent = 'Grafik belum dapat dimuat. Lihat ringkasan data pada kartu dan tabel.'; });
        return;
    }
    const colors = ['#087e82', '#93b6c3', '#7fbea9'];
    const skmOptions = {
        chart: {height: 290, toolbar: {show: false}, fontFamily: 'Poppins, sans-serif', animations: {enabled: false}, foreColor: '#8a9fa5'},
        colors: ['#087e82', '#75b5a0', '#709db8'], dataLabels: {enabled: false},
        grid: {borderColor: '#edf2f3', strokeDashArray: 4},
        noData: {text: 'Belum ada respons SKM pada periode ini'},
    };
    if (data.skm && document.getElementById('pe-skm-count-chart')) {
        new ApexCharts(document.getElementById('pe-skm-count-chart'), {
            ...skmOptions, chart: {...skmOptions.chart, type: 'bar'},
            series: [{name: 'Respons SKM', data: data.skm.counts}],
            plotOptions: {bar: {distributed: true, borderRadius: 5, columnWidth: '42%'}},
            legend: {show: false}, xaxis: {categories: data.skm.labels},
            yaxis: {min: 0, forceNiceScale: true, labels: {formatter: value => Number.isInteger(value) ? value.toString() : ''}},
            tooltip: {y: {formatter: value => value + ' respons'}},
        }).render();
        new ApexCharts(document.getElementById('pe-skm-score-chart'), {
            ...skmOptions, chart: {...skmOptions.chart, type: 'line'},
            series: data.skm.series, stroke: {width: 3, curve: 'straight'}, markers: {size: 4},
            legend: {position: 'top', horizontalAlign: 'left', fontSize: '12px'},
            xaxis: {categories: data.skm.months.map(month => new Date(Number(month.slice(0, 4)), Number(month.slice(5, 7)) - 1, 1).toLocaleDateString('id-ID', {month: 'long'})), labels: {rotate: -35, hideOverlappingLabels: true}},
            yaxis: {min: 1, max: 4, tickAmount: 3, labels: {formatter: value => value.toFixed(0)}},
            tooltip: {shared: true, intersect: false, y: {formatter: value => value == null ? 'Belum ada jawaban' : value.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' / 4'}},
        }).render();
    }
    if (!document.getElementById('pe-trend-chart')) return;
    new ApexCharts(document.getElementById('pe-score-chart'), {
        chart: {type: 'line', height: 300, toolbar: {show: false}, fontFamily: 'Poppins, sans-serif', animations: {enabled: false}, foreColor: '#8a9fa5'},
        series: data.scoreSeries, colors: ['#087e82', '#527fbc', '#cb8b37'],
        stroke: {width: 3, curve: 'straight'},
        markers: {size: 4, hover: {sizeOffset: 2}},
        dataLabels: {enabled: false},
        grid: {borderColor: '#edf2f3', strokeDashArray: 4},
        xaxis: {categories: data.labels, axisBorder: {show: false}, axisTicks: {show: false}, labels: {rotate: -35, hideOverlappingLabels: true}},
        yaxis: {min: 1, max: 5, tickAmount: 4, labels: {formatter: (value) => value.toFixed(0)}},
        legend: {position: 'top', horizontalAlign: 'left', fontSize: '12px'},
        tooltip: {shared: true, intersect: false, y: {formatter: (value) => value == null ? 'Belum ada jawaban' : value.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' / 5'}},
        noData: {text: 'Belum ada nilai pada periode ini'},
        responsive: [{breakpoint: 576, options: {chart: {height: 280}, legend: {fontSize: '12px'}}}],
    }).render();
    new ApexCharts(document.getElementById('pe-trend-chart'), {
        chart: {type: 'bar', height: 285, toolbar: {show: false}, fontFamily: 'Poppins, sans-serif', animations: {enabled: false}, foreColor: '#8a9fa5'},
        series: data.series, colors: colors,
        plotOptions: {bar: {borderRadius: 3, columnWidth: '60%'}},
        dataLabels: {enabled: false},
        stroke: {show: true, width: 2, colors: ['transparent']},
        grid: {borderColor: '#edf2f3', strokeDashArray: 4, padding: {left: 0, right: 0}},
        xaxis: {categories: data.labels, axisBorder: {show: false}, axisTicks: {show: false}, labels: {style: {fontSize: '12px'}, rotate: -35, hideOverlappingLabels: true}},
        yaxis: {min: 0, forceNiceScale: true, labels: {formatter: (value) => Number.isInteger(value) ? value.toString() : '', style: {fontSize: '12px'}}},
        legend: {position: 'top', horizontalAlign: 'left', fontSize: '12px', markers: {radius: 3}, itemMargin: {horizontal: 12, vertical: 8}},
        tooltip: {shared: true, intersect: false, y: {formatter: (value) => value + ' respons'}},
        responsive: [{breakpoint: 576, options: {chart: {height: 265}, legend: {fontSize: '12px', itemMargin: {horizontal: 6, vertical: 6}}}}],
    }).render();
    new ApexCharts(document.getElementById('pe-service-chart'), {
        chart: {type: 'donut', height: 300, fontFamily: 'Poppins, sans-serif', animations: {enabled: false}},
        series: data.services, labels: data.serviceLabels, colors: ['#087e82', '#75bdb5', '#c0d8e3', '#d6dde0'],
        stroke: {width: 4, colors: ['#fff']}, dataLabels: {enabled: false}, legend: {show: false},
        plotOptions: {pie: {donut: {size: '77%', labels: {show: true, name: {fontSize: '12px', color: '#8aa0a6'},
            value: {fontSize: '28px', fontWeight: 600, color: '#15373e'},
            total: {show: true, showAlways: true, label: 'Total respons', fontSize: '12px', color: '#8aa0a6', formatter: (chart) => chart.globals.seriesTotals.reduce((sum, value) => sum + value, 0).toString()},
        }}}},
        tooltip: {y: {formatter: (value) => value + ' respons'}},
        responsive: [{breakpoint: 576, options: {chart: {height: 260}, plotOptions: {pie: {donut: {labels: {value: {fontSize: '24px'}}}}}}}],
    }).render();
})();
