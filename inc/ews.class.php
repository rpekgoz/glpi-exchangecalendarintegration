<?php
/**
 * Exchange Calendar Integration — inc/ews.class.php
 * EWS SOAP istemcisi: FindItem CalendarView
 *
 * @author  Raşit PEKGÖZ
 * @license GPLv2+
 */

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginExchangecalendarintegrationEws
{
    private string $url;
    private string $username;
    private string $password;
    private string $domain;
    private string $timezone;
    private bool   $ssl_verify;

    // EWS zaman aşımı (saniye)
    private const CURL_TIMEOUT = 15;

    // EWS arama penceresi max 6 ay — GLPI list view 10 yıl ister, clamp ediyoruz
    private const MAX_MONTHS = 6;

    public function __construct()
    {
        $cfg = PluginExchangecalendarintegrationConfig::getConfig();

        $this->url        = $cfg['ews_url']      ?? '';
        $this->username   = $cfg['ews_username'] ?? '';
        $this->password   = $cfg['ews_password'] ?? '';
        $this->domain     = $cfg['ews_domain']   ?? '';
        $this->timezone   = $cfg['timezone']     ?? 'Europe/Istanbul';
        $this->ssl_verify = (bool) ($cfg['ssl_verify'] ?? false);
    }

    // -----------------------------------------------------------------------
    // Hazırlık kontrolü
    // -----------------------------------------------------------------------

    public function isConfigured(): bool
    {
        return !empty($this->url) && !empty($this->username) && !empty($this->password);
    }

    // -----------------------------------------------------------------------
    // Tarih aralığını güvenli aralığa kırp
    // -----------------------------------------------------------------------

    public function clampDateRange(string $start, string $end): array
    {
        try {
            $s    = new DateTime($start);
            $e    = new DateTime($end);
            $diff = $s->diff($e);

            if ($diff->y > 0 || $diff->m > self::MAX_MONTHS) {
                $s = new DateTime('-1 month');
                $e = new DateTime('+3 months');
            }

            return [$s->format('c'), $e->format('c')];
        } catch (\Exception $ex) {
            $now = new DateTime();
            return [
                (clone $now)->modify('-1 month')->format('c'),
                (clone $now)->modify('+3 months')->format('c'),
            ];
        }
    }

    // -----------------------------------------------------------------------
    // EWS FindItem CalendarView — tek mailbox
    // -----------------------------------------------------------------------

    /**
     * @param  string $email    Mailbox e-posta adresi
     * @param  string $start    ISO8601 başlangıç
     * @param  string $end      ISO8601 bitiş
     * @return array            FullCalendar event dizisi
     * @throws \RuntimeException EWS hatası
     */
    public function getEvents(string $email, string $start, string $end): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('EWS yapılandırması eksik.');
        }

        $startFmt = date('Y-m-d\TH:i:s\Z', strtotime($start));
        $endFmt   = date('Y-m-d\TH:i:s\Z', strtotime($end));

        $xml = $this->buildFindItemXml($email, $startFmt, $endFmt);

        $response = $this->soapRequest($xml);

        return $this->parseResponse($response);
    }

    // -----------------------------------------------------------------------
    // Bağlantı testi (admin'in kendi mailbox'ı, kısa aralık)
    // -----------------------------------------------------------------------

    public function testConnection(string $test_email): array
    {
        try {
            $start  = date('Y-m-d\TH:i:s\Z', strtotime('-7 days'));
            $end    = date('Y-m-d\TH:i:s\Z', strtotime('+7 days'));
            $xml    = $this->buildFindItemXml($test_email, $start, $end);
            $resp   = $this->soapRequest($xml);
            $events = $this->parseResponse($resp);

            return [
                'success' => true,
                'message' => 'Bağlantı başarılı. Bulunan etkinlik: ' . count($events),
                'events'  => count($events),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Hata: ' . $e->getMessage(),
            ];
        }
    }

    // -----------------------------------------------------------------------
    // SOAP XML oluştur
    // -----------------------------------------------------------------------

    private function buildFindItemXml(string $email, string $start, string $end): string
    {
        $emailEsc = htmlspecialchars($email, ENT_XML1);

        return <<<XML
<?xml version="1.0" encoding="utf-8"?>
<soap:Envelope
    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xmlns:m="http://schemas.microsoft.com/exchange/services/2006/messages"
    xmlns:t="http://schemas.microsoft.com/exchange/services/2006/types"
    xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
  <soap:Header>
    <t:RequestServerVersion Version="Exchange2013" />
    <t:ExchangeImpersonation>
      <t:ConnectingSID>
        <t:SmtpAddress>{$emailEsc}</t:SmtpAddress>
      </t:ConnectingSID>
    </t:ExchangeImpersonation>
  </soap:Header>
  <soap:Body>
    <m:FindItem Traversal="Shallow">
      <m:ItemShape>
        <t:BaseShape>IdOnly</t:BaseShape>
        <t:AdditionalProperties>
          <t:FieldURI FieldURI="item:Subject" />
          <t:FieldURI FieldURI="calendar:Start" />
          <t:FieldURI FieldURI="calendar:End" />
          <t:FieldURI FieldURI="calendar:LegacyFreeBusyStatus" />
          <t:FieldURI FieldURI="calendar:IsCancelled" />
          <t:FieldURI FieldURI="calendar:Location" />
        </t:AdditionalProperties>
      </m:ItemShape>
      <m:CalendarView StartDate="{$start}" EndDate="{$end}" />
      <m:ParentFolderIds>
        <t:DistinguishedFolderId Id="calendar" />
      </m:ParentFolderIds>
    </m:FindItem>
  </soap:Body>
</soap:Envelope>
XML;
    }

    // -----------------------------------------------------------------------
    // cURL ile SOAP isteği gönder
    // -----------------------------------------------------------------------

    private function soapRequest(string $xml): string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $xml,
            CURLOPT_HTTPAUTH       => CURLAUTH_NTLM,
            CURLOPT_USERNAME       => ($this->domain ? $this->domain . '\\' : '') . $this->username,
            CURLOPT_PASSWORD       => $this->password,
            CURLOPT_SSL_VERIFYPEER => $this->ssl_verify,
            CURLOPT_SSL_VERIFYHOST => $this->ssl_verify ? 2 : 0,
            CURLOPT_TIMEOUT        => self::CURL_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: text/xml; charset=utf-8',
                'Expect:',
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException("cURL hatası: {$error}");
        }

        if ($httpCode === 401) {
            throw new \RuntimeException("EWS kimlik doğrulama hatası (HTTP 401). Kullanıcı adı/şifreyi kontrol edin.");
        }

        if ($httpCode !== 200) {
            $snippet = substr(strip_tags($response), 0, 200);
            throw new \RuntimeException("EWS HTTP {$httpCode}: {$snippet}");
        }

        return $response;
    }

    // -----------------------------------------------------------------------
    // SOAP XML yanıtını ayrıştır → FullCalendar event dizisi
    // -----------------------------------------------------------------------

    private function parseResponse(string $xmlString): array
    {
        $dom = new \DOMDocument();
        @$dom->loadXML($xmlString);

        $events = [];

        // Önce namespace'siz, sonra namespace'li dene
        $items = $dom->getElementsByTagName('CalendarItem');
        if ($items->length === 0) {
            $items = $dom->getElementsByTagNameNS(
                'http://schemas.microsoft.com/exchange/services/2006/types',
                'CalendarItem'
            );
        }

        $tz = new \DateTimeZone($this->timezone);

        foreach ($items as $item) {
            $subject   = $this->nodeValue($item, 'Subject', 'No Subject');
            $startRaw  = $this->nodeValue($item, 'Start');
            $endRaw    = $this->nodeValue($item, 'End');
            $statusRaw = strtolower($this->nodeValue($item, 'LegacyFreeBusyStatus', 'busy'));
            $cancelled = filter_var($this->nodeValue($item, 'IsCancelled', 'false'), FILTER_VALIDATE_BOOLEAN);
            $location  = $this->nodeValue($item, 'Location', '');

            // İptal veya Free → atla
            if ($cancelled || $statusRaw === 'free') {
                continue;
            }

            // UTC → local TZ dönüşümü
            [$startFmt, $startDisp] = $this->convertTime($startRaw, $tz);
            [$endFmt,   $endDisp]   = $this->convertTime($endRaw,   $tz);

            // Renk seçimi
            $color = match ($statusRaw) {
                'tentative' => '#d97706', // Amber
                'oof'       => '#7c3aed', // Mor (Out Of Office)
                default     => '#4f46e5', // İndigo (Busy)
            };

            $tooltip = "<b>[EWS] {$subject}</b>"
                . ($location ? "<br><i class='ti ti-map-pin'></i> {$location}" : '')
                . "<br><i class='ti ti-clock'></i> {$startDisp} – {$endDisp}"
                . "<br><i class='ti ti-calendar'></i> " . ucfirst($statusRaw);

            $events[] = [
                'id'              => 'ews_' . md5($subject . $startRaw),
                'title'           => '[EWS] ' . $subject,
                'start'           => $startFmt,
                'end'             => $endFmt,
                'ews_color'       => $color,
                'editable'        => false,
                // Uzantılar — FullCalendar extendedProps
                'is_ews'          => true,
                'ews_status'      => $statusRaw,
                'location'        => $location,
                'tooltip'         => $tooltip,
            ];
        }

        return $events;
    }

    // -----------------------------------------------------------------------
    // Yardımcı: DOM node değeri
    // -----------------------------------------------------------------------

    private function nodeValue(\DOMElement $parent, string $tag, string $default = ''): string
    {
        $nodes = $parent->getElementsByTagName($tag);
        if ($nodes->length > 0) {
            return $nodes->item(0)->nodeValue;
        }

        // Namespace'li dene
        $nodes = $parent->getElementsByTagNameNS('*', $tag);
        if ($nodes->length > 0) {
            return $nodes->item(0)->nodeValue;
        }

        return $default;
    }

    // -----------------------------------------------------------------------
    // Yardımcı: UTC → lokal timezone dönüşümü
    // -----------------------------------------------------------------------

    /**
     * @return array [FullCalendar format string, display string (H:i)]
     */
    private function convertTime(string $rawUtc, \DateTimeZone $tz): array
    {
        if (empty($rawUtc)) {
            return ['', ''];
        }

        try {
            $dt = new \DateTime($rawUtc, new \DateTimeZone('UTC'));
            $dt->setTimezone($tz);
            // FullCalendar'a UTC olarak ver (Z suffix) — yerel saati koruyarak
            return [
                $dt->format('Y-m-d\TH:i:s\Z'),
                $dt->format('d.m.Y H:i'),
            ];
        } catch (\Exception $e) {
            return [$rawUtc, $rawUtc];
        }
    }
}
