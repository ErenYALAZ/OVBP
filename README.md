<div align="center">

# 🛂 Online Vize Başvuru Platformu
### OVBP — Online Visa Application Platform

<br/>

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Apache](https://img.shields.io/badge/Apache-MAMP-D22128?style=for-the-badge&logo=apache&logoColor=white)](https://mamp.info)
[![PHPMailer](https://img.shields.io/badge/PHPMailer-6.x-brightgreen?style=for-the-badge&logo=mail.ru&logoColor=white)](https://github.com/PHPMailer/PHPMailer)
[![License](https://img.shields.io/badge/Lisans-Özel%20%2F%20Tescilli-red?style=for-the-badge)](https://github.com/ErenYALAZ)

<br/>

> **Magna Seating** bünyesindeki çalışanların yurt dışı iş seyahati vize başvurularını  
> uçtan uca dijital ortamda yönetmek için geliştirilmiş kurumsal web uygulaması.

</div>

---

## 🇹🇷 Türkçe Açıklama

### 📌 Proje Hakkında

**Online Vize Başvuru Platformu (OVBP)**, Magna Seating çalışanlarının yurt dışı iş seyahati için gerekli vize başvuru süreçlerini tamamen dijitalleştiren, çok aşamalı onay mekanizmasına sahip kurumsal bir web uygulamasıdır.

Kağıt tabanlı ve e-posta zinciriyle yürütülen geleneksel başvuru süreçlerinin yerini alarak; başvuruları tek bir platformda toplar, ilgili onaylayıcılara otomatik bildirim gönderir ve tüm sürecin şeffaf biçimde takip edilmesini sağlar.

---

### ⚙️ Özellikler

#### 🔐 Kimlik Doğrulama & Güvenlik
- Güvenli oturum yönetimi (PHP Session)
- Şifreli giriş sistemi
- Şifre sıfırlama (e-posta bağlantısı ile)
- `.env` tabanlı yapılandırma — şifreler kaynak kodda **asla** yer almaz
- Doğrudan dosya erişimine karşı `.htaccess` koruması
- MIME türü doğrulamalı güvenli dosya yükleme

#### 👥 Rol Tabanlı Yetkilendirme
Sistem, hiyerarşik 6 farklı rol içerir:

| Rol | Yetki |
|---|---|
| 👤 **Çalışan** | Başvuru oluşturma, kendi başvurularını takip etme |
| 🏢 **Departman Lideri** | Kendi departmanındaki başvuruları onaylama/reddetme |
| 👩‍💼 **İK Müdürü** | Tüm onaylı başvuruları inceleme, İK aşamasını yönetme |
| 🏛️ **Genel Müdür** | Son kurumsal onay mercii |
| 🛂 **İK Görevlisi (Resepsiyon)** | Evrak kontrolü ve fiziksel belge takibi |
| 🔑 **Süper Yönetici** | Tüm sisteme tam erişim |

#### 📋 Başvuru & Onay Süreci
Başvurular aşağıdaki çok aşamalı onay zincirinden geçer:

```
Çalışan Başvurusu
      ↓
Departman Lideri Onayı
      ↓
İK Müdürü Onayı
      ↓
Genel Müdür Onayı
      ↓
Evrak Yükleme & İK Görevlisi Kontrolü
      ↓
✅ Başvuru Tamamlandı
```

- Her aşamada **onay yorumu** eklenebilir
- Herhangi bir aşamada **red** ile süreç durdurulabilir
- Tüm durum geçmişi kayıt altında tutulur

#### 📧 E-posta Bildirim Sistemi
- PHPMailer entegrasyonu ile SMTP üzerinden profesyonel HTML e-postalar
- Başvuru oluşturulduğunda, onaylandığında veya reddedildiğinde otomatik bildirim
- **Test modu** — geliştirme ortamında tüm e-postalar tek bir test adresine yönlendirilir, gerçek kullanıcılar etkilenmez
- Hazır e-posta şablonları (eylem butonu, detay tablosu, uyarı bandı)

#### 📎 Belge Yönetimi
- PDF, JPEG, PNG formatlarında evrak yükleme
- Güvenli MIME türü doğrulaması (finfo → mime_content_type → magic bytes)
- Hazır vize belge şablonları:
  - 📄 Vize Başvurusu İçin Davet Mektubu (`.docx`)
  - 📄 Vize İzin Dilekçesi (`.doc`)
- Yüklenen belgeler `.htaccess` ile korunur

#### 🔔 Anlık Bildirimler
- Uygulama içi bildirim sistemi
- Okunmamış bildirim sayacı
- Son 5 bildirim anlık görüntüleme
- Tek tıkla tüm bildirimleri okundu işaretleme

#### 🏗️ Departman Yönetimi
- Departman bazlı organizasyon yapısı
- Çoklu departman müdürü desteği (`department_managers` tablosu)
- Müdürlerin yalnızca kendi departmanlarındaki başvuruları görmesi

---

### 🛠️ Kullanılan Teknolojiler

| Katman | Teknoloji |
|---|---|
| ⚙️ Sunucu Tarafı | PHP 8.x |
| 🗄️ Veritabanı | MySQL 8 + PDO |
| 📬 E-posta | PHPMailer 6.x (SMTP) |
| 🌐 Web Sunucusu | Apache (MAMP) |
| 🎨 Arayüz | HTML5, CSS3, Vanilla JS |
| 🔒 Güvenlik | `.env`, `.htaccess`, PDO Prepared Statements |
| 📦 Yapılandırma | `.env` dosyası (dotenv pattern) |

---

### 🚀 Kurulum

#### Gereksinimler
- PHP 8.x
- MySQL 8.0+
- Apache (MAMP, XAMPP, AppServ veya bare metal)
- SMTP erişimi (e-posta bildirimleri için)

#### Adımlar

```bash
# 1. Repoyu klonla
git clone https://github.com/ErenYALAZ/OVBP.git
cd OVBP

# 2. .env dosyasını oluştur
cp .env.example .env
```

`.env` dosyasını düzenle:

```env
DB_HOST=127.0.0.1
DB_NAME=ovbp
DB_USER=root
DB_PASS=

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USER=mail@example.com
SMTP_PASS=

MAIL_TEST_MODE=true
MAIL_TEST_EMAIL=test@example.com
```

```bash
# 3. Veritabanını kur
# phpMyAdmin veya MySQL CLI'dan tools/install.php çalıştır
# ya da SQL dosyalarını import et

# 4. Web sunucunu başlat ve tarayıcıdan aç
http://localhost/OVBP/
```

---

### 📁 Proje Yapısı

```
OVBP/
├── 📄 index.php              # Ana uygulama (dashboard)
├── 📄 login.php              # Giriş ekranı
├── 📄 logout.php             # Oturum kapatma
├── 📄 db.php                 # Veritabanı bağlantısı & yardımcı fonksiyonlar
├── 📄 secrets.php            # E-posta yapılandırması (.env'den okur)
├── 📄 process_request.php    # Başvuru işleme & e-posta gönderimi
├── 📄 forgot_password.php    # Şifre sıfırlama
├── 📄 view_doc.php           # Güvenli belge görüntüleme
├── 📄 clear_notifs.php       # Bildirim temizleme
├── 📁 assets/                # CSS, görseller, belge şablonları
├── 📁 mail/                  # PHPMailer kütüphanesi
├── 📁 uploads/               # Yüklenen kullanıcı belgeleri (git dışı)
├── 📁 tools/                 # Kurulum & yönetim araçları
└── 📁 database_files/        # Veritabanı şema dosyaları
```

---

### ⚠️ Yasal Uyarı

Bu yazılım münhasıran **Magna Seating** için geliştirilmiştir.  
Tüm fikri mülkiyet hakları **5846 Sayılı FSEK** uyarınca **Eren Yalaz**'a aittir.  
İzinsiz kullanım, kopyalama veya dağıtım halinde yasal işlem başlatılacaktır.

---

---

## 🇬🇧 English Description

### 📌 About the Project

**Online Visa Application Platform (OVBP)** is an enterprise web application developed exclusively for **Magna Seating**, designed to fully digitize the visa application process for employees traveling abroad on business.

It replaces paper-based and email-chain-driven workflows with a unified platform that consolidates applications, sends automated notifications to the relevant approvers, and provides complete transparency over every stage of the process.

---

### ⚙️ Features

#### 🔐 Authentication & Security
- Secure session management (PHP Session)
- Encrypted login system
- Password reset via email link
- `.env`-based configuration — passwords are **never** hardcoded
- `.htaccess` protection against direct file access
- Secure file upload with MIME type validation

#### 👥 Role-Based Authorization
The system includes 6 hierarchical roles:

| Role | Access |
|---|---|
| 👤 **Employee** | Submit applications, track own requests |
| 🏢 **Department Manager** | Approve/reject applications within their department |
| 👩‍💼 **HR Manager** | Review all approved applications, manage HR stage |
| 🏛️ **General Manager** | Final corporate approval authority |
| 🛂 **HR Officer (Reception)** | Document verification and physical file tracking |
| 🔑 **Super Admin** | Full system access |

#### 📋 Application & Approval Workflow
Applications pass through a multi-stage approval chain:

```
Employee Submission
      ↓
Department Manager Approval
      ↓
HR Manager Approval
      ↓
General Manager Approval
      ↓
Document Upload & HR Officer Review
      ↓
✅ Application Complete
```

- **Approval comments** can be added at every stage
- **Rejection** at any stage halts the entire process
- Full status history is recorded and retained

#### 📧 Email Notification System
- Professional HTML emails via PHPMailer over SMTP
- Automatic notifications on submission, approval, or rejection
- **Test mode** — in development, all emails are redirected to a single test address without affecting real users
- Ready-made email templates (CTA button, detail table, alert banner)

#### 📎 Document Management
- Upload support for PDF, JPEG, and PNG formats
- Secure MIME type validation (finfo → mime_content_type → magic bytes fallback)
- Bundled official visa document templates:
  - 📄 Invitation Letter for Visa Application (`.docx`)
  - 📄 Visa Leave Petition (`.doc`)
- Uploaded files are protected via `.htaccess`

#### 🔔 In-App Notifications
- Real-time notification system
- Unread notification badge counter
- Quick preview of the last 5 notifications
- One-click mark-all-as-read

#### 🏗️ Department Management
- Department-based organizational structure
- Multiple department manager support (`department_managers` table)
- Managers see only the applications within their own departments

---

### 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| ⚙️ Backend | PHP 8.x |
| 🗄️ Database | MySQL 8 + PDO |
| 📬 Email | PHPMailer 6.x (SMTP) |
| 🌐 Web Server | Apache (MAMP) |
| 🎨 Frontend | HTML5, CSS3, Vanilla JS |
| 🔒 Security | `.env`, `.htaccess`, PDO Prepared Statements |
| 📦 Config | `.env` file (dotenv pattern) |

---

### 🚀 Installation

#### Requirements
- PHP 8.x
- MySQL 8.0+
- Apache (MAMP, XAMPP, AppServ, or bare metal)
- SMTP access (for email notifications)

#### Steps

```bash
# 1. Clone the repository
git clone https://github.com/ErenYALAZ/OVBP.git
cd OVBP

# 2. Create the .env file
cp .env.example .env
```

Edit the `.env` file:

```env
DB_HOST=127.0.0.1
DB_NAME=ovbp
DB_USER=root
DB_PASS=

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USER=mail@example.com
SMTP_PASS=

MAIL_TEST_MODE=true
MAIL_TEST_EMAIL=test@example.com
```

```bash
# 3. Set up the database
# Run tools/install.php via phpMyAdmin or MySQL CLI,
# or import the SQL files directly

# 4. Start your web server and open in browser
http://localhost/OVBP/
```

---

### 📁 Project Structure

```
OVBP/
├── 📄 index.php              # Main application (dashboard)
├── 📄 login.php              # Login screen
├── 📄 logout.php             # Session logout
├── 📄 db.php                 # Database connection & helper functions
├── 📄 secrets.php            # Email config (reads from .env)
├── 📄 process_request.php    # Request processing & email dispatch
├── 📄 forgot_password.php    # Password reset
├── 📄 view_doc.php           # Secure document viewer
├── 📄 clear_notifs.php       # Notification clearing
├── 📁 assets/                # CSS, images, document templates
├── 📁 mail/                  # PHPMailer library
├── 📁 uploads/               # User-uploaded documents (git-ignored)
├── 📁 tools/                 # Setup & admin utilities
└── 📁 database_files/        # Database schema files
```

---

### ⚠️ Legal Notice

This software was developed exclusively for **Magna Seating**.  
All intellectual property rights are owned by **Eren Yalaz** under Turkish Copyright Law (FSEK No. 5846).  
Unauthorized use, copying, or distribution will result in immediate legal action.

---

<div align="center">

**Developed with ❤️ by [Eren Yalaz](https://github.com/ErenYALAZ)**  
[![GitHub](https://img.shields.io/badge/GitHub-ErenYALAZ-181717?style=flat-square&logo=github)](https://github.com/ErenYALAZ)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-eren--yalaz-0A66C2?style=flat-square&logo=linkedin)](https://linkedin.com/in/eren-yalaz-1627a9253)

*© 2026 Eren Yalaz. All Rights Reserved.*

</div>
