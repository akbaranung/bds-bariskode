<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * MY_Model
 *
 * Extend this for all master data models.
 * Provides: paginated list with search/filter, getById, create, update,
 *           soft delete, restore, and code auto-generation.
 *
 * Child class MUST define:
 *   protected string $table       = 'clients';
 *   protected string $primaryKey  = 'id';
 *   protected array  $searchable  = ['name', 'code', 'email'];  // columns for LIKE search
 *
 * Optional overrides:
 *   protected bool   $softDelete  = true;    // use deleted_at (default true)
 *   protected bool   $hasBranch   = true;    // filter by branch_id (default false)
 */
class MY_model extends CI_Model
{
	protected string $table      = '';
	protected string $primaryKey = 'id';
	protected array  $searchable = [];
	protected bool   $softDelete = true;
	protected bool   $hasBranch  = false;

    // =========================================================
    // LIST (paginated, searchable, filterable)
    // =========================================================

	/**
	 * Count rows matching the given filters (for pagination).
	 *
	 * @param array       $filters    Associative array of column => value (exact match)
	 * @param string      $search     Search keyword (applied to $searchable columns)
	 * @param int|null    $branchId   If not null, restrict to this branch
	 * @return int
	 */
	public function countAll(array $filters = [], string $search = '', ?int $branchId = null): int
	{
		$this->_applyBaseQuery($filters, $search, $branchId);
		return $this->db->count_all_results($this->table);
	}

	/**
	 * Fetch paginated rows.
	 *
	 * @param int         $limit
	 * @param int         $offset
	 * @param array       $filters
	 * @param string      $search
	 * @param int|null    $branchId
	 * @param string      $orderBy   Column to order by (default: created_at DESC)
	 * @param string      $direction ASC or DESC
	 * @return array
	 */
	public function getList(
		int $limit = 20,
		int $offset = 0,
		array $filters = [],
		string $search = '',
		?int $branchId = null,
		string $orderBy = 'created_at',
		string $direction = 'DESC'
	): array {
		$this->_applyBaseQuery($filters, $search, $branchId);

		// Whitelist orderBy to prevent injection
		$allowedColumns = array_merge([$this->primaryKey, 'created_at', 'updated_at', 'name', 'code'], $this->searchable);
		if (!in_array($orderBy, $allowedColumns, true)) {
			$orderBy = 'created_at';
		}
		$direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

		return $this->db
			->order_by("{$this->table}.{$orderBy}", $direction)
			->limit($limit, $offset)
			->get($this->table)
			->result_array();
	}

    // =========================================================
    // SINGLE RECORD
    // =========================================================

	/**
	 * Fetch one record by primary key. Returns null if not found or soft-deleted.
	 *
	 * @param int $id
	 * @return array|null
	 */
	public function getById(int $id): array|null
	{
		$this->db->where("{$this->table}.{$this->primaryKey}", $id);
		if ($this->softDelete) {
			$this->db->where("{$this->table}.deleted_at IS NULL");
		}
		return $this->db->get($this->table)->row_array() ?: null;
	}

	/**
	 * Fetch all active records (for dropdowns).
	 *
	 * @param int|null $branchId
	 * @return array
	 */
	public function getDropdown(?int $branchId = null): array
	{
		if ($this->softDelete) {
			$this->db->where("{$this->table}.deleted_at IS NULL");
		}
		if (array_key_exists('is_active', $this->_getColumns())) {
			$this->db->where("{$this->table}.is_active", 1);
		}
		if ($this->hasBranch && $branchId !== null) {
			$this->db->where("{$this->table}.branch_id", $branchId);
		}
		return $this->db
			->order_by('name', 'ASC')
			->get($this->table)
			->result_array();
	}

    // =========================================================
    // CREATE / UPDATE / DELETE
    // =========================================================

	/**
	 * Insert a new record.
	 *
	 * @param array $data  Column => value pairs (timestamps added automatically)
	 * @return int  Inserted ID, or 0 on failure
	 */
	public function create(array $data): int
	{
		$data['created_at'] = date('Y-m-d H:i:s');
		$data['updated_at'] = date('Y-m-d H:i:s');
		$this->db->insert($this->table, $data);
		return (int) $this->db->insert_id();
	}

	/**
	 * Update an existing record.
	 *
	 * @param int   $id
	 * @param array $data
	 * @return bool
	 */
	public function update(int $id, array $data): bool
	{
		$data['updated_at'] = date('Y-m-d H:i:s');
		unset($data[$this->primaryKey]); // Never allow PK in update payload
		$this->db->update($this->table, $data, [$this->primaryKey => $id]);
		return $this->db->affected_rows() > 0;
	}

	/**
	 * Soft delete (sets deleted_at).
	 * Falls back to hard delete if $softDelete = false.
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete(int $id): bool
	{
		if ($this->softDelete) {
			$this->db->update(
				$this->table,
				['deleted_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
				[$this->primaryKey => $id]
			);
		} else {
			$this->db->delete($this->table, [$this->primaryKey => $id]);
		}
		return $this->db->affected_rows() > 0;
	}

	/**
	 * Restore a soft-deleted record.
	 */
	public function restore(int $id): bool
	{
		if (!$this->softDelete) return false;
		$this->db->update(
			$this->table,
			['deleted_at' => null, 'updated_at' => date('Y-m-d H:i:s')],
			[$this->primaryKey => $id]
		);
		return $this->db->affected_rows() > 0;
	}

    // =========================================================
    // UNIQUE CODE GENERATOR
    // =========================================================

	/**
	 * Generate sequential code with prefix and year.
	 * e.g. generateCode('CLT') → "CLT-2025-0001", "CLT-2025-0002"
	 *
	 * @param string $prefix
	 * @param string $codeColumn  Name of the code column (default: 'code')
	 * @return string
	 */
	public function generateCode(string $prefix, string $codeColumn = 'code'): string
	{
		$year = date('Y');
		$like = "{$prefix}-{$year}-";

		$last = $this->db
			->select_max($codeColumn)
			->like($codeColumn, $like, 'after')
			->get($this->table)
			->row_array();

		$lastCode = $last[$codeColumn] ?? null;
		$seq = 1;

		if ($lastCode) {
			$parts = explode('-', $lastCode);
			$seq   = (int) end($parts) + 1;
		}

		return sprintf('%s-%s-%04d', $prefix, $year, $seq);
	}

	// =========================================================
	// PRIVATE HELPERS
	// =========================================================

	private function _applyBaseQuery(array $filters, string $search, ?int $branchId): void
	{
		if ($this->softDelete) {
			$this->db->where("{$this->table}.deleted_at IS NULL");
		}

		if ($this->hasBranch && $branchId !== null) {
			$this->db->where("{$this->table}.branch_id", $branchId);
		}

		// Exact match filters
		foreach ($filters as $col => $val) {
			if ($val !== '' && $val !== null) {
				$this->db->where("{$this->table}.{$col}", $val);
			}
		}

		// Full-text LIKE search across $searchable columns
		if (!empty($search) && !empty($this->searchable)) {
			$this->db->group_start();
			foreach ($this->searchable as $i => $col) {
				$method = $i === 0 ? 'like' : 'or_like';
				$this->db->$method("{$this->table}.{$col}", $search);
			}
			$this->db->group_end();
		}
	}

	/**
	 * Get column names for the model's table (used for is_active check).
	 * Basic implementation — override in child if needed.
	 */
	private function _getColumns(): array
	{
		static $columns = [];
		if (empty($columns[$this->table])) {
			$fields = $this->db->list_fields($this->table);
			$columns[$this->table] = array_flip($fields);
		}
		return $columns[$this->table] ?? [];
	}
}
