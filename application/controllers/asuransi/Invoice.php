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
		$this->load->library(['form_validation', 'pdfgenerator']);
		$this->load->helper('app_bds');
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
		$instData = $this->db->select('qi.*, q.branch_id, q.client_id, q.discount_nominal, q.policy_cost, q.stamp_duty')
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

		// Distribusi nilai breakdown finansial untuk baris invoice termin ini
		// Sesuai rumus logika kita: Admin polis & meterai HANYA di termin 1
		$rowPolicy = ($instData['term_number'] == 1) ? $instData['policy_cost'] : 0.00;
		$rowStamp  = ($instData['term_number'] == 1) ? $instData['stamp_duty'] : 0.00;

		// Hitung estimasi gross & diskon proporsional untuk pencatatan pembukuan laporan akuntansi
		$rowAmount = $instData['amount'];

		$invoicePayload = [
			'branch_id'           => $branchId,
			'client_id'           => $instData['client_id'],
			'quotation_id'        => $instData['quotation_id'],
			'invoice_no'          => $invoiceNo,
			'invoice_date'        => $invoiceDate,
			'due_date'            => $dueDate,
			'total_premium_gross' => ($instData['term_number'] == 1) ? $rowAmount - ($rowPolicy + $rowStamp) : $rowAmount,
			'discount_nominal'    => 0.00, // Kita catat bersih di total_amount per termin
			'policy_cost'         => $rowPolicy,
			'stamp_duty'          => $rowStamp,
			'total_amount'        => $rowAmount, // Nominal bersih cicilan termin ini
			'status'              => 'unpaid',
			'created_by'          => $this->authUser['id']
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
		$invoice = $this->invoice_m->getById($id);
		if (!$invoice) {
			$this->session->set_flashdata('error', 'Data Invoice tidak ditemukan.');
			redirect('asuransi/invoice');
		}

		// Isolasi Akses Kantor Cabang
		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $invoice['branch_id']) {
			$this->accessDenied();
		}

		$data['invoice']   = $invoice;
		$data['title'] = 'Detail Invoice: ' . $invoice['invoice_no'];

		$this->loadView('pages/asuransi/invoice/view', $data);
	}

	/**
	 * Mengunduh / Mencetak Dokumen Resmi Invoice Tagihan ke Format PDF
	 * Menggunakan engine Dompdf dengan optimasi Base64 Image Asset
	 */
	public function print_pdf(int $id)
	{
		// Gembok Keamanan: Seluruh staf operasional boleh cetak berkas invoice
		$this->requireRole(['superadmin', 'finance', 'marketing', 'underwriter']);

		// 1. Tarik Data Utama dari Model
		$invoice = $this->invoice_m->getById($id);

		if (!$invoice) {
			show_404();
			return;
		}

		// 2. Isolasi Akses Wilayah Kantor Cabang
		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $invoice['branch_id']) {
			$this->accessDenied();
		}

		// 3. Pengolahan Gambar Logo ke Base64 agar Dompdf aman dari masalah path
		$logoPath = FCPATH . 'assets/logo/logo-smesco-hera-2-small.png';
		$logoBase64 = (file_exists($logoPath)) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

		// 4. Susun Payload Data untuk Sisi View Template Cetak
		$data = [
			'invoice'     => $invoice,
			'logo_base64' => $logoBase64
		];

		// 5. Muat Library Wrapper Pdfgenerator
		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		// 6. Render Output HTML Terisolasi
		$html = $this->load->view('pages/asuransi/invoice/print_pdf', $data, true);

		// 7. Tembak Generator Eksekusi Dompdf (Kertas A4 Portrait)
		$filename = 'Invoice-Tagihan-' . str_replace('/', '-', $invoice['invoice_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	/**
	 * Memproses Pengisian Kuitansi Pembayaran Kas Masuk (POST)
	 * Dilengkapi Proteksi Anti-Fraud & Perhitungan Saldo Sisa Otomatis
	 */
	public function pay()
	{
		// GEMBOK KASIR: Hanya role Finance dan Superadmin yang boleh mencatat uang masuk
		$this->requireRole(['superadmin', 'finance']);

		// 1. Jalankan Validasi Dasar Form Inputan Kuitansi
		$this->form_validation->set_rules('invoice_id', 'ID Invoice Tagihan', 'required|numeric');
		$this->form_validation->set_rules('payment_date', 'Tanggal Setor Transfer', 'required');
		$this->form_validation->set_rules('amount_paid', 'Nominal Uang Masuk', 'required');
		$this->form_validation->set_rules('bank_reference', 'Nomor Referensi Bank', 'required|max_length[255]');

		$invoiceId = (int) $this->input->post('invoice_id', true);

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/invoice/view/' . $invoiceId);
		}

		// 2. Tarik Data Invoice Terkait untuk Validasi Keamanan Cabang
		$invoice = $this->invoice_m->getById($invoiceId);
		if (!$invoice || $invoice['status'] === 'paid') {
			$this->session->set_flashdata('error', 'Gagal! Dokumen tagihan tidak valid atau sudah berstatus LUNAS.');
			redirect('asuransi/invoice');
		}

		// Isolasi Wilayah Kantor Cabang
		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $invoice['branch_id']) {
			$this->accessDenied();
		}

		// 3. AMANKAN MATEMATIKA PIUTANG BERJALAN (BACKEND GUARD)
		$this->load->model('Payment_model', 'payment_m');
		$outstandingBefore = $this->payment_m->getInvoiceOutstanding($invoiceId);

		// Bersihkan format masking titik ribuan dari input rupiah form
		$amountPaid = (float) str_replace(['.', ','], '', $this->input->post('amount_paid', true));

		// BENTENG PENGAMAN 1: Cegah input angka nol atau minus
		if ($amountPaid <= 0) {
			$this->session->set_flashdata('error', 'Gagal! Nominal uang masuk wajib di atas IDR 0,00.');
			redirect('asuransi/invoice/view/' . $invoiceId);
		}

		// BENTENG PENGAMAN 2: Cegah Over-Payment (Kelebihan Bayar)
		// Kita beri toleransi selisih pembulatan 1 rupiah murni desimal float
		if (($amountPaid - $outstandingBefore) > 1.00) {
			$this->session->set_flashdata('error', 'Ditolak Akuntansi! Nominal transfer (IDR ' . number_format($amountPaid, 0, ',', '.') . ') melebihi sisa piutang berjalan yang tertinggal (IDR ' . number_format($outstandingBefore, 0, ',', '.') . ').');
			redirect('asuransi/invoice/view/' . $invoiceId);
		}

		// 4. GENERATE NOMOR URUT KUITANSI RESMI (RECEIPT NO)
		$this->load->model('User_model');
		$branches = $this->User_model->getBranches();
		$branchCode = 'HQ';
		foreach ($branches as $b) {
			if ($b['id'] == $invoice['branch_id']) {
				$branchCode = $b['code'];
				break;
			}
		}
		$paymentNo = $this->payment_m->generatePaymentNumber($branchCode);

		// 5. BUNGKUS PAYLOAD KUITANSI PENERIMAAN KAS
		$paymentPayload = [
			'invoice_id'        => $invoiceId,
			'payment_no'        => $paymentNo,
			'payment_date'      => $this->input->post('payment_date', true),
			'amount_paid'       => $amountPaid,
			'bank_reference'    => $this->input->post('bank_reference', true),
			'bank_account_info' => $this->input->post('bank_account_info', true) ?: null,
			'created_by'        => $this->authUser['id']
		];

		// 6. LEMPAR KE DATABASE TRANSACTION MODEL UNTUK MUTASI STATUS OTOMATIS
		if ($this->payment_m->processPaymentTransaction($paymentPayload, $outstandingBefore)) {
			$this->audit('payment', 'create', $this->db->insert_id(), [], $paymentPayload, 'Mencatat kuitansi kas masuk nomor resmi: ' . $paymentNo . ' untuk pelunasan Invoice ID: ' . $invoiceId);
			$this->session->set_flashdata('success', 'Sip, Bro! Kuitansi pembayaran resmi nomor <strong>' . $paymentNo . '</strong> sukses dicatat. Status tagihan diperbarui.');
		} else {
			$this->session->set_flashdata('error', 'Terjadi kesalahan internal pada sistem kalkulasi akuntansi database.');
		}

		redirect('asuransi/invoice/view/' . $invoiceId);
	}
}
