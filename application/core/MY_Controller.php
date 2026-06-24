<?php
defined('BASEPATH') or exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
	/** @var array|null Data user yang login */
	protected ?array $authUser = null;

	/** @var string Role user aktif */
	protected string $userRole = '';

	public function __construct()
	{
		parent::__construct();
		// Load library dan helper dasar yang pasti dipakai di semua modul
		$this->load->helper(['url', 'form', 'security']);
		$this->load->library(['session']);
		$this->load->model('User_model');
	}

	/**
	 * Memastikan user sudah login. Dipakai oleh controller yang diproteksi.
	 */
	protected function requireAuth(): void
	{
		$userId = $this->session->userdata('user_id');

		if (empty($userId)) {
			redirect('auth/login');
		}

		// Ambil data user dasar dari session / DB sederhana
		$user = $this->User_model->getUserById((int) $userId);


		if (!$user || !$user['status']) {
			$this->session->sess_destroy();
			redirect('auth/login?reason=inactive');
		}

		$this->authUser = $user;
		$this->userRole = $user['role_name'];
	}

	/**
	 * Proteksi Hak Akses berdasarkan Role / Permission tertentu
	 */
	protected function requireRole(array $allowedRoles): void
	{
		if (!in_array($this->userRole, $allowedRoles, true)) {
			$this->accessDenied();
		}
	}

	/**
	 * Berhenti dan tampilkan halaman 403 jika tidak ada akses
	 */
	protected function accessDenied(): void
	{
		$this->output->set_status_header(403);
		$data['pageTitle'] = 'Access Denied';

		// Langsung render view error minimalis tanpa layout ribet
		$this->load->view('errors/html/error_403', $data);

		// Menggunakan output->_display() CodeIgniter atau exit untuk menghentikan script
		$this->output->_display();
		exit;
	}

	/**
	 * Render View terpusat dengan Layout Template (misal: Tabler / Bootstrap)
	 */
	protected function loadView(string $view, array $data = [], string $layout = 'main'): void
	{
		// Data default yang selalu dilempar ke layout / navbar / sidebar
		$data['authUser']  = $this->authUser;
		$data['userRole']  = $this->userRole;
		$data['appName']   = 'BDS Brokerage System';
		$data['pageTitle'] = $data['pageTitle'] ?? 'Dashboard';
		// $data['menuConfig'] = $this->_getMenuForRole($this->userRole);
		$data['menus'] = $this->M_menu->get_accessible_menus($this->session->userdata('nip'));

		// Tangkap isi halaman dalam bentuk string
		$data['pages']   = $view;

		// Bungkus ke dalam layout utama aplikasi
		$this->load->view("index", $data);
	}

	/**
	 * Return menu configuration for the current role.
	 * Delegates to config/menus.php
	 */
	private function _getMenuForRole(string $role): array
	{
		$this->load->config('menus', true);
		$menus = $this->config->item('menus', 'menus');

		return $menus[$role] ?? $menus['default'] ?? [];
	}

	// =========================================================
	// JSON RESPONSE HELPERS (Untuk Handle AJAX / DataTables)
	// =========================================================

	protected function jsonSuccess(mixed $data = null, string $message = 'OK', int $code = 200): void
	{
		$this->output
			->set_status_header($code)
			->set_content_type('application/json')
			->set_output(json_encode([
				'success' => true,
				'message' => $message,
				'data'    => $data,
			]));
	}

	protected function jsonError(string $message, int $code = 400, mixed $errors = null): void
	{
		$this->output
			->set_status_header($code)
			->set_content_type('application/json')
			->set_output(json_encode([
				'success' => false,
				'message' => $message,
				'errors'  => $errors,
			]));
	}

	/**
	 * Write an audit log entry.
	 * Helper global untuk merekam aktivitas penting user ke database.
	 *
	 * @param string   $module     e.g. 'auth', 'branch', 'user'
	 * @param string   $action     e.g. 'login', 'login_failed', 'create', 'update'
	 * @param int|null $recordId   Primary key data yang terdampak (nullable)
	 * @param array    $oldValues  Data lama sebelum diubah (untuk update)
	 * @param array    $newValues  Data baru sesudah diubah
	 * @param string   $notes      Catatan tambahan text bebas
	 */
	protected function audit(
		string $module,
		string $action,
		?int $recordId = null,
		array $oldValues = [],
		array $newValues = [],
		string $notes = ''
	): void {
		// Load Model Audit secara dinamis saat fungsi dipanggil saja
		$this->load->model('Audit_model');

		$this->Audit_model->log([
			'user_id'    => $this->authUser['id'] ?? $this->session->userdata('user_id') ?? null,
			'role'       => $this->userRole ?? $this->session->userdata('role_name') ?? null,
			'ip_address' => $this->input->ip_address(),
			'user_agent' => $this->input->user_agent(),
			'module'     => $module,
			'action'     => $action,
			'record_id'  => $recordId,
			'old_values' => !empty($oldValues) ? $oldValues : null,
			'new_values' => !empty($newValues) ? $newValues : null,
			'notes'      => $notes,
		]);
	}
}

// ============================================================
// SUB-CLASSES (Pemisahan Otentikasi Halaman)
// ============================================================

/**
 * Dipakai untuk halaman Public/Auth (Login, Process Login)
 */
class AuthController extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();

		// Jika sudah ada session login, mental balik ke dashboard
		if ($this->session->userdata('user_id') && $this->router->fetch_method() !== 'logout') {
			redirect('dashboard');
		}
	}
}

/**
 * Dipakai untuk SELURUH halaman internal aplikasi yang wajib login
 */
class BaseController extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		// Cukup jalankan pengaman session di sini
		$this->requireAuth();
	}
}
