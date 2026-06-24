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
						<a href="<?= base_url('asuransi/invoice/create') ?>" class="btn btn-primary d-none d-sm-inline-block">
							<?= tabler_icon('plus') ?> Terbitkan Invoice Baru
						</a>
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
								<?php foreach ($invoices as $i): ?>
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
										</td>
										<td class="text-end fw-bold text-primary">
											IDR <?= number_format($i['total_amount'], 2, ',', '.') ?>
										</td>
										<td>
											<?php if ($i['status'] === 'unpaid'): ?>
												<span class="badge bg-warning text-white">Belum Bayar (Unpaid)</span>
											<?php elseif ($i['status'] === 'paid'): ?>
												<span class="badge bg-success text-white">Lunas (Paid)</span>
											<?php else: ?>
												<span class="badge bg-danger text-white"><?= htmlspecialchars($i['status']) ?></span>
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