<?php
$statusMap = [
    'reported'         => ['Dilaporkan', 'bg-secondary'],
    'received'         => ['Diterima Tim Klaim', 'bg-blue'],
    'insurer_notified' => ['Diberitahukan ke Asuransi', 'bg-indigo'],
    'form_received'    => ['Form dari Asuransi', 'bg-purple'],
    'form_filled'      => ['Form Terisi', 'bg-pink'],
    'submitted'        => ['Diajukan ke Asuransi', 'bg-orange'],
    'paid'             => ['Dibayar', 'bg-success'],
    'rejected'         => ['Ditolak', 'bg-danger'],
    'cancelled'        => ['Dibatalkan', 'bg-dark'],
];
?>
<div class="page-header d-print-none">
    <div class="container-fluid">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Klaim Asuransi</h2>
                <p class="text-muted">Daftar laporan klaim dan progres prosesnya</p>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <?php if (in_array($userRole, ['superadmin', 'claim', 'marketing'])): ?>
                    <a href="<?= base_url('asuransi/claim/create') ?>" class="btn btn-primary">
                        <?= tabler_icon('plus') ?> Laporkan Klaim Baru
                    </a>
                <?php endif; ?>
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
                <form method="GET" action="<?= base_url('asuransi/claim') ?>" class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="search" class="form-control" placeholder="Cari no. klaim, no. polis, nasabah, no. klaim asuransi..." value="<?= htmlspecialchars($search ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <?php foreach ($statusMap as $k => $v): ?>
                                <option value="<?= $k ?>" <?= ($status ?? '') === $k ? 'selected' : '' ?>><?= $v[0] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary"><?= tabler_icon('search') ?> Cari</button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover">
                    <thead class="text-uppercase small">
                        <tr>
                            <th width="50" class="text-center">No</th>
                            <th>No. Klaim</th>
                            <th>Nasabah</th>
                            <th>No. Polis</th>
                            <th>Asuransi</th>
                            <th>Tgl Kejadian</th>
                            <th class="text-right">Estimasi Kerugian</th>
                            <th class="text-center">Status</th>
                            <th width="80"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($claims)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Belum ada data klaim.</td>
                            </tr>
                        <?php endif; ?>
                        <?php $no = $offset + 1;
                        foreach ($claims as $c): ?>
                            <?php $st = $statusMap[$c['status']] ?? [$c['status'], 'bg-secondary']; ?>
                            <tr>
                                <td class="text-center text-muted"><?= $no++ ?></td>
                                <td class="font-weight-bold"><?= htmlspecialchars($c['claim_no']) ?></td>
                                <td><?= htmlspecialchars($c['client_name']) ?></td>
                                <td><?= htmlspecialchars($c['policy_no'] ?: ($c['cover_note_no'] ?: '-')) ?></td>
                                <td><?= htmlspecialchars($c['insurer_name']) ?></td>
                                <td><?= date('d M Y', strtotime($c['date_of_loss'])) ?></td>
                                <td class="text-right"><?= htmlspecialchars($c['currency']) ?> <?= number_format($c['estimated_loss'], 2, ',', '.') ?></td>
                                <td class="text-center"><span class="badge <?= $st[1] ?> text-white"><?= $st[0] ?></span></td>
                                <td class="text-right">
                                    <a href="<?= base_url('asuransi/claim/view/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex align-items-center">
                <?= $pagination ?>
            </div>
        </div>
    </div>
</div>