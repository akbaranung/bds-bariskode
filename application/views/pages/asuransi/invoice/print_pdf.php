<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Invoice - <?= htmlspecialchars($invoice['invoice_no']) ?></title>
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
			margin-bottom: 20px;
		}

		.header-title {
			font-size: 18px;
			font-weight: bold;
			color: #1e40af;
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
			background-color: #fee2e2;
			color: #b91c1c;
			padding: 4px 8px;
			font-weight: bold;
			border-radius: 4px;
			text-transform: uppercase;
			font-size: 9px;
			display: inline-block;
		}

		.section-title {
			font-size: 11px;
			text-transform: uppercase;
			color: #374151;
			font-weight: bold;
			background-color: #f3f4f6;
			padding: 4px 6px;
			margin-bottom: 8px;
			border-left: 3px solid #1e40af;
		}

		.fw-bold {
			font-weight: bold;
		}

		.text-blue {
			color: #1e40af;
		}

		.text-red {
			color: #b91c1c;
		}

		.items-table th {
			background-color: #f9fafb;
			font-weight: bold;
			border: 1px solid #e5e7eb;
			padding: 8px;
		}

		.items-table td {
			border: 1px solid #e5e7eb;
			padding: 8px;
			vertical-align: top;
		}

		.grand-total-row {
			font-weight: bold;
			font-size: 12px;
			background-color: #fee2e2;
			color: #b91c1c;
		}

		.bank-box {
			background-color: #eff6ff;
			border: 1px dashed #1e40af;
			padding: 10px;
			font-size: 10px;
			border-radius: 4px;
		}
	</style>
</head>

<body>

	<table class="header-table">
		<tr>
			<td style="width: 50%; vertical-align: top;">
				<?php if (!empty($logo_base64)): ?>
					<img src="<?= $logo_base64 ?>" style="height: 40px; margin-bottom: 5px;" alt="Logo Kantor">
				<?php else: ?>
					<p class="header-title">BDS BROKERAGE SYSTEM</p>
				<?php endif; ?>
				<br><span class="text-muted">Divisi Finansial & Tagihan Pialang Asuransi</span>
			</td>
			<td style="width: 50%; text-align: right; vertical-align: top;">
				<div style="margin-bottom: 4px;"><span class="badge-status">NOTA PENAGIHAN RESMI (INVOICE)</span></div>
				<span class="text-muted">
					<strong>No. Invoice:</strong> <?= htmlspecialchars($invoice['invoice_no']) ?><br>
					<strong>Tanggal Cetak:</strong> <?= date('d M Y', strtotime($invoice['invoice_date'])) ?><br>
					<strong class="text-red">Jatuh Tempo:</strong> <?= date('d M Y', strtotime($invoice['due_date'])) ?>
				</span>
			</td>
		</tr>
	</table>

	<hr style="border: none; border-top: 1px solid #e5e7eb; margin-bottom: 20px;">

	<table class="meta-table">
		<tr>
			<td style="width: 50%; vertical-align: top; padding-right: 15px;">
				<div class="section-title">Ditagihkan Kepada (Debitur Klien)</div>
				<div class="fw-bold" style="font-size: 12px; margin-bottom: 2px;"><?= htmlspecialchars($invoice['client_name']) ?></div>
				<div class="text-muted" style="line-height: 1.4;">
					<strong>Alamat Legal Penagihan:</strong><br>
					<?= nl2br(htmlspecialchars($invoice['client_address'])) ?>
				</div>
			</td>

			<td style="width: 50%; vertical-align: top;">
				<div class="section-title">Keterangan Jaminan Risiko Polis</div>
				<table style="width: 100%; font-size: 11px;">
					<tr>
						<td style="width: 35%; color: #666; padding: 2px 0;">Maskapai Asuransi</td>
						<td style="width: 5%; color: #666;">:</td>
						<td style="font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($invoice['insurer_name']) ?></td>
					</tr>
					<tr>
						<td style="color: #666; padding: 2px 0;">Jenis Jaminan</td>
						<td style="color: #666;">:</td>
						<td class="text-blue fw-bold" style="text-transform: uppercase;"><?= htmlspecialchars($invoice['type_of_cover']) ?></td>
					</tr>
					<tr>
						<td style="color: #666; padding: 2px 0;">Masa Jaminan</td>
						<td style="color: #666;">:</td>
						<td><?= date('d M Y', strtotime($invoice['period_start'])) ?> s/d <?= date('d M Y', strtotime($invoice['period_end'])) ?></td>
					</tr>
				</table>
			</td>
		</tr>
	</table>

	<div class="section-title">Breakdown Distribusi Hak Finansial Premi</div>
	<table class="items-table">
		<thead>
			<tr>
				<th class="text-center" style="width: 8%;">No</th>
				<th style="width: 62%;">Deskripsi Komponen Tagihan Keuangan</th>
				<th class="text-end" style="width: 30%;">Jumlah Nominal (IDR)</th>
			</tr>
		</thead>
		<tbody>
			<tr>
				<td class="text-center" style="color:#666;">1</td>
				<td><strong>Biaya Premi Pokok Jaminan Asuransi (Gross Premium)</strong></td>
				<td class="text-end">IDR <?= number_format($invoice['total_premium_gross'], 2, ',', '.') ?></td>
			</tr>
			<?php if ($invoice['discount_nominal'] > 0): ?>
				<tr style="color: #ea580c;">
					<td class="text-center">2</td>
					<td><strong>Potongan Diskon Komersial Pialang Asuransi</strong></td>
					<td class="text-end">- IDR <?= number_format($invoice['discount_nominal'], 2, ',', '.') ?></td>
				</tr>
			<?php endif; ?>
			<tr>
				<td class="text-center" style="color:#666;"><?= $invoice['discount_nominal'] > 0 ? '3' : '2' ?></td>
				<td><strong>Biaya Cetak Buku Polis & Administrasi Kantor</strong></td>
				<td class="text-end">IDR <?= number_format($invoice['policy_cost'], 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td class="text-center" style="color:#666;"><?= $invoice['discount_nominal'] > 0 ? '4' : '3' ?></td>
				<td><strong>Bea Meterai Perjanjian Hukum Negara Resmi (Stamp Duty)</strong></td>
				<td class="text-end">IDR <?= number_format($invoice['stamp_duty'], 2, ',', '.') ?></td>
			</tr>
			<tr class="grand-total-row">
				<td colspan="2" class="text-end" style="padding: 10px;">TOTAL TAGIHAN BERSIH (NET PREMIUM DUE) :</td>
				<td class="text-end" style="padding: 10px;">IDR <?= number_format($invoice['total_amount'], 2, ',', '.') ?></td>
			</tr>
		</tbody>
	</table>

	<table style="width: 100%; margin-top: 15px;">
		<tr>
			<td style="width: 55%; vertical-align: top; padding-right: 15px; font-size: 9px; color: #666; line-height: 1.4;">
				<strong>Klausul Ketentuan Pembayaran CBC:</strong><br>
				Pembayaran premi resmi wajib disetor tunai atau transfer penuh sebelum tanggal batas akhir jatuh tempo penagihan (CBC). Kegagalan pelunasan hak keuangan berakibat pada pembatalan jaminan asuransi sepihak oleh maskapai perasuransian terkait.
			</td>
			<td style="width: 45%; vertical-align: top;">
				<div class="bank-box">
					<strong>Informasi Rekening Bank Kantor Pusat:</strong><br>
					Bank Mandiri Kantor Cabang Jakarta Pusat<br>
					<strong>No. Rekening:</strong> 123-00-9988776-5<br>
					<strong>Atas Nama:</strong> PT BDS PIALANG ASURANSI INDONESIA
				</div>
			</td>
		</tr>
	</table>

</body>

</html>
