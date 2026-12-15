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
$docTypeLabel = [
    'chronology'     => 'Berita Acara',
    'photo'          => 'Foto Kejadian',
    'evidence'       => 'Bukti Pendukung',
    'insurer_form'   => 'Form Klaim dari Asuransi',
    'filled_form'    => 'Form Klaim Terisi',
    'correspondence' => 'Korespondensi / Email',
    'payment_proof'  => 'Bukti Bayar Asuransi',
];
$st         = $statusMap[$claim['status']] ?? [$claim['status'], 'bg-secondary'];
$isFinal    = in_array($claim['status'], ['paid', 'rejected', 'cancelled']);
$canProcess = in_array($userRole, ['superadmin', 'claim']);
$canAddDoc  = in_array($userRole, ['superadmin', 'claim', 'marketing']) && !$isFinal;
$curr       = htmlspecialchars($claim['currency'] ?? 'IDR');
$csrf       = '<input type="hidden" name="' . $this->security->get_csrf_token_name() . '" value="' . $this->security->get_csrf_hash() . '">';

$docsByType = [];
foreach ($claim['documents'] as $d) {
    $docsByType[$d['doc_type']][] = $d;
}

// Tombol aksi utama sesuai status berikutnya
$nextAction = [
    'reported'         => ['label' => 'Terima Klaim', 'icon' => 'check', 'modal' => null, 'url' => 'receive'],
    'received'         => ['label' => 'Catat Email ke Asuransi', 'icon' => 'mail-forward', 'modal' => 'modal-notify'],
    'insurer_notified' => ['label' => 'Upload Form dari Asuransi', 'icon' => 'upload', 'modal' => 'modal-insurer-form'],
    'form_received'    => ['label' => 'Upload Form Terisi Nasabah', 'icon' => 'upload', 'modal' => 'modal-filled-form'],
    'form_filled'      => ['label' => 'Kirim Form ke Asuransi', 'icon' => 'send', 'modal' => 'modal-submit'],
    'submitted'        => ['label' => 'Catat Klaim Dibayar', 'icon' => 'cash', 'modal' => 'modal-paid'],
][$claim['status']] ?? null;
?>
<div class="page-header d-print-none">
    <div class="container-fluid">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Detail Klaim</h2>
                <p class="text-muted">No. Klaim: <?= htmlspecialchars($claim['claim_no']) ?></p>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <?php if ($canProcess && $nextAction): ?>
                    <?php if ($nextAction['modal']): ?>
                        <button type="button" class="btn btn-primary me-2" data-toggle="modal" data-target="#<?= $nextAction['modal'] ?>" data-bs-toggle="modal" data-bs-target="#<?= $nextAction['modal'] ?>">
                            <?= tabler_icon($nextAction['icon']) ?> <?= $nextAction['label'] ?>
                        </button>
                    <?php else: ?>
                        <form action="<?= base_url('asuransi/claim/' . $nextAction['url'] . '/' . $claim['id']) ?>" method="POST" class="d-inline">
                            <?= $csrf ?>
                            <button type="submit" class="btn btn-primary me-2"><?= tabler_icon($nextAction['icon']) ?> <?= $nextAction['label'] ?></button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($canAddDoc): ?>
                    <button type="button" class="btn btn-outline-primary me-2" data-toggle="modal" data-target="#modal-add-doc" data-bs-toggle="modal" data-bs-target="#modal-add-doc">
                        <?= tabler_icon('paperclip') ?> Tambah Dokumen
                    </button>
                <?php endif; ?>

                <?php if ($canProcess && !$isFinal): ?>
                    <?php if (in_array('rejected', $allowed_next)): ?>
                        <button type="button" class="btn btn-outline-danger me-2" data-toggle="modal" data-target="#modal-reject" data-bs-toggle="modal" data-bs-target="#modal-reject">Tolak</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline-secondary me-2" data-toggle="modal" data-target="#modal-cancel" data-bs-toggle="modal" data-bs-target="#modal-cancel">Batalkan</button>
                <?php endif; ?>

                <a href="<?= base_url('asuransi/claim') ?>" class="btn btn-secondary ms-2">Kembali ke List</a>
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

        <?php if ($claim['status'] === 'rejected' && !empty($claim['reject_reason'])): ?>
            <div class="alert alert-danger"><strong>Alasan penolakan:</strong> <?= htmlspecialchars($claim['reject_reason']) ?></div>
        <?php endif; ?>
        <?php if ($claim['status'] === 'cancelled' && !empty($claim['cancel_reason'])): ?>
            <div class="alert alert-secondary"><strong>Alasan pembatalan:</strong> <?= htmlspecialchars($claim['cancel_reason']) ?></div>
        <?php endif; ?>

        <div class="row row-cards">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-6">
                                <div class="subheader text-uppercase">Tertanggung</div>
                                <div class="font-weight-bold"><?= htmlspecialchars($claim['client_name']) ?></div>
                                <?php if (!empty($claim['insured_name_qq'])): ?>
                                    <div class="small text-warning font-weight-bold">QQ: <?= htmlspecialchars($claim['insured_name_qq']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-6 text-right">
                                <div class="subheader text-uppercase">Status</div>
                                <span class="badge <?= $st[1] ?> text-white text-uppercase p-2"><?= $st[0] ?></span>
                            </div>
                        </div>

                        <table class="table table-sm table-borderless small">
                            <tr>
                                <td width="180" class="text-muted px-0">No. Polis / Cover Note</td>
                                <td width="10" class="px-0">:</td>
                                <td class="font-weight-bold px-0"><?= htmlspecialchars($claim['policy_no'] ?: ($claim['cover_note_no'] ?: '-')) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">Quotation / Placing</td>
                                <td class="px-0">:</td>
                                <td class="px-0">
                                    <a href="<?= base_url('asuransi/quotation/view/' . $claim['quotation_id']) ?>"><?= htmlspecialchars($claim['quotation_no'] ?? '-') ?></a> /
                                    <a href="<?= base_url('asuransi/placing/view/' . $claim['placing_slip_id']) ?>"><?= htmlspecialchars($claim['placing_no'] ?? '-') ?></a>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">Asuransi Tujuan</td>
                                <td class="px-0">:</td>
                                <td class="font-weight-bold px-0 text-uppercase"><?= htmlspecialchars($claim['insurer_name']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">No. Klaim Asuransi</td>
                                <td class="px-0">:</td>
                                <td class="px-0"><?= htmlspecialchars($claim['insurer_claim_ref'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">Periode Asuransi</td>
                                <td class="px-0">:</td>
                                <td class="px-0">
                                    <?php if (!empty($claim['period_start']) && !empty($claim['period_end'])): ?>
                                        <?= date('d M Y', strtotime($claim['period_start'])) ?> s/d <?= date('d M Y', strtotime($claim['period_end'])) ?>
                                        <?php else: ?>TBA<?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">Tanggal Kejadian</td>
                                <td class="px-0">:</td>
                                <td class="px-0"><?= date('d M Y', strtotime($claim['date_of_loss'])) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">Lokasi Kejadian</td>
                                <td class="px-0">:</td>
                                <td class="px-0"><?= htmlspecialchars($claim['loss_location'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted px-0">Estimasi Kerugian</td>
                                <td class="px-0">:</td>
                                <td class="font-weight-bold px-0"><?= $curr ?> <?= number_format($claim['estimated_loss'], 2, ',', '.') ?></td>
                            </tr>
                            <?php if ($claim['status'] === 'paid'): ?>
                                <tr>
                                    <td class="text-muted px-0">Klaim Dibayar</td>
                                    <td class="px-0">:</td>
                                    <td class="font-weight-bold px-0 text-success"><?= $curr ?> <?= number_format($claim['paid_amount'], 2, ',', '.') ?>
                                        (<?= date('d M Y', strtotime($claim['paid_date'])) ?>, ref: <?= htmlspecialchars($claim['payment_ref']) ?>)</td>
                                </tr>
                            <?php endif; ?>
                        </table>

                        <div class="subheader text-uppercase mb-1">Kronologi</div>
                        <div class="p-3 bg-light rounded-2 small"><?= nl2br(htmlspecialchars($claim['chronology'])) ?></div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">Dokumen</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($docsByType)): ?>
                            <span class="text-muted">Belum ada dokumen.</span>
                        <?php endif; ?>
                        <?php foreach ($docsByType as $type => $docs): ?>
                            <div class="mb-3">
                                <div class="subheader text-uppercase mb-1"><?= $docTypeLabel[$type] ?? htmlspecialchars($type) ?> (<?= count($docs) ?>)</div>
                                <ul class="list-unstyled mb-0 small">
                                    <?php foreach ($docs as $d): ?>
                                        <li>
                                            <?= tabler_icon('paperclip') ?>
                                            <a href="<?= base_url('asuransi/claim/download/' . $d['id']) ?>"><?= htmlspecialchars($d['original_name']) ?></a>
                                            <span class="text-muted">&middot; <?= date('d M Y H:i', strtotime($d['created_at'])) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Timeline</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach (array_reverse($claim['events']) as $e): ?>
                            <?php $es = $statusMap[$e['to_status']] ?? [$e['to_status'], 'bg-secondary']; ?>
                            <div class="mb-3">
                                <span class="badge <?= $es[1] ?> text-white"><?= $es[0] ?></span>
                                <div class="small text-muted mt-1">
                                    <?= date('d M Y H:i', strtotime($e['created_at'])) ?> &middot; <?= htmlspecialchars($e['user_name'] ?? 'System') ?>
                                </div>
                                <?php if (!empty($e['note'])): ?>
                                    <div class="small"><?= htmlspecialchars($e['note']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Helper kecil untuk header + footer modal agar tidak berulang
function claim_modal_open($id, $title, $action, $csrf, $multipart = false)
{
    echo '<div class="modal fade" id="' . $id . '" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
	<div class="modal-header"><h5 class="modal-title font-weight-bold">' . $title . '</h5>
	<button type="button" class="btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"></button></div>
	<form action="' . $action . '" method="POST"' . ($multipart ? ' enctype="multipart/form-data"' : '') . '>' . $csrf . '<div class="modal-body">';
}
function claim_modal_close($btnLabel, $btnClass = 'btn-primary')
{
    echo '</div><div class="modal-footer">
	<button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
	<button type="submit" class="btn ' . $btnClass . ' font-weight-bold">' . $btnLabel . '</button>
	</div></form></div></div></div>';
}
$base = base_url('asuransi/claim/');
$cid  = $claim['id'];
?>

<?php if ($canProcess): ?>
    <?php claim_modal_open('modal-notify', 'Catat Email Pemberitahuan ke Asuransi', $base . 'notify_insurer/' . $cid, $csrf, true); ?>
    <div class="mb-3"><label class="form-label">Tanggal Dikirim</label><input type="date" name="sent_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
    <div class="mb-3"><label class="form-label">No. Klaim dari Asuransi (jika sudah ada)</label><input type="text" name="insurer_claim_ref" class="form-control" maxlength="100"></div>
    <div class="mb-3"><label class="form-label">Salinan Email / Lampiran</label><input type="file" name="email_copy[]" class="form-control" multiple></div>
    <small class="text-muted">Sistem memeriksa ulang kelayakan klaim (pembayaran & periode) sebelum diteruskan.</small>
    <?php claim_modal_close('Simpan'); ?>

    <?php claim_modal_open('modal-insurer-form', 'Upload Form Klaim dari Asuransi', $base . 'upload_insurer_form/' . $cid, $csrf, true); ?>
    <div class="mb-3"><label class="form-label required">File Form Klaim</label><input type="file" name="insurer_form[]" class="form-control" multiple required></div>
    <div class="mb-3"><label class="form-label">No. Klaim dari Asuransi</label><input type="text" name="insurer_claim_ref" class="form-control" maxlength="100" value="<?= htmlspecialchars($claim['insurer_claim_ref'] ?? '') ?>"></div>
    <?php claim_modal_close('Simpan'); ?>

    <?php claim_modal_open('modal-filled-form', 'Upload Form Klaim yang Sudah Diisi Nasabah', $base . 'upload_filled_form/' . $cid, $csrf, true); ?>
    <div class="mb-3"><label class="form-label required">File Form Terisi</label><input type="file" name="filled_form[]" class="form-control" multiple required></div>
    <?php claim_modal_close('Simpan'); ?>

    <?php claim_modal_open('modal-submit', 'Kirim Form Klaim ke Asuransi', $base . 'submit_to_insurer/' . $cid, $csrf, true); ?>
    <div class="mb-3"><label class="form-label">Tanggal Dikirim</label><input type="date" name="sent_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
    <div class="mb-3"><label class="form-label">Salinan Email / Lampiran</label><input type="file" name="email_copy[]" class="form-control" multiple></div>
    <small class="text-muted">Sistem memeriksa ulang kelayakan klaim sebelum diteruskan.</small>
    <?php claim_modal_close('Tandai Terkirim'); ?>

    <?php claim_modal_open('modal-paid', 'Catat Klaim Dibayar Asuransi', $base . 'mark_paid/' . $cid, $csrf, true); ?>
    <div class="mb-3"><label class="form-label required">Nominal Dibayar (<?= $curr ?>)</label><input type="text" name="paid_amount" class="form-control" inputmode="decimal" required></div>
    <div class="mb-3"><label class="form-label required">Tanggal Bayar</label><input type="date" name="paid_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
    <div class="mb-3"><label class="form-label required">Referensi Pembayaran</label><input type="text" name="payment_ref" class="form-control" maxlength="255" required></div>
    <div class="mb-3"><label class="form-label required">Bukti Bayar</label><input type="file" name="payment_proof[]" class="form-control" multiple required></div>
    <?php claim_modal_close('Simpan', 'btn-success'); ?>

    <?php claim_modal_open('modal-reject', 'Tolak Klaim', $base . 'reject/' . $cid, $csrf); ?>
    <div class="mb-3"><label class="form-label required">Alasan Penolakan</label><textarea name="reject_reason" class="form-control" rows="3" maxlength="500" required></textarea></div>
    <?php claim_modal_close('Tolak Klaim', 'btn-danger'); ?>

    <?php claim_modal_open('modal-cancel', 'Batalkan Klaim', $base . 'cancel/' . $cid, $csrf); ?>
    <div class="mb-3"><label class="form-label required">Alasan Pembatalan</label><textarea name="cancel_reason" class="form-control" rows="3" maxlength="500" required></textarea></div>
    <?php claim_modal_close('Batalkan Klaim', 'btn-secondary'); ?>
<?php endif; ?>

<?php if ($canAddDoc): ?>
    <?php claim_modal_open('modal-add-doc', 'Tambah Dokumen Susulan', $base . 'add_document/' . $cid, $csrf, true); ?>
    <div class="mb-3">
        <label class="form-label">Jenis Dokumen</label>
        <select name="doc_type" class="form-control">
            <option value="photo">Foto</option>
            <option value="evidence">Bukti Pendukung</option>
            <option value="correspondence">Korespondensi</option>
        </select>
    </div>
    <div class="mb-3"><label class="form-label required">File</label><input type="file" name="files[]" class="form-control" multiple required></div>
    <?php claim_modal_close('Unggah'); ?>
<?php endif; ?>