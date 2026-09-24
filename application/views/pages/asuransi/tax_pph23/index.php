<!-- PAGE HEADER -->
<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Pajak & Keuangan</h2>
				<p class="text-muted mb-0">Monitoring & Rekapitulasi Bukti Potong PPh 23 (2%)</p>
			</div>
		</div>
	</div>
</div>

<!-- PAGE BODY -->
<div class="page-body">
	<div class="container-fluid">

		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('success') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
			</div>
		<?php endif; ?>

		<div class="card mb-3">
			<div class="card-body">
				<form action="<?= base_url('asuransi/tax_pph23') ?>" method="GET">
					<div class="row g-2 align-items-center">
						<div class="col-md-3">
							<label class="form-label small font-weight-bold">Dari Tanggal</label>
							<input type="date" name="from_date" class="form-control form-control-sm" value="<?= htmlspecialchars($fromDate) ?>">
						</div>
						<div class="col-md-3">
							<label class="form-label small font-weight-bold">Sampai Tanggal</label>
							<input type="date" name="to_date" class="form-control form-control-sm" value="<?= htmlspecialchars($toDate) ?>">
						</div>
						<div class="col-md-3">
							<label class="form-label small font-weight-bold">Status Bukti Potong</label>
							<select name="status" class="form-control form-control-sm">
								<option value="all" <?= $status === 'all' ? 'selected' : '' ?>>-- Semua Status --</option>
								<option value="unpaid" <?= $status === 'unpaid' ? 'selected' : '' ?>>Belum Ada Bupot (Unpaid)</option>
								<option value="verified" <?= $status === 'verified' ? 'selected' : '' ?>>Terverifikasi (Verified)</option>
							</select>
						</div>
						<div class="col-md-3 mt-4">
							<button type="submit" class="btn btn-sm btn-primary w-100">Filter Data</button>
						</div>
					</div>
				</form>
			</div>
		</div>

		<div class="card">
			<div class="table-responsive">
				<table class="table card-table table-vcenter text-nowrap table-hover">
					<thead class="thead-light text-uppercase small">
						<tr>
							<th width="40">No</th>
							<th>No. Invoice / Tanggal</th>
							<th>Asuransi Penanggung</th>
							<th>Klien / Nasabah</th>
							<th class="text-right">Komisi Broker (Gross)</th>
							<th class="text-right">PPh 23 (2%)</th>
							<th class="text-center">Status Bupot</th>
							<th>No. Bukti Potong</th>
							<th width="100" class="text-center">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
							<tr>
								<td colspan="9" class="text-center text-muted py-4">Tidak ada rekapitulasi PPh 23 untuk periode ini.</td>
							</tr>
						<?php else: ?>
							<?php $no = $offset + 1; ?>
							<?php foreach ($reports as $r): ?>
								<tr>
									<td><span class="text-muted"><?= $no++ ?></span></td>
									<td>
										<div class="font-weight-bold"><?= htmlspecialchars($r['invoice_no']) ?></div>
										<div class="small text-muted"><?= date('d M Y', strtotime($r['invoice_date'])) ?></div>
									</td>
									<td><strong class="text-uppercase"><?= htmlspecialchars($r['insurer_name']) ?></strong></td>
									<td><?= htmlspecialchars($r['client_name']) ?></td>
									<td class="text-right">IDR <?= number_format($r['gross_brokerage'], 2, ',', '.') ?></td>
									<td class="text-right font-weight-bold text-danger">IDR <?= number_format($r['pph23_amount'], 2, ',', '.') ?></td>
									<td class="text-center">
										<?php if ($r['pph23_status'] === 'verified'): ?>
											<span class="badge bg-success text-white">Terverifikasi</span>
										<?php else: ?>
											<span class="badge bg-warning text-white">Belum Bupot</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if (!empty($r['pph23_bupot_no'])): ?>
											<div class="font-weight-bold"><?= htmlspecialchars($r['pph23_bupot_no']) ?></div>
											<div class="small text-muted">Tgl: <?= date('d M Y', strtotime($r['pph23_bupot_date'])) ?></div>
										<?php else: ?>
											<span class="text-muted">—</span>
										<?php endif; ?>
									</td>
									<td class="text-center">
										<button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modal-bupot-<?= $r['invoice_id'] ?>">
											Input Bupot
										</button>
									</td>
								</tr>

								<!-- MODAL INPUT/UPDATE BUKTI POTONG PPH 23 -->
								<div class="modal fade" id="modal-bupot-<?= $r['invoice_id'] ?>" tabindex="-1" role="dialog" aria-hidden="true">
									<div class="modal-dialog modal-dialog-centered" role="document">
										<div class="modal-content">
											<div class="modal-header bg-primary text-white py-2">
												<h5 class="modal-title font-weight-bold text-white">Update Bukti Potong PPh 23</h5>
												<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
											</div>
											<form action="<?= base_url('asuransi/tax_pph23/update_bupot') ?>" method="POST" enctype="multipart/form-data">
												<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
												<input type="hidden" name="invoice_id" value="<?= $r['invoice_id'] ?>">

												<div class="modal-body text-left">
													<div class="mb-3">
														<label class="form-label small font-weight-bold">No. Invoice</label>
														<input type="text" class="form-control bg-light" value="<?= htmlspecialchars($r['invoice_no']) ?>" readonly>
													</div>
													<div class="mb-3">
														<label class="form-label required small font-weight-bold">Nomor Bukti Potong PPh 23</label>
														<input type="text" name="pph23_bupot_no" class="form-control" value="<?= htmlspecialchars($r['pph23_bupot_no'] ?? '') ?>" placeholder="e.g. 1234567890" required>
													</div>
													<div class="mb-3">
														<label class="form-label required small font-weight-bold">Tanggal Bukti Potong</label>
														<input type="date" name="pph23_bupot_date" class="form-control" value="<?= $r['pph23_bupot_date'] ?? date('Y-m-d') ?>" required>
													</div>
													<div class="mb-3">
														<label class="form-label small font-weight-bold">File Dokumen Bupot (PDF/Gambar)</label>
														<input type="file" name="bupot_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
														<?php if (!empty($r['pph23_bupot_file'])): ?>
															<div class="mt-1 small"><a href="<?= base_url($r['pph23_bupot_file']) ?>" target="_blank" class="text-primary">Lihat File Terunggah</a></div>
														<?php endif; ?>
													</div>
												</div>
												<div class="modal-footer bg-light py-2">
													<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
													<button type="submit" class="btn btn-primary font-weight-bold">Simpan & Verifikasi</button>
												</div>
											</form>
										</div>
									</div>
								</div>

							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<div class="card-footer d-flex align-items-center">
				<?= $pagination ?>
			</div>
		</div>

	</div>
</div>
