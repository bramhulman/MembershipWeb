# Panduan Pengguna — DreamPos Membership Web (`Din Taifung Membership`)

Panduan lengkap penggunaan dan konfigurasi aplikasi **DreamPos Membership** (`D:\PCL\MembershipWeb`) untuk manajemen keanggotaan, aturan perolehan poin (*Earning Point*), penukaran poin (*Redeem*), manajemen member, laporan, dan hak akses pengguna.

---

## 1. Login, Hak Akses (Role), & Lupa Password OTP

### A. Login
- Buka URL aplikasi (lokal: `http://127.0.0.1:8001/login`).
- Masukkan **Username atau Email** dan **Password**, lalu klik **Sign In**.
- Jika lupa password, klik **Forgot Password?** → masukkan **Email** terdaftar → cek OTP 6-digit di email → masukkan OTP dan password baru.

### B. Tipe User (`role_type`) & Pembatasan Akses
1. **Management (All Access)** (`management_all`):
   - Akses penuh ke seluruh outlet & brand pada branch.
   - Dapat mengubah pengaturan **Member Level & Point Rules**, mengelola **Branch Users** (Tambah, Edit, Soft Delete, Restore), serta mengganti **Logo & Judul Branch** (klik 2 kali pada logo di pojok kiri atas).
2. **Management (Multi-Outlet)** (`management_limited`):
   - Akses ke beberapa outlet yang dipilih pada `cld_userxstore`.
   - Menu **Member Level & Point Rules** bersifat *Read-Only*.
3. **Outlet Manager** (`outlet_manager`):
   - Hanya dapat mengakses data 1 outlet yang ditugaskan.
4. **Member** (`member`):
   - Hanya melihat profil keanggotaan pribadi, saldo poin, histori transaksi, dan katalog reward yang berlaku di outletnya.

### C. Pembatasan Report (`rptf` & `rptPriv`)
- **`rptf` (Report Access)**:
  - `0` (*Restricted*): Menu **Member Reports** disembunyikan dan akses report diblokir.
  - `1` (*Standard*) atau `5` (*Full*): Dapat membuka seluruh menu **Member Reports**.
- **`rptPriv` (View Revenue)**:
  - `1` (*Allowed*): Nominal uang (`Subtotal`, `Tax`, `Service`, `Disc`, `Total`, `Grand Total`) tampil normal.
  - `0` (*Hide Revenue*): Nominal uang disensor menjadi **`Restricted`**, user hanya melihat jumlah transaksi dan poin.

---

## 2. Pengaturan Earning Point (`Member Level & Point Rules`)

Menu **Member Level & Points** terdiri dari 3 bagian utama. Hanya user **Management (All Access)** yang dapat menyimpan perubahan.

### A. Quick Point Rule Setup (Pengaturan Perolehan Poin)
Digunakan untuk mengatur rumus berapa poin yang didapatkan member setiap kali berbelanja di POS. Anda dapat memakai tombol **Preset 1-Klik** di bagian kanan atas kartu (`10rb = 1 Pt`, `Cashback 5%`, atau `100rb = 1 Pt`) untuk langsung mengisi form dan melihat estimasinya di **Live Simulator**.

| Field | Penjelasan | Contoh Penggunaan |
| :--- | :--- | :--- |
| **Member Tier** | Pilih tier/level member yang akan diatur (`MemberDTF`, `MemberCT`, dll.). | `MemberDTF (1.00x)` |
| **Calculation Type** | Pilih metode perhitungan poin:<br>• **Type 1: Nominal Spend Step** (`PER_STEP`): Poin dihitung berdasarkan kelipatan nominal belanja.<br>• **Type 2: Percentage of Subtotal** (`PERCENT`): Poin dihitung berdasarkan persentase dari nilai transaksi. | Lihat contoh di bawah |
| **Spend Step (Rp)** *(Type 1)* | Kelipatan nominal belanja (Rp) untuk mendapatkan poin. | `10000` (setiap Rp 10.000) |
| **Points Earned per Step** *(Type 1)* | Jumlah poin yang didapat per 1 kelipatan `Spend Step`. | `1` (dapat 1 poin) |
| **Earn Percentage (%)** *(Type 2)* | Persentase poin yang didapat dari `Base Amount`. | `10` (10% dari transaksi) |
| **Base Amount** | Dasar nilai transaksi yang dihitung:<br>• `After Discount`: Subtotal dikurangi diskon (sebelum tax & service).<br>• `Subtotal`: Subtotal kotor sebelum diskon, tax, dan service.<br>• `Total Incl. Tax`: Grand Total termasuk tax & service. | `After Discount` *(disarankan)* |
| **Minimum Transaction (Rp)** | Nilai transaksi minimal agar transaksi berhak mendapat poin. Isi `0` jika tanpa minimal. | `100000` (minimal belanja Rp 100.000) |
| **Deactivate existing active PURCHASE rules** | Jika dicentang, aturan `PURCHASE` lama untuk tier yang sama otomatis dinonaktifkan agar tidak terjadi perhitungan ganda (*double point*). | **Centang** untuk mengganti aturan lama |

#### Fungsi & Cara Kerja Centang `Deactivate existing active PURCHASE rules for this tier`
Checkbox ini mengatur apa yang terjadi pada rule transaksi (`TriggerEvent = 'PURCHASE'`) yang **sudah ada dan masih aktif** untuk **Member Tier yang sedang dipilih**:
- **Jika Dicentang (Default — Disarankan untuk aturan utama):**
  - Sebelum menyimpan rule baru, sistem menonaktifkan (`IsActive = 0`) seluruh rule `PURCHASE` lama milik tier tersebut (tier lain tidak terpengaruh).
  - Hasilnya: **hanya 1 rule baru** yang aktif untuk tier itu, sehingga **tidak terjadi perhitungan ganda (*double point*)** saat transaksi di POS.
- **Jika Tidak Dicentang:**
  - Rule `PURCHASE` lama untuk tier tersebut tetap dibiarkan `Active` (`IsActive = 1`).
  - Karena rule baru dibuat dengan `StackMode = 'STACK'`, saat member berbelanja di POS, **poin dari rule lama dan rule baru akan dijumlahkan bersama**.
  - Opsi tidak dicentang hanya cocok jika Anda memang sengaja ingin menumpuk dua rule sekaligus (misalnya rule reguler tetap jalan + ditambah rule bonus promo sementara).

#### Contoh Perhitungan Earning Point:
- **Skenario Type 1 (Nominal Kelipatan)**:
  - Pengaturan: `Spend Step = 10000`, `Points Earned per Step = 1`, `Base Amount = After Discount`, `Min Trans = 0`.
  - Transaksi member (`After Discount`) = **Rp 125.000**.
  - Perhitungan: $\lfloor 125.000 / 10.000 \rfloor \times 1 = \mathbf{12\text{ poin}}$ (pembulatan ke bawah / `FLOOR`).
- **Skenario Type 2 (Persentase)**:
  - Pengaturan: `Earn Percentage = 10%`, `Base Amount = Subtotal`.
  - Transaksi member (`Subtotal`) = **Rp 125.000**.
  - Perhitungan: $\lfloor 125.000 \times 10\% \rfloor = \mathbf{12.500\text{ poin}}$ (cocok jika 1 poin = Rp 1).
- **Live Simulator**: Gunakan kotak **Live Simulator** di bawah form untuk menguji estimasi poin dengan memasukkan nominal di kolom **Sample Bill (Rp)** sebelum menekan tombol **Apply Quick Point Rule**.

---

## 3. Pengaturan Redeem & Tier Multiplier (`Redeem & Tier Multiplier Settings`)

Kartu di sebelah kanan digunakan untuk mengatur **nilai tukar poin saat redeem**, **batas penukaran**, **masa berlaku poin**, serta **pengali tier** (`cld_pointsetting` & `cld_membertype`).

| Field | Penjelasan | Contoh & Efek di POS |
| :--- | :--- | :--- |
| **Member Tier** | Pilih tier member yang ingin dilihat/diubah pengaturannya. Saat tier diganti, form otomatis memuat setting yang tersimpan. | `MemberDTF` |
| **Earn Multiplier (x)** | Pengali poin khusus untuk tier ini terhadap rule dasar (`cld_membertype.EarnMultiplier`). | `1.00` = normal, `1.50` = member tier ini mendapat 1,5× lebih banyak poin. |
| **Point Value (Rp / Pt)** | Nilai dasar 1 poin untuk referensi/akuntansi earning. | `1.00` atau `1000.00` |
| **Redeem Value (Rp / Pt)** | **Nilai tukar rupiah per 1 poin saat member membayar / menukar poin di POS.** | Jika diisi `50000.00`, maka **1 poin = potongan Rp 50.000**. Jika diisi `1000.00`, maka **1 poin = Rp 1.000**. |
| **Min Redeem Pt** | Jumlah poin minimal yang harus dimiliki/ditukar member dalam 1 transaksi redeem. | `10.00` (member baru boleh redeem jika menukar minimal 10 poin). |
| **Redeem Step (Pt)** | Kelipatan jumlah poin yang dapat ditukar dalam 1 transaksi redeem. | `1` (bebas per 1 poin) atau `5` (harus kelipatan 5 poin: 5, 10, 15, dst.). |
| **Max Redeem (%)** | Batas maksimal persentase dari total tagihan yang boleh dibayar menggunakan poin. | `50.00` (untuk tagihan Rp 200.000, maksimal pembayaran dengan poin adalah Rp 100.000; sisanya wajib dibayar tunai/QRIS/kartu). Isi `100` jika boleh bayar penuh dengan poin. |
| **Expiry (Months)** | Masa berlaku poin sejak transaksi (dalam bulan). | `12` (poin kedaluwarsa 12 bulan setelah diperoleh). |

> **Live Redeem Preview & Tips:** Di bawah form tersedia kotak **Live Redeem Preview** (simulasi tagihan Rp 200.000 dengan saldo 100 poin) untuk mengecek langsung maksimal poin & potongan rupiah yang berlaku sebelum menekan **Save Point Settings**.

---

## 4. Mengedit Data Langsung dengan Klik Baris Tabel

Pada seluruh tabel utama (**Active & Historical Point Rules**, **Members**, dan **Branch Users**), Anda **cukup mengklik di mana saja pada baris data yang diinginkan** (tidak harus menekan tombol kecil di kolom kanan) untuk membuka jendela popup detail & update:
1. **Tabel `Active & Historical Point Rules`**: Klik baris mana saja untuk membuka popup **Point Rule Detail** (mengubah nama rule, tier, tipe kalkulasi, nominal step/persen, base amount, min trans, atau status aktif). Tombol **Toggle** di kanan tetap berfungsi untuk aktif/nonaktif cepat.
2. **Tabel `Members`, Undangan Email Kasir & QR Pendaftaran Mandiri (`/join`)**:
   - **Skenario 1 (Di Kasir — Kirim Link via Email):** Klik tombol ikon **Pesawat Kertas (`Invite`)** di menu **Members**, cukup masukkan **Email pelanggan** dan pilih **Outlet asal** → sistem langsung mengirim link `/join?outlet=<KODE>&email=<EMAIL>` ke email pelanggan untuk melengkapi pendaftaran dari HP.
   - **Skenario 2 (Scan QR Code di Meja/Kasir):** Klik tombol ikon **QR Code** di sebelah tombol `+ Add` untuk membuat & mengunduh PNG **QR Registration Poster** (mengarah ke `/join?outlet=<KODE>`) agar pelanggan dapat langsung mendaftar mandiri dari HP.
   - Klik baris member untuk membuka popup **Edit Member** (nomor HP otomatis dinormalisasi `628...` &rarr; `08...` dan dicek anti-duplikat HP/Email). Di kotak pencarian *Search Member*, tekan `Enter` untuk langsung mencari.
3. **Tabel `Branch Users`**: Klik baris user untuk membuka popup **Edit User** (mengubah role, outlet yang diizinkan, akses `rptf`/`rptPriv`, atau reset password).

---

## 5. Fitur Lainnya
- **Loyalty Impact & RFM Report** *(di menu Member Reports → Loyalty Impact & RFM)*:
  - **Member vs Non-Member (Sales Lift):** Membandingkan kontribusi omzet, jumlah transaksi, serta kenaikan rata-rata nilai struk (**AOV Lift**) member dibanding non-member.
  - **Repeat Visit Rate:** Mengukur persentase member aktif yang kembali bertransaksi ≥ 2x pada periode terpilih.
  - **Promo ROI & Point Liability:** Menampilkan nilai poin yang ditukar (redeem) vs omzet dari member yang me-redeem, rasio biaya promo terhadap omzet member, serta estimasi kewajiban rupiah atas poin beredar.
  - **Segmentasi RFM + Promo Email:** Mengelompokkan member (*Champions, Loyal, Potential, New, At Risk, Dormant*) lengkap dengan filter segmen dan tombol kirim **Promo Email** 1-klik.
- **Pengingat Poin Kedaluwarsa Otomatis via Email**:
  - Sistem terjadwal setiap hari pukul `09:00` (`php artisan portal:send-expiry-reminders --days=14`) untuk mengecek poin aktif (`RemainingPoint > 0`) yang akan kedaluwarsa dalam 14 hari dan mengirim Email pengingat (maksimal 1 pengingat per 7 hari per member).
  - Manajemen juga dapat memantau jumlah member yang poinnya akan kedaluwarsa pada kartu **Point Liability** di **Executive Dashboard** dan menekan tombol **Remind** kapan saja.
- **Welcome Email & Unsubscribe Promo (Kepatuhan UU PDP)**:
  - Setiap member baru yang mendaftar (lewat QR `/join` maupun input staf di menu **Members**) otomatis menerima **Welcome Email** berisi nomor member, info welcome bonus (jika ada), dan link login Portal Member via OTP Email.
  - Setiap Email Promo dan Pengingat Poin Kedaluwarsa menyertakan link **Unsubscribe** bertanda tangan digital (`/promo/unsubscribe/{member}`). Jika member mengklik Unsubscribe (`promo_opt_in = 0`), sistem otomatis menghentikan pengiriman email promosi kepada member tersebut (login OTP Email tetap berjalan).
- **Pagar Pengaman Anggaran Promo (*Budget Guardrails*) & Cara Menentukan Cost Dasar Promosi**:
  - **Rumus Biaya Promosi Bulanan (MTD):**
    `Total Promo Cost = (Poin Diredeem × RPointValue) + SUM(HPP / RealCost Voucher Reward yang Ditukar)`
  - **Cara Manajemen Menentukan Batas Anggaran (`monthly_budget_pct`):**
    1. Tentukan **Gross Margin rata-rata** usaha (misal F&B: 60%–65%).
    2. Sisihkan porsi anggaran marketing/loyalitas yang aman dari omzet (umumnya **2% – 5% dari omzet bulanan**, default sistem **3.0%**).
    3. Isi **HPP (`RealCost`)** pada setiap reward di menu **Rewards** (ikon pensil pada kolom *HPP (Real Cost)*) agar biaya yang dihitung adalah **modal riil** (misal menu jual Rp 50.000, HPP Rp 18.000 → cost = Rp 18.000, bukan Rp 50.000).
    4. Sistem memberi peringatan **Warning (Kuning)** saat biaya promo mencapai **80%** batas anggaran dan **Limit Exceeded (Merah)** saat mencapai **100%**.
- **Laporan Anomali Poin & Kohort Retensi** *(di menu Member Reports → Anomaly & Cohort)*:
  - **6-Month Retention Cohort:** Mengukur % member baru tiap bulan bergabung yang kembali bertransaksi di Bulan ke-0, +1, +2, dan +3.
  - **Point Adjustment Anomalies:** Menyorot transaksi *adjust* manual dengan nominal ≥ batas ambang (`anomaly_point_threshold`, default `50` pts) atau yang tidak memiliki catatan alasan, beserta rekap per staf.
- **Outlets & Brands**: Daftar brand dan outlet yang dapat diakses oleh akun Anda (*View Only*).
- **Rewards**: Katalog hadiah/voucher (`cld_gift`) beserta stok yang tersedia di masing-masing outlet yang Anda akses.
- **Member Reports** (9 Laporan Standar DreamPos):
  - *Member Sales Summary*, *Member Sales Detail*, *Top Member Spending*, *Top Member Visit*, *Member Trans Point*, *Member Bonus Point*, *Member POS Transactions*, *Member Reward Point*, dan *Point Adjustment History*.
  - Mendukung filter **From Date**, **To Date**, **Brand**, **Outlet**, **Member No**, serta **Export CSV** dan **Print**.
- **Branch Users** *(khusus Management All)*:
  - Mendukung **Soft Delete** (ikon user-slash): user yang dihapus menjadi *Inactive* dan dapat di-**Restore** kapan saja.
- **Custom Logo Branch** *(khusus Management All)*:
  - Klik **2 kali** pada logo di pojok kiri atas (**Din Taifung Membership**) untuk mengunggah logo baru (`PNG/JPG/SVG/WEBP`, maks 2 MB) atau mengubah judul tampilan.
