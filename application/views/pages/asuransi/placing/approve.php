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
		$scheme           = $placing['tariff_scheme'] ?? 'none';
		$ojk              = $ojk ?? ['active' => false, 'scheme' => $scheme, 'items' => [], 'eq_ext' => null, 'errors' => []];
		$isFireProduct    = ($scheme === 'fire');                      // batas tarif per okupasi
		$isEqProduct      = ($scheme === 'earthquake');                // rate item = tarif OJK gempa bumi
		$enforceItemRange = $isFireProduct || ($isEqProduct && empty($ojk['errors']));
		?>

		<form action="<?= base_url('asuransi/placing/approve_process/' . $placing['id']) ?>" method="POST">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<?php if (!empty($ojk['active']) && !empty($ojk['errors'])): ?>
				<div class="alert alert-warning">
					<strong>Tarif OJK gempa bumi belum bisa dihitung:</strong>
					<ul class="mb-1">
						<?php foreach ($ojk['errors'] as $err): ?>
							<li><?= htmlspecialchars($err) ?></li>
						<?php endforeach; ?>
					</ul>
					Lengkapi data lokasi/konstruksi lewat <strong>Edit Placing</strong>, atau gunakan pengecualian tarif di bawah bila memang berlaku.
				</div>
			<?php endif; ?>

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
								$cls = $item['construction_class'] ?? null;
								$minRate = $cls ? ($item["rate_bawah_kelas_{$cls}"] ?? 0) : 0;
								$maxRate = $cls ? ($item["rate_atas_kelas_{$cls}"] ?? 0) : 0;
								$eqExp   = $ojk['items'][$item['id']] ?? null;
								if ($isEqProduct && $eqExp) {
									$minRate = $maxRate = $eqExp['percent']; // gempa bumi: rate harus sama dengan tarif OJK
								}
								?>
								<tr class="compliance-row" id="row-<?= $idx ?>">
									<td class="text-center align-middle"><?= $no++ ?></td>
									<td class="align-middle"><?= !empty($item['occupancy_code']) ? '<span class="badge bg-secondary text-white fw-bold font-monospace">' . htmlspecialchars($item['occupancy_code']) . '</span>' : '<span class="text-muted">-</span>' ?></td>
									<td>
										<span class="font-weight-bold"><?= htmlspecialchars($item['interest_insured']) ?></span>
										<div class="small text-muted"><?= htmlspecialchars($item['risk_location']) ?></div>
									</td>
									<td class="text-center align-middle">
										<?= $cls ? '<span class="badge bg-pink text-white">Kelas Konstruksi ' . (int) $cls . '</span>' : '<span class="text-muted">-</span>' ?>
										<input type="hidden" class="limit-min" value="<?= $minRate ?>">
										<input type="hidden" class="limit-max" value="<?= $maxRate ?>">
										<input type="hidden" class="occ-code" value="<?= $item['occupancy_code'] ?>">
									</td>
									<td class="text-center align-middle font-monospace fw-bold bg-light" style="font-size: 85%;">
										<?php if ($isEqProduct && $eqExp): ?>
											<span class="text-danger"><?= format_rate($minRate) ?>%</span>
											<div class="small text-muted fw-normal" style="font-size: 80%;"><?= htmlspecialchars($eqExp['label']) ?></div>
										<?php elseif ($isFireProduct): ?>
											<span class="text-danger"><?= format_rate($minRate) ?>%</span>
											s/d
											<span class="text-danger"><?= format_rate($maxRate) ?>%</span>
										<?php else: ?>
											<span class="badge bg-blue-lt text-blue font-weight-bold">Bebas (Non-Tariff)</span>
										<?php endif; ?>
									</td>
									<td class="align-middle">
										<div class="input-group input-group-flat">
											<input type="number" name="rates[<?= $item['id'] ?>]"
												class="form-control text-center fw-bold text-blue input-rate-ojk"
												data-index="<?= $idx ?>" step="any" min="0" placeholder="0.0000"
												placeholder="0.0000" required>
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

			<?php if (!empty($extensions)): ?>
				<?php $isUSDx = (($placing['currency'] ?? 'IDR') === 'USD'); ?>
				<div class="card mb-3">
					<div class="card-header justify-content-between d-flex align-items-center">
						<h6 class="card-title mb-0">Rate Perluasan Jaminan</h6>
						<span class="badge bg-blue-lt text-blue font-weight-bold">Input bebas (tanpa batas OJK)</span>
					</div>
					<div class="table-responsive">
						<table class="table card-table table-vcenter small" id="table-approve-ext" data-usd="<?= $isUSDx ? '1' : '0' ?>">
							<thead class="thead-light text-uppercase">
								<tr class="bg-light text-center">
									<th>Nama Perluasan</th>
									<th width="240" class="text-end">Basis Nilai</th>
									<th width="200" class="bg-warning-lt text-dark">Approved Rate (%)</th>
									<th width="200" class="text-end">Premi</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($extensions as $e): ?>
									<tr class="ext-approve-row" data-base="<?= (float) $e['base_value'] ?>" data-bi="<?= !empty($e['is_bi']) ? '1' : '0' ?>" data-f1="<?= (float) ($e['indemnity_factor_1'] ?? 100) ?>" data-f2="<?= (float) ($e['indemnity_factor_2'] ?? 100) ?>" <?= (($e['tariff_type'] ?? null) === 'earthquake' && !empty($ojk['eq_ext'])) ? 'data-oj-min="' . $ojk['eq_ext']['min'] . '" data-oj-max="' . $ojk['eq_ext']['max'] . '"' : '' ?>>
										<td class="font-weight-bold">
											<?= htmlspecialchars($e['name']) ?>
											<?php if (($e['tariff_type'] ?? null) === 'earthquake'): ?>
												<?php if (!empty($ojk['eq_ext'])): ?>
													<div class="small text-muted font-weight-normal">
														Tarif OJK gempa bumi:
														<?php if (abs($ojk['eq_ext']['max'] - $ojk['eq_ext']['min']) < 0.00005): ?>
															harus <?= format_rate($ojk['eq_ext']['min']) ?>%
														<?php else: ?>
															<?= format_rate($ojk['eq_ext']['min']) ?>% s/d <?= format_rate($ojk['eq_ext']['max']) ?>%
														<?php endif; ?>
														<br><?= htmlspecialchars($ojk['eq_ext']['label']) ?>
													</div>
												<?php elseif (!empty($ojk['errors'])): ?>
													<div class="small text-danger font-weight-normal">Tarif OJK belum bisa dihitung: lengkapi data lokasi/konstruksi item.</div>
												<?php endif; ?>
												<div class="small text-danger fw-bold ext-oj-msg" style="display:none"></div>
											<?php endif; ?>
											<?php if (!empty($e['is_bi'])): ?>
												<span class="badge bg-purple-lt text-purple ms-1">rate = jumlah rate item + perluasan lain</span>
												<?php if (!empty($e['indemnity_label'])): ?>
													<div class="small text-muted">Indemnity: <?= htmlspecialchars($e['indemnity_label']) ?> (<?= (float) $e['indemnity_factor_1'] ?>% x <?= (float) $e['indemnity_factor_2'] ?>%)</div>
												<?php endif; ?>
											<?php endif; ?>
										</td>
										<td class="text-end font-monospace">
											<?= $isUSDx ? number_format($e['base_value'], 2, '.', ',') : number_format($e['base_value'], 2, ',', '.') ?>
											<?php if (!empty($e['custom_value'])): ?>
												<span class="badge bg-blue-lt text-blue">custom</span>
											<?php else: ?>
												<span class="badge bg-secondary-lt">total TSI</span>
											<?php endif; ?>
										</td>
										<td>
											<div class="input-group input-group-flat">
												<input type="number" name="ext_rates[<?= $e['id'] ?>]"
													class="form-control text-center fw-bold text-blue ext-rate-approve"
													step="any" min="0" placeholder="0.0000"
													value="<?= ($e['has_rate'] && empty($e['is_bi'])) ? rate_input($e['rate_percentage']) : '' ?>" <?= !empty($e['is_bi']) ? 'readonly' : 'required' ?>>
												<span class="input-group-text font-weight-bold bg-light">%</span>
											</div>
										</td>
										<td class="text-end font-monospace ext-premi-approve">0,00</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<tr class="bg-light">
									<td colspan="3" class="text-end font-weight-bold">Total Premi Perluasan</td>
									<td class="text-end font-monospace font-weight-bold" id="ext-approve-total">0,00</td>
								</tr>
							</tfoot>
						</table>
					</div>
				</div>
			<?php endif; ?>

			<?php if (!empty($ojk['active'])): ?>
				<div class="card mb-3 border-warning">
					<div class="card-header bg-warning-lt">
						<h6 class="card-title mb-0">Tarif OJK Gempa Bumi (SEOJK 6/SEOJK.05/2017 Lampiran III)</h6>
					</div>
					<div class="card-body small">
						<p class="mb-2">Rate di luar tarif OJK ditolak sistem. Tarif di atas dihitung dari zona (kab/kota) dan konstruksi tiap item.</p>
						<div class="form-check mb-2">
							<input type="checkbox" class="form-check-input" id="ojk-override" name="ojk_override" value="1">
							<label for="ojk-override" class="form-check-label font-weight-bold">Terapkan pengecualian tarif OJK</label>
							<div class="text-muted">Hanya untuk kasus yang sah, misalnya TSI di atas USD 1 miliar (tarif Market) atau persetujuan khusus. Pengecualian dan alasannya tercatat di audit log.</div>
						</div>
						<textarea name="ojk_override_reason" id="ojk-override-reason" class="form-control" rows="2" placeholder="Alasan pengecualian (wajib diisi)..." style="display:none"></textarea>
					</div>
				</div>
			<?php endif; ?>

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
								<input type="number" step="any" min="0" max="100" name="brokerage_fee_percentage"
									class="form-control font-weight-bold text-end"
									value="<?= htmlspecialchars($placing['brokerage_fee_percentage'] ?? '15.00') ?>" required>
								<span class="input-group-text font-weight-bold bg-light">%</span>
							</div>
							<small class="form-hint">Hak komisi kotor pialang (Default: 15.00%).</small>
						</div>
						<div class="col-md-4 mb-2">
							<label class="form-label font-weight-bold">Biaya Polis (Policy Cost)</label>
							<input type="text" name="policy_cost" class="form-control input-money text-end font-weight-bold"
								value="<?= format_money($placing['policy_cost'] ?? 50000, $placing['currency'] ?? 'IDR') ?>">
							<small class="form-hint">Biaya pencetakan polis oleh asuransi.</small>
						</div>
						<div class="col-md-4 mb-2">
							<label class="form-label font-weight-bold">Materai (Stamp Duty)</label>
							<input type="text" name="stamp_duty" class="form-control input-money text-end font-weight-bold"
								value="<?= format_money($placing['stamp_duty'] ?? 10000, $placing['currency'] ?? 'IDR') ?>">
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

<script>
	window.APP_CURRENCY = <?= json_encode($placing['currency'] ?? 'IDR') ?>;
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		const isFireProduct = <?= json_encode($enforceItemRange) ?>; // guard rentang rate item (fire & gempa bumi)

		// Format nominal (ribuan + 2 desimal), rate dinamis & Select2 ditangani global oleh app-inputs.js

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

<script>
	// Pratinjau premi perluasan (server tetap menghitung ulang saat disimpan) + validasi tarif OJK
	(function() {
		var tbl = document.getElementById('table-approve-ext');
		var fmt = new Intl.NumberFormat(tbl && tbl.dataset.usd === '1' ? 'en-US' : 'id-ID', {
			minimumFractionDigits: 2,
			maximumFractionDigits: 2
		});
		var TOL = 0.000001;

		function recalc() {
			if (!tbl) return;
			var rows = tbl.querySelectorAll('.ext-approve-row');

			// Rate Business Interruption = jumlah approved rate SEMUA item + rate perluasan lain
			var acc = 0;
			document.querySelectorAll('.input-rate-ojk').forEach(function(inp) {
				acc += parseFloat(inp.value) || 0;
			});
			rows.forEach(function(row) {
				if (row.dataset.bi !== '1') {
					acc += parseFloat(row.querySelector('.ext-rate-approve').value) || 0;
				}
			});
			acc = AppInputs.round8(acc);

			var total = 0;
			rows.forEach(function(row) {
				var input = row.querySelector('.ext-rate-approve');
				var factor = 1;
				if (row.dataset.bi === '1') {
					input.value = AppInputs.rateStr(acc);
					// premi BI = basis x rate% x (pengali 1/100) x (pengali 2/100)
					factor = ((parseFloat(row.dataset.f1) || 100) / 100) * ((parseFloat(row.dataset.f2) || 100) / 100);
				}
				var base = parseFloat(row.dataset.base) || 0;
				var rate = parseFloat(input.value) || 0;
				var premi = Math.round(base * rate / 100 * factor * 100) / 100;
				row.querySelector('.ext-premi-approve').textContent = fmt.format(premi);
				total += premi;

				// tarif OJK gempa bumi pada perluasan: rate harus di dalam [min, max]
				if (row.dataset.ojMin !== undefined) {
					var min = parseFloat(row.dataset.ojMin),
						max = parseFloat(row.dataset.ojMax);
					var msg = row.querySelector('.ext-oj-msg');
					var bad = input.value !== '' && (rate < min - TOL || rate > max + TOL);
					row.classList.toggle('table-danger', bad);
					if (msg) {
						msg.style.display = bad ? '' : 'none';
						msg.textContent = bad ? 'Rate melanggar tarif OJK (' + min + '% s/d ' + max + '%).' : '';
					}
				}
			});
			document.getElementById('ext-approve-total').textContent = fmt.format(total);
		}

		// Tombol submit: terkunci bila ada pelanggaran, kecuali pengecualian tarif OJK dicentang beserta alasannya
		function updateSubmit() {
			var $b = $('#btn-submit-approve');
			var violations = $('.table-danger').length;
			var ov = $('#ojk-override').is(':checked');
			$('#ojk-override-reason').toggle(ov).prop('required', ov);
			if (violations > 0 && !ov) {
				$b.prop('disabled', true).addClass('btn-secondary').removeClass('btn-warning').html('<i class="ti ti-lock"></i> Rate Melanggar Batas Tarif OJK!');
			} else {
				$b.prop('disabled', false).addClass('btn-warning').removeClass('btn-secondary')
					.html(violations > 0 ? '<i class="ti ti-alert-triangle"></i> Sahkan dengan Pengecualian Tarif OJK' : '<i class="ti ti-check"></i> Sahkan Rate & Parameter Finansial');
			}
		}

		function refresh() {
			recalc();
			updateSubmit();
		}

		$(document).on('input keyup change', '.ext-rate-approve, .input-rate-ojk, #ojk-override', refresh);
		refresh();
	})();
</script>