<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Type_of_cover_model extends CI_Model
{
	private const TABLE = 'type_of_covers';

	public function getData(int $limit, int $offset, ?string $search = null): array
	{
		$this->db->select('*')->from(self::TABLE);

		if (!empty($search)) {
			$this->db->group_start()
				->like('name', $search)
				->or_like('code', $search)
				->group_end();
		}

		return $this->db->order_by('name', 'ASC')
			->limit($limit, $offset)
			->get()
			->result_array();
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
		return $this->db->get_where(self::TABLE, ['id' => $id])->row_array() ?: null;
	}

	public function insert(array $data): bool
	{
		return $this->db->insert(self::TABLE, $data);
	}

	public function update(int $id, array $data): bool
	{
		return $this->db->where('id', $id)->update(self::TABLE, $data);
	}

	public function delete(int $id): bool
	{
		return $this->db->where('id', $id)->delete(self::TABLE);
	}
}
