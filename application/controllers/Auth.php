<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends CI_Controller
{

  public function __construct()
  {

    parent::__construct();
    $this->load->model(['M_login']);
    $this->cb = $this->load->database('corebank', TRUE);
  }

  public function index()
  {
    if ($this->session->userdata('isLogin')) {
      if (!$this->session->userdata('nama_perusahaan')) {
        redirect('auth/register_perusahaan');
      } else {
        redirect('home');
      }
    }
    $data['title'] = 'Login';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_login';
    $this->load->view('pages/auth/index', $data);
  }

  public function login_continue()
  {
    if ($this->session->userdata('isLogin')) {
      if (!$this->session->userdata('nama_perusahaan')) {
        redirect('auth/register_perusahaan');
      } else {
        redirect('home');
      }
    }
    $data['title'] = 'Login';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_login_2';
    $this->load->view('pages/auth/index', $data);
  }

  public function login()
  {
    if ($this->session->userdata('isLogin')) {
      if (!$this->session->userdata('nama_perusahaan')) {
        $response = [
          'success' => true,
          'msg' => 'Anda sudah Masuk sebelumnya!',
          'reload' => base_url('auth/register_perusahaan')
        ];
      } else {
        $response = [
          'success' => true,
          'msg' => 'Anda sudah Masuk sebelumnya!',
          'reload' => base_url('home')
        ];

        redirect('home');
      }

      echo json_encode($response);
      return;
    }
    $username = $this->input->post('username', TRUE);
    $password = $this->input->post('password', TRUE);

    $this->form_validation->set_rules('username', 'username', 'required|trim');
    $this->form_validation->set_rules('password', 'password', 'required');

    if ($this->form_validation->run() == FALSE) {
      $errors = $this->form_validation->error_array();
      $response = [
        'success' => false,
        'msg' => !empty($errors) ? array_values($errors)[0] : 'Validasi gagal.'
      ];
      redirect('auth');
    } else {
      $cek = $this->M_login->ambilPengguna($username, 1);
      $data = $this->M_login->datapengguna($username);

      if (empty($cek)) {
        $response = [
          'success' => FALSE,
          'msg' => 'Akun tidak ditemukan!'
        ];
      } elseif (password_verify($password, $data->password)) {

        // if ($data->ns_address != 'ns1.bariskode.com') {
        // }



        $this->session->set_userdata('isLogin', TRUE);
        $this->session->set_userdata('username', $username);
        $this->session->set_userdata('user_id', $data->id);
        $this->session->set_userdata('level', $data->level);
        $this->session->set_userdata('nama', $data->nama);
        $this->session->set_userdata('nip', $data->nip);
        $this->session->set_userdata('kd_agent', $data->kd_agent);
        $this->session->set_userdata('level_jabatan', $data->level_jabatan);
        $this->session->set_userdata('nama_jabatan', $data->nama_jabatan);
        $this->session->set_userdata('bagian', $data->bagian);
        $this->session->set_userdata('kode_cabang', $data->id_cabang);
        $this->session->set_userdata('is_token', $data->token);
        $this->session->set_userdata('role', $data->role_name);

        // $setting = $this->db->where('Id', '1')->get('utility')->row();
        $this->db->select('utility.*');
        $this->db->from('utility');
        $this->db->join($this->cb->database . '.t_cabang', 't_cabang.id_perusahaan = utility.Id');
        $setting = $this->db->where('t_cabang.uid', $data->id_cabang)->get()->row();
        // var_dump($setting);
        if (empty($setting)) {
          $response = [
            'success' => TRUE,
            'msg' => 'Berhasil Masuk! Register Perusahaan',
            'reload' => base_url('auth/register_perusahaan')
          ];
        } else {
          $kode_nama = $data->bagian;
          if (!empty($kode_nama)) {
            $sql = "select kode_nama FROM bagian WHERE Id = $kode_nama";
            $query = $this->db->query($sql);
            $res2 = $query->result_array();
            $result = $res2[0]['kode_nama'];
            $kod = $result;
          } else {
            $kod = '';
          }

          $this->session->set_userdata('kode_nama', $kod);
          $this->session->set_userdata('user_perusahaan_id', $setting->Id);
          $this->session->set_userdata('icon', $setting->logo);
          $this->session->set_userdata('nama_singkat', $setting->nama_singkat);
          $this->session->set_userdata('nama_perusahaan', $setting->nama_perusahaan);
          $this->session->set_userdata('alamat_perusahaan', $setting->alamat_perusahaan);
          $this->session->set_userdata('nomor_rekening', $setting->nomor_rekening);
          $this->session->set_userdata('nama_ppn', $setting->nama_ppn);
          $this->session->set_userdata('ppn', $setting->besaran_ppn);
          $this->session->set_userdata('nama_akronim', $setting->nama_akronim);
          $this->session->set_userdata('no_skp', $setting->no_skp);
          $this->session->set_userdata('header_invoice', $setting->header_invoice);
          $is_premium_boolean = (bool)$setting->is_premium;
          $this->session->set_userdata('is_premium', $is_premium_boolean);

          if ($setting->is_premium == 0 && $setting->nama_paket == "Saudagar Kaya") {
            $this->session->set_userdata('is_penjualan', true);
          } else if ($setting->is_premium == 1) {
            $this->session->set_userdata('is_penjualan', true);
          } else {
            $this->session->set_userdata('is_penjualan', false);
          }

          $response = [
            'success' => TRUE,
            'msg' => 'Berhasil Masuk!',
            'reload' => base_url('home')
          ];
        }
      } else {
        $response = [
          'success' => FALSE,
          'msg' => 'Gagal Masuk : Cek username dan password anda'
        ];
      }
    }
    echo json_encode($response);
  }

  public function cek_user()
  {
    $username = $this->input->post('username');

    $cek = $this->M_login->cekPengguna($username, 1);

    // echo $cek->ns_address;
    if (empty($cek)) {
      $response = [
        'status' => 'error',
        'message' => 'Akun tidak ditemukan!'
      ];
    } else {
      $response = [
        'status' => 'success',
        'message' => 'Akun ditemukan! Akun anda berada di server ' . $cek->ns_address,
        'ns_address' => $cek->ns_address,
      ];
    }
    echo json_encode($response);
  }

  public function logout()
  {
    $this->session->sess_destroy();
    redirect('auth');
  }

  public function register()
  {
    if ($this->session->userdata('isLogin')) {
      redirect('home');
    }
    $data['title'] = 'Register';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_register';
    $this->load->view('pages/auth/index', $data);
  }

  public function proccess_register()
  {
    // Set validation rules
    $this->form_validation->set_rules('nip', 'Username Wajib', 'required|trim|is_unique[users.nip]|min_length[5]|alpha_dash');
    $this->form_validation->set_rules('nama', 'Nama Lengkap', 'required|trim');
    // $this->form_validation->set_rules('username', 'Username', 'required|trim|is_unique[users.username]|min_length[5]');
    $this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|is_unique[users.email]');
    $this->form_validation->set_rules('password', 'Password', 'required|min_length[6]|matches[password_confirm]');
    $this->form_validation->set_rules('password_confirm', 'Konfirmasi Password', 'required|matches[password]');
    $this->form_validation->set_rules('phone', 'Nomor Telepon', 'trim|numeric|required|is_unique[users.phone]');
    // $this->form_validation->set_rules('nip', 'NIP', 'trim|is_unique[users.nip]');

    // Set custom error messages (optional)
    $this->form_validation->set_message('required', '{field} wajib diisi.');
    $this->form_validation->set_message('is_unique', '{field} sudah terdaftar, silakan gunakan yang lain.');
    $this->form_validation->set_message('min_length', '{field} minimal {param} karakter.');
    $this->form_validation->set_message('matches', '{field} tidak cocok dengan password.');
    $this->form_validation->set_message('valid_email', 'Format {field} tidak valid.');
    $this->form_validation->set_message('numeric', '{field} harus berupa angka.');
    $this->form_validation->set_message('alpha_numeric', '{field} hanya boleh berisi huruf dan angka.');
    $this->form_validation->set_message('alpha_dash', '{field} hanya boleh berisi huruf, angka, garis bawah (_), dan tanda hubung (-).');

    if ($this->form_validation->run() == FALSE) {
      // If validation fails, reload the registration form with errors

      // $response = [
      //   'success' => FALSE,
      //   // 'msg'     => 'Gagal Membuat Akun. Mohon periksa kembali input Anda.',
      //   // 'msg'     => 'Gagal Membuat Akun.' . validation_errors(),
      //   'errors'  => validation_errors() // Capture all validation errors
      // ];


      $this->session->set_flashdata('error', 'Silakan lengkapi data perusahaan terlebih dahulu. <br><br>' . validation_errors());
      redirect('auth/register');
    } else {
      // Validation passed, proceed with registration

      $query = $this->db->select('Id')->from('menus')->get();
      $ids = [];
      if ($query->num_rows() > 0) {
        foreach ($query->result_array() as $row) {
          $ids[] = $row['Id'];
        }
      }

      $id_string = implode(',', $ids);
      $this->load->helper('numeric_token'); // Load helper
      $token = null;
      do {
        $token = generate_numeric_token(5);
      } while (empty($token) || $token === '');


      $data = array(
        'nip'       => $this->input->post('nip'),
        'nama'       => $this->input->post('nama'),
        // 'username'   => $this->input->post('username'),
        'username'   => $this->input->post('nip'),
        'password'   => password_hash($this->input->post('password'), PASSWORD_DEFAULT), // Hash the password
        'email'      => $this->input->post('email'),
        'phone'      => $this->input->post('phone'),
        'status'        => '1',
        'level'        => '1',
        'level_jabatan'        => '99',
        'bagian'        => '1',
        'nama_jabatan'        => 'Super Admin',
        // 'is_premium'        => '0',
        'id_cabang'        => '0',
        'token'        => $token,
        'tmt' => date('Y-m-d'), // Add this line
        'ns_address' => 'ns1.bariskode.id',
      );


      // Insert user data into the database
      if ($this->M_login->register_user($data)) {
        $data_access = array(
          'user_id'       => $this->input->post('nip'),
          'menu_id'       => $id_string,
        );
        $this->M_login->register_user_access($data_access);

        // $data_coa = array();
        // $this->M_login->register_coa($data_coa);


        //Send notif wa
        $msg = "Kode verifikasi Akun *Bariskode* Anda adalah *$token*, Gunakan Token Saat Login untuk pertama kali. Jangan bagikan kode ini kepada siapa pun.";
        $this->api_whatsapp->wa_notif($msg, $this->input->post('phone'));
        // $response = [
        //   'success' => TRUE,
        //   'msg' => 'Berhasil Membuat Akun! Token telah dirikim ke nomor berikut : ' . $this->input->post('phone') . '. Silahkan Login dan gunakan token untuk verifikasi akun.',
        //   // 'reload' => base_url('home')
        // ];

        $this->session->set_flashdata('message_name', 'Berhasil Membuat Akun! Token telah dirikim ke nomor berikut : ' . $this->input->post('phone') . '. Silahkan Login dan gunakan token untuk verifikasi akun.');
        redirect('auth');
        // echo json_encode($response);

        // if ($this->api_whatsapp->wa_notif($msg, $this->input->post('phone'))) {
        // $this->session->set_flashdata('success', 'Berhasil Membuat Akun, silahkan Masuk.');
        // redirect('auth');
        // } else {

        // $this->session->set_flashdata('error', 'Gagal Mengirim Token ke Whatsapp');
        // redirect('auth/register');
        // }

        // Set success flashdata message
        // $response = [
        //   'success' => TRUE,
        //   'msg'     => 'Berhasil Membuat Akun! Anda akan diarahkan ke halaman login.',
        //   'reload' => base_url('auth')
        // ];
      } else {
        // Set error flashdata message
        // $response = [
        //   'success' => FALSE,
        //   'msg'     => 'Gagal Membuat Akun. Terjadi kesalahan pada server. Silakan coba lagi.'
        // ];
        $this->session->set_flashdata('error', 'Silakan lengkapi data perusahaan terlebih dahulu.');
        $this->session->set_flashdata('message_error', 'Silakan lengkapi data perusahaan terlebih dahulu.');
        redirect('auth/register');
      }
    }
    // echo json_encode($response);
  }

  public function register_perusahaan()
  {
    if (!$this->session->userdata('isLogin')) {
      redirect('auth');
    } else if ($this->session->userdata('is_token')) {
      redirect('auth/verifikasi_akun');
    } else if ($this->session->userdata('nama_perusahaan')) {
      redirect('home');
    }
    $data['title'] = 'Register Perusahaan';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_register_progress_perusahaan';
    $this->load->view('pages/auth/index', $data);
  }

  public function process_registrasi_perusahaan()
  {
    $this->form_validation->set_rules('nama_perusahaan', 'Nama Perusahaan', 'required|trim');
    $this->form_validation->set_rules('nama_singkat', 'Nama Singkat', 'required|trim');
    $this->form_validation->set_rules('nama_ppn', 'Nama PPN', 'trim'); // Optional field
    $this->form_validation->set_rules('besaran_ppn', 'Besaran PPN', 'trim|numeric|greater_than_equal_to[1]|less_than_equal_to[100]'); // Optional, numeric, between 1 and 100
    $this->form_validation->set_rules('nomor_rekening', 'Nomor Rekening', 'trim|numeric'); // Optional, numeric
    $this->form_validation->set_rules('nama_bank', 'Nama Bank', 'trim'); // Optional
    $this->form_validation->set_rules('alamat_perusahaan', 'Alamat Perusahaan', 'trim'); // Optional
    $this->form_validation->set_rules('nama_akronim', 'Nama Akronim', 'trim'); // Optional

    // Set custom error messages for the new fields (optional, but good practice)
    $this->form_validation->set_message('greater_than_equal_to', '{field} harus lebih besar atau sama dengan {param}.');
    $this->form_validation->set_message('less_than_equal_to', '{field} harus kurang dari atau sama dengan {param}.');


    if ($this->form_validation->run() == FALSE) {
      // If validation fails, reload the registration form with errors

      // $response = [
      //   'success' => FALSE,
      //   // 'msg'     => 'Gagal Membuat Akun. Mohon periksa kembali input Anda.',
      //   'msg'     => 'Gagal Membuat Akun.' . validation_errors(),
      //   'errors'  => validation_errors() // Capture all validation errors

      // ];


      $this->session->set_flashdata('error', 'Gagal Membuat Akun. Mohon periksa kembali input Anda.');
      redirect('auth/register_perusahaan');
    } else {
      // Validation passed, proceed with registration


      // --- File Upload and Base64 Conversion ---
      $logo_base64 = null; // Initialize to null
      $max_file_size = 2 * 1024 * 1024;

      // Check if a file was uploaded and there are no errors
      if (!empty($_FILES['logo_perusahaan']['name']) && $_FILES['logo_perusahaan']['error'] == UPLOAD_ERR_OK) {
        $file_tmp_name = $_FILES['logo_perusahaan']['tmp_name'];
        $file_type = $_FILES['logo_perusahaan']['type'];
        if ($_FILES['logo_perusahaan']['size'] > $max_file_size) {
          // Error: File size exceeds the limit
          $this->session->set_flashdata('error', 'Ukuran file logo terlalu besar. Maksimal adalah 2MB.');
          redirect('auth/register_perusahaan');
          exit; // Use exit to stop further execution cleanly
        }

        // Read the file content
        $file_content = file_get_contents($file_tmp_name);

        if ($file_content !== FALSE) {
          // Encode to Base64
          $logo_base64 = 'data:' . $file_type . ';base64,' . base64_encode($file_content);
        } else {
          // Handle error if file content could not be read
          // $response = [
          //   'success' => FALSE,
          //   'msg'     => 'Gagal membaca isi file logo. Silakan coba lagi.'
          // ];
          // echo json_encode($response);
          // return; // Stop execution

          $this->session->set_flashdata('error', 'Gagal membaca isi file logo. Silakan coba lagi.');
          redirect('auth/register_perusahaan');
        }
      } elseif (!empty($_FILES['logo_perusahaan']['name']) && $_FILES['logo_perusahaan']['error'] != UPLOAD_ERR_OK) {
        // Handle file upload errors (e.g., file too large)
        // $response = [
        //   'success' => FALSE,
        //   'msg'     => 'Terjadi kesalahan saat mengunggah file logo: ' . $_FILES['logo_perusahaan']['error']
        // ];
        // echo json_encode($response);
        // return; // Stop execution

        $this->session->set_flashdata('error', 'Terjadi kesalahan saat mengunggah file logo: ' . $_FILES['logo_perusahaan']['error']);
        redirect('auth/register_perusahaan');
      }
      // --- End File Upload and Base64 Conversion ---

      $raw_ppn       = $this->input->post('besaran_ppn');
      $ppn_decimal = !empty($raw_ppn) ? (float)$raw_ppn / 100 : NULL;

      $company_data = array(
        'logo' => $logo_base64, // Add the Base64 logo data here
        'nama_perusahaan'   => $this->input->post('nama_perusahaan'),
        'nama_singkat'      => $this->input->post('nama_singkat'),
        'nama_ppn'          => $this->input->post('nama_ppn'),
        'besaran_ppn'       => $ppn_decimal,
        // 'nomor_rekening'    => $this->input->post('nomor_rekening'),
        // 'nama_bank'         => $this->input->post('nama_bank'),
        'alamat_perusahaan' => $this->input->post('alamat_perusahaan'),
        'nama_akronim'      => $this->input->post('nama_akronim'),
        'nama_coa_ppn_keluaran'       => 'PPN KELUARAN',
        'nomor_coa_ppn_keluaran'       => '20301',
        'nama_coa_utang_pph23'       => 'UTANG PPH 23',
        'nomor_coa_utang_pph23'       => '20304',
        'kuota_invoice' => 1000,
        // 'kuota_memo' => 100,
        'kuota_memo' => 0,
        'kuota_pengajuan_biaya' => 1000,
        'kuota_user' => 5,
        'kuota_cabang' => 1,
        // 'generate_sawal'       => '0',
      );


      // var_dump($company_data);
      // Insert user data into the database
      // if ($this->M_login->register_perusahaan($company_data)) {
      $this->session->set_userdata('data_perusahaan', $company_data);
      if (!empty($this->session->userdata('data_perusahaan'))) {
        // Set success flashdata message
        // $response = [
        //   'success' => TRUE,
        //   'msg'     => 'Berhasil Membuat Akun! Anda akan diarahkan ke halaman Register Cabang.',
        //   'reload' => base_url('auth/register_cabang')
        // ];

        $this->session->set_flashdata('success', 'Berhasil Membuat Akun! Anda akan diarahkan ke halaman Register Cabang.');
        redirect('auth/register_cabang');
      } else {
        // Set error flashdata message
        // $response = [
        //   'success' => FALSE,
        //   'msg'     => 'Gagal Membuat Akun. Terjadi kesalahan pada server. Silakan coba lagi.'
        // ];

        $this->session->set_flashdata('error', 'Gagal Membuat Akun. Terjadi kesalahan pada server. Silakan coba lagi.');
        redirect('auth/register_perusahaan');
      }
    }
    // echo json_encode($response);
  }

  public function register_cabang()
  {
    if (!$this->session->userdata('isLogin')) {
      redirect('auth');
    } else if ($this->session->userdata('nama_perusahaan')) {
      redirect('home');
    }

    $company_data_from_session = $this->session->userdata('data_perusahaan');
    // if (empty($company_data_from_session)) {
    //   $this->session->set_flashdata('error', 'Silakan lengkapi data perusahaan terlebih dahulu.');
    //   redirect('auth/register_perusahaan'); // Redirect back to company registration
    // }

    $data['title'] = 'Register Cabang';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_register_progress_cabang';
    $this->load->view('pages/auth/index', $data);
  }

  public function process_registrasi_cabang()
  {
    $company_data_from_session = $this->session->userdata('data_perusahaan');
    if (empty($company_data_from_session)) {
      $this->session->set_flashdata('error', 'Silakan lengkapi data perusahaan terlebih dahulu.');
      redirect('auth/register_perusahaan'); // Redirect back to company registration
    }

    // --- Validation Rules for Branch Data ---
    $this->form_validation->set_rules('nama_cabang', 'Nama Cabang', 'required|trim');
    $this->form_validation->set_rules('alamat_cabang', 'Alamat Cabang', 'required|trim');

    $this->form_validation->set_message('required', '{field} wajib diisi.');

    if ($this->form_validation->run() == FALSE) {
      // If validation fails, reload the registration form with errors
      // $response = [
      //   'success' => FALSE,
      //   'msg'     => 'Gagal Registrasi Cabang. Mohon periksa kembali input Anda. ' . validation_errors(),
      //   'errors'  => validation_errors() // Capture all validation errors
      // ];

      $this->session->set_flashdata('error', 'Gagal Registrasi Cabang. Mohon periksa kembali input Anda. ' . validation_errors());
      redirect('auth/register_cabang');
    } else {

      $company_inserted_id = $this->M_login->register_perusahaan($company_data_from_session);
      if (is_array($company_inserted_id) && isset($company_result['code'])) {
        // Log the detailed error message for yourself (the developer)
        log_message('error', 'Database Error (register_perusahaan): Code ' . $company_result['code'] . ' - ' . $company_result['message']);

        $this->db->trans_rollback(); // Rollback all operations if this fails
        $this->session->set_flashdata('error', 'Gagal mendaftarkan data perusahaan. Silakan coba lagi.');
        redirect('auth/register_cabang');
      } else {
        $branch_data = array(
          'id_perusahaan' => $company_inserted_id, // Get from hidden field
          'nama_cabang'   => $this->input->post('nama_cabang'),
          'alamat_cabang' => $this->input->post('alamat_cabang'),
          'nomor_rekening'    => $this->input->post('nomor_rekening'),
          'nama_bank'         => $this->input->post('nama_bank'),
          'generate_sawal'       => '0',

        );

        $branch_inserted_id = $this->M_login->register_cabang($branch_data);

        // ADD BAGIAN UNTUK USER NON PREMIUM
        $data_bagian = array(
          'id_prsh' => $company_inserted_id, // Get from hidden field
          // 'kode'   => '1',
          'nama' => 'Finance',
          'kode_nama' => 'FIN',
        );
        $this->db->insert('bagian', $data_bagian);
        $bagian_now = $this->db->insert_id();

        if (is_array($branch_inserted_id) && isset($branch_inserted_id['code'])) {
          $this->db->trans_rollback(); // Rollback all operations if this fails
          log_message('error', 'Database Error (register_cabang): Code ' . $branch_inserted_id['code'] . ' - ' . $branch_inserted_id['message']);
          $this->session->set_flashdata('error', 'Gagal mendaftarkan data cabang. Silakan coba lagi.');
          redirect('auth/register_cabang');
        } else {

          $user_data = array(
            'id_cabang' => $branch_inserted_id,
            'bagian' => $bagian_now,
          );
          // Assuming 'users' table is in the default database
          $this->db->where('nip', $this->session->userdata('nip')); // Assuming 'id' is the primary key for users table
          $this->db->update('users', $user_data);

          $user_updated = $this->db->affected_rows() > 0;


          // if ($substr_coa == "1" || $substr_coa == "5" || $substr_coa == "6" || $substr_coa == "7" || $substr_coa == "5" || $substr_coa == "6") {
          //   $posisi = 'AKTIVA';
          // } else {
          //   $posisi = 'PASIVA';
          // }

          // // cek tabel
          // if ($substr_coa == "1" || $substr_coa == "2" || $substr_coa == "3") {
          //   $tabel = "t_coa_sbb";
          // } else if ($substr_coa == "4" || $substr_coa == "5" || $substr_coa == "6" || $substr_coa == "7" || $substr_coa == "8" || $substr_coa == "9") {
          //   $tabel = "t_coalr_sbb";
          // }
          $data_bagian1 = array(
            'no_bb' => '203',
            'nama_perkiraan' => 'PERPAJAKAN',
            'posisi' => 'PASIVA',
            'nominal' => '0',
            'id_cabang' => $branch_inserted_id,
            'id_company' => $company_inserted_id,
          );

          $this->cb->insert('t_coa_bb', $data_bagian1);

          $data_bagian1 = array(
            'no_bb' => '20301',
            'no_sbb' => '20301',
            'nama_perkiraan' => 'PPN KELUARAN',
            'posisi' => 'PASIVA',
            'nominal' => '0',
            'id_cabang' => $branch_inserted_id,
            'id_company' => $company_inserted_id,
          );

          $this->cb->insert('t_coa_sbb', $data_bagian1);


          $data_bagian2 = array(
            'no_bb' => '20304',
            'no_sbb' => '20304',
            'nama_perkiraan' => 'UTANG PPH 23',
            'posisi' => 'PASIVA',
            'nominal' => '0',
            'id_cabang' => $branch_inserted_id,
            'id_company' => $company_inserted_id,
          );

          $this->cb->insert('t_coa_sbb', $data_bagian2);

          // if ($this->M_login->register_perusahaan($company_data)) {

          if ($company_inserted_id && $branch_inserted_id && $user_updated) {
            // Set success flashdata message
            $this->db->select('utility.*');
            $this->db->from('utility');
            $this->db->join($this->cb->database . '.t_cabang', 't_cabang.id_perusahaan = utility.Id');
            $setting = $this->db->where('t_cabang.uid', $branch_inserted_id)->get()->row();
            // var_dump($setting);

            $this->session->set_userdata('kode_cabang', $branch_inserted_id);
            $this->session->set_userdata('user_perusahaan_id', $setting->Id);
            $this->session->set_userdata('icon', $setting->logo);
            $this->session->set_userdata('nama_singkat', $setting->nama_singkat);
            $this->session->set_userdata('nama_perusahaan', $setting->nama_perusahaan);
            $this->session->set_userdata('alamat_perusahaan', $setting->alamat_perusahaan);
            $this->session->set_userdata('nomor_rekening', $setting->nomor_rekening);
            $this->session->set_userdata('nama_ppn', $setting->nama_ppn);
            $this->session->set_userdata('ppn', $setting->besaran_ppn);
            $this->session->set_userdata('nama_akronim', $setting->nama_akronim);
            $is_premium_boolean = (bool)$setting->is_premium;
            $this->session->set_userdata('is_premium', $is_premium_boolean);



            // $response = [
            //   'success' => TRUE,
            //   'msg'     => 'Berhasil Membuat Akun! Anda akan diarahkan ke halaman utama.',
            //   'reload' => base_url('home')
            // ];

            $this->session->set_flashdata('success', 'Berhasil Membuat Akun! Anda akan diarahkan ke halaman utama.' . validation_errors());
            redirect('home');
          } else {
            // Set error flashdata message
            // $response = [
            //   'success' => FALSE,
            //   'msg'     => 'Gagal Membuat Akun. Terjadi kesalahan pada server. Silakan coba lagi.'
            // ];

            $this->session->set_flashdata('error', 'Gagal Membuat Akun. Terjadi kesalahan pada server. Silakan coba lagi.' . validation_errors());
            redirect('auth/register_cabang');
          }
        }
      }
    }
    // echo json_encode($response);
  }

  public function verifikasi_akun()
  {
    $this->db->from('users');
    $this->db->where('id', $this->session->userdata('user_user_id'));
    $data_user = $this->db->get()->row();
    if ($data_user->token == null || $data_user->token == '') {
      $this->session->set_flashdata('success', 'Anda sudah verifikasi.');
      $this->session->unset_userdata('is_token');
      redirect('auth/register_perusahaan');
    } else if (!$this->session->userdata('is_token')) {
      redirect('auth/register_perusahaan');
    }
    // if (!$this->session->userdata('isLogin')) {
    //   redirect('auth');
    // }


    $data['title'] = 'Verifikasi Akun';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_verifikasi_akun';
    $this->load->view('pages/auth/index', $data);
  }

  public function kirim_ulang_token()
  {

    // $user = $this->db->from('users')->where('id', $this->session->userdata('user_user_id'))->get()->row();
    // $msg = "Kode verifikasi Akun *Bariskode* Anda adalah *$user->token*, Gunakan Token Saat Login untuk pertama kali. Jangan bagikan kode ini kepada siapa pun.";

    $this->load->helper('numeric_token'); // Load helper
    $token = null;
    do {
      $token = generate_numeric_token(5);
    } while (empty($token) || $token === '');

    $user = $this->db->from('users')->where('id', $this->session->userdata('user_user_id'))->get()->row();

    // Update the database with the new token
    $this->db->where('id', $this->session->userdata('user_user_id'));
    $this->db->update('users', ['token' => $token]);

    $msg = "Kode verifikasi Akun *Bariskode* Anda adalah *$token*, Gunakan Token Saat Login untuk pertama kali. Jangan bagikan kode ini kepada siapa pun.";

    if ($this->api_whatsapp->wa_notif($msg, $user->phone)) {
      echo json_encode(['success' => true, 'message' => 'Berhasil Mengirim Pesan ke nomor ' . $this->censor_phone_number($user->phone) . '.']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Gagal Mengirip Pesan, silahkan coba lagi.']);
    }
  }

  private function censor_phone_number($phone)
  {
    // Get the total length of the phone number string.
    $length = strlen($phone);

    // If the number is 4 digits or less, don't censor anything.
    if ($length <= 4) {
      return $phone;
    }

    // Extract the last 4 digits.
    $last_four = substr($phone, -4);

    // Create a string of asterisks to censor the front part.
    $censored_part = str_repeat('*', $length - 4);

    // Combine the censored part with the last four digits.
    return $censored_part . $last_four;
  }

  public function cek_token()
  {
    $this->db->from('users');
    $this->db->where('id', $this->session->userdata('user_user_id'));
    $data_user = $this->db->get()->row();

    if ($data_user->token == null || $data_user->token == '') {
      $this->session->set_flashdata('success', 'Anda sudah verifikasi.');
      redirect('auth/register_perusahaan');
    }

    if ($data_user->token == $this->input->post('token')) {
      $edit_data = [
        "token" => null,
      ];
      $this->db->where('id', $this->session->userdata('user_user_id'));
      // $this->db->update('users', $edit_data);

      // Save the access
      if ($this->db->update('users', $edit_data)) {
        $this->session->unset_userdata('is_token');
        // $response = [
        //   'success' => TRUE,
        //   'msg' => 'Login berhasil!',
        //   'reload' => base_url('home')
        // ];
        $this->session->set_flashdata('success', 'Verifikasi successfully!');
        // echo 'Berhasil';
        redirect('auth/register_perusahaan');
      } else {
        // $response = [
        //   'success' => FALSE,
        //   'msg' => 'Failed to update user menu access. Please try again.',
        // ];
        $this->session->set_flashdata('error', 'Failed to update user menu access. Please try again.');
        // echo 'Tidak';
        redirect('auth/verifikasi_akun');
      }
      // redirect('auth');
    } else {
      // $response = [
      //   'success' => FALSE,
      //   'msg' => 'Token Salah. Please try again.',
      // ];
      $this->session->set_flashdata('error', 'Token Salah. Please try again.');
      redirect('auth/verifikasi_akun');
    }
  }

  public function forgot_password()
  {
    if ($this->session->userdata('isLogin')) {
      if (!$this->session->userdata('nama_perusahaan')) {
        redirect('auth/register_perusahaan');
      } else {
        redirect('home');
      }
    }
    $data['title'] = 'Forget Password';
    $data['utility'] = $this->db->get('utility')->row_array();
    $data['pages'] = 'pages/auth/v_forget_password';
    $this->load->view('pages/auth/index', $data);
  }

  public function proses_lupa_password()
  {
    $username = $this->input->post('username');

    $user = $this->M_login->cekPenggunaForget($username);

    if ($user) {

      $new_random_password = $this->generate_random_password(10); // Misalnya 10 karakter
      $hashed_password = password_hash($new_random_password, PASSWORD_DEFAULT);
      $this->db->where('username', $username)->update('users', ['password' => $hashed_password]);

      $msg = "Kata Sandi Akun *Bariskode* Anda yang baru adalah *$new_random_password*. Gunakan kata sandi ini untuk masuk. Kami sarankan Anda segera menggantinya setelah login.";

      $this->api_whatsapp->wa_notif($msg, $user->phone);

      $response = [
        'status' => 'success',
        'message' => 'Akun ditemukan! Kata sandi baru Anda telah dikirimkan ke nomor WhatsApp yang terdaftar.',
      ];
    } else {
      $response = [
        'status' => 'error',
        'message' => 'Akun tidak ditemukan!'
      ];
    }
    echo json_encode($response);
  }

  function generate_random_password(int $length = 12): string
  {
    // Character sets to use:
    // 1. Lowercase letters
    $lower = 'abcdefghijkmnpqrstuvwxyz';
    // 2. Uppercase letters (excluding similar letters like I, L, O)
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    // 3. Digits (excluding 0 and 1)
    $digits = '23456789';
    // 4. Symbols (common, non-problematic symbols)
    $symbols = '!@#$%^&*()-_+={}[]:;<,>.?/~';

    $all_chars = $lower . $upper . $digits . $symbols;
    $password = '';

    // Generate the random password string
    for ($i = 0; $i < $length; $i++) {
      // Select a random character from the combined set
      $password .= $all_chars[random_int(0, strlen($all_chars) - 1)];
    }

    // Shuffle the result to ensure unpredictability, especially if using 
    // guarantee logic (though the loop is usually sufficient for security)
    return str_shuffle($password);
  }
}
