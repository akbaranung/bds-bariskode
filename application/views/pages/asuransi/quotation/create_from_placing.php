<!-- create_from_placing.php -->
<div class="container-fluid">
	<div class="row justify-content-center">
		<div class="col-12">
			<div class="row align-items-center mb-4">
				<div class="col">
					<h2 class="h3 page-title">Modul Komersial</h2>
					<p class="text-muted">Penerbitan Penawaran Klien (Quotation Slip)</p>
				</div>
			</div>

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
			if (!isset($insurers_list)) {
				$insurers_list = $this->db->get_where('insurers', ['is_active' => 1])->result_array();
			}
			$curr = htmlspecialchars($placing['currency'] ?? 'IDR');
			?>

			<form action="<?= base_url('asuransi/quotation/store') ?>" method="POST" id="form-quotation">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<?php
				$scheme           = $placing['tariff_scheme'] ?? 'none';
				$ojk              = $ojk ?? ['active' => false, 'scheme' => $scheme, 'items' => [], 'eq_ext' => null, 'errors' => []];
				$ojkWaived        = !empty($placing['ojk_override_reason']);   // placing disahkan dengan pengecualian tarif OJK
				$isFireProduct    = ($scheme === 'fire');                      // batas tarif per okupasi
				$isEqProduct      = ($scheme === 'earthquake');                // rate item = tarif OJK gempa bumi
				$enforceItemRange = $isFireProduct || ($isEqProduct && empty($ojk['errors']) && !$ojkWaived);
				?>
				<script>
					window.APP_CURRENCY = <?= json_encode($curr) ?>;
				</script>
				<?php if (!empty($ojk['active']) && !empty($ojk['errors']) && !$ojkWaived): ?>
					<div class="alert alert-warning">
						<strong>Tarif OJK gempa bumi belum bisa dihitung:</strong>
						<ul class="mb-1">
							<?php foreach ($ojk['errors'] as $err): ?>
								<li><?= htmlspecialchars($err) ?></li>
							<?php endforeach; ?>
						</ul>
						Lengkapi data lewat <strong>Edit Placing</strong> (placing akan kembali ke status Diajukan dan perlu disahkan ulang).
					</div>
				<?php elseif ($ojkWaived): ?>
					<div class="alert alert-info">
						Placing ini disahkan dengan <strong>pengecualian tarif OJK</strong>: <?= htmlspecialchars($placing['ojk_override_reason']) ?>
					</div>
				<?php endif; ?>
				<input type="hidden" name="client_id" value="<?= $placing['client_id'] ?>">
				<input type="hidden" name="placing_slip_id" value="<?= $placing['id'] ?>">
				<input type="hidden" name="type_of_cover" value="<?= $placing['type_of_cover'] ?>">

				<div class="row">
					<div class="col-md-8">

						<!-- CARD 1: REFERENCE -->
						<div class="card shadow mb-4">
							<div class="card-header justify-content-between d-flex align-items-center">
								<strong class="card-title m-0">Rujukan Berkas Placing Slip</strong>
								<span class="badge bg-blue text-white font-weight-bold">Currency: <?= $curr ?></span>
							</div>
							<div class="card-body">
								<div class="row">
									<div class="col-md-6">
										<div class="form-group mb-3">
											<label class="text-muted small mb-1 d-block">No. Placing Slip</label>
											<span class="font-weight-bold text-primary h5 font-monospace"><?= $placing['placing_no'] ?></span>
										</div>
										<div class="form-group mb-3">
											<label class="text-muted small mb-1 d-block">Nama Klien / Tertanggung</label>
											<span class="font-weight-bold text-dark"><?= $placing['client_name'] ?></span>
											<?php if (!empty($placing['insured_name_qq'])): ?>
												<div class="small text-warning font-weight-bold mt-1">QQ: <?= $placing['insured_name_qq'] ?></div>
											<?php endif; ?>
											<?php if (!empty($placing['insured_address_qq'])): ?>
												<div class="small text-muted">Alamat QQ: <?= nl2br($placing['insured_address_qq']) ?></div>
											<?php endif; ?>
										</div>
									</div>
									<div class="col-md-6">
										<div class="form-group mb-3">
											<label class="text-muted small mb-1 d-block">Jenis Penutupan (Type of Cover)</label>
											<span class="font-weight-bold text-dark"><?= $placing['type_of_cover'] ?></span>
											<?php if (!empty($placing['extended_type_of_cover'])): ?>
												<div class="small text-info font-weight-bold">Perluasan: <?= $placing['extended_type_of_cover'] ?></div>
											<?php endif; ?>
										</div>
										<div class="form-group mb-3">
											<label class="text-muted small mb-1 d-block font-weight-bold text-purple">Tentukan Periode Pertanggungan</label>
											<div class="row g-2">
												<div class="col-6">
													<input type="date" name="period_start" class="form-control form-control-sm font-monospace font-weight-bold"
														value="<?= !empty($placing['period_start']) ? date('Y-m-d', strtotime($placing['period_start'])) : date('Y-m-d') ?>" required>
												</div>
												<div class="col-6">
													<input type="date" name="period_end" class="form-control form-control-sm font-monospace font-weight-bold"
														value="<?= !empty($placing['period_end']) ? date('Y-m-d', strtotime($placing['period_end'])) : date('Y-m-d', strtotime('+1 year')) ?>" required>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- CARD 2: COMPLIANCE OJK -->
						<div class="card shadow mb-4">
							<div class="card-header">
								<strong class="card-title">Matriks Suku Premi / Rate Penawaran</strong>
							</div>
							<div class="card-body p-0">
								<div class="table-responsive">
									<table class="table table-bordered table-hover m-0" style="font-size: 12px;">
										<thead class="thead-light">
											<tr>
												<th>Okupasi / Risiko</th>
												<th width="180" class="text-right">Sum Insured (<?= $curr ?>)</th>
												<th width="120" class="text-center">Suku Rate (%)</th>
												<th width="110" class="text-center">Batas OJK</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($items as $idx => $item): ?>
												<?php
												$eqExp = $ojk['items'][$item['id']] ?? null;
												if ($isEqProduct && $eqExp && !$ojkWaived) {
													$item['min_limit'] = $item['max_limit'] = $eqExp['percent']; // gempa bumi: rate = tarif OJK
												}
												?>
												<tr class="compliance-row">
													<td>
														<strong class="text-dark"><?= !empty($item['occupancy_code']) ? '[' . htmlspecialchars($item['occupancy_code']) . ']' : '<span class="text-muted">Tanpa kode okupasi</span>' ?></strong>
														<div class="small text-muted text-truncate" style="max-width: 280px;"><?= $item['ojk_description'] ?></div>
														<input type="hidden" name="items[<?= $item['id'] ?>][occupancy_code]" value="<?= $item['occupancy_code'] ?>">
														<input type="hidden" name="items[<?= $item['id'] ?>][interest_insured]" value="<?= htmlspecialchars($item['interest_insured']) ?>">
														<input type="hidden" name="items[<?= $item['id'] ?>][risk_location]" value="<?= htmlspecialchars($item['risk_location']) ?>">
														<input type="hidden" class="sum-insured-raw" name="items[<?= $item['id'] ?>][sum_insured]" value="<?= $item['sum_insured'] ?>">
														<input type="hidden" class="limit-min" value="<?= $item['min_limit'] ?>">
														<input type="hidden" class="limit-max" value="<?= $item['max_limit'] ?>">
													</td>
													<td class="text-right font-monospace font-weight-bold align-middle">
														<?= number_format($item['sum_insured'], 2, ',', '.') ?>
													</td>
													<td class="align-middle">
														<input type="number" name="items[<?= $item['id'] ?>][rate_percentage]"
															class="form-control form-control-sm text-right font-monospace font-weight-bold input-rate-ojk text-primary"
															data-index="<?= $idx ?>" value="<?= rate_input($item['rate_percentage']) ?>" step="any" min="0">
														<div class="text-danger font-weight-bold mt-1 error-msg-ojk" id="err-<?= $idx ?>" style="font-size: 11px; display:none;"></div>
													</td>
													<td class="text-center align-middle font-monospace small text-muted">
														<?php if ($isEqProduct && $eqExp && !$ojkWaived): ?>
															<span class="text-danger"><?= format_rate($eqExp['percent']) ?>%</span>
															<div style="font-size: 75%;"><?= htmlspecialchars($eqExp['label']) ?></div>
														<?php elseif ($isFireProduct): ?>
															<span class="text-danger"><?= number_format((float)$item['min_limit'], 2, ',', '.') ?>%</span><br>s/d<br>
															<span class="text-danger"><?= number_format((float)$item['max_limit'], 2, ',', '.') ?>%</span>
														<?php else: ?>
															<span class="badge bg-blue-lt text-blue font-weight-bold">Bebas</span>
														<?php endif; ?>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							</div>
						</div>

						<!-- CARD 3: PAYMENT METHOD -->
						<div class="card shadow mb-4">
							<div class="card-header">
								<strong class="card-title">Metode Pembayaran Premi</strong>
							</div>
							<div class="card-body">
								<div class="row mb-3">
									<div class="col-md-12">
										<label class="form-label font-weight-bold">Pilih Struktur Pembayaran</label>
										<select name="payment_method" id="payment-method" class="form-control font-weight-bold text-primary">
											<option value="tempo">TEMPO / CASH BEFORE COVER (FULL PREMI 30 HARI)</option>
											<option value="installment">INSTALLMENT (CICILAN TERMIN BERKALA)</option>
										</select>
									</div>
								</div>

								<div class="row mb-3">
									<div class="col-6">
										<label class="small text-muted font-weight-bold">Batas Penawaran (Days)</label>
										<input type="number" name="validity_days" class="form-control form-control-sm" value="14" min="1" required>
									</div>
									<div class="col-6">
										<label class="small text-muted font-weight-bold">Batas Bayar Invoice (Days)</label>
										<input type="number" name="payment_method_days" class="form-control form-control-sm" value="30" min="1" required>
									</div>
								</div>

								<div id="panel-installment" class="border p-3 rounded bg-light" style="display: none;">
									<div class="d-flex align-items-center justify-content-between mb-2">
										<strong class="small text-muted text-uppercase">Matriks Jadwal Penagihan Termin</strong>
										<button type="button" class="btn btn-sm btn-success text-white font-weight-bold" id="btn-add-term">+ Tambah Termin</button>
									</div>
									<div class="table-responsive">
										<table class="table table-sm table-bordered bg-white m-0" style="font-size: 12px;">
											<thead class="thead-light">
												<tr>
													<th width="40" class="text-center">#</th>
													<th width="100" class="text-center">Alokasi (%)</th>
													<th class="text-right">Nominal Cicilan (<?= $curr ?>)</th>
													<th width="160">Jatuh Tempo</th>
													<th width="40" class="text-center">Hapus</th>
												</tr>
											</thead>
											<tbody id="wrapper-terms">
												<tr>
													<td class="text-center wrapper-index font-weight-bold text-primary align-middle">1</td>
													<td><input type="number" name="installments[0][percentage]" class="form-control form-control-sm text-center term-pct font-weight-bold" placeholder="100" step="any" min="0.0001" max="100" value="100" required></td>
													<td class="text-right align-middle font-monospace font-weight-bold text-dark term-nominal-display"><?= $curr ?> 0,00</td>
													<td><input type="date" name="installments[0][due_date]" class="form-control form-control-sm font-monospace" value="<?= date('Y-m-d') ?>" required></td>
													<td class="text-center text-muted align-middle">—</td>
												</tr>
											</tbody>
											<tfoot>
												<tr class="bg-light font-weight-bold">
													<td class="text-right align-middle" colspan="2">TOTAL ALOKASI: <span id="txt-total-pct" class="text-primary">100%</span></td>
													<td class="text-right font-monospace text-primary align-middle" id="txt-total-nominal-terms" colspan="2"><?= $curr ?> 0,00</td>
													<td></td>
												</tr>
											</tfoot>
										</table>
									</div>
									<div class="alert alert-danger mt-2 py-2" id="alert-pct-invalid" style="display: none; font-size: 12px;">
										Total persentase installment harus tepat 100%!
									</div>
								</div>
							</div>
						</div>

						<!-- CARD 4: ASURANSI SINDIKASI -->
						<div id="panel-first-class-sindikasi" class="card shadow mb-4" style="display: none;">
							<div class="card-header d-flex align-items-center justify-content-between">
								<strong class="card-title text-primary m-0">Co-Insurance / Asuransi Sindikasi</strong>
								<button type="button" id="btn-add-insurer-row" class="btn btn-sm btn-outline-primary font-weight-bold">+ Tambah Anggota Sindikasi</button>
							</div>
							<div class="card-body p-0">
								<div class="table-responsive">
									<table class="table table-bordered m-0 align-middle" id="table-sindikasi" style="font-size: 12px;">
										<thead class="thead-light">
											<tr>
												<th>Nama Perusahaan Asuransi Rekanan</th>
												<th width="120">Tipe Kedudukan</th>
												<th width="130">Porsi Share (%)</th>
												<th width="50" class="text-center">Hapus</th>
											</tr>
										</thead>
										<tbody id="wrapper-sindikasi-rows">
											<tr>
												<td>
													<select name="sindikasi[0][insurer_id]" class="form-control form-control-sm select-insurer-item" required>
														<option value="" disabled selected>-- Pilih Perusahaan Asuransi --</option>
														<?php foreach ($insurers_list as $ins): ?>
															<?php if (strtoupper($ins['name']) !== 'FIRST CLASS INSURANCE'): ?>
																<option value="<?= $ins['id'] ?>"><?= $ins['name'] ?></option>
															<?php endif; ?>
														<?php endforeach; ?>
													</select>
												</td>
												<td>
													<select name="sindikasi[0][type]" class="form-control form-control-sm font-weight-bold text-primary">
														<option value="lead">LEAD</option>
													</select>
												</td>
												<td>
													<div class="input-group input-group-sm">
														<input type="number" name="sindikasi[0][share_percentage]" class="form-control text-center insurer-share-pct font-weight-bold" value="100.00" step="any" min="0.01" max="100" required>
														<div class="input-group-append"><span class="input-group-text">%</span></div>
													</div>
												</td>
												<td class="text-center align-middle">
													<button type="button" class="btn btn-sm btn-light text-muted disabled">X</button>
												</td>
											</tr>
										</tbody>
									</table>
								</div>
							</div>
							<div class="card-footer bg-light text-right font-monospace font-weight-bold text-danger h5 m-0 py-2" id="txt-total-share-sindikasi">
								Total Akumulasi Share: 100.00%
							</div>
						</div>
						<?php if (!empty($extensions)): ?>
							<div class="card mb-3" id="card-extensions">
								<div class="card-header">
									<h5 class="card-title">Perluasan Jaminan (dari Placing <?= htmlspecialchars($placing['placing_no']) ?>)</h5>
								</div>
								<div class="table-responsive">
									<table class="table card-table table-vcenter small">
										<thead class="thead-light text-uppercase">
											<tr>
												<th>Nama Perluasan</th>
												<th width="130" class="text-end">Rate (%)</th>
												<th width="200" class="text-end">Nilai Custom</th>
												<th width="170" class="text-end">Premi</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($extensions as $i => $e): ?>
												<tr class="ext-cover-row" data-bi="<?= $e['is_bi'] ? '1' : '0' ?>" data-f1="<?= (float) ($e['indemnity_factor_1'] ?? 100) ?>" data-f2="<?= (float) ($e['indemnity_factor_2'] ?? 100) ?>" <?= (($e['tariff_type'] ?? null) === 'earthquake' && !empty($ojk['eq_ext']) && !$ojkWaived) ? 'data-oj-min="' . $ojk['eq_ext']['min'] . '" data-oj-max="' . $ojk['eq_ext']['max'] . '"' : '' ?>>
													<td class="font-weight-bold">
														<?= htmlspecialchars($e['name']) ?>
														<?php if (($e['tariff_type'] ?? null) === 'earthquake' && !empty($ojk['eq_ext']) && !$ojkWaived): ?>
															<div class="small text-muted font-weight-normal">
																Tarif OJK gempa bumi:
																<?php if (abs($ojk['eq_ext']['max'] - $ojk['eq_ext']['min']) < 0.00005): ?>
																	harus <?= format_rate($ojk['eq_ext']['min']) ?>%
																<?php else: ?>
																	<?= format_rate($ojk['eq_ext']['min']) ?>% s/d <?= format_rate($ojk['eq_ext']['max']) ?>%
																<?php endif; ?>
																<br><?= htmlspecialchars($ojk['eq_ext']['label']) ?>
															</div>
															<div class="small text-danger fw-bold ext-oj-msg" style="display:none"></div>
														<?php endif; ?>
														<?php if ($e['is_bi']): ?>
															<span class="badge bg-purple-lt text-purple ms-1">rate = jumlah rate item + perluasan lain</span>
															<?php if (!empty($e['indemnity_label'])): ?>
																<div class="small text-muted">Indemnity: <?= htmlspecialchars($e['indemnity_label']) ?> (<?= (float) $e['indemnity_factor_1'] ?>% x <?= (float) $e['indemnity_factor_2'] ?>%)</div>
															<?php endif; ?>
														<?php endif; ?>
														<input type="hidden" name="extensions[<?= $i ?>][master_extension_id]" value="<?= (int) $e['master_extension_id'] ?>">
														<input type="hidden" name="extensions[<?= $i ?>][indemnity_id]" value="<?= (int) ($e['indemnity_id'] ?? 0) ?>">
													</td>
													<td>
														<input type="number" step="any" min="0" <?= $e['is_bi'] ? 'readonly' : '' ?> class="form-control form-control-sm text-end ext-rate <?= $e['is_bi'] ? 'bg-light' : '' ?>"
															name="extensions[<?= $i ?>][rate_percentage]"
															value="<?= $e['has_rate'] ? rate_input($e['rate_percentage']) : '0.0000' ?>">
													</td>
													<td>
														<input type="text" class="form-control form-control-sm text-end ext-custom input-money"
															name="extensions[<?= $i ?>][custom_value]"
															value="<?= !empty($e['custom_value']) ? format_money($e['custom_value'], $curr) : '' ?>"
															placeholder="Kosong = total TSI">
													</td>
													<td class="text-end font-monospace ext-premi">0,00</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
								<div class="card-footer text-right font-weight-bold">
									Total Premi Perluasan: <span id="txt-ext-total">0,00</span>
								</div>
							</div>
						<?php endif; ?>
						<div class="card">
							<div class="card-header">
								<h5 class="card-title">Daftar Klausul Perluasan & Syarat Khusus (Clauses & Extensions)</h5>
							</div>
							<div class="card-body">
								<textarea class="ckeditor" id="clauses_extensions" name="clauses_extensions" placeholder="Masukkan draf klausul atau syarat khusus (misal: Flexas Clause, RSMDCC, Earthquake Clause, dll.)"><?= $placing['clauses_extensions'] ?></textarea>
								<small class="text-muted">Dapat berupa poin-poin klausul bebas yang nantinya bisa disempurnakan lagi saat hendak mencetak PDF resmi.</small>
							</div>
						</div>
					</div>

					<div class="col-md-4">
						<div class="card shadow border-dark mb-4">
							<div class="card-header bg-dark text-white">
								<strong class="card-title text-white">Ringkasan Invoice Bill (<?= $curr ?>)</strong>
							</div>
							<div class="card-body">
								<div class="form-group mb-3 pb-2 border-bottom">
									<label class="text-muted small mb-1 d-block">Underwriter Penanggung Hulu</label>
									<span class="font-weight-bold text-dark h5 d-block text-uppercase"><?= $placing['insurer_name'] ?></span>
									<input type="hidden" name="insurer_name" value="<?= $placing['insurer_name'] ?>">
								</div>

								<div class="form-group mb-2">
									<label class="small text-muted font-weight-bold">Suku Komisi Pialang / Brokerage Fee (%)</label>
									<div class="input-group input-group-sm">
										<input type="number" name="brokerage_fee_percentage" id="brokerage-fee-pct" class="form-control text-right font-monospace font-weight-bold text-success" value="<?= $placing['brokerage_fee_percentage'] ?>" step="any" min="0" max="100" required>
										<div class="input-group-append"><span class="input-group-text">%</span></div>
									</div>
								</div>

								<div class="form-group mb-2">
									<label class="small text-muted font-weight-bold">Brokerage Discount Hak Klien</label>
									<div class="btn-group btn-group-sm btn-block mb-2" role="group">
										<button type="button" class="btn btn-outline-primary active discount-mode-btn" data-mode="percentage">% Persentase</button>
										<button type="button" class="btn btn-outline-primary discount-mode-btn" data-mode="nominal"><?= $curr ?> Nominal</button>
									</div>

									<div id="wrap-discount-pct">
										<div class="input-group input-group-sm">
											<input type="number" id="discount-pct" class="form-control text-right font-monospace font-weight-bold" placeholder="0.00" value="0.00" step="any" min="0" max="100">
											<div class="input-group-append"><span class="input-group-text">%</span></div>
										</div>
									</div>

									<div id="wrap-discount-nominal" style="display:none;">
										<div class="input-group input-group-sm">
											<div class="input-group-prepend"><span class="input-group-text"><?= $curr ?></span></div>
											<input type="text" id="discount-nominal" class="form-control text-right font-monospace font-weight-bold calc-trigger input-money" data-default-zero placeholder="0,00" value="<?= format_money(0, $curr) ?>">
										</div>
									</div>
									<div class="alert alert-danger mt-1 py-1 px-2" id="warn-discount-capped" style="display:none; font-size:11px;">
										Nominal diskon melebihi Gross Premium. Submit dikunci.
									</div>
								</div>

								<input type="hidden" name="discount_mode" id="discount-mode-hidden" value="percentage">
								<input type="hidden" name="discount_nominal" id="discount-nominal-hidden" value="0">
								<input type="hidden" name="discount_percentage" id="discount-pct-hidden" value="0">

								<div class="form-group mb-3">
									<div class="row">
										<div class="col-6">
											<div class="custom-control custom-switch">
												<input type="checkbox" class="custom-control-input" name="is_discount_cuts_brokerage" id="is-discount-cuts-brokerage" value="1">
												<label class="custom-control-label font-weight-bold text-purple small" for="is-discount-cuts-brokerage">Disc. Asuransi</label>
											</div>
										</div>
										<div class="col-6">
											<div class="custom-control custom-switch">
												<input type="checkbox" class="custom-control-input" name="is_pph" id="is-pph" value="1">
												<label class="custom-control-label font-weight-bold text-purple small" for="is-pph">Include Pajak</label>
											</div>
										</div>
									</div>
								</div>

								<div class="form-group mb-2">
									<label class="small text-muted mb-1 font-weight-bold">Biaya Polis (Policy Cost)</label>
									<input type="text" name="policy_cost" id="policy-cost" class="form-control form-control-sm font-monospace text-right calc-trigger input-money font-weight-bold" data-default-zero value="<?= format_money($placing['policy_cost'], $curr) ?>" placeholder="0,00" required>
								</div>
								<div class="form-group mb-3">
									<label class="small text-muted mb-1 font-weight-bold">Meterai (Stamp Duty)</label>
									<input type="text" name="stamp_duty" id="stamp-duty" class="form-control form-control-sm font-monospace text-right calc-trigger input-money font-weight-bold" data-default-zero value="<?= format_money($placing['stamp_duty'], $curr) ?>" placeholder="0,00" required>
								</div>

								<hr class="my-3">

								<table class="table table-sm table-borderless font-monospace small text-dark mb-0">
									<tr>
										<td class="text-muted text-uppercase">Total Sum Insured:</td>
										<td class="text-right font-weight-bold" id="txt-tsi"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-muted text-uppercase">Gross Premium:</td>
										<td class="text-right font-weight-bold" id="txt-gross"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-danger text-uppercase font-weight-bold">Discount Klien:</td>
										<td class="text-right font-weight-bold text-danger" id="txt-discount">- <?= $curr ?> 0,00</td>
									</tr>
									<tr class="border-top">
										<td class="text-muted text-uppercase small font-weight-bold">Gross Brokerage:</td>
										<td class="text-right font-weight-bold text-success" id="txt-brokerage-gross"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-muted text-uppercase small font-weight-bold">Net Brokerage:</td>
										<td class="text-right font-weight-bold text-purple" id="txt-brokerage-net"><?= $curr ?> 0,00</td>
									</tr>
									<tr class="border-top table-primary font-weight-bold" style="font-size: 115%;">
										<td class="p-2 text-primary">GRAND TOTAL BILL:</td>
										<td class="p-2 text-right text-primary h4 mb-0" id="txt-grand-total"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-muted text-uppercase small font-weight-bold">PPH:</td>
										<td class="text-right font-weight-bold text-purple" id="txt-pph"><?= $curr ?> 0,00</td>
									</tr>
									<tr>
										<td class="text-muted text-uppercase small font-weight-bold">PPN:</td>
										<td class="text-right font-weight-bold text-purple" id="txt-ppn"><?= $curr ?> 0,00</td>
									</tr>
									<tr class="border-top table-warning font-weight-bold" style="font-size: 115%;">
										<td class="p-2 text-warning">HUTANG PREMI:</td>
										<td class="p-2 text-right text-warning h4 mb-0" id="txt-hutang-premi"><?= $curr ?> 0,00</td>
									</tr>
								</table>
							</div>
							<div class="card-footer bg-light p-2">
								<button type="submit" class="btn btn-primary btn-block font-weight-bold shadow" id="btn-submit-quotation">
									Kunci & Terbitkan Quotation
								</button>
							</div>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		let termIndex = 1;
		let insurerIndex = 1;
		let discountMode = 'percentage';
		let lastTotalPremiumGross = 0;
		const currencyCode = <?= json_encode($curr) ?>;
		const isFireProduct = <?= json_encode($enforceItemRange) ?>; // guard rentang rate item (fire & gempa bumi)
		const isEqGuard = <?= json_encode($isEqProduct && $enforceItemRange) ?>; // gempa bumi: rate 0 pun salah
		const OJK_TOL = 0.000001;

		const masterInsurersRaw = `<?php foreach ($insurers_list as $ins): ?><?php if (strtoupper($ins['name']) !== 'FIRST CLASS INSURANCE'): ?><option value="<?= $ins['id'] ?>"><?= htmlspecialchars($ins['name']) ?></option><?php endif; ?><?php endforeach; ?>`;

		function autoCalculateSindikasiShare() {
			let totalMemberShare = 0;
			$('#wrapper-sindikasi-rows tr').each(function() {
				let type = $(this).find('select[name$="[type]"]').val();
				let shareVal = parseFloat($(this).find('.insurer-share-pct').val()) || 0;
				if (type === 'member') {
					totalMemberShare += shareVal;
				}
			});

			let leadShareFinal = 100 - totalMemberShare;
			if (leadShareFinal < 0) leadShareFinal = 0;

			$('#wrapper-sindikasi-rows tr').first().find('.insurer-share-pct').val(leadShareFinal.toFixed(2));
			validateAndLockSystem();
		}

		$(document).on('input keyup change', '.insurer-share-pct', function() {
			let rowType = $(this).closest('tr').find('select[name$="[type]"]').val();
			if (rowType === 'member') {
				autoCalculateSindikasiShare();
			} else {
				validateAndLockSystem();
			}
		});

		function checkAndCalculateRow(element) {
			let idx = element.data('index');
			let rateInput = parseFloat(element.val()) || 0;
			let row = element.closest('.compliance-row');
			let errMsg = $('#err-' + idx);

			let minLimit = parseFloat(row.find('.limit-min').val()) || 0;
			let maxLimit = parseFloat(row.find('.limit-max').val()) || 0;

			if (isFireProduct && (rateInput > 0 || isEqGuard) && (rateInput < minLimit - OJK_TOL || rateInput > maxLimit + OJK_TOL)) {
				row.addClass('table-danger');
				errMsg.html('Batas OJK Melanggar!').show();
			} else {
				row.removeClass('table-danger');
				errMsg.html('').hide();
			}
			validateAndLockSystem();
		}

		function parseInputValue(valStr) {
			if (!valStr) return 0;
			return AppInputs.parseMoney(valStr, currencyCode); // mengikuti mata uang dokumen (IDR 1.250,50 / USD 1,250.50)
		}

		function calcExtensions(totalSumInsured) {
			const f = new Intl.NumberFormat(currencyCode === 'USD' ? 'en-US' : 'id-ID', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2
			});
			// Rate Business Interruption = jumlah rate SEMUA item + rate perluasan lain
			let acc = 0;
			$('.input-rate-ojk').each(function() {
				acc += parseFloat($(this).val()) || 0;
			});
			$('.ext-cover-row[data-bi="0"] .ext-rate').each(function() {
				acc += parseFloat($(this).val()) || 0;
			});
			acc = AppInputs.round8(acc);
			$('.ext-cover-row[data-bi="1"] .ext-rate').val(AppInputs.rateStr(acc));

			let total = 0;
			$('.ext-cover-row').each(function() {
				const rate = parseFloat($(this).find('.ext-rate').val()) || 0;
				const custom = AppInputs.getMoney($(this).find('.ext-custom'));
				// premi BI = basis x rate% x (pengali 1/100) x (pengali 2/100); perluasan lain pengali 1
				// pengali 0 tetap 0; hanya nilai kosong/tidak valid yang dianggap 100
				const f1 = parseFloat($(this).attr('data-f1'));
				const f2 = parseFloat($(this).attr('data-f2'));
				const factor = $(this).data('bi') == 1 ? ((isNaN(f1) ? 100 : f1) / 100) * ((isNaN(f2) ? 100 : f2) / 100) : 1;
				const premi = Math.round(((custom > 0 ? custom : totalSumInsured) * rate / 100 * factor) * 100) / 100;

				// tarif OJK gempa bumi pada perluasan: rate harus di dalam [min, max]
				if ($(this).attr('data-oj-min') !== undefined) {
					const ojMin = parseFloat($(this).attr('data-oj-min'));
					const ojMax = parseFloat($(this).attr('data-oj-max'));
					const bad = rate < ojMin - OJK_TOL || rate > ojMax + OJK_TOL;
					$(this).toggleClass('table-danger', bad);
					$(this).find('.ext-oj-msg').toggle(bad).text(bad ? 'Rate melanggar tarif OJK (' + ojMin + '% s/d ' + ojMax + '%).' : '');
				}
				$(this).find('.ext-premi').text(f.format(premi));
				total += premi;
			});
			$('#txt-ext-total').text(f.format(total));
			return total;
		}

		function calculateGrandTotal() {
			let totalSumInsured = 0;
			let totalPremiumGross = 0;

			$('.compliance-row').each(function() {
				let si = parseFloat($(this).find('.sum-insured-raw').val()) || 0;
				let rate = parseFloat($(this).find('.input-rate-ojk').val()) || 0;

				totalSumInsured += si;
				totalPremiumGross += Math.round(((si * rate) / 100) * 100) / 100; // dibulatkan per item, sama dengan server
			});

			// Premi perluasan ikut masuk gross (diskon, brokerage, sindikasi, cicilan memakai angka ini)
			totalPremiumGross += calcExtensions(totalSumInsured);

			let brokerageFeePct = parseFloat($('#brokerage-fee-pct').val()) || 0;
			let isCutsBrokerage = $('#is-discount-cuts-brokerage').is(':checked');
			let isPPh = $('#is-pph').is(':checked');

			let discountPctInput = parseFloat($('#discount-pct').val()) || 0;
			let discountNominalInput = parseInputValue($('#discount-nominal').val());

			let discountNominal = 0;
			let discountPctFinal = 0;

			if (discountMode === 'percentage') {
				discountNominal = (totalPremiumGross * discountPctInput) / 100;
				discountPctFinal = discountPctInput;
			} else {
				discountNominal = totalPremiumGross > 0 ? Math.min(discountNominalInput, totalPremiumGross) : 0;
				discountPctFinal = totalPremiumGross > 0 ? (discountNominal / totalPremiumGross) * 100 : 0;

				if (discountNominalInput > totalPremiumGross && totalPremiumGross > 0) {
					$('#warn-discount-capped').show();
				} else {
					$('#warn-discount-capped').hide();
				}
			}

			$('#discount-nominal-hidden').val(discountNominal.toFixed(2));
			$('#discount-pct-hidden').val(AppInputs.rateStr(discountPctFinal));
			$('#discount-mode-hidden').val(discountMode);

			let brokerageGrossAmount = (totalPremiumGross * brokerageFeePct) / 100;
			let netPremiumBase = totalPremiumGross - discountNominal;

			// 📌 FIX PARSING BIAYA POLIS & METERAI: Murni dibaca sebagai angka ribuan penuh
			let policyCost = parseInputValue($('#policy-cost').val());
			let stampDuty = parseInputValue($('#stamp-duty').val());

			let grandTotal = netPremiumBase + policyCost + stampDuty;
			let brokerageNetAmount = brokerageGrossAmount;

			if (isCutsBrokerage) {
				brokerageNetAmount = brokerageGrossAmount - discountNominal;
			}

			let pph = brokerageNetAmount * 0.02;
			let ppn = brokerageNetAmount * 0.022;

			let hutangPremi = (totalPremiumGross - brokerageNetAmount) + pph + policyCost + stampDuty;
			if (isPPh) {
				let dpp = (brokerageNetAmount * 100) / 102.2;
				pph = dpp * 0.02;
				hutangPremi = (grandTotal - dpp) + pph;
			}

			if (isCutsBrokerage) {
				hutangPremi = (grandTotal - brokerageNetAmount) + pph;
			}

			const fmt = new Intl.NumberFormat(currencyCode === 'USD' ? 'en-US' : 'id-ID', {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2
			});

			$('#txt-tsi').text(currencyCode + ' ' + fmt.format(totalSumInsured));
			$('#txt-gross').text(currencyCode + ' ' + fmt.format(totalPremiumGross));
			$('#txt-discount').text('- ' + currencyCode + ' ' + fmt.format(discountNominal));
			$('#txt-grand-total').text(currencyCode + ' ' + fmt.format(grandTotal));
			$('#txt-hutang-premi').text(currencyCode + ' ' + fmt.format(hutangPremi));
			$('#txt-pph').text(currencyCode + ' ' + fmt.format(pph));
			$('#txt-ppn').text(currencyCode + ' ' + fmt.format(ppn));
			$('#txt-brokerage-gross').text(currencyCode + ' ' + fmt.format(brokerageGrossAmount));
			$('#txt-brokerage-net').text(currencyCode + ' ' + fmt.format(brokerageNetAmount));

			$('#wrapper-terms tr').each(function(index) {
				let pct = parseFloat($(this).find('.term-pct').val()) || 0;
				let termAmount = (netPremiumBase * pct) / 100;
				if (index === 0) {
					termAmount += (policyCost + stampDuty);
				}
				$(this).find('.term-nominal-display').text(currencyCode + ' ' + fmt.format(termAmount));
			});

			lastTotalPremiumGross = totalPremiumGross;
			$('#txt-total-nominal-terms').text(currencyCode + ' ' + fmt.format(grandTotal));
		}

		// Format nominal (ribuan + 2 desimal) ditangani global oleh app-inputs.js; di sini hanya hitung ulang
		$('.calc-trigger').on('input change', function() {
			calculateGrandTotal();
			validateAndLockSystem();
		});

		function validateAndLockSystem() {
			let ojkViolations = $('.table-danger').length;
			let isInstallment = ($('#payment-method').val() === 'installment');
			let btnSubmit = $('#btn-submit-quotation');
			let isFormValid = true;

			if (isInstallment) {
				let totalPct = 0;
				$('.term-pct').each(function() {
					totalPct += parseFloat($(this).val()) || 0;
				});
				$('#txt-total-pct').text(totalPct + '%');

				if (Math.abs(totalPct - 100) > 0.01) {
					isFormValid = false;
					$('#row-validation-status').addClass('table-danger');
					$('#alert-pct-invalid').show();
				} else {
					$('#row-validation-status').removeClass('table-danger');
					$('#alert-pct-invalid').hide();
				}
			}

			if (discountMode === 'nominal') {
				let discountNominalInput = parseFloat(($('#discount-nominal').val() || '0').replace(/[^0-9.]/g, '')) || 0;
				if (discountNominalInput > lastTotalPremiumGross) {
					isFormValid = false;
					$('#warn-discount-capped').show();
					$('#discount-nominal').addClass('is-invalid');
				} else {
					$('#warn-discount-capped').hide();
					$('#discount-nominal').removeClass('is-invalid');
				}
			} else {
				$('#warn-discount-capped').hide();
				$('#discount-nominal').removeClass('is-invalid');
			}

			let insurerNameHulu = `<?= isset($placing['insurer_name']) ? strtoupper($placing['insurer_name']) : '' ?>`;
			if (insurerNameHulu.includes('FIRST CLASS')) {
				let totalShare = 0;
				$('.insurer-share-pct').each(function() {
					totalShare += parseFloat($(this).val()) || 0;
				});
				$('#txt-total-share-sindikasi').text('Total Akumulasi Share: ' + totalShare.toFixed(2) + '%');

				if (Math.abs(totalShare - 100) > 0.01) {
					isFormValid = false;
					$('#txt-total-share-sindikasi').addClass('text-danger').removeClass('text-success');
				} else {
					$('#txt-total-share-sindikasi').addClass('text-success').removeClass('text-danger');
				}
			}

			if (ojkViolations > 0 || !isFormValid) {
				btnSubmit.prop('disabled', true).addClass('btn-danger').removeClass('btn-primary');
			} else {
				btnSubmit.prop('disabled', false).addClass('btn-primary').removeClass('btn-danger');
			}
		}

		$('.discount-mode-btn').click(function() {
			discountMode = $(this).data('mode');
			$('.discount-mode-btn').removeClass('active');
			$(this).addClass('active');

			if (discountMode === 'percentage') {
				$('#wrap-discount-pct').show();
				$('#wrap-discount-nominal').hide();
			} else {
				$('#wrap-discount-pct').hide();
				$('#wrap-discount-nominal').show();
			}
			calculateGrandTotal();
			validateAndLockSystem();
		});

		$(document).on('input keyup change', '.input-rate-ojk, .ext-rate, .ext-custom, .term-pct, #discount-pct, #discount-nominal, #brokerage-fee-pct, #is-discount-cuts-brokerage, #is-pph, .calc-trigger', function() {
			if ($(this).hasClass('input-rate-ojk')) {
				checkAndCalculateRow($(this));
			}
			calculateGrandTotal();
			validateAndLockSystem();
		});

		$('#payment-method').change(function() {
			if ($(this).val() === 'installment') {
				$('#panel-installment').slideDown(250);
			} else {
				$('#panel-installment').slideUp(200);
			}
			calculateGrandTotal();
			validateAndLockSystem();
		});

		/**
		 * 📌 PENYESUAIAN PERSENTASE TERMIN OTOMATIS
		 * Menjaga total akumulasi persentase seluruh baris selalu tepat 100%
		 */
		function autoAdjustTermPercentages(lastEditedIndex = null) {
			let $termInputs = $('#wrapper-terms .term-pct');
			let count = $termInputs.length;

			if (count <= 1) {
				// Jika hanya ada 1 termin, paksa selalu 100%
				$termInputs.first().val(100);
				return;
			}

			// 1. Jika penambahan termin baru terjadi (saat add row)
			if (lastEditedIndex === 'add_row') {
				let defaultNewRowPct = 0; // Default nilai untuk termin baru
				let $firstRow = $termInputs.first();
				let currentFirstVal = parseFloat($firstRow.val()) || 100;

				// Kurangi nilai dari termin pertama
				let newFirstVal = currentFirstVal - defaultNewRowPct;
				if (newFirstVal < 1) {
					// Jika termin pertama tidak cukup dikurangi 20%, hitung ulang pembagian rata
					let evenShare = Math.floor(100 / count);
					$termInputs.each(function(idx) {
						if (idx === count - 1) {
							// Sisa pembulatan ditaruh di termin terakhir
							let remainder = 100 - (evenShare * (count - 1));
							$(this).val(remainder);
						} else {
							$(this).val(evenShare);
						}
					});
				} else {
					$firstRow.val(newFirstVal);
					$termInputs.last().val(defaultNewRowPct);
				}
			} else {
				// 2. Jika user mengubah angka secara manual pada salah satu baris
				let totalOtherPct = 0;
				let $targetRowToAdjust = null;

				$termInputs.each(function(idx) {
					let val = parseFloat($(this).val()) || 0;
					if (idx !== lastEditedIndex) {
						totalOtherPct += val;
					}
				});

				// Pilih baris yang akan disesuaikan (baris pertama jika yang diedit bukan baris pertama)
				let adjustIndex = (lastEditedIndex === 0) ? count - 1 : 0;
				let currentEditedVal = parseFloat($termInputs.eq(lastEditedIndex).val()) || 0;

				// Hitung sisa untuk dialokasikan ke baris penyeimbang
				let sumExceptTarget = 0;
				$termInputs.each(function(idx) {
					if (idx !== adjustIndex) {
						sumExceptTarget += (parseFloat($(this).val()) || 0);
					}
				});

				let remainderForTarget = 100 - sumExceptTarget;
				if (remainderForTarget < 0) remainderForTarget = 0;

				$termInputs.eq(adjustIndex).val(remainderForTarget);
			}
		}

		// EVENT 1: KLIK TOMBOL TAMBAH TERMIN
		$('#btn-add-term').click(function() {
			let defaultDueDate = '<?= date("Y-m-d", strtotime("+30 days")) ?>';

			let htmlRow = `
				<tr>
					<td class="text-center wrapper-index font-weight-bold text-primary align-middle"></td>
					<td><input type="number" name="installments[${termIndex}][percentage]" class="form-control form-control-sm text-center term-pct font-weight-bold" placeholder="20" step="any" min="0.0001" max="100" value="20" required></td>
					<td class="text-right align-middle font-monospace font-weight-bold text-dark term-nominal-display">${currencyCode} 0,00</td>
					<td><input type="date" name="installments[${termIndex}][due_date]" class="form-control form-control-sm font-monospace" required value="${defaultDueDate}"></td>
					<td class="text-center align-middle"><button type="button" class="btn btn-sm btn-danger btn-remove-term">X</button></td>
				</tr>`;

			$('#wrapper-terms').append(htmlRow);
			termIndex++;
			reindexTerms();

			// 📌 JALANKAN AUTO ADJUST
			autoAdjustTermPercentages('add_row');

			calculateGrandTotal();
			validateAndLockSystem();
		});

		// EVENT 2: USER EDIT MANUALLY NILAI PERSENTASE TERMIN
		$(document).on('input keyup change', '.term-pct', function() {
			let editedIdx = $('#wrapper-terms .term-pct').index($(this));
			autoAdjustTermPercentages(editedIdx);

			calculateGrandTotal();
			validateAndLockSystem();
		});

		// EVENT 3: HAPUS BARIS TERMIN
		$(document).on('click', '.btn-remove-term', function() {
			$(this).closest('tr').remove();
			reindexTerms();

			// Jika tersisa 1 termin, otomatis kembalikan ke 100%
			if ($('#wrapper-terms .term-pct').length === 1) {
				$('#wrapper-terms .term-pct').first().val(100);
			} else {
				autoAdjustTermPercentages(0);
			}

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

		let insurerNameHulu = `<?= isset($placing['insurer_name']) ? strtoupper($placing['insurer_name']) : '' ?>`;
		if (insurerNameHulu.includes('FIRST CLASS')) {
			$('#panel-first-class-sindikasi').show();
			toggleSindikasiRequired(true);
		} else {
			toggleSindikasiRequired(false);
		}

		function toggleSindikasiRequired(isRequired) {
			$('#wrapper-sindikasi-rows select.select-insurer-item').prop('required', isRequired);
			$('#wrapper-sindikasi-rows input.insurer-share-pct').prop('required', isRequired);
		}

		$('#btn-add-insurer-row').click(function() {
			let htmlRow = `
				<tr>
					<td>
						<select name="sindikasi[${insurerIndex}][insurer_id]" class="form-control form-control-sm select-insurer-item" required>
							<option value="" disabled selected>-- Pilih Perusahaan Asuransi --</option>
							${masterInsurersRaw}
						</select>
					</td>
					<td>
						<select name="sindikasi[${insurerIndex}][type]" class="form-control form-control-sm text-muted bg-light" readonly>
							<option value="member" selected>MEMBER</option>
						</select>
					</td>
					<td>
						<div class="input-group input-group-sm">
							<input type="number" name="sindikasi[${insurerIndex}][share_percentage]" class="form-control text-center insurer-share-pct font-weight-bold" value="0.00" step="any" min="0.01" max="100" required>
							<div class="input-group-append"><span class="input-group-text">%</span></div>
						</div>
					</td>
					<td class="text-center align-middle"><button type="button" class="btn btn-sm btn-danger btn-remove-insurer">X</button></td>
				</tr>`;
			$('#wrapper-sindikasi-rows').append(htmlRow);
			insurerIndex++;
			autoCalculateSindikasiShare();
		});

		$(document).on('click', '.btn-remove-insurer', function() {
			$(this).closest('tr').remove();
			autoCalculateSindikasiShare();
		});

		calculateGrandTotal();
		validateAndLockSystem();
	});
</script>