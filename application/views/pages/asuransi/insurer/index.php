<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Operasional</h2>
				<p class="text-muted">Master Data Perusahaan Asuransi & Rekening Bank Partner</p>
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
			<div class="col-12">
				<div class="card">
					<div class="card-body border-bottom py-3">
						<div class="d-flex align-items-center justify-content-between">
							<div>
								<button class="btn btn-primary" data-toggle="modal" data-target="#modal-add-insurer">
									<i class="ti ti-plus me-1"></i> Tambah Asuransi Baru
								</button>
							</div>
							<div class="ms-auto text-muted">
								<form action="<?= base_url('asuransi/insurer') ?>" method="GET" class="d-flex align-items-center">
									<span class="me-2">Cari:</span>
									<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Nama / Kode Asuransi...">
								</form>
							</div>
						</div>
					</div>

					<div class="table-responsive">
						<table class="table card-table table-vcenter text-nowrap">
							<thead class="thead-light text-uppercase">
								<tr>
									<th width="40">No</th>
									<th>Kode & Nama Asuransi</th>
									<th>Daftar Rekening Bank Penampung</th>
									<th>Status</th>
									<th width="100" class="text-center">Aksi</th>
								</tr>
							</thead>
							<tbody>
								<?php if (empty($insurers)): ?>
									<tr>
										<td colspan="5" class="text-center text-muted py-4">Data perusahaan asuransi belum tersedia.</td>
									</tr>
								<?php else: ?>
									<?php $no = $offset + 1; ?>
									<?php foreach ($insurers as $ins): ?>
										<tr>
											<td><span class="text-muted"><?= $no++ ?></span></td>
											<td>
												<span class="badge bg-blue text-white mb-1 fw-bold"><?= htmlspecialchars($ins['code']) ?></span>
												<div class="font-weight-medium"><strong><?= htmlspecialchars($ins['name']) ?></strong></div>
											</td>
											<td>
												<?php if (empty($ins['banks'])): ?>
													<span class="text-muted small"><em>Belum ada rekening bank.</em></span>
												<?php else: ?>
													<ul class="list-unstyled mb-0 small">
														<?php foreach ($ins['banks'] as $bank): ?>
															<li>
																<i class="ti ti-building-bank text-muted me-1"></i>
																<strong><?= htmlspecialchars($bank['bank_name']) ?></strong> - <?= htmlspecialchars($bank['account_number']) ?> (a.n <?= htmlspecialchars($bank['account_holder']) ?>) <span class="badge bg-light text-dark"><?= $bank['currency'] ?></span>
															</li>
														<?php endforeach; ?>
													</ul>
												<?php endif; ?>
											</td>
											<td>
												<?php if ($ins['is_active'] == 1): ?>
													<span class="badge bg-success text-white">Aktif</span>
												<?php else: ?>
													<span class="badge bg-secondary text-white">Non-Aktif</span>
												<?php endif; ?>
											</td>
											<td class="text-center">
												<button class="btn btn-sm btn-outline-primary me-1" data-toggle="modal" data-target="#modal-edit-insurer-<?= $ins['id'] ?>">Edit</button>
												<?php if ($userRole === 'superadmin'): ?>
													<a href="<?= base_url('asuransi/insurer/delete/' . $ins['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus perusahaan asuransi ini?')">Hapus</a>
												<?php endif; ?>
											</td>
										</tr>

										<!-- MODAL EDIT INSURER -->
										<div class="modal modal-blur fade" id="modal-edit-insurer-<?= $ins['id'] ?>" tabindex="-1" role="dialog">
											<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
												<div class="modal-content">
													<form action="<?= base_url('asuransi/insurer/update/' . $ins['id']) ?>" method="POST">
														<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
														<div class="modal-header">
															<h5 class="modal-title">Edit Perusahaan Asuransi</h5>
															<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
														</div>
														<div class="modal-body">
															<div class="row">
																<div class="col-md-4 mb-3">
																	<label class="form-label required">Kode Asuransi</label>
																	<input type="text" name="code" class="form-control" value="<?= htmlspecialchars($ins['code']) ?>" required>
																</div>
																<div class="col-md-5 mb-3">
																	<label class="form-label required">Nama Perusahaan Asuransi</label>
																	<input type="text" name="name" class="form-control" value="<?= htmlspecialchars($ins['name']) ?>" required>
																</div>
																<div class="col-md-3 mb-3">
																	<label class="form-label required">Status</label>
																	<select name="is_active" class="form-control">
																		<option value="1" <?= $ins['is_active'] == 1 ? 'selected' : '' ?>>Aktif</option>
																		<option value="0" <?= $ins['is_active'] == 0 ? 'selected' : '' ?>>Non-Aktif</option>
																	</select>
																</div>
															</div>

															<hr>
															<div class="d-flex justify-content-between align-items-center mb-2">
																<h6 class="mb-0 font-weight-bold">Daftar Rekening Bank Penampung</h6>
																<button type="button" class="btn btn-sm btn-success btn-add-bank-edit" data-target="#wrapper-bank-edit-<?= $ins['id'] ?>">+ Tambah Bank</button>
															</div>

															<div id="wrapper-bank-edit-<?= $ins['id'] ?>">
																<?php if (!empty($ins['banks'])): ?>
																	<?php foreach ($ins['banks'] as $idx => $b): ?>
																		<div class="row bank-row mb-2">
																			<div class="col-md-3">
																				<input type="text" name="banks[<?= $idx ?>][bank_name]" class="form-control form-control-sm" placeholder="Nama Bank (BCA/Mandiri)" value="<?= htmlspecialchars($b['bank_name']) ?>" required>
																			</div>
																			<div class="col-md-3">
																				<input type="text" name="banks[<?= $idx ?>][account_number]" class="form-control form-control-sm" placeholder="Nomor Rekening" value="<?= htmlspecialchars($b['account_number']) ?>" required>
																			</div>
																			<div class="col-md-3">
																				<input type="text" name="banks[<?= $idx ?>][account_holder]" class="form-control form-control-sm" placeholder="Atas Nama (a.n)" value="<?= htmlspecialchars($b['account_holder']) ?>" required>
																			</div>
																			<div class="col-md-2">
																				<select name="banks[<?= $idx ?>][currency]" class="form-control form-control-sm">
																					<option value="IDR" <?= $b['currency'] === 'IDR' ? 'selected' : '' ?>>IDR</option>
																					<option value="USD" <?= $b['currency'] === 'USD' ? 'selected' : '' ?>>USD</option>
																				</select>
																			</div>
																			<div class="col-md-1 text-center">
																				<button type="button" class="btn btn-sm btn-danger btn-remove-bank">×</button>
																			</div>
																		</div>
																	<?php endforeach; ?>
																<?php endif; ?>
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

<!-- MODAL TAMBAH INSURER BARU -->
<div class="modal modal-blur fade" id="modal-add-insurer" tabindex="-1" role="dialog">
	<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
		<div class="modal-content">
			<form action="<?= base_url('asuransi/insurer/store') ?>" method="POST">
				<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
				<div class="modal-header">
					<h5 class="modal-title">Tambah Perusahaan Asuransi Baru</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-md-4 mb-3">
							<label class="form-label required">Kode Asuransi</label>
							<input type="text" name="code" class="form-control" placeholder="e.g. FCI, JASTAN" required>
						</div>
						<div class="col-md-8 mb-3">
							<label class="form-label required">Nama Perusahaan Asuransi</label>
							<input type="text" name="name" class="form-control" placeholder="e.g. PT ASURANSI JASA TANIA TBK" required>
						</div>
					</div>

					<hr>
					<div class="d-flex justify-content-between align-items-center mb-2">
						<h6 class="mb-0 font-weight-bold">Daftar Rekening Bank Penampung</h6>
						<button type="button" class="btn btn-sm btn-success" id="btn-add-bank-new">+ Tambah Baris Bank</button>
					</div>

					<div id="wrapper-bank-new">
						<div class="row bank-row mb-2">
							<div class="col-md-3">
								<input type="text" name="banks[0][bank_name]" class="form-control form-control-sm" placeholder="Nama Bank (BCA/Mandiri)" required>
							</div>
							<div class="col-md-3">
								<input type="text" name="banks[0][account_number]" class="form-control form-control-sm" placeholder="Nomor Rekening" required>
							</div>
							<div class="col-md-3">
								<input type="text" name="banks[0][account_holder]" class="form-control form-control-sm" placeholder="Atas Nama (a.n)" required>
							</div>
							<div class="col-md-2">
								<select name="banks[0][currency]" class="form-control form-control-sm">
									<option value="IDR">IDR</option>
									<option value="USD">USD</option>
								</select>
							</div>
							<div class="col-md-1 text-center">
								<button type="button" class="btn btn-sm btn-danger btn-remove-bank">×</button>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary me-auto" data-dismiss="modal">Batal</button>
					<button type="submit" class="btn btn-primary">Simpan Asuransi</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script src="<?= base_url('assets') ?>/js/jquery.min.js"></script>
<script>
	$(document).ready(function() {
		let bankNewIndex = 1;

		$('#btn-add-bank-new').click(function() {
			let html = `
				<div class="row bank-row mb-2">
					<div class="col-md-3"><input type="text" name="banks[${bankNewIndex}][bank_name]" class="form-control form-control-sm" placeholder="Nama Bank" required></div>
					<div class="col-md-3"><input type="text" name="banks[${bankNewIndex}][account_number]" class="form-control form-control-sm" placeholder="Nomor Rekening" required></div>
					<div class="col-md-3"><input type="text" name="banks[${bankNewIndex}][account_holder]" class="form-control form-control-sm" placeholder="Atas Nama" required></div>
					<div class="col-md-2">
						<select name="banks[${bankNewIndex}][currency]" class="form-control form-control-sm">
							<option value="IDR">IDR</option>
							<option value="USD">USD</option>
						</select>
					</div>
					<div class="col-md-1 text-center"><button type="button" class="btn btn-sm btn-danger btn-remove-bank">×</button></div>
				</div>
			`;
			$('#wrapper-bank-new').append(html);
			bankNewIndex++;
		});

		$(document).on('click', '.btn-add-bank-edit', function() {
			let target = $(this).data('target');
			let idx = $(target).find('.bank-row').length + 10;
			let html = `
				<div class="row bank-row mb-2">
					<div class="col-md-3"><input type="text" name="banks[${idx}][bank_name]" class="form-control form-control-sm" placeholder="Nama Bank" required></div>
					<div class="col-md-3"><input type="text" name="banks[${idx}][account_number]" class="form-control form-control-sm" placeholder="Nomor Rekening" required></div>
					<div class="col-md-3"><input type="text" name="banks[${idx}][account_holder]" class="form-control form-control-sm" placeholder="Atas Nama" required></div>
					<div class="col-md-2">
						<select name="banks[${idx}][currency]" class="form-control form-control-sm">
							<option value="IDR">IDR</option>
							<option value="USD">USD</option>
						</select>
					</div>
					<div class="col-md-1 text-center"><button type="button" class="btn btn-sm btn-danger btn-remove-bank">×</button></div>
				</div>
			`;
			$(target).append(html);
		});

		$(document).on('click', '.btn-remove-bank', function() {
			$(this).closest('.bank-row').remove();
		});
	});
</script>
