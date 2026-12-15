<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Operasional</h2>
				<p class="text-muted">Master Jenis Asuransi & Template Klausul Standar</p>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">

		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('success') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
			</div>
		<?php endif; ?>

		<div class="row row-cards">
			<div class="col-12">
				<div class="card">
					<div class="card-body border-bottom py-3">
						<div class="d-flex align-items-center justify-content-between">
							<div>
								<button class="btn btn-primary" data-toggle="modal" data-target="#modal-add-cover">
									<i class="ti ti-plus me-1"></i> Tambah Jenis Asuransi Baru
								</button>
							</div>
							<div class="ms-auto text-muted">
								<form action="<?= base_url('asuransi/type_of_cover') ?>" method="GET" class="d-flex align-items-center">
									<span class="me-2">Cari:</span>
									<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Nama / Kode Produk...">
								</form>
							</div>
						</div>
					</div>

					<div class="table-responsive">
						<table class="table card-table table-vcenter text-nowrap">
							<thead class="thead-light text-uppercase">
								<tr>
									<th width="40">No</th>
									<th>Kode Produk</th>
									<th>Nama Jenis Asuransi</th>
									<th>Skema Tarif OJK</th>
									<th>Preview Klausul Standar (Default)</th>
									<th>Status</th>
									<th width="100" class="text-center">Aksi</th>
								</tr>
							</thead>
							<tbody>
								<?php if (empty($covers)): ?>
									<tr>
										<td colspan="7" class="text-center text-muted py-4">Data jenis asuransi belum tersedia.</td>
									</tr>
								<?php else: ?>
									<?php $no = $offset + 1; ?>
									<?php foreach ($covers as $cov): ?>
										<tr>
											<td><span class="text-muted"><?= $no++ ?></span></td>
											<td><span class="badge bg-purple text-white fw-bold"><?= htmlspecialchars($cov['code']) ?></span></td>
											<td><strong><?= htmlspecialchars($cov['name']) ?></strong></td>
											<td>
												<?php
												$schemeLabels = [
													'fire'       => ['Fire / Property (okupasi)', 'bg-pink text-white'],
													'earthquake' => ['Gempa Bumi', 'bg-orange text-white'],
													'motor'      => ['Kendaraan Bermotor', 'bg-blue text-white'],
													'none'       => ['Tanpa tarif OJK', 'bg-secondary-lt'],
												];
												$sc = $schemeLabels[$cov['tariff_scheme'] ?? 'none'] ?? $schemeLabels['none'];
												?>
												<span class="badge <?= $sc[1] ?>"><?= $sc[0] ?></span>
											</td>
											<td>
												<div class="small text-muted" style="max-width: 350px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
													<?= strip_tags($cov['clause'] ?? '— Belum ada template klausul —') ?>
												</div>
											</td>
											<td>
												<?php if ($cov['is_active'] == 1): ?>
													<span class="badge bg-success text-white">Aktif</span>
												<?php else: ?>
													<span class="badge bg-secondary text-white">Non-Aktif</span>
												<?php endif; ?>
											</td>
											<td class="text-center">
												<button class="btn btn-sm btn-outline-primary me-1" data-toggle="modal" data-target="#modal-edit-cover-<?= $cov['id'] ?>">Edit</button>
												<?php if ($userRole === 'superadmin'): ?>
													<a href="<?= base_url('asuransi/type_of_cover/delete/' . $cov['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus jenis asuransi ini?')">Hapus</a>
												<?php endif; ?>
											</td>
										</tr>

										<!-- MODAL EDIT COVER -->
										<div class="modal modal-blur fade" id="modal-edit-cover-<?= $cov['id'] ?>" tabindex="-1" role="dialog">
											<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
												<div class="modal-content">
													<form action="<?= base_url('asuransi/type_of_cover/update/' . $cov['id']) ?>" method="POST">
														<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
														<div class="modal-header">
															<h5 class="modal-title">Ubah Jenis Asuransi & Klausul</h5>
															<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
														</div>
														<div class="modal-body">
															<div class="row">
																<div class="col-md-4 mb-3">
																	<label class="form-label required">Kode Produk</label>
																	<input type="text" name="code" class="form-control" value="<?= htmlspecialchars($cov['code']) ?>" required>
																</div>
																<div class="col-md-5 mb-3">
																	<label class="form-label required">Nama Jenis Asuransi</label>
																	<input type="text" name="name" class="form-control" value="<?= htmlspecialchars($cov['name']) ?>" required>
																</div>
																<div class="col-md-3 mb-3">
																	<label class="form-label required">Status</label>
																	<select name="is_active" class="form-control">
																		<option value="1" <?= $cov['is_active'] == 1 ? 'selected' : '' ?>>Aktif</option>
																		<option value="0" <?= $cov['is_active'] == 0 ? 'selected' : '' ?>>Non-Aktif</option>
																	</select>
																</div>
																<div class="col-12 mb-3">
																	<label class="form-label">Template Klausul Standar (Clause)</label>
																	<textarea name="clause" class="form-control ckeditor" rows="4"><?= htmlspecialchars($cov['clause'] ?? '') ?></textarea>
																</div>
																<div class="col-12 mb-3">
																	<label class="form-label font-weight-bold" for="tariff-scheme-<?= $cov['id'] ?>">Skema Tarif OJK</label>
																	<select name="tariff_scheme" id="tariff-scheme-<?= $cov['id'] ?>" class="form-control">
																		<option value="none" <?= (($cov['tariff_scheme'] ?? 'none') === 'none') ? 'selected' : '' ?>>Tanpa tarif OJK (jiwa, marine cargo, dll.)</option>
																		<option value="fire" <?= (($cov['tariff_scheme'] ?? 'none') === 'fire') ? 'selected' : '' ?>>Fire / Property / PAR (batas tarif per okupasi)</option>
																		<option value="earthquake" <?= (($cov['tariff_scheme'] ?? 'none') === 'earthquake') ? 'selected' : '' ?>>Gempa Bumi (tarif per zona &amp; konstruksi)</option>
																		<option value="motor" <?= (($cov['tariff_scheme'] ?? 'none') === 'motor') ? 'selected' : '' ?>>Kendaraan Bermotor (tarif gempa bumi per wilayah)</option>
																	</select>
																	<div class="text-muted small mt-1">
																		Fire dan Gempa Bumi otomatis mewajibkan kode okupasi &amp; kelas konstruksi di Placing.
																		Perluasan bertanda "Tarif OJK Gempa Bumi" mengikuti tarif harta benda (zona) atau kendaraan (wilayah) sesuai pilihan ini.
																	</div>
																</div>
															</div>
														</div>
														<div class="modal-footer">
															<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
															<button type="submit" class="btn btn-primary">Simpan Perubahan</button>
														</div>
													</form>
												</div>
											</div>
										</div>

									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
					<div class="card-footer d-flex align-items-center">
						<?= $pagination ?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- MODAL TAMBAH COVER BARU -->
<div class="modal modal-blur fade" id="modal-add-cover" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
		<div class="modal-content">
			<form action="<?= base_url('asuransi/type_of_cover/store') ?>" method="POST">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<div class="modal-header">
					<h5 class="modal-title">Tambah Jenis Asuransi Baru</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-md-4 mb-3">
							<label class="form-label required">Kode Produk</label>
							<input type="text" name="code" class="form-control" placeholder="e.g. PAR, FIRE, MV" required>
						</div>
						<div class="col-md-8 mb-3">
							<label class="form-label required">Nama Jenis Asuransi</label>
							<input type="text" name="name" class="form-control" placeholder="e.g. PROPERTY ALL RISKS" required>
						</div>
						<div class="col-12 mb-3">
							<label class="form-label">Template Klausul Standar (Clause)</label>
							<textarea name="clause" class="form-control ckeditor" rows="4" placeholder="Masukkan draf klausul standar untuk produk ini..."></textarea>
						</div>
						<div class="col-12 mb-3">
							<label class="form-label font-weight-bold" for="tariff-scheme-new">Skema Tarif OJK</label>
							<select name="tariff_scheme" id="tariff-scheme-new" class="form-control">
								<option value="none">Tanpa tarif OJK (jiwa, marine cargo, dll.)</option>
								<option value="fire">Fire / Property / PAR (batas tarif per okupasi)</option>
								<option value="earthquake">Gempa Bumi (tarif per zona &amp; konstruksi)</option>
								<option value="motor">Kendaraan Bermotor (tarif gempa bumi per wilayah)</option>
							</select>
							<div class="text-muted small mt-1">
								Fire dan Gempa Bumi otomatis mewajibkan kode okupasi &amp; kelas konstruksi di Placing.
								Perluasan bertanda "Tarif OJK Gempa Bumi" mengikuti tarif harta benda (zona) atau kendaraan (wilayah) sesuai pilihan ini.
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-primary">Simpan Jenis Asuransi</button>
				</div>
			</form>
		</div>
	</div>
</div>