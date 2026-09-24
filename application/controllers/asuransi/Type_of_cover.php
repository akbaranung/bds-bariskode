<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Type_of_cover extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		$this->requireRole(['superadmin', 'underwriter']);
		$this->load->model('Type_of_cover_model', 'cover_m');
		$this->load->library('form_validation');
		$this->load->helper('app_bds');
	}

	public function index()
	{
		$search  = $this->input->get('search', true);
		$offset  = ($this->uri->segment(4)) ? (int) $this->uri->segment(4) : 0;
		$perPage = 10;

		$totalRows       = $this->cover_m->countData($search);
		$data['covers']   = $this->cover_m->getData($perPage, $offset, $search);
		$data['pagination'] = _pagination('asuransi/type_of_cover/index', $totalRows, $perPage, 4);

		$data['offset'] = $offset;
		$data['search'] = $search;
		$data['title']  = 'Master Jenis Asuransi & Klausul Standar';

		$this->loadView('pages/asuransi/type_of_cover/index', $data);
	}

	public function store()
	{
		$this->form_validation->set_rules('code', 'Kode Produk', 'required|alpha_dash|is_unique[type_of_covers.code]|max_length[20]');
		$this->form_validation->set_rules('name', 'Nama Jenis Asuransi', 'required|max_length[100]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/type_of_cover');
		}

		$input = [
			'code'      => strtoupper(trim($this->input->post('code', true))),
			'name'      => trim($this->input->post('name', true)),
			'clause'    => $this->input->post('clause', false), // Allow Raw HTML dari CKEditor
			'is_active' => 1
		];

		if ($this->cover_m->insert($input)) {
			$this->audit('type_of_cover', 'create', $this->db->insert_id(), [], $input, 'Menambah Jenis Asuransi: ' . $input['name']);
			$this->session->set_flashdata('success', 'Jenis Asuransi baru berhasil ditambahkan.');
		} else {
			$this->session->set_flashdata('error', 'Gagal menyimpan data.');
		}

		redirect('asuransi/type_of_cover');
	}

	public function update(int $id)
	{
		$cover = $this->cover_m->getById($id);
		if (!$cover) {
			$this->session->set_flashdata('error', 'Data tidak ditemukan.');
			redirect('asuransi/type_of_cover');
		}

		$isUnique = ($this->input->post('code') !== $cover['code']) ? '|is_unique[type_of_covers.code]' : '';
		$this->form_validation->set_rules('code', 'Kode Produk', 'required|alpha_dash|max_length[20]' . $isUnique);
		$this->form_validation->set_rules('name', 'Nama Jenis Asuransi', 'required|max_length[100]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/type_of_cover');
		}

		$input = [
			'code'      => strtoupper(trim($this->input->post('code', true))),
			'name'      => trim($this->input->post('name', true)),
			'clause'    => $this->input->post('clause', false), // Allow Raw HTML
			'is_active' => $this->input->post('is_active', true)
		];

		if ($this->cover_m->update($id, $input)) {
			$this->audit('type_of_cover', 'update', $id, $cover, $input, 'Memperbarui Jenis Asuransi ID: ' . $id);
			$this->session->set_flashdata('success', 'Data Jenis Asuransi berhasil diperbarui.');
		} else {
			$this->session->set_flashdata('error', 'Gagal memperbarui data.');
		}

		redirect('asuransi/type_of_cover');
	}

	public function delete(int $id)
	{
		$this->requireRole(['superadmin']);

		$cover = $this->cover_m->getById($id);
		if ($cover && $this->cover_m->delete($id)) {
			$this->audit('type_of_cover', 'delete', $id, $cover, [], 'Menghapus Jenis Asuransi: ' . $cover['name']);
			$this->session->set_flashdata('success', 'Jenis Asuransi berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error', 'Gagal menghapus data.');
		}

		redirect('asuransi/type_of_cover');
	}
}
