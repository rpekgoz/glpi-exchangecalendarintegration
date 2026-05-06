<?php
/**
 * Exchange Calendar Integration — setup.php
 * Plugin kaydı, versiyon, menü ve hook tanımları
 *
 * @author  Raşit PEKGÖZ
 * @license GPLv2+
 */

define('PLUGIN_EXCHANGECALENDARINTEGRATION_VERSION', '2.0.0');

// ---------------------------------------------------------------------------
// Init
// ---------------------------------------------------------------------------
function plugin_init_exchangecalendarintegration(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['exchangecalendarintegration'] = true;

    // Konfigürasyon sayfası (Setup → Plugins)
    $PLUGIN_HOOKS['config_page']['exchangecalendarintegration'] = 'front/config.form.php';

    // Sınıf kayıtları
    Plugin::registerClass('PluginExchangecalendarintegrationConfig');
    Plugin::registerClass('PluginExchangecalendarintegrationEws');
    Plugin::registerClass('PluginExchangecalendarintegrationPlanningHelper');

    // Statik JS — sadece Planning sayfasına tab enjekte eder
    // NOT: Saf .js dosyası — PHP/HTML içermez, GLPI 10 Symfony routing ile uyumlu
    $PLUGIN_HOOKS['add_javascript']['exchangecalendarintegration'] = [
        'js/planning_tabs.js',
    ];

    // CSS
    $PLUGIN_HOOKS['add_css']['exchangecalendarintegration'] = [
        'css/planning.css',
    ];
}

// ---------------------------------------------------------------------------
// Versiyon bilgisi
// ---------------------------------------------------------------------------
function plugin_version_exchangecalendarintegration(): array
{
    return [
        'name'         => 'Exchange Calendar Integration',
        'version'      => PLUGIN_EXCHANGECALENDARINTEGRATION_VERSION,
        'author'       => 'Raşit PEKGÖZ',
        'license'      => 'GPLv2+',
        'homepage'     => 'https://github.com/rpekgoz/glpi-exchangecalendarintegration',
        'requirements' => [
            'glpi' => ['min' => '10.0.0'],
            'php'  => ['min' => '8.0.0'],
        ],
    ];
}

// ---------------------------------------------------------------------------
// Ön koşul kontrolü
// ---------------------------------------------------------------------------
function plugin_exchangecalendarintegration_check_prerequisites(): bool
{
    if (version_compare(GLPI_VERSION, '10.0.0', '<')) {
        echo 'Exchange Calendar Integration requires GLPI >= 10.0.0';
        return false;
    }

    if (!extension_loaded('curl')) {
        echo 'Exchange Calendar Integration requires PHP cURL extension';
        return false;
    }

    if (!extension_loaded('openssl')) {
        echo 'Exchange Calendar Integration requires PHP OpenSSL extension';
        return false;
    }

    return true;
}

// ---------------------------------------------------------------------------
// Konfigürasyon kontrolü
// ---------------------------------------------------------------------------
function plugin_exchangecalendarintegration_check_config(): bool
{
    return true;
}
