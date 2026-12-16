<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Monitoring fee per asuransi hasil Deal Klien:
 * Additional Fee, Fee Base, Referral Fee & Cashback (tabel quotation_insurers).
 *
 * Tanggal deal = tanggal invoice pertama quotation dibuat (invoice terbit otomatis saat Deal),
 * cadangan: quotations.updated_at.
 */
class Fee_monitoring_model extends CI_Model
{
    /** Jenis fee yang dimonitor: key filter => kolom quotation_insurers */
    public const FEE_TYPES = [
        'additional_fee' => 'Additional Fee',
        'fee_base'       => 'Fee Base',
        'referral_fee'   => 'Referral Fee',
        'cashback'       => 'Cashback',
    ];

    private const DEAL_DATE_SQL = 'DATE(COALESCE(inv.first_invoice_at, q.updated_at))';

    /** Pengali ke IDR untuk total gabungan (USD memakai kurs saat deal) */
    private const IDR_RATE_SQL = "(CASE WHEN q.currency = 'USD' THEN COALESCE(NULLIF(q.exchange_rate, 0), 1) ELSE 1 END)";

    /**
     * @param array $f from_date, to_date, fee_type (all|key FEE_TYPES), search, branch_id
     */
    private function applyFilters(array $f): void
    {
        $this->db->from('quotation_insurers qi')
            ->join('quotations q', 'q.id = qi.quotation_id')
            ->join('clients c', 'c.id = q.client_id', 'left')
            ->join(
                '(SELECT quotation_id, MIN(created_at) AS first_invoice_at FROM invoices WHERE deleted_at IS NULL GROUP BY quotation_id) inv',
                'inv.quotation_id = q.id',
                'left',
                false
            )
            ->join('fee_postings fp_rf', "fp_rf.quotation_insurer_id = qi.id AND fp_rf.fee_type = 'referral_fee'", 'left')
            ->join('fee_postings fp_cb', "fp_cb.quotation_insurer_id = qi.id AND fp_cb.fee_type = 'cashback'", 'left')
            ->where('q.status', 'confirmed')
            ->where('q.deleted_at', null);

        // Status posting (berlaku untuk fee yang bisa diposting: Referral Fee & Cashback)
        $unpostedSql = '((qi.referral_fee > 0 AND fp_rf.id IS NULL) OR (qi.cashback > 0 AND fp_cb.id IS NULL))';
        $postingStatus = $f['posting_status'] ?? 'all';
        if ($postingStatus === 'unposted') {
            $this->db->where($unpostedSql, null, false);
        } elseif ($postingStatus === 'posted') {
            $this->db->where('(qi.referral_fee > 0 OR qi.cashback > 0)', null, false)
                ->where('NOT ' . $unpostedSql, null, false);
        }

        if (!empty($f['from_date'])) {
            $this->db->where(self::DEAL_DATE_SQL . ' >= ' . $this->db->escape($f['from_date']), null, false);
        }
        if (!empty($f['to_date'])) {
            $this->db->where(self::DEAL_DATE_SQL . ' <= ' . $this->db->escape($f['to_date']), null, false);
        }

        $feeType = $f['fee_type'] ?? 'all';
        if (isset(self::FEE_TYPES[$feeType])) {
            $this->db->where('qi.' . $feeType . ' >', 0);
        } else {
            // Hanya baris yang punya minimal satu fee
            $this->db->group_start();
            foreach (array_keys(self::FEE_TYPES) as $i => $col) {
                $i === 0 ? $this->db->where('qi.' . $col . ' >', 0) : $this->db->or_where('qi.' . $col . ' >', 0);
            }
            $this->db->group_end();
        }

        $search = trim((string) ($f['search'] ?? ''));
        if ($search !== '') {
            $this->db->group_start()
                ->like('q.quotation_no', $search)
                ->or_like('q.policy_no', $search)
                ->or_like('c.name', $search)
                ->or_like('qi.insurer_name', $search)
                ->group_end();
        }

        if (!empty($f['branch_id'])) {
            $this->db->where('q.branch_id', (int) $f['branch_id']);
        }
    }

    public function countRows(array $f): int
    {
        $this->applyFilters($f);
        return (int) $this->db->count_all_results();
    }

    public function getRows(array $f, int $limit, int $offset): array
    {
        $this->db->select('qi.id, qi.quotation_id, qi.insurer_name, qi.type, qi.share_percentage, qi.premium_share_amount,
			qi.additional_fee, qi.additional_fee_type, qi.fee_base, qi.fee_base_type,
			qi.referral_fee, qi.referral_fee_type, qi.cashback, qi.cashback_type,
			q.quotation_no, q.policy_no, q.cover_note_no, q.currency, q.exchange_rate,
			c.name AS client_name, ' . self::DEAL_DATE_SQL . ' AS deal_date,
			fp_rf.id AS rf_posting_id, fp_rf.posting_no AS rf_posting_no, fp_rf.posting_date AS rf_posting_date, fp_rf.coa_debit AS rf_coa_debit, fp_rf.coa_kredit AS rf_coa_kredit,
			fp_cb.id AS cb_posting_id, fp_cb.posting_no AS cb_posting_no, fp_cb.posting_date AS cb_posting_date, fp_cb.coa_debit AS cb_coa_debit, fp_cb.coa_kredit AS cb_coa_kredit', false);
        $this->applyFilters($f);

        return $this->db->order_by('deal_date', 'DESC')
            ->order_by('qi.quotation_id', 'DESC')
            ->order_by('qi.id', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->result_array();
    }

    /** Total seluruh hasil filter (bukan hanya halaman aktif), dikonversi ke IDR */
    public function getTotals(array $f): array
    {
        $select = ['COUNT(DISTINCT qi.quotation_id) AS total_quotations', 'COUNT(*) AS total_rows'];
        foreach (array_keys(self::FEE_TYPES) as $col) {
            $select[] = 'COALESCE(SUM(qi.' . $col . ' * ' . self::IDR_RATE_SQL . '), 0) AS ' . $col;
        }
        $select[] = "SUM(CASE WHEN q.currency = 'USD' AND COALESCE(q.exchange_rate, 0) <= 0 THEN 1 ELSE 0 END) AS usd_without_rate";
        $select[] = 'SUM(CASE WHEN qi.referral_fee > 0 AND fp_rf.id IS NULL THEN 1 ELSE 0 END) + SUM(CASE WHEN qi.cashback > 0 AND fp_cb.id IS NULL THEN 1 ELSE 0 END) AS unposted_count';

        $this->db->select(implode(', ', $select), false);
        $this->applyFilters($f);
        $row = $this->db->get()->row_array() ?: [];

        $totals = [];
        foreach (array_keys(self::FEE_TYPES) as $col) {
            $totals[$col] = round((float) ($row[$col] ?? 0), 2);
        }
        $totals['net'] = round($totals['additional_fee'] - $totals['fee_base'] - $totals['referral_fee'] - $totals['cashback'], 2);
        $totals['total_quotations'] = (int) ($row['total_quotations'] ?? 0);
        $totals['total_rows']       = (int) ($row['total_rows'] ?? 0);
        $totals['usd_without_rate'] = (int) ($row['usd_without_rate'] ?? 0);
        $totals['unposted_count']   = (int) ($row['unposted_count'] ?? 0);

        return $totals;
    }
}
