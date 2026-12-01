<?php include APPPATH . 'Modules/Qi/Toolbar/summary.php'; ?>
<div class="ur-toolbar ms-3">
    <div class="ur-toolbar-period summary-department-picker">
        <label for="summary-user-department"><i class="bi bi-building" aria-hidden="true"></i><span>Departemen</span></label>
        <select id="summary-user-department" class="form-select form-select-sm form-select-solid"
                data-control="select2" data-hide-search="true" <?= empty($summaryUserDepartments) ? 'disabled' : '' ?>>
            <?php if (empty($summaryUserDepartments)): ?><option value="">Departemen belum terdaftar</option><?php endif; ?>
            <?php foreach (($summaryUserDepartments ?? []) as $department): ?>
            <option value="<?= esc($department['department_id'], 'attr') ?>" <?= $department['department_id'] === $summarySelectedDepartment ? 'selected' : '' ?>><?= esc($department['department']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
