<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Finansial</h2>
				<p class="page-title">Daftar Tagihan (Invoice Klien)</p>
			</div>
			<?php if (in_array($userRole, ['superadmin', 'finance'])): ?>
				<div class="col-auto ms-auto d-print-none">
					<div class="btn-list">
						<a href="<?= base_url('asuransi/invoice/outstanding') ?>" class="btn btn-primary d-none d-sm-inline-block">
							Outstanding
						</a>

						<!-- Tombol Buka Modal Filter Laporan -->
						<button type="button" class="btn btn-outline-primary me-2" data-toggle="modal" data-target="#modal-remittance-filter">
							<?= tabler_icon('file-text') ?> Laporan Remittance Advice & Tax
						</button>

						<!-- Modal Filter Periode Laporan -->
						<div class="modal fade" id="modal-remittance-filter" tabindex="-1" role="dialog" aria-hidden="true">
							<div class="modal-dialog modal-dialog-centered" role="document">
								<div class="modal-content shadow-lg">
									<div class="modal-header bg-primary text-white py-2">
										<h5 class="modal-title font-weight-bold text-white"><?= tabler_icon('file-text') ?> Cetak Laporan Remittance Advice & Tax</h5>
										<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
											<span aria-hidden="true">×</span>
										</button>
									</div>
									<form action="<?= base_url('asuransi/invoice/remittance_report') ?>" method="GET" target="_blank">
										<div class="modal-body">
											<div class="row">
												<div class="col-6 mb-3">
													<label class="form-label font-weight-bold small">Dari Tanggal (From Date)</label>
													<input type="date" name="period_end_start" class="form-control" value="<?= date('Y-m-01') ?>" required>
												</div>
												<div class="col-6 mb-3">
													<label class="form-label font-weight-bold small">Sampai Tanggal (To Date)</label>
													<input type="date" name="period_end_finish" class="form-control" value="<?= date('Y-m-d') ?>" required>
												</div>
											</div>
											<small class="text-muted">* Laporan berformat matriks 25 kolom sesuai standar remittancetaxclient.jrxml.</small>
										</div>

										<!-- 📌 FOOTER DENGAN 2 TOMBOL EKSPOR (PDF & EXCEL) -->
										<div class="modal-footer bg-light py-2 d-flex justify-content-between">
											<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
											<div>
												<button type="submit" name="format" value="pdf" class="btn btn-danger font-weight-bold me-1">
													<?= tabler_icon('file-text') ?> Cetak PDF
												</button>
												<button type="submit" name="format" value="excel" class="btn btn-success font-weight-bold">
													<?= tabler_icon('file-spreadsheet') ?> Ekspor Excel
												</button>
											</div>
										</div>
									</form>
								</div>
							</div>
						</div>
					</div>

				</div>
			<?php endif; ?>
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

		<div class="card">
			<div class="card-body border-bottom py-3">
				<form action="<?= base_url('asuransi/invoice') ?>" method="GET">
					<div class="d-flex align-items-center justify-content-between">
						<div class="text-muted">Pencatatan Piutang & Tagihan Aktif Perusahaan</div>
						<div class="ms-auto text-muted">
							Cari Invoice:
							<div class="ms-2 d-inline-block">
								<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="No. Invoice / Klien...">
							</div>
						</div>
					</div>
				</form>
			</div>

			<div class="card-body">
				<div class="table-responsive">
					<table class="table card-table table-vcenter text-nowrap table-hover">
						<thead class="thead-light text-uppercase">
							<tr>
								<th width="40">No</th>
								<th>No. Invoice / Tanggal</th>
								<th>Referensi Quotation</th>
								<th>Nama Klien / Nasabah</th>
								<th class="text-end">Grand Total Tagihan</th>
								<th width="100">Status</th>
								<th width="80" class="text-center">Aksi</th>
							</tr>
						</thead>
						<tbody>
							<?php if (empty($invoices)): ?>
								<tr>
									<td colspan="7" class="text-center text-muted py-4">Belum ada dokumen invoice tagihan yang terekam.</td>
								</tr>
							<?php else: ?>
								<?php $no = $offset + 1; ?>
								<?php foreach ($invoices as $i):
									$curr = htmlspecialchars($i['currency'] ?? 'IDR'); ?>
									<tr>
										<td><span class="text-muted"><?= $no++ ?></span></td>
										<td>
											<div class="font-weight-medium text-dark"><strong><?= htmlspecialchars($i['invoice_no']) ?></strong></div>
											<div class="small text-muted">Cetak: <?= date('d M Y', strtotime($i['invoice_date'])) ?></div>
										</td>
										<td><span class="badge bg-primary text-white font-weight-bold"><?= htmlspecialchars($i['quotation_no']) ?></span></td>
										<td>
											<div class="font-weight-medium"><strong><?= htmlspecialchars($i['client_name']) ?></strong></div>
											<div class="small text-danger">Jatuh Tempo: <?= date('d M Y', strtotime($i['due_date'])) ?></div>
											<div class="small text-danger">QQ: <?= htmlspecialchars($i['insured_name_qq']) ?></div>
										</td>
										<td class="text-end fw-bold text-primary">
											<?= $curr ?> <?= number_format($i['total_amount'], 2, ',', '.') ?>
										</td>
										<td>
											<?php if ($i['status'] === 'unpaid'): ?>
												<span class="badge bg-warning text-white">Belum Bayar (Unpaid)</span>
											<?php elseif ($i['status'] === 'paid'): ?>
												<span class="badge bg-success text-white">Lunas (Paid)</span>
											<?php else: ?>
												<span class="badge bg-danger text-white"><?= ucfirst(htmlspecialchars($i['status'])) ?></span>
											<?php endif; ?>
										</td>
										<td class="text-center">
											<a href="<?= base_url('asuransi/invoice/view/' . $i['id']) ?>" class="btn btn-sm btn-outline-primary">
												Detail
											</a>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="card-footer d-flex align-items-center">
				<?= $pagination ?>
			</div>
		</div>

	</div>
</div>
