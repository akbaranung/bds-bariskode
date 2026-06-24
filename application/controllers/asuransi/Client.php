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

		// Muat data cabang untuk pilihan drop-down input form (Khusus superadmin pusat)
		$this->load->model('User_model');
		$data['branches']   = $this->User_model->getBranches();
		$data['segmentasi'] = $this->User_model->getSegmentasi();

		$data['offset']    = $offset;
		$data['search']    = $search;
		$data['title'] = 'Master Data Klien';

		$this->loadView('pages/asuransi/client/index', $data);
	}

	public function store()
	{
		// Gembok Aksi: Hanya superadmin dan marketing yang boleh menambah data klien baru
		$this->requireRole(['superadmin', 'marketing']);

		// $this->form_validation->set_rules('code', 'Kode Klien', 'required|alpha_dash|is_unique[clients.code]|max_length[50]');
		$this->form_validation->set_rules('name', 'Nama Klien', 'required|max_length[100]');
		$this->form_validation->set_rules('segmentation', 'Segmentasi', 'required|integer');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('client');
		}

		// Tentukan otomatis branch_id: Jika user cabang, pasang id cabangnya. Jika superadmin, ambil dari input select form.
		$assignedBranch = ($this->authUser['branch_id'] !== null) ? $this->authUser['branch_id'] : $this->input->post('branch_id', true);

		if (empty($assignedBranch)) {
			$this->session->set_flashdata('error', 'Kantor cabang penanggung jawab wajib ditentukan.');
			redirect('client');
		}

		$input = [
			'branch_id'    => $assignedBranch,
			// 'code'         => $this->input->post('code', true),
			'code'         => "CL-" . strtoupper(random_string('alnum', 6)),
			'name'         => $this->input->post('name', true),
			'segmentasi' => $this->input->post('segmentation', true),
			'cab_segmentasi' => $this->input->post('cab_segmentation', true) ?? 0,
			'npwp'         => $this->input->post('npwp', true),
			'address'      => $this->input->post('address', true),
			'phone'        => $this->input->post('phone', true),
			'email'        => $this->input->post('email', true),
			'pic_name'     => $this->input->post('pic_name', true),
			'pic_phone'    => $this->input->post('pic_phone', true),
			'created_by'   => $this->authUser['id']
		];

		if ($this->client_m->insert($input)) {
			$this->audit('client', 'create', $this->db->insert_id(), [], $input, 'Mendaftarkan akun nasabah baru: ' . $input['name']);
			$this->session->set_flashdata('success', 'Nasabah baru berhasil didaftarkan.');
		} else {
			$this->session->set_flashdata('error', 'Gagal menyimpan data nasabah baru.');
		}

		redirect('asuransi/client');
	}

	public function update_process(int $id)
	{
		$this->requireRole(['superadmin', 'marketing']);

		$client = $this->client_m->getById($id);
		if (!$client) {
			$this->session->set_flashdata('error', 'Data nasabah tidak ditemukan.');
			redirect('client');
		}

		// Proteksi Lanjutan: Staf cabang dilarang keras mengedit data klien milik cabang lain via manipulasi ID URL
		if ($this->authUser['branch_id'] !== null && $this->authUser['branch_id'] != $client['branch_id']) {
			$this->accessDenied();
		}

		$isUnique = ($this->input->post('code') !== $client['code']) ? '|is_unique[clients.code]' : '';
		$this->form_validation->set_rules('code', 'Kode Klien', 'required|alpha_dash|max_length[50]' . $isUnique);
		$this->form_validation->set_rules('name', 'Nama Klien', 'required|max_length[100]');
		$this->form_validation->set_rules('is_active', 'Status', 'required|in_list[0,1]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('client');
		}

		$assignedBranch = ($this->authUser['branch_id'] !== null) ? $this->authUser['branch_id'] : $this->input->post('branch_id', true);

		$input = [
			'branch_id'    => $assignedBranch,
			'code'         => $this->input->post('code', true),
			'name'         => $this->input->post('name', true),
			'segmentasi' => $this->input->post('segmentation', true),
			'cab_segmentasi' => $this->input->post('cab_segmentation', true) ?? 0,
			'npwp'         => $this->input->post('npwp', true),
			'address'      => $this->input->post('address', true),
			'phone'        => $this->input->post('phone', true),
			'email'        => $this->input->post('email', true),
			'pic_name'     => $this->input->post('pic_name', true),
			'pic_phone'    => $this->input->post('pic_phone', true),
			'is_active'    => $this->input->post('is_active', true),
		];

		if ($this->client_m->update($id, $input)) {
			$this->audit('client', 'update', $id, $client, $input, 'Mengubah profile informasi data klien ID: ' . $id);
			$this->session->set_flashdata('success', 'Data profil nasabah berhasil diperbarui.');
		} else {
			$this->session->set_flashdata('error', 'Gagal memperbarui data.');
		}
		redirect('asuransi/client');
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

		$this->load->model('User_model');
		$cab_segmentasi = $this->User_model->getCabSegmentasiBySegmen($segmen_id);

		return $this->output
			->set_content_type('application/json')
			->set_output(json_encode($cab_segmentasi, JSON_PRETTY_PRINT));
	}
}
