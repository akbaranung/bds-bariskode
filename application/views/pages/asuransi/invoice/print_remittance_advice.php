<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Remittance Advice and Tax - <?= htmlspecialchars($invoice['invoice_no']) ?></title>
	<style>
		@page {
			margin: 15px 20px;
		}

		body {
			font-family: Arial, Helvetica, sans-serif;
			font-size: 7pt;
			color: #000;
			margin: 0;
			padding: 0;
		}

		.company-header {
			font-weight: bold;
			font-size: 11pt;
			margin-bottom: 5px;
		}

		.report-title {
			text-align: center;
			font-weight: bold;
			font-size: 10pt;
			text-transform: uppercase;
			margin-bottom: 2px;
		}

		.report-file-id {
			text-align: right;
			font-size: 6.5pt;
			color: #333;
			margin-bottom: 2px;
		}

		.report-period {
			font-weight: bold;
			font-size: 8pt;
			margin-bottom: 8px;
		}

		.matrix-table {
			width: 100%;
			border-collapse: collapse;
			table-layout: fixed;
		}

		.matrix-table th {
			border: 1px solid #000;
			padding: 4px 2px;
			font-size: 6.5pt;
			font-weight: bold;
			text-align: center;
			background-color: #f2f2f2;
			word-wrap: break-word;
		}

		.matrix-table td {
			border: 1px solid #000;
			padding: 3px 2px;
			font-size: 6.5pt;
			vertical-align: middle;
			word-wrap: break-word;
		}

		.text-center {
			text-align: center;
		}

		.text-end {
			text-align: right;
		}

		.text-bold {
			font-weight: bold;
		}
	</style>
</head>

<body>

	<?php
	// 📌 SIMULASI MATEMATIKA FINANCIAL BREAKDOWN
	$gross         = (float)$invoice['total_premium_gross'];
	$brokeragePct  = (float)($quote['brokerage_fee_percentage'] ?? 0);
	$brokerageAmt  = ($gross * $brokeragePct) / 100;
	$brokerageVAT  = $brokerageAmt * 0.11; // PPN 11%
	$withholding   = $brokerageAmt * 0.02; // PPh 23 2%
	$others        = (float)$invoice['policy_cost'] + (float)$invoice['stamp_duty'];
	$othersVAT     = 0.00;
	$paymentAmount = (float)$invoice['total_amount'];

	// Data Pembayaran Masuk Klien
	$firstPayment   = !empty($payments) ? $payments[0] : null;
	$rcDate         = $firstPayment ? date('d/m/Y', strtotime($firstPayment['payment_date'])) : '-';
	$receivedAmount = 0;
	if (!empty($payments)) {
		foreach ($payments as $p) {
			$receivedAmount += (float)$p['amount_paid'];
		}
	}

	// Data Pelunasan Asuransi
	$paidDate = !empty($disbursement) ? date('d/m/Y', strtotime($disbursement['disbursement_date'])) : '-';
	$bankName = !empty($firstPayment['bank_reference']) ? $firstPayment['bank_reference'] : 'BANK PREMI';
	?>

	<div class="company-header">PT. Bina Dana Sejahtera</div>

	<div class="report-title">REMITTANCE ADVICE AND TAX</div>
	<div class="report-file-id">remittancetaxclient.jrxml</div>

	<div class="report-period">
		Period : <?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?> - <?= date('d/m/Y') ?>
	</div>

	<!-- 📌 MATRIKS 25 KOLOM DARI FILE EXCEL -->
	<table class="matrix-table">
		<thead>
			<tr>
				<th style="width: 2%;">No</th>
				<th style="width: 4%;">Date</th>
				<th style="width: 4%;">Due</th>
				<th style="width: 5%;">RQ ID</th>
				<th style="width: 6%;">Inv ID</th>
				<th style="width: 2%;">Ver</th>
				<th style="width: 7%;">Participant</th>
				<th style="width: 5%;">Type of Cover</th>
				<th style="width: 7%;">Insured</th>
				<th style="width: 6%;">Policy No</th>
				<th style="width: 3%;">Curr</th>
				<th style="width: 5%;">Gross</th>
				<th style="width: 4%;">Brokerage</th>
				<th style="width: 4%;">Brokerage VAT</th>
				<th style="width: 4%;">Withholding</th>
				<th style="width: 4%;">Others</th>
				<th style="width: 3%;">Others VAT</th>
				<th style="width: 5%;">Payment Amount</th>
				<th style="width: 4%;">Bank</th>
				<th style="width: 4%;">Account</th>
				<th style="width: 4%;">RC Date</th>
				<th style="width: 5%;">Received Amount</th>
				<th style="width: 4%;">Paid Date</th>
				<th style="width: 4%;">Tax Invoice</th>
				<th style="width: 4%;">Withholding Tax</th>
			</tr>
		</thead>
		<tbody>
			<tr>
				<td class="text-center">1</td>
				<td class="text-center"><?= date('d/m/Y', strtotime($invoice['invoice_date'])) ?></td>
				<td class="text-center"><?= date('d/m/Y', strtotime($invoice['due_date'])) ?></td>
				<td class="text-center"><?= htmlspecialchars($quote['quotation_no'] ?? '-') ?></td>
				<td class="text-center text-bold"><?= htmlspecialchars($invoice['invoice_no']) ?></td>
				<td class="text-center">1</td>
				<td><?= htmlspecialchars($invoice['insurer_name'] ?? '-') ?></td>
				<td><?= htmlspecialchars($invoice['type_of_cover']) ?></td>
				<td><?= htmlspecialchars($invoice['client_name']) ?></td>
				<td><?= htmlspecialchars(!empty($invoice['policy_no']) ? $invoice['policy_no'] : ($invoice['cover_note_no'] ?? '-')) ?></td>
				<td class="text-center"><?= htmlspecialchars($invoice['currency'] ?? 'IDR') ?></td>
				<td class="text-end"><?= number_format($gross, 0, ',', '.') ?></td>
				<td class="text-end"><?= number_format($brokerageAmt, 0, ',', '.') ?></td>
				<td class="text-end"><?= number_format($brokerageVAT, 0, ',', '.') ?></td>
				<td class="text-end"><?= number_format($withholding, 0, ',', '.') ?></td>
				<td class="text-end"><?= number_format($others, 0, ',', '.') ?></td>
				<td class="text-end"><?= number_format($othersVAT, 0, ',', '.') ?></td>
				<td class="text-end text-bold"><?= number_format($paymentAmount, 0, ',', '.') ?></td>
				<td class="text-center"><?= htmlspecialchars($bankName) ?></td>
				<td class="text-center">1525929619</td>
				<td class="text-center"><?= $rcDate ?></td>
				<td class="text-end text-bold"><?= number_format($receivedAmount, 0, ',', '.') ?></td>
				<td class="text-center"><?= $paidDate ?></td>
				<td class="text-center">-</td>
				<td class="text-center">-</td>
			</tr>
		</tbody>
	</table>

</body>

</html>
