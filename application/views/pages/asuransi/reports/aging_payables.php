<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row align-items-center">
			<div class="col">
				<h2 class="page-title">Laporan Utang Premi</h2>
				<p class="text-muted mb-0">Daftar kewajiban pelunasan premi ke asuransi (Klien Lunas / Pending Settlement)</p>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<button type="button" onclick="window.print();" class="btn btn-outline-secondary font-weight-bold me-2">
					<i class="fe fe-printer me-1"></i> Cetak Laporan
				</button>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<!-- WIDGET SUMMARY -->
		<div class="row row-cards mb-3">
			<div class="col-sm-6 col-lg-4">
				<div class="card card-sm border-warning">
					<div class="card-body">
						<div class="row align-items-center">
							<div class="col-auto">
								<span class="bg-warning text-dark circle p-2"><i class="fe fe-dollar-sign"></i></span>
							</div>
							<div class="col">
								<div class="text-muted small">Total Kewajiban Utang Premi (Net Payable)</div>
								<div class="font-weight-bold h3 mb-0 text-dark">IDR <?= number_format($totalPayable, 2, ',', '.') ?></div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-4">
				<div class="card card-sm border-info">
					<div class="card-body">
						<div class="row align-items-center">
							<div class="col-auto">
								<span class="bg-info text-white circle p-2"><i class="fe fe-file-text"></i></span>
							</div>
							<div class="col">
								<div class="text-muted small">Jumlah Transaksi Antrean Settlement</div>
								<div class="font-weight-bold h3 mb-0 text-info"><?= count($reports) ?> Invoice</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- TABEL UTAMA UTANG PREMI -->
		<div class="card">
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-bordered table-hover small mb-0">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="30" class="text-center">No</th>
							<th>No. Invoice / Tanggal</th>
							<th>Penanggung</th>
							<th>Klien</th>
							<th class="text-right">Gross Premium</th>
							<th class="text-right">Komisi Broker (%)</th>
							<th class="text-right">Estimasi Net Settlement</th>
							<th class="text-center">Lama Antrean (Hari)</th>
							<th width="100" class="text-center">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
							<tr>
								<td colspan="9" class="text-center text-muted py-4">
									<i class="fe fe-check-circle text-success mb-2 display-6 d-block"></i>
									Tidak ada antrean utang premi asuransi. Seluruh tagihan klien yang lunas telah disetor ke asuransi!
								</td>
							</tr>
						<?php else: ?>
							<?php $no = 1;
							foreach ($reports as $p): ?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td>
										<div class="font-weight-bold"><?= htmlspecialchars($p['invoice_no']) ?></div>
										<div class="text-muted small">Ref: <?= htmlspecialchars($p['quotation_no']) ?></div>
										<div class="text-muted" style="font-size: 85%;">Tgl: <?= date('d/m/Y', strtotime($p['invoice_date'])) ?></div>
									</td>
									<td><strong class="text-uppercase text-dark"><?= htmlspecialchars($p['insurer_name']) ?></strong></td>
									<td><?= htmlspecialchars($p['client_name']) ?></td>
									<td class="text-right">IDR <?= number_format($p['total_premium_gross'], 2, ',', '.') ?></td>
									<td class="text-right"><?= number_format($p['brokerage_fee_percentage'], 2, ',', '.') ?>%</td>
									<td class="text-right font-weight-bold text-primary">IDR <?= number_format($p['net_payable'], 2, ',', '.') ?></td>
									<td class="text-center font-weight-bold">
										<?php if ($p['holding_days'] > 30): ?>
											<span class="badge bg-danger text-white"><?= $p['holding_days'] ?> Hari</span>
										<?php elseif ($p['holding_days'] > 14): ?>
											<span class="badge bg-warning text-dark"><?= $p['holding_days'] ?> Hari</span>
										<?php else: ?>
											<span class="badge bg-success text-white"><?= $p['holding_days'] ?> Hari</span>
										<?php endif; ?>
									</td>
									<td class="text-center">
										<a href="<?= base_url('asuransi/invoice/view/' . $p['invoice_id']) ?>" class="btn btn-sm btn-warning font-weight-bold shadow-sm">
											Settlement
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
