<?php include APPPATH . 'Modules/Ur/Toolbar/_common.php'; ?>
<button type="button" class="btn btn-sm ur-toolbar-import" data-bs-toggle="modal" data-bs-target="#modal_upload_txt_eklaim">
    <i class="bi bi-filetype-txt" aria-hidden="true"></i><span>Impor E-Klaim</span>
</button>
<div class="module-toolbar-actions d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-sm btn-light-primary ur-button" id="ek-sync"
        data-endpoint="<?= esc(site_url('ur/dataeklaim/synctariffs'), 'attr') ?>"
        data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>">
        <i class="bi bi-arrow-repeat" aria-hidden="true"></i><span>Automated Flag</span>
    </button>
    <a class="btn btn-sm ur-toolbar-import" id="ek-review-link" href="<?= esc(site_url('ur/dataeklaim/review')) ?>">
        <i class="bi bi-clipboard-check" aria-hidden="true"></i><span>Review Verifikator Internal</span>
    </a>
</div>
