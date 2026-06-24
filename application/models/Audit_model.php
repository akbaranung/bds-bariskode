<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Audit_model extends CI_Model
{
	private const TABLE = 'audit_logs';

	/**
	 * Menyimpan data log audit baru (Dipanggil otomatis oleh proxy MY_Controller)
	 */
	public function log(array $data): bool
	{
		return $this->db->insert(self::TABLE, [
			'user_id'    => $data['user_id'],
			'role'       => $data['role'],
			'ip_address' => $data['ip_address'],
			'user_agent' => $data['user_agent'],
			'module'     => $data['module'],
			'action'     => $data['action'],
			'record_id'  => $data['record_id'],
			'old_values' => !empty($data['old_values']) ? json_encode($data['old_values']) : null,
			'new_values' => !empty($data['new_values']) ? json_encode($data['new_values']) : null,
			'notes'      => $data['notes'],
			'created_at' => date('Y-m-d H:i:s')
		]);
	}

	/**
	 * Menarik data log dengan filter pencarian dan pembatasan halaman (Pagination)
	 */
	public function getData(int $limit, int $offset, ?string $search = null): array
	{
		// Jalankan join ke tabel users untuk mengambil nama asli pelaku aksi
		$this->db->select('a.*, u.name as user_fullname')
			->from('audit_logs a')
			->join('users u', 'u.id = a.user_id', 'left');

		if (!empty($search)) {
			$this->db->group_start()
				->like('a.module', $search)
				->or_like('a.action', $search)
				->or_like('a.notes', $search)
				->or_like('u.name', $search)
				->group_end();
		}

		// Urutkan dari aktivitas paling baru (DESC)
		return $this->db->order_by('a.id', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	/**
	 * Hitung total log untuk kebutuhan kalkulasi tautan pagination
	 */
	public function countData(?string $search = null): int
	{
		$this->db->from('audit_logs a')
			->join('users u', 'u.id = a.user_id', 'left');

		if (!empty($search)) {
			$this->db->group_start()
				->like('a.module', $search)
				->or_like('a.action', $search)
				->or_like('a.notes', $search)
				->or_like('u.name', $search)
				->group_end();
		}

		return $this->db->count_all_results();
	}
}
