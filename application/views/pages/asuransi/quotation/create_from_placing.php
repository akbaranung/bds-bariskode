<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Komersial</h2>
				<p class="text-muted">Penerbitan Penawaran Klien (Quotation Slip)</p>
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
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('success') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>

		<form action="<?= base_url('asuransi/quotation/store') ?>" method="POST" id="form-quotation">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<input type="hidden" name="client_id" value="<?= $placing['client_id'] ?>">
			<input type="hidden" name="placing_slip_id" value="<?= $placing['id'] ?>">

			<div class="row row-cards">
				<div class="col-md-6">
					<div class="card" style="min-height: 180px;">
						<div class="card-header">
							<h5 class="card-title">Informasi Legal & Penanggung</h5>
						</div>
						<div class="card-body">
							<div class="mb-2"><span class="font-weight-bold">Nama Tertanggung:</span> <span class="text-primary"><?= htmlspecialchars($placing['client_name']) ?></span></div>
							<?php if (!empty($placing['insured_name_qq'])): ?>
								<div class="mb-2 text-muted" style="font-size: 90%;"><span class="font-weight-bold">QQ Name (Jaminan Tambahan):</span> <?= htmlspecialchars($placing['insured_name_qq']) ?></div>
							<?php endif; ?>
							<div class="mb-0"><span class="font-weight-bold">Maskapai Penanggung:</span class="font-weight-bold"> <span class="text-uppercase font-weight-bold"><?= htmlspecialchars($placing['insurer_name']) ?></span></div>
							<input type="hidden" name="insurer_name" value="<?= $placing['insurer_name'] ?>">
						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="card" style="min-height: 180px;">
						<div class="card-header">
							<h5 class="card-title">Parameter Jaminan & Masa Berlaku</h5>
						</div>
						<div class="card-body">
							<div class="mb-2"><span class="font-weight-bold">Jenis Jaminan:</span> <span class="badge bg-pink text-white text-uppercase font-weight-bold"><?= htmlspecialchars($placing['type_of_cover']) ?></span></div>
							<input type="hidden" name="type_of_cover" value="<?= $placing['type_of_cover'] ?>">

							<div class="row g-2">
								<div class="col-6">
									<div class="small text-muted mb-1">Masa Jaminan Mulai</div>
									<input type="date" name="period_start" class="form-control form-control-sm font-monospace bg-light" value="<?= $placing['period_start'] ?>" readonly>
								</div>
								<div class="col-6">
									<div class="small text-muted mb-1">Masa Jaminan Berakhir</div>
									<input type="date" name="period_end" class="form-control form-control-sm font-monospace bg-light" value="<?= $placing['period_end'] ?>" readonly>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="col-12 mt-4">
					<div class="card shadow-sm">
						<div class="card-header bg-light">
							<h5 class="card-title font-weight-bold text-dark"><?= tabler_icon('shield-check') ?> Rincian Suku Premi & Nilai Pertanggungan Berbasis Kepatuhan OJK</h5>
						</div>
						<div class="card-body table-responsive">
							<table class="table card-table table-bordered table-vcenter small text-uppercase">
								<thead class="thead-light">
									<tr class="bg-light text-center font-weight-bold">
										<th width="40">No</th>
										<th width="110">Kode Okupasi</th>
										<th>Rincian Objek Jaminan & Lokasi Risiko</th>
										<th width="150">Konstruksi</th>
										<th width="150">Batas OJK (%)</th>
										<th width="180" class="bg-blue-lt text-primary">Suku Premi Resmi (%)</th>
										<th width="220" class="text-right">Kalkulasi Premi Pokok (IDR)</th>
									</tr>
								</thead>
								<tbody>
									<?php $no = 1; ?>
									<?php foreach ($items as $idx => $item): ?>
										<tr class="compliance-row" id="row-<?= $idx ?>">
											<td class="text-center text-muted"><?= $no++ ?></td>
											<td class="text-center">
												<span class="badge bg-secondary text-white font-weight-bold font-monospace"><?= htmlspecialchars($item['occupancy_code']) ?></span>
												<input type="hidden" name="items[<?= $item['id'] ?>][occupancy_code]" value="<?= $item['occupancy_code'] ?>">
											</td>
											<td>
												<div class="font-weight-bold text-dark"><?= htmlspecialchars($item['interest_insured']) ?></div>
												<div class="text-muted small mb-1"><?= htmlspecialchars($item['risk_location']) ?></div>
												<div class="text-primary font-monospace" style="font-size: 85%;"><?= htmlspecialchars($item['ojk_description']) ?></div>

												<input type="hidden" name="items[<?= $item['id'] ?>][interest_insured]" value="<?= $item['interest_insured'] ?>">
												<input type="hidden" name="items[<?= $item['id'] ?>][risk_location]" value="<?= $item['risk_location'] ?>">
												<input type="hidden" name="items[<?= $item['id'] ?>][sum_insured]" class="sum-insured-raw" value="<?= $item['sum_insured'] ?>">

												<input type="hidden" class="limit-min" value="<?= $item['min_limit'] ?>">
												<input type="hidden" class="limit-max" value="<?= $item['max_limit'] ?>">
											</td>
											<td class="text-center">
												<span class="badge bg-pink text-white">Kelas <?= $item['construction_class'] ?></span>
											</td>
											<td class="text-center font-monospace bg-light" style="font-size: 85%;">
												<span class="text-danger"><?= number_format($item['min_limit'], 4, ',', '.') ?>%</span><br>s/d<br>
												<span class="text-danger"><?= number_format($item['max_limit'], 4, ',', '.') ?>%</span>
											</td>
											<td class="bg-blue-lt">
												<div class="input-group mb-3">
													<input type="number" name="items[<?= $item['id'] ?>][rate_percentage]"
														class="form-control form-control text-right font-monospace font-weight-bold text-primary input-rate-ojk"
														data-index="<?= $idx ?>" value="<?= $item['rate_percentage'] ?>" step="0.0001" readonly>
													<div class="input-group-append">
														<span class="input-group-text">%</span>
													</div>
												</div>
												<div class="text-danger font-weight-bold mt-1 error-msg-ojk" id="err-<?= $idx ?>" style="font-size: 75%; display:none;"></div>
											</td>
											<td class="text-right font-monospace font-weight-bold text-dark text-premium-row align-middle" id="txt-premium-display-<?= $idx ?>">
												IDR 0,00
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>

				<div class="col-md-5 mt-4">
					<div class="card shadow-sm">
						<div class="card-header bg-light">
							<h5 class="card-title font-weight-bold text-dark"><?= tabler_icon('credit-card') ?> Metode Pembayaran Premi</h5>
						</div>
						<div class="card-body">
							<div class="mb-3">
								<label class="form-label required">Pilih Struktur Pembayaran</label>
								<select name="payment_method" id="payment-method" class="form-control font-weight-bold text-primary" required>
									<option value="tempo">TEMPO / CASH BEFORE COVER (FULL PREMI 30 HARI)</option>
									<option value="installment">INSTALLMENT (CICILAN TERMIN BERKALA)</option>
								</select>
							</div>

							<div class="row g-2 mb-3">
								<div class="col-6">
									<label class="form-label small text-muted">Batas Penawaran (Days)</label>
									<input type="number" name="validity_days" class="form-control form-control-sm" value="14" min="1" required>
								</div>
								<div class="col-6">
									<label class="form-label small text-muted">Batas Bayar Invoice (Days)</label>
									<input type="number" name="payment_method_days" class="form-control form-control-sm" value="30" min="1" required>
								</div>
							</div>

							<div id="panel-installment" style="display: none;" class="border p-3 rounded bg-light">
								<div class="d-flex justify-content-between align-items-center mb-2">
									<span class="font-weight-bold text-muted small"><i class="ti ti-calendar-time"></i> Matriks Jadwal Penagihan Termin</span>
									<button type="button" class="btn btn-sm text-white btn-success font-weight-bold" id="btn-add-term"><?= tabler_icon('plus') ?> Tambah Termin</button>
								</div>
								<div class="table-responsive">
									<table class="table table-sm table-transparent text-nowrap">
										<thead class="thead-light text-uppercase">
											<tr style="font-size: 85%;">
												<th width="10">#</th>
												<th width="20" class="text-center">Alokasi (%)</th>
												<th width="30" class="text-right">Nominal Cicilan<br>(IDR)</th>
												<th>Jatuh Tempo</th>
												<th width="" class="text-center">Hapus</th>
											</tr>
										</thead>
										<tbody id="wrapper-terms">
											<tr class="term-row">
												<td class="text-center wrapper-index font-weight-bold text-primary align-middle">1</td>
												<td><input type="number" name="installments[0][percentage]" class="form-control form-control-sm text-center term-pct font-weight-bold" placeholder="100" min="1" max="100" value="100" required></td>
												<td class="text-right align-middle font-monospace font-weight-bold text-dark term-nominal-display">IDR 0,00</td>
												<td><input type="date" name="installments[0][due_date]" class="form-control form-control-sm font-monospace" value="<?= date('Y-m-d') ?>" required></td>
												<td class="text-center text-muted align-middle">—</td>
											</tr>
										</tbody>
										<tfoot>
											<tr class="bg-light font-weight-bold" id="row-validation-status" style="font-size: 90%;">
												<td class="text-right" colspan="2">TOTAL ALOKASI: <span id="txt-total-pct">100%</span></td>
												<td class="text-right font-monospace text-primary" id="txt-total-nominal-terms" colspan="2">IDR 0,00</td>
												<td></td>
											</tr>
										</tfoot>
									</table>
								</div>
								<div class="alert alert-important alert-danger mt-2 py-2 shadow-sm" id="alert-pct-invalid" style="display: none; font-size: 85%;">
									<?= tabler_icon('alert-triangle') ?> <span id="lbl-pct-error-msg">Total persentase installment harus tepat 100%!</span>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div class="col-md-7 mt-4">
					<div class="card shadow-sm">
						<div class="card-header bg-light">
							<h5 class="card-title font-weight-bold text-dark"><?= tabler_icon('calculator') ?> Ringkasan Invoice Bill Kalkulator</h5>
						</div>
						<div class="card-body">
							<div class="row g-2 mb-2">
								<div class="col-6"><label class="form-label small text-muted">Brokerage Discount Hak Nasabah (%)</label></div>
								<div class="col-6">
									<div class="input-group input-group-flat">
										<input type="number" name="discount_percentage" id="discount-pct" class="form-control form-control	 text-right font-monospace" placeholder="0.00" step="0.01" min="0" max="100">
										<span class="input-group-text font-monospace small bg-light">%</span>
									</div>
								</div>
							</div>

							<div class="row g-2 mb-2">
								<div class="col-6"><label class="form-label small text-muted">Biaya Administrasi & Buku Polis Resmi (IDR)</label></div>
								<div class="col-6"><input type="text" name="policy_cost" id="policy-cost" class="form-control form-control-sm text-right font-monospace calc-trigger font-weight-bold" value="50.000" required></div>
							</div>

							<div class="row g-2 mb-3">
								<div class="col-6"><label class="form-label small text-muted">Bea Meterai Dokumen Negara Hukum (IDR)</label></div>
								<div class="col-6"><input type="text" name="stamp_duty" id="stamp-duty" class="form-control form-control-sm text-right font-monospace calc-trigger font-weight-bold" value="10.000" required></div>
							</div>

							<hr class="my-2">

							<div class="table-responsive">
								<table class="table table-transparent table-sm font-monospace table-borderless">
									<tr>
										<td class="text-muted text-uppercase">Accumulation Sum Insured (TSI):</td>
										<td class="text-right font-weight-bold h5 mb-0 text-dark" id="txt-tsi">IDR 0,00</td>
									</tr>
									<tr>
										<td class="text-muted text-uppercase">Total Gross Premium OJK Base:</td>
										<td class="text-right font-weight-bold text-dark" id="txt-gross">IDR 0,00</td>
									</tr>
									<tr>
										<td class="text-warning text-uppercase font-weight-bold"><i class="ti ti-scissors"></i> Brokerage Discount Cutout:</td>
										<td class="text-right font-weight-bold text-danger" id="txt-discount">- IDR 0,00</td>
									</tr>
									<tr class="bg-blue-lt font-weight-bold" style="font-size: 110%;">
										<td class="text-primary text-uppercase p-2">Grand Total Net Premium Bill:</td>
										<td class="text-right text-primary p-2 h3 mb-0" id="txt-grand-total">IDR 0,00</td>
									</tr>
								</table>
							</div>
						</div>

						<div class="card-footer text-right bg-light">
							<a href="<?= base_url('asuransi/quotation') ?>" class="btn btn-link link-secondary">Batal</a>
							<button type="submit" class="btn btn-primary font-weight-bold shadow-sm">
								<?= tabler_icon('shield-lock') ?> Kunci & Terbitkan Dokumen Penawaran
							</button>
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
		let termIndex = 1;
		const iconTrash = <?= json_encode(tabler_icon('trash')) ?>;

		// 1. ENGINE AUTOMATED REAL-TIME COMPLIANCE & ROW CALCULATOR
		function checkAndCalculateRow(element) {
			let idx = element.data('index');
			let rateInput = parseFloat(element.val()) || 0;

			let row = $('#row-' + idx);
			let errMsg = $('#err-' + idx);

			let minLimit = parseFloat(row.find('.limit-min').val()) || 0;
			let maxLimit = parseFloat(row.find('.limit-max').val()) || 0;
			let sumInsured = parseFloat(row.find('.sum-insured-raw').val()) || 0;

			let rowPremium = (sumInsured * rateInput) / 100;
			$('#txt-premium-display-' + idx).text('IDR ' + new Intl.NumberFormat('id-ID', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2
			}).format(rowPremium));

			if (rateInput > 0 && (rateInput < minLimit || rateInput > maxLimit)) {
				row.addClass('table-danger');
				errMsg.html('<i class="ti ti-alert-triangle"></i> Batas OJK Melanggar! Range valid: ' + minLimit.toFixed(4) + '% - ' + maxLimit.toFixed(4) + '%').show();
			} else {
				row.removeClass('table-danger');
				errMsg.html('').hide();
			}

			validateAndLockSystem();
		}

		$('.input-rate-ojk').each(function() {
			checkAndCalculateRow($(this));
		});

		// 2. CORE MATHEMATICS CALCULATOR FOR ENTERPRISE INVOICING & INSTALLMENTS
		function calculateGrandTotal() {
			let totalSumInsured = 0;
			let totalPremiumGross = 0;

			$('.compliance-row').each(function() {
				let si = parseFloat($(this).find('.sum-insured-raw').val()) || 0;
				let rate = parseFloat($(this).find('.input-rate-ojk').val()) || 0;

				totalSumInsured += si;
				totalPremiumGross += (si * rate) / 100;
			});

			let discountPct = parseFloat($('#discount-pct').val()) || 0;
			let discountNominal = (totalPremiumGross * discountPct) / 100;

			let policyCost = parseFloat($('#policy-cost').val().replace(/\./g, '')) || 0;
			let stampDuty = parseFloat($('#stamp-duty').val().replace(/\./g, '')) || 0;

			let netPremiumBase = totalPremiumGross - discountNominal;
			let grandTotal = netPremiumBase + policyCost + stampDuty;

			const fmt = new Intl.NumberFormat('id-ID', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2
			});
			$('#txt-tsi').text('IDR ' + fmt.format(totalSumInsured));
			$('#txt-gross').text('IDR ' + fmt.format(totalPremiumGross));
			$('#txt-discount').text('- IDR ' + fmt.format(discountNominal));
			$('#txt-grand-total').text('IDR ' + fmt.format(grandTotal));

			// KALKULASI NOMINAL RUPIAH TIAP BARIS TERMIN CICILANSecara Real-Time
			let totalNominalTermsCombined = 0;
			$('#wrapper-terms tr').each(function(index) {
				let pct = parseFloat($(this).find('.term-pct').val()) || 0;

				// Rumus Backend: (Net Premium * Pct) / 100
				let termAmount = (netPremiumBase * pct) / 100;

				// Jika termin 1, tumpuk beban biaya admin dan meterai statis
				if (index === 0) {
					termAmount += (policyCost + stampDuty);
				}

				totalNominalTermsCombined += termAmount;
				$(this).find('.term-nominal-display').text('IDR ' + fmt.format(termAmount));
			});

			$('#txt-total-nominal-terms').text('IDR ' + fmt.format(totalNominalTermsCombined));
		}

		calculateGrandTotal();

		// 3. MASTER LOCK & VALIDATOR SYSTEM (FRONTEND COMPLIANCE GUARD)
		function validateAndLockSystem() {
			let ojkViolations = $('.table-danger').length;
			let isInstallment = ($('#payment-method').val() === 'installment');
			let btnSubmit = $('#form-quotation button[type="submit"]');

			let totalPct = 0;
			if (isInstallment) {
				$('.term-pct').each(function() {
					totalPct += parseFloat($(this).val()) || 0;
				});
				$('#txt-total-pct').text(totalPct + '%');
			}

			// Evaluasi Aturan Persentase Cicilan
			if (isInstallment && Math.abs(totalPct - 100) > 0.01) {
				$('#row-validation-status').addClass('table-danger').removeClass('bg-light text-primary');
				$('#lbl-pct-error-msg').text('Total persentase installment wajib berjumlah tepat 100%. Akumulasi input Anda saat ini: ' + totalPct + '%');
				$('#alert-pct-invalid').show();

				btnSubmit.prop('disabled', true).addClass('btn-danger').removeClass('btn-primary').html('<i class="ti ti-lock"></i> Struktur Cicilan Salah (' + totalPct + '%)');
				return;
			} else {
				$('#row-validation-status').removeClass('table-danger').addClass('bg-light text-primary');
				$('#alert-pct-invalid').hide();
			}

			// Evaluasi Aturan Suku Premi OJK
			if (ojkViolations > 0) {
				btnSubmit.prop('disabled', true).addClass('btn-danger').removeClass('btn-primary').html('<i class="ti ti-lock"></i> Ditolak Suku Premi OJK!');
			} else {
				btnSubmit.prop('disabled', false).addClass('btn-primary').removeClass('btn-danger').html('<i class="ti ti-shield-lock"></i> Kunci & Terbitkan Dokumen Penawaran');
			}
		}

		// 4. ACTION EVENT DETECTOR FOR RE-CALCULATION
		$(document).on('input keyup change', '.input-rate-ojk, .term-pct, #discount-pct, .calc-trigger', function() {
			calculateGrandTotal();
			validateAndLockSystem();
		});

		// 5. METODE PEMBAYARAN INTERACTIVE DROPDOWN PANEL TRIGGERS
		$('#payment-method').change(function() {
			if ($(this).val() === 'installment') {
				$('#panel-installment').slideDown(250);
			} else {
				$('#panel-installment').slideUp(200);
			}
			calculateGrandTotal();
			validateAndLockSystem();
		});

		// 6. OPERASIONAL JAVASCRIPT DINAMIS UNTUK MANIPULASI TERMIN CICILAN
		$('#btn-add-term').click(function() {
			let htmlRow = `
            <tr class="term-row">
               <td class="text-center wrapper-index font-weight-bold text-primary align-middle"></td>
               <td><input type="number" name="installments[${termIndex}][percentage]" class="form-control form-control-sm text-center term-pct font-weight-bold" placeholder="0" min="1" max="100" required></td>
               <td class="text-right align-middle font-monospace font-weight-bold text-dark term-nominal-display">IDR 0,00</td>
               <td><input type="date" name="installments[${termIndex}][due_date]" class="form-control form-control-sm font-monospace" required value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></td>
               <td class="text-center align-middle">
                  <button type="button" class="btn btn-sm btn-ghost-danger btn-remove-term">${iconTrash}</button>
               </td>
            </tr>
         `;
			$('#wrapper-terms').append(htmlRow);
			termIndex++;
			reindexTerms();
			calculateGrandTotal();
			validateAndLockSystem();
		});

		$(document).on('click', '.btn-remove-term', function() {
			$(this).closest('tr').remove();
			reindexTerms();
			calculateGrandTotal();
			validateAndLockSystem();
		});

		function reindexTerms() {
			$('#wrapper-terms tr').each(function(idx) {
				$(this).find('.wrapper-index').text(idx + 1);
			});
		}

		$('.calc-trigger').on('keyup', function() {
			let val = $(this).val().replace(/[^0-9]/g, '');
			if (val !== '') {
				$(this).val(new Intl.NumberFormat('id-ID').format(val));
			}
		});
	});
</script>