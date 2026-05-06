<?php
/**
 * Exchange Calendar Integration — ajax/get_users.php
 * RBAC tabanlı kullanıcı listesi döndürür (dropdown için)
 *
 * @author  Raşit PEKGÖZ
 * @license GPLv2+
 */

ob_start();

if (!defined('GLPI_ROOT')) {
    define('GLPI_ROOT', '../../..');
}
define('GLPI_AJAX', 1);

include(GLPI_ROOT . "/inc/includes.php");

// Sınıfı güvenli şekilde yükle (autoloader çalışmıyorsa fallback)
if (!class_exists('PluginExchangecalendarintegrationPlanningHelper')) {
    $class_file = dirname(__DIR__) . '/inc/planning_helper.class.php';
    if (file_exists($class_file)) {
        require_once $class_file;
    }
}

// Kimlik doğrulama zorunlu
Session::checkLoginUser();

$output = ob_get_clean();

header('Content-Type: application/json; charset=UTF-8');

set_exception_handler(function (\Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
});

try {
    if (!class_exists('PluginExchangecalendarintegrationPlanningHelper')) {
        throw new \RuntimeException('PlanningHelper sınıfı yüklenemedi.');
    }
    $users = PluginExchangecalendarintegrationPlanningHelper::getAllowedUsers();
    echo json_encode($users);
} catch (\Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
