<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Pratinjau Berkas</h2>
				<p class="text-muted">Placing Slip: <?= htmlspecialchars($placing['placing_no']) ?></p>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<?php if ($placing['status'] === 'placed' && in_array($userRole, ['superadmin', 'underwriter'])): ?>
					<a href="<?= base_url('asuransi/placing/approve_rate/' . $placing['id']) ?>" class="btn btn-warning me-2 text-white">
						<?= tabler_icon('shield-check') ?> Input Rate & Approve
					</a>
				<?php endif; ?>
				<?php if ($placing['status'] === 'approved' && in_array($userRole, ['superadmin', 'marketing', 'underwriter'])): ?>
					<a href="<?= base_url('asuransi/quotation/convert_from_placing/' . $placing['id']) ?>" class="btn btn-pink me-2">
						<?= tabler_icon('arrows-join') ?> Convert to Quotation
					</a>
				<?php endif; ?>
				<a href="<?= base_url('asuransi/placing/print_pdf/' . $placing['id']) ?>" class="btn btn-primary" target="_blank">
					<?= tabler_icon('file-download') ?> Unduh PDF Resmi
				</a>
				<a href="<?= base_url('asuransi/placing') ?>" class="btn btn-secondary ms-2">
					Kembali ke List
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

		<?php if ($placing['status'] === 'placed'): ?>
			<div class="alert alert-warning" role="alert">
				<div class="d-flex">
					<div>
						<span class="fe fe-alert-triangle fe-16 mr-2"></span>
					</div>
					<div class="ms-2">
						Dokumen ini berstatus <strong>Diajukan (Placed)</strong>. Menunggu verifikasi persetujuan suku premi (Rate Approval) resmi dari pihak <strong><?= htmlspecialchars($placing['insurer_name']) ?></strong> sebelum bisa dikonversi menjadi Quotation Penawaran Klien.
					</div>
				</div>
			</div>
		<?php endif; ?>

		<div class="card card-lg">
			<div class="card-body">
				<div class="row mb-4">
					<div class="col-6">
						<p class="h5 text-uppercase font-weight-bold text-pink">BDS BROKERAGE SYSTEM</p>
						<address class="small text-muted">
							Pusat Operasional Pialang Asuransi<br>
							Jakarta, Indonesia<br>
							Email: corporate@bds-broker.co.id
						</address>
					</div>
					<div class="col-6 text-right">
						<div class="subheader">STATUS DOKUMEN</div>
						<span class="badge bg-warning text-white text-uppercase font-weight-bold p-2" style="font-size: 85%;">
							<?= htmlspecialchars($placing['status']) ?>
						</span>
						<div class="mt-3 small text-muted">
							<span class="font-weight-bold">No. Placing:</span> <?= htmlspecialchars($placing['placing_no']) ?><br>
							<span class="font-weight-bold">Tanggal Terbit:</span> <?= date('d M Y', strtotime($placing['created_at'])) ?>
						</div>
					</div>
				</div>

				<hr class="my-4">

				<div class="row row-cards mb-4">
					<div class="col-md-6">
						<div class="text-muted subheader mb-1 text-uppercase">Pihak Tertanggung (The Insured)</div>
						<div class="font-weight-bold mb-1"><?= htmlspecialchars($placing['client_name']) . ' ' . $placing['cab_segmentasi'] ?> <?= !empty($placing['insured_name_qq']) ? '<span class="text-warning"><strong class="text-warning">QQ:</strong> ' . htmlspecialchars($placing['insured_name_qq']) . '</span>' : '' ?></div>
						<div class="small" style="max-width: 350px;">
							<span class="font-weight-bold">Alamat Legal:</span><br>
							<span class="text-muted"><?= nl2br(htmlspecialchars($placing['client_address'] ?? 'Alamat belum diinput.')) ?>
							</span>
						</div>
					</div>

					<div class="col-md-6">
						<div class="text-muted subheader mb-1 text-uppercase">Parameter Jaminan Jaminan & Penanggung</div>
						<table class="table table-sm table-borderless small mt-1">
							<tr>
								<td width="150" class="text-muted px-0">Target Insurer</td>
								<td width="10" class="px-0">:</td>
								<td class="font-weight-bold px-0 text-uppercase"><?= htmlspecialchars($placing['insurer_name']) ?></td>
							</tr>
							<tr>
								<td class="text-muted px-0">Type of Cover</td>
								<td class="px-0">:</td>
								<td class="font-weight-bold px-0 text-primary text-uppercase"><?= htmlspecialchars($placing['type_of_cover']) ?></td>
							</tr>
							<tr>
								<td class="text-muted px-0">Period of Insurance</td>
								<td class="px-0">:</td>
								<td class="px-0">
									<?php if ($placing['period_start'] and $placing['period_end']) : ?>
										<span class="font-weight-bold"><?= date('d M Y', strtotime($placing['period_start'])) ?></span>
										s/d
										<span class="font-weight-bold"><?= date('d M Y', strtotime($placing['period_end'])) ?></span>
									<?php else : ?>
										<span class="font-weight-bold">TBA</span>
									<?php endif ?>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<div class="table-responsive mt-4">
					<table class="table table-transparent table-responsive table-hover card-table" width="100%">
						<thead class="thead-light text-uppercase small">
							<tr class="bg-light">
								<th class="text-center" width="50">No</th>
								<th class="text-center" width="100">Okupasi</th>
								<th>Deskripsi Objek Jaminan (Interest Insured)</th>
								<th width="300">Alamat Lokasi Risiko (Risk Location)</th>
								<th class="text-right" width="300">Nilai Pertanggungan (Sum Insured)</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$totalSumInsured = 0;
							$no = 1;
							?>
							<?php foreach ($placing['items'] as $item): ?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td class="text-center"><span class="badge bg-secondary text-white font-weight-bold"><?= htmlspecialchars($item['occupancy_code']) ?></span></td>
									<td style="white-space: normal;">
										<span class="font-weight-bold"><?= nl2br(htmlspecialchars($item['interest_insured'])) ?></span>
									</td>
									<td style="white-space: normal;" class="small text-muted">
										<?= nl2br(htmlspecialchars($item['risk_location'])) ?>
									</td>
									<td class="text-right font-weight-bold">
										IDR <?= number_format($item['sum_insured'], 2, ',', '.') ?>
									</td>
								</tr>
								<?php $totalSumInsured += $item['sum_insured']; ?>
							<?php endforeach; ?>

							<tr class="bg-light">
								<td colspan="4" class="text-right text-uppercase font-weight-bold">Total Accumulation Sum Insured (TSI) :</td>
								<td class="text-right text-primary font-weight-bold h5 mb-0">
									IDR <?= number_format($totalSumInsured, 2, ',', '.') ?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="p-3 bg-light rounded-2 mt-4 text-muted small">
					<p class="mb-0"><span class="font-weight-bold">Pernyataan Klausul Batasan:</span> Dokumen pengajuan ini diterbitkan secara sah oleh sistem internal BDS Brokerage untuk ditinjau oleh tim underwriter maskapai perasuransian terkait. Segala bentuk perubahan nilai komersial harus melalui persetujuan tertulis pialang asuransi.</p>
				</div>

			</div>
		</div>

	</div>
</div>