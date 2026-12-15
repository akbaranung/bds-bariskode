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
		$this->load->model('Ojk_tariff_model', 'ojk_m');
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

		$data['extension_types'] = $this->placing_m->getExtensionTypes();
		$data['indemnity_types'] = $this->placing_m->getIndemnityTypes();
		$data['regions'] = $this->ojk_m->getRegionsForForm();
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

		// 📌 STEP 1 BACKEND GUARD: Paksa extended_type_of_cover = NULL untuk jaminan berbasis properti (flag requires_occupancy)
		$extendedCoverVal = $this->input->post('extended_type_of_cover', true) ?: null;

		if (!empty($coverRow['requires_occupancy'])) {
			$extendedCoverVal = null;
		}

		// Kode okupasi & kelas konstruksi: wajib untuk Fire/Property/PAR, opsional untuk produk lain
		$isPropertyCover = !empty($coverRow['requires_occupancy']) || ($coverRow['tariff_scheme'] ?? 'none') === 'earthquake';

		// Tarif OJK gempa bumi: skema jenis asuransi + apakah ada perluasan bertarif gempa bumi
		$tariffScheme   = (string) ($coverRow['tariff_scheme'] ?? 'none');
		$eqNeeds        = $this->eqFieldNeeds($tariffScheme, $this->input->post('extensions', true));

		// Kurs acuan USD: untuk pita nilai OJK (deductible & minimum hari BI) pada harta benda bila mata uang bukan USD
		$usdRate = null;
		if ($eqNeeds['class'] && (string) ($this->input->post('currency', true) ?: 'IDR') !== 'USD') {
			$usdRate = (float) $this->input->post('usd_rate');
			if ($usdRate <= 0) {
				$this->session->set_flashdata('error', 'Gagal! Isi Kurs Acuan USD (IDR per 1 USD) untuk menentukan pita nilai pertanggungan OJK.');
				redirect('asuransi/placing/create');
				exit;
			}
		}
		$motorCoverType = null;
		if ($tariffScheme === 'motor') {
			$motorCoverType = $this->input->post('motor_cover_type', true);
			if (!in_array($motorCoverType, ['comprehensive', 'tlo'], true)) {
				$this->session->set_flashdata('error', 'Gagal! Pilih jenis pertanggungan kendaraan (Comprehensive atau Total Loss Only).');
				redirect('asuransi/placing/create');
				exit;
			}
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

			$codes = $this->normalizeItemCodes($item, $isPropertyCover);
			if ($codes === false) {
				redirect('asuransi/placing/create');
				exit;
			}

			$itemNo = ($itemNo ?? 0) + 1;
			$eq     = $this->normalizeEqFields($item, $codes, $eqNeeds, $itemNo);
			if ($eq === false) {
				redirect('asuransi/placing/create');
				exit;
			}

			$preparedItems[] = [
				'occupancy_code'     => $codes['occupancy_code'],
				'construction_class' => $codes['construction_class'],
				'region_id'          => $eq['region_id'],
				'eq_floors'          => $eq['eq_floors'],
				'eq_structure'       => $eq['eq_structure'],
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $sumInsured
			];
		}

		// 4b. PERLUASAN JAMINAN (rate baru diisi saat approve rate)
		$preparedExtensions = $this->parseExtensionsInput(
			$this->input->post('extensions', true),
			(string) ($this->input->post('currency', true) ?: 'IDR')
		);
		if ($preparedExtensions === null) {
			redirect('asuransi/placing/create');
			exit;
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
			'requires_occupancy' => !empty($coverRow['requires_occupancy']) ? 1 : 0, // salinan flag jaminan saat dokumen dibuat
			'tariff_scheme'      => $tariffScheme,       // salinan skema tarif OJK saat dokumen dibuat
			'motor_cover_type'   => $motorCoverType,
			'usd_rate'           => $usdRate,            // kurs acuan USD (pita nilai OJK)

			'extended_type_of_cover' => $extendedCoverVal,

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
		$placingId = $this->placing_m->insertTransaction($parentData, $preparedItems, $preparedExtensions);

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
		$data['eq_terms']  = $this->ojk_m->earthquakeTerms($placing, $placing['items'] ?? [], $placing['extensions'] ?? []);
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

		$data['extension_types'] = $this->placing_m->getExtensionTypes(array_column($placing['extensions'] ?? [], 'master_extension_id'));
		$data['indemnity_types'] = $this->placing_m->getIndemnityTypes(array_column($placing['extensions'] ?? [], 'indemnity_id'));
		$data['regions'] = $this->ojk_m->getRegionsForForm();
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

		// Kode okupasi & kelas konstruksi: wajib untuk Fire/Property/PAR, opsional untuk produk lain
		$isPropertyCover = !empty($coverRow['requires_occupancy']) || ($coverRow['tariff_scheme'] ?? 'none') === 'earthquake';

		// Tarif OJK gempa bumi: skema jenis asuransi + apakah ada perluasan bertarif gempa bumi
		$tariffScheme   = (string) ($coverRow['tariff_scheme'] ?? 'none');
		$eqNeeds        = $this->eqFieldNeeds($tariffScheme, $this->input->post('extensions', true));

		// Kurs acuan USD: untuk pita nilai OJK (deductible & minimum hari BI) pada harta benda bila mata uang bukan USD
		$usdRate = null;
		if ($eqNeeds['class'] && (string) ($this->input->post('currency', true) ?: 'IDR') !== 'USD') {
			$usdRate = (float) $this->input->post('usd_rate');
			if ($usdRate <= 0) {
				$this->session->set_flashdata('error', 'Gagal! Isi Kurs Acuan USD (IDR per 1 USD) untuk menentukan pita nilai pertanggungan OJK.');
				redirect('asuransi/placing/edit/' . $id);
				exit;
			}
		}
		$motorCoverType = null;
		if ($tariffScheme === 'motor') {
			$motorCoverType = $this->input->post('motor_cover_type', true);
			if (!in_array($motorCoverType, ['comprehensive', 'tlo'], true)) {
				$this->session->set_flashdata('error', 'Gagal! Pilih jenis pertanggungan kendaraan (Comprehensive atau Total Loss Only).');
				redirect('asuransi/placing/edit/' . $id);
				exit;
			}
		}
		$extendedCoverVal = $isPropertyCover ? null : ($this->input->post('extended_type_of_cover', true) ?: null);

		$preparedItems = [];
		foreach ($inputItems as $item) {
			$sumInsured = (float) str_replace(['.', ','], '', $item['sum_insured']);

			$codes = $this->normalizeItemCodes($item, $isPropertyCover);
			if ($codes === false) {
				redirect('asuransi/placing/edit/' . $id);
				exit;
			}

			$itemNo = ($itemNo ?? 0) + 1;
			$eq     = $this->normalizeEqFields($item, $codes, $eqNeeds, $itemNo);
			if ($eq === false) {
				redirect('asuransi/placing/edit/' . $id);
				exit;
			}

			$preparedItems[] = [
				'occupancy_code'     => $codes['occupancy_code'],
				'construction_class' => $codes['construction_class'],
				'region_id'          => $eq['region_id'],
				'eq_floors'          => $eq['eq_floors'],
				'eq_structure'       => $eq['eq_structure'],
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

		// 5b. PERLUASAN JAMINAN
		$preparedExtensions = $this->parseExtensionsInput(
			$this->input->post('extensions', true),
			(string) ($this->input->post('currency', true) ?: 'IDR'),
			array_column($this->placing_m->getExtensions($id), 'master_extension_id'),
			array_column($this->placing_m->getExtensions($id), 'indemnity_id')
		);
		if ($preparedExtensions === null) {
			redirect('asuransi/placing/edit/' . $id);
			exit;
		}

		// 6. BUNGKUS PAYLOAD DATA INDUK
		$parentData = [
			'client_id' => $clientId,
			'qq_id' => $qqId,

			'marketing_id' => $this->input->post('marketing_id', true) ?: null,

			'insured_address_qq' => $qqAddress !== '' ? $qqAddress : null,

			'currency' => $this->input->post('currency', true) ?: 'IDR',

			'type_of_cover' => $coverRow['name'],
			'requires_occupancy' => !empty($coverRow['requires_occupancy']) ? 1 : 0, // salinan flag jaminan saat dokumen dibuat
			'tariff_scheme'      => $tariffScheme,       // salinan skema tarif OJK saat dokumen dibuat
			'motor_cover_type'   => $motorCoverType,
			'usd_rate'           => $usdRate,            // kurs acuan USD (pita nilai OJK)

			'extended_type_of_cover' => $extendedCoverVal,

			'clauses_extensions' => $this->input->post('clauses_extensions', true) ?: null,

			'insured_name_qq' => $qqName !== '' ? $qqName : null,

			'period_start' => $periodStart,
			'period_end' => $periodEnd,

			'insurer_name' => $insurerRow['name'],

			'updated_at' => date('Y-m-d H:i:s'),

			'brokerage_fee_percentage' => (float) $this->input->post('brokerage_fee_percentage', true) ?: 20.00,
		];

		// 6b. RESET APPROVAL: mengubah placing yang sudah disetujui membatalkan persetujuan rate.
		// Status kembali 'placed' agar underwriter mengesahkan ulang rate (item & perluasan)
		// dan angka finansial lama tidak tersisa sebagai data basi.
		$approvalReset = ($placing['status'] === 'approved');
		if ($approvalReset) {
			$newTsi = 0;
			foreach ($preparedItems as $pi) {
				$newTsi += $pi['sum_insured'];
			}
			$parentData['status']              = 'placed';
			$parentData['total_sum_insured']   = $newTsi;
			$parentData['total_premium_gross'] = 0;
			$parentData['total_amount']        = 0;
			$parentData['ojk_override_reason'] = null;
			$parentData['ojk_override_by']     = null;
			$parentData['ojk_override_at']     = null;
			$this->session->unset_userdata('approved_rates_' . $id);
		}

		// 7. EKSEKUSI DATABASE TRANSACTION
		$updated = $this->placing_m->updateTransaction($id, $parentData, $preparedItems, $preparedExtensions);

		if ($updated) {
			$this->audit('placing', 'update', $id, $placing, $parentData, 'Memperbarui data Placing Slip nomor: ' . $placing['placing_no']);
			if ($approvalReset) {
				$this->session->set_flashdata('success', 'Placing Slip nomor <strong>' . $placing['placing_no'] . '</strong> berhasil diperbarui. Status kembali ke <strong>Diajukan</strong>, rate perlu disahkan ulang oleh underwriter.');
			} else {
				$this->session->set_flashdata('success', 'Placing Slip nomor <strong>' . $placing['placing_no'] . '</strong> berhasil diperbarui.');
			}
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

				$occ = !empty($occCode) ? $this->db->get_where('master_occupancies', ['code' => $occCode])->row_array() : null;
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
		$data['eq_terms'] = $this->ojk_m->earthquakeTerms($placing, $placing['items'] ?? [], $placing['extensions'] ?? []);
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
		$data['eq_terms'] = $this->ojk_m->earthquakeTerms($placing, $placing['items'] ?? [], $placing['extensions'] ?? []);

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
		$data['extensions'] = $placing['extensions'] ?? [];
		$data['placing']   = $placing;
		$data['ojk']       = $this->ojk_m->expectedForPlacing($placing, $data['items'], $data['extensions']);
		$data['title'] = 'Input Approved Rate: ' . $placing['placing_no'];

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

		$isFireProduct = (($placing['tariff_scheme'] ?? 'none') === 'fire'); // skema tarif OJK 'fire' (batas per okupasi)

		// 1. Validasi Batas Rate SEOJK (Khusus Produk FIRE / PROPERTY / PAR)
		if ($isFireProduct) {
			$complianceItems = $this->placing_m->getItemsForCompliance($id);
			foreach ($complianceItems as $item) {
				$idItem = $item['id'];
				$rateRiilInput = (float) ($ratesInput[$idItem] ?? 0);

				$cls = $item['construction_class'];
				if (empty($cls)) {
					continue; // item tanpa kelas konstruksi tidak punya batas tarif OJK
				}
				$minLimit = (float) $item["rate_bawah_kelas_{$cls}"];
				$maxLimit = (float) $item["rate_atas_kelas_{$cls}"];

				if ($rateRiilInput < ($minLimit - 0.0000001) || $rateRiilInput > ($maxLimit + 0.0000001)) {
					$this->session->set_flashdata('error', 'DITOLAK SISTEM HUKUM OJK! Suku premi produk FIRE untuk kode okupasi ' . $item['occupancy_code'] . ' senilai ' . format_rate_display($rateRiilInput) . '% melanggar batas regulasi SEOJK 2017 (' . format_rate_display($minLimit) . '% - ' . format_rate_display($maxLimit) . '%).');
					redirect('asuransi/placing/approve_rate/' . $id);
					exit;
				}
			}
		}

		// 1b. VALIDASI RATE PERLUASAN (wajib diisi untuk setiap perluasan; tidak ada batas OJK)
		$extRatesInput = $this->input->post('ext_rates', true);
		$extRatesInput = is_array($extRatesInput) ? $extRatesInput : [];
		$extCovers = $this->db->select('e.id, e.name, e.custom_value, e.indemnity_id, e.indemnity_factor_1, e.indemnity_factor_2, COALESCE(m.is_accumulated, 0) AS is_accumulated, m.tariff_type')
			->from('placing_extensions e')
			->join('master_extensions m', 'm.id = e.master_extension_id', 'left')
			->where('e.placing_slip_id', $id)
			->get()->result_array();

		foreach ($extCovers as $c) {
			if (!empty($c['is_accumulated'])) {
				if (empty($c['indemnity_id'])) {
					$this->session->set_flashdata('error', 'Perluasan [' . $c['name'] . '] belum memiliki pilihan Indemnity. Edit placing terlebih dahulu.');
					redirect('asuransi/placing/approve_rate/' . $id);
					exit;
				}
				continue; // rate BI dihitung otomatis (akumulasi), tidak diinput
			}
			$raw = $extRatesInput[$c['id']] ?? '';
			if ($raw === '' || !is_numeric($raw) || (float) $raw < 0) {
				$this->session->set_flashdata('error', 'Rate perluasan [' . $c['name'] . '] wajib diisi dengan angka 0 atau lebih.');
				redirect('asuransi/placing/approve_rate/' . $id);
				exit;
			}
		}

		// 1c. VALIDASI TARIF OJK GEMPA BUMI (jenis asuransi Gempa Bumi / perluasan bertarif gempa bumi)
		$expectedOjk = $this->ojk_m->expectedForPlacing($placing, $this->placing_m->getItemsForCompliance($id), $extCovers);
		$itemRatesIn = [];
		foreach ($ratesInput as $k => $v) {
			$itemRatesIn[(int) $k] = (float) $v;
		}
		$extRatesChk = [];
		foreach ($extCovers as $c) {
			if (empty($c['is_accumulated'])) {
				$extRatesChk[] = ['name' => $c['name'], 'rate' => (float) ($extRatesInput[$c['id']] ?? 0), 'tariff_type' => $c['tariff_type'] ?? null];
			}
		}
		$ojkViolations     = $this->ojk_m->validateRates($expectedOjk, $itemRatesIn, $extRatesChk);
		$ojkOverrideReason = trim((string) $this->input->post('ojk_override_reason', true));
		$ojkOverride       = !empty($this->input->post('ojk_override')) && $ojkOverrideReason !== '';

		if (!empty($ojkViolations) && !$ojkOverride) {
			$this->session->set_flashdata('error', 'DITOLAK SISTEM HUKUM OJK! ' . implode(' ', $ojkViolations)
				. ' Bila ini pengecualian yang sah (mis. TSI di atas USD 1 miliar / tarif Market), centang pengecualian dan isi alasannya.');
			redirect('asuransi/placing/approve_rate/' . $id);
			exit;
		}

		// 2. HITUNG OTOMATIS RATE PER ITEM & TOTAL FINANSIAL
		$this->db->trans_start();

		$totalTsi          = 0;
		$totalPremiumGross = 0;
		$itemRateSum       = 0.0; // jumlah approved rate semua item (dipakai rate BI)
		$items             = $this->db->get_where('placing_items', ['placing_slip_id' => $id])->result_array();

		foreach ($items as $it) {
			$rateVal   = (float) ($ratesInput[$it['id']] ?? 0);
			$itemGross = ($it['sum_insured'] * $rateVal) / 100;

			// Simpan rate % yang disetujui ke masing-masing item
			$this->db->where('id', $it['id'])->update('placing_items', ['rate_percentage' => $rateVal]);

			$totalTsi          += (float)$it['sum_insured'];
			$totalPremiumGross += $itemGross;
			$itemRateSum       += $rateVal;
		}

		// 2b. PREMI PERLUASAN: simpan rate, basis & premi per perluasan, lalu tambahkan ke gross premium
		// Rate Business Interruption = jumlah approved rate SEMUA item + rate seluruh perluasan lain (dihitung server, input dari browser diabaikan)
		$accumulatedRate = $itemRateSum;
		foreach ($extCovers as $c) {
			if (empty($c['is_accumulated'])) {
				$accumulatedRate += (float) $extRatesInput[$c['id']];
			}
		}
		$accumulatedRate = round($accumulatedRate, 9);

		$totalExtPremium = 0;
		foreach ($extCovers as $c) {
			$rate   = !empty($c['is_accumulated'])
				? $accumulatedRate
				: (float) $extRatesInput[$c['id']];
			$custom = (float) ($c['custom_value'] ?? 0);
			$base   = $custom > 0 ? $custom : $totalTsi;

			// Pengali indemnity hanya untuk perluasan akumulasi (BI): basis x rate% x (pengali 1 / 100) x (pengali 2 / 100)
			$factor  = !empty($c['is_accumulated'])
				? ((float) ($c['indemnity_factor_1'] ?? 100) / 100) * ((float) ($c['indemnity_factor_2'] ?? 100) / 100)
				: 1.0;
			$premium = round($base * $rate / 100 * $factor, 2);

			$this->db->where('id', $c['id'])->update('placing_extensions', [
				'rate_percentage' => $rate,
				'base_value'      => $base,
				'premium_amount'  => $premium,
			]);
			$totalExtPremium += $premium;
		}
		$totalPremiumGross += $totalExtPremium;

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

		// Pengecualian tarif OJK: hanya dicatat bila memang ada pelanggaran yang dikecualikan
		if (!empty($ojkViolations) && $ojkOverride) {
			$updatePayload['ojk_override_reason'] = $ojkOverrideReason;
			$updatePayload['ojk_override_by']     = $this->authUser['id'] ?? null;
			$updatePayload['ojk_override_at']     = date('Y-m-d H:i:s');
		} else {
			$updatePayload['ojk_override_reason'] = null;
			$updatePayload['ojk_override_by']     = null;
			$updatePayload['ojk_override_at']     = null;
		}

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

	/**
	 * Parse angka sesuai format form (IDR: 1.250,50 | USD: 1,250.50)
	 */
	private function parseMoney($raw, string $currency): float
	{
		$raw = trim((string) $raw);
		if ($raw === '') {
			return 0.0;
		}
		if ($currency === 'USD') {
			$clean = str_replace(',', '', $raw);
		} else {
			$clean = str_replace('.', '', $raw);
			$clean = str_replace(',', '.', $clean);
		}
		return (float) $clean;
	}

	/**
	 * Parse & validasi input perluasan dari form placing.
	 * Setiap baris: master_extension_id (dari master, dikelola admin) + nilai custom opsional.
	 * Perluasan bertanda akumulasi (BI) WAJIB memilih Indemnity dari master.
	 * Nama, label & pengali diambil dari master di server, bukan dari browser.
	 *
	 * @param array $allowedInactiveIds          id master perluasan nonaktif yang boleh tetap dipakai (yang sudah ada di placing ini)
	 * @param array $allowedInactiveIndemnityIds id master indemnity nonaktif yang boleh tetap dipakai
	 * @return array|null array terstruktur, atau null bila tidak valid (flashdata error sudah di-set)
	 */
	private function parseExtensionsInput($input, string $currency, array $allowedInactiveIds = [], array $allowedInactiveIndemnityIds = []): ?array
	{
		$result = [];
		if (empty($input) || !is_array($input)) {
			return $result;
		}

		$masters     = $this->placing_m->getExtensionTypesByIds(array_column($input, 'master_extension_id'));
		$indemnities = $this->placing_m->getIndemnityTypesByIds(array_column($input, 'indemnity_id'));
		$allowedInactiveIds          = array_map('intval', $allowedInactiveIds);
		$allowedInactiveIndemnityIds = array_map('intval', array_filter($allowedInactiveIndemnityIds));

		foreach ($input as $ext) {
			$mid       = (int) ($ext['master_extension_id'] ?? 0);
			$customRaw = trim((string) ($ext['custom_value'] ?? ''));

			if ($mid === 0) {
				if ($customRaw !== '') {
					$this->session->set_flashdata('error', 'Gagal! Ada nilai custom perluasan yang belum dipilih jenis perluasannya.');
					return null;
				}
				continue;
			}

			$master = $masters[$mid] ?? null;
			if (!$master || (!(int) $master['is_active'] && !in_array($mid, $allowedInactiveIds, true))) {
				$this->session->set_flashdata('error', 'Gagal! Jenis perluasan yang dipilih tidak valid atau sudah dinonaktifkan.');
				return null;
			}

			$custom = $this->parseMoney($customRaw, $currency);
			if ($custom < 0) {
				$this->session->set_flashdata('error', 'Gagal! Nilai custom perluasan [' . $master['name'] . '] tidak boleh negatif.');
				return null;
			}

			// Indemnity hanya untuk perluasan akumulasi (BI); baris lain mengabaikannya
			$indemnity = null;
			if (!empty($master['is_accumulated'])) {
				$iid       = (int) ($ext['indemnity_id'] ?? 0);
				$indemnity = $indemnities[$iid] ?? null;
				if (!$indemnity || (!(int) $indemnity['is_active'] && !in_array($iid, $allowedInactiveIndemnityIds, true))) {
					$this->session->set_flashdata('error', 'Gagal! Perluasan [' . $master['name'] . '] wajib memilih Indemnity yang valid.');
					return null;
				}
			}

			$result[] = [
				'master_extension_id' => $mid,
				'name'                => $master['name'],
				'custom_value'        => $custom > 0 ? $custom : null,
				'indemnity_id'        => $indemnity ? (int) $indemnity['id'] : null,
				'indemnity_label'     => $indemnity ? $indemnity['name'] : null,
				'indemnity_factor_1'  => $indemnity ? (float) $indemnity['factor_1'] : null,
				'indemnity_factor_2'  => $indemnity ? (float) $indemnity['factor_2'] : null,
			];
		}

		return $result;
	}

	/**
	 * Normalisasi kode okupasi & kelas konstruksi satu item.
	 * Mengembalikan ['occupancy_code' => ?string, 'construction_class' => ?string],
	 * atau false bila tidak valid (flashdata error sudah di-set).
	 */
	private function normalizeItemCodes(array $item, bool $isProperty)
	{
		$occ = trim((string) ($item['occupancy_code'] ?? ''));
		$cls = trim((string) ($item['construction_class'] ?? ''));

		if ($isProperty && ($occ === '' || $cls === '')) {
			$this->session->set_flashdata('error', 'Gagal! Kode Okupasi dan Kelas Konstruksi wajib diisi untuk produk Fire / Property / PAR.');
			return false;
		}
		if ($cls !== '' && !in_array($cls, ['1', '2', '3'], true)) {
			$this->session->set_flashdata('error', 'Gagal! Kelas Konstruksi tidak valid.');
			return false;
		}

		return [
			'occupancy_code'     => $occ !== '' ? $occ : null,
			'construction_class' => $cls !== '' ? $cls : null,
		];
	}

	/**
	 * Perlu data wilayah / konstruksi gempa bumi di form item?
	 * - wilayah  : skema 'earthquake', atau ada perluasan bertarif gempa bumi (polis harta benda maupun kendaraan)
	 * - konstruksi (struktur + lantai): hanya harta benda; kendaraan bermotor cukup wilayah
	 */
	private function eqFieldNeeds(string $scheme, $postedExtensions): array
	{
		$hasEqExt = false;
		if (is_array($postedExtensions) && !empty($postedExtensions)) {
			$masters = $this->placing_m->getExtensionTypesByIds(array_column($postedExtensions, 'master_extension_id'));
			foreach ($postedExtensions as $e) {
				$m = $masters[(int) ($e['master_extension_id'] ?? 0)] ?? null;
				if ($m && ($m['tariff_type'] ?? null) === 'earthquake') {
					$hasEqExt = true;
					break;
				}
			}
		}

		return [
			'region' => ($scheme === 'earthquake') || $hasEqExt,
			'class'  => ($scheme === 'earthquake') || ($hasEqExt && $scheme !== 'motor'),
		];
	}

	/**
	 * Normalisasi data wilayah & konstruksi gempa bumi satu item.
	 * Mengembalikan ['region_id', 'eq_floors', 'eq_structure'] atau false bila tidak valid (flashdata error di-set).
	 */
	private function normalizeEqFields(array $item, array $codes, array $needs, int $n)
	{
		$out      = ['region_id' => null, 'eq_floors' => null, 'eq_structure' => null];
		$regionId = (int) ($item['region_id'] ?? 0);

		if ($needs['region'] && $regionId === 0) {
			$this->session->set_flashdata('error', "Gagal! Item #{$n}: pilih Provinsi dan Kab/Kota (wajib untuk tarif gempa bumi OJK).");
			return false;
		}
		if ($regionId > 0) {
			if (empty($this->ojk_m->getRegionsByIds([$regionId]))) {
				$this->session->set_flashdata('error', "Gagal! Item #{$n}: wilayah yang dipilih tidak valid.");
				return false;
			}
			$out['region_id'] = $regionId;
		}

		if ($needs['class']) {
			$structure = (string) ($item['eq_structure'] ?? '');
			if (!in_array($structure, ['steel_wood_rc', 'others'], true)) {
				$this->session->set_flashdata('error', "Gagal! Item #{$n}: pilih jenis konstruksi (Steel/Wood/RC atau Others) untuk tarif gempa bumi OJK.");
				return false;
			}
			$out['eq_structure'] = $structure;

			$isDwelling = (($codes['occupancy_code'] ?? '') === '2976');
			$floors     = (int) ($item['eq_floors'] ?? 0);
			if ($structure === 'steel_wood_rc' && !$isDwelling && ($floors < 1 || $floors > 200)) {
				$this->session->set_flashdata('error', "Gagal! Item #{$n}: isi jumlah lantai (termasuk basement) untuk konstruksi Steel/Wood/RC.");
				return false;
			}
			$out['eq_floors'] = ($floors >= 1 && $floors <= 200) ? $floors : null;
		}

		return $out;
	}
}
