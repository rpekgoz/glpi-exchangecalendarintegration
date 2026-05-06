# GLPI Exchange Calendar Integration

> **Non-invasive GLPI plugin** — Exchange (EWS) takvim verilerini GLPI Planning sayfasına entegre eder. GLPI core'a tek satır dokunmaz.

![Plugin Mockup](docs/mockup.png)

---

## ✨ Özellikler

| Özellik | Açıklama |
|---|---|
| **External Tab** | Outlook/Exchange (EWS) etkinliklerini GLPI Planning içinde göster |
| **Total Tab** | EWS + GLPI etkinliklerini tek takvimde birleştir |
| **Çoklu Kullanıcı** | Aynı anda 5 kullanıcıya kadar takvim karşılaştırması |
| **Renk Kodlaması** | Her kullanıcıya önceden belirlenmiş renk (indigo / teal / amber / kırmızı / mor) |
| **RBAC Filtreleme** | Super-Admin tümünü, Supervisor kendi ekibini, Technician sadece kendini görür |
| **Domain Filtresi** | Kullanıcı dropdown'ı domain bazlı filtreleme destekler |
| **NTLM Auth** | Exchange NTLM kimlik doğrulaması |
| **Impersonation** | Tek servis hesabıyla tüm kullanıcı mailbox'larına erişim |
| **`[EWS]` prefix** | Exchange kaynaklı etkinlikler `[EWS]` ile işaretlenir |
| **`[ITSM]` prefix** | GLPI kaynaklı etkinlikler `[ITSM]` ile işaretlenir |

---

## 📸 Ekran Görüntüsü

### External Tab — EWS Takvimi (Çoklu Kullanıcı)
- Kullanıcı başına renk kodlaması
- Ay / Hafta / Gün / Liste görünümü
- Takvim kendi içinde kaydırılabilir (sayfa scroll'u gerekmez)

### Total Tab — Birleşik Görünüm
- EWS + GLPI etkinlikleri aynı takvimde
- GLPI etkinlik tipleri: Ticket Task, Change Task, Problem Task, Project Task, Reminder, External Event
- Her etkinlik kullanıcısının renginde görünür

---

## 🔧 Gereksinimler

- **GLPI** ≥ 10.0 (GLPI 11 desteklenir)
- **PHP** ≥ 8.0
- **PHP cURL** extension aktif
- **Microsoft Exchange Server** (EWS endpoint erişilebilir)
- Exchange servis hesabında **ApplicationImpersonation** rolü

---

## 🚀 Kurulum

Bkz. [INSTALL.md](INSTALL.md) — Türkçe ve İngilizce kurulum kılavuzu

---

## 📐 Mimari

Bkz. [IMPLEMENTATION.md](IMPLEMENTATION.md) — Teknik implementasyon detayları

---

## 🗂 Dosya Yapısı

```
exchangecalendarintegration/
├── ajax/
│   ├── get_users.php              RBAC filtreli kullanıcı listesi
│   ├── get_ews_events.php         EWS etkinlik endpoint'i
│   ├── get_glpi_events.php        GLPI etkinlik endpoint'i
│   └── test_connection.php        EWS bağlantı testi
├── css/
│   └── planning.css               Ek stiller
├── docs/
│   └── mockup.png                 UI mockup
├── front/
│   └── config.form.php            Plugin yapılandırma sayfası
├── inc/
│   ├── config.class.php           Ayarlar yönetimi
│   ├── ews.class.php              EWS SOAP istemcisi
│   └── planning_helper.class.php  RBAC + GLPI etkinlik sorguları
├── js/
│   └── planning_tabs.js           Tab enjeksiyonu (yedek)
├── public/
│   ├── css/planning.css
│   └── js/planning_tabs.js        Ana tab/takvim JS dosyası
├── hook.php                       GLPI plugin hook'ları
├── setup.php                      Plugin kayıt ve konfigürasyonu
├── README.md                      Bu dosya
├── INSTALL.md                     Kurulum kılavuzu (TR + EN)
└── IMPLEMENTATION.md              Teknik mimari
```

---

## 🔐 Güvenlik

- Tüm AJAX endpoint'leri `Session::checkLoginUser()` ile korunur
- Kullanıcı listesi GLPI RBAC rolüne göre filtrelenir
- EWS kimlik bilgileri GLPI veritabanında şifreli saklanır
- NTLM kimlik doğrulaması — temel HTTP Auth kullanılmaz

---

## 📄 Lisans

GPL v2 or later — [GNU General Public License](https://www.gnu.org/licenses/gpl-2.0.html)

---

## 👤 Geliştirici

**Raşit Pekgöz** — [github.com/rpekgoz](https://github.com/rpekgoz)
