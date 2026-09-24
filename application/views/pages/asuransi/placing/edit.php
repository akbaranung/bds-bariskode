<!-- asuransi/placing/edit.php -->
<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Drafting</h2>
				<p class="page-title">Edit Placing Slip: <?= htmlspecialchars($placing['placing_no']) ?></p>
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

		<form action="<?= base_url('asuransi/placing/update/' . $placing['id']) ?>" method="POST" id="form-placing">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<div class="row row-cards">
				<div class="col-md-6">
					<div class="card" style="min-height: 380px;">
						<div class="card-header">
							<h5 class="card-title">Informasi Tertanggung & Penanggung</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Pilih Klien / Nasabah</label>
								<select name="client_id" class="form-control font-weight-bold select2" required>
									<option value="">-- Pilih Akun Nasabah Terdaftar --</option>
									<?php foreach ($clients as $c): ?>
										<option value="<?= $c['id'] ?>" <?= ($placing['client_id'] == $c['id']) ? 'selected' : '' ?>>
											<?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['code']) ?>)
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label required">Account Officer / Marketing (AO)</label>
								<select name="marketing_id" class="form-control select2" required>
									<option value="">-- Pilih Marketing / AO --</option>
									<?php if (!empty($marketings)): ?>
										<?php foreach ($marketings as $m): ?>
											<option value="<?= $m['id'] ?>" <?= ($placing['marketing_id'] == $m['id']) ? 'selected' : '' ?>>
												<?= htmlspecialchars($m['nama'] ?? $m['name']) ?> <?= !empty($m['code']) ? '(' . htmlspecialchars($m['code']) . ')' : '' ?>
											</option>
										<?php endforeach; ?>
									<?php endif; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label">Atas Nama Jaminan Tambahan (QQ Name)</label>
								<input type="text" name="insured_name_qq" class="form-control" value="<?= htmlspecialchars($placing['insured_name_qq'] ?? '') ?>" placeholder="e.g. PT Bank Mandiri (Persero) Tbk">
							</div>

							<div class="mb-3">
								<label class="form-label">Alamat Jaminan Tambahan (QQ Address)</label>
								<textarea name="insured_address_qq" id="insured_address_qq" class="form-control" rows="2" placeholder="Alamat lengkap lokasi/kantor QQ"><?= htmlspecialchars($placing['insured_address_qq'] ?? '') ?></textarea>
							</div>

							<div class="mb-3">
								<label class="form-label required">Perusahaan Perasuransian Partner (Target Insurer)</label>
								<select name="insurer_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Asuransi Penanggung Resmi OJK --</option>
									<?php foreach ($insurers as $ins): ?>
										<option value="<?= $ins['id'] ?>" <?= ($placing['insurer_name'] === $ins['name']) ? 'selected' : '' ?>>
											<?= htmlspecialchars($ins['name']) ?> (<?= htmlspecialchars($ins['code']) ?>)
										</option>
									<?php endforeach; ?>
								</select>
							</div>

						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="card" style="min-height: 380px;">
						<div class="card-header">
							<h5 class="card-title">Parameter Masa Berlaku & Jenis Risiko</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Jenis Jaminan Utama (Type of Cover)</label>
								<select name="type_of_cover_id" id="type_of_cover_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Jenis Jaminan / Produk Asuransi --</option>
									<?php foreach ($type_of_covers as $cov): ?>
										<option value="<?= $cov['id'] ?>" data-name="<?= htmlspecialchars($cov['name']) ?>" <?= ($placing['type_of_cover'] === $cov['name']) ? 'selected' : '' ?>>
											<?= htmlspecialchars($cov['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label">Perluasan Jaminan Utama (Extended Type of Cover)</label>
								<select name="extended_type_of_cover" class="form-control select2">
									<option value="">-- Tidak Ada Perluasan --</option>
									<option value="Business Interruption (BI / Loss of Profits)" <?= ($placing['extended_type_of_cover'] === 'Business Interruption (BI / Loss of Profits)') ? 'selected' : '' ?>>Business Interruption (BI / Loss of Profits)</option>
									<option value="Others" <?= ($placing['extended_type_of_cover'] === 'Others') ? 'selected' : '' ?>>Others (Perluasan Lainnya)</option>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label required">Mata Uang Transaksi (Currency)</label>
								<select name="currency" class="form-control font-weight-bold select2" required>
									<option value="IDR" <?= ($placing['currency'] === 'IDR') ? 'selected' : '' ?>>Rupiah (IDR)</option>
									<option value="USD" <?= ($placing['currency'] === 'USD') ? 'selected' : '' ?>>US Dollar (USD)</option>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label required">Estimasi Komisi Pialang / Brokerage Fee (%)</label>
								<div class="input-group">
									<input type="number" step="0.01" min="0" max="100" name="brokerage_fee_percentage" class="form-control font-weight-bold text-right" value="<?= htmlspecialchars($placing['brokerage_fee_percentage'] ?? '20.00') ?>" required>
									<span class="input-group-text">%</span>
								</div>
								<small class="text-muted">Dapat disesuaikan jika terdapat kesepakatan revisi komisi khusus dengan asuransi.</small>
							</div>
							
							<?php $isTba = empty($placing['period_start']) || empty($placing['period_end']); ?>
							<div class="row">
								<div class="col-12 mb-2">
									<label class="form-label required">Pilihan Skema Periode</label>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="insured_period" id="period_tba" value="tba" <?= $isTba ? 'checked="checked"' : '' ?>>
										<label class="form-check-label" for="period_tba">TBA (To Be Advised)</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="insured_period" id="period_fixed" value="periode" <?= !$isTba ? 'checked="checked"' : '' ?>>
										<label class="form-check-label" for="period_fixed">Periode Tetap</label>
									</div>
								</div>
							</div>

							<div class="row">
								<div class="col-md-6">
									<div class="mb-3">
										<label class="form-label required">Periode Mulai (Period Start)</label>
										<input type="date" name="period_start" class="form-control" value="<?= htmlspecialchars($placing['period_start'] ?? '') ?>" <?= $isTba ? 'disabled' : 'required' ?>>
									</div>
								</div>
								<div class="col-md-6">
									<div class="mb-3">
										<label class="form-label required">Periode Berakhir (Period End)</label>
										<input type="date" name="period_end" class="form-control" value="<?= htmlspecialchars($placing['period_end'] ?? '') ?>" <?= $isTba ? 'disabled' : 'required' ?>>
									</div>
								</div>
							</div>

						</div>
					</div>
				</div>

				<div class="col-12 mt-3">
					<div class="card">
						<div class="card-header">
							<h5 class="card-title">Daftar Klausul Perluasan & Syarat Khusus (Clauses & Extensions)</h5>
						</div>
						<div class="card-body">
							<textarea class="ckeditor" id="clauses_extensions" name="clauses_extensions" placeholder="Masukkan draf klausul atau syarat khusus"><?= htmlspecialchars($placing['clauses_extensions'] ?? '') ?></textarea>
						</div>
					</div>
				</div>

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
											<th width="180">Kelas Konstruksi</th>
											<th>Deskripsi Objek Jaminan (Interest Insured)</th>
											<th>Alamat Lokasi Risiko (Risk Location)</th>
											<th width="220">Nilai Pertanggungan <br>(Sum Insured)</th>
											<th width="50" class="text-center">Hapus</th>
										</tr>
									</thead>
									<tbody id="wrapper-items">
										<?php
										$isUSD = ($placing['currency'] === 'USD');
										foreach ($placing['items'] as $index => $item):
											$formattedSum = $isUSD
												? number_format($item['sum_insured'], 0, '.', ',')
												: number_format($item['sum_insured'], 0, ',', '.');
										?>
											<tr class="item-row">
												<td class="align-top">
													<select name="items[<?= $index ?>][occupancy_code]" class="form-control form-control-sm fw-medium" required>
														<option value="">-- Pilih Kode Okupasi --</option>
														<?php foreach ($occupancies as $occ): ?>
															<option value="<?= $occ['code'] ?>" <?= ($item['occupancy_code'] === $occ['code']) ? 'selected' : '' ?>>
																<?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?>
															</option>
														<?php endforeach; ?>
													</select>
												</td>
												<td class="align-top">
													<select name="items[<?= $index ?>][construction_class]" class="form-control form-control-sm font-weight-bold text-blue" required>
														<option value="1" <?= ($item['construction_class'] == '1') ? 'selected' : '' ?>>Kelas I (Beton/Tahan Api)</option>
														<option value="2" <?= ($item['construction_class'] == '2') ? 'selected' : '' ?>>Kelas II (Semi Beton)</option>
														<option value="3" <?= ($item['construction_class'] == '3') ? 'selected' : '' ?>>Kelas III (Kayu/Panggung)</option>
													</select>
												</td>
												<td class="align-top">
													<textarea name="items[<?= $index ?>][interest_insured]" rows="2" class="form-control form-control-sm" required><?= htmlspecialchars($item['interest_insured']) ?></textarea>
												</td>
												<td class="align-top">
													<textarea name="items[<?= $index ?>][risk_location]" rows="2" class="form-control form-control-sm" required><?= htmlspecialchars($item['risk_location']) ?></textarea>
												</td>
												<td class="align-top">
													<input type="text" name="items[<?= $index ?>][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" value="<?= $formattedSum ?>" required>
												</td>
												<td class="text-center align-top">
													<?php if ($index === 0): ?>
														<span class="text-muted">—</span>
													<?php else: ?>
														<button type="button" class="btn btn-sm btn-danger btn-remove-row"><?= tabler_icon('trash') ?></button>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>

						<div class="card-footer text-right">
							<a href="<?= base_url('asuransi/placing/view/' . $placing['id']) ?>" class="btn btn-secondary">Batal</a>
							<button type="submit" class="btn btn-warning font-weight-bold">Simpan Perubahan Placing</button>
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
		let rowIndex = <?= count($placing['items']) ?>;
		const iconTrash = <?= json_encode(tabler_icon('trash')) ?>;

		const occupanciesOptions = `
         <option value="">-- Pilih Kode Okupasi --</option>
         <?php foreach ($occupancies as $occ): ?>
            <option value="<?= $occ['code'] ?>"><?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?></option>
         <?php endforeach; ?>
      `;

		$('#btn-add-item').click(function() {
			let htmlRow = `
            <tr class="item-row">
               <td>
                  <select name="items[${rowIndex}][occupancy_code]" class="form-control form-control-sm fw-medium" required>
                     ${occupanciesOptions}
                  </select>
               </td>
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

		$(document).on('click', '.btn-remove-row', function() {
			$(this).closest('tr').remove();
		});

		$(document).on('keyup', '.input-money', function() {
			let curr = $('select[name="currency"]').val();
			let val = $(this).val().replace(/[^0-9]/g, '');

			if (val !== '') {
				if (curr === 'USD') {
					$(this).val(new Intl.NumberFormat('en-US').format(val));
				} else {
					$(this).val(new Intl.NumberFormat('id-ID').format(val));
				}
			}
		});

		$('input[name="insured_period"]').change(function() {
			if ($(this).val() === 'tba') {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', true).val('');
			} else {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', false);
			}
		});

		// 📌 RULE STEP 1: Lock/Disable Extended Cover saat Load & Change
		function checkExtendedCoverLock() {
			let selectedText = $('#type_of_cover_id option:selected').data('name') || $('#type_of_cover_id option:selected').text();
			selectedText = selectedText.toUpperCase();

			if (selectedText.includes('FIRE') || selectedText.includes('PROPERTY') || selectedText.includes('PAR')) {
				$('select[name="extended_type_of_cover"]').val('').prop('disabled', true).trigger('change');
			} else {
				$('select[name="extended_type_of_cover"]').prop('disabled', false);
			}
		}

		// Jalankan saat halaman dibuka
		checkExtendedCoverLock();

		$('#type_of_cover_id').change(function() {
			checkExtendedCoverLock();
		});
	});
</script>
