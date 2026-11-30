<?php if (empty($_GET['uuid'])) : ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/ur/toolbar.css?v=' . filemtime(FCPATH . 'assets/css/ur/toolbar.css')) ?>">
    <div class="ur-toolbar" role="group" aria-label="Periode indikator unit">
        <div class="ur-toolbar-period">
            <label for="indikatorunit-periode"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Periode</span></label>
            <?php
                $periods = $indikatorUnitPeriods ?? [];
                $selectedPeriod = isset($periods[0]) ? (string) $periods[0]->periode_id : '';
                foreach ($periods as $period) {
                    if ((string) $period->tahun === date('Y')) { $selectedPeriod = (string) $period->periode_id; break; }
                }
            ?>
            <select id="indikatorunit-periode" class="form-select form-select-sm form-select-solid" data-control="select2" data-hide-search="true" data-placeholder="Pilih periode">
                <?php foreach ($periods as $period): ?>
                    <option value="<?= esc($period->periode_id, 'attr') ?>" <?= (string) $period->periode_id === $selectedPeriod ? 'selected' : '' ?>><?= esc($period->tahun) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <?php if (!empty($canManageIndikatorUnit)): ?>
    <div class="module-toolbar-actions">
        <a href="#" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal_add_pengajuanindikatorunit"><i class="bi bi-file-earmark-plus"></i> Pengajuan Indikator Unit</a>
    </div>
    <?php endif; ?>
<?php endif; ?>
