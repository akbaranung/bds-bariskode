<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Report_finance extends BaseController
{
	public function __construct()
	{
		parent::__construct();
		$this->requireRole(['superadmin', 'finance']);

		$this->load->model('Invoice_model', 'invoice_m');
		$this->load->helper('app_bds');
	}

	/**
	 * 1. Halaman Laporan Ageing Piutang Klien (Aging Receivables)
	 */
	public function aging_receivables()
	{
		$clientId    = $this->input->get('client_id', true);
		$branchScope = $this->authUser['branch_id'] ?? null;

		$reports = $this->invoice_m->getAgingReceivables($branchScope, $clientId);

		// Global Summary
		$summary = [
			'total_outstanding' => 0,
			'current'           => 0,
			'days_1_30'         => 0,
			'days_31_60'        => 0,
			'days_61_90'        => 0,
			'days_over_90'      => 0
		];

		foreach ($reports as $r) {
			$summary['total_outstanding'] += $r['net_outstanding'];
			$summary['current']           += $r['current_amount'];
			$summary['days_1_30']         += $r['days_1_30'];
			$summary['days_31_60']        += $r['days_31_60'];
			$summary['days_61_90']        += $r['days_61_90'];
			$summary['days_over_90']      += $r['days_over_90'];
		}

		$data['reports']  = $reports;
		$data['summary']  = $summary;
		$data['clients']  = $this->db->get_where('clients', ['deleted_at' => null])->result_array();
		$data['clientId'] = $clientId;
		$data['title']    = 'Laporan Ageing Piutang Klien (Aging Receivables)';

		$this->loadView('pages/asuransi/reports/aging_receivables', $data);
	}

	/**
	 * 2. Halaman Laporan Ageing Utang Premi Asuransi (Aging Payables)
	 */
	public function aging_payables()
	{
		$branchScope = $this->authUser['branch_id'] ?? null;
		$reports     = $this->invoice_m->getAgingPayables($branchScope);

		$totalPayable = 0;
		foreach ($reports as $r) {
			$totalPayable += $r['net_payable'];
		}

		$data['reports']      = $reports;
		$data['totalPayable'] = $totalPayable;
		$data['title']        = 'Laporan Ageing Utang Premi Asuransi (Payables)';

		$this->loadView('pages/asuransi/reports/aging_payables', $data);
	}

	/**
	 * 3. Halaman Laporan Produksi & Pendapatan Komisi Pialang
	 */
	public function production()
	{
		$fromDate    = $this->input->get('from_date', true) ?: date('Y-m-01');
		$toDate      = $this->input->get('to_date', true) ?: date('Y-m-d');
		$branchScope = $this->authUser['branch_id'] ?? null;

		$reports = $this->invoice_m->getProductionReport($fromDate, $toDate, $branchScope);

		$summary = [
			'total_gross_premium' => 0,
			'total_gross_brok'    => 0,
			'total_pph23'         => 0,
			'total_net_brok'      => 0
		];

		foreach ($reports as $r) {
			$summary['total_gross_premium'] += $r['total_premium_gross'];
			$summary['total_gross_brok']    += $r['gross_brokerage'];
			$summary['total_pph23']         += $r['pph23_amount'];
			$summary['total_net_brok']      += $r['net_brokerage'];
		}

		$data['reports']  = $reports;
		$data['summary']  = $summary;
		$data['fromDate'] = $fromDate;
		$data['toDate']   = $toDate;
		$data['title']    = 'Laporan Produksi Premi & Pendapatan Komisi';

		$this->loadView('pages/asuransi/reports/production', $data);
	}

	/**
	 * 4.3 Halaman Laporan Keuangan Pendapatan Lain (Fee Base)
	 */
	public function fee_base()
	{
		$fromDate    = $this->input->get('from_date', true) ?: date('Y-m-01');
		$toDate      = $this->input->get('to_date', true) ?: date('Y-m-d');
		$branchScope = $this->authUser['branch_id'] ?? null;

		$reports = $this->invoice_m->getFeeBaseReport($fromDate, $toDate, $branchScope);

		$summary = [
			'total_additional_fee' => 0,
			'total_fee_base'       => 0,
			'total_cashback'       => 0,
			'net_income'           => 0
		];

		foreach ($reports as $r) {
			$summary['total_additional_fee'] += (float)$r['additional_fee'];
			$summary['total_fee_base']       += (float)$r['fee_base'];
			$summary['total_cashback']       += (float)$r['cashback'];
		}

		$summary['net_income'] = ($summary['total_additional_fee'] + $summary['total_fee_base']) - $summary['total_cashback'];

		$data['reports']  = $reports;
		$data['summary']  = $summary;
		$data['fromDate'] = $fromDate;
		$data['toDate']   = $toDate;
		$data['title']    = 'Laporan Pendapatan Lain (Fee Base & Referral)';

		$this->loadView('pages/asuransi/reports/fee_base', $data);
	}

	/**
	 * 4.4 Halaman Laporan Keuangan per Jenis Asuransi (Type of Cover)
	 */
	public function by_cover_type()
	{
		$fromDate    = $this->input->get('from_date', true) ?: date('Y-m-01');
		$toDate      = $this->input->get('to_date', true) ?: date('Y-m-d');
		$branchScope = $this->authUser['branch_id'] ?? null;

		$reports = $this->invoice_m->getProductionByCoverReport($fromDate, $toDate, $branchScope);

		$data['reports']  = $reports;
		$data['fromDate'] = $fromDate;
		$data['toDate']   = $toDate;
		$data['title']    = 'Laporan Produksi per Jenis Asuransi (Type of Cover)';

		$this->loadView('pages/asuransi/reports/by_cover_type', $data);
	}

	/**
	 * 4.1 Export Excel Outstanding Piutang & Umur Piutang (PhpSpreadsheet / PHPExcel)
	 */
	public function export_outstanding_excel()
	{
		error_reporting(0);
		ini_set('display_errors', 0);

		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		$branchScope = $this->authUser['branch_id'] ?? null;
		$reports     = $this->invoice_m->getAgingReceivables($branchScope, null);

		require_once(APPPATH . 'libraries/PHPExcel.php');
		require_once(APPPATH . 'libraries/PHPExcel/IOFactory.php');

		$excel = new PHPExcel();
		$sheet = $excel->getActiveSheet();
		$sheet->setTitle('Outstanding Piutang');

		$companyName = $this->session->userdata('nama_perusahaan') ?: 'PT. Bina Dana Sejahtera';

		// Header Laporan
		$sheet->setCellValue('A1', $companyName);
		$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
		$sheet->setCellValue('A2', 'LAPORAN REKAPITULASI OUTSTANDING PIUTANG & UMUR PIUTANG (AGING)');
		$sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
		$sheet->setCellValue('A3', 'Per Tanggal: ' . date('d/m/Y'));

		// Header Tabel
		$headers = [
			'A5' => 'No',
			'B5' => 'No. Invoice',
			'C5' => 'No. Quotation',
			'D5' => 'Nama Klien / Nasabah',
			'E5' => 'Asuransi',
			'F5' => 'Tgl. Invoice',
			'G5' => 'Jatuh Tempo',
			'H5' => 'Total Tagihan',
			'I5' => 'Terbayar',
			'J5' => 'Sisa Piutang',
			'K5' => 'Belum JT',
			'L5' => '1-30 Hari',
			'M5' => '31-60 Hari',
			'N5' => '61-90 Hari',
			'O5' => '> 90 Hari'
		];

		foreach ($headers as $cell => $val) {
			$sheet->setCellValue($cell, $val);
		}

		$sheet->getStyle('A5:O5')->getFont()->setBold(true);
		$sheet->getStyle('A5:O5')->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('E0E0E0');

		$row = 6;
		$no  = 1;
		foreach ($reports as $r) {
			$sheet->setCellValue('A' . $row, $no++);
			$sheet->setCellValue('B' . $row, $r['invoice_no']);
			$sheet->setCellValue('C' . $row, $r['quotation_no']);
			$sheet->setCellValue('D' . $row, $r['client_name']);
			$sheet->setCellValue('E' . $row, $r['insurer_name']);
			$sheet->setCellValue('F' . $row, date('d/m/Y', strtotime($r['invoice_date'])));
			$sheet->setCellValue('G' . $row, date('d/m/Y', strtotime($r['due_date'])));
			$sheet->setCellValue('H' . $row, $r['total_amount']);
			$sheet->setCellValue('I' . $row, $r['total_paid']);
			$sheet->setCellValue('J' . $row, $r['net_outstanding']);
			$sheet->setCellValue('K' . $row, $r['current_amount']);
			$sheet->setCellValue('L' . $row, $r['days_1_30']);
			$sheet->setCellValue('M' . $row, $r['days_31_60']);
			$sheet->setCellValue('N' . $row, $r['days_61_90']);
			$sheet->setCellValue('O' . $row, $r['days_over_90']);

			$numberCols = ['H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'];
			foreach ($numberCols as $col) {
				$sheet->getStyle($col . $row)->getNumberFormat()->setFormatCode('#,##0.00');
			}
			$row++;
		}

		// Auto Width
		foreach (range('A', 'O') as $col) {
			$sheet->getColumnDimension($col)->setAutoSize(true);
		}

		while (ob_get_level() > 0) {
			ob_end_clean();
		}

		$filename = 'Laporan_Outstanding_Piutang_' . date('Ymd');
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
		header('Cache-Control: max-age=0');

		$objWriter = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
		$objWriter->save('php://output');
		exit;
	}
}
