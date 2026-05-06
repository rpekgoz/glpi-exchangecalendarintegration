<?php
/**
 * Exchange Calendar Integration — ajax/get_glpi_events.php
 * GLPI planning etkinliklerini FullCalendar JSON formatinda dondur
 */

ob_start();

if (!defined('GLPI_ROOT')) {
    define('GLPI_ROOT', '../../..');
}
define('GLPI_AJAX', 1);

include(GLPI_ROOT . "/inc/includes.php");

Session::checkLoginUser();

$output = ob_get_clean();

header('Content-Type: application/json; charset=UTF-8');

set_error_handler(function ($errno, $errstr) {
    echo json_encode(['error' => "PHP Error [{$errno}]: {$errstr}"]);
    exit;
});
set_exception_handler(function (\Throwable $e) {
    http_response_code(500);
    $detail = $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
    echo json_encode(['error' => $detail]);
    exit;
});

// Sinif autoloader fallback
if (!class_exists('PluginExchangecalendarintegrationPlanningHelper')) {
    $f = dirname(__DIR__) . '/inc/planning_helper.class.php';
    if (file_exists($f)) require_once $f;
}
if (!class_exists('PluginExchangecalendarintegrationConfig')) {
    $f = dirname(__DIR__) . '/inc/config.class.php';
    if (file_exists($f)) require_once $f;
}

try {
    // ISO 8601 -> MySQL datetime
    $norm = function (string $d): string {
        return preg_replace(['/T/', '/Z$/'], [' ', ''], trim($d));
    };

    $start = $norm($_GET['start'] ?? '');
    $end   = $norm($_GET['end']   ?? '');

    if (!$start || !$end) {
        echo json_encode([]);
        exit;
    }

    // Kullanici filtresi
    $user_ids = [];
    if (!empty($_GET['user_ids'])) {
        $raw      = array_map('intval', explode(',', $_GET['user_ids']));
        $allowed  = PluginExchangecalendarintegrationPlanningHelper::getAllowedUserIds();
        $user_ids = array_values(array_intersect($raw, $allowed));
    }

    // Kullanici yoksa mevcut oturumu kullan
    if (empty($user_ids)) {
        $myId = (int) Session::getLoginUserID();
        if ($myId > 0) $user_ids = [$myId];
    }

    if (empty($user_ids)) {
        echo json_encode([]);
        exit;
    }

    $events = PluginExchangecalendarintegrationPlanningHelper::getGlpiEvents($start, $end, $user_ids);
    echo json_encode($events);

} catch (\Throwable $e) {
    http_response_code(500);
    $detail = $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
    echo json_encode(['error' => $detail]);
}
