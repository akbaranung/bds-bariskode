<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<div class="page-pretitle"></div>
				<h2 class="page-title">Modul Komersial</h2>
				<p class="page-title">Quotation Slip (Surat Penawaran Klien)</p>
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

		<div class="card">
			<div class="card-body border-bottom py-3">
				<form action="<?= base_url('asuransi/quotation') ?>" method="GET">
					<div class="d-flex align-items-center justify-content-between">
						<div class="text-muted">Daftar Nota Penawaran Premi Resmi OJK</div>
						<div class="ms-auto text-muted">
							Cari Data:
							<div class="ms-2 d-inline-block">
								<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="No. Quotation / Klien...">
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
								<th>No. Quotation / Tanggal</th>
								<th>Nama Nasabah (Client)</th>
								<th>Perekam / Log Berkas</th>
								<th>Jenis Jaminan (Cover)</th>
								<th width="100" class="text-center">Status</th>
								<th class="text-end">Amount</th>
								<!-- <th width="80" class="text-center">Aksi</th> -->
							</tr>
						</thead>
						<tbody>
							<?php if (empty($quotations)): ?>
								<tr>
									<td colspan="9" class="text-center text-muted py-4">Belum ada dokumen penawaran quotation terekam.</td>
								</tr>
							<?php else: ?>
								<?php $no = $offset + 1; ?>
								<?php foreach ($quotations as $q): ?>
									<tr>
										<td><span class="text-muted"><?= $no++ ?></span></td>
										<td>
											<a href="<?= base_url('asuransi/quotation/view/' . $q['id']) ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" data-bs-html="true" title="Klik untuk melihat detail penawaran resmi">
												<span class="font-weight-medium"><?= htmlspecialchars($q['quotation_no']) ?></span>
											</a>
											<div class="small text-muted"><?= date('d M Y', strtotime($q['period_start'])) ?></div>
										</td>
										<td>
											<div class="font-weight-medium"><strong><?= htmlspecialchars($q['client_name']) ?></strong></div>
											<div class="small text-muted text-uppercase">Insurer: <?= htmlspecialchars($q['insurer_name']) ?></div>
										</td>

										<td>
											<div class="font-weight-medium text-dark small"><?= htmlspecialchars($q['creator_name'] ?? 'SYSTEM SYSTEM') ?></div>
											<div class="small text-muted" style="font-size: 85%;"><?= date('d/m/Y H:i', strtotime($q['created_at'])) ?></div>
										</td>

										<td><span class="badge bg-primary text-white font-weight-bold"><?= htmlspecialchars($q['type_of_cover']) ?></span></td>

										<td class="">
											<?php
											$status = strtolower($q['status']);
											if ($status === 'confirmed') {
												echo '<span class="badge bg-primary text-white font-weight-bold">Confirmed</span>';
											} elseif ($status === 'invoiced') {
												echo '<span class="badge bg-pink text-white font-weight-bold">Invoiced</span>';
											} elseif ($status === 'paid') {
												echo '<span class="badge bg-success text-teal-fg font-weight-bold">Paid</span>';
											} elseif ($status === 'revised') {
												// Render Batal karena Revisi + Tooltip Info
												$tooltipText = "<strong>ALASAN REVISI:</strong><br>" . (!empty($q['cancel_notes']) ? htmlspecialchars($q['cancel_notes']) : 'TIDAK ADA CATATAN');
												echo '<span class="badge bg-info text-white font-weight-bold me-1">Revised</span>';
												echo '<span class="text-muted cursor-pointer" data-bs-toggle="tooltip" data-bs-html="true" title="' . $tooltipText . '">' . tabler_icon('info-circle') . '</span>';
											} elseif ($status === 'cancelled') {
												// Render Batal Mutlak + Tooltip Info
												$tooltipText = "<strong>ALASAN VOID MUTLAK:</strong><br>" . (!empty($q['cancel_notes']) ? htmlspecialchars($q['cancel_notes']) : 'TIDAK ADA CATATAN');
												echo '<span class="badge bg-danger text-white font-weight-bold me-1" data-bs-toggle="tooltip" data-bs-html="true" title="' . $tooltipText . '">Cancelled ' . tabler_icon('info-circle') . '</span>';
											} else {
												echo '<span class="badge bg-warning text-white font-weight-bold">Quoted</span>';
											}
											?>
										</td>

										<td class="text-end font-monospace font-weight-bold text-dark">
											Bill: <?= number_format($q['total_amount'], 0, ',', '.') ?>
											<div class="small text-muted">TSI <?= number_format($q['total_sum_insured'], 0, ',', '.') ?></div>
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

<script>
	document.addEventListener("DOMContentLoaded", function() {
		var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
		var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
			return new bootstrap.Tooltip(tooltipTriggerEl);
		});
	});
</script>