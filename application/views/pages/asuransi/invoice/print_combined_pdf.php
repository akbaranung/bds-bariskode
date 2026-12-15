<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Combined Invoice - <?= htmlspecialchars($primary_invoice['quotation_no']) ?></title>
	<style>
		body {
			font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
			font-size: 12pt;
			line-height: 1.4;
			color: #222;
			margin: 0;
			padding: 0;
		}

		.company-name {
			font-size: 16px;
			font-weight: bold;
			color: #1e3a5f;
			margin: 0 0 2px 0;
		}

		.company-line {
			border-bottom: 2px solid #1e3a5f;
			padding-bottom: 8px;
			margin-bottom: 16px;
		}

		.to-block {
			margin-bottom: 4px;
		}

		.to-label {
			font-size: 10px;
			color: #555;
		}

		.to-name {
			font-size: 12px;
			font-weight: bold;
			text-transform: uppercase;
		}

		.to-address {
			font-size: 10.5px;
			color: #444;
		}

		.meta-right-table {
			width: 100%;
			border-collapse: collapse;
			margin: 10px 0 14px 0;
		}

		.meta-right-table td {
			font-size: 10.5px;
			padding: 1px 0;
		}

		.meta-right-table .meta-label {
			width: 110px;
			color: #555;
		}

		.title-box {
			border-top: 1px solid #000;
			border-bottom: 1px solid #000;
			text-align: center;
			padding: 6px 0;
			margin-bottom: 10px;
		}

		.title-box .main-title {
			font-weight: bold;
			font-size: 12.5px;
			text-transform: uppercase;
		}

		.title-box .sub-title {
			font-weight: bold;
			font-size: 11px;
			color: #1e3a5f;
			text-transform: uppercase;
			margin-top: 2px;
		}

		.intro-text {
			font-size: 10pt;
			margin-bottom: 14px;
		}

		.info-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 14px;
		}

		.info-table td {
			font-size: 10pt;
			padding: 3px 0;
			vertical-align: top;
		}

		.info-label {
			width: 22%;
			color: #333;
		}

		.info-colon {
			width: 2%;
		}

		.info-value {
			width: 76%;
		}

		.due-note {
			font-size: 10pt;
			margin-bottom: 10px;
		}

		.bank-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 16px;
		}

		.bank-table td {
			font-size: 10pt;
			padding: 2px 0;
			vertical-align: top;
		}

		.bank-label {
			width: 22%;
			color: #333;
		}

		.bank-colon {
			width: 2%;
		}

		.bank-value {
			width: 76%;
		}

		.installment-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 16px;
		}

		.installment-table th {
			background-color: #1e3a5f;
			color: #fff;
			border: 1px solid #1e3a5f;
			padding: 6px;
			font-size: 9pt;
			text-transform: uppercase;
			text-align: left;
		}

		.installment-table td {
			border: 1px solid #ccc;
			padding: 5px 6px;
			font-size: 9pt;
		}

		.text-end {
			text-align: right;
		}

		.text-center {
			text-align: center !important;
		}

		.signature-block {
			margin-top: 30px;
			font-size: 10pt;
		}

		.signature-line {
			border-top: 1px solid #000;
			margin-top: 100px;
			padding-top: 4px;
			width: 220px;
		}

		.copy-block {
			margin-top: 30px;
			font-size: 10px;
			color: #444;
		}

		.footer-note {
			margin-top: 30px;
			font-size: 9px;
			color: #666;
			border-top: 1px solid #ddd;
			padding-top: 8px;
		}

		.items-table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 8px;
			margin-bottom: 16px;
		}

		.items-table th {
			background-color: #1e3a5f;
			color: #fff;
			border: 1px solid #1e3a5f;
			padding: 6px;
			font-size: 9pt;
			text-transform: uppercase;
			vertical-align: middle;
		}

		.items-table td {
			border: 1px solid #ccc;
			padding: 6px;
			font-size: 9pt;
			vertical-align: top;
		}

		.items-table .total-row td {
			font-weight: bold;
			background-color: #f3f4f6;
			border-top: 2px solid #1e3a5f;
		}

		.page-break {
			page-break-before: always;
		}
	</style>
</head>

<body>

	<?php
	// Hitung Akumulasi Total 100% Seluruh Termin
	$grandTotalGross = 0;
	$grandTotalBill  = 0;
	$lastDueDate      = $primary_invoice['due_date'];
	$curr            = $primary_invoice['currency'] ?? 'IDR';

	if (!empty($all_invoices)) {
		foreach ($all_invoices as $inv) {
			$grandTotalGross += (float)$inv['total_premium_gross'];
			$grandTotalBill  += (float)$inv['total_amount'];
			$lastDueDate      = $inv['due_date']; // Ambil due date termin terakhir
		}
	} else {
		$grandTotalGross = (float)$primary_invoice['total_premium_gross'];
		$grandTotalBill  = (float)$primary_invoice['total_amount'];
	}

	$policyCostTotal = (float)($primary_invoice['policy_cost'] ?? 0);
	$stampDutyTotal  = (float)($primary_invoice['stamp_duty'] ?? 0);
	$discountTotal   = (float)($primary_invoice['quote_discount'] ?? $primary_invoice['discount_nominal'] ?? 0);

	$itemCount = count($items);

	$totalSumInsured = 0;
	$totalPremiumGross = 0;
	foreach ($items as $it) {
		$totalSumInsured += $it['sum_insured'];
		$totalPremiumGross += $it['premium_amount'];
	}

	// Perluasan jaminan (dikirim controller; aman jika belum ada)
	$extensions      = $extensions ?? [];
	$totalExtPremium = 0;
	foreach ($extensions as $e) {
		$totalExtPremium += (float) $e['premium_amount'];
	}
	?>

	<div class="company-line">
		<?php if ($this->session->userdata('icon')): ?>
			<img src="<?= $this->session->userdata('icon') ?>" alt="Bina Dana Sejahtera" style="height: 60px; margin-bottom: 4px;">
		<?php else: ?>
			<div class="company-name">BINA DANA SEJAHTERA (BDS)</div>
		<?php endif; ?>
	</div>

	<div class="to-block">
		<div class="to-label">To:</div>
		<div class="to-name"><?= htmlspecialchars($primary_invoice['client_name']) ?></div>
		<?php if (!empty($primary_invoice['client_address'])): ?>
			<div class="to-address"><?= nl2br(htmlspecialchars($primary_invoice['client_address'])) ?></div>
		<?php endif; ?>
	</div>

	<table class="meta-right-table">
		<tr>
			<td></td>
			<td class="meta-label text-end">Print Date :</td>
			<td class="text-end" style="width: 120px;"><?= date('d F Y') ?></td>
		</tr>
		<tr>
			<td></td>
			<td class="meta-label text-end">Invoice Date :</td>
			<td class="text-end"><?= date('d F Y', strtotime($primary_invoice['invoice_date'])) ?></td>
		</tr>
	</table>

	<div class="title-box">
		<div class="main-title">INVOICE - Ref QT: <?= htmlspecialchars($primary_invoice['quotation_no']) ?></div>
		<!-- <div class="sub-title">FULL COVERAGE (100% COMBINED SUMMARY)</div> -->
	</div>

	<div class="intro-text">
		Kami sampaikan bahwa jaminan asuransi telah diatur sesuai dengan instruksi Bapak/Ibu. Mohon segera melakukan
		pembayaran premi sebagaimana tercantum di bawah ini untuk memastikan kelangsungan jaminan. Kelalaian dalam
		pemenuhan kewajiban ini dapat mengakibatkan polis asuransi menjadi tidak berlaku.
	</div>

	<table class="info-table">
		<tr>
			<td class="info-label">Type of Cover</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($primary_invoice['type_of_cover']) ?><?php if (!empty($flexas)): ?> (<?= htmlspecialchars($flexas) ?>)<?php endif; ?></td>
		</tr>
		<tr>
			<td class="info-label">Insurer</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?php if (!empty($insurers) && count($insurers) > 1): ?>
					<!-- BILA CO-INSURANCE / SINDIKASI (> 1 Asuransi) -->
					<ol style="margin: 0; padding-left: 15px;">
						<?php foreach ($insurers as $ins): ?>
							<li>
								<strong><?= htmlspecialchars($ins['insurer_name']) ?></strong>
								(<?= ucfirst($ins['type']) ?> - <?= number_format($ins['share_percentage'], 4, ',', '.') ?>%)
							</li>
						<?php endforeach; ?>
					</ol>
				<?php else: ?>
					<!-- BILA SINGLE INSURER (100%) -->
					<?= htmlspecialchars($primary_invoice['insurer_name']) ?>, as a Leader 100%
				<?php endif; ?>
			</td>
		</tr>

		<tr>
			<td class="info-label">Insured Name</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?= htmlspecialchars($primary_invoice['client_name']) ?>
			</td>
		</tr>
		<?php if (!empty($primary_invoice['insured_name_qq'])): ?>
			<tr>
				<td class="info-label">QQ / Insured Name</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= htmlspecialchars($primary_invoice['insured_name_qq']) ?></td>
			</tr>
		<?php endif; ?>

		<?php if (!empty($primary_invoice['insured_address_qq'])): ?>
			<tr>
				<td class="info-label">QQ Address</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= nl2br(htmlspecialchars($primary_invoice['insured_address_qq'])) ?></td>
			</tr>
		<?php endif; ?>

		<tr>
			<td class="info-label">Policy No</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?= !empty($primary_invoice['policy_no'])
					? htmlspecialchars($primary_invoice['policy_no'])
					: (!empty($primary_invoice['cover_note_no']) ? htmlspecialchars($primary_invoice['cover_note_no']) : '-') ?>
			</td>
		</tr>
		<tr>
			<td class="info-label">Interest Insured</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($primary_invoice['interest_insured'] ?? 'ATTACHED') ?></td>
		</tr>
		<tr>
			<td class="info-label">Period of Insurance</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?= date('d M Y', strtotime($primary_invoice['period_start'])) ?> - <?= date('d M Y', strtotime($primary_invoice['period_end'])) ?>
			</td>
		</tr>
		<tr>
			<td class="info-label">Sum Insured</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= $curr ?> <?= number_format($totalSumInsured, 2, ',', '.') ?></td>
		</tr>
		<tr>
			<td class="info-label">Risk Location</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($primary_invoice['risk_location'] ?? '-') ?></td>
		</tr>
		<tr>
			<td class="info-label">Premium (100%)</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= $curr ?> <?= number_format($grandTotalGross, 2, ',', '.') ?></td>
		</tr>
		<?php if (!empty($extensions)): ?>
			<tr>
				<td class="info-label">Extended Coverage</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= htmlspecialchars(implode(', ', array_column($extensions, 'name'))) ?> <span style="font-size: 8pt; color: #555;">(included in premium, see attachment)</span></td>
			</tr>
		<?php endif; ?>
		<?php if ($discountTotal > 0): ?>
			<tr>
				<td class="info-label">Discount</td>
				<td class="info-colon">:</td>
				<td class="info-value">- <?= $curr ?> <?= number_format($discountTotal, 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<tr>
			<td class="info-label">Policy Cost</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= $curr ?> <?= number_format($policyCostTotal, 2, ',', '.') ?></td>
		</tr>
		<tr>
			<td class="info-label">Stamp Duty</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= $curr ?> <?= number_format($stampDutyTotal, 2, ',', '.') ?></td>
		</tr>
		<tr>
			<td class="info-label">Payment Method</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= strtoupper(htmlspecialchars($primary_invoice['payment_method'] ?? 'INSTALLMENT')) ?> (COMBINED STATEMENT)</td>
		</tr>
		<tr>
			<td class="info-label">Total Bill (100%)</td>
			<td class="info-colon">:</td>
			<td class="info-value"><strong><?= $curr ?> <?= number_format($grandTotalBill, 2, ',', '.') ?></strong></td>
		</tr>
		<tr>
			<td class="info-label">Final Due Date</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= date('d F Y', strtotime($lastDueDate)) ?></td>
		</tr>
	</table>

	<!-- 📌 RINCIAN JADWAL TANGGUNGAN JATUH TEMPO / INSTALLMENT -->
	<?php if (!empty($all_invoices) && count($all_invoices) > 1): ?>
		<div style="margin-bottom: 6px; font-weight: bold; font-size: 10pt; text-transform: uppercase;">Rincian Tagihan Per-Termin (Installment Schedule Breakdown)</div>
		<table class="installment-table">
			<thead>
				<tr>
					<th class="text-center" style="width: 8%;">No</th>
					<th style="width: 32%;">No. Invoice / Draft</th>
					<th class="text-center" style="width: 25%;">Due Date</th>
					<th class="text-end" style="width: 35%;">Nominal Tagihan (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 1;
				foreach ($all_invoices as $inv): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td><strong><?= htmlspecialchars($inv['invoice_no']) ?></strong></td>
						<td class="text-center"><?= date('d M Y', strtotime($inv['due_date'])) ?></td>
						<td class="text-end"><?= $curr ?> <?= number_format($inv['total_amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr style="background-color: #f3f4f6; font-weight: bold;">
					<td colspan="3" class="text-end" style="text-transform: uppercase;">Total Tagihan Keseluruhan (100%):</td>
					<td class="text-end" style="color: #1e3a5f;"><?= $curr ?> <?= number_format($grandTotalBill, 2, ',', '.') ?></td>
				</tr>
			</tbody>
		</table>
	<?php endif; ?>

	<div class="due-note">
		Please pay only the amount due on our account to keep the insurance policies in force and valid throughout
		the Aggrement Period.
	</div>

	<div style="margin-top: 10px;">
		<table class="bank-table">
			<tr>
				<td class="bank-label">Account Name</td>
				<td class="bank-colon">:</td>
				<td class="bank-value"><strong>PT. Bina Dana Sejahtera</strong></td>
			</tr>
			<tr>
				<td class="bank-label">Bank Accounts</td>
				<td class="bank-colon">:</td>
				<td class="bank-value">
					<?php if (!empty($active_banks)): ?>
						<?php foreach ($active_banks as $b): ?>
							<?= htmlspecialchars($b['currency']) ?> - <?= htmlspecialchars($b['bank_name']) ?> - A/C No: <strong><?= htmlspecialchars($b['account_number']) ?></strong><br>
						<?php endforeach; ?>
					<?php else: ?>
						IDR - Bank Mandiri - A/C No: 1660005497466
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>

	<div class="signature-block">
		<div>Signed for and behalf of :</div>
		<div><strong>PT. Bina Dana Sejahtera Pialang Asuransi dan Konsultan</strong></div>
		<div class="signature-line">&nbsp;</div>
	</div>

	<div class="copy-block">
		Copy : Finance Division<br>
		&nbsp;&nbsp;&nbsp;&nbsp;: Tax Unit<br>
		&nbsp;&nbsp;&nbsp;&nbsp;: Files
	</div>

	<div class="footer-note">
		Pembayaran premi resmi wajib disetor tunai atau transfer penuh sebelum tanggal batas akhir jatuh tempo penagihan (CBC).
		Kegagalan pelunasan hak keuangan berakibat pada pembatalan jaminan asuransi sepihak oleh pihak perasuransian terkait.
	</div>

	<?php if ($itemCount > 1): ?>
		<div class="page-break"></div>

		<div class="attachment-header">
			<div class="attachment-title">ATTACHMENT: SCHEDULE OF RISKS &amp; LOCATIONS</div>
			<div class="attachment-subtitle">Invoice No: <strong><?= htmlspecialchars($primary_invoice['invoice_no']) ?></strong> | Client: <strong><?= htmlspecialchars($primary_invoice['client_name']) ?></strong></div>
		</div>

		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 5%;" class="text-center">No</th>
					<th style="width: 10%;" class="text-center">Code</th>
					<th style="width: 35%;">Interest Insured &amp; Risk Location</th>
					<th style="width: 20%;" class="text-end">Sum Insured (<?= $curr ?>)</th>
					<th style="width: 10%;" class="text-center">Rate</th>
					<th style="width: 20%;" class="text-end">Premium (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 1;
				foreach ($items as $item): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td class="text-center"><strong><?= htmlspecialchars($item['occupancy_code']) ?></strong></td>
						<td>
							<strong><?= htmlspecialchars($item['interest_insured']) ?></strong><br>
							<span style="color: #555; font-size: 8.5pt;"><?= nl2br(htmlspecialchars($item['risk_location'])) ?></span>
						</td>
						<td class="text-end"><?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
						<td class="text-center"><?= format_rate_display($item['rate_percentage']) ?>%</td>
						<td class="text-end"><?= number_format($item['premium_amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="total-row">
					<td colspan="3" class="text-end">TOTAL ACCUMULATION</td>
					<td class="text-end"><?= number_format($totalSumInsured, 2, ',', '.') ?></td>
					<td></td>
					<td class="text-end"><?= number_format($totalPremiumGross, 2, ',', '.') ?></td>
				</tr>
				<?php if ($totalExtPremium > 0): ?>
					<tr>
						<td colspan="5" class="text-end">Extended Coverage Premium (see attachment)</td>
						<td class="text-end"><?= number_format($totalExtPremium, 2, ',', '.') ?></td>
					</tr>
					<tr class="total-row">
						<td colspan="5" class="text-end">TOTAL PREMIUM</td>
						<td class="text-end"><?= number_format($totalPremiumGross + $totalExtPremium, 2, ',', '.') ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if (!empty($extensions)): ?>
		<?php if ($itemCount <= 1): ?>
			<div class="page-break"></div>
			<div class="attachment-header">
				<div class="attachment-title">ATTACHMENT: EXTENDED COVERAGE</div>
				<div class="attachment-subtitle">Invoice No: <strong><?= htmlspecialchars($primary_invoice['invoice_no']) ?></strong> | Client: <strong><?= htmlspecialchars($primary_invoice['client_name']) ?></strong></div>
			</div>
		<?php else: ?>
			<div style="margin-top: 18px; margin-bottom: 6px; font-size: 10pt; font-weight: bold; text-transform: uppercase;">Extended Coverage</div>
		<?php endif; ?>

		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 46%;">Extension</th>
					<th style="width: 12%;" class="text-center">Rate</th>
					<th style="width: 21%;" class="text-end">Basis Value (<?= $curr ?>)</th>
					<th style="width: 21%;" class="text-end">Premium (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($extensions as $e): ?>
					<tr>
						<td><?= htmlspecialchars($e['name']) ?><?php if (!empty($e['indemnity_label'])): ?><br><span style="font-size: 8pt; color: #555;">Indemnity: <?= htmlspecialchars($e['indemnity_label']) ?> (<?= (float) $e['indemnity_factor_1'] ?>% x <?= (float) $e['indemnity_factor_2'] ?>%)</span><?php endif; ?></td>
						<td class="text-center"><?= format_rate_display($e['rate_percentage']) ?>%</td>
						<td class="text-end"><?= number_format($e['base_value'], 2, ',', '.') ?></td>
						<td class="text-end"><?= number_format($e['premium_amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="total-row">
					<td colspan="3" class="text-end">TOTAL EXTENDED COVERAGE PREMIUM</td>
					<td class="text-end"><?= number_format($totalExtPremium, 2, ',', '.') ?></td>
				</tr>
			</tbody>
		</table>
		<div style="font-size: 8pt; color: #555; margin-top: 4px;">Amounts shown are for 100% of the policy.</div>
	<?php endif; ?>

</body>

</html>