<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Insurer_model extends CI_Model
{
	private const TABLE = 'insurers';

	public function getData(int $limit, int $offset, ?string $search = null): array
	{
		$this->db->select('*')->from(self::TABLE);

		if (!empty($search)) {
			$this->db->group_start()
				->like('name', $search)
				->or_like('code', $search)
				->group_end();
		}

		$insurers = $this->db->order_by('name', 'ASC')
			->limit($limit, $offset)
			->get()
			->result_array();

		// Attach daftar rekening bank untuk masing-masing insurer
		foreach ($insurers as &$ins) {
			$ins['banks'] = $this->db->get_where('insurer_banks', ['insurer_id' => $ins['id']])->result_array();
		}

		return $insurers;
	}

	public function countData(?string $search = null): int
	{
		$this->db->from(self::TABLE);
		if (!empty($search)) {
			$this->db->group_start()
				->like('name', $search)
				->or_like('code', $search)
				->group_end();
		}
		return $this->db->count_all_results();
	}

	public function getById(int $id): ?array
	{
		$insurer = $this->db->get_where(self::TABLE, ['id' => $id])->row_array();
		if ($insurer) {
			$insurer['banks'] = $this->db->get_where('insurer_banks', ['insurer_id' => $id])->result_array();
		}
		return $insurer ?: null;
	}

	public function insertTransaction(array $parentData, array $banksData): bool
	{
		$this->db->trans_start();

		$this->db->insert(self::TABLE, $parentData);
		$insurerId = $this->db->insert_id();

		if (!empty($banksData)) {
			foreach ($banksData as &$b) {
				$b['insurer_id'] = $insurerId;
			}
			$this->db->insert_batch('insurer_banks', $banksData);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	public function updateTransaction(int $id, array $parentData, array $banksData): bool
	{
		$this->db->trans_start();

		// 1. Update data induk insurer
		$this->db->where('id', $id)->update(self::TABLE, $parentData);

		// 2. Refresh data rekening bank (Hapus lama & Re-insert)
		$this->db->where('insurer_id', $id)->delete('insurer_banks');

		if (!empty($banksData)) {
			foreach ($banksData as &$b) {
				$b['insurer_id'] = $id;
			}
			$this->db->insert_batch('insurer_banks', $banksData);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	public function delete(int $id): bool
	{
		$this->db->trans_start();
		$this->db->where('id', $id)->delete(self::TABLE);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
