<?php
/**
 * Exchange Calendar Integration — hook.php
 * DB kurulum ve kaldırma işlemleri
 *
 * @author  Raşit PEKGÖZ
 * @license GPLv2+
 */

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

// ---------------------------------------------------------------------------
// Kurulum
// ---------------------------------------------------------------------------
function plugin_exchangecalendarintegration_install(): bool
{
    global $DB;

    $table = 'glpi_plugin_exchangecalendarintegration_configs';

    if (!$DB->tableExists($table)) {
        $query = "CREATE TABLE `{$table}` (
            `id`               INT(11)       NOT NULL AUTO_INCREMENT,
            `ews_url`          VARCHAR(500)  NOT NULL DEFAULT '',
            `ews_username`     VARCHAR(255)  NOT NULL DEFAULT '',
            `ews_password_enc` TEXT                   DEFAULT NULL,
            `ews_domain`       VARCHAR(255)  NOT NULL DEFAULT '',
            `timezone`         VARCHAR(100)  NOT NULL DEFAULT 'Europe/Istanbul',
            `ssl_verify`       TINYINT(1)    NOT NULL DEFAULT 0,
            `date_mod`         DATETIME               DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $DB->doQuery($query) or die('DB Error (create): ' . $DB->error());

        // Tek satır: boş config
        $DB->doQuery("INSERT INTO `{$table}` (`id`) VALUES (1)")
            or die('DB Error (insert): ' . $DB->error());
    }

    return true;
}

// ---------------------------------------------------------------------------
// Kaldırma
// ---------------------------------------------------------------------------
function plugin_exchangecalendarintegration_uninstall(): bool
{
    global $DB;

    $table = 'glpi_plugin_exchangecalendarintegration_configs';

    if ($DB->tableExists($table)) {
        $DB->doQuery("DROP TABLE `{$table}`");
    }

    return true;
}
