<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Placing extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		// Seluruh staf operasional internal berhak melihat list pengajuan risiko
		$this->requireRole(['superadmin', 'underwriter', 'marketing', 'finance']);

		$this->load->model('Placing_model', 'placing_m');
		$this->load->model('Client_model', 'client_m');
		$this->load->library(['form_validation', 'pdfgenerator']);
		$this->load->helper('app_bds');
	}

	/**
	 * Menampilkan List Utama Daftar Placing Slip
	 */
	public function index()
	{
		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(3)) ? (int) $this->uri->segment(3) : 0;
		$perPage = 10;

		// Ambil batasan kantor cabang user yang login saat ini (Branch Isolation Guard)
		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows        = $this->placing_m->countData($search, $branchScope);
		$data['placings'] = $this->placing_m->getData($perPage, $offset, $search, $branchScope);
		$data['pagination'] = _pagination('placing/index', $totalRows, $perPage, 3);

		$data['offset']    = $offset;
		$data['search']    = $search;
		$data['title'] = 'Placing Slip (Pengajuan Risiko)';

		$this->loadView('pages/asuransi/placing/index', $data);
	}

	/**
	 * Menampilkan Form Pembuatan Placing Slip Baru (GET)
	 * SAKTI FIX: Membuka akses untuk role Marketing & Menyuntikkan Master Data Proteksi
	 */
	public function create()
	{
		// Marketing resmi diizinkan menginput draf penutupan awal dari lapangan
		$this->requireRole(['superadmin', 'underwriter', 'marketing']);

		$branchScope = $this->authUser['branch_id'] ?? null;

		// 1. Client
		$data['clients'] = $this->client_m->getData(
			100,
			0,
			null,
			$branchScope
		);

		// 2. Master data
		$data['insurers'] = $this->db
			->where('is_active', 1)
			->order_by('name', 'ASC')
			->get('insurers')
			->result_array();

		// Jaminan utama + calon perluasan
		// Semuanya tetap berasal dari master type_of_covers
		$data['type_of_covers'] = $this->db
			->where('is_active', 1)
			->order_by('name', 'ASC')
			->get('type_of_covers')
			->result_array();

		$data['occupancies'] = $this->db
			->order_by('code', 'ASC')
			->get('master_occupancies')
			->result_array();

		$data['marketings'] = $this->db
			->select('id, nama')
			->get_where('users', [
				'status'    => 1,
				'id_cabang' => $branchScope
			])
			->result_array();

		$data['title'] = 'Buat Placing Slip Baru';

		$this->loadView('pages/asuransi/placing/create', $data);
	}

	/**
	 * Memproses Penyimpanan Form Data Induk & Multi-Item Aset (POST)
	 * SAKTI FIX: Validasi diperketat untuk mencocokkan ID Master Data
	 */
	public function store()
	{
		// SINKRONISASI GEMBOK: Izinkan marketing melakukan post simpan data
		$this->requireRole(['superadmin', 'underwriter', 'marketing']);

		// 1. Jalankan Aturan Validasi Form Data Induk
		$this->form_validation->set_rules('client_id', 'Nama Klien/Nasabah', 'required|numeric');
		$this->form_validation->set_rules('type_of_cover_id', 'Jenis Jaminan Asuransi', 'required|numeric');
		$this->form_validation->set_rules('insured_period', 'Periode Pertanggungan', 'required|in_list[periode,tba]');

		if ($this->input->post('insured_period', true) === 'periode') {
			$this->form_validation->set_rules('period_start', 'Tanggal Mulai', 'required');
			$this->form_validation->set_rules('period_end', 'Tanggal Berakhir', 'required');
		}
		$this->form_validation->set_rules('insurer_id', 'Perusahaan Asuransi Partner', 'required|numeric');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/placing/create');
		}

		// 2. Verifikasi Data Nasabah & Cabang
		$clientId = (int) $this->input->post('client_id', true);
		$client   = $this->client_m->getById($clientId);

		if (!$client) {
			$this->session->set_flashdata('error', 'Data Nasabah tidak ditemukan.');
			redirect('asuransi/placing/create');
		}

		$branchId = $this->authUser['branch_id'] ?? $client['branch_id'];

		// Tarik Kode Cabang untuk generator nomor otomatis pialang
		$this->load->model('User_model');
		$branches = $this->User_model->getBranches();
		$branchCode = 'HQ';
		foreach ($branches as $b) {
			if ($b['id'] == $branchId) {
				$branchCode = $b['code'];
				break;
			}
		}

		$placingNo = $this->placing_m->generatePlacingNumber($branchCode);

		// 3. TARIK IDENTITAS TEXT DATA MASTER (Sakti Anti-Redundansi Data)
		$insurerId = (int) $this->input->post('insurer_id', true);
		$coverId   = (int) $this->input->post('type_of_cover_id', true);

		$insurerRow = $this->db->where('id', $insurerId)->get('insurers')->row_array();
		$coverRow   = $this->db->where('id', $coverId)->get('type_of_covers')->row_array();

		if (!$insurerRow || !$coverRow) {
			$this->session->set_flashdata('error', 'Gagal! Pilihan Master Data Penanggung atau Produk tidak valid.');
			redirect('asuransi/placing/create');
		}

		// 4. TANGKAP DAN PARSING MULTI-ITEM ASET (ARRAY LOOPING)
		$inputItems = $this->input->post('items', true);
		if (empty($inputItems) || !is_array($inputItems)) {
			$this->session->set_flashdata('error', 'Gagal! Anda wajib memasukkan minimal 1 rincian item aset risiko.');
			redirect('asuransi/placing/create');
		}

		// 📌 STEP 1 BACKEND GUARD: Paksa extended_type_of_cover = NULL jika Fire/Property/PAR
		$coverNameUpper = strtoupper($coverRow['name']);
		$extendedCoverVal = $this->input->post('extended_type_of_cover', true) ?: null;

		if (strpos($coverNameUpper, 'FIRE') !== false || strpos($coverNameUpper, 'PROPERTY') !== false || strpos($coverNameUpper, 'PAR') !== false) {
			$extendedCoverVal = null;
		}

		$preparedItems = [];
		foreach ($inputItems as $item) {
			$rawSum = $item['sum_insured'];
			$currency = $this->input->post('currency', true);

			if ($currency === 'USD') {
				// Format USD (contoh: 1,250.50 -> 1250.50)
				$cleanSum = str_replace(',', '', $rawSum);
			} else {
				// Format IDR (contoh: 1.250,50 -> 1250.50)
				$cleanSum = str_replace('.', '', $rawSum);
				$cleanSum = str_replace(',', '.', $cleanSum);
			}

			$sumInsured = (float) $cleanSum;

			$preparedItems[] = [
				'occupancy_code'     => $item['occupancy_code'],
				'construction_class' => $item['construction_class'], // TANGKAP KOLOM KELAS KONSTRUKSI BARU (1/2/3)
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $sumInsured
			];
		}

		// 5. BUNGKUS PAYLOAD DATA TABEL INDUK placing_slips
		if ($this->input->post('insured_period', true) === 'tba') {
			$periodStart = null;
			$periodEnd   = null;
		} else {
			$periodStart = $this->input->post('period_start', true);
			$periodEnd   = $this->input->post('period_end', true);
		}

		$qqName = trim(
			(string) $this->input->post('insured_name_qq', true)
		);

		$qqAddress = trim(
			(string) $this->input->post('insured_address_qq', true)
		);

		$qqId = null;

		if ($qqName !== '') {
			$qqId = $this->placing_m->findOrCreateQq(
				(int) $branchId,
				(int) $clientId,
				$qqName,
				$qqAddress !== '' ? $qqAddress : null,
				(int) $this->authUser['id']
			);
		}

		$parentData = [
			'branch_id' => $branchId,
			'client_id' => $clientId,
			'qq_id' => $qqId,

			'marketing_id' => $this->input->post('marketing_id', true) ?: null,

			'insured_address_qq' => $qqAddress !== '' ? $qqAddress : null,

			'currency' => $this->input->post('currency', true) ?: 'IDR',

			'placing_no' => $placingNo,

			'type_of_cover' => $coverRow['name'],

			'extended_type_of_cover' => $this->input->post('extended_type_of_cover', true) ?: null,

			'clauses_extensions' => $this->input->post('clauses_extensions', true) ?: null,

			'insured_name_qq' => $qqName !== '' ? $qqName : null,

			'period_start' => $periodStart,
			'period_end' => $periodEnd,

			'insurer_name' => $insurerRow['name'],

			'status' => 'placed',

			'created_by' => $this->authUser['id'],

			'brokerage_fee_percentage' => (float) $this->input->post('brokerage_fee_percentage', true) ?: 20.00,
		];

		// 6. EKSEKUSI LEWAT DATABASE TRANSACTION MODEL
		$placingId = $this->placing_m->insertTransaction($parentData, $preparedItems);

		if ($placingId !== false) {
			$this->audit('placing', 'create', $placingId, [], $parentData, 'Menerbitkan draf placing slip nomor: ' . $placingNo);
			$this->session->set_flashdata('success', 'Placing Slip nomor <strong>' . $placingNo . '</strong> berhasil dikunci dan diajukan.');
			redirect('asuransi/placing/view/' . $placingId);
		} else {
			$this->session->set_flashdata('error', 'Terjadi kesalahan internal saat memproses transaksi database.');
			redirect('asuransi/placing/create');
		}
	}

	/**
	 * Menampilkan Lembar Detail Informasi Satu Dokumen Placing Slip (GET)
	 */
	public function view(int $id)
	{
		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('asuransi/placing');
		}

		$userBranchId = $this->authUser['branch_id'] ?? null;

		// Isolasi Akses Cabang Aman
		if ($userBranchId !== null && $userBranchId != $placing['branch_id']) {
			$this->accessDenied();
		}

		$data['placing']   = $placing;
		$data['title'] = 'Detail Placing Slip: ' . $placing['placing_no'];

		$this->loadView('pages/asuransi/placing/view', $data);
	}

	/**
	 * Menampilkan Form Edit Placing Slip (GET)
	 */
	public function edit(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter', 'marketing']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('asuransi/placing');
		}

		// 1. HARD GATE: Cek jika status sudah converted/quoted
		if ($placing['status'] === 'quoted') {
			$this->session->set_flashdata('error', 'Akses ditolak! Placing Slip yang sudah di-convert ke Quotation tidak dapat di-edit.');
			redirect('asuransi/placing/view/' . $id);
		}

		// 2. ISOLASI CABANG
		$branchScope = $this->authUser['branch_id'] ?? null;
		if ($branchScope !== null && $branchScope != $placing['branch_id']) {
			$this->accessDenied();
		}

		// 3. TARIK MASTER DATA
		$data['clients']        = $this->client_m->getData(100, 0, null, $branchScope);
		$data['insurers']       = $this->db->where('is_active', 1)->get('insurers')->result_array();
		$data['type_of_covers'] = $this->db->where('is_active', 1)->get('type_of_covers')->result_array();
		$data['occupancies']    = $this->db->order_by('code', 'ASC')->get('master_occupancies')->result_array();
		$data['marketings']     = $this->db->select('id, nama')->get_where('users', ['status' => 1, 'id_cabang' => $branchScope])->result_array();

		$data['placing'] = $placing;
		$data['title']   = 'Edit Placing Slip: ' . $placing['placing_no'];

		$this->loadView('pages/asuransi/placing/edit', $data);
	}

	/**
	 * Memproses Pembaruan Data Placing Slip (POST)
	 */
	public function update(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter', 'marketing']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('asuransi/placing');
		}

		// 1. HARD GATE
		if ($placing['status'] === 'quoted') {
			$this->session->set_flashdata('error', 'Akses ditolak! Placing Slip yang sudah di-convert ke Quotation tidak dapat di-edit.');
			redirect('asuransi/placing/view/' . $id);
		}

		// 2. ISOLASI CABANG
		$branchScope = $this->authUser['branch_id'] ?? null;
		if ($branchScope !== null && $branchScope != $placing['branch_id']) {
			$this->accessDenied();
		}

		// 3. VALIDASI FORM
		$this->form_validation->set_rules('client_id', 'Nama Klien/Nasabah', 'required|numeric');
		$this->form_validation->set_rules('type_of_cover_id', 'Jenis Jaminan Asuransi', 'required|numeric');
		$this->form_validation->set_rules('insured_period', 'Periode Pertanggungan', 'required|in_list[periode,tba]');

		if ($this->input->post('insured_period', true) === 'periode') {
			$this->form_validation->set_rules('period_start', 'Tanggal Mulai', 'required');
			$this->form_validation->set_rules('period_end', 'Tanggal Berakhir', 'required');
		}
		$this->form_validation->set_rules('insurer_id', 'Perusahaan Asuransi Partner', 'required|numeric');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/placing/edit/' . $id);
		}

		// 4. VERIFIKASI DATA MASTER
		$clientId  = (int) $this->input->post('client_id', true);
		$insurerId = (int) $this->input->post('insurer_id', true);
		$coverId   = (int) $this->input->post('type_of_cover_id', true);

		$insurerRow = $this->db->where('id', $insurerId)->get('insurers')->row_array();
		$coverRow   = $this->db->where('id', $coverId)->get('type_of_covers')->row_array();

		if (!$insurerRow || !$coverRow) {
			$this->session->set_flashdata('error', 'Gagal! Pilihan Master Data Penanggung atau Produk tidak valid.');
			redirect('asuransi/placing/edit/' . $id);
		}

		// 5. PARSING MULTI-ITEM ASET
		$inputItems = $this->input->post('items', true);
		if (empty($inputItems) || !is_array($inputItems)) {
			$this->session->set_flashdata('error', 'Gagal! Anda wajib memasukkan minimal 1 rincian item aset risiko.');
			redirect('asuransi/placing/edit/' . $id);
		}

		$preparedItems = [];
		foreach ($inputItems as $item) {
			$sumInsured = (float) str_replace(['.', ','], '', $item['sum_insured']);

			$preparedItems[] = [
				'occupancy_code'     => $item['occupancy_code'],
				'construction_class' => $item['construction_class'],
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $sumInsured
			];
		}

		if ($this->input->post('insured_period', true) === 'tba') {
			$periodStart = null;
			$periodEnd   = null;
		} else {
			$periodStart = $this->input->post('period_start', true);
			$periodEnd   = $this->input->post('period_end', true);
		}

		$qqName = trim(
			(string) $this->input->post('insured_name_qq', true)
		);

		$qqAddress = trim(
			(string) $this->input->post('insured_address_qq', true)
		);

		$qqId = null;

		if ($qqName !== '') {
			$qqId = $this->placing_m->findOrCreateQq(
				(int) $branchScope,
				(int) $clientId,
				$qqName,
				$qqAddress !== '' ? $qqAddress : null,
				(int) $this->authUser['id']
			);
		}

		// 6. BUNGKUS PAYLOAD DATA INDUK
		$parentData = [
			'client_id' => $clientId,
			'qq_id' => $qqId,

			'marketing_id' => $this->input->post('marketing_id', true) ?: null,

			'insured_address_qq' => $qqAddress !== '' ? $qqAddress : null,

			'currency' => $this->input->post('currency', true) ?: 'IDR',

			'type_of_cover' => $coverRow['name'],

			'extended_type_of_cover' => $this->input->post('extended_type_of_cover', true) ?: null,

			'clauses_extensions' => $this->input->post('clauses_extensions', true) ?: null,

			'insured_name_qq' => $qqName !== '' ? $qqName : null,

			'period_start' => $periodStart,
			'period_end' => $periodEnd,

			'insurer_name' => $insurerRow['name'],

			'updated_at' => date('Y-m-d H:i:s'),

			'brokerage_fee_percentage' => (float) $this->input->post('brokerage_fee_percentage', true) ?: 20.00,
		];

		// 7. EKSEKUSI DATABASE TRANSACTION
		$updated = $this->placing_m->updateTransaction($id, $parentData, $preparedItems);

		if ($updated) {
			$this->audit('placing', 'update', $id, $placing, $parentData, 'Memperbarui data Placing Slip nomor: ' . $placing['placing_no']);
			$this->session->set_flashdata('success', 'Placing Slip nomor <strong>' . $placing['placing_no'] . '</strong> berhasil diperbarui.');
			redirect('asuransi/placing/view/' . $id);
		} else {
			$this->session->set_flashdata('error', 'Terjadi kesalahan internal saat memproses pembaruan database.');
			redirect('asuransi/placing/edit/' . $id);
		}
	}

	public function save_clauses_and_print(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter', 'marketing', 'finance']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('asuransi/placing');
		}

		// Update teks klausul
		$clausesText = $this->input->post('clauses_extensions', false);
		$this->db->where('id', $id)->update('placing_slips', [
			'clauses_extensions' => $clausesText,
			'updated_at'         => date('Y-m-d H:i:s')
		]);

		// Populate rate_ojk dari master_occupancies
		if (!empty($placing['items'])) {
			foreach ($placing['items'] as &$item) {
				$occCode = $item['occupancy_code'];
				$cls     = !empty($item['construction_class']) ? $item['construction_class'] : 1;

				$occ = $this->db->get_where('master_occupancies', ['code' => $occCode])->row_array();
				if ($occ) {
					// Ambil batas bawah sesuai kelas konstruksi
					$rateKey = "rate_bawah_kelas_{$cls}";
					$item['rate_ojk'] = (float) ($occ[$rateKey] ?? 0);
				} else {
					$item['rate_ojk'] = 0.0000;
				}
			}
			unset($item); // break reference
		}

		$data['placing'] = $placing;
		$data['quotation'] = $this->db->where('placing_slip_id', $id)->get('quotations')->row_array();

		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$html = $this->load->view('pages/asuransi/placing/print_pdf', $data, true);

		$filename = 'Placing-Slip-' . str_replace('/', '-', $data['placing']['placing_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	/**
	 * Mengunduh / Mencetak Dokumen Resmi Placing Slip ke Format PDF
	 */
	public function print_pdf(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter', 'marketing', 'finance']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('asuransi/placing');
		}

		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $placing['branch_id']) {
			$this->accessDenied();
		}

		$data['placing'] = $placing;

		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$html = $this->load->view('pages/asuransi/placing/print_pdf', $data, true);

		$filename = 'Placing-Slip-' . str_replace('/', '-', $placing['placing_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	public function print_word(int $id)
	{
		// 1. Validasi Akses Pengguna
		$this->requireRole(['superadmin', 'finance', 'marketing']);

		// 2. Tarik data utama dari database
		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data berkas tidak ditemukan.');
			redirect('asuransi/placing');
		}

		// echo '<pre>';
		// print_r($placing);
		// echo '</pre>';
		// exit;
		// Tarik data sindikasi/konsorsium asuransi jika ada
		$sindikasiInsurers = $this->db->get_where('quotation_insurers', ['quotation_id' => $placing['id']])->result_array();

		try {
			// 3. Inisialisasi Template Processor ke file master .docx
			$templatePath = FCPATH . 'assets/templates/template_placing.docx';
			// $templateProcessor = new TemplateProcessor($templatePath);
			$templateProcessor = new \PhpOffice\PhpWord\TemplateProcessor($templatePath);

			// var_dump($templateProcessor->getVariables());
			// var_dump(file_exists($templatePath));
			// var_dump(filesize($templatePath));
			// exit;

			// 4. Injeksi Data String Tunggal ke Template
			$templateProcessor->setValue('placing_no', $placing['placing_no']);
			$templateProcessor->setValue('client_name', $placing['client_name']);
			$templateProcessor->setValue('type_of_cover', $placing['type_of_cover']);
			$templateProcessor->setValue('period_start', date('d-m-Y', strtotime($placing['period_start'])));
			$templateProcessor->setValue('period_end', date('d-m-Y', strtotime($placing['period_end'])));

			// 5. [OPSIONAL] Logika Looping Baris Tabel Dinamis (Untuk Co-Insurance/Sindikasi)
			// Jika di template Word lu ada tabel konsorsium, buat baris pertamanya berisi variabel:
			// ${ins.nama_maskapai} | ${ins.porsi_share} | ${ins.nominal_premi}
			if (!empty($sindikasiInsurers)) {
				$replacements = [];
				foreach ($sindikasiInsurers as $ins) {
					$replacements[] = [
						'ins.nama_maskapai' => $ins['insurer_name'],
						'ins.porsi_share'   => number_format($ins['share_percentage'], 2) . '%',
						'ins.nominal_premi' => 'IDR ' . number_format($ins['premium_share_amount'], 2, ',', '.')
					];
				}
				// Perintah sakti PHPWord untuk kloning baris tabel otomatis
				$templateProcessor->cloneRowAndSetValues('ins.nama_maskapai', $replacements);
			}

			// 6. Set Header HTTP agar Otomatis Terunduh (.docx Asli)
			$filename = "Placing_Slip_" . str_replace('/', '_', $placing['placing_no']) . ".docx";

			// BENTENG PENGAMAN: Bersihkan buffer output PHP agar tidak ada karakter liar/spasi yang ikut masuk
			if (ob_get_contents()) {
				ob_end_clean();
			}

			header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Cache-Control: max-age=0');
			header('Pragma: public');

			// Lempar output langsung ke browser
			$templateProcessor->saveAs('php://output');
			exit;
		} catch (\Exception $e) {
			log_message('error', 'Gagal cetak Word: ' . $e->getMessage());
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem saat meng-generate dokumen Word.');
			redirect('asuransi/placing/view/' . $id);
		}
	}

	/**
	 * Menampilkan Halaman Input Rate Persetujuan Asuransi (GET)
	 * SAKTI FIX: Menyuntikkan Aturan Matriks Batas Tarif OJK
	 */
	public function approve_rate(int $id)
	{
		// Gembok Akses: Hanya Underwriter dan Superadmin yang boleh melakukan approval rate
		$this->requireRole(['superadmin', 'underwriter']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('placing');
		}

		// Validasi Status: Berkas harus berstatus 'placed'
		if ($placing['status'] !== 'placed') {
			$this->session->set_flashdata('error', 'Gagal! Berkas ini sudah diproses atau dibatalkan.');
			redirect('placing/view/' . $id);
		}

		// SAKTI FIX: Tarik item menggunakan fungsi audit kepatuhan (join master_occupancies)
		$data['items'] = $this->placing_m->getItemsForCompliance($id);

		$data['placing']   = $placing;
		$data['pageTitle'] = 'Input Approved Rate: ' . $placing['placing_no'];

		$this->loadView('pages/asuransi/placing/approve', $data);
	}

	/**
	 * Memproses Perubahan Status Menjadi Approved & Melempar Data Rate via Session (POST)
	 * SAKTI FIX: Proteksi Ganda Batas Suku Premi Hukum OJK di Sisi Backend
	 */
	/**
	 * Memproses Perubahan Status Menjadi Approved, Menyimpan Rate per Item, 
	 * dan Menghitung Parameter Finansial Otomatis
	 */
	public function approve_process(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data tidak ditemukan.');
			redirect('asuransi/placing');
		}

		$ratesInput = $this->input->post('rates', true);
		if (empty($ratesInput) || !is_array($ratesInput)) {
			$this->session->set_flashdata('error', 'Gagal! Suku premi (rate %) wajib diisi.');
			redirect('asuransi/placing/approve_rate/' . $id);
			exit;
		}

		$typeOfCoverUpper = strtoupper($placing['type_of_cover'] ?? '');
		$isFireProduct    = (strpos($typeOfCoverUpper, 'FIRE') !== false || strpos($typeOfCoverUpper, 'PROPERTY') !== false || strpos($typeOfCoverUpper, 'PAR') !== false);

		// 1. Validasi Batas Rate SEOJK (Khusus Produk FIRE / PROPERTY / PAR)
		if ($isFireProduct) {
			$complianceItems = $this->placing_m->getItemsForCompliance($id);
			foreach ($complianceItems as $item) {
				$idItem = $item['id'];
				$rateRiilInput = (float) ($ratesInput[$idItem] ?? 0);

				$cls = $item['construction_class'];
				$minLimit = (float) $item["rate_bawah_kelas_{$cls}"];
				$maxLimit = (float) $item["rate_atas_kelas_{$cls}"];

				if ($rateRiilInput < $minLimit || $rateRiilInput > $maxLimit) {
					$this->session->set_flashdata('error', 'DITOLAK SISTEM HUKUM OJK! Suku premi produk FIRE untuk kode okupasi ' . $item['occupancy_code'] . ' senilai ' . $rateRiilInput . '% melanggar batas regulasi SEOJK 2017 (' . $minLimit . '% - ' . $maxLimit . '%).');
					redirect('asuransi/placing/approve_rate/' . $id);
					exit;
				}
			}
		}

		// 2. HITUNG OTOMATIS RATE PER ITEM & TOTAL FINANSIAL
		$this->db->trans_start();

		$totalTsi          = 0;
		$totalPremiumGross = 0;
		$items             = $this->db->get_where('placing_items', ['placing_slip_id' => $id])->result_array();

		foreach ($items as $it) {
			$rateVal   = (float) ($ratesInput[$it['id']] ?? 0);
			$itemGross = ($it['sum_insured'] * $rateVal) / 100;

			// Simpan rate % yang disetujui ke masing-masing item
			$this->db->where('id', $it['id'])->update('placing_items', ['rate_percentage' => $rateVal]);

			$totalTsi          += (float)$it['sum_insured'];
			$totalPremiumGross += $itemGross;
		}

		// 3. TANGKAP INPUT PARAMETER FINANSIAL
		$brokeragePct = (float) $this->input->post('brokerage_fee_percentage', true) ?: 15.00;
		$policyCost   = (float) str_replace(['.', ','], '', $this->input->post('policy_cost', true) ?: 0);
		$stampDuty    = (float) str_replace(['.', ','], '', $this->input->post('stamp_duty', true) ?: 0);

		$totalAmount  = $totalPremiumGross + $policyCost + $stampDuty;

		// 4. UPDATE STATUS & SIMPAN KALKULASI KE TABEL PLACING_SLIPS
		$updatePayload = [
			'status'                   => 'approved',
			'brokerage_fee_percentage' => $brokeragePct,
			'total_sum_insured'        => $totalTsi,
			'total_premium_gross'      => $totalPremiumGross,
			'policy_cost'              => $policyCost,
			'stamp_duty'               => $stampDuty,
			'total_amount'             => $totalAmount,
			'updated_at'               => date('Y-m-d H:i:s')
		];

		$this->db->where('id', $id)->update('placing_slips', $updatePayload);

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem saat memperbarui status & kalkulasi berkas.');
			redirect('asuransi/placing/approve_rate/' . $id);
		} else {
			$this->session->set_userdata('approved_rates_' . $id, $ratesInput);
			$this->audit('placing', 'update', $id, $placing, $updatePayload, 'Menyetujui rate & kalkulasi finansial untuk nomor berkas: ' . $placing['placing_no']);
			$this->session->set_flashdata('success', 'Suku premi & parameter komisi berhasil disahkan. Berkas siap dikonversi menjadi Quotation!');
			redirect('asuransi/placing/view/' . $id);
		}
	}
}
