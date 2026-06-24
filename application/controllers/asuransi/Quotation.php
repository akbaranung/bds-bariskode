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
		$data['pageTitle'] = 'Quotation Slip (Penawaran)';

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
		$data['pageTitle'] = 'Buat Quotation Baru';

		$this->loadView('app/pages/quotation/create', $data);
	}

	/**
	 * Memproses Pengiriman Form dan Logika Matematika Kalkulator Finansial (POST)
	 * Sudah disesuaikan dengan Legal Flow & Akses Underwriter
	 */
	public function store()
	{
		// 1. GEMBOK AKSES SINKRON: Berikan hak simpan data kepada Underwriter
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		$placingSlipId = $this->input->post('placing_slip_id', true);

		// 2. RUN VALIDASI ATURAN FORM INDUK
		$this->form_validation->set_rules('client_id', 'Nama Klien/Nasabah', 'required|numeric');
		$this->form_validation->set_rules('type_of_cover', 'Jenis Jaminan Asuransi', 'required|max_length[255]');
		$this->form_validation->set_rules('period_start', 'Tanggal Mulai', 'required');
		$this->form_validation->set_rules('period_end', 'Tanggal Berakhir', 'required');
		$this->form_validation->set_rules('insurer_name', 'Nama Perusahaan Asuransi', 'required|max_length[255]');
		$this->form_validation->set_rules('payment_method', 'Metode Pembayaran', 'required|in_list[tempo,installment]');
		$this->form_validation->set_rules('placing_slip_id', 'Referensi Berkas Placing', 'required|numeric');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			$redirectUrl = $placingSlipId ? 'asurasni/quotation/convert_from_placing/' . $placingSlipId : 'asuransi/quotation/index';
			redirect($redirectUrl);
		}

		$clientId = (int) $this->input->post('client_id', true);
		$client   = $this->client_m->getById($clientId);

		if (!$client) {
			$this->session->set_flashdata('error', 'Data Nasabah tidak valid.');
			redirect('asuransi/quotation/index');
		}

		$branchId = $this->authUser['branch_id'] ?? $client['branch_id'];

		$this->load->model('User_model');
		$branches = $this->User_model->getBranches();
		$branchCode = 'HQ';
		foreach ($branches as $b) {
			if ($b['id'] == $branchId) {
				$branchCode = $b['code'];
				break;
			}
		}

		$quotationNo = $this->quote_m->generateQuotationNumber($branchCode);

		// 3. TANGKAP DAN KALKULASI MULTI-ITEM ASET (ARRAY LOOPING)
		$inputItems = $this->input->post('items', true);
		if (empty($inputItems) || !is_array($inputItems)) {
			$this->session->set_flashdata('error', 'Gagal! Minimal harus memasukkan 1 rincian item aset yang dijaminkan.');
			redirect('asuransi/quotation/convert_from_placing/' . $placingSlipId);
		}

		$preparedItems = [];
		$totalSumInsured = 0;
		$totalPremiumGross = 0;

		foreach ($inputItems as $item) {
			$sumInsured     = (float) $item['sum_insured'];
			$ratePercentage = (float) $item['rate_percentage'];
			$premiumAmount  = ($sumInsured * $ratePercentage) / 100;

			$totalSumInsured   += $sumInsured;
			$totalPremiumGross += $premiumAmount;

			$preparedItems[] = [
				'occupancy_code'   => $item['occupancy_code'],
				'interest_insured' => $item['interest_insured'],
				'risk_location'    => $item['risk_location'],
				'sum_insured'      => $sumInsured,
				'rate_percentage'  => $ratePercentage,
				'premium_amount'   => $premiumAmount
			];
		}

		// 4. HITUNG ELEMEN BIAYA SAMPINGAN FINANSIAL
		$discountPercentage = (float) $this->input->post('discount_percentage', true);
		$discountNominal    = ($totalPremiumGross * $discountPercentage) / 100;

		$policyCost         = (float) str_replace(['.', ','], '', $this->input->post('policy_cost', true));
		$stampDuty          = (float) str_replace(['.', ','], '', $this->input->post('stamp_duty', true));

		$netPremiumBase     = $totalPremiumGross - $discountNominal; // Nilai Pokok Bersih Komersial
		$totalAmount        = $netPremiumBase + $policyCost + $stampDuty;

		// 5. VALIDASI & PREPARE PAYLOAD JADWAL CICILAN (IF METODE = INSTALLMENT)
		$paymentMethod = $this->input->post('payment_method', true);
		$preparedInstallments = [];

		if ($paymentMethod === 'installment') {
			$inputInstallments = $this->input->post('installments', true);
			if (empty($inputInstallments) || !is_array($inputInstallments)) {
				$this->session->set_flashdata('error', 'Gagal! Draf jadwal cicilan termin wajib diisi jika memilih metode Installment.');
				redirect('asuransi/quotation/convert_from_placing/' . $placingSlipId);
			}

			$checkTotalPct = 0;
			$termCounter = 1;
			foreach ($inputInstallments as $inst) {
				$pct = (float) $inst['percentage'];
				$checkTotalPct += $pct;

				// Alokasi hitungan matematika keuangan
				$rowAmount = ($netPremiumBase * $pct) / 100;
				// Jika termin 1, tumpuk 100% biaya admin dan meterai statis
				if ($termCounter == 1) {
					$rowAmount += ($policyCost + $stampDuty);
				}

				$preparedInstallments[] = [
					'term_number' => $termCounter,
					'percentage'  => $pct,
					'due_date'    => $inst['due_date'],
					'amount'      => $rowAmount
				];
				$termCounter++;
			}

			// Benteng Backend Guard: Total % cicilan wajib tepat 100%
			if (abs($checkTotalPct - 100) > 0.01) {
				$this->session->set_flashdata('error', 'Gagal menyimpan! Total persentase installment harus 100%. Input Anda: ' . $checkTotalPct . '%');
				redirect('asuransi/quotation/convert_from_placing/' . $placingSlipId);
			}
		}

		// 6. BUNGKUS PAYLOAD DATA TABEL INDUK quotations
		$parentData = [
			'branch_id'               => $branchId,
			'client_id'               => $clientId,
			'placing_slip_id'         => (int) $placingSlipId,
			'quotation_no'            => $quotationNo,
			'type_of_cover'           => $this->input->post('type_of_cover', true),
			'insured_name_qq'         => $this->input->post('insured_name_qq', true) ?: null,
			'period_start'            => $this->input->post('period_start', true),
			'period_end'              => $this->input->post('period_end', true),
			'payment_method'          => $paymentMethod, // Menyimpan string tipe: 'tempo' atau 'installment'
			'validity_days'           => (int) $this->input->post('validity_days', true) ?: 14,
			'payment_method_days'     => (int) $this->input->post('payment_method_days', true) ?: 30,
			'insurer_name'            => $this->input->post('insurer_name', true),
			'insurer_share_percentage' => (float) $this->input->post('insurer_share_percentage', true) ?: 100.00,
			'total_sum_insured'       => $totalSumInsured,
			'total_premium_gross'     => $totalPremiumGross,
			'discount_percentage'     => $discountPercentage,
			'discount_nominal'        => $discountNominal,
			'policy_cost'             => $policyCost,
			'stamp_duty'              => $stampDuty,
			'total_amount'            => $totalAmount,
			'status'                  => 'quoted',
			'created_by'              => $this->authUser['id']
		];

		// 7. LEMPAR EKSEKUSI KE TRANSACTION MODEL (Overload parameter model jika mendukung)
		// Catatan: Pastikan di Quotation_model fungsi insertTransaction-mu dimodifikasi 
		// untuk menerima array ketiga ($preparedInstallments) dan melakukan insert loop ke tabel quotation_installments jika data terisi.
		if ($this->quote_m->insertTransaction($parentData, $preparedItems, $preparedInstallments)) {

			$this->load->model('Placing_model', 'placing_m');
			$this->placing_m->updateStatus($placingSlipId, 'quoted');

			$this->audit('quotation', 'create', $this->db->insert_id(), [], $parentData, 'Menerbitkan lembar penawaran dengan skema ' . strtoupper($paymentMethod) . ' nomor: ' . $quotationNo);
			$this->session->set_flashdata('success', 'Quotation resmi bernomor <strong>' . $quotationNo . '</strong> berhasil diterbitkan.');
			redirect('asuransi/quotation');
		} else {
			$this->session->set_flashdata('error', 'Terjadi kegagalan sistem saat mengunci data transaksi.');
			redirect('asuransi/quotation/convert_from_placing/' . $placingSlipId);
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
		}

		$userBranchId = $this->authUser['branch_id'] ?? null;

		// Isolasi Akses Cabang Aman
		if ($userBranchId !== null && $userBranchId != $quotation['branch_id']) {
			$this->accessDenied();
		}

		$data['quote']     = $quotation;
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
		}

		// 3. Pengolahan Komponen Gambar Logo ke Base64 (Aman untuk Dompdf)
		$logoPath = FCPATH . 'assets/logo/logo-smesco-hera-2-small.png';
		$logoBase64 = (file_exists($logoPath)) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

		// 4. Susun Payload Data untuk Sisi View Template Cetak
		$data = [
			'quote'       => $quotation,
			'logo_base64' => $logoBase64
		];

		// 5. Muat Library Wrapper Pdfgenerator
		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		// 6. Render Output HTML Terisolasi
		$html = $this->load->view('pages/asuransi/quotation/print_pdf', $data, true);

		// 7. Tembak Generator Eksekusi Dompdf (Kertas A4 Portrait)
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
