<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Pratinjau Berkas</h2>
				<p class="text-muted">Placing Slip: <?= htmlspecialchars($placing['placing_no']) ?></p>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<!-- Tombol Approve Rate -->
				<?php if ($placing['status'] === 'placed' && in_array($userRole, ['superadmin', 'underwriter'])): ?>
					<a href="<?= base_url('asuransi/placing/approve_rate/' . $placing['id']) ?>" class="btn btn-warning me-2 text-white">
						<?= tabler_icon('shield-check') ?> Input Rate & Approve
					</a>
				<?php endif; ?>

				<!-- Tombol Convert to Quotation -->
				<?php if ($placing['status'] === 'approved' && in_array($userRole, ['superadmin', 'marketing', 'underwriter'])): ?>
					<a href="<?= base_url('asuransi/quotation/convert_from_placing/' . $placing['id']) ?>" class="btn btn-pink me-2">
						<?= tabler_icon('arrows-join') ?> Convert to Quotation
					</a>
				<?php endif; ?>

				<!-- 📌 EDIT PLACING: Hanya aktif jika belum 'quoted' -->
				<?php if ($placing['status'] !== 'quoted'): ?>
					<a href="<?= base_url('asuransi/placing/edit/' . $placing['id']) ?>" class="btn btn-outline-warning me-2">
						<?= tabler_icon('edit') ?> Edit Placing
					</a>
				<?php else: ?>
					<span class="d-inline-block me-2" data-toggle="tooltip" data-placement="top" title="Placing sudah di-convert ke Quotation dan tidak dapat di-edit">
						<button class="btn btn-outline-secondary" disabled>
							<?= tabler_icon('edit') ?> Edit Placing
						</button>
					</span>
				<?php endif; ?>

				<!-- 📌 CETAK/UNDUH DOKUMEN: Hanya bisa jika status sudah 'quoted' -->

				<button type="button" class="btn btn-primary me-2" data-toggle="modal" data-target="#modal-pdf-clauses">
					<?= tabler_icon('file-download') ?> Unduh PDF
				</button>
				<?php if ($placing['status'] === 'quoted'): ?>
					<!-- <button type="button" class="btn btn-primary me-2" data-toggle="modal" data-target="#modal-pdf-clauses">
						<?= tabler_icon('file-download') ?> Unduh PDF Resmi
					</button> -->
					<!-- <a href="<?= base_url('asuransi/placing/print_word/' . $placing['id']) ?>" class="btn btn-pill btn-outline-info me-2">
						<?= tabler_icon('file-text') ?> Unduh Word (.docx)
					</a> -->
				<?php else: ?>
					<!-- <span class="d-inline-block me-2" data-toggle="tooltip" data-placement="top" title="Placing belum bisa dicetak karena data Quotation belum dibuat/terisi">
						<button class="btn btn-secondary me-2" disabled>
							<?= tabler_icon('file-download') ?> Unduh PDF Resmi
						</button>
					</span> -->
				<?php endif; ?>

				<a href="<?= base_url('asuransi/placing') ?>" class="btn btn-secondary ms-2">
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

		<?php if ($placing['status'] === 'placed'): ?>
			<div class="alert alert-warning" role="alert">
				<div class="d-flex">
					<div>
						<span class="fe fe-alert-triangle fe-16 mr-2"></span>
					</div>
					<div class="ms-2">
						Dokumen ini berstatus <strong>Diajukan (Placed)</strong>. Menunggu verifikasi persetujuan suku premi (Rate Approval) resmi dari pihak <strong><?= htmlspecialchars($placing['insurer_name']) ?></strong> sebelum bisa dikonversi menjadi Quotation Penawaran Klien.
					</div>
				</div>
			</div>
		<?php endif; ?>

		<div class="card card-lg">
			<div class="card-body">
				<div class="row mb-4">
					<div class="col-6">
						<p class="h5 text-uppercase font-weight-bold text-pink">BDS BROKERAGE SYSTEM</p>
						<address class="small text-muted">
							Pusat Operasional Pialang Asuransi<br>
							Jakarta, Indonesia<br>
							Email: corporate@bds-broker.co.id
						</address>
					</div>
					<div class="col-6 text-right">
						<div class="subheader">STATUS DOKUMEN</div>
						<span class="badge bg-warning text-white text-uppercase font-weight-bold p-2" style="font-size: 85%;">
							<?= htmlspecialchars($placing['status']) ?>
						</span>
						<div class="mt-3 small text-muted">
							<span class="font-weight-bold">No. Placing:</span> <?= htmlspecialchars($placing['placing_no']) ?><br>
							<span class="font-weight-bold">Tanggal Terbit:</span> <?= date('d M Y H:i', strtotime($placing['created_at'])) ?> WIB<br>
							<span class="font-weight-bold">Created By:</span> <?= htmlspecialchars($placing['creator_nama'] ?? $placing['created_by_name'] ?? 'System') ?>
						</div>
					</div>
				</div>

				<hr class="my-4">

				<div class="row row-cards mb-4">
					<div class="col-md-6">
						<div class="text-muted subheader mb-1 text-uppercase">Pihak Tertanggung (The Insured)</div>
						<div class="font-weight-bold mb-1">
							<?= htmlspecialchars($placing['client_name']) ?> <?= !empty($placing['cab_segmentasi']) ? htmlspecialchars($placing['cab_segmentasi']) : '' ?>
						</div>


						<div class="small" style="max-width: 350px;">
							<span class="font-weight-bold">Alamat Legal Klien:</span><br>
							<span class="text-muted"><?= nl2br(htmlspecialchars($placing['client_address'] ?? 'Alamat belum diinput.')) ?></span>
						</div>

						<!-- 📌 [PENYESUAIAN] DUA BARIS INFORMASI QQ: NAMA & ALAMAT QQ -->
						<?php if (!empty($placing['insured_name_qq'])): ?>
							<div class="small text-warning font-weight-bold mb-1">
								QQ Name: <?= htmlspecialchars($placing['insured_name_qq']) ?>
							</div>
						<?php endif; ?>

						<?php if (!empty($placing['insured_address_qq'])): ?>
							<div class="small text-muted mb-2">
								<span class="font-weight-bold text-dark">Alamat QQ:</span><br>
								<?= nl2br(htmlspecialchars($placing['insured_address_qq'])) ?>
							</div>
						<?php endif; ?>
					</div>

					<div class="col-md-6">
						<div class="text-muted subheader mb-1 text-uppercase">Parameter Jaminan & Penanggung</div>
						<table class="table table-sm table-borderless small mt-1">
							<tr>
								<td width="150" class="text-muted px-0">Target Insurer</td>
								<td width="10" class="px-0">:</td>
								<td class="font-weight-bold px-0 text-uppercase"><?= htmlspecialchars($placing['insurer_name']) ?></td>
							</tr>
							<tr>
								<td class="text-muted px-0">Type of Cover</td>
								<td class="px-0">:</td>
								<td class="font-weight-bold px-0 text-primary text-uppercase"><?= htmlspecialchars($placing['type_of_cover']) ?>
									<?php if ($flexasLabel = $this->ojk_m->fireCoverLabel($placing['tariff_scheme'] ?? null)): ?>
										<span class="badge bg-orange-lt text-orange ms-1"><?= htmlspecialchars($flexasLabel) ?></span>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<td class="text-muted px-0">Currency</td>
								<td class="px-0">:</td>
								<td class="px-0"><span class="badge bg-blue-lt font-weight-bold"><?= htmlspecialchars($placing['currency'] ?? 'IDR') ?></span></td>
							</tr>
							<tr>
								<td class="text-muted px-0">Marketing / AO</td>
								<td class="px-0">:</td>
								<td class="font-weight-bold px-0 text-dark"><?= htmlspecialchars($placing['marketing_nama'] ?? $placing['marketing_nama'] ?? '-') ?></td>
							</tr>
							<tr>
								<td class="text-muted px-0">Period of Insurance</td>
								<td class="px-0">:</td>
								<td class="px-0">
									<?php if (!empty($placing['period_start']) && !empty($placing['period_end'])) : ?>
										<span class="font-weight-bold"><?= date('d M Y', strtotime($placing['period_start'])) ?></span>
										s/d
										<span class="font-weight-bold"><?= date('d M Y', strtotime($placing['period_end'])) ?></span>
									<?php else : ?>
										<span class="font-weight-bold text-danger">TBA (To Be Advised)</span>
									<?php endif ?>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<div class="table-responsive mt-4">
					<table class="table table-transparent table-responsive table-hover card-table" width="100%">
						<thead class="thead-light text-uppercase small">
							<tr class="bg-light">
								<th class="text-center" width="50">No</th>
								<th class="text-center" width="140">Okupasi & Kelas</th>
								<th>Deskripsi Objek Jaminan (Interest Insured)</th>
								<th width="300">Alamat Lokasi Risiko (Risk Location)</th>
								<th class="text-right" width="250">Nilai Pertanggungan (Sum Insured)</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$totalSumInsured = 0;
							$curr = htmlspecialchars($placing['currency'] ?? 'IDR');
							$no = 1;
							?>
							<?php foreach ($placing['items'] as $item): ?>
								<tr>
									<td class="text-center text-muted"><?= $no++ ?></td>
									<td class="text-center">
										<?php if (!empty($item['occupancy_code'])): ?>
											<span class="badge bg-secondary text-white font-weight-bold"><?= htmlspecialchars($item['occupancy_code']) ?></span>
										<?php else: ?>
											<span class="text-muted">-</span>
										<?php endif; ?>
										<?php if (!empty($item['construction_class'])): ?>
											<div class="small text-blue mt-1">Kelas <?= htmlspecialchars($item['construction_class']) ?></div>
										<?php endif; ?>
									</td>
									<td style="white-space: normal;">
										<span class="font-weight-bold"><?= nl2br(htmlspecialchars($item['interest_insured'])) ?></span>
									</td>
									<td style="white-space: normal;" class="small text-muted">
										<?= nl2br(htmlspecialchars($item['risk_location'])) ?>
										<?php if (!empty($item['region_regency'])): ?>
											<div class="mt-1 text-info">
												<?= htmlspecialchars($item['region_regency'] . ', ' . $item['region_province']) ?>
												&middot; Zona gempa bumi <?= (int) $item['region_eq_zone'] ?>
												<?php if (!empty($item['eq_structure'])): ?>
													&middot; <?= $item['eq_structure'] === 'steel_wood_rc' ? 'Steel/Wood/RC' : 'Others' ?><?= !empty($item['eq_floors']) ? ', ' . (int) $item['eq_floors'] . ' lantai' : '' ?>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</td>
									<td class="text-right font-weight-bold">
										<?= $curr ?> <?= number_format($item['sum_insured'], 2, ',', '.') ?>
									</td>
								</tr>
								<?php $totalSumInsured += $item['sum_insured']; ?>
							<?php endforeach; ?>

							<tr class="bg-light">
								<td colspan="4" class="text-right text-uppercase font-weight-bold">Total Accumulation Sum Insured (TSI) :</td>
								<td class="text-right text-primary font-weight-bold h5 mb-0">
									<?= $curr ?> <?= number_format($totalSumInsured, 2, ',', '.') ?>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<?php if (!empty($placing['extensions'])): ?>
					<div class="mt-4">
						<div class="text-muted subheader mb-2 text-uppercase">Perluasan Jaminan (Extended Coverage)</div>
						<div class="table-responsive">
							<table class="table table-sm table-hover">
								<thead class="thead-light text-uppercase small">
									<tr class="bg-light">
										<th>Nama Perluasan</th>
										<th class="text-right" width="250">Basis Nilai</th>
										<th class="text-center" width="130">Rate</th>
										<th class="text-right" width="220">Premi</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($placing['extensions'] as $e): ?>
										<tr>
											<td class="font-weight-bold">
												<?= htmlspecialchars($e['name']) ?>
												<?php if ($e['is_bi']): ?><small class="text-muted d-block font-weight-normal">rate = jumlah rate item + perluasan lain</small><?php if (!empty($e['indemnity_label'])): ?><small class="text-muted d-block font-weight-normal">Indemnity: <?= htmlspecialchars($e['indemnity_label']) ?> (<?= (float) $e['indemnity_factor_1'] ?>% x <?= (float) $e['indemnity_factor_2'] ?>%)</small><?php endif; ?><?php endif; ?>
											</td>
											<td class="text-right">
												<?= $curr ?> <?= number_format($e['base_value'], 2, ',', '.') ?>
												<?php if (!empty($e['custom_value'])): ?><span class="badge bg-blue-lt text-blue">custom</span><?php endif; ?>
											</td>
											<td class="text-center">
												<?= $e['has_rate'] ? format_rate_display($e['rate_percentage']) . '%' : '<span class="text-muted">belum di-approve</span>' ?>
											</td>
											<td class="text-right">
												<?= $e['has_rate'] ? $curr . ' ' . number_format($e['premium_amount'], 2, ',', '.') : '<span class="text-muted">—</span>' ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				<?php endif; ?>

				<?php if (!empty($eq_terms['applicable'])): ?>
					<div class="mt-4">
						<div class="text-muted subheader mb-2 text-uppercase">Ketentuan Gempa Bumi (OJK)</div>
						<table class="table table-sm table-borderless small mb-1">
							<?php if (!empty($eq_terms['deductible'])): ?>
								<tr>
									<td width="220" class="text-muted px-0">Deductible</td>
									<td class="px-0">
										<strong><?= htmlspecialchars($eq_terms['deductible']['text']) ?></strong>
										<div class="text-muted">Kategori <?= htmlspecialchars($eq_terms['deductible']['category']) ?> (<?= htmlspecialchars($eq_terms['deductible']['category_label']) ?>)</div>
									</td>
								</tr>
							<?php endif; ?>
							<?php if (!empty($eq_terms['bi'])): ?>
								<tr>
									<td class="text-muted px-0">Minimum Hari Business Interruption</td>
									<td class="px-0">
										<strong><?= htmlspecialchars($eq_terms['bi']['text']) ?></strong>
										<div class="text-muted">Okupasi <?= htmlspecialchars($eq_terms['bi']['class_label']) ?></div>
									</td>
								</tr>
							<?php endif; ?>
							<?php if (!empty($eq_terms['tsi_usd_million'])): ?>
								<tr>
									<td class="text-muted px-0">Pita Nilai Pertanggungan</td>
									<td class="px-0">
										<?= htmlspecialchars($eq_terms['band_label']) ?>
										(setara USD <?= number_format($eq_terms['tsi_usd_million'], 2, ',', '.') ?> juta<?= $eq_terms['currency'] !== 'USD' ? ', kurs acuan ' . number_format($eq_terms['usd_rate'], 2, ',', '.') . ' per USD' : '' ?>)
									</td>
								</tr>
							<?php endif; ?>
						</table>
						<?php foreach (($eq_terms['notes'] ?? []) as $note): ?>
							<div class="small text-warning"><?= htmlspecialchars($note) ?></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="p-3 bg-light rounded-2 mt-4 text-muted small">
					<p class="mb-0"><span class="font-weight-bold">Pernyataan Klausul Batasan:</span> Dokumen pengajuan ini diterbitkan secara sah oleh sistem internal BDS Brokerage untuk ditinjau oleh tim underwriter pihak perasuransian terkait. Segala bentuk perubahan nilai komersial harus melalui persetujuan tertulis pialang asuransi.</p>
				</div>

			</div>
		</div>

	</div>
</div>

<div class="modal fade" id="modal-pdf-clauses" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title font-weight-bold">Penyelarasan Klausul Khusus Dokumen PDF</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form action="<?= base_url('asuransi/placing/save_clauses_and_print/' . $placing['id']) ?>" method="POST" target="_blank">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<div class="modal-body">
					<div class="mb-3">
						<label class="form-label font-weight-bold">Klausul & Syarat Khusus (Free Text WYSIWYG Editor)</label>
						<textarea name="clauses_extensions" id="editor-clauses" class="ckeditor" rows="8"><?= htmlspecialchars($placing['clauses_extensions'] ?? '') ?></textarea>
						<small class="text-muted">Format teks di atas akan langsung tercetak pada halaman PDF Placing Slip resmi.</small>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-primary font-weight-bold">
						<?= tabler_icon('printer') ?> Simpan & Generate PDF Resmi
					</button>
				</div>
			</form>
		</div>
	</div>
</div>