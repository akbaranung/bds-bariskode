<!-- asuransi/invoice/approve_single.php -->
<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| DATA & HELPER PREPARATION
|--------------------------------------------------------------------------
*/
$invoice       = $invoice ?? [];
$financial     = $financial ?? [];
$currency      = $invoice['currency'] ?? 'IDR';

$fmt = function ($value, $decimals = 2) {
    return number_format((float)$value, $decimals, ',', '.');
};

$grossPremium   = (float)($financial['gross_premium'] ?? 0);
$clientDiscount = (float)($financial['client_discount'] ?? $financial['brokerage_discount'] ?? 0);
$netPremium     = $grossPremium - $clientDiscount;

$isBalanced   = (bool)($isBalanced ?? false);
$totalDebit   = (float)($totalDebit ?? 0);
$totalCredit  = (float)($totalCredit ?? 0);
$difference   = (float)($difference ?? 0);

$balanceClass = $isBalanced ? 'text-success' : 'text-danger';
$balanceBg    = $isBalanced ? 'bg-success-light text-success' : 'bg-danger-light text-danger';
$balanceBadge = $isBalanced ? 'badge-success' : 'badge-danger';
$balanceLabel = $isBalanced ? 'BALANCE' : 'TIDAK BALANCE';

// Variable jurnal
$nominalJurnal1 = $nominalJurnal1 ?? 0;
$nominalJurnal2 = $nominalJurnal2 ?? 0;
$nominalJurnal3 = $nominalJurnal3 ?? 0;
$nominalJurnal4 = $nominalJurnal4 ?? 0;
?>

<div class="container-fluid">
   <div class="row justify-content-center">
      <div class="col-12">

         <!-- BREADCRUMB & PAGE HEADER -->
         <div class="row align-items-center my-3 d-print-none">
            <div class="col">
               <nav aria-label="breadcrumb">
                  <ol class="breadcrumb bg-transparent p-0 mb-1">
                     <li class="breadcrumb-item"><a href="<?= base_url('asuransi/invoice') ?>">Invoice Pialang</a></li>
                     <li class="breadcrumb-item"><a href="<?= base_url('asuransi/invoice/view/' . ($invoice['id'] ?? 0)) ?>"><?= htmlspecialchars($invoice['invoice_no'] ?? '-') ?></a></li>
                     <li class="breadcrumb-item active" aria-current="page">Review & Penerbitan</li>
                  </ol>
               </nav>
               <h2 class="h3 page-title mb-0">Review &amp; Terbitkan Invoice</h2>
            </div>
            <div class="col-auto">
               <span class="badge badge-pill badge-warning text-dark font-weight-bold px-3 py-2">
                  <i class="fe fe-clock mr-1"></i> DRAFT
               </span>
            </div>
         </div>

         <!-- FLASH ERROR -->
         <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
               <i class="fe fe-alert-triangle mr-2"></i> <?= $this->session->flashdata('error') ?>
               <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
               </button>
            </div>
         <?php endif; ?>

         <!-- SECTION 1: FINANCIAL SNAPSHOT & BALANCE INDICATOR -->
         <div class="row mb-4">
            
            <!-- LEFT: FINANCIAL SNAPSHOT -->
            <div class="col-lg-7 mb-3 mb-lg-0">
               <div class="card shadow-sm h-100 mb-0">
                  <div class="card-header bg-white border-bottom">
                     <h5 class="card-title mb-0 font-weight-bold text-dark">
                        <i class="fe fe-file-text mr-2 text-primary"></i> Financial Snapshot
                     </h5>
                  </div>
                  <div class="card-body p-0">
                     <table class="table table-sm table-borderless table-striped mb-0 small">
                        <tbody>
                           <tr>
                              <td class="py-2 pl-3">Gross Premium</td>
                              <td class="text-right font-weight-bold pr-3 py-2"><?= $currency ?> <?= $fmt($grossPremium) ?></td>
                           </tr>
                           <tr>
                              <td class="py-2 pl-3">
                                 <span>Discount Hak Klien</span>
                                 <small class="text-muted d-block">Akan diakui sebagai Biaya Pemasaran (50302) saat pembayaran</small>
                              </td>
                              <td class="text-right text-danger font-weight-bold pr-3 py-2">- <?= $currency ?> <?= $fmt($clientDiscount) ?></td>
                           </tr>
                           <tr class="bg-light">
                              <td class="py-2 pl-3 font-weight-bold text-dark">Net Premium</td>
                              <td class="text-right font-weight-bold text-dark pr-3 py-2"><?= $currency ?> <?= $fmt($netPremium) ?></td>
                           </tr>
                           <tr>
                              <td class="py-2 pl-3">Brokerage Gross</td>
                              <td class="text-right font-weight-bold pr-3 py-2"><?= $currency ?> <?= $fmt($financial['brokerage_gross'] ?? 0) ?></td>
                           </tr>
                           <tr class="bg-light">
                              <td class="py-2 pl-3 font-weight-bold text-dark">
                                 <span>Pendapatan Jasa Keperantaraan</span>
                                 <small class="text-muted d-block">Gross Brokerage - PPh23</small>
                              </td>
                              <td class="text-right font-weight-bold text-success pr-3 py-2"><?= $currency ?> <?= $fmt($financial['brokerage_revenue'] ?? 0) ?></td>
                           </tr>
                           <tr>
                              <td class="py-2 pl-3">Biaya Polis</td>
                              <td class="text-right pr-3 py-2"><?= $currency ?> <?= $fmt($financial['policy_cost'] ?? 0) ?></td>
                           </tr>
                           <tr>
                              <td class="py-2 pl-3">Bea Meterai</td>
                              <td class="text-right pr-3 py-2"><?= $currency ?> <?= $fmt($financial['stamp_duty'] ?? 0) ?></td>
                           </tr>
                        </tbody>
                        <tfoot class="bg-primary text-white">
                           <tr>
                              <th class="py-3 pl-3 text-uppercase font-weight-bold">Grand Total Bill</th>
                              <th class="text-right py-3 pr-3 h4 mb-0 text-white font-weight-bold"><?= $currency ?> <?= $fmt($financial['total_bill'] ?? 0) ?></th>
                           </tr>
                        </tfoot>
                     </table>
                  </div>
               </div>
            </div>

            <!-- RIGHT: METRICS & BALANCE STATUS -->
            <div class="col-lg-5">
               <div class="d-flex flex-column h-100 justify-content-between">
                  
                  <!-- Metric Cards Row -->
                  <div class="row">
                     <div class="col-12 mb-3">
                        <div class="card shadow-sm border-0">
                           <div class="card-body p-3">
                              <div class="d-flex align-items-center">
                                 <div class="circle circle-md bg-success-light text-success mr-3">
                                    <i class="fe fe-dollar-sign fe-18"></i>
                                 </div>
                                 <div>
                                    <span class="text-muted small text-uppercase font-weight-bold d-block">Pendapatan Brokerage</span>
                                    <h3 class="mb-0 text-success font-weight-bold"><?= $currency ?> <?= $fmt($financial['brokerage_revenue'] ?? 0) ?></h3>
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                     <div class="col-12 mb-3">
                        <div class="card shadow-sm border-0">
                           <div class="card-body p-3">
                              <div class="d-flex align-items-center">
                                 <div class="circle circle-md bg-warning-light text-warning mr-3">
                                    <i class="fe fe-file-text fe-18"></i>
                                 </div>
                                 <div>
                                    <span class="text-muted small text-uppercase font-weight-bold d-block">PPh23 Monitoring</span>
                                    <h3 class="mb-0 text-warning font-weight-bold"><?= $currency ?> <?= $fmt($financial['pph23'] ?? 0) ?></h3>
                                    <small class="text-muted">Belum dijurnal (Off-Balance Sheet)</small>
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>

                  <!-- Balance Card Check -->
                  <div class="card shadow-sm border-<?= $isBalanced ? 'success' : 'danger' ?> mb-0">
                     <div class="card-body text-center p-3">
                        <div class="circle circle-md <?= $balanceBg ?> mx-auto mb-2">
                           <i class="fe <?= $isBalanced ? 'fe-check-circle' : 'fe-alert-circle' ?> fe-20"></i>
                        </div>
                        <h4 class="mb-1 font-weight-bold <?= $balanceClass ?>"><?= $balanceLabel ?></h4>
                        <p class="text-muted small mb-3">Pemeriksaan Keseimbangan Jurnal Penerbitan Invoice</p>
                        
                        <div class="row bg-light rounded py-2 mx-0 mb-2">
                           <div class="col-6 border-right">
                              <span class="text-muted small d-block">TOTAL DEBET</span>
                              <strong class="text-dark"><?= $currency ?> <?= $fmt($totalDebit) ?></strong>
                           </div>
                           <div class="col-6">
                              <span class="text-muted small d-block">TOTAL KREDIT</span>
                              <strong class="text-dark"><?= $currency ?> <?= $fmt($totalCredit) ?></strong>
                           </div>
                        </div>

                        <small class="text-muted">Selisih: </small>
                        <strong class="<?= $balanceClass ?> font-weight-bold"><?= $currency ?> <?= $fmt(abs($difference)) ?></strong>
                     </div>
                  </div>

               </div>
            </div>

         </div>

         <!-- SECTION 2: JOURNAL PREVIEW TABLE -->
         <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
               <div>
                  <h5 class="card-title mb-0 font-weight-bold text-dark">
                     <i class="fe fe-book-open mr-2 text-primary"></i> Preview Jurnal Penerbitan
                  </h5>
                  <small class="text-muted">Jurnal transaksi yang akan otomatis diposting ke Buku Besar setelah diterbitkan.</small>
               </div>
               <div>
                  <span class="badge badge-pill <?= $balanceBadge ?> font-weight-bold px-3 py-2">
                     <i class="fe <?= $isBalanced ? 'fe-check' : 'fe-alert-triangle' ?> mr-1"></i> <?= $balanceLabel ?>
                  </span>
               </div>
            </div>
            <div class="card-body p-0">
               <div class="table-responsive">
                  <table class="table table-borderless table-striped mb-0 small">
                     <thead class="thead-light text-uppercase">
                        <tr>
                           <th width="12%" class="pl-3">COA</th>
                           <th width="48%">Nama Akun</th>
                           <th width="20%" class="text-right">Debet</th>
                           <th width="20%" class="text-right pr-3">Kredit</th>
                        </tr>
                     </thead>
                     <tbody>
                        <tr>
                           <td class="font-weight-bold pl-3 align-middle">10301</td>
                           <td class="align-middle">Tagihan Premi (Piutang Klien)</td>
                           <td class="text-right font-weight-bold text-dark align-middle"><?= $currency ?> <?= $fmt($nominalJurnal1) ?></td>
                           <td class="text-right text-muted align-middle pr-3">-</td>
                        </tr>
                        <tr>
                           <td class="font-weight-bold pl-3 align-middle">10402</td>
                           <td class="align-middle">Tagihan Jasa Keperantaraan</td>
                           <td class="text-right font-weight-bold text-dark align-middle"><?= $currency ?> <?= $fmt($nominalJurnal2) ?></td>
                           <td class="text-right text-muted align-middle pr-3">-</td>
                        </tr>
                        <tr>
                           <td class="font-weight-bold pl-3 align-middle">20101</td>
                           <td class="align-middle pl-4">Utang Premi (Ke Asuransi)</td>
                           <td class="text-right text-muted align-middle">-</td>
                           <td class="text-right font-weight-bold text-dark align-middle pr-3"><?= $currency ?> <?= $fmt($nominalJurnal3) ?></td>
                        </tr>
                        <tr>
                           <td class="font-weight-bold pl-3 align-middle">40101</td>
                           <td class="align-middle pl-4">Pendapatan Jasa Keperantaraan</td>
                           <td class="text-right text-muted align-middle">-</td>
                           <td class="text-right font-weight-bold text-dark align-middle pr-3"><?= $currency ?> <?= $fmt($nominalJurnal4) ?></td>
                        </tr>
                     </tbody>
                     <tfoot class="bg-light font-weight-bold border-top">
                        <tr>
                           <td colspan="2" class="pl-3 text-uppercase text-dark">Total Jurnal</td>
                           <td class="text-right text-dark"><?= $currency ?> <?= $fmt($totalDebit) ?></td>
                           <td class="text-right text-dark pr-3"><?= $currency ?> <?= $fmt($totalCredit) ?></td>
                        </tr>
                        <?php if (!$isBalanced): ?>
                           <tr class="bg-danger-light">
                              <td colspan="2" class="pl-3 text-uppercase text-danger">Selisih Unbalance</td>
                              <td colspan="2" class="text-right text-danger pr-3 font-weight-bold"><?= $currency ?> <?= $fmt(abs($difference)) ?></td>
                           </tr>
                        <?php endif; ?>
                     </tfoot>
                  </table>
               </div>
            </div>
         </div>

         <!-- SECTION 3: PPH23 EXPLANATION BANNER -->
         <div class="alert alert-warning border-warning shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
               <div class="circle circle-md bg-warning-light text-warning mr-3 flex-shrink-0">
                  <i class="fe fe-info fe-20"></i>
               </div>
               <div>
                  <strong class="d-block text-dark mb-1">Catatan Pengakuan PPh23 (Monitoring Only):</strong>
                  <div class="small text-dark">
                     PPh23 sebesar <strong><?= $currency ?> <?= $fmt($financial['pph23'] ?? 0) ?></strong> dicatat untuk keperluan monitoring, tetapi <strong>belum masuk postingan jurnal</strong> pada saat terbit invoice. Jurnal PPh23 baru akan diakui setelah bukti potong resmi diterima dan diverifikasi dari asuransi.
                  </div>
               </div>
            </div>
         </div>

         <!-- SECTION 4: CONFIRMATION BOX & ACTION BUTTONS -->
         <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
               <div class="row align-items-center">
                  <div class="col-md-7 mb-3 mb-md-0">
                     <div class="d-flex align-items-center">
                        <i class="fe fe-alert-triangle fe-24 text-warning mr-3"></i>
                        <div>
                           <strong class="text-dark d-block">Konfirmasi Penerbitan Invoice</strong>
                           <small class="text-muted">
                              Dengan menekan tombol terbitkan, status invoice akan berubah menjadi <strong>UNPAID</strong> dan postingan jurnal di atas akan resmi masuk ke Ledger.
                           </small>
                        </div>
                     </div>
                  </div>
                  <div class="col-md-5 text-md-right">
                     <div class="d-flex justify-content-md-end align-items-center" style="gap: 10px;">
                        <a href="<?= base_url('asuransi/invoice/view/' . ($invoice['id'] ?? 0)) ?>" class="btn btn-secondary">
                           <i class="fe fe-arrow-left mr-1"></i> Kembali
                        </a>

                        <?php if ($isBalanced): ?>
                           <form action="<?= base_url('asuransi/invoice/approve_single/' . ($invoice['id'] ?? 0)) ?>" method="POST" class="m-0" onsubmit="return confirm('Apakah Anda yakin seluruh angka sudah benar dan invoice akan diterbitkan serta jurnal diposting?');">
                              <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                              <button type="submit" class="btn btn-success font-weight-bold px-4">
                                 <i class="fe fe-check-circle mr-1"></i> Konfirmasi &amp; Terbitkan
                              </button>
                           </form>
                        <?php else: ?>
                           <button type="button" class="btn btn-danger font-weight-bold" disabled>
                              <i class="fe fe-alert-triangle mr-1"></i> Jurnal Tidak Balance
                           </button>
                        <?php endif; ?>
                     </div>
                  </div>
               </div>
            </div>
         </div>

      </div>
   </div>
</div>
