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
			font-weight: bold;
			border-radius: 4px;
			text-transform: uppercase;
			font-size: 10px;
		}

		.section-title {
			font-size: 13px;
			font-weight: bold;
			color: #6b21a8;
			border-bottom: 2px solid #6b21a8;
			padding-bottom: 4px;
			margin-top: 20px;
			margin-bottom: 8px;
			text-transform: uppercase;
		}

		.meta-table td {
			padding: 4px 6px;
			vertical-align: top;
		}

		.items-table th {
			background-color: #f9fafb;
			border: 1px solid #e5e7eb;
			padding: 6px;
			font-weight: bold;
			text-transform: uppercase;
			font-size: 9.5px;
		}

		.items-table td {
			border: 1px solid #f3f4f6;
			padding: 6px;
			vertical-align: top;
		}

		.total-row td {
			font-weight: bold;
			background-color: #faf5ff;
			border: 1px solid #e9d5ff;
		}

		.grand-total-row td {
			font-weight: bold;
			background-color: #f3e8ff;
			color: #6b21a8;
			border: 2px solid #c084fc;
			font-size: 12px;
		}

		.text-purple {
			color: #7c3aed;
		}

		.fw-bold {
			font-weight: bold;
		}

		.footer-note {
			margin-top: 30px;
			font-size: 10px;
			color: #4b5563;
			border-left: 3px solid #d8b4fe;
			padding-left: 8px;
		}
	</style>
</head>

<body>

	<table class="header-table">
		<tr>
			<td>
				<h1 class="header-title">BDS BROKERAGE SYSTEM</h1>
				<div class="text-muted">Lembar Nota Penawaran Resmi Komersial (Quotation Slip)</div>
			</td>
			<td class="text-end">
				<span class="badge-status"><?= htmlspecialchars($quote['status']) ?></span>
			</td>
		</tr>
	</table>

	<div class="section-title">Identitas Penutupan Risiko Jaminan</div>
	<table class="meta-table">
		<tr>
			<td style="width: 20%;" class="text-muted">No. Quotation Penawaran:</td>
			<td style="width: 30%;" class="fw-bold text-purple"><?= htmlspecialchars($quote['quotation_no']) ?></td>
			<td style="width: 20%;" class="text-muted">Metode Pembayaran:</td>
			<td style="width: 30%;" class="fw-bold text-uppercase text-purple"><?= htmlspecialchars($quote['payment_method']) ?></td>
		</tr>
		<tr>
			<td class="text-muted">Nama Klien Kemitraan:</td>
			<td class="fw-bold"><?= htmlspecialchars($quote['client_name']) ?></td>
			<td class="text-muted">Masa Berlaku Berkas:</td>
			<td><strong><?= htmlspecialchars($quote['validity_days']) ?> Hari Kalender</strong> sejak terbit</td>
		</tr>
		<?php if (!empty($quote['insured_name_qq'])): ?>
			<tr>
				<td class="text-muted">Atas Nama QQ Jaminan:</td>
				<td colspan="3" class="fw-bold text-muted"><?= htmlspecialchars($quote['insured_name_qq']) ?></td>
			</tr>
		<?php endif; ?>
		<tr>
			<td class="text-muted">Jenis Jaminan Lini Usaha:</td>
			<td class="fw-bold text-purple text-uppercase"><?= htmlspecialchars($quote['type_of_cover']) ?></td>
			<td class="text-muted">Masa Pertanggungan:</td>
			<td style="font-family: monospace;">
				<?= date('d M Y', strtotime($quote['period_start'])) ?> s/d <?= date('d M Y', strtotime($quote['period_end'])) ?>
			</td>
		</tr>
		<tr>
			<td class="text-muted">Maskapai Penanggung:</td>
			<td class="fw-bold text-uppercase" colspan="3"><?= htmlspecialchars($quote['insurer_name']) ?></td>
		</tr>
	</table>

	<div class="section-title">Kalkulasi Struktur Premi Jaminan (Quotation Items Summary)</div>
	<table class="items-table">
		<thead>
			<tr>
				<th class="text-center" style="width: 5%;">No</th>
				<th class="text-center" style="width: 10%;">Kode</th>
				<th class="text-center" style="width: 12%;">Konstruksi</th>
				<th>Deskripsi Objek Jaminan Aset & Lokasi Risiko</th>
				<th class="text-end" style="width: 20%;">Nilai Pertanggungan</th>
				<th class="text-end" style="width: 12%;">Rate (%)</th>
				<th class="text-end" style="width: 18%;">Premi Pokok</th>
			</tr>
		</thead>
		<tbody>
			<?php $no = 1; ?>
			<?php foreach ($quote['items'] as $item): ?>
				<tr>
					<td class="text-center" style="color: #666;"><?= $no++ ?></td>
					<td class="text-center fw-bold" style="color: #4b5563; font-family: monospace;"><?= htmlspecialchars($item['occupancy_code']) ?></td>
					<td class="text-center text-purple fw-bold">Kelas <?= htmlspecialchars($item['construction_class'] ?? '1') ?></td>
					<td>
						<strong><?= htmlspecialchars($item['interest_insured']) ?></strong>
						<div class="text-muted" style="font-size: 9px; margin-top: 2px;">Lokasi: <?= htmlspecialchars($item['risk_location']) ?></div>
						<div class="text-muted" style="font-size: 8.5px; font-style: italic; color: #7c3aed;">(Tarif patuh ketentuan regulasi SEOJK No.6/SEOJK.05/2017)</div>
					</td>
					<td class="text-end font-monospace">IDR <?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
					<td class="text-end font-monospace text-purple fw-bold"><?= number_format($item['rate_percentage'], 4, ',', '.') ?>%</td>
					<td class="text-end font-monospace fw-bold">IDR <?= number_format($item['premium_amount'], 2, ',', '.') ?></td>
				</tr>
			<?php endforeach; ?>

			<tr class="total-row">
				<td colspan="4" class="text-end">TOTAL ACCUMULATION SUM INSURED (TSI) :</td>
				<td class="text-end font-monospace">IDR <?= number_format($quote['total_sum_insured'], 2, ',', '.') ?></td>
				<td class="text-end text-purple">SUM GROSS:</td>
				<td class="text-end font-monospace text-purple">IDR <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></td>
			</tr>
			<?php if ($quote['discount_nominal'] > 0): ?>
				<tr class="total-row" style="color: #ea580c;">
					<td colspan="6" class="text-end fw-bold">BROKERAGE DISCOUNT (<?= number_format($quote['discount_percentage'], 2) ?>%) :</td>
					<td class="text-end font-monospace">- IDR <?= number_format($quote['discount_nominal'], 2, ',', '.') ?></td>
				</tr>
			<?php endif; ?>
			<tr>
				<td colspan="6" class="text-end" style="color: #666;">POLICY & ADMIN COST :</td>
				<td class="text-end font-monospace" style="color: #666;">IDR <?= number_format($quote['policy_cost'], 2, ',', '.') ?></td>
			</tr>
			<tr>
				<td colspan="6" class="text-end" style="color: #666;">STAMP DUTY (METERAI) :</td>
				<td class="text-end font-monospace" style="color: #666;">IDR <?= number_format($quote['stamp_duty'], 2, ',', '.') ?></td>
			</tr>
			<tr class="grand-total-row">
				<td colspan="6" class="text-end" style="padding: 8px;">GRAND TOTAL NET PREMIUM BILL :</td>
				<td class="text-end font-monospace" style="padding: 8px;">IDR <?= number_format($quote['total_amount'], 2, ',', '.') ?></td>
			</tr>
		</tbody>
	</table>

	<div class="footer-note">
		<strong>Ketentuan Pembayaran Resmi Cash Before Cover (CBC):</strong><br>
		Sesuai regulasi Otoritas Jasa Keuangan (OJK), jaminan asuransi dinyatakan aktif mengikat secara hukum apabila pelunasan dana premi bersih murni telah masuk efektif ke rekening koran pialang pengetatan BDS dalam waktu <strong><?= htmlspecialchars($quote['payment_method_days']) ?> hari kalender</strong> sejak diterbitkannya nota tagihan invoice resmi.
	</div>

</body>

</html>
