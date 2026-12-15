<!-- asuransi/quotation/print_pdf.php -->

<?php
$curr       = htmlspecialchars($quote['currency'] ?? 'IDR');
$extensions = $extensions ?? [];
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Quotation Slip - <?= htmlspecialchars($quote['quotation_no']) ?></title>
	<style>
		body {
			font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
			font-size: 11px;
			line-height: 1.4;
			color: #222;
			margin: 0;
			padding: 0;
			margin-top: 1.5cm;
			margin-bottom: 3.5cm;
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
			font-size: 10pt;
			color: #444;
		}

		.meta-right-table {
			width: 100%;
			border-collapse: collapse;
			margin: 10px 0 14px 0;
		}

		.meta-right-table td {
			font-size: 10pt;
			padding: 1px 0;
		}

		.meta-right-table .meta-label {
			width: 90px;
			color: #555;
		}

		.title-box {
			border-top: 1px solid #000;
			border-bottom: 1px solid #000;
			text-align: center;
			font-weight: bold;
			font-size: 12.5px;
			text-transform: uppercase;
			padding: 6px 0;
			margin-bottom: 10px;
		}

		.intro-text {
			font-size: 10pt;
			margin-bottom: 14px;
		}

		.info-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 4px;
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
			/* font-weight: 600; */
		}

		.particular-title {
			font-size: 10pt;
			font-weight: bold;
			text-transform: uppercase;
			border-top: 1px solid #000;
			padding-top: 8px;
			margin-top: 8px;
			margin-bottom: 8px;
		}

		.sindikasi-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 14px;
		}

		.sindikasi-table th {
			background-color: #1e3a5f;
			color: #fff;
			border: 1px solid #1e3a5f;
			padding: 6px;
			font-size: 10px;
			text-transform: uppercase;
			text-align: left;
		}

		.sindikasi-table td {
			border: 1px solid #ccc;
			padding: 5px 6px;
			font-size: 10pt;
		}

		.items-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 4px;
		}

		.items-table th {
			background-color: #1e3a5f;
			color: #fff;
			border: 1px solid #1e3a5f;
			padding: 6px;
			font-size: 10pt;
			text-transform: uppercase;
			text-align: left;
		}

		.items-table td {
			border: 1px solid #ccc;
			padding: 5px 6px;
			font-size: 10pt;
			vertical-align: top;
		}

		.text-end {
			text-align: right;
		}

		.text-center {
			text-align: center;
		}

		.calc-table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 10px;
			margin-bottom: 16px;
		}

		.calc-table td {
			font-size: 10pt;
			padding: 3px 0;
		}

		.calc-label {
			width: 22%;
		}

		.calc-colon {
			width: 40%;
		}

		.calc-value {
			width: 38%;
			text-align: right;
		}

		.calc-total-row td {
			border-top: 1px solid #000;
			font-weight: bold;
			padding-top: 6px;
		}

		.status-note {
			font-size: 9.5px;
			color: #a15c00;
			background-color: #fef3c7;
			display: inline-block;
			padding: 2px 8px;
			border-radius: 3px;
			text-transform: uppercase;
			margin-bottom: 12px;
		}

		.signature-table {
			width: 100%;
			border-collapse: collapse;
			margin-top: 50px;
		}

		.signature-table td {
			width: 50%;
			font-size: 10pt;
			vertical-align: top;
			padding-right: 20px;
		}

		.signature-line {
			border-top: 1px solid #000;
			margin-top: 125px;
			padding-top: 4px;
		}

		.footer-note {
			margin-top: 40px;
			font-size: 9px;
			color: #666;
			border-top: 1px solid #ddd;
			padding-top: 8px;
		}
	</style>
</head>

<body>

	<div class="company-line">
		<div class="company-name">BDS BROKERAGE SYSTEM</div>
		<div class="to-label">Divisi Operasional &amp; Penempatan Risiko Pialang Asuransi Korporat</div>
	</div>

	<div class="status-note"><?= htmlspecialchars($quote['status']) ?></div>

	<div class="company-line">
		<?php if ($this->session->userdata('icon')): ?>
			<img src="<?= $this->session->userdata('icon') ?>" alt="Bina Dana Sejahtera" style="height: 60px; margin-bottom: 4px;">
		<?php else: ?>
			<div class="company-name">BINA DANA SEJAHTERA (BDS)</div>
		<?php endif; ?>
	</div>

	<div class="to-block">
		<div class="to-label">To:</div>
		<div class="to-name"><?= htmlspecialchars($quote['client_name']) ?></div>
		<?php if (!empty($quote['client_address'])): ?>
			<div class="to-address"><?= htmlspecialchars($quote['client_address']) ?></div>
		<?php endif; ?>
	</div>

	<table class="meta-right-table">
		<tr>
			<td></td>
			<td class="meta-label text-end">Date :</td>
			<td class="text-end" style="width: 120px;"><?= date('d F Y', strtotime($quote['created_at'] ?? 'now')) ?></td>
		</tr>
		<tr>
			<td></td>
			<td class="meta-label text-end">Currency :</td>
			<td class="text-end" style="font-weight: bold;"><?= $curr ?></td>
		</tr>
		<tr>
			<td></td>
			<td class="meta-label text-end">Created By :</td>
			<td class="text-end"><?= htmlspecialchars($quote['created_by_name'] ?? '-') ?></td>
		</tr>
	</table>

	<div class="title-box">Quotation No. <?= htmlspecialchars($quote['quotation_no']) ?></div>

	<div class="intro-text">
		Kami mengucapkan terima kasih atas informasi yang telah diberikan dan dengan ini menyampaikan penawaran (quotation)
		kami untuk dipertimbangkan, dengan rincian sebagaimana berikut.
	</div>

	<table class="info-table">
		<tr>
			<td class="info-label">Type of Cover</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?= htmlspecialchars($quote['type_of_cover']) ?><?php if (!empty($flexas)): ?> (<?= htmlspecialchars($flexas) ?>)<?php endif; ?>
				<?php
				$extLabel = !empty($extensions)
					? implode(', ', array_column($extensions, 'name'))
					: ($quote['extended_type_of_cover'] ?? '');
				?>
				<?php if (!empty($extLabel)): ?>
					<br><span style="font-weight: normal; color: #555; font-size: 10px;">Perluasan: <?= htmlspecialchars($extLabel) ?></span>
				<?php endif; ?>
			</td>
		</tr>
		<?php
		if ($quote['policy_no']) {
		?>

			<tr>
				<td class="info-label">Policy No</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= htmlspecialchars($quote['policy_no'] ?? '-') ?></td>
			</tr>
		<?php
		}
		?>
		<tr>
			<td class="info-label">Period of Insurance</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?= date('d M Y', strtotime($quote['period_start'])) ?> - <?= date('d M Y', strtotime($quote['period_end'])) ?>
			</td>
		</tr>
		<?php if (!empty($quote['insured_name_qq'])): ?>
			<tr>
				<td class="info-label">QQ / Insured Name</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= htmlspecialchars($quote['insured_name_qq']) ?></td>
			</tr>
		<?php endif; ?>

		<?php if (!empty($quote['insured_address_qq'])): ?>
			<tr>
				<td class="info-label">QQ Address</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= nl2br(htmlspecialchars($quote['insured_address_qq'])) ?></td>
			</tr>
		<?php endif; ?>
		<tr>
			<td class="info-label">Interest Insured</td>
			<td class="info-colon">:</td>
			<td class="info-value">ATTACHED</td>
		</tr>
		<tr>
			<td class="info-label">Validity of Quotation</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($quote['validity_days'] ?? '-') ?> Day(s)</td>
		</tr>
		<tr>
			<td class="info-label">Payment Method</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?= strtoupper(strtolower(htmlspecialchars($quote['payment_method']))) ?>
				<?php if (($quote['payment_method'] ?? '') === 'installment' && !empty($installments)): ?>
					(<?= count($installments) ?> kali)
				<?php endif; ?>
			</td>
		</tr>
		<!-- <tr>
			<td class="info-label">Insurer</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($quote['insurer_name']) ?></td>
		</tr> -->
	</table>

	<?php if (!empty($sindikasi_insurers)): ?>
		<div class="particular-title">Co-Insurance / Syndication</div>
		<table class="sindikasi-table">
			<thead>
				<tr>
					<th style="width: 45%;">Insurer</th>
					<th style="width: 25%;" class="text-center">Position</th>
					<th style="width: 30%;" class="text-end">Share (%)</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($sindikasi_insurers as $ins): ?>
					<tr>
						<td><?= htmlspecialchars($ins['insurer_name']) ?></td>
						<td class="text-center"><?= strtolower($ins['type']) === 'lead' ? 'Leader' : 'Member' ?></td>
						<td class="text-end"><?= number_format($ins['share_percentage'], 2, ',', '.') ?> %</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<div class="particular-title">Total Sum Insured / Interest Insured</div>

	<?php
	$itemCount = count($items);
	$totalSumInsured = 0;
	$totalPremiumGross = 0;
	$totalBasicPremium = 0;
	foreach ($items as $it) {
		$totalSumInsured   += $it['sum_insured'];
		$totalBasicPremium += $it['premium_amount'];
	}

	$totalExtPremium = 0;
	foreach ($extensions as $e) {
		$totalExtPremium += (float) $e['premium_amount'];
	}
	$totalPremiumGross = $totalBasicPremium + $totalExtPremium;
	?>

	<?php if ($itemCount > 1): ?>
		<!-- 📌 JIKA ITEM > 1: TAMPILKAN SUMMARY AS ATTACHED -->
		<table class="items-table">
			<thead>
				<tr>
					<th>Interest Insured & Risk Location</th>
					<th class="text-end" style="width: 30%;">Total Sum Insured (<?= $curr ?>)</th>
					<th class="text-end" style="width: 30%;">Total Premium (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong>AS ATTACHED SCHEDULE</strong><br><span style="font-size: 9pt; color: #555;">(Rincian <?= $itemCount ?> lokasi/objek pertanggungan terlampir pada lembar belakang)</span></td>
					<td class="text-end font-weight-bold"><?= number_format($totalSumInsured, 2, ',', '.') ?></td>
					<td class="text-end font-weight-bold">
						<?= number_format($totalPremiumGross, 2, ',', '.') ?>
						<?php if ($totalExtPremium > 0): ?>
							<br><span style="font-size: 8pt; font-weight: normal; color: #555;">incl. extended coverage</span>
						<?php endif; ?>
					</td>
				</tr>
			</tbody>
		</table>
	<?php else: ?>
		<!-- JIKA ITEM = 1: TAMPILKAN DETIL LANGSUNG -->
		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 5%;" class="text-center">No</th>
					<th style="width: 12%;">Code</th>
					<th style="width: 33%;">Description &amp; Risk Location</th>
					<th style="width: 20%;" class="text-center">Sum Insured (<?= $curr ?>)</th>
					<th style="width: 10%;" class="text-center">Rate</th>
					<th style="width: 20%;" class="text-center">Premium (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<?php if (!empty($items)): ?>
					<?php $no = 1;
					foreach ($items as $item): ?>
						<tr>
							<td class="text-center"><?= $no++ ?></td>
							<td><?= htmlspecialchars($item['occupancy_code']) ?></td>
							<td>
								<?= htmlspecialchars($item['interest_insured']) ?><br>
								<span style="color: #666; font-size: 9px;"><?= htmlspecialchars($item['risk_location']) ?></span>
							</td>
							<td class="text-end"><?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
							<td class="text-center"><?= number_format($item['rate_percentage'], 6, '.', '') ?>%</td>
							<td class="text-end"><?= number_format($item['premium_amount'], 2, ',', '.') ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if (!empty($extensions)): ?>
		<div class="particular-title">Extended Coverage</div>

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
						<td class="text-center"><?= format_rate($e['rate_percentage']) ?>%</td>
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
	<?php endif; ?>

	<?php $eqTerms = $eq_terms ?? null; ?>
	<?php if (!empty($eqTerms['applicable']) && (!empty($eqTerms['deductible']) || !empty($eqTerms['bi']))): ?>
		<div style="margin-top: 14px; font-size: 12px; font-weight: bold; text-transform: uppercase;">Earthquake Terms (OJK)</div>
		<table style="width: 100%; border-collapse: collapse; margin: 6px 0 12px 0;">
			<?php
			$eqRef = '';
			if (!empty($eqTerms['tsi_usd_million'])) {
				$eqRef = 'nilai pertanggungan ' . $eqTerms['band_label'] . ' (setara USD ' . number_format($eqTerms['tsi_usd_million'], 2, ',', '.') . ' juta'
					. ($eqTerms['currency'] !== 'USD' ? ', kurs acuan ' . number_format($eqTerms['usd_rate'], 2, ',', '.') . ' per USD' : '') . ')';
			}
			?>
			<?php if (!empty($eqTerms['deductible'])): ?>
				<tr>
					<td style="width: 25%; font-size: 10pt; padding: 3px 0; vertical-align: top;">Deductible</td>
					<td style="width: 2%; font-size: 10pt; vertical-align: top;">:</td>
					<td style="font-size: 10pt; padding: 3px 0;">
						<strong><?= htmlspecialchars($eqTerms['deductible']['text']) ?></strong>
						<br><span style="font-size: 8pt; color: #555;">Kategori <?= htmlspecialchars($eqTerms['deductible']['category']) ?> (<?= htmlspecialchars($eqTerms['deductible']['category_label']) ?>); <?= htmlspecialchars($eqRef) ?></span>
					</td>
				</tr>
			<?php endif; ?>
			<?php if (!empty($eqTerms['bi'])): ?>
				<tr>
					<td style="width: 25%; font-size: 10pt; padding: 3px 0; vertical-align: top;">Business Interruption</td>
					<td style="width: 2%; font-size: 10pt; vertical-align: top;">:</td>
					<td style="font-size: 10pt; padding: 3px 0;">
						<strong><?= htmlspecialchars($eqTerms['bi']['text']) ?></strong>
						<br><span style="font-size: 8pt; color: #555;">Okupasi <?= htmlspecialchars($eqTerms['bi']['class_label']) ?>; <?= htmlspecialchars($eqRef) ?></span>
					</td>
				</tr>
			<?php endif; ?>
		</table>
	<?php endif; ?>

	<div class="" style="font-size: 10pt;">
		<?= $quote['clauses_extensions'] ?>
	</div>

	<div class="particular-title">Premium Calculation</div>
	<table class="calc-table">
		<?php if (!empty($extensions)): ?>
			<tr>
				<td class="calc-label">Basic Premium</td>
				<td class="calc-colon">:</td>
				<td class="calc-value"><?= $curr ?> <?= number_format($totalBasicPremium, 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td class="calc-label">Extended Coverage Premium</td>
				<td class="calc-colon">:</td>
				<td class="calc-value"><?= $curr ?> <?= number_format($totalExtPremium, 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td class="calc-label"><strong>Total Premium</strong></td>
				<td class="calc-colon">:</td>
				<td class="calc-value" style="border-top: 1px solid #999;"><strong><?= $curr ?> <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></strong></td>
			</tr>
		<?php else: ?>
			<tr>
				<td class="calc-label">Premium</td>
				<td class="calc-colon">:</td>
				<td class="calc-value"><?= $curr ?> <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<?php if (!empty($quote['discount_nominal']) && $quote['discount_nominal'] > 0): ?>
			<tr>
				<td class="calc-label">Discount</td>
				<td class="calc-colon">:</td>
				<td class="calc-value">- <?= $curr ?> <?= number_format($quote['discount_nominal'], 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<tr>
			<td class="calc-label">Policy Cost</td>
			<td class="calc-colon">:</td>
			<td class="calc-value"><?= $curr ?> <?= number_format($quote['policy_cost'], 2, ',', '.') ?></td>
		</tr>
		<tr>
			<td class="calc-label">Stamp Duty</td>
			<td class="calc-colon">:</td>
			<td class="calc-value"><?= $curr ?> <?= number_format($quote['stamp_duty'], 2, ',', '.') ?></td>
		</tr>
		<?php if (!empty($quote['others_cost']) && $quote['others_cost'] > 0): ?>
			<tr>
				<td class="calc-label">Extra Premium</td>
				<td class="calc-colon">:</td>
				<td class="calc-value"><?= $curr ?> <?= number_format($quote['others_cost'], 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<tr class="calc-total-row">
			<td class="calc-label">Total, <?= $curr ?></td>
			<td class="calc-colon"></td>
			<td class="calc-value"><?= $curr ?> <?= number_format($quote['total_amount'], 2, ',', '.') ?></td>
		</tr>
	</table>

	<!-- 📌 JIKA ITEM > 1: PAGE BREAK UNTUK LAMPIRAN RINCIAN LOKASI QUOTATION -->
	<?php if ($itemCount > 1): ?>
		<!-- <div style="page-break-before: always;"></div> -->
		<div class="company-name" style="margin-top: 10px;">ATTACHMENT: SCHEDULE OF RISKS & LOCATIONS</div>
		<div style="font-size: 10pt; margin-bottom: 15px;">Lampiran Quotation Slip No. <strong><?= htmlspecialchars($quote['quotation_no']) ?></strong></div>

		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 5%;" class="text-center">No</th>
					<th style="width: 12%;">Code</th>
					<th style="width: 33%;">Description &amp; Risk Location</th>
					<th style="width: 20%;" class="text-center">Sum Insured (<?= $curr ?>)</th>
					<th style="width: 10%;" class="text-center">Rate</th>
					<th style="width: 20%;" class="text-center">Premium (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 1;
				foreach ($items as $item): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td><?= htmlspecialchars($item['occupancy_code']) ?></td>
						<td>
							<?= htmlspecialchars($item['interest_insured']) ?><br>
							<span style="color: #666; font-size: 9px;"><?= htmlspecialchars($item['risk_location']) ?></span>
						</td>
						<td class="text-end"><?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
						<td class="text-center"><?= number_format($item['rate_percentage'], 6, '.', '') ?>%</td>
						<td class="text-end"><?= number_format($item['premium_amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr style="font-weight: bold; background-color: #f2f2f2;">
					<td colspan="3" class="text-end">TOTAL ACCUMULATION</td>
					<td class="text-end"><?= number_format($totalSumInsured, 2, ',', '.') ?></td>
					<td></td>
					<td class="text-end"><?= number_format($totalBasicPremium, 2, ',', '.') ?></td>
				</tr>
				<?php if ($totalExtPremium > 0): ?>
					<tr>
						<td colspan="5" class="text-end">Extended Coverage Premium (see above)</td>
						<td class="text-end"><?= number_format($totalExtPremium, 2, ',', '.') ?></td>
					</tr>
					<tr style="font-weight: bold; background-color: #f2f2f2;">
						<td colspan="5" class="text-end">TOTAL PREMIUM</td>
						<td class="text-end"><?= number_format($totalPremiumGross, 2, ',', '.') ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if (($quote['payment_method'] ?? '') === 'installment' && !empty($installments)): ?>
		<div class="particular-title">Installment Schedule (<?= count($installments) ?> kali)</div>
		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 12%;" class="text-center">Termin</th>
					<th style="width: 14%;" class="text-center">Persentase</th>
					<th class="text-center">Jatuh Tempo</th>
					<th class="text-end">Nominal (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<?php $schedTotal = 0;
				foreach ($installments as $inst): $schedTotal += (float) $inst['amount']; ?>
					<tr>
						<td class="text-center"><?= (int) $inst['term_number'] ?></td>
						<td class="text-center"><?= rtrim(rtrim(number_format((float) $inst['percentage'], 2, ',', '.'), '0'), ',') ?>%</td>
						<td class="text-center"><?= !empty($inst['due_date']) ? date('d M Y', strtotime($inst['due_date'])) : '-' ?></td>
						<td class="text-end"><?= number_format((float) $inst['amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="total-row">
					<td colspan="3" class="text-end">Total Tagihan</td>
					<td class="text-end"><?= number_format($schedTotal, 2, ',', '.') ?></td>
				</tr>
			</tbody>
		</table>
	<?php endif; ?>

	<table class="signature-table">
		<tr>
			<td>
				<div>Signed for and behalf of :</div>
				<div>
					<strong>PT. Bina Dana Sejahtera <br>
						Pialang Asuransi dan Konsultan</strong>
				</div>
				<div class="signature-line">&nbsp;</div>
			</td>
			<td>
				<div>Confirmed by,</div>
				<div>
					<strong><?= htmlspecialchars($quote['client_name']) ?></strong>

					<br><br>
				</div>
				<div class="signature-line">&nbsp;</div>
			</td>
		</tr>
	</table>

	<div class="footer-note">
		<strong>Ketentuan Pembayaran Resmi Cash Before Cover (CBC):</strong><br>
		Sesuai regulasi Otoritas Jasa Keuangan (OJK), jaminan asuransi dinyatakan sah dan mengikat apabila nota tagihan premi
		ini telah dibayarkan lunas sesuai dengan tanggal jatuh tempo yang disepakati. Pembayaran mohon ditransfer penuh ke
		rekening resmi pialang.
	</div>

</body>

</html>