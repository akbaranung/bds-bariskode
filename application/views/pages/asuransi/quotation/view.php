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
				<?php if ($quote['status'] === 'quoted' && in_array($userRole, ['superadmin', 'marketing', 'underwriter'])): ?>
					<a href="<?= base_url('asuransi/quotation/confirm/' . $quote['id']) ?>" class="btn btn-outline-success me-2" onclick=\"return confirm('Apakah Anda yakin nasabah sudah menyetujui (Deal) tarif premi pada quotation ini?');\">
						<?= tabler_icon('check') ?> Konfirmasi Deal Klien
					</a>
				<?php endif; ?>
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
					<div class="card-header bg-light py-2">
						<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Detail Informasi Nota Penawaran</h3>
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
									</div>
								<?php endif; ?>
							</div>
							<div class="col-md-6">
								<div class="mb-3">
									<label class="form-label text-muted small mb-0">Jenis Penutupan (Type of Cover)</label>
									<div class="font-weight-bold text-dark"><?= htmlspecialchars($quote['type_of_cover']) ?></div>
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
											<span class="badge badge-pill badge-warning font-weight-bold px-2 py-1 text-dark" style="font-size: 11px;">INSTALLMENT (BERTAHAP)</span>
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
								Structure Konsorsium / Sindikasi Asuransi Penanggung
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
														<span class="badge badge-pill badge-success font-weight-bold text-white px-2">LEAD INSURER</span>
													<?php else: ?>
														<span class="badge badge-pill badge-pink px-2">MEMBER INSURER</span>
													<?php endif; ?>
												</td>
												<td class="text-right font-monospace font-weight-bold text-primary align-middle">
													<?= number_format($ins['share_percentage'], 2, ',', '.') ?> %
												</td>
												<td class="text-right font-monospace font-weight-bold text-dark align-middle">
													IDR <?= number_format($ins['premium_share_amount'], 2, ',', '.') ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
									<tfoot>
										<tr class="bg-light font-weight-bold text-dark" style="font-size: 12px;">
											<td colspan="2" class="text-right">TOTAL AKUMULASI KONSORSIUM:</td>
											<td class="text-right font-monospace text-primary"><?= number_format($totalSharePct, 2, ',', '.') ?>%</td>
											<td class="text-right font-monospace text-primary">IDR <?= number_format($totalShareAmt, 2, ',', '.') ?></td>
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
									<th class="text-right">Sum Insured (IDR)</th>
									<th class="text-center">Rate (%)</th>
									<th class="text-right">Premium Gross (IDR)</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($items as $item): ?>
									<tr>
										<td class="font-weight-bold align-middle text-purple">[<?= htmlspecialchars($item['occupancy_code']) ?>]</td>
										<td>
											<div class="font-weight-bold text-dark"><?= htmlspecialchars($item['interest_insured']) ?></div>
											<div class="small text-muted text-truncate" style="max-width: 320px;"><?= htmlspecialchars($item['risk_location']) ?></div>
										</td>
										<td class="text-right font-monospace font-weight-bold align-middle">
											<?= number_format($item['sum_insured'], 2, ',', '.') ?>
										</td>
										<td class="text-center font-monospace font-weight-bold align-middle text-primary">
											<?= number_format($item['rate_percentage'], 6, '.', '') ?>%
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

				<?php if ($quote['payment_method'] === 'installment' && !empty($installments)): ?>
					<div class="card mb-3 shadow-sm">
						<div class="card-header bg-light py-2">
							<h3 class="card-title font-weight-bold m-0" style="font-size: 14px;">Jadwal Pembagian Invoice Termin (Installment Breakdown)</h3>
						</div>
						<div class="table-responsive">
							<table class="table card-table table-bordered table-vcenter" style="font-size: 12px;">
								<thead class="bg-light text-muted">
									<tr>
										<th width="70" class="text-center">Termin</th>
										<th width="120" class="text-center">Alokasi Bobot (%)</th>
										<th class="text-right">Nominal Tagihan Termin (IDR)</th>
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
													<span class="badge badge-pill badge-secondary text-muted px-2">WAITING</span>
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
						<h3 class="card-title font-weight-bold text-white m-0" style="font-size: 14px;">Kalkulasi Finansial Akhir</h3>
					</div>
					<div class="card-body p-0">
						<table class="table table-transparent table-sm font-monospace small mb-0 text-dark">
							<tbody>
								<tr>
									<td class="text-muted p-2 pl-3">TOTAL SUM INSURED:</td>
									<td class="text-right font-weight-bold p-2 pr-3">IDR <?= number_format($quote['total_sum_insured'], 2, ',', '.') ?></td>
								</tr>
								<tr>
									<td class="text-muted p-2 pl-3">TOTAL PREMIUM GROSS:</td>
									<td class="text-right font-weight-bold p-2 pr-3">IDR <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></td>
								</tr>
								<?php if ($quote['discount_nominal'] > 0): ?>
									<tr>
										<td class="text-danger font-weight-bold p-2 pl-3">DISCOUNT KLIEN (<?= number_format($quote['discount_percentage'], 2) ?>%):</td>
										<td class="text-right font-weight-bold text-danger p-2 pr-3">- IDR <?= number_format($quote['discount_nominal'], 2, ',', '.') ?></td>
									</tr>
								<?php endif; ?>
								<tr>
									<td class="text-muted p-2 pl-3">BIAYA POLIS (POLICY COST):</td>
									<td class="text-right p-2 pr-3">IDR <?= number_format($quote['policy_cost'], 2, ',', '.') ?></td>
								</tr>
								<div class="mb-3">
									<td class="text-muted p-2 pl-3">METERAI (STAMP DUTY):</td>
									<td class="text-right p-2 pr-3">IDR <?= number_format($quote['stamp_duty'], 2, ',', '.') ?></td>
								</div>
								<tr class="bg-light font-weight-bold h3 border-top" style="font-size: 14px;">
									<td class="p-2 pl-3 text-purple text-uppercase">GRAND TOTAL BILL:</td>
									<td class="text-right text-purple font-weight-bold p-2 pr-3">IDR <?= number_format($quote['total_amount'], 2, ',', '.') ?></td>
								</tr>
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
									'cancelled' => ['badge' => 'danger', 'text' => 'VOID / DIBATALKAN']
								];
								$st = $statusMap[$quote['status']] ?? ['badge' => 'secondary', 'text' => strtoupper($quote['status'])];
								?>
								<span class="badge badge-pill badge-<?= $st['badge'] ?> font-weight-bold px-2 py-1" style="font-size: 11px;"><?= $st['text'] ?></span>
							</div>
						</div>
						<div class="border-top pt-2 mt-2">
							<span class="text-muted small d-block">Diterbitkan Oleh:</span>
							<span class="font-weight-bold text-dark"><i class="ti ti-user mr-1"></i> <?= htmlspecialchars($quote['creator_username']) ?></span>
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
			<form action="<?= base_url('asuransi/quotation/cancel/' . $quote['id']) ?>" method="POST">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label font-weight-bold text-dark small mb-1">Pilih Tipe Intensi Pembatalan Berkas</label>
						<select class="form-control font-weight-bold text-danger" name="cancel_reason_type" id="cancel-reason-type" required>
							<option value="revision">REVISI DRAF KOMERSIAL (KEMBALIKAN KE PLACING SLIP)</option>
							<option value="void">BATAL MUTLAK / VOID TRANSACTION (KUNCI MATI PERMANEN)</option>
						</select>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		$('#cancel-reason-type').change(function() {
			if ($(this).val() === 'revision') {
				$('#hint-cancel-msg').html('<span class="text-blue font-weight-bold">*Opsi Revisi:</span> Status berkas Placing hulu akan dikembalikan ke <strong>APPROVED</strong>. Tombol konversi menyala kembali, tim Marketing tinggal klik untuk revisi cetak skema ulang sat-set tanpa ketik ulang data fisik aset.');
			} else {
				$('#hint-cancel-msg').html('<span class="text-danger font-weight-bold">*Opsi Batal Mutlak (Void):</span> Baik berkas Quotation hilir maupun berkas Placing hulu akan <strong>DIKUNCI MATI PERMANEN</strong> menjadi status Cancelled. Nomor dokumen hangus dan tidak bisa diproses lagi seumur hidup.');
			}
		});
	});
</script>
