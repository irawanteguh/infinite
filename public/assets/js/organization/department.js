datamasterdepartment();

function getdata(btn){
    $("#modal_edit_masterdepartment_departmentid").val(btn.data("departmentid"));
    $("#modal_edit_masterdepartment_department").val(btn.data("department"));
    $("#modal_edit_masterdepartment_headdepartment").val(btn.data("headdepartment")).trigger("change");
}

function updateActivation (el) {
    const id        = el.data("departmentid");
    const active    = el.data("active");
    const newActive = active == 1 ? 0 : 1;
    const isActive  = active == 1;

    Swal.fire({
        title             : isActive ? "Deactivate Department?" : "Activate Department?",
        html              : isActive ? `Department ini akan dinonaktifkan dan tidak dapat digunakan.<br><small class="text-muted">Dialog ini akan tertutup otomatis dalam <b>10 detik</b>.</small>` : `Department ini akan diaktifkan kembali dan dapat digunakan.<br><small class="text-muted">Dialog ini akan tertutup otomatis dalam <b>10 detik</b>.</small>`,
        icon              : "warning",
        showCancelButton  : true,
        confirmButtonColor: isActive ? "#d33" : "#50CD89",
        cancelButtonColor : "#6c757d",
        confirmButtonText : isActive ? '<i class="bi bi-trash3 text-white"></i> Yes, Deactivate' : '<i class="bi bi-check-circle text-white"></i> Yes, Activate',
        cancelButtonText  : "Cancel",
        reverseButtons    : true,
        timer             : 10000,
        timerProgressBar  : true
    }).then(function(result) {
        if (result.isConfirmed) {
            $.ajax({
                url      : url + "organization/department/updatedepartment",
                type     : "POST",
                data     : {departmentid : id,active: newActive},
                dataType : "JSON",
                success  : function(response) {
                    if (response.responseCode === "00") {
                        Swal.fire({
                            title             : "Success",
                            text              : response.responseDesc,
                            icon              : "success",
                            timer             : 1500,
                            showConfirmButton : false,
                            didClose          : function() {
                                datamasterdepartment();
                            }
                        });
                    } else {
                        Swal.fire("Error", response.responseDesc, "error");
                    }
                }
            });
        }
    });
}

function datamasterdepartment() {
    $.ajax({
        url       : url+"organization/department/datamasterdepartment",
        type      : "POST",
        dataType  : "JSON",
        beforeSend: function () {
            showDataLoading('Menyiapkan departemen', 'Memuat daftar departemen dan anggota organisasi.');

            if ($.fn.DataTable.isDataTable("#datamasterdepartment_table")) {
                $("#datamasterdepartment_table").DataTable().destroy();
            }
            $("#resultdatamasterdepartment").empty();
        },
        success: function (response) {
            if (response.responseCode !== "00") {
                Swal.fire({
                    icon             : "info",
                    title            : "No Records Found",
                    text             : "No records are available for the selected period.",
                    showConfirmButton: false,
                    timer            : 2000
                });
                return;
            }

            const result = Array.isArray(response.responseResult) ? response.responseResult : [];

            let tableResult = "";

            for (var i in result) {
                const avatar           = appAvatarUrl(result[i].last_update_by_avatar_file);
                const avatarDefault    = appAvatarUrl();
                const avatarpic        = appAvatarUrl(result[i].user_id_avatar_file);
                const avatarDefaultpic = appAvatarUrl();

                var getvariabel = "";
                    getvariabel += " data-departmentid='" + result[i].department_id + "'";
                    getvariabel += " data-department='" + result[i].department + "'";
                    getvariabel += " data-headdepartment='" + result[i].user_id + "'";

                let btnaction = "";

                btnaction += "<a href='javascript:void(0);' class='dropdown-item btn btn-sm "+(result[i].active === '1' ? 'text-danger' : 'text-success')+"' "+getvariabel+" data-active='"+result[i].active+"' onclick='updateActivation($(this));'><i class='bi "+(result[i].active === '1' ? 'bi-x-circle text-danger' : 'bi-check-circle text-success')+" me-4'></i>"+(result[i].active === '1' ? 'Deactivate' : 'Activate')+"</a>";
                btnaction += "<a class='dropdown-item btn btn-sm text-primary' data-bs-toggle='modal' data-bs-target='#modal_edit_masterdepartment' "+getvariabel+" onclick='getdata($(this));'><i class='bi bi-pencil text-primary me-4'></i>Edit</a>";
                if (String(result[i].active) === "1") {
                    btnaction += "<button type='button' class='dropdown-item text-primary' data-bs-toggle='modal' data-bs-target='#modal_add_department_member' data-department-id='" + encodeURIComponent(result[i].department_id) + "'><i class='bi bi-person-plus me-4' aria-hidden='true'></i>Tambah anggota</button>";
                }

                tableResult += "<tr>";
                    tableResult += "<td class='text-start ps-4'>"+(parseInt(i) + 1)+"</td>";
                    tableResult += "<td>"+(result[i].department || "-")+"</td>";

                    tableResult += "<td>";
                        tableResult += "<div class='d-flex align-items-center'>";
                            tableResult += "<div class='symbol symbol-circle symbol-35px overflow-hidden me-3'>";
                                tableResult += "<div class='symbol-label'>";
                                    tableResult += "<img loading='lazy' decoding='async' ";
                                    tableResult += "src='" + avatarpic + "' ";
                                    tableResult += "class='w-100' ";
                                    tableResult += "alt='" + (result[i].pic || "") + "' ";
                                    tableResult += "onerror=\"this.onerror=null;this.src='" + avatarDefaultpic + "';\">";
                                tableResult += "</div>";
                            tableResult += "</div>";
                            tableResult += "<div class='d-flex flex-column'>";
                                tableResult += "<span class='text-gray-800 fw-bold'>";
                                tableResult += (result[i].pic || "-");
                                tableResult += "</span>";
                                tableResult += "<span class='text-muted'>";
                                tableResult += (result[i].emailpic || "-");
                                tableResult += "</span>";
                            tableResult += "</div>";
                        tableResult += "</div>";
                    tableResult += "</td>";

                    tableResult += "<td>" + renderteam(result[i].memberdepartment, 3, result[i].team_avatar_files) + "</td>";

                    tableResult += "<td>"+(result[i].active == 1 ? '<span class=\"badge badge-light-success\">Active</span>' : '<span class=\"badge badge-light-danger\">Deactive</span>')+"</td>";
                    
                    tableResult += "<td>";
                        tableResult += "<div class='d-flex align-items-center'>";
                            tableResult += "<div class='symbol symbol-circle symbol-35px overflow-hidden me-3'>";
                                tableResult += "<div class='symbol-label'>";
                                    tableResult += "<img loading='lazy' decoding='async' ";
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


                    tableResult += "<td class='text-end'>";
                        tableResult += "<div class='btn-group'>";
                            tableResult += "<button type='button' class='btn btn-light-primary dropdown-toggle btn-sm' data-bs-toggle='dropdown'>Actions</button>";
                            tableResult += "<div class='dropdown-menu dropdown-menu-end'>";
                                tableResult += btnaction;
                            tableResult += "</div>";
                        tableResult += "</div>";
                    tableResult += "</td>";
                    
                tableResult += "</tr>";
            }

            $("#resultdatamasterdepartment").html(tableResult);
            initDataTable("#datamasterdepartment_table","#searchtable",10);
        },
        error: function () {
            Swal.fire({
                icon             : "error",
                title            : "Request Failed",
                text             : "An error occurred while processing your request.",
                confirmButtonText: "OK"
            });
        }
    });
}

$(document).on("show.bs.modal", "#modal_add_department_member", function (event) {
    const form = $(this).find("form");
    const departmentId = $(event.relatedTarget).attr("data-department-id");
    const user = form.find("[name='user_id']");
    const button = form.find("[type='submit']");
    const status = form.find("[role='status']");
    const previous = form.data("candidateRequest");
    if (previous) previous.abort();

    form.find("[name='department_id']").val(departmentId);
    user.empty().append(new Option("Pilih pengguna", "")).prop("disabled", true).trigger("change");
    button.prop("disabled", true);
    status.text("Memuat pengguna yang tersedia…");

    const request = $.getJSON(form.attr("data-candidates-url"), { department_id: departmentId });
    form.data("candidateRequest", request);
    request.done(function (response) {
        const members = Array.isArray(response.members) ? response.members : [];
        members.forEach(member => user.append(new Option(member.name, member.user_id)));
        user.prop("disabled", members.length === 0).trigger("change");
        status.text(members.length ? "" : "Tidak ada pengguna yang dapat ditambahkan.");
    }).fail(function (_xhr, state) {
        if (state !== "abort") status.text("Daftar pengguna gagal dimuat.");
    });
});

$(document).on("change", "#department-member-user", function () {
    $(this.form).find("[type='submit']").prop("disabled", !this.value);
});

$(document).on("hide.bs.modal", "#modal_add_department_member", function (event) {
    if ($(this).find("form").data("savingMember")) event.preventDefault();
});

$(document).on("submit", "#department-member-form", function (event) {
    event.preventDefault();
    const form = $(this);
    const button = form.find("[type='submit']");
    if (button.prop("disabled")) return;

    const status = form.find("[role='status']");
    const user = form.find("[name='user_id']");
    const data = form.serialize();
    form.data("savingMember", true);
    button.prop("disabled", true);
    user.prop("disabled", true);
    status.text("Menyimpan anggota…");

    $.ajax({ url: this.action, method: "POST", data, dataType: "json" })
        .done(function () {
            window.location.reload();
        })
        .fail(function (xhr) {
            const response = xhr.responseJSON || {};
            if (response.csrf_hash) {
                form.find("#department-member-csrf").val(response.csrf_hash);
            }
            status.text(response.message || "Anggota gagal disimpan. Coba lagi.");
            user.prop("disabled", false);
            button.prop("disabled", false);
            form.removeData("savingMember");
        });
});

$(document).on("submit", "#formeditmasterdepartment", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'organization/department/editmasterdepartment',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            showActionLoading('Menyimpan departemen', 'Memproses data departemen dan kepala departemen.');
        },
		success: function (response) {
            if (response.responseCode !== "00") {
                Swal.fire({
                    title            : "<h1 class='font-weight-bold'>For Your Information</h1>",
                    html             : "<b>"+response.responseDesc+"</b>",
                    icon             : response.responseHead,
                    confirmButtonText: 'Please Try Again',
                    customClass      : {confirmButton: 'btn btn-danger'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
                return;
            }

            $('#modal_edit_masterdepartment').modal('hide');
            Swal.close();
			 datamasterdepartment();
		},
        error: function () {
            Swal.fire({
                icon             : "error",
                title            : "Request Failed",
                text             : "An error occurred while processing your request.",
                confirmButtonText: "OK"
            });
        }
	});
    return false;
});

$(document).on("submit", "#formaddmasterdepartment", function (e) {
	e.preventDefault();
	var data = new  FormData(this);
	$.ajax({
        url        : url+'organization/department/addmasterdepartment',
        data       : data,
        method     : "POST",
        dataType   : "JSON",
        cache      : false,
        processData: false,
        contentType: false,
        beforeSend : function () {
            showActionLoading('Menyimpan departemen', 'Memproses data departemen dan kepala departemen.');
        },
		success: function (response) {
            if (response.responseCode !== "00") {
                Swal.fire({
                    title            : "<h1 class='font-weight-bold'>For Your Information</h1>",
                    html             : "<b>"+response.responseDesc+"</b>",
                    icon             : response.responseHead,
                    confirmButtonText: 'Please Try Again',
                    customClass      : {confirmButton: 'btn btn-danger'},
                    timerProgressBar : true,
                    timer            : 5000,
                    showClass        : {popup: "animate__animated animate__fadeInUp animate__faster"},
                    hideClass        : {popup: "animate__animated animate__fadeOutDown animate__faster"}
                });
                return;
            }

            $('#modal_add_department').modal('hide');
            Swal.close();
			 datamasterdepartment();
		},
        error: function () {
            Swal.fire({
                icon             : "error",
                title            : "Request Failed",
                text             : "An error occurred while processing your request.",
                confirmButtonText: "OK"
            });
        }
	});
    return false;
});
