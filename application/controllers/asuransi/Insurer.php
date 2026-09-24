<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Insurer extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		$this->requireRole(['superadmin', 'underwriter', 'finance']);
		$this->load->model('Insurer_model', 'insurer_m');
		$this->load->library('form_validation');
		$this->load->helper('app_bds');
	}

	public function index()
	{
		$search  = $this->input->get('search', true);
		$offset  = ($this->uri->segment(4)) ? (int) $this->uri->segment(4) : 0;
		$perPage = 10;

		$totalRows        = $this->insurer_m->countData($search);
		$data['insurers'] = $this->insurer_m->getData($perPage, $offset, $search);
		$data['pagination'] = _pagination('asuransi/insurer/index', $totalRows, $perPage, 4);

		$data['offset'] = $offset;
		$data['search'] = $search;
		$data['title']  = 'Master Data Perusahaan Asuransi';

		$this->loadView('pages/asuransi/insurer/index', $data);
	}

	public function store()
	{
		$this->requireRole(['superadmin', 'underwriter']);

		$this->form_validation->set_rules('code', 'Kode Asuransi', 'required|alpha_dash|is_unique[insurers.code]|max_length[20]');
		$this->form_validation->set_rules('name', 'Nama Perusahaan Asuransi', 'required|max_length[150]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/insurer');
		}

		$parentData = [
			'code' => strtoupper(trim($this->input->post('code', true))),
			'name' => trim($this->input->post('name', true)),
			'is_active' => 1
		];

		// Tangkap input array multi-rekening bank
		$banksInput = $this->input->post('banks', true);
		$preparedBanks = [];

		if (!empty($banksInput) && is_array($banksInput)) {
			foreach ($banksInput as $b) {
				if (!empty($b['bank_name']) && !empty($b['account_number'])) {
					$preparedBanks[] = [
						'bank_name'      => trim($b['bank_name']),
						'account_number' => trim($b['account_number']),
						'account_holder' => trim($b['account_holder']),
						'currency'       => $b['currency'] ?? 'IDR'
					];
				}
			}
		}

		if ($this->insurer_m->insertTransaction($parentData, $preparedBanks)) {
			$this->audit('insurer', 'create', $this->db->insert_id(), [], $parentData, 'Menambah asuransi baru: ' . $parentData['name']);
			$this->session->set_flashdata('success', 'Perusahaan Asuransi & Rekening Bank berhasil disimpan.');
		} else {
			$this->session->set_flashdata('error', 'Gagal menyimpan data ke database.');
		}

		redirect('asuransi/insurer');
	}

	public function update(int $id)
	{
		$this->requireRole(['superadmin', 'underwriter']);

		$insurer = $this->insurer_m->getById($id);
		if (!$insurer) {
			$this->session->set_flashdata('error', 'Data asuransi tidak ditemukan.');
			redirect('asuransi/insurer');
		}

		$isUnique = ($this->input->post('code') !== $insurer['code']) ? '|is_unique[insurers.code]' : '';
		$this->form_validation->set_rules('code', 'Kode Asuransi', 'required|alpha_dash|max_length[20]' . $isUnique);
		$this->form_validation->set_rules('name', 'Nama Perusahaan Asuransi', 'required|max_length[150]');

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/insurer');
		}

		$parentData = [
			'code'      => strtoupper(trim($this->input->post('code', true))),
			'name'      => trim($this->input->post('name', true)),
			'is_active' => $this->input->post('is_active', true)
		];

		$banksInput = $this->input->post('banks', true);
		$preparedBanks = [];

		if (!empty($banksInput) && is_array($banksInput)) {
			foreach ($banksInput as $b) {
				if (!empty($b['bank_name']) && !empty($b['account_number'])) {
					$preparedBanks[] = [
						'bank_name'      => trim($b['bank_name']),
						'account_number' => trim($b['account_number']),
						'account_holder' => trim($b['account_holder']),
						'currency'       => $b['currency'] ?? 'IDR'
					];
				}
			}
		}

		if ($this->insurer_m->updateTransaction($id, $parentData, $preparedBanks)) {
			$this->audit('insurer', 'update', $id, $insurer, $parentData, 'Memperbarui data asuransi: ' . $parentData['name']);
			$this->session->set_flashdata('success', 'Data Perusahaan Asuransi berhasil diperbarui.');
		} else {
			$this->session->set_flashdata('error', 'Gagal memperbarui data.');
		}

		redirect('asuransi/insurer');
	}

	public function delete(int $id)
	{
		$this->requireRole(['superadmin']);

		$insurer = $this->insurer_m->getById($id);
		if ($insurer && $this->insurer_m->delete($id)) {
			$this->audit('insurer', 'delete', $id, $insurer, [], 'Menghapus asuransi: ' . $insurer['name']);
			$this->session->set_flashdata('success', 'Data perusahaan asuransi berhasil dihapus.');
		} else {
			$this->session->set_flashdata('error', 'Gagal menghapus data.');
		}

		redirect('asuransi/insurer');
	}
}
