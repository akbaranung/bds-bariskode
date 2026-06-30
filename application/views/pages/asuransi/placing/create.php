<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Drafting</h2>
				<p class="page-title">Penerbitan Placing Slip Baru</p>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">
		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>

		<form action="<?= base_url('asuransi/placing/store') ?>" method="POST" id="form-placing">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<div class="row row-cards">
				<div class="col-md-6">
					<div class="card" style="min-height: 285px;">
						<div class="card-header">
							<h5 class="card-title">Informasi Tertanggung & Penanggung</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Pilih Klien / Nasabah</label>
								<select name="client_id" class="form-control font-weight-bold select2" required>
									<option value="">-- Pilih Akun Nasabah Terdaftar --</option>
									<?php foreach ($clients as $c): ?>
										<option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['code']) ?>)</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label">Atas Nama Jaminan Tambahan (QQ Name)</label>
								<input type="text" name="insured_name_qq" class="form-control" placeholder="e.g. QQ PT Bank Mandiri (Persero) Tbk">
							</div>

							<div class="mb-3">
								<label class="form-label required">Perusahaan Perasuransian Partner (Target Insurer)</label>
								<select name="insurer_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Maskapai Penanggung Resmi OJK --</option>
									<?php foreach ($insurers as $ins): ?>
										<option value="<?= $ins['id'] ?>" <?= $ins['code'] === 'FCI' ? 'selected' : '' ?>><?= htmlspecialchars($ins['name']) ?> (<?= htmlspecialchars($ins['code']) ?>)</option>
									<?php endforeach; ?>
								</select>
							</div>

						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="card" style="min-height: 285px;">
						<div class="card-header">
							<h5 class="card-title">Parameter Masa Berlaku & Jenis Risiko</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Jenis Jaminan Asuransi (Type of Cover)</label>
								<select name="type_of_cover_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Jenis Jaminan / Produk Asuransi --</option>
									<?php foreach ($type_of_covers as $cov): ?>
										<option value="<?= $cov['id'] ?>"><?= htmlspecialchars($cov['name']) ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="row">
								<div class="col-2">
									<div class="mb-3">
										<div class="form-check">
											<input class="form-check-input" type="radio" name="insured_period" value="tba" checked="checked">
											<label class="form-check-label">TBA</label>
										</div>
									</div>
								</div>
							</div>
							<div class="row">
								<div class="col-md-2">
									<div class="mb-3">
										<div class="form-check">
											<input class="form-check-input" type="radio" name="insured_period" value="periode">
											<label class="form-check-label">Periode</label>
										</div>
									</div>
								</div>
								<div class="col-md-5">
									<div class="mb-3">
										<label class="form-label required">Periode Mulai (Period Start)</label>
										<input type="date" name="period_start" class="form-control" required>
									</div>
								</div>
								<div class="col-md-5">
									<div class="mb-3">
										<label class="form-label required">Periode Berakhir (Period End)</label>
										<input type="date" name="period_end" class="form-control" required>
									</div>
								</div>
							</div>

							<div class="mb-3">
								<label class="form-label">Currency</label>
								<select name="currency" class="form-control form-control-sm select2">
									<option value="IDR" selected>Rupiah (IDR)</option>
									<option value="USD">US Dollar (USD)</option>
								</select>
							</div>
						</div>
					</div>
				</div>

				<!-- <div class="col-12 mt-3">
					<div class="card card-body">
						<div class="row">
							<div class="col-md-6">
								<div class="mb-3">
									<label class="form-label">Currency</label>
									<select name="currency" class="form-control form-control-sm select2">
										<option value="IDR" selected>Rupiah (IDR)</option>
										<option value="USD">US Dollar (USD)</option>
									</select>
								</div>
							</div>
							<div class="col-md-6">
								<div class="mb-3">
									<label class="form-label">Brokerage Fee</label>
									<div class="input-group mb-3">
										<div class="input-group-prepend">
											<span class="input-group-text type_currency">IDR</span>
										</div>
										<input type="text" class="form-control" name="brok_fee">
									</div>
								</div>
							</div>
						</div>
					</div>
				</div> -->

				<div class="col-12 mt-3">
					<div class="card">
						<div class="card-header justify-content-between d-flex">
							<h5 class="card-title">Rincian Nilai Objek & Lokasi Risiko (Placing Items)</h5>
							<button type="button" class="btn btn-sm btn-success" id="btn-add-item">
								<?= tabler_icon('plus') ?> Tambah Baris Aset
							</button>
						</div>

						<div class="card-body">
							<div class="table-responsive">
								<table class="table card-table table-vcenter text-nowrap" id="table-items">
									<thead class="thead-light text-uppercase">
										<tr>
											<th width="320">Kode Okupasi Resmi OJK</th>
											<!-- PENAMBAHAN KOLOM HEADER BARU -->
											<th width="180">Kelas Konstruksi</th>
											<th>Deskripsi Objek Jaminan (Interest Insured)</th>
											<th>Alamat Lokasi Risiko (Risk Location)</th>
											<th width="220">Nilai Pertanggungan <br>(Sum Insured)</th>
											<th width="50" class="text-center">Hapus</th>
										</tr>
									</thead>
									<tbody id="wrapper-items">
										<tr class="item-row">
											<td class="align-top">
												<select name="items[0][occupancy_code]" class="form-control form-control-sm fw-medium" required>
													<option value="">-- Pilih Kode Okupasi --</option>
													<?php foreach ($occupancies as $occ): ?>
														<!-- SAKTI DISPLAY FIX: Menampilkan batas rate dasar kelas 1 sebagai gambaran awal untuk Marketing -->
														<option value="<?= $occ['code'] ?>"><?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?> (Min: <?= number_format($occ['rate_bawah_kelas_1'], 4, ',', '.') ?>%)</option>
													<?php endforeach; ?>
												</select>
											</td>
											<!-- INJEKSI DROPDOWN KELAS KONSTRUKSI BARU PADA BARIS PERTAMA (INDEX 0) -->
											<td class="align-top">
												<select name="items[0][construction_class]" class="form-control form-control-sm font-weight-bold text-blue" required>
													<option value="1">Kelas I (Beton/Tahan Api)</option>
													<option value="2">Kelas II (Semi Beton)</option>
													<option value="3">Kelas III (Kayu/Panggung)</option>
												</select>
											</td>
											<td class="align-top">
												<textarea name="items[0][interest_insured]" rows="2" class="form-control form-control-sm" placeholder="e.g. Bangunan Ruko & Stok Barang Dagangan" required></textarea>
											</td>
											<td class="align-top">
												<textarea name="items[0][risk_location]" rows="2" class="form-control form-control-sm" placeholder="e.g. Jl. Braga No. 133, Kota Bandung" required></textarea>
											</td>
											<td class="align-top">
												<input type="text" name="items[0][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" placeholder="0" required>
											</td>
											<td class="text-center text-muted align-top">—</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>



						<div class="card-footer text-right">
							<a href="<?= base_url('asuransi/placing') ?>" class="btn btn-secondary">Batal</a>
							<button type="submit" class="btn btn-primary">Kunci & Ajukan Berkas Berkas</button>
						</div>
					</div>
				</div>

			</div>
		</form>

	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		let rowIndex = 1;
		const iconTrash = <?= json_encode(tabler_icon('trash')) ?>;

		// Ambil data options master_occupancies dari PHP untuk dipassing ke string literal JQuery row tambahan
		const occupanciesOptions = `
         <option value="">-- Pilih Kode Okupasi --</option>
         <?php foreach ($occupancies as $occ): ?>
            <option value="<?= $occ['code'] ?>"><?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?> (Min: <?= number_format($occ['rate_bawah_kelas_1'], 4, ',', '.') ?>%)</option>
         <?php endforeach; ?>
      `;

		// Fungsi Aksi Tambah Baris Aset Dinamis
		$('#btn-add-item').click(function() {
			let htmlRow = `
            <tr class="item-row">
               <td>
                  <select name="items[${rowIndex}][occupancy_code]" class="form-control form-control-sm fw-medium" required>
                     ${occupanciesOptions}
                  </select>
               </td>
               <!-- INJEKSI DROPDOWN KELAS KONSTRUKSI DINAMIS SESUAI INDEX ROW -->
               <td>
                  <select name="items[${rowIndex}][construction_class]" class="form-control form-control-sm font-weight-bold text-blue" required>
                     <option value="1">Kelas I (Beton/Tahan Api)</option>
                     <option value="2">Kelas II (Semi Beton)</option>
                     <option value="3">Kelas III (Kayu/Panggung)</option>
                  </select>
               </td>
               <td>
                  <textarea name="items[${rowIndex}][interest_insured]" rows="2" class="form-control form-control-sm" placeholder="e.g. Item Aset Tambahan" required></textarea>
               </td>
               <td>
                  <textarea name="items[${rowIndex}][risk_location]" rows="2" class="form-control form-control-sm" placeholder="e.g. Alamat Detail Lokasi" required></textarea>
               </td>
               <td>
                  <input type="text" name="items[${rowIndex}][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" placeholder="0" required>
               </td>
               <td class="text-center">
                  <button type="button" class="btn btn-sm btn-danger btn-remove-row">${iconTrash}</button>
               </td>
            </tr>
         `;
			$('#wrapper-items').append(htmlRow);
			rowIndex++;
		});

		// Fungsi Aksi Hapus Baris
		$(document).on('click', '.btn-remove-row', function() {
			$(this).closest('tr').remove();
		});

		// Auto masking ribuan rupiah pada komponen sum_insured uang rupiah
		$(document).on('keyup', '.input-money', function() {
			let val = $(this).val().replace(/[^0-9]/g, '');
			if (val !== '') {
				$(this).val(new Intl.NumberFormat('id-ID').format(val));
			}
		});

		if ($('input[name="insured_period"]').val() === 'tba') {
			$('input[name="period_start"], input[name="period_end"]').prop('disabled', true);
		} else {
			$('input[name="period_start"], input[name="period_end"]').prop('disabled', false);
		}

		$('input[name="insured_period"]').change(function() {
			if ($(this).val() === 'tba') {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', true);
				$('input[name="period_start"]').val('')
				$('input[name="period_end"]').val('')
			} else {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', false);
				$('input[name="period_start"]').val('<?= date('Y-m-d') ?>');
				$('input[name="period_end"]').val('<?= date('Y-m-d', strtotime('+1 year')) ?>');
			}
		});

		$('select[name="currency"]').change(function() {
			if ($(this).val() === 'IDR') {
				$('.type_currency').html('IDR')
			} else {
				$('.type_currency').html('USD')
			}
		})
	});
</script>
