<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Quotation_model extends CI_Model
{
	private const TABLE = 'quotations';
	private const TABLE_ITEMS = 'quotation_items';

	/**
	 * Menarik daftar penawaran (Quotation) dengan filter cabang (Branch Isolation) & pencarian
	 */
	public function getData(int $limit, int $offset, ?string $search = null, ?int $branchId = null, ?string $invoiceState = null): array
	{
		$this->db->select('q.*, c.name as client_name, u.nama as creator_username')
			->select($this->invoiceStateSql() . ' AS invoice_state', false)
			->select('(SELECT COUNT(*) FROM quotation_installments qi WHERE qi.quotation_id = q.id) AS installment_count', false)
			->from('quotations q')
			->join('clients c', 'c.id = q.client_id')
			->join('users u', 'u.id = q.created_by')
			->where('q.deleted_at', null);

		// BENTENG ISOLASI CABANG: Jika bukan akun pusat (HQ), batasi data murni milik cabangnya saja
		if ($branchId !== null) {
			$this->db->where('q.branch_id', $branchId);
		}

		$this->applyInvoiceFilter($invoiceState);

		if (!empty($search)) {
			$this->db->group_start()
				->like('q.quotation_no', $search)
				->or_like('c.name', $search)
				->or_like('q.type_of_cover', $search)
				->group_end();
		}

		return $this->db->order_by('q.id', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	/**
	 * Menghitung total data penawaran untuk keperluan limitasi halaman pagination
	 */
	public function countData(?string $search = null, ?int $branchId = null, ?string $invoiceState = null): int
	{
		$this->db->from('quotations q')
			->join('clients c', 'c.id = q.client_id')
			->where('q.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('q.branch_id', $branchId);
		}

		$this->applyInvoiceFilter($invoiceState);

		if (!empty($search)) {
			$this->db->group_start()
				->like('q.quotation_no', $search)
				->or_like('c.name', $search)
				->group_end();
		}

		return $this->db->count_all_results();
	}

	/**
	 * Mengambil detail lengkap satu data Quotation beserta anak-anak item asetnya (One-to-Many)
	 */
	public function getById(int $id): ?array
	{
		// 1. Ambil data induk penawaran
		$quotation = $this->db->select('q.*, c.name as client_name, c.code as client_code, c.address as client_address, u.nama as created_by_name')
			->from('quotations q')
			->join('clients c', 'c.id = q.client_id')
			->join('users u', 'u.id = q.created_by')
			->where('q.id', $id)
			->where('q.deleted_at', null)
			->get()
			->row_array();

		if (!$quotation) {
			return null;
		}

		// 2. Ambil data rincian item aset yang dijaminkan (Tabel Anak)
		$quotation['items'] = $this->db->where('quotation_id', $id)
			->get(self::TABLE_ITEMS)
			->result_array();

		return $quotation;
	}

	/**
	 * PROSES UTAMA: Menyimpan data ke tabel Induk & tabel Anak sekaligus (Double-Table Insert)
	 * * @param array $parentData Data penampung untuk tabel 'quotations'
	 * @param array $itemsData Koleksi array multidimensi untuk tabel 'quotation_items'
	 */
	public function insertTransaction(array $parentData, array $itemsData, array $installmentsData = []): bool
	{
		// Mulai transaksi database aman
		$this->db->trans_start();

		// 1. Amankan nomor urut quotation baru di internal database
		$this->db->insert(self::TABLE, $parentData);

		// Tangkap ID Primary Key yang baru saja tercipta dari tabel induk quotations
		$quotationId = $this->db->insert_id();

		// 2. Siapkan dan rapihkan data item aset untuk dimasukkan masal ke tabel anak
		$preparedItems = [];
		foreach ($itemsData as $item) {
			$preparedItems[] = [
				'quotation_id'     => $quotationId, // Ikat ke ID induk yang baru jadi di atas
				'occupancy_code'   => $item['occupancy_code'],
				'interest_insured' => $item['interest_insured'],
				'risk_location'    => $item['risk_location'],
				'sum_insured'      => $item['sum_insured'],
				'rate_percentage'  => $item['rate_percentage'],
				'premium_amount'   => $item['premium_amount'] // Nilai sudah dihitung matang di controller
			];
		}

		// Jalankan metode insert massal agar eksekusi query ke DB tetap ringan dan efisien
		if (!empty($preparedItems)) {
			$this->db->insert_batch(self::TABLE_ITEMS, $preparedItems);
		}

		// 3. SAKTI FIX: Siapkan dan rapihkan data jadwal cicilan jika menggunakan metode installment
		if (!empty($installmentsData) && $parentData['payment_method'] === 'installment') {
			$preparedInstallments = [];
			foreach ($installmentsData as $inst) {
				$preparedInstallments[] = [
					'quotation_id' => $quotationId, // Ikat ke ID induk quotations
					'term_number'  => $inst['term_number'],
					'percentage'   => $inst['percentage'],
					'due_date'     => $inst['due_date'],
					'amount'       => $inst['amount'],
					'is_invoiced'  => 0 // Default belum ditarik oleh finance
				];
			}

			// Jalankan insert massal juga untuk tabel jadwal cicilan biar tetep ringan, bro!
			if (!empty($preparedInstallments)) {
				$this->db->insert_batch('quotation_installments', $preparedInstallments);
			}
		}

		// Selesaikan transaksi database (Otomatis Commit jika sukses semua, atau Rollback jika ada 1 yang cacat)
		$this->db->trans_complete();

		return $this->db->trans_status();
	}

	/**
	 * PROSES UTAMA: Memperbarui data lama pada tabel Induk & tabel Anak (Update Transaction)
	 */
	public function updateTransaction(int $id, array $parentData, array $itemsData): bool
	{
		$this->db->trans_start();

		// 1. Update data pada tabel induk
		$this->db->where('id', $id)->update(self::TABLE, $parentData);

		// 2. Hapus data rincian item aset lama di tabel anak terlebih dahulu (Clean slate approach)
		$this->db->where('quotation_id', $id)->delete(self::TABLE_ITEMS);

		// 3. Masukkan kembali susunan item aset yang baru hasil rombakan form edit user
		$preparedItems = [];
		foreach ($itemsData as $item) {
			$preparedItems[] = [
				'quotation_id'     => $id,
				'occupancy_code'   => $item['occupancy_code'],
				'interest_insured' => $item['interest_insured'],
				'risk_location'    => $item['risk_location'],
				'sum_insured'      => $item['sum_insured'],
				'rate_percentage'  => $item['rate_percentage'],
				'premium_amount'   => $item['premium_amount']
			];
		}

		if (!empty($preparedItems)) {
			$this->db->insert_batch(self::TABLE_ITEMS, $preparedItems);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Membuat nomor urut otomatis penawaran unik (Auto-numbering generator)
	 * * Format Output: QT/TahunBulan/NomorUrut, e.g., QT/202606/0001
	 */
	public function generateQuotationNumber(string $branchCode): string
	{
		$yearMonth = date('Ym'); // e.g., '202606'
		$prefix = "QT/" . $branchCode . "/" . $yearMonth . "/"; // e.g., 'QT/JKT/202606/'

		// Cari nomor urut terakhir pada bulan berjalan
		$lastRecord = $this->db->select('quotation_no')
			->like('quotation_no', $prefix, 'after')
			->order_by('id', 'DESC')
			->limit(1)
			->get(self::TABLE)
			->row_array();

		if ($lastRecord) {
			// Ambil 4 digit angka terakhir dari string nomor lama, lalu naikkan 1 tingkat
			$lastNumber = (int) substr($lastRecord['quotation_no'], -4);
			$nextNumber = $lastNumber + 1;
		} else {
			$nextNumber = 1;
		}

		// Bungkus angka agar berformat 4 digit string, misal angka 5 jadi '0005'
		return $prefix . sprintf('%04d', $nextNumber);
	}

	public function getExtensions(int $quotationId): array
	{
		$exts = $this->db->order_by('sort_order')
			->get_where('quotation_extensions', ['quotation_id' => $quotationId])->result_array();

		foreach ($exts as &$e) {
			$e['covers']   = $this->db->get_where('quotation_extension_covers', ['extension_id' => $e['id']])->result_array();
			$e['subtotal'] = array_sum(array_column($e['covers'], 'premium_amount'));
		}
		unset($e);
		return $exts;
	}

	/**
	 * Status invoice turunan dari tabel invoices (BUKAN dari quotations.status).
	 *
	 * none    : belum ada invoice aktif (belum di-confirm atau semua invoice dibatalkan)
	 * draft   : ada invoice, tetapi semuanya masih DRAFT (menunggu approval finance)
	 * partial : sebagian termin sudah terbit
	 * issued  : seluruh termin sudah terbit
	 *
	 * "Terbit" = invoice tidak soft-delete dan statusnya bukan 'draft' / 'cancelled'.
	 */
	private function invoiceStateSql(): string
	{
		$active = "(SELECT COUNT(*) FROM invoices i WHERE i.quotation_id = q.id AND i.deleted_at IS NULL AND i.status <> 'cancelled')";
		$issued = "(SELECT COUNT(*) FROM invoices i WHERE i.quotation_id = q.id AND i.deleted_at IS NULL AND i.status NOT IN ('draft','cancelled'))";
		$terms  = "(SELECT COUNT(*) FROM quotation_installments qi WHERE qi.quotation_id = q.id)";

		return "CASE
			WHEN {$issued} >= 1 AND {$issued} >= {$terms} THEN 'issued'
			WHEN {$issued} >= 1 THEN 'partial'
			WHEN {$active} >= 1 THEN 'draft'
			ELSE 'none'
		END";
	}

	private function applyInvoiceFilter(?string $state): void
	{
		if (!in_array($state, ['none', 'draft', 'partial', 'issued'], true)) {
			return;
		}
		$this->db->where($this->invoiceStateSql() . ' = ' . $this->db->escape($state), null, false);
	}
}
