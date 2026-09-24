<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row align-items-center">
			<div class="col">
				<h2 class="page-title">Laporan Pendapatan Lain (Fee Base & Referral)</h2>
				<p class="text-muted mb-0">Rekapitulasi penerimaan Additional Fee, Fee Base, dan potongan Referral/Cashback</p>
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
				<form action="<?= base_url('asuransi/report_finance/fee_base') ?>" method="GET">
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
				<div class="card card-sm border-success">
					<div class="card-body">
						<div class="text-muted small">Total Additional Fee</div>
						<div class="font-weight-bold h3 mb-0 text-success">IDR <?= number_format($summary['total_additional_fee'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-info">
					<div class="card-body">
						<div class="text-muted small">Total Fee Base Management</div>
						<div class="font-weight-bold h3 mb-0 text-info">IDR <?= number_format($summary['total_fee_base'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-danger">
					<div class="card-body">
						<div class="text-muted small">Total Referral / Cashback</div>
						<div class="font-weight-bold h3 mb-0 text-danger">IDR <?= number_format($summary['total_cashback'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
			<div class="col-sm-6 col-lg-3">
				<div class="card card-sm border-primary">
					<div class="card-body">
						<div class="text-muted small">Net Income Pendapatan Lain</div>
						<div class="font-weight-bold h3 mb-0 text-primary">IDR <?= number_format($summary['net_income'], 2, ',', '.') ?></div>
					</div>
				</div>
			</div>
		</div>

		<!-- TABEL DATA FEE BASE -->
		<div class="card">
			<div class="table-responsive">
				<table class="table card-table table-vcenter table-bordered table-hover small mb-0">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="30" class="text-center">No</th>
							<th>No. Invoice / Tgl</th>
							<th>No. Quotation</th>
							<th>Klien / Debtors</th>
							<th class="text-right">Additional Fee (+)</th>
							<th class="text-right">Fee Base (+)</th>
							<th class="text-right">Referral Fee (-)</th>
							<th class="text-right">Bersih (Net)</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($reports)): ?>
							<tr>
								<td colspan="8" class="text-center text-muted py-4">Tidak ada catatan transaksi pendapatan fee base / referral pada periode ini.</td>
							</tr>
						<?php else: ?>
							<?php $no = 1;
							foreach ($reports as $r):
								$rowNet = ((float)$r['additional_fee'] + (float)$r['fee_base']) - (float)$r['cashback'];
							?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td>
										<div class="font-weight-bold"><?= htmlspecialchars($r['invoice_no']) ?></div>
										<div class="text-muted small"><?= date('d/m/Y', strtotime($r['invoice_date'])) ?></div>
									</td>
									<td><?= htmlspecialchars($r['quotation_no']) ?></td>
									<td><?= htmlspecialchars($r['client_name']) ?></td>
									<td class="text-right text-success">IDR <?= number_format($r['additional_fee'], 2, ',', '.') ?></td>
									<td class="text-right text-info">IDR <?= number_format($r['fee_base'], 2, ',', '.') ?></td>
									<td class="text-right text-danger">IDR <?= number_format($r['cashback'], 2, ',', '.') ?></td>
									<td class="text-right font-weight-bold text-primary">IDR <?= number_format($rowNet, 2, ',', '.') ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>
