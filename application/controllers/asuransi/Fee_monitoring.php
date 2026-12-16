<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Monitoring Additional Fee, Fee Base, Referral Fee & Cashback per asuransi (hasil Deal Klien).
 * Posting jurnal: saat ini Referral Fee & Cashback (Debit akun biaya / Kredit kas-bank, dipilih user).
 * Additional Fee & Fee Base masih monitoring saja.
 */
class Fee_monitoring extends BaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['superadmin', 'finance']);

        $this->load->model('Fee_monitoring_model', 'feemon_m');
        $this->load->model('Fee_posting_model', 'feepost_m');
        $this->load->helper('app_bds');
    }

    public function index()
    {
        $feeType = (string) ($this->input->get('fee_type', true) ?: 'all');
        if ($feeType !== 'all' && !isset(Fee_monitoring_model::FEE_TYPES[$feeType])) {
            $feeType = 'all';
        }

        $fromDate = $this->validDate($this->input->get('from_date', true)) ?: date('Y-m-01');
        $toDate   = $this->validDate($this->input->get('to_date', true)) ?: date('Y-m-d');
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $filters = [
            'from_date' => $fromDate,
            'to_date'   => $toDate,
            'fee_type'  => $feeType,
            'search'    => trim((string) $this->input->get('search', true)),
            'branch_id' => $this->authUser['branch_id'] ?? null,
            'posting_status' => in_array($this->input->get('posting_status', true), ['unposted', 'posted'], true)
                ? $this->input->get('posting_status', true)
                : 'all',
        ];

        $perPage = 20;
        $offset  = max(0, (int) $this->input->get('per_page', true));

        $totalRows = $this->feemon_m->countRows($filters);

        $data['rows']       = $this->feemon_m->getRows($filters, $perPage, $offset);
        $data['totals']     = $this->feemon_m->getTotals($filters);
        $data['feeTypes']   = Fee_monitoring_model::FEE_TYPES;
        $data['postable']   = Fee_posting_model::POSTABLE;
        $data['expenseAccounts'] = $this->feepost_m->getExpenseAccounts();
        $data['cashAccounts']    = $this->feepost_m->getCashAccounts();
        $data['csrf_name']  = $this->security->get_csrf_token_name();
        $data['csrf_hash']  = $this->security->get_csrf_hash();
        $data['flash_error']   = $this->session->flashdata('error');
        $data['flash_success'] = $this->session->flashdata('success');
        $data['returnUrl']  = current_url() . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        $data['filters']    = $filters;
        $data['offset']     = $offset;
        $data['pagination'] = $this->paginationLinks($filters, $totalRows, $perPage);
        $data['title']      = 'Monitoring Fee (Additional Fee, Fee Base, Referral Fee & Cashback)';

        $this->loadView('pages/asuransi/fee_monitoring/index', $data);
    }

    /**
     * Posting jurnal satu fee (Referral Fee / Cashback) satu baris asuransi.
     * Debit = akun biaya pilihan user, Kredit = kas/bank pilihan user. Nominal & kurs diambil dari server.
     */
    public function post()
    {
        $back = $this->safeReturnUrl($this->input->post('return_url', true));

        $qiId     = (int) $this->input->post('quotation_insurer_id', true);
        $feeType  = (string) $this->input->post('fee_type', true);
        $date     = $this->validDate($this->input->post('posting_date', true));
        $coaDebit = trim((string) $this->input->post('coa_debit', true));
        $bankId   = (int) $this->input->post('master_bank_id', true);
        $notes    = trim((string) $this->input->post('notes', true));

        $fail = function (string $msg) use ($back) {
            $this->session->set_flashdata('error', $msg);
            redirect($back);
            exit;
        };

        if (!isset(Fee_posting_model::POSTABLE[$feeType])) {
            $fail('Jenis fee ini belum bisa diposting.');
        }
        $label = Fee_posting_model::POSTABLE[$feeType];

        if (!$date) {
            $fail('Tanggal posting wajib diisi dengan benar.');
        }

        $src = $this->feepost_m->getFeeSource($qiId);
        if (!$src || $src['quotation_status'] !== 'confirmed') {
            $fail('Data fee tidak ditemukan atau quotation belum Deal.');
        }
        $branchScope = $this->authUser['branch_id'] ?? null;
        if ($branchScope && (int) $src['branch_id'] !== (int) $branchScope) {
            $fail('Anda tidak punya akses ke data cabang ini.');
        }

        $amount = round((float) $src[$feeType], 2);
        if ($amount <= 0) {
            $fail($label . ' untuk ' . $src['insurer_name'] . ' bernilai 0, tidak ada yang diposting.');
        }

        if ($this->feepost_m->findPosting($qiId, $feeType)) {
            $fail($label . ' untuk ' . $src['insurer_name'] . ' (' . $src['quotation_no'] . ') sudah pernah diposting.');
        }

        $debit = $this->feepost_m->findExpenseAccount($coaDebit);
        if (!$debit) {
            $fail('Akun biaya (debit) tidak valid. Pilih dari daftar akun biaya.');
        }
        $bank = $this->feepost_m->findCashAccount($bankId);
        if (!$bank) {
            $fail('Akun kas/bank (kredit) tidak valid atau sudah tidak aktif.');
        }

        $currency = strtoupper((string) ($src['currency'] ?: 'IDR'));
        $rate     = ($currency === 'USD') ? (float) $src['exchange_rate'] : 1.0;
        if ($rate <= 0) {
            $fail('Quotation USD ini belum punya kurs deal, nominal jurnal (IDR) tidak bisa dihitung.');
        }
        $amountIdr = round($amount * $rate, 2);

        $result = $this->feepost_m->post([
            'quotation_insurer_id' => $qiId,
            'quotation_id'         => (int) $src['quotation_id'],
            'fee_type'             => $feeType,
            'currency'             => $currency,
            'amount'               => $amount,
            'exchange_rate'        => $rate,
            'amount_idr'           => $amountIdr,
            'posting_date'         => $date,
            'coa_debit'            => $debit['no_sbb'],
            'coa_debit_name'       => $debit['nama_perkiraan'],
            'coa_kredit'           => trim((string) $bank['no_coa']),
            'master_bank_id'       => (int) $bank['id'],
            'cash_account_label'   => $bank['bank_name'] . ' - ' . $bank['account_number'],
            'notes'                => $notes,
            'created_by'           => $this->authUser['id'] ?? null,
            'description'          => $src['quotation_no'] . ' / ' . $src['insurer_name'] . ' / ' . ($src['client_name'] ?? '-'),
        ]);

        if (!$result['ok']) {
            $fail('Gagal posting ' . $label . ': ' . $result['message']);
        }

        $this->audit('fee_posting', 'create', (int) $result['posting_id'], [], [
            'quotation_insurer_id' => $qiId,
            'fee_type'             => $feeType,
            'amount'               => $amount,
            'amount_idr'           => $amountIdr,
            'coa_debit'            => $debit['no_sbb'],
            'coa_kredit'           => $bank['no_coa'],
        ], 'Posting ' . $label . ' ' . $result['posting_no'] . ' untuk ' . $src['quotation_no'] . ' / ' . $src['insurer_name']);

        $this->session->set_flashdata('success', 'Posting <strong>' . $result['posting_no'] . '</strong> berhasil: ' . $label . ' '
            . htmlspecialchars($src['insurer_name']) . ' sebesar IDR ' . number_format($amountIdr, 2, ',', '.')
            . ' (D ' . htmlspecialchars($debit['no_sbb']) . ' / K ' . htmlspecialchars($bank['no_coa']) . ').');
        redirect($back);
    }

    /** Kembali ke halaman monitoring (dengan filter yang sama); tolak URL di luar modul ini */
    private function safeReturnUrl($url): string
    {
        $url  = (string) $url;
        $base = site_url('asuransi/fee_monitoring');
        return (strpos($url, $base) === 0) ? $url : $base;
    }

    /** Pagination berbasis query string agar filter ikut terbawa saat pindah halaman */
    private function paginationLinks(array $filters, int $totalRows, int $perPage): string
    {
        $this->load->library('pagination');

        $query = http_build_query([
            'from_date' => $filters['from_date'],
            'to_date'   => $filters['to_date'],
            'fee_type'  => $filters['fee_type'],
            'search'    => $filters['search'],
            'posting_status' => $filters['posting_status'],
        ]);

        $config = [
            'base_url'             => site_url('asuransi/fee_monitoring') . '?' . $query,
            'total_rows'           => $totalRows,
            'per_page'             => $perPage,
            'page_query_string'    => true,
            'query_string_segment' => 'per_page',
            'full_tag_open'        => '<ul class="pagination pagination-sm m-0">',
            'full_tag_close'       => '</ul>',
            'num_tag_open'         => '<li class="page-item">',
            'num_tag_close'        => '</li>',
            'cur_tag_open'         => '<li class="page-item active"><a class="page-link" href="#">',
            'cur_tag_close'        => '</a></li>',
            'next_tag_open'        => '<li class="page-item">',
            'next_tag_close'       => '</li>',
            'prev_tag_open'        => '<li class="page-item">',
            'prev_tag_close'       => '</li>',
            'first_tag_open'       => '<li class="page-item">',
            'first_tag_close'      => '</li>',
            'last_tag_open'        => '<li class="page-item">',
            'last_tag_close'       => '</li>',
            'attributes'           => ['class' => 'page-link'],
        ];

        $this->pagination->initialize($config);
        return $this->pagination->create_links();
    }

    private function validDate($value): ?string
    {
        $value = trim((string) $value);
        $dt    = DateTime::createFromFormat('Y-m-d', $value);
        return ($dt && $dt->format('Y-m-d') === $value) ? $value : null;
    }
}
