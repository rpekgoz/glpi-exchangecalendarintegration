<?php
/**
 * Exchange Calendar Integration — ajax/get_ews_events.php
 * EWS etkinliklerini FullCalendar JSON formatında döndür
 *
 * @author  Raşit PEKGÖZ
 * @license GPLv2+
 */

ob_start();

// GLPI_ROOT zaten tanımlı olabilir (Symfony routing)
if (!defined('GLPI_ROOT')) {
    define('GLPI_ROOT', '../../..');
}
define('GLPI_AJAX', 1);

include(GLPI_ROOT . "/inc/includes.php");

// Kimlik doğrulama zorunlu
Session::checkLoginUser();

$output = ob_get_clean();

// Sinif autoloader fallback - GLPI bazen plugin siniflari otomatik yuklemez
if (!class_exists('PluginExchangecalendarintegrationPlanningHelper')) {
    $class_file = dirname(__DIR__) . '/inc/planning_helper.class.php';
    if (file_exists($class_file)) {
        require_once $class_file;
    }
}
if (!class_exists('PluginExchangecalendarintegrationEws')) {
    $ews_file = dirname(__DIR__) . '/inc/ews.class.php';
    if (file_exists($ews_file)) {
        require_once $ews_file;
    }
}
if (!class_exists('PluginExchangecalendarintegrationConfig')) {
    $cfg_file = dirname(__DIR__) . '/inc/config.class.php';
    if (file_exists($cfg_file)) {
        require_once $cfg_file;
    }
}


header('Content-Type: application/json; charset=UTF-8');

// Hata handler — JSON döndür
set_error_handler(function ($errno, $errstr) {
    echo json_encode(['error' => "PHP Error: {$errstr}"]);
    exit;
});
set_exception_handler(function (\Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
});

try {
    $start = $_GET['start'] ?? null;
    $end   = $_GET['end']   ?? null;

    if (!$start || !$end) {
        echo json_encode([]);
        exit;
    }

    // Kullanıcı ID listesi: CSV parametre veya RBAC'tan al
    $user_ids = [];
    if (!empty($_GET['user_ids'])) {
        $raw      = array_map('intval', explode(',', $_GET['user_ids']));
        $allowed  = PluginExchangecalendarintegrationPlanningHelper::getAllowedUserIds();
        $user_ids = array_values(array_intersect($raw, $allowed));
    }
    if (empty($user_ids)) {
        $user_ids = PluginExchangecalendarintegrationPlanningHelper::getAllowedUserIds();
    }

    $ews = new PluginExchangecalendarintegrationEws();

    if (!$ews->isConfigured()) {
        echo json_encode(['warning' => 'EWS yapılandırılmamış. Lütfen plugin ayarlarını yapın.']);
        exit;
    }

    // Tarih aralığını güvenli sınırlara kırp
    [$start, $end] = $ews->clampDateRange($start, $end);

    $allEvents = [];

    foreach ($user_ids as $uid) {
        $email = UserEmail::getDefaultForUser((int) $uid);
        if (empty($email)) {
            continue;
        }

        try {
            $events    = $ews->getEvents($email, $start, $end);
            // Kullanıcı bilgisini event'e ekle (sol panel renk eşleştirmesi için)
            foreach ($events as &$ev) {
                $ev['resourceId'] = $uid;
            }
            unset($ev);
            $allEvents = array_merge($allEvents, $events);
        } catch (\Exception $e) {
            // Tek kullanıcı hatası tüm isteği durdurmasın, logla ve devam et
            Toolbox::logError('[ExchangeCalendarIntegration] EWS Error for user ' . $uid . ': ' . $e->getMessage());
        }
    }

    echo json_encode($allEvents);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Sunucu hatası: ' . $e->getMessage()]);
}
