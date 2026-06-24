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
		// GEMBOK BARU: Marketing resmi diizinkan menginput draf penutupan awal dari lapangan
		$this->requireRole(['superadmin', 'underwriter', 'marketing']);

		$branchScope = $this->authUser['branch_id'] ?? null;

		// 1. Tarik data klien aktif milik cabang terkait
		$data['clients'] = $this->client_m->getData(100, 0, null, $branchScope);

		// 2. INJEKSI MASTER DATA: Ganti input teks bebas dengan drop-down berbasis database
		// Catatan: Pastikan nama tabel/model disesuaikan dengan skema master milikmu di Laragon
		$data['insurers']       = $this->db->where('is_active', 1)->get('insurers')->result_array();
		$data['type_of_covers'] = $this->db->where('is_active', 1)->get('type_of_covers')->result_array();
		$data['occupancies']    = $this->db->order_by('code', 'ASC')->get('master_occupancies')->result_array();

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

		$preparedItems = [];
		foreach ($inputItems as $item) {
			$sumInsured = (float) str_replace(['.', ','], '', $item['sum_insured']);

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

		$parentData = [
			'branch_id'       => $branchId,
			'client_id'       => $clientId,
			'placing_no'      => $placingNo,
			'type_of_cover'   => $coverRow['name'], // Tetap simpan string name agar tidak merusak hilir view lama
			'insured_name_qq' => $this->input->post('insured_name_qq', true) ?: null,
			'period_start'    => $periodStart,
			'period_end'      => $periodEnd,
			'insurer_name'    => $insurerRow['name'], // Tetap simpan string name demi keamanan integrasi PDF hilir
			'status'          => 'placed',
			'created_by'      => $this->authUser['id']
		];

		// 6. EKSEKUSI LEWAT DATABASE TRANSACTION MODEL
		if ($this->placing_m->insertTransaction($parentData, $preparedItems)) {
			$this->audit('placing', 'create', $this->db->insert_id(), [], $parentData, 'Menerbitkan draf placing slip nomor: ' . $placingNo);
			$this->session->set_flashdata('success', 'Placing Slip nomor <strong>' . $placingNo . '</strong> berhasil dikunci dan diajukan.');
			redirect('asuransi/placing');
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
			redirect('placing');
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
	 * Mengunduh / Mencetak Dokumen Resmi Placing Slip ke Format PDF
	 */
	public function print_pdf(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter', 'marketing', 'finance']);

		$placing = $this->placing_m->getById($id);
		if (!$placing) {
			$this->session->set_flashdata('error', 'Data Placing Slip tidak ditemukan.');
			redirect('placing');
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
		}

		// AMANKAN BACKEND GERBANG HUKUM: Cross-check data input vs data master asli OJK
		$complianceItems = $this->placing_m->getItemsForCompliance($id);
		foreach ($complianceItems as $item) {
			$idItem = $item['id'];
			$rateRiilInput = (float) ($ratesInput[$idItem] ?? 0);

			$cls = $item['construction_class'];
			$minLimit = (float) $item["rate_bawah_kelas_{$cls}"];
			$maxLimit = (float) $item["rate_atas_kelas_{$cls}"];

			if ($rateRiilInput < $minLimit || $rateRiilInput > $maxLimit) {
				$this->session->set_flashdata('error', 'DITOLAK SISTEM HUKUM! Suku premi untuk kode okupasi ' . $item['occupancy_code'] . ' senilai ' . $rateRiilInput . '% melanggar batas regulasi SEOJK 2017 (' . $minLimit . '% - ' . $maxLimit . '%).');
				redirect('asuransi/placing/approve_rate/' . $id);
				exit;
			}
		}

		// Jika lolos semua pemeriksaan kepatuhan, barulah status diupdate dan disimpan ke session
		if ($this->placing_m->updateStatus($id, 'approved')) {
			$this->session->set_userdata('approved_rates_' . $id, $ratesInput);

			$this->audit('placing', 'update', $id, $placing, ['status' => 'approved'], 'Menyetujui rate premi asuransi sesuai aturan OJK untuk nomor berkas: ' . $placing['placing_no']);
			$this->session->set_flashdata('success', 'Suku premi dari perusahaan asuransi berhasil diverifikasi sesuai standar regulasi OJK. Berkas siap dikonversi menjadi Quotation.');
			redirect('asuransi/placing/view/' . $id);
		} else {
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem saat memperbarui status berkas.');
			redirect('asuransi/placing/approve_rate/' . $id);
		}
	}
}
