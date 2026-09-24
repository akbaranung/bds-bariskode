<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Client extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		// Seluruh staf internal berhak masuk melihat list data klien asuransi
		$this->requireRole(['superadmin', 'marketing', 'underwriter', 'finance']);

		$this->load->model('Client_model', 'client_m');
		$this->load->model('User_model');
		$this->load->library('form_validation');
		$this->load->helper(['app_bds', 'string']);
	}

	public function index()
	{
		$has_access = $this->M_menu->has_access();

		if (!$has_access) {
			show_error('Forbidden Access: You do not have permission to view this page.', 403, '403 Forbidden');
		}

		$search = $this->input->get('search', true);
		$offset = ($this->uri->segment(3)) ? (int) $this->uri->segment(3) : 0;
		$perPage = 10;

		// Ambil batasan wilayah cabang user yang sedang login saat ini
		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows          = $this->client_m->countData($search, $branchScope);
		$data['clients']    = $this->client_m->getData($perPage, $offset, $search, $branchScope);
		$data['pagination'] = _pagination('asuransi/client', $totalRows, $perPage, 3);

		$data['offset']    = $offset;
		$data['search']    = $search;
		$data['title']     = 'Master Data Klien';

		$this->loadView('pages/asuransi/client/index', $data);
	}

	/**
	 * Halaman Form Tambah Klien Baru
	 */
	public function create()
	{
		$this->requireRole(['superadmin', 'marketing']);

		$data['title']     = 'Tambah Klien Baru';
		$data['client']        = null;
		$data['formAction']    = site_url('asuransi/client/store');
		$data['branches']      = $this->User_model->getBranches();
		$data['segmentasi']    = $this->User_model->getSegmentasi();

		// Ambil daftar klien yang dikualifikasikan sebagai Holding/Parent
		$data['parentClients'] = $this->db->get_where('clients', [
			'client_group_type' => 'group_parent',
			'deleted_at'        => null
		])->result_array();

		$this->loadView('pages/asuransi/client/form', $data);
	}

	/**
	 * Halaman Detail Profil Klien
	 */
	public function detail(int $id)
	{
		$client = $this->client_m->getById($id);
		if (!$client) {
			$this->session->set_flashdata('error', 'Data nasabah tidak ditemukan.');
			redirect('asuransi/client');
		}

		// Proteksi Cabang
		if ($this->authUser['branch_id'] !== null && $this->authUser['branch_id'] != $client['branch_id']) {
			$this->accessDenied();
		}

		// Ambil nama induk perusahaan jika klien ini adalah anak group
		if (!empty($client['parent_client_id'])) {
			$parent = $this->client_m->getById($client['parent_client_id']);
			$client['parent_client_name'] = $parent['name'] ?? '—';
		}

		$data['client']    = $client;
		$data['canEdit']   = in_array($this->authUser['role_name'] ?? '', ['superadmin', 'marketing']);
		$data['canDelete'] = ($this->authUser['role_name'] ?? '') === 'superadmin';
		$data['title']     = 'Detail Klien - ' . $client['name'];

		$this->loadView('pages/asuransi/client/detail', $data);
	}

	/**
	 * Halaman Form Edit Klien
	 */
	public function edit(int $id)
	{
		$this->requireRole(['superadmin', 'marketing']);

		$client = $this->client_m->getById($id);
		if (!$client) {
			$this->session->set_flashdata('error', 'Data nasabah tidak ditemukan.');
			redirect('asuransi/client');
		}

		if ($this->authUser['branch_id'] !== null && $this->authUser['branch_id'] != $client['branch_id']) {
			$this->accessDenied();
		}

		$data['pageTitle']     = 'Ubah Profil Klien';
		$data['client']        = $client;
		$data['formAction']    = site_url('client/update_process/' . $id);
		$data['branches']      = $this->User_model->getBranches();
		$data['segmentasi']    = $this->User_model->getSegmentasi();

		// Ambil daftar holding (kecuali dirinya sendiri)
		$data['parentClients'] = $this->db->where('id !=', $id)
			->where('client_group_type', 'group_parent')
			->where('deleted_at', null)
			->get('clients')
			->result_array();

		$this->loadView('pages/asuransi/client/form', $data);
	}

	public function store()
	{
		$this->requireRole(['superadmin', 'marketing']);

		$this->form_validation->set_rules('name', 'Nama Klien', 'required|max_length[100]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/client/create');
		}

		$assignedBranch = ($this->authUser['branch_id'] !== null) ? $this->authUser['branch_id'] : $this->input->post('branch_id', true);

		if (empty($assignedBranch)) {
			$this->session->set_flashdata('error', 'Kantor cabang penanggung jawab wajib ditentukan.');
			redirect('asuransi/client/create');
		}

		$input = [
			'branch_id'         => $assignedBranch,
			'code'              => "CL-" . strtoupper(random_string('alnum', 6)),
			'name'              => $this->input->post('name', true),
			'client_group_type' => $this->input->post('client_group_type', true) ?: 'non_group',
			'parent_client_id'  => $this->input->post('parent_client_id', true) ?: null,
			'segmentasi'        => $this->input->post('segmentation', true) ?? 0,
			'cab_segmentasi'    => $this->input->post('cab_segmentation', true) ?? 0,
			'npwp'              => $this->input->post('npwp', true),
			'address'           => $this->input->post('address', true),
			'phone'             => $this->input->post('phone', true),
			'email'             => $this->input->post('email', true),
			'pic_name'          => $this->input->post('pic_name', true),
			'pic_phone'         => $this->input->post('pic_phone', true),
			'created_by'        => $this->authUser['id']
		];

		if ($this->client_m->insert($input)) {
			$newId = $this->db->insert_id();
			$this->audit('client', 'create', $newId, [], $input, 'Mendaftarkan akun nasabah baru: ' . $input['name']);
			$this->session->set_flashdata('success', 'Nasabah baru berhasil didaftarkan.');
			redirect('asuransi/client/detail/' . $newId);
		} else {
			$this->session->set_flashdata('error', 'Gagal menyimpan data nasabah baru.');
			redirect('asuransi/client/create');
		}
	}

	public function update_process(int $id)
	{
		$this->requireRole(['superadmin', 'marketing']);

		$client = $this->client_m->getById($id);
		if (!$client) {
			$this->session->set_flashdata('error', 'Data nasabah tidak ditemukan.');
			redirect('asuransi/client');
		}

		if ($this->authUser['branch_id'] !== null && $this->authUser['branch_id'] != $client['branch_id']) {
			$this->accessDenied();
		}

		$this->form_validation->set_rules('name', 'Nama Klien', 'required|max_length[100]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/client/edit/' . $id);
		}

		$assignedBranch = ($this->authUser['branch_id'] !== null) ? $this->authUser['branch_id'] : $this->input->post('branch_id', true);

		$input = [
			'branch_id'         => $assignedBranch,
			'name'              => $this->input->post('name', true),
			'client_group_type' => $this->input->post('client_group_type', true) ?: 'non_group',
			'parent_client_id'  => $this->input->post('parent_client_id', true) ?: null,
			'segmentasi'        => $this->input->post('segmentation', true) ?? 0,
			'cab_segmentasi'    => $this->input->post('cab_segmentation', true) ?? 0,
			'npwp'              => $this->input->post('npwp', true),
			'address'           => $this->input->post('address', true),
			'phone'             => $this->input->post('phone', true),
			'email'             => $this->input->post('email', true),
			'pic_name'          => $this->input->post('pic_name', true),
			'pic_phone'         => $this->input->post('pic_phone', true),
			'is_active'         => $this->input->post('is_active', true) ?? 1,
		];

		if ($this->client_m->update($id, $input)) {
			$this->audit('client', 'update', $id, $client, $input, 'Mengubah profile informasi data klien ID: ' . $id);
			$this->session->set_flashdata('success', 'Data profil nasabah berhasil diperbarui.');
			redirect('asuransi/client/detail/' . $id);
		} else {
			$this->session->set_flashdata('error', 'Gagal memperbarui data.');
			redirect('asuransi/client/edit/' . $id);
		}
	}

	public function delete(int $id)
	{
		$this->requireRole(['superadmin']);

		$client = $this->client_m->getById($id);
		if ($client && $this->client_m->softDelete($id)) {
			$this->audit('client', 'delete', $id, $client, [], 'Menghapus data klien: ' . $client['name']);
			$this->session->set_flashdata('success', 'Data nasabah berhasil dihapus dari list aktif.');
		} else {
			$this->session->set_flashdata('error', 'Gagal memproses penghapusan data.');
		}
		redirect('asuransi/client');
	}

	public function get_cab_segmentation()
	{
		$segmen_id = $this->input->post('segmentation_id', true);
		if (!$segmen_id) {
			return $this->output
				->set_content_type('application/json')
				->set_output(json_encode(['error' => 'Segmentasi bisnis is required.'], JSON_PRETTY_PRINT));
		}

		$cab_segmentasi = $this->User_model->getCabSegmentasiBySegmen($segmen_id);

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode($cab_segmentasi, JSON_PRETTY_PRINT));
	}
}
