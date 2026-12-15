<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Operasional</h2>
				<p class="text-muted">Placing Slip (Pengajuan Risiko)</p>
			</div>
			<?php if (in_array($userRole, ['superadmin', 'underwriter', 'marketing'])): ?>
				<div class="col-auto ms-auto d-print-none">
					<div class="btn-list">
						<a href="<?= base_url('asuransi/placing/create') ?>" class="btn btn-primary d-none d-sm-inline-block">
							<i class="fe fe-plus"></i> Buat Placing Slip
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
				<form action="<?= base_url('asuransi/placing') ?>" method="GET">
					<div class="d-flex align-items-center justify-content-between">
						<div class="text-muted">Daftar Berkas Pengajuan Risiko Asuransi</div>
						<div class="ms-auto text-muted d-flex align-items-center">
							<span class="me-2">Invoice:</span>
							<select name="invoice_status" class="form-control form-control-sm w-auto" onchange="this.form.submit()">
								<?php
								$invOpts = [
									''             => 'Semua',
									'no_quotation' => 'Belum Jadi Quotation',
									'quoted'       => 'Sudah Quotation, Belum Invoice',
									'draft'        => 'Invoice Draft (Menunggu Approval)',
									'partial'      => 'Invoice Sebagian Terbit',
									'issued'       => 'Invoice Sudah Terbit',
								];
								foreach ($invOpts as $val => $label): ?>
									<option value="<?= $val ?>" <?= ((string) ($invoice_status ?? '') === (string) $val) ? 'selected' : '' ?>><?= $label ?></option>
								<?php endforeach; ?>
							</select>
							<span class="ms-3 me-2">Cari Berkas:</span>
							<input type="text" name="search" class="form-control form-control-sm w-auto" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="No. Placing / Klien...">
							<?php if (!empty($search) || !empty($invoice_status)): ?>
								<a href="<?= base_url('asuransi/placing') ?>" class="btn btn-sm btn-outline-secondary ms-2">Reset</a>
							<?php endif; ?>
						</div>
					</div>
				</form>
			</div>

			<div class="card-body table-responsive">
				<table class="table card-table table-vcenter text-nowrap table-hover">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="40">No</th>
							<th>No. Berkas / Tanggal</th>
							<th>Nama Tertanggung (Client)</th>
							<th>Jenis Jaminan (Cover)</th>
							<th>Target Asuransi (Insurer)</th>
							<th width="100">Status</th>
							<th width="120" class="text-center">Invoice</th>
							<th width="80" class="text-center">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($placings)): ?>
							<tr>
								<td colspan="8" class="text-center text-muted py-4">Tidak ada berkas placing slip yang sesuai.</td>
							</tr>
						<?php else: ?>
							<?php $no = $offset + 1; ?>
							<?php foreach ($placings as $p): ?>
								<tr>
									<td><span class="text-muted"><?= $no++ ?></span></td>
									<td>
										<div class="font-weight-medium"><strong class="text-primary"><?= htmlspecialchars($p['placing_no']) ?></strong></div>
										<div class="small text-muted"><?= date('d M Y H:i', strtotime($p['created_at'])) ?> WIB</div>
										<div class="small text-muted"><i class="fe fe-user me-1"></i>Created by: <strong><?= htmlspecialchars($p['creator_nama'] ?? 'System') ?></strong></div>
									</td>
									<td>
										<div class="font-weight-medium"><strong><?= htmlspecialchars($p['client_name']) ?></strong></div>
										<?php if (!empty($p['insured_name_qq'])): ?>
											<div class="small text-warning">QQ: <?= htmlspecialchars($p['insured_name_qq']) ?></div>
										<?php endif; ?>
									</td>
									<td>
										<span class="badge bg-pink fw-bold text-white"><?= htmlspecialchars($p['type_of_cover']) ?></span>
										<span class="badge bg-secondary-lt font-weight-bold ms-1"><?= htmlspecialchars($p['currency'] ?? 'IDR') ?></span>
									</td>
									<td>
										<span class="text-dark fw-bold"><?= htmlspecialchars($p['insurer_name']) ?></span>
										<div class="small text-muted">

											<?php if (!empty($p['marketing_nama'])): ?>
												<span class="badge bg-blue-lt text-blue font-weight-bold"><i class="fe fe-briefcase me-1"></i><?= htmlspecialchars($p['marketing_nama']) ?></span>
											<?php else: ?>
												<span class="text-muted small">-</span>
											<?php endif; ?>
										</div>
									</td>
									<td>
										<?php if ($p['status'] === 'placed'): ?>
											<span class="badge bg-warning text-white">Diajukan (Placed)</span>
										<?php elseif ($p['status'] === 'approved'): ?>
											<span class="badge bg-success text-white">Disetujui</span>
										<?php elseif ($p['status'] === 'rejected'): ?>
											<span class="badge bg-danger text-white">Ditolak</span>
										<?php elseif ($p['status'] === 'quoted'): ?>
											<span class="badge bg-primary text-white">Quoted</span>
										<?php else: ?>
											<span class="badge bg-info text-white"><?= htmlspecialchars($p['status']) ?></span>
										<?php endif; ?>
									</td>
									<td class="text-center">
										<?php
										switch ($p['invoice_state'] ?? '') {
											case 'issued':
												echo '<span class="badge bg-success text-white font-weight-bold">Terbit</span>';
												break;
											case 'partial':
												echo '<span class="badge bg-info text-white font-weight-bold">Sebagian</span>';
												break;
											case 'draft':
												echo '<span class="badge bg-warning text-white font-weight-bold">Draft</span>';
												break;
											case 'quoted':
												echo '<span class="badge bg-primary-lt font-weight-bold">Belum Invoice</span>';
												break;
											case 'no_quotation':
												echo '<span class="badge bg-secondary-lt font-weight-bold">Belum Quotation</span>';
												break;
											default:
												echo '<span class="text-muted">-</span>';
										}
										?>
									</td>
									<td class="text-center">
										<a href="<?= base_url('asuransi/placing/view/' . $p['id']) ?>" class="btn btn-sm btn-outline-info">
											Lihat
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