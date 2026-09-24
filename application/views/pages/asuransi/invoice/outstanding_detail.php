<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Rincian Piutang Nasabah</h2>
				<p class="text-muted mb-0">Klien: <strong class="text-dark"><?= htmlspecialchars($client['name']) ?></strong> (<?= htmlspecialchars($client['code']) ?>)</p>
			</div>
			<div class="col-auto ms-auto">
				<a href="<?= base_url('asuransi/invoice/outstanding') ?>" class="btn btn-outline-secondary btn-sm font-weight-bold">
					← Kembali ke Summary Klien
				</a>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<!-- PROFIL RINGKAS NASABAH -->
		<div class="card mb-3 border-top border-primary border-3 shadow-sm">
			<div class="card-body py-3">
				<div class="row align-items-center">
					<div class="col-md-7">
						<h3 class="font-weight-bold text-uppercase text-dark mb-1" style="font-size: 15px;"><?= htmlspecialchars($client['name']) ?></h3>
						<div class="text-muted small">
							<i class="ti ti-map-pin mr-1"></i> <?= nl2br(htmlspecialchars($client['address'] ?? 'Alamat belum diisi')) ?> | 
							<i class="ti ti-phone mr-1"></i> <?= htmlspecialchars($client['phone'] ?? '-') ?>
						</div>
					</div>
					<div class="col-md-5 text-md-right mt-2 mt-md-0 border-left-md">
						<span class="text-muted small d-block">Total Sisa Piutang Berjalan:</span>
						<div class="h3 font-weight-bold text-danger font-monospace mb-0">IDR <?= number_format($totalOutstandingClient, 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
		</div>

		<!-- TABEL DETAIL FREEDOM FROM HORIZONTAL SCROLL -->
		<div class="card">
			<div class="card-header bg-light py-2">
				<h5 class="card-title font-weight-bold m-0 text-dark">Daftar Invoice Belum Lunas (Unpaid / Partially Paid)</h5>
			</div>
			
			<!-- HAPUS text-nowrap KECUALI PADA KOMPONEN ANGKA AGAR BISA WRAP PERSISI -->
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-hover mb-0" style=" table-layout: fixed; width: 100%;">
					<thead class="thead-light text-uppercase">
						<tr>
							<th style="width: 4%;">No</th>
							<th style="width: 26%;">Informasi Berkas / Dokumen</th>
							<th style="width: 22%;">Jatuh Tempo &amp; Aging</th>
							<th style="width: 28%;" class="text-right">Rincian Finansial (Tagihan / Terbayar / Sisa)</th>
							<th style="width: 20%;" class="text-center">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($invoices)): ?>
							<tr>
								<td colspan="5" class="text-center text-muted py-4">Sip! Seluruh invoice nasabah ini telah LUNAS.</td>
							</tr>
						<?php else: ?>
							<?php
							$no = 1;
							$today = strtotime(date('Y-m-d'));
							?>
							<?php foreach ($invoices as $inv): ?>
								<?php
								$curr = htmlspecialchars($inv['currency'] ?? 'IDR');
								$dueDate = strtotime($inv['due_date']);
								$diffDays = round(($today - $dueDate) / (60 * 60 * 24));
								?>
								<tr>
									<!-- 1. NO -->
									<td class="text-muted align-top py-2"><?= $no++ ?></td>

									<!-- 2. BERKAS (INVOICE + QT + QQ GABUNG JADI 1) -->
									<td class="align-top py-2" style="word-wrap: break-word;">
										<a href="<?= base_url('asuransi/invoice/view/' . $inv['id']) ?>" class="font-weight-bold text-primary d-block">
											<?= htmlspecialchars($inv['invoice_no']) ?>
										</a>
										<span class="text-muted font-monospace" style="font-size: 10.5px;">QT: <?= htmlspecialchars($inv['quotation_no']) ?></span>
										<?php if (!empty($inv['insured_name_qq'])): ?>
											<div class="text-warning font-weight-bold mt-1" style="font-size: 10px; line-height: 1.2;">
												QQ: <?= htmlspecialchars($inv['insured_name_qq']) ?>
											</div>
										<?php endif; ?>
									</td>

									<!-- 3. DUE DATE & STATUS AGING GABUNG JADI 1 -->
									<td class="align-top py-2">
										<div class="font-monospace text-dark font-weight-bold mb-1"><?= date('d M Y', $dueDate) ?></div>
										<?php if ($diffDays <= 0): ?>
											<span class="badge bg-success text-white font-weight-bold" style="font-size: 9.5px;">(<?= abs($diffDays) ?> hr lagi)</span>
										<?php elseif ($diffDays <= 30): ?>
											<span class="badge bg-warning text-white font-weight-bold" style="font-size: 9.5px;">OVERDUE <?= $diffDays ?> HARI</span>
										<?php elseif ($diffDays <= 60): ?>
											<span class="badge bg-orange text-white font-weight-bold" style="font-size: 9.5px;">OVERDUE <?= $diffDays ?> HARI</span>
										<?php else: ?>
											<span class="badge bg-danger text-white font-weight-bold" style="font-size: 9.5px;">OVERDUE KRITIS (<?= $diffDays ?> HARI)</span>
										<?php endif; ?>
									</td>

									<!-- 4. FINANSIAL RINGKAS (STACKED NUMBERS) -->
									<td class="text-right align-top py-2 font-monospace">
										<div class="text-muted small" style="font-size: 10px;">
											Total: <?= $curr ?> <?= number_format($inv['total_amount'], 2, ',', '.') ?>
										</div>
										<?php if ($inv['total_paid'] > 0): ?>
											<div class="text-success small" style="font-size: 10px;">
												Paid: -<?= $curr ?> <?= number_format($inv['total_paid'], 2, ',', '.') ?>
											</div>
										<?php endif; ?>
										<div class="font-weight-bold text-danger mt-1" style="font-size: 12px;">
											Sisa: <?= $curr ?> <?= number_format($inv['outstanding_amount'], 2, ',', '.') ?>
										</div>
									</td>

									<!-- 5. AKSI -->
									<td class="text-center align-middle py-2">
										<a href="<?= base_url('asuransi/invoice/view/' . $inv['id']) ?>" class="btn btn-sm btn-success text-white font-weight-bold px-2 py-1" style="font-size: 11px;">
											<?= tabler_icon('wallet') ?> Setor Kas
										</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>
