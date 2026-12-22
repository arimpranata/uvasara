=== Uvasara Kamera Tamu ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 3.3.3
License: GPLv2 or later

Setiap undangan digital mendapat QR dan tombol "Buka Kamera Tamu". Tamu memotret dari ponsel
(tanpa aplikasi) pada tanggal yang ditentukan, 15 foto per tamu. Foto tersimpan di website dan
tampil sebagai galeri di halaman undangan, tepat di atas Salam Penutup.

== Bersama Undangan Digital Bali 2.2+ ==
Pasang Undangan Digital Bali versi 2.2.0 (paket ini) lalu Uvasara Kamera Tamu. Semua tersambung:

* Editor undangan (portal /akun/ maupun wp-admin) mendapat grup tab "Kamera Tamu":
  - Pengaturan Kamera: aktif/nonaktif, tanggal kamera dibuka, jam buka & tutup, judul galeri,
    kalimat ajakan. Kosongkan tanggal untuk memakai tanggal acara; zona waktu mengikuti
    tab Waktu & Tempat (WIB/WITA/WIT). Di luar tanggal & jam itu kamera tidak bisa dipakai.
  - Galeri Foto: QR (unduh PNG), tautan kamera, jumlah foto/tamu, unduh semua (.zip), serta
    tampilkan / sembunyikan / hapus tiap foto.
* Menu khusus "Galeri Foto":
  - Portal pemilik: /akun/galeri/ (semua undangan) dan /akun/galeri/{id}/ (kelola satu undangan).
  - Tombol "Galeri Foto (n)" di kartu dashboard dan di bilah link editor.
  - wp-admin: Undangan → Galeri Foto.
* Halaman undangan: bagian Kamera Tamu + galeri muncul di atas Salam Penutup, mengikuti
  warna tema undangan. Galeri memuat foto baru tiap 20 detik selama acara.
* Nama tamu dari link pribadi (?kepada=Nama) otomatis terisi di kamera; bingkai polaroid memakai
  nama panggilan dari tab Sampul.

Dengan Undangan Digital Bali versi lama (tanpa hooks), galeri tetap tampil di akhir halaman.

== Pindah dari Adsterra Kamera Tamu ==
1. Nonaktifkan Adsterra Kamera Tamu (jangan dihapus dulu).
2. Unggah & aktifkan Uvasara Kamera Tamu.
3. Foto, data tamu, pengaturan, jadwal kamera, dan kunci QR dipindahkan otomatis, jadi QR yang
   sudah tercetak tetap berlaku. Tamu yang sudah bergabung tetap dikenali.
4. Setelah galeri tampil normal, Adsterra Kamera Tamu boleh dihapus.
Selama Adsterra Kamera Tamu masih aktif, Uvasara Kamera Tamu menunggu dan menampilkan pemberitahuan.

== Pemasangan ==
1. Aktifkan Undangan Digital Bali 2.2.0.
2. Plugin → Tambah Baru → Unggah Plugin → uvasara-kamera-tamu.zip → Aktifkan.
3. (Otomatis sejak 2.0.2) Aturan alamat disegarkan sendiri setelah pemasangan/pembaruan.
4. (Opsional) Pengaturan → Kamera Tamu: jatah foto (bawaan 15), filter, bingkai polaroid,
   moderasi (foto menunggu persetujuan), galeri otomatis.

== Jenis undangan lain ==
Plugin juga bisa dipakai untuk jenis konten lain: pilih di Pengaturan → Kamera Tamu, isi meta key
tanggal acara (atau isi waktu manual di kotak "Kamera Tamu" pada layar ubah), lalu pakai
shortcode [galeri_tamu] dan [qr_kamera_tamu].

== Cara kerja ==
- QR membuka web app kamera /kamera-tamu/{id}/{kunci}/ (kunci acak per undangan).
- Foto diolah di ponsel (potong 4:5, filter, bingkai polaroid), diunggah ke Media WordPress
  (terlampir ke undangan) dan dicatat di tabel {prefix}uvk_foto; tamu di {prefix}uvk_tamu.
- Pengelola undangan yang login bisa memotret di luar tanggal untuk uji coba.

== Hooks ==
do_action( 'uvk_galeri', $post_id ) — cetak galeri di tema.
do_action( 'uvk_photo_saved', $foto_id, $post_id, $tamu ) — setelah foto tersimpan.

== Catatan ==
- Kamera ponsel hanya bisa dibuka lewat HTTPS.
- Jatah 15 foto dihitung per perangkat (cookie). Foto yang dihapus mengembalikan jatah tamu itu;
  foto yang disembunyikan tidak.
- Jangan cache /kamera-tamu/* dan /wp-json/uvk/*.
- Menghapus plugin menghapus tabel & pengaturan; foto di Media tetap ada.
- QR memakai pustaka qrcode-generator (MIT).

== Changelog ==
= 3.3.3 =
* Nama paket: Bronze → Siki, Silver → Kalih, Gold → Tige, Titanium → Papat.

= 3.3.2 =
* Pembaruan otomatis dari GitHub (arimpranata/uvasara): versi baru muncul di Dasbor → Pembaruan dan bisa dipasang dengan satu klik.

= 3.3.1 =
* Batas Kamera Tamu baru: maksimal 25 peserta dan 150 foto per acara, 15 foto per peserta. Diterapkan otomatis sekali ke pengaturan yang tersimpan; tetap bisa diubah di Pengaturan → Kamera Tamu.

= 3.3.0 =
* Huruf Playfair Display + Plus Jakarta Sans di-host sendiri (tanpa Google Fonts), senada dengan tema.

= 3.2.0 =
* Kamera Tamu aktif otomatis untuk undangan berpaket Gold atau Titanium (Undangan Digital Bali 2.4+).

= 3.1.3 =
* Jalur kompatibilitas aturan rewrite versi awal dihapus.

= 3.1.2 =
* Teks memakai Figtree.

= 3.1.1 =
* Huruf baru yang lebih mudah dibaca (Lora, Plus Jakarta Sans) di kamera, galeri, dan bingkai foto.

= 3.1.0 =
* Galeri terbuka setelah kamera ditutup (bawaan). Centang "Tampilkan foto langsung selama acara" untuk perilaku lama.
* Foto ditulis ulang di server: metadata (GPS, perangkat) dihapus, sisi terpanjang 2048 px, nama berkas acak.
* Batas laju gabung & unggah, batas tamu dan foto per undangan.
* Foto tamu tidak muncul di REST media WordPress dan halaman lampiran.
* Pemberitahuan persetujuan di halaman kamera.
= 3.0.0 =
* Nama baru: Uvasara Kamera Tamu (sebelumnya Adsterra Kamera Tamu). Fungsi & data memakai prefix uvk_
  (tabel {prefix}uvk_tamu & {prefix}uvk_foto, REST /wp-json/uvk/v1/, text domain uvasara-kamera).
* Migrasi otomatis dari Adsterra Kamera Tamu: tabel, pengaturan, kunci QR, jadwal, dan tamu.
= 2.0.2 =
* Perbaikan: tombol kamera membuka beranda bila aturan alamat lama masih tersimpan.
* Tombol terkunci terbuka sendiri saat waktunya tiba; halaman kamera tidak di-cache; jam dalam zona undangan.
= 2.0.1 =
* Tombol "Siapkan Kamera Tamu" nonaktif dengan ikon kamera tertutup sebelum waktunya.
= 2.0.0 =
* Tab editor "Kamera Tamu", menu "Galeri Foto", kamera hanya pada tanggal yang ditentukan, 15 foto, galeri di atas Salam Penutup.
