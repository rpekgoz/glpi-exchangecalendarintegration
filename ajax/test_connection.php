<?php
/**
 * Exchange Calendar Integration - ajax/test_connection.php
 * Sadece JSON doner, tum ciktulari engeller
 */

// En basta baslat - hicbir cikti olmasin
ob_start();

if (!defined('GLPI_ROOT')) {
    define('GLPI_ROOT', '../../..');
}
define('GLPI_AJAX', 1);

include(GLPI_ROOT . "/inc/includes.php");

// Includes'dan gelen tum ciktulari temizle
ob_clean();

// Oturum kontrolu
if (!isset($_SESSION['glpiID']) || empty($_SESSION['glpiID'])) {
    ob_end_clean();
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Oturum bulunamadi. Lutfen tekrar giris yapin.']);
    exit;
}

$response = ['success' => false, 'message' => ''];

try {
    $my_id = (int) $_SESSION['glpiID'];
    $email = UserEmail::getDefaultForUser($my_id);

    if (empty($email)) {
        $response['message'] = 'Hesabiniza bagli e-posta adresi bulunamadi. Lutfen GLPI profilinizde e-posta tanimlayin.';
    } else {
        $ews = new PluginExchangecalendarintegrationEws();
        $response = $ews->testConnection($email);
    }
} catch (\Throwable $e) {
    $response['success'] = false;
    $response['message'] = 'Hata: ' . $e->getMessage();
}

// Tum ciktulari temizle, sadece JSON
ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($response);
exit;
