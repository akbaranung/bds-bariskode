<?php
defined('BASEPATH') or exit('No direct script access allowed');

class User_model extends CI_Model
{
	private const TABLE = 'users';

    // =========================================================
    // 1. AUTH — LOGIN ACTIONS (Gunakan di Auth Controller)
    // =========================================================

	/**
	 * Memproses verifikasi login.
	 * Mengembalikan array data user jika sukses, atau FALSE jika gagal.
	 */
	public function attemptLogin(string $email, string $password): array|bool
	{
		$user = $this->db
			->select('u.id, u.name, u.username, u.email, u.password, u.status, r.name AS role_name')
			->from('users u')
			->join('roles r', 'r.id = u.role_id')
			->where('u.email', $email)
			->where('u.deleted_at IS NULL')
			->get()
			->row_array();

		if (!$user) {
			return false;
		}

		if (!password_verify($password, $user['password'])) {
			return false;
		}

		unset($user['password']);

		$this->db->where('id', $user['id'])->update(self::TABLE, [
			'last_login_at' => date('Y-m-d H:i:s')
		]);

		return $user;
	}

	/**
	 * Mengambil data dasar user berdasarkan ID untuk validasi session tiap request
	 */
	public function getUserById(int $id): ?array
	{
		return $this->db
			->select('u.id, u.username, u.email, u.status, u.id_cabang as branch_id, r.name AS role_name')
			->from('users u')
			->join('roles r', 'r.id = u.role_id')
			->where('u.id', $id)
			->where('u.deleted_at IS NULL')
			->get()
			->row_array() ?: null;
	}

	/**
	 * Mencari data user berdasarkan email (untuk alur lupa password)
	 */
	public function findByEmail(string $email): ?array
	{
		return $this->db
			->select('id, username, email, status')
			->where('email', $email)
			->where('deleted_at IS NULL')
			->get(self::TABLE)
			->row_array() ?: null;
	}

	// =========================================================
	// 2. PASSWORD RESET LOGIC (TOKEN BASE)
	// =========================================================

	public function createResetToken(int $userId): string
	{
		$this->db->where('user_id', $userId)
			->where('used_at', null)
			->update('password_resets', ['used_at' => date('Y-m-d H:i:s')]);

		$plainToken = bin2hex(random_bytes(32));
		$expireTime = date('Y-m-d H:i:s', strtotime('+60 minutes'));

		$this->db->insert('password_resets', [
			'user_id'    => $userId,
			'token'      => hash('sha256', $plainToken),
			'expires_at' => $expireTime,
		]);

		return $plainToken;
	}

	public function validateResetToken(string $plainToken): ?int
	{
		$hashed = hash('sha256', $plainToken);

		$row = $this->db
			->where('token', $hashed)
			->where('used_at', null)
			->where('expires_at >', date('Y-m-d H:i:s'))
			->get('password_resets')
			->row_array();

		return $row ? (int) $row['user_id'] : null;
	}

	public function resetPassword(string $plainToken, string $newPassword): bool
	{
		$userId = $this->validateResetToken($plainToken);
		if (!$userId) {
			return false;
		}

		$hashedToken = hash('sha256', $plainToken);

		$this->db->trans_start();

		$this->db->where('id', $userId)->update(self::TABLE, [
			'password' => password_hash($newPassword, PASSWORD_BCRYPT)
		]);

		$this->db->where('token', $hashedToken)->update('password_resets', [
			'used_at' => date('Y-m-d H:i:s')
		]);

		$this->db->trans_complete();

		return $this->db->trans_status();
	}

    // =========================================================
    // 3. MANAGEMENT & CRUD ACTIONS (Gunakan di User Controller)
    // =========================================================

	/**
	 * Mengambil data list user dengan filter pagination limit, offset, dan pencarian
	 */
	public function getData(int $limit, int $offset, ?string $search = null): array
	{
		$this->db->select('u.id, u.username, u.name, u.email, u.phone, u.status, r.label as role_label, b.name as branch_name')
			->from('users u')
			->join('roles r', 'r.id = u.role_id')
			->join('branches b', 'b.id = u.branch_id', 'left')
			->where('u.deleted_at', null);

		if (!empty($search)) {
			$this->db->group_start()
				->like('u.name', $search)
				->or_like('u.username', $search)
				->or_like('u.email', $search)
				->group_end();
		}

		return $this->db->order_by('u.id', 'DESC')
			->limit($limit, $offset)
			->get()
			->result_array();
	}

	/**
	 * Menghitung total data aktif khusus kalkulasi pagination
	 */
	public function countData(?string $search = null): int
	{
		$this->db->from('users u')->where('u.deleted_at', null);

		if (!empty($search)) {
			$this->db->group_start()
				->like('u.name', $search)
				->or_like('u.username', $search)
				->or_like('u.email', $search)
				->group_end();
		}

		return $this->db->count_all_results();
	}

	/**
	 * Ambil data master role untuk drop-down form input
	 */
	public function getRoles(): array
	{
		return $this->db->where('status', 1)->get('roles')->result_array();
	}

	/**
	 * Ambil data master cabang untuk drop-down form input
	 */
	public function getBranches(): array
	{
		return $this->db->where('deleted_at', null)->where('is_active', 1)->get('branches')->result_array();
	}

	/**
	 * Simpan user baru (DB Transaction)
	 */
	public function insert(array $data): bool
	{
		$this->db->trans_start();
		$this->db->insert(self::TABLE, [
			'branch_id'  => !empty($data['branch_id']) ? $data['branch_id'] : null,
			'role_id'    => $data['role_id'],
			'username'   => strtolower($data['username']),
			'name'       => $data['name'],
			'email'      => $data['email'],
			'password'   => password_hash($data['password'], PASSWORD_BCRYPT),
			'phone'      => $data['phone'] ?? null,
			'status'  => 1,
			'created_at' => date('Y-m-d H:i:s')
		]);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Update data user (DB Transaction)
	 */
	public function update(int $id, array $data): bool
	{
		$this->db->trans_start();

		$updateData = [
			'branch_id'  => !empty($data['branch_id']) ? $data['branch_id'] : null,
			'role_id'    => $data['role_id'],
			'username'   => strtolower($data['username']),
			'name'       => $data['name'],
			'email'      => $data['email'],
			'phone'      => $data['phone'] ?? null,
			'status'  => $data['status'],
			'updated_at' => date('Y-m-d H:i:s')
		];

		if (!empty($data['password'])) {
			$updateData['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
		}

		$this->db->where('id', $id)->update(self::TABLE, $updateData);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Soft delete user
	 */
	public function softDelete(int $id): bool
	{
		$this->db->trans_start();
		$this->db->where('id', $id)->update(self::TABLE, [
			'deleted_at' => date('Y-m-d H:i:s'),
			'status'  => 0
		]);
		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	public function getSegmentasi(): array
	{
		return $this->db->get('segmentasi')->result_array();
	}

	public function getCabSegmentasiBySegmen(int $segmenId): array
	{
		return $this->db
			->where('parent', $segmenId)
			->get('cabang_segmentasi')
			->result_array();
	}
}
