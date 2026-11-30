let masterIndicatorRecords = [];
let masterIndicatorStatus = 'all';
$.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
    if (settings.nTable.id !== 'datamasterindikator_table' || masterIndicatorStatus === 'all') return true;
    const row = settings.aoData[dataIndex].nTr;
    return row && row.dataset.active === masterIndicatorStatus;
});
$('#datamasterindikator_table').on('draw.dt.masterIndicatorStatus', function () {
    const table = $(this).DataTable();
    const label = {all: 'Semua', '1': 'Aktif', '0': 'Nonaktif'}[masterIndicatorStatus];
    $('#master-indikator-status-caption').text(label + ' · Menampilkan ' + table.rows({search: 'applied'}).count().toLocaleString('id-ID') + ' dari ' + table.rows().count().toLocaleString('id-ID') + ' indikator.');
});
$('#master-indikator-status-options').on('click', '[data-status]', function () {
    masterIndicatorStatus = this.dataset.status;
    $('#master-indikator-status-options [data-status]').attr('aria-pressed', 'false');
    $(this).attr('aria-pressed', 'true');
    if ($.fn.DataTable.isDataTable('#datamasterindikator_table')) $('#datamasterindikator_table').DataTable().draw();
});

datamasterindikator();

function finishIndicatorLoading() {
    window.showDataLoading.owner = null;
    Swal.close();
}
$('#master-indikator-refresh').on('click', datamasterindikator);


function getdata(btn){

    $("#modal_edit_masterindikator_indikatorid").val(btn.data("indikatorid"));
    $("#modal_edit_masterindikator_indikator").val(btn.data("indikator"));
    $("#modal_edit_masterindikator_dasarpemikiran").val(btn.data("dasar_pemikiran"));
    $("#modal_edit_masterindikator_tujuan").val(btn.data("tujuan"));
    $("#modal_edit_masterindikator_definisi").val(btn.data("definisi"));
    $("#modal_edit_masterindikator_numerator").val(btn.data("numerator"));
    $("#modal_edit_masterindikator_denominator").val(btn.data("denumerator"));
    $("#modal_edit_masterindikator_formula").val(btn.data("formula"));
    $("#modal_edit_masterindikator_populasi").val(btn.data("populasi"));
    $("#modal_edit_masterindikator_kriteriainklusi").val(btn.data("inklusi"));
    $("#modal_edit_masterindikator_kriteriaeksklusi").val(btn.data("eksklusi"));
    $("#modal_edit_masterindikator_instrumen").val(btn.data("instrument"));

    $("#modal_edit_masterindikator_satuanid").val(btn.data("satuan_id")).trigger("change");
    $("#modal_edit_masterindikator_frekuensiid").val(btn.data("frekuensi_id")).trigger("change");
    $("#modal_edit_masterindikator_sumberid").val(btn.data("sumber_id")).trigger("change");
    $("#modal_edit_masterindikator_donabedianid").val(btn.data("donabedian_id")).trigger("change");
    $("#modal_edit_masterindikator_targetcapaian").val(btn.data("target_capaian")).trigger("change");
    $("#modal_edit_masterindikator_benchmarkid").val(btn.data("benchmark_id")).trigger("change");
    $("#modal_edit_masterindikator_jenis").val(btn.data("jenis_indikatorid")).trigger("change");

    $("#modal_edit_masterindikator_dimensikeselamatan").prop("checked", btn.data("dimensi_keselamatan") === "Y");
    $("#modal_edit_masterindikator_dimensiwaktu").prop("checked", btn.data("dimensi_waktu") === "Y");
    $("#modal_edit_masterindikator_dimensiefektif").prop("checked", btn.data("dimensi_efektif") === "Y");
    $("#modal_edit_masterindikator_dimensiefisien").prop("checked", btn.data("dimensi_efisien") === "Y");
    $("#modal_edit_masterindikator_dimensipasien").prop("checked", btn.data("dimensi_pasien") === "Y");
    $("#modal_edit_masterindikator_dimensiintegrasi").prop("checked", btn.data("dimensi_integrasi") === "Y");

}

function updateActivation(el) {
    if (el.data('submitting')) return;
    const isActive = String(el.data('active')) === '1';
    Swal.fire({
        titleText: isActive ? 'Nonaktifkan indikator?' : 'Aktifkan indikator?',
        text: isActive ? 'Status master indikator akan diubah menjadi nonaktif.' : 'Status master indikator akan diubah menjadi aktif.',
        icon: 'question',
        showCancelButton: true,
        buttonsStyling: false,
        confirmButtonText: isActive ? 'Nonaktifkan' : 'Aktifkan',
        cancelButtonText: 'Batal',
        customClass: {confirmButton: 'btn btn-primary', cancelButton: 'btn btn-light ms-3'}
    }).then(function (result) {
        if (!result.isConfirmed) return;
        $.ajax({
            url: url + 'qi/masterindikator/updateindikator',
            type: 'POST',
            data: {indikatorid: el.data('indikatorid'), active: isActive ? 0 : 1},
            dataType: 'JSON',
            beforeSend: function () {
                el.data('submitting', true);
                showDataLoading('Memperbarui status', 'Menyimpan status master indikator.');
            },
            success: function (response) {
                finishIndicatorLoading();
                if (response.responseCode === '00') {
                    datamasterindikator();
                } else {
                    Swal.fire({titleText: 'Status belum tersimpan', text: response.responseDesc, icon: 'error'});
                }
            },
            error: function () {
                finishIndicatorLoading();
                Swal.fire({titleText: 'Gagal memperbarui status', text: 'Silakan coba kembali.', icon: 'error'});
            },
            complete: function () {
                el.data('submitting', false);
            }
        });
    });
}

function datamasterindikator() {
    $.ajax({
        url       : url+"qi/masterindikator/datamasterindikator",
        type      : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            showDataLoading('Menyiapkan indikator', 'Memuat definisi dan status indikator organisasi.');

            $("#master-indikator-refresh").prop("disabled", true);
            $("#master-indikator-feedback").prop("hidden", true);
        },
        success: function (response) {
            finishIndicatorLoading();
            const rows = response.responseCode === "00" && Array.isArray(response.responseResult)
                ? response.responseResult : [];
            const escapeValue = value => String(value ?? '').replace(/[&<>"']/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[character]));
            masterIndicatorRecords = rows;
            const result = rows.map(row => Object.fromEntries(
                Object.entries(row).map(([key, value]) => [key, escapeValue(value)])
            ));

            let tableResult = "";

            for (var i in result) {
                const avatar        = `${url}assets/media/avatars/${result[i].last_update_by}.jpg`;
                const avatarDefault = `${url}assets/media/avatars/blank.png`;

                var getvariabel = "";
                    getvariabel += " data-indikatorid='" + result[i].indikator_id + "'";
                    getvariabel += " data-indikator=\"" + result[i].indikator + "\"";
                    getvariabel += " data-dasar_pemikiran=\"" + result[i].dasar_pemikiran + "\"";
                    getvariabel += " data-jenis_indikatorid=\"" + result[i].jenis_indikator_id + "\"";
                    getvariabel += " data-tujuan=\"" + result[i].tujuan + "\"";
                    getvariabel += " data-definisi=\"" + result[i].definisi + "\"";
                    getvariabel += " data-numerator=\"" + result[i].numerator + "\"";
                    getvariabel += " data-denumerator=\"" + result[i].denumerator + "\"";
                    getvariabel += " data-formula=\"" + result[i].formula + "\"";
                    getvariabel += " data-populasi=\"" + result[i].populasi + "\"";
                    getvariabel += " data-inklusi=\"" + result[i].inklusi + "\"";
                    getvariabel += " data-eksklusi=\"" + result[i].eksklusi + "\"";
                    getvariabel += " data-instrument=\"" + result[i].instrument + "\"";
                    getvariabel += " data-satuan_id=\"" + result[i].satuan_id + "\"";
                    getvariabel += " data-frekuensi_id=\"" + result[i].frekuensi_id + "\"";
                    getvariabel += " data-sumber_id=\"" + result[i].sumber_id + "\"";
                    getvariabel += " data-donabedian_id=\"" + result[i].donabedian_id + "\"";
                    getvariabel += " data-target_capaian=\"" + result[i].target_capaian + "\"";
                    getvariabel += " data-benchmark_id=\"" + result[i].benchmark_id + "\"";
                    getvariabel += " data-active=\"" + result[i].active + "\"";
                    getvariabel += " data-dimensi_keselamatan=\"" + result[i].dimensi_mutu_keselamatan + "\"";
                    getvariabel += " data-dimensi_waktu=\"" + result[i].dimensi_mutu_waktu + "\"";
                    getvariabel += " data-dimensi_efektif=\"" + result[i].dimensi_mutu_efektif + "\"";
                    getvariabel += " data-dimensi_efisien=\"" + result[i].dimensi_mutu_efesien + "\"";
                    getvariabel += " data-dimensi_pasien=\"" + result[i].dimensi_mutu_pasien + "\"";
                    getvariabel += " data-dimensi_integrasi=\"" + result[i].dimensi_mutu_integrasi + "\"";
                    


                let btnaction = "";

                btnaction += "<a href='javascript:void(0);' class='dropdown-item btn btn-sm "+(result[i].active === '1' ? 'text-danger' : 'text-success')+"' "+getvariabel+" data-active='"+result[i].active+"' onclick='updateActivation($(this));'><i class='bi "+(result[i].active === '1' ? 'bi-x-circle text-danger' : 'bi-check-circle text-success')+" me-4'></i>"+(result[i].active === '1' ? 'Nonaktifkan' : 'Aktifkan')+"</a>";
                btnaction += "<a class='dropdown-item btn btn-sm text-primary' data-bs-toggle='modal' data-bs-target='#modal_edit_masterindikator' "+getvariabel+" onclick='getdata($(this));'><i class='bi bi-pencil text-primary me-4'></i>Edit</a>";

                tableResult += "<tr data-active='" + result[i].active + "'>";

                    tableResult += "<td class='text-end'>"+(parseInt(i) + 1)+"</td>";
                    tableResult += "<td>"+(result[i].indikator_code || "-")+"</td>";

                    tableResult += "<td>";
                        tableResult += "<div class='fw-semibold text-gray-900 mb-2'>"+(result[i].indikator || "-")+"</div>";
                        tableResult += "<div>";
                        tableResult += badgeDimensiMutu(result[i].dimensi_mutu_keselamatan, "Keselamatan Pasien", "info");
                        tableResult += badgeDimensiMutu(result[i].dimensi_mutu_waktu, "Tepat Waktu", "info");
                        tableResult += badgeDimensiMutu(result[i].dimensi_mutu_efektif, "Efektif", "info");
                        tableResult += badgeDimensiMutu(result[i].dimensi_mutu_efesien, "Efisien", "info");
                        tableResult += badgeDimensiMutu(result[i].dimensi_mutu_pasien, "Berorientasi Pada Pasien", "info");
                        tableResult += badgeDimensiMutu(result[i].dimensi_mutu_integrasi, "Integrasi", "info");
                        tableResult += "</div>";
                        tableResult += result[i].jenis ? "<div><span class='badge badge-light-primary mt-2'>" + result[i].jenis + "</span></div>" : "";
                    tableResult += "</td>";


                    tableResult += "<td>";
                    tableResult += "<span class='badge badge-light-info'>" + (result[i].frekuensi || "Belum ditentukan") + "</span>";
                    tableResult += "</td>";


                    tableResult += "<td>"+(result[i].satuan || "")+"</td>";


                    tableResult += "<td>";
                        tableResult += "<div class='d-flex align-items-center'>";
                            tableResult += "<div class='symbol symbol-circle symbol-35px overflow-hidden me-3'>";
                                tableResult += "<div class='symbol-label'>";
                                    tableResult += "<img ";
                                    tableResult += "src='" + avatar + "' ";
                                    tableResult += "class='w-100' ";
                                    tableResult += "alt='" + (result[i].dibuatoleh || "") + "' ";
                                    tableResult += "onerror=\"this.onerror=null;this.src='" + avatarDefault + "';\">";
                                tableResult += "</div>";
                            tableResult += "</div>";
                            tableResult += "<div class='d-flex flex-column'>";
                                tableResult += "<span class='text-gray-800 fw-bold'>";
                                tableResult += (result[i].dibuatoleh || "-");
                                tableResult += "</span>";
                                tableResult += "<span class='text-muted'>";
                                tableResult += (result[i].dibuattgl || "-");
                                tableResult += "</span>";
                            tableResult += "</div>";
                        tableResult += "</div>";
                    tableResult += "</td>";

                    const statusActive = String(result[i].active) === "1";
                    tableResult += "<td><span class='badge " + (statusActive ? "badge-light-success" : "badge-light-danger") + "'>" + (statusActive ? "Aktif" : "Nonaktif") + "</span></td>";

                    tableResult += "<td class='text-end'>";
                        tableResult += "<div class='d-inline-flex align-items-center gap-2'>";
                        tableResult += "<button type='button' class='btn btn-sm btn-light-primary master-indicator-detail' data-index='" + i + "'><i class='bi bi-eye me-1' aria-hidden='true'></i>Detail</button>";
                        tableResult += "<div class='btn-group'>";
                            tableResult += "<button type='button' class='btn btn-light-primary btn-sm dropdown-toggle' data-bs-toggle='dropdown'> Actions</button>";
                            tableResult += "<div class='dropdown-menu dropdown-menu-end'>";
                                tableResult += btnaction;
                            tableResult += "</div>";
                        tableResult += "</div></div>";
                    tableResult += "</td>";
                
                tableResult += "</tr>";
            }

            if ($.fn.DataTable.isDataTable('#datamasterindikator_table')) {
                $('#datamasterindikator_table').DataTable().destroy();
            }
            $("#resultdatamasterindikator").html(tableResult);

            initDataTable("#datamasterindikator_table", "#searchtable", 10, {
                columnDefs: [{targets: -1, searchable: false, orderable: false}],
                language: {emptyTable: 'Belum ada master indikator pada organisasi ini.'}
            });
        },
        error: function () {
            finishIndicatorLoading();
            $("#master-indikator-feedback").text('Gagal memuat indikator. Gunakan Perbarui untuk mencoba kembali.').prop('hidden', false);
            Swal.fire({
                icon             : "error",
                title            : "Gagal memuat",
                text             : "Permintaan belum berhasil. Silakan coba kembali.",
                confirmButtonText: "OK"
            });
        },
        complete: function () {
            $("#master-indikator-refresh").prop("disabled", false);
        }
    });
}

$(document).on("submit", "#formeditmasterindikator", function (e) {
	e.preventDefault();
	const form = $(this);
    if (form.data('submitting')) return;
    var data = new FormData(this);
	$.ajax({
        url        : url+'qi/masterindikator/editmasterindikator',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            form.data('submitting', true);
            form.find('[type="submit"]').prop('disabled', true);
            showDataLoading('Menyimpan indikator', 'Menyimpan perubahan master indikator.');
        },
		success: function (response) {
            finishIndicatorLoading();
            if (response.responseCode !== "00") {
                Swal.fire({
                    titleText        : "Perubahan belum tersimpan",
                    text             : response.responseDesc,
                    icon             : response.responseHead,
                    confirmButtonText: 'Tutup',
                    buttonsStyling   : false,
                    customClass      : {confirmButton: 'btn btn-primary'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
                return;
            }

            $('#modal_edit_masterindikator').modal('hide');
            Swal.close();
			datamasterindikator();
		},
        error: function () {
            finishIndicatorLoading();
            Swal.fire({
                icon             : "error",
                title            : "Gagal memuat",
                text             : "Permintaan belum berhasil. Silakan coba kembali.",
                confirmButtonText: "OK"
            });
        },
        complete: function () {
            form.data('submitting', false);
            form.find('[type="submit"]').prop('disabled', false);
        }
	});
    return false;
});

$(document).on("submit", "#formaddmasterindikator", function (e) {
	e.preventDefault();
	const form = $(this);
    if (form.data('submitting')) return;
    var data = new FormData(this);
	$.ajax({
        url        : url+'qi/masterindikator/addmasterindikator',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            form.data('submitting', true);
            form.find('[type="submit"]').prop('disabled', true);
            showDataLoading('Menyimpan indikator', 'Menyimpan perubahan master indikator.');
        },
		success: function (response) {
            finishIndicatorLoading();
            if (response.responseCode !== "00") {
                Swal.fire({
                    titleText        : "Perubahan belum tersimpan",
                    text             : response.responseDesc,
                    icon             : response.responseHead,
                    confirmButtonText: 'Tutup',
                    buttonsStyling   : false,
                    customClass      : {confirmButton: 'btn btn-primary'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
                return;
            }

            $('#modal_add_masterindikator').modal('hide');
            Swal.close();
			datamasterindikator();
		},
        error: function () {
            finishIndicatorLoading();
            Swal.fire({
                icon             : "error",
                title            : "Gagal memuat",
                text             : "Permintaan belum berhasil. Silakan coba kembali.",
                confirmButtonText: "OK"
            });
        },
        complete: function () {
            form.data('submitting', false);
            form.find('[type="submit"]').prop('disabled', false);
        }
	});
    return false;
});

$(document).on("click", ".master-indicator-detail", function () {
    const row = masterIndicatorRecords[Number(this.dataset.index)];
    if (!row) return;
    $("#master-indicator-detail-name").text(row.indikator || "—");
    $("#master-indicator-detail-code").text(row.indikator_code || "—");
    const optionLabel = (field, value) => {
        const option = Array.from(document.querySelectorAll("#modal_edit_masterindikator_" + field + " option"))
            .find(item => item.value === String(value || ""));
        return option ? option.textContent : "—";
    };
    const dimensions = [
        ["dimensi_mutu_keselamatan", "Keselamatan pasien"], ["dimensi_mutu_waktu", "Tepat waktu"],
        ["dimensi_mutu_efektif", "Efektif"], ["dimensi_mutu_efesien", "Efisien"],
        ["dimensi_mutu_pasien", "Berorientasi pada pasien"], ["dimensi_mutu_integrasi", "Integrasi"]
    ].filter(([key]) => row[key] === "Y").map(([, label]) => label).join(", ");
    const sections = [
        ["Profil indikator", [["Jenis", row.jenis], ["Frekuensi pelaporan", row.frekuensi], ["Satuan", row.satuan], ["Status", String(row.active) === "1" ? "Aktif" : "Nonaktif"]]],
        ["Klasifikasi pengukuran", [["Dimensi mutu", dimensions], ["Sumber data", optionLabel("sumberid", row.sumber_id)], ["Donabedian", optionLabel("donabedianid", row.donabedian_id)], ["Arah target", optionLabel("targetcapaian", row.target_capaian)], ["Benchmark", optionLabel("benchmarkid", row.benchmark_id)]]],
        ["Definisi dan tujuan", [["Dasar pemikiran", row.dasar_pemikiran], ["Tujuan", row.tujuan], ["Definisi operasional", row.definisi]]],
        ["Metode pengukuran", [["Numerator", row.numerator], ["Denominator", row.denumerator], ["Formula", row.formula]]],
        ["Cakupan pengukuran", [["Populasi", row.populasi], ["Kriteria inklusi", row.inklusi], ["Kriteria eksklusi", row.eksklusi], ["Instrumen", row.instrument]]]
    ];
    const body = $("#master-indicator-detail-body").empty();
    const tabs = $("<ul>").addClass("nav nav-tabs app-nav-tabs flex-wrap mb-5")
        .attr({role: "tablist", "aria-label": "Detail indikator"}).appendTo(body);
    const panels = $("<div>").addClass("tab-content").appendTo(body);
    const labels = ["Profil", "Klasifikasi", "Definisi", "Pengukuran", "Cakupan"];
    sections.forEach(([title, fields], index) => {
        const tabId = "indicator-detail-tab-" + index;
        const panelId = "indicator-detail-panel-" + index;
        const item = $("<li>").addClass("nav-item").attr("role", "presentation").appendTo(tabs);
        $("<button>").addClass("nav-link" + (index === 0 ? " active" : "")).attr({
            type: "button", id: tabId, role: "tab", "data-bs-toggle": "tab",
            "data-bs-target": "#" + panelId, "aria-controls": panelId,
            "aria-selected": index === 0 ? "true" : "false",
            tabindex: index === 0 ? "0" : "-1"
        }).text(labels[index]).appendTo(item);
        const section = $("<section>").addClass("tab-pane fade" + (index === 0 ? " show active" : ""))
            .attr({id: panelId, role: "tabpanel", "aria-labelledby": tabId, tabindex: "0"}).appendTo(panels);
        $("<h3>").addClass("fs-5 fw-semibold mb-5").text(title).appendTo(section);
        const list = $("<dl>").addClass("row g-4 mb-0").appendTo(section);
        fields.forEach(([label, value]) => {
            $("<dt>").addClass("col-md-3 text-muted").text(label).appendTo(list);
            $("<dd>").addClass("col-md-9 mb-0 master-indicator-detail-value").text(value || "—").appendTo(list);
        });
    });
    bootstrap.Modal.getOrCreateInstance(document.getElementById("master-indicator-detail-modal")).show();
});
