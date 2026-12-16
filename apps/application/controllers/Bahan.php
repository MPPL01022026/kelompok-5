<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Bahan extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('logged_in')) {
            redirect('login');
        }
        $this->load->model('Bahan_model');
        $this->load->model('Riwayat_model');
    }

    /**
     * List all bahan
     */
    public function index()
    {
        $data['title'] = 'Data Bahan Makanan';
        $data['active_menu'] = 'bahan';
        $data['bahan'] = $this->Bahan_model->get_all();
        $data['categories'] = $this->Bahan_model->get_categories();
        $data['kode_bahan'] = $this->Bahan_model->generate_kode();
        
        $this->load->view('templates/header', $data);
        $this->load->view('bahan/index', $data);
        $this->load->view('templates/footer', $data);
    }

    /**
     * Add new bahan
     */
    public function tambah()
    {
        $this->form_validation->set_rules('nama_bahan', 'Nama Bahan', 'required|trim');
        $this->form_validation->set_rules('satuan', 'Satuan', 'required|trim');
        $this->form_validation->set_rules('batas_minimum', 'Batas Minimum', 'required|numeric');

        if ($this->form_validation->run() == TRUE) {
            $upload = $this->_upload_gambar();
            if (!$upload['ok']) {
                $this->session->set_flashdata('error', $upload['error']);
                redirect('bahan');
            }

            $data = [
                'kode_bahan'    => $this->input->post('kode_bahan'),
                'nama_bahan'    => $this->input->post('nama_bahan'),
                'gambar'        => $upload['file_name'],
                'kategori_id'   => $this->input->post('kategori_id') ?: null,
                'satuan'        => $this->input->post('satuan'),
                'stok_saat_ini' => $this->input->post('stok_awal') ?: 0,
                'batas_minimum' => $this->input->post('batas_minimum'),
                'harga_satuan'  => $this->input->post('harga_satuan') ?: 0,
                'keterangan'    => $this->input->post('keterangan')
            ];
            
            $id = $this->Bahan_model->insert($data);
            
            if ($id) {
                // Log to riwayat
                $this->Riwayat_model->insert([
                    'tipe'       => 'masuk',
                    'bahan_id'   => $id,
                    'jumlah'     => $data['stok_saat_ini'],
                    'keterangan' => 'Bahan baru ditambahkan: ' . $data['nama_bahan'],
                    'user_id'    => $this->session->userdata('user_id')
                ]);
                
                $this->session->set_flashdata('success', 'Data bahan berhasil ditambahkan!');
            } else {
                if (!empty($upload['file_name'])) {
                    $this->_delete_gambar($upload['file_name']);
                }
                $this->session->set_flashdata('error', 'Gagal menambahkan data bahan!');
            }
        } else {
            $this->session->set_flashdata('error', validation_errors());
        }
        
        redirect('bahan');
    }

    /**
     * Edit bahan
     */
    public function edit($id)
    {
        $bahan = $this->Bahan_model->get_by_id($id);
        if (!$bahan) {
            $this->session->set_flashdata('error', 'Data bahan tidak ditemukan!');
            redirect('bahan');
        }

        $this->form_validation->set_rules('nama_bahan', 'Nama Bahan', 'required|trim');
        $this->form_validation->set_rules('satuan', 'Satuan', 'required|trim');
        $this->form_validation->set_rules('batas_minimum', 'Batas Minimum', 'required|numeric');

        if ($this->form_validation->run() == TRUE) {
            $upload = $this->_upload_gambar();
            if (!$upload['ok']) {
                $this->session->set_flashdata('error', $upload['error']);
                redirect('bahan');
            }

            $data = [
                'nama_bahan'    => $this->input->post('nama_bahan'),
                'kategori_id'   => $this->input->post('kategori_id') ?: null,
                'satuan'        => $this->input->post('satuan'),
                'batas_minimum' => $this->input->post('batas_minimum'),
                'harga_satuan'  => $this->input->post('harga_satuan') ?: 0,
                'keterangan'    => $this->input->post('keterangan')
            ];

            $hapus_gambar = $this->input->post('hapus_gambar') === '1';
            if ($upload['file_name'] !== NULL) {
                $data['gambar'] = $upload['file_name'];
            } elseif ($hapus_gambar) {
                $data['gambar'] = NULL;
            }
            
            $result = $this->Bahan_model->update($id, $data);
            
            if ($result) {
                if (($upload['file_name'] !== NULL || $hapus_gambar) && !empty($bahan->gambar)) {
                    $this->_delete_gambar($bahan->gambar);
                }

                $this->Riwayat_model->insert([
                    'tipe'       => 'edit',
                    'bahan_id'   => $id,
                    'keterangan' => 'Data bahan diperbarui: ' . $data['nama_bahan'],
                    'user_id'    => $this->session->userdata('user_id')
                ]);
                
                $this->session->set_flashdata('success', 'Data bahan berhasil diperbarui!');
            } else {
                if (!empty($upload['file_name'])) {
                    $this->_delete_gambar($upload['file_name']);
                }
                $this->session->set_flashdata('error', 'Gagal memperbarui data bahan!');
            }
        } else {
            $this->session->set_flashdata('error', validation_errors());
        }
        
        redirect('bahan');
    }

    /**
     * Delete bahan
     */
    public function hapus($id)
    {
        $bahan = $this->Bahan_model->get_by_id($id);
        
        if ($bahan) {
            $this->Riwayat_model->insert([
                'tipe'       => 'hapus',
                'bahan_id'   => $id,
                'keterangan' => 'Bahan dihapus: ' . $bahan->nama_bahan,
                'user_id'    => $this->session->userdata('user_id')
            ]);
            
            $this->Bahan_model->delete($id);
            if (!empty($bahan->gambar)) {
                $this->_delete_gambar($bahan->gambar);
            }
            $this->session->set_flashdata('success', 'Data bahan berhasil dihapus!');
        } else {
            $this->session->set_flashdata('error', 'Data bahan tidak ditemukan!');
        }
        
        redirect('bahan');
    }

    /**
     * Get bahan data (AJAX)
     */
    public function get($id)
    {
        $bahan = $this->Bahan_model->get_by_id($id);
        echo json_encode($bahan);
    }

    /**
     * Upload gambar bahan ke assets/uploads/bahan/
     */
    private function _upload_gambar()
    {
        if (empty($_FILES['gambar']['name'])) {
            return ['ok' => TRUE, 'file_name' => NULL];
        }

        $upload_dir = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'bahan' . DIRECTORY_SEPARATOR;
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0755, TRUE);
        }

        $this->load->library('upload', [
            'upload_path'   => $upload_dir,
            'allowed_types' => 'gif|jpg|jpeg|png|webp',
            'max_size'      => 2048,
            'encrypt_name'  => TRUE,
        ]);

        if (!$this->upload->do_upload('gambar')) {
            return ['ok' => FALSE, 'error' => strip_tags($this->upload->display_errors('', ''))];
        }

        return ['ok' => TRUE, 'file_name' => $this->upload->data('file_name')];
    }

    /**
     * Hapus file gambar bahan lama dari disk
     */
    private function _delete_gambar($filename)
    {
        $safe_name = basename((string) $filename);
        if ($safe_name === '') {
            return;
        }
        $path = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'bahan' . DIRECTORY_SEPARATOR . $safe_name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
