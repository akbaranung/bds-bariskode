<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Placing Slip - <?= htmlspecialchars($placing['placing_no']) ?></title>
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
			background-color: #fef3c7;
			color: #d97706;
			padding: 4px 8px;
			font-weight: bold;
			border-radius: 4px;
			text-transform: uppercase;
			font-size: 10px;
		}

		.section-title {
			font-size: 13px;
			font-weight: bold;
			color: #1e40af;
			border-bottom: 2px solid #1e40af;
			padding-bottom: 4px;
			margin-top: 25px;
			margin-bottom: 10px;
			text-uppercase;
		}

		.meta-table td {
			padding: 4px 6px;
			vertical-align: top;
		}

		.items-table th {
			background-color: #f3f4f6;
			border: 1px solid #d1d5db;
			padding: 6px;
			font-weight: bold;
			text-transform: uppercase;
			font-size: 10px;
		}

		.items-table td {
			border: 1px solid #e5e7eb;
			padding: 6px;
			vertical-align: top;
		}

		.total-row td {
			font-weight: bold;
			background-color: #eff6ff;
			border: 1px solid #bfdbfe;
		}

		.text-blue {
			color: #2563eb;
		}

		.fw-bold {
			font-weight: bold;
		}

		.footer-note {
			margin-top: 40px;
			font-size: 10px;
			color: #4b5563;
			border-left: 3px solid #cbd5e1;
			padding-left: 8px;
		}
	</style>
</head>

<body>

	<table class="header-table">
		<tr>
			<td>
				<h1 class="header-title">BDS BROKERAGE SYSTEM</h1>
				<div class="text-muted">Divisi Operasional & Penempatan Risiko Pialang Asuransi Korporat</div>
			</td>
			<td class="text-end">
				<span class="badge-status">Draf Placing Slip</span>
			</td>
		</tr>
	</table>

	<div class="section-title">Ringkasan Dokumen Legal Pengajuan</div>
	<table class="meta-table">
		<tr>
			<td style="width: 20%;" class="text-muted">Nomor Berkas:</td>
			<td style="width: 30%;" class="fw-bold"><?= htmlspecialchars($placing['placing_no']) ?></td>
			<td style="width: 20%;" class="text-muted">Tanggal Order:</td>
			<td style="width: 30%; font-family: monospace;"><?= date('d F Y', strtotime($placing['created_at'])) ?></td>
		</tr>
		<tr>
			<td class="text-muted">Nama Klien (Debitur):</td>
			<td class="fw-bold text-blue"><?= htmlspecialchars($placing['client_name']) ?></td>
			<td class="text-muted">Target Insurer:</td>
			<td class="fw-bold text-uppercase"><?= htmlspecialchars($placing['insurer_name']) ?></td>
		</tr>
		<?php if (!empty($placing['insured_name_qq'])): ?>
			<tr>
				<td class="text-muted">QQ Jaminan Atas Nama:</td>
				<td colspan="3" class="fw-bold text-muted"><?= htmlspecialchars($placing['insured_name_qq']) ?></td>
			</tr>
		<?php endif; ?>
		<tr>
			<td class="text-muted">Jenis Klausul Cover:</td>
			<td class="fw-bold text-blue text-uppercase"><?= htmlspecialchars($placing['type_of_cover']) ?></td>
			<td class="text-muted">Periode Jaminan:</td>
			<td style="font-size: 10.5px;">
				<?= date('d M Y', strtotime($placing['period_start'])) ?> s/d <?= date('d M Y', strtotime($placing['period_end'])) ?>
			</td>
		</tr>
	</table>

	<div class="section-title">Rincian Komponen Nilai Objek Risiko (Placing Items)</div>
	<table class="items-table">
		<thead>
			<tr>
				<th class="text-center" style="width: 5%;">No</th>
				<th class="text-center" style="width: 12%;">Kode OJK</th>
				<th class="text-center" style="width: 15%;">Konstruksi</th>
				<th>Deskripsi Objek Jaminan (Interest Insured)</th>
				<th style="width: 23%;">Alamat Lokasi Risiko</th>
				<th class="text-end" style="width: 20%;">Nilai Pertanggungan</th>
			</tr>
		</thead>
		<tbody>
			<?php
			$totalSumInsured = 0;
			$no = 1;
			?>
			<?php foreach ($placing['items'] as $item): ?>
				<tr>
					<td class="text-center" style="color: #666;"><?= $no++ ?></td>
					<td class="text-center fw-bold" style="color: #4b5563; font-family: monospace;"><?= htmlspecialchars($item['occupancy_code']) ?></td>
					<td class="text-center fw-bold text-blue">Kelas <?= htmlspecialchars($item['construction_class'] ?? '1') ?></td>
					<td><strong><?= htmlspecialchars($item['interest_insured']) ?></strong></td>
					<td class="text-muted" style="font-size: 9.5px;"><?= htmlspecialchars($item['risk_location']) ?></td>
					<td class="text-end fw-bold" style="font-family: monospace;">IDR <?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
				</tr>
				<?php $totalSumInsured += $item['sum_insured']; ?>
			<?php endforeach; ?>

			<tr class="total-row">
				<td colspan="5" class="text-end" style="padding: 8px; text-transform: uppercase;">Total Accumulation Sum Insured (TSI) :</td>
				<td class="text-end text-blue" style="padding: 8px; font-family: monospace;">IDR <?= number_format($totalSumInsured, 2, ',', '.') ?></td>
			</tr>
		</tbody>
	</table>

	<div class="footer-note">
		<strong>Catatan Kepatuhan Regulasi Pialang Resmi:</strong><br>
		Dokumen penempatan risiko ini diterbitkan secara sah berdasarkan data master klasifikasi okupasi bangunan pialang komersial serta tunduk sepenuhnya pada peraturan Otoritas Jasa Keuangan (OJK) Republik Indonesia.
	</div>

</body>

</html>
