# 🚀 Panduan Multi-Deployment & Central Staging (IamJOS)

Dokumen ini menjelaskan arsitektur **Multi-Deployment Management** IamJOS menggunakan model **2-Tier Git Flow (`staging` → `main`)** dengan **1 Central Staging (`staging.iamjos.id`)** dan banyak domain production.

---

## 1. Arsitektur Branch & Environment (2-Tier Flow)

Karena seluruh website jurnal menggunakan **1 kode sumber IamJOS yang sama** (dibedakan oleh `.env` dan database masing-masing), kita menggunakan **1 Central Staging** sebagai gerbang QA tunggal sebelum rilis ke seluruh domain produksi:

| Branch | Environment | Domain / Target | Path VPS (aaPanel) | Fungsi Utama |
| :--- | :--- | :--- | :--- | :--- |
| **`staging`** | **Central Staging** | `https://staging.iamjos.id` | `/home/wwwroot/staging.iamjos.id` *(atau secret `STAGING_PATH`)* | Gerbang QA tunggal untuk menguji fitur & migrasi DB sebelum masuk ke production. |
| **`main`** | **Multi-Production** | `https://multilingualjournal.org` *(aktif)* + katalog tenant lain (`iamjos.id`, `ejournal.apdesyi.or.id`, dll.) | `/home/wwwroot/<domain>` | Rilis produksi stabil untuk seluruh domain aktif atau per-domain via *Selective Deploy*. |

---

## 2. Alur Kerja Harian (Anti Branch-Drift)

1. **Selalu mulai dari `main` atau `staging` terbaru**:
   ```bash
   git checkout staging
   git pull origin main
   ```
2. **Kerjakan fitur di branch fitur (opsional) atau langsung di `staging`**, lalu push ke `staging`:
   ```bash
   git push origin staging
   ```
   ➡️ GitHub Actions otomatis men-deploy ke **`https://staging.iamjos.id`**.
3. **Uji di Browser pada `https://staging.iamjos.id`**.
4. **Promosi ke Production (`main`)**:
   Setelah terverifikasi mulus di `staging.iamjos.id`, buat Pull Request `staging` → `main` (atau merge fast-forward):
   ```bash
   git checkout main
   git pull origin main
   git merge staging
   git push origin main
   ```
   ➡️ GitHub Actions otomatis men-deploy ke semua target produksi yang berstatus `"active": True` (saat ini `multilingualjournal.org`).

---

## 3. Selective Manual Deploy (Deploy ke 1 Domain Saja Tanpa Push)

Kapan pun Anda ingin men-deploy ke **1 domain tertentu saja** (misal hanya ke `iamjos-id` atau `ejournal` yang berstatus `"active": False` pada katalog otomatis):

1. Buka repositori GitHub → tab **Actions** → pilih **CI/CD Pipeline — IAMJOS (Multi-Deployment & Central Staging)**.
2. Klik tombol **Run workflow** di kanan atas.
3. Pilih branch (`main` atau `staging`) dan pilih **Target** dari dropdown (`multilingualjournal`, `iamjos-id`, `ejournal`, `staging`, dll.).
4. Klik **Run workflow**.

---

## 4. Proteksi Keamanan Otomatis di `staging.iamjos.id` (Staging Safety Shield)

Saat aplikasi berjalan dengan `APP_ENV=staging` atau diakses dari subdomain `staging.*`, sistem otomatis mengaktifkan 4 pengaman:

1. **Anti-Duplikat Google Scholar (`X-Robots-Tag`)**: Middleware `StagingEnvironmentShield` menyuntikkan HTTP header `X-Robots-Tag: noindex, nofollow, noarchive` di seluruh halaman & file PDF.
2. **Dynamic `robots.txt` Block**: `https://staging.iamjos.id/robots.txt` otomatis mengembalikan `Disallow: /`.
3. **Email & WhatsApp Shield**:
   - Pengiriman email keluar otomatis ditahan ke `storage/logs/laravel.log` (`mail.default = log`) dan tidak ditimpa oleh kredensial SMTP database produksi. *(Opsional: isi `STAGING_MAIL_TO=email-anda@domain.com` di `.env` staging jika ingin semua email uji coba dialihkan ke inbox Anda).*
   - Pengiriman WhatsApp (`WaGateway`) otomatis di-skip ke log kecuali `STAGING_ALLOW_LIVE_WA=true`.
4. **Crossref DOI Shield**: Auto-deposit DOI ke Crossref (`PublicationObserver`) otomatis dinonaktifkan kecuali `STAGING_ALLOW_CROSSREF_DEPOSIT=true` agar klik *Publish* di staging tidak pernah menimpa URL DOI asli di Crossref.

---

## 5. Setup Sekali Jalan untuk `staging.iamjos.id` di aaPanel VPS

1. **DNS**: Buat *A Record* `staging.iamjos.id` mengarah ke IP VPS Anda.
2. **aaPanel Website**:
   - Tambahkan site `staging.iamjos.id` dengan Root Directory `/home/wwwroot/staging.iamjos.id/public` (setelah deploy pertama) + aktifkan SSL Let's Encrypt dan PHP 8.4.
3. **Database Terisolasi**:
   - Buat database PostgreSQL khusus bernama **`iamjos_staging`** (jangan pernah berbagi database dengan domain produksi!).
   - Anda bisa menyalin snapshot data dari salah satu jurnal produksi ke `iamjos_staging` untuk bahan pengujian realistis, lalu sesuaikan `DB_DATABASE=iamjos_staging` dan `APP_ENV=staging` di `/home/wwwroot/staging.iamjos.id/.env`.
