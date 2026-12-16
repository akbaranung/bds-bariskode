<!-- asuransi/invoice/view.php -->
<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| VIEW DATA PREPARATION
|--------------------------------------------------------------------------
*/
$invoice       = $invoice ?? [];
$currency      = $invoice['currency'] ?? 'IDR';
$invoiceStatus = strtolower((string)($invoice['status'] ?? ''));

// STATUS INVOICE BADGE & ICON
if ($invoiceStatus === 'paid') {
	$invoiceStatusLabel = 'LUNAS';
	$invoiceStatusClass = 'bg-success-light text-white';
	$invoiceStatusIcon  = 'fe-check-circle';
} elseif ($invoiceStatus === 'partially_paid') {
	$invoiceStatusLabel = 'SEBAGIAN';
	$invoiceStatusClass = 'bg-warning-light text-white';
	$invoiceStatusIcon  = 'fe-clock';
} elseif ($invoiceStatus === 'unpaid') {
	$invoiceStatusLabel = 'BELUM BAYAR';
	$invoiceStatusClass = 'bg-danger-light text-white';
	$invoiceStatusIcon  = 'fe-alert-circle';
} else {
	$invoiceStatusLabel = strtoupper($invoiceStatus ?: 'DRAFT');
	$invoiceStatusClass = 'bg-secondary-light text-white';
	$invoiceStatusIcon  = 'fe-file-text';
}

// PAYMENT STATUS
$totalPaid   = (float)($totalPaid ?? 0);
$outstanding = (float)($outstanding ?? 0);

if ($totalPaid > 0 && $outstanding > 0) {
	$paymentStatusLabel = 'Dibayar Sebagian';
	$paymentStatusClass = 'text-warning';
} elseif ($outstanding <= 0) {
	$paymentStatusLabel = 'Lunas Mutlak';
	$paymentStatusClass = 'text-success';
} else {
	$paymentStatusLabel = 'Belum Ada Pembayaran';
	$paymentStatusClass = 'text-danger';
}

// SAFE DEFAULTS
$aoName           = $aoName ?? '-';
$currTerm         = (int)($currTerm ?? 1);
$totalTerms       = (int)($totalTerms ?? 1);
$dueDate          = $dueDate ?? null;
$daysLeft         = $daysLeft ?? null;
$brokeragePct     = (float)($brokeragePct ?? 0);
$payments         = $payments ?? [];
$co_insurers      = $co_insurers ?? [];
$co_insurer_banks = $co_insurer_banks ?? [];
$co_settlements   = $co_settlements ?? [];
$master_banks     = $master_banks ?? [];
$insurer_banks    = $insurer_banks ?? [];
$disbursement     = $disbursement ?? null;
$isCoInsurance    = (bool)($isCoInsurance ?? false);
$userRole         = $userRole ?? '';
$flashError       = $flash_error ?? null;
$flashSuccess     = $flash_success ?? null;
$csrfName         = $csrf_name ?? '';
$csrfHash         = $csrf_hash ?? '';
$reviewChecks     = $reviewChecks ?? [];
$reviewPassed     = (bool)($reviewPassed ?? false);

// UI HELPERS
$totalAmount  = (float)($invoice['total_amount'] ?? 0);
$paidPercent  = $totalAmount > 0 ? (int)min(100, round(($totalPaid / $totalAmount) * 100)) : 0;

$canRecordPayment = $invoiceStatus !== 'draft' && $invoiceStatus !== 'paid' && in_array($userRole, ['superadmin', 'finance']);
$canSettleInsurer = $invoiceStatus === 'paid' && empty($disbursement) && in_array($userRole, ['superadmin', 'finance']);

function money($v)
{
	return number_format((float)$v, 0, ',', '.');
}
function money2($v)
{
	return number_format((float)$v, 2, ',', '.');
}
?>

<div class="container-fluid">
	<div class="row justify-content-center">
		<div class="col-12">

			<!-- BREADCRUMB & HEADER ACTION BAR -->
			<div class="row align-items-center my-3 d-print-none">
				<div class="col">
					<nav aria-label="breadcrumb">
						<ol class="breadcrumb bg-transparent p-0 mb-1">
							<li class="breadcrumb-item"><a href="<?= base_url('asuransi/invoice') ?>">Invoice Pialang</a></li>
							<li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($invoice['invoice_no'] ?? '-') ?></li>
						</ol>
					</nav>
					<h2 class="h3 page-title mb-0">Detail Invoice</h2>
				</div>
				<div class="col-auto">
					<div class="btn-list d-flex align-items-center" style="gap: 8px;">
						<?php if ($canRecordPayment): ?>
							<button type="button" class="btn btn-success text-white" data-toggle="modal" data-target="#modal-payment">
								<i class="fe fe-dollar-sign fe-16 mr-1"></i> Catat Pembayaran
							</button>
						<?php endif; ?>

						<?php if ($canSettleInsurer): ?>
							<button type="button" class="btn btn-warning text-dark font-weight-bold" data-toggle="modal" data-target="#modal-pay-insurer">
								<i class="fe fe-briefcase fe-16 mr-1"></i> Pelunasan Asuransi
							</button>
						<?php endif; ?>

						<!-- TOMBOL CANCEL INVOICE (KHUSUS SUPERADMIN & FINANCE) -->
						<?php if ($invoice['status'] !== 'paid' && $invoice['status'] !== 'cancelled' && in_array($userRole, ['superadmin', 'finance'])): ?>
							<button type="button" class="btn btn-outline-danger ms-2" data-toggle="modal" data-target="#modal-cancel-invoice">
								<?= tabler_icon('x') ?> Batalkan Invoice
							</button>
						<?php endif; ?>


						<!-- TOMBOL UPDATE POLIS -->
						<button type="button" class="btn btn-outline-primary ms-2" data-toggle="modal" data-target="#modal-update-policy">
							<?= tabler_icon('file-text') ?> Update No. Polis
						</button>

						<div class="dropdown">
							<button class="btn btn-outline-primary dropdown-toggle" type="button" id="dropdownMenuDoc" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
								<i class="fe fe-printer fe-16 mr-1"></i> Dokumen
							</button>
							<div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuDoc">
								<form action="<?= base_url('asuransi/invoice/print_pdf/' . (int)$invoice['id']) ?>" method="GET" target="_blank" class="m-0">
									<input type="hidden" name="show_installments" value="1">
									<button type="submit" class="dropdown-item"><i class="fe fe-file-text mr-2"></i> Cetak PDF Invoice</button>
								</form>
								<?php if ($totalTerms > 1): ?>
									<a href="<?= base_url('asuransi/invoice/print_combined_pdf/' . (int)$invoice['quotation_id']) ?>" target="_blank" class="dropdown-item">
										<i class="fe fe-layers mr-2"></i> PDF Gabungan Semua Termin
									</a>
								<?php endif; ?>
								<?php if ($invoiceStatus === 'paid'): ?>
									<div class="dropdown-divider"></div>
									<a href="<?= base_url('asuransi/invoice/print_remittance_advice/' . (int)$invoice['id']) ?>" target="_blank" class="dropdown-item">
										<i class="fe fe-check-square mr-2"></i> Remittance Advice
									</a>
									<?php if ($disbursement): ?>
										<a href="<?= base_url('asuransi/invoice/print_payable_note/' . (int)$invoice['id']) ?>" target="_blank" class="dropdown-item">
											<i class="fe fe-file-check mr-2"></i> Nota Pembayaran Asuransi
										</a>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>

						<a href="<?= base_url('asuransi/invoice') ?>" class="btn btn-secondary">
							<i class="fe fe-arrow-left fe-16 mr-1"></i> Kembali
						</a>
					</div>
				</div>
			</div>

			<!-- FLASH MESSAGES -->
			<?php if ($flashError): ?>
				<div class="alert alert-danger alert-dismissible fade show" role="alert">
					<i class="fe fe-alert-circle mr-2"></i> <?= htmlspecialchars($flashError) ?>
					<button type="button" class="close" data-dismiss="alert" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
			<?php endif; ?>

			<?php if ($flashSuccess): ?>
				<div class="alert alert-success alert-dismissible fade show" role="alert">
					<i class="fe fe-check-circle mr-2"></i> <?= htmlspecialchars($flashSuccess) ?>
					<button type="button" class="close" data-dismiss="alert" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
			<?php endif; ?>

			<!-- REVIEW CARD FOR DRAFT -->
			<?php if ($invoiceStatus === 'draft' && in_array($userRole, ['superadmin', 'finance'])): ?>
				<div class="card border-primary mb-4 shadow-sm">
					<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
						<span class="font-weight-bold"><i class="fe fe-clipboard mr-2"></i> Pemeriksaan & Penerbitan Invoice</span>
						<?php if ($reviewPassed): ?>
							<span class="badge badge-success text-white px-2 py-1"><i class="fe fe-check"></i> SIAP DITERBITKAN</span>
						<?php else: ?>
							<span class="badge badge-danger text-white px-2 py-1"><i class="fe fe-x-circle"></i> PERLU PEMERIKSAAN</span>
						<?php endif; ?>
					</div>
					<div class="card-body">
						<div class="row align-items-center">
							<div class="col-lg-8">
								<div class="row">
									<?php if (!empty($reviewChecks)): foreach ($reviewChecks as $check): ?>
											<div class="col-md-6 mb-2">
												<div class="d-flex align-items-center">
													<i class="fe <?= !empty($check['ok']) ? 'fe-check-circle text-success' : 'fe-alert-circle text-danger' ?> mr-2"></i>
													<span class="small text-dark"><?= htmlspecialchars($check['label'] ?? '') ?></span>
												</div>
											</div>
										<?php endforeach;
									else: ?>
										<div class="col-12 text-muted small">Belum ada data pemeriksaan.</div>
									<?php endif; ?>
								</div>
							</div>
							<div class="col-lg-4 text-lg-right mt-3 mt-lg-0 border-left-lg">
								<a href="<?= base_url('asuransi/invoice/approve_single/' . (int)$invoice['id']) ?>" class="btn btn-primary font-weight-bold">
									<i class="fe fe-eye mr-1"></i> Review & Terbitkan Invoice
								</a>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<!-- HERO BANNER CARD -->
			<div class="card shadow-sm mb-4">
				<div class="card-body">
					<div class="row align-items-center">
						<div class="col-md-8 mb-3 mb-md-0">
							<div class="d-flex align-items-center">
								<div class="circle circle-md bg-primary mr-3 text-white">
									<i class="fe fe-file-text fe-24"></i>
								</div>
								<div>
									<div class="text-uppercase small text-muted font-weight-bold mb-1">Invoice Pialang Asuransi</div>
									<h2 class="mb-0 font-weight-bold text-dark"><?= htmlspecialchars($invoice['invoice_no'] ?? '-') ?></h2>
									<div class="text-muted small mt-1">
										Ref. Quotation: <strong class="text-dark"><?= htmlspecialchars($invoice['quotation_no'] ?? '-') ?></strong>
										<span class="mx-2">•</span>
										Tgl Invoice: <strong class="text-dark"><?= !empty($invoice['invoice_date']) ? date('d M Y', strtotime($invoice['invoice_date'])) : '-' ?></strong>
									</div>
								</div>
							</div>
						</div>
						<div class="col-md-4 text-md-right">
							<span class="badge badge-pill <?= $invoiceStatusClass ?> font-weight-bold px-3 py-2 mr-1">
								<i class="fe <?= $invoiceStatusIcon ?> mr-1"></i> <?= $invoiceStatusLabel ?>
							</span>
							<span class="badge badge-pill bg-purple-light text-purple font-weight-bold px-3 py-2">
								<i class="fe fe-calendar mr-1"></i> Termin <?= $currTerm ?> / <?= $totalTerms ?>
							</span>
						</div>
					</div>

					<!-- Progress Bar -->
					<div class="mt-4 pt-2 border-top">
						<div class="d-flex justify-content-between align-items-center mb-1">
							<span class="small font-weight-bold text-muted">Progres Pelunasan Tagihan</span>
							<span class="small font-weight-bold <?= $outstanding <= 0 ? 'text-success' : 'text-primary' ?>"><?= $paidPercent ?>%</span>
						</div>
						<div class="progress progress-sm" style="height: 6px;">
							<div class="progress-bar <?= $outstanding <= 0 ? 'bg-success' : 'bg-primary' ?>" role="progressbar" style="width: <?= $paidPercent ?>%" aria-valuenow="<?= $paidPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
						</div>
					</div>
				</div>
			</div>

			<!-- METRIC METRIC / FINANCIAL SUMMARY -->
			<div class="row mb-4">
				<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<div class="row align-items-center">
								<div class="col">
									<span class="h6 mb-0 text-muted uppercase">Total Invoice</span>
									<h3 class="font-weight-bold mb-0 mt-2"><?= htmlspecialchars($currency) ?> <?= money($totalAmount) ?></h3>
								</div>
								<div class="col-auto">
									<span class="circle circle-md bg-light text-primary"><i class="fe fe-file-text fe-18"></i></span>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<div class="row align-items-center">
								<div class="col">
									<span class="h6 mb-0 text-muted uppercase">Dana Masuk</span>
									<h3 class="font-weight-bold mb-0 mt-2 text-success"><?= htmlspecialchars($currency) ?> <?= money($totalPaid) ?></h3>
								</div>
								<div class="col-auto">
									<span class="circle circle-md bg-light text-success"><i class="fe fe-check-circle fe-18"></i></span>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<div class="row align-items-center">
								<div class="col">
									<span class="h6 mb-0 text-muted uppercase">Outstanding</span>
									<h3 class="font-weight-bold mb-0 mt-2 <?= $outstanding <= 0 ? 'text-success' : 'text-danger' ?>">
										<?= htmlspecialchars($currency) ?> <?= money($outstanding) ?>
									</h3>
								</div>
								<div class="col-auto">
									<span class="circle circle-md bg-light <?= $outstanding <= 0 ? 'text-success' : 'text-danger' ?>">
										<i class="fe <?= $outstanding <= 0 ? 'fe-check-circle' : 'fe-alert-circle' ?> fe-18"></i>
									</span>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<div class="row align-items-center">
								<div class="col">
									<span class="h6 mb-0 text-muted uppercase">Jatuh Tempo</span>
									<h4 class="font-weight-bold mb-0 mt-2"><?= $dueDate ? date('d M Y', $dueDate) : '-' ?></h4>
									<?php if ($invoiceStatus !== 'paid' && $daysLeft !== null): ?>
										<span class="small <?= $daysLeft < 0 ? 'text-danger font-weight-bold' : 'text-warning' ?>">
											<?= $daysLeft < 0 ? 'Overdue ' . abs($daysLeft) . ' hari' : $daysLeft . ' hari lagi' ?>
										</span>
									<?php elseif ($invoiceStatus === 'paid'): ?>
										<span class="small text-success font-weight-bold">Lunas Mutlak</span>
									<?php endif; ?>
								</div>
								<div class="col-auto">
									<span class="circle circle-md bg-light text-warning"><i class="fe fe-calendar fe-18"></i></span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- AGING ALERT BANNER -->
			<?php if ($invoiceStatus !== 'paid'): ?>
				<?php if ($daysLeft !== null && $daysLeft >= 0): ?>
					<div class="alert alert-warning shadow-sm mb-4" role="alert">
						<div class="d-flex align-items-center">
							<i class="fe fe-alert-triangle fe-20 mr-2"></i>
							<div>
								<strong>Batas Waktu Pembayaran:</strong> Batas pelunasan CBC nasabah jatuh pada <strong><?= $dueDate ? date('d M Y', $dueDate) : '-' ?></strong> (Tersisa <strong><?= $daysLeft ?> hari kalender</strong>).
							</div>
						</div>
					</div>
				<?php elseif ($daysLeft !== null && $daysLeft < 0): ?>
					<div class="alert alert-danger shadow-sm mb-4" role="alert">
						<div class="d-flex align-items-center">
							<i class="fe fe-slash fe-20 mr-2"></i>
							<div>
								<strong>PERINGATAN OVERDUE:</strong> Masa penagihan invoice ini telah melewati batas waktu hingga <strong><?= abs($daysLeft) ?> hari</strong>. Harap lakukan penagihan segera.
							</div>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<!-- INFORMATION PLACEMENT CARD -->
			<div class="card shadow-sm mb-4">
				<div class="card-header bg-white border-bottom">
					<h5 class="card-title mb-0 font-weight-bold text-dark"><i class="fe fe-briefcase mr-2 text-primary"></i> Informasi Penempatan & Polis</h5>
				</div>
				<div class="card-body">
					<div class="row">
						<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
							<span class="text-uppercase small text-muted d-block mb-1">Client / Debitur</span>
							<strong class="text-dark d-block"><?= htmlspecialchars($invoice['client_name'] ?? '-') ?></strong>
							<?php if (!empty($invoice['client_address'])): ?>
								<small class="text-muted d-block mt-1"><?= nl2br(htmlspecialchars($invoice['client_address'])) ?></small>
							<?php endif; ?>
						</div>
						<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
							<span class="text-uppercase small text-muted d-block mb-1">QQ / Tertanggung</span>
							<?php if (!empty($invoice['insured_name_qq'])): ?>
								<strong class="text-primary d-block"><?= htmlspecialchars($invoice['insured_name_qq']) ?></strong>
							<?php else: ?>
								<span class="text-muted small">Tidak tersedia</span>
							<?php endif; ?>
							<?php if (!empty($invoice['insured_address_qq'])): ?>
								<small class="text-muted d-block mt-1"><?= nl2br(htmlspecialchars($invoice['insured_address_qq'])) ?></small>
							<?php endif; ?>
						</div>
						<div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
							<span class="text-uppercase small text-muted d-block mb-1">Account Officer (AO)</span>
							<strong class="text-dark d-block"><?= htmlspecialchars($aoName) ?></strong>
							<small class="text-muted">PIC Penanganan Client</small>
						</div>
						<div class="col-md-6 col-xl-3">
							<span class="text-uppercase small text-muted d-block mb-1">Perusahaan Asuransi</span>
							<strong class="text-dark d-block"><?= htmlspecialchars($invoice['insurer_name'] ?? '-') ?></strong>
							<?php if (!empty($invoice['type_of_cover'])): ?>
								<span class="badge badge-light text-primary mt-1"><?= htmlspecialchars($invoice['type_of_cover']) ?></span>
								<?php if (!empty($flexas)): ?>
									<span class="badge badge-warning mt-1"><?= htmlspecialchars($flexas) ?></span>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
					<hr class="my-3">
					<div class="row text-muted small">
						<div class="col-md-4 mb-2 mb-md-0">
							<span>No. Quotation:</span> <strong class="text-dark"><?= htmlspecialchars($invoice['quotation_no'] ?? '-') ?></strong>
						</div>
						<div class="col-md-4 mb-2 mb-md-0">
							<span>No. Polis / Cover Note:</span>
							<strong class="text-dark"><?= !empty($invoice['policy_no']) ? htmlspecialchars($invoice['policy_no']) : 'Belum tersedia' ?></strong>
						</div>
						<div class="col-md-4">
							<span>Masa Pertanggungan:</span>
							<strong class="text-dark">
								<?php if (!empty($invoice['period_start']) && !empty($invoice['period_end'])): ?>
									<?= date('d M Y', strtotime($invoice['period_start'])) ?> s/d <?= date('d M Y', strtotime($invoice['period_end'])) ?>
								<?php else: ?>
									Belum tersedia
								<?php endif; ?>
							</strong>
						</div>
					</div>
				</div>
			</div>

			<!-- MAIN LAYOUT GRID (LEFT 8 / RIGHT 4) -->
			<div class="row">

				<!-- LEFT COLUMN -->
				<div class="col-lg-8">

					<!-- FINANCIAL BREAKDOWN -->
					<div class="card shadow-sm mb-4">
						<div class="card-header bg-white">
							<h5 class="card-title mb-0 font-weight-bold"><i class="fe fe-dollar-sign mr-2 text-primary"></i> Rincian Finansial Invoice</h5>
						</div>
						<div class="card-body p-0">
							<ul class="list-group list-group-flush">
								<li class="list-group-item d-flex justify-content-between align-items-center py-3">
									<div>
										<strong class="d-block text-dark">Premi Pokok Jaminan Asuransi</strong>
										<small class="text-muted">Alokasi proporsional Termin <?= $currTerm ?></small>
									</div>
									<span class="font-weight-bold text-dark"><?= htmlspecialchars($currency) ?> <?= money2($invoice['total_premium_gross'] ?? 0) ?></span>
								</li>
								<li class="list-group-item d-flex justify-content-between align-items-center py-3">
									<span class="text-dark">Biaya Penerbitan Buku Polis & Administrasi</span>
									<span class="text-dark"><?= htmlspecialchars($currency) ?> <?= money2($invoice['policy_cost'] ?? 0) ?></span>
								</li>
								<li class="list-group-item d-flex justify-content-between align-items-center py-3">
									<span class="text-dark">Bea Meterai / Stamp Duty</span>
									<span class="text-dark"><?= htmlspecialchars($currency) ?> <?= money2($invoice['stamp_duty'] ?? 0) ?></span>
								</li>
								<li class="list-group-item d-flex justify-content-between align-items-center py-3 bg-light">
									<strong class="text-uppercase text-primary">Total Tagihan Termin</strong>
									<h4 class="mb-0 text-primary font-weight-bold"><?= htmlspecialchars($currency) ?> <?= money2($totalAmount) ?></h4>
								</li>
								<?php
								if ($invoice['fee_base'] > 0) {
								?>
									<li class="list-group-item d-flex justify-content-between align-items-center py-3">
										<span class="text-danger">Fee Base</span>
										<span class="text-danger"><?= htmlspecialchars($currency) ?> <?= money2($invoice['fee_base'] ?? 0) ?></span>
									</li>
								<?php
								} ?>
							</ul>
						</div>
					</div>

					<!-- CO-INSURANCE BREAKDOWN -->
					<div class="card shadow-sm mb-4">
						<div class="card-header bg-white d-flex justify-content-between align-items-center">
							<h5 class="card-title mb-0 font-weight-bold"><i class="fe fe-users mr-2 text-primary"></i> Breakdown Co-Insurance</h5>
							<div>
								<?php if ($isCoInsurance): ?>
									<span class="badge badge-purple px-2 py-1"><?= count($co_insurers) ?> Penanggung</span>
								<?php else: ?>
									<span class="badge badge-light text-primary px-2 py-1">Single Insurer</span>
								<?php endif; ?>
							</div>
						</div>
						<div class="card-body p-0">
							<div class="table-responsive">
								<table class="table table-borderless table-striped mb-0 small">
									<thead class="thead-light">
										<tr>
											<th>Penanggung</th>
											<th class="text-center">Peran</th>
											<th class="text-center">Share</th>
											<th class="text-right">Premi Kotor</th>
											<th class="text-right">Brokerage (&minus;)</th>
											<th class="text-right">Biaya Polis + Materai (+)</th>
											<th class="text-right">PPh 23 (+)</th>
											<th class="text-right">Est. Net Settlement</th>
										</tr>
									</thead>
									<tbody>
										<?php
										// Tooltip rincian biaya polis & materai
										$costTitle = function ($policy, $stamp) use ($currency) {
											return 'Biaya Polis: ' . $currency . ' ' . money2($policy) . ' | Materai: ' . $currency . ' ' . money2($stamp);
										};
										?>
										<?php if (!empty($co_insurers)):
											$sumSharePct = 0;
											$sumGross = 0;
											$sumBrokerage = 0;
											$sumPolicy = 0;
											$sumStamp = 0;
											$sumPph23 = 0;
											$sumNet = 0;
											foreach ($co_insurers as $co):
												$coId       = (int)($co['id'] ?? 0);
												$settlement = $co_settlements[$coId] ?? [];
												$sharePct   = (float)($settlement['share_percentage'] ?? $co['share_percentage'] ?? 0);
												$coGross    = (float)($settlement['gross'] ?? 0);
												$coBrok     = (float)($settlement['brokerage'] ?? 0);
												$coPolicy   = (float)($settlement['policy_cost'] ?? 0);
												$coStamp    = (float)($settlement['stamp_duty'] ?? 0);
												$coPph23    = (float)($settlement['pph23'] ?? 0);
												$coNet      = (float)($settlement['settlement'] ?? 0);
												$sumSharePct  += $sharePct;
												$sumGross     += $coGross;
												$sumBrokerage += $coBrok;
												$sumPolicy    += $coPolicy;
												$sumStamp     += $coStamp;
												$sumPph23     += $coPph23;
												$sumNet       += $coNet;
										?>
												<tr>
													<td class="font-weight-bold align-middle"><?= htmlspecialchars($co['insurer_name'] ?? '-') ?></td>
													<td class="text-center align-middle">
														<?php if (($co['type'] ?? '') === 'lead'): ?>
															<span class="badge badge-purple">LEADER</span>
														<?php else: ?>
															<span class="badge badge-secondary">MEMBER</span>
														<?php endif; ?>
													</td>
													<td class="text-center font-weight-bold align-middle"><?= number_format($sharePct, 2, ',', '.') ?>%</td>
													<td class="text-right align-middle"><?= htmlspecialchars($currency) ?> <?= money2($coGross) ?></td>
													<td class="text-right align-middle text-danger">- <?= htmlspecialchars($currency) ?> <?= money2($coBrok) ?></td>
													<td class="text-right align-middle">
														<?php if (($coPolicy + $coStamp) > 0): ?>
															<span title="<?= htmlspecialchars($costTitle($coPolicy, $coStamp)) ?>" data-toggle="tooltip"><?= htmlspecialchars($currency) ?> <?= money2($coPolicy + $coStamp) ?></span>
														<?php else: ?>
															<span class="text-muted">&mdash;</span>
														<?php endif; ?>
													</td>
													<td class="text-right align-middle"><?= htmlspecialchars($currency) ?> <?= money2($coPph23) ?></td>
													<td class="text-right font-weight-bold text-primary align-middle"><?= htmlspecialchars($currency) ?> <?= money2($coNet) ?></td>
												</tr>
											<?php endforeach; ?>
											<?php if ($isCoInsurance): ?>
												<tr class="font-weight-bold bg-light">
													<td colspan="2" class="text-right">TOTAL</td>
													<td class="text-center"><?= number_format($sumSharePct, 2, ',', '.') ?>%</td>
													<td class="text-right"><?= htmlspecialchars($currency) ?> <?= money2($sumGross) ?></td>
													<td class="text-right text-danger">- <?= htmlspecialchars($currency) ?> <?= money2($sumBrokerage) ?></td>
													<td class="text-right"><span title="<?= htmlspecialchars($costTitle($sumPolicy, $sumStamp)) ?>" data-toggle="tooltip"><?= htmlspecialchars($currency) ?> <?= money2($sumPolicy + $sumStamp) ?></span></td>
													<td class="text-right"><?= htmlspecialchars($currency) ?> <?= money2($sumPph23) ?></td>
													<td class="text-right text-primary"><?= htmlspecialchars($currency) ?> <?= money2($sumNet) ?></td>
												</tr>
											<?php endif; ?>
										<?php else:
											// Single insurer: komponen dari snapshot invoice; net = insurer_payable_amount (nominal yang dicairkan pay_insurer())
											$sGross    = (float)($invoice['total_premium_gross'] ?? 0);
											$sBrok     = (float)($invoice['brokerage_gross_amount'] ?? 0);
											$sPolicy   = (float)($invoice['policy_cost'] ?? 0);
											$sStamp    = (float)($invoice['stamp_duty'] ?? 0);
											$sPph23    = (float)($invoice['pph23_amount'] ?? 0);
											$singleSettlement = (float)($invoice['insurer_payable_amount'] ?? 0);
										?>
											<tr>
												<td class="font-weight-bold align-middle"><?= htmlspecialchars($invoice['insurer_name'] ?? '-') ?></td>
												<td class="text-center align-middle"><span class="badge badge-purple">SINGLE</span></td>
												<td class="text-center font-weight-bold align-middle">100,00%</td>
												<td class="text-right align-middle"><?= htmlspecialchars($currency) ?> <?= money2($sGross) ?></td>
												<td class="text-right align-middle text-danger">- <?= htmlspecialchars($currency) ?> <?= money2($sBrok) ?></td>
												<td class="text-right align-middle">
													<?php if (($sPolicy + $sStamp) > 0): ?>
														<span title="<?= htmlspecialchars($costTitle($sPolicy, $sStamp)) ?>" data-toggle="tooltip"><?= htmlspecialchars($currency) ?> <?= money2($sPolicy + $sStamp) ?></span>
													<?php else: ?>
														<span class="text-muted">&mdash;</span>
													<?php endif; ?>
												</td>
												<td class="text-right align-middle"><?= htmlspecialchars($currency) ?> <?= money2($sPph23) ?></td>
												<td class="text-right font-weight-bold text-primary align-middle"><?= htmlspecialchars($currency) ?> <?= money2($singleSettlement) ?></td>
											</tr>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
							<div class="px-3 py-2 border-top small text-muted">
								Net Settlement = Premi Kotor &minus; Brokerage + Biaya Polis &amp; Materai (hanya Leader) + PPh 23.
								Diskon klien tidak mengurangi bagian asuransi.
							</div>
						</div>
					</div>

				</div>

				<!-- RIGHT COLUMN -->
				<div class="col-lg-4">

					<!-- TIMELINE / LIFECYCLE TRACKER -->
					<div class="card shadow-sm mb-4">
						<div class="card-header bg-white">
							<h5 class="card-title mb-0 font-weight-bold"><i class="fe fe-activity mr-2 text-primary"></i> Status Transaksi</h5>
						</div>
						<div class="card-body">
							<div class="timeline">
								<div class="pb-3 border-left pl-3 position-relative mb-3">
									<i class="fe <?= $invoiceStatus === 'draft' ? 'fe-clock text-warning' : 'fe-check-circle text-success' ?> position-absolute" style="left: -9px; top: 0; background: #fff;"></i>
									<strong class="d-block text-dark">Invoice Diterbitkan</strong>
									<small class="<?= $invoiceStatus === 'draft' ? 'text-warning' : 'text-success' ?>">
										<?= $invoiceStatus === 'draft' ? 'Draft (Menunggu Penerbitan)' : 'Invoice Resmi Active' ?>
									</small>
								</div>
								<div class="pb-3 border-left pl-3 position-relative mb-3">
									<i class="fe <?= $outstanding <= 0 ? 'fe-check-circle text-success' : 'fe-clock text-warning' ?> position-absolute" style="left: -9px; top: 0; background: #fff;"></i>
									<strong class="d-block text-dark">Pembayaran Nasabah</strong>
									<small class="<?= $paymentStatusClass ?>"><?= htmlspecialchars($paymentStatusLabel) ?></small>
								</div>
								<div class="pb-3 border-left pl-3 position-relative mb-3">
									<i class="fe <?= $disbursement ? 'fe-check-circle text-success' : 'fe-circle text-muted' ?> position-absolute" style="left: -9px; top: 0; background: #fff;"></i>
									<strong class="d-block text-dark">Settlement Asuransi</strong>
									<small class="<?= $disbursement ? 'text-success' : 'text-muted' ?>">
										<?= $disbursement ? 'Sudah Dibayarkan' : 'Belum Diselesaikan' ?>
									</small>
								</div>
								<div class="pl-3 position-relative">
									<i class="fe fe-info text-muted position-absolute" style="left: -9px; top: 0; background: #fff;"></i>
									<strong class="d-block text-dark">Potongan PPh 23</strong>
									<small class="text-muted"><?= htmlspecialchars($currency) ?> <?= money2($invoice['pph23_amount'] ?? 0) ?></small>
								</div>
							</div>
						</div>
					</div>

					<!-- PAYMENT HISTORY LIST -->
					<div class="card shadow-sm mb-4">
						<div class="card-header bg-white">
							<h5 class="card-title mb-0 font-weight-bold"><i class="fe fe-list mr-2 text-primary"></i> Histori Pembayaran</h5>
						</div>
						<div class="card-body p-0" style="max-height: 380px; overflow-y: auto;">
							<?php if (empty($payments)): ?>
								<div class="text-center py-4 text-muted">
									<i class="fe fe-inbox fe-24 d-block mb-1"></i>
									<small>Belum ada data mutasi pembayaran masuk.</small>
								</div>
							<?php else: ?>
								<ul class="list-group list-group-flush">
									<?php foreach ($payments as $p): ?>
										<li class="list-group-item py-3">
											<div class="d-flex justify-content-between align-items-center">
												<div>
													<strong class="text-success d-block"><?= htmlspecialchars($p['payment_no'] ?? '-') ?></strong>
													<small class="text-muted d-block"><?= !empty($p['payment_date']) ? date('d M Y', strtotime($p['payment_date'])) : '' ?></small>
													<?php if (!empty($p['bank_reference'])): ?>
														<small class="text-muted">Ref: <?= htmlspecialchars($p['bank_reference']) ?></small>
													<?php endif; ?>
												</div>
												<div class="text-right">
													<strong class="text-success"><?= htmlspecialchars($currency) ?> <?= money($p['amount_paid'] ?? 0) ?></strong>
												</div>
											</div>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
					</div>

					<!-- CHECKLIST CARD -->
					<div class="card shadow-sm mb-4">
						<div class="card-header bg-white">
							<h5 class="card-title mb-0 font-weight-bold"><i class="fe fe-check-square mr-2 text-primary"></i> Ringkasan Pemeriksaan</h5>
						</div>
						<div class="card-body">
							<?php if (!empty($reviewChecks)): foreach ($reviewChecks as $check): ?>
									<div class="d-flex align-items-center mb-2">
										<i class="fe <?= !empty($check['ok']) ? 'fe-check-circle text-success' : 'fe-alert-triangle text-warning' ?> mr-2"></i>
										<span class="small text-dark"><?= htmlspecialchars($check['label'] ?? '') ?></span>
									</div>
								<?php endforeach;
							else: ?>
								<small class="text-muted">Belum ada data pemeriksaan.</small>
							<?php endif; ?>
						</div>
					</div>

				</div>

			</div>

		</div>
	</div>
</div>

<!-- MODAL PENCATATAN PEMBAYARAN -->
<?php if ($invoiceStatus !== 'paid'): ?>
	<div class="modal fade" id="modal-payment" tabindex="-1" role="dialog" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered" role="document">
			<div class="modal-content shadow-lg border-0">
				<div class="modal-header bg-success text-white">
					<h5 class="modal-title font-weight-bold"><i class="fe fe-dollar-sign mr-1"></i> Catat Kas Masuk</h5>
					<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<form action="<?= base_url('asuransi/invoice/pay') ?>" method="POST" id="form-pay">
					<input type="hidden" name="<?= htmlspecialchars($csrfName) ?>" value="<?= htmlspecialchars($csrfHash) ?>">
					<input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
					<div class="modal-body">

						<div class="card bg-light border-0 mb-3">
							<div class="card-body py-2">
								<small class="text-muted d-block">Outstanding Saat Ini</small>
								<h3 class="mb-0 font-weight-bold text-danger" id="txt-modal-outstanding"><?= htmlspecialchars($currency) ?> <?= money($outstanding) ?></h3>
								<input type="hidden" id="modal-outstanding-raw" value="<?= $outstanding ?>">
							</div>
						</div>

						<div class="form-group mb-3">
							<label class="font-weight-bold small">Nominal Uang Masuk <span class="text-danger">*</span></label>
							<div class="input-group">
								<div class="input-group-prepend">
									<span class="input-group-text font-weight-bold"><?= htmlspecialchars($currency) ?></span>
								</div>
								<input type="text" name="amount_paid" id="amount-paid" class="form-control form-control-lg text-right font-weight-bold text-success" inputmode="numeric" autocomplete="off" required>
							</div>
							<small class="form-text text-muted">Format ribuan terisi otomatis saat diketik.</small>
							<div id="txt-sisa-preview" class="small font-weight-bold mt-1 text-muted"></div>
						</div>

						<div id="panel-selisih-coa" class="card border-warning bg-light mb-3" style="display:none;">
							<div class="card-body p-3">
								<div class="d-flex align-items-center mb-2">
									<span id="badge-selisih-type" class="badge badge-warning text-dark font-weight-bold mr-2">SELISIH</span>
									<span id="txt-selisih-info" class="small font-weight-bold text-dark"></span>
								</div>
								<div id="group-coa-kurang" style="display:none;">
									<label class="small font-weight-bold text-danger">Alokasi Selisih Kurang Bayar</label>
									<select name="coa_kurang_bayar" id="coa_kurang_bayar" class="form-control form-control-sm">
										<option value="10301">10301 - Piutang Berjalan (Masih Ditagih)</option>
										<option value="50901">50901 - Beban Selisih Kurang Bayar Final</option>
									</select>
								</div>
								<div id="group-coa-lebih" style="display:none;">
									<label class="small font-weight-bold text-success">Alokasikan Selisih Lebih Bayar Ke Akun</label>
									<select name="coa_lebih_bayar" id="coa_lebih_bayar" class="form-control form-control-sm">
										<option value="40901">40901 - Pendapatan Pembulatan / Lain-lain</option>
										<option value="20901">20901 - Utang Kelebihan Pembayaran Klien</option>
									</select>
								</div>
							</div>
						</div>

						<div class="form-group mb-3">
							<label class="font-weight-bold small">Rekening Bank Pialang Penerima <span class="text-danger">*</span></label>
							<select name="master_bank_id" class="form-control" required>
								<option value="">-- Pilih Bank BDS --</option>
								<?php foreach ($master_banks as $mb): ?>
									<option value="<?= (int)($mb['id'] ?? 0) ?>">
										<?= htmlspecialchars($mb['bank_name'] ?? '') ?> - <?= htmlspecialchars($mb['account_number'] ?? '') ?> (a.n <?= htmlspecialchars($mb['account_holder'] ?? '') ?>)
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="form-row">
							<div class="form-group col-md-6 mb-3">
								<label class="font-weight-bold small">Tanggal Uang Masuk <span class="text-danger">*</span></label>
								<input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
							</div>
							<div class="form-group col-md-6 mb-3">
								<label class="font-weight-bold small">No. Ref Bank <span class="text-danger">*</span></label>
								<input type="text" name="bank_reference" class="form-control" placeholder="E.g. FT-MANDIRI-9982312" maxlength="100" required>
							</div>
						</div>

						<div class="form-group mb-0">
							<label class="font-weight-bold small">Catatan Rekening / Keterangan</label>
							<input type="text" name="bank_account_info" class="form-control" placeholder="E.g. Transfer via Mandiri VA PT TIP TOP" maxlength="150">
						</div>

					</div>
					<div class="modal-footer bg-light">
						<button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
						<button type="submit" class="btn btn-success font-weight-bold"><i class="fe fe-check mr-1"></i> Simpan Pembayaran</button>
					</div>
				</form>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- MODAL SETTLEMENT ASURANSI -->
<?php if ($invoiceStatus === 'paid' && empty($disbursement)): ?>
	<div class="modal fade" id="modal-pay-insurer" tabindex="-1" role="dialog" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-xl" role="document">
			<div class="modal-content shadow-lg border-0">
				<div class="modal-header bg-warning text-dark">
					<h5 class="modal-title font-weight-bold"><i class="fe fe-briefcase mr-1"></i> Settlement Payment ke Asuransi</h5>
					<button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<form action="<?= base_url('asuransi/invoice/pay_insurer') ?>" method="POST">
					<input type="hidden" name="<?= htmlspecialchars($csrfName) ?>" value="<?= htmlspecialchars($csrfHash) ?>">
					<input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
					<div class="modal-body">

						<div class="alert alert-warning mb-3" role="alert">
							<small class="d-block"><strong>INFO SETTLEMENT:</strong> Pembayaran ke asuransi dicatat sebagai disbursement terpisah. Jurnal: <strong>DR 20101 (Utang Premi)</strong> &rarr; <strong>CR COA Bank Sumber Dana</strong>.</small>
						</div>

						<div class="form-row">
							<div class="form-group col-md-6 mb-3">
								<label class="font-weight-bold small">Tanggal Setor / Transfer <span class="text-danger">*</span></label>
								<input type="date" name="disbursement_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
							</div>
							<div class="form-group col-md-6 mb-3">
								<label class="font-weight-bold small">No. Referensi Bank <span class="text-danger">*</span></label>
								<input type="text" name="payment_ref" class="form-control" placeholder="E.g. TRF-MANDIRI-881239" required>
							</div>
						</div>

						<?php if ($isCoInsurance): ?>
							<div class="card border mb-3">
								<div class="card-header bg-light">
									<strong class="card-title mb-0 small">Breakdown Pelunasan Co-Insurance</strong>
								</div>
								<div class="card-body p-0">
									<div class="table-responsive">
										<table class="table table-sm table-bordered mb-0 small">
											<thead class="thead-light">
												<tr>
													<th width="25%">Asuransi & Share</th>
													<th width="30%">Rekening Tujuan</th>
													<th width="30%">Bank Sumber Dana</th>
													<th width="15%" class="text-right">Nominal</th>
												</tr>
											</thead>
											<tbody>
												<?php foreach ($co_insurers as $co):
													$coId         = (int)($co['id'] ?? 0);
													$sharePct     = (float)($co_settlements[$coId]['share_percentage'] ?? $co['share_percentage'] ?? 0);
													$coSettlement = (float)($co_settlements[$coId]['settlement'] ?? 0);
													$insurerId    = (int)($co['insurer_id'] ?? 0);
													$insBanks     = $co_insurer_banks[$insurerId] ?? [];
												?>
													<tr>
														<td class="align-middle">
															<strong class="d-block text-dark"><?= htmlspecialchars($co['insurer_name'] ?? '-') ?></strong>
															<span class="badge badge-purple mt-1"><?= strtoupper($co['type'] ?? 'member') ?> - <?= number_format($sharePct, 2, ',', '.') ?>%</span>
														</td>
														<td class="align-middle">
															<?php if (!empty($insBanks)): ?>
																<select name="co_bank_info[<?= $coId ?>]" class="form-control form-control-sm" required>
																	<option value="">-- Pilih Rekening Tujuan --</option>
																	<?php foreach ($insBanks as $ib):
																		$bankInfo = ($ib['bank_name'] ?? '') . ' - A/C: ' . ($ib['account_number'] ?? '') . ' a.n ' . ($ib['account_holder'] ?? '');
																	?>
																		<option value="<?= htmlspecialchars($bankInfo) ?>">
																			<?= htmlspecialchars($ib['bank_name'] ?? '') ?> - <?= htmlspecialchars($ib['account_number'] ?? '') ?>
																		</option>
																	<?php endforeach; ?>
																</select>
															<?php else: ?>
																<input type="text" name="co_bank_info[<?= $coId ?>]" class="form-control form-control-sm" placeholder="Bank & Rekening Tujuan..." required>
															<?php endif; ?>
														</td>
														<td class="align-middle">
															<select name="co_source_bank_id[<?= $coId ?>]" class="form-control form-control-sm" required>
																<option value="">-- Pilih Bank Sumber Dana --</option>
																<?php foreach ($master_banks as $bank):
																	$bankId  = (int)($bank['id'] ?? 0);
																	$bankCoa = trim((string)($bank['no_coa'] ?? $bank['coa_code'] ?? ''));
																	if ($bankId <= 0 || $bankCoa === '') continue;
																?>
																	<option value="<?= $bankId ?>"><?= htmlspecialchars($bank['bank_name'] ?? '') ?> - <?= htmlspecialchars($bank['account_number'] ?? '') ?></option>
																<?php endforeach; ?>
															</select>
														</td>
														<td class="text-right font-weight-bold text-primary align-middle"><?= htmlspecialchars($currency) ?> <?= money2($coSettlement) ?></td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
									</div>
								</div>
							</div>
						<?php else: ?>
							<div class="form-row">
								<div class="form-group col-md-6 mb-3">
									<label class="font-weight-bold small">Rekening Tujuan Transfer <span class="text-danger">*</span></label>
									<?php if (!empty($insurer_banks)): ?>
										<select name="insurer_bank_info" class="form-control" required>
											<option value="">-- Pilih Bank Asuransi --</option>
											<?php foreach ($insurer_banks as $ib):
												$bankInfo = ($ib['bank_name'] ?? '') . ' - A/C: ' . ($ib['account_number'] ?? '') . ' a.n ' . ($ib['account_holder'] ?? '');
											?>
												<option value="<?= htmlspecialchars($bankInfo) ?>">
													<?= htmlspecialchars($ib['bank_name'] ?? '') ?> - <?= htmlspecialchars($ib['account_number'] ?? '') ?> (a.n <?= htmlspecialchars($ib['account_holder'] ?? '') ?>)
												</option>
											<?php endforeach; ?>
										</select>
									<?php else: ?>
										<input type="text" name="bank_name" class="form-control" placeholder="Nama Bank & Rekening Tujuan..." required>
									<?php endif; ?>
								</div>
								<div class="form-group col-md-6 mb-3">
									<label class="font-weight-bold small">Bank Sumber Dana <span class="text-danger">*</span></label>
									<select name="insurer_source_bank_id" class="form-control" required>
										<option value="">-- Pilih Bank Sumber Dana --</option>
										<?php foreach ($master_banks as $bank):
											$bankId  = (int)($bank['id'] ?? 0);
											$bankCoa = trim((string)($bank['no_coa'] ?? $bank['coa_code'] ?? ''));
											if ($bankId <= 0 || $bankCoa === '') continue;
										?>
											<option value="<?= $bankId ?>"><?= htmlspecialchars($bank['bank_name'] ?? '') ?> - <?= htmlspecialchars($bank['account_number'] ?? '') ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						<?php endif; ?>

						<div class="form-group mb-0">
							<label class="font-weight-bold small">Catatan Tambahan</label>
							<input type="text" name="notes" class="form-control" placeholder="E.g. Pelunasan Polis No. <?= htmlspecialchars($invoice['policy_no'] ?? '') ?>">
						</div>

					</div>
					<div class="modal-footer bg-light">
						<button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
						<button type="submit" name="action" value="preview" class="btn btn-warning font-weight-bold"><i class="fe fe-eye mr-1"></i> Preview Pelunasan</button>
					</div>
				</form>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- MODAL PEMBATALAN INVOICE & HAPUS JURNAL -->
<?php if ($invoice['status'] !== 'paid' && $invoice['status'] !== 'cancelled'): ?>
	<div class="modal fade" id="modal-cancel-invoice" tabindex="-1" role="dialog" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered" role="document">
			<div class="modal-content border-danger">
				<div class="modal-header bg-danger text-white py-2">
					<h5 class="modal-title font-weight-bold"><?= tabler_icon('alert-triangle') ?> Konfirmasi Pembatalan Invoice</h5>
					<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
				</div>
				<form action="<?= base_url('asuransi/invoice/cancel/' . $invoice['id']) ?>" method="POST">
					<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

					<div class="modal-body">
						<div class="alert alert-warning small mb-3">
							<strong>PERHATIAN TIM KEUANGAN:</strong><br>
							Tindakan ini akan mengubah status invoice menjadi <strong>CANCELLED</strong> dan akan <strong>MENGHAPUS PERMANEN (HARD DELETE)</strong> seluruh baris jurnal neraca yang telah terbit untuk invoice ini.
						</div>

						<div class="mb-3">
							<label class="form-label required small font-weight-bold">Alasan Pembatalan Invoice</label>
							<textarea name="cancel_reason" class="form-control" rows="3" placeholder="Masukkan alasan pembatalan invoice ini..." required></textarea>
						</div>
					</div>

					<div class="modal-footer bg-light py-2">
						<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
						<button type="submit" class="btn btn-danger font-weight-bold shadow-sm">
							<?= tabler_icon('trash') ?> Ya, Batalkan & Hapus Jurnal
						</button>
					</div>
				</form>
			</div>
		</div>
	</div>
<?php endif; ?>

<!-- MODAL UPDATE POLIS -->
<div class="modal fade" id="modal-update-policy" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title font-weight-bold">Update Nomor Polis Resmi</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
			</div>
			<form action="<?= base_url('asuransi/invoice/update_policy_no') ?>" method="POST">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">

				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label required small font-weight-bold">Nomor Polis Resmi Asuransi</label>
						<input type="text" name="policy_no" class="form-control" value="<?= htmlspecialchars($invoice['policy_no'] ?? '') ?>" placeholder="Masukkan No. Polis dari Asuransi..." required>
						<small class="text-muted mt-1 d-block">Perubahan nomor polis ini murni memperbarui dokumen fisik dan tidak akan menyentuh/mengubah nilai jurnal akuntansi yang sudah terposting.</small>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-primary font-weight-bold">Simpan Nomor Polis</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
	$(document).ready(function() {
		const currency = <?= json_encode($currency) ?>;

		function getRawAmount(v) {
			return parseFloat(String(v).replace(/[^0-9]/g, '')) || 0;
		}

		function formatAmount(v) {
			return v ? new Intl.NumberFormat('id-ID').format(v) : '';
		}

		function updateSisaPreview(rawPaid, rawOutstanding) {
			const preview = $('#txt-sisa-preview');
			if (rawPaid <= 0) {
				preview.text('');
				return;
			}
			const sisa = rawOutstanding - rawPaid;
			if (sisa > 0) {
				preview.removeClass('text-success text-danger').addClass('text-muted')
					.text('Sisa outstanding setelah ini: ' + currency + ' ' + formatAmount(sisa));
			} else if (sisa < 0) {
				preview.removeClass('text-muted text-danger').addClass('text-success')
					.text('Kelebihan bayar: ' + currency + ' ' + formatAmount(Math.abs(sisa)));
			} else {
				preview.removeClass('text-muted text-danger').addClass('text-success')
					.text('Invoice akan lunas setelah pembayaran ini.');
			}
		}

		function checkSelisihPembayaran() {
			const rawPaid = getRawAmount($('#amount-paid').val());
			const rawOutstanding = parseFloat($('#modal-outstanding-raw').val()) || 0;
			const selisih = rawPaid - rawOutstanding;

			const panel = $('#panel-selisih-coa'),
				groupKurang = $('#group-coa-kurang'),
				groupLebih = $('#group-coa-lebih'),
				badge = $('#badge-selisih-type'),
				info = $('#txt-selisih-info');

			updateSisaPreview(rawPaid, rawOutstanding);

			if (Math.abs(selisih) > 0.01) {
				panel.stop(true, true).slideDown(200);
				if (selisih < 0) {
					badge.attr('class', 'badge badge-danger text-white font-weight-bold mr-2').text('KURANG BAYAR');
					info.html('Terdapat kekurangan bayar sebesar <span class="text-danger">' + currency + ' ' + formatAmount(Math.abs(selisih)) + '</span>.');
					groupKurang.show();
					groupLebih.hide();
				} else {
					badge.attr('class', 'badge badge-success text-white font-weight-bold mr-2').text('LEBIH BAYAR');
					info.html('Terdapat kelebihan bayar sebesar <span class="text-success">' + currency + ' ' + formatAmount(selisih) + '</span>.');
					groupLebih.show();
					groupKurang.hide();
				}
			} else {
				panel.stop(true, true).slideUp(200);
				groupKurang.hide();
				groupLebih.hide();
			}
		}

		$('#amount-paid').on('input', function() {
			const raw = getRawAmount($(this).val());
			$(this).val(raw > 0 ? formatAmount(raw) : '');
			checkSelisihPembayaran();
		});

		$('#form-pay').on('submit', function(e) {
			if (getRawAmount($('#amount-paid').val()) <= 0) {
				alert('Gagal! Nominal uang masuk wajib di atas ' + currency + ' 0,00.');
				e.preventDefault();
				return false;
			}
		});

		checkSelisihPembayaran();
	});
</script>