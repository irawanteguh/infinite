<?php include APPPATH . 'Modules/Ur/Toolbar/_common.php'; ?>
<button type="button" class="btn btn-sm ur-toolbar-import" data-bs-toggle="modal" data-bs-target="#modal_upload_txt_eklaim">
    <i class="bi bi-filetype-txt" aria-hidden="true"></i><span>Impor E-Klaim</span>
</button>
<div class="module-toolbar-actions d-flex gap-2">
    <a class="btn btn-sm ur-toolbar-import" id="ek-review-link" href="<?= esc(site_url('ur/dataeklaim/review')) ?>">
        <i class="bi bi-clipboard-check" aria-hidden="true"></i><span>Review Verifikator Internal</span>
    </a>
</div>
