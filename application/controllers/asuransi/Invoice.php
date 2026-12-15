<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Invoice extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		// Seluruh staf operasional berhak melihat list tagihan
		$this->requireRole(['superadmin', 'finance', 'marketing', 'underwriter']);

		$this->load->model('Invoice_model', 'invoice_m');
		$this->load->model('Quotation_model', 'quote_m');
		$this->load->model('Ojk_tariff_model', 'ojk_m');
		$this->load->model('M_coa');
		$this->load->library(['form_validation', 'pdfgenerator']);
		$this->load->helper('app_bds');

		$this->cb = $this->load->database('corebank', TRUE);
	}

	/**
	 * Menampilkan List Utama Daftar Tagihan (Invoice)
	 */
	public function index()
	{
		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(3)) ? (int) $this->uri->segment(3) : 0;
		$perPage = 10;

		// Ambil batasan kantor cabang user finance yang login (Branch Isolation Guard)
		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows       = $this->invoice_m->countData($search, $branchScope);
		$data['invoices'] = $this->invoice_m->getData($perPage, $offset, $search, $branchScope);
		$data['pagination'] = _pagination('invoice/index', $totalRows, $perPage, 3);

		$data['offset']    = $offset;
		$data['search']    = $search;
		$data['title'] = 'Daftar Tagihan (Invoice Klien)';

		$this->loadView('pages/asuransi/invoice/index', $data);
	}

	/**
	 * Menampilkan Form Pembuatan Invoice Berbasis Penarikan Data Quotation (GET)
	 */
	public function create()
	{
		$this->requireRole(['superadmin', 'finance']);
		$branchScope = $this->authUser['branch_id'] ?? null;

		// PANGGIL SAKTI: Ambil daftar cicilan antrean tagihan
		$data['pending_installments'] = $this->invoice_m->getPendingInstallments($branchScope);
		$data['title']            = 'Penerbitan Invoice Tagihan Baru';

		$this->loadView('pages/asuransi/invoice/create', $data);
	}

	public function get_installment_details(int $installmentId)
	{
		if (!$this->input->is_ajax_request()) {
			show_404();
			return;
		}

		// Tarik data spesifik termin cicilan beserta data induk quotation & client-nya
		$detail = $this->db->select('qi.id as installment_id, qi.term_number, qi.percentage, qi.amount as installment_amount, q.id as quotation_id, q.quotation_no, q.type_of_cover, q.insurer_name, q.total_premium_gross, q.discount_nominal, q.policy_cost, q.stamp_duty, c.name as client_name')
			->from('quotation_installments qi')
			->join('quotations q', 'q.id = qi.quotation_id')
			->join('clients c', 'c.id = q.client_id')
			->where('qi.id', $installmentId)
			->get()
			->row_array();

		if (!$detail) {
			return $this->output->set_content_type('application/json')->set_status_header(404)->json(['message' => 'Data tidak ditemukan']);
		}

		return $this->output->set_content_type('application/json')->set_status_header(200)->set_output(json_encode($detail));
	}

	public function store()
	{
		$this->requireRole(['superadmin', 'finance']);

		$this->form_validation->set_rules('installment_id', 'Referensi Termin Cicilan', 'required|numeric');
		$this->form_validation->set_rules('invoice_date', 'Tanggal Cetak Invoice', 'required');
		$this->form_validation->set_rules('due_date', 'Tanggal Jatuh Tempo Payment', 'required');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/invoice/create');
		}

		$installmentId = (int) $this->input->post('installment_id', true);

		// Tarik ulang data pembanding dari DB (Anti-Tampering guard)
		$instData = $this->db->select('qi.*, q.branch_id, q.client_id, q.total_premium_gross, q.discount_nominal, q.brokerage_fee_percentage, q.policy_cost, q.stamp_duty')
			->from('quotation_installments qi')
			->join('quotations q', 'q.id = qi.quotation_id')
			->where('qi.id', $installmentId)
			->where('qi.is_invoiced', 0)
			->get()
			->row_array();

		if (!$instData) {
			$this->session->set_flashdata('error', 'Gagal! Termin cicilan tidak valid atau sudah pernah diterbitkan invoice sebelumnya.');
			redirect('asuransi/invoice/create');
		}

		$invoiceDate = $this->input->post('invoice_date', true);
		$dueDate     = $this->input->post('due_date', true);
		if (strtotime($dueDate) < strtotime($invoiceDate)) {
			$this->session->set_flashdata('error', 'Gagal! Tanggal jatuh tempo tidak boleh mundur.');
			redirect('asuransi/invoice/create');
		}

		// Generator Nomor Urut Invoice
		$branchId = $this->authUser['branch_id'] ?? $instData['branch_id'];
		$this->load->model('User_model');
		$branches = $this->User_model->getBranches();
		$branchCode = 'HQ';
		foreach ($branches as $b) {
			if ($b['id'] == $branchId) {
				$branchCode = $b['code'];
				break;
			}
		}

		// Tambahkan suffix /T1, /T2, dst di ujung nomor invoice agar informatif
		$invoiceNo = $this->invoice_m->generateInvoiceNumber($branchCode) . '/T' . $instData['term_number'];

		// ================================================================
		// FINANCIAL SNAPSHOT PER TERMIN
		// Jangan gunakan invoice.total_amount sebagai Gross Premium.
		// qi.percentage adalah alokasi termin terhadap quotation.
		// ================================================================
		$termPct       = (float) $instData['percentage'];
		$quoteGross    = (float) $instData['total_premium_gross'];
		$quoteDiscount = (float) ($instData['discount_nominal'] ?? 0);
		$brokeragePct  = (float) ($instData['brokerage_fee_percentage'] ?? 0);

		$termGross     = round(($quoteGross * $termPct) / 100, 2);
		$termDiscount  = round(($quoteDiscount * $termPct) / 100, 2);
		$rowPolicy     = ($instData['term_number'] == 1) ? (float) $instData['policy_cost'] : 0.00;
		$rowStamp      = ($instData['term_number'] == 1) ? (float) $instData['stamp_duty'] : 0.00;
		$rowAmount     = (float) $instData['amount'];

		$brokerageGross = round(($termGross * $brokeragePct) / 100, 2);
		$pph23Amount    = round($brokerageGross * 0.02, 2);
		$brokerageNet   = round($brokerageGross - $pph23Amount, 2);

		// Mengikuti jurnal existing perusahaan:
		// 10301 = gross premium - brokerage + biaya polis + materai
		// 20101 = 10301 + PPh23
		$premiumReceivable   = round(($termGross - $brokerageGross) + $rowPolicy + $rowStamp, 2);
		$brokerageReceivable = $brokerageGross;
		$insurerPayable      = round($premiumReceivable + $pph23Amount, 2);

		// Total invoice harus konsisten dengan komponen financial termin.
		// qi.amount tetap menjadi nominal resmi termin; jika berbeda, jangan
		// diam-diam menghasilkan jurnal yang tidak balance.
		$calculatedTermBill = round($termGross - $termDiscount + $rowPolicy + $rowStamp, 2);
		if (abs($rowAmount - $calculatedTermBill) > 0.01) {
			$this->session->set_flashdata(
				'error',
				'Nominal termin tidak konsisten dengan financial breakdown. ' .
					'Termin ' . $instData['term_number'] . ' seharusnya Rp ' .
					number_format($calculatedTermBill, 2, ',', '.') .
					', tetapi data termin Rp ' . number_format($rowAmount, 2, ',', '.') . '.'
			);
			redirect('asuransi/invoice/create');
			exit;
		}

		$invoicePayload = [
			'branch_id'                 => $branchId,
			'client_id'                 => $instData['client_id'],
			'quotation_id'              => $instData['quotation_id'],
			'invoice_no'                => $invoiceNo,
			'invoice_date'              => $invoiceDate,
			'due_date'                  => $dueDate,
			'total_premium_gross'       => $termGross,
			'discount_nominal'          => $termDiscount,
			'policy_cost'               => $rowPolicy,
			'stamp_duty'                => $rowStamp,
			'total_amount'              => $rowAmount,
			'brokerage_gross_amount'    => $brokerageGross,
			'pph23_amount'              => $pph23Amount,
			'brokerage_net_amount'      => $brokerageNet,
			'premium_receivable_amount'  => $premiumReceivable,
			'brokerage_receivable_amount' => $brokerageReceivable,
			'insurer_payable_amount'     => $insurerPayable,
			'status'                    => 'unpaid',
			'created_by'                => $this->authUser['id']
		];

		if ($this->invoice_m->insertInstallmentTransaction($invoicePayload, $installmentId, $instData['quotation_id'])) {
			$this->audit('invoice', 'create', $this->db->insert_id(), [], $invoicePayload, 'Menerbitkan invoice cicilan nomor: ' . $invoiceNo);
			$this->session->set_flashdata('success', 'Invoice cicilan resmi <strong>' . $invoiceNo . '</strong> berhasil diterbitkan.');
			redirect('asuransi/invoice');
		} else {
			$this->session->set_flashdata('error', 'Terjadi kegagalan sistem saat memproses database keuangan.');
			redirect('asuransi/invoice/create');
		}
	}

	/**
	 * Endpoint API AJAX Internal untuk Menarik Data Rincian Quotation secara Real-time (JSON)
	 */
	public function get_quotation_details(int $id)
	{
		// Validasi perlindungan AJAX request
		if (!$this->input->is_ajax_request()) {
			show_404();
			return;
		}

		$quote = $this->quote_m->getById($id);
		if (!$quote || $quote['status'] !== 'confirmed') {
			return $this->output->set_content_type('application/json')
				->set_status_header(404)
				->set_output(json_encode(['message' => 'Data tidak ditemukan atau tidak valid.']));
		}

		// Output data bersih berformat JSON untuk dibaca oleh JQuery di layar form
		return $this->output->set_content_type('application/json')
			->set_status_header(200)
			->set_output(json_encode($quote));
	}

	/**
	 * Menampilkan Lembar Detail Informasi Invoice Piutang Klien (GET)
	 */
	public function view(int $id)
	{
		// =========================================================================
		// 1. LOAD INVOICE
		// =========================================================================
		$invoice = $this->invoice_m->getById($id);

		if (!$invoice) {

			$this->session->set_flashdata(
				'error',
				'Data Invoice tidak ditemukan.'
			);

			redirect('asuransi/invoice');

			return;
		}


		// =========================================================================
		// 2. BRANCH ACCESS
		// =========================================================================
		$userBranchId = $this->authUser['branch_id'] ?? null;

		if (
			$userBranchId !== null
			&&
			$userBranchId != $invoice['branch_id']
		) {

			$this->accessDenied();

			return;
		}


		// =========================================================================
		// 3. BASIC DATA
		// =========================================================================
		$data['invoice'] = $invoice;
		$data['flexas'] = $this->ojk_m->fireCoverLabelByQuotationId((int) $invoice['quotation_id']);

		$data['title'] =
			'Detail Invoice: '
			. $invoice['invoice_no'];

		$data['userRole'] =
			$this->authUser['role'] ?? '';


		// =========================================================================
		// 4. CURRENCY
		// =========================================================================
		$currency =
			!empty($invoice['currency'])
			? $invoice['currency']
			: 'IDR';


		// =========================================================================
		// 5. INSURER BANK
		// =========================================================================
		$data['insurer_banks'] = [];

		if (!empty($invoice['insurer_name'])) {

			$insurer = $this->db
				->select('id, name')
				->from('insurers')
				->where(
					'name',
					$invoice['insurer_name']
				)
				->get()
				->row_array();

			if ($insurer) {

				$data['insurer_banks'] =
					$this->db
					->select('*')
					->from('insurer_banks')
					->where(
						'insurer_id',
						$insurer['id']
					)
					->where(
						'is_active',
						1
					)
					->get()
					->result_array();
			}
		}


		// =========================================================================
		// 6. MASTER BANK
		// =========================================================================
		$data['master_banks'] =
			$this->invoice_m->getActiveBanks(
				$currency
			);


		// =========================================================================
		// 7. COA SUMBER DANA
		// =========================================================================
		/*
     * COA ini digunakan untuk:
     *
     * - Settlement / pembayaran premi ke perusahaan asuransi
     * - Menentukan akun kredit bank sumber dana
     *
     * getActiveBanks() diharapkan mengembalikan:
     *
     * [
     *     [
     *         'coa_code' => '10203',
     *         'coa_name' => 'Bank Premi BNI'
     *     ]
     * ]
     */

		$data['payment_bank_coas'] = [];

		if (!empty($data['master_banks'])) {

			foreach (
				$data['master_banks']
				as $bank
			) {

				$coaCode =
					$bank['coa_code']
					?? $bank['account_coa']
					?? '';

				$coaName =
					$bank['coa_name']
					?? $bank['name']
					?? $bank['bank_name']
					?? '';

				if (
					$coaCode === ''
					||
					$coaName === ''
				) {
					continue;
				}

				$data['payment_bank_coas'][] = [
					'coa_code' => $coaCode,
					'coa_name' => $coaName
				];
			}
		}


		// =========================================================================
		// 8. CO-INSURANCE
		// =========================================================================
		$data['co_insurers'] = [];

		if (!empty($invoice['quotation_id'])) {

			$data['co_insurers'] =
				$this->db
				->select('*')
				->from('quotation_insurers')
				->where(
					'quotation_id',
					$invoice['quotation_id']
				)
				->get()
				->result_array();
		}


		// =========================================================================
		// 9. INSTALLMENT / TERM
		// =========================================================================
		$totalTerms = 0;

		if (!empty($invoice['quotation_id'])) {

			$totalTerms =
				$this->db
				->where(
					'quotation_id',
					$invoice['quotation_id']
				)
				->count_all_results(
					'quotation_installments'
				);
		}

		$data['totalTerms'] =
			($totalTerms > 0)
			? $totalTerms
			: 1;


		$this->load->model(
			'Payment_model',
			'payment_m'
		);

		// $this->load->model('Quotation_model', 'quote_m');

		$data['outstanding'] =
			$this->payment_m->getInvoiceOutstanding(
				$invoice['id']
			);

		$data['payments'] =
			$this->payment_m->getPaymentsByInvoice(
				$invoice['id']
			);

		$data['disbursement'] =
			$this->payment_m->getInsurerDisbursementByInvoice(
				$invoice['id']
			);

		// =========================================================================
		// DERIVED VIEW DATA
		// =========================================================================

		$data['aoName'] =
			$invoice['ao_name']
			?? $invoice['account_officer_name']
			?? $invoice['ao']
			?? '-';

		$data['currTerm'] = 1;

		if (
			!empty($invoice['invoice_no'])
			&& preg_match(
				'/-T(\d+)$/i',
				$invoice['invoice_no'],
				$m
			)
		) {
			$data['currTerm'] = (int)$m[1];
		}

		$data['dueDate'] = !empty($invoice['due_date'])
			? strtotime($invoice['due_date'])
			: null;

		$data['daysLeft'] = null;

		if ($data['dueDate']) {
			$today = strtotime(date('Y-m-d'));

			$diff =
				$data['dueDate']
				- $today;

			$data['daysLeft'] =
				(int)round(
					$diff / 86400
				);
		}

		$data['isCoInsurance'] =
			!empty($data['co_insurers'])
			&& count($data['co_insurers']) > 1;

		// =========================================================================
		// CO-INSURANCE SETTLEMENT (estimasi per penanggung)
		// =========================================================================
		/*
		 * Rumus SAMA dengan pay_insurer() agar angka di layar = angka yang dicairkan:
		 *   gross      = gross premium x share%
		 *   brokerage  = brokerage gross x share%
		 *   policy & stamp hanya untuk LEADER
		 *   settlement = (gross - brokerage) + policy + stamp + (PPh23 x share%)
		 * Key = id baris quotation_insurers (sama dengan key input co_bank_info / co_source_bank_id).
		 */
		$data['co_settlements'] = [];

		if (!empty($data['co_insurers'])) {
			$fin            = $this->getInvoiceFinancialSnapshot($invoice);
			$grossPremium   = round((float) $fin['gross_premium'], 2);
			$brokerageGross = round((float) $fin['brokerage_gross'], 2);
			$pph23          = round((float) $fin['pph23'], 2);

			foreach ($data['co_insurers'] as $co) {
				$sharePct = (float) ($co['share_percentage'] ?? 0);
				$isLead   = (($co['type'] ?? '') === 'lead');

				$coGross     = round(($grossPremium * $sharePct) / 100, 2);
				$coBrokerage = round(($brokerageGross * $sharePct) / 100, 2);
				$coPolicy    = $isLead ? round((float) $fin['policy_cost'], 2) : 0.00;
				$coStamp     = $isLead ? round((float) $fin['stamp_duty'], 2) : 0.00;
				$coPph23     = round(($pph23 * $sharePct) / 100, 2);

				$data['co_settlements'][(int) $co['id']] = [
					'share_percentage' => $sharePct,
					'gross'            => $coGross,
					'brokerage'        => $coBrokerage,
					'policy_cost'      => $coPolicy,
					'stamp_duty'       => $coStamp,
					'pph23'            => $coPph23,
					'settlement'       => round(($coGross - $coBrokerage) + $coPolicy + $coStamp + $coPph23, 2),
				];
			}
		}

		// =========================================================================
		// CO-INSURANCE BANK DATA
		// =========================================================================

		$data['co_insurer_banks'] = [];

		foreach ($data['co_insurers'] as $co) {

			$insurerId =
				(int)($co['insurer_id'] ?? 0);

			if ($insurerId <= 0) {
				continue;
			}

			$data['co_insurer_banks'][$insurerId] =
				$this->db
				->get_where(
					'insurer_banks',
					[
						'insurer_id' => $insurerId,
						'is_active'  => 1
					]
				)
				->result_array();
		}

		// =========================================================================
		// CSRF
		// =========================================================================
		$data['csrf_name'] = $this->security->get_csrf_token_name();
		$data['csrf_hash'] = $this->security->get_csrf_hash();

		// =========================================================================
		// FLASH MESSAGE
		// =========================================================================
		$data['flash_error'] = $this->session->flashdata('error');
		$data['flash_success'] = $this->session->flashdata('success');

		// =========================================================================
		// 10. LOAD VIEW
		// =========================================================================
		$this->loadView('pages/asuransi/invoice/view', $data);
	}

	/**
	 * SKENARIO SPLIT: Mengesahkan satu termin invoice ini saja
	 */
	public function approve_single(int $id)
	{
		$this->requireRole(['superadmin', 'finance']);

		/*
    |--------------------------------------------------------------------------
    | 1. LOAD INVOICE
    |--------------------------------------------------------------------------
    */

		$invoice = $this->invoice_m->getById($id);

		if (!$invoice || ($invoice['status'] !== 'draft' and $invoice['status'] !== 'cancelled')) {

			$this->session->set_flashdata(
				'error',
				'Invoice tidak valid atau sudah diproses.'
			);

			redirect('asuransi/invoice');
			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 2. LOAD QUOTATION
    |--------------------------------------------------------------------------
    */

		$quote = $this->quote_m->getById(
			$invoice['quotation_id']
		);

		if (!$quote) {

			$this->session->set_flashdata(
				'error',
				'Quotation sumber invoice tidak ditemukan.'
			);

			redirect(
				'asuransi/invoice/view/' . $id
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 3. READ FINANCIAL SNAPSHOT
    |--------------------------------------------------------------------------
    |
    | Snapshot sudah dibuat saat confirm().
    |
    | approve_single() TIDAK menghitung ulang dari quotation.
    |
    */

		$financial =
			$this->getInvoiceFinancialSnapshot(
				$invoice
			);

		/*
    |--------------------------------------------------------------------------
    | 4. NOMINAL JURNAL
    |--------------------------------------------------------------------------
    |
    | 10301 = Premium Receivable
    | 10402 = Gross Brokerage Receivable
    | 20101 = Insurer Payable
    | 40101 = Net Brokerage Revenue
    |
    */

		$nominalJurnal1 =
			round(
				(float) $financial['premium_receivable'],
				2
			);

		$nominalJurnal2 =
			round(
				(float) $financial['brokerage_receivable'],
				2
			);

		$nominalJurnal3 =
			round(
				(float) $financial['insurer_payable'],
				2
			);

		$nominalJurnal4 =
			round(
				(float) $financial['brokerage_net'],
				2
			);

		/*
    |--------------------------------------------------------------------------
    | 5. BALANCE CHECK
    |--------------------------------------------------------------------------
    */

		$totalDebit = round(
			$nominalJurnal1
				+ $nominalJurnal2,
			2
		);

		$totalCredit = round(
			$nominalJurnal3
				+ $nominalJurnal4,
			2
		);

		$difference = round(
			$totalDebit
				- $totalCredit,
			2
		);

		$isBalanced =
			abs($difference) < 0.01;

		/*
    |--------------------------------------------------------------------------
    | 6. GET = PREVIEW ONLY
    |--------------------------------------------------------------------------
    */

		if (
			$this->input->method() !== 'post'
		) {

			$data = [

				'invoice' =>
				$invoice,

				'quote' =>
				$quote,

				'financial' =>
				$financial,

				'nominalJurnal1' =>
				$nominalJurnal1,

				'nominalJurnal2' =>
				$nominalJurnal2,

				'nominalJurnal3' =>
				$nominalJurnal3,

				'nominalJurnal4' =>
				$nominalJurnal4,

				'totalDebit' =>
				$totalDebit,

				'totalCredit' =>
				$totalCredit,

				'difference' =>
				$difference,

				'isBalanced' =>
				$isBalanced,
			];

			$this->loadView(
				'pages/asuransi/invoice/approve_preview',
				$data
			);

			return;
		}

		/*
    |--------------------------------------------------------------------------
    | 7. POST = APPROVE + POST JOURNAL
    |--------------------------------------------------------------------------
    */

		if (!$isBalanced) {

			$this->session->set_flashdata(
				'error',
				'Invoice tidak dapat diterbitkan karena jurnal tidak balance. '
					. 'Selisih: '
					. number_format(
						abs($difference),
						2,
						',',
						'.'
					)
			);

			redirect(
				'asuransi/invoice/view/' . $id
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 8. GENERATE FINAL INVOICE NUMBER
    |--------------------------------------------------------------------------
    */

		$branch = $this->db
			->get_where(
				'branches',
				[
					'id' => $invoice['branch_id']
				]
			)
			->row_array();

		$branchCode =
			$branch
			? $branch['code']
			: 'HQ';

		/*
    |--------------------------------------------------------------------------
    | DETECT TERM
    |--------------------------------------------------------------------------
    */

		$termNumber = 1;

		if (
			preg_match(
				'/-T(\d+)$/',
				$invoice['invoice_no'],
				$matches
			)
		) {

			$termNumber =
				(int) $matches[1];
		}

		/*
    |--------------------------------------------------------------------------
    | FINAL INVOICE NUMBER
    |--------------------------------------------------------------------------
    */

		$finalInvoiceNo =
			$this->invoice_m->generateInvoiceNumber(
				$branchCode
			)
			. '/T'
			. $termNumber;

		$invoiceDate =
			date('Y-m-d');

		/*
    |--------------------------------------------------------------------------
    | 9. TRANSACTION
    |--------------------------------------------------------------------------
    */

		$this->db->trans_start();

		/*
    |--------------------------------------------------------------------------
    | 9.1 UPDATE INVOICE
    |--------------------------------------------------------------------------
    */

		$this->db
			->where(
				'id',
				$id
			)
			->update(
				'invoices',
				[
					'invoice_no' =>
					$finalInvoiceNo,

					'invoice_date' =>
					$invoiceDate,

					'status' =>
					'unpaid',

					'updated_at' =>
					date('Y-m-d H:i:s'),
				]
			);

		/*
    |--------------------------------------------------------------------------
    | 9.2 POST JURNAL 10301
    |--------------------------------------------------------------------------
    */

		$ket1 =
			"Pengakuan Tagihan Premi "
			. "(Term {$termNumber}) "
			. "- Inv: {$finalInvoiceNo}";

		$this->posting(
			'10301',
			'',
			$ket1,
			$nominalJurnal1,
			$invoiceDate,
			$id
		);

		/*
    |--------------------------------------------------------------------------
    | 9.3 POST JURNAL 10402
    |--------------------------------------------------------------------------
    */

		$ket2 =
			"Pengakuan Tagihan Jasa Keperantaraan "
			. "(Term {$termNumber}) "
			. "- Inv: {$finalInvoiceNo}";

		$this->posting(
			'10402',
			'',
			$ket2,
			$nominalJurnal2,
			$invoiceDate,
			$id
		);

		/*
    |--------------------------------------------------------------------------
    | 9.4 POST JURNAL 20101
    |--------------------------------------------------------------------------
    */

		$ket3 =
			"Pengakuan Utang Premi "
			. "(Term {$termNumber}) "
			. "- Inv: {$finalInvoiceNo}";

		$this->posting(
			'',
			'20101',
			$ket3,
			$nominalJurnal3,
			$invoiceDate,
			$id
		);

		/*
    |--------------------------------------------------------------------------
    | 9.5 POST JURNAL 40101
    |--------------------------------------------------------------------------
    */

		$ket4 =
			"Pengakuan Pendapatan Jasa Keperantaraan "
			. "(Term {$termNumber}) "
			. "- Inv: {$finalInvoiceNo}";

		$this->posting(
			'',
			'40101',
			$ket4,
			$nominalJurnal4,
			$invoiceDate,
			$id
		);

		/*
    |--------------------------------------------------------------------------
    | 10. COMPLETE TRANSACTION
    |--------------------------------------------------------------------------
    */

		$this->db->trans_complete();

		/*
    |--------------------------------------------------------------------------
    | 11. CHECK TRANSACTION RESULT
    |--------------------------------------------------------------------------
    */

		if (
			$this->db->trans_status() === FALSE
		) {

			$this->session->set_flashdata(
				'error',
				'Gagal menerbitkan invoice dan melakukan posting jurnal.'
			);

			redirect(
				'asuransi/invoice/view/' . $id
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 12. AUDIT
    |--------------------------------------------------------------------------
    */

		$this->audit(
			'invoice',
			'update',
			$id,
			$invoice,
			[
				'invoice_no' =>
				$finalInvoiceNo,

				'status' =>
				'unpaid',
			],
			'Mengesahkan & Menjurnal invoice nomor: '
				. $finalInvoiceNo
		);

		/*
    |--------------------------------------------------------------------------
    | 13. SUCCESS
    |--------------------------------------------------------------------------
    */

		$this->session->set_flashdata(
			'success',
			"Invoice resmi <strong>"
				. $finalInvoiceNo
				. "</strong> berhasil diterbitkan dan jurnal termin tercatat!"
		);

		redirect(
			'asuransi/invoice/view/' . $id
		);

		exit;
	}

	/**
	 * Mengunduh / Mencetak Dokumen Resmi Invoice Tagihan Single ke Format PDF
	 */
	public function print_pdf(int $id)
	{
		$invoice = $this->invoice_m->getById($id);
		if (!$invoice) {
			$this->session->set_flashdata('error', 'Data Invoice tidak ditemukan.');
			redirect('asuransi/invoice');
		}

		$data['invoice'] = $invoice;
		$data['flexas'] = $this->ojk_m->fireCoverLabelByQuotationId((int) $invoice['quotation_id']);

		// 📌 DINAMIS: Tarik Master Bank Aktif dari Database
		$data['active_banks'] = $this->invoice_m->getActiveBanks($invoice['currency'] ?? 'IDR');

		// Tangkap query param apakah user ingin menampilkan rincian installment
		$data['show_installments'] = $this->input->get('show_installments', true);

		if ($data['show_installments']) {
			$data['all_installments'] = $this->db->get_where('quotation_installments', [
				'quotation_id' => $invoice['quotation_id']
			])->result_array();
		}

		// Ambil daftar asuransi penanggung (Leader & Member) dari quotation_insurers
		$data['insurers'] = $this->db->where('quotation_id', $invoice['quotation_id'])
			->order_by('type', 'ASC') // 'lead' lebih dulu, lalu 'member'
			->get('quotation_insurers')
			->result_array();


		$data['items'] = $this->db->get_where('quotation_items', ['quotation_id' => $invoice['quotation_id']])->result_array();

		// echo '<pre>';
		// print_r($data);
		// echo '</pre>';
		// exit;
		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$html = $this->load->view('pages/asuransi/invoice/print_pdf', $data, true);
		$filename = 'Invoice-' . str_replace('/', '-', $invoice['invoice_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
		// $this->load->view('pages/asuransi/invoice/print_pdf', $data);

	}

	/**
	 * 📌 [STEP 3 - CASE TIPTOP] Mencetak PDF Invoice Gabungan (Combined 100% All Terms)
	 * Tanpa mengubah data piutang split per termin di database
	 */
	public function print_combined_pdf(int $quotationId)
	{
		$allInvoices = $this->invoice_m->getAllInvoicesByQuotation($quotationId);
		if (empty($allInvoices)) {
			$this->session->set_flashdata('error', 'Data tagihan untuk dokumen penawaran ini tidak ditemukan.');
			redirect('asuransi/invoice');
		}

		// Ambil invoice pertama sebagai acuan header data klien & quotation
		$primaryInvoice = $allInvoices[0];

		// Tarik master bank aktif
		$data['active_banks'] = $this->invoice_m->getActiveBanks($primaryInvoice['currency'] ?? 'IDR');
		$data['primary_invoice'] = $primaryInvoice;
		$data['flexas'] = $this->ojk_m->fireCoverLabelByQuotationId((int) $primaryInvoice['quotation_id']);
		$data['all_invoices']    = $allInvoices;

		// Tarik rincian installment dari quotation
		$data['all_installments'] = $this->db->get_where('quotation_installments', [
			'quotation_id' => $quotationId
		])->result_array();

		$data['items'] = $this->db->get_where('quotation_items', ['quotation_id' => $quotationId])->result_array();

		// Ambil daftar asuransi penanggung (Leader & Member) dari quotation_insurers
		$data['insurers'] = $this->db->where('quotation_id', $quotationId)
			->order_by('type', 'ASC') // 'lead' lebih dulu, lalu 'member'
			->get('quotation_insurers')
			->result_array();
		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$html = $this->load->view('pages/asuransi/invoice/print_combined_pdf', $data, true);
		$filename = 'Invoice-Combined-' . str_replace('/', '-', $primaryInvoice['quotation_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	/**
	 * Memproses Pengisian Kuitansi Pembayaran Kas Masuk (POST)
	 */
	public function pay()
	{
		$this->requireRole(['superadmin', 'finance']);

		/*
    |--------------------------------------------------------------------------
    | 1. VALIDATION
    |--------------------------------------------------------------------------
    */

		$this->form_validation->set_rules(
			'invoice_id',
			'ID Invoice Tagihan',
			'required|numeric'
		);

		$this->form_validation->set_rules(
			'payment_date',
			'Tanggal Setor Transfer',
			'required'
		);

		$this->form_validation->set_rules(
			'amount_paid',
			'Nominal Uang Masuk',
			'required'
		);

		$this->form_validation->set_rules(
			'master_bank_id',
			'Rekening Bank Penerima',
			'required|numeric'
		);

		$this->form_validation->set_rules(
			'bank_reference',
			'Nomor Referensi Bank',
			'required|max_length[255]'
		);

		$invoiceId = (int) $this->input->post(
			'invoice_id',
			true
		);

		if ($this->form_validation->run() === FALSE) {

			$this->session->set_flashdata(
				'error',
				validation_errors()
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 2. LOAD INVOICE
    |--------------------------------------------------------------------------
    */

		$invoice = $this->invoice_m->getById($invoiceId);

		if (!$invoice) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Invoice tidak ditemukan.'
			);

			redirect('asuransi/invoice');
			exit;
		}

		if ($invoice['status'] === 'draft') {

			$this->session->set_flashdata(
				'error',
				'Invoice masih berstatus DRAFT dan belum dapat menerima pembayaran.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		if ($invoice['status'] === 'paid') {

			$this->session->set_flashdata(
				'error',
				'Gagal! Invoice sudah berstatus LUNAS.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		if ($invoice['status'] === 'cancelled') {

			$this->session->set_flashdata(
				'error',
				'Invoice yang sudah dibatalkan tidak dapat menerima pembayaran.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 3. BRANCH ACCESS
    |--------------------------------------------------------------------------
    */

		$userBranchId =
			$this->authUser['branch_id'] ?? null;

		if (
			$userBranchId !== null
			&&
			$userBranchId != $invoice['branch_id']
		) {

			$this->accessDenied();
			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 4. LOAD PAYMENT MODEL
    |--------------------------------------------------------------------------
    */

		$this->load->model(
			'Payment_model',
			'payment_m'
		);

		/*
    |--------------------------------------------------------------------------
    | 5. CURRENT OUTSTANDING
    |--------------------------------------------------------------------------
    */

		$outstandingBefore = round(
			(float) $this->payment_m
				->getInvoiceOutstanding($invoiceId),
			2
		);

		if ($outstandingBefore <= 0) {

			$this->session->set_flashdata(
				'error',
				'Tidak ada saldo piutang yang dapat dibayar pada invoice ini.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 6. PARSE PAYMENT
    |--------------------------------------------------------------------------
    */

		$amountPaidRaw =
			$this->input->post(
				'amount_paid',
				true
			);

		$amountPaid = round(parse_money($amountPaidRaw), 2);

		if ($amountPaid <= 0) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Nominal uang masuk wajib di atas IDR 0,00.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 7. COA KURANG BAYAR
    |--------------------------------------------------------------------------
    |
    | 10301 = masih menjadi piutang
    | 50901 = selisih final dianggap biaya
    |
    */

		$coaKurangSelected =
			$this->input->post(
				'coa_kurang_bayar',
				true
			) ?: '10301';

		$allowedKurangCoa = [
			'10301',
			'50901'
		];

		if (
			!in_array(
				$coaKurangSelected,
				$allowedKurangCoa,
				true
			)
		) {

			$this->session->set_flashdata(
				'error',
				'COA kurang bayar tidak valid.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 8. COA LEBIH BAYAR
    |--------------------------------------------------------------------------
    */

		$coaLebihSelected =
			$this->input->post(
				'coa_lebih_bayar',
				true
			) ?: '40901';

		/*
    |--------------------------------------------------------------------------
    | 9. FINANCIAL SNAPSHOT
    |--------------------------------------------------------------------------
    */

		$financial =
			$this->getInvoiceFinancialSnapshot(
				$invoice
			);

		$totalBill = round(
			(float) $financial['total_bill'],
			2
		);

		$premiumReceivableInitial =
			round(
				(float) $financial['premium_receivable'],
				2
			);

		$brokerageReceivableInitial =
			round(
				(float) $financial['brokerage_receivable'],
				2
			);

		$discountNominal =
			round(
				(float) $financial['client_discount'],
				2
			);

		$pph23Amount =
			round(
				(float) $financial['pph23'],
				2
			);

		/*
    |--------------------------------------------------------------------------
    | 10. PAYMENT HISTORY
    |--------------------------------------------------------------------------
    */

		$paymentCountBefore =
			(int) $this->payment_m
				->countPaymentsByInvoice(
					$invoiceId
				);

		$isFirstPayment =
			($paymentCountBefore === 0);

		/*
    |--------------------------------------------------------------------------
    | 11. PAYMENT CLASSIFICATION
    |--------------------------------------------------------------------------
    */

		$isExactPayment =
			abs(
				$amountPaid - $outstandingBefore
			) < 0.01;

		$isPartialPayment =
			$amountPaid < $outstandingBefore - 0.01;

		$isOverpayment =
			$amountPaid > $outstandingBefore + 0.01;

		/*
    |--------------------------------------------------------------------------
    | 12. CALCULATE SHORTFALL / OVERPAYMENT
    |--------------------------------------------------------------------------
    */

		$shortfallAmount = 0.00;
		$overpaymentAmount = 0.00;

		if ($isPartialPayment) {

			$shortfallAmount = round(
				$outstandingBefore
					- $amountPaid,
				2
			);
		}

		if ($isOverpayment) {

			$overpaymentAmount = round(
				$amountPaid
					- $outstandingBefore,
				2
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 13. FINAL SETTLEMENT DECISION
    |--------------------------------------------------------------------------
    |
    | 50901 berarti Finance menyatakan selisih kurang tersebut
    | sebagai SELISIH FINAL / BEBAN.
    |
    | Maka invoice dianggap selesai walaupun:
    |
    | amount_paid < outstanding
    |
    */

		$isFinalShortfall =
			(
				$isPartialPayment
				&&
				$coaKurangSelected === '50901'
			);

		/*
    |--------------------------------------------------------------------------
    | 14. JOURNAL VALUES
    |--------------------------------------------------------------------------
    */

		$journalDiscount = 0.00;

		$journalShortfallExpense = 0.00;

		$journalShortfallReceivable = 0.00;

		$journalPremiumCredit = 0.00;

		$journalBrokerageCredit = 0.00;

		$journalOverpaymentCredit = 0.00;

		/*
    |--------------------------------------------------------------------------
    | 15. FIRST PAYMENT
    |--------------------------------------------------------------------------
    */

		if ($isFirstPayment) {

			/*
        |--------------------------------------------------------------------------
        | DISCOUNT
        |--------------------------------------------------------------------------
        |
        | Hanya payment pertama.
        |
        */

			$journalDiscount =
				$discountNominal;

			/*
        |--------------------------------------------------------------------------
        | CLEAR INITIAL ACCOUNTING RECEIVABLE
        |--------------------------------------------------------------------------
        */

			$journalPremiumCredit =
				$premiumReceivableInitial;

			$journalBrokerageCredit =
				$brokerageReceivableInitial;

			/*
        |--------------------------------------------------------------------------
        | PARTIAL PAYMENT
        |--------------------------------------------------------------------------
        */

			if ($isPartialPayment) {

				if ($isFinalShortfall) {

					/*
                 * Selisih dianggap biaya.
                 */
					$journalShortfallExpense =
						$shortfallAmount;
				} else {

					/*
                 * Selisih tetap menjadi piutang.
                 */
					$journalShortfallReceivable =
						$shortfallAmount;
				}
			}

			/*
        |--------------------------------------------------------------------------
        | OVERPAYMENT
        |--------------------------------------------------------------------------
        */

			if ($isOverpayment) {

				$journalOverpaymentCredit =
					$overpaymentAmount;
			}
		} else {

			/*
        |--------------------------------------------------------------------------
        | SUBSEQUENT PAYMENT
        |--------------------------------------------------------------------------
        |
        | Sisa hanya berada di 10301.
        |
        */

			$settlementAmount =
				min(
					$amountPaid,
					$outstandingBefore
				);

			$journalPremiumCredit =
				round(
					$settlementAmount,
					2
				);

			/*
        |--------------------------------------------------------------------------
        | OVERPAYMENT PAYMENT LANJUTAN
        |--------------------------------------------------------------------------
        */

			if ($isOverpayment) {

				$journalOverpaymentCredit =
					round(
						$amountPaid
							- $outstandingBefore,
						2
					);
			}
		}

		/*
    |--------------------------------------------------------------------------
    | 16. TOTAL DEBIT
    |--------------------------------------------------------------------------
    */

		$totalDebitPreview = round(
			$amountPaid
				+ $journalDiscount
				+ $journalShortfallReceivable
				+ $journalShortfallExpense,
			2
		);

		/*
    |--------------------------------------------------------------------------
    | 17. TOTAL CREDIT
    |--------------------------------------------------------------------------
    */

		$totalCreditPreview = round(
			$journalPremiumCredit
				+ $journalBrokerageCredit
				+ $journalOverpaymentCredit,
			2
		);

		/*
    |--------------------------------------------------------------------------
    | 18. BALANCE CHECK
    |--------------------------------------------------------------------------
    */

		$journalDifference = round(
			$totalDebitPreview
				- $totalCreditPreview,
			2
		);

		$isJournalBalanced =
			abs($journalDifference) < 0.01;

		/*
    |--------------------------------------------------------------------------
    | 19. SAFETY CHECK
    |--------------------------------------------------------------------------
    */

		if (!$isJournalBalanced) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Jurnal pembayaran tidak balance. '
					. 'Selisih: '
					. number_format(
						abs($journalDifference),
						2,
						',',
						'.'
					)
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 20. PAYMENT STATUS
    |--------------------------------------------------------------------------
    */

		if ($isOverpayment) {

			$newInvoiceStatus = 'paid';
		} elseif ($isFinalShortfall) {

			/*
         * Kurang bayar dianggap biaya final.
         */
			$newInvoiceStatus = 'paid';
		} elseif ($isExactPayment) {

			$newInvoiceStatus = 'paid';
		} else {

			$newInvoiceStatus = 'partially_paid';
		}

		/*
    |--------------------------------------------------------------------------
    | 21. PAYMENT NUMBER
    |--------------------------------------------------------------------------
    */

		$this->load->model(
			'User_model'
		);

		$branches =
			$this->User_model->getBranches();

		$branchCode = 'HQ';

		foreach ($branches as $b) {

			if (
				$b['id']
				== $invoice['branch_id']
			) {

				$branchCode =
					$b['code'];

				break;
			}
		}

		$paymentNo =
			$this->payment_m
			->generatePaymentNumber(
				$branchCode
			);

		$paymentDate =
			$this->input->post(
				'payment_date',
				true
			);

		/*
    |--------------------------------------------------------------------------
    | 22. PAYMENT PAYLOAD
    |--------------------------------------------------------------------------
    */

		$paymentPayload = [

			'invoice_id' =>
			$invoiceId,

			'payment_no' =>
			$paymentNo,

			'payment_date' =>
			$paymentDate,

			'amount_paid' =>
			$amountPaid,

			'master_bank_id' =>
			$this->input->post(
				'master_bank_id',
				true
			),

			'bank_reference' =>
			$this->input->post(
				'bank_reference',
				true
			),

			'bank_account_info' =>
			$this->input->post(
				'bank_account_info',
				true
			) ?: null,

			'created_by' =>
			$this->authUser['id'],
		];

		/*
    |--------------------------------------------------------------------------
    | 23. DATABASE TRANSACTION
    |--------------------------------------------------------------------------
    */

		$this->db->trans_start();

		/*
    |--------------------------------------------------------------------------
    | 23.1 INSERT PAYMENT
    |--------------------------------------------------------------------------
    */

		$paymentProcessed =
			$this->payment_m
			->processPaymentTransaction(
				$paymentPayload,
				$newInvoiceStatus
			);

		if (!$paymentProcessed) {

			$this->db->trans_complete();

			$this->session->set_flashdata(
				'error',
				'Gagal menyimpan transaksi pembayaran invoice.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 24. DR BANK 10203
    |--------------------------------------------------------------------------
    */

		$ketBank =
			"Penerimaan Transfer Uang Kas Masuk Klien No: "
			. $paymentNo
			. " - Inv: "
			. $invoice['invoice_no'];

		$this->posting(
			'10203',
			'',
			$ketBank,
			$amountPaid,
			$paymentDate,
			$invoiceId
		);

		/*
    |--------------------------------------------------------------------------
    | 25. FIRST PAYMENT - CLEAR 10301
    |--------------------------------------------------------------------------
    */

		if (
			$isFirstPayment
			&&
			$journalPremiumCredit > 0
		) {

			$ketPremi =
				"Pelunasan Tagihan Premi "
				. "(Payment Pertama) No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'',
				'10301',
				$ketPremi,
				$journalPremiumCredit,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 26. FIRST PAYMENT - CLEAR 10402
    |--------------------------------------------------------------------------
    */

		if (
			$isFirstPayment
			&&
			$journalBrokerageCredit > 0
		) {

			$ketJasa =
				"Pelunasan Tagihan Jasa Keperantaraan "
				. "(Payment Pertama) No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'',
				'10402',
				$ketJasa,
				$journalBrokerageCredit,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 27. FIRST PAYMENT - DISCOUNT 50302
    |--------------------------------------------------------------------------
    */

		if (
			$isFirstPayment
			&&
			$journalDiscount > 0
		) {

			$ketDiscount =
				"Biaya Pemasaran / Discount Hak Klien "
				. "No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'50302',
				'',
				$ketDiscount,
				$journalDiscount,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 28. SHORTFALL -> 10301
    |--------------------------------------------------------------------------
    |
    | Masih menjadi piutang.
    |
    */

		if (
			$isFirstPayment
			&&
			$journalShortfallReceivable > 0
		) {

			$ketShortfall =
				"Kurang Bayar / Saldo Piutang "
				. "No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'10301',
				'',
				$ketShortfall,
				$journalShortfallReceivable,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 29. SHORTFALL -> 50901
    |--------------------------------------------------------------------------
    |
    | Selisih final dianggap biaya.
    |
    */

		if (
			$isFirstPayment
			&&
			$journalShortfallExpense > 0
		) {

			$ketShortfallExpense =
				"Biaya / Selisih Kurang Bayar Final "
				. "No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'50901',
				'',
				$ketShortfallExpense,
				$journalShortfallExpense,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 30. SUBSEQUENT PAYMENT - SETTLE 10301
    |--------------------------------------------------------------------------
    */

		if (
			!$isFirstPayment
			&&
			$journalPremiumCredit > 0
		) {

			$ketSettlement =
				"Pelunasan Sisa Tagihan Premi "
				. "(Payment Lanjutan) No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'',
				'10301',
				$ketSettlement,
				$journalPremiumCredit,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 31. OVERPAYMENT -> 40901
    |--------------------------------------------------------------------------
    */

		if (
			$journalOverpaymentCredit > 0
		) {

			$ketLebih =
				"Kelebihan Pembayaran Klien "
				. "(COA {$coaLebihSelected}) No: "
				. $paymentNo
				. " - Inv: "
				. $invoice['invoice_no'];

			$this->posting(
				'',
				$coaLebihSelected,
				$ketLebih,
				$journalOverpaymentCredit,
				$paymentDate,
				$invoiceId
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 32. COMPLETE TRANSACTION
    |--------------------------------------------------------------------------
    */

		$this->db->trans_complete();

		/*
    |--------------------------------------------------------------------------
    | 33. RESULT
    |--------------------------------------------------------------------------
    */

		if (
			$this->db->trans_status() === FALSE
		) {

			$this->session->set_flashdata(
				'error',
				'Terjadi kesalahan internal pada proses pembayaran dan jurnal accounting.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 34. AUDIT
    |--------------------------------------------------------------------------
    */

		$paymentDbId =
			$this->db->insert_id();

		$this->audit(
			'payment',
			'create',
			$paymentDbId,
			[],
			$paymentPayload,
			'Mencatat kuitansi kas masuk nomor resmi: '
				. $paymentNo
		);

		/*
    |--------------------------------------------------------------------------
    | 35. SUCCESS MESSAGE
    |--------------------------------------------------------------------------
    */

		if ($isOverpayment) {

			$message =
				'Kuitansi pembayaran resmi nomor '
				. '<strong>'
				. $paymentNo
				. '</strong>'
				. ' sukses dicatat. '
				. 'Invoice telah lunas dan kelebihan pembayaran sebesar '
				. '<strong>'
				. $invoice['currency']
				. ' '
				. number_format(
					$journalOverpaymentCredit,
					2,
					',',
					'.'
				)
				. '</strong>'
				. ' dicatat ke COA '
				. '<strong>'
				. $coaLebihSelected
				. '</strong>.';
		} elseif ($isFinalShortfall) {

			$message =
				'Kuitansi pembayaran resmi nomor '
				. '<strong>'
				. $paymentNo
				. '</strong>'
				. ' sukses dicatat. '
				. 'Selisih kurang bayar sebesar '
				. '<strong>'
				. $invoice['currency']
				. ' '
				. number_format(
					$journalShortfallExpense,
					2,
					',',
					'.'
				)
				. '</strong>'
				. ' dicatat sebagai biaya ke COA '
				. '<strong>'
				. $coaKurangSelected
				. '</strong>. '
				. 'Invoice telah ditutup sebagai lunas.';
		} elseif ($isPartialPayment) {

			$remainingOutstanding =
				round(
					$outstandingBefore
						- $amountPaid,
					2
				);

			$message =
				'Kuitansi pembayaran resmi nomor '
				. '<strong>'
				. $paymentNo
				. '</strong>'
				. ' sukses dicatat sebagai pembayaran sebagian. '
				. 'Sisa piutang: '
				. '<strong>'
				. $invoice['currency']
				. ' '
				. number_format(
					$remainingOutstanding,
					2,
					',',
					'.'
				)
				. '</strong>.';
		} else {

			$message =
				'Kuitansi pembayaran resmi nomor '
				. '<strong>'
				. $paymentNo
				. '</strong>'
				. ' sukses dicatat dan invoice telah lunas.';
		}

		$this->session->set_flashdata(
			'success',
			$message
		);

		redirect(
			'asuransi/invoice/view/' . $invoiceId
		);

		exit;
	}
	/**
	 * Mengambil financial snapshot invoice.
	 * Invoice baru menyimpan semua angka final; fallback hanya untuk invoice lama
	 * yang belum memiliki kolom snapshot.
	 */
	private function getInvoiceFinancialSnapshot(array $invoice, ?array $quote = null): array
	{
		$brokerageGross = (float) ($invoice['brokerage_gross_amount'] ?? 0);
		$pph23          = (float) ($invoice['pph23_amount'] ?? 0);
		$clientDiscount = (float) ($invoice['discount_nominal'] ?? 0);

		return [
			'gross_premium'        => (float) ($invoice['total_premium_gross'] ?? 0),
			'client_discount'      => $clientDiscount,

			'policy_cost'          => (float) ($invoice['policy_cost'] ?? 0),
			'stamp_duty'           => (float) ($invoice['stamp_duty'] ?? 0),

			'brokerage_gross'      => $brokerageGross,
			'brokerage_discount'   => $clientDiscount,

			'pph23'                => $pph23,

			/*
         * Accounting revenue:
         * Gross Brokerage - PPh23
         */
			'brokerage_revenue'    => round(
				$brokerageGross - $pph23,
				2
			),

			/*
         * Backward compatibility dengan code lama.
         */
			'brokerage_net'        => round(
				$brokerageGross - $pph23,
				2
			),

			'premium_receivable'   =>
			(float) ($invoice['premium_receivable_amount'] ?? 0),

			'brokerage_receivable' =>
			(float) ($invoice['brokerage_receivable_amount'] ?? 0),

			'insurer_payable'      =>
			(float) ($invoice['insurer_payable_amount'] ?? 0),

			'total_bill'           =>
			(float) ($invoice['total_amount'] ?? 0),
		];
	}
	private function posting($coa_debit = NULL, $coa_kredit = NULL, $keterangan = '', $nominal = 0, $tanggal = NULL, $id_invoice_asuransi = NULL, $base64_data = NULL, $nama_data = NULL)
	{
		// Update coa debit 
		$update_saldo_debit = 0;
		$saldo_debit = 0;
		if ($coa_debit) {
			$update_saldo_debit = $this->update_saldo_coa($coa_debit, $nominal, 'debit');

			// Ambil saldo debit
			$saldo_debit = $this->get_saldo_coa($coa_debit);
		}

		// Update coa kredit
		$update_saldo_kredit = 0;
		$saldo_kredit = 0;
		if ($coa_kredit) {
			$update_saldo_kredit = $this->update_saldo_coa($coa_kredit, $nominal, 'kredit');

			// Ambil saldo kredit
			$saldo_kredit = $this->get_saldo_coa($coa_kredit);
		}

		$dt_jurnal = [
			'tanggal' => $tanggal,
			'akun_debit' => $coa_debit,
			'jumlah_debit' => $nominal,
			'akun_kredit' => $coa_kredit,
			'jumlah_kredit' => $nominal,
			'saldo_debit' => $saldo_debit,
			'saldo_kredit' => $saldo_kredit,
			'keterangan' => $keterangan,
			'created_by' => $this->session->userdata('nip'),
			'id_invoice_asuransi' => ($id_invoice_asuransi) ? $id_invoice_asuransi : '',
			'id_cabang' => $this->session->userdata('kode_cabang'),
			'id_company' => $this->session->userdata('user_perusahaan_id'),
			'nama_file' => $nama_data,
			'file' => $base64_data
		];

		$this->M_coa->addJurnal($dt_jurnal);

		$data_transaksi = [
			'user_id' => $this->session->userdata('nip'),
			'tgl_trs' => date('Y-m-d H:i:s'),
			'nominal' => $nominal,
			'debet' => $coa_debit,
			'kredit' => $coa_kredit,
			'keterangan' => trim($keterangan),
			'id_cabang' => $this->session->userdata('kode_cabang'),
			'id_company' => $this->session->userdata('user_perusahaan_id')
		];

		$this->M_coa->add_transaksi($data_transaksi);
	}

	private function update_saldo_coa($akun_no, $jumlah, $tipe)
	{
		$substr_coa = substr($akun_no, 0, 1);
		if ($substr_coa == "1" || $substr_coa == "2" || $substr_coa == "3") {
			$table = "t_coa_sbb";
			$kolom = "no_sbb";
		} else if ($substr_coa == "4" || $substr_coa == "5" || $substr_coa == "6" || $substr_coa == "7" || $substr_coa == "8" || $substr_coa == "9") {
			$table = "t_coalr_sbb";
			$kolom = "no_lr_sbb";
		}

		$query = $this->cb->query(
			"SELECT posisi, nominal FROM $table WHERE " . $kolom . " = ? AND id_cabang = " . $this->session->userdata('kode_cabang') . " FOR UPDATE",
			[$akun_no]
		);

		$row = $query->row();
		if (!$row)
			return FALSE;

		$posisi = $row->posisi;
		$nominal = $row->nominal;

		if ($posisi == 'AKTIVA') {
			if ($tipe == 'debit') {
				$nominal += $jumlah;
			} else { // kredit
				$nominal -= $jumlah;
			}
		} elseif ($posisi == 'PASIVA') {
			if ($tipe == 'debit') {
				$nominal -= $jumlah;
			} else { // kredit
				$nominal += $jumlah;
			}
		}

		// Update saldo
		$this->cb->where(($table == 't_coa_sbb') ? 'no_sbb' : 'no_lr_sbb', $akun_no);
		$this->cb->where('id_cabang', $this->session->userdata('kode_cabang'));
		$this->cb->update($table, ['nominal' => $nominal]);
	}

	private function get_saldo_coa($akun_no)
	{
		$substr_coa = substr($akun_no, 0, 1);
		if ($substr_coa == "1" || $substr_coa == "2" || $substr_coa == "3") {
			$table = "t_coa_sbb";
			$kolom = "no_sbb";
		} else if ($substr_coa == "4" || $substr_coa == "5" || $substr_coa == "6" || $substr_coa == "7" || $substr_coa == "8" || $substr_coa == "9") {
			$table = "t_coalr_sbb";
			$kolom = "no_lr_sbb";
		}

		$row = $this->cb->select('nominal')
			->where($kolom, $akun_no)
			->where('id_cabang', $this->session->userdata('kode_cabang'))
			->get($table)
			->row();

		return $row->nominal;
	}

	/**
	 * 📌 [TAHAP 5 REVISI] Sub-Menu Ringkasan Outstanding Piutang per Nasabah
	 * Route: asuransi/invoice/outstanding
	 */
	public function outstanding()
	{
		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(4)) ? (int) $this->uri->segment(4) : 0;
		$perPage = 10;

		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows         = $this->invoice_m->countOutstandingClients($search, $branchScope);
		$data['clients']   = $this->invoice_m->getOutstandingClientsSummary($perPage, $offset, $search, $branchScope);
		$data['pagination'] = _pagination('asuransi/invoice/outstanding', $totalRows, $perPage, 4);

		// Global Stats untuk Widget Top Bar
		$allUnpaid = $this->db->select('i.due_date, i.total_amount, i.id')
			->from('invoices i')
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null)
			->get()
			->result_array();

		$stat = [
			'total_piutang' => 0,
			'count_lancar'  => 0,
			'count_overdue' => 0
		];

		$today = strtotime(date('Y-m-d'));
		foreach ($allUnpaid as $inv) {
			$paid = $this->db->select('COALESCE(SUM(amount_paid), 0) as total_paid')
				->where('invoice_id', $inv['id'])
				->get('invoice_payments')
				->row()->total_paid;

			$netOut = (float)$inv['total_amount'] - (float)$paid;
			if ($netOut <= 0) continue;

			$stat['total_piutang'] += $netOut;
			$dueDate = strtotime($inv['due_date']);
			if ($today <= $dueDate) {
				$stat['count_lancar']++;
			} else {
				$stat['count_overdue']++;
			}
		}

		$data['stat']    = $stat;
		$data['offset']  = $offset;
		$data['search']  = $search;
		$data['title']   = 'Ringkasan Outstanding Piutang Nasabah';

		$this->loadView('pages/asuransi/invoice/outstanding', $data);
	}

	/**
	 * 📌 [TAHAP 5 BARU] Rincian Detail Invoice Unpaid Khusus 1 Nasabah
	 * Route: asuransi/invoice/outstanding_detail/{client_id}
	 */
	public function outstanding_detail(int $clientId)
	{
		$client = $this->db->get_where('clients', ['id' => $clientId])->row_array();
		if (!$client) {
			$this->session->set_flashdata('error', 'Data nasabah tidak ditemukan.');
			redirect('asuransi/invoice/outstanding');
		}

		$invoices = $this->db->select('i.*, q.quotation_no, q.currency, q.insured_name_qq')
			->from('invoices i')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.client_id', $clientId)
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null)
			->order_by('i.due_date', 'DESC')
			->get()
			->result_array();

		$totalOutstandingClient = 0;
		foreach ($invoices as &$inv) {
			$paid = $this->db->select('COALESCE(SUM(amount_paid), 0) as total_paid')
				->where('invoice_id', $inv['id'])
				->get('invoice_payments')
				->row()->total_paid;

			$inv['total_paid']         = (float) $paid;
			$inv['outstanding_amount'] = (float) $inv['total_amount'] - (float) $paid;
			$totalOutstandingClient   += $inv['outstanding_amount'];
		}

		$data['client']                  = $client;
		$data['invoices']                = $invoices;
		$data['totalOutstandingClient']  = $totalOutstandingClient;
		$data['title']                   = 'Detail Rincian Piutang: ' . $client['name'];

		$this->loadView('pages/asuransi/invoice/outstanding_detail', $data);
	}

	/**
	 * Cetak Remittance Advice and Tax (Landscape Matrix Format)
	 */
	public function print_remittance_advice(int $id)
	{
		$invoice = $this->invoice_m->getById($id);
		if (!$invoice) {
			$this->session->set_flashdata('error', 'Data Invoice tidak ditemukan.');
			redirect('asuransi/invoice');
			exit;
		}

		$this->load->model('Payment_model', 'payment_m');

		// Tarik Data Induk Penawaran (Quotation) untuk Komponen Brokerage & Pajak
		$quote = $this->quote_m->getById($invoice['quotation_id']);

		// Tarik Histori Setoran Klien
		$payments = $this->payment_m->getPaymentsByInvoice($id);

		// Tarik Histori Pelunasan ke Asuransi (jika ada)
		$disbursement = $this->payment_m->getInsurerDisbursementByInvoice($id);

		$data['invoice']      = $invoice;
		$data['quote']        = $quote;
		$data['payments']     = $payments;
		$data['disbursement'] = $disbursement;

		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$html = $this->load->view('pages/asuransi/invoice/print_remittance_advice', $data, true);
		$filename = 'Remittance-Advice-Tax-' . str_replace('/', '-', $invoice['invoice_no']);

		// 📌 KUNCI: Gunakan A4 / A3 Landscape agar 25 kolom muat dengan rapi
		$pdf->generate($html, $filename, 'A4', 'landscape');
	}

	/**
	 * 📌 [PHASE 2 & 3 REVISED]
	 * Eksekusi Pencatatan Pembayaran Utang Premi ke Asuransi (Single / Co-Insurance)
	 * + Auto-Clearing Uang Muka PPh 23 ke COA 10711
	 */
	public function pay_insurer()
	{
		$this->requireRole(['superadmin', 'finance']);

		// =========================================================================
		// 1. VALIDATION
		// =========================================================================
		$this->form_validation->set_rules(
			'invoice_id',
			'ID Invoice',
			'required|numeric'
		);

		$this->form_validation->set_rules(
			'disbursement_date',
			'Tanggal Bayar',
			'required'
		);

		$this->form_validation->set_rules(
			'payment_ref',
			'Referensi Transfer / No Bukti',
			'required|max_length[255]'
		);

		$invoiceId = (int) $this->input->post(
			'invoice_id',
			true
		);

		if (
			$this->form_validation->run() === FALSE
		) {

			$this->session->set_flashdata(
				'error',
				validation_errors()
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		// =========================================================================
		// 2. LOAD INVOICE
		// =========================================================================
		$invoice =
			$this->invoice_m->getById(
				$invoiceId
			);

		if (!$invoice) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Invoice tidak ditemukan.'
			);

			redirect(
				'asuransi/invoice'
			);

			exit;
		}

		if (
			$invoice['status'] !== 'paid'
		) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Pembayaran ke Asuransi hanya dapat dilakukan setelah Invoice Klien berstatus LUNAS (PAID).'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		// =========================================================================
		// 3. BRANCH ACCESS
		// =========================================================================
		$userBranchId =
			$this->authUser['branch_id']
			?? null;

		if (
			$userBranchId !== null
			&&
			$userBranchId != $invoice['branch_id']
		) {

			$this->accessDenied();

			exit;
		}

		// =========================================================================
		// 4. CEGAH DOUBLE SETTLEMENT
		// =========================================================================
		$existing =
			$this->db
			->get_where(
				'insurer_disbursements',
				[
					'invoice_id' =>
					$invoiceId
				]
			)
			->row_array();

		if ($existing) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Tagihan ke asuransi untuk invoice ini sudah pernah dilunasi.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		// =========================================================================
		// 5. FINANCIAL SNAPSHOT
		// =========================================================================
		$quote =
			$this->quote_m->getById(
				$invoice['quotation_id']
			);

		$financial =
			$this->getInvoiceFinancialSnapshot(
				$invoice,
				$quote
			);

		$grossPremium =
			round(
				(float) $financial['gross_premium'],
				2
			);

		$brokerageGross =
			round(
				(float) $financial['brokerage_gross'],
				2
			);

		$pph23 =
			round(
				(float) $financial['pph23'],
				2
			);

		$premiumReceivable =
			round(
				(float) $financial['premium_receivable'],
				2
			);

		$brokerageReceivable =
			round(
				(float) $financial['brokerage_receivable'],
				2
			);

		$insurerPayable =
			round(
				(float) $financial['insurer_payable'],
				2
			);

		$totalBill =
			round(
				(float) $financial['total_bill'],
				2
			);

		$currency =
			$invoice['currency']
			?? 'IDR';

		// =========================================================================
		// 6. INPUT
		// =========================================================================
		$action =
			$this->input->post(
				'action',
				true
			) ?: 'confirm';

		$disbDate =
			$this->input->post(
				'disbursement_date',
				true
			);

		$paymentRef =
			trim(
				(string) $this->input->post(
					'payment_ref',
					true
				)
			);

		$notes =
			trim(
				(string) $this->input->post(
					'notes',
					true
				)
			);

		// =========================================================================
		// 7. ACTIVE SOURCE BANK
		// =========================================================================
		/*
     * Form hanya mengirim bank ID.
     * no_coa diambil dari master bank di server.
     */
		$masterBanks =
			$this->invoice_m->getActiveBanks(
				$currency
			);

		$masterBankMap = [];

		foreach (
			$masterBanks
			as $bank
		) {

			$bankId =
				(int) (
					$bank['id']
					?? 0
				);

			$bankCoa =
				trim(
					(string) (
						$bank['no_coa']
						?? ''
					)
				);

			if (
				$bankId <= 0
				||
				(int) (
					$bank['is_active']
					?? 0
				) !== 1
				||
				$bankCoa === ''
			) {
				continue;
			}

			$masterBankMap[$bankId] = [
				'id' =>
				$bankId,

				'bank_name' =>
				$bank['bank_name'],

				'account_number' =>
				$bank['account_number'],

				'account_holder' =>
				$bank['account_holder'],

				'currency' =>
				$bank['currency'],

				'no_coa' =>
				$bankCoa
			];
		}

		// =========================================================================
		// 8. LOAD CO-INSURANCE
		// =========================================================================
		$coInsurers =
			$this->db
			->get_where(
				'quotation_insurers',
				[
					'quotation_id' =>
					$invoice['quotation_id']
				]
			)
			->result_array();

		$isCoInsurance =
			!empty($coInsurers)
			&&
			count($coInsurers) > 1;

		$settlementRows = [];

		$totalDisbursement = 0.00;

		// =========================================================================
		// 9. CO-INSURANCE
		// =========================================================================
		if ($isCoInsurance) {

			$bankInputs =
				$this->input->post(
					'co_bank_info',
					true
				);

			$sourceBankIds =
				$this->input->post(
					'co_source_bank_id',
					true
				);

			if (!is_array($bankInputs)) {
				$bankInputs = [];
			}

			if (!is_array($sourceBankIds)) {
				$sourceBankIds = [];
			}

			// ---------------------------------------------------------------------
			// 9.1 TOTAL SHARE
			// ---------------------------------------------------------------------
			$totalShare = 0.00;

			foreach (
				$coInsurers
				as $co
			) {

				$totalShare +=
					(float) $co['share_percentage'];
			}

			$totalShare =
				round(
					$totalShare,
					2
				);

			if (
				abs(
					$totalShare - 100.00
				) >= 0.01
			) {

				$this->session->set_flashdata(
					'error',
					'Gagal! Total share Co-Insurance harus 100%. '
						. 'Total saat ini: '
						. number_format(
							$totalShare,
							2,
							',',
							'.'
						)
						. '%.'
				);

				redirect(
					'asuransi/invoice/view/' . $invoiceId
				);

				exit;
			}

			// ---------------------------------------------------------------------
			// 9.2 EACH QUOTATION INSURER
			// ---------------------------------------------------------------------
			foreach (
				$coInsurers
				as $co
			) {

				/*
             * ID BARIS quotation_insurers.
             *
             * INI yang menjadi key seluruh input array.
             */
				$quotationInsurerId =
					(int) $co['id'];

				/*
             * ID master insurer.
             *
             * Hanya digunakan untuk relasi ke insurer_banks.
             */
				$insurerId =
					(int) $co['insurer_id'];

				$sharePct =
					(float) $co['share_percentage'];

				// ================================================================
				// DESTINATION ACCOUNT
				// ================================================================
				$bankInfo =
					trim(
						(string) (
							$bankInputs[$quotationInsurerId]
							?? ''
						)
					);

				if (
					$bankInfo === ''
				) {

					$this->session->set_flashdata(
						'error',
						'Rekening tujuan transfer untuk '
							. $co['insurer_name']
							. ' wajib diisi.'
					);

					redirect(
						'asuransi/invoice/view/' . $invoiceId
					);

					exit;
				}

				// ================================================================
				// SOURCE BANK ID
				// ================================================================
				$sourceBankId =
					(int) (
						$sourceBankIds[$quotationInsurerId]
						?? 0
					);

				if (
					$sourceBankId <= 0
				) {

					$this->session->set_flashdata(
						'error',
						'Bank sumber dana untuk '
							. $co['insurer_name']
							. ' belum dipilih.'
					);

					redirect(
						'asuransi/invoice/view/' . $invoiceId
					);

					exit;
				}

				// ================================================================
				// SOURCE BANK VALIDATION
				// ================================================================
				if (
					!isset(
						$masterBankMap[$sourceBankId]
					)
				) {

					$this->session->set_flashdata(
						'error',
						'Bank sumber dana untuk '
							. $co['insurer_name']
							. ' tidak valid atau sudah tidak aktif. '
							. 'Bank ID: '
							. $sourceBankId
							. '.'
					);

					redirect(
						'asuransi/invoice/view/' . $invoiceId
					);

					exit;
				}

				$sourceBank =
					$masterBankMap[$sourceBankId];

				// ================================================================
				// GROSS PREMIUM
				// ================================================================
				$coGross =
					round(
						(
							$grossPremium
							* $sharePct
						) / 100,
						2
					);

				// ================================================================
				// BROKERAGE GROSS
				// ================================================================
				$coBrokerage =
					round(
						(
							$brokerageGross
							* $sharePct
						) / 100,
						2
					);

				// ================================================================
				// POLICY COST - LEAD ONLY
				// ================================================================
				$coPolicy = (
					$co['type'] === 'lead'
				)
					? round(
						(float) $financial['policy_cost'],
						2
					)
					: 0.00;

				// ================================================================
				// STAMP DUTY - LEAD ONLY
				// ================================================================
				$coStamp = (
					$co['type'] === 'lead'
				)
					? round(
						(float) $financial['stamp_duty'],
						2
					)
					: 0.00;

				// ================================================================
				// PPh23 ALLOCATION
				// ================================================================
				/*
             * Hanya reconciliation.
             * Tidak membentuk jurnal PPh23.
             */
				$coPph23 =
					round(
						(
							$pph23
							* $sharePct
						) / 100,
						2
					);

				// ================================================================
				// SETTLEMENT
				// ================================================================
				$coSettlement =
					round(
						(
							$coGross
							- $coBrokerage
						)
							+ $coPolicy
							+ $coStamp
							+ $coPph23,
						2
					);

				$settlementRows[] = [

					'quotation_insurer_id' =>
					$quotationInsurerId,

					'insurer_id' =>
					$insurerId,

					'insurer_name' =>
					$co['insurer_name'],

					'type' =>
					$co['type'],

					'share_percentage' =>
					$sharePct,

					'gross_premium' =>
					$coGross,

					'brokerage_amount' =>
					$coBrokerage,

					'policy_cost' =>
					$coPolicy,

					'stamp_duty' =>
					$coStamp,

					'pph23_allocated' =>
					$coPph23,

					'net_disbursement' =>
					$coSettlement,

					'bank_info' =>
					$bankInfo,

					'source_bank_id' =>
					$sourceBankId,

					'source_bank_name' =>
					$sourceBank['bank_name'],

					'source_bank_account' =>
					$sourceBank['account_number'],

					'source_bank_coa' =>
					$sourceBank['no_coa']
				];

				$totalDisbursement +=
					$coSettlement;
			}
		} else {

			// =========================================================================
			// 10. SINGLE INSURER
			// =========================================================================

			$insurerBankInfo =
				trim(
					(string) (
						$this->input->post(
							'insurer_bank_info',
							true
						)
						?: $this->input->post(
							'bank_name',
							true
						)
					)
				);

			$sourceBankId =
				(int) $this->input->post(
					'insurer_source_bank_id',
					true
				);

			// ---------------------------------------------------------------------
			// DESTINATION
			// ---------------------------------------------------------------------
			if (
				$insurerBankInfo === ''
			) {

				$this->session->set_flashdata(
					'error',
					'Rekening tujuan transfer asuransi wajib diisi.'
				);

				redirect(
					'asuransi/invoice/view/' . $invoiceId
				);

				exit;
			}

			// ---------------------------------------------------------------------
			// SOURCE BANK
			// ---------------------------------------------------------------------
			if (
				$sourceBankId <= 0
			) {

				$this->session->set_flashdata(
					'error',
					'Bank sumber dana belum dipilih.'
				);

				redirect(
					'asuransi/invoice/view/' . $invoiceId
				);

				exit;
			}

			if (
				!isset(
					$masterBankMap[$sourceBankId]
				)
			) {

				$this->session->set_flashdata(
					'error',
					'Bank sumber dana tidak valid atau sudah tidak aktif. '
						. 'Bank ID: '
						. $sourceBankId
						. '.'
				);

				redirect(
					'asuransi/invoice/view/' . $invoiceId
				);

				exit;
			}

			$sourceBank =
				$masterBankMap[$sourceBankId];

			// ---------------------------------------------------------------------
			// SINGLE INSURER = 20101
			// ---------------------------------------------------------------------
			$totalDisbursement =
				round(
					$insurerPayable,
					2
				);

			$settlementRows[] = [

				'quotation_insurer_id' =>
				null,

				'insurer_id' =>
				null,

				'insurer_name' =>
				$invoice['insurer_name'] ?? '-',

				'type' =>
				'single',

				'share_percentage' =>
				100.00,

				'gross_premium' =>
				$grossPremium,

				'brokerage_amount' =>
				$brokerageGross,

				'policy_cost' =>
				round(
					(float) $financial['policy_cost'],
					2
				),

				'stamp_duty' =>
				round(
					(float) $financial['stamp_duty'],
					2
				),

				'pph23_allocated' =>
				$pph23,

				'net_disbursement' =>
				$totalDisbursement,

				'bank_info' =>
				$insurerBankInfo,

				'source_bank_id' =>
				$sourceBankId,

				'source_bank_name' =>
				$sourceBank['bank_name'],

				'source_bank_account' =>
				$sourceBank['account_number'],

				'source_bank_coa' =>
				$sourceBank['no_coa']
			];
		}

		// =========================================================================
		// 11. RECONCILIATION TOTAL
		// =========================================================================
		$totalDisbursement =
			round(
				$totalDisbursement,
				2
			);

		if (
			abs(
				$totalDisbursement
					- $insurerPayable
			) >= 0.01
		) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Total pelunasan ke asuransi tidak sama dengan '
					. 'Utang Premi (20101). '
					. 'Expected: '
					. $currency
					. ' '
					. number_format(
						$insurerPayable,
						2,
						',',
						'.'
					)
					. ' | Calculated: '
					. $currency
					. ' '
					. number_format(
						$totalDisbursement,
						2,
						',',
						'.'
					)
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		// =========================================================================
		// 12. EXCHANGE RATE
		// =========================================================================
		$exchangeRate =
			(float) (
				$invoice['exchange_rate']
				?? 1
			);

		if (
			$exchangeRate <= 0
		) {
			$exchangeRate = 1;
		}

		// =========================================================================
		// 13. JOURNAL PREVIEW PER TRANSFER
		// =========================================================================
		$journalRows = [];

		$totalJournalDebit = 0.00;
		$totalJournalCredit = 0.00;

		foreach (
			$settlementRows
			as $row
		) {

			$transferAmount =
				round(
					$row['net_disbursement']
						* $exchangeRate,
					2
				);

			$journalRows[] = [

				'quotation_insurer_id' =>
				$row['quotation_insurer_id'],

				'insurer_name' =>
				$row['insurer_name'],

				'type' =>
				$row['type'],

				'source_bank_id' =>
				$row['source_bank_id'],

				'source_bank_name' =>
				$row['source_bank_name'],

				'source_bank_account' =>
				$row['source_bank_account'],

				'source_bank_coa' =>
				$row['source_bank_coa'],

				'disbursement_amount' =>
				$transferAmount,

				'bank_info' =>
				$row['bank_info']
			];

			$totalJournalDebit +=
				$transferAmount;

			$totalJournalCredit +=
				$transferAmount;
		}

		$totalJournalDebit =
			round(
				$totalJournalDebit,
				2
			);

		$totalJournalCredit =
			round(
				$totalJournalCredit,
				2
			);

		$journalDifference =
			round(
				$totalJournalDebit
					- $totalJournalCredit,
				2
			);

		$journalBalanced =
			abs(
				$journalDifference
			) < 0.01;

		if (
			!$journalBalanced
		) {

			$this->session->set_flashdata(
				'error',
				'Gagal! Jurnal settlement insurer tidak balance.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		// =========================================================================
		// 14. PREVIEW
		// =========================================================================
		if (
			$action === 'preview'
		) {

			$data = [

				'invoice' =>
				$invoice,

				'quote' =>
				$quote,

				'financial' =>
				$financial,

				'co_insurers' =>
				$coInsurers,

				'is_co_insurance' =>
				$isCoInsurance,

				'settlement_rows' =>
				$settlementRows,

				'journal_rows' =>
				$journalRows,

				'gross_premium' =>
				$grossPremium,

				'brokerage_gross' =>
				$brokerageGross,

				'pph23' =>
				$pph23,

				'premium_receivable' =>
				$premiumReceivable,

				'brokerage_receivable' =>
				$brokerageReceivable,

				'insurer_payable' =>
				$insurerPayable,

				'total_bill' =>
				$totalBill,

				'total_disbursement' =>
				$totalDisbursement,

				'exchange_rate' =>
				$exchangeRate,

				'journal_debit' =>
				$totalJournalDebit,

				'journal_credit' =>
				$totalJournalCredit,

				'journal_difference' =>
				$journalDifference,

				'journal_balanced' =>
				$journalBalanced,

				'disbursement_date' =>
				$disbDate,

				'payment_ref' =>
				$paymentRef,

				'notes' =>
				$notes,

				'currency' =>
				$currency

			];

			$this->loadView(
				'pages/asuransi/invoice/pay_insurer_preview',
				$data
			);

			return;
		}

		// =========================================================================
		// 15. LOAD MODEL
		// =========================================================================
		$this->load->model(
			'Payment_model',
			'payment_m'
		);

		$this->load->model(
			'User_model'
		);

		// =========================================================================
		// 16. BRANCH CODE
		// =========================================================================
		$branches =
			$this->User_model
			->getBranches();

		$branchCode = 'HQ';

		foreach (
			$branches
			as $b
		) {

			if (
				$b['id']
				== $invoice['branch_id']
			) {

				$branchCode =
					$b['code'];

				break;
			}
		}

		// =========================================================================
		// 17. DATABASE TRANSACTION
		// =========================================================================
		$this->db->trans_start();

		$disbursementNumbers = [];

		// =========================================================================
		// 18. EACH TRANSFER
		//
		// ONE INSURER
		//      ↓
		// ONE DISBURSEMENT
		//      ↓
		// ONE DR 20101
		// ONE CR SOURCE BANK COA
		// =========================================================================
		foreach (
			$settlementRows
			as $row
		) {

			// ---------------------------------------------------------------------
			// 18.1 DISBURSEMENT NUMBER
			// ---------------------------------------------------------------------
			$disbursementNo =
				$this->payment_m
				->generateDisbursementNumber(
					$branchCode
				);

			// ---------------------------------------------------------------------
			// 18.2 PAYMENT REFERENCE
			// ---------------------------------------------------------------------
			$paymentRefRow =
				$paymentRef;

			if (
				$isCoInsurance
			) {

				$paymentRefRow =
					$paymentRef
					. ' ('
					. strtoupper(
						$row['type']
					)
					. ')';
			}

			// ---------------------------------------------------------------------
			// 18.3 NOTES
			// ---------------------------------------------------------------------
			$rowNotes =
				$notes;

			if (
				$isCoInsurance
			) {

				$rowNotes =
					'Co-Ins Share '
					. number_format(
						$row['share_percentage'],
						2,
						',',
						'.'
					)
					. '%'
					. (
						$notes !== ''
						? ' - ' . $notes
						: ''
					);
			}

			// ---------------------------------------------------------------------
			// 18.4 INSERT DISBURSEMENT
			// ---------------------------------------------------------------------
			$payload = [

				'disbursement_no' =>
				$disbursementNo,

				'invoice_id' =>
				$invoiceId,

				'disbursement_date' =>
				$disbDate,

				'gross_premium' =>
				$row['gross_premium'],

				'brokerage_amount' =>
				$row['brokerage_amount'],

				'net_disbursement' =>
				$row['net_disbursement'],

				'payment_ref' =>
				$paymentRefRow,

				'bank_name' => (
					$isCoInsurance
				)
					? (
						$row['insurer_name']
						. ' - '
						. $row['bank_info']
					)
					: $row['bank_info'],

				'notes' =>
				$rowNotes,

				'created_by' =>
				$this->authUser['id']
			];

			if (
				!$this->db->insert(
					'insurer_disbursements',
					$payload
				)
			) {

				$this->db->trans_rollback();

				$this->session->set_flashdata(
					'error',
					'Gagal menyimpan data pelunasan ke '
						. $row['insurer_name']
						. '.'
				);

				redirect(
					'asuransi/invoice/view/' . $invoiceId
				);

				exit;
			}

			$disbursementNumbers[] =
				$disbursementNo;

			// ---------------------------------------------------------------------
			// 18.5 NOMINAL TRANSFER
			// ---------------------------------------------------------------------
			$journalAmount =
				round(
					$row['net_disbursement']
						* $exchangeRate,
					2
				);

			// ---------------------------------------------------------------------
			// 18.6 JOURNAL DESCRIPTION
			// ---------------------------------------------------------------------
			$ketJurnal =
				'Pelunasan Utang Premi ke Asuransi '
				. $row['insurer_name']
				. ' No: '
				. $disbursementNo
				. ' - Inv: '
				. $invoice['invoice_no'];

			// ---------------------------------------------------------------------
			// 18.7 DR 20101
			// ---------------------------------------------------------------------
			$this->posting(
				'20101',
				'',
				$ketJurnal,
				$journalAmount,
				$disbDate,
				$invoiceId
			);

			// ---------------------------------------------------------------------
			// 18.8 CR SOURCE BANK COA
			// ---------------------------------------------------------------------
			$this->posting(
				'',
				$row['source_bank_coa'],
				$ketJurnal,
				$journalAmount,
				$disbDate,
				$invoiceId
			);
		}

		// =========================================================================
		// 19. COMPLETE TRANSACTION
		// =========================================================================
		$this->db->trans_complete();

		if (
			$this->db->trans_status() === FALSE
		) {

			$this->session->set_flashdata(
				'error',
				'Terjadi kesalahan sistem saat memproses transaksi pelunasan asuransi.'
			);

			redirect(
				'asuransi/invoice/view/' . $invoiceId
			);

			exit;
		}

		// =========================================================================
		// 20. AUDIT
		// =========================================================================
		$this->audit(
			'insurer_disbursement',
			'create',
			$invoiceId,
			[],
			[
				'invoice_id' =>
				$invoiceId,

				'disbursement_numbers' =>
				$disbursementNumbers,

				'total_disbursement' =>
				$totalDisbursement,

				'journal_debit' =>
				$totalJournalDebit,

				'journal_credit' =>
				$totalJournalCredit,

				'settlement_rows' =>
				$settlementRows
			],
			'Pelunasan premi ke asuransi berhasil diproses.'
		);

		// =========================================================================
		// 21. SUCCESS
		// =========================================================================
		$this->session->set_flashdata(
			'success',
			'Pelunasan utang premi ke asuransi berhasil diproses. '
				. count($disbursementNumbers)
				. ' transfer/disbursement berhasil dicatat dan jurnal settlement telah diposting.'
		);

		redirect(
			'asuransi/invoice/view/' . $invoiceId
		);

		exit;
	}

	/**
	 * 📌 [STEP 4] Cetak Nota Pembayaran Resmi ke Asuransi (Payable Note PDF)
	 */
	public function print_payable_note(int $id)
	{
		$invoice = $this->invoice_m->getById($id);
		if (!$invoice) {
			$this->session->set_flashdata('error', 'Invoice tidak ditemukan.');
			redirect('asuransi/invoice');
		}

		$this->load->model('Payment_model', 'payment_m');
		$disbursement = $this->payment_m->getInsurerDisbursementByInvoice($id);

		if (!$disbursement) {
			$this->session->set_flashdata('error', 'Nota Pembayaran Asuransi belum diterbitkan untuk invoice ini.');
			redirect('asuransi/invoice/view/' . $id);
			exit;
		}

		$data['invoice']      = $invoice;
		$data['disbursement'] = $disbursement;

		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$html = $this->load->view('pages/asuransi/invoice/print_payable_note', $data, true);
		$filename = 'Payable-Note-' . str_replace('/', '-', $disbursement['disbursement_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	/**
	 * 📌 [STEP 4 - REPORT REVISI] Cetak Laporan Remittance Berdasarkan Period-End
	 * Route: asuransi/invoice/remittance_report
	 */
	public function remittance_report()
	{
		// 1. Tangkap Parameter Input (Ubah ke period_end)
		$periodEndStart  = $this->input->get('period_end_start', true) ?: date('Y-m-01');
		$periodEndFinish = $this->input->get('period_end_finish', true) ?: date('Y-m-d');
		$clientId = $this->input->get('client_id', true);
		$format   = strtolower($this->input->get('format', true) ?: 'pdf');

		// Isolasi Cabang
		$branchScope = $this->authUser['branch_id'] ?? null;

		// 2. Query Seluruh Invoice & Rincian Finansial Dalam Periode (Filter q.period_end)
		$this->db->select('i.*, c.name as client_name, q.quotation_no, q.brokerage_fee_percentage, q.insurer_name, q.type_of_cover, q.period_end')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.deleted_at', null)
			->where('q.period_end >=', $periodEndStart)
			->where('q.period_end <=', $periodEndFinish);

		if ($branchScope !== null) {
			$this->db->where('i.branch_id', $branchScope);
		}

		if (!empty($clientId)) {
			$this->db->where('i.client_id', $clientId);
		}

		$invoices = $this->db->order_by('q.period_end', 'ASC')->get()->result_array();

		// 3. Gabungkan Histori Setoran & Disbursement Asuransi
		$this->load->model('Payment_model', 'payment_m');
		foreach ($invoices as &$inv) {
			$inv['payments']     = $this->payment_m->getPaymentsByInvoice($inv['id']);
			$inv['disbursement'] = $this->payment_m->getInsurerDisbursementByInvoice($inv['id']);
		}

		// 📌 SWITCH FORMAT OUTPUT: EXCEL VS PDF
		if ($format === 'excel') {
			$this->_export_remittance_excel($invoices, $periodEndStart, $periodEndFinish);
		} else {
			$data['invoices']  = $invoices;
			$data['from_date'] = $periodEndStart;
			$data['to_date']   = $periodEndFinish;

			require_once APPPATH . 'libraries/Pdfgenerator.php';
			$pdf = new Pdfgenerator();

			$html = $this->load->view('pages/asuransi/invoice/print_remittance_report', $data, true);
			$filename = 'Remittance-Advice-Tax-Report-' . date('Ymd', strtotime($periodEndStart)) . '-' . date('Ymd', strtotime($periodEndFinish));

			$pdf->generate($html, $filename, 'A4', 'landscape');
		}
	}

	/**
	 * 📌 ENGINE EXPORT EXCEL PHPEXCEL (REMITTANCE ADVICE & TAX) - ANTI CORRUPT FIX
	 */
	private function _export_remittance_excel(array $invoices, string $fromDate, string $toDate)
	{
		// 1. MATIKAN DISPLAY ERROR SUPAYA NOTICE/DEPRECATED PHP TIDAK MASUK KE FILE EXCEL
		error_reporting(0);
		ini_set('display_errors', 0);

		// 2. SAKTI FIX: BERSIHKAN SELURUH TINGKATAN OUTPUT BUFFER DARI CODEIGNITER
		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		require_once(APPPATH . 'libraries/PHPExcel.php');
		require_once(APPPATH . 'libraries/PHPExcel/IOFactory.php');

		$excel = new PHPExcel();
		$sheet = $excel->getActiveSheet();
		$sheet->setTitle('Remittance Advice');

		$companyName = $this->session->userdata('nama_perusahaan') ?: 'PT. Bina Dana Sejahtera';
		$description = 'Remittance Advice and Tax Period ' . date('d/m/Y', strtotime($fromDate)) . ' - ' . date('d/m/Y', strtotime($toDate));

		// Set Metadata Document
		$excel->getProperties()->setCreator('BDS System')
			->setLastModifiedBy('BDS System')
			->setTitle('Remittance Advice and Tax')
			->setSubject('Remittance Report')
			->setDescription($description)
			->setKeywords('Remittance Advice Tax');

		// 1. HEADER UTAMA LAPORAN
		$sheet->setCellValue('A1', $companyName);
		$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

		$sheet->setCellValue('A3', 'REMITTANCE ADVICE AND TAX');
		$sheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);

		// $sheet->setCellValue('Y3', 'remittancetaxclient.jrxml');
		// $sheet->getStyle('Y3')->getFont()->setSize(9)->setItalic(true);
		// $sheet->getStyle('Y3')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

		$sheet->setCellValue('A5', 'Period : ' . date('d/m/Y', strtotime($fromDate)) . ' - ' . date('d/m/Y', strtotime($toDate)));
		$sheet->getStyle('A5')->getFont()->setBold(true)->setSize(10);

		// 2. HEADER TABEL MATRIKS (25 KOLOM: A - Y)
		$headers = [
			'A6' => 'No',
			'B6' => 'Date',
			'C6' => 'Due',
			'D6' => 'RQ ID',
			'E6' => 'Inv ID',
			'F6' => 'Ver',
			'G6' => 'Participant',
			'H6' => 'Type of Cover',
			'I6' => 'Insured',
			'J6' => 'Policy No',
			'K6' => 'Curr',
			'L6' => 'Gross',
			'M6' => 'Brokerage',
			'N6' => 'Brokerage VAT',
			'O6' => 'Withholding',
			'P6' => 'Others',
			'Q6' => 'Others VAT',
			'R6' => 'Payment Amount',
			'S6' => 'Bank',
			'T6' => 'Account',
			'U6' => 'RC Date',
			'V6' => 'Received Amount',
			'W6' => 'Paid Date',
			'X6' => 'Tax Invoice',
			'Y6' => 'Withholding Tax'
		];

		foreach ($headers as $cell => $value) {
			$sheet->setCellValue($cell, $value);
		}

		// Style Header Tabel
		$sheet->getStyle('A6:Y6')->getFont()->setBold(true)->setSize(9);
		$sheet->getStyle('A6:Y6')->getAlignment()
			->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER)
			->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
		$sheet->getStyle('A6:Y6')->getFill()
			->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
			->getStartColor()->setRGB('E0E0E0');

		$sheet->getRowDimension(6)->setRowHeight(25);

		// 3. POPULASI DATA BARIS (DATA ROWS)
		$numRow = 7;
		$no     = 1;

		if (!empty($invoices)) {
			foreach ($invoices as $inv) {
				$gross         = (float)$inv['total_premium_gross'];
				$brokeragePct  = (float)($inv['brokerage_fee_percentage'] ?? 0);
				$brokerageAmt  = ($gross * $brokeragePct) / 100;
				$brokerageVAT  = $brokerageAmt * 0.11;
				$withholding   = $brokerageAmt * 0.02;
				$others        = (float)$inv['policy_cost'] + (float)$inv['stamp_duty'];
				$othersVAT     = 0.00;
				$paymentAmount = (float)$inv['total_amount'];

				// Setoran Klien
				$firstPayment   = !empty($inv['payments']) ? $inv['payments'][0] : null;
				$rcDate         = $firstPayment ? date('d/m/Y', strtotime($firstPayment['payment_date'])) : '-';
				$receivedAmount = 0;
				if (!empty($inv['payments'])) {
					foreach ($inv['payments'] as $p) {
						$receivedAmount += (float)$p['amount_paid'];
					}
				}

				// Disbursement Asuransi
				$disb     = $inv['disbursement'];
				$paidDate = $disb ? date('d/m/Y', strtotime($disb['disbursement_date'])) : '-';
				$bankName = $firstPayment ? $firstPayment['bank_reference'] : 'BANK PREMI';

				// Fill Cells
				$sheet->setCellValue('A' . $numRow, $no++);
				$sheet->setCellValue('B' . $numRow, date('d/m/Y', strtotime($inv['invoice_date'])));
				$sheet->setCellValue('C' . $numRow, date('d/m/Y', strtotime($inv['due_date'])));
				$sheet->setCellValue('D' . $numRow, $inv['quotation_no'] ?? '-');
				$sheet->setCellValue('E' . $numRow, $inv['invoice_no']);
				$sheet->setCellValue('F' . $numRow, 1);
				$sheet->setCellValue('G' . $numRow, $inv['insurer_name'] ?? '-');
				$sheet->setCellValue('H' . $numRow, $inv['type_of_cover']);
				$sheet->setCellValue('I' . $numRow, $inv['client_name']);
				$sheet->setCellValue('J' . $numRow, !empty($inv['policy_no']) ? $inv['policy_no'] : ($inv['cover_note_no'] ?? '-'));
				$sheet->setCellValue('K' . $numRow, $inv['currency'] ?? 'IDR');

				// Nilai Nominal Numerik
				$sheet->setCellValue('L' . $numRow, $gross);
				$sheet->setCellValue('M' . $numRow, $brokerageAmt);
				$sheet->setCellValue('N' . $numRow, $brokerageVAT);
				$sheet->setCellValue('O' . $numRow, $withholding);
				$sheet->setCellValue('P' . $numRow, $others);
				$sheet->setCellValue('Q' . $numRow, $othersVAT);
				$sheet->setCellValue('R' . $numRow, $paymentAmount);

				$sheet->setCellValue('S' . $numRow, $bankName);
				$sheet->setCellValueExplicit('T' . $numRow, '1525929619', PHPExcel_Cell_DataType::TYPE_STRING);
				$sheet->setCellValue('U' . $numRow, $rcDate);
				$sheet->setCellValue('V' . $numRow, $receivedAmount);
				$sheet->setCellValue('W' . $numRow, $paidDate);
				$sheet->setCellValue('X' . $numRow, '-');
				$sheet->setCellValue('Y' . $numRow, '-');

				// Alignment Tengah
				$sheet->getStyle('A' . $numRow . ':F' . $numRow)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
				$sheet->getStyle('K' . $numRow)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
				$sheet->getStyle('S' . $numRow . ':U' . $numRow)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
				$sheet->getStyle('W' . $numRow . ':Y' . $numRow)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

				// Format Ribuan Angka Nominal
				$numberColumns = ['L', 'M', 'N', 'O', 'P', 'Q', 'R', 'V'];
				foreach ($numberColumns as $col) {
					$sheet->getStyle($col . $numRow)->getNumberFormat()->setFormatCode('#,##0');
				}

				$numRow++;
			}

			// 4. BARIS GRAND TOTAL AKUMULASI
			$lastDataRow = $numRow - 1;

			$sheet->setCellValue('A' . $numRow, 'GRAND TOTAL');
			$sheet->mergeCells("A{$numRow}:K{$numRow}");

			$sheet->setCellValue('L' . $numRow, "=SUM(L7:L{$lastDataRow})");
			$sheet->setCellValue('M' . $numRow, "=SUM(M7:M{$lastDataRow})");
			$sheet->setCellValue('N' . $numRow, "=SUM(N7:N{$lastDataRow})");
			$sheet->setCellValue('O' . $numRow, "=SUM(O7:O{$lastDataRow})");
			$sheet->setCellValue('P' . $numRow, "=SUM(P7:P{$lastDataRow})");
			$sheet->setCellValue('Q' . $numRow, "=SUM(Q7:Q{$lastDataRow})");
			$sheet->setCellValue('R' . $numRow, "=SUM(R7:R{$lastDataRow})");
			$sheet->setCellValue('V' . $numRow, "=SUM(V7:V{$lastDataRow})");

			// Styling Grand Total
			$sheet->getStyle('A' . $numRow . ':Y' . $numRow)->getFont()->setBold(true);
			$sheet->getStyle('A' . $numRow)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
			$sheet->getStyle('A' . $numRow . ':Y' . $numRow)->getFill()
				->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
				->getStartColor()->setRGB('F2F2F2');

			foreach ($numberColumns as $col) {
				$sheet->getStyle($col . $numRow)->getNumberFormat()->setFormatCode('#,##0');
			}
		}

		// 5. APPLIKASIKAN BORDER KE SELURUH CELL DATA
		$sheet->getStyle('A6:Y' . $numRow)->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);

		// Auto-fit ukuran kolom A sampai Y
		foreach (range('A', 'Y') as $columnID) {
			$sheet->getColumnDimension($columnID)->setAutoSize(true);
		}

		// 6. KHUSUS: BERSIHKAN LAGI BUFFER TEPAT SEBELUM BUKALAH HEADER STREAM
		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		$filename = 'Remittance_Advice_and_Tax_' . date('Ymd', strtotime($fromDate)) . '_' . date('Ymd', strtotime($toDate));

		// Header HTTP Response Excel2007
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
		header('Cache-Control: max-age=0');
		header('Cache-Control: max-age=1');
		header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
		header('Cache-Control: cache, must-revalidate');
		header('Pragma: public');

		$objWriter = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
		$objWriter->save('php://output');
		exit;
	}

	public function update_policy_no()
	{
		$this->requireRole(['superadmin', 'finance', 'marketing']);

		$invoiceId = (int)$this->input->post('invoice_id', true);
		$policyNo  = trim($this->input->post('policy_no', true));

		if (empty($invoiceId) || empty($policyNo)) {
			$this->session->set_flashdata('error', 'Nomor polis wajib diisi.');
			redirect('asuransi/invoice/view/' . $invoiceId);
			exit;
		}

		$invoice = $this->invoice_m->getById($invoiceId);
		if (!$invoice) {
			$this->session->set_flashdata('error', 'Invoice tidak ditemukan.');
			redirect('asuransi/invoice');
			exit;
		}

		// Update HANYA kolom policy_no di invoices dan quotation terkait
		$this->db->trans_start();

		$this->db->where('id', $invoiceId)->update('invoices', [
			'policy_no'  => $policyNo,
			'updated_at' => date('Y-m-d H:i:s')
		]);

		if (!empty($invoice['quotation_id'])) {
			$this->db->where('id', $invoice['quotation_id'])->update('quotations', [
				'policy_no'  => $policyNo,
				'updated_at' => date('Y-m-d H:i:s')
			]);
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Gagal memperbarui nomor polis.');
		} else {
			$this->audit('invoice', 'update', $invoiceId, ['policy_no' => $invoice['policy_no']], ['policy_no' => $policyNo], 'Update nomor polis resmi menjadi: ' . $policyNo);
			$this->session->set_flashdata('success', 'Nomor polis resmi berhasil diperbarui menjadi: <strong>' . htmlspecialchars($policyNo) . '</strong>');
		}

		redirect('asuransi/invoice/view/' . $invoiceId);
	}

	public function cancel(int $id)
	{
		// KUNCI AMAN 1: Eksekusi strictly dibatasi hanya untuk Tim Keuangan & Superadmin
		$this->requireRole(['superadmin', 'finance']);

		$invoice = $this->invoice_m->getById($id);
		if (!$invoice) {
			$this->session->set_flashdata('error', 'Data Invoice tidak ditemukan.');
			redirect('asuransi/invoice');
			exit;
		}

		// Invoice bisa dibatalkan dalam kondisi belum ataupun sudah dibayar.
		$cancelReason = $this->input->post('cancel_reason', true) ?: 'Dibatalkan oleh Tim Keuangan atas permintaan klien.';

		$this->db->trans_start();

		$this->db->where('id', $id)->update('invoices', [
			'status'        => 'cancelled',
			'cancel_reason' => $cancelReason,
			'updated_at'    => date('Y-m-d H:i:s')
		]);

		$this->cb->group_start()
			->where('id_invoice', $id)
			->or_where('id_invoice_asuransi', $id)
			->group_end()
			->delete('jurnal_neraca');

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Gagal membatalkan invoice dan menghapus baris jurnal neraca.');
		} else {
			$this->audit('invoice', 'cancel', $id, $invoice, ['status' => 'cancelled'], 'Membatalkan invoice ' . $invoice['invoice_no'] . ' dan melakukan HARD DELETE seluruh baris jurnal neraca terkait.');
			$this->session->set_flashdata('success', 'Invoice <strong>' . htmlspecialchars($invoice['invoice_no']) . '</strong> berhasil dibatalkan (VOID) dan seluruh jurnal neraca terkait telah dihapus.');
		}

		redirect('asuransi/invoice/view/' . $id);
	}

	/**
	 * 📌 MENU BARU: Menampilkan List Khusus Invoice Status DRAFT (Butuh Persetujuan)
	 */
	public function approval_list()
	{
		$this->requireRole(['superadmin', 'finance']);

		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(4)) ? (int) $this->uri->segment(4) : 0;
		$perPage = 10;

		$branchScope = $this->authUser['branch_id'] ?? null;

		// Query custom untuk mengambil HANYA status draft
		$this->db->start_cache();
		$this->db->from('invoices i');
		$this->db->join('clients c', 'c.id = i.client_id');
		$this->db->where('i.deleted_at', null);
		$this->db->where('i.status', 'draft');

		if ($branchScope !== null) {
			$this->db->where('i.branch_id', $branchScope);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('i.invoice_no', $search)
				->or_like('c.name', $search)
				->group_end();
		}
		$this->db->stop_cache();

		$totalRows = $this->db->count_all_results();

		$data['invoices'] = $this->db->select('i.*, c.name as client_name')
			->order_by('i.id', 'DESC')
			->limit($perPage, $offset)
			->get()
			->result_array();
		$this->db->flush_cache();

		$data['pagination'] = _pagination('asuransi/invoice/approval_list', $totalRows, $perPage, 4);
		$data['offset']     = $offset;
		$data['search']     = $search;
		$data['title']      = 'Persetujuan Invoice (Menunggu Approval)';

		// Menggunakan view index yang sudah ada agar tidak perlu buat file view baru
		$this->loadView('pages/asuransi/invoice/index', $data);
	}
}
