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
			color: #333;
			margin: 0;
			padding: 0;
		}

		.header-table,
		.meta-table,
		.items-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 25px;
		}

		.header-title {
			font-size: 18px;
			font-weight: bold;
			color: #6b21a8;
			text-transform: uppercase;
			margin: 0;
		}

		.text-muted {
			color: #666;
			font-size: 10px;
		}

		.text-end {
			text-align: right;
		}

		.text-center {
			text-align: center;
		}

		.badge-status {
			background-color: #f3e8ff;
			color: #6b21a8;
			padding: 4px 8px;
			border-radius: 4px;
			font-weight: bold;
			text-transform: uppercase;
			font-size: 10px;
			display: inline-block;
		}

		.meta-table td {
			padding: 5px_8px;
			vertical-align: top;
			border: 1px solid #e5e7eb;
		}

		.bg-gray-light {
			background-color: #f9fafb;
			font-weight: bold;
			color: #4b5563;
			width: 18%;
		}

		.items-table th {
			background-color: #6b21a8;
			color: #ffffff;
			padding: 8px;
			font-weight: bold;
			text-transform: uppercase;
			font-size: 10px;
			border: 1px solid #6b21a8;
		}

		.items-table td {
			padding: 7px_8px;
			border: 1px solid #e5e7eb;
			vertical-align: top;
		}

		.font-monospace {
			font-family: 'Courier New', Courier, monospace;
			font-weight: bold;
		}

		.grand-total-row td {
			background-color: #f3e8ff;
			color: #6b21a8;
			font-weight: bold;
			font-size: 13px;
			border-top: 2px solid #6b21a8;
			border-bottom: 2px solid #6b21a8;
		}

		.footer-note {
			margin-top: 30px;
			border: 1px solid #e5e7eb;
			background-color: #fafafa;
			padding: 10px;
			border-radius: 4px;
			font-size: 10px;
		}

		.signature-section {
			margin-top: 50px;
			width: 100%;
		}

		.signature-box {
			width: 200px;
			text-align: center;
			float: right;
		}

		.signature-line {
			margin-top: 75px;
			border-bottom: 1px solid #333;
			font-weight: bold;
		}

		.fw-bold {
			font-weight: bold;
		}
	</style>
</head>

<body>

	<table class="header-table">
		<tr>
			<td style="width: 60%;">
				<?php if (!empty($logo_base64)): ?>
					<img src="<?= $logo_base64 ?>" style="height: 45px; margin-bottom: 5px;" alt="Logo">
				<?php else: ?>
					<h2 style="color: #6b21a8; margin:0;">SMESCO EXPRESS</h2>
				<?php endif; ?>
				<div class="text-muted">PT Smesco Indonesia Express Insurance Brokerage</div>
			</td>
			<td class="text-end" style="vertical-align: bottom;">
				<h1 class="header-title">Quotation Slip</h1>
				<div class="badge-status" style="margin-top: 5px;"><?= htmlspecialchars($quote['status']) ?></div>
			</td>
		</tr>
	</table>

	<table class="meta-table">
		<tr>
			<td class="bg-gray-light">Quotation No :</td>
			<td class="font-monospace" style="width: 32%; color: #6b21a8;"><?= htmlspecialchars($quote['quotation_no']) ?></td>
			<td class="bg-gray-light">Client Name :</td>
			<td class="fw-bold" style="width: 32%;"><?= htmlspecialchars($quote['client_name']) ?></td>
		</tr>
		<tr>
			<td class="bg-gray-light">Type of Cover :</td>
			<td class="fw-bold"><?= htmlspecialchars($quote['type_of_cover']) ?></td>
			<td class="bg-gray-light">Interest Insured :</td>
			<td class="text-muted">As per item breakdown schedule underneath</td>
		</tr>
		<tr>
			<td class="bg-gray-light">Period Start :</td>
			<td class="font-monospace"><?= date('d F Y', strtotime($quote['period_start'])) ?></td>
			<td class="bg-gray-light">Insurer Utama :</td>
			<td class="fw-bold text-uppercase" style="color: #16a34a;"><?= htmlspecialchars($quote['insurer_name']) ?></td>
		</tr>
		<tr>
			<td class="bg-gray-light">Period End :</td>
			<td class="font-monospace"><?= date('d F Y', strtotime($quote['period_end'])) ?></td>
			<td class="bg-gray-light">Payment Method :</td>
			<td class="fw-bold text-uppercase"><?= htmlspecialchars($quote['payment_method']) ?></td>
		</tr>
		<?php if (!empty($quote['insured_name_qq'])): ?>
			<tr>
				<td class="bg-gray-light">QQ Interests :</td>
				<td colspan="3" class="fw-bold text-muted font-italic">QQ. <?= htmlspecialchars($quote['insured_name_qq']) ?></td>
			</tr>
		<?php endif; ?>
	</table>

	<?php if (!empty($sindikasi_insurers)): ?>
		<div style="margin-bottom: 8px; font-weight: bold; color: #6b21a8; text-transform: uppercase; font-size: 11px;">
			📋 Co-Insurance Underwriters Consortium Schedule
		</div>
		<table class="meta-table" style="margin-bottom: 25px;">
			<thead>
				<tr style="background-color: #f3e8ff; font-weight: bold; text-transform: uppercase; font-size: 9px; color: #6b21a8;">
					<td style="padding: 5px 8px;">Security Panel Underwriter Rekanan</td>
					<td style="padding: 5px 8px; text-align: center;" width="140">Kedudukan Tipe</td>
					<td style="padding: 5px 8px; text-align: right;" width="120">Share Porsi (%)</td>
					<td style="padding: 5px 8px; text-align: right;" width="150">Alokasi Nominal Premi</td>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($sindikasi_insurers as $ins): ?>
					<tr>
						<td class="fw-bold"><?= htmlspecialchars($ins['insurer_name']) ?></td>
						<td class="text-center">
							<span class="fw-bold" style="color: <?= strtolower($ins['type']) === 'lead' ? '#16a34a' : '#4b5563' ?>;">
								<?= strtolower($ins['type']) === 'lead' ? 'LEAD UNDERWRITER' : 'MEMBER UNDERWRITER' ?>
							</span>
						</td>
						<td class="text-end font-monospace" style="color: #2563eb;"><?= number_format($ins['share_percentage'], 2, ',', '.') ?> %</td>
						<td class="text-end font-monospace">IDR <?= number_format($ins['premium_share_amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<div style="margin-bottom: 8px; font-weight: bold; color: #333; text-transform: uppercase; font-size: 11px;">
		📊 Risk Object Breakdown and Tariff Schedule (SEOJK 2017 Compliance)
	</div>
	<table class="items-table">
		<thead>
			<tr>
				<th width="5%" class="text-center">No</th>
				<th width="12%" class="text-center">Code</th>
				<th width="45%">Description & Risk Location</th>
				<th width="15%" class="text-end">Sum Insured (IDR)</th>
				<th width="8%" class="text-center">Rate</th>
				<th width="15%" class="text-end">Premium (IDR)</th>
			</tr>
		</thead>
		<tbody>
			<?php if (!empty($items)): ?>
				<?php $no = 1;
				foreach ($items as $item): ?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td class="text-center font-monospace" style="color: #6b21a8;">[<?= htmlspecialchars($item['occupancy_code']) ?>]</td>
						<td>
							<div class="fw-bold text-dark"><?= htmlspecialchars($item['interest_insured']) ?></div>
							<div style="font-size: 9px; color: #666; margin-top: 3px;"><?= htmlspecialchars($item['risk_location']) ?></div>
						</td>
						<td class="text-end font-monospace"><?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
						<td class="text-center font-monospace" style="color: #2563eb;"><?= number_format($item['rate_percentage'], 6, '.', '') ?>%</td>
						<td class="text-end font-monospace fw-bold"><?= number_format($item['premium_amount'], 2, ',', '.') ?></td>
					</tr>
				<?php endforeach; ?>
			<?php else: ?>
				<tr>
					<td colspan="6" class="text-center text-muted">No items found for this quotation slip breakdown.</td>
				</tr>
			<?php endif; ?>

			<tr>
				<td colspan="5" class="text-end fw-bold" style="border-top: 1px solid #999;">TOTAL PREMIUM GROSS ACCUMULATION :</td>
				<td class="text-end font-monospace fw-bold" style="border-top: 1px solid #999;">IDR <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></td>
			</tr>
			<?php if ($quote['discount_nominal'] > 0): ?>
				<tr>
					<td colspan="5" class="text-end fw-bold text-danger">BROKERAGE DISCOUNT (<?= number_format($quote['discount_percentage'], 2) ?>%) :</td>
					<td class="text-end font-monospace text-danger fw-bold">- IDR <?= number_format($quote['discount_nominal'], 2, ',', '.') ?></td>
				</tr>
			<?php endif; ?>
			<tr>
				<td colspan="5" class="text-end" style="color: #666;">POLICY & ADMIN COST :</td>
				<td class="text-end font-monospace" style="color: #666;">IDR <?= number_format($quote['policy_cost'], 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td colspan="5" class="text-end" style="color: #666;">STAMP DUTY (METERAI) :</td>
				<td class="text-end font-monospace" style="color: #666;">IDR <?= number_format($quote['stamp_duty'], 2, ',', '.') ?></td>
			</tr>
			<tr class="grand-total-row">
				<td colspan="5" class="text-end" style="padding: 8px;">GRAND TOTAL NET PREMIUM BILL :</td>
				<td class="text-end font-monospace" style="padding: 8px;">IDR <?= number_format($quote['total_amount'], 2, ',', '.') ?></td>
			</tr>
		</tbody>
	</table>

	<div class="footer-note">
		<strong>Ketentuan Pembayaran Resmi Cash Before Cover (CBC):</strong><br>\
		Sesuai regulasi Otoritas Jasa Keuangan (OJK), jaminan asuransi dinyatakan sah dan mengikat apabila nota tagihan premi ini telah dibayarkan lunas sesuai dengan tanggal jatuh tempo yang disepakati. Pembayaran mohon ditransfer penuh ke rekening resmi pialang.
	</div>

	<div class="signature-section">
		<div class="signature-box">
			<div>Jakarta, <?= date('d F Y') ?></div>
			<div style="margin-top: 5px;">Authorized Signature,</div>
			<div class="signature-line"></div>
			<div style="font-size: 9px; color: #555; margin-top: 3px;">Technical Underwriter Division</div>
		</div>
		<div style="clear: both;"></div>
	</div>

</body>

</html>
