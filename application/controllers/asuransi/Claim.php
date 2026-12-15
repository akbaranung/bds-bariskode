<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Klaim Asuransi
 *
 * Alur status:
 *  reported         marketing mengirim data klaim (polis, kronologi, foto, estimasi)
 *  received         tim klaim menerima
 *  insurer_notified tim klaim sudah email ke asuransi
 *  form_received    asuransi mengirim form klaim (file form berbeda tiap asuransi)
 *  form_filled      nasabah sudah mengisi form
 *  submitted        form terisi dikirim tim klaim ke asuransi
 *  paid             asuransi menerima klaim & mengirim bukti bayar
 *  rejected / cancelled (final)
 *
 * Catatan: role 'claim' (tim klaim) perlu ditambahkan di sistem role aplikasi.
 */
class Claim extends BaseController
{
    private const ROLES_VIEW    = ['superadmin', 'claim', 'marketing', 'underwriter', 'finance'];
    private const ROLES_CREATE  = ['superadmin', 'claim', 'marketing'];
    private const ROLES_PROCESS = ['superadmin', 'claim'];

    private const UPLOAD_DIR = './uploads/claims/';

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(self::ROLES_VIEW);

        $this->load->model('Claim_model', 'claim_m');
        $this->load->library('form_validation');
        $this->load->helper(['app_bds', 'download']);
    }

    // ------------------------------------------------------------------
    // LIST / DETAIL
    // ------------------------------------------------------------------
    public function index()
    {
        $search = $this->input->get('search', true);
        $status = $this->input->get('status', true);
        $offset = ($this->uri->segment(3)) ? (int) $this->uri->segment(3) : 0;
        $perPage = 10;

        $branchScope = $this->authUser['branch_id'] ?? null;

        $totalRows = $this->claim_m->countData($search, $branchScope, $status);

        $data['claims']     = $this->claim_m->getData($perPage, $offset, $search, $branchScope, $status);
        $data['pagination'] = _pagination('claim/index', $totalRows, $perPage, 3);
        $data['offset']     = $offset;
        $data['search']     = $search;
        $data['status']     = $status;
        $data['title']      = 'Klaim Asuransi';

        $this->loadView('pages/asuransi/claim/index', $data);
    }

    public function view(int $id)
    {
        $claim = $this->loadClaimOrFail($id);

        $data['claim'] = $claim;
        $data['title'] = 'Detail Klaim: ' . $claim['claim_no'];
        $data['allowed_next'] = Claim_model::TRANSITIONS[$claim['status']] ?? [];

        $this->loadView('pages/asuransi/claim/view', $data);
    }

    // ------------------------------------------------------------------
    // INTAKE (marketing / tim klaim)
    // ------------------------------------------------------------------
    public function create()
    {
        $this->requireRole(self::ROLES_CREATE);

        $data['title'] = 'Laporan Klaim Baru';
        $this->loadView('pages/asuransi/claim/create', $data);
    }

    /**
     * AJAX: cari polis + cek kelayakan klaim.
     * GET claim/lookup_policy?policy_no=...&date_of_loss=YYYY-MM-DD
     */
    public function lookup_policy()
    {
        $this->requireRole(self::ROLES_CREATE);

        $policyNo    = (string) $this->input->get('policy_no', true);
        $dateOfLoss  = (string) $this->input->get('date_of_loss', true);
        $branchScope = $this->authUser['branch_id'] ?? null;

        $policy = $this->claim_m->findPolicy($policyNo, $branchScope);
        if (!$policy) {
            return $this->json(['found' => false, 'message' => 'Polis / cover note tidak ditemukan atau belum confirmed.']);
        }

        $eligibility = null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOfLoss)) {
            $eligibility = $this->claim_m->checkEligibility((int) $policy['quotation_id'], $dateOfLoss);
        }

        return $this->json(['found' => true, 'policy' => $policy, 'eligibility' => $eligibility]);
    }

    public function store()
    {
        $this->requireRole(self::ROLES_CREATE);

        $this->form_validation->set_rules('policy_no', 'Nomor Polis', 'required|max_length[100]');
        $this->form_validation->set_rules('date_of_loss', 'Tanggal Kejadian', 'required|regex_match[/^\d{4}-\d{2}-\d{2}$/]');
        $this->form_validation->set_rules('chronology', 'Kronologi', 'required');
        $this->form_validation->set_rules('estimated_loss', 'Estimasi Kerugian', 'required');
        $this->form_validation->set_rules('insurer_id', 'Asuransi Tujuan', 'numeric');

        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('asuransi/claim/create');
            exit;
        }

        $branchScope = $this->authUser['branch_id'] ?? null;
        $policy = $this->claim_m->findPolicy((string) $this->input->post('policy_no', true), $branchScope);
        if (!$policy) {
            $this->session->set_flashdata('error', 'Polis / cover note tidak ditemukan atau belum confirmed.');
            redirect('asuransi/claim/create');
            exit;
        }

        $dateOfLoss = $this->input->post('date_of_loss', true);
        $elig = $this->claim_m->checkEligibility((int) $policy['quotation_id'], $dateOfLoss);
        if (!$elig['eligible']) {
            $this->session->set_flashdata('error', 'Klaim belum dapat diajukan:<br>- ' . implode('<br>- ', array_map('htmlspecialchars', $elig['reasons'])));
            redirect('asuransi/claim/create');
            exit;
        }

        // Foto wajib minimal 1
        if (empty($_FILES['photos']['name'][0] ?? '')) {
            $this->session->set_flashdata('error', 'Minimal 1 foto kejadian wajib dilampirkan.');
            redirect('asuransi/claim/create');
            exit;
        }

        $estimated = $this->parseMoney($this->input->post('estimated_loss', true), $policy['currency']);
        if ($estimated <= 0) {
            $this->session->set_flashdata('error', 'Estimasi kerugian harus lebih dari 0.');
            redirect('asuransi/claim/create');
            exit;
        }

        // Asuransi tujuan: pilihan user (harus salah satu asuransi di polis), default lead/pertama
        $insurer = null;
        $insurerId = (int) $this->input->post('insurer_id', true);
        foreach ($policy['insurers'] as $ins) {
            if ($insurerId > 0 && (int) $ins['insurer_id'] === $insurerId) {
                $insurer = $ins;
                break;
            }
        }
        if (!$insurer) {
            $insurer = $policy['insurers'][0] ?? null;
        }
        if (!$insurer) {
            $this->session->set_flashdata('error', 'Data asuransi pada polis ini tidak ditemukan.');
            redirect('asuransi/claim/create');
            exit;
        }

        $branchCode = $this->getBranchCode((int) $policy['branch_id']);

        $this->db->trans_start();

        $claimNo = $this->claim_m->generateClaimNumber($branchCode);

        $this->db->insert('claims', [
            'claim_no'        => $claimNo,
            'branch_id'       => $policy['branch_id'],
            'client_id'       => $policy['client_id'],
            'placing_slip_id' => $policy['placing_slip_id'],
            'quotation_id'    => $policy['quotation_id'],
            'insurer_id'      => $insurer['insurer_id'],
            'insurer_name'    => $insurer['insurer_name'],
            'policy_no'       => $policy['policy_no'],
            'cover_note_no'   => $policy['cover_note_no'],
            'date_of_loss'    => $dateOfLoss,
            'loss_location'   => $this->input->post('loss_location', true) ?: null,
            'chronology'      => $this->input->post('chronology', true),
            'currency'        => $policy['currency'] ?: 'IDR',
            'estimated_loss'  => $estimated,
            'status'          => 'reported',
            'reported_by'     => $this->authUser['id'],
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $claimId = (int) $this->db->insert_id();

        $this->claim_m->addEvent($claimId, null, 'reported', 'Klaim dilaporkan.', (int) $this->authUser['id']);

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->session->set_flashdata('error', 'Terjadi kesalahan saat menyimpan klaim.');
            redirect('asuransi/claim/create');
            exit;
        }

        // Upload di luar transaksi DB (file tidak bisa di-rollback). Kegagalan upload dilaporkan, klaim tetap ada.
        $errors = [];
        $errors = array_merge($errors, $this->uploadFiles('photos', 'photo', $claimId));
        $errors = array_merge($errors, $this->uploadFiles('chronology_file', 'chronology', $claimId));
        $errors = array_merge($errors, $this->uploadFiles('evidence_files', 'evidence', $claimId));

        $this->audit('claim', 'create', $claimId, [], ['claim_no' => $claimNo, 'policy_no' => $policy['policy_no'], 'date_of_loss' => $dateOfLoss], 'Melaporkan klaim ' . $claimNo);

        $msg = 'Klaim <strong>' . $claimNo . '</strong> berhasil dilaporkan dan menunggu diterima tim klaim.';
        if ($errors) {
            $msg .= '<br>Sebagian file gagal diunggah: ' . implode('; ', array_map('htmlspecialchars', $errors));
            $this->session->set_flashdata('error', $msg);
        } else {
            $this->session->set_flashdata('success', $msg);
        }
        redirect('asuransi/claim/view/' . $claimId);
    }

	// ------------------------------------------------------------------
	// PROSES TIM KLAIM
	// ------------------------------------------------------------------

    /** 1. Tim klaim menerima laporan */
    public function receive(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        $this->advance($claim, 'received', 'Laporan klaim diterima tim klaim.', [
            'received_by' => $this->authUser['id'],
            'received_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** 2. Tim klaim email ke asuransi (pemberitahuan klaim) */
    public function notify_insurer(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        if (!$this->canAdvance($claim, 'insurer_notified') || !$this->guardEligibility($claim)) {
            return;
        }

        $sentDate = $this->input->post('sent_date', true) ?: date('Y-m-d');
        $extra = ['insurer_notified_at' => $sentDate];
        if ($ref = $this->input->post('insurer_claim_ref', true)) {
            $extra['insurer_claim_ref'] = $ref;
        }

        $this->uploadFiles('email_copy', 'correspondence', (int) $claim['id']);
        $this->advance($claim, 'insurer_notified', 'Klaim diberitahukan ke ' . $claim['insurer_name'] . ' (' . $sentDate . ').', $extra);
    }

    /** 3. Asuransi mengirim form klaim -> upload file form (format beda tiap asuransi) */
    public function upload_insurer_form(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        if (!$this->canAdvance($claim, 'form_received')) {
            return;
        }
        if (empty($_FILES['insurer_form']['name'][0] ?? '')) {
            $this->flashBack($id, 'error', 'File form klaim dari asuransi wajib diunggah.');
            return;
        }

        $errors = $this->uploadFiles('insurer_form', 'insurer_form', (int) $claim['id']);
        if ($errors) {
            $this->flashBack($id, 'error', 'Gagal upload: ' . implode('; ', array_map('htmlspecialchars', $errors)));
            return;
        }

        $extra = [];
        if ($ref = $this->input->post('insurer_claim_ref', true)) {
            $extra['insurer_claim_ref'] = $ref;
        }
        $this->advance($claim, 'form_received', 'Form klaim dari asuransi diterima.', $extra);
    }

    /** 4. Nasabah sudah mengisi form -> upload form terisi */
    public function upload_filled_form(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        if (!$this->canAdvance($claim, 'form_filled')) {
            return;
        }
        if (empty($_FILES['filled_form']['name'][0] ?? '')) {
            $this->flashBack($id, 'error', 'File form klaim yang sudah diisi nasabah wajib diunggah.');
            return;
        }

        $errors = $this->uploadFiles('filled_form', 'filled_form', (int) $claim['id']);
        if ($errors) {
            $this->flashBack($id, 'error', 'Gagal upload: ' . implode('; ', array_map('htmlspecialchars', $errors)));
            return;
        }

        $this->advance($claim, 'form_filled', 'Form klaim terisi diterima dari nasabah.');
    }

    /** 5. Tim klaim mengirim form terisi ke asuransi */
    public function submit_to_insurer(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        // Cek ulang: invoice bisa saja dibatalkan / periode berubah sejak klaim dibuat
        if (!$this->canAdvance($claim, 'submitted') || !$this->guardEligibility($claim)) {
            return;
        }

        $sentDate = $this->input->post('sent_date', true) ?: date('Y-m-d');
        $this->uploadFiles('email_copy', 'correspondence', (int) $claim['id']);
        $this->advance($claim, 'submitted', 'Form klaim dikirim ke ' . $claim['insurer_name'] . ' (' . $sentDate . ').', ['submitted_at' => $sentDate]);
    }

    /** 6a. Klaim diterima asuransi -> bukti bayar */
    public function mark_paid(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        if (!$this->canAdvance($claim, 'paid')) {
            return;
        }

        $this->form_validation->set_rules('paid_amount', 'Nominal Klaim Dibayar', 'required');
        $this->form_validation->set_rules('paid_date', 'Tanggal Bayar', 'required');
        $this->form_validation->set_rules('payment_ref', 'Referensi Pembayaran', 'required|max_length[255]');
        if ($this->form_validation->run() === FALSE) {
            $this->flashBack($id, 'error', validation_errors());
            return;
        }
        if (empty($_FILES['payment_proof']['name'][0] ?? '')) {
            $this->flashBack($id, 'error', 'Bukti bayar dari asuransi wajib diunggah.');
            return;
        }

        $amount = $this->parseMoney($this->input->post('paid_amount', true), $claim['currency']);
        if ($amount <= 0) {
            $this->flashBack($id, 'error', 'Nominal klaim dibayar harus lebih dari 0.');
            return;
        }

        $errors = $this->uploadFiles('payment_proof', 'payment_proof', (int) $claim['id']);
        if ($errors) {
            $this->flashBack($id, 'error', 'Gagal upload bukti bayar: ' . implode('; ', array_map('htmlspecialchars', $errors)));
            return;
        }

        // CATATAN: belum ada jurnal akuntansi. Tentukan dulu siapa penerima dana klaim (nasabah / BDS).
        $this->advance($claim, 'paid', 'Klaim dibayar asuransi. Ref: ' . $this->input->post('payment_ref', true), [
            'paid_amount' => $amount,
            'paid_date'   => $this->input->post('paid_date', true),
            'payment_ref' => $this->input->post('payment_ref', true),
        ]);
    }

    /** 6b. Klaim ditolak asuransi / tim klaim */
    public function reject(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        $this->form_validation->set_rules('reject_reason', 'Alasan Penolakan', 'required|max_length[500]');
        if ($this->form_validation->run() === FALSE) {
            $this->flashBack($id, 'error', validation_errors());
            return;
        }

        $reason = $this->input->post('reject_reason', true);
        $this->advance($claim, 'rejected', 'Klaim ditolak: ' . $reason, ['reject_reason' => $reason]);
    }

    /** Klaim dibatalkan (mis. nasabah mencabut klaim) */
    public function cancel(int $id)
    {
        $this->requireRole(self::ROLES_PROCESS);
        $claim = $this->loadClaimOrFail($id);

        $this->form_validation->set_rules('cancel_reason', 'Alasan Pembatalan', 'required|max_length[500]');
        if ($this->form_validation->run() === FALSE) {
            $this->flashBack($id, 'error', validation_errors());
            return;
        }

        $reason = $this->input->post('cancel_reason', true);
        $this->advance($claim, 'cancelled', 'Klaim dibatalkan: ' . $reason, ['cancel_reason' => $reason]);
    }

    /** Tambah dokumen susulan (foto tambahan, surat, dll) selama klaim belum final */
    public function add_document(int $id)
    {
        $this->requireRole(self::ROLES_CREATE);
        $claim = $this->loadClaimOrFail($id);

        if (in_array($claim['status'], Claim_model::FINAL_STATUSES, true)) {
            $this->flashBack($id, 'error', 'Klaim sudah final, dokumen tidak dapat ditambah.');
            return;
        }

        $type = $this->input->post('doc_type', true);
        if (!in_array($type, ['photo', 'evidence', 'correspondence'], true)) {
            $type = 'evidence';
        }

        $errors = $this->uploadFiles('files', $type, (int) $claim['id']);
        if ($errors) {
            $this->flashBack($id, 'error', 'Gagal upload: ' . implode('; ', array_map('htmlspecialchars', $errors)));
            return;
        }
        $this->flashBack($id, 'success', 'Dokumen berhasil ditambahkan.');
    }

    /** Unduh dokumen lewat controller (folder upload tidak diakses langsung dari web) */
    public function download(int $docId)
    {
        $doc = $this->db->get_where('claim_documents', ['id' => $docId])->row_array();
        if (!$doc) {
            show_404();
        }
        $this->loadClaimOrFail((int) $doc['claim_id']); // sekaligus cek akses cabang

        $path = self::UPLOAD_DIR . $doc['claim_id'] . '/' . $doc['file_name'];
        if (!is_file($path)) {
            show_404();
        }
        force_download($doc['original_name'], file_get_contents($path));
    }

    // ------------------------------------------------------------------
    // HELPER PRIVATE
    // ------------------------------------------------------------------
    private function loadClaimOrFail(int $id): array
    {
        $claim = $this->claim_m->getById($id);
        if (!$claim) {
            $this->session->set_flashdata('error', 'Data klaim tidak ditemukan.');
            redirect('asuransi/claim');
            exit;
        }

        $userBranchId = $this->authUser['branch_id'] ?? null;
        if ($userBranchId !== null && $userBranchId != $claim['branch_id']) {
            $this->accessDenied();
            exit;
        }

        return $claim;
    }

    private function canAdvance(array $claim, string $to): bool
    {
        if (!$this->claim_m->canTransition($claim['status'], $to)) {
            $this->flashBack((int) $claim['id'], 'error', 'Status klaim saat ini (' . strtoupper($claim['status']) . ') tidak dapat dipindahkan ke ' . strtoupper($to) . '.');
            return false;
        }
        return true;
    }

    private function guardEligibility(array $claim): bool
    {
        $elig = $this->claim_m->checkEligibility((int) $claim['quotation_id'], $claim['date_of_loss']);
        if (!$elig['eligible']) {
            $this->flashBack((int) $claim['id'], 'error', 'Klaim tidak dapat diteruskan ke asuransi:<br>- ' . implode('<br>- ', array_map('htmlspecialchars', $elig['reasons'])));
            return false;
        }
        return true;
    }

    /** Validasi transisi + update status + timeline + audit dalam satu transaksi, lalu redirect. */
    private function advance(array $claim, string $to, string $note, array $extra = []): void
    {
        if (!$this->canAdvance($claim, $to)) {
            return;
        }

        $this->db->trans_start();
        $this->claim_m->transition($claim, $to, $note, (int) $this->authUser['id'], $extra);
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->flashBack((int) $claim['id'], 'error', 'Terjadi kesalahan sistem saat memperbarui status klaim.');
            return;
        }

        $this->audit('claim', 'update', (int) $claim['id'], ['status' => $claim['status']], array_merge(['status' => $to], $extra), $note . ' [' . $claim['claim_no'] . ']');
        $this->flashBack((int) $claim['id'], 'success', 'Status klaim <strong>' . $claim['claim_no'] . '</strong> menjadi <strong>' . strtoupper($to) . '</strong>.');
    }

    private function flashBack(int $claimId, string $type, string $msg): void
    {
        $this->session->set_flashdata($type, $msg);
        redirect('asuransi/claim/view/' . $claimId);
        exit;
    }

    /**
     * Upload satu / banyak file dari satu field. CI3 Upload tidak mendukung multiple,
     * jadi tiap file dipetakan ke key sementara.
     * @return string[] daftar pesan error (kosong = sukses semua)
     */
    private function uploadFiles(string $field, string $docType, int $claimId): array
    {
        if (empty($_FILES[$field]['name'])) {
            return [];
        }

        $dir = self::UPLOAD_DIR . $claimId . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $names = (array) $_FILES[$field]['name'];
        $errors = [];

        foreach ($names as $i => $original) {
            if ($original === '' || $original === null) {
                continue;
            }

            $_FILES['_tmp_upload'] = [
                'name'     => is_array($_FILES[$field]['name'])     ? $_FILES[$field]['name'][$i]     : $_FILES[$field]['name'],
                'type'     => is_array($_FILES[$field]['type'])     ? $_FILES[$field]['type'][$i]     : $_FILES[$field]['type'],
                'tmp_name' => is_array($_FILES[$field]['tmp_name']) ? $_FILES[$field]['tmp_name'][$i] : $_FILES[$field]['tmp_name'],
                'error'    => is_array($_FILES[$field]['error'])    ? $_FILES[$field]['error'][$i]    : $_FILES[$field]['error'],
                'size'     => is_array($_FILES[$field]['size'])     ? $_FILES[$field]['size'][$i]     : $_FILES[$field]['size'],
            ];

            $config = [
                'upload_path'   => $dir,
                'allowed_types' => 'pdf|jpg|jpeg|png|doc|docx|xls|xlsx',
                'max_size'      => 8192,
                'file_name'     => strtoupper($docType) . '-' . time() . '-' . $i,
                'encrypt_name'  => false,
            ];

            $this->load->library('upload');
            $this->upload->initialize($config);

            if ($this->upload->do_upload('_tmp_upload')) {
                $up = $this->upload->data();
                $this->claim_m->addDocument($claimId, $docType, $up['file_name'], $original, (int) $this->authUser['id']);
            } else {
                $errors[] = $original . ': ' . $this->upload->display_errors('', '');
            }
        }

        unset($_FILES['_tmp_upload']);
        return $errors;
    }

    private function getBranchCode(int $branchId): string
    {
        $this->load->model('User_model');
        foreach ($this->User_model->getBranches() as $b) {
            if ((int) $b['id'] === $branchId) {
                return $b['code'];
            }
        }
        return 'HQ';
    }

    /** Format angka form: IDR 1.250,50 | USD 1,250.50 (sama dengan Placing::parseMoney) */
    private function parseMoney($raw, string $currency): float
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return 0.0;
        }
        if ($currency === 'USD') {
            return (float) str_replace(',', '', $raw);
        }
        return (float) str_replace(',', '.', str_replace('.', '', $raw));
    }

    private function json(array $payload): void
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($payload));
    }
}
