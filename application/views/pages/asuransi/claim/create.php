<div class="page-header d-print-none">
    <div class="container-fluid">
        <div class="row g-2 align-items-center">
            <div class="col">
                <h2 class="page-title">Laporan Klaim Baru</h2>
                <p class="text-muted">Isi nomor polis dan tanggal kejadian, sistem akan memeriksa kelayakan klaim.</p>
            </div>
            <div class="col-auto ms-auto d-print-none">
                <a href="<?= base_url('asuransi/claim') ?>" class="btn btn-secondary">Kembali ke List</a>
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

        <form action="<?= base_url('asuransi/claim/store') ?>" method="POST" enctype="multipart/form-data" id="form-claim">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">1. Polis & Kejadian</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label required">Nomor Polis / Cover Note</label>
                            <input type="text" name="policy_no" id="policy_no" class="form-control text-uppercase" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label required">Tanggal Kejadian</label>
                            <input type="date" name="date_of_loss" id="date_of_loss" class="form-control" required max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Lokasi Kejadian</label>
                            <input type="text" name="loss_location" class="form-control" maxlength="255">
                        </div>
                    </div>

                    <div id="policy-result" class="d-none"></div>

                    <div class="mb-3 d-none" id="insurer-wrap">
                        <label class="form-label">Asuransi Tujuan Klaim</label>
                        <select name="insurer_id" id="insurer_id" class="form-control"></select>
                        <small class="text-muted">Default: lead insurer. Ubah jika klaim perlu ditujukan ke asuransi lain pada polis ini.</small>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">2. Kronologi & Estimasi</h3>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Kronologi / Berita Acara dari Tertanggung</label>
                        <textarea name="chronology" class="form-control" rows="6" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label required">Estimasi Kerugian <span id="curr-label" class="text-muted"></span></label>
                            <input type="text" name="estimated_loss" class="form-control" inputmode="decimal" required>
                            <small class="text-muted">IDR: 1.250.000,50 &nbsp;|&nbsp; USD: 1,250.50</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">3. Lampiran</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label required">Foto Kejadian (minimal 1)</label>
                            <input type="file" name="photos[]" class="form-control" accept=".jpg,.jpeg,.png" multiple required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Berita Acara (file)</label>
                            <input type="file" name="chronology_file[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Bukti Pendukung Lain</label>
                            <input type="file" name="evidence_files[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" multiple>
                        </div>
                    </div>
                    <small class="text-muted">Format: PDF, JPG, PNG, DOC(X), XLS(X). Maksimal 8 MB per file.</small>
                </div>
                <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary" id="btn-submit" disabled>
                        <?= tabler_icon('send') ?> Kirim Laporan Klaim
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    (function() {
        var policyEl = document.getElementById('policy_no');
        var dateEl = document.getElementById('date_of_loss');
        var resultEl = document.getElementById('policy-result');
        var insurerWrap = document.getElementById('insurer-wrap');
        var insurerSel = document.getElementById('insurer_id');
        var btn = document.getElementById('btn-submit');
        var currLabel = document.getElementById('curr-label');
        var timer = null;

        function esc(s) {
            var d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        function show(cls, html) {
            resultEl.className = 'alert ' + cls;
            resultEl.innerHTML = html;
        }

        function lookup() {
            btn.disabled = true;
            insurerWrap.classList.add('d-none');
            var no = policyEl.value.trim();
            if (!no) {
                resultEl.className = 'd-none';
                return;
            }

            var url = '<?= base_url('asuransi/claim/lookup_policy') ?>?policy_no=' + encodeURIComponent(no) +
                '&date_of_loss=' + encodeURIComponent(dateEl.value);

            fetch(url, {
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(function(r) {
                    return r.json();
                })
                .then(function(d) {
                    if (!d.found) {
                        show('alert-danger', esc(d.message));
                        return;
                    }

                    var p = d.policy;
                    currLabel.textContent = '(' + (p.currency || 'IDR') + ')';
                    var info = '<strong>' + esc(p.client_name) + '</strong>' +
                        (p.insured_name_qq ? ' (QQ ' + esc(p.insured_name_qq) + ')' : '') +
                        '<br>' + esc(p.type_of_cover) + ' &middot; Periode ' + esc(p.period_start || 'TBA') + ' s/d ' + esc(p.period_end || 'TBA');

                    insurerSel.innerHTML = '';
                    (p.insurers || []).forEach(function(i) {
                        var o = document.createElement('option');
                        o.value = i.insurer_id;
                        o.textContent = i.insurer_name + (i.type ? ' (' + i.type + ')' : '');
                        insurerSel.appendChild(o);
                    });
                    if ((p.insurers || []).length > 1) insurerWrap.classList.remove('d-none');

                    if (!d.eligibility) {
                        show('alert-info', info + '<br><em>Isi tanggal kejadian untuk memeriksa kelayakan klaim.</em>');
                    } else if (d.eligibility.eligible) {
                        show('alert-success', info + '<br><strong>Klaim dapat diajukan.</strong>');
                        btn.disabled = false;
                    } else {
                        show('alert-danger', info + '<br><strong>Klaim belum dapat diajukan:</strong><ul class="mb-0">' +
                            d.eligibility.reasons.map(function(r) {
                                return '<li>' + esc(r) + '</li>';
                            }).join('') + '</ul>');
                    }
                })
                .catch(function() {
                    show('alert-danger', 'Gagal memeriksa polis. Coba lagi.');
                });
        }

        function schedule() {
            clearTimeout(timer);
            timer = setTimeout(lookup, 400);
        }
        policyEl.addEventListener('input', schedule);
        dateEl.addEventListener('change', lookup);
    })();
</script>