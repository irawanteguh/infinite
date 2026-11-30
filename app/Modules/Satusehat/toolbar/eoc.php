<div class="module-toolbar-actions d-flex flex-wrap align-items-center gap-3">
    <label for="eoc-environment" class="fw-semibold mb-0">Environment</label>
    <select id="eoc-environment" class="form-select form-select-sm w-auto" aria-label="Environment"><option value="">Pilih environment</option><?php foreach ($environments as $environment): ?><option value="<?= esc($environment['id'], 'attr') ?>"><?= esc($environment['name']) ?></option><?php endforeach ?></select>
    <button id="eoc-add" type="button" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah episode</button>
</div>
