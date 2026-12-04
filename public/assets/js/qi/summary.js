function qualitySummaryTargetPrefix(direction) {
    direction = String(direction || "").trim().toUpperCase();
    return direction === "L" ? "≤ " : direction === "H" ? "≥ " : "";
}

const qualitySummaryMonths = [
    "Jan", "Feb", "Mar", "Apr", "Mei", "Jun",
    "Jul", "Agu", "Sep", "Okt", "Nov", "Des"
];
let qualitySummaryDepartmentData = [];
let summaryRankingPage = 1;
const summaryRankingPageSize = 6;
let qualitySummaryOverdueData = [];
const isDepartmentSummary = $(".quality-summary").attr("data-summary-path") === "qi/summarydept";
let summaryAchievementFilter = "";
$.fn.dataTable.ext.search.push(function (settings, _data, index) {
    if (!isDepartmentSummary || settings.nTable.id !== "qualitySummaryTable" || !summaryAchievementFilter) return true;
    return settings.aoData[index].nTr.dataset.achievement === summaryAchievementFilter;
});
$(document).on("click", "[data-summary-achievement]", function () {
    summaryAchievementFilter = this.dataset.summaryAchievement;
    $("[data-summary-achievement]").attr("aria-pressed", "false");
    $(this).attr("aria-pressed", "true");
    if ($.fn.DataTable.isDataTable("#qualitySummaryTable")) $("#qualitySummaryTable").DataTable().draw();
});

function qualitySummaryNumber(value) {
    const number = Number(value);
    return Number.isFinite(number) ? number : 0;
}

function qualitySummaryHasScore(row) {
    return row.rata_pencapaian != null
        && String(row.rata_pencapaian).trim() !== ""
        && Number.isFinite(Number(row.rata_pencapaian));
}

function qualitySummaryTargetRate(rows) {
    const assessed = rows.reduce((total, row) => total + qualitySummaryNumber(row.jumlah_dinilai_target), 0);
    const achieved = rows.reduce((total, row) => total + qualitySummaryNumber(row.jumlah_memenuhi_target), 0);
    return assessed ? achieved / assessed * 100 : null;
}

function qualitySummaryEscape(value) {
    return $("<div>").text(value == null || value === "" ? "-" : String(value)).html();
}

function summaryProgressState(value) {
    return value === null ? 'is-empty' : value <= 50 ? 'is-low' : value <= 80 ? 'is-medium' : 'is-complete';
}

function summaryProgressAgainstTarget(value, target, direction) {
    if (value === null || target == null || String(target).trim() === '') return null;
    const targetValue = Number(target);
    if (!Number.isFinite(targetValue) || targetValue < 0) return null;
    direction = String(direction || '').trim().toUpperCase();
    if (!['L', 'H'].includes(direction)) return null;
    if (targetValue === 0) return direction === 'L' ? (value <= 0 ? 100 : 0) : (value >= 0 ? 100 : 0);
    const progress = direction === 'L'
        ? (value === 0 ? 100 : targetValue / value * 100)
        : value / targetValue * 100;
    return Math.max(0, Math.min(100, progress));
}

function renderSummaryProgress(value, progressValue = value, useTargetStatus = false) {
    const empty = value === null;
    const state = useTargetStatus && progressValue !== null
        ? (progressValue < 100 ? 'is-low' : 'is-complete')
        : summaryProgressState(progressValue);
    const label = empty ? 'Belum dinilai' : value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
    return '<div class="department-rate ' + state + '"><strong>' + label + '</strong>'
        + '<div class="department-rate-track" aria-hidden="true"><span style="width:' + (progressValue === null ? 0 : Math.max(0, Math.min(100, progressValue))) + '%"></span></div></div>';
}

function aggregateQualityIndicators(rows, typeId) {
    const grouped = new Map();
    rows.filter(row => String(row.jenis_indikator_id || '').toLowerCase() === typeId).forEach(row => {
        const key = row.indikator_id || row.indikator_code || row.transaksi_id;
        if (!grouped.has(key)) grouped.set(key, {
            code: row.indikator_code, name: row.indikator, departments: new Set(), targets: new Set(),
            numerator: 0, denominator: 0, measurements: 0, rows: []
        });
        const item = grouped.get(key);
        if (row.department_id) item.departments.add(row.department_id);
        if (row.target != null && String(row.target).trim() !== '') item.targets.add(qualitySummaryTargetPrefix(row.target_capaian) + String(row.target));
        item.numerator += qualitySummaryNumber(row.total_numerator);
        item.denominator += qualitySummaryNumber(row.total_denominator);
        item.measurements += qualitySummaryNumber(row.jumlah_penilaian);
        item.rows.push(row);
    });
    return Array.from(grouped.values()).map(item => ({
        ...item,
        achievement: !item.measurements ? null : item.denominator === 0
            ? (item.numerator === 0 ? 100 : 0) : Math.min(100, item.numerator / item.denominator * 100),
        targetRate: qualitySummaryTargetRate(item.rows)
    }));
}

function renderQualityAggregateTables(rows) {
    const types = {};
    document.querySelectorAll(".summary-aggregate-tabs [data-type-id]").forEach(button => {
        types[button.dataset.aggregateKey] = button.dataset.typeId.toLowerCase();
    });
    const percent = value => value === null ? 'Belum dinilai'
        : value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
    Object.entries(types).forEach(([key, typeId]) => {
        const table = '#aggregate-' + key + '-table';
        if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
        const items = aggregateQualityIndicators(rows, typeId);
        const html = items.map((item, index) => '<tr>'
            + '<td class="ps-4">' + (index + 1) + '</td>'
            + '<td><div>' + qualitySummaryEscape(item.code) + '</div><div>' + qualitySummaryEscape(item.name) + '</div></td>'
            + '<td class="text-center">' + item.departments.size + '</td>'
            + '<td class="text-center">' + qualitySummaryEscape(Array.from(item.targets).join('%; ') + (item.targets.size ? '%' : '')) + '</td>'
            + '<td class="text-center">' + item.measurements.toLocaleString('id-ID') + '</td>'
            + '<td class="text-center">' + item.numerator.toLocaleString('id-ID') + '</td>'
            + '<td class="text-center">' + item.denominator.toLocaleString('id-ID') + '</td>'
            + '<td class="text-center">' + percent(item.achievement) + '</td>'
            + '<td class="text-end">' + renderSummaryProgress(item.targetRate) + '</td>'
            + '<td class="text-end pe-4"><button type="button" class="btn btn-sm btn-light-primary aggregate-departments" data-index="' + index + '" aria-expanded="false">Lihat departemen</button></td></tr>').join('');
        $('#aggregate-' + key + '-rows').html(html);
        const dataTable = initDataTable(table, '#aggregate-' + key + '-search', 10);
        $(table).off('click.aggregate', '.aggregate-departments').on('click.aggregate', '.aggregate-departments', function () {
            const row = dataTable.row($(this).closest('tr'));
            const opened = row.child.isShown();
            if (opened) {
                row.child.hide();
            } else {
                Object.keys(types).forEach(typeKey => {
                    const selector = '#aggregate-' + typeKey + '-table';
                    if (!$.fn.DataTable.isDataTable(selector)) return;
                    $(selector).DataTable().rows().every(function () {
                        if (!this.child.isShown()) return;
                        this.child.hide();
                        $(this.node()).find('.aggregate-departments')
                            .attr('aria-expanded', 'false').text('Lihat departemen');
                    });
                });
                row.child(renderAggregateDepartments(items[Number(this.dataset.index)].rows)).show();
                const detail = $(row.child()).find(".department-detail");
                initDataTable(detail.find("table")[0], detail.find("input[type='search']")[0], 10);
            }
            this.setAttribute('aria-expanded', String(!opened));
            this.textContent = opened ? 'Lihat departemen' : 'Tutup departemen';
        });
    });
}

function renderAggregateDepartments(rows) {
    const departments = new Map();
    rows.forEach(row => {
        const key = row.department_id || row.department || '';
        if (!departments.has(key)) departments.set(key, []);
        departments.get(key).push(row);
    });
    const percent = value => value === null ? 'Belum dinilai'
        : value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
    const body = Array.from(departments.values()).map((departmentRows, index) => {
        const numerator = departmentRows.reduce((sum, row) => sum + qualitySummaryNumber(row.total_numerator), 0);
        const denominator = departmentRows.reduce((sum, row) => sum + qualitySummaryNumber(row.total_denominator), 0);
        const measurements = departmentRows.reduce((sum, row) => sum + qualitySummaryNumber(row.jumlah_penilaian), 0);
        const targets = [...new Set(departmentRows.filter(row => row.target != null && String(row.target).trim() !== '').map(row => qualitySummaryTargetPrefix(row.target_capaian) + String(row.target)))];
        const achievement = !measurements ? null : denominator === 0 ? (numerator === 0 ? 100 : 0) : Math.min(100, numerator / denominator * 100);
        const rate = qualitySummaryTargetRate(departmentRows);
        const rateClass = summaryProgressState(rate);
        const achievedCount = departmentRows.reduce((sum, row) => sum + qualitySummaryNumber(row.jumlah_memenuhi_target), 0);
        const assessedCount = departmentRows.reduce((sum, row) => sum + qualitySummaryNumber(row.jumlah_dinilai_target), 0);
        return '<tr><td class="ps-4"><span class="department-row-number">' + (index + 1) + '</span></td>'
            + '<td><div class="department-name"><span class="department-icon"><i class="bi bi-building"></i></span><span>' + qualitySummaryEscape(departmentRows[0].department) + '</span></div></td>'
            + '<td class="text-center"><span class="department-target">' + qualitySummaryEscape(targets.map(target => target + '%').join('; ')) + '</span></td>'
            + '<td class="text-center"><span class="department-measurements">' + measurements.toLocaleString('id-ID') + '</span></td>'
            + '<td class="text-center">' + numerator.toLocaleString('id-ID') + '</td>'
            + '<td class="text-center">' + denominator.toLocaleString('id-ID') + '</td>'
            + '<td class="text-center fw-bold">' + percent(achievement) + '</td>'
            + '<td class="text-end pe-4"><div class="department-rate ' + rateClass + '"><strong>' + percent(rate) + '</strong>'
            + '<div class="department-rate-track" aria-hidden="true"><span style="width:' + (rate === null ? 0 : Math.max(0, Math.min(100, rate))) + '%"></span></div>'
            + '<small>' + (rate === null ? 'Belum ada penilaian' : achievedCount.toLocaleString('id-ID') + ' dari ' + assessedCount.toLocaleString('id-ID') + ' memenuhi target') + '</small></div></td></tr>';
    }).join('');
    return '<section class="card app-table-card department-detail my-3" aria-label="Rincian per departemen"><div class="card-header app-table-heading department-detail-heading">'
        + '<div><span class="summary-eyebrow">KONTRIBUSI UNIT</span><h4 class="app-table-title">Rincian per departemen</h4><p class="app-table-description">Capaian pengukuran dan pemenuhan target pada periode terpilih</p></div>'
        + '<span class="department-count"><i class="bi bi-buildings me-2"></i>' + departments.size + ' departemen</span>'
        + '<div class="app-table-search"><input type="search" class="form-control form-control-solid" placeholder="Cari departemen…" aria-label="Cari departemen pada rincian"></div></div>'
        + '<div class="card-body"><div class="table-responsive"><table class="table fs-8 gy-2 align-middle department-detail-table mb-0" data-datatable="manual">'
        + '<thead><tr class="fw-bolder text-muted"><th class="ps-4">#</th><th>Departemen</th><th class="text-center">Target</th>'
        + '<th class="text-center">Penilaian</th><th class="text-center">Total numerator</th><th class="text-center">Total denominator</th>'
        + '<th class="text-center">Capaian gabungan</th><th class="text-end pe-4">Ketercapaian target</th></tr></thead>'
        + '<tbody>' + body + '</tbody></table></div></div></section>';
}

function renderIndicatorTypeSummary(rows) {
    const typeCards = document.querySelectorAll("#summaryIndicatorTypes [data-indicator-type]");

    typeCards.forEach(card => {
        const typeId = card.dataset.indicatorType;
        const typeRows = rows.filter(row => String(row.jenis_indikator_id || "").toLowerCase() === typeId);
        const indicatorKey = row => String(row.indikator_id || row.indikator_code || row.transaksi_id || "");
        const indicators = new Set(typeRows.map(indicatorKey));
        const assessedCount = new Set(typeRows.filter(qualitySummaryHasScore).map(indicatorKey)).size;
        const average = qualitySummaryTargetRate(typeRows);

        card.querySelector("[data-type-count]").textContent = indicators.size.toLocaleString("id-ID");
        card.querySelector("[data-type-assessed]").textContent = assessedCount.toLocaleString("id-ID");
        const progress = card.querySelector("[data-type-progress]");
        card.querySelector("[data-type-bar]").style.width = (average === null ? 0 : average) + "%";
        if (average === null) {
            progress.removeAttribute("aria-valuenow");
            progress.setAttribute("aria-valuetext", "Belum ada penilaian");
        } else {
            progress.setAttribute("aria-valuenow", String(average));
            progress.removeAttribute("aria-valuetext");
        }
        card.querySelector("[data-type-average]").textContent = average === null
            ? "—"
            : average.toLocaleString("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + "%";
    });
}

let qualitySummaryRequest = null;
let qualitySummaryGeneration = 0;
function loadQualitySummary() {
    const generation = ++qualitySummaryGeneration;
    if (qualitySummaryRequest) qualitySummaryRequest.abort();
    const year = $("#selectsummaryperiode").val();

    showDataLoading("Menyiapkan ringkasan indikator", "Memuat capaian dan status pengisian periode terpilih.");
    qualitySummaryRequest = $.ajax({
        url: url + ($(".quality-summary").attr("data-summary-path") || "qi/summary") + "/summarydata",
        type: "POST",
        dataType: "JSON",
        data: { tahun: year, selected_department: $("#summary-user-department").val() }
    }).done(function (response) {
            if (generation !== qualitySummaryGeneration) return;
            summaryRankingPage = 1;
            if (response.responseCode !== "00") {
                $("#qualitySummaryRows").empty();
                renderQualitySummary([], []);
                Swal.fire({ icon: "info", title: "Data tidak tersedia", text: response.responseDesc || "Tidak ada data untuk periode ini." });
                return;
            }

            renderQualitySummary(response.responseResult || [], response.responseTrend || [], response.responseOverdue || [], response.responseAggregate);
            if (!isDepartmentSummary) renderSummaryTimeliness(response.responseTimeliness || []);
    }).fail(function (_xhr, status) {
        if (status === "abort" || generation !== qualitySummaryGeneration) return;
        Swal.fire({ icon: "error", title: "Gagal memuat data", text: "Ringkasan indikator tidak dapat dimuat. Muat ulang halaman untuk mencoba kembali." });
    });
}

function renderOverdueIndicators(rows) {
    qualitySummaryOverdueData = rows;
    const table = '#summary-overdue-table';
    if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
    $('#summary-overdue-count').text(rows.length.toLocaleString('id-ID'));
    $('#summary-overdue-total').text(rows.length.toLocaleString('id-ID'));
    const overdueMonths = rows.reduce((sum, row) => sum + (isDepartmentSummary
        ? (row.assessment_periods || []).filter(period => period.status === "missing").length
        : (row.overdue_months || []).length), 0);
    $('#summary-overdue-caption').text(rows.length
        ? rows.length.toLocaleString('id-ID') + ' indikator/departemen dengan ' + overdueMonths.toLocaleString('id-ID') + (isDepartmentSummary ? ' periode penilaian belum diisi.' : ' periode penilaian melewati batas waktu.')
        : (isDepartmentSummary ? 'Seluruh periode penilaian sudah terisi.' : 'Tidak ada pengisian yang melewati batas waktu pada periode ini.'));
    $('#summary-overdue-rows').html(rows.map((row, index) => {
        const missing = Array.isArray(row.overdue_months) ? row.overdue_months : [];
        const total = isDepartmentSummary && Array.isArray(row.assessment_periods) ? row.assessment_periods.length : missing.length;
        const periods = row.assessment_periods || [];
        const missingCount = periods.filter(period => period.status === "missing").length;
        const statusBadge = (tone, label) => '<button type="button" class="badge badge-light-' + tone + ' border-0 cursor-pointer summary-overdue-detail" data-index="' + index + '" aria-label="Lihat status seluruh periode: ' + label + '">' + label + '</button>';
        const status = isDepartmentSummary
            ? statusBadge(missingCount ? "danger" : "success", missingCount + " belum diisi")
            : '<span class="badge badge-light-warning">Batas waktu berakhir</span>';
        return '<tr><td class="ps-4">' + (index + 1) + '</td>'
            + '<td>' + qualitySummaryEscape(row.department) + '</td>'
            + '<td><div>' + qualitySummaryEscape(row.indikator_code) + '</div><div>' + qualitySummaryEscape(row.indikator) + '</div></td>'
            + '<td>' + qualitySummaryEscape(row.jenis) + '</td>'
            + (isDepartmentSummary ? '' : '<td class="text-center"><button type="button" class="badge badge-light-info border-0 cursor-pointer summary-overdue-detail" data-index="' + index + '" aria-label="Lihat rincian ' + total + ' periode penilaian">' + total + '</button></td>')
            + '<td class="text-end pe-4">' + status + '</td></tr>';
    }).join(''));
    initDataTable(table, '#summary-overdue-search', 10, {
        language: { emptyTable: isDepartmentSummary ? 'Seluruh periode penilaian sudah terisi atau belum ada indikator pada unit ini.' : 'Tidak ada indikator yang belum diisi melewati batas waktu pada periode ini.' }
    });
}

function renderQualitySummary(rows, monthlyTrend, overdueRows = [], aggregateRows = null) {
    rows = Array.isArray(rows) ? rows : [];
    monthlyTrend = Array.isArray(monthlyTrend) ? monthlyTrend : [];
    renderIndicatorTypeSummary(rows);
    renderQualityAggregateTables(Array.isArray(aggregateRows) ? aggregateRows : rows);
    renderOverdueIndicators(Array.isArray(overdueRows) ? overdueRows : []);

    const dimensionRadar = document.getElementById("summaryDimensionRadar");
    if (dimensionRadar) {
        if (dimensionRadar.chart) dimensionRadar.chart.destroy();
        const dimensions = [
            ["Keselamatan", "dimensi_mutu_keselamatan"],
            ["Tepat waktu", "dimensi_mutu_waktu"],
            ["Efektif", "dimensi_mutu_efektif"],
            ["Efisien", "dimensi_mutu_efesien"],
            ["Berfokus pada pasien", "dimensi_mutu_pasien"],
            ["Terintegrasi", "dimensi_mutu_integrasi"]
        ];
        const dimensionValues = dimensions.map(([label, field]) => {
            const assessed = rows.filter(row => (row[field] === "Y" || row[field] === 1 || row[field] === "1")
                && qualitySummaryHasScore(row));
            return { label, value: qualitySummaryTargetRate(assessed) };
        });
        const hasValues = dimensionValues.some(item => item.value !== null);
        $("#summaryDimensionRadarEmpty").toggleClass("d-none", hasValues);
        $(dimensionRadar).toggleClass("d-none", !hasValues);
        renderSummaryRanking(dimensionRadar, dimensionValues
            .filter(item => item.value !== null)
            .sort((a, b) => b.value - a.value)
            .map(item => ({label: item.label, value: item.value, description: "Penilaian yang memenuhi target pada dimensi ini"})));

    }

    const nationalRows = rows.filter(row => row.kategori === "Nasional Mutu");
    const scoredRows = rows.filter(qualitySummaryHasScore);
    const average = qualitySummaryTargetRate(rows);
    const departments = new Set(rows.map(row => row.department).filter(Boolean));

    $("#summary-total-indicators").text(rows.length.toLocaleString("id-ID"));
    $("#summary-national-indicators").text(nationalRows.length.toLocaleString("id-ID"));
    $("#summary-assessed-indicators").text(scoredRows.length.toLocaleString("id-ID"));
    $("#summary-average").text(average === null ? "Belum dinilai" : average.toLocaleString("id-ID", { maximumFractionDigits: 2 }) + "%");
    $('#summary-target-progress').css('width', (average === null ? 0 : Math.max(0, Math.min(100, average))) + '%');
    $('[data-summary-period]').text($('#selectsummaryperiode').val() || '—');
    $("#summary-departments").text(departments.size.toLocaleString("id-ID"));

    const tableRows = rows.map(function (row, index) {
        const categoryBadge = "<span class='badge badge-light-primary'>" + qualitySummaryEscape(row.jenis) + "</span>";
        const targetValue = row.target == null || row.target === "" ? "-" : qualitySummaryTargetPrefix(row.target_capaian) + qualitySummaryEscape(row.target);
        const targetDirection = row.target_capaian === "H" ? "Lebih tinggi lebih baik"
            : row.target_capaian === "L" ? "Lebih rendah lebih baik"
            : row.target_capaian === "R" ? "Rentang"
            : "Operator target belum ditentukan atau belum didukung";
        const unit = row.satuan ? " " + qualitySummaryEscape(row.satuan) : "";
        const score = qualitySummaryHasScore(row) ? qualitySummaryNumber(row.rata_pencapaian) : null;
        const achievement = renderSummaryProgress(score, summaryProgressAgainstTarget(score, row.target, row.target_capaian), true);
        const progress = summaryProgressAgainstTarget(score, row.target, row.target_capaian);
        const achieved = progress === null ? "" : progress >= 100 ? "yes" : "no";
        return "<tr data-achievement='" + achieved + "' data-department-id='" + qualitySummaryEscape(row.department_id || "") + "'>"
            + "<td class='ps-4'>" + (index + 1) + "</td>"
            + "<td>" + qualitySummaryEscape(row.department) + "</td>"
            + "<td><div>"+qualitySummaryEscape(row.indikator_code)+"</div><div>" + qualitySummaryEscape(row.indikator) + "</div><div>"+categoryBadge+"</div></td>"
            + "<td class='text-center'><span class='fw-bold'>" + targetValue + "</span>" + (!qualitySummaryTargetPrefix(row.target_capaian) ? "<div><span class='badge badge-light-warning text-wrap'>Operator target belum ditentukan atau belum didukung</span></div>" : "") + "</td>"
            + "<td class='text-center'><span class='fw-bold'>" + unit + "</span>" + (targetDirection ? "<div class='text-muted fs-8'>" + targetDirection + "</div>" : "") + "</td>"
            + "<td class='text-center'>" + qualitySummaryNumber(row.jumlah_penilaian).toLocaleString("id-ID") + " / " + (row.jumlah_periode == null ? "—" : row.jumlah_periode) + "<div class='text-muted'>" + qualitySummaryEscape(row.frekuensi) + "</div></td>"
            + "<td class='text-end pe-4'>" + achievement + "</td>"
            + "<td class='text-center'><button type='button' class='btn btn-sm btn-light-primary summary-compare' data-indicator='" + qualitySummaryEscape(row.indikator_id || "") + "' data-department='" + qualitySummaryEscape(row.department_id || "") + "'><i class='bi bi-bar-chart-line me-1' aria-hidden='true'></i>Compare</button></td>"
            + "</tr>";
    }).join("");

    if ($.fn.DataTable.isDataTable("#qualitySummaryTable")) {
        $("#qualitySummaryTable").DataTable().destroy();
    }
    $("#qualitySummaryRows").html(tableRows);
    initDataTable("#qualitySummaryTable", "#qualitySummarySearch", 10);
    $("#qualitySummaryTable").DataTable().draw();

    const trendData = qualitySummaryMonths.map(function (month, index) {
        const monthKey = String(index + 1).padStart(2, "0");
        const department = monthlyTrend.find(item => String(item.bulan).padStart(2, "0") === monthKey && item.kategori === "Departemen");
        const national = monthlyTrend.find(item => String(item.bulan).padStart(2, "0") === monthKey && item.kategori === "Nasional Mutu");
        return {
            periode: month,
            department: department ? qualitySummaryTargetRate([department]) : null,
            national: national ? qualitySummaryTargetRate([national]) : null
        };
    });

    const trendChart = document.getElementById('summaryTrendChart');
    if (trendChart) {
        if (trendChart.chart) trendChart.chart.destroy();
        trendChart.chart = new ApexCharts(trendChart, {
            chart: { type: 'line', height: 320, toolbar: { show: false }, fontFamily: 'Poppins, sans-serif' },
            series: isDepartmentSummary ? rows.map(row => ({
                name: (row.indikator_code || "") + " " + row.indikator,
                data: qualitySummaryMonths.map((_month, index) => {
                    const point = monthlyTrend.find(item => item.indikator_id === row.indikator_id && Number(item.bulan) === index + 1);
                    return point ? qualitySummaryTargetRate([point]) : null;
                })
            })) : [
                { name: 'Indikator Departemen', data: trendData.map(item => item.department) },
                { name: 'Indikator Nasional Mutu', data: trendData.map(item => item.national) }
            ],
            xaxis: { type: 'category', categories: qualitySummaryMonths },
            yaxis: {
                min: 0, max: 100, title: { text: 'Ketercapaian target (%)' },
                labels: { formatter: value => Number(value).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%' }
            },
            colors: ['#087e82', '#75bdb5'],
            legend: { position: 'top', horizontalAlign: 'left' },
            grid: { borderColor: '#edf2f4', strokeDashArray: 3 },
            stroke: { curve: 'straight', width: 3 },
            markers: { size: 4 },
            dataLabels: { enabled: false },
            noData: { text: 'Tidak ada data pada periode ini' },
            tooltip: { shared: true, intersect: false, y: { formatter: value => value == null ? 'Belum dinilai' : value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%' } }
        });
        trendChart.chart.render();
    }

    const departmentStats = {};
    rows.forEach(function (row) {
        if (!row.department) return;
        if (!departmentStats[row.department]) {
            departmentStats[row.department] = { department: row.department, total: 0, count: 0, indicators: 0, assessed: 0 };
        }
        departmentStats[row.department].indicators++;
        departmentStats[row.department].total += qualitySummaryNumber(row.jumlah_memenuhi_target);
        departmentStats[row.department].count += qualitySummaryNumber(row.jumlah_dinilai_target);
        if (qualitySummaryNumber(row.jumlah_dinilai_target) > 0) departmentStats[row.department].assessed++;
    });

    qualitySummaryDepartmentData = isDepartmentSummary ? rows.map(row => ({
        department: (row.indikator_code || "") + " " + row.indikator,
        average: qualitySummaryTargetRate([row]),
        assessed: qualitySummaryNumber(row.jumlah_dinilai_target),
        indicators: qualitySummaryNumber(row.jumlah_penilaian)
    })).filter(item => item.average !== null) : Object.values(departmentStats).map(function (item) {
        return {
            department: item.department,
            average: item.count ? Number((item.total / item.count * 100).toFixed(2)) : null,
            assessed: item.assessed,
            indicators: item.indicators
        };
    }).filter(item => item.average !== null);
    drawQualitySummaryDepartmentChart();
}

function renderSummaryRanking(container, items) {
    const list = document.createElement("ul");
    list.className = "summary-ranking list-unstyled mb-0";
    items.forEach(item => {
        const row = document.createElement("li");
        row.className = "mb-4";
        const heading = document.createElement("div");
        heading.className = "d-flex justify-content-between align-items-baseline gap-3 mb-2";
        const label = document.createElement("span");
        label.className = "text-muted";
        label.textContent = item.label;
        const value = document.createElement("strong");
        value.className = "text-end";
        value.textContent = item.value.toLocaleString("id-ID", {maximumFractionDigits: 2}) + "%";
        heading.append(label, value);
        const track = document.createElement("div");
        track.className = "progress summary-ranking-progress";
        track.setAttribute("aria-hidden", "true");
        const bar = document.createElement("div");
        bar.className = "progress-bar";
        bar.style.width = Math.max(0, Math.min(100, item.value)) + "%";
        track.append(bar);
        const description = document.createElement("small");
        description.className = "text-muted";
        description.textContent = item.description;
        row.append(heading, track, description);
        list.append(row);
    });
    container.replaceChildren(list);
}

function drawQualitySummaryDepartmentChart() {
    const chartElement = document.getElementById("summaryDepartmentChart");
    if (!chartElement) return;
    if (chartElement.chart) chartElement.chart.destroy();

    const ranked = [...qualitySummaryDepartmentData].sort((a, b) => b.average - a.average);
    const pageCount = Math.max(1, Math.ceil(ranked.length / summaryRankingPageSize));
    summaryRankingPage = Math.max(1, Math.min(summaryRankingPage, pageCount));
    const start = (summaryRankingPage - 1) * summaryRankingPageSize;
    const visible = isDepartmentSummary ? ranked.slice(start, start + summaryRankingPageSize) : ranked.slice(0, 6);
    if (isDepartmentSummary) {
        $("#summary-ranking-footer").toggleClass("d-none", ranked.length === 0);
        $("#summary-ranking-info").text(ranked.length ? (start + 1) + "–" + (start + visible.length) + " dari " + ranked.length + " indikator" : "");
        const pageButton = (page, label, disabled = false) =>
            '<li class="page-item' + (page === summaryRankingPage && typeof label === "number" ? ' active' : '') + '">' +
            '<button type="button" class="page-link" data-ranking-page="' + page + '"' +
            (disabled ? ' disabled' : '') + (page === summaryRankingPage && typeof label === "number" ? ' aria-current="page"' : '') + '>' + label + '</button></li>';
        const first = Math.max(1, Math.min(summaryRankingPage - 2, pageCount - 4));
        let pages = pageButton(summaryRankingPage - 1, "Sebelumnya", summaryRankingPage === 1);
        for (let page = first; page <= Math.min(pageCount, first + 4); page++) pages += pageButton(page, page);
        pages += pageButton(summaryRankingPage + 1, "Berikutnya", summaryRankingPage === pageCount);
        $("#summary-ranking-pages").html(pages);
    }
    const empty = visible.length === 0;
    $("#summaryDepartmentEmpty").toggleClass("d-none", !empty);
    $(chartElement).toggleClass("d-none", empty);
    $("#summaryDepartmentCaption").text(isDepartmentSummary ? "Peringkat indikator unit berdasarkan persentase penilaian yang memenuhi target." : `Menampilkan ${visible.length} dari ${ranked.length} departemen · capaian tertinggi. Seluruh unit tersedia pada tabel detail.`);
    if (empty) return;

    renderSummaryRanking(chartElement, visible.map(item => ({
        label: item.department,
        value: item.average,
        description: isDepartmentSummary ? item.assessed.toLocaleString("id-ID") + " penilaian dengan target" : item.assessed.toLocaleString("id-ID") + " dari " + item.indicators.toLocaleString("id-ID") + " indikator sudah dinilai"
    })));
}

$(document).on("click", "[data-ranking-page]", function () {
    summaryRankingPage = Number(this.dataset.rankingPage);
    drawQualitySummaryDepartmentChart();
    const button = document.querySelector('[data-ranking-page][aria-current="page"]');
    if (button) button.focus({ preventScroll: true });
});

$(document).on("change", "#selectsummaryperiode", loadQualitySummary);
$(document).on("change", "#summary-user-department", loadQualitySummary);
$(document).on('click', '.summary-aggregate-tabs [data-aggregate-target]', function () {
    const buttons = $('.summary-aggregate-tabs [data-aggregate-target]');
    buttons.attr('aria-pressed', 'false');
    $(this).attr('aria-pressed', 'true');
    buttons.each(function () {
        $(this.getAttribute('data-aggregate-target')).removeClass('show active');
    });
    const panel = $(this.getAttribute('data-aggregate-target')).addClass('show active');
    $('#summary-aggregate-filter-status').text('Menampilkan agregat ' + this.textContent.trim() + '.');
    const table = panel.find('table').first();
    if (table.length && $.fn.DataTable.isDataTable(table[0])) table.DataTable().columns.adjust();
});
loadQualitySummary();

function updateSummaryNavigation() {
    const links = document.querySelectorAll("#summary-navigation .app-filter-option");
    const target = window.location.hash || "#summary-types";
    links.forEach(link => {
        if (link.getAttribute("href") === target) link.setAttribute("aria-current", "location");
        else link.removeAttribute("aria-current");
    });
}
window.addEventListener("hashchange", updateSummaryNavigation);
if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", updateSummaryNavigation);
} else {
    updateSummaryNavigation();
}

$(document).on("click", ".summary-overdue-detail", function () {
    const row = qualitySummaryOverdueData[Number(this.dataset.index)];
    if (!row) return;
    $("#summary-overdue-detail-indicator").text(row.indikator || "—");
    $("#summary-overdue-detail-department").text(row.department || "—");
    $("#summary-overdue-detail-frequency").text(row.frekuensi || "—");
    const periods = isDepartmentSummary && Array.isArray(row.assessment_periods)
        ? row.assessment_periods
        : (row.overdue_months || []).map(label => ({ label, status: 'missing' }));
    $("#summary-overdue-detail-count").text(periods.length.toLocaleString("id-ID"));
    const monthNames = ["Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
    const groups = new Map();
    const daily = String(row.frekuensi).trim().toLowerCase() === "harian";
    periods.forEach(period => {
        const date = daily ? /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(period.label) : null;
        const key = date ? date[3] + "-" + date[2] : "periods";
        if (!groups.has(key)) groups.set(key, {
            title: date ? monthNames[Number(date[2]) - 1] + " " + date[3] : "Periode pelaporan",
            dates: []
        });
        groups.get(key).dates.push({label: date ? date[1] : period.label, full: period.label, status: period.status});
    });
    $("#summary-overdue-detail-periods").html(Array.from(groups.values()).map(group =>
        "<section class='" + (daily ? "col-12 col-md-6 col-xl-4" : "col-12") + "'><div class='border rounded-3 p-4 h-100'>" +
        "<div class='d-flex align-items-center justify-content-between gap-3 mb-4'>" +
        "<h3 class='fs-6 fw-semibold mb-0'>" + qualitySummaryEscape(group.title) + "</h3>" +
        "<span class='badge badge-light-warning'>" + group.dates.length + "</span></div>" +
        "<ul class='list-unstyled mb-0 gap-2 " + (daily ? "summary-overdue-date-grid" : "summary-overdue-period-grid") + "'>" + group.dates.map(date => {
            const state = {
                filled: { palette: "teal", icon: "check-circle-fill", label: "Sudah diisi" },
                missing: { palette: "red", icon: "x-circle-fill", label: "Belum diisi" },
                upcoming: { palette: "yellow", icon: "clock-fill", label: "Belum waktu pengisian" }
            }[date.status];
            const description = qualitySummaryEscape(date.full + " — " + state.label);
            return "<li class='summary-overdue-date rounded px-3 py-2' style='background:var(--app-status-" + state.palette + "-bg);color:var(--app-status-" + state.palette + "-text)' aria-label='" +
                description + "' title='" + description + "'><i class='bi bi-" + state.icon + " me-2' style='color:inherit' aria-hidden='true'></i><span>" + qualitySummaryEscape(date.label) +
                "</span></li>";
        }).join("") + "</ul></div></section>"
    ).join(""));
    bootstrap.Modal.getOrCreateInstance(document.getElementById("summary-overdue-detail-modal")).show();
});

function renderSummaryTimeliness(rows) {
    const table = "#summary-timeliness-table";
    if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
    $("#summary-timeliness-rows").html(rows.map(row => {
        const tone = row.rate == null ? "empty" : Number(row.rate) < 50 ? "red" : Number(row.rate) >= 90 ? "teal" : "yellow";
        return "<tr><td>" + qualitySummaryEscape(row.department) + "</td>" +
        ["ontime", "late"].map(key =>
            "<td>" + Number(row[key] || 0).toLocaleString("id-ID") + "</td>"
        ).join("") +
        "<td data-order='" + (row.rate == null ? -1 : Number(row.rate)) + "'>" +
        "<div class='summary-timeliness-rate is-" + tone + " d-flex flex-column gap-2'>" +
        "<span class='fw-semibold'>" + (row.rate == null ? "—" : Number(row.rate).toLocaleString("id-ID", {minimumFractionDigits: 2, maximumFractionDigits: 2}) + "%") + "</span>" +
        (row.rate == null ? "<span class='text-muted'>Belum ada periode yang dinilai</span>" :
            "<div class='progress h-6px' role='progressbar' aria-label='Kepatuhan ketepatan waktu' aria-valuemin='0' aria-valuemax='100' aria-valuenow='" +
            Math.max(0, Math.min(100, Number(row.rate))) + "'><div class='progress-bar' style='width:" +
            Math.max(0, Math.min(100, Number(row.rate))) + "%'></div></div>") +
        "</div></td></tr>";
    }).join(""));
    initDataTable(table, "#summary-timeliness-search", 10);
}

let summaryCompareRequest = null;
let summaryCompareGeneration = 0;
let summaryCompareRows = [];

function drawSummaryCompareModal() {
    const element = document.getElementById("summary-compare-chart");
    if (element.chart) { element.chart.destroy(); element.chart = null; }
    if (!summaryCompareRows.length) return;
    const percent = value => value == null ? "Belum dinilai"
        : Number(value).toLocaleString("id-ID", {maximumFractionDigits: 2}) + "%";
    element.chart = new ApexCharts(element, {
        chart: {type: "bar", height: 360, toolbar: {show: false}, fontFamily: "Poppins, sans-serif"},
        series: [{name: "Rata-rata capaian", data: summaryCompareRows.map(row =>
            row.rata_pencapaian == null ? null : Number(row.rata_pencapaian))}],
        colors: ["#087e82"],
        plotOptions: {bar: {borderRadius: 5, columnWidth: "45%"}},
        dataLabels: {enabled: false},
        xaxis: {categories: summaryCompareRows.map(row => String(row.tahun)), title: {text: "Periode pelaporan"}},
        yaxis: {min: 0, max: 100, title: {text: "Rata-rata capaian (%)"}, labels: {formatter: percent}},
        grid: {borderColor: "#edf2f4", strokeDashArray: 3},
        tooltip: {y: {formatter: percent}},
        noData: {text: "Belum ada penilaian"}
    });
    element.chart.render();
}

$(document).on("click", ".summary-compare", function () {
    const generation = ++summaryCompareGeneration;
    if (summaryCompareRequest) summaryCompareRequest.abort();
    summaryCompareRows = [];
    $("#summary-compare-caption").text("");
    $("#summary-compare-message").text("Memuat perbandingan…").prop("hidden", false);
    $("#summary-compare-chart").prop("hidden", true);
    const modal = document.getElementById("summary-compare-modal");
    bootstrap.Modal.getOrCreateInstance(modal).show();
    summaryCompareRequest = $.ajax({
        url: url + ($(".quality-summary").attr("data-summary-path") || "qi/summary") + "/comparedata", method: "POST", dataType: "json",
        data: {indikator_id: this.dataset.indicator, department_id: this.dataset.department, selected_department: $("#summary-user-department").val()},
        beforeSend: function () { showDataLoading("Menyiapkan perbandingan", "Memuat capaian indikator pada seluruh periode pelaporan."); }
    }).done(function (response) {
        if (generation !== summaryCompareGeneration) return;
        summaryCompareRows = response.responseCode === "00" && Array.isArray(response.responseResult) ? response.responseResult : [];
        $("#summary-compare-message").text(response.responseCode !== "00" ? response.responseDesc || "Gagal memuat perbandingan."
            : "Indikator belum tersedia pada periode pelaporan.").prop("hidden", summaryCompareRows.length > 0);
        $("#summary-compare-chart").prop("hidden", !summaryCompareRows.length);
        if (summaryCompareRows.length) {
            $("#summary-compare-caption").text(summaryCompareRows[0].indikator + " · " + (summaryCompareRows[0].department || "Tanpa departemen"));
            drawSummaryCompareModal();
        }
    }).fail(function (xhr, status) {
        if (status !== "abort" && generation === summaryCompareGeneration)
            $("#summary-compare-message").text("Perbandingan gagal dimuat. Tutup modal lalu coba kembali.").prop("hidden", false);
    });
});
$("#summary-compare-modal").on("shown.bs.modal", drawSummaryCompareModal).on("hidden.bs.modal", function () {
    summaryCompareGeneration++;
    if (summaryCompareRequest) summaryCompareRequest.abort();
    summaryCompareRows = [];
    const element = document.getElementById("summary-compare-chart");
    if (element.chart) { element.chart.destroy(); element.chart = null; }
});
