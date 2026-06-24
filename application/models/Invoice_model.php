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
		$this->db->select('i.*, c.name as client_name, u.username as creator_username, q.quotation_no')
			->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->join('quotations q', 'q.id = i.quotation_id')
			->join('users u', 'u.id = i.created_by')
			->where('i.deleted_at', null);

		// BENTENG ISOLASI CABANG: Finance hanya melihat invoice milik cabangnya saja (kecuali HQ pusat)
		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('i.invoice_no', $search)
				->or_like('c.name', $search)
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
		$this->db->from('invoices i')
			->join('clients c', 'c.id = i.client_id')
			->where('i.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('i.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('i.invoice_no', $search)
				->or_like('c.name', $search)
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
}
