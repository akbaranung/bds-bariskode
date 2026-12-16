<?php
$rows     = $rows ?? [];
$totals   = $totals ?? [];
$feeTypes = $feeTypes ?? [];
$filters  = $filters ?? [];
$offset   = (int) ($offset ?? 0);
$postable        = $postable ?? [];
$expenseAccounts = $expenseAccounts ?? [];
$cashAccounts    = $cashAccounts ?? [];

$fmt = function ($v, $curr = 'IDR') {
    return strtoupper((string) $curr) === 'USD'
        ? number_format((float) $v, 2, '.', ',')
        : number_format((float) $v, 2, ',', '.');
};

// Sel nominal fee: '-' bila 0; tanda (%) bila diinput sebagai persen dari share premi
$feeCell = function ($amount, $type, $curr, $isDeduction) use ($fmt) {
    $amount = (float) $amount;
    if ($amount <= 0) {
        return '<span class="text-muted">&mdash;</span>';
    }
    $html = ($isDeduction ? '<span class="text-danger">- ' : '<span class="text-success">')
        . htmlspecialchars($curr) . ' ' . $fmt($amount, $curr) . '</span>';
    if ($type === 'percent') {
        $html .= ' <span class="badge badge-light" title="Diinput sebagai % dari share premi">%</span>';
    }
    return $html;
};

// Status / tombol posting untuk fee yang bisa diposting (Referral Fee & Cashback)
$postCell = function (array $r, string $feeType, string $prefix, string $label) use ($fmt) {
    $amount = (float) ($r[$feeType] ?? 0);
    if ($amount <= 0) {
        return '';
    }
    if (!empty($r[$prefix . '_posting_id'])) {
        return '<div class="mt-1"><span class="badge badge-success" title="D ' . htmlspecialchars($r[$prefix . '_coa_debit']) . ' / K ' . htmlspecialchars($r[$prefix . '_coa_kredit']) . '">POSTED</span> '
            . '<span class="text-muted">' . htmlspecialchars($r[$prefix . '_posting_no']) . ' &middot; ' . date('d/m/Y', strtotime($r[$prefix . '_posting_date'])) . '</span></div>';
    }
    $curr = $r['currency'] ?: 'IDR';
    return '<div class="mt-1"><button type="button" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2 btn-fee-post"'
        . ' data-toggle="modal" data-target="#modal-fee-post"'
        . ' data-qi="' . (int) $r['id'] . '"'
        . ' data-fee-type="' . htmlspecialchars($feeType) . '"'
        . ' data-fee-label="' . htmlspecialchars($label) . '"'
        . ' data-amount="' . htmlspecialchars($curr . ' ' . $fmt($amount, $curr)) . '"'
        . ' data-amount-idr="' . htmlspecialchars('IDR ' . $fmt($amount * (strtoupper($curr) === 'USD' ? (float) $r['exchange_rate'] : 1))) . '"'
        . ' data-ref="' . htmlspecialchars($r['quotation_no'] . ' / ' . $r['insurer_name']) . '"'
        . '>Posting</button></div>';
};
?>
<!-- PAGE HEADER -->
<div class="page-header d-print-none">
    <div class="container-fluid">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Monitoring Fee</h2>
                <p class="text-muted mb-0">Additional Fee, Fee Base, Referral Fee &amp; Cashback per asuransi dari quotation yang sudah Deal</p>
            </div>
        </div>
    </div>
</div>

<!-- PAGE BODY -->
<div class="page-body">
    <div class="container-fluid">

        <?php if (!empty($flash_error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $flash_error ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($flash_success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $flash_success ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        <?php endif; ?>

        <!-- FILTER -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="<?= base_url('asuransi/fee_monitoring') ?>" method="GET">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label small font-weight-bold">Tgl Deal Dari</label>
                            <input type="date" name="from_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['from_date'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small font-weight-bold">Sampai</label>
                            <input type="date" name="to_date" class="form-control form-control-sm" value="<?= htmlspecialchars($filters['to_date'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small font-weight-bold">Jenis Fee</label>
                            <select name="fee_type" class="form-control form-control-sm">
                                <option value="all" <?= ($filters['fee_type'] ?? 'all') === 'all' ? 'selected' : '' ?>>-- Semua Jenis --</option>
                                <?php foreach ($feeTypes as $key => $label): ?>
                                    <option value="<?= $key ?>" <?= ($filters['fee_type'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small font-weight-bold">Status Posting RF/Cashback</label>
                            <select name="posting_status" class="form-control form-control-sm">
                                <option value="all" <?= ($filters['posting_status'] ?? 'all') === 'all' ? 'selected' : '' ?>>-- Semua --</option>
                                <option value="unposted" <?= ($filters['posting_status'] ?? '') === 'unposted' ? 'selected' : '' ?>>Belum Posting</option>
                                <option value="posted" <?= ($filters['posting_status'] ?? '') === 'posted' ? 'selected' : '' ?>>Sudah Posting</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small font-weight-bold">Cari</label>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="No. Quotation / Polis, Klien, Asuransi..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Filter Data</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- RINGKASAN (seluruh hasil filter, dalam IDR) -->
        <div class="row row-cards mb-3">
            <?php
            $cards = [
                ['Additional Fee', $totals['additional_fee'] ?? 0, 'text-success', '+'],
                ['Fee Base', $totals['fee_base'] ?? 0, 'text-danger', '-'],
                ['Referral Fee', $totals['referral_fee'] ?? 0, 'text-danger', '-'],
                ['Cashback', $totals['cashback'] ?? 0, 'text-danger', '-'],
            ];
            foreach ($cards as [$label, $val, $cls, $sign]): ?>
                <div class="col-sm-6 col-lg">
                    <div class="card card-sm">
                        <div class="card-body">
                            <div class="text-muted small"><?= $label ?> (<?= $sign ?>)</div>
                            <div class="font-weight-bold h3 mb-0 <?= $cls ?>">IDR <?= $fmt($val) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php $net = (float) ($totals['net'] ?? 0); ?>
            <div class="col-sm-6 col-lg">
                <div class="card card-sm border-dark">
                    <div class="card-body">
                        <div class="text-muted small">Net (AF &minus; Fee Base &minus; RF &minus; Cashback)</div>
                        <div class="font-weight-bold h3 mb-0 <?= $net < 0 ? 'text-danger' : 'text-primary' ?>">IDR <?= $fmt($net) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-muted small mb-2">
            <?= (int) ($totals['total_rows'] ?? 0) ?> baris dari <?= (int) ($totals['total_quotations'] ?? 0) ?> quotation.
            Ringkasan dalam IDR; nilai USD dikonversi memakai kurs saat deal.
            <?php if (!empty($totals['unposted_count'])): ?>
                <span class="badge badge-warning ml-1"><?= (int) $totals['unposted_count'] ?> Referral Fee / Cashback belum diposting</span>
            <?php endif; ?>
        </div>
        <?php if (!empty($totals['usd_without_rate'])): ?>
            <div class="alert alert-warning py-2 small">
                Ada <?= (int) $totals['usd_without_rate'] ?> baris USD tanpa kurs deal; pada ringkasan nilainya dihitung 1:1 (belum dikonversi).
            </div>
        <?php endif; ?>

        <!-- TABEL -->
        <div class="card">
            <div class="table-responsive">
                <table class="table card-table table-vcenter text-nowrap table-hover small">
                    <thead class="thead-light text-uppercase">
                        <tr>
                            <th width="40">No</th>
                            <th>Tgl Deal</th>
                            <th>No. Quotation / Polis</th>
                            <th>Klien</th>
                            <th>Asuransi</th>
                            <th class="text-right">Share Premi</th>
                            <th class="text-right">Additional Fee (+)</th>
                            <th class="text-right">Fee Base (&minus;)</th>
                            <th class="text-right">Referral Fee (&minus;)</th>
                            <th class="text-right">Cashback (&minus;)</th>
                            <th class="text-right">Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">Tidak ada data fee untuk filter ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = $offset + 1; ?>
                            <?php foreach ($rows as $r):
                                $curr   = $r['currency'] ?: 'IDR';
                                $rowNet = (float) $r['additional_fee'] - (float) $r['fee_base'] - (float) $r['referral_fee'] - (float) ($r['cashback'] ?? 0);
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= !empty($r['deal_date']) ? date('d M Y', strtotime($r['deal_date'])) : '-' ?></td>
                                    <td>
                                        <a href="<?= base_url('asuransi/quotation/view/' . (int) $r['quotation_id']) ?>" class="font-weight-bold"><?= htmlspecialchars($r['quotation_no']) ?></a>
                                        <div class="text-muted"><?= htmlspecialchars($r['policy_no'] ?: ($r['cover_note_no'] ?: '-')) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($r['client_name'] ?? '-') ?></td>
                                    <td>
                                        <?= htmlspecialchars($r['insurer_name']) ?>
                                        <div>
                                            <span class="badge <?= $r['type'] === 'lead' ? 'badge-purple' : 'badge-secondary' ?>"><?= $r['type'] === 'lead' ? 'LEADER' : 'MEMBER' ?></span>
                                            <span class="text-muted"><?= number_format((float) $r['share_percentage'], 2, ',', '.') ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-right"><?= htmlspecialchars($curr) ?> <?= $fmt($r['premium_share_amount'], $curr) ?></td>
                                    <td class="text-right"><?= $feeCell($r['additional_fee'], $r['additional_fee_type'], $curr, false) ?></td>
                                    <td class="text-right"><?= $feeCell($r['fee_base'], $r['fee_base_type'], $curr, true) ?></td>
                                    <td class="text-right"><?= $feeCell($r['referral_fee'], $r['referral_fee_type'], $curr, true) ?><?= $postCell($r, 'referral_fee', 'rf', 'Referral Fee') ?></td>
                                    <td class="text-right"><?= $feeCell($r['cashback'] ?? 0, $r['cashback_type'] ?? 'nominal', $curr, true) ?><?= $postCell($r, 'cashback', 'cb', 'Cashback') ?></td>
                                    <td class="text-right font-weight-bold <?= $rowNet < 0 ? 'text-danger' : 'text-primary' ?>"><?= htmlspecialchars($curr) ?> <?= $fmt($rowNet, $curr) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($pagination)): ?>
                <div class="card-footer d-flex justify-content-end"><?= $pagination ?></div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL POSTING REFERRAL FEE / CASHBACK -->
<div class="modal fade" id="modal-fee-post" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="<?= base_url('asuransi/fee_monitoring/post') ?>" method="POST" id="form-fee-post">
                <input type="hidden" name="<?= htmlspecialchars($csrf_name ?? '') ?>" value="<?= htmlspecialchars($csrf_hash ?? '') ?>">
                <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl ?? '') ?>">
                <input type="hidden" name="quotation_insurer_id" id="fp-qi">
                <input type="hidden" name="fee_type" id="fp-fee-type">

                <div class="modal-header py-2">
                    <h5 class="modal-title font-weight-bold">Posting <span id="fp-label"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="small text-muted mb-1" id="fp-ref"></div>
                    <table class="table table-sm table-borderless small mb-3">
                        <tr>
                            <td class="text-muted px-0" width="40%">Nominal Fee</td>
                            <td class="px-0 font-weight-bold" id="fp-amount"></td>
                        </tr>
                        <tr>
                            <td class="text-muted px-0">Nominal Jurnal</td>
                            <td class="px-0 font-weight-bold text-primary" id="fp-amount-idr"></td>
                        </tr>
                    </table>

                    <div class="mb-2">
                        <label class="form-label small font-weight-bold mb-1">Tanggal Posting</label>
                        <input type="date" name="posting_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small font-weight-bold mb-1">Debit &mdash; Akun Biaya</label>
                        <select name="coa_debit" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Akun Biaya --</option>
                            <?php foreach ($expenseAccounts as $a): ?>
                                <option value="<?= htmlspecialchars($a['no_sbb']) ?>"><?= htmlspecialchars($a['no_sbb'] . ' - ' . $a['nama_perkiraan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($expenseAccounts)): ?>
                            <div class="small text-danger mt-1">Belum ada akun biaya (COA awalan 5-9) di cabang ini.</div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small font-weight-bold mb-1">Kredit &mdash; Kas / Bank</label>
                        <select name="master_bank_id" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Kas / Bank --</option>
                            <?php foreach ($cashAccounts as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['no_coa'] . ' - ' . $b['bank_name'] . ' ' . $b['account_number'] . ' (' . $b['currency'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($cashAccounts)): ?>
                            <div class="small text-danger mt-1">Belum ada kas/bank aktif yang punya nomor COA (Master Bank).</div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small font-weight-bold mb-1">Keterangan (opsional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm" maxlength="200" placeholder="mis. transfer ke agen / klien">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-link link-secondary me-auto" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" onclick="return confirm('Posting jurnal ini? Satu fee hanya bisa diposting sekali.')">Posting Jurnal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Isi modal dari tombol Posting (jalan setelah jQuery dari layout dimuat)
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.btn-fee-post');
        if (!btn) return;
        document.getElementById('fp-qi').value = btn.getAttribute('data-qi');
        document.getElementById('fp-fee-type').value = btn.getAttribute('data-fee-type');
        document.getElementById('fp-label').textContent = btn.getAttribute('data-fee-label');
        document.getElementById('fp-ref').textContent = btn.getAttribute('data-ref');
        document.getElementById('fp-amount').textContent = btn.getAttribute('data-amount');
        document.getElementById('fp-amount-idr').textContent = btn.getAttribute('data-amount-idr');
    });
</script>