<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Master Jenis Perluasan (dikelola admin).
 * Hanya nama + flag; rate/nilai custom tetap diinput manual di placing & quotation.
 */
class Extension_type_model extends CI_Model
{
    private const TABLE = 'master_extensions';

    public function getAll(?string $search = null): array
    {
        $this->db->select('m.*, (
				(SELECT COUNT(*) FROM placing_extensions pe WHERE pe.master_extension_id = m.id)
				+ (SELECT COUNT(*) FROM quotation_extensions qe WHERE qe.master_extension_id = m.id)
			) AS used_count', false)
            ->from(self::TABLE . ' m');

        if (!empty($search)) {
            $this->db->like('m.name', $search);
        }

        return $this->db->order_by('m.is_active', 'DESC')
            ->order_by('m.sort_order', 'ASC')
            ->order_by('m.name', 'ASC')
            ->get()->result_array();
    }

    public function getById(int $id): ?array
    {
        return $this->db->get_where(self::TABLE, ['id' => $id])->row_array() ?: null;
    }

    /** Nama sudah dipakai? (tidak peka huruf besar/kecil) */
    public function nameExists(string $name, ?int $ignoreId = null): bool
    {
        $this->db->where('LOWER(name) =', mb_strtolower(trim($name)));
        if ($ignoreId !== null) {
            $this->db->where('id !=', $ignoreId);
        }
        return $this->db->count_all_results(self::TABLE) > 0;
    }

    public function insert(array $data): int
    {
        $this->db->insert(self::TABLE, $data + ['created_at' => date('Y-m-d H:i:s')]);
        return (int) $this->db->insert_id();
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->where('id', $id)
            ->update(self::TABLE, $data + ['updated_at' => date('Y-m-d H:i:s')]);
    }

    public function setActive(int $id, bool $active): bool
    {
        return $this->update($id, ['is_active' => $active ? 1 : 0]);
    }
}
