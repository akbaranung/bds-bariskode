<div class="page-header d-print-none">
	<div class="container-fluid">
		<h2 class="page-title">Laporan Produksi per Jenis Asuransi (Type of Cover)</h2>
		<p class="text-muted mb-0">Agregasi perolehan premi kotor dan perkiraan komisi berdasarkan jenis jaminan polis</p>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<div class="card mb-3">
			<div class="card-body">
				<form action="<?= base_url('asuransi/report_finance/by_cover_type') ?>" method="GET">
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
							<button type="submit" class="btn btn-sm btn-primary w-100">Filter Laporan</button>
						</div>
					</div>
				</form>
			</div>
		</div>

		<div class="card">
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-bordered table-hover small mb-0">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="30" class="text-center">No</th>
							<th>Jenis Asuransi (Type of Cover)</th>
							<th class="text-center">Jumlah Invoice</th>
							<th class="text-right">Total Premi Kotor (Gross)</th>
							<th class="text-right">Rata-rata Komisi (%)</th>
							<th class="text-right">Estimasi Gross Komisi</th>
							<th class="text-right">Estimasi Net Komisi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
							<tr>
								<td colspan="7" class="text-center text-muted py-4">Tidak ada data transaksi produksi untuk periode ini.</td>
							</tr>
						<?php else: ?>
							<?php $no = 1;
							foreach ($reports as $r): ?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td><strong class="text-primary text-uppercase"><?= htmlspecialchars($r['type_of_cover']) ?></strong></td>
									<td class="text-center font-weight-bold"><?= number_format($r['total_policies']) ?> Polis</td>
									<td class="text-right font-weight-bold">IDR <?= number_format($r['total_gross_premium'], 2, ',', '.') ?></td>
									<td class="text-right"><?= number_format($r['avg_brokerage_pct'], 2, ',', '.') ?>%</td>
									<td class="text-right text-success">IDR <?= number_format($r['estimated_brokerage'], 2, ',', '.') ?></td>
									<td class="text-right font-weight-bold text-primary">IDR <?= number_format($r['estimated_net_brok'], 2, ',', '.') ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>
