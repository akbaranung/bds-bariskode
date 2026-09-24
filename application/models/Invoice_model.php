<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Invoice_model extends CI_Model
{
	private const TABLE = 'invoices';
	private const TABLE_QUOTATIONS = 'quotations';

	/**
	 * Menampilkan daftar data Invoice dengan filter Kantor Cabang & Pencarian
	 */

	public function getData(int $limit, int $offset, ?string $search = null, ?int $branchId = null): array
	{
		// Menggunakan LEFT JOIN ke users untuk mengantisipasi draf otomatis jika created_by bermasalah
		$this->db->select('i.*, c.name as client_name, u.username as creator_username, q.quotation_no')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->join('users u', 'u.id = i.created_by', 'left')
			->where('i.deleted_at', null);

		// BENTENG ISOLASI CABANG: Finance hanya melihat invoice milik cabangnya saja (kecuali HQ pusat)
		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('i.invoice_no', $search)
				->or_like('c.name', $search)
				->or_like('i.insured_name_qq', $search)
				->or_like('q.quotation_no', $search)
				->group_end();
		}

		return $this->db->order_by('i.id', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	/**
	 * Menghitung total data invoice untuk keperluan limitasi halaman pagination
	 */
	public function countData(?string $search = null, ?int $branchId = null): int
	{
		// FIX BLIND SPOT: Samakan susunan JOIN dengan getData agar kalkulasi baris akurat
		$this->db->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('i.invoice_no', $search)
				->or_like('c.name', $search)
				->or_like('i.insured_name_qq', $search)
				->or_like('q.quotation_no', $search) // Sekarang aman mencari berdasarkan no quotation
				->group_end();
		}

		return $this->db->count_all_results();
	}

	/**
	 * Mengambil detail lengkap satu data Invoice beserta informasi induk penawarannya
	 */
	public function getById(int $id): ?array
	{
		return $this->db->select('i.*, c.name as client_name, c.code as client_code, c.address as client_address, q.quotation_no, q.type_of_cover, q.insurer_name, q.period_start, q.period_end')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.id', $id)
			->where('i.deleted_at', null)
			->get()
			->row_array();
	}

	/**
	 * Mengambil daftar Quotation yang sudah berstatus 'confirmed' (Disetujui Klien) dan siap ditagih oleh Finance
	 */
	public function getConfirmedQuotations(?int $branchId = null): array
	{
		$this->db->select('q.id, q.quotation_no, c.name as client_name')
			->from('quotations q')
			->join('clients c', 'c.id = q.client_id')
			->where('q.status', 'confirmed') // Hanya ambil yang sudah deal komersial
			->where('q.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('q.branch_id', $branchId);
		}

		return $this->db->order_by('q.id', 'DESC')->get()->result_array();
	}

	/**
	 * Mengambil daftar termin cicilan yang sudah CONFIRMED tapi BELUM diterbitkan Invoice-nya
	 */
	public function getPendingInstallments(?int $branchId = null): array
	{
		$this->db->select('qi.id as installment_id, qi.term_number, qi.percentage, qi.amount, q.id as quotation_id, q.quotation_no, c.name as client_name')
			->from('quotation_installments qi')
			->join('quotations q', 'q.id = qi.quotation_id')
			->join('clients c', 'c.id = q.client_id')
			->where('q.status', 'confirmed')
			->where('qi.is_invoiced', 0); // Kunci pengaman: Hanya ambil yang belum dibikin invoice

		if ($branchId !== null) {
			$this->db->where('q.branch_id', $branchId);
		}

		return $this->db->order_by('q.id', 'DESC')->order_by('qi.term_number', 'ASC')->get()->result_array();
	}

	/**
	 * PROSES UTAMA FINANCE MULTI-TERMIN: Menyimpan Invoice per Termin & Mengunci Flag Cicilan
	 */
	public function insertInstallmentTransaction(array $invoiceData, int $installmentId, int $quotationId): bool
	{
		$this->db->trans_start();

		// 1. Masukkan data invoice termin ke tabel invoices
		$this->db->insert('invoices', $invoiceData);

		// 2. Kunci flag is_invoiced pada tabel anak agar tidak dibikin invoice ganda
		$this->db->where('id', $installmentId)->update('quotation_installments', ['is_invoiced' => 1]);

		// 3. Periksa apakah seluruh termin untuk quotation ini sudah di-invoice-kan semua?
		$remaining = $this->db->where('quotation_id', $quotationId)
			->where('is_invoiced', 0)
			->count_all_results('quotation_installments');

		// Jika sudah tidak ada termin tersisa (semua sudah jadi invoice), naikkan status quotation induk menjadi 'invoiced'
		if ($remaining === 0) {
			$this->db->where('id', $quotationId)->update('quotations', ['status' => 'invoiced']);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Auto-numbering generator khusus nomor Invoice resmi perusahaan
	 * Format Output: INV/KodeCabang/TahunBulan/NomorUrut, e.g., INV/HQ/202606/0001
	 */
	public function generateInvoiceNumber(string $branchCode): string
	{
		$yearMonth = date('Ym');
		$prefix = "INV/" . $branchCode . "/" . $yearMonth . "/";

		$lastRecord = $this->db->select('invoice_no')
			->like('invoice_no', $prefix, 'after')
			->order_by('id', 'DESC')
			->limit(1)
			->get(self::TABLE)
			->row_array();

		if ($lastRecord) {
			$lastNumber = (int) substr($lastRecord['invoice_no'], -4);
			$nextNumber = $lastNumber + 1;
		} else {
			$nextNumber = 1;
		}

		return $prefix . sprintf('%04d', $nextNumber);
	}

	/**
	 * 📌 [TAHAP 5 SIMPEL] Ambil daftar Klien yang memiliki sisa piutang/outstanding invoice
	 */
	public function getOutstandingData(int $limit, int $offset, ?string $search = null, ?int $branchId = null): array
	{
		// 1. Tarik nasabah yang punya invoice belum lunas (unpaid / partially_paid)
		$this->db->select('DISTINCT(c.id) as client_id, c.name as client_name, c.code as client_code, c.phone as client_phone', false)
			->from('clients c')
			->join('invoices i', 'i.client_id = c.id')
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('c.name', $search)
				->or_like('c.code', $search)
				->or_like('i.invoice_no', $search)
				->group_end();
		}

		$clients = $this->db->order_by('c.name', 'ASC')
			->limit($limit, $offset)
			->get()
			->result_array();

		if (empty($clients)) {
			return [];
		}

		// 2. Looping per Klien untuk mengambil daftar invoice aktif & hitung sisa piutangnya
		foreach ($clients as &$cli) {
			$invoices = $this->db->select('i.id, i.invoice_no, i.due_date, i.total_amount, i.currency, q.quotation_no, q.insured_name_qq')
				->from('invoices i')
				->join('quotations q', 'q.id = i.quotation_id')
				->where('i.client_id', $cli['client_id'])
				->where_in('i.status', ['unpaid', 'partially_paid'])
				->where('i.deleted_at', null)
				->order_by('i.due_date', 'ASC')
				->get()
				->result_array();

			$totalClientOutstanding = 0;
			foreach ($invoices as &$inv) {
				// Hitung total setoran yang sudah masuk untuk invoice ini
				$paid = $this->db->select('COALESCE(SUM(amount_paid), 0) as total_paid')
					->where('invoice_id', $inv['id'])
					->get('invoice_payments')
					->row()->total_paid;

				$inv['total_paid']         = (float) $paid;
				$inv['outstanding_amount'] = (float) $inv['total_amount'] - (float) $paid;
				$totalClientOutstanding   += $inv['outstanding_amount'];
			}

			$cli['invoices']          = $invoices;
			$cli['total_outstanding'] = $totalClientOutstanding;
		}

		return $clients;
	}

	/**
	 * 📌 [TAHAP 5 SIMPEL] Hitung total Klien yang menunggak untuk pagination
	 */
	public function countOutstandingData(?string $search = null, ?int $branchId = null): int
	{
		$this->db->select('COUNT(DISTINCT c.id) as total_clients', false)
			->from('clients c')
			->join('invoices i', 'i.client_id = c.id')
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('c.name', $search)
				->or_like('c.code', $search)
				->or_like('i.invoice_no', $search)
				->group_end();
		}

		$row = $this->db->get()->row_array();
		return (int) ($row['total_clients'] ?? 0);
	}

	/**
	 * 📌 [TAHAP 5 REVISI] Tarik summary tunggakan per nasabah
	 */
	public function getOutstandingClientsSummary(int $limit, int $offset, ?string $search = null, ?int $branchId = null): array
	{
		$this->db->select('DISTINCT(c.id) as client_id, c.name as client_name, c.code as client_code, c.phone as client_phone', false)
			->from('clients c')
			->join('invoices i', 'i.client_id = c.id')
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('c.name', $search)
				->or_like('c.code', $search)
				->group_end();
		}

		$clients = $this->db->order_by('c.name', 'ASC')
			->limit($limit, $offset)
			->get()
			->result_array();

		if (empty($clients)) return [];

		$today = strtotime(date('Y-m-d'));

		foreach ($clients as &$cli) {
			$invs = $this->db->select('i.id, i.due_date, i.total_amount')
				->from('invoices i')
				->where('i.client_id', $cli['client_id'])
				->where_in('i.status', ['unpaid', 'partially_paid'])
				->where('i.deleted_at', null)
				->get()
				->result_array();

			$totalInvCount = 0;
			$lancarCount   = 0;
			$overdueCount  = 0;
			$totalNominal  = 0;

			foreach ($invs as $inv) {
				$paid = $this->db->select('COALESCE(SUM(amount_paid), 0) as total_paid')
					->where('invoice_id', $inv['id'])
					->get('invoice_payments')
					->row()->total_paid;

				$net = (float)$inv['total_amount'] - (float)$paid;
				if ($net <= 0) continue;

				$totalInvCount++;
				$totalNominal += $net;

				$dueDate = strtotime($inv['due_date']);
				if ($today <= $dueDate) {
					$lancarCount++;
				} else {
					$overdueCount++;
				}
			}

			$cli['total_inv']      = $totalInvCount;
			$cli['lancar_count']   = $lancarCount;
			$cli['overdue_count']  = $overdueCount;
			$cli['total_nominal']  = $totalNominal;
		}

		return $clients;
	}

	/**
	 * 📌 [TAHAP 5 REVISI] Hitung total nasabah menunggak untuk pagination
	 */
	public function countOutstandingClients(?string $search = null, ?int $branchId = null): int
	{
		$this->db->select('COUNT(DISTINCT c.id) as total', false)
			->from('clients c')
			->join('invoices i', 'i.client_id = c.id')
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('c.name', $search)
				->or_like('c.code', $search)
				->group_end();
		}
		$this->db->order_by('i.due_date', 'DESC');

		$res = $this->db->get()->row_array();
		return (int)($res['total'] ?? 0);
	}

	/**
	 * Mengambil daftar Rekening Bank Resmi yang berstatus AKTIF
	 */
	public function getActiveBanks(?string $currency = null): array
	{
		$this->db->where('is_active', 1);
		if (!empty($currency)) {
			$this->db->where('currency', $currency);
		}
		return $this->db->order_by('currency', 'ASC')->order_by('bank_name', 'ASC')->get('master_banks')->result_array();
	}

	/**
	 * Mengambil seluruh data Invoice (Semua Termin) milik satu Quotation ID (Kasus TipTop)
	 */
	public function getAllInvoicesByQuotation(int $quotationId): array
	{
		return $this->db->select('i.*, c.name as client_name, c.code as client_code, c.address as client_address, q.quotation_no, q.type_of_cover, q.insurer_name, q.period_start, q.period_end, q.total_premium_gross as quote_gross, q.discount_nominal as quote_discount')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.quotation_id', $quotationId)
			->where('i.deleted_at', null)
			->order_by('i.id', 'ASC')
			->get()
			->result_array();
	}

	// =========================================================================
	// 📌 [PHASE 4 - EXECUTIVE REPORTS] QUERY AGEING & PRODUCTION REPORTS
	// =========================================================================

	/**
	 * 1. Laporan Ageing Piutang Klien (Aging Receivables)
	 * Mengelompokkan sisa piutang berdasarkan interval jatuh tempo:
	 * Current (Belum JT), 1-30 Hari, 31-60 Hari, 61-90 Hari, & >90 Hari
	 */
	public function getAgingReceivables(?int $branchId = null, ?int $clientId = null): array
	{
		$this->db->select('i.id, i.invoice_no, i.invoice_date, i.due_date, i.total_amount, i.currency, c.name as client_name, c.code as client_code, q.quotation_no, q.insurer_name')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where_in('i.status', ['unpaid', 'partially_paid'])
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($clientId)) {
			$this->db->where('i.client_id', $clientId);
		}

		$invoices = $this->db->order_by('i.due_date', 'ASC')->get()->result_array();
		if (empty($invoices)) return [];

		$today = strtotime(date('Y-m-d'));

		foreach ($invoices as &$inv) {
			// Hitung total setoran yang sudah masuk
			$paid = $this->db->select('COALESCE(SUM(amount_paid), 0) as total_paid')
				->where('invoice_id', $inv['id'])
				->get('invoice_payments')
				->row()->total_paid;

			$netOutstanding = (float)$inv['total_amount'] - (float)$paid;
			$inv['total_paid']      = (float)$paid;
			$inv['net_outstanding'] = $netOutstanding;

			// Hitung Selisih Hari Jatuh Tempo
			$dueDate = strtotime($inv['due_date']);
			$diffDays = floor(($today - $dueDate) / (60 * 60 * 24));

			// Bucket Agregasi Ageing
			$inv['current_amount'] = 0;
			$inv['days_1_30']      = 0;
			$inv['days_31_60']     = 0;
			$inv['days_61_90']     = 0;
			$inv['days_over_90']   = 0;

			if ($diffDays <= 0) {
				$inv['current_amount'] = $netOutstanding; // Belum Jatuh Tempo
			} elseif ($diffDays >= 1 && $diffDays <= 30) {
				$inv['days_1_30'] = $netOutstanding;
			} elseif ($diffDays >= 31 && $diffDays <= 60) {
				$inv['days_31_60'] = $netOutstanding;
			} elseif ($diffDays >= 61 && $diffDays <= 90) {
				$inv['days_61_90'] = $netOutstanding;
			} else {
				$inv['days_over_90'] = $netOutstanding;
			}

			$inv['overdue_days'] = ($diffDays > 0) ? $diffDays : 0;
		}

		return $invoices;
	}

	/**
	 * 2. Laporan Ageing Utang Premi Asuransi (Aging Payables) - FIX COLUMN ERR 1054
	 */
	public function getAgingPayables(?int $branchId = null): array
	{
		// 📌 FIX: i.insurer_name diubah menjadi q.insurer_name
		$this->db->select('i.id as invoice_id, i.invoice_no, i.invoice_date, i.total_premium_gross, i.policy_cost, i.stamp_duty, q.insurer_name, c.name as client_name, q.quotation_no, q.brokerage_fee_percentage')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->join('insurer_disbursements d', 'd.invoice_id = i.id', 'left')
			->where('i.status', 'paid') // Hanya invoice yang sudah dilunasi klien
			->where('d.id', null)       // Belum pernah disetor/dilunasi ke Asuransi
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		$payables = $this->db->order_by('i.invoice_date', 'ASC')->get()->result_array();
		if (empty($payables)) return [];

		$today = strtotime(date('Y-m-d'));

		foreach ($payables as &$p) {
			$grossPremium   = (float)$p['total_premium_gross'];
			$brokeragePct   = (float)$p['brokerage_fee_percentage'];
			$grossBrokerage = ($grossPremium * $brokeragePct) / 100;
			$policyCost     = (float)$p['policy_cost'];
			$stampDuty      = (float)$p['stamp_duty'];

			// Hak Net Settlement Asuransi
			$netPayable = ($grossPremium - $grossBrokerage) + $policyCost + $stampDuty;
			$p['net_payable'] = $netPayable;

			$invDate  = strtotime($p['invoice_date']);
			$holdingDays = floor(($today - $invDate) / (60 * 60 * 24));
			$p['holding_days'] = $holdingDays;
		}

		return $payables;
	}

	/**
	 * 3. Laporan Rekapitulasi Produksi & Pendapatan Komisi (Production & Brokerage Report)
	 */
	public function getProductionReport(string $fromDate, string $toDate, ?int $branchId = null): array
	{
		$this->db->select('i.invoice_no, i.invoice_date, i.total_premium_gross, i.policy_cost, i.stamp_duty, i.total_amount, i.currency, c.name as client_name, q.quotation_no, q.insurer_name, q.type_of_cover, q.brokerage_fee_percentage')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.deleted_at', null)
			->where('i.invoice_date >=', $fromDate)
			->where('i.invoice_date <=', $toDate);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		$list = $this->db->order_by('i.invoice_date', 'ASC')->get()->result_array();

		foreach ($list as &$row) {
			$gross          = (float)$row['total_premium_gross'];
			$brokPct        = (float)$row['brokerage_fee_percentage'];
			$grossBrokerage = ($gross * $brokPct) / 100;
			$pph23          = $grossBrokerage * 0.02;
			$netBrokerage   = $grossBrokerage - $pph23;

			$row['gross_brokerage'] = $grossBrokerage;
			$row['pph23_amount']    = $pph23;
			$row['net_brokerage']   = $netBrokerage;
		}

		return $list;
	}

	// =========================================================================
	// 📌 [PHASE 4 COMPLETE] NEW METHODS FOR FEE BASE & COVER TYPE REPORTS
	// =========================================================================

	/**
	 * 4.3 Laporan Pendapatan Lain (Fee Base, Additional Fee, & Referral/Cashback)
	 */
	public function getFeeBaseReport(string $fromDate, string $toDate, ?int $branchId = null): array
	{
		$this->db->select('i.invoice_no, i.invoice_date, c.name as client_name, q.quotation_no, q.additional_fee, q.fee_base, q.cashback, q.currency')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.deleted_at', null)
			->where('i.invoice_date >=', $fromDate)
			->where('i.invoice_date <=', $toDate)
			->group_start()
			->where('q.additional_fee >', 0)
			->or_where('q.fee_base >', 0)
			->or_where('q.cashback >', 0)
			->group_end();

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		return $this->db->order_by('i.invoice_date', 'ASC')->get()->result_array();
	}

	/**
	 * 4.4 Laporan Produksi Terkelompok Berdasarkan Jenis Asuransi (Type of Cover)
	 */
	public function getProductionByCoverReport(string $fromDate, string $toDate, ?int $branchId = null): array
	{
		$this->db->select('q.type_of_cover, COUNT(i.id) as total_policies, SUM(i.total_premium_gross) as total_gross_premium, SUM(i.policy_cost) as total_policy_cost, SUM(i.stamp_duty) as total_stamp_duty, SUM(i.total_amount) as total_invoice_amount, AVG(q.brokerage_fee_percentage) as avg_brokerage_pct')
			->from('invoices i')
			->join('quotations q', 'q.id = i.quotation_id')
			->where('i.deleted_at', null)
			->where('i.invoice_date >=', $fromDate)
			->where('i.invoice_date <=', $toDate);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		$reports = $this->db->group_by('q.type_of_cover')
			->order_by('total_gross_premium', 'DESC')
			->get()
			->result_array();

		foreach ($reports as &$r) {
			$gross     = (float)$r['total_gross_premium'];
			$avgBrok   = (float)$r['avg_brokerage_pct'];
			$grossBrok = ($gross * $avgBrok) / 100;

			$r['estimated_brokerage'] = $grossBrok;
			$r['estimated_pph23']     = $grossBrok * 0.02;
			$r['estimated_net_brok']   = $grossBrok - $r['estimated_pph23'];
		}

		return $reports;
	}
}
