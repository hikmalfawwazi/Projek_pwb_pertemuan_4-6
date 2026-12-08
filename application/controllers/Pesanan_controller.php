<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pesanan_controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('keranjang_model');
        $this->load->model('keranjang_produk_model');
        $this->load->model('produk_model');
        $this->load->model('produk_gambar_model');
        $this->load->model('pesanan_model');
        $this->load->model('pesanan_produk_model');
        $this->load->model('pembayaran_model');
        if (!$this->session->has_userdata('pelanggan_login')) {
            redirect('login');
            die;
        }
    }

    // Histori pesanan: setiap pesanan ditampilkan terpisah berdasarkan id_pesanan
    public function index()
    {
        // ambil id pelanggan dari session
        $pelanggan_id = $this->session->userdata('id');
        // cek apakah ada pesanan yang sudah dibuat oleh pelanggan tersebut
        $pesanan = $this->pesanan_model->get_by_pelanggan($pelanggan_id);
        if (!$pesanan) {
            $this->session->set_flashdata('message', '<div class="alert alert-info">Anda belum memiliki pesanan.</div>');
            redirect('keranjang');
            return;
        }

        $data['pesanan'] = [];
        foreach ($pesanan as $item) {
            $id_pesanan = $item['id_pesanan'];
            $pesanan_produk = $this->pesanan_produk_model->get_by_id_pesanan($id_pesanan);
            $produk_data = [];
            foreach ($pesanan_produk as $produk_item) {
                $produk = $this->produk_model->get_by_id($produk_item['produk_id']);
                if ($produk) {
                    // ambil gambar produk
                    $gambar_produk = $this->produk_gambar_model->get_by_produk_id($produk_item['produk_id']);
                    $produk_item['harga'] = $produk['harga'];
                    $produk_item['nama_produk'] = $produk['nama'];
                    $produk_item['gambar'] = !empty($gambar_produk)
                        ? base_url('uploads/produk/' . $gambar_produk[0]['nama_gambar'])
                        : null;
                    $produk_data[] = $produk_item;
                }
            }
            // simpan produk milik pesanan ini saja (terpisah per id_pesanan)
            $item['produk'] = $produk_data;
            // status pembayaran untuk tombol Bayar Pesanan / Sudah Bayar
            $pembayaran = $this->pembayaran_model->get_by_pesanan($id_pesanan);
            $item['status_pembayaran'] = $pembayaran ? $pembayaran['status'] : null;
            $data['pesanan'][] = $item;
        }

        $this->load->view('ecom/template/header');
        $this->load->view('ecom/pesanan', $data);
        $this->load->view('ecom/template/footer');
    }

    public function tambah_pesanan()
    {
        $pelanggan_id = $this->session->userdata('id');
        $id_keranjang = $this->input->post('keranjang_id');

        // cek apakah ada id keranjang di table keranjang dan apakah id keranjang tersebut milik pelanggan yang login
        $keranjang = $this->keranjang_model->getKeranjangByIdAndPelanggan($id_keranjang, $pelanggan_id);
        if (!$keranjang) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Keranjang tidak ditemukan.</div>');
            redirect('keranjang');
            return;
        }

        // jika ada, ambil semua data keranjang produk berdasarkan id keranjang
        $keranjang_produk = $this->keranjang_produk_model->get_by_keranjang($id_keranjang);
        if (empty($keranjang_produk)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Keranjang masih kosong.</div>');
            redirect('keranjang');
            return;
        }

        // cek stok SEMUA produk dulu sebelum pesanan dibuat,
        // supaya tidak ada pesanan setengah jadi jika stok kurang
        foreach ($keranjang_produk as $item) {
            $produk = $this->produk_model->get_by_id($item['produk_id']);
            if (!$produk || ($produk['stok'] - $item['jumlah']) < 0) {
                $nama = $produk ? htmlspecialchars($produk['nama']) : 'Produk';
                $this->session->set_flashdata('message', '<div class="alert alert-danger">Stok produk tidak cukup: ' . $nama . '.</div>');
                redirect('keranjang');
                return;
            }
        }

        // semua proses simpan dibungkus transaksi database
        $this->db->trans_start();

        // input data pesanan
        $data_pesanan = [
            'pelanggan_id'    => $pelanggan_id,
            'tanggal_pesanan' => date('Y-m-d H:i:s'),
            'total_pesanan'   => $keranjang['total'],
        ];
        $id_pesanan = $this->pesanan_model->tambah($data_pesanan);

        if ($id_pesanan) {
            foreach ($keranjang_produk as $item) {
                // data produk: pesanan_id, produk_id dan jumlah
                $data_produk = [
                    'pesanan_id' => $id_pesanan,
                    'produk_id'  => $item['produk_id'],
                    'jumlah'     => $item['jumlah'],
                ];
                // input data pesanan produk
                $this->pesanan_produk_model->tambah($data_produk);

                // update stok produk
                $produk = $this->produk_model->get_by_id($item['produk_id']);
                $stok_baru = $produk['stok'] - $item['jumlah'];
                $this->produk_model->ubah(['stok' => $stok_baru], $item['produk_id']);
            }

            // hapus keranjang produk lalu hapus keranjang
            $this->keranjang_produk_model->hapus_by_keranjang($id_keranjang);
            $this->keranjang_model->hapus($id_keranjang);
        }

        $this->db->trans_complete();

        if (!$id_pesanan || $this->db->trans_status() === FALSE) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Gagal menambahkan pesanan.</div>');
            redirect('keranjang');
            return;
        }

        $this->session->set_flashdata('message', '<div class="alert alert-success">Pesanan berhasil dibuat.</div>');
        redirect('pesanan');
    }
}
