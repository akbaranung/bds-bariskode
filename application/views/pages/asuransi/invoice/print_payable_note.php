<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Payable Note - <?= htmlspecialchars($disbursement['disbursement_no']) ?></title>
	<style>
		body {
			font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
			font-size: 11pt;
			line-height: 1.4;
			color: #222;
		}

		.company-line {
			border-bottom: 2px solid #1e3a5f;
			padding-bottom: 8px;
			margin-bottom: 16px;
		}

		.title-box {
			border-top: 2px solid #1e3a5f;
			border-bottom: 2px solid #1e3a5f;
			text-align: center;
			padding: 6px 0;
			margin: 15px 0;
			background-color: #f3f4f6;
		}

		.main-title {
			font-weight: bold;
			font-size: 13pt;
			color: #1e3a5f;
			text-transform: uppercase;
		}

		.info-table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 15px;
		}

		.info-table td {
			padding: 3px 0;
			vertical-align: top;
			font-size: 10pt;
		}

		.breakdown-table {
			width: 100%;
			border-collapse: collapse;
			margin: 15px 0;
		}

		.breakdown-table th {
			background-color: #1e3a5f;
			color: #fff;
			padding: 6px;
			font-size: 9.5pt;
			text-transform: uppercase;
			border: 1px solid #1e3a5f;
		}

		.breakdown-table td {
			border: 1px solid #ccc;
			padding: 6px;
			font-size: 10pt;
		}

		.text-end {
			text-align: right;
		}

		.signature-line {
			border-top: 1px solid #000;
			margin-top: 70px;
			width: 200px;
		}
	</style>
</head>

<body>

	<div class="company-line">
		<?php if ($this->session->userdata('icon')): ?>
			<img src="<?= $this->session->userdata('icon') ?>" alt="BDS" style="height: 55px;">
		<?php else: ?>
			<div style="font-size: 16px; font-weight: bold; color: #1e3a5f;">PT. BINA DANA SEJAHTERA</div>
		<?php endif; ?>
	</div>

	<div class="title-box">
		<div class="main-title">INSURER DISBURSEMENT NOTE (NOTA PEMBAYARAN ASURANSI)</div>
		<div style="font-size: 9pt; color: #555;">No. Referensi: <strong><?= htmlspecialchars($disbursement['disbursement_no']) ?></strong></div>
	</div>

	<table class="info-table">
		<tr>
			<td style="width: 25%;">Kepada (Insurer)</td>
			<td style="width: 2%;">:</td>
			<td style="width: 73%;"><strong><?= htmlspecialchars($invoice['insurer_name']) ?></strong></td>
		</tr>
		<tr>
			<td>Tanggal Bayar Transfer</td>
			<td>:</td>
			<td><?= date('d F Y', strtotime($disbursement['disbursement_date'])) ?></td>
		</tr>
		<tr>
			<td>No. Ref Transfer Bank</td>
			<td>:</td>
			<td><?= htmlspecialchars($disbursement['payment_ref']) ?></td>
		</tr>
		<tr>
			<td>Nama Tertanggung (Client)</td>
			<td>:</td>
			<td><?= htmlspecialchars($invoice['client_name']) ?> <?= !empty($invoice['insured_name_qq']) ? '(QQ. ' . htmlspecialchars($invoice['insured_name_qq']) . ')' : '' ?></td>
		</tr>
		<tr>
			<td>No. Polis / Cover Note</td>
			<td>:</td>
			<td><?= !empty($invoice['policy_no']) ? htmlspecialchars($invoice['policy_no']) : htmlspecialchars($invoice['cover_note_no'] ?? '-') ?></td>
		</tr>
		<tr>
			<td>Ref. Invoice BDS</td>
			<td>:</td>
			<td><?= htmlspecialchars($invoice['invoice_no']) ?></td>
		</tr>
	</table>

	<!-- 📌 BREAKDOWN RINCIAN PEMBAYARAN GROSS - BROKERAGE = NET -->
	<h4 style="margin-bottom: 5px; font-size: 10pt; text-transform: uppercase;">Rincian Kalkulasi Pelunasan Premi Netto</h4>
	<?php $curr = $invoice['currency'] ?? 'IDR'; ?>
	<table class="breakdown-table">
		<thead>
			<tr>
				<th>Deskripsi Komponen Keuangan</th>
				<th class="text-end" style="width: 35%;">Jumlah Nominal (<?= $curr ?>)</th>
			</tr>
		</thead>
		<tbody>
			<tr>
				<td>Premi Gross Penutupan Polis (Gross Premium)</td>
				<td class="text-end"><?= $curr ?> <?= number_format($disbursement['gross_premium'], 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td>Dikurangi: Komisi Keperantaraan Pialang (Brokerage Fee)</td>
				<td class="text-end" style="color: #c53030;">- <?= $curr ?> <?= number_format($disbursement['brokerage_amount'], 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td>Ditambah: Biaya Polis & Materai</td>
				<td class="text-end"><?= $curr ?> <?= number_format((float)$invoice['policy_cost'] + (float)$invoice['stamp_duty'], 2, ',', '.') ?></td>
			</tr>
			<tr style="background-color: #f3f4f6; font-weight: bold; font-size: 11pt;">
				<td style="text-transform: uppercase; color: #1e3a5f;">Total Premi Netto Disetor ke Asuransi:</td>
				<td class="text-end" style="color: #1e3a5f;"><?= $curr ?> <?= number_format($disbursement['net_disbursement'], 2, ',', '.') ?></td>
			</tr>
		</tbody>
	</table>

	<?php if (!empty($disbursement['notes'])): ?>
		<div style="font-size: 9.5pt; margin-top: 10px;">
			<strong>Catatan Tambahan:</strong> <?= htmlspecialchars($disbursement['notes']) ?>
		</div>
	<?php endif; ?>

	<table style="width: 100%; margin-top: 40px; font-size: 10pt;">
		<tr>
			<td style="width: 60%;">
				<div style="font-size: 8.5pt; color: #666;">
					Diproses oleh: <strong><?= htmlspecialchars($disbursement['officer_name']) ?></strong><br>
					Waktu Diterbitkan: <?= date('d/m/Y H:i', strtotime($disbursement['created_at'])) ?>
				</div>
			</td>
			<td style="width: 40%; text-align: center;">
				<div>Jakarta, <?= date('d F Y', strtotime($disbursement['disbursement_date'])) ?></div>
				<div style="font-weight: bold; margin-top: 5px;">PT. Bina Dana Sejahtera</div>
				<div class="signature-line" style="margin: 70px auto 0 auto;"></div>
				<div style="font-size: 9pt; color: #555; margin-top: 4px;">Finance & Disbursement Officer</div>
			</td>
		</tr>
	</table>

</body>

</html>
