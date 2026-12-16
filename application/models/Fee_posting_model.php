<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Posting jurnal fee per asuransi (quotation_insurers).
 * Saat ini: Referral Fee & Cashback -> Debit akun BIAYA (dipilih user) / Kredit KAS/BANK (dipilih user).
 *
 * Jurnal ditulis ke database corebank (jurnal_neraca, t_log_transaksi, saldo t_coa_sbb / t_coalr_sbb)
 * dengan cara yang sama seperti Invoice::posting().
 */
class Fee_posting_model extends CI_Model
{
    /** Jenis fee yang BISA diposting: key => label */
    public const POSTABLE = [
        'referral_fee' => 'Referral Fee',
        'cashback'     => 'Cashback',
    ];

    public const TABLE = 'fee_postings';

    /** @var CI_DB_query_builder koneksi corebank */
    protected $cb;

    public function __construct()
    {
        parent::__construct();
        $this->cb = $this->load->database('corebank', TRUE);
    }

	// =========================================================================
	// PILIHAN AKUN
	// =========================================================================

    /** Akun BIAYA cabang aktif: COA laba-rugi awalan 5-9 berposisi AKTIVA (beban) */
    public function getExpenseAccounts(): array
    {
        return $this->cb->select('no_sbb, nama_perkiraan')
            ->where('id_cabang', $this->session->userdata('kode_cabang'))
            ->where('posisi', 'AKTIVA')
            ->where_in('LEFT(no_sbb, 1)', ['5', '6', '7', '8', '9'], false)
            ->group_by(['no_sbb', 'nama_perkiraan'])
            ->order_by('no_sbb', 'ASC')
            ->get('v_coa_all')
            ->result_array();
    }

    /** Kas/Bank aktif yang punya nomor COA (sumber sama dengan pencairan ke asuransi) */
    public function getCashAccounts(): array
    {
        return $this->db->where('is_active', 1)
            ->where("COALESCE(TRIM(no_coa), '') <> ''", null, false)
            ->order_by('currency', 'ASC')
            ->order_by('bank_name', 'ASC')
            ->get('master_banks')
            ->result_array();
    }

    public function findExpenseAccount(string $noSbb): ?array
    {
        foreach ($this->getExpenseAccounts() as $a) {
            if ((string) $a['no_sbb'] === $noSbb) {
                return $a;
            }
        }
        return null;
    }

    public function findCashAccount(int $bankId): ?array
    {
        foreach ($this->getCashAccounts() as $b) {
            if ((int) $b['id'] === $bankId) {
                return $b;
            }
        }
        return null;
    }

	// =========================================================================
	// DATA FEE & STATUS
	// =========================================================================

    /** Baris fee + data quotation untuk diposting (hanya quotation CONFIRMED) */
    public function getFeeSource(int $quotationInsurerId): ?array
    {
        return $this->db->select('qi.*, q.quotation_no, q.policy_no, q.currency, q.exchange_rate, q.status AS quotation_status, q.branch_id, c.name AS client_name')
            ->from('quotation_insurers qi')
            ->join('quotations q', 'q.id = qi.quotation_id')
            ->join('clients c', 'c.id = q.client_id', 'left')
            ->where('qi.id', $quotationInsurerId)
            ->where('q.deleted_at', null)
            ->get()
            ->row_array() ?: null;
    }

    public function findPosting(int $quotationInsurerId, string $feeType): ?array
    {
        return $this->db->get_where(self::TABLE, [
            'quotation_insurer_id' => $quotationInsurerId,
            'fee_type'             => $feeType,
        ])->row_array() ?: null;
    }

	// =========================================================================
	// POSTING
	// =========================================================================

    /**
     * Simpan posting + jurnal (Debit biaya / Kredit kas-bank) dalam satu proses.
     * @return array ['ok' => bool, 'message' => string, 'posting_no' => ?string]
     */
    public function post(array $p): array
    {
        $this->cb->trans_begin();
        $this->db->trans_begin();

        try {
            $this->db->insert(self::TABLE, [
                'quotation_insurer_id' => $p['quotation_insurer_id'],
                'quotation_id'         => $p['quotation_id'],
                'fee_type'             => $p['fee_type'],
                'currency'             => $p['currency'],
                'amount'               => $p['amount'],
                'exchange_rate'        => $p['exchange_rate'],
                'amount_idr'           => $p['amount_idr'],
                'posting_date'         => $p['posting_date'],
                'coa_debit'            => $p['coa_debit'],
                'coa_debit_name'       => $p['coa_debit_name'],
                'coa_kredit'           => $p['coa_kredit'],
                'master_bank_id'       => $p['master_bank_id'],
                'cash_account_label'   => $p['cash_account_label'],
                'notes'                => $p['notes'],
                'created_by'           => $p['created_by'],
            ]);
            $postingId = (int) $this->db->insert_id();
            if ($postingId <= 0) {
                throw new RuntimeException('Gagal menyimpan data posting (kemungkinan fee ini sudah pernah diposting).');
            }

            $postingNo = 'FP/' . date('Ym', strtotime($p['posting_date'])) . '/' . str_pad((string) $postingId, 5, '0', STR_PAD_LEFT);
            $this->db->where('id', $postingId)->update(self::TABLE, ['posting_no' => $postingNo]);

            $keterangan = $postingNo . ' - ' . self::POSTABLE[$p['fee_type']] . ' ' . $p['description'];
            if ($p['notes'] !== '') {
                $keterangan .= ' (' . $p['notes'] . ')';
            }

            $this->writeJournal($p['coa_debit'], $p['coa_kredit'], $keterangan, $p['amount_idr'], $p['posting_date']);

            if ($this->db->trans_status() === false || $this->cb->trans_status() === false) {
                throw new RuntimeException('Terjadi kesalahan database saat posting.');
            }

            $this->db->trans_commit();
            $this->cb->trans_commit();

            return ['ok' => true, 'message' => 'OK', 'posting_no' => $postingNo, 'posting_id' => $postingId];
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            $this->cb->trans_rollback();
            return ['ok' => false, 'message' => $e->getMessage(), 'posting_no' => null];
        }
    }

    /** Satu baris jurnal dua sisi + update saldo kedua akun (pola sama dengan Invoice::posting()) */
    private function writeJournal(string $coaDebit, string $coaKredit, string $keterangan, float $nominal, string $tanggal): void
    {
        if ($this->updateSaldo($coaDebit, $nominal, 'debit') === false) {
            throw new RuntimeException('Akun debit ' . $coaDebit . ' tidak ditemukan di COA cabang ini.');
        }
        $saldoDebit = $this->getSaldo($coaDebit);

        if ($this->updateSaldo($coaKredit, $nominal, 'kredit') === false) {
            throw new RuntimeException('Akun kredit ' . $coaKredit . ' tidak ditemukan di COA cabang ini.');
        }
        $saldoKredit = $this->getSaldo($coaKredit);

        $this->cb->insert('jurnal_neraca', [
            'tanggal'             => $tanggal,
            'akun_debit'          => $coaDebit,
            'jumlah_debit'        => $nominal,
            'akun_kredit'         => $coaKredit,
            'jumlah_kredit'       => $nominal,
            'saldo_debit'         => $saldoDebit,
            'saldo_kredit'        => $saldoKredit,
            'keterangan'          => $keterangan,
            'created_by'          => $this->session->userdata('nip'),
            'id_invoice_asuransi' => null, // bukan jurnal invoice: tidak ikut terhapus saat invoice dibatalkan
            'id_cabang'           => $this->session->userdata('kode_cabang'),
            'id_company'          => $this->session->userdata('user_perusahaan_id'),
            'nama_file'           => null,
            'file'                => null,
        ]);

        $this->cb->insert('t_log_transaksi', [
            'user_id'    => $this->session->userdata('nip'),
            'tgl_trs'    => date('Y-m-d H:i:s'),
            'nominal'    => $nominal,
            'debet'      => $coaDebit,
            'kredit'     => $coaKredit,
            // t_log_transaksi.keterangan hanya varchar(50): dipotong agar insert tidak ditolak (teks lengkap ada di jurnal_neraca)
            'keterangan' => mb_substr(trim($keterangan), 0, 50),
            'id_cabang'  => $this->session->userdata('kode_cabang'),
            'id_company' => $this->session->userdata('user_perusahaan_id'),
        ]);
    }

    private function coaTable(string $akun): ?array
    {
        $first = substr($akun, 0, 1);
        if (in_array($first, ['1', '2', '3'], true)) {
            return ['t_coa_sbb', 'no_sbb'];
        }
        if (in_array($first, ['4', '5', '6', '7', '8', '9'], true)) {
            return ['t_coalr_sbb', 'no_lr_sbb'];
        }
        return null;
    }

    private function updateSaldo(string $akun, float $jumlah, string $tipe)
    {
        $t = $this->coaTable($akun);
        if (!$t) {
            return false;
        }
        [$table, $kolom] = $t;

        $row = $this->cb->query(
            "SELECT posisi, nominal FROM {$table} WHERE {$kolom} = ? AND id_cabang = ? FOR UPDATE",
            [$akun, $this->session->userdata('kode_cabang')]
        )->row();
        if (!$row) {
            return false;
        }

        $nominal = (float) $row->nominal;
        if ($row->posisi === 'AKTIVA') {
            $nominal += ($tipe === 'debit') ? $jumlah : -$jumlah;
        } elseif ($row->posisi === 'PASIVA') {
            $nominal += ($tipe === 'debit') ? -$jumlah : $jumlah;
        }

        $this->cb->where($kolom, $akun)
            ->where('id_cabang', $this->session->userdata('kode_cabang'))
            ->update($table, ['nominal' => $nominal]);

        return true;
    }

    private function getSaldo(string $akun): float
    {
        [$table, $kolom] = $this->coaTable($akun);
        $row = $this->cb->select('nominal')
            ->where($kolom, $akun)
            ->where('id_cabang', $this->session->userdata('kode_cabang'))
            ->get($table)
            ->row();

        return (float) ($row->nominal ?? 0);
    }
}
