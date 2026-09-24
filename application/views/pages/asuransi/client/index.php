<!-- PAGE HEADER -->
<div class="page-header d-print-none">
	<div class="container-xl">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Operasional</h2>
				<p class="text-muted mb-0">Master Data Klien / Nasabah (Group & Non-Group)</p>
			</div>
			<!-- Tombol Tambah Klien (Navigasi Halaman Form Terpisah) -->
			<?php if (in_array($userRole, ['superadmin', 'marketing'])): ?>
				<div class="col-auto ms-auto d-print-none">
					<a href="<?= site_url('asuransi/client/create') ?>" class="btn btn-primary">
						<i class="ti ti-plus me-1"></i> Tambah Klien Baru
					</a>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>

<!-- PAGE BODY -->
<div class="page-body">
	<div class="container-xl">

		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
			</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('success')): ?>
			<div class="alert alert-success alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('success') ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
			</div>
		<?php endif; ?>

		<div class="card">
			<!-- Header Tabel & Search Filter -->
			<div class="card-body border-bottom py-3">
				<form action="<?= site_url('client') ?>" method="GET">
					<div class="d-flex align-items-center justify-content-between">
						<div class="text-muted">Daftar Klien / Nasabah Terdaftar</div>
						<div class="ms-auto text-muted">
							<div class="d-flex align-items-center">
								<span class="me-2">Cari:</span>
								<input type="text" name="search" class="form-control form-control-sm" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Nama / Kode / PIC Klien...">
							</div>
						</div>
					</div>
				</form>
			</div>

			<!-- Tabel Data Klien Full Width -->
			<div class="table-responsive">
				<table class="table card-table table-vcenter text-nowrap">
					<thead class="thead-light text-uppercase">
						<tr>
							<th width="40">No</th>
							<th>Kode & Nama Nasabah</th>
							<th>Struktur Group</th>
							<th>Kontak PIC</th>
							<th>Wilayah & Cabang</th>
							<th width="120" class="text-center">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($clients)): ?>
							<tr>
								<td colspan="6" class="text-center text-muted py-4">Data klien tidak ditemukan atau belum tersedia.</td>
							</tr>
						<?php else: ?>
							<?php $no = $offset + 1; ?>
							<?php foreach ($clients as $c): ?>
								<tr>
									<td><span class="text-muted"><?= $no++ ?></span></td>
									<td>
										<span class="badge bg-warning text-white mb-1 fw-bold"><?= htmlspecialchars($c['code']) ?></span>
										<div class="font-weight-medium">
											<a href="<?= site_url('asuransi/client/detail/' . $c['id']) ?>" class="text-reset fw-bold">
												<?= htmlspecialchars($c['name']) ?>
											</a>
										</div>
										<div class="small text-muted">NPWP: <?= htmlspecialchars($c['npwp'] ?? '—') ?></div>
									</td>
									<td>
										<?php if (($c['client_group_type'] ?? '') === 'group_parent'): ?>
											<span class="badge bg-purple text-white">Induk Group (Holding)</span>
										<?php elseif (($c['client_group_type'] ?? '') === 'group_member'): ?>
											<span class="badge bg-info text-white">Anak Group</span>
											<div class="small text-muted mt-1">Induk: <?= htmlspecialchars($c['parent_client_name'] ?? '—') ?></div>
										<?php else: ?>
											<span class="badge bg-secondary text-white">Non-Group / Mandiri</span>
										<?php endif; ?>
									</td>
									<td>
										<div><i class="ti ti-user small text-muted me-1"></i><?= htmlspecialchars($c['pic_name'] ?? '—') ?></div>
										<div class="small text-muted"><i class="ti ti-phone small me-1"></i><?= htmlspecialchars($c['pic_phone'] ?? '—') ?></div>
									</td>
									<td>
										<span class="badge bg-pink text-white mb-1"><?= htmlspecialchars($c['nama_segmen'] ?? 'Umum') ?></span>
										<div class="small text-dark fw-bold"><?= htmlspecialchars($c['branch_name'] ?? 'Pusat') ?></div>
									</td>
									<td class="text-center">
										<!-- Action Dropdown / Direct Buttons -->
										<div class="btn-list flex-nowrap justify-content-center">
											<a href="<?= site_url('asuransi/client/detail/' . $c['id']) ?>" class="btn btn-sm btn-outline-info" title="Lihat Detail">
												Detail
											</a>
											<?php if (in_array($userRole, ['superadmin', 'marketing'])): ?>
												<a href="<?= site_url('asuransi/client/edit/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit Data">
													Edit
												</a>
											<?php endif; ?>
											<?php if ($userRole === 'superadmin'): ?>
												<a href="<?= site_url('asuransi/client/delete/' . $c['id']) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus klien <?= htmlspecialchars($c['name']) ?> dari daftar aktif?')" title="Hapus">
													Hapus
												</a>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<!-- Footer Pagination -->
			<div class="card-footer d-flex align-items-center">
				<?= $pagination ?>
			</div>
		</div>

	</div>
</div>
