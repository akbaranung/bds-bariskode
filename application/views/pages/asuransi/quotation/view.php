<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Pratinjau Komersial</h2>
				<p class="page-title">Quotation: <?= htmlspecialchars($quote['quotation_no']) ?></p>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<?php if (in_array($quote['status'], ['quoted', 'confirmed'])): ?>
					<button type="button" class="btn btn-outline-danger font-weight-bold" data-toggle="modal" data-target="#modal-cancel-quote">
						<?= tabler_icon('square-x') ?> Batalkan Penawaran
					</button>
				<?php endif; ?>
				<?php if ($quote['status'] === 'quoted' && in_array($userRole, ['superadmin', 'marketing', 'underwriter'])): ?>
					<a href="<?= base_url('asuransi/quotation/confirm/' . $quote['id']) ?>" class="btn btn-outline-success me-2" onclick="return confirm('Apakah Anda yakin nasabah sudah menyetujui (Deal) tarif premi pada quotation ini?');">
						<?= tabler_icon('check') ?> Konfirmasi Deal Klien
					</a>
				<?php endif; ?>
				<a href="<?= base_url('asuransi/quotation/print_pdf/' . $quote['id']) ?>" class="btn btn-outline-primary" target="_blank">
					<?= tabler_icon('file-download') ?> Unduh PDF Resmi
				</a>
				<a href="<?= base_url('asuransi/quotation') ?>" class="btn btn-outline-secondary ms-2">
					Kembali ke List
				</a>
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
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('success') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>
		<div class="card card-lg">
			<div class="card-body">
				<div class="row mb-4">
					<div class="col-6">
						<p class="h5 text-uppercase font-weight-bold text-purple">BDS BROKERAGE SYSTEM</p>
						<address class="small text-muted">
							Pusat Operasional Pialang Asuransi<br>
							Jakarta, Indonesia<br>
							Email: corporate@bds-broker.co.id
						</address>
					</div>
					<div class="col-6 text-right">
						<div class="subheader">STATUS DOKUMEN</div>
						<span class="badge bg-primary text-white text-uppercase font-weight-bold p-2" style="font-size: 85%;">
							PROPOSAL PENAWARAN
						</span>
						<div class="mt-3 small text-muted">
							<span class="font-weight-bold">No. Quotation:</span> <?= htmlspecialchars($quote['quotation_no']) ?><br>
							<span class="font-weight-bold">Masa Berlaku Penawaran:</span> <?= htmlspecialchars($quote['validity_days']) ?> Hari Kerja
						</div>
					</div>
				</div>

				<hr class="my-4">

				<div class="row row-cards mb-4">
					<div class="col-md-6 small">
						<div class="text-muted text-uppercase mb-1">Pihak Tertanggung (The Insured)</div>
						<div class="font-weight-bold h6 mb-1"><?= htmlspecialchars($quote['client_name']) ?></div>
						<?php if (!empty($quote['insured_name_qq'])): ?>
							<div class="text-orange mb-2"><strong>QQ:</strong> <?= htmlspecialchars($quote['insured_name_qq']) ?></div>
						<?php endif; ?>
						<div class="small text-muted" style="max-width: 350px;">
							<span class="font-weight-bold">Alamat Legal Klien:</span><br>
							<?= nl2br(htmlspecialchars($quote['client_address'] ?? '')) ?>
						</div>
					</div>

					<div class="col-md-6">
						<div class="text-muted text-uppercase mb-1">Kondisi Pertanggungan Polis</div>
						<table class="table table-sm table-borderless small mt-1">
							<tr>
								<td width="200" class="text-muted px-0">Perusahaan Penanggung</td>
								<td width="10" class="px-0">:</td>
								<td class="font-weight-bold px-0 text-uppercase"><?= htmlspecialchars($quote['insurer_name']) ?> (Share: <?= number_format($quote['insurer_share_percentage'], 0) ?>%)</td>
							</tr>
							<tr>
								<td class="text-muted px-0">Jenis Jaminan (Cover)</td>
								<td class="px-0">:</td>
								<td class="font-weight-bold px-0 text-primary text-uppercase"><?= htmlspecialchars($quote['type_of_cover']) ?></td>
							</tr>
							<tr>
								<td class="text-muted px-0">Periode Jaminan</td>
								<td class="px-0">:</td>
								<td class="px-0">
									<span class="font-weight-bold"><?= date('d M Y', strtotime($quote['period_start'])) ?></span>
									s/d
									<span class="font-weight-bold"><?= date('d M Y', strtotime($quote['period_end'])) ?></span>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<div class="table-responsive mt-4">
					<table class="table table-transparent table-bordered card-table">
						<thead class="thead-light text-uppercase">
							<tr class="bg-light">
								<th class="text-center" width="40">No</th>
								<th>Deskripsi Jaminan & Lokasi Risiko</th>
								<th class="text-right" width="200">Sum Insured (TSI)</th>
								<th class="text-center" width="100">Rate (%)</th>
								<th class="text-right" width="180">Premium Gross</th>
							</tr>
						</thead>
						<tbody>
							<?php $no = 1; ?>
							<?php foreach ($quote['items'] as $item): ?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td style="white-space: normal;">
										<span class="font-weight-bold"><?= htmlspecialchars($item['interest_insured']) ?></span>
										<div class="small text-muted">Lokasi: <?= htmlspecialchars($item['risk_location']) ?> (Okupasi: <?= htmlspecialchars($item['occupancy_code']) ?>)</div>
									</td>
									<td class="text-right font-weight-bold">IDR <?= number_format($item['sum_insured'], 2, ',', '.') ?></td>
									<td class="text-center text-primary font-weight-bold"><?= number_format($item['rate_percentage'], 4, ',', '.') ?>%</td>
									<td class="text-right font-weight-bold text-dark">IDR <?= number_format($item['premium_amount'], 2, ',', '.') ?></td>
								</tr>
							<?php endforeach; ?>

							<tr>
								<td colspan="4" class="text-right text-uppercase font-weight-bold">Total Premium Gross (Kotor) :</td>
								<td class="text-right font-weight-bold text-dark">IDR <?= number_format($quote['total_premium_gross'], 2, ',', '.') ?></td>
							</tr>
							<?php if ($quote['discount_nominal'] > 0): ?>
								<tr>
									<td colspan="4" class="text-right text-uppercase text-orange font-weight-bold">Diskon Komersial Broker (<?= number_format($quote['discount_percentage'], 2) ?>%) :</td>
									<td class="text-right font-weight-bold text-orange">- IDR <?= number_format($quote['discount_nominal'], 2, ',', '.') ?></td>
								</tr>
							<?php endif; ?>
							<tr>
								<td colspan="4" class="text-right text-muted">Biaya Polis & Administrasi :</td>
								<td class="text-right text-muted">IDR <?= number_format($quote['policy_cost'], 2, ',', '.') ?></td>
							</tr>
							<tr>
								<td colspan="4" class="text-right text-muted">Meterai Resmi Negara (Stamp Duty) :</td>
								<td class="text-right text-muted">IDR <?= number_format($quote['stamp_duty'], 2, ',', '.') ?></td>
							</tr>
							<tr class="bg-primary-lt">
								<td colspan="4" class="text-right text-uppercase font-weight-bold text-primary h6 mb-0">Grand Total Premium Bill (Bersih) :</td>
								<td class="text-right text-primary font-weight-bold h6 mb-0">
									IDR <?= number_format($quote['total_amount'], 2, ',', '.') ?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="p-3 bg-light rounded-2 mt-4 text-muted small">
					<p class="mb-0"><strong>Catatan Ketentuan Pembayaran:</strong> Nota penawaran indikatif ini wajib disetujui oleh tertanggung dalam waktu maksimal <?= htmlspecialchars($quote['validity_days']) ?> hari sejak diterbitkan. Pelunasan tagihan premi wajib diselesaikan dalam jangka waktu <?= htmlspecialchars($quote['payment_method_days']) ?> hari kalender setelah nota invoice resmi dicetak.</p>
				</div>

			</div>
		</div>

	</div>
</div>
<div class="modal modal-blur fade" id="modal-cancel-quote" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content shadow-lg">
			<div class="modal-header bg-danger-lt">
				<h5 class="modal-title font-weight-bold text-danger"><?= tabler_icon('alert-triangle') ?> Otorisasi Pembatalan Transaksi Penawaran</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
			<form action="<?= base_url('asuransi/quotation/cancel_process/' . $quote['id']) ?>" method="POST" id="form-cancel-validation">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label required font-weight-bold text-dark">Pilih Intensi Pembatalan Berkas</label>
						<select name="cancel_reason_type" id="cancel-reason-type" class="form-control font-weight-bold text-blue" required>
							<option value="revision">BATAL KARENA REVISI (Rollback Status Placing Ke Approved)</option>
							<option value="void">BATAL MUTLAK / TIDAK JADI (Kunci Mati Semua Berkas Hulu-Hilir)</option>
						</select>
						<small class="form-hint text-muted mt-3" id="hint-cancel-msg">
							*Opsi Revisi akan mengaktifkan kembali tombol konversi di halaman detail Placing tanpa perlu input ulang baris aset dari awal.
						</small>
					</div>

					<div class="mb-0">
						<label class="form-label required font-weight-bold text-dark">Tulis Alasan Pembatalan Resmi (Minutes of Meeting)</label>
						<textarea name="cancel_notes" class="form-control text-uppercase font-monospace text-danger" rows="3" maxlength="500" placeholder="E.G., NASABAH MINTA PERUBAHAN TERM CICILAN / TENDER DIBATALKAN OLEH OWNER..." required></textarea>
					</div>
				</div>

				<div class="modal-footer bg-light">
					<button type="button" class="btn btn-link link-secondary me-auto" data-dismiss="modal">Tutup</button>
					<button type="submit" class="btn btn-danger font-weight-bold" onclick="return confirm('Apakah Anda yakin ingin memproses pembatalan dokumen ini? Tindakan ini akan dicatat ke dalam Audit Trail Log.')">
						<?= tabler_icon('square-x') ?> Eksekusi Pembatalan Berkas
					</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		// Berikan hint text interaktif di dalam modal saat dropdown berubah intensi
		$('#cancel-reason-type').change(function() {
			if ($(this).val() === 'revision') {
				$('#hint-cancel-msg').html('<span class="text-blue font-weight-bold">*Opsi Revisi:</span> Status berkas Placing hulu akan dikembalikan ke <strong>APPROVED</strong>. Tombol konversi menyala kembali, tim Marketing tinggal klik untuk revisi cetak skema ulang sat-set tanpa ketik ulang data fisik aset.');
			} else {
				$('#hint-cancel-msg').html('<span class="text-danger font-weight-bold">*Opsi Void Mutlak:</span> Berkas ini dan berkas Placing hulu akan diubah berstatus <strong>CANCELLED</strong> dan dikunci total selamanya dari sistem operasional.');
			}
		});
	});
</script>