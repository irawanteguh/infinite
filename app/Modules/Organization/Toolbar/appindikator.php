<link rel="stylesheet" href="<?= base_url('assets/css/ur/toolbar.css?v=' . filemtime(FCPATH . 'assets/css/ur/toolbar.css')) ?>">
<div class="ur-toolbar">
	<div class="ur-toolbar-period">
		<label for="selectperiode"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Periode</span></label>
		<select data-control="select2" class="form-select form-select-sm form-select-solid" data-hide-search="true" name="selectperiode" id="selectperiode">
			<?php echo $periode;?>
		</select>
	</div>
</div>
