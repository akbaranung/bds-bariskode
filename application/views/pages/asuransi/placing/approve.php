<!-- app/pages/placing/approve.php -->
<div class="page-header d-print-none">
	<div class="container-xl">
		<div class="row g-2 align-items-center">
			<div class="col">
				<div class="page-pretitle">Verifikasi Komersial</div>
				<h2 class="page-title">Persetujuan Tarif Premi & Komisi Pialang</h2>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-xl">

		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('success') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>

		<?php
		$typeOfCoverUpper = strtoupper($placing['type_of_cover'] ?? '');
		$isFireProduct    = (strpos($typeOfCoverUpper, 'FIRE') !== false || strpos($typeOfCoverUpper, 'PROPERTY') !== false || strpos($typeOfCoverUpper, 'PAR') !== false);
		?>

		<form action="<?= base_url('asuransi/placing/approve_process/' . $placing['id']) ?>" method="POST">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<div class="card mb-3">
				<div class="card-header justify-content-between d-flex align-items-center">
					<h6 class="card-title mb-0">Masukkan Suku Premi Konfirmasi dari <strong><?= htmlspecialchars($placing['insurer_name']) ?></strong></h6>
					<span class="badge bg-pink text-white font-weight-bold"><?= htmlspecialchars($placing['type_of_cover']) ?></span>
				</div>

				<div class="table-responsive">
					<table class="table card-table table-vcenter small" id="table-approve-guard">
						<thead class="thead-light text-uppercase">
							<tr class="bg-light text-center">
								<th width="60">No</th>
								<th width="120">Okupasi</th>
								<th>Rincian Objek Jaminan / Lokasi Risiko</th>
								<th width="150">Kelas Konstruksi</th>
								<th width="180">Batas OJK (%)</th>
								<th width="200" class="bg-warning-lt text-dark">Approved Rate (%)</th>
							</tr>
						</thead>
						<tbody>
							<?php $no = 1; ?>
							<?php foreach ($items as $idx => $item): ?>
								<?php
								$cls = $item['construction_class'];
								$minRate = $item["rate_bawah_kelas_{$cls}"];
								$maxRate = $item["rate_atas_kelas_{$cls}"];
								?>
								<tr class="compliance-row" id="row-<?= $idx ?>">
									<td class="text-center align-middle"><?= $no++ ?></td>
									<td class="align-middle"><span class="badge bg-secondary text-white fw-bold font-monospace"><?= htmlspecialchars($item['occupancy_code']) ?></span></td>
									<td>
										<span class="font-weight-bold"><?= htmlspecialchars($item['interest_insured']) ?></span>
										<div class="small text-muted"><?= htmlspecialchars($item['risk_location']) ?></div>
									</td>
									<td class="text-center align-middle">
										<span class="badge bg-pink text-white">Kelas Konstruksi <?= $cls ?></span>
										<input type="hidden" class="limit-min" value="<?= $minRate ?>">
										<input type="hidden" class="limit-max" value="<?= $maxRate ?>">
										<input type="hidden" class="occ-code" value="<?= $item['occupancy_code'] ?>">
									</td>
									<td class="text-center align-middle font-monospace fw-bold bg-light" style="font-size: 85%;">
										<?php if ($isFireProduct): ?>
											<span class="text-danger"><?= number_format($minRate, 4, ',', '.') ?>%</span>
											s/d
											<span class="text-danger"><?= number_format($maxRate, 4, ',', '.') ?>%</span>
										<?php else: ?>
											<span class="badge bg-blue-lt text-blue font-weight-bold">Bebas (Non-Tariff)</span>
										<?php endif; ?>
									</td>
									<td class="align-middle">
										<div class="input-group input-group-flat">
											<input type="number" name="rates[<?= $item['id'] ?>]"
												class="form-control text-center fw-bold text-blue input-rate-ojk"
												data-index="<?= $idx ?>" step="0.0001" min="0" placeholder="0.0000"
												value="<?= htmlspecialchars($item['rate_percentage'] ?? '') ?>" required>
											<span class="input-group-text font-weight-bold bg-light">%</span>
										</div>
										<div class="text-danger fw-bold mt-1 error-msg-ojk" id="err-<?= $idx ?>" style="font-size: 75%; display:none;"></div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>

			<!-- 📌 PANEL PARAMETER FINANSIAL & KOMISI PIALANG -->
			<div class="card mb-3">
				<div class="card-header bg-light">
					<h5 class="card-title mb-0"><?= tabler_icon('calculator', 'me-2 text-primary') ?>Parameter Finansial & Komisi Pialang</h5>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-4 mb-2">
							<label class="form-label required font-weight-bold">Suku Komisi Pialang / Brokerage Fee (%)</label>
							<div class="input-group">
								<input type="number" step="0.01" min="0" max="100" name="brokerage_fee_percentage"
									class="form-control font-weight-bold text-end"
									value="<?= htmlspecialchars($placing['brokerage_fee_percentage'] ?? '15.00') ?>" required>
								<span class="input-group-text font-weight-bold bg-light">%</span>
							</div>
							<small class="form-hint">Hak komisi kotor pialang (Default: 15.00%).</small>
						</div>
						<div class="col-md-4 mb-2">
							<label class="form-label font-weight-bold">Biaya Polis (Policy Cost)</label>
							<input type="text" name="policy_cost" class="form-control input-money text-end font-weight-bold"
								value="<?= number_format($placing['policy_cost'] ?? 50000, 0, ',', '.') ?>">
							<small class="form-hint">Biaya pencetakan polis oleh asuransi.</small>
						</div>
						<div class="col-md-4 mb-2">
							<label class="form-label font-weight-bold">Materai (Stamp Duty)</label>
							<input type="text" name="stamp_duty" class="form-control input-money text-end font-weight-bold"
								value="<?= number_format($placing['stamp_duty'] ?? 10000, 0, ',', '.') ?>">
							<small class="form-hint">Biaya bea meterai dokumen legal.</small>
						</div>
					</div>
				</div>

				<div class="card-footer text-right">
					<a href="<?= base_url('asuransi/placing/view/' . $placing['id']) ?>" class="btn btn-secondary text-white">Kembali</a>
					<button type="submit" class="btn btn-warning font-weight-bold text-white" id="btn-submit-approve">
						<?= tabler_icon('check') ?> Sahkan Rate & Parameter Finansial
					</button>
				</div>
			</div>
		</form>

	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		const isFireProduct = <?= json_encode($isFireProduct) ?>;

		// Masking pemisah ribuan otomatis untuk Policy Cost & Stamp Duty
		$(document).on('keyup', '.input-money', function() {
			let val = $(this).val().replace(/[^0-9]/g, '');
			if (val !== '') {
				$(this).val(new Intl.NumberFormat('id-ID').format(val));
			}
		});

		$(document).on('input keyup change', '.input-rate-ojk', function() {
			let idx = $(this).data('index');
			let rateInput = parseFloat($(this).val()) || 0;

			let row = $('#row-' + idx);
			let errMsg = $('#err-' + idx);

			let minLimit = parseFloat(row.find('.limit-min').val()) || 0;
			let maxLimit = parseFloat(row.find('.limit-max').val()) || 0;

			if (isFireProduct) {
				if (rateInput > 0 && (rateInput < minLimit || rateInput > maxLimit)) {
					row.addClass('table-danger');
					errMsg.html('<i class="ti ti-alert-triangle"></i> Nilai melanggar batas OJK! Valid: ' + minLimit + '% - ' + maxLimit + '%').show();
				} else {
					row.removeClass('table-danger');
					errMsg.html('').hide();
				}
			} else {
				row.removeClass('table-danger');
				errMsg.html('').hide();
			}

			let violationsCount = $('.table-danger').length;
			let btnSubmit = $('#btn-submit-approve');

			if (violationsCount > 0) {
				btnSubmit.prop('disabled', true).addClass('btn-secondary').removeClass('btn-warning').html('<i class="ti ti-lock"></i> Suku Premi Melanggar Batas Hukum OJK!');
			} else {
				btnSubmit.prop('disabled', false).addClass('btn-warning').removeClass('btn-secondary').html('<i class="ti ti-check"></i> Sahkan Rate & Parameter Finansial');
			}
		});
	});
</script>
