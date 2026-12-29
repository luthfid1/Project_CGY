<?php
/**
 * ============================================================================
 * SINGLE ENTRY POINT ROUTER (MVC + SWITCH-CASE)
 * Perumahan Green Hill Taman Si Bolang — Ngamprah, Jawa Barat
 * ============================================================================
 */

require_once __DIR__ . '/Config/App.php';
require_once __DIR__ . '/Config/Database.php';

// Autoload Models & Controllers
spl_autoload_register(function (string $className): void {
    $paths = [
        __DIR__ . '/Models/' . $className . '.php',
        __DIR__ . '/Controllers/' . $className . '.php',
    ];
    foreach ($paths as $file) {
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$page = $_GET['page'] ?? 'home';

// Single Entry Point Switch-Case Router
switch ($page) {
    // ------------------------------------------------------------------
    // 1. GUEST / PUBLIC ROUTES
    // ------------------------------------------------------------------
    case 'home':
        (new HomeController())->index();
        break;

    case 'catalog':
        (new HomeController())->catalog();
        break;

    case 'unit_detail':
        (new HomeController())->unitDetail();
        break;

    case 'calculator':
        (new HomeController())->calculator();
        break;

    // ------------------------------------------------------------------
    // 2. AUTHENTICATION ROUTES
    // ------------------------------------------------------------------
    case 'login':
        (new AuthController())->showLogin();
        break;

    case 'login_submit':
        (new AuthController())->handleLogin();
        break;

    case 'register':
        (new AuthController())->showRegister();
        break;

    case 'register_submit':
        (new AuthController())->handleRegister();
        break;

    case 'logout':
        (new AuthController())->logout();
        break;

    // ------------------------------------------------------------------
    // 3. CALON PEMBELI (CUSTOMER) ROUTES
    // ------------------------------------------------------------------
    case 'customer_dashboard':
        (new CustomerController())->dashboard();
        break;

    case 'customer_bookings':
        (new CustomerController())->bookings();
        break;

    case 'booking_create':
        (new CustomerController())->createBooking();
        break;

    case 'booking_upload_proof':
        (new CustomerController())->uploadPaymentProof();
        break;

    case 'tx_upload_proof':
        (new CustomerController())->uploadTxProof();
        break;

    case 'booking_cancel':
        (new CustomerController())->cancelBooking();
        break;

    case 'customer_documents':
        (new CustomerController())->documents();
        break;

    case 'document_upload':
        (new CustomerController())->uploadDocument();
        break;

    case 'customer_surveys':
        (new CustomerController())->surveys();
        break;

    case 'survey_create':
        (new CustomerController())->createSurvey();
        break;

    case 'customer_wishlist':
        (new CustomerController())->wishlist();
        break;

    case 'wishlist_toggle':
        (new CustomerController())->toggleWishlist();
        break;

    case 'customer_profile':
        (new CustomerController())->profile();
        break;

    case 'profile_update':
        (new CustomerController())->updateProfile();
        break;

    // ------------------------------------------------------------------
    // 4. SALES / AGENT PROPERTI ROUTES
    // ------------------------------------------------------------------
    case 'sales_dashboard':
        (new SalesController())->dashboard();
        break;

    case 'sales_bookings':
        (new SalesController())->bookings();
        break;

    case 'sales_booking_detail':
        (new SalesController())->bookingDetail();
        break;

    case 'sales_verify_booking':
        (new SalesController())->verifyBooking();
        break;

    case 'sales_update_pipeline':
        (new SalesController())->updatePipeline();
        break;

    case 'sales_add_note':
        (new SalesController())->addNote();
        break;

    case 'sales_review_doc':
        (new SalesController())->reviewDocument();
        break;

    case 'sales_surveys':
        (new SalesController())->surveys();
        break;

    case 'sales_update_survey':
        (new SalesController())->updateSurveyStatus();
        break;

    // ------------------------------------------------------------------
    // 5. ADMIN / DEVELOPER ROUTES
    // ------------------------------------------------------------------
    case 'admin_dashboard':
        (new AdminController())->dashboard();
        break;

    case 'admin_clusters':
        (new AdminController())->clusters();
        break;

    case 'admin_cluster_save':
        (new AdminController())->saveCluster();
        break;

    case 'admin_cluster_delete':
        (new AdminController())->deleteCluster();
        break;

    case 'admin_units':
        (new AdminController())->units();
        break;

    case 'admin_unit_save':
        (new AdminController())->saveUnit();
        break;

    case 'admin_unit_delete':
        (new AdminController())->deleteUnit();
        break;

    case 'admin_bookings':
        (new AdminController())->bookings();
        break;

    case 'admin_booking_cancel':
        (new AdminController())->cancelBooking();
        break;

    case 'admin_release_expired':
        (new AdminController())->releaseExpired();
        break;

    case 'admin_transactions':
        (new AdminController())->transactions();
        break;

    case 'admin_tx_verify':
        (new AdminController())->verifyTransaction();
        break;

    case 'admin_surveys':
        (new AdminController())->surveys();
        break;

    case 'admin_leads':
        (new AdminController())->leads();
        break;

    case 'admin_lead_reassign':
        (new AdminController())->reassignLead();
        break;

    case 'admin_users':
        (new AdminController())->users();
        break;

    case 'admin_staff_create':
        (new AdminController())->createStaff();
        break;

    case 'admin_user_toggle':
        (new AdminController())->toggleUserActive();
        break;

    case 'admin_settings':
        (new AdminController())->settings();
        break;

    case 'admin_settings_save':
        (new AdminController())->saveSettings();
        break;

    // ------------------------------------------------------------------
    // FALLBACK 404
    // ------------------------------------------------------------------
    default:
        (new HomeController())->notFound();
        break;
}
