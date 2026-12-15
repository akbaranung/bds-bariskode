<!-- app/pages/asuransi/extension_type/index.php -->
<?php $base = 'asuransi/extension_type'; ?>
<div class="page-header d-print-none">
    <div class="container-fluid">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Master Data</h2>
                <p class="text-muted">Jenis Perluasan Jaminan</p>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <button type="button" class="btn btn-primary" id="btn-add-type"
                    data-toggle="modal" data-target="#modal-type" data-bs-toggle="modal" data-bs-target="#modal-type">
                    <?= tabler_icon('plus') ?> Tambah Jenis Perluasan
                </button>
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

        <div class="card">
            <div class="card-body border-bottom py-3">
                <form action="<?= base_url($base) ?>" method="GET">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="text-muted">Daftar jenis perluasan yang dapat dipilih di Placing Slip</div>
                        <div class="ms-auto d-flex align-items-center">
                            <input type="text" name="search" class="form-control form-control-sm w-auto" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari nama...">
                            <?php if (!empty($search)): ?>
                                <a href="<?= base_url($base) ?>" class="btn btn-sm btn-outline-secondary ms-2">Reset</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-body table-responsive">
                <table class="table card-table table-vcenter table-hover">
                    <thead class="thead-light text-uppercase">
                        <tr>
                            <th width="40">No</th>
                            <th>Nama Perluasan</th>
                            <th>Perhitungan Rate</th>
                            <th width="80" class="text-center">Urutan</th>
                            <th width="110" class="text-center">Dipakai</th>
                            <th width="100" class="text-center">Status</th>
                            <th width="200" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($types)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Belum ada jenis perluasan. Klik "Tambah Jenis Perluasan".</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1;
                            foreach ($types as $t): ?>
                                <tr class="<?= !(int) $t['is_active'] ? 'text-muted' : '' ?>">
                                    <td><?= $no++ ?></td>
                                    <td class="font-weight-bold">
                                        <?= htmlspecialchars($t['name']) ?>
                                        <?php if (($t['tariff_type'] ?? '') === 'earthquake'): ?>
                                            <span class="badge bg-orange-lt text-orange ms-1">Tarif OJK Gempa Bumi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ((int) $t['is_accumulated']): ?>
                                            <span class="badge bg-purple-lt text-purple">Akumulasi rate perluasan lain</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-lt">Input manual</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?= (int) $t['sort_order'] ?></td>
                                    <td class="text-center"><?= (int) $t['used_count'] ?>x</td>
                                    <td class="text-center">
                                        <?php if ((int) $t['is_active']): ?>
                                            <span class="badge bg-success text-white">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-type"
                                            data-toggle="modal" data-target="#modal-type" data-bs-toggle="modal" data-bs-target="#modal-type"
                                            data-id="<?= (int) $t['id'] ?>"
                                            data-name="<?= htmlspecialchars($t['name'], ENT_QUOTES) ?>"
                                            data-acc="<?= (int) $t['is_accumulated'] ?>"
                                            data-eq="<?= (($t['tariff_type'] ?? '') === 'earthquake') ? 1 : 0 ?>"
                                            data-sort="<?= (int) $t['sort_order'] ?>">Ubah</button>

                                        <form action="<?= base_url($base . '/toggle/' . (int) $t['id']) ?>" method="POST" class="d-inline"
                                            onsubmit="return confirm('<?= (int) $t['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> jenis perluasan ini?')">
                                            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                                            <button type="submit" class="btn btn-sm <?= (int) $t['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                                <?= (int) $t['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="text-muted small mt-3">
            Mengubah nama tidak mengubah dokumen yang sudah ada (nama tersalin saat dokumen dibuat).
            Jenis yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan.
        </div>
    </div>
</div>

<div class="modal fade" id="modal-type" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url($base . '/store') ?>" method="POST" id="form-type"
                data-store="<?= base_url($base . '/store') ?>" data-update="<?= base_url($base . '/update') ?>">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="modal-type-title">Tambah Jenis Perluasan</h5>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nama Perluasan <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="type-name" class="form-control" maxlength="150" required placeholder="mis. Banjir, Gempa Bumi, RSMD, Business Interruption">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Urutan Tampil</label>
                        <input type="number" name="sort_order" id="type-sort" class="form-control" value="0" min="0">
                        <small class="text-muted">Angka kecil tampil lebih dulu di dropdown.</small>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="tariff_type" id="type-eq" value="1">
                        <label class="form-check-label font-weight-bold" for="type-eq">Tarif OJK Gempa Bumi</label>
                        <div class="text-muted small">Centang untuk perluasan Gempa Bumi: rate wajib sesuai tarif OJK (harta benda: per zona &amp; konstruksi; kendaraan bermotor: rentang per wilayah). Item placing akan meminta data kab/kota dan konstruksi.</div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="is_accumulated" id="type-acc" value="1">
                        <label class="form-check-label font-weight-bold" for="type-acc">Rate = akumulasi rate perluasan lain</label>
                        <div class="text-muted small">Centang untuk Business Interruption: rate-nya otomatis dijumlahkan dari rate semua perluasan lain dan tidak diinput manual.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var form = document.getElementById('form-type');

        document.getElementById('btn-add-type').addEventListener('click', function() {
            form.action = form.dataset.store;
            document.getElementById('modal-type-title').textContent = 'Tambah Jenis Perluasan';
            document.getElementById('type-name').value = '';
            document.getElementById('type-sort').value = '0';
            document.getElementById('type-acc').checked = false;
            document.getElementById('type-eq').checked = false;
        });

        document.querySelectorAll('.btn-edit-type').forEach(function(btn) {
            btn.addEventListener('click', function() {
                form.action = form.dataset.update + '/' + btn.dataset.id;
                document.getElementById('modal-type-title').textContent = 'Ubah Jenis Perluasan';
                document.getElementById('type-name').value = btn.dataset.name;
                document.getElementById('type-sort').value = btn.dataset.sort;
                document.getElementById('type-acc').checked = btn.dataset.acc === '1';
                document.getElementById('type-eq').checked = btn.dataset.eq === '1';
            });
        });
    });
</script>