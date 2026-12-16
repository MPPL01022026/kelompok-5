<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('logged_in')) {
            redirect('login');
        }
        $this->load->model('Bahan_model');
        $this->load->model('Stok_masuk_model');
        $this->load->model('Stok_keluar_model');
        $this->load->model('Riwayat_model');
    }

    /**
     * Dashboard page
     */
    public function index()
    {
        $data['title'] = 'Dashboard';
        $data['active_menu'] = 'dashboard';
        
        // Statistics
        $data['total_bahan'] = $this->Bahan_model->count_all();
        $data['low_stock'] = $this->Bahan_model->get_low_stock();
        $data['low_stock_count'] = count($data['low_stock']);
        $data['stok_masuk_today'] = $this->Stok_masuk_model->count_today();
        $data['stok_keluar_today'] = $this->Stok_keluar_model->count_today();
        $data['total_value'] = $this->Bahan_model->get_total_value();
        
        // Recent activities
        $data['recent_activities'] = $this->Riwayat_model->get_all(10);
        
        // All bahan for digital twin visualization
        $data['all_bahan'] = $this->Bahan_model->get_all();

        // Stock depletion prediction based on last 7 days usage
        $data['stock_predictions'] = $this->_build_stock_predictions($data['all_bahan'], 7);
        
        $this->load->view('templates/header', $data);
        $this->load->view('dashboard/index', $data);
        $this->load->view('templates/footer', $data);
    }

    /**
     * Build stock depletion prediction data for each bahan over N days
     */
    private function _build_stock_predictions($all_bahan, $days = 7)
    {
        $usage_map = $this->Stok_keluar_model->get_usage_summary_by_days($days);
        $bulan_id = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $predictions = [];
        foreach ($all_bahan as $bahan) {
            $stok = (float) $bahan->stok_saat_ini;
            $total_keluar = isset($usage_map[$bahan->id]) ? (float) $usage_map[$bahan->id]->total_keluar : 0.0;
            $avg_daily = $total_keluar > 0 ? ($total_keluar / $days) : 0.0;

            if ($stok <= 0) {
                $sisa_hari = 0.0;
                $status = 'habis';
                $estimasi_tanggal = 'Sudah Habis';
                $sort_priority = 0;
            } elseif ($avg_daily > 0) {
                $sisa_hari = round($stok / $avg_daily, 1);
                $offset_days = (int) round($sisa_hari);
                $target_ts = strtotime('+' . $offset_days . ' days');
                $estimasi_tanggal = date('j', $target_ts) . ' ' . $bulan_id[(int) date('n', $target_ts)] . ' ' . date('Y', $target_ts);

                if ($sisa_hari <= 2) {
                    $status = 'kritis';
                } elseif ($sisa_hari <= 5) {
                    $status = 'waspada';
                } else {
                    $status = 'aman';
                }
                $sort_priority = 1;
            } else {
                $sisa_hari = null;
                $status = 'no_data';
                $estimasi_tanggal = 'Belum ada pemakaian';
                $sort_priority = 2;
            }

            $predictions[] = (object) [
                'id'               => $bahan->id,
                'nama_bahan'       => $bahan->nama_bahan,
                'satuan'           => $bahan->satuan,
                'stok_saat_ini'    => $stok,
                'total_keluar_7d'  => $total_keluar,
                'avg_daily'        => $avg_daily,
                'sisa_hari'        => $sisa_hari,
                'estimasi_tanggal' => $estimasi_tanggal,
                'status'           => $status,
                'sort_priority'    => $sort_priority,
            ];
        }

        usort($predictions, function ($a, $b) {
            if ($a->sort_priority !== $b->sort_priority) {
                return $a->sort_priority <=> $b->sort_priority;
            }
            if ($a->sisa_hari !== null && $b->sisa_hari !== null && $a->sisa_hari != $b->sisa_hari) {
                return $a->sisa_hari <=> $b->sisa_hari;
            }
            return strcmp($a->nama_bahan, $b->nama_bahan);
        });

        return $predictions;
    }

    /**
     * API: Get dashboard stats (for AJAX refresh)
     */
    public function get_stats()
    {
        $stats = [
            'total_bahan' => $this->Bahan_model->count_all(),
            'low_stock_count' => count($this->Bahan_model->get_low_stock()),
            'stok_masuk_today' => $this->Stok_masuk_model->count_today(),
            'stok_keluar_today' => $this->Stok_keluar_model->count_today(),
            'total_value' => $this->Bahan_model->get_total_value()
        ];
        
        echo json_encode($stats);
    }
}
