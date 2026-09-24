<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Finansial & Billing</h2>
				<p class="text-muted">Ringkasan Tagihan Piutang per Nasabah (Cash Before Cover)</p>
			</div>
			<div class="col-auto ms-auto">
				<a href="<?= base_url('asuransi/invoice') ?>" class="btn btn-outline-secondary">
					Kembali ke Daftar Semua Invoice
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

		<!-- WIDGET SUMMARY TOP -->
		<div class="row row-cards mb-3">
			<div class="col-sm-6 col-lg-4">
				<div class="card card-sm border-primary">
					<div class="card-body">
						<div class="row align-items-center">
							<div class="col-auto"><span class="bg-primary text-white circle p-2"><?= tabler_icon('wallet') ?></span></div>
							<div class="col">
								<div class="text-muted small">Total Akumulasi Piutang</div>
								<div class="font-weight-bold h3 mb-0 text-primary">IDR <?= number_format($stat['total_piutang'], 0, ',', '.') ?></div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-4">
				<div class="card card-sm border-success">
					<div class="card-body">
						<div class="row align-items-center">
							<div class="col-auto"><span class="bg-success text-white circle p-2"><?= tabler_icon('circle-check') ?></span></div>
							<div class="col">
								<div class="text-muted small">Total Invoice Lancar (Belum Due)</div>
								<div class="font-weight-bold h3 mb-0 text-success"><?= $stat['count_lancar'] ?> Invoice</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-4">
				<div class="card card-sm border-danger">
					<div class="card-body">
						<div class="row align-items-center">
							<div class="col-auto"><span class="bg-danger text-white circle p-2"><?= tabler_icon('alert-triangle') ?></span></div>
							<div class="col">
								<div class="text-muted small">Total Invoice Overdue (Lewat Due Date)</div>
								<div class="font-weight-bold h3 mb-0 text-danger"><?= $stat['count_overdue'] ?> Invoice</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="card">
			<div class="card-body border-bottom py-3">
				<form action="<?= base_url('asuransi/invoice/outstanding') ?>" method="GET">
					<div class="d-flex align-items-center justify-content-between">
						<div class="text-muted font-weight-bold">Daftar Nasabah Yang Memiliki Tunggakan Tagihan</div>
						<div class="ms-auto text-muted">
							Cari Klien:
							<div class="ms-2 d-inline-block">
								<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Nama Klien / Kode...">
							</div>
						</div>
					</div>
				</form>
			</div>
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-hover text-nowrap" style="font-size: 13px;">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="40">No</th>
							<th>Nama Nasabah / Debitur</th>
							<th class="text-center">Total Inv Unpaid</th>
							<th class="text-center">Current</th>
							<th class="text-center">Overdue</th>
							<th class="text-right">Total Sisa Piutang</th>
							<th width="100" class="text-center">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($clients)): ?>
							<tr>
								<td colspan="7" class="text-center text-muted py-5">
									<h3>Sip! Tidak ada tunggakan piutang berjalan saat ini.</h3>
								</td>
							</tr>
						<?php else: ?>
							<?php $no = $offset + 1; ?>
							<?php foreach ($clients as $cli): ?>
								<tr>
									<td><span class="text-muted"><?= $no++ ?></span></td>
									<td>
										<div class="font-weight-bold text-dark h5 mb-0"><?= htmlspecialchars($cli['client_name']) ?></div>
										<span class="badge bg-secondary text-white font-monospace"><?= htmlspecialchars($cli['client_code']) ?></span>
									</td>
									<td class="text-center font-weight-bold text-dark">
										<?= $cli['total_inv'] ?> Inv
									</td>
									<td class="text-center">
										<?php if ($cli['lancar_count'] > 0): ?>
											<span class="badge bg-success text-white font-weight-bold px-2"><?= $cli['lancar_count'] ?> Inv</span>
										<?php else: ?>
											<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
									<td class="text-center">
										<?php if ($cli['overdue_count'] > 0): ?>
											<span class="badge bg-danger text-white font-weight-bold px-2"><?= $cli['overdue_count'] ?> Inv</span>
										<?php else: ?>
											<span class="text-muted">-</span>
										<?php endif; ?>
									</td>
									<td class="text-right font-monospace font-weight-bold text-danger h4 mb-0">
										IDR <?= number_format($cli['total_nominal'], 2, ',', '.') ?>
									</td>
									<td class="text-center">
										<a href="<?= base_url('asuransi/invoice/outstanding_detail/' . $cli['client_id']) ?>" class="btn btn-sm btn-primary font-weight-bold">
											<?= tabler_icon('eye') ?> Rincian
										</a>
									</td>
								</tr>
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
