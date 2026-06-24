<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Operasional</h2>
				<p class="text-muted">Master Data Klien / Nasabah</p>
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

		<div class="row row-cards">

			<?php if (in_array($userRole, ['superadmin', 'marketing'])): ?>
				<div class="col-md-4">
					<div class="card">
						<div class="card-header">
							<strong class="card-title">Pendaftaran Klien Baru</strong>
						</div>
						<div class="card-body">
							<form action="<?= base_url('asuransi/client/store') ?>" method="POST">
								<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
								<div class="mb-3">
									<label class="form-label required">Nama Perusahaan / Klien</label>
									<input type="text" name="name" class="form-control" placeholder="e.g. PT TIP TOP" required>
								</div>
								<div class="mb-3">
									<label class="form-label required">Segmentasi Bisnis</label>
									<select name="segmentation" class="form-control segmentation" required>
										<option value=""> -- Pilih segmentasi bisnis --</option>
										<?php foreach ($segmentasi as $seg) : ?>
											<option value="<?= $seg['id'] ?>"><?= $seg['nama'] ?></option>
										<?php endforeach ?>
									</select>
								</div>
								<div class="mb-3">
									<label class="form-label required">Cabang Segmentasi Bisnis</label>
									<select name="cab_segmentation" class="form-control cab_segmentation">
										<option value=""> -- Pilih cabang segmentasi --</option>
									</select>
								</div>
								<div class="mb-3">
									<label class="form-label">Nomor NPWP Klien</label>
									<input type="text" name="npwp" class="form-control" placeholder="00.000.000.0-000.000">
								</div>
								<div class="mb-3">
									<label class="form-label">Alamat Legal / Korespondensi</label>
									<textarea name="address" rows="2" class="form-control" placeholder="Alamat lengkap perusahaan..."></textarea>
								</div>
								<div class="mb-3">
									<label class="form-label">Nama Person In Charge (PIC)</label>
									<input type="text" name="pic_name" class="form-control" placeholder="Nama kontak penghubung">
								</div>
								<div class="mb-3">
									<label class="form-label">Kontak HP / WA PIC</label>
									<input type="text" name="pic_phone" class="form-control" placeholder="08xxxx">
								</div>

								<?php if (($authUser['branch_id'] ?? null) === null): ?>
									<div class="mb-3">
										<label class="form-label required">Cabang Penanggung Jawab</label>
										<select name="branch_id" class="form-control" required>
											<option value="">-- Pilih Kantor Wilayah --</option>
											<?php foreach ($branches as $b): ?>
												<option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								<?php endif; ?>

								<div class="card-footer text-end px-0 pb-0">
									<button type="submit" class="btn btn-primary">Daftarkan Klien</button>
								</div>
							</form>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<div class="<?= in_array($userRole, ['superadmin', 'marketing']) ? 'col-md-8' : 'col-md-12' ?>">
				<div class="card">
					<div class="card-body border-bottom py-3">
						<form action="<?= base_url('asuransi/client') ?>" method="GET">
							<div class="d-flex align-items-center justify-content-between">
								<div class="text-muted">Daftar Nasabah Terdaftar</div>
								<div class="ms-auto text-muted">
									Cari:
									<div class="ms-2 d-inline-block">
										<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Nama / Kode Klien...">
									</div>
								</div>
							</div>
						</form>
					</div>

					<div class="table-responsive">
						<table class="table card-table table-vcenter text-nowrap">
							<thead class="thead-light text-uppercase">
								<tr>
									<th width="40">No</th>
									<th>Kode & Nama Nasabah</th>
									<th>Kontak PIC</th>
									<th>Segmen</th>
									<th>Cabang</th>
									<th width="100" class="text-center">Aksi</th>
								</tr>
							</thead>
							<tbody>
								<?php if (empty($clients)): ?>
									<tr>
										<td colspan="6" class="text-center text-muted py-4">Data klien tidak ditemukan atau belum ada.</td>
									</tr>
								<?php else: ?>
									<?php $no = $offset + 1; ?>
									<?php foreach ($clients as $c): ?>
										<tr>
											<td><span class="text-muted"><?= $no++ ?></span></td>
											<td>
												<span class="badge bg-warning text-white mb-1 fw-bold"><?= htmlspecialchars($c['code']) ?></span>
												<div class="font-weight-medium"><strong><?= htmlspecialchars($c['name']) ?> <?= $c['nama_cab_segmen'] ? ' - ' . $c['nama_cab_segmen'] : ''  ?></strong></div>
												<div class="small text-muted" style="max-width: 220px; overflow: hidden; text-overflow: ellipsis;">NPWP: <?= htmlspecialchars($c['npwp'] ?? '—') ?></div>
											</td>
											<td>
												<div><i class="ti ti-user small text-muted me-1"></i><?= htmlspecialchars($c['pic_name'] ?? '—') ?></div>
												<div class="small text-muted"><i class="ti ti-phone small me-1"></i><?= htmlspecialchars($c['pic_phone'] ?? '—') ?></div>
											</td>
											<td>
												<span class="badge bg-pink text-white">
													<?= $c['nama_segmen'] ?>
												</span>
											</td>
											<td><span class="small text-dark fw-bold"><?= htmlspecialchars($c['branch_name']) ?></span></td>
											<td class="text-center">
												<?php if (in_array($userRole, ['superadmin', 'marketing'])): ?>
													<button class="btn btn-sm btn-outline-primary me-1" data-toggle="modal" data-target="#modal-edit-client-<?= $c['id'] ?>">Edit</button>

													<?php if ($userRole === 'superadmin'): ?>
														<a href="<?= base_url('asuransi/client/delete/' . $c['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus klien dari daftar aktif?')">Hapus</a>
													<?php endif; ?>
												<?php else: ?>
													<span class="badge bg-light text-muted">Read-Only</span>
												<?php endif; ?>
											</td>
										</tr>

										<div class="modal modal-blur fade" id="modal-edit-client-<?= $c['id'] ?>" tabindex="-1" role="dialog">
											<div class="modal-dialog modal-dialog-centered" role="document">
												<div class="modal-content">
													<form action="<?= base_url('asuransi/client/update_process/' . $c['id']) ?>" method="POST">
														<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
														<div class="modal-header">
															<h5 class="modal-title">Ubah Data Nasabah</h5>
															<button type="button" class="close" data-dismiss="modal" aria-label="Close">
																<span aria-hidden="true">×</span>
															</button>
														</div>
														<div class="modal-body">
															<div class="mb-3">
																<label class="form-label required">Kode Unik Klien</label>
																<input type="text" name="code" class="form-control" value="<?= htmlspecialchars($c['code']) ?>" required>
															</div>
															<div class="mb-3">
																<label class="form-label required">Nama Perusahaan</label>
																<input type="text" name="name" class="form-control" value="<?= htmlspecialchars($c['name']) ?>" required>
															</div>
															<div class="mb-3">
																<label class="form-label required">Segmentasi Bisnis</label>
																<select name="segmentation" class="form-control segmentation">
																	<option value=""> -- Pilih segmentasi bisnis --</option>
																	<?php foreach ($segmentasi as $seg) : ?>
																		<option value="<?= $seg['id'] ?>" <?= $seg['id'] == $c['segmentasi'] ? 'selected' : '' ?>><?= $seg['nama'] ?></option>
																	<?php endforeach ?>
																</select>
															</div>
															<div class="mb-3">
																<?php
																$cab_segmen = $this->User_model->getCabSegmentasiBySegmen($c['segmentasi']);
																?>
																<label class="form-label required">Cabang Segmentasi Bisnis</label>
																<select name="cab_segmentation" class="form-control cab_segmentation">
																	<option value=""> -- Pilih cabang segmentasi --</option>
																	<?php foreach ($cab_segmen as $cs) : ?>
																		<option value="<?= $cs['id'] ?>" <?= $cs['id'] == $c['cab_segmentasi'] ? 'selected' : '' ?>><?= $cs['nama_cabang'] ?></option>
																	<?php endforeach ?>
																</select>
															</div>
															<div class="mb-3">
																<label class="form-label">NPWP</label>
																<input type="text" name="npwp" class="form-control" value="<?= htmlspecialchars($c['npwp'] ?? '') ?>">
															</div>
															<div class="mb-3">
																<label class="form-label">Alamat Kantor</label>
																<textarea name="address" rows="2" class="form-control"><?= htmlspecialchars($c['address'] ?? '') ?></textarea>
															</div>
															<div class="mb-3">
																<label class="form-label">Nama PIC</label>
																<input type="text" name="pic_name" class="form-control" value="<?= htmlspecialchars($c['pic_name'] ?? '') ?>">
															</div>
															<div class="mb-3">
																<label class="form-label">Kontak HP PIC</label>
																<input type="text" name="pic_phone" class="form-control" value="<?= htmlspecialchars($c['pic_phone'] ?? '') ?>">
															</div>
															<div class="mb-3">
																<label class="form-label">Status Hubungan Bisnis</label>
																<select name="is_active" class="form-control">
																	<option value="1" <?= $c['is_active'] == 1 ? 'selected' : '' ?>>Aktif</option>
																	<option value="0" <?= $c['is_active'] == 0 ? 'selected' : '' ?>>Ditangguhkan (Freeze Account)</option>
																</select>
															</div>
														</div>
														<div class="modal-footer">
															<button type="button" class="btn btn-danger me-auto" data-dismiss="modal">Batal</button>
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


<script src="<?= base_url('assets') ?>/js/jquery.min.js"></script>
<script>
	$(document).ready(function() {
		$('.segmentation').on('change', function() {
			$.ajax({
				url: '<?= base_url('asuransi/client/get_cab_segmentation') ?>',
				type: 'POST',
				data: {
					segmentation_id: $(this).val(),
					'<?= $this->security->get_csrf_token_name() ?>': '<?= $this->security->get_csrf_hash() ?>'
				},
				success: function(response) {
					var options = '<option value=""> -- Pilih cabang segmentasi --</option>';
					response.forEach(function(cab) {
						console.log(cab);
						options += '<option value="' + cab.id + '">' + cab.nama_cabang + '</option>';
					});
					$('.cab_segmentation').html(options);
				},
				error: function() {
					alert('Gagal memuat data cabang segmentasi. Silakan coba lagi.');
				}
			});
		})
	})
</script>