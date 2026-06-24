<div class="page-header d-print-none">
   <div class="container-fluid">
      <div class="row g-2 align-items-center">
         <div class="col">
            <h2 class="page-title">Pratinjau Finansial</h2>
            <p class="page-title">Invoice: <?= htmlspecialchars($invoice['invoice_no']) ?></p>
         </div>
         <div class="col-auto ms-auto d-print-none">
            <?php if ($invoice['status'] !== 'paid' && in_array($userRole, ['superadmin', 'finance'])): ?>
               <button type="button" class="btn btn-success me-2" data-toggle="modal" data-target="#modal-payment">
                  <?= tabler_icon('wallet') ?> Catat Pembayaran Baru
               </button>
            <?php endif; ?>

            <a href="<?= base_url('asuransi/invoice/print_pdf/' . $invoice['id']) ?>" class="btn btn-primary text-white" target="_blank">
               <?= tabler_icon('file-download') ?> Unduh PDF Invoice
            </a>
            <a href="<?= base_url('asuransi/invoice') ?>" class="btn btn-outline-secondary ms-2">
               Kembali ke List
            </a>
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

      <?php
      // Ambal data langsung dari model payment via instance CI global
      $CI = &get_instance();
      $CI->load->model('Payment_model', 'payment_m');

      $outstanding = $CI->payment_m->getInvoiceOutstanding($invoice['id']);
      $payments    = $CI->payment_m->getPaymentsByInvoice($invoice['id']);
      $totalPaid   = (float) $invoice['total_amount'] - $outstanding;

      $today = strtotime(date('Y-m-d'));
      $dueDate = strtotime($invoice['due_date']);
      $diffDiff = $dueDate - $today;
      $daysLeft = round($diffDiff / (60 * 60 * 24));
      ?>

      <div class="row row-cards mb-3">
         <div class="col-sm-6 col-lg-4">
            <div class="card card-sm border-primary">
               <div class="card shadow">
                  <div class="card-body">
                     <div class="row align-items-center">
                        <div class="col-auto">
                           <span class="bg-primary text-white circle p-2"><?= tabler_icon('file-invoice') ?></span>
                        </div>
                        <div class="col">
                           <div class="text-muted small">Total Tagihan Invoice Resmi</div>
                           <div class="font-weight-bold h3 mb-0">IDR <?= number_format($invoice['total_amount'], 0, ',', '.') ?></div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-sm-6 col-lg-4">
            <div class="card card-sm border-success">
               <div class="card-body">
                  <div class="row align-items-center">
                     <div class="col-auto"><span class="bg-success text-white circle p-2"><?= tabler_icon('cash') ?></span></div>
                     <div class="col">
                        <div class="text-muted small">Total Dana Dana yang Sudah Masuk</div>
                        <div class="font-weight-bold h3 mb-0 text-success">IDR <?= number_format($totalPaid, 0, ',', '.') ?></div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-sm-6 col-lg-4">
            <div class="card card-sm <?= $outstanding <= 0 ? 'border-pink' : 'border-danger' ?>">
               <div class="card-body">
                  <div class="row align-items-center">
                     <div class="col-auto"><span class="<?= $outstanding <= 0 ? 'bg-pink' : 'bg-danger' ?> text-white circle p-2"><?= tabler_icon('clock') ?></span></div>
                     <div class="col">
                        <div class="text-muted small">Sisa Piutang Berjalan (Outstanding)</div>
                        <div class="font-weight-bold h3 mb-0 <?= $outstanding <= 0 ? 'text-pink' : 'text-danger' ?>">
                           IDR <?= number_format($outstanding, 0, ',', '.') ?>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <?php if ($invoice['status'] !== 'paid'): ?>
         <?php if ($daysLeft >= 0): ?>
            <div class="alert alert-important alert-warning mb-3" role="alert">
               <div><?= tabler_icon('alert-triangle') ?> Sisa waktu batas pelunasan CBC nasabah: <span class="font-weight-bold"><?= $daysLeft ?> hari kalender</span> lagi (Jatuh tempo: <?= date('d M Y', $dueDate) ?>).</div>
            </div>
         <?php else: ?>
            <div class="alert alert-important alert-danger mb-3" role="alert">
               <div><?= tabler_icon('alert-octagon') ?> <span class="font-weight-bold">OVERDUE AGING:</span> Masa penagihan invoice ini telah lewat <span class="font-weight-bold"><?= abs($daysLeft) ?> hari</span>!</div>
            </div>
         <?php endif; ?>
      <?php else: ?>
         <div class="alert alert-important alert-success mb-3" role="alert">
            <div><?= tabler_icon('circle-check') ?> <span class="font-weight-bold">LUNAS MUTLAK:</span> Hak finansial pialang untuk invoice termin ini telah terpenuhi 100% di rekening koran Mandiri.</div>
         </div>
      <?php endif; ?>

      <div class="row row-cards">
         <div class="col-md-8">
            <div class="card card-lg">
               <div class="card-body">
                  <div class="row">
                     <div class="col-6">
                        <p class="h5 text-uppercase font-weight-bold text-blue">BDS BROKERAGE SYSTEM</p>
                        <address class="small text-muted">Divisi Keuangan & Pembayaran Pialang<br>Jakarta, Indonesia</address>
                     </div>
                     <div class="col-6 text-right">
                        <div class="subheader">STATUS TAGIHAN</div>
                        <?php if ($invoice['status'] === 'unpaid'): ?>
                           <span class="badge bg-danger text-white text-uppercase font-weight-bold p-2">BELUM BAYAR</span>
                        <?php elseif ($invoice['status'] === 'partially_paid'): ?>
                           <span class="badge bg-warning text-white text-uppercase font-weight-bold p-2">DIBAYAR SEBAGIAN</span>
                        <?php else: ?>
                           <span class="badge bg-success text-white text-uppercase font-weight-bold p-2">LUNAS (PAID)</span>
                        <?php endif; ?>

                        <div class="mt-3 small text-muted">
                           <span class="font-weight-bold">No. Invoice:</span> <?= htmlspecialchars($invoice['invoice_no']) ?><br>
                           <span class="font-weight-bold">No. Ref QT:</span> <?= htmlspecialchars($invoice['quotation_no']) ?><br>
                           <span class="font-weight-bold">Tanggal Cetak:</span> <?= date('d M Y', strtotime($invoice['invoice_date'])) ?>
                        </div>
                     </div>
                  </div>

                  <hr class="my-3">

                  <div class="row mb-4">
                     <div class="col-6">
                        <div class="text-muted text-uppercase mb-1">Ditagihkan Kepada (Debitur)</div>
                        <div class="font-weight-bold h5 mb-1"><?= htmlspecialchars($invoice['client_name']) ?></div>
                        <div class="small text-muted"><?= nl2br(htmlspecialchars($invoice['client_address'])) ?></div>
                     </div>
                     <div class="col-6">
                        <div class="text-muted text-uppercase mb-1">Rincian Objek Asuransi</div>
                        <table class="table table-sm table-borderless small mt-1">
                           <tr>
                              <td class="text-muted px-0" width="120">Maskapai Partner</td>
                              <td width="5">:</td>
                              <td class="font-weight-bold px-0 text-uppercase"><?= htmlspecialchars($invoice['insurer_name']) ?></td>
                           </tr>
                           <tr>
                              <td class="text-muted px-0">Jenis Jaminan</td>
                              <td>:</td>
                              <td class="font-weight-bold px-0 text-primary text-uppercase"><?= htmlspecialchars($invoice['type_of_cover']) ?></td>
                           </tr>
                           <tr>
                              <td class="text-muted px-0">Masa Jaminan</td>
                              <td>:</td>
                              <td class="px-0"><?= date('d M Y', strtotime($invoice['period_start'])) ?> s/d <?= date('d M Y', strtotime($invoice['period_end'])) ?></td>
                           </tr>
                        </table>
                     </div>
                  </div>

                  <div class="table-responsive">
                     <table class="table table-transparent table-bordered card-table">
                        <thead class="thead-light text-uppercase small">
                           <tr class="bg-light">
                              <th class="text-center" width="40">No</th>
                              <th>Deskripsi Komponen Keuangan Tagihan Premi</th>
                              <th class="text-right" width="220">Jumlah Nominal (IDR)</th>
                           </tr>
                        </thead>
                        <tbody>
                           <tr>
                              <td class="text-center text-muted">1</td>
                              <td><span class="font-weight-bold">Alokasi Nilai Premi Pokok Jaminan Asuransi (Proporsional Termin)</span></td>
                              <td class="text-right font-weight-bold">IDR <?= number_format($invoice['total_premium_gross'], 2, ',', '.') ?></td>
                           </tr>
                           <tr>
                              <td class="text-center text-muted">2</td>
                              <td><span class="font-weight-bold">Biaya Penerbitan Buku Polis & Administrasi Kantor</span></td>
                              <td class="text-right">IDR <?= number_format($invoice['policy_cost'], 2, ',', '.') ?></td>
                           </tr>
                           <tr>
                              <td class="text-center text-muted">3</td>
                              <td><span class="font-weight-bold">Bea Meterai Dokumen Negara Hukum Resmi (Stamp Duty)</span></td>
                              <td class="text-right">IDR <?= number_format($invoice['stamp_duty'], 2, ',', '.') ?></td>
                           </tr>
                           <tr class="alert alert-primary" style="font-size: 105%;">
                              <td colspan="2" class="text-right text-uppercase font-weight-bold text-primary">Total Bersih Pembayaran Termin Ini:</td>
                              <td class="text-right text-primary font-weight-bold h5 mb-0">IDR <?= number_format($invoice['total_amount'], 2, ',', '.') ?></td>
                           </tr>
                        </tbody>
                     </table>
                  </div>
               </div>
            </div>
         </div>

         <div class="col-md-4">
            <div class="card">
               <div class="card-header bg-light">
                  <h5 class="card-title font-weight-bold text-dark"><?= tabler_icon('receipt') ?> Histori Kuitansi Setoran Klien</h5>
               </div>
               <div class="card-body p-0">
                  <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                     <table class="table table-vcenter card-table small mb-0">
                        <thead class="thead-light text-uppercase">
                           <tr class="bg-light text-muted">
                              <th>No. Kuitansi / Tanggal</th>
                              <th class="text-right">Jumlah Masuk</th>
                           </tr>
                        </thead>
                        <tbody>
                           <?php if (empty($payments)): ?>
                              <tr>
                                 <td colspan="2" class="text-center text-muted py-4">Belum ada rekaman mutasi dana masuk untuk invoice ini.</td>
                              </tr>
                           <?php else: ?>
                              <?php foreach ($payments as $p): ?>
                                 <tr class="border-bottom">
                                    <td>
                                       <div class="font-weight-bold text-success"><span class="font-weight-bold"><?= htmlspecialchars($p['payment_no']) ?></span></div>
                                       <div class="text-muted small">Setor: <?= date('d M Y', strtotime($p['payment_date'])) ?></div>
                                       <div class="text-muted" style="font-size: 85%;">Ref: <?= htmlspecialchars($p['bank_reference']) ?></div>
                                       <div class="text-warning" style="font-size: 85%;">Oleh: <?= htmlspecialchars($p['finance_officer']) ?></div>
                                    </td>
                                    <td class="text-right font-weight-bold text-green align-top">
                                       IDR <?= number_format($p['amount_paid'], 0, ',', '.') ?>
                                    </td>
                                 </tr>
                              <?php endforeach; ?>
                           <?php endif; ?>
                        </tbody>
                     </table>
                  </div>
               </div>
            </div>
         </div>
      </div>

   </div>
</div>

<?php if ($invoice['status'] !== 'paid'): ?>
   <div class="modal modal-blur fade" id="modal-payment" tabindex="-1" role="dialog" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" role="document">
         <div class="modal-content">
            <div class="modal-header alert alert-success">
               <h5 class="modal-title font-weight-bold text-success"><?= tabler_icon('cash') ?> Form Pencatatan Penerimaan Uang Kas Masuk</h5>
               <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">×</span>
               </button>
            </div>
            <form action="<?= base_url('asuransi/invoice/pay') ?>" method="POST" id="form-pay">
               <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
               <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">

               <div class="modal-body">
                  <div class="mb-3">
                     <label class="form-label text-muted small mb-1">Sisa Piutang Berjalan Saat Ini (Outstanding Target)</label>
                     <div class="h3 mb-0 text-danger font-weight-bold" id="txt-modal-outstanding">IDR <?= number_format($outstanding, 0, ',', '.') ?></div>
                     <input type="hidden" id="modal-outstanding-raw" value="<?= $outstanding ?>">
                  </div>

                  <div class="mb-3">
                     <label class="form-label required small">Nominal Uang Yang Disetor/Ditransfer Klien</label>
                     <div class="input-group">
                        <span class="input-group-text font-weight-bold bg-light">IDR</span>
                        <input type="text" name="amount_paid" id="amount-paid" class="form-control form-control-lg text-right font-weight-bold text-success" value="<?= number_format($outstanding, 0, '', '.') ?>" required>
                     </div>
                     <small class="text-muted">Gunakan angka murni. Sistem akan melakukan masking ribuan otomatis.</small>
                  </div>

                  <div class="mb-3">
                     <label class="form-label required small">Tanggal Setor / Uang Masuk Rekening</label>
                     <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                  </div>

                  <div class="mb-3">
                     <label class="form-label required small">Nomor Referensi Bank (No. Jurnal Transfer / Ref Kuitansi Bank)</label>
                     <input type="text" name="bank_reference" class="form-control" placeholder="E.g., FT-MANDIRI-9982312" maxlength="100" required>
                  </div>

                  <div class="mb-3">
                     <label class="form-label small">Catatan Tambahan Informasi Rekening Bank (Opsional)</label>
                     <input type="text" name="bank_account_info" class="form-control" placeholder="E.g., Transfer via Mandiri VA PT TIP TOP" maxlength="150">
                  </div>
               </div>

               <div class="modal-footer">
                  <button type="button" class="btn btn-secondary me-auto" data-bs-dismiss="modal">Batal</button>
                  <button type="submit" class="btn btn-success font-weight-bold">Sah & Amankan Kas Masuk</button>
               </div>
            </form>
         </div>
      </div>
   </div>

   <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
   <script>
      $(document).ready(function() {
         // 1. Auto Masking Ribuan Rupiah Saat Finance Mengetik Angka Setoran
         $('#amount-paid').on('keyup', function() {
            let val = $(this).val().replace(/[^0-9]/g, '');
            if (val !== '') {
               $(this).val(new Intl.NumberFormat('id-ID').format(val));
            }
         });

         // 2. Frontend Guard Validation: Cegah pengiriman jika nominal melebihi sisa piutang target
         $('#form-pay').submit(function(e) {
            let rawPaid = parseFloat($('#amount-paid').val().replace(/\./g, '')) || 0;
            let rawOutstanding = parseFloat($('#modal-outstanding-raw').val()) || 0;

            if (rawPaid <= 0) {
               alert('Gagal! Nominal uang masuk wajib di atas IDR 0,00.');
               e.preventDefault();
               return false;
            }

            if (rawPaid > rawOutstanding) {
               alert('Ditolak Keuangan! Nominal pembayaran (IDR ' + new Intl.NumberFormat('id-ID').format(rawPaid) + ') melebihi sisa piutang berjalan invoice ini (IDR ' + new Intl.NumberFormat('id-ID').format(rawOutstanding) + '). Silakan koreksi kembali nominal uang masuk.');
               e.preventDefault();
               return false;
            }
         });
      });
   </script>
<?php endif; ?>