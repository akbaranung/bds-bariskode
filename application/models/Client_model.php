<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Client_model extends CI_Model
{
	private const TABLE = 'clients';

	/**
	 * Mengambil data list klien berdasarkan limit, offset, search, dan isolasi cabang
	 */
	public function getData(int $limit, int $offset, ?string $search = null, ?int $branchId = null): array
	{
		$this->db->select('c.*, b.name as branch_name, s.nama as nama_segmen, cs.nama_cabang as nama_cab_segmen, parent.name as parent_client_name')
			->from('clients c')
			->join('branches b', 'b.id = c.branch_id')
			->join('segmentasi s', 's.id = c.segmentasi', 'left')
			->join('cabang_segmentasi cs', 'cs.id = c.cab_segmentasi', 'left')
			->join('clients parent', 'parent.id = c.parent_client_id', 'left') // 📌 Join Induk Perusahaan
			->where('c.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('c.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('c.name', $search)
				->or_like('c.code', $search)
				->or_like('c.pic_name', $search)
				->group_end();
		}

		return $this->db->order_by('c.id', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	/**
	 * Menghitung total data klien aktif untuk keperluan pagination
	 */
	public function countData(?string $search = null, ?int $branchId = null): int
	{
		$this->db->from('clients c')->where('c.deleted_at', null);

		if ($branchId !== null) {
			$this->db->where('c.branch_id', $branchId);
		}

		if (!empty($search)) {
			$this->db->group_start()
				->like('c.name', $search)
				->or_like('c.code', $search)
				->group_end();
		}

		return $this->db->count_all_results();
	}

	public function getById(int $id): ?array
	{
		return $this->db->where('id', $id)->where('deleted_at', null)->get(self::TABLE)->row_array() ?: null;
	}

	/**
	 * Menyimpan data klien baru (DB Transaction)
	 */
	public function insert(array $data): bool
	{
		$this->db->trans_start();
		$this->db->insert(self::TABLE, [
			'branch_id'         => $data['branch_id'],
			'code'              => strtoupper($data['code']),
			'name'              => $data['name'],
			'client_group_type' => $data['client_group_type'] ?? 'non_group', // 📌 New Field
			'parent_client_id'  => $data['parent_client_id'] ?? null,        // 📌 New Field
			'segmentasi'        => $data['segmentasi'],
			'cab_segmentasi'    => $data['cab_segmentasi'] ?? 0,
			'npwp'              => $data['npwp'] ?? null,
			'address'           => $data['address'] ?? null,
			'phone'             => $data['phone'] ?? null,
			'email'             => $data['email'] ?? null,
			'pic_name'          => $data['pic_name'] ?? null,
			'pic_phone'         => $data['pic_phone'] ?? null,
			'is_active'         => 1,
			'created_by'        => $data['created_by'],
			'created_at'        => date('Y-m-d H:i:s')
		]);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Memperbarui data klien (DB Transaction)
	 */
	public function update(int $id, array $data): bool
	{
		$this->db->trans_start();
		$this->db->where('id', $id)->update(self::TABLE, [
			'branch_id'    => $data['branch_id'],
			'code'         => strtoupper($data['code']),
			'name'         => $data['name'],
			'segmentasi' => $data['segmentasi'],
			'cab_segmentasi' => $data['cab_segmentasi'] ?? 0,
			'npwp'         => $data['npwp'] ?? null,
			'address'      => $data['address'] ?? null,
			'phone'        => $data['phone'] ?? null,
			'email'        => $data['email'] ?? null,
			'pic_name'     => $data['pic_name'] ?? null,
			'pic_phone'    => $data['pic_phone'] ?? null,
			'is_active'    => $data['is_active'],
			'updated_at'   => date('Y-m-d H:i:s')
		]);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Soft delete klien
	 */
	public function softDelete(int $id): bool
	{
		$this->db->trans_start();
		$this->db->where('id', $id)->update(self::TABLE, [
			'deleted_at' => date('Y-m-d H:i:s'),
			'is_active'  => 0
		]);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
