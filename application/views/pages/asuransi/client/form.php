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
		<?php $this->load->view('app/partials/flash_alerts', ['errors' => $errors ?? '']) ?>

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
									<label class="form-label required">Tipe Klien</label>
									<select name="type" class="form-select" required>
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
									<select name="client_provinsi" id="client_provinsi" class="form-select select2-wilayah" required>
										<option value="">- Pilih Provinsi -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Kota</label>
									<select name="client_kota" id="client_kota" class="form-select select2-wilayah" required>
										<option value="">- Pilih Kota -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Kecamatan</label>
									<select name="client_kecamatan" id="client_kecamatan" class="form-select select2-wilayah" required>
										<option value="">- Pilih Kecamatan -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label required">Kelurahan</label>
									<select name="client_kelurahan" id="client_kelurahan" class="form-select select2-wilayah" required>
										<option value="">- Pilih Kelurahan -</option>
									</select>
								</div>
								<div class="col-md-4">
									<label class="form-label">Kode Pos</label>
									<!-- Menambahkan placeholder Kode Pos -->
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
									<!-- Menambahkan placeholder Telepon Perusahaan/Utama -->
									<input type="text" name="phone" class="form-control"
										value="<?= old_input('phone', $client['phone'] ?? '') ?>"
										placeholder="cth: 021-xxxxxxx atau 08xxxxxxxxx">
								</div>
								<div class="col-md-6">
									<label class="form-label">Email</label>
									<!-- Menambahkan placeholder Email Utama -->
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
									<!-- Menambahkan placeholder Nama PIC -->
									<input type="text" name="pic_name" class="form-control"
										value="<?= old_input('pic_name', $client['pic_name'] ?? '') ?>"
										placeholder="Nama lengkap PIC">
								</div>
								<div class="col-md-4">
									<label class="form-label">Telepon PIC</label>
									<!-- Menambahkan placeholder Telepon PIC -->
									<input type="text" name="pic_phone" class="form-control"
										value="<?= old_input('pic_phone', $client['pic_phone'] ?? '') ?>"
										placeholder="cth: 0812xxxxxxxx">
								</div>
								<div class="col-md-4">
									<label class="form-label">Email PIC</label>
									<!-- Menambahkan placeholder Email PIC -->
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
								<select name="branch_id" class="form-select" required>
									<option value="">— Pilih Cabang —</option>
									<?php foreach ($branches as $bId => $bName): ?>
										<option value="<?= $bId ?>"
											<?= (int)old_input('branch_id', $client['branch_id'] ?? 0) === (int)$bId ? 'selected' : '' ?>>
											<?= htmlspecialchars($bName) ?>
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

<script src="<?= base_url() ?>assets/dashboard/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="<?= base_url() ?>assets/dashboard/vendor/select2/js/select2.min.js"></script>

<script>
	const wilayahPreset = {
		provinsi: <?= json_encode($wilayah['provinsi']  ?? null) ?>,
		kota: <?= json_encode($wilayah['kota']      ?? null) ?>,
		kecamatan: <?= json_encode($wilayah['kecamatan'] ?? null) ?>,
		kelurahan: <?= json_encode($wilayah['kelurahan'] ?? null) ?>,
	};

	function initWilayah(type, preset = {}) {
		const selProv = $(`#${type}_provinsi`);
		const selKota = $(`#${type}_kota`);
		const selKec = $(`#${type}_kecamatan`);
		const selKel = $(`#${type}_kelurahan`);

		function initS2(el) {
			if (el.hasClass('select2-hidden-accessible')) {
				el.select2('destroy');
			}
			el.next('.select2-container').remove();
			el.select2({
				width: '100%'
			});
		}

		// 1. Load Provinsi
		$.ajax({
			url: "<?= site_url('master/ajax_get_provinsi') ?>",
			type: "GET",
			dataType: "json",
			success: function(res) {
				let html = '<option value="">- Pilih Provinsi -</option>';
				res.forEach(item => {
					html += `<option value="${item.id}">${item.nama_provinsi}</option>`;
				});
				selProv.html(html);
				initS2(selProv);

				if (preset.provinsi) {
					selProv.val(preset.provinsi).trigger('change');
				}
			}
		});

		// 2. Provinsi → Kota
		selProv.on('change', function() {
			let id = $(this).val();
			selKota.html('<option value="">- Pilih Kota -</option>').prop('disabled', true);
			selKec.html('<option value="">- Pilih Kecamatan -</option>').prop('disabled', true);
			selKel.html('<option value="">- Pilih Kelurahan -</option>').prop('disabled', true);

			if (id) {
				$.ajax({
					url: "<?= site_url('master/ajax_get_kota/') ?>" + id,
					type: "GET",
					dataType: "json",
					success: function(res) {
						let html = '<option value="">- Pilih Kota -</option>';
						res.forEach(item => {
							html += `<option value="${item.id}">${item.nama_kota}</option>`;
						});
						selKota.html(html).prop('disabled', false);
						initS2(selKota);

						if (preset.kota) {
							selKota.val(preset.kota).trigger('change');
						}
					}
				});
			}
		});

		// 3. Kota → Kecamatan
		selKota.on('change', function() {
			let id = $(this).val();
			selKec.html('<option value="">- Pilih Kecamatan -</option>').prop('disabled', true);
			selKel.html('<option value="">- Pilih Kelurahan -</option>').prop('disabled', true);

			if (id) {
				$.ajax({
					url: "<?= site_url('master/ajax_get_kecamatan/') ?>" + id,
					type: "GET",
					dataType: "json",
					success: function(res) {
						let html = '<option value="">- Pilih Kecamatan -</option>';
						res.forEach(item => {
							html += `<option value="${item.id}">${item.nama_kecamatan}</option>`;
						});
						selKec.html(html).prop('disabled', false);
						initS2(selKec);

						if (preset.kecamatan) {
							selKec.val(preset.kecamatan).trigger('change');
						}
					}
				});
			}
		});

		// 4. Kecamatan → Kelurahan
		selKec.on('change', function() {
			let id = $(this).val();
			selKel.html('<option value="">- Pilih Kelurahan -</option>').prop('disabled', true);

			if (id) {
				$.ajax({
					url: "<?= site_url('master/ajax_get_kelurahan/') ?>" + id,
					type: "GET",
					dataType: "json",
					success: function(res) {
						let html = '<option value="">- Pilih Kelurahan -</option>';
						res.forEach(item => {
							html += `<option value="${item.id}">${item.nama_kelurahan}</option>`;
						});
						selKel.html(html).prop('disabled', false);
						initS2(selKel);

						if (preset.kelurahan) {
							selKel.val(preset.kelurahan);
							initS2(selKel);
						}
					}
				});
			}
		});
	}

	$(document).ready(function() {
		initWilayah('client', wilayahPreset);
	});
</script>
