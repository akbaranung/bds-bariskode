<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Placing_model extends CI_Model
{
	private const TABLE = 'placing_slips';
	private const TABLE_ITEMS = 'placing_items';

	/**
	 * Menampilkan daftar data Placing Slip dengan filter Kantor Cabang & Pencarian
	 */
	public function getData(int $limit, int $offset, ?string $search = null, ?int $branchId = null): array
	{
		$this->db->select('p.*, c.name as client_name, u.username as creator_username')
			->from('placing_slips p')
			->join('clients c', 'c.id = p.client_id')
			->join('users u', 'u.id = p.created_by')
			->where('p.deleted_at', null);

		// BENTENG ISOLASI CABANG: Jika bukan akun pusat (HQ), batasi data murni milik cabangnya saja
		if ($branchId !== null) {
			$this->db->where('p.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('p.placing_no', $search)
				->or_like('c.name', $search)
				->or_like('p.type_of_cover', $search)
				->group_end();
		}

		return $this->db->order_by('p.id', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	/**
	 * Menghitung total data placing untuk keperluan hitungan halaman pagination
	 */
	public function countData(?string $search = null, ?int $branchId = null): int
	{
		$this->db->from('placing_slips p')
			->join('clients c', 'c.id = p.client_id')
			->where('p.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('p.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('p.placing_no', $search)
				->or_like('c.name', $search)
				->group_end();
		}

		return $this->db->count_all_results();
	}

	/**
	 * Mengambil detail lengkap satu data Placing Slip beserta anak-anak item asetnya
	 */
	public function getById(int $id): ?array
	{
		$placing = $this->db->select('p.*, c.name as client_name, c.code as client_code, c.address as client_address, cs.nama_cabang as cab_segmentasi')
			->from('placing_slips p')
			->join('clients c', 'c.id = p.client_id')
			->join('cabang_segmentasi cs', 'cs.id = c.cab_segmentasi', 'left')
			->where('p.id', $id)
			->where('p.deleted_at', null)
			->get()
			->row_array();

		if (!$placing) {
			return null;
		}

		// Ambil data rincian aset yang dijaminkan (Tabel Anak)
		$placing['items'] = $this->db->where('placing_slip_id', $id)
			->get(self::TABLE_ITEMS)
			->result_array();

		return $placing;
	}

	/**
	 * PROSES SIMPAN: Memasukkan data ke tabel Induk (Placing) & Anak (Items) — DB Transaction
	 */
	public function insertTransaction(array $parentData, array $itemsData): bool
	{
		$this->db->trans_start();

		// 1. Insert data utama placing slip
		$this->db->insert(self::TABLE, $parentData);
		$placingId = $this->db->insert_id();

		// 2. Siapkan data item/rincian aset untuk insert massal (batch)
		$preparedItems = [];
		foreach ($itemsData as $item) {
			$preparedItems[] = [
				'placing_slip_id'  => $placingId, // Ikat ke ID induk baru
				'occupancy_code'   => $item['occupancy_code'],
				'interest_insured' => $item['interest_insured'],
				'risk_location'    => $item['risk_location'],
				'sum_insured'      => $item['sum_insured'] // Nilai murni angka desimal dari controller
			];
		}

		if (!empty($preparedItems)) {
			$this->db->insert_batch(self::TABLE_ITEMS, $preparedItems);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * PROSES UPDATE: Memperbarui data lama pada tabel Induk & Anak (Clean Slate Approach)
	 */
	public function updateTransaction(int $id, array $parentData, array $itemsData): bool
	{
		$this->db->trans_start();

		// 1. Update data pada tabel induk placing
		$this->db->where('id', $id)->update(self::TABLE, $parentData);

		// 2. Hapus data rincian item aset lama di tabel anak
		$this->db->where('placing_slip_id', $id)->delete(self::TABLE_ITEMS);

		// 3. Masukkan kembali susunan item aset yang baru hasil edit user
		$preparedItems = [];
		foreach ($itemsData as $item) {
			$preparedItems[] = [
				'placing_slip_id'  => $id,
				'occupancy_code'   => $item['occupancy_code'],
				'interest_insured' => $item['interest_insured'],
				'risk_location'    => $item['risk_location'],
				'sum_insured'      => $item['sum_insured']
			];
		}

		if (!empty($preparedItems)) {
			$this->db->insert_batch(self::TABLE_ITEMS, $preparedItems);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Auto-numbering generator khusus nomor Placing Slip resmi perusahaan
	 * Format Output: PL/KodeCabang/TahunBulan/NomorUrut, e.g., PL/HQ/202606/0001
	 */
	public function generatePlacingNumber(string $branchCode): string
	{
		$yearMonth = date('Ym');
		$prefix = "PL/" . $branchCode . "/" . $yearMonth . "/";

		$lastRecord = $this->db->select('placing_no')
			->like('placing_no', $prefix, 'after')
			->order_by('id', 'DESC')
			->limit(1)
			->get(self::TABLE)
			->row_array();

		if ($lastRecord) {
			$lastNumber = (int) substr($lastRecord['placing_no'], -4);
			$nextNumber = $lastNumber + 1;
		} else {
			$nextNumber = 1;
		}

		return $prefix . sprintf('%04d', $nextNumber);
	}

	/**
	 * Memperbarui status berkas placing secara cepat
	 */
	public function updateStatus(int $id, string $status): bool
	{
		return $this->db->where('id', $id)
			->update(self::TABLE, [
				'status'     => $status,
				'updated_at' => date('Y-m-d H:i:s')
			]);
	}

	/**
	 * Mengambil item aset penempatan beserta aturan batas tarif OJK yang mengikatnya
	 * Digunakan sebagai basis pemeriksaan di modul Quotation Guard
	 */
	public function getItemsForCompliance(int $placingId): array
	{
		return $this->db->select('
                            i.*, 
                            o.description as ojk_description,
                            o.rate_bawah_kelas_1, o.rate_atas_kelas_1,
                            o.rate_bawah_kelas_2, o.rate_atas_kelas_2,
                            o.rate_bawah_kelas_3, o.rate_atas_kelas_3
                        ')
			->from('placing_items i')
			->join('master_occupancies o', 'o.code = i.occupancy_code')
			->where('i.placing_slip_id', $placingId)
			->get()
			->result_array();
	}
}
