<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Wilayah extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		// Bebaskan akses untuk AJAX Wilayah
	}

	// GET Provinsi
	public function get_provinsi()
	{
		$data = $this->db->select('id, nama_provinsi as name')
			->order_by('nama_provinsi', 'ASC')
			->get('mt_provinsi')
			->result_array();

		$this->output->set_content_type('application/json')->set_output(json_encode($data));
	}

	// GET Kota berdasarkan provinsi_id
	public function get_kota($provinsiId)
	{
		$data = $this->db->select('id, nama_kota as name')
			->where('provinsi_id', (int)$provinsiId)
			->order_by('nama_kota', 'ASC')
			->get('mt_kota')
			->result_array();

		$this->output->set_content_type('application/json')->set_output(json_encode($data));
	}

	// GET Kecamatan berdasarkan kota_id
	public function get_kecamatan($kotaId)
	{
		$data = $this->db->select('id, nama_kecamatan as name')
			->where('kota_id', (int)$kotaId)
			->order_by('nama_kecamatan', 'ASC')
			->get('mt_kecamatan')
			->result_array();

		$this->output->set_content_type('application/json')->set_output(json_encode($data));
	}

	// GET Kelurahan berdasarkan kecamatan_id
	public function get_kelurahan($kecamatanId)
	{
		$data = $this->db->select('id, nama_kelurahan as name')
			->where('kecamatan_id', (int)$kecamatanId)
			->order_by('nama_kelurahan', 'ASC')
			->get('mt_kelurahan')
			->result_array();

		$this->output->set_content_type('application/json')->set_output(json_encode($data));
	}
}
