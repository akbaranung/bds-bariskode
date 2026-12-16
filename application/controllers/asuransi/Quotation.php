<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Quotation extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		$this->requireRole(['superadmin', 'marketing', 'underwriter', 'finance']);

		$this->load->model('Quotation_model', 'quote_m');
		$this->load->model('Client_model', 'client_m');
		$this->load->model('Placing_model', 'placing_m');
		$this->load->model('Ojk_tariff_model', 'ojk_m');
		$this->load->library('form_validation');
		$this->load->helper('app_bds');
	}

	public function index()
	{
		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(3)) ? (int) $this->uri->segment(3) : 0;
		$perPage = 10;

		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows          = $this->quote_m->countData($search, $branchScope);
		$data['quotations'] = $this->quote_m->getData($perPage, $offset, $search, $branchScope);
		$data['pagination'] = _pagination('quotation/index', $totalRows, $perPage, 3);

		$data['offset']    = $offset;
		$data['search']    = $search;
		$data['title']     = 'Quotation Slip (Penawaran)';

		$this->loadView('pages/asuransi/quotation/index', $data);
	}

	public function create()
	{
		exit;
	}

	public function store()
	{
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		/*
    |--------------------------------------------------------------------------
    | 1. VALIDASI BASIC
    |--------------------------------------------------------------------------
    */

		$this->form_validation->set_rules(
			'placing_slip_id',
			'ID Placing Slip',
			'required|integer'
		);

		$this->form_validation->set_rules(
			'payment_method',
			'Metode Pembayaran',
			'required|in_list[tempo,installment]'
		);

		$this->form_validation->set_rules(
			'validity_days',
			'Batas Penawaran',
			'required|integer|greater_than[0]'
		);

		$this->form_validation->set_rules(
			'payment_method_days',
			'Batas Bayar',
			'required|integer|greater_than[0]'
		);

		$this->form_validation->set_rules(
			'brokerage_fee_percentage',
			'Suku Komisi Pialang',
			'required|numeric'
		);

		$this->form_validation->set_rules(
			'discount_mode',
			'Mode Diskon',
			'required|in_list[percentage,nominal]'
		);

		if ($this->form_validation->run() === FALSE) {

			$this->session->set_flashdata(
				'error',
				validation_errors()
			);

			redirect($_SERVER['HTTP_REFERER']);
			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 2. LOAD PLACING
    |--------------------------------------------------------------------------
    */

		$this->load->model('Placing_model', 'placing_m');

		$placingSlipId = (int) $this->input->post(
			'placing_slip_id',
			true
		);

		$placing = $this->placing_m->getById(
			$placingSlipId
		);

		if (!$placing || $placing['status'] !== 'approved') {

			$this->session->set_flashdata(
				'error',
				'Gagal! Berkas rujukan Placing Slip tidak valid atau belum disetujui tarif preminya.'
			);

			redirect('asuransi/quotation');
			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 3. INPUT UTAMA
    |--------------------------------------------------------------------------
    */

		$itemsInput = $this->input->post('items');

		$paymentMethod = $this->input->post(
			'payment_method',
			true
		);

		$brokerageFeePct = (float) $this->input->post(
			'brokerage_fee_percentage',
			true
		);

		$discountMode =
			$this->input->post('discount_mode', true) === 'nominal'
			? 'nominal'
			: 'percentage';

		$discountNominalIn = (float) $this->input->post(
			'discount_nominal',
			true
		);

		$discountPctIn = (float) $this->input->post(
			'discount_percentage',
			true
		);

		/*
     * Flag ini tetap disimpan sebagai historical/business input.
     *
     * Namun:
     * flag ini TIDAK digunakan untuk mengurangi brokerage accounting.
     *
     * Accounting perusahaan:
     * Discount -> 50302 Biaya Pemasaran
     * pada saat pembayaran nasabah.
     */
		$isCutsBrokerage = $this->input->post(
			'is_discount_cuts_brokerage',
			true
		) ? 1 : 0;

		/*
    |--------------------------------------------------------------------------
    | 4. POLICY COST & STAMP DUTY
    |--------------------------------------------------------------------------
    */

		// $policyCost = (float) str_replace(
		// 	['.', ','],
		// 	'',
		// 	$this->input->post('policy_cost', true)
		// );

		$policyCost = parse_money($this->input->post('policy_cost', true), $placing['currency'] ?? 'IDR');

		// $stampDuty = (float) str_replace(
		// 	['.', ','],
		// 	'',
		// 	$this->input->post('stamp_duty', true)
		// );

		$stampDuty = parse_money($this->input->post('stamp_duty', true), $placing['currency'] ?? 'IDR');

		/*
    |--------------------------------------------------------------------------
    | 5. HITUNG SUM INSURED & GROSS PREMIUM
    |--------------------------------------------------------------------------
    */

		$totalSumInsured   = 0.00;
		$totalPremiumGross = 0.00;
		$sumItemRates = 0.0; // jumlah approved rate semua item (dipakai rate BI)

		$preparedItems = [];
		$itemRatesForOjk = [];
		$extRatesForOjk  = [];

		$complianceItems =
			$this->placing_m->getItemsForCompliance(
				$placingSlipId
			);

		$complianceIndexed = array_column(
			$complianceItems,
			null,
			'id'
		);

		$isFireProduct = (($placing['tariff_scheme'] ?? 'none') === 'fire');

		if (!empty($itemsInput)) {

			foreach ($itemsInput as $itemId => $formItem) {

				if (!isset($complianceIndexed[$itemId])) {
					continue;
				}

				$comp = $complianceIndexed[$itemId];

				$ratePercentage =
					(float) $formItem['rate_percentage'];

				$itemRatesForOjk[(int) $itemId] = $ratePercentage;

				/*
            |--------------------------------------------------------------------------
            | OJK RATE VALIDATION
            |--------------------------------------------------------------------------
            */

				if ($isFireProduct) {

					$cls = $comp['construction_class'];

					$minLimit =
						(float) $comp["rate_bawah_kelas_{$cls}"];

					$maxLimit =
						(float) $comp["rate_atas_kelas_{$cls}"];

					if (
						$ratePercentage > 0
						&&
						(
							$ratePercentage < ($minLimit - 0.0000001)
							||
							$ratePercentage > ($maxLimit + 0.0000001)
						)
					) {

						$this->session->set_flashdata(
							'error',
							"Gagal Simpan! Suku premi item [{$comp['occupancy_code']}] senilai " . format_rate_display($ratePercentage) . "% melanggar aturan OJK (" . format_rate_display($minLimit) . "% - " . format_rate_display($maxLimit) . "%)."
						);

						redirect($_SERVER['HTTP_REFERER']);
						exit;
					}
				}

				/*
            |--------------------------------------------------------------------------
            | PREMIUM ITEM
            |--------------------------------------------------------------------------
            */

				$sumInsured =
					(float) $comp['sum_insured'];

				$premiumAmount = round(
					($sumInsured * $ratePercentage) / 100,
					2
				);

				$totalSumInsured += $sumInsured;

				$totalPremiumGross += $premiumAmount;

				$sumItemRates += $ratePercentage;

				$preparedItems[] = [

					'occupancy_code' =>
					$comp['occupancy_code'],

					'interest_insured' =>
					$comp['interest_insured'],

					'risk_location' =>
					$comp['risk_location'],

					'sum_insured' =>
					$sumInsured,

					'rate_percentage' =>
					$ratePercentage,

					'premium_amount' =>
					$premiumAmount,
				];
			}
		}

		// Input perluasan (satu baris = jenis perluasan dari master + nilai custom + rate)
		$extensionsInput       = $this->input->post('extensions', true);
		$preparedExtensions    = [];
		$totalExtensionPremium = 0.00;

		if (!empty($extensionsInput) && is_array($extensionsInput)) {
			// Nama, flag akumulasi & pengali indemnity diambil dari MASTER di server, bukan dari browser
			$masters = [];
			$mids    = array_values(array_unique(array_filter(array_map('intval', array_column($extensionsInput, 'master_extension_id')))));
			if (!empty($mids)) {
				foreach ($this->db->where_in('id', $mids)->get('master_extensions')->result_array() as $m) {
					$masters[(int) $m['id']] = $m;
				}
			}
			$indemnities = [];
			$iids        = array_values(array_unique(array_filter(array_map('intval', array_column($extensionsInput, 'indemnity_id')))));
			if (!empty($iids)) {
				foreach ($this->db->where_in('id', $iids)->get('master_indemnities')->result_array() as $ind) {
					$indemnities[(int) $ind['id']] = $ind;
				}
			}

			// Pass 1: baca & validasi. Rate BI = jumlah rate SEMUA item + rate perluasan NON-akumulasi
			$parsedExt       = [];

			$accumulatedRate = $sumItemRates;

			foreach ($extensionsInput as $ext) {
				$master = $masters[(int) ($ext['master_extension_id'] ?? 0)] ?? null;
				if (!$master) {
					continue; // baris tanpa jenis perluasan yang valid diabaikan
				}

				$rate   = (float) ($ext['rate_percentage'] ?? 0);
				$custom = (isset($ext['custom_value']) && $ext['custom_value'] !== '') ? parse_money($ext['custom_value'], $placing['currency'] ?? 'IDR') : 0.0; // nominal berformat (1.250,50 / 1,250.50)

				if ($rate < 0 || $custom < 0) {
					$this->session->set_flashdata('error', "Gagal simpan! Rate/nilai custom perluasan [{$master['name']}] tidak boleh negatif.");
					redirect($_SERVER['HTTP_REFERER']);
					exit;
				}

				$isAcc     = (bool) $master['is_accumulated'];
				$indemnity = null;
				if ($isAcc) {
					$indemnity = $indemnities[(int) ($ext['indemnity_id'] ?? 0)] ?? null;
					if (!$indemnity) {
						$this->session->set_flashdata('error', "Gagal simpan! Perluasan [{$master['name']}] wajib memiliki pilihan Indemnity.");
						redirect($_SERVER['HTTP_REFERER']);
						exit;
					}
				} else {
					$accumulatedRate += $rate;
				}

				$parsedExt[] = ['master' => $master, 'rate' => $rate, 'custom' => $custom, 'is_acc' => $isAcc, 'indemnity' => $indemnity];
				$extRatesForOjk[] = ['name' => $master['name'], 'rate' => $rate, 'tariff_type' => $master['tariff_type'] ?? null];
			}
			$accumulatedRate = round($accumulatedRate, 8);

			// Pass 2: perluasan akumulasi (BI) memakai rate akumulasi; premi dikalikan pengali indemnity
			foreach ($parsedExt as $pe) {
				$rate   = $pe['is_acc'] ? $accumulatedRate : $pe['rate'];
				$factor = $pe['indemnity']
					? (((float) $pe['indemnity']['factor_1'] / 100) * ((float) $pe['indemnity']['factor_2'] / 100))
					: 1.0;

				// custom diisi -> pakai custom, kosong -> total TSI
				$base    = $pe['custom'] > 0 ? $pe['custom'] : $totalSumInsured;
				$premium = round(($base * $rate / 100) * $factor, 2);
				$totalExtensionPremium += $premium;

				$preparedExtensions[] = [
					'master_extension_id' => (int) $pe['master']['id'],
					'name'                => $pe['master']['name'],
					'custom_value'        => $pe['custom'] > 0 ? $pe['custom'] : null,
					'rate_percentage'     => $rate,
					'base_value'          => $base,
					'premium_amount'      => $premium,
					'indemnity_id'        => $pe['indemnity'] ? (int) $pe['indemnity']['id'] : null,
					'indemnity_label'     => $pe['indemnity']['name'] ?? null,
					'indemnity_factor_1'  => $pe['indemnity'] ? (float) $pe['indemnity']['factor_1'] : null,
					'indemnity_factor_2'  => $pe['indemnity'] ? (float) $pe['indemnity']['factor_2'] : null,
				];
			}
		}

		// Premi perluasan menyatu ke gross: diskon, brokerage, sindikasi, cicilan ikut benar
		$totalPremiumGross += $totalExtensionPremium;


		// Validasi tarif OJK gempa bumi (jenis asuransi Gempa Bumi & perluasan bertarif gempa bumi)
		if (empty($placing['ojk_override_reason'])) {

			$extForOjk = [];
			foreach ($extRatesForOjk as $er) {
				$extForOjk[] = ['tariff_type' => $er['tariff_type']];
			}
			$expectedOjk   = $this->ojk_m->expectedForPlacing($placing, $complianceItems, $extForOjk);
			$ojkViolations = $this->ojk_m->validateRates($expectedOjk, $itemRatesForOjk, $extRatesForOjk);
			if (!empty($ojkViolations)) {
				$this->session->set_flashdata('error', 'DITOLAK SISTEM HUKUM OJK! ' . implode(' ', $ojkViolations));
				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}
		}

		/*
    |--------------------------------------------------------------------------
    | 6. HITUNG DISCOUNT
    |--------------------------------------------------------------------------
    */

		if ($discountMode === 'nominal') {

			$discountNominal =
				round($discountNominalIn, 2);

			if (
				$discountNominal
				> ($totalPremiumGross + 0.01)
			) {

				$this->session->set_flashdata(
					'error',
					'Gagal Simpan! Nominal diskon tidak boleh melebihi Gross Premium.'
				);

				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			$discountPct =
				$totalPremiumGross > 0
				? (
					$discountNominal
					/ $totalPremiumGross
				) * 100
				: 0;
		} else {

			$discountPct =
				max(0, $discountPctIn);

			$discountNominal = round(
				($totalPremiumGross * $discountPct) / 100,
				2
			);
		}

		/*
    |--------------------------------------------------------------------------
    | 7. VALIDASI DISCOUNT
    |--------------------------------------------------------------------------
    */

		if (
			$discountNominal
			> ($totalPremiumGross + 0.01)
		) {

			$this->session->set_flashdata(
				'error',
				'Gagal Simpan! Nilai Discount tidak boleh melebihi Gross Premium.'
			);

			redirect($_SERVER['HTTP_REFERER']);
			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 8. GROSS BROKERAGE
    |--------------------------------------------------------------------------
    |
    | PENTING:
    |
    | Brokerage quotation selalu disimpan GROSS.
    |
    | Discount TIDAK mengurangi brokerage amount.
    |
    | Contoh:
    |
    | Gross Premium    5.500.000
    | Brokerage 20%    1.100.000
    | Discount            500.000
    |
    | brokerage_fee_amount = 1.100.000
    |
    | Bukan 600.000.
    |
    */

		$brokerageGross = round(
			($totalPremiumGross * $brokerageFeePct) / 100,
			2
		);

		/*
    |--------------------------------------------------------------------------
    | ACCOUNTING / BUSINESS RULE
    |--------------------------------------------------------------------------
    |
    | Discount akan menjadi:
    |
    | DR 50302 BIAYA PEMASARAN
    |
    | pada saat PAYMENT NASABAH.
    |
    | Karena itu brokerage amount tetap GROSS.
    |
    */

		$brokerageAmount = $brokerageGross;

		/*
    |--------------------------------------------------------------------------
    | 9. TOTAL BILL NASABAH
    |--------------------------------------------------------------------------
    |
    | Ini adalah nilai komersial.
    |
    | Gross Premium
    | - Discount
    | + Policy Cost
    | + Stamp Duty
    |
    | Extra Premium / Additional Fee
    | belum digunakan di halaman create quotation ini.
    |
    */

		$totalAmount = round(
			($totalPremiumGross - $discountNominal)
				+ $policyCost
				+ $stampDuty,
			2
		);

		/*
    |--------------------------------------------------------------------------
    | 10. SINDIKASI / CO-INSURANCE
    |--------------------------------------------------------------------------
    */

		$finalInsurerName =
			$placing['insurer_name'];

		$sindikasiInput =
			$this->input->post('sindikasi');

		$preparedSindikasiData = [];

		if (
			strpos(
				strtoupper($placing['insurer_name']),
				'FIRST CLASS'
			) !== false
		) {

			if (empty($sindikasiInput)) {

				$this->session->set_flashdata(
					'error',
					'Gagal Simpan! Untuk First Class Insurance, Anda wajib menentukan susunan anggota asuransi sindikasi.'
				);

				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			/*
        |--------------------------------------------------------------------------
        | TOTAL SHARE
        |--------------------------------------------------------------------------
        */

			$totalShareCheck = 0.00;

			foreach ($sindikasiInput as $row) {

				$totalShareCheck +=
					(float) $row['share_percentage'];
			}

			if (
				abs($totalShareCheck - 100) > 0.01
			) {

				$this->session->set_flashdata(
					'error',
					"Gagal Simpan! Akumulasi porsi share sindikasi adalah {$totalShareCheck}%. Wajib tepat 100.00%."
				);

				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			/*
        |--------------------------------------------------------------------------
        | BUILD SINDIKASI
        |--------------------------------------------------------------------------
        */

			foreach ($sindikasiInput as $row) {

				$insId =
					(int) $row['insurer_id'];

				$insurerMaster =
					$this->db
					->get_where(
						'insurers',
						['id' => $insId]
					)
					->row_array();

				if (!$insurerMaster) {
					continue;
				}

				$sharePct =
					(float) $row['share_percentage'];

				$shareType =
					$row['type'] === 'lead'
					? 'lead'
					: 'member';

				$premiumShareAmount = round(
					(
						$totalPremiumGross
						* $sharePct
					) / 100,
					2
				);

				if ($shareType === 'lead') {

					$finalInsurerName =
						$insurerMaster['name'];
				}

				$preparedSindikasiData[] = [

					'insurer_id' =>
					$insId,

					'insurer_name' =>
					$insurerMaster['name'],

					'type' =>
					$shareType,

					'share_percentage' =>
					$sharePct,

					'premium_share_amount' =>
					$premiumShareAmount,
				];
			}
		}

		/*
    |--------------------------------------------------------------------------
    | 11. BRANCH & QUOTATION NUMBER
    |--------------------------------------------------------------------------
    */

		$this->load->model('User_model');

		$branches =
			$this->User_model->getBranches();

		$branchCode = 'HQ';

		foreach ($branches as $b) {

			if (
				$b['id']
				== $this->authUser['branch_id']
			) {

				$branchCode =
					$b['code'];

				break;
			}
		}

		$quotationNo =
			$this->quote_m->generateQuotationNumber(
				$branchCode
			);

		/*
    |--------------------------------------------------------------------------
    | 12. MASTER QUOTATION DATA
    |--------------------------------------------------------------------------
    */

		$parentData = [

			'branch_id' =>
			$this->authUser['branch_id'],

			'client_id' =>
			(int) $this->input->post(
				'client_id',
				true
			),

			'placing_slip_id' =>
			$placingSlipId,

			'quotation_no' =>
			$quotationNo,

			'type_of_cover' =>
			$placing['type_of_cover'],

			'currency' =>
			$placing['currency'] ?? 'IDR',

			'insured_name_qq' =>
			$placing['insured_name_qq'],

			'insured_address_qq' =>
			$placing['insured_address_qq'],

			'period_start' =>
			$this->input->post(
				'period_start',
				true
			),

			'period_end' =>
			$this->input->post(
				'period_end',
				true
			),

			'payment_method' =>
			$paymentMethod,

			'validity_days' =>
			(int) $this->input->post(
				'validity_days',
				true
			),

			'payment_method_days' =>
			(int) $this->input->post(
				'payment_method_days',
				true
			),

			'insurer_name' =>
			$finalInsurerName,

			'insurer_share_percentage' =>
			100.0000,

			'total_sum_insured' =>
			$totalSumInsured,

			/*
         * Gross Premium tetap GROSS.
         */
			'total_premium_gross' =>
			$totalPremiumGross,

			'discount_mode' =>
			$discountMode,

			'discount_percentage' =>
			round($discountPct, 4),

			'discount_nominal' =>
			$discountNominal,

			/*
         * Simpan flag original dari quotation.
         *
         * Tidak digunakan untuk mengurangi
         * brokerage accounting.
         */
			'is_discount_cuts_brokerage' =>
			$isCutsBrokerage,

			'brokerage_fee_percentage' =>
			$brokerageFeePct,

			/*
         * IMPORTANT:
         * brokerage_fee_amount = GROSS brokerage.
         */
			'brokerage_fee_amount' =>
			$brokerageAmount,

			'policy_cost' =>
			$policyCost,

			'stamp_duty' =>
			$stampDuty,

			'others_cost' =>
			0.00,

			/*
         * Total bill commercial.
         */
			'total_amount' =>
			$totalAmount,

			'status' =>
			'quoted',

			'created_by' =>
			$this->authUser['id'],

			'clauses_extensions' =>
			$this->input->post(
				'clauses_extensions'
			),
		];

		/*
    |--------------------------------------------------------------------------
    | 13. PREPARE INSTALLMENTS
    |--------------------------------------------------------------------------
    |
    | Installment menggunakan NET COMMERCIAL PREMIUM:
    |
    | Gross Premium - Discount
    |
    | Policy + Stamp hanya Term 1.
    |
    */

		$preparedInstallments = [];

		$netPremiumBase = round(
			$totalPremiumGross
				- $discountNominal,
			2
		);

		if ($paymentMethod === 'installment') {

			$installmentsInput =
				$this->input->post('installments');

			if (
				empty($installmentsInput)
				|| !is_array($installmentsInput)
			) {

				$this->session->set_flashdata(
					'error',
					'Gagal Simpan! Struktur installment belum diisi.'
				);

				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			/*
        |--------------------------------------------------------------------------
        | VALIDASI TOTAL PERSENTASE
        |--------------------------------------------------------------------------
        */

			$totalInstallmentPct = 0.00;

			foreach ($installmentsInput as $term) {

				$totalInstallmentPct +=
					(float) $term['percentage'];
			}

			if (
				abs($totalInstallmentPct - 100) > 0.01
			) {

				$this->session->set_flashdata(
					'error',
					"Gagal Simpan! Total alokasi installment adalah {$totalInstallmentPct}%. Wajib tepat 100.00%."
				);

				redirect($_SERVER['HTTP_REFERER']);
				exit;
			}

			/*
        |--------------------------------------------------------------------------
        | BUILD INSTALLMENTS
        |--------------------------------------------------------------------------
        */

			$termCounter = 1;

			foreach ($installmentsInput as $term) {

				$pct =
					(float) $term['percentage'];

				if ($pct <= 0) {
					continue;
				}

				/*
            * Base cicilan dari Net Commercial Premium.
            */
				$termAmount = round(
					($netPremiumBase * $pct) / 100,
					2
				);

				/*
            * Policy + Stamp hanya Term 1.
            */
				if ($termCounter === 1) {

					$termAmount =
						round(
							$termAmount
								+ $policyCost
								+ $stampDuty,
							2
						);
				}

				$preparedInstallments[] = [

					'term_number' =>
					$termCounter,

					'percentage' =>
					$pct,

					'due_date' =>
					$term['due_date'],

					/*
                 * Ini adalah NOMINAL TAGIHAN KOMERSIAL.
                 *
                 * Sudah mengandung discount,
                 * belum mengandung brokerage accounting.
                 */
					'amount' =>
					$termAmount,
				];

				$termCounter++;
			}
		} else {

			/*
        |--------------------------------------------------------------------------
        | TEMPO / FULL PAYMENT
        |--------------------------------------------------------------------------
        */

			$paymentDays =
				(int) $this->input->post(
					'payment_method_days',
					true
				);

			$periodStart =
				$this->input->post(
					'period_start',
					true
				);

			$dueDateTempo = date(
				'Y-m-d',
				strtotime(
					'+'
						. (
							$paymentDays > 0
							? $paymentDays
							: 30
						)
						. ' days',
					strtotime($periodStart)
				)
			);

			$preparedInstallments[] = [

				'term_number' =>
				1,

				'percentage' =>
				100.00,

				'due_date' =>
				$dueDateTempo,

				/*
             * Full commercial bill.
             */
				'amount' =>
				$totalAmount,
			];
		}

		/*
    |--------------------------------------------------------------------------
    | 14. DATABASE TRANSACTION
    |--------------------------------------------------------------------------
    */

		$this->db->trans_start();

		/*
    |--------------------------------------------------------------------------
    | INSERT QUOTATION
    |--------------------------------------------------------------------------
    */

		$this->db->insert(
			'quotations',
			$parentData
		);

		$quotationId =
			$this->db->insert_id();

		/*
    |--------------------------------------------------------------------------
    | INSERT QUOTATION ITEMS
    |--------------------------------------------------------------------------
    */

		foreach ($preparedItems as &$item) {

			$item['quotation_id'] =
				$quotationId;
		}

		unset($item);

		if (!empty($preparedItems)) {

			$this->db->insert_batch(
				'quotation_items',
				$preparedItems
			);
		}

		if (!empty($preparedExtensions)) {
			$extRows = [];
			foreach ($preparedExtensions as $i => $ext) {
				$extRows[] = $ext + ['quotation_id' => $quotationId, 'sort_order' => $i];
			}
			$this->db->insert_batch('quotation_extensions', $extRows);
		}

		/*
    |--------------------------------------------------------------------------
    | INSERT INSTALLMENTS
    |--------------------------------------------------------------------------
    */

		foreach (
			$preparedInstallments as &$inst
		) {

			$inst['quotation_id'] =
				$quotationId;
		}

		unset($inst);

		if (!empty($preparedInstallments)) {

			$this->db->insert_batch(
				'quotation_installments',
				$preparedInstallments
			);
		}

		/*
    |--------------------------------------------------------------------------
    | INSERT SINDIKASI
    |--------------------------------------------------------------------------
    */

		if (!empty($preparedSindikasiData)) {

			foreach (
				$preparedSindikasiData as &$sind
			) {

				$sind['quotation_id'] =
					$quotationId;
			}

			unset($sind);

			$this->db->insert_batch(
				'quotation_insurers',
				$preparedSindikasiData
			);
		}

		/*
    |--------------------------------------------------------------------------
    | UPDATE STATUS PLACING
    |--------------------------------------------------------------------------
    */

		$this->placing_m->updateStatus(
			$placingSlipId,
			'quoted'
		);

		/*
    |--------------------------------------------------------------------------
    | COMPLETE TRANSACTION
    |--------------------------------------------------------------------------
    */

		$this->db->trans_complete();

		if (
			$this->db->trans_status()
			=== FALSE
		) {

			$this->session->set_flashdata(
				'error',
				'Terjadi kesalahan sistem internal saat memproses penyimpanan data Quotation.'
			);

			redirect($_SERVER['HTTP_REFERER']);
			exit;
		}

		/*
    |--------------------------------------------------------------------------
    | 15. AUDIT
    |--------------------------------------------------------------------------
    */

		$this->audit(
			'quotation',
			'create',
			$quotationId,
			[],
			$parentData,
			'Berhasil menerbitkan berkas dokumen penawaran resmi nomor: '
				. $quotationNo
		);

		/*
    |--------------------------------------------------------------------------
    | 16. SUCCESS
    |--------------------------------------------------------------------------
    */

		$this->session->set_flashdata(
			'success',
			"Sukses! Dokumen Quotation nomor {$quotationNo} berhasil diterbitkan."
		);

		redirect('asuransi/quotation');
	}

	public function view(int $id)
	{
		$quotation = $this->quote_m->getById($id);
		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data slip tidak ditemukan.');
			redirect('asuransi/quotation');
			exit;
		}

		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $quotation['branch_id']) {
			$this->accessDenied();
			exit;
		}

		$data['items']              = $this->db->get_where('quotation_items', ['quotation_id' => $id])->result_array();
		$data['installments']       = $this->db->get_where('quotation_installments', ['quotation_id' => $id])->result_array();
		$data['sindikasi_insurers'] = $this->db->get_where('quotation_insurers', ['quotation_id' => $id])->result_array();

		if (!isset($quotation['creator_username'])) {
			$creator = $this->db->select('username')->get_where('users', ['id' => $quotation['created_by']])->row_array();
			$quotation['creator_username'] = $creator ? $creator['username'] : 'System Administrator';
		}


		$data['extensions'] = $this->quote_m->getExtensions($id);
		$placingForTerms  = $this->placing_m->getById((int) $quotation['placing_slip_id']);
		$data['eq_terms'] = $placingForTerms
			? $this->ojk_m->earthquakeTerms($placingForTerms, $placingForTerms['items'] ?? [], $data['extensions'] ?? [])
			: null;

		$data['quote'] = $quotation;
		$data['flexas'] = $this->ojk_m->fireCoverLabelByPlacingId((int) $quotation['placing_slip_id']);
		$data['title'] = 'Detail Penawaran: ' . $quotation['quotation_no'];

		$this->loadView('pages/asuransi/quotation/view', $data);
	}

	// Controller: Quotation.php
	public function edit($id)
	{
		$quotation = $this->Quotation_model->get_by_id($id);

		// Jika sudah deal/confirmed, tolak edit
		if ($quotation['status'] === 'confirmed') {
			$this->session->set_flashdata('error', 'Akses ditolak! Quotation berstatus Confirmed (Deal) tidak dapat di-edit lagi.');
			redirect('asuransi/quotation/preview/' . $id);
		}

		// Load view edit quotation...
	}

	public function convert_from_placing(int $placingId)
	{
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		$this->load->model('Placing_model', 'placing_m');
		$placing = $this->placing_m->getById($placingId);

		if (!$placing || $placing['status'] !== 'approved') {
			$this->session->set_flashdata('error', 'Gagal! Berkas Placing Slip belum disetujui tarif preminya atau tidak valid.');
			redirect('asuransi/placing');
		}

		$complianceItems = $this->placing_m->getItemsForCompliance($placingId);



		$savedRates      = $this->session->userdata('approved_rates_' . $placingId);

		$mappedItems = [];
		foreach ($complianceItems as $item) {
			$ratePercentage = isset($savedRates[$item['id']])
				? (float) $savedRates[$item['id']]
				: (float) ($item['rate_percentage'] ?? 0);

			$cls = $item['construction_class'];

			// Ambil raw value dari array/db
			$rawMin = (float) ($item["rate_bawah_kelas_{$cls}"] ?? 0);
			$rawMax = (float) ($item["rate_atas_kelas_{$cls}"] ?? 0);

			// Jika nilai di database disimpan sebagai desimal murni (misal 0.0055),
			// kalikan 100 agar menjadi persentase (0.55%)
			$minLimit = ($rawMin < 0.1 && $rawMin > 0) ? $rawMin * 100 : $rawMin;
			$maxLimit = ($rawMax < 0.1 && $rawMax > 0) ? $rawMax * 100 : $rawMax;

			$mappedItems[] = [
				'id'                 => $item['id'],
				'occupancy_code'     => $item['occupancy_code'],
				'ojk_description'    => $item['ojk_description'],
				'construction_class' => $cls,
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $item['sum_insured'],
				'rate_percentage'    => $ratePercentage,
				'min_limit'          => $minLimit,
				'max_limit'          => $maxLimit
			];
		}


		$data['extensions'] = $this->placing_m->getExtensions($placingId);
		$data['ojk'] = $this->ojk_m->expectedForPlacing($placing, $complianceItems, $data['extensions'] ?? []);

		$data['placing'] = $placing;
		$data['items']   = $mappedItems;
		$data['title']   = 'Konversi Berkas ke Quotation Slip';

		$this->loadView('pages/asuransi/quotation/create_from_placing', $data);
	}

	public function print_pdf(int $id)
	{
		$this->requireRole(['superadmin', 'marketing', 'underwriter', 'finance']);

		$quotation = $this->quote_m->getById($id);

		if (!$quotation) {
			show_404();
			return;
		}

		$userBranchId = $this->authUser['branch_id'] ?? null;
		if ($userBranchId !== null && $userBranchId != $quotation['branch_id']) {
			$this->accessDenied();
			return;
		}

		$logoPath = FCPATH . 'assets/logo/logo-smesco-hera-2-small.png';
		$logoBase64 = (file_exists($logoPath)) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

		$items             = $this->db->get_where('quotation_items', ['quotation_id' => $id])->result_array();
		$sindikasiInsurers = $this->db->get_where('quotation_insurers', ['quotation_id' => $id])->result_array();

		$data = [
			'quote'              => $quotation,
			'items'              => $items,
			'sindikasi_insurers' => $sindikasiInsurers,
			'logo_base64'        => $logoBase64,
			'extensions'		 => $this->quote_m->getExtensions($id)
		];


		$placingForTerms  = $this->placing_m->getById((int) $quotation['placing_slip_id']);

		$data['eq_terms'] = $placingForTerms
			? $this->ojk_m->earthquakeTerms($placingForTerms, $placingForTerms['items'] ?? [], $data['extensions'] ?? [])
			: null;

		require_once APPPATH . 'libraries/Pdfgenerator.php';
		$pdf = new Pdfgenerator();

		$data['installments'] = $this->db->order_by('term_number', 'ASC')->get_where('quotation_installments', ['quotation_id' => $id])->result_array();
		$data['flexas']       = $this->ojk_m->fireCoverLabelByPlacingId((int) $quotation['placing_slip_id']);

		// $this->load->view('pages/asuransi/quotation/print_pdf', $data);
		$html = $this->load->view('pages/asuransi/quotation/print_pdf', $data, true);

		$filename = 'Quotation-Slip-' . str_replace('/', '-', $quotation['quotation_no']);
		$pdf->generate($html, $filename, 'A4', 'portrait');
	}

	/**
	 * 📌 METHOD BARU: Cetak Quotation ke Format Word (.docx)
	 */
	public function print_word(int $id)
	{
		$this->requireRole(['superadmin', 'finance', 'marketing', 'underwriter']);

		$quotation = $this->quote_m->getById($id);
		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data Quotation tidak ditemukan.');
			redirect('asuransi/quotation');
		}

		$items             = $this->db->get_where('quotation_items', ['quotation_id' => $id])->result_array();
		$sindikasiInsurers = $this->db->get_where('quotation_insurers', ['quotation_id' => $id])->result_array();
		$installments      = $this->db->get_where('quotation_installments', ['quotation_id' => $id])->result_array();

		try {
			$templatePath = FCPATH . 'assets/templates/template_quotation.docx';
			$templateProcessor = new \PhpOffice\PhpWord\TemplateProcessor($templatePath);

			$curr = $quotation['currency'] ?? 'IDR';

			$templateProcessor->setValue('quotation_no', $quotation['quotation_no']);
			$templateProcessor->setValue('client_name', $quotation['client_name']);
			$templateProcessor->setValue('type_of_cover', $quotation['type_of_cover']);
			$templateProcessor->setValue('currency', $curr);
			$templateProcessor->setValue('period_start', date('d-m-Y', strtotime($quotation['period_start'])));
			$templateProcessor->setValue('period_end', date('d-m-Y', strtotime($quotation['period_end'])));
			$templateProcessor->setValue('total_sum_insured', $curr . ' ' . number_format($quotation['total_sum_insured'], 2, ',', '.'));
			$templateProcessor->setValue('grand_total_bill', $curr . ' ' . number_format($quotation['total_amount'], 2, ',', '.'));

			// Looping item risiko
			if (!empty($items)) {
				$itemReplacements = [];
				foreach ($items as $it) {
					$itemReplacements[] = [
						'item.occupancy_code' => $it['occupancy_code'],
						'item.interest'       => $it['interest_insured'],
						'item.sum_insured'    => $curr . ' ' . number_format($it['sum_insured'], 2, ',', '.'),
						'item.rate'           => format_rate_display($it['rate_percentage']) . '%',
						'item.premium'        => $curr . ' ' . number_format($it['premium_amount'], 2, ',', '.')
					];
				}
				$templateProcessor->cloneRowAndSetValues('item.occupancy_code', $itemReplacements);
			}

			$filename = "Quotation_Slip_" . str_replace('/', '_', $quotation['quotation_no']) . ".docx";

			if (ob_get_contents()) {
				ob_end_clean();
			}

			header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Cache-Control: max-age=0');
			header('Pragma: public');

			$templateProcessor->saveAs('php://output');
			exit;
		} catch (\Exception $e) {
			log_message('error', 'Gagal cetak Word Quotation: ' . $e->getMessage());
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem saat meng-generate dokumen Word.');
			redirect('asuransi/quotation/view/' . $id);
		}
	}

	/**
	 * Mengubah Status Quotation Menjadi Confirmed (Nasabah Deal / Issue Polis)
	 */
	public function confirm(int $id)
	{
		$this->requireRole(['superadmin', 'marketing', 'underwriter']);

		$quotation = $this->quote_m->getById($id);

		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data Quotation tidak ditemukan.');
			redirect('asuransi/quotation');
			exit;
		}

		if ($quotation['status'] !== 'quoted') {
			$this->session->set_flashdata('error', 'Gagal! Dokumen penawaran ini sudah berstatus ' . strtoupper($quotation['status']));
			redirect('asuransi/quotation/view/' . $id);
			exit;
		}

		/*
		|--------------------------------------------------------------------------
		| 1. VALIDASI POLIS / COVER NOTE & KURS USD
		|--------------------------------------------------------------------------
		*/
		$policyNo  = strtoupper(trim($this->input->post('policy_no', true)));
		$coverNote = strtoupper(trim($this->input->post('cover_note_no', true)));

		if (empty($policyNo) && empty($coverNote)) {
			$this->session->set_flashdata('error', 'Gagal Konfirmasi Deal! Anda wajib mengisi minimal salah satu dari Nomor Polis Resmi ATAU Cover Note.');
			redirect('asuransi/quotation/view/' . $id);
			exit;
		}

		$curr = $quotation['currency'] ?? 'IDR';
		if ($curr === 'USD') {
			$this->form_validation->set_rules('exchange_rate', 'Nilai Kurs (USD to IDR)', 'required');
			if ($this->form_validation->run() === FALSE) {
				$this->session->set_flashdata('error', validation_errors());
				redirect('asuransi/quotation/view/' . $id);
				exit;
			}
		}

		$exchangeRate = ($curr === 'USD') ? parse_money($this->input->post('exchange_rate', true), 'IDR') : 1;

		/*
		|--------------------------------------------------------------------------
		| 2. TANGKAP INPUTAN FINANSIAL & HITUNG PER ASURANSI (REVISI)
		|--------------------------------------------------------------------------
		*/
		$totalGrossPremi     = (float) $quotation['total_premium_gross'];
		$clientDiscountTotal = (float) $quotation['discount_nominal'];
		// $extraPremium        = (float) str_replace(['.', ','], '', $this->input->post('extra_premium', true));
		$extraPremium = parse_money($this->input->post('extra_premium', true));

		$insurersInput       = $this->input->post('insurers');
		$totalAdditionalFee  = 0;
		$totalBrokerageAmount = 0;

		// Validasi SEMUA baris dulu sebelum ada yang ditulis ke database
		if (!empty($insurersInput)) {
			foreach ($insurersInput as $insData) {
				foreach (['additional_fee', 'fee_base', 'referral_fee', 'cashback'] as $feeKey) {
					if (parse_money($insData[$feeKey] ?? '') < 0) {
						$this->session->set_flashdata('error', 'Gagal Konfirmasi Deal! Additional fee, fee base, referral fee, dan cashback tidak boleh negatif.');
						redirect('asuransi/quotation/view/' . $id);
						exit;
					}
				}
			}
		}

		if (!empty($insurersInput)) {
			foreach ($insurersInput as $insId => $insData) {
				$shareAmt = (float)($insData['premium_share_amount'] ?? 0);

				// Hitung Komisi Asuransi
				// Komisi DIKUNCI = brokerage fee quotation (input browser diabaikan)
				$commPct    = (float) $quotation['brokerage_fee_percentage'];
				$commAmt    = round(($shareAmt * $commPct) / 100, 2);
				$pph23      = round($commAmt * 0.02, 2);
				$netPremium = round($shareAmt - $commAmt, 2);

				// Hitung Pembukuan Internal
				$addFeeType = $insData['additional_fee_type'] ?? 'nominal';
				// $addFeeRaw  = (float)str_replace(['.', ','], '', $insData['additional_fee'] ?? 0);
				$addFeeRaw = parse_money($insData['additional_fee']) ?? 0;
				$addFeeAmt  = ($addFeeType === 'percent') ? round(($shareAmt * $addFeeRaw) / 100, 2) : $addFeeRaw;

				$feeBaseType = $insData['fee_base_type'] ?? 'nominal';
				// $feeBaseRaw  = (float)str_replace(['.', ','], '', $insData['fee_base'] ?? 0);
				$feeBaseRaw = parse_money($insData['fee_base']) ?? 0;
				$feeBaseAmt  = ($feeBaseType === 'percent') ? round(($shareAmt * $feeBaseRaw) / 100, 2) : $feeBaseRaw;

				$refFeeType = $insData['referral_fee_type'] ?? 'nominal';
				// $refFeeRaw  = (float)str_replace(['.', ','], '', $insData['referral_fee'] ?? 0);
				$refFeeRaw = parse_money($insData['referral_fee']) ?? 0;
				$refFeeAmt  = ($refFeeType === 'percent') ? round(($shareAmt * $refFeeRaw) / 100, 2) : $refFeeRaw;

				$cashbackType = (($insData['cashback_type'] ?? 'nominal') === 'percent') ? 'percent' : 'nominal';
				$cashbackRaw  = parse_money($insData['cashback'] ?? '');
				$cashbackAmt  = ($cashbackType === 'percent') ? round(($shareAmt * $cashbackRaw) / 100, 2) : round($cashbackRaw, 2);

				// Akumulasi Global untuk Invoice
				$totalAdditionalFee   += $addFeeAmt;
				$totalBrokerageAmount += $commAmt;

				$updateInsData = [
					'commission_percentage'  => $commPct,
					'commission_amount'      => $commAmt,
					'pph23_amount'           => $pph23,
					'net_premium_to_insurer' => $netPremium,
					'additional_fee'         => $addFeeAmt,
					'additional_fee_type'    => $addFeeType,
					'fee_base'               => $feeBaseAmt,
					'fee_base_type'          => $feeBaseType,
					'referral_fee'           => $refFeeAmt,
					'referral_fee_type'      => $refFeeType,
					'cashback'               => $cashbackAmt,
					'cashback_type'          => $cashbackType,
				];

				// Eksekusi Update/Insert ke DB
				if ($insId === 'single') {
					$check = $this->db->get_where('quotation_insurers', ['quotation_id' => $id])->row_array();
					if ($check) {
						$this->db->where('id', $check['id'])->update('quotation_insurers', $updateInsData);
					} else {
						$insurerMaster = $this->db->get_where('insurers', ['name' => $insData['insurer_name']])->row_array();
						$insertData = array_merge($updateInsData, [
							'quotation_id'         => $id,
							'insurer_id'           => $insurerMaster ? $insurerMaster['id'] : 0,
							'insurer_name'         => $insData['insurer_name'],
							'type'                 => 'lead',
							'share_percentage'     => 100,
							'premium_share_amount' => $shareAmt
						]);
						$this->db->insert('quotation_insurers', $insertData);
					}
				} else {
					$this->db->where('quotation_id', $id)
						->where('insurer_id', $insId)
						->update('quotation_insurers', $updateInsData);
				}
			}
		}

		/*
		|--------------------------------------------------------------------------
		| 3. UPDATE EFEKTIF BROKERAGE & TAGIHAN KOMERSIAL KLIEN
		|--------------------------------------------------------------------------
		*/
		$effectiveBrokeragePct = ($totalGrossPremi > 0) ? ($totalBrokerageAmount / $totalGrossPremi) * 100 : 0;

		$newTotalAmount = round(
			($totalGrossPremi - $clientDiscountTotal)
				+ (float) $quotation['policy_cost']
				+ (float) $quotation['stamp_duty']
				+ $extraPremium
				+ $totalAdditionalFee, // Additional fee gabungan ditagihkan ke klien
			2
		);

		/*
		|--------------------------------------------------------------------------
		| 4. UPLOAD LAMPIRAN POLIS
		|--------------------------------------------------------------------------
		*/
		$policyAttachmentFile = null;
		if (!empty($_FILES['policy_attachment']['name'])) {
			$config['upload_path']   = './uploads/policies';
			$config['allowed_types'] = 'pdf|jpg|jpeg|png';
			$config['max_size']      = 5120;
			$config['file_name']     = 'POLIS-' . str_replace('/', '_', $quotation['quotation_no']) . '-' . time();

			if (!is_dir($config['upload_path'])) {
				mkdir($config['upload_path'], 0777, true);
			}

			$this->load->library('upload', $config);
			if ($this->upload->do_upload('policy_attachment')) {
				$uploadData = $this->upload->data();
				$policyAttachmentFile = $uploadData['file_name'];
			} else {
				$this->session->set_flashdata('error', 'Gagal Upload Lampiran Polis: ' . $this->upload->display_errors('', ''));
				redirect('asuransi/quotation/view/' . $id);
				exit;
			}
		}

		$this->db->trans_start();

		/*
		|--------------------------------------------------------------------------
		| 5. UPDATE MASTER QUOTATION
		|--------------------------------------------------------------------------
		*/
		$updateQuotePayload = [
			'status'                   => 'confirmed',
			'policy_no'                => $policyNo,
			'cover_note_no'            => $coverNote,
			'exchange_rate'            => $exchangeRate,
			'others_cost'              => $extraPremium,
			'brokerage_fee_amount'     => $totalBrokerageAmount,
			'brokerage_fee_percentage' => $effectiveBrokeragePct,
			'total_amount'             => $newTotalAmount,
			'updated_at'               => date('Y-m-d H:i:s'),
		];

		if ($policyAttachmentFile !== null) {
			$updateQuotePayload['policy_attachment'] = $policyAttachmentFile;
		}

		$this->db->where('id', $id)->update('quotations', $updateQuotePayload);

		/*
		|--------------------------------------------------------------------------
		| 6. GENERATE INVOICE & ACCOUNTING JOURNAL SNAPSHOT
		|--------------------------------------------------------------------------
		*/

		$installments = $this->db->order_by('term_number', 'ASC')->get_where('quotation_installments', ['quotation_id' => $id])->result_array();

		if (!empty($installments)) {
			$preparedDraftInvoices = [];
			$brokeragePct = $effectiveBrokeragePct; // Pakai rate brokerage baru dari total komisi per asuransi

			$allocGross     = 0.0;
			$allocDisc      = 0.0;
			$lastTermNumber = (int) max(array_column($installments, 'term_number'));

			foreach ($installments as $inst) {
				$termNumber = (int) $inst['term_number'];

				$rowPolicy = ($termNumber === 1) ? (float) $quotation['policy_cost'] : 0.00;
				$rowStamp  = ($termNumber === 1) ? (float) $quotation['stamp_duty'] : 0.00;
				$rowExtra  = ($termNumber === 1) ? $extraPremium : 0.00;
				$rowAddFee = ($termNumber === 1) ? $totalAdditionalFee : 0.00;

				$rowInstallmentAmount = (float) $inst['amount'];
				$isLastTerm           = ($termNumber === $lastTermNumber);
				$termPct              = (float) $inst['percentage'];
				$rowGrossPremium      = $isLastTerm ? round($totalGrossPremi - $allocGross, 2) : round(($totalGrossPremi * $termPct) / 100, 2);
				$rowDiscount          = $isLastTerm ? round($clientDiscountTotal - $allocDisc, 2) : round(($clientDiscountTotal * $termPct) / 100, 2);
				$allocGross          += $rowGrossPremium;
				$allocDisc           += $rowDiscount;


				$rowAmount            = round($rowInstallmentAmount + $rowExtra + $rowAddFee, 2);
				$rowBrokerageGross    = round($rowGrossPremium * $brokeragePct / 100, 2);
				$rowPPh23             = round($rowBrokerageGross * 0.02, 2);
				$rowBrokerageNet      = round($rowBrokerageGross - $rowPPh23, 2);

				$rowPremiumReceivable   = round(($rowGrossPremium - $rowBrokerageGross) + $rowPolicy + $rowStamp + $rowExtra + $rowAddFee, 2);
				$rowBrokerageReceivable = $rowBrokerageGross;
				$rowInsurerPayable      = round($rowPremiumReceivable + $rowPPh23, 2);

				$draftNo = 'DRAFT-' . str_replace('/', '-', $quotation['quotation_no']) . '-T' . $termNumber;

				$preparedDraftInvoices[] = [
					'branch_id'                   => $quotation['branch_id'],
					'client_id'                   => $quotation['client_id'],
					'quotation_id'                => $id,
					'invoice_no'                  => $draftNo,
					'invoice_date'                => date('Y-m-d'),
					'due_date'                    => $inst['due_date'],
					'total_premium_gross'         => $rowGrossPremium,
					'discount_nominal'            => $rowDiscount,
					'brokerage_gross_amount'      => $rowBrokerageGross,
					'pph23_amount'                => $rowPPh23,
					'brokerage_net_amount'        => $rowBrokerageNet,
					'premium_receivable_amount'   => $rowPremiumReceivable,
					'brokerage_receivable_amount' => $rowBrokerageReceivable,
					'insurer_payable_amount'      => $rowInsurerPayable,
					'policy_cost'                 => $rowPolicy,
					'stamp_duty'                  => $rowStamp,
					'total_amount'                => $rowAmount,
					'status'                      => 'draft',
					'created_by'                  => $this->authUser['id'],
					'currency'                    => $quotation['currency'],
					'policy_no'                   => $policyNo,
					'cover_note_no'               => $coverNote,
					'insured_name_qq'             => $quotation['insured_name_qq'],
					'insured_address_qq'          => $quotation['insured_address_qq'],
					'pph23_status'                => 'unpaid',
				];
			}

			if (!empty($preparedDraftInvoices)) {
				$this->db->insert_batch('invoices', $preparedDraftInvoices);
			}

			$this->db->where('quotation_id', $id)->update('quotation_installments', ['is_invoiced' => 1]);
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem internal saat memproses transaksi draf invoice.');
			redirect('asuransi/quotation/view/' . $id);
			exit;
		}

		$docIdentifier = !empty($policyNo) ? "No. Polis: {$policyNo}" : "Cover Note: {$coverNote}";
		$this->audit('quotation', 'update', $id, $quotation, $updateQuotePayload, 'Deal Klien No. Quotation: ' . $quotation['quotation_no'] . ' | ' . $docIdentifier);

		$this->session->set_flashdata('success', "Sip! Dokumen penawaran <strong>" . $quotation['quotation_no'] . "</strong> telah Deal dengan <strong>" . $docIdentifier . "</strong>. Invoice resmi diterbitkan!");
		redirect('asuransi/quotation/view/' . $id);
	}

	/**
	 * Memproses Pembatalan Quotation Slip dengan Opsi Re-use, Clone Placing, atau Void
	 */
	public function cancel_process(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter']);

		$quotation = $this->quote_m->getById($id);
		if (!$quotation) {
			$this->session->set_flashdata('error', 'Data Quotation tidak ditemukan.');
			redirect('asuransi/quotation');
			exit;
		}

		// 📌 REVISI TAHAP 5: Validasi Pembatalan Berjenjang
		// Cek apakah masih ada Invoice terkait penawaran ini yang berstatus aktif (belum cancelled)
		$activeInvoices = $this->db->where('quotation_id', $id)
			->where_not_in('status', ['cancelled'])
			->count_all_results('invoices');

		if ($activeInvoices > 0) {
			$this->session->set_flashdata('error', 'Ditolak! Terdapat ' . $activeInvoices . ' dokumen Invoice yang masih aktif. Sesuai prosedur, silakan instruksikan tim Finance untuk membatalkan (VOID) invoice tersebut terlebih dahulu sebelum membatalkan Quotation.');
			redirect('asuransi/quotation/view/' . $id);
			exit;
		}

		$this->form_validation->set_rules('cancel_reason_type', 'Tipe Pembatalan', 'required|in_list[revision_same,clone_new,void]');
		$this->form_validation->set_rules('cancel_notes', 'Catatan Alasan Pembatalan', 'required|max_length[500]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/quotation/view/' . $id);
			exit;
		}

		$reasonType    = $this->input->post('cancel_reason_type', true);
		$cancelNotes   = strtoupper($this->input->post('cancel_notes', true));
		$placingSlipId = (int) $quotation['placing_slip_id'];

		$this->load->model('Placing_model', 'placing_m');
		$oldPlacing = $this->placing_m->getById($placingSlipId);

		$this->db->trans_start();

		if ($reasonType === 'revision_same') {
			// ==========================================
			// OPTION A: PAKAI PLACING LAMA (ROLLBACK)
			// ==========================================
			$this->db->where('id', $id)->update('quotations', [
				'status'             => 'revised',
				'cancel_reason_type' => 'revision',
				'cancel_notes'       => $cancelNotes,
				'updated_at'         => date('Y-m-d H:i:s')
			]);

			$this->placing_m->updateStatus($placingSlipId, 'approved');

			$flashMsg = 'Dokumen Quotation di-revised. Status Placing lama dikembalikan ke <strong>APPROVED</strong> untuk dikonversi ulang.';
		} elseif ($reasonType === 'clone_new') {
			// ==========================================
			// OPTION B: CLONE / DUPLIKASI PLACING BARU
			// ==========================================
			$this->db->where('id', $id)->update('quotations', [
				'status'             => 'revised',
				'cancel_reason_type' => 'revision',
				'cancel_notes'       => $cancelNotes . ' (CLONED TO NEW PLACING)',
				'updated_at'         => date('Y-m-d H:i:s')
			]);

			$this->placing_m->updateStatus($placingSlipId, 'rejected'); // Kunci placing lama

			// Generate Nomor Placing Baru
			$this->load->model('User_model');
			$branches   = $this->User_model->getBranches();
			$branchCode = 'HQ';
			foreach ($branches as $b) {
				if ($b['id'] == $this->authUser['branch_id']) {
					$branchCode = $b['code'];
					break;
				}
			}
			$newPlacingNo = $this->placing_m->generatePlacingNumber($branchCode);

			// Duplikasi Header Placing
			$newPlacingData = [
				'branch_id'              => $oldPlacing['branch_id'],
				'client_id'              => $oldPlacing['client_id'],
				'marketing_id'           => $oldPlacing['marketing_id'] ?? null,
				'placing_no'             => $newPlacingNo,
				'type_of_cover'          => $oldPlacing['type_of_cover'],
				'requires_occupancy'     => $oldPlacing['requires_occupancy'] ?? 0,
				'tariff_scheme'          => $oldPlacing['tariff_scheme'] ?? 'none',
				'motor_cover_type'       => $oldPlacing['motor_cover_type'] ?? null,
				'extended_type_of_cover' => $oldPlacing['extended_type_of_cover'] ?? null,
				'insured_name_qq'        => $oldPlacing['insured_name_qq'] ?? null,
				'insured_address_qq'     => $oldPlacing['insured_address_qq'] ?? null,
				'clauses_extensions'     => $oldPlacing['clauses_extensions'] ?? null,
				'period_start'           => $oldPlacing['period_start'],
				'period_end'             => $oldPlacing['period_end'],
				'currency'               => $oldPlacing['currency'] ?? 'IDR',
				'insurer_name'           => $oldPlacing['insurer_name'],
				'status'                 => 'approved',
				'created_by'             => $this->authUser['id'],
				'usd_rate'               => $oldPlacing['usd_rate'] ?? null,
				// Hasil approve placing lama ikut disalin (placing baru langsung APPROVED)
				'brokerage_fee_percentage' => $oldPlacing['brokerage_fee_percentage'] ?? null,
				'total_sum_insured'        => $oldPlacing['total_sum_insured'] ?? 0,
				'total_premium_gross'      => $oldPlacing['total_premium_gross'] ?? 0,
				'policy_cost'              => $oldPlacing['policy_cost'] ?? 0,
				'stamp_duty'               => $oldPlacing['stamp_duty'] ?? 0,
				'total_amount'             => $oldPlacing['total_amount'] ?? 0,
				'ojk_override_reason'      => $oldPlacing['ojk_override_reason'] ?? null,
				'ojk_override_by'          => $oldPlacing['ojk_override_by'] ?? null,
				'ojk_override_at'          => $oldPlacing['ojk_override_at'] ?? null,
			];

			$this->db->insert('placing_slips', $newPlacingData);
			$newPlacingId = $this->db->insert_id();

			// Duplikasi Item Aset Risiko
			$oldItems = $this->db->get_where('placing_items', ['placing_slip_id' => $placingSlipId])->result_array();
			if (!empty($oldItems)) {
				$newItems = [];
				foreach ($oldItems as $it) {
					unset($it['id']);
					$it['placing_slip_id'] = $newPlacingId;
					$newItems[] = $it;
				}
				$this->db->insert_batch('placing_items', $newItems);
			}

			// Duplikasi Perluasan Jaminan (rate, basis, premi & indemnity ikut disalin)
			$oldExts = $this->db->get_where('placing_extensions', ['placing_slip_id' => $placingSlipId])->result_array();
			if (!empty($oldExts)) {
				$newExts = [];
				foreach ($oldExts as $ex) {
					unset($ex['id']);
					$ex['placing_slip_id'] = $newPlacingId;
					$newExts[] = $ex;
				}
				$this->db->insert_batch('placing_extensions', $newExts);
			}

			$flashMsg = "Sukses! Placing lama diarsip dan **Placing Baru ({$newPlacingNo})** berhasil diduplikasi dengan status APPROVED!";
		} else {
			// ==========================================
			// VOID MUTLAK
			// ==========================================
			$this->db->where('id', $id)->update('quotations', [
				'status'             => 'cancelled',
				'cancel_reason_type' => 'void',
				'cancel_notes'       => $cancelNotes,
				'updated_at'         => date('Y-m-d H:i:s')
			]);

			$this->placing_m->updateStatus($placingSlipId, 'cancelled');
			$this->session->unset_userdata('approved_rates_' . $placingSlipId);

			$flashMsg = 'Transaksi resmi dibatalkan MUTLAK (VOID).';
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->session->set_flashdata('error', 'Terjadi kesalahan sistem saat memproses pembatalan.');
			redirect('asuransi/quotation/view/' . $id);
		} else {
			$this->session->set_flashdata('success', $flashMsg);
			redirect('asuransi/quotation');
		}
	}
}
