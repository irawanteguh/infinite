<link rel="stylesheet" href="<?= base_url('assets/css/ur/toolbar.css?v=' . filemtime(FCPATH . 'assets/css/ur/toolbar.css')) ?>">
<div class="ur-toolbar" role="group" aria-label="Periode Summary QI">
    <div class="ur-toolbar-period">
        <label for="selectsummaryperiode"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Periode</span></label>
        <select data-control="select2" data-placeholder="Pilih periode" data-hide-search="true" class="form-select form-select-sm form-select-solid" name="tahun" id="selectsummaryperiode">
            <?php foreach (($summaryPeriods ?? []) as $period): ?>
                <?php $year = (string) $period->tahun; ?>
                <option value="<?= esc($year) ?>" <?= $year === (string) ($selectedSummaryPeriod ?? '') ? 'selected' : '' ?>><?= esc($year) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
