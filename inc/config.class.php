<?php
/**
 * Exchange Calendar Integration - inc/config.class.php
 */

class PluginExchangecalendarintegrationConfig extends CommonDBTM
{
    const TABLE = 'glpi_plugin_exchangecalendarintegration_configs';
    const CONFIG_ID = 1;

    private static function encryptPassword(string $password): string
    {
        if (empty($password)) return '';
        return base64_encode($password);
    }

    private static function decryptPassword(string $encoded): string
    {
        if (empty($encoded)) return '';
        return base64_decode($encoded);
    }

    public static function getConfig(): array
    {
        global $DB;
        $result = $DB->request([
            'FROM'  => self::TABLE,
            'WHERE' => ['id' => self::CONFIG_ID],
            'LIMIT' => 1,
        ]);
        $row = $result->current();
        if (!$row) {
            return self::defaultConfig();
        }
        $row['ews_password'] = self::decryptPassword($row['ews_password_enc'] ?? '');
        return $row;
    }

    public static function saveConfig(array $input): bool
    {
        global $DB;
        $data = [
            'ews_url'      => trim($input['ews_url']      ?? ''),
            'ews_username' => trim($input['ews_username'] ?? ''),
            'ews_domain'   => trim($input['ews_domain']   ?? ''),
            'timezone'     => trim($input['timezone']     ?? 'Europe/Istanbul'),
            'ssl_verify'   => (int) ($input['ssl_verify'] ?? 0),
            'date_mod'     => date('Y-m-d H:i:s'),
        ];
        $new_password = $input['ews_password'] ?? '';
        if (!empty($new_password)) {
            $data['ews_password_enc'] = self::encryptPassword($new_password);
        }
        $DB->update(self::TABLE, $data, ['id' => self::CONFIG_ID]);
        return true;
    }

    private static function defaultConfig(): array
    {
        return [
            'id'               => self::CONFIG_ID,
            'ews_url'          => '',
            'ews_username'     => '',
            'ews_password'     => '',
            'ews_password_enc' => '',
            'ews_domain'       => '',
            'timezone'         => 'Europe/Istanbul',
            'ssl_verify'       => 0,
            'date_mod'         => null,
        ];
    }

    public function showFormConfig(): void
    {
        $cfg = self::getConfig();
        $form_url = strtok($_SERVER['REQUEST_URI'], '?');

        echo "<div class='center'>";
        echo "<form action='{$form_url}' method='post'>";
        // GLPI 10 CSRF: Session::getNewCSRFToken() token uretir ve session'a kaydeder
        // Form submit icin POST body'de gonderilir
        $csrf_token = Session::getNewCSRFToken();
        echo Html::hidden('_glpi_csrf_token', ['value' => $csrf_token]);

        echo "<table class='tab_cadre_fixe' style='max-width:700px'>";
        echo "<tr><th colspan='2'><i class='ti ti-brand-office me-2'></i>Exchange Web Services (EWS) Ayarlari</th></tr>";

        echo "<tr class='tab_bg_1'><td><b>EWS URL</b><br><small>Orn: https://mail.firma.com/EWS/Exchange.asmx</small></td>";
        echo "<td><input type='text' name='ews_url' class='form-control' value='" . Html::cleanInputText($cfg['ews_url']) . "' style='width:100%'></td></tr>";

        echo "<tr class='tab_bg_1'><td><b>Servis Hesabi Kullanici Adi</b><br><small>DOMAIN\\kullanici</small></td>";
        echo "<td><input type='text' name='ews_username' class='form-control' value='" . Html::cleanInputText($cfg['ews_username']) . "' style='width:100%'></td></tr>";

        echo "<tr class='tab_bg_1'><td><b>Servis Hesabi Sifresi</b><br><small>Bos birakirsaniz mevcut sifre korunur</small></td>";
        echo "<td><input type='password' name='ews_password' class='form-control' value='' autocomplete='new-password' style='width:100%'></td></tr>";

        echo "<tr class='tab_bg_1'><td><b>NTLM Domain</b></td>";
        echo "<td><input type='text' name='ews_domain' class='form-control' value='" . Html::cleanInputText($cfg['ews_domain']) . "' style='width:100%'></td></tr>";

        echo "<tr class='tab_bg_1'><td><b>Saat Dilimi</b></td>";
        echo "<td><select name='timezone' class='form-select' style='width:100%'>";
        foreach (['Europe/Istanbul', 'UTC', 'Europe/London', 'Europe/Berlin', 'America/New_York'] as $tz) {
            $sel = ($cfg['timezone'] === $tz) ? "selected" : "";
            echo "<option value='{$tz}' {$sel}>{$tz}</option>";
        }
        echo "</select></td></tr>";

        echo "<tr class='tab_bg_1'><td><b>SSL Dogrulama</b><br><small>Self-signed sertifika varsa kapali birakin</small></td><td>";
        $ssl_on  = $cfg['ssl_verify'] ? 'checked' : '';
        $ssl_off = !$cfg['ssl_verify'] ? 'checked' : '';
        echo "<label class='me-3'><input type='radio' name='ssl_verify' value='0' {$ssl_off}> Kapali</label>";
        echo "<label><input type='radio' name='ssl_verify' value='1' {$ssl_on}> Acik</label></td></tr>";

        echo "<tr class='tab_bg_2'><td colspan='2' class='center' style='padding:12px'>";
        echo "<button type='submit' name='update' value='1' class='btn btn-primary me-2'><i class='ti ti-device-floppy me-1'></i>Ayarlari Kaydet</button>";
        echo "<button type='button' class='btn btn-outline-secondary' id='exc-test-btn'><i class='ti ti-wifi me-1'></i>Baglantıyı Test Et</button>";
        echo "<span id='exc-test-result' class='ms-3'></span></td></tr>";
        echo "</table>";
        echo "</form>";
        echo "</div>";

        // GLPI 10 AJAX CSRF kurali:
        // AJAX (XMLHttpRequest) istekleri X-Glpi-Csrf-Token HEADER'ini kullanir
        // Form submit'ten ayri bir standalone token uretiyoruz - form tokenini tuketmez
        $ajax_token = Session::getNewCSRFToken(standalone: true);

        echo "<script>
(function() {
    document.getElementById('exc-test-btn').addEventListener('click', function() {
        var btn = this;
        var result = document.getElementById('exc-test-result');
        btn.disabled = true;
        btn.innerHTML = '<i class=\"ti ti-loader\"></i> Test ediliyor...';
        result.innerHTML = '';

        var ajaxUrl = (window.CFG_GLPI ? CFG_GLPI.root_doc : '') + '/plugins/exchangecalendarintegration/ajax/test_connection.php';

        fetch(ajaxUrl, {
            method: 'POST',
            credentials: 'include',
            headers: {
                'X-Glpi-Csrf-Token': '" . addslashes($ajax_token) . "',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new FormData()
        })
        .then(function(r) { return r.text(); })
        .then(function(text) {
            try {
                var data = JSON.parse(text);
                if (data.success) {
                    result.innerHTML = '<span class=\"text-success\"><i class=\"ti ti-check\"></i> ' + data.message + '</span>';
                } else {
                    result.innerHTML = '<span class=\"text-danger\"><i class=\"ti ti-x\"></i> ' + data.message + '</span>';
                }
            } catch(e) {
                result.innerHTML = '<span class=\"text-warning\">Ham yanit: ' + text.substring(0, 300) + '</span>';
            }
        })
        .catch(function(e) {
            result.innerHTML = '<span class=\"text-danger\">Baglanti hatasi: ' + e.message + '</span>';
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class=\"ti ti-wifi\"></i> Baglantıyı Test Et';
        });
    });
})();
</script>";
    }
}
