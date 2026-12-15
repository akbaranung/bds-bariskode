<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Master Jenis Perluasan. HANYA admin (superadmin).
 *
 * Letakkan di folder yang sama dengan controller master Anda yang lain (mis. type_of_covers),
 * lalu sesuaikan BASE_URL dan VIEW di bawah dengan lokasi sebenarnya.
 */
class Extension_type extends BaseController
{
    private const BASE_URL = 'asuransi/extension_type';
    private const VIEW     = 'pages/asuransi/extension_type/index';

    public function __construct()
    {
        parent::__construct();
        $this->requireRole(['superadmin']);
        $this->load->model('Extension_type_model', 'ext_type_m');
    }

    public function index()
    {
        $search = $this->input->get('search', true);

        $data['types']  = $this->ext_type_m->getAll($search);
        $data['search'] = $search;
        $data['title']  = 'Master Jenis Perluasan';
        $this->loadView(self::VIEW, $data);
    }

    public function store()
    {
        $this->mustBePost();

        $payload = $this->readPayload(null);
        if ($payload === null) {
            redirect(self::BASE_URL);
        }

        $payload['is_active']  = 1;
        $payload['created_by'] = $this->authUser['id'] ?? null;
        $newId = $this->ext_type_m->insert($payload);

        $this->audit('extension_type', 'create', $newId, [], $payload, 'Menambah Jenis Perluasan: ' . $payload['name']);

        $this->session->set_flashdata('success', 'Jenis perluasan <strong>' . htmlspecialchars($payload['name']) . '</strong> berhasil ditambahkan.');
        redirect(self::BASE_URL);
    }

    public function update(int $id)
    {
        $this->mustBePost();

        $type = $this->ext_type_m->getById($id);
        if (!$type) {
            $this->session->set_flashdata('error', 'Jenis perluasan tidak ditemukan.');
            redirect(self::BASE_URL);
        }

        $payload = $this->readPayload($id);
        if ($payload === null) {
            redirect(self::BASE_URL);
        }

        $this->ext_type_m->update($id, $payload);
        $this->audit('extension_type', 'update', $id, $type, $payload, 'Memperbarui Jenis Perluasan ID: ' . $id);

        $this->session->set_flashdata('success', 'Jenis perluasan berhasil diperbarui. Dokumen yang sudah ada tetap memakai nama lama.');
        redirect(self::BASE_URL);
    }

    /**
     * Aktif/nonaktif. Tidak ada hapus: jenis yang pernah dipakai harus tetap utuh untuk dokumen lama.
     */
    public function toggle(int $id)
    {
        $this->mustBePost();

        $type = $this->ext_type_m->getById($id);
        if (!$type) {
            $this->session->set_flashdata('error', 'Jenis perluasan tidak ditemukan.');
            redirect(self::BASE_URL);
        }

        $activate = !(int) $type['is_active'];
        $this->ext_type_m->setActive($id, $activate);
        $this->audit('extension_type', 'update', $id, ['is_active' => (int) $type['is_active']], ['is_active' => $activate ? 1 : 0], ($activate ? 'Mengaktifkan' : 'Menonaktifkan') . ' Jenis Perluasan: ' . $type['name']);

        $this->session->set_flashdata('success', 'Jenis perluasan <strong>' . htmlspecialchars($type['name']) . '</strong> ' . ($activate ? 'diaktifkan.' : 'dinonaktifkan (tidak muncul di form baru).'));
        redirect(self::BASE_URL);
    }

    private function mustBePost(): void
    {
        if ($this->input->method() !== 'post') {
            redirect(self::BASE_URL);
        }
    }

    /**
     * Baca & validasi form. Mengembalikan null (flashdata error sudah di-set) bila tidak valid.
     */
    private function readPayload(?int $ignoreId): ?array
    {
        $name = trim((string) $this->input->post('name', true));

        if ($name === '' || mb_strlen($name) > 150) {
            $this->session->set_flashdata('error', 'Nama jenis perluasan wajib diisi (maksimal 150 karakter).');
            return null;
        }
        if ($this->ext_type_m->nameExists($name, $ignoreId)) {
            $this->session->set_flashdata('error', 'Nama jenis perluasan <strong>' . htmlspecialchars($name) . '</strong> sudah ada.');
            return null;
        }

        return [
            'name'           => $name,
            'is_accumulated' => $this->input->post('is_accumulated') ? 1 : 0,
            'tariff_type'    => $this->input->post('tariff_type') ? 'earthquake' : null, // perluasan bertarif gempa bumi OJK
            'sort_order'     => (int) $this->input->post('sort_order'),
        ];
    }
}
