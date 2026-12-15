<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Placing_model extends CI_Model
{
	private const TABLE = 'placing_slips';
	private const TABLE_ITEMS = 'placing_items';

	/**
	 * Menampilkan daftar data Placing Slip dengan filter Kantor Cabang & Pencarian
	 */
	public function getData(int $limit, int $offset, ?string $search = null, ?int $branchId = null, ?string $invoiceState = null): array
	{
		$this->db->select('p.*, c.name as client_name, u.username as creator_username, u.nama as creator_nama, u_marketing.nama as marketing_nama')
			->select($this->invoiceStateSql() . ' AS invoice_state', false)
			->from('placing_slips p')
			->join('clients c', 'c.id = p.client_id')
			->join('users u', 'u.id = p.created_by')
			->join('users u_marketing', 'u_marketing.id = p.marketing_id', 'left')
			->where('p.deleted_at', null);

		// BENTENG ISOLASI CABANG: Jika bukan akun pusat (HQ), batasi data murni milik cabangnya saja
		if ($branchId !== null) {
			$this->db->where('p.branch_id', $branchId);
		}

		$this->applyInvoiceFilter($invoiceState);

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
	public function countData(?string $search = null, ?int $branchId = null, ?string $invoiceState = null): int
	{
		$this->db->from('placing_slips p')
			->join('clients c', 'c.id = p.client_id')
			->where('p.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('p.branch_id', $branchId);
		}

		$this->applyInvoiceFilter($invoiceState);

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
		$placing = $this->db->select('p.*, c.name as client_name, c.code as client_code, c.address as client_address, cs.nama_cabang as cab_segmentasi, u.nama as creator_nama, u_marketing.nama as marketing_nama')
			->from('placing_slips p')
			->join('clients c', 'c.id = p.client_id')
			->join('cabang_segmentasi cs', 'cs.id = c.cab_segmentasi', 'left')
			->join('users u', 'u.id = p.created_by')
			->join('users u_marketing', 'u_marketing.id = p.marketing_id', 'left')
			->where('p.id', $id)
			->where('p.deleted_at', null)
			->get()
			->row_array();

		if (!$placing) {
			return null;
		}

		// Ambil data rincian aset yang dijaminkan (Tabel Anak)
		$placing['items'] = $this->db->select('i.*, r.province AS region_province, r.regency AS region_regency, r.eq_zone AS region_eq_zone')
			->from(self::TABLE_ITEMS . ' i')
			->join('master_regions r', 'r.id = i.region_id', 'left')
			->where('i.placing_slip_id', $id)
			->order_by('i.id', 'ASC')
			->get()
			->result_array();

		// Perluasan jaminan (+ basis nilai & premi yang dihitung dinamis dari rate)
		$placing['extensions'] = $this->getExtensions($id);

		return $placing;
	}

	/**
	 * PROSES SIMPAN: Memasukkan data ke tabel Induk (Placing) & Anak (Items) — DB Transaction
	 */
	public function insertTransaction(array $parentData, array $itemsData, array $extensionsData = [])
	{
		$this->db->trans_start();

		$this->db->insert(self::TABLE, $parentData);
		$placingId = $this->db->insert_id(); // ambil SEBELUM insert_batch item

		$preparedItems = [];
		foreach ($itemsData as $item) {
			$preparedItems[] = [
				'placing_slip_id'    => $placingId,
				'occupancy_code'     => $item['occupancy_code'],
				'construction_class' => $item['construction_class'], // jangan hilang
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $item['sum_insured'],
				// lokasi & konstruksi untuk tarif OJK gempa bumi (zona / wilayah)
				'region_id'          => $item['region_id'] ?? null,
				'eq_floors'          => $item['eq_floors'] ?? null,
				'eq_structure'       => $item['eq_structure'] ?? null
			];
		}

		if (!empty($preparedItems)) {
			$this->db->insert_batch(self::TABLE_ITEMS, $preparedItems);
		}

		if (!empty($extensionsData)) {
			$this->saveExtensions((int) $placingId, $extensionsData, (float) array_sum(array_column($itemsData, 'sum_insured')));
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			return false;
		}

		return $placingId; // kembalikan ID yang benar, bukan bool
	}

	/**
	 * PROSES UPDATE: Memperbarui data lama pada tabel Induk & Anak (Clean Slate Approach)
	 */
	public function updateTransaction(int $id, array $parentData, array $itemsData, array $extensionsData = []): bool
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
				'placing_slip_id'    => $id,
				'occupancy_code'     => $item['occupancy_code'],
				'construction_class' => $item['construction_class'], // 📌 PERBAIKAN: Kolom ini jangan sampai hilang
				'interest_insured'   => $item['interest_insured'],
				'risk_location'      => $item['risk_location'],
				'sum_insured'        => $item['sum_insured'],
				// lokasi & konstruksi untuk tarif OJK gempa bumi (zona / wilayah)
				'region_id'          => $item['region_id'] ?? null,
				'eq_floors'          => $item['eq_floors'] ?? null,
				'eq_structure'       => $item['eq_structure'] ?? null
			];
		}

		if (!empty($preparedItems)) {
			$this->db->insert_batch(self::TABLE_ITEMS, $preparedItems);
		}

		// Perluasan: selalu disinkronkan (termasuk menghapus bila user mengosongkannya)
		$this->saveExtensions($id, $extensionsData, (float) array_sum(array_column($itemsData, 'sum_insured')));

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
			->join('master_occupancies o', 'o.code = i.occupancy_code', 'left') // LEFT: item tanpa kode okupasi (non-properti) tetap ikut
			->where('i.placing_slip_id', $placingId)
			->get()
			->result_array();
	}

	public function findOrCreateQq(
		int $branchId,
		int $clientId,
		string $name,
		?string $address,
		int $createdBy
	): ?int {
		$name = trim($name);
		$address = $address !== null ? trim($address) : null;

		if ($name === '') {
			return null;
		}

		$existing = $this->db
			->where('branch_id', $branchId)
			->where('client_id', $clientId)
			->where('name', $name)
			->where('deleted_at', null)
			->limit(1)
			->get('master_qq')
			->row_array();

		if ($existing) {
			return (int) $existing['id'];
		}

		$this->db->insert('master_qq', [
			'branch_id' => $branchId,
			'client_id' => $clientId,
			'name'      => $name,
			'address'   => $address !== '' ? $address : null,
			'is_active' => 1,
			'created_by' => $createdBy,
			'created_at' => date('Y-m-d H:i:s')
		]);

		$qqId = $this->db->insert_id();

		return $qqId ? (int) $qqId : null;
	}

	/**
	 * Status turunan placing, dihitung dari quotation aktif + invoice-nya.
	 * Quotation aktif = tidak soft-delete dan statusnya bukan 'cancelled' / 'revised'.
	 *
	 * rejected     : placing ditolak (tidak relevan untuk invoice)
	 * no_quotation : belum dijadikan quotation
	 * quoted       : sudah jadi quotation, belum ada invoice aktif
	 * draft        : invoice ada, semuanya masih DRAFT
	 * partial      : sebagian termin invoice sudah terbit
	 * issued       : seluruh termin invoice sudah terbit
	 */
	private function invoiceStateSql(): string
	{
		$aq   = "qq.placing_slip_id = p.id AND qq.deleted_at IS NULL AND qq.status NOT IN ('cancelled','revised')";
		$quot = "(SELECT COUNT(*) FROM quotations qq WHERE {$aq})";
		$active = "(SELECT COUNT(*) FROM invoices i JOIN quotations qq ON qq.id = i.quotation_id WHERE {$aq} AND i.deleted_at IS NULL AND i.status <> 'cancelled')";
		$issued = "(SELECT COUNT(*) FROM invoices i JOIN quotations qq ON qq.id = i.quotation_id WHERE {$aq} AND i.deleted_at IS NULL AND i.status NOT IN ('draft','cancelled'))";
		$terms  = "(SELECT COUNT(*) FROM quotation_installments qi JOIN quotations qq ON qq.id = qi.quotation_id WHERE {$aq})";

		return "CASE
			WHEN p.status = 'rejected' THEN 'rejected'
			WHEN {$quot} = 0 THEN 'no_quotation'
			WHEN {$issued} >= 1 AND {$issued} >= {$terms} THEN 'issued'
			WHEN {$issued} >= 1 THEN 'partial'
			WHEN {$active} >= 1 THEN 'draft'
			ELSE 'quoted'
		END";
	}

	private function applyInvoiceFilter(?string $state): void
	{
		if (!in_array($state, ['no_quotation', 'quoted', 'draft', 'partial', 'issued'], true)) {
			return;
		}
		$this->db->where($this->invoiceStateSql() . ' = ' . $this->db->escape($state), null, false);
	}

	/**
	 * Perluasan jaminan sebuah placing. Satu baris = satu perluasan (nama + nilai custom + rate).
	 *  - base_value     : custom_value jika diisi, jika tidak total TSI (di-set saat simpan & approve)
	 *  - premium_amount : base_value x rate / 100, NULL sebelum rate di-approve
	 */
	public function getExtensions(int $placingId): array
	{
		$rows = $this->db->select('e.*, COALESCE(m.is_accumulated, 0) AS is_accumulated, m.tariff_type')
			->from('placing_extensions e')
			->join('master_extensions m', 'm.id = e.master_extension_id', 'left')
			->where('e.placing_slip_id', $placingId)
			->order_by('e.sort_order')->order_by('e.id')
			->get()->result_array();

		foreach ($rows as &$r) {
			$r['is_bi']          = (bool) $r['is_accumulated']; // flag dari master: rate = akumulasi perluasan lain
			$r['has_rate']       = $r['rate_percentage'] !== null;
			$r['base_value']     = (float) $r['base_value'];
			$r['premium_amount'] = $r['premium_amount'] !== null ? (float) $r['premium_amount'] : null;
		}
		unset($r);

		return $rows;
	}

	/**
	 * Master jenis perluasan untuk dropdown form placing.
	 * Hanya yang aktif, ditambah id yang sudah terpakai di placing yang sedang diedit
	 * (agar perluasan yang kemudian dinonaktifkan admin tetap tampil di placing lama).
	 */
	public function getExtensionTypes(array $includeIds = []): array
	{
		$this->db->from('master_extensions')->group_start()->where('is_active', 1);
		$includeIds = array_filter(array_map('intval', $includeIds));
		if (!empty($includeIds)) {
			$this->db->or_where_in('id', $includeIds);
		}
		$this->db->group_end();

		return $this->db->order_by('sort_order')->order_by('name')->get()->result_array();
	}

	/**
	 * Master perluasan berdasarkan daftar id, hasil di-key dengan id.
	 */
	public function getExtensionTypesByIds(array $ids): array
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		if (empty($ids)) {
			return [];
		}

		$out = [];
		foreach ($this->db->where_in('id', $ids)->get('master_extensions')->result_array() as $m) {
			$out[(int) $m['id']] = $m;
		}
		return $out;
	}

	/**
	 * Master indemnity untuk dropdown (hanya yang aktif + id yang sudah terpakai di placing yang diedit).
	 */
	public function getIndemnityTypes(array $includeIds = []): array
	{
		$this->db->from('master_indemnities')->group_start()->where('is_active', 1);
		$includeIds = array_filter(array_map('intval', $includeIds));
		if (!empty($includeIds)) {
			$this->db->or_where_in('id', $includeIds);
		}
		$this->db->group_end();

		return $this->db->order_by('sort_order')->order_by('name')->get()->result_array();
	}

	public function getIndemnityTypesByIds(array $ids): array
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		if (empty($ids)) {
			return [];
		}

		$out = [];
		foreach ($this->db->where_in('id', $ids)->get('master_indemnities')->result_array() as $m) {
			$out[(int) $m['id']] = $m;
		}
		return $out;
	}

	/**
	 * Simpan ulang perluasan (dipanggil di dalam transaksi insert/update placing).
	 * Rate & premi SELALU dikosongkan: rate baru diisi saat approve rate, sehingga
	 * tidak ada premi basi saat item/TSI berubah. base_value di-set dari custom atau total TSI.
	 */
	private function saveExtensions(int $placingId, array $extensionsData, float $totalTsi): void
	{
		$this->db->where('placing_slip_id', $placingId)->delete('placing_extensions');

		$rows = [];
		foreach ($extensionsData as $i => $ext) {
			$custom = (float) ($ext['custom_value'] ?? 0);
			$rows[] = [
				'placing_slip_id'     => $placingId,
				'master_extension_id' => $ext['master_extension_id'],
				'name'                => $ext['name'], // salinan nama dari master saat disimpan
				'custom_value'    => $custom > 0 ? $custom : null,
				'rate_percentage' => null,
				'base_value'      => $custom > 0 ? $custom : $totalTsi,
				'premium_amount'  => null,
				// Indemnity (khusus perluasan akumulasi/BI): pilihan + salinan label & pengali dari master
				'indemnity_id'       => $ext['indemnity_id'] ?? null,
				'indemnity_label'    => $ext['indemnity_label'] ?? null,
				'indemnity_factor_1' => $ext['indemnity_factor_1'] ?? null,
				'indemnity_factor_2' => $ext['indemnity_factor_2'] ?? null,
				'sort_order'      => $i,
			];
		}

		if (!empty($rows)) {
			$this->db->insert_batch('placing_extensions', $rows);
		}
	}
}
