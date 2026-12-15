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
		$curr             = htmlspecialchars($placing['currency'] ?? 'IDR');
		$isUSDx           = (($placing['currency'] ?? 'IDR') === 'USD');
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
					<table class="table card-table table-vcenter small" id="table-approve-guard" data-usd="<?= $isUSDx ? '1' : '0' ?>">
						<thead class="thead-light text-uppercase">
							<tr class="bg-light text-center">
								<th width="50">No</th>
								<th width="100">Okupasi</th>
								<th>Rincian Objek Jaminan / Lokasi Risiko</th>
								<th width="130">Kelas Konstruksi</th>
								<th width="170" class="text-end">Sum Insured (<?= $curr ?>)</th>
								<th width="160">Batas OJK (%)</th>
								<th width="180" class="bg-warning-lt text-dark">Approved Rate (%)</th>
								<th width="170" class="text-end">Premi (<?= $curr ?>)</th>
							</tr>
						</thead>
						<tbody>
							<?php $no = 1; $totalTsiPreview = 0; ?>
							<?php foreach ($items as $idx => $item): ?>
								<?php
								$cls = $item['construction_class'] ?? null;
								$minRate = $cls ? ($item["rate_bawah_kelas_{$cls}"] ?? 0) : 0;
								$maxRate = $cls ? ($item["rate_atas_kelas_{$cls}"] ?? 0) : 0;
								$eqExp   = $ojk['items'][$item['id']] ?? null;
								if ($isEqProduct && $eqExp) {
									$minRate = $maxRate = $eqExp['percent']; // gempa bumi: rate harus sama dengan tarif OJK
								}
								$itemSi = (float) ($item['sum_insured'] ?? 0);
								$totalTsiPreview += $itemSi;
								?>
								<tr class="compliance-row" id="row-<?= $idx ?>" data-si="<?= $itemSi ?>">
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
									<td class="text-end align-middle font-monospace font-weight-bold">
										<?= $isUSDx ? number_format($itemSi, 2, '.', ',') : number_format($itemSi, 2, ',', '.') ?>
									</td>
									<td class="text-center align-middle font-monospace fw-bold bg-light" style="font-size: 85%;">
										<?php if ($isEqProduct && $eqExp): ?>
											<span class="text-danger"><?= format_rate_display($minRate) ?>%</span>
											<div class="small text-muted fw-normal" style="font-size: 80%;"><?= htmlspecialchars($eqExp['label']) ?></div>
										<?php elseif ($isFireProduct): ?>
											<span class="text-danger"><?= format_rate_display($minRate) ?>%</span>
											s/d
											<span class="text-danger"><?= format_rate_display($maxRate) ?>%</span>
										<?php else: ?>
											<span class="badge bg-blue-lt text-blue font-weight-bold">Bebas (Non-Tariff)</span>
										<?php endif; ?>
									</td>
									<td class="align-middle">
										<div class="input-group input-group-flat">
											<input type="number" name="rates[<?= $item['id'] ?>]"
												class="form-control text-center fw-bold text-blue input-rate-ojk"
												data-index="<?= $idx ?>" step="any" min="0" placeholder="0.000"
												value="<?= (!empty($item['rate_percentage']) && (float) $item['rate_percentage'] > 0) ? format_rate_input($item['rate_percentage']) : '' ?>" required>
											<span class="input-group-text font-weight-bold bg-light">%</span>
										</div>
										<div class="text-danger fw-bold mt-1 error-msg-ojk" id="err-<?= $idx ?>" style="font-size: 75%; display:none;"></div>
									</td>
									<td class="text-end align-middle font-monospace item-premi-approve">0,00</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
						<tfoot>
							<tr class="bg-light font-weight-bold">
								<td colspan="4" class="text-end">Total Akumulasi Pokok</td>
								<td class="text-end font-monospace text-primary"><?= $isUSDx ? number_format($totalTsiPreview, 2, '.', ',') : number_format($totalTsiPreview, 2, ',', '.') ?></td>
								<td colspan="2" class="text-end">Total Premi Pokok</td>
								<td class="text-end font-monospace" id="item-approve-total">0,00</td>
							</tr>
						</tfoot>
					</table>
				</div>
			</div>

			<?php if (!empty($extensions)): ?>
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
									<th width="240" class="text-end">Basis Nilai (<?= $curr ?>)</th>
									<th width="200" class="bg-warning-lt text-dark">Approved Rate (%)</th>
									<th width="200" class="text-end">Premi (<?= $curr ?>)</th>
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
														<?php if (abs($ojk['eq_ext']['max'] - $ojk['eq_ext']['min']) < 0.000001): ?>
															harus <?= format_rate_display($ojk['eq_ext']['min']) ?>%
														<?php else: ?>
															<?= format_rate_display($ojk['eq_ext']['min']) ?>% s/d <?= format_rate_display($ojk['eq_ext']['max']) ?>%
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
													step="any" min="0" placeholder="0.000"
													value="<?= ($e['has_rate'] && empty($e['is_bi'])) ? format_rate_input($e['rate_percentage']) : '' ?>" <?= !empty($e['is_bi']) ? 'readonly' : 'required' ?>>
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
								<input type="number" step="0.01" min="0" max="100" name="brokerage_fee_percentage" id="approve-brokerage-pct"
									class="form-control font-weight-bold text-end"
									value="<?= htmlspecialchars($placing['brokerage_fee_percentage'] ?? '15.00') ?>" required>
								<span class="input-group-text font-weight-bold bg-light">%</span>
							</div>
							<small class="form-hint">Hak komisi kotor pialang (Default: 15.00%).</small>
						</div>
						<div class="col-md-4 mb-2">
							<label class="form-label font-weight-bold">Biaya Polis (Policy Cost)</label>
							<input type="text" name="policy_cost" id="approve-policy-cost" class="form-control input-money text-end font-weight-bold"
								value="<?= number_format($placing['policy_cost'] ?? 50000, 0, ',', '.') ?>">
							<small class="form-hint">Biaya pencetakan polis oleh asuransi.</small>
						</div>
						<div class="col-md-4 mb-2">
							<label class="form-label font-weight-bold">Materai (Stamp Duty)</label>
							<input type="text" name="stamp_duty" id="approve-stamp-duty" class="form-control input-money text-end font-weight-bold"
								value="<?= number_format($placing['stamp_duty'] ?? 10000, 0, ',', '.') ?>">
							<small class="form-hint">Biaya bea meterai dokumen legal.</small>
						</div>
					</div>

					<hr class="my-3">

					<div class="row justify-content-end">
						<div class="col-md-6">
							<div class="border rounded bg-light p-3">
								<div class="text-uppercase small font-weight-bold text-muted mb-2">Ringkasan Akumulasi Premi & Tagihan (<?= $curr ?>)</div>
								<table class="table table-sm table-borderless font-monospace small mb-0">
									<tr>
										<td class="text-muted">Total Sum Insured (TSI)</td>
										<td class="text-end font-weight-bold"><?= $curr ?> <?= $isUSDx ? number_format($totalTsiPreview, 2, '.', ',') : number_format($totalTsiPreview, 2, ',', '.') ?></td>
									</tr>
									<tr>
										<td class="text-muted">Total Premi Pokok</td>
										<td class="text-end font-weight-bold" id="summary-basic-premi"><?= $curr ?> 0,00</td>
									</tr>
									<?php if (!empty($extensions)): ?>
										<tr>
											<td class="text-muted">Total Premi Perluasan</td>
											<td class="text-end font-weight-bold text-primary" id="summary-ext-premi"><?= $curr ?> 0,00</td>
										</tr>
									<?php endif; ?>
									<tr class="border-top">
										<td class="font-weight-bold">Total Gross Premium</td>
										<td class="text-end font-weight-bold" id="summary-gross-premi"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-muted">Estimasi Brokerage Fee</td>
										<td class="text-end font-weight-bold text-success" id="summary-brokerage-amt"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-muted">Biaya Polis + Materai</td>
										<td class="text-end font-weight-bold" id="summary-admin-cost"><?= $curr ?> 0,00</td>
									</tr>
									<tr class="border-top bg-white">
										<td class="font-weight-bold text-primary pt-2">Total Tagihan (Total Amount)</td>
										<td class="text-end font-weight-bold text-primary pt-2" style="font-size: 110%;" id="summary-total-amount"><?= $curr ?> 0,00</td>
									</tr>
								</table>
							</div>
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
	(function() {
		var isFireProduct = <?= json_encode($enforceItemRange) ?>; // guard rentang rate item (fire & gempa bumi)
		var isEqProduct   = <?= json_encode($isEqProduct && empty($ojk['errors'])) ?>;
		var currCode      = <?= json_encode($curr) ?>;
		var isUSD         = <?= json_encode($isUSDx) ?>;
		var fmtMoney      = new Intl.NumberFormat(isUSD ? 'en-US' : 'id-ID', {
			minimumFractionDigits: 2,
			maximumFractionDigits: 2
		});
		var TOL           = 0.000001;

		function cleanDecimal(val, maxDec) {
			if (!isFinite(val)) return 0;
			return parseFloat(val.toFixed(maxDec || 9));
		}

		function formatRateInputJs(val, maxDec) {
			var num = cleanDecimal(parseFloat(val) || 0, maxDec || 9);
			if (num === 0) return '0';
			return num.toFixed(maxDec || 9).replace(/\.?0+$/, '');
		}

		function formatRate(val) {
			var num = cleanDecimal(parseFloat(val) || 0, 9);
			return num.toLocaleString('id-ID', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 9
			});
		}

		function parseMoneyInt(valStr) {
			if (!valStr) return 0;
			var clean = valStr.toString().replace(/[^0-9]/g, '');
			return parseFloat(clean) || 0;
		}

		// Masking pemisah ribuan otomatis untuk Policy Cost & Stamp Duty
		$(document).on('keyup', '.input-money', function() {
			var val = $(this).val().replace(/[^0-9]/g, '');
			if (val !== '') {
				$(this).val(new Intl.NumberFormat('id-ID').format(val));
			} else {
				$(this).val('0');
			}
			refresh();
		});

		function validateItemsAndCalc() {
			var totalItemPremi = 0;
			document.querySelectorAll('.compliance-row').forEach(function(row) {
				var inp       = row.querySelector('.input-rate-ojk');
				var idx       = inp.getAttribute('data-index');
				var rawStr    = inp.value;
				var rateInput = parseFloat(rawStr) || 0;
				var errMsg    = document.getElementById('err-' + idx);
				var minLimit  = parseFloat(row.querySelector('.limit-min').value) || 0;
				var maxLimit  = parseFloat(row.querySelector('.limit-max').value) || 0;

				var shouldCheck = isFireProduct && (isEqProduct ? rawStr !== '' : rateInput > 0);
				if (shouldCheck && (rateInput < minLimit - TOL || rateInput > maxLimit + TOL)) {
					row.classList.add('table-danger');
					if (errMsg) {
						var limitText = Math.abs(maxLimit - minLimit) < TOL
							? ('harus ' + formatRate(minLimit) + '%')
							: (formatRate(minLimit) + '% - ' + formatRate(maxLimit) + '%');
						errMsg.innerHTML = '<i class="ti ti-alert-triangle"></i> Nilai melanggar batas OJK! Valid: ' + limitText;
						errMsg.style.display = '';
					}
				} else {
					row.classList.remove('table-danger');
					if (errMsg) {
						errMsg.innerHTML = '';
						errMsg.style.display = 'none';
					}
				}

				var si = parseFloat(row.getAttribute('data-si')) || 0;
				var premi = Math.round((si * rateInput) / 100 * 100) / 100;
				var premiCell = row.querySelector('.item-premi-approve');
				if (premiCell) premiCell.textContent = fmtMoney.format(premi);
				totalItemPremi += premi;
			});

			var itemTotalEl = document.getElementById('item-approve-total');
			if (itemTotalEl) itemTotalEl.textContent = fmtMoney.format(totalItemPremi);
			return totalItemPremi;
		}

		function recalcExtensions() {
			var tbl = document.getElementById('table-approve-ext');
			if (!tbl) return 0;

			var rows = tbl.querySelectorAll('.ext-approve-row');

			// Rate Business Interruption = jumlah approved rate SEMUA item + rate perluasan lain (presisi dinamis hingga 9 desimal)
			var acc = 0;
			document.querySelectorAll('.input-rate-ojk').forEach(function(inp) {
				acc += parseFloat(inp.value) || 0;
			});
			rows.forEach(function(row) {
				if (row.dataset.bi !== '1') {
					acc += parseFloat(row.querySelector('.ext-rate-approve').value) || 0;
				}
			});
			acc = cleanDecimal(acc, 9);

			var total = 0;
			rows.forEach(function(row) {
				var input = row.querySelector('.ext-rate-approve');
				var factor = 1;
				if (row.dataset.bi === '1') {
					input.value = formatRateInputJs(acc, 9);
					// premi BI = basis x rate% x (pengali 1/100) x (pengali 2/100)
					factor = ((parseFloat(row.dataset.f1) || 100) / 100) * ((parseFloat(row.dataset.f2) || 100) / 100);
				}
				var base  = parseFloat(row.dataset.base) || 0;
				var rate  = parseFloat(input.value) || 0;
				var premi = Math.round(base * rate / 100 * factor * 100) / 100;
				row.querySelector('.ext-premi-approve').textContent = fmtMoney.format(premi);
				total += premi;

				// tarif OJK gempa bumi pada perluasan: rate harus di dalam [min, max]
				if (row.dataset.ojMin !== undefined) {
					var min = parseFloat(row.dataset.ojMin);
					var max = parseFloat(row.dataset.ojMax);
					var msg = row.querySelector('.ext-oj-msg');
					var bad = input.value !== '' && (rate < min - TOL || rate > max + TOL);
					row.classList.toggle('table-danger', bad);
					if (msg) {
						msg.style.display = bad ? '' : 'none';
						msg.textContent = bad
							? ('Rate melanggar tarif OJK (' + formatRate(min) + '% s/d ' + formatRate(max) + '%).')
							: '';
					}
				}
			});
			var extTotalEl = document.getElementById('ext-approve-total');
			if (extTotalEl) extTotalEl.textContent = fmtMoney.format(total);
			return total;
		}

		function updateSummary(basicPremi, extPremi) {
			var grossPremi   = Math.round((basicPremi + extPremi) * 100) / 100;
			var brokeragePct = parseFloat($('#approve-brokerage-pct').val()) || 0;
			var brokerageAmt = Math.round((grossPremi * brokeragePct / 100) * 100) / 100;
			var policyCost   = parseMoneyInt($('#approve-policy-cost').val());
			var stampDuty    = parseMoneyInt($('#approve-stamp-duty').val());
			var adminCost    = policyCost + stampDuty;
			var totalAmount  = Math.round((grossPremi + adminCost) * 100) / 100;

			$('#summary-basic-premi').text(currCode + ' ' + fmtMoney.format(basicPremi));
			$('#summary-ext-premi').text(currCode + ' ' + fmtMoney.format(extPremi));
			$('#summary-gross-premi').text(currCode + ' ' + fmtMoney.format(grossPremi));
			$('#summary-brokerage-amt').text(currCode + ' ' + fmtMoney.format(brokerageAmt));
			$('#summary-admin-cost').text(currCode + ' ' + fmtMoney.format(adminCost));
			$('#summary-total-amount').text(currCode + ' ' + fmtMoney.format(totalAmount));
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
			var basicPremi = validateItemsAndCalc();
			var extPremi   = recalcExtensions();
			updateSummary(basicPremi, extPremi);
			updateSubmit();
		}

		$(document).on('input keyup change', '.ext-rate-approve, .input-rate-ojk, #ojk-override, #approve-brokerage-pct, #approve-policy-cost, #approve-stamp-duty', refresh);
		$(document).ready(refresh);
	})();
</script>