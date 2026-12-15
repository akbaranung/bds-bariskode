<!-- asuransi/placing/print_pdf.php -->
<!DOCTYPE html>
<html lang="id">

<head>
	<meta charset="UTF-8">
	<title>Placing Slip - <?= htmlspecialchars($placing['placing_no']) ?></title>
	<style>
		body {
			font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
			font-size: 11px;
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
			width: 100px;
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
			margin-bottom: 16px;
		}

		.info-table td {
			font-size: 10pt;
			padding: 3px 0;
			vertical-align: top;
		}

		.info-label {
			width: 25%;
			color: #333;
		}

		.info-colon {
			width: 2%;
		}

		.info-value {
			width: 73%;
			/* font-weight: 600; */
		}

		.particular-title {
			font-size: 12px;
			font-weight: bold;
			text-transform: uppercase;
			margin-bottom: 20px;
			margin-top: 20px;
		}

		.items-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 8px;
		}

		.items-table th {
			background-color: #1e3a5f;
			color: #fff;
			border: 1px solid #1e3a5f;
			padding: 6px;
			font-size: 10px;
			text-transform: uppercase;
			text-align: left;
		}

		.items-table td {
			border: 1px solid #ccc;
			padding: 6px;
			font-size: 10pt;
			vertical-align: top;
		}

		.text-end {
			text-align: right;
		}

		.text-center {
			text-align: center;
		}

		.total-row td {
			font-weight: bold;
			background-color: #eef2f7;
			border: 1px solid #c9d6e3;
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
			margin-top: 55px;
			padding-top: 4px;
		}

		.footer-note {
			margin-top: 40px;
			font-size: 9px;
			color: #666;
			border-top: 1px solid #ddd;
			padding-top: 8px;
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
	</style>
</head>

<body>

	<div class="company-line">
		<?php if ($this->session->userdata('icon')): ?>
			<img src="<?= $this->session->userdata('icon') ?>" alt="Bina Dana Sejahtera" style="height: 60px; margin-bottom: 4px;">
		<?php else: ?>
			<div class="company-name">BINA DANA SEJAHTERA (BDS)</div>
		<?php endif; ?>
	</div>

	<div class="status-note"><?= strtoupper(htmlspecialchars($placing['status'])) ?></div>

	<div class="to-block">
		<div class="to-label">To:</div>
		<div class="to-name"><?= htmlspecialchars($placing['insurer_name']) ?></div>
	</div>

	<table class="meta-right-table">
		<tr>
			<td></td>
			<td class="meta-label text-end">Date :</td>
			<td class="text-end" style="width: 140px;"><?= date('d F Y', strtotime($placing['created_at'])) ?></td>
		</tr>
		<tr>
			<td></td>
			<td class="meta-label text-end">Created By :</td>
			<td class="text-end"><?= htmlspecialchars($placing['creator_nama'] ?? $placing['created_by_name'] ?? '-') ?></td>
		</tr>
		<tr>
			<td></td>
			<td class="meta-label text-end">Account Officer :</td>
			<td class="text-end"><?= htmlspecialchars($placing['marketing_nama'] ?? $placing['marketing_name'] ?? '-') ?></td>
		</tr>
	</table>

	<div class="title-box">Placing Slip No. <?= htmlspecialchars($placing['placing_no']) ?></div>

	<div class="intro-text">
		Kami mengajukan penempatan risiko dengan informasi sebagaimana tercantum di bawah ini.
		Mohon ditandatangani dan dikembalikan salinannya sebagai konfirmasi persetujuan rate & jaminan.
	</div>

	<table class="info-table">
		<tr>
			<td class="info-label">Type of Cover</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($placing['type_of_cover']) ?><?php if ($flexasLabel = $this->ojk_m->fireCoverLabel($placing['tariff_scheme'] ?? null)): ?> (<?= htmlspecialchars($flexasLabel) ?>)<?php endif; ?></td>
		</tr>
		<tr>
			<td class="info-label">Currency</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($placing['currency'] ?? 'IDR') ?></td>
		</tr>
		<tr>
			<td class="info-label">The Insured (Client)</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($placing['client_name']) ?></td>
		</tr>
		<tr>
			<td class="info-label">Client Address</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($placing['client_address'] ?? '-') ?></td>
		</tr>

		<!-- 📌 PENAMBAHAN FIELD NAMA & ALAMAT QQ PADA PDF -->
		<?php if (!empty($placing['insured_name_qq'])): ?>
			<tr>
				<td class="info-label">QQ / Insured Name</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= htmlspecialchars($placing['insured_name_qq']) ?></td>
			</tr>
		<?php endif; ?>

		<?php if (!empty($placing['insured_address_qq'])): ?>
			<tr>
				<td class="info-label">QQ Address</td>
				<td class="info-colon">:</td>
				<td class="info-value"><?= nl2br(htmlspecialchars($placing['insured_address_qq'])) ?></td>
			</tr>
		<?php endif; ?>

		<tr>
			<td class="info-label">Period of Insurance</td>
			<td class="info-colon">:</td>
			<td class="info-value">
				<?php if (!empty($placing['period_start']) && !empty($placing['period_end'])): ?>
					<?= date('d M Y', strtotime($placing['period_start'])) ?> - <?= date('d M Y', strtotime($placing['period_end'])) ?>
				<?php else: ?>
					TBA (To Be Advised)
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td class="info-label">Target Insurer</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= htmlspecialchars($placing['insurer_name']) ?>, as a Leader 100%</td>
		</tr>
		<tr>
			<td class="info-label">Brokerage Fee</td>
			<td class="info-colon">:</td>
			<td class="info-value"><?= number_format($placing['brokerage_fee_percentage'] ?? 20.00, 2, ',', '.') ?>%</td>
		</tr>
	</table>
	</table>
	<div class="particular-title">Total Sum Insured / Interest Insured</div>

	<?php
	$itemCount = count($placing['items']);
	$totalSumInsured = 0;
	$curr = htmlspecialchars($placing['currency'] ?? 'IDR');
	foreach ($placing['items'] as $item) {
		$totalSumInsured += $item['sum_insured'];
	}
	?>

	<?php if ($itemCount > 1): ?>
		<!-- 📌 JIKA ITEM > 1: TAMPILKAN AS ATTACHED PADA HALAMAN UTAMA -->
		<table class="items-table">
			<thead>
				<tr>
					<th>Interest Insured & Risk Location</th>
					<th class="text-end" style="width: 35%;">Total TSI (<?= $curr ?>)</th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong>AS ATTACHED SCHEDULE</strong><br><span style="font-size: 9pt; color: #555;">(Rincian <?= $itemCount ?> lokasi/objek pertanggungan terlampir pada lembar belakang)</span></td>
					<td class="text-end font-weight-bold"><?= $curr ?> <?= number_format($totalSumInsured, 2, ',', '.') ?></td>
				</tr>
			</tbody>
		</table>
	<?php else: ?>
		<!-- JIKA ITEM = 1: TAMPILKAN LANGSUNG PADA HALAMAN UTAMA -->
		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 5%;">No</th>
					<th style="width: 12%;">Code</th>
					<th style="width: 28%;">Interest Insured</th>
					<th style="width: 30%;">Location</th>
					<th class="text-end" style="width: 25%;">Sum Insured</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 1;
				foreach ($placing['items'] as $item): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td class="text-center">
							<strong><?= !empty($item['occupancy_code']) ? htmlspecialchars($item['occupancy_code']) : '-' ?></strong>
							<?php if (!empty($item['construction_class'])): ?>
								<br><small style="font-size: 7.5px; color: #555;">Kls <?= htmlspecialchars($item['construction_class']) ?></small>
							<?php endif; ?>
						</td>
						<td><?= nl2br(htmlspecialchars($item['interest_insured'])) ?></td>
						<td><?= nl2br(htmlspecialchars($item['risk_location'])) ?></td>
						<td class="text-end"><?= $curr ?> <?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="total-row">
					<td colspan="4" class="text-end">Total Accumulation Sum Insured (TSI)</td>
					<td class="text-end"><?= $curr ?> <?= number_format($totalSumInsured, 2, ',', '.') ?></td>
				</tr>
			</tbody>
		</table>
	<?php endif; ?>


	<!-- 📌 JIKA ITEM > 1: BUAT PAGE BREAK UNTUK LAMPIRAN DEPAN BELAKANG -->
	<?php if ($itemCount > 1): ?>
		<div style="page-break-before: always;"></div>
		<div class="company-name" style="margin-top: 10px;">ATTACHMENT: SCHEDULE OF RISKS & LOCATIONS</div>
		<div style="font-size: 10pt; margin-bottom: 15px;">Lampiran Placing Slip No. <strong><?= htmlspecialchars($placing['placing_no']) ?></strong></div>

		<table class="items-table">
			<thead>
				<tr>
					<th style="width: 5%;" class="text-center">No</th>
					<th style="width: 12%;" class="text-center">Code</th>
					<th style="width: 25%;">Interest Insured</th>
					<th style="width: 28%;">Location</th>
					<th style="width: 10%;" class="text-center">Rate OJK (%)</th>
					<th style="width: 25%;" class="text-end">Sum Insured</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 1;
				foreach ($placing['items'] as $item): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td class="text-center">
							<strong><?= !empty($item['occupancy_code']) ? htmlspecialchars($item['occupancy_code']) : '-' ?></strong>
							<?php if (!empty($item['construction_class'])): ?>
								<br><small style="font-size: 7.5px; color: #555;">Kls <?= htmlspecialchars($item['construction_class']) ?></small>
							<?php endif; ?>
						</td>
						<td><?= nl2br(htmlspecialchars($item['interest_insured'])) ?></td>
						<td><?= nl2br(htmlspecialchars($item['risk_location'])) ?></td>
						<!-- 📌 PENAMBAHAN KOLOM RATE OJK (%) -->
						<td class="text-center">
							<?= format_rate_display($item['rate_percentage'] ?? $item['rate_ojk'] ?? 0) ?>%
						</td>
						<td class="text-end"><?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="total-row">
					<!-- 📌 ADJUST COLSPAN MENJADI 5 AGAR TOTAL POSISINYA PAS PAS DI BAWAH SUM INSURED -->
					<td colspan="5" class="text-end">Total Accumulation Sum Insured (TSI)</td>
					<td class="text-end"><?= $curr ?> <?= number_format($totalSumInsured, 2, ',', '.') ?></td>
				</tr>
			</tbody>
		</table>
	<?php endif; ?>

	<?php
	$extensions = $placing['extensions'] ?? [];

	$totalExtPremium = 0;
	foreach ($extensions as $e) {
		$totalExtPremium += (float) $e['premium_amount'];
	}
	$totalBasicPremium = 0;
	foreach ($placing['items'] as $it) {
		$totalBasicPremium += ((float) $it['sum_insured'] * (float) ($it['rate_percentage'] ?? 0)) / 100;
	}
	?>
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
						<td class="text-center"><?= $e['has_rate'] ? format_rate_display($e['rate_percentage']) . '%' : 'TBA' ?></td>
						<td class="text-end"><?= number_format($e['base_value'], 2, ',', '.') ?></td>
						<td class="text-end"><?= $e['has_rate'] ? number_format($e['premium_amount'], 2, ',', '.') : 'TBA' ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ($totalExtPremium > 0): ?>
					<tr class="total-row">
						<td colspan="3" class="text-end">TOTAL EXTENDED COVERAGE PREMIUM</td>
						<td class="text-end"><?= number_format($totalExtPremium, 2, ',', '.') ?></td>
					</tr>
				<?php endif; ?>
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

	<?= $placing['clauses_extensions'] ?>

	<div class="particular-title">Premium Calculation</div>
	<table class="calc-table">
		<?php if ($totalExtPremium > 0): ?>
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
				<td class="calc-value" style="border-top: 1px solid #999;"><strong><?= $curr ?> <?= number_format($placing['total_premium_gross'] ?? 0, 2, ',', '.') ?></strong></td>
			</tr>
		<?php else: ?>
			<tr>
				<td class="calc-label">Premium</td>
				<td class="calc-colon">:</td>
				<td class="calc-value"><?= $curr ?> <?= number_format($placing['total_premium_gross'] ?? 0, 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<?php if (!empty($placing['discount_nominal']) && $placing['discount_nominal'] > 0): ?>
			<tr>
				<td class="calc-label">Discount</td>
				<td class="calc-colon">:</td>
				<td class="calc-value">- <?= $curr ?> <?= number_format($placing['discount_nominal'], 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<!-- <tr>
			<td class="calc-label">Policy Cost</td>
			<td class="calc-colon">:</td>
			<td class="calc-value"><?= $curr ?> <?= number_format($placing['policy_cost'] ?? 0, 2, ',', '.') ?></td>
		</tr>
		<tr>
			<td class="calc-label">Stamp Duty</td>
			<td class="calc-colon">:</td>
			<td class="calc-value"><?= $curr ?> <?= number_format($placing['stamp_duty'] ?? 0, 2, ',', '.') ?></td>
		</tr> -->
		<?php if (!empty($placing['others_cost']) && $placing['others_cost'] > 0): ?>
			<tr>
				<td class="calc-label">Extra Premium</td>
				<td class="calc-colon">:</td>
				<td class="calc-value"><?= $curr ?> <?= number_format($placing['others_cost'], 2, ',', '.') ?></td>
			</tr>
		<?php endif; ?>
		<tr class="calc-total-row">
			<td class="calc-label">Total, <?= $curr ?></td>
			<td class="calc-colon"></td>
			<td class="calc-value"><?= $curr ?> <?= number_format($placing['total_amount'] ?? 0, 2, ',', '.') ?></td>
		</tr>
	</table>

	<table class="signature-table">
		<tr>
			<td>
				<div>Signed for and behalf of :</div>
				<div><strong>BDS Brokerage System</strong></div>
				<div class="signature-line">&nbsp;</div>
			</td>
			<td>
				<div>Confirmed by,</div>
				<div><strong><?= htmlspecialchars($placing['insurer_name']) ?></strong></div>
				<div class="signature-line">&nbsp;</div>
			</td>
		</tr>
	</table>

	<div class="footer-note">
		Dokumen penempatan risiko ini diterbitkan secara sah berdasarkan data master klasifikasi okupasi bangunan pialang komersial
		serta tunduk sepenuhnya pada peraturan Otoritas Jasa Keuangan (OJK) Republik Indonesia.
	</div>

</body>

</html>