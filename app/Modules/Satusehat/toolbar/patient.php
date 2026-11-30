<div class="module-toolbar-actions d-flex flex-wrap align-items-center gap-3">
    <label for="patient-environment" class="fw-semibold mb-0">Environment</label>
    <select id="patient-environment" class="form-select form-select-sm w-auto" aria-label="Environment"><option value="">Pilih environment</option><?php foreach (($environments ?? []) as $env): ?><option value="<?= esc($env['id'], 'attr') ?>" data-sandbox="<?= $env['sandbox'] ? '1' : '0' ?>"><?= esc($env['name']) ?></option><?php endforeach ?></select>
    <button id="patient-refresh" type="button" class="btn btn-sm btn-light-primary"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i>Perbarui</button>
    <button id="patient-new" type="button" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add New Born</button>
</div>
