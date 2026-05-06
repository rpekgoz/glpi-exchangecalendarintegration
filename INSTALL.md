# Kurulum Kılavuzu / Installation Guide

---

## 🇹🇷 TÜRKÇE

### Gereksinimler

| Gereksinim | Versiyon |
|---|---|
| GLPI | ≥ 10.0 (GLPI 11 desteklenir) |
| PHP | ≥ 8.0 |
| PHP cURL | Aktif olmalı |
| Exchange Server | EWS endpoint erişilebilir olmalı |

### 1. Plugin Dosyalarını Kopyala

```bash
# Sunucuya bağlan
ssh user@your-server

# Plugin dizinine kopyala
cp -r exchangecalendarintegration /var/www/glpi/plugins/

# İzinleri ayarla
chown -R www-data:www-data /var/www/glpi/plugins/exchangecalendarintegration
chmod -R 755 /var/www/glpi/plugins/exchangecalendarintegration
```

### 2. GLPI'den Plugin'i Etkinleştir

1. GLPI yönetici paneline giriş yap
2. **Ayarlar → Eklentiler** menüsüne git
3. **Exchange Calendar Integration** listede görünecektir
4. **Kur** butonuna tıkla, ardından **Etkinleştir**

### 3. Exchange Bağlantısını Yapılandır

1. **Ayarlar → Eklentiler → Exchange Calendar Integration → Yapılandır**
2. Aşağıdaki bilgileri gir:

| Alan | Örnek Değer | Açıklama |
|---|---|---|
| EWS URL | `https://mail.sirket.com/EWS/Exchange.asmx` | Exchange Web Services endpoint |
| Kullanıcı Adı | `servis@sirket.com` veya `DOMAIN\servis` | Servis hesabı |
| Şifre | `••••••••` | Servis hesabı şifresi |
| NTLM Domain | `SIRKET` | NTLM kimlik doğrulama domain'i (opsiyonel) |

3. **Bağlantıyı Test Et** butonuna tıkla — başarılı olursa etkinlik sayısı görünür
4. **Kaydet**

### 4. Exchange Impersonation Yetkisi

Servis hesabının tüm kullanıcı mailbox'larını okuyabilmesi için Exchange'de **ApplicationImpersonation** rolü gerekir.

**Exchange Management Shell (PowerShell):**
```powershell
# Exchange On-Premises
New-ManagementRoleAssignment `
  -Name "GLPI-EWS-Impersonation" `
  -Role ApplicationImpersonation `
  -User "servis@sirket.com"

# Exchange Online (Office 365)
New-ManagementRoleAssignment `
  -Name "GLPI-EWS-Impersonation" `
  -Role ApplicationImpersonation `
  -User "servis@sirket.com" `
  -RecipientOrganizationalUnitScope Root
```

### 5. Kullanım

1. GLPI'de **Yardım → Planlama** sayfasına git
2. Sayfa başında 3 sekme görünür:
   - **Planning** — GLPI'nin kendi takvimi (değişmez)
   - **External** — Yalnızca Exchange/Outlook etkinlikleri
   - **Total** — Exchange + GLPI etkinlikleri birlikte
3. **External** veya **Total** sekmesinde kullanıcı dropdown'ından izlelemek istediğin kişiyi seç
4. Birden fazla kişi için **+ Kullanıcı Ekle** butonunu kullan (max 5 kişi)

### RBAC Yetki Tablosu

| GLPI Profili | Görebildikleri |
|---|---|
| Super-Admin | Tüm aktif kullanıcılar |
| Supervisor | Kendi ekibindeki teknisyenler |
| Technician | Yalnızca kendisi |

### Kaldırma

1. **Ayarlar → Eklentiler** menüsünden **Devre Dışı Bırak**, ardından **Kaldır**
2. Plugin dizinini sil: `rm -rf /var/www/glpi/plugins/exchangecalendarintegration`
3. GLPI veritabanı ve core dosyaları **tamamen temiz kalır**

---

## 🇬🇧 ENGLISH

### Requirements

| Requirement | Version |
|---|---|
| GLPI | ≥ 10.0 (GLPI 11 supported) |
| PHP | ≥ 8.0 |
| PHP cURL | Must be enabled |
| Exchange Server | EWS endpoint must be reachable |

### 1. Copy Plugin Files

```bash
# Connect to server
ssh user@your-server

# Copy to plugins directory
cp -r exchangecalendarintegration /var/www/glpi/plugins/

# Set permissions
chown -R www-data:www-data /var/www/glpi/plugins/exchangecalendarintegration
chmod -R 755 /var/www/glpi/plugins/exchangecalendarintegration
```

### 2. Activate in GLPI

1. Log in to GLPI as administrator
2. Go to **Setup → Plugins**
3. Find **Exchange Calendar Integration** in the list
4. Click **Install**, then **Enable**

### 3. Configure Exchange Connection

1. Go to **Setup → Plugins → Exchange Calendar Integration → Configure**
2. Fill in the following fields:

| Field | Example | Description |
|---|---|---|
| EWS URL | `https://mail.company.com/EWS/Exchange.asmx` | Exchange Web Services endpoint |
| Username | `service@company.com` or `DOMAIN\service` | Service account username |
| Password | `••••••••` | Service account password |
| NTLM Domain | `COMPANY` | NTLM authentication domain (optional) |

3. Click **Test Connection** — on success, you'll see the event count
4. Click **Save**

### 4. Exchange Impersonation Permission

The service account requires **ApplicationImpersonation** role in Exchange to read other users' mailboxes.

**Exchange Management Shell (PowerShell):**
```powershell
# Exchange On-Premises
New-ManagementRoleAssignment `
  -Name "GLPI-EWS-Impersonation" `
  -Role ApplicationImpersonation `
  -User "service@company.com"

# Exchange Online (Office 365)
New-ManagementRoleAssignment `
  -Name "GLPI-EWS-Impersonation" `
  -Role ApplicationImpersonation `
  -User "service@company.com" `
  -RecipientOrganizationalUnitScope Root
```

### 5. Usage

1. Navigate to **Assistance → Planning** in GLPI
2. Three tabs appear at the top of the page:
   - **Planning** — native GLPI calendar (unchanged)
   - **External** — Exchange/Outlook events only
   - **Total** — Exchange + GLPI events combined
3. In **External** or **Total** tab, select a user from the dropdown
4. Use **+ Add User** button to add more users (up to 5 simultaneously)

### RBAC Permission Matrix

| GLPI Profile | Visible Users |
|---|---|
| Super-Admin | All active users |
| Supervisor | Their assigned technicians |
| Technician | Only themselves |

### Domain Filter

The user dropdown only shows users whose GLPI email address matches the configured domain (e.g. `@company.com`). This is set in `public/js/planning_tabs.js`:

```javascript
const DOMAIN = '@company.com'; // change to your domain
```

### Uninstalling

1. Go to **Setup → Plugins**, click **Disable**, then **Uninstall**
2. Delete the directory: `rm -rf /var/www/glpi/plugins/exchangecalendarintegration`
3. GLPI database and core files remain **completely clean**

### Troubleshooting

| Symptom | Likely Cause | Fix |
|---|---|---|
| Empty calendar in External tab | EWS not configured | Check plugin settings |
| 500 error on get_ews_events.php | NTLM auth failed | Verify credentials and domain |
| Users not in dropdown | Email domain mismatch | Update `DOMAIN` constant in JS |
| Events showing 3h off | Timezone issue | EWS returns local time — handled automatically |
| GLPI events missing in Total | No planned tasks with dates | Ensure tasks have begin/end dates set |
