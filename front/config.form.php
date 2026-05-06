<?php
/**
 * Exchange Calendar Integration - front/config.form.php
 */

if (!defined('GLPI_ROOT')) {
    define('GLPI_ROOT', '../../..');
}
include(GLPI_ROOT . "/inc/includes.php");

Session::checkRight('config', UPDATE);

// POST: Ayarlari kaydet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    PluginExchangecalendarintegrationConfig::saveConfig($_POST);
    Session::addMessageAfterRedirect('EWS ayarlari basariyla kaydedildi.', false, INFO);
    Html::back();
    exit;
}

// Sayfa basligi
Html::header(
    'Exchange Calendar Integration',
    $_SERVER['PHP_SELF'],
    'config',
    'PluginExchangecalendarintegrationConfig'
);

$config = new PluginExchangecalendarintegrationConfig();
$config->showFormConfig();

Html::footer();
