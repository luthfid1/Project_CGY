<?php
/**
 * HomeController — Guest Area: Landing Page, Katalog, Detail Unit, Kalkulator KPR
 */
class HomeController extends BaseController
{
    public function index(): void
    {
        $clusterModel = new ClusterModel();
        $unitModel = new UnitModel();
        $settingModel = new SettingModel();

        $clusters = $clusterModel->getAll(true);
        $featuredUnits = $unitModel->getFeatured(6);
        $stats = $unitModel->getStats();
        $faqs = $settingModel->getFaqs(true);
        $wishlistIds = [];

        if (has_role('customer') && !empty($_SESSION['user']['customer_id'])) {
            $wishlistIds = (new WishlistModel())->getUnitIds((int)$_SESSION['user']['customer_id']);
        }

        $this->render('home/index', [
            'pageTitle'     => APP_NAME . ' — ' . APP_TAGLINE,
            'activeNav'     => 'home',
            'clusters'      => $clusters,
            'featuredUnits' => $featuredUnits,
            'stats'         => $stats,
            'faqs'          => $faqs,
            'wishlistIds'   => $wishlistIds,
        ]);
    }

    public function catalog(): void
    {
        $clusterModel = new ClusterModel();
        $unitModel = new UnitModel();

        $filters = [
            'cluster_id'  => $_GET['cluster_id'] ?? '',
            'tipe_rumah'  => $_GET['tipe_rumah'] ?? '',
            'status'      => $_GET['status'] ?? '',
            'harga_min'   => $_GET['harga_min'] ?? '',
            'harga_max'   => $_GET['harga_max'] ?? '',
            'lt_min'      => $_GET['lt_min'] ?? '',
            'lb_min'      => $_GET['lb_min'] ?? '',
            'kamar_tidur' => $_GET['kamar_tidur'] ?? '',
            'q'           => $_GET['q'] ?? '',
        ];
        $sort = $_GET['sort'] ?? 'terbaru';

        $units = $unitModel->getFiltered($filters, $sort);
        $clusters = $clusterModel->getAll(true);
        $types = $unitModel->getDistinctTypes();
        $wishlistIds = [];

        if (has_role('customer') && !empty($_SESSION['user']['customer_id'])) {
            $wishlistIds = (new WishlistModel())->getUnitIds((int)$_SESSION['user']['customer_id']);
        }

        $this->render('home/catalog', [
            'pageTitle'   => 'Katalog Unit Rumah — ' . APP_NAME,
            'activeNav'   => 'catalog',
            'units'       => $units,
            'clusters'    => $clusters,
            'types'       => $types,
            'filters'     => $filters,
            'sort'        => $sort,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function unitDetail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $unitModel = new UnitModel();
        $unit = $unitModel->findById($id);

        if (!$unit || $unit['status'] === 'nonaktif') {
            http_response_code(404);
            $this->render('errors/404', ['pageTitle' => 'Unit Tidak Ditemukan']);
            return;
        }

        $isWishlisted = false;
        if (has_role('customer') && !empty($_SESSION['user']['customer_id'])) {
            $ids = (new WishlistModel())->getUnitIds((int)$_SESSION['user']['customer_id']);
            $isWishlisted = in_array((int)$unit['id'], $ids, true);
        }

        $defaultBunga = (float)($this->settings['default_kpr_interest'] ?? 6.75);
        $defaultTenor = (int)($this->settings['default_kpr_tenor'] ?? 15);
        $breakdown = calculate_kpr_breakdown(
            (float)$unit['harga'],
            (float)$unit['min_dp_percent'],
            $defaultTenor,
            $defaultBunga,
            (float)$unit['booking_fee'],
            $this->settings
        );

        $similar = array_filter(
            $unitModel->getFiltered(['cluster_id' => $unit['cluster_id']], 'termurah'),
            fn($u) => (int)$u['id'] !== (int)$unit['id']
        );

        $this->render('home/unit_detail', [
            'pageTitle'    => $unit['tipe_rumah'] . ' (' . $unit['kode_unit'] . ') — ' . APP_NAME,
            'activeNav'    => 'catalog',
            'unit'         => $unit,
            'isWishlisted' => $isWishlisted,
            'breakdown'    => $breakdown,
            'similarUnits' => array_slice(array_values($similar), 0, 3),
        ]);
    }

    public function calculator(): void
    {
        $units = (new UnitModel())->getFiltered([], 'termurah');
        $selectedId = (int)($_GET['unit_id'] ?? 0);
        $selectedUnit = null;
        if ($selectedId > 0) {
            foreach ($units as $u) {
                if ((int)$u['id'] === $selectedId) {
                    $selectedUnit = $u;
                    break;
                }
            }
        }
        if (!$selectedUnit && !empty($units)) {
            $selectedUnit = $units[0];
        }

        $this->render('home/calculator', [
            'pageTitle'    => 'Kalkulator Simulasi KPR Realistis — ' . APP_NAME,
            'activeNav'    => 'calculator',
            'units'        => $units,
            'selectedUnit' => $selectedUnit,
        ]);
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->render('errors/404', ['pageTitle' => 'Halaman Tidak Ditemukan']);
    }
}
