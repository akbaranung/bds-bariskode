<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row align-items-center">
			<div class="col">
				<h2 class="page-title">Laporan Produksi Premi & Pendapatan Komisi</h2>
				<p class="text-muted mb-0">Rekapitulasi omset premi kotor, komisi pialang, dan perkiraan PPh 23 per periode</p>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<button type="button" onclick="window.print();" class="btn btn-outline-secondary font-weight-bold">
					<i class="fe fe-printer me-1"></i> Cetak Laporan
				</button>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<!-- FILTER TANGGAL -->
		<div class="card mb-3 d-print-none">
			<div class="card-body">
				<form action="<?= base_url('asuransi/report_finance/production') ?>" method="GET">
					<div class="row g-2 align-items-center">
						<div class="col-md-4">
							<label class="form-label small font-weight-bold">Dari Tanggal</label>
							<input type="date" name="from_date" class="form-control form-control-sm" value="<?= htmlspecialchars($fromDate) ?>">
						</div>
						<div class="col-md-4">
							<label class="form-label small font-weight-bold">Sampai Tanggal</label>
							<input type="date" name="to_date" class="form-control form-control-sm" value="<?= htmlspecialchars($toDate) ?>">
						</div>
						<div class="col-md-4 mt-4">
							<button type="submit" class="btn btn-sm btn-primary w-100">
								<i class="fe fe-filter me-1"></i> Filter Laporan
							</button>
						</div>
					</div>
				</form>
			</div>
		</div>

		<!-- WIDGET SUMMARY -->
		<div class="row row-cards mb-3">
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-primary">
					<div class="card-body">
						<div class="text-muted small">Total Premi Kotor (Gross)</div>
						<div class="font-weight-bold h3 mb-0 text-primary">IDR <?= number_format($summary['total_gross_premium'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-success">
					<div class="card-body">
						<div class="text-muted small">Total Gross Brokerage</div>
						<div class="font-weight-bold h3 mb-0 text-success">IDR <?= number_format($summary['total_gross_brok'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-warning">
					<div class="card-body">
						<div class="text-muted small">Estimasi PPh 23 (2%)</div>
						<div class="font-weight-bold h3 mb-0 text-warning">IDR <?= number_format($summary['total_pph23'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-info">
					<div class="card-body">
						<div class="text-muted small">Pendapatan Komisi Net</div>
						<div class="font-weight-bold h3 mb-0 text-info">IDR <?= number_format($summary['total_net_brok'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
		</div>

		<!-- TABEL DATA PRODUKSI -->
		<div class="card">
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-bordered table-hover small mb-0">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="30" class="text-center">No</th>
							<th>Tgl / No. Invoice</th>
							<th>Nasabah</th>
							<th>Asuransi</th>
							<th class="text-right">Gross Premium</th>
							<th class="text-right">Komisi (%)</th>
							<th class="text-right">Gross Brokerage</th>
							<th class="text-right">PPh 23 (2%)</th>
							<th class="text-right">Net Brokerage</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
							<tr>
								<td colspan="9" class="text-center text-muted py-4">Tidak ada data produksi transaksi pada periode tanggal ini.</td>
							</tr>
						<?php else: ?>
							<?php $no = 1;
							foreach ($reports as $r): ?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td>
										<div class="font-weight-bold"><?= htmlspecialchars($r['invoice_no']) ?></div>
										<div class="text-muted small"><?= date('d/m/Y', strtotime($r['invoice_date'])) ?></div>
									</td>
									<td><?= htmlspecialchars($r['client_name']) ?></td>
									<td>
										<div class="font-weight-bold text-dark"><?= htmlspecialchars($r['insurer_name']) ?></div>
										<div class="text-muted small"><?= htmlspecialchars($r['type_of_cover']) ?></div>
									</td>
									<td class="text-right">IDR <?= number_format($r['total_premium_gross'], 2, ',', '.') ?></td>
									<td class="text-right"><?= number_format($r['brokerage_fee_percentage'], 2, ',', '.') ?>%</td>
									<td class="text-right text-success font-weight-bold">IDR <?= number_format($r['gross_brokerage'], 2, ',', '.') ?></td>
									<td class="text-right text-warning">IDR <?= number_format($r['pph23_amount'], 2, ',', '.') ?></td>
									<td class="text-right text-primary font-weight-bold">IDR <?= number_format($r['net_brokerage'], 2, ',', '.') ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>
