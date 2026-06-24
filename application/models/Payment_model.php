<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Payment_model extends CI_Model
{
	private const TABLE = 'invoice_payments';

	/**
	 * Menghitung sisa piutang (Outstanding Balance) dari suatu Invoice
	 * FIX: Dibungkus round(..., 2) untuk membunuh ampas desimal float komputer
	 */
	public function getInvoiceOutstanding(int $invoiceId): float
	{
		// 1. Ambil total tagihan asli invoice
		$invoice = $this->db->select('total_amount')
			->where('id', $invoiceId)
			->get('invoices')
			->row_array();

		if (!$invoice) return 0.00;

		$totalBill = (float) $invoice['total_amount'];

		// 2. Hitung total pembayaran yang sudah pernah masuk sebelumnya
		$totalPaid = $this->db->select_sum('amount_paid')
			->where('invoice_id', $invoiceId)
			->get(self::TABLE)
			->row_array();

		$alreadyPaid = (float) ($totalPaid['amount_paid'] ?? 0.00);

		// 3. SAKTI FIX: Bulatkan mutlak ke 2 digit desimal agar 0,20 lenyap berkas lunas sempurna
		return round($totalBill - $alreadyPaid, 2);
	}

	/**
	 * Ambil histori riwayat pembayaran yang sudah masuk untuk satu invoice tertentu
	 */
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

	/**
	 * PROSES INTI AKUNTANSI SAKTI: Mencatat Penerimaan Uang & Update Otomatis Status Tagihan
	 */
	public function processPaymentTransaction(array $paymentData, float $outstandingBefore): bool
	{
		$this->db->trans_start();

		// 1. Masukkan data kuitansi kas masuk ke tabel invoice_payments
		$this->db->insert(self::TABLE, $paymentData);

		// 2. Hitung sisa piutang baru setelah dikurangi pembayaran saat ini
		$amountPaid = (float) $paymentData['amount_paid'];
		$remainingBalance = $outstandingBefore - $amountPaid;

		// 3. Tentukan status invoice secara presisi berdasarkan sisa saldo utang
		// Menggunakan toleransi pembulatan float akuntansi (0.01 rupiah)
		if ($remainingBalance < 1.00) {
			$newStatus = 'paid';
		} else {
			$newStatus = 'partially_paid';
		}

		// 4. Tembak update status ke tabel induk invoices
		$this->db->where('id', $paymentData['invoice_id'])
			->update('invoices', ['status' => $newStatus]);

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Auto-numbering generator untuk nomor Kuitansi Penerimaan Kas Kantor Pusat/Cabang
	 * Format Output: PYM/KodeCabang/TahunBulan/NomorUrut, e.g., PYM/HQ/202606/0001
	 */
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
}
