# IMPLEMENTATION.md — Teknik Mimari ve Implementasyon Detayları

## Genel Bakış

`exchangecalendarintegration` GLPI plugin'i, Microsoft Exchange takvim verilerini GLPI'nin `Assistance → Planning` sayfasına **non-invasive** (GLPI core'a dokunmadan) entegre eder.

---

## Mimari Diyagramı

```
┌─────────────────────────────────────────────────────────────────────┐
│  GLPI Assistance → Planning Sayfası                                 │
│                                                                     │
│  ┌──────────┬────────────┬──────────┐                               │
│  │ Planning │  External  │  Total   │  ← JS ile DOM'a inject edilir │
│  └──────────┴────────────┴──────────┘                               │
│                                                                     │
│  Planning Tab    → GLPI native calendar (dokunulmaz)                │
│  External Tab    → EWS olayları (FullCalendar v4)                   │
│  Total Tab       → EWS + GLPI olayları birleşik                     │
└─────────────────────────────────────────────────────────────────────┘
         │                    │                    │
         ▼                    ▼                    ▼
  GLPIPlanning.calendar  get_ews_events.php  get_glpi_events.php
  (okuma, dokunma yok)   (plugin AJAX)       (plugin AJAX)
         │                    │
         │              ews.class.php
         │              EWS SOAP + NTLM
         │                    │
         │           Exchange Server (EWS)
         │           ApplicationImpersonation
         │
  planning_helper.class.php
  GLPI DB sorguları (read-only)
```

---

## Dosya Sorumlulukları

### `setup.php`
- Plugin GLPI'ye kayıt
- JS/CSS asset injection (planning sayfasına `planning_tabs.js` yükleme)
- Hook tanımlamaları

### `hook.php`
- `plugin_exchangecalendarintegration_install()` — tablo oluşturma
- `plugin_exchangecalendarintegration_uninstall()` — tablo kaldırma

### `inc/config.class.php`
- EWS ayarlarını `glpi_plugin_exchangecalendarintegration_configs` tablosunda saklar
- `getEWSConfig()` → `[url, username, password, domain]` döndürür

### `inc/ews.class.php`
- Microsoft EWS SOAP protokolü istemcisi
- `getEvents(email, start, end)` → FullCalendar event array
- `testConnection(email)` → bağlantı doğrulama
- `ExchangeImpersonation` SOAP header ile farklı mailbox'ları sorgular
- cURL ile NTLM kimlik doğrulaması (`CURLAUTH_NTLM`)
- UTC offset: EWS yerel saat döndürür, FullCalendar `timeZone: 'UTC'` ile dönüşüm yapılmaz

### `inc/planning_helper.class.php`
GLPI veritabanından etkinlik sorguları ve RBAC filtreleme:

```
getAllowedUserIds()     → Profil bazlı izin verilen kullanıcı ID listesi
getAllowedUsers()       → ID + label + email ile kullanıcı detayları
getGlpiEvents()        → Tüm GLPI etkinlik tiplerini birleştirir
  ├── getTicketTasks()           glpi_tickettasks
  ├── getChangeTasks()           glpi_changetasks
  ├── getProblemTasks()          glpi_problemtasks
  ├── getProjectTasks()          glpi_projecttasks + glpi_projecttaskteams
  ├── getReminders()             glpi_reminders
  └── getPlanningExternalEvents() glpi_planningexternalevents
```

**RBAC Mantığı:**
```php
Super-Admin  → Tüm aktif kullanıcılar (glpi_users WHERE is_active=1)
Supervisor   → Kendi yönettiği kullanıcılar (users_id_supervisor = $my_id)
Technician   → Yalnızca kendisi [$my_id]
```

### `ajax/get_users.php`
- `Session::checkLoginUser()` ile kimlik doğrulama
- `PlanningHelper::getAllowedUsers()` çağırır
- JSON `[{id, label, email}]` döndürür

### `ajax/get_ews_events.php`
- Kullanıcı listesini RBAC ile kesiştirir
- Her kullanıcı için `EWS::getEvents()` çağırır (loop)
- Olayları birleştirir, JSON döndürür

### `ajax/get_glpi_events.php`
- ISO 8601 tarihleri MySQL formatına normalize eder (`T` → ` `, `Z` → ``)
- `PlanningHelper::getGlpiEvents()` çağırır
- JSON döndürür

### `public/js/planning_tabs.js`
Frontend tab sistemi ve FullCalendar yönetimi:

```javascript
// Temel akış
onReady()
  ├── injectCSS()            // Stil tanımları
  ├── injectTabs()           // Planning/External/Total tab bar
  ├── buildContainers()      // #exc-ext-cont, #exc-tot-cont DOM elemanları
  └── loadUsers()            // /ajax/get_users.php → allUsers[]

switchTab(tabId)
  ├── Planning → GLPI container göster, updateSize() + refetchEvents()
  ├── External → initCal('ext') veya updateSize()
  └── Total    → initCal('tot') veya updateSize()

initCal(prefix)
  └── new FullCalendar.Calendar(el, config)
      ├── plugins: ['dayGrid','timeGrid','list','interaction']
      ├── timeZone: 'UTC'
      ├── firstDay: 1 (Pazartesi)
      └── rebuildSources(prefix)

rebuildSources(prefix)
  ├── Her seçili kullanıcı için EWS eventSource (kullanıcı rengi)
  └── [Total tab] Her seçili kullanıcı için GLPI eventSource (aynı renk)
```

---

## Event Renk Sistemi

```javascript
const COLORS = [
    '#4f46e5',  // Slot 1 — İndigo
    '#0d9488',  // Slot 2 — Teal
    '#d97706',  // Slot 3 — Amber
    '#dc2626',  // Slot 4 — Kırmızı
    '#7c3aed',  // Slot 5 — Mor
];
```

- Renk, **kullanıcı slot'una** (0-4) göre belirlenir
- EWS ve GLPI etkinlikleri aynı kullanıcı için **aynı rengi** alır
- PHP tarafında `backgroundColor`/`borderColor` **yoktur** — renk tamamen JS eventSource'dan gelir

---

## Event Prefix Sistemi

| Prefix | Kaynak | Örnek |
|---|---|---|
| `[EWS]` | Microsoft Exchange (Outlook) | `[EWS] Günlük Scrum 09:30` |
| `[ITSM]` | GLPI (ticket, change, project, reminder) | `[ITSM] [Ticket #42] Yazılım Güncelleme` |

---

## GLPI Uyumluluğu

### GLPI 11 Özel Notları

- `glpi_tickettasks.is_deleted` kolonu **kaldırılmıştır** — sorgudan çıkarıldı
- `glpi_reminders.is_deleted` kolonu **kaldırılmıştır** — sorgudan çıkarıldı
- `glpi_projecttasks.is_deleted` kolonu **hala mevcuttur**
- Plugin asset'leri `/public/` dizinine taşınmıştır (GLPI 11 routing gereksinimi)

### GLPI 10 Uyumluluğu
Tüm özellikler GLPI 10.x ile de çalışır.

---

## FullCalendar v4 Konfigürasyonu

GLPI, FullCalendar'ı webpack modülü olarak bundlar. Global `FullCalendar` nesnesi `GLPIPlanning.calendar` oluşturulduğunda erişilebilir hale gelir.

**Kritik v4 parametreleri:**
```javascript
{
    plugins: ['dayGrid', 'timeGrid', 'list', 'interaction'],  // ZORUNLU
    defaultView: 'dayGridMonth',   // v4: defaultView (v6'da initialView)
    header: { ... },               // v4: header (v6'da headerToolbar)
    timeZone: 'UTC',               // EWS yerel saat döndürür
    firstDay: 1,                   // Pazartesi başlangıç
}
```

---

## Güvenlik Mimarisi

```
İstek → Session::checkLoginUser() → RBAC filtresi → Veri
```

1. Her AJAX endpoint kimlik doğrulaması yapar
2. Kullanıcı listesi GLPI profil bazlı kısıtlanır
3. `get_ews_events.php` istenilen kullanıcı ID'lerini izin listesiyle kesiştirir
4. EWS kimlik bilgileri veritabanında saklanır (GLPI encryption)
5. Exchange impersonation: servis hesabı → istenen kullanıcı mailbox

---

## Bilinen Kısıtlamalar

1. **Tekrarlayan (rrule) EWS etkinlikleri**: SOAP CalendarView ile belirtilen tarih aralığındaki expanded occurrences getirilir — doğrudan rrule desteği yok
2. **Exchange Online Modern Auth**: Sadece NTLM/Basic EWS desteklenir; OAuth2 (Modern Auth) için ek geliştirme gerekir
3. **GLPI Unplanned Tasks**: `begin` tarihi olmayan GLPI görevleri Total tabında gösterilmez
4. **Max kullanıcı**: Aynı anda 5 kullanıcı (JavaScript `MAX_USERS` sabiti ile ayarlanabilir)

---

## Geliştirme Notları

### Domain Filtresini Değiştirme

`public/js/planning_tabs.js` içinde:
```javascript
const DOMAIN = '@sirket.com.tr'; // ← Değiştir
```

### Kullanıcı Limiti Değiştirme

```javascript
const MAX_USERS = 5; // ← Artırılabilir
```

### Yeni Event Tipi Ekleme

`inc/planning_helper.class.php` içinde yeni bir `private static function get*()` metodu ekle ve `getGlpiEvents()` içinde `array_merge` ile dahil et.
