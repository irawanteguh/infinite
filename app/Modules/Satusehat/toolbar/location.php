<div class="module-toolbar-actions d-flex flex-wrap align-items-center gap-3">
    <label for="location-environment" class="fw-semibold mb-0">Environment</label>
    <div class="w-200px mw-100">
    <select id="location-environment" class="form-select form-select-sm form-select-solid" aria-label="Environment">
        <option value="">Pilih environment</option>
        <?php foreach (($environments ?? []) as $env): ?><option value="<?= esc($env['id'], 'attr') ?>"><?= esc($env['name']) ?></option><?php endforeach ?>
    </select>
    </div>
    <button id="location-refresh" type="button" class="btn btn-sm btn-light-primary"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i>Perbarui</button>
    <button id="location-sync" type="button" class="btn btn-sm btn-light-primary"><i class="bi bi-cloud-download" aria-hidden="true"></i>Sync</button>
    <button id="location-new" type="button" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah Location</button>
</div>
