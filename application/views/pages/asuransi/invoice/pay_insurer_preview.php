<div class="container-fluid">

	<!-- ================================================================ -->
	<!-- HEADER -->
	<!-- ================================================================ -->

	<div class="d-flex align-items-center mb-3">

		<div>

			<h3 class="mb-1 font-weight-bold">
				<?= tabler_icon('eye') ?>
				Preview Pelunasan ke Asuransi
			</h3>

			<div class="text-muted">
				Periksa seluruh nilai sebelum pelunasan disahkan.
			</div>

		</div>

	</div>

	<!-- ================================================================ -->
	<!-- PREVIEW NOTICE -->
	<!-- ================================================================ -->

	<div class="alert alert-warning">

		<strong>
			Preview saja.
		</strong>

		Belum ada transaksi pembayaran atau jurnal accounting yang diposting.

	</div>

	<!-- ================================================================ -->
	<!-- INVOICE INFORMATION -->
	<!-- ================================================================ -->

	<div class="card mb-3">

		<div class="card-header">

			<h4 class="card-title mb-0">
				Informasi Invoice
			</h4>

		</div>

		<div class="card-body">

			<div class="row">

				<div class="col-md-4">

					<div class="text-muted small">
						Invoice
					</div>

					<div class="font-weight-bold">
						<?= htmlspecialchars(
							$invoice['invoice_no']
						) ?>
					</div>

				</div>

				<div class="col-md-4">

					<div class="text-muted small">
						Policy No.
					</div>

					<div class="font-weight-bold">
						<?= htmlspecialchars(
							$invoice['policy_no'] ?? '-'
						) ?>
					</div>

				</div>

				<div class="col-md-4">

					<div class="text-muted small">
						Status Invoice
					</div>

					<span class="badge bg-success text-white">
						<?= strtoupper(
							$invoice['status']
						) ?>
					</span>

				</div>

			</div>

		</div>

	</div>

	<!-- ================================================================ -->
	<!-- RECONCILIATION -->
	<!-- ================================================================ -->

	<div class="card mb-3">

		<div class="card-header bg-light">

			<h4 class="card-title mb-0">
				Rekonsiliasi Nilai Invoice
			</h4>

		</div>

		<div class="card-body p-0">

			<table class="table table-sm table-bordered mb-0">

				<tbody>

					<tr>

						<td>
							Gross Premium
						</td>

						<td class="text-right font-weight-bold">

							<?= $currency ?>

							<?= number_format(
								$gross_premium,
								2,
								',',
								'.'
							) ?>

						</td>

					</tr>

					<tr>

						<td>
							Premium Receivable
							<span class="text-muted">
								(10301)
							</span>
						</td>

						<td class="text-right">

							<?= $currency ?>

							<?= number_format(
								$premium_receivable,
								2,
								',',
								'.'
							) ?>

						</td>

					</tr>

					<tr>

						<td>
							Brokerage Receivable
							<span class="text-muted">
								(10402)
							</span>
						</td>

						<td class="text-right">

							<?= $currency ?>

							<?= number_format(
								$brokerage_receivable,
								2,
								',',
								'.'
							) ?>

						</td>

					</tr>

					<tr>

						<td>
							PPh23
							<span class="text-muted">
								(informasi rekonsiliasi)
							</span>
						</td>

						<td class="text-right">

							<?= $currency ?>

							<?= number_format(
								$pph23,
								2,
								',',
								'.'
							) ?>

						</td>

					</tr>

					<tr class="table-warning">

						<td class="font-weight-bold">

							Utang Premi
							<span class="text-muted">
								(20101)
							</span>

						</td>

						<td class="text-right font-weight-bold">

							<?= $currency ?>

							<?= number_format(
								$insurer_payable,
								2,
								',',
								'.'
							) ?>

						</td>

					</tr>

					<tr class="table-success">

						<td class="font-weight-bold">

							Total Pelunasan Utang Premi

						</td>

						<td class="text-right font-weight-bold">

							<?= $currency ?>

							<?= number_format(
								$total_disbursement,
								2,
								',',
								'.'
							) ?>

						</td>

					</tr>

				</tbody>

			</table>

		</div>

	</div>

	<!-- ================================================================ -->
	<!-- CO-INSURANCE BREAKDOWN -->
	<!-- ================================================================ -->

	<?php if ($is_co_insurance): ?>

		<div class="card mb-3">

			<div class="card-header bg-purple text-white">

				<h4 class="card-title mb-0 text-white">
					Breakdown Pelunasan Co-Insurance
				</h4>

			</div>

			<div class="card-body p-0">

				<table class="table table-sm table-bordered mb-0">

					<thead class="bg-light">

						<tr>

							<th>
								Asuransi
							</th>

							<th class="text-right">
								Share
							</th>

							<th class="text-right">
								Gross Premium
							</th>

							<th class="text-right">
								Brokerage
							</th>

							<th class="text-right">
								PPh23 dalam Utang Premi
							</th>

							<th class="text-right">
								Nominal Pelunasan
							</th>

						</tr>

					</thead>

					<tbody>

						<?php foreach (
							$settlement_rows
							as $row
						): ?>

							<tr>

								<td>

									<strong>
										<?= htmlspecialchars(
											$row['insurer_name']
										) ?>
									</strong>

									<div class="mt-1">

										<span class="badge bg-purple text-white">

											<?= strtoupper(
												$row['type']
											) ?>

										</span>

									</div>

								</td>

								<td class="text-right align-middle">

									<?= number_format(
										$row['share_percentage'],
										2,
										',',
										'.'
									) ?>%

								</td>

								<td class="text-right align-middle">

									<?= $currency ?>

									<?= number_format(
										$row['gross_premium'],
										2,
										',',
										'.'
									) ?>

								</td>

								<td class="text-right align-middle">

									<?= $currency ?>

									<?= number_format(
										$row['brokerage_amount'],
										2,
										',',
										'.'
									) ?>

								</td>

								<td class="text-right align-middle">

									<?= $currency ?>

									<?= number_format(
										$row['pph23_allocated'],
										2,
										',',
										'.'
									) ?>

								</td>

								<td class="text-right font-weight-bold text-primary align-middle">

									<?= $currency ?>

									<?= number_format(
										$row['net_disbursement'],
										2,
										',',
										'.'
									) ?>

								</td>

							</tr>

						<?php endforeach; ?>

					</tbody>

					<tfoot class="bg-light">

						<tr>

							<th colspan="5" class="text-right">

								TOTAL PELUNASAN

							</th>

							<th class="text-right">

								<?= $currency ?>

								<?= number_format(
									$total_disbursement,
									2,
									',',
									'.'
								) ?>

							</th>

						</tr>

					</tfoot>

				</table>

			</div>

		</div>

		<!-- ------------------------------------------------------------ -->
		<!-- CO-INSURANCE NOTE -->
		<!-- ------------------------------------------------------------ -->

		<div class="alert alert-info small">

			<strong>Catatan Co-Insurance:</strong>

			<div class="mt-1">

				<strong>PPh23 dalam Utang Premi</strong>
				hanya digunakan untuk rekonsiliasi nilai
				pelunasan terhadap akun
				<strong>20101 Utang Premi</strong>.

				Nilai tersebut <strong>bukan tambahan nominal transfer</strong>
				ke rekening masing-masing asuransi.

			</div>

		</div>

	<?php endif; ?>

	<!-- ================================================================ -->
	<!-- TRANSFER DETAILS -->
	<!-- ================================================================ -->

	<div class="card mb-3">

		<div class="card-header">

			<h4 class="card-title mb-0">
				Detail Transfer
			</h4>

		</div>

		<div class="card-body">

			<div class="row">

				<div class="col-md-4">

					<div class="text-muted small">
						Tanggal Transfer
					</div>

					<div class="font-weight-bold">
						<?= htmlspecialchars(
							$disbursement_date
						) ?>
					</div>

				</div>

				<div class="col-md-4">

					<div class="text-muted small">
						Referensi Bank
					</div>

					<div class="font-weight-bold">
						<?= htmlspecialchars(
							$payment_ref
						) ?>
					</div>

				</div>

				<div class="col-md-4">

					<div class="text-muted small">
						Kurs
					</div>

					<div class="font-weight-bold">
						<?= number_format(
							$exchange_rate,
							6,
							',',
							'.'
						) ?>

					</div>

				</div>

			</div>

		</div>

	</div>

	<!-- ================================================================ -->
	<!-- ACCOUNTING JOURNAL -->
	<!-- ================================================================ -->

	<div class="card mb-3 border-warning">

		<div class="card-header bg-warning text-dark">

			<h4 class="card-title mb-0">
				Preview Jurnal Accounting
			</h4>

		</div>

		<div class="card-body p-0">

			<table class="table table-sm table-bordered mb-0">

				<thead class="bg-light">

					<tr>

						<th>
							Transfer / Asuransi
						</th>

						<th>
							COA
						</th>

						<th>
							Nama Akun
						</th>

						<th class="text-right">
							Debet
						</th>

						<th class="text-right">
							Kredit
						</th>

					</tr>

				</thead>

				<tbody>

					<?php foreach (
						$journal_rows
						as $row
					): ?>

						<!-- ============================================= -->
						<!-- DR 20101 -->
						<!-- ============================================= -->

						<tr>

							<td rowspan="2"
								class="align-middle">

								<strong>
									<?= htmlspecialchars(
										$row['insurer_name']
									) ?>
								</strong>

								<div>

									<span class="badge bg-purple text-white">

										<?= strtoupper(
											$row['type']
										) ?>

									</span>

								</div>

							</td>

							<td>
								<strong>20101</strong>
							</td>

							<td>
								Utang Premi
							</td>

							<td class="text-right font-weight-bold">

								<?= $currency ?>

								<?= number_format(
									$row['disbursement_amount'],
									2,
									',',
									'.'
								) ?>

							</td>

							<td></td>

						</tr>

						<!-- ============================================= -->
						<!-- CR SOURCE BANK -->
						<!-- ============================================= -->

						<tr>

							<td>

								<strong>
									<?= htmlspecialchars(
										$row['source_bank_coa']
									) ?>
								</strong>

							</td>

							<td>
								Bank / Kas Sumber Dana
							</td>

							<td></td>

							<td class="text-right font-weight-bold">

								<?= $currency ?>

								<?= number_format(
									$row['disbursement_amount'],
									2,
									',',
									'.'
								) ?>

							</td>

						</tr>

					<?php endforeach; ?>

				</tbody>

				<tfoot class="bg-light">

					<tr>

						<th colspan="3"
							class="text-right">

							TOTAL

						</th>

						<th class="text-right">

							<?= $currency ?>

							<?= number_format(
								$journal_debit,
								2,
								',',
								'.'
							) ?>

						</th>

						<th class="text-right">

							<?= $currency ?>

							<?= number_format(
								$journal_credit,
								2,
								',',
								'.'
							) ?>

						</th>

					</tr>

				</tfoot>

			</table>

		</div>

	</div>

	<!-- ================================================================ -->
	<!-- JOURNAL STATUS -->
	<!-- ================================================================ -->

	<?php if ($journal_balanced): ?>

		<div class="alert alert-success">

			<?= tabler_icon('circle-check') ?>

			<strong>Jurnal Balance.</strong>

			Debet dan Kredit sama sebesar

			<strong>
				<?= $currency ?>

				<?= number_format(
					$journal_debit,
					2,
					',',
					'.'
				) ?>
			</strong>.

		</div>

	<?php else: ?>

		<div class="alert alert-danger">

			<strong>
				Jurnal tidak balance.
			</strong>

			Selisih:

			<?= $currency ?>

			<?= number_format(
				abs($journal_difference),
				2,
				',',
				'.'
			) ?>

		</div>

	<?php endif; ?>

	<!-- ================================================================ -->
	<!-- PPH23 -->
	<!-- ================================================================ -->

	<?php if ($pph23 > 0): ?>

		<div class="alert alert-info">

			<strong>
				PPh23 <?= $currency ?>
				<?= number_format(
					$pph23,
					2,
					',',
					'.'
				) ?>
			</strong>

			belum dijurnal pada settlement ini.

			<div class="mt-2">

				Jurnal PPh23 baru dilakukan setelah
				<strong>Bukti Potong PPh23 diverifikasi</strong>:

			</div>

			<div class="mt-2 font-weight-bold">

				DR 10711 -
				Uang Muka PPh Pasal 23

				<br>

				CR 40101 -
				Pendapatan Jasa Keperantaraan

			</div>

		</div>

	<?php endif; ?>

	<!-- ================================================================ -->
	<!-- CONFIRM FORM -->
	<!-- ================================================================ -->

	<div class="card border-success">

		<div class="card-body">

			<form
				action="<?= base_url(
							'asuransi/invoice/pay_insurer'
						) ?>"
				method="POST">

				<input
					type="hidden"
					name="<?= $this->security->get_csrf_token_name() ?>"
					value="<?= $this->security->get_csrf_hash() ?>">

				<input
					type="hidden"
					name="action"
					value="confirm">

				<input
					type="hidden"
					name="invoice_id"
					value="<?= $invoice['id'] ?>">

				<input
					type="hidden"
					name="disbursement_date"
					value="<?= htmlspecialchars(
								$disbursement_date
							) ?>">

				<input
					type="hidden"
					name="payment_ref"
					value="<?= htmlspecialchars(
								$payment_ref
							) ?>">

				<input
					type="hidden"
					name="notes"
					value="<?= htmlspecialchars(
								$notes
							) ?>">

				<?php if ($is_co_insurance): ?>

					<?php foreach ($settlement_rows as $row): ?>

						<input
							type="hidden"
							name="co_bank_info[<?= (int) $row['quotation_insurer_id'] ?>]"
							value="<?= htmlspecialchars(
										$row['bank_info']
									) ?>">

						<input
							type="hidden"
							name="co_source_bank_id[<?= (int) $row['quotation_insurer_id'] ?>]"
							value="<?= (int) $row['source_bank_id'] ?>">

					<?php endforeach; ?>

				<?php else: ?>
					<?php $row = $settlement_rows[0]; ?>
					<input type="hidden" name="insurer_bank_info"
						value="<?= htmlspecialchars($row['bank_info']) ?>">
					<input type="hidden" name="insurer_source_bank_id"
						value="<?= (int) $row['source_bank_id'] ?>">

				<?php endif; ?>

				<div class="d-flex justify-content-between">

					<a
						href="<?= base_url(
									'asuransi/invoice/view/' . $invoice['id']
								) ?>"
						class="btn btn-secondary">
						<?= tabler_icon('arrow-left') ?>
						Kembali
					</a>

					<button
						type="submit"
						class="btn btn-success font-weight-bold"
						<?= !$journal_balanced ? 'disabled' : '' ?>>
						<?= tabler_icon('check') ?>
						Sahkan Pelunasan ke Asuransi
					</button>

				</div>

			</form>

		</div>

	</div>

</div>