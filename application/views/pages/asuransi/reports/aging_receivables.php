<div class="page-header d-print-none">
	<div class="container-fluid">
		<h2 class="page-title">Laporan Piutang Klien</h2>
		<p class="text-muted mb-0">Monitoring Jatuh Tempo Piutang (Current, 1-30, 31-60, 61-90, & >90 Hari)</p>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<!-- WIDGET TOP SUMMARY -->
		<div class="row row-cards mb-3">
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-primary">
					<div class="card-body">
						<div class="text-muted small">Total Piutang Berjalan</div>
						<div class="font-weight-bold h3 mb-0 text-primary">IDR <?= number_format($summary['total_outstanding'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-2">
				<div class="card card-sm border-success">
					<div class="card-body">
						<div class="text-muted small">Belum JT (Current)</div>
						<div class="font-weight-bold h4 mb-0 text-success">IDR <?= number_format($summary['current'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-2">
				<div class="card card-sm border-warning">
					<div class="card-body">
						<div class="text-muted small">1 - 30 Hari</div>
						<div class="font-weight-bold h4 mb-0 text-warning">IDR <?= number_format($summary['days_1_30'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-2">
				<div class="card card-sm border-orange">
					<div class="card-body">
						<div class="text-muted small">31 - 60 Hari</div>
						<div class="font-weight-bold h4 mb-0 text-orange">IDR <?= number_format($summary['days_31_60'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-danger">
					<div class="card-body">
						<div class="text-muted small">Overdue > 60 Hari</div>
						<div class="font-weight-bold h4 mb-0 text-danger">IDR <?= number_format($summary['days_61_90'] + $summary['days_over_90'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
		</div>

		<!-- TABEL DATA AGEING -->
		<div class="card">
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-bordered table-hover small">
					<thead class="thead-light text-uppercase text-center">
						<tr>
							<th width="30">No</th>
							<th>No. Invoice / Klien</th>
							<th>Jatuh Tempo</th>
							<th>Total Tagihan</th>
							<th>Terbayar</th>
							<th class="bg-light-success">Belum JT</th>
							<th class="bg-light-warning">1-30 Hari</th>
							<th class="bg-light-orange">31-60 Hari</th>
							<th class="bg-light-danger">61-90 Hari</th>
							<th class="bg-danger text-white">> 90 Hari</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
							<tr>
								<td colspan="10" class="text-center text-muted py-4">Tidak ada tunggakan piutang klien. Semua invoice dalam kondisi lancar/lunas!</td>
							</tr>
						<?php else: ?>
							<?php $no = 1;
							foreach ($reports as $r): ?>
								<tr>
									<td class="text-center"><?= $no++ ?></td>
									<td>
										<div class="font-weight-bold"><?= htmlspecialchars($r['invoice_no']) ?></div>
										<div class="text-muted"><?= htmlspecialchars($r['client_name']) ?></div>
									</td>
									<td class="text-center font-weight-bold text-danger"><?= date('d/m/Y', strtotime($r['due_date'])) ?></td>
									<td class="text-right"><?= number_format($r['total_amount'], 2, ',', '.') ?></td>
									<td class="text-right text-success"><?= number_format($r['total_paid'], 2, ',', '.') ?></td>
									<td class="text-right font-weight-bold text-success"><?= $r['current_amount'] > 0 ? number_format($r['current_amount'], 2, ',', '.') : '—' ?></td>
									<td class="text-right font-weight-bold text-warning"><?= $r['days_1_30'] > 0 ? number_format($r['days_1_30'], 2, ',', '.') : '—' ?></td>
									<td class="text-right font-weight-bold text-orange"><?= $r['days_31_60'] > 0 ? number_format($r['days_31_60'], 2, ',', '.') : '—' ?></td>
									<td class="text-right font-weight-bold text-danger"><?= $r['days_61_90'] > 0 ? number_format($r['days_61_90'], 2, ',', '.') : '—' ?></td>
									<td class="text-right font-weight-bold text-danger bg-light-danger"><?= $r['days_over_90'] > 0 ? number_format($r['days_over_90'], 2, ',', '.') : '—' ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>
