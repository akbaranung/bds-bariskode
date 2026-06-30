<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Quotation  extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		// Seluruh role operasional boleh masuk untuk melihat list penawaran
		$this->requireRole(['superadmin', 'marketing', 'underwriter', 'finance']);

		$this->load->model('Quotation_model', 'quote_m');
		$this->load->model('Client_model', 'client_m');
		$this->load->library('form_validation');
		$this->load->helper('app_bds');
	}

	/**
	 * Menampilkan List Utama Slip Penawaran (Quotation)
	 */
	public function index()
	{
		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(3)) ? (int) $this->uri->segment(3) : 0;
		$perPage = 10;

		// Ambil batasan kantor cabang user yang login saat ini (Branch Isolation Guard)
		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows          = $this->quote_m->countData($search, $branchScope);
		$data['quotations'] = $this->quote_m->getData($perPage, $offset, $search, $branchScope);
		$data['pagination'] = _pagination('quotation/index', $totalRows, $perPage, 3);

		$data['offset']    = $offset;
		$data['search']    = $search;
		$data['title'] = 'Quotation Slip (Penawaran)';

		$this->loadView('pages/asuransi/quotation/index', $data);
	}

	/**
	 * Menampilkan Form Pembuatan Halaman Quotation Baru (GET)
	 */
	public function create()
	{
		exit;
		// Gembok aksi: Hanya superadmin dan marketing yang boleh menginput data baru
		$this->requireRole(['superadmin', 'marketing']);

		$branchScope = $this->authUser['branch_id'] ?? null;

		// Tarik data klien yang berhak diakses oleh cabang marketing terkait
		$data['clients']   = $this->client_m->getData(100, 0, null, $branchScope);
		$data['title'] = 'Buat Quotation Baru';

		$this->loadView('app/pages/quotation/create', $data);
	}

	/**
	 * Memproses Pengiriman Form dan Logika Matematika Kalkulator Finansial (POST)
	 * Sudah disesuaikan dengan Legal Flow & Akses Underwriter
	 */
	public function store()
	{
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		// 1. FORM VALIDATION STANDAR SECARA KETAT
		$this->form_validation->set_rules('placing_slip_id', 'ID Placing Slip', 'required|integer');
		$this->form_validation->set_rules('payment_method', 'Metode Pembayaran', 'required|in_list[tempo,installment]');
		$this->form_validation->set_rules('validity_days', 'Batas Penawaran', 'required|integer|greater_than');
		$this->form_validation->set_rules('payment_method_days', 'Batas Bayar', 'required|integer|greater_than');
		$this->form_validation->set_rules('brokerage_fee_percentage', 'Suku Komisi Pialang', 'required|numeric');
		$this->form_validation->set_rules('discount_mode', 'Mode Diskon', 'required|in_list[percentage,nominal]');

		if ($this->form_validation->run() === FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect($_SERVER['HTTP_REFERER']);
			exit;
		}

		// 2. TARIK DATA RUJUKAN PLACING SLIP HULU
		$this->load->model('Placing_model', 'placing_m');
		$placingSlipId = (int) $this->input->post('placing_slip_id', true);
		$placing       = $this->placing_m->getById($placingSlipId);

		if (!$placing || $placing['status'] !== 'approved') {
			$this->session->set_flashdata('error', 'Gagal! Berkas rujukan Placing Slip tidak valid atau belum disetujui tarif preminya.');
			redirect('asuransi/quotation');
			exit;
		}

		// 3. TANGKAP PARAMETER FINANSIAL INPUTAN FROM VIEW TINYDASH
		$itemsInput        = $this->input->post('items');
		$paymentMethod     = $this->input->post('payment_method', true);
		$brokerageFeePct   = (float) $this->input->post('brokerage_fee_percentage', true);
		$discountMode      = $this->input->post('discount_mode', true) === 'nominal' ? 'nominal' : 'percentage';
		$discountNominalIn = (float) $this->input->post('discount_nominal', true);
		$discountPctIn     = (float) $this->input->post('discount_percentage', true);
		$isCutsBrokerage   = $this->input->post('is_discount_cuts_brokerage', true) ? 1 : 0;

		$policyCost        = (float) str_replace('.', '', $this->input->post('policy_cost', true));
		$stampDuty         = (float) str_replace('.', '', $this->input->post('stamp_duty', true));

		// 4. REKALKULASI MATRIKS ITEM PREMI & DOUBLE LOCK GUARD REGULASI OJK
		$totalSumInsured    = 0;
		$totalPremiumGross  = 0;
		$preparedItems      = [];

		$complianceItems   = $this->placing_m->getItemsForCompliance($placingSlipId);
		$complianceIndexed = array_column($complianceItems, null, 'id');

		if (!empty($itemsInput)) {
			foreach ($itemsInput as $itemId => $formItem) {
				if (!isset($complianceIndexed[$itemId])) continue;

				$comp           = $complianceIndexed[$itemId];
				$ratePercentage = (float) $formItem['rate_percentage'];

				// Validasi Kepatuhan Hukum Batas Regulasi SEOJK 2017 di Layer Backend
				$cls      = $comp['construction_class'];
				$minLimit = (float) $comp["rate_bawah_kelas_{$cls}"];
				$maxLimit = (float) $comp["rate_atas_kelas_{$cls}"];

				if ($ratePercentage > 0 && ($ratePercentage < $minLimit || $ratePercentage > $maxLimit)) {
					$this->session->set_flashdata('error', "Gagal Simpan! Suku premi item [{$comp['occupancy_code']}] senilai {$ratePercentage}% melanggar aturan OJK ({$minLimit}% - {$maxLimit}%).");
					redirect($_SERVER['HTTP_REFERER']);
					exit;
				}

				$sumInsured    = (float) $comp['sum_insured'];
				$premiumAmount = ($sumInsured * $ratePercentage) / 100;

				$totalSumInsured   += $sumInsured;
				$totalPremiumGross += $premiumAmount;

				$preparedItems[] = [
					'occupancy_code'   => $comp['occupancy_code'],
					'interest_insured' => $comp['interest_insured'],
					'risk_location'    => $comp['risk_location'],
					'sum_insured'      => $sumInsured,
					'rate_percentage'  => $ratePercentage,
					'premium_amount'   => $premiumAmount
				];
			}
		}

		// 5. HITUNG NOMINAL DISKON & KOMISI NETT KANTOR (FINANCIAL REVISI ENGINE)
		if ($discountMode === 'nominal') {
			// Source of truth: nominal langsung dari user
			$discountNominal = $discountNominalIn;

			// GUARD: nominal tidak boleh lebih besar dari gross premium (pakai epsilon tolerance utk floating point)
			if ($discountNominal > $totalPremiumGross + 0.01) {
				$this->session->set_flashdata('error', 'Gagal Simpan! Nominal diskon (Rp ' . number_format($discountNominal, 0, ',', '.') . ') tidak boleh melebihi Gross Premium (Rp ' . number_format($totalPremiumGross, 0, ',', '.') . ').');
				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			// Hitung balik persentase utk konsistensi reporting, guard div by zero
			$discountPct = $totalPremiumGross > 0
				? ($discountNominal / $totalPremiumGross) * 100
				: 0;
		} else {
			$discountPct     = $discountPctIn;
			$discountNominal = ($totalPremiumGross * $discountPct) / 100;
		}

		// Rumus komisi nett kantor — WAJIB dihitung sebelum dipakai di $parentData
		$brokerageGross     = ($totalPremiumGross * $brokerageFeePct) / 100;
		$brokerageNetAmount = $brokerageGross;
		if ($isCutsBrokerage === 1) {
			$brokerageNetAmount = $brokerageGross - $discountNominal;
		}

		$totalAmount = ($totalPremiumGross - $discountNominal) + $policyCost + $stampDuty;

		// 6. DETEKSI & PROSES TRANSAKSI SAKTI CO-INSURANCE / SINDIKASI
		$finalInsurerName      = $placing['insurer_name'];
		$sindikasiInput        = $this->input->post('sindikasi');
		$preparedSindikasiData = [];

		if (strpos(strtoupper($placing['insurer_name']), 'FIRST CLASS') !== FALSE) {
			if (empty($sindikasiInput)) {
				$this->session->set_flashdata('error', 'Gagal Simpan! Untuk First Class Insurance, Anda wajib menentukan susunan anggota asuransi sindikasi.');
				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			// Validasi Akumulasi Share Wajib Tepat 100% di Sisi Backend
			$totalShareCheck = 0;
			foreach ($sindikasiInput as $row) {
				$totalShareCheck += (float) $row['share_percentage'];
			}

			if (abs($totalShareCheck - 100) > 0.01) {
				$this->session->set_flashdata('error', "Gagal Simpan! Akumulasi porsi share sindikasi adalah {$totalShareCheck}%. Wajib tepat 100.00%.");
				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			// Loop data sindikasi & cari siapa yang ditunjuk sebagai LEAD INSURER
			foreach ($sindikasiInput as $row) {
				$insId         = (int) $row['insurer_id'];
				$insurerMaster = $this->db->get_where('insurers', ['id' => $insId])->row_array();
				if (!$insurerMaster) continue;

				$sharePct  = (float) $row['share_percentage'];
				$shareType = $row['type'] === 'lead' ? 'lead' : 'member';

				// Alokasi porsi nominal rupiah premi untuk masing-masing perusahaan rekanan
				$premiumShareAmount = ($totalPremiumGross * $sharePct) / 100;

				if ($shareType === 'lead') {
					$finalInsurerName = $insurerMaster['name']; // OVERWRITE FIRST CLASS MENJADI NAMA KAPTEN (LEAD INSURER)
				}

				$preparedSindikasiData[] = [
					'insurer_id'           => $insId,
					'insurer_name'         => $insurerMaster['name'],
					'type'                 => $shareType,
					'share_percentage'     => $sharePct,
					'premium_share_amount' => $premiumShareAmount
				];
			}
		}

		// 7. GENERATE NOMOR URUT DOKUMEN BARU
		$this->load->model('User_model');
		$branches   = $this->User_model->getBranches();
		$branchCode = 'HQ';
		foreach ($branches as $b) {
			if ($b['id'] == $this->authUser['branch_id']) {
				$branchCode = $b['code'];
				break;
			}
		}
		$quotationNo = $this->quote_m->generateQuotationNumber($branchCode);

		// 8. PACKING BUNDLE DATA UNTUK MASTER TABLE QUOTATIONS
		$parentData = [
			'branch_id'                  => $this->authUser['branch_id'],
			'client_id'                  => (int) $this->input->post('client_id', true),
			'placing_slip_id'            => $placingSlipId,
			'quotation_no'                => $quotationNo,
			'type_of_cover'               => $placing['type_of_cover'],
			'insured_name_qq'             => $placing['insured_name_qq'],
			'period_start'                => $this->input->post('period_start', true),
			'period_end'                  => $this->input->post('period_end', true),
			'payment_method'              => $paymentMethod,
			'validity_days'               => (int) $this->input->post('validity_days', true),
			'payment_method_days'         => (int) $this->input->post('payment_method_days', true),
			'insurer_name'                => $finalInsurerName,
			'insurer_share_percentage'    => 100.0000,
			'total_sum_insured'           => $totalSumInsured,
			'total_premium_gross'         => $totalPremiumGross,
			'discount_mode'               => $discountMode,
			'discount_percentage'         => $discountPct,
			'discount_nominal'            => $discountNominal,
			'is_discount_cuts_brokerage'  => $isCutsBrokerage,
			'brokerage_fee_percentage'    => $brokerageFeePct,
			'brokerage_fee_amount'        => $brokerageNetAmount,
			'policy_cost'                 => $policyCost,
			'stamp_duty'                  => $stampDuty,
			'others_cost'                 => 0.00,
			'total_amount'                => $totalAmount,
			'status'                      => 'quoted',
			'created_by'                  => $this->authUser['id']
		];

		// 9. BUNGKUS PAYLOAD ANGGOTA CICILAN (JIKA MODE INSTALLMENT)
		$preparedInstallments = [];
		if ($paymentMethod === 'installment') {
			$installmentsInput = $this->input->post('installments');
			if (!empty($installmentsInput)) {
				foreach ($installmentsInput as $term) {
					$pct = (float) $term['percentage'];
					$preparedInstallments[] = [
						'term_number' => count($preparedInstallments) + 1,
						'percentage'  => $pct,
						'due_date'    => $term['due_date'],
						'amount'      => ($totalAmount * $pct) / 100
					];
				}
			}
		}

		// 10. EKSEKUSI DATA TRANSACTION LOCKING ATOMIC MATRIX
		$this->db->trans_start();

		// Simpan master quotation
		$this->db->insert('quotations', $parentData);
		$quotationId = $this->db->insert_id();

		// Simpan sub-item aset asuransi
		foreach ($preparedItems as &$item) {
			$item['quotation_id'] = $quotationId;
		}
		if (!empty($preparedItems)) {
			$this->db->insert_batch('quotation_items', $preparedItems);
		}

		// Simpan draf pecahan cicilan
		if (!empty($preparedInstallments)) {
			foreach ($preparedInstallments as &$inst) {
				$inst['quotation_id'] = $quotationId;
			}
			$this->db->insert_batch('quotation_installments', $preparedInstallments);
		}

		// Simpan pembagian persentase sindikasi asuransi rekanan
		if (!empty($preparedSindikasiData)) {
			foreach ($preparedSindikasiData as &$sind) {
				$sind['quotation_id'] = $quotationId;
			}
			$this->db->insert_batch('quotation_insurers', $preparedSindikasiData);
		}

		// Kunci status Placing Slip hulu menjadi 'quoted' biar aman dari manipulasi ganda
		$this->placing_m->updateStatus($placingSlipId, 'quoted');

		$this->db->trans_complete();

		// 11. RESPONSE DAN REDIRECT HANDLING
		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem internal saat memproses penyimpanan data Quotation.');
			redirect($_SERVER['HTTP_REFERER']);
		} else {
			$this->audit('quotation', 'create', $quotationId, [], $parentData, 'Berhasil menerbitkan berkas dokumen penawaran resmi nomor: ' . $quotationNo);
			$this->session->set_flashdata('success', "Sukses! Dokumen Quotation nomor {$quotationNo} berhasil diterbitkan.");
			redirect('asuransi/quotation');
		}
	}

	/**
	 * Melihat Review Lembar Rincian Detail Slip Penawaran (GET View Detail)
	 */
	public function view(int $id)
	{
		$quotation = $this->quote_m->getById($id);
		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data slip tidak ditemukan.');
			redirect('asuransi/quotation');
			exit;
		}

		$userBranchId = $this->authUser['branch_id'] ?? null;

		// Isolasi Akses Cabang Aman (Branch Isolation Guard)
		if ($userBranchId !== null && $userBranchId != $quotation['branch_id']) {
			$this->accessDenied();
			exit;
		}

		// 1. SAKTI FIX: Ambil data sub-item aset asuransi milik quotation terkait
		$data['items'] = $this->db->get_where('quotation_items', ['quotation_id' => $id])->result_array();

		// 2. SAKTI FIX: Ambil data draf pecahan termin cicilan jika ada
		$data['installments'] = $this->db->get_where('quotation_installments', ['quotation_id' => $id])->result_array();

		// 3. SAKTI FIX SINDICATION TRAIL: Ambil data pecahan sindikasi penanggung jika terdaftar
		$data['sindikasi_insurers'] = $this->db->get_where('quotation_insurers', ['quotation_id' => $id])->result_array();

		// 4. ANTI EROR BACKEND LOCK: Inject creator_username secara aman jika query getById tidak me-join nama pembuat
		if (!isset($quotation['creator_username'])) {
			$creator = $this->db->select('username')->get_where('users', ['id' => $quotation['created_by']])->row_array();
			$quotation['creator_username'] = $creator ? $creator['username'] : 'System Administrator';
		}

		$data['quote'] = $quotation;
		$data['title'] = 'Detail Penawaran: ' . $quotation['quotation_no'];

		$this->loadView('pages/asuransi/quotation/view', $data);
	}

	/**
	 * Menangkap Data Placing Slip untuk Dikonversi Menjadi Draft Quotation (GET)
	 * Mengikuti regulasi disiplin data Legal Flow
	 */
	public function convert_from_placing(int $placingId)
	{
		// Gembok Akses: Hanya superadmin, marketing, dan underwriter yang boleh mengonversi berkas
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		// 1. Tarik data asli hulu dari model placing
		$this->load->model('Placing_model', 'placing_m');
		$placing = $this->placing_m->getById($placingId);

		if (!$placing || $placing['status'] !== 'approved') {
			$this->session->set_flashdata('error', 'Gagal! Berkas Placing Slip belum disetujui tarif preminya atau tidak valid.');
			redirect('asuransi/placing');
		}

		// SAKTI FIX BACKEND: Ambil item menggunakan fungsi compliance yang sudah me-load matriks batas tarif OJK
		$complianceItems = $this->placing_m->getItemsForCompliance($placingId);

		// 2. Tarik simpanan data suku rate % sementara yang kita kunci di session kemarin
		$savedRates = $this->session->userdata('approved_rates_' . $placingId);
		// if (empty($savedRates)) {
		// 	$this->session->set_flashdata('error', 'Gagal! Draf data suku premi (rate %) kedaluwarsa. Silakan lakukan proses re-approve.');
		// 	redirect('asuransi/placing/view/' . $placingId);
		// }

		// 3. Rekonstruksi array item aset: Gabungkan data sum_insured dengan suku rate dan limit batas OJK
		$mappedItems = [];
		foreach ($complianceItems as $item) {
			// Ambil pasangan angka rate % berdasarkan ID item_placing terkait
			$ratePercentage = isset($savedRates[$item['id']]) ? (float) $savedRates[$item['id']] : 0.0000;

			// Ambil batas OJK secara dinamis berdasarkan kelas konstruksi hulu aset
			$cls = $item['construction_class'];
			$minLimit = (float) $item["rate_bawah_kelas_{$cls}"];
			$maxLimit = (float) $item["rate_atas_kelas_{$cls}"];

			$mappedItems[] = [
				'id'                 => $item['id'], // Menyediakan key 'id' untuk form input array name
				'occupancy_code'     => $item['occupancy_code'],
				'ojk_description'    => $item['ojk_description'], // Menyediakan key 'ojk_description'
				'construction_class' => $cls,
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $item['sum_insured'],
				'rate_percentage'    => $ratePercentage,
				'min_limit'          => $minLimit, // Menyediakan key 'min_limit'
				'max_limit'          => $maxLimit  // Menyediakan key 'max_limit'
			];
		}

		// 4. Kirim data matang ke form view khusus pembuatan Quotation baru
		$data['placing']   = $placing;
		$data['items']     = $mappedItems;
		$data['title'] = 'Konversi Berkas ke Quotation Slip';

		// echo '<pre>';
		// print_r($data);
		// echo '</pre>';
		// exit;

		$this->loadView('pages/asuransi/quotation/create_from_placing', $data);
	}

	/**
	 * Mengunduh / Mencetak Dokumen Resmi Quotation Slip ke Format PDF
	 * Mengikuti standar implementasi aman Base64 Image & Error Handling
	 */
	public function print_pdf(int $id)
	{
		// Gembok Keamanan Peran Operasional
		$this->requireRole(['superadmin', 'marketing', 'underwriter', 'finance']);

		// 1. Tarik Data Utama dari Model
		$quotation = $this->quote_m->getById($id);

		if (!$quotation) {
			show_404();
			return;
		}

		// 2. Isolasi Akses Wilayah Kantor Cabang
		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $quotation['branch_id']) {
			$this->accessDenied();
			return;
		}

		// 3. Pengolahan Komponen Gambar Logo ke Base64 (Aman untuk Dompdf)
		$logoPath = FCPATH . 'assets/logo/logo-smesco-hera-2-small.png';
		$logoBase64 = (file_exists($logoPath)) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

		// 4. SAKTI FIX BUNDLE: Tarik data sub-item dan sindikasi untuk pasokan cetak PDF
		$items = $this->db->get_where('quotation_items', ['quotation_id' => $id])->result_array();
		$sindikasiInsurers = $this->db->get_where('quotation_insurers', ['quotation_id' => $id])->result_array();

		// 5. Susun Payload Data untuk Sisi View Template Cetak
		$data = [
			'quote'              => $quotation,
			'items'              => $items,
			'sindikasi_insurers' => $sindikasiInsurers,
			'logo_base64'        => $logoBase64
		];

		// 6. Muat Library Wrapper Pdfgenerator
		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		// 7. Render Output HTML Terisolasi
		$html = $this->load->view('pages/asuransi/quotation/print_pdf', $data, true);

		// 8. Tembak Generator Eksekusi Dompdf (Kertas A4 Portrait)
		$filename = 'Quotation-Slip-' . str_replace('/', '-', $quotation['quotation_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	/**
	 * Mengubah Status Quotation Menjadi Confirmed (Nasabah Deal / Lampu Hijau)
	 * Gerbang pemicu utama agar Finance bisa menerbitkan Invoice
	 */
	public function confirm(int $id)
	{
		// Gembok Akses: Marketing, Underwriter, atau Superadmin yang boleh mengonfirmasi persetujuan klien
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		$quotation = $this->quote_m->getById($id);
		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data Quotation tidak ditemukan.');
			redirect('asuransi/quotation');
		}

		// Validasi Tahapan: Pastikan statusnya masih 'quoted' (belum pernah dikonfirmasi atau ditagih)
		if ($quotation['status'] !== 'quoted') {
			$this->session->set_flashdata('error', 'Gagal! Dokumen penawaran ini sudah berstatus ' . strtoupper($quotation['status']));
			redirect('asuransi/quotation/view/' . $id);
		}

		// Jalankan perintah update status ke database via Active Record
		$this->db->where('id', $id)->update('quotations', [
			'status'     => 'confirmed',
			'updated_at' => date('Y-m-d H:i:s')
		]);

		// Catat ke log audit sistem pialang
		$this->audit('quotation', 'update', $id, $quotation, ['status' => 'confirmed'], 'Mengubah status penawaran menjadi CONFIRMED (Deal Klien) untuk nomor: ' . $quotation['quotation_no']);

		$this->session->set_flashdata('success', 'Sip! Dokumen penawaran nomor <strong>' . $quotation['quotation_no'] . '</strong> telah dikonfirmasi deal oleh klien. Berkas telah dialihkan ke antrean tim Finance untuk penagihan.');
		redirect('asuransi/quotation/view/' . $id);
	}

	/**
	 * Memproses Pembatalan Quotation Slip dengan Dua Skenario Cerdas (POST)
	 * Opsi: 'revision' (Rollback ke Placing) atau 'void' (Mati Total)
	 */
	public function cancel_process(int $id)
	{
		// Gembok Akses: Hanya Underwriter dan Superadmin yang berhak membatalkan dokumen komersial
		$this->requireRole(['superadmin', 'underwriter']);

		$quotation = $this->quote_m->getById($id);
		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data Quotation tidak ditemukan.');
			redirect('asuransi/quotation');
		}

		// Validasi Keamanan: Berkas hanya bisa dibatalkan jika belum terbit Invoice (status masih 'quoted' atau 'confirmed')
		if (in_array($quotation['status'], ['invoiced', 'paid', 'cancelled', 'revised'])) {
			$this->session->set_flashdata('error', 'Gagal! Berkas sudah tidak bisa dibatalkan karena telah masuk fase penagihan Invoice atau sudah berstatus batal.');
			redirect('asuransi/quotation/view/' . $id);
		}

		// Run Validasi Form Input Alasan
		$this->form_validation->set_rules('cancel_reason_type', 'Tipe Pembatalan', 'required|in_list[revision,void]');
		$this->form_validation->set_rules('cancel_notes', 'Catatan Alasan Pembatalan', 'required|max_length[500]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/quotation/view/' . $id);
		}

		$reasonType = $this->input->post('cancel_reason_type', true);
		$cancelNotes = strtoupper($this->input->post('cancel_notes', true));
		$placingSlipId = (int) $quotation['placing_slip_id'];

		// Mulai Database Transaction Guard agar update data sinkron hulu-hilir
		$this->db->trans_start();

		if ($reasonType === 'revision') {
			// --- SKENARIO 1: BATAL KARENA REVISI (ROLLBACK) ---
			// Update tabel quotations menjadi 'revised'
			$this->db->where('id', $id)->update('quotations', [
				'status'             => 'revised',
				'cancel_reason_type' => 'revision',
				'cancel_notes'        => $cancelNotes,
				'updated_at'         => date('Y-m-d H:i:s')
			]);

			// TURUNKAN KELAS PLACING HULU MENJADI 'approved' AGAR BISA DI-CONVERT ULANG KAPAN SAJA
			$this->load->model('Placing_model', 'placing_m');
			$this->placing_m->updateStatus($placingSlipId, 'approved');

			$auditMsg = 'Membatalkan Quotation No: ' . $quotation['quotation_no'] . ' untuk REVISI SKEMA. Status Placing Hulu ID: ' . $placingSlipId . ' dikembalikan ke APPROVED.';
			$flashMsg = 'Dokumen Quotation berhasil diarsip untuk revisi. Status Placing hulu dikembalikan ke <strong>APPROVED</strong>, tombol konversi draf kini aktif kembali.';
		} else {
			// --- SKENARIO 2: BATAL MUTLAK (VOID TRANSACTION) ---
			// Update tabel quotations menjadi 'cancelled'
			$this->db->where('id', $id)->update('quotations', [
				'status'             => 'cancelled',
				'cancel_reason_type' => 'void',
				'cancel_notes'        => $cancelNotes,
				'updated_at'         => date('Y-m-d H:i:s')
			]);

			// KUNCI MATI JUGA PLACING HULU MENJADI 'cancelled'
			$this->load->model('Placing_model', 'placing_m');
			$this->placing_m->updateStatus($placingSlipId, 'cancelled');

			// Hapus sisa-sisa draf rate di session agar memori server bersih total
			$this->session->unset_userdata('approved_rates_' . $placingSlipId);

			$auditMsg = 'Membatalkan MUTLAK (VOID) Quotation No: ' . $quotation['quotation_no'] . ' beserta Berkas Placing Hulu ID: ' . $placingSlipId;
			$flashMsg = 'Transaksi resmi dibatalkan MUTLAK. Seluruh akses komersial hulu-hilir untuk nomor berkas ini telah dikunci permanen.';
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Terjadi kesalahan internal saat memproses pembatalan database.');
			redirect('asuransi/quotation/view/' . $id);
		} else {
			$this->audit('quotation', 'cancel', $id, $quotation, ['status' => ($reasonType === 'revision' ? 'revised' : 'cancelled')], $auditMsg);
			$this->session->set_flashdata('success', $flashMsg);
			redirect('asuransi/quotation');
		}
	}
}
