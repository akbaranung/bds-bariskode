<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Payment_model extends CI_Model
{
	private const TABLE = 'invoice_payments';

	/**
	 * Menghitung sisa piutang (Outstanding Balance) dari suatu Invoice
	 */
	public function getInvoiceOutstanding(int $invoiceId): float
	{
		$invoice = $this->db->select('total_amount')
			->where('id', $invoiceId)
			->get('invoices')
			->row_array();

		if (!$invoice) return 0.00;

		$totalBill = (float) $invoice['total_amount'];

		$totalPaid = $this->db->select_sum('amount_paid')
			->where('invoice_id', $invoiceId)
			->get(self::TABLE)
			->row_array();

		$alreadyPaid = (float) ($totalPaid['amount_paid'] ?? 0.00);

		return round($totalBill - $alreadyPaid, 2);
	}

	public function getPaymentsByInvoice(int $invoiceId): array
	{
		return $this->db->select('p.*, u.username as finance_officer')
			->from('invoice_payments p')
			->join('users u', 'u.id = p.created_by')
			->where('p.invoice_id', $invoiceId)
			->order_by('p.id', 'ASC')
			->get()
			->result_array();
	}

	public function processPaymentTransaction(
		array $paymentData,
		string $newStatus
	): bool {
		/*
    |--------------------------------------------------------------------------
    | 1. INSERT PAYMENT
    |--------------------------------------------------------------------------
    */

		$inserted = $this->db->insert(
			self::TABLE,
			$paymentData
		);

		if (!$inserted) {
			return false;
		}

		/*
    |--------------------------------------------------------------------------
    | 2. UPDATE INVOICE STATUS
    |--------------------------------------------------------------------------
    */

		return (bool) $this->db
			->where(
				'id',
				$paymentData['invoice_id']
			)
			->update(
				'invoices',
				[
					'status' => $newStatus,
					'updated_at' => date('Y-m-d H:i:s'),
				]
			);
	}

	public function countPaymentsByInvoice(int $invoiceId): int
	{
		return (int)$this->db->where('invoice_id', $invoiceId)->count_all_results(self::TABLE);
	}

	public function generatePaymentNumber(string $branchCode): string
	{
		$yearMonth = date('Ym');
		$prefix = "PYM/" . $branchCode . "/" . $yearMonth . "/";

		$lastRecord = $this->db->select('payment_no')
			->like('payment_no', $prefix, 'after')
			->order_by('id', 'DESC')
			->limit(1)
			->get(self::TABLE)
			->row_array();

		if ($lastRecord) {
			$lastNumber = (int) substr($lastRecord['payment_no'], -4);
			$nextNumber = $lastNumber + 1;
		} else {
			$nextNumber = 1;
		}

		return $prefix . sprintf('%04d', $nextNumber);
	}

	public function getInsurerDisbursementByInvoice(int $invoiceId): ?array
	{
		return $this->db->select('d.*, u.username as officer_name')
			->from('insurer_disbursements d')
			->join('users u', 'u.id = d.created_by')
			->where('d.invoice_id', $invoiceId)
			->get()
			->row_array();
	}

	public function generateDisbursementNumber(string $branchCode): string
	{
		$yearMonth = date('Ym');
		$prefix = "DISB/" . $branchCode . "/" . $yearMonth . "/";

		$lastRecord = $this->db->select('disbursement_no')
			->like('disbursement_no', $prefix, 'after')
			->order_by('id', 'DESC')
			->limit(1)
			->get('insurer_disbursements')
			->row_array();

		if ($lastRecord) {
			$lastNumber = (int) substr($lastRecord['disbursement_no'], -4);
			$nextNumber = $lastNumber + 1;
		} else {
			$nextNumber = 1;
		}

		return $prefix . sprintf('%04d', $nextNumber);
	}

	// =========================================================================
	// 📌 [PHASE 3 - NEW METHODS] MONITORING & PENGELOLAAN PPH 23
	// =========================================================================

	/**
	 * Tarik data rekapitulasi PPh 23 dengan filter periode, cabang, dan status
	 */
	public function getPph23Report(int $limit, int $offset, ?string $fromDate = null, ?string $toDate = null, ?string $status = null, ?int $branchId = null): array
	{
		$this->db->select('i.id as invoice_id, i.invoice_no, i.invoice_date, i.total_premium_gross, i.pph23_status, i.pph23_bupot_no, i.pph23_bupot_date, i.pph23_bupot_file, q.quotation_no, q.insurer_name, q.brokerage_fee_percentage, c.name as client_name')
			->from('invoices i')
			->join('quotations q', 'q.id = i.quotation_id')
			->join('clients c', 'c.id = i.client_id')
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($fromDate) && !empty($toDate)) {
			$this->db->where('i.invoice_date >=', $fromDate)
				->where('i.invoice_date <=', $toDate);
		}

		if (!empty($status) && $status !== 'all') {
			$this->db->where('i.pph23_status', $status);
		}

		return $this->db->order_by('i.invoice_date', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	public function countPph23Report(?string $fromDate = null, ?string $toDate = null, ?string $status = null, ?int $branchId = null): int
	{
		$this->db->from('invoices i')
			->join('quotations q', 'q.id = i.quotation_id')
			->join('clients c', 'c.id = i.client_id')
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($fromDate) && !empty($toDate)) {
			$this->db->where('i.invoice_date >=', $fromDate)
				->where('i.invoice_date <=', $toDate);
		}

		if (!empty($status) && $status !== 'all') {
			$this->db->where('i.pph23_status', $status);
		}

		return $this->db->count_all_results();
	}

	/**
	 * Update data Bukti Potong PPh 23 dari Asuransi
	 */
	public function updatePph23Bupot(int $invoiceId, array $data): bool
	{
		return $this->db->where('id', $invoiceId)->update('invoices', $data);
	}
}
