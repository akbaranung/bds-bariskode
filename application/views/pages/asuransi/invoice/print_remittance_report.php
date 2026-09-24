<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<title>Remittance Advice and Tax Report</title>
	<style>
		@page {
			margin: 15px 15px;
		}

		body {
			font-family: Arial, Helvetica, sans-serif;
			font-size: 5.5pt;
			color: #000;
			margin: 0;
			padding: 0;
		}

		.company-header {
			font-weight: bold;
			font-size: 11pt;
			margin-bottom: 4px;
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
			font-size: 6pt;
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
			padding: 4px 1px;
			font-size: 6pt;
			font-weight: bold;
			text-align: center;
			background-color: #f2f2f2;
			word-wrap: break-word;
		}

		.matrix-table td {
			border: 1px solid #000;
			padding: 3px 1px;
			font-size: 5.3pt;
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

		.total-row {
			background-color: #e6e6e6;
			font-weight: bold;
		}
	</style>
</head>

<body>

	<div class="company-header">PT. Bina Dana Sejahtera</div>

	<div class="report-title">REMITTANCE ADVICE AND TAX</div>

	<div class="report-period">
		Period : <?= date('d/m/Y', strtotime($from_date)) ?> - <?= date('d/m/Y', strtotime($to_date)) ?>
	</div>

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
			<?php if (empty($invoices)): ?>
				<tr>
					<td colspan="25" class="text-center" style="padding: 10px;">Tidak ada data transaksi invoice pada periode tanggal ini.</td>
				</tr>
			<?php else: ?>
				<?php
				$no = 1;
				// Inisialisasi Variable Totaling Baris
				$totGross = $totBrok = $totBrokVAT = $totWith = $totOthers = $totOthersVAT = $totPayAmt = $totRecAmt = 0;

				foreach ($invoices as $inv):
					$gross         = (float)$inv['total_premium_gross'];
					$brokeragePct  = (float)($inv['brokerage_fee_percentage'] ?? 0);
					$brokerageAmt  = ($gross * $brokeragePct) / 100;
					$brokerageVAT  = $brokerageAmt * 0.11; // PPN 11%
					$withholding   = $brokerageAmt * 0.02; // PPh 23 2%
					$others        = (float)$inv['policy_cost'] + (float)$inv['stamp_duty'];
					$othersVAT     = 0.00;
					$paymentAmount = (float)$inv['total_amount'];

					// Hitung Penerimaan Kas Masuk
					$firstPayment   = !empty($inv['payments']) ? $inv['payments'][0] : null;
					$rcDate         = $firstPayment ? date('d/m/Y', strtotime($firstPayment['payment_date'])) : '-';
					$receivedAmount = 0;
					if (!empty($inv['payments'])) {
						foreach ($inv['payments'] as $p) {
							$receivedAmount += (float)$p['amount_paid'];
						}
					}

					// Data Pelunasan Asuransi
					$disb     = $inv['disbursement'];
					$paidDate = $disb ? date('d/m/Y', strtotime($disb['disbursement_date'])) : '-';
					$bankName = $firstPayment ? $firstPayment['bank_reference'] : 'BANK PREMI';

					// Akumulasi Grand Total
					$totGross     += $gross;
					$totBrok      += $brokerageAmt;
					$totBrokVAT   += $brokerageVAT;
					$totWith      += $withholding;
					$totOthers    += $others;
					$totOthersVAT += $othersVAT;
					$totPayAmt    += $paymentAmount;
					$totRecAmt    += $receivedAmount;
				?>
					<tr>
						<td class="text-center"><?= $no++ ?></td>
						<td class="text-center"><?= date('d/m/Y', strtotime($inv['invoice_date'])) ?></td>
						<td class="text-center"><?= date('d/m/Y', strtotime($inv['due_date'])) ?></td>
						<td class="text-center"><?= htmlspecialchars($inv['quotation_no'] ?? '-') ?></td>
						<td class="text-center text-bold"><?= htmlspecialchars($inv['invoice_no']) ?></td>
						<td class="text-center">1</td>
						<td><?= htmlspecialchars($inv['insurer_name'] ?? '-') ?></td>
						<td><?= htmlspecialchars($inv['type_of_cover']) ?></td>
						<td><?= htmlspecialchars($inv['client_name']) ?></td>
						<td><?= htmlspecialchars(!empty($inv['policy_no']) ? $inv['policy_no'] : ($inv['cover_note_no'] ?? '-')) ?></td>
						<td class="text-center"><?= htmlspecialchars($inv['currency'] ?? 'IDR') ?></td>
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
				<?php endforeach; ?>

				<!-- BARIS GRAND TOTAL AKUMULASI -->
				<tr class="total-row">
					<td colspan="11" class="text-center text-bold">GRAND TOTAL</td>
					<td class="text-end"><?= number_format($totGross, 0, ',', '.') ?></td>
					<td class="text-end"><?= number_format($totBrok, 0, ',', '.') ?></td>
					<td class="text-end"><?= number_format($totBrokVAT, 0, ',', '.') ?></td>
					<td class="text-end"><?= number_format($totWith, 0, ',', '.') ?></td>
					<td class="text-end"><?= number_format($totOthers, 0, ',', '.') ?></td>
					<td class="text-end"><?= number_format($totOthersVAT, 0, ',', '.') ?></td>
					<td class="text-end"><?= number_format($totPayAmt, 0, ',', '.') ?></td>
					<td colspan="3"></td>
					<td class="text-end"><?= number_format($totRecAmt, 0, ',', '.') ?></td>
					<td colspan="3"></td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>

</body>

</html>
