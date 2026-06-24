<!-- PAGE HEADER -->
<div class="page-header d-print-none">
	<div class="container-xl">
		<div class="row g-2 align-items-center">
			<div class="col">
				<div class="page-pretitle"><a href="<?= site_url('client') ?>">Data Klien</a></div>
				<h2 class="page-title"><?= htmlspecialchars($client['name']) ?></h2>
			</div>
			<div class="col-auto ms-auto d-print-none">
				<div class="btn-list">
					<?php if ($canEdit): ?>
						<a href="<?= site_url("client/edit/{$client['id']}") ?>" class="btn btn-secondary">
							<?= tabler_icon('pencil', 'me-1') ?>Edit
						</a>
					<?php endif; ?>
					<?php if ($canDelete): ?>
						<form method="post" action="<?= site_url("client/delete/{$client['id']}") ?>"
							onsubmit="return confirm('Hapus klien ini?')">
							<?= csrf_field() ?>
							<button type="submit" class="btn btn-ghost-danger">
								<?= tabler_icon('trash', 'me-1') ?>Hapus
							</button>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div>
<!-- PAGE BODY -->
<div class="page-body">
	<div class="container-xl">
		<div class="row g-3">
			<div class="col-lg-8">
				<!-- Main info -->
				<div class="card mb-3">
					<div class="card-header">
						<h3 class="card-title"><?= tabler_icon('id-badge-2', 'me-2') ?>Identitas</h3>
					</div>
					<div class="card-body">
						<div class="datagrid">
							<div class="datagrid-item">
								<div class="datagrid-title">Nama</div>
								<div class="datagrid-content fw-semibold"><?= htmlspecialchars($client['name']) ?></div>
							</div>
							<div class="datagrid-item">
								<div class="datagrid-title">Tipe</div>
								<div class="datagrid-content">
									<?= $client['type'] === 'company' ? 'Perusahaan' : 'Perorangan' ?>
								</div>
							</div>
							<div class="datagrid-item">
								<div class="datagrid-title">NPWP</div>
								<div class="datagrid-content">
									<?php if ($client['npwp']): ?>
										<span class="<?= $client['npwp'] === '0' || $client['npwp'] === '00.000.000.0-000.000' ? 'text-danger fw-bold' : '' ?>">
											<?= htmlspecialchars($client['npwp']) ?>
										</span>
									<?php else: ?>
										<span class="text-muted">Belum diisi</span>
									<?php endif; ?>
								</div>
							</div>
							<div class="datagrid-item">
								<div class="datagrid-title">No. Identitas</div>
								<div class="datagrid-content"><?= htmlspecialchars($client['id_number'] ?? '—') ?></div>
							</div>
							<div class="datagrid-item">
								<div class="datagrid-title">Telepon</div>
								<div class="datagrid-content"><?= htmlspecialchars($client['phone'] ?? '—') ?></div>
							</div>
							<div class="datagrid-item">
								<div class="datagrid-title">Email</div>
								<div class="datagrid-content"><?= htmlspecialchars($client['email'] ?? '—') ?></div>
							</div>
							<div class="datagrid-item">
								<div class="datagrid-title">Alamat</div>
								<div class="datagrid-content">
									<?php
									$addr = array_filter([
										$client['address'] ?? null,
										$client['city'] ?? null,
										$client['province'] ?? null,
										$client['postal_code'] ?? null,
									]);
									echo $addr ? htmlspecialchars(implode(', ', $addr)) : '—';
									?>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- PIC -->
				<?php if ($client['pic_name']): ?>
					<div class="card">
						<div class="card-header">
							<h3 class="card-title"><?= tabler_icon('user-check', 'me-2') ?>Person In Charge</h3>
						</div>
						<div class="card-body">
							<div class="datagrid">
								<div class="datagrid-item">
									<div class="datagrid-title">Nama PIC</div>
									<div class="datagrid-content"><?= htmlspecialchars($client['pic_name']) ?></div>
								</div>
								<div class="datagrid-item">
									<div class="datagrid-title">Telepon PIC</div>
									<div class="datagrid-content"><?= htmlspecialchars($client['pic_phone'] ?? '—') ?></div>
								</div>
								<div class="datagrid-item">
									<div class="datagrid-title">Email PIC</div>
									<div class="datagrid-content"><?= htmlspecialchars($client['pic_email'] ?? '—') ?></div>
								</div>
							</div>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<!-- Sidebar meta -->
			<div class="col-lg-4">
				<div class="card mb-3">
					<div class="card-body">
						<div class="d-flex align-items-center mb-3">
							<?= user_avatar_initials($client['name'], 'bg-blue-lt text-blue', 'avatar-lg') ?>
							<div class="ms-3">
								<div class="fw-bold"><?= htmlspecialchars($client['name']) ?></div>
								<div class="text-muted small"><?= htmlspecialchars($client['code']) ?></div>
							</div>
						</div>
						<?= status_badge($client['is_active'] ? 'active' : 'inactive_user') ?>
					</div>
					<div class="card-table table-responsive">
						<table class="table table-sm table-borderless">
							<tr>
								<td class="text-muted small">Cabang</td>
								<td class="fw-medium small"><?= htmlspecialchars($client['branch_name'] ?? '—') ?></td>
							</tr>
							<tr>
								<td class="text-muted small">Dibuat</td>
								<td class="small"><?= format_date($client['created_at'], true) ?></td>
							</tr>
							<tr>
								<td class="text-muted small">Diperbarui</td>
								<td class="small"><?= format_date($client['updated_at'], true) ?></td>
							</tr>
						</table>
					</div>
				</div>

				<?php if ($client['notes']): ?>
					<div class="card">
						<div class="card-header">
							<h3 class="card-title"><?= tabler_icon('notes', 'me-1') ?>Catatan</h3>
						</div>
						<div class="card-body text-muted small">
							<?= nl2br(htmlspecialchars($client['notes'])) ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
