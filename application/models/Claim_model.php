<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Claim_model extends CI_Model
{
    /**
     * Peta transisi status klaim yang diizinkan.
     * paid / rejected / cancelled = final.
     */
    const TRANSITIONS = [
        'reported'         => ['received', 'cancelled'],
        'received'         => ['insurer_notified', 'rejected', 'cancelled'],
        'insurer_notified' => ['form_received', 'rejected', 'cancelled'],
        'form_received'    => ['form_filled', 'rejected', 'cancelled'],
        'form_filled'      => ['submitted', 'rejected', 'cancelled'],
        'submitted'        => ['paid', 'rejected', 'cancelled'],
        'paid'             => [],
        'rejected'         => [],
        'cancelled'        => [],
    ];

    const FINAL_STATUSES = ['paid', 'rejected', 'cancelled'];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    // ------------------------------------------------------------------
    // LIST & DETAIL
    // ------------------------------------------------------------------
    private function baseQuery(?string $search, $branchScope, ?string $status): void
    {
        $this->db->from('claims cl');
        $this->db->join('clients c', 'c.id = cl.client_id');
        $this->db->where('cl.deleted_at', null);

        if ($branchScope !== null) {
            $this->db->where('cl.branch_id', $branchScope);
        }
        if (!empty($status)) {
            $this->db->where('cl.status', $status);
        }
        if (!empty($search)) {
            $this->db->group_start()
                ->like('cl.claim_no', $search)
                ->or_like('cl.policy_no', $search)
                ->or_like('cl.insurer_claim_ref', $search)
                ->or_like('c.name', $search)
                ->group_end();
        }
    }

    public function countData(?string $search, $branchScope, ?string $status = null): int
    {
        $this->baseQuery($search, $branchScope, $status);
        return (int) $this->db->count_all_results();
    }

    public function getData(int $limit, int $offset, ?string $search, $branchScope, ?string $status = null): array
    {
        $this->baseQuery($search, $branchScope, $status);
        return $this->db->select('cl.*, c.name AS client_name')
            ->order_by('cl.id', 'DESC')
            ->limit($limit, $offset)
            ->get()->result_array();
    }

    public function getById(int $id): ?array
    {
        $claim = $this->db->select('cl.*, c.name AS client_name, q.quotation_no, q.insured_name_qq, p.placing_no, p.period_start, p.period_end, p.coverage_status')
            ->from('claims cl')
            ->join('clients c', 'c.id = cl.client_id')
            ->join('quotations q', 'q.id = cl.quotation_id', 'left')
            ->join('placing_slips p', 'p.id = cl.placing_slip_id', 'left')
            ->where('cl.id', $id)
            ->where('cl.deleted_at', null)
            ->get()->row_array();

        if (!$claim) {
            return null;
        }

        $claim['documents'] = $this->db->where('claim_id', $id)->order_by('id', 'ASC')->get('claim_documents')->result_array();
        $claim['events']    = $this->db->select('e.*, u.nama AS user_name')
            ->from('claim_events e')
            ->join('users u', 'u.id = e.created_by', 'left')
            ->where('e.claim_id', $id)
            ->order_by('e.id', 'ASC')
            ->get()->result_array();

        return $claim;
    }

	// ------------------------------------------------------------------
	// CARI POLIS
	// ------------------------------------------------------------------
    /**
     * Cari quotation berstatus confirmed berdasarkan nomor polis ATAU cover note.
     * Klaim ditautkan lewat quotation_id (bukan string polis) karena nomor polis
     * masih bisa diubah lewat Invoice::update_policy_no().
     */
    public function findPolicy(string $policyNo, $branchScope): ?array
    {
        $policyNo = strtoupper(trim($policyNo));
        if ($policyNo === '') {
            return null;
        }

        $this->db->select('q.id AS quotation_id, q.quotation_no, q.policy_no, q.cover_note_no, q.status, q.branch_id, q.client_id, q.currency, q.insured_name_qq, q.placing_slip_id, c.name AS client_name, p.placing_no, p.type_of_cover, p.period_start, p.period_end, p.coverage_status, p.closed_reason')
            ->from('quotations q')
            ->join('clients c', 'c.id = q.client_id')
            ->join('placing_slips p', 'p.id = q.placing_slip_id')
            ->where('q.status', 'confirmed')
            ->group_start()
            ->where('q.policy_no', $policyNo)
            ->or_where('q.cover_note_no', $policyNo)
            ->group_end();

        if ($branchScope !== null) {
            $this->db->where('q.branch_id', $branchScope);
        }

        $row = $this->db->get()->row_array();
        if (!$row) {
            return null;
        }

        // Asuransi tujuan: default lead insurer (kalau co-insurance), bisa dipilih manual di form
        $row['insurers'] = $this->db->where('quotation_id', $row['quotation_id'])
            ->order_by("FIELD(type, 'lead') DESC", '', false)
            ->get('quotation_insurers')->result_array();

        return $row;
    }

	// ------------------------------------------------------------------
	// ELIGIBILITY
	// ------------------------------------------------------------------
    /**
     * Syarat klaim boleh diajukan / diteruskan ke asuransi:
     *  1. Quotation sudah confirmed (polis ada)
     *  2. Periode asuransi MASIH AKTIF (tidak expired, tidak dinonaktifkan di tengah jalan)
     *     dan tanggal kejadian jatuh di dalam periode
     *  3. Nasabah sudah bayar ke BDS (invoice = paid) DAN BDS sudah bayar ke asuransi
     *     (ada insurer_disbursements). Untuk polis cicilan, yang wajib lunas adalah invoice
     *     termin pertama + semua invoice yang jatuh tempo <= tanggal kejadian.
     *
     * Dihitung langsung dari data (bukan dari flag/cron) supaya selalu akurat.
     *
     * @return array ['eligible' => bool, 'reasons' => string[]]
     */
    public function checkEligibility(int $quotationId, string $dateOfLoss): array
    {
        $reasons = [];

        $q = $this->db->get_where('quotations', ['id' => $quotationId])->row_array();
        if (!$q || $q['status'] !== 'confirmed') {
            return ['eligible' => false, 'reasons' => ['Polis belum berstatus CONFIRMED.']];
        }

        $p = $this->db->get_where('placing_slips', ['id' => $q['placing_slip_id']])->row_array();
        if (!$p) {
            return ['eligible' => false, 'reasons' => ['Data placing slip tidak ditemukan.']];
        }

        // --- 2. Masa berlaku ---
        $today = date('Y-m-d');
        if (empty($p['period_start']) || empty($p['period_end'])) {
            $reasons[] = 'Periode pertanggungan belum ditetapkan (TBA).';
        } else {
            if ($p['coverage_status'] === 'closed' && $p['closed_reason'] === 'terminated') {
                $reasons[] = 'Polis dinonaktifkan sebelum periode berakhir'
                    . (!empty($p['terminated_effective_date']) ? ' (efektif ' . $p['terminated_effective_date'] . ').' : '.');
            } elseif ($today > $p['period_end'] || $p['coverage_status'] === 'closed') {
                $reasons[] = 'Periode asuransi sudah berakhir (' . $p['period_end'] . ').';
            }
            if ($dateOfLoss < $p['period_start'] || $dateOfLoss > $p['period_end']) {
                $reasons[] = 'Tanggal kejadian ' . $dateOfLoss . ' berada di luar periode asuransi (' . $p['period_start'] . ' s/d ' . $p['period_end'] . ').';
            }
        }

        // --- 3. Pembayaran ---
        $invoices = $this->db->where('quotation_id', $quotationId)
            ->where('deleted_at', null)
            ->where('status !=', 'cancelled')
            ->order_by('due_date', 'ASC')
            ->order_by('id', 'ASC')
            ->get('invoices')->result_array();

        if (empty($invoices)) {
            $reasons[] = 'Belum ada invoice aktif untuk polis ini.';
        } else {
            $required = [];
            foreach ($invoices as $i => $inv) {
                if ($i === 0 || (!empty($inv['due_date']) && $inv['due_date'] <= $dateOfLoss)) {
                    $required[] = $inv;
                }
            }

            $ids = array_column($required, 'id');
            $disbursed = [];
            foreach ($this->db->select('invoice_id')->where_in('invoice_id', $ids)->get('insurer_disbursements')->result_array() as $d) {
                $disbursed[(int) $d['invoice_id']] = true;
            }

            foreach ($required as $inv) {
                if ($inv['status'] !== 'paid') {
                    $reasons[] = 'Invoice ' . $inv['invoice_no'] . ' belum dibayar nasabah ke BDS (status: ' . $inv['status'] . ').';
                } elseif (empty($disbursed[(int) $inv['id']])) {
                    $reasons[] = 'Invoice ' . $inv['invoice_no'] . ' sudah dibayar nasabah, tetapi BDS belum membayar ke asuransi.';
                }
            }
        }

        return ['eligible' => empty($reasons), 'reasons' => $reasons];
    }

    // ------------------------------------------------------------------
    // PENOMORAN
    // ------------------------------------------------------------------
    public function generateClaimNumber(string $branchCode): string
    {
        $year   = date('Y');
        $prefix = 'CLM/' . $branchCode . '/' . $year . '/';

        // Lock baris terakhir supaya nomor tidak kembar (panggil di dalam transaksi)
        $row = $this->db->query(
            'SELECT claim_no FROM claims WHERE claim_no LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
            [$prefix . '%']
        )->row_array();

        $seq = 1;
        if ($row) {
            $seq = ((int) substr($row['claim_no'], strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    // ------------------------------------------------------------------
    // TRANSISI STATUS + TIMELINE + DOKUMEN
    // ------------------------------------------------------------------
    public function addEvent(int $claimId, ?string $from, string $to, ?string $note, ?int $userId): void
    {
        $this->db->insert('claim_events', [
            'claim_id'    => $claimId,
            'from_status' => $from,
            'to_status'   => $to,
            'note'        => $note,
            'created_by'  => $userId,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function addDocument(int $claimId, string $docType, string $fileName, string $originalName, int $userId): void
    {
        $this->db->insert('claim_documents', [
            'claim_id'      => $claimId,
            'doc_type'      => $docType,
            'file_name'     => $fileName,
            'original_name' => $originalName,
            'uploaded_by'   => $userId,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function countDocuments(int $claimId, string $docType): int
    {
        return (int) $this->db->where(['claim_id' => $claimId, 'doc_type' => $docType])->count_all_results('claim_documents');
    }

    /**
     * Pindahkan status klaim (validasi lewat TRANSITIONS) + catat timeline.
     * Harus dipanggil di dalam transaksi controller.
     */
    public function transition(array $claim, string $to, ?string $note, int $userId, array $extra = []): bool
    {
        if (!$this->canTransition($claim['status'], $to)) {
            return false;
        }

        $payload = array_merge($extra, [
            'status'     => $to,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->db->where('id', $claim['id'])->update('claims', $payload);
        $this->addEvent((int) $claim['id'], $claim['status'], $to, $note, $userId);

        return true;
    }
}
