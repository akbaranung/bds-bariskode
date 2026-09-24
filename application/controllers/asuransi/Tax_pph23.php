<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tax_pph23 extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		$this->requireRole(['superadmin', 'finance']);

		$this->load->model('Payment_model', 'payment_m');
		$this->load->model('Invoice_model', 'invoice_m');
		$this->load->library('form_validation');
		$this->load->helper('app_bds');
	}

	/**
	 * Halaman Utama Monitoring PPh 23
	 */
	public function index()
	{
		$fromDate = $this->input->get('from_date', true) ?: date('Y-m-01');
		$toDate   = $this->input->get('to_date', true) ?: date('Y-m-d');
		$status   = $this->input->get('status', true) ?: 'all';

		$offset  = ($this->uri->segment(4)) ? (int) $this->uri->segment(4) : 0;
		$perPage = 10;

		$branchScope = $this->authUser['branch_id'] ?? null;

		$totalRows     = $this->payment_m->countPph23Report($fromDate, $toDate, $status, $branchScope);
		$reports       = $this->payment_m->getPph23Report($perPage, $offset, $fromDate, $toDate, $status, $branchScope);

		// Kalkulasi Nilai PPh 23 (2%) untuk tiap invoice
		foreach ($reports as &$r) {
			$grossPremium   = (float)$r['total_premium_gross'];
			$brokeragePct   = (float)$r['brokerage_fee_percentage'];
			$grossBrokerage = ($grossPremium * $brokeragePct) / 100;
			
			$r['gross_brokerage'] = $grossBrokerage;
			$r['pph23_amount']    = $grossBrokerage * 0.02; // PPh 23 = 2% dari Komisi Broker
		}

		$data['reports']    = $reports;
		$data['pagination'] = _pagination('asuransi/tax_pph23/index', $totalRows, $perPage, 4);
		$data['fromDate']   = $fromDate;
		$data['toDate']     = $toDate;
		$data['status']     = $status;
		$data['offset']     = $offset;
		$data['title']      = 'Monitoring & Rekapitulasi PPh 23';

		$this->loadView('pages/asuransi/tax_pph23/index', $data);
	}

	/**
	 * Update Nomor & Unggah File Bukti Potong PPh 23
	 */
	public function update_bupot()
	{
		$this->form_validation->set_rules('invoice_id', 'Invoice ID', 'required|numeric');
		$this->form_validation->set_rules('pph23_bupot_no', 'Nomor Bukti Potong', 'required');
		$this->form_validation->set_rules('pph23_bupot_date', 'Tanggal Bukti Potong', 'required');

		$invoiceId = (int)$this->input->post('invoice_id', true);

		if ($this->form_validation->run() == FALSE) {
			$this->session->set_flashdata('error', validation_errors());
			redirect('asuransi/tax_pph23');
			exit;
		}

		$payload = [
			'pph23_bupot_no'   => $this->input->post('pph23_bupot_no', true),
			'pph23_bupot_date' => $this->input->post('pph23_bupot_date', true),
			'pph23_status'     => 'verified',
			'updated_at'       => date('Y-m-d H:i:s')
		];

		// Handle Upload File PDF/Gambar Bukti Potong (jika ada)
		if (!empty($_FILES['bupot_file']['name'])) {
			$config['upload_path']   = './uploads/bupot_pph23/';
			$config['allowed_types'] = 'pdf|jpg|jpeg|png';
			$config['max_size']      = 5120; // 5MB
			$config['file_name']     = 'BUPOT-PPH23-' . $invoiceId . '-' . time();

			if (!is_dir($config['upload_path'])) {
				mkdir($config['upload_path'], 0777, true);
			}

			$this->load->Library('upload', $config);
			$this->upload->initialize($config);

			if ($this->upload->do_upload('bupot_file')) {
				$uploadData = $this->upload->data();
				$payload['pph23_bupot_file'] = 'uploads/bupot_pph23/' . $uploadData['file_name'];
			} else {
				$this->session->set_flashdata('error', $this->upload->display_errors());
				redirect('asuransi/tax_pph23');
				exit;
			}
		}

		if ($this->payment_m->updatePph23Bupot($invoiceId, $payload)) {
			
			$invDetail = $this->invoice_m->getById($invoiceId);
			$quoteDetail = $this->db->get_where('quotations', ['id' => $invDetail['quotation_id']])->row_array();
			
			$termGrossBrok = ((float)$invDetail['total_premium_gross'] * (float)$quoteDetail['brokerage_fee_percentage']) / 100;
			$pph23Amount   = $termGrossBrok * 0.02;

			if ($pph23Amount > 0) {
				$ketBupot = "Realisasi Bukti Potong PPh 23 No: {$payload['pph23_bupot_no']} - Inv: {$invDetail['invoice_no']}";
				// Debet Beban Pajak / Kredit Pajak Definitif
				// Kredit 10711 (Uang Muka PPh Pasal 23)
				$this->posting('10712', '10711', $ketBupot, $pph23Amount, $payload['pph23_bupot_date'], $invoiceId);
			}

			$this->audit('invoice', 'update', $invoiceId, [], $payload, 'Update Bukti Potong PPh 23 No: ' . $payload['pph23_bupot_no']);
			$this->session->set_flashdata('success', 'Bukti Potong PPh 23 berhasil diperbarui dan diverifikasi.');
		} else {
			$this->session->set_flashdata('error', 'Gagal memperbarui data Bukti Potong.');
		}

		redirect('asuransi/tax_pph23');
	}
}
