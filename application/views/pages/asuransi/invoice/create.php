<!-- asuransi/invoice/create.php -->
<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Finansial</h2>
				<p class="page-title">Penerbitan Invoice Tagihan Resmi</p>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>

		<form action="<?= base_url('asuransi/invoice/store') ?>" method="POST" id="form-invoice">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<div class="row row-cards">
				<div class="col-md-5">
					<div class="card">
						<div class="card-header">
							<h3 class="card-title">Parameter Administrasi Tagihan</h3>
						</div>
						<div class="card-body">

							<!-- Ganti bagian select option di dalam create.php kamu dengan kode ini -->
							<div class="mb-3">
								<label class="form-label required">Pilih Antrean Termin Tagihan (Installment Queue)</label>
								<select name="installment_id" id="installment-id" class="form-control font-weight-bold" required>
									<option value="">-- Pilih Antrean Berkas Cicilan Nasabah --</option>
									<?php foreach ($pending_installments as $inst): ?>
										<option value="<?= $inst['installment_id'] ?>">
											<?= htmlspecialchars($inst['quotation_no']) ?> - <?= htmlspecialchars($inst['client_name']) ?> [TERMIN <?= $inst['term_number'] ?> - Porsi: <?= number_format($inst['percentage'], 0) ?>%]
										</option>
									<?php endforeach; ?>
								</select>
								<small class="text-muted">Menampilkan daftar cicilan yang belum pernah ditagih oleh Finance.</small>
							</div>

							<div class="mb-3">
								<label class="form-label required">Tanggal Cetak Invoice (Invoice Date)</label>
								<input type="date" name="invoice_date" id="invoice-date" class="form-control" required value="<?= date('Y-m-d') ?>">
							</div>

							<div class="mb-3">
								<label class="form-label required">Tanggal Jatuh Tempo Pembayaran (Due Date)</label>
								<input type="date" name="due_date" id="due-date" class="form-control" required value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
								<small class="text-orange font-weight-bold">* Default termin pembayaran (TOP): 30 Hari kalender.</small>
							</div>

						</div>
					</div>
				</div>

				<div class="col-md-7">
					<div class="card border-blue" id="box-summary" style="display: none;">
						<div class="card-header bg-blue-lt">
							<h3 class="card-title font-weight-bold text-primary">Rangkuman Nilai Finansial (Read-Only Guard)</h3>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label text-muted small">Nama Klien / Nasabah Tertanggung</label>
								<input type="text" id="view-client-name" class="form-control font-weight-bold bg-light" readonly>
							</div>

							<div class="row">
								<div class="col-6">
									<div class="mb-3">
										<label class="form-label text-muted small">Jenis Jaminan (TypeOfCover)</label>
										<input type="text" id="view-cover" class="form-control small bg-light" readonly>
									</div>
								</div>
								<div class="col-6">
									<div class="mb-3">
										<label class="form-label text-muted small">Asuransi (Insurer)</label>
										<input type="text" id="view-insurer" class="form-control small bg-light" readonly>
									</div>
								</div>
							</div>

							<hr class="my-2">

							<div class="table-responsive">
								<table class="table table-sm table-borderless small mb-0">
									<tr>
										<td class="text-muted">Total Gross Premium (Premi Kotor)</td>
										<td class="text-right font-weight-bold text-dark" id="txt-gross">IDR 0,00</td>
									</tr>
									<tr class="text-orange">
										<td>Potongan Diskon Komersial Broker</td>
										<td class="text-right font-weight-bold" id="txt-discount">- IDR 0,00</td>
									</tr>
									<tr>
										<td class="text-muted">Biaya Administrasi Polis</td>
										<td class="text-right font-weight-bold text-dark" id="txt-policy">IDR 0,00</td>
									</tr>
									<tr>
										<td class="text-muted">Biaya Meterai Resmi (Stamp Duty)</td>
										<td class="text-right font-weight-bold text-dark" id="txt-stamp">IDR 0,00</td>
									</tr>
									<tr class="border-top bg-light" style="font-size: 115%;">
										<td class="font-weight-bold text-primary p-2">TOTAL AKUMULASI TAGIHAN (NET) :</td>
										<td class="text-right font-weight-bold text-primary p-2" id="txt-grand-total">IDR 0,00</td>
									</tr>
								</table>
							</div>

						</div>
						<div class="card-footer text-right">
							<a href="<?= base_url('invoice') ?>" class="btn btn-secondary">Batal</a>
							<button type="submit" class="btn btn-primary font-weight-bold">Sah & Terbitkan Invoice Tagihan</button>
						</div>
					</div>

					<div class="card text-center py-5 text-muted" id="box-placeholder">
						<div class="mb-2"><?= tabler_icon('file-search', 'icon-lg') ?></div>
						<div>Silakan pilih nomor berkas quotation di sebelah kiri untuk memuat rangkuman kalkulasi invoice keuangan.</div>
					</div>
				</div>

			</div>
		</form>

	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		$('#installment-id').change(function() {
			let installmentId = $(this).val();

			if (installmentId === '') {
				$('#box-summary').hide();
				$('#box-placeholder').show();
				return;
			}

			// Tembak request ke endpoint baru kita
			$.ajax({
				url: "<?= base_url('asuransi/invoice/get_installment_details/') ?>" + installmentId,
				type: "GET",
				dataType: "JSON",
				success: function(data) {
					// Suntik data teks identitas jaminan
					$('#view-client-name').val(data.client_name);
					$('#view-cover').val(data.type_of_cover.toUpperCase() + ' (TERM ' + data.term_number + ')');
					$('#view-insurer').val(data.insurer_name.toUpperCase());

					let formatter = new Intl.NumberFormat('id-ID', {
						minimumFractionDigits: 2
					});

					// Tampilkan rincian nominal tagihan khusus untuk termin ini saja!
					let isTermOne = (data.term_number == 1);
					let policyCost = isTermOne ? parseFloat(data.policy_cost) : 0;
					let stampDuty = isTermOne ? parseFloat(data.stamp_duty) : 0;
					let corePremium = parseFloat(data.installment_amount) - (policyCost + stampDuty);

					$('#txt-gross').text('IDR ' + formatter.format(corePremium));
					$('#txt-discount').text('IDR 0,00 (Sudah dikurangi di komersial)');
					$('#txt-policy').text('IDR ' + formatter.format(policyCost));
					$('#txt-stamp').text('IDR ' + formatter.format(stampDuty));

					// Ini nominal total tagihan bersih termin yang harus dibayar klien
					$('#txt-grand-total').text('IDR ' + formatter.format(data.installment_amount));

					$('#box-placeholder').hide();
					$('#box-summary').fadeIn();
				},
				error: function() {
					alert('Gagal mengambil draf finansial penawaran.');
				}
			});
		});
	});
</script>
