<!-- asuransi/quotation/view.php -->
<?php
$curr     = htmlspecialchars($quote['currency'] ?? 'IDR');
$userRole = $this->authUser['role_name'] ?? '';
?>
<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Pratinjau Komersial</h2>
				<p class="page-title">Quotation: <?= htmlspecialchars($quote['quotation_no']) ?></p>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<?php if (in_array($quote['status'], ['quoted', 'confirmed'])): ?>
					<button type="button" class="btn btn-outline-danger font-weight-bold" data-toggle="modal" data-target="#modal-cancel-quote">
						<?= tabler_icon('square-x') ?> Batalkan Penawaran
					</button>
				<?php endif; ?>
				<?php if ($quote['status'] === 'quoted'): ?>
					<button type="button" class="btn btn-outline-success me-2 font-weight-bold" data-toggle="modal" data-target="#modal-confirm-deal">
						<?= tabler_icon('check') ?> Konfirmasi Deal Klien
					</button>
				<?php endif; ?>
				<a href="<?= base_url('asuransi/quotation/print_word/' . $quote['id']) ?>" class="btn btn-outline-secondary me-2">
					<?= tabler_icon('file-word') ?> Export Word
				</a>
				<a href="<?= base_url('asuransi/quotation/print_pdf/' . $quote['id']) ?>" class="btn btn-outline-primary" target="_blank">
					<?= tabler_icon('printer') ?> Cetak Dokumen PDF
				</a>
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

		<div class="row row-cards">
			<div class="col-lg-8">
				<div class="card mb-3 shadow-sm">
					<div class="card-header bg-light py-2 justify-content-between d-flex align-items-center">
						<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Detail Informasi Nota Penawaran</h3>
						<span class="badge bg-blue text-white font-weight-bold">Currency: <?= $curr ?></span>
					</div>
					<div class="card-body">
						<div class="row">
							<div class="col-md-6 border-right">
								<div class="mb-3">
									<label class="form-label text-muted small mb-0">Nama Perusahaan Penanggung Utama</label>
									<div class="font-weight-bold h4 text-dark mb-0 text-uppercase">
										<i class="ti ti-shield-check text-success mr-1"></i> <?= htmlspecialchars($quote['insurer_name']) ?>
									</div>
								</div>
								<div class="mb-3">
									<label class="form-label text-muted small mb-0">Nama Klien / Tertanggung</label>
									<div class="font-weight-bold text-dark"><?= htmlspecialchars($quote['client_name']) ?></div>
								</div>
								<?php if (!empty($quote['insured_name_qq'])): ?>
									<div class="mb-3">
										<label class="form-label text-muted small mb-0">Atas Nama Kepentingan (QQ)</label>
										<div class="font-weight-bold text-muted font-italic">QQ. <?= htmlspecialchars($quote['insured_name_qq']) ?></div>
										<?php if (!empty($quote['insured_address_qq'])): ?>
											<div class="small text-muted font-monospace">Alamat QQ: <?= nl2br(htmlspecialchars($quote['insured_address_qq'])) ?></div>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
							<div class="col-md-6">
								<div class="mb-3">
									<label class="form-label text-muted small mb-0">Jenis Penutupan (Type of Cover)</label>
									<div class="font-weight-bold text-dark"><?= htmlspecialchars($quote['type_of_cover']) ?></div>
									<?php if (!empty($flexas)): ?>
										<div class="small font-weight-bold text-warning"><?= htmlspecialchars($flexas) ?></div>
									<?php endif; ?>
									<?php if (!empty($quote['extended_type_of_cover'])): ?>
										<div class="small text-info font-weight-bold">Perluasan: <?= htmlspecialchars($quote['extended_type_of_cover']) ?></div>
									<?php endif; ?>
								</div>
								<div class="mb-3">
									<label class="form-label text-muted small mb-0">Periode Pertanggungan</label>
									<div class="font-weight-bold text-dark font-monospace">
										<?= date('d M Y', strtotime($quote['period_start'])) ?> s/d <?= date('d M Y', strtotime($quote['period_end'])) ?>
									</div>
								</div>
								<div class="mb-1">
									<label class="form-label text-muted small mb-0">Metode Pembayaran Premi</label>
									<div>
										<?php if ($quote['payment_method'] === 'installment'): ?>
											<span class="badge badge-pill badge-warning font-weight-bold px-2 py-1 text-dark" style="font-size: 11px;">INSTALLMENT (BERTAHAP)<?= !empty($installments) ? ' &middot; ' . count($installments) . 'x' : '' ?></span>
										<?php else: ?>
											<span class="badge badge-pill badge-success font-weight-bold px-2 py-1 text-white" style="font-size: 11px;">LUNAS TEMPO (FULL PAYMENT)</span>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>

				<?php if (!empty($sindikasi_insurers)): ?>
					<div class="card shadow mb-4 border-primary">
						<div class="card-header bg-light d-flex justify-content-between align-items-center py-2 border-primary">
							<strong class="card-title text-primary m-0" style="font-size: 13px;">
								Struktur Konsorsium / Sindikasi Asuransi Penanggung
							</strong>
							<span class="badge badge-pill badge-primary font-weight-bold font-monospace px-2">CO-INSURANCE MATRIX</span>
						</div>
						<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table table-bordered table-striped table-hover m-0 align-middle" style="font-size: 12px;">
									<thead class="thead-light">
										<tr>
											<th>Nama Perusahaan Asuransi Rekanan</th>
											<th width="140" class="text-center">Kedudukan Tipe</th>
											<th width="140" class="text-right">Porsi Risiko Share (%)</th>
											<th width="180" class="text-right">Alokasi Nominal Premi</th>
										</tr>
									</thead>
									<tbody>
										<?php
										$totalSharePct = 0;
										$totalShareAmt = 0;
										foreach ($sindikasi_insurers as $ins):
											$totalSharePct += (float)$ins['share_percentage'];
											$totalShareAmt += (float)$ins['premium_share_amount'];
										?>
											<tr>
												<td class="font-weight-bold text-dark">
													<?= htmlspecialchars($ins['insurer_name']) ?>
												</td>
												<td class="text-center align-middle">
													<?php if (strtolower($ins['type']) === 'lead'): ?>
														<span class="badge badge-pill badge-success font-weight-bold text-white px-2">LEAD</span>
													<?php else: ?>
														<span class="badge badge-pill badge-pink px-2">MEMBER</span>
													<?php endif; ?>
												</td>
												<td class="text-right font-monospace font-weight-bold text-primary align-middle">
													<?= number_format($ins['share_percentage'], 2, ',', '.') ?> %
												</td>
												<td class="text-right font-monospace font-weight-bold text-dark align-middle">
													<?= $curr ?> <?= number_format($ins['premium_share_amount'], 2, ',', '.') ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
									<tfoot>
										<tr class="bg-light font-weight-bold text-dark" style="font-size: 12px;">
											<td colspan="2" class="text-right">TOTAL AKUMULASI KONSORSIUM:</td>
											<td class="text-right font-monospace text-primary"><?= number_format($totalSharePct, 2, ',', '.') ?>%</td>
											<td class="text-right font-monospace text-primary"><?= $curr ?> <?= number_format($totalShareAmt, 2, ',', '.') ?></td>
										</tr>
									</tfoot>
								</table>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<div class="card mb-3 shadow-sm">
					<div class="card-header bg-light py-2">
						<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Rincian Nilai Pertanggungan & Item Risiko</h3>
					</div>
					<div class="table-responsive">
						<table class="table card-table table-bordered table-vcenter text-nowrap" style="font-size: 12px;">
							<thead class="bg-light">
								<tr>
									<th>Kode Okupasi</th>
									<th>Lokasi Risiko / Kepentingan Pertanggungan</th>
									<th class="text-right">Sum Insured (<?= $curr ?>)</th>
									<th class="text-center">Rate (%)</th>
									<th class="text-right">Premium Gross (<?= $curr ?>)</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($items as $item): ?>
									<tr>
										<td class="font-weight-bold align-middle text-purple">[<?= $item['occupancy_code'] ?  htmlspecialchars($item['occupancy_code']) : '-' ?>]</td>
										<td>
											<div class="font-weight-bold text-dark"><?= htmlspecialchars($item['interest_insured']) ?></div>
											<div class="small text-muted text-truncate" style="max-width: 320px;"><?= htmlspecialchars($item['risk_location']) ?></div>
										</td>
										<td class="text-right font-monospace font-weight-bold align-middle">
											<?= number_format($item['sum_insured'], 2, ',', '.') ?>
										</td>
										<td class="text-center font-monospace font-weight-bold align-middle text-primary">
											<?= format_rate_display($item['rate_percentage']) ?>%
										</td>
										<td class="text-right font-monospace font-weight-bold align-middle text-dark">
											<?= number_format($item['premium_amount'], 2, ',', '.') ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>

				<?php if (!empty($extensions)): ?>
					<div class="card mb-3 shadow-sm">
						<div class="card-header bg-light py-2">
							<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Perluasan Jaminan (Extended Coverage)</h3>
						</div>
						<div class="table-responsive">
							<table class="table card-table table-bordered table-vcenter text-nowrap" style="font-size: 12px;">
								<thead class="bg-light">
									<tr>
										<th>Nama Perluasan</th>
										<th class="text-right">Basis Nilai (<?= $curr ?>)</th>
										<th class="text-center">Rate (%)</th>
										<th class="text-right">Premi Perluasan (<?= $curr ?>)</th>
									</tr>
								</thead>
								<tbody>
									<?php $totalExtPremView = 0; ?>
									<?php foreach ($extensions as $e): ?>
										<?php $totalExtPremView += (float) $e['premium_amount']; ?>
										<tr>
											<td>
												<div class="font-weight-bold text-dark"><?= htmlspecialchars($e['name']) ?></div>
												<?php if (!empty($e['indemnity_label'])): ?>
													<div class="small text-muted">Indemnity: <?= htmlspecialchars($e['indemnity_label']) ?> (<?= (float) $e['indemnity_factor_1'] ?>% x <?= (float) $e['indemnity_factor_2'] ?>%)</div>
												<?php endif; ?>
											</td>
											<td class="text-right font-monospace font-weight-bold align-middle">
												<?= number_format($e['base_value'], 2, ',', '.') ?>
												<?php if (!empty($e['custom_value'])): ?>
													<span class="badge bg-blue-lt text-blue ms-1">custom</span>
												<?php endif; ?>
											</td>
											<td class="text-center font-monospace font-weight-bold align-middle text-primary">
												<?= format_rate_display($e['rate_percentage']) ?>%
											</td>
											<td class="text-right font-monospace font-weight-bold align-middle text-dark">
												<?= number_format($e['premium_amount'], 2, ',', '.') ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
								<tfoot>
									<tr class="bg-light font-weight-bold">
										<td colspan="3" class="text-right">TOTAL PREMI PERLUASAN</td>
										<td class="text-right font-monospace text-primary"><?= number_format($totalExtPremView, 2, ',', '.') ?></td>
									</tr>
								</tfoot>
							</table>
						</div>
					</div>
				<?php endif; ?>

				<?php if (!empty($eq_terms['applicable'])): ?>
					<div class="card mb-3 shadow-sm">
						<div class="card-header bg-light py-2">
							<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Ketentuan Gempa Bumi (OJK)</h3>
						</div>
						<div class="card-body py-2">
							<table class="table table-sm table-borderless small mb-1">
								<?php if (!empty($eq_terms['deductible'])): ?>
									<tr>
										<td width="220" class="text-muted px-0">Deductible</td>
										<td class="px-0">
											<strong><?= htmlspecialchars($eq_terms['deductible']['text']) ?></strong>
											<div class="text-muted">Kategori <?= htmlspecialchars($eq_terms['deductible']['category']) ?> (<?= htmlspecialchars($eq_terms['deductible']['category_label']) ?>)</div>
										</td>
									</tr>
								<?php endif; ?>
								<?php if (!empty($eq_terms['bi'])): ?>
									<tr>
										<td class="text-muted px-0">Minimum Hari Business Interruption</td>
										<td class="px-0">
											<strong><?= htmlspecialchars($eq_terms['bi']['text']) ?></strong>
											<div class="text-muted">Okupasi <?= htmlspecialchars($eq_terms['bi']['class_label']) ?></div>
										</td>
									</tr>
								<?php endif; ?>
								<?php if (!empty($eq_terms['tsi_usd_million'])): ?>
									<tr>
										<td class="text-muted px-0">Pita Nilai Pertanggungan</td>
										<td class="px-0">
											<?= htmlspecialchars($eq_terms['band_label']) ?>
											(setara USD <?= number_format($eq_terms['tsi_usd_million'], 2, ',', '.') ?> juta<?= $eq_terms['currency'] !== 'USD' ? ', kurs acuan ' . number_format($eq_terms['usd_rate'], 2, ',', '.') . ' per USD' : '' ?>)
										</td>
									</tr>
								<?php endif; ?>
							</table>
							<?php foreach (($eq_terms['notes'] ?? []) as $note): ?>
								<div class="small text-warning"><?= htmlspecialchars($note) ?></div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ($quote['payment_method'] === 'installment' && !empty($installments)): ?>
					<div class="card mb-3 shadow-sm">
						<div class="card-header bg-light py-2">
							<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Installment Breakdown (<?= count($installments) ?> kali)</h3>
						</div>
						<div class="table-responsive">
							<table class="table card-table table-bordered table-vcenter" style="font-size: 12px;">
								<thead class="bg-light text-muted">
									<tr>
										<th width="70" class="text-center">Termin</th>
										<th width="120" class="text-center">Alokasi Bobot (%)</th>
										<th class="text-right">Nominal Tagihan Termin (<?= $curr ?>)</th>
										<th width="180" class="text-center">Tanggal Jatuh Tempo</th>
										<th width="120" class="text-center">Status Tagih</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($installments as $inst): ?>
										<tr>
											<td class="text-center font-weight-bold text-primary align-middle">Ke-<?= $inst['term_number'] ?></td>
											<td class="text-center font-weight-bold align-middle"><?= number_format($inst['percentage'], 2, ',', '.') ?> %</td>
											<td class="text-right font-monospace font-weight-bold text-dark align-middle">
												<?= number_format($inst['amount'], 2, ',', '.') ?>
											</td>
											<td class="text-center font-monospace align-middle text-muted"><?= date('d M Y', strtotime($inst['due_date'])) ?></td>
											<td class="text-center align-middle">
												<?php if ($inst['is_invoiced'] == 1): ?>
													<span class="badge badge-pill badge-primary px-2 font-weight-bold">INVOICED</span>
												<?php else: ?>
													<span class="badge badge-pill badge-secondary text-white px-2">WAITING</span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="col-lg-4">
				<div class="card mb-3 shadow-sm border-dark">
					<div class="card-header bg-dark text-white py-2">
						<h3 class="card-title font-weight-bold text-white m-0" style="font-size: 14px;">Kalkulasi Finansial Akhir (<?= $curr ?>)</h3>
					</div>
					<div class="card-body p-0">
						<!-- Pada tabel Kalkulasi Finansial Akhir di view.php -->
						<table class="table table-transparent table-sm font-monospace small mb-0 text-dark">
							<tbody>
								<tr>
									<td class="text-muted p-2 pl-3">TOTAL SUM INSURED</td>
									<td class="text-right font-weight-bold p-2 pr-3"><?= $curr ?> <?= number_format($quote['total_sum_insured'], 2, ',', '.') ?></td>
								</tr>
								<tr>
									<td class="text-muted p-2 pl-3">TOTAL PREMIUM GROSS</td>
									<td class="text-right font-weight-bold p-2 pr-3"><?= $curr ?> <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></td>
								</tr>
								<tr>
									<td class="text-muted p-2 pl-3">BROKERAGE FEE <strong><?= number_format($quote['brokerage_fee_percentage'], 2) ?>%</strong></td>
									<td class="text-right font-weight-bold p-2 pr-3"><?= $curr ?> <?= number_format($quote['brokerage_fee_amount'], 2, ',', '.') ?></td>
								</tr>
								<?php if ($quote['discount_nominal'] > 0): ?>
									<tr>
										<td class="text-danger font-weight-bold p-2 pl-3">DISCOUNT KLIEN (<?= number_format($quote['discount_percentage'], 2) ?>%)</td>
										<td class="text-right font-weight-bold text-danger p-2 pr-3">- <?= $curr ?> <?= number_format($quote['discount_nominal'], 2, ',', '.') ?></td>
									</tr>
								<?php endif; ?>
								<tr>
									<td class="text-muted p-2 pl-3">BIAYA POLIS (POLICY COST)</td>
									<td class="text-right p-2 pr-3"><?= $curr ?> <?= number_format($quote['policy_cost'], 2, ',', '.') ?></td>
								</tr>
								<tr>
									<td class="text-muted p-2 pl-3">METERAI (STAMP DUTY)</td>
									<td class="text-right p-2 pr-3"><?= $curr ?> <?= number_format($quote['stamp_duty'], 2, ',', '.') ?></td>
								</tr>

								<!-- 📌 BARU: TAMPILKAN EXTRA PREMI JIKA ADA -->
								<?php if (!empty($quote['others_cost']) && $quote['others_cost'] > 0): ?>
									<tr class="table-warning">
										<td class="text-dark font-weight-bold p-2 pl-3">EXTRA PREMI / BIAYA TAMBAHAN</td>
										<td class="text-right font-weight-bold text-dark p-2 pr-3"><?= $curr ?> <?= number_format($quote['others_cost'], 2, ',', '.') ?></td>
									</tr>
								<?php endif; ?>

								<tr class="bg-light font-weight-bold h3 border-top" style="font-size: 14px;">
									<td class="p-2 pl-3 text-purple text-uppercase">GRAND TOTAL BILL</td>
									<td class="text-right text-purple font-weight-bold p-2 pr-3"><?= $curr ?> <?= number_format($quote['total_amount'], 2, ',', '.') ?></td>
								</tr>

								<?php
								// PENDAPATAN BERSIH = BF + AF - Disc - Fee Base - RF - Cashback
								// AF, fee base, RF & cashback diinput per asuransi saat Deal (tabel quotation_insurers)
								$niBf = (float) ($quote['brokerage_fee_amount'] ?? 0);
								$niDisc = (float) ($quote['discount_nominal'] ?? 0);
								$niAf = $niFeeBase = $niRf = $niCashback = 0.0;
								foreach (($sindikasi_insurers ?? []) as $si) {
									$niAf       += (float) ($si['additional_fee'] ?? 0);
									$niFeeBase  += (float) ($si['fee_base'] ?? 0);
									$niRf       += (float) ($si['referral_fee'] ?? 0);
									$niCashback += (float) ($si['cashback'] ?? 0);
								}
								$niNet = round($niBf + $niAf - $niDisc - $niFeeBase - $niRf - $niCashback, 2);
								$niRows = [
									['BROKERAGE FEE (BF)', $niBf, '+'],
									['ADDITIONAL FEE (AF)', $niAf, '+'],
									['DISCOUNT KLIEN', $niDisc, '-'],
									['FEE BASE', $niFeeBase, '-'],
									['REFERRAL FEE (RF)', $niRf, '-'],
									['CASHBACK', $niCashback, '-'],
								];
								?>
								<tr>
									<td colspan="2" class="p-2 pl-3 pt-3 font-weight-bold text-dark border-top" style="font-size: 12px;">RINCIAN PENDAPATAN BERSIH</td>
								</tr>
								<?php foreach ($niRows as [$niLabel, $niVal, $niSign]): ?>
									<tr>
										<td class="text-muted p-1 pl-3"><?= $niLabel ?></td>
										<td class="text-right p-1 pr-3 <?= ($niSign === '-' && $niVal > 0) ? 'text-danger' : '' ?>"><?= $niSign === '-' ? '- ' : '' ?><?= $curr ?> <?= number_format($niVal, 2, ',', '.') ?></td>
									</tr>
								<?php endforeach; ?>
								<tr class="font-weight-bold border-top" style="font-size: 14px;">
									<td class="p-2 pl-3 text-uppercase <?= $niNet < 0 ? 'text-danger' : 'text-success' ?>">PENDAPATAN BERSIH</td>
									<td class="text-right font-weight-bold p-2 pr-3 <?= $niNet < 0 ? 'text-danger' : 'text-success' ?>"><?= $curr ?> <?= number_format($niNet, 2, ',', '.') ?></td>
								</tr>
								<?php if (($quote['status'] ?? '') !== 'confirmed'): ?>
									<tr>
										<td colspan="2" class="px-3 pb-2 text-muted" style="font-size: 10px;">AF, Fee Base, RF &amp; Cashback diisi saat Deal Klien.</td>
									</tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="card shadow-sm mb-3">
					<div class="card-body py-3">
						<div class="mb-2">
							<span class="text-muted small d-block">Status Alur Berkas:</span>
							<div>
								<?php
								$statusMap = [
									'draft'     => ['badge' => 'secondary', 'text' => 'DRAF AWAL'],
									'quoted'    => ['badge' => 'primary', 'text' => 'OFFERED (PENAWARAN)'],
									'confirmed' => ['badge' => 'success', 'text' => 'DEAL (DISETUJUI KLIEN)'],
									'revised'   => ['badge' => 'info', 'text' => 'REVISED (REVISI)'],
									'cancelled' => ['badge' => 'danger', 'text' => 'VOID / DIBATALKAN']
								];
								$st = $statusMap[$quote['status']] ?? ['badge' => 'secondary', 'text' => strtoupper($quote['status'])];
								?>
								<span class="badge badge-pill badge-<?= $st['badge'] ?> font-weight-bold px-2 py-1" style="font-size: 11px;"><?= $st['text'] ?></span>
							</div>
						</div>
						<div class="border-top pt-2 mt-2">
							<span class="text-muted small d-block">Diterbitkan Oleh:</span>
							<span class="font-weight-bold text-dark"><i class="ti ti-user mr-1"></i> <?= htmlspecialchars($quote['creator_username'] ?? 'System') ?></span>
							<span class="text-muted small d-block font-monospace"><?= date('d M Y H:i', strtotime($quote['created_at'])) ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="modal-cancel-quote" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content shadow-lg border-danger">
			<div class="modal-header bg-danger text-white py-2">
				<h5 class="modal-title font-weight-bold text-white"><?= tabler_icon('alert-triangle') ?> Pembatalan / Void Berkas Transaksi</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
			<!-- 📌 ACTION URL DISESUAIKAN DENGAN ROUTE CONTROLLER cancel_process -->
			<form action="<?= base_url('asuransi/quotation/cancel_process/' . $quote['id']) ?>" method="POST">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label font-weight-bold text-dark small mb-1">Pilih Tipe Intensi Pembatalan Berkas</label>
						<select class="form-control font-weight-bold text-danger" name="cancel_reason_type" id="cancel-reason-type" required>
							<option value="revision_same">REVISI PAKAI PLACING LAMA</option>
							<option value="clone_new">DUPLIKASI JADI PLACING BARU</option>
							<option value="void">BATAL MUTLAK / VOID TRANSACTION</option>
						</select>
					</div>
					<div class="alert alert-secondary py-2 border font-monospace mb-3" id="hint-cancel-msg" style="font-size: 11px; line-height: 1.3;">
						<span class="text-blue font-weight-bold">*Option A:</span> Status Placing lama dikembalikan ke <strong>APPROVED</strong>. BISA langsung di-convert ulang.
					</div>
					<div class="alert alert-secondary py-2 border font-monospace mb-3" id="hint-cancel-msg" style="font-size: 11px; line-height: 1.3;">
						<span class="text-blue font-weight-bold">*Opsi Revisi:</span> Status berkas Placing hulu akan dikembalikan ke <strong>APPROVED</strong>. Tombol konversi menyala kembali, tim Marketing tinggal klik untuk revisi cetak skema ulang sat-set tanpa ketik ulang data fisik aset.
					</div>
					<div class="mb-1">
						<label class="form-label font-weight-bold text-dark small mb-1">Berikan Catatan Alasan Pembatalan / Kronologi</label>
						<textarea class="form-control font-monospace" style="font-size:12px;" rows="4" name="cancel_notes" placeholder="E.G., NASABAH MINTA PERUBAHAN TERM CICILAN / TENDER DIBATALKAN OLEH OWNER..." required></textarea>
					</div>
				</div>
				<div class="modal-footer bg-light py-2">
					<button type="button" class="btn btn-link link-secondary me-auto" data-dismiss="modal">Tutup</button>
					<button type="submit" class="btn btn-danger font-weight-bold shadow-sm" onclick="return confirm('Apakah Anda yakin ingin memproses pembatalan dokumen ini? Tindakan ini akan dicatat ke dalam Audit Trail Log.')">
						Eksekusi Pembatalan Berkas
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- MODAL CONFIRM DEAL KLIEN (ISSUE POLIS) -->
<div class="modal fade" id="modal-confirm-deal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
	<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
		<div class="modal-content shadow-lg border-success">
			<div class="modal-header bg-success text-white py-2">
				<h5 class="modal-title font-weight-bold text-white"><?= tabler_icon('file-check') ?> Konfirmasi Deal Klien & Issue Polis Resmi</h5>
				<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>

			<!-- 📌 PENTING: Tambahkan enctype multipart/form-data untuk upload file -->
			<form action="<?= base_url('asuransi/quotation/confirm/' . $quote['id']) ?>" method="POST" enctype="multipart/form-data" id="form-confirm-deal">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<input type="hidden" id="gross-premium-base" value="<?= (float)($quote['total_premium_gross'] ?? 0) ?>">

				<div class="modal-body">
					<div class="alert alert-info py-2 border font-monospace mb-3" style="font-size: 11px; line-height: 1.3;">
						<strong>INFO PENERBITAN:</strong> Memproses status menjadi CONFIRMED akan menerbitkan <strong>Draf Invoice Resmi</strong> ke modul Finance.
					</div>

					<!-- 1. NOMOR POLIS / COVER NOTE & LAMPIRAN BERKAS -->
					<div class="row">
						<div class="col-md-6 mb-3">
							<label class="form-label font-weight-bold text-dark small mb-1">Nomor Polis Resmi Asuransi Penanggung</label>
							<input type="text" class="form-control font-monospace text-uppercase" name="policy_no" placeholder="E.G., POL-001/FIRE/2026/BDS">
						</div>
						<div class="col-md-6 mb-3">
							<label class="form-label font-weight-bold text-dark small mb-1">Cover Note No.</label>
							<input type="text" class="form-control font-monospace text-uppercase" name="cover_note_no" placeholder="E.G., CN-001/FIRE/2026/BDS">
						</div>
						<div class="col-12 mb-3">
							<span class="text-muted small" style="font-size: 80%;">* Wajib mengisi salah satu: <strong>Nomor Polis ATAU Cover Note</strong>.</span>
						</div>

						<!-- 📌 FIX REVISI: LAMPIRAN BERKAS POLIS (OPSIONAL) -->
						<div class="col-12 mb-3">
							<label class="form-label font-weight-bold text-dark small mb-1">
								<?= tabler_icon('paperclip') ?> Upload Lampiran Berkas Polis / Cover Note (Opsional)
							</label>
							<input type="file" name="policy_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
							<span class="text-muted small">Format disarankan PDF / Gambar Scan. Maksimal 5MB.</span>
						</div>
					</div>

					<!-- 2. KURS VALAS (KHUSUS USD) -->
					<?php if ($curr === 'USD'): ?>
						<div class="mb-3">
							<label class="form-label font-weight-bold text-dark small mb-1">Nilai Kurs Tukar (Exchange Rate 1 USD ke IDR) <span class="text-danger">*</span></label>
							<div class="input-group">
								<div class="input-group-prepend"><span class="input-group-text font-weight-bold">Rp</span></div>
								<input type="text" class="form-control font-monospace font-weight-bold input-money" name="exchange_rate" placeholder="16.000" required>
							</div>
							<span class="text-muted small">Digunakan untuk pencatatan Jurnal Akuntansi Lokal & Pajak PPh/PPN.</span>
						</div>
					<?php endif; ?>

					<hr class="my-3">

					<!-- 3. EXTRA PREMI -->
					<div class="mb-3">
						<label class="form-label font-weight-bold text-dark small mb-1">Extra Premi / Biaya Perluasan Tambahan (<?= $curr ?>)</label>
						<div class="input-group">
							<div class="input-group-prepend"><span class="input-group-text font-weight-bold"><?= $curr ?></span></div>
							<input type="text" class="form-control font-monospace font-weight-bold input-money" name="extra_premium" placeholder="0" placeholder="0">
						</div>
						<span class="text-muted small" style="font-size: 85%;">*Menambah nominal Grand Total Tagihan & Hutang Premi.</span>
					</div>

					<!-- INPUT PEMBUKUAN INTERNAL PER ASURANSI (SINGLE / SINDIKASI) -->
					<?php
					// Handle single insurer vs konsorsium
					$insurers_list = [];
					if (!empty($sindikasi_insurers)) {
						$insurers_list = $sindikasi_insurers;
					} else {
						$insurers_list[] = [
							'insurer_id' => 'single',
							'insurer_name' => $quote['insurer_name'],
							'premium_share_amount' => $quote['total_premium_gross']
						];
					}
					?>

					<!-- 📌 REVISI: INPUT PEMBUKUAN INTERNAL PER ASURANSI (SINGLE / SINDIKASI) -->
					<?php
					// Handle single insurer vs konsorsium
					$insurers_list = [];
					if (!empty($sindikasi_insurers)) {
						$insurers_list = $sindikasi_insurers;
					} else {
						$insurers_list[] = [
							'insurer_id' => 'single',
							'insurer_name' => $quote['insurer_name'],
							'premium_share_amount' => $quote['total_premium_gross']
						];
					}
					?>

					<div class="card border-secondary mb-2">
						<div class="card-header py-2 bg-secondary text-white">
							<span class="font-weight-bold small"><?= tabler_icon('calculator') ?> Input Komisi & Pembukuan per Asuransi</span>
						</div>
						<div class="table-responsive">
							<table class="table table-bordered table-vcenter table-sm m-0">
								<thead class="bg-light text-center" style="font-size: 11px;">
									<tr>
										<th>Asuransi & Share Premi</th>
										<th width="12%">Komisi (%)</th>
										<th width="17%">Additional Fee</th>
										<th width="17%">Fee Base</th>
										<th width="17%">Referral Fee</th>
										<th width="17%">Cashback</th>
									</tr>
								</thead>
								<tbody style="font-size: 12px;">
									<?php foreach ($insurers_list as $index => $ins): ?>
										<?php
										$insId = $ins['insurer_id'];
										$insName = htmlspecialchars($ins['insurer_name']);
										$shareAmt = (float)($ins['premium_share_amount']);
										?>
										<tr>
											<td class="align-middle">
												<div class="font-weight-bold text-dark text-truncate" style="max-width: 180px;" title="<?= $insName ?>"><?= $insName ?></div>
												<div class="text-primary font-monospace" style="font-size: 11px;">Share: <?= $curr ?> <?= number_format($shareAmt, 2, ',', '.') ?></div>

												<!-- DATA INVISIBLE -->
												<input type="hidden" name="insurers[<?= $insId ?>][insurer_name]" value="<?= $insName ?>">
												<input type="hidden" name="insurers[<?= $insId ?>][premium_share_amount]" value="<?= $shareAmt ?>" class="base-share-amount">
											</td>
											<td class="align-middle">
												<div class="input-group input-group-sm">
													<input type="text" name="insurers[<?= $insId ?>][commission_pct]" class="form-control font-monospace font-weight-bold text-right input-komisi bg-light" value="<?= rate_input($quote['brokerage_fee_percentage']) ?>" readonly title="Mengikuti Brokerage Fee quotation (terkunci)">
													<div class="input-group-append"><span class="input-group-text font-weight-bold">%</span></div>
												</div>
												<div class="text-muted mt-1 hint-komisi text-right" style="font-size: 10px;"></div>
											</td>
											<td class="align-middle">
												<div class="input-group input-group-sm">
													<div class="input-group-prepend">
														<select name="insurers[<?= $insId ?>][additional_fee_type]" class="form-control font-weight-bold bg-white mode-fee-type px-1">
															<option value="nominal"><?= $curr ?></option>
															<option value="percent">%</option>
														</select>
													</div>
													<input type="text" name="insurers[<?= $insId ?>][additional_fee]" class="form-control font-monospace font-weight-bold text-right fee-calc-input" placeholder="0">
												</div>
												<div class="text-muted mt-1 calculated-hint text-right" style="font-size: 10px;"></div>
											</td>
											<td class="align-middle">
												<div class="input-group input-group-sm">
													<div class="input-group-prepend">
														<select name="insurers[<?= $insId ?>][fee_base_type]" class="form-control font-weight-bold bg-white mode-fee-type px-1">
															<option value="nominal"><?= $curr ?></option>
															<option value="percent">%</option>
														</select>
													</div>
													<input type="text" name="insurers[<?= $insId ?>][fee_base]" class="form-control font-monospace font-weight-bold text-right fee-calc-input" placeholder="0">
												</div>
												<div class="text-muted mt-1 calculated-hint text-right" style="font-size: 10px;"></div>
											</td>
											<td class="align-middle">
												<div class="input-group input-group-sm">
													<div class="input-group-prepend">
														<select name="insurers[<?= $insId ?>][referral_fee_type]" class="form-control font-weight-bold bg-white mode-fee-type px-1">
															<option value="nominal"><?= $curr ?></option>
															<option value="percent">%</option>
														</select>
													</div>
													<input type="text" name="insurers[<?= $insId ?>][referral_fee]" class="form-control font-monospace font-weight-bold text-right fee-calc-input" placeholder="0">
												</div>
												<div class="text-muted mt-1 calculated-hint text-right" style="font-size: 10px;"></div>
											</td>
											<td class="align-middle">
												<div class="input-group input-group-sm">
													<div class="input-group-prepend">
														<select name="insurers[<?= $insId ?>][cashback_type]" class="form-control font-weight-bold bg-white mode-fee-type px-1">
															<option value="nominal"><?= $curr ?></option>
															<option value="percent">%</option>
														</select>
													</div>
													<input type="text" name="insurers[<?= $insId ?>][cashback]" class="form-control font-monospace font-weight-bold text-right fee-calc-input" placeholder="0">
												</div>
												<div class="text-muted mt-1 calculated-hint text-right" style="font-size: 10px;"></div>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>

				</div>

				<div class="modal-footer bg-light py-2">
					<button type="button" class="btn btn-link link-secondary me-auto" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-success font-weight-bold shadow-sm">
						<?= tabler_icon('check') ?> Sahkan Deal & Terbitkan Invoice
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		$('#cancel-reason-type').change(function() {
			let val = $(this).val();
			if (val === 'revision_same') {
				$('#hint-cancel-msg').html('<span class="text-blue font-weight-bold">*Option A:</span> Status Placing lama dikembalikan ke <strong>APPROVED</strong>. Tim Marketing bisa langsung convert ulang Placing tersebut.');
			} else if (val === 'clone_new') {
				$('#hint-cancel-msg').html('<span class="text-success font-weight-bold">*Option B (Recommended):</span> Sistem akan membuat <strong>Placing Slip BARU</strong> dengan Nomor Urut baru & copy aset lengkap. Placing lama & Quotation lama diarsip rapi.');
			} else {
				$('#hint-cancel-msg').html('<span class="text-danger font-weight-bold">*Option C (Void):</span> Baik Quotation maupun Placing hulu akan <strong>DIKUNCI MATI PERMANEN</strong>.');
			}
		});
	});
</script>

<script>
	$(document).ready(function() {
		const currSymbol = <?= json_encode($curr) ?>;

		// Hitung Kalkulasi Realtime berbasis Class dalam Tabel
		function calculateDynamicFee($container) {
			let mode = $container.find('.mode-fee-type').val();
			let inputVal = $container.find('.fee-calc-input').val().replace(/[^0-9.]/g, '');
			let numVal = parseFloat(inputVal) || 0;

			// Cari base share amount di dalam satu baris tr yang sama
			let shareAmount = parseFloat($container.closest('tr').find('.base-share-amount').val()) || 0;
			let hintEl = $container.closest('td').find('.calculated-hint');

			if (mode === 'percent') {
				let calculatedNominal = (shareAmount * numVal) / 100;
				// Tampilkan nominal dengan warna hijau agar mencolok
				hintEl.html(`<span class="text-success font-weight-bold">Nominal: ${currSymbol} ${new Intl.NumberFormat('id-ID').format(calculatedNominal)}</span>`);
			} else {
				hintEl.html('');
			}
		}

		// Event Komisi Realtime
		$(document).on('keyup change', '.input-komisi', function() {
			let pct = parseFloat($(this).val().replace(/[^0-9.]/g, '')) || 0;
			let shareAmount = parseFloat($(this).closest('tr').find('.base-share-amount').val()) || 0;
			let hintEl = $(this).closest('td').find('.hint-komisi');

			let nominal = (shareAmount * pct) / 100;
			// Tampilkan komisi kotor dengan warna biru
			hintEl.html(`<span class="text-primary font-weight-bold">${currSymbol} ${new Intl.NumberFormat('id-ID').format(nominal)}</span>`);
		});

		// Komisi terkunci (= brokerage fee): tampilkan nominalnya sejak awal
		$('.input-komisi').trigger('change');

		// Event saat ganti mode Nominal / %
		$(document).on('change', '.mode-fee-type', function() {
			let $container = $(this).closest('.input-group');
			$container.find('.fee-calc-input').val('0');
			calculateDynamicFee($container);
		});

		// Event saat ketik angka
		$(document).on('keyup change', '.fee-calc-input', function() {
			let $container = $(this).closest('.input-group');
			calculateDynamicFee($container);
		});
	});
</script>