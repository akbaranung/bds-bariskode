<link rel="stylesheet" href="<?= base_url() ?>assets/dashboard/vendor/select2/css/select2.min.css">
<!-- PAGE HEADER -->
<div class="page-header d-print-none">
	<div class="container-xl">
		<div class="row g-2 align-items-center">
			<div class="col">
				<div class="page-pretitle">
					<a href="<?= site_url('client') ?>">Data Klien</a>
				</div>
				<h2 class="page-title"><?= htmlspecialchars($pageTitle) ?></h2>
			</div>
		</div>
	</div>
</div>
<!-- PAGE BODY -->
<div class="page-body">
	<div class="container-xl">

		<form method="post" action="<?= $formAction ?>" autocomplete="off">
			<?= csrf_field() ?>

			<div class="row g-3">
				<!-- LEFT: Main Data -->
				<div class="col-lg-8">

					<!-- Identitas Klien -->
					<div class="card mb-3">
						<div class="card-header">
							<h3 class="card-title"><?= tabler_icon('id-badge-2', 'me-2 text-blue') ?>Identitas Klien</h3>
						</div>
						<div class="card-body">
							<div class="row g-3">
								<div class="col-md-8">
									<label class="form-label required">Nama Klien / Perusahaan</label>
									<input type="text" name="name" class="form-control"
										value="<?= old_input('name', $client['name'] ?? '') ?>"
										placeholder="Nama lengkap sesuai dokumen" required>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Tipe Legal</label>
									<select name="type" class="form-control" required>
										<option value="company"
											<?= old_input('type', $client['type'] ?? '') === 'company' ? 'selected' : '' ?>>
											Perusahaan / Badan Usaha
										</option>
										<option value="individual"
											<?= old_input('type', $client['type'] ?? '') === 'individual' ? 'selected' : '' ?>>
											Perorangan
										</option>
									</select>
								</div>

								<!-- 📌 FITUR BARU: GROUPING KLIEN -->
								<div class="col-md-6">
									<label class="form-label required">Kategori Struktur Nasabah</label>
									<select name="client_group_type" id="client_group_type" class="form-control" required>
										<option value="non_group" <?= old_input('client_group_type', $client['client_group_type'] ?? '') === 'non_group' ? 'selected' : '' ?>>
											Perorangan / Mandiri (Non-Group)
										</option>
										<option value="group_parent" <?= old_input('client_group_type', $client['client_group_type'] ?? '') === 'group_parent' ? 'selected' : '' ?>>
											Perusahaan Induk (Group Parent / Holding)
										</option>
										<option value="group_member" <?= old_input('client_group_type', $client['client_group_type'] ?? '') === 'group_member' ? 'selected' : '' ?>>
											Anak Perusahaan / Cabang (Group Member)
										</option>
									</select>
								</div>
								<div class="col-md-6 <?= old_input('client_group_type', $client['client_group_type'] ?? '') === 'group_member' ? '' : 'd-none' ?>" id="wrapper_parent_client">
									<label class="form-label required">Perusahaan Induk (Holding)</label>
									<select name="parent_client_id" class="form-control">
										<option value="">— Pilih Perusahaan Induk —</option>
										<?php if (!empty($parentClients)): ?>
											<?php foreach ($parentClients as $p): ?>
												<option value="<?= $p['id'] ?>" <?= (int)old_input('parent_client_id', $client['parent_client_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
													<?= htmlspecialchars($p['name']) ?>
												</option>
											<?php endforeach; ?>
										<?php endif; ?>
									</select>
								</div>

								<div class="col-md-6">
									<label class="form-label">NPWP</label>
									<input type="text" name="npwp" class="form-control"
										value="<?= old_input('npwp', $client['npwp'] ?? '') ?>"
										placeholder="00.000.000.0-000.000"
										maxlength="20">
									<div class="form-hint">Wajib diisi untuk proses invoice. NPWP 0 akan dideteksi oleh Finance.</div>
								</div>
								<div class="col-md-6">
									<label class="form-label">No. KTP / NIB / Akta</label>
									<input type="text" name="id_number" class="form-control"
										value="<?= old_input('id_number', $client['id_number'] ?? '') ?>"
										placeholder="Masukkan nomor KTP, NIB, atau nomor akta perusahaan">
								</div>
								<div class="col-md-4">
									<label class="form-label required">Provinsi</label>
									<select name="client_provinsi" id="client_provinsi" class="form-control select2-wilayah" required>
										<option value="">- Pilih Provinsi -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Kota</label>
									<select name="client_kota" id="client_kota" class="form-control select2-wilayah" required>
										<option value="">- Pilih Kota -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Kecamatan</label>
									<select name="client_kecamatan" id="client_kecamatan" class="form-control select2-wilayah" required>
										<option value="">- Pilih Kecamatan -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Kelurahan</label>
									<select name="client_kelurahan" id="client_kelurahan" class="form-control select2-wilayah" required>
										<option value="">- Pilih Kelurahan -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label">Kode Pos</label>
									<input type="text" name="postal_code" class="form-control"
										value="<?= old_input('postal_code', $client['postal_code'] ?? '') ?>"
										placeholder="cth: 11230"
										maxlength="10">
								</div>
								<div class="col-12">
									<label class="form-label">Alamat</label>
									<textarea name="address" class="form-control" rows="2"
										placeholder="Alamat lengkap (Jalan, No. Rumah, RT/RW, Kecamatan)"><?= old_input('address', $client['address'] ?? '') ?></textarea>
								</div>
								<div class="col-md-6">
									<label class="form-label">Telepon</label>
									<input type="text" name="phone" class="form-control"
										value="<?= old_input('phone', $client['phone'] ?? '') ?>"
										placeholder="cth: 021-xxxxxxx atau 08xxxxxxxxx">
								</div>
								<div class="col-md-6">
									<label class="form-label">Email</label>
									<input type="email" name="email" class="form-control"
										value="<?= old_input('email', $client['email'] ?? '') ?>"
										placeholder="cth: info@perusahaan.com">
								</div>
							</div>
						</div>
					</div>

					<!-- PIC -->
					<div class="card mb-3">
						<div class="card-header">
							<h3 class="card-title"><?= tabler_icon('user-check', 'me-2 text-green') ?>Person In Charge (PIC)</h3>
						</div>
						<div class="card-body">
							<div class="row g-3">
								<div class="col-md-4">
									<label class="form-label">Nama PIC</label>
									<input type="text" name="pic_name" class="form-control"
										value="<?= old_input('pic_name', $client['pic_name'] ?? '') ?>"
										placeholder="Nama lengkap PIC">
								</div>
								<div class="col-md-4">
									<label class="form-label">Telepon PIC</label>
									<input type="text" name="pic_phone" class="form-control"
										value="<?= old_input('pic_phone', $client['pic_phone'] ?? '') ?>"
										placeholder="cth: 0812xxxxxxxx">
								</div>
								<div class="col-md-4">
									<label class="form-label">Email PIC</label>
									<input type="email" name="pic_email" class="form-control"
										value="<?= old_input('pic_email', $client['pic_email'] ?? '') ?>"
										placeholder="cth: pic@email.com">
								</div>
							</div>
						</div>
					</div>

					<!-- Notes -->
					<div class="card">
						<div class="card-header">
							<h3 class="card-title"><?= tabler_icon('notes', 'me-2') ?>Catatan</h3>
						</div>
						<div class="card-body">
							<textarea name="notes" class="form-control" rows="3"
								placeholder="Catatan internal tentang klien ini..."><?= old_input('notes', $client['notes'] ?? '') ?></textarea>
						</div>
					</div>

				</div>

				<!-- RIGHT: Meta -->
				<div class="col-lg-4">
					<div class="card mb-3">
						<div class="card-header">
							<h3 class="card-title"><?= tabler_icon('settings', 'me-2') ?>Pengaturan</h3>
						</div>
						<div class="card-body">
							<div class="mb-3">
								<label class="form-label required">Cabang</label>
								<select name="branch_id" class="form-control" required>
									<option value="">— Pilih Cabang —</option>
									<?php foreach ($branches as $b): ?>
										<option value="<?= $b['id'] ?>"
											<?= (int)old_input('branch_id', $client['branch_id'] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>
											<?= htmlspecialchars($b['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<?php if ($client): ?>
								<div class="mb-0">
									<label class="form-label">Kode Klien</label>
									<input type="text" class="form-control" value="<?= htmlspecialchars($client['code']) ?>" disabled>
								</div>
							<?php endif; ?>
						</div>
					</div>

					<!-- Action buttons -->
					<div class="card">
						<div class="card-body">
							<div class="d-grid gap-2">
								<button type="submit" class="btn btn-primary">
									<?= tabler_icon('device-floppy', 'me-1') ?>
									<?= $client ? 'Simpan Perubahan' : 'Tambah Klien' ?>
								</button>
								<a href="<?= site_url('client') ?>" class="btn btn-ghost-secondary">
									Batal
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- CDN Select2 & Bootstrap 5 Theme -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<script>
	$(document).ready(function() {

		// 1. Inisialisasi Select2
		$('.select2-wilayah').select2({
			width: '100%',
			placeholder: '- Pilih -',
			allowClear: true
		});

		// 2. Toggle Grouping Klien
		$('#client_group_type').on('change', function() {
			if ($(this).val() === 'group_member') {
				$('#wrapper_parent_client').removeClass('d-none');
				$('#wrapper_parent_client select').prop('required', true);
			} else {
				$('#wrapper_parent_client').addClass('d-none');
				$('#wrapper_parent_client select').val('').trigger('change').prop('required', false);
			}
		});

		// 3. Flag Status Loading Preset agar event 'change' manual tidak mengacak-acak preset
		var isPresetLoading = true;

		var presetProv = '<?= old_input('client_provinsi', $client['client_provinsi'] ?? '') ?>';
		var presetKota = '<?= old_input('client_kota', $client['client_kota'] ?? '') ?>';
		var presetKec = '<?= old_input('client_kecamatan', $client['client_kecamatan'] ?? '') ?>';
		var presetKel = '<?= old_input('client_kelurahan', $client['client_kelurahan'] ?? '') ?>';

		// 4. Load Berantai (Sequential) tanpa saling bentrok event 'change'
		function loadInitialProvinsi() {
			$.ajax({
				url: '<?= site_url("wilayah/get_provinsi") ?>',
				type: 'GET',
				dataType: 'json',
				error: function(xhr, status, err) {
					console.error('Gagal memuat Provinsi:', err);
				},
				success: function(data) {
					var html = '<option value="">- Pilih Provinsi -</option>';
					var selectedProvId = '';

					$.each(data, function(i, item) {
						var isSelected = (presetProv == item.id || presetProv == item.name);
						if (isSelected) selectedProvId = item.id;
						html += '<option value="' + item.id + '" ' + (isSelected ? 'selected' : '') + '>' + item.name + '</option>';
					});

					$('#client_provinsi').html(html);

					// Jika ada preset Provinsi, lanjut load Kota
					if (selectedProvId) {
						loadKotaByProv(selectedProvId, function() {
							isPresetLoading = false; // Selesai preset
						});
					} else {
						isPresetLoading = false;
					}
				}
			});
		}

		function loadKotaByProv(provId, callback) {
			if (!provId) {
				$('#client_kota').html('<option value="">- Pilih Kota -</option>');
				$('#client_kecamatan').html('<option value="">- Pilih Kecamatan -</option>');
				$('#client_kelurahan').html('<option value="">- Pilih Kelurahan -</option>');
				if (callback) callback();
				return;
			}

			$.ajax({
				url: '<?= site_url("wilayah/get_kota/") ?>' + provId,
				type: 'GET',
				dataType: 'json',
				success: function(data) {
					var html = '<option value="">- Pilih Kota -</option>';
					var selectedKotaId = '';

					$.each(data, function(i, item) {
						var isSelected = (presetKota == item.id || presetKota == item.name);
						if (isSelected) selectedKotaId = item.id;
						html += '<option value="' + item.id + '" ' + (isSelected ? 'selected' : '') + '>' + item.name + '</option>';
					});

					$('#client_kota').html(html);

					if (selectedKotaId) {
						loadKecByKota(selectedKotaId, callback);
					} else {
						if (callback) callback();
					}
				}
			});
		}

		function loadKecByKota(kotaId, callback) {
			if (!kotaId) {
				$('#client_kecamatan').html('<option value="">- Pilih Kecamatan -</option>');
				$('#client_kelurahan').html('<option value="">- Pilih Kelurahan -</option>');
				if (callback) callback();
				return;
			}

			$.ajax({
				url: '<?= site_url("wilayah/get_kecamatan/") ?>' + kotaId,
				type: 'GET',
				dataType: 'json',
				success: function(data) {
					var html = '<option value="">- Pilih Kecamatan -</option>';
					var selectedKecId = '';

					$.each(data, function(i, item) {
						var isSelected = (presetKec == item.id || presetKec == item.name);
						if (isSelected) selectedKecId = item.id;
						html += '<option value="' + item.id + '" ' + (isSelected ? 'selected' : '') + '>' + item.name + '</option>';
					});

					$('#client_kecamatan').html(html);

					if (selectedKecId) {
						loadKelByKec(selectedKecId, callback);
					} else {
						if (callback) callback();
					}
				}
			});
		}

		function loadKelByKec(kecId, callback) {
			if (!kecId) {
				$('#client_kelurahan').html('<option value="">- Pilih Kelurahan -</option>');
				if (callback) callback();
				return;
			}

			$.ajax({
				url: '<?= site_url("wilayah/get_kelurahan/") ?>' + kecId,
				type: 'GET',
				dataType: 'json',
				success: function(data) {
					var html = '<option value="">- Pilih Kelurahan -</option>';
					$.each(data, function(i, item) {
						var isSelected = (presetKel == item.id || presetKel == item.name);
						html += '<option value="' + item.id + '" ' + (isSelected ? 'selected' : '') + '>' + item.name + '</option>';
					});

					$('#client_kelurahan').html(html);
					if (callback) callback();
				}
			});
		}

		// 5. EVENT LISTENERS DARI USER (Hanya aktif setelah preset selesai)
		$('#client_provinsi').on('change', function() {
			if (isPresetLoading) return;
			presetKota = '';
			presetKec = '';
			presetKel = '';
			loadKotaByProv($(this).val());
		});

		$('#client_kota').on('change', function() {
			if (isPresetLoading) return;
			presetKec = '';
			presetKel = '';
			loadKecByKota($(this).val());
		});

		$('#client_kecamatan').on('change', function() {
			if (isPresetLoading) return;
			presetKel = '';
			loadKelByKec($(this).val());
		});

		// Jalankan saat pertama kali dibuka
		loadInitialProvinsi();

	});
</script>
