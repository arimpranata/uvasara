=== Uvasara ===
Tema WordPress Uvasara — album foto bersama & undangan digital untuk upacara dan acara.
Gaya Bali modern yang terang, hangat dan dreamy, dengan sentuhan klasik wayang (gunungan, patra, bingkai gapura).

== Pemasangan ==
1. Tampilan → Tema → Tambah Baru → Unggah Tema → pilih uvasara.zip → Aktifkan.
2. Pengaturan → Permalink → pilih "Nama tulisan" → Simpan (wajib, agar /album/... berfungsi).
3. Pengaturan → Umum → centang "Siapa saja bisa mendaftar" (agar penyelenggara bisa membuat akun).
4. Buat halaman dan pilih Templat (panel kanan editor):
   - "Harga"            → mis. /harga/
   - "Buat Album"       → mis. /buat-album/   (tujuan tombol "Buat album gratis")
   - "Album Saya"       → mis. /album-saya/
   - "Untuk Acara"      → satu halaman per jenis acara (Pawiwahan, Otonan, Metatah, Pesta).
                          Judul = judul hero, Kutipan = deskripsi hero.
5. Pengaturan → Membaca → Beranda menampilkan "Halaman statis" (sembarang halaman) dan
   "Halaman tulisan" = halaman "Kabar" agar blog punya alamat sendiri.
6. Tampilan → Menu: atur Menu Utama & menu footer (Produk, Untuk Acara, Sumber, Legal).
   Selama belum diatur, tema menampilkan menu bawaan.
7. Tampilan → Sesuaikan → Uvasara: promo, teks hero, video YouTube, statistik,
   paket harga, kontak, cookie & Google Analytics.

== Konten ==
- Kisah Tamu  (menu admin): testimoni/contoh album di slider beranda.
- Tanya Jawab (menu admin): FAQ; kelompok "Umum" tampil di beranda, "Harga" di halaman harga.
- Album Acara (menu admin): semua album. Admin bisa mengubah kuota tamu per album.
  Album gratis = 5 tamu (ubah lewat filter `uvasara_free_guest_quota`).

== Cara kerja album ==
- Penyelenggara membuat album → mendapat QR, tautan, kartu meja siap cetak, dan unduh .zip.
- Tamu memindai QR, mengisi nama (tanpa akun/aplikasi), lalu memotret dari peramban.
  Foto diolah di ponsel tamu: preset film (Kamasan, Prada, Batuan, Kelir, Segara, Senja Ubud),
  butir film, vinyet, dan bingkai polaroid bertuliskan nama acara.
- Gambar tersingkap: langsung / setelah acara / waktu tertentu. Sebelum itu tamu melihat
  hitung mundur "di balik kelir"; penyelenggara bisa pratinjau.
- Kode akses opsional, batas jepretan per tamu, buku tamu "Doa restu".

== Catatan ==
- Kamera peramban butuh HTTPS.
- Jangan cache halaman /album/* (formulir memakai nonce WordPress).
- Pembayaran (Midtrans/QRIS) belum terhubung: halaman harga menampilkan paket & logo,
  kuota tamu dinaikkan manual oleh admin di layar "Atur Album".
- Bahasa: teks memakai text domain `uvasara`; pengalih ID/EN muncul otomatis bila
  Polylang atau WPML aktif.
- QR memakai pustaka qrcode-generator (MIT) yang disertakan di assets/vendor.

== Foto ==
Foto contoh di assets/img berasal dari Pexels (lisensi Pexels: bebas dipakai, tanpa atribusi wajib):
- https://www.pexels.com/photo/34905650/  (hero.jpg)
- https://www.pexels.com/photo/34932597/  (pasangan-1.jpg)
- https://www.pexels.com/photo/34932592/  (pasangan-2.jpg)
- https://www.pexels.com/photo/34905649/  (pasangan-3.jpg)
- https://www.pexels.com/photo/34905643/  (pasangan-4.jpg)
- https://www.pexels.com/photo/18258610/  (ragam-bali.jpg, preset-prada.jpg)
- https://www.pexels.com/photo/992711/    (ragam-agung.jpg, preset-kamasan.jpg)
- https://www.pexels.com/photo/3578784/   (ragam-pantai.jpg)
- https://www.pexels.com/photo/7945026/   (preset-batuan.jpg)
- https://www.pexels.com/photo/3650423/   (preset-kelir.jpg)
- https://www.pexels.com/photo/3818088/   (preset-senja.jpg)
- https://www.pexels.com/photo/5729053/   (ragam-modern.jpg)
- https://www.pexels.com/photo/34885369/  (ragam-taman.jpg, preset-segara.jpg)
Ganti dengan foto karya sendiri (nama berkas sama) sebelum situs tayang.

== Integrasi Undangan Digital Bali & Uvasara Kamera Tamu ==
Bila plugin Undangan Digital Bali aktif:
- Tombol utama berubah menjadi "Buat undangan gratis" → /akun/baru/ (bisa diganti di Sesuaikan).
- "Masuk" → /akun/masuk/, "Undangan saya" → /akun/.
- Menu bawaan mendapat "Contoh Undangan" → /akun/contoh/wiwaha/.
Kamera Tamu & galeri foto undangan diatur oleh plugin Uvasara Kamera Tamu.

== Changelog ==
= 1.19.1 =
* Nama paket: Bronze → Siki, Silver → Kalih, Gold → Tige, Titanium → Papat. Artikel blog bawaan ikut diperbarui.

= 1.19.0 =
* Halaman harga: paket Bronze, harga coret saat promo, dan Pratinjau gratis sebagai baris pembuka.
* Bilah promo dan hitung mundur otomatis mengikuti promo aktif di Undangan → Promo; cache dibersihkan saat promo mulai dan berakhir.
* Halaman baru "Kerja Sama" untuk WO, EO, dan usaha lain dengan formulir permintaan penawaran.
* Program Mitra: paket Bronze ditandai tanpa komisi.
* Pembaruan dari GitHub kini mencakup semua paket Uvasara yang terpasang.

= 1.18.1 =
* Pembaruan otomatis dari GitHub (arimpranata/uvasara): versi baru muncul di Dasbor → Pembaruan dan bisa dipasang dengan satu klik.

= 1.18.0 =
* Menu utama: tautan "Mitra" setelah "Harga" (juga pada menu buatan admin), dan "Program Mitra" di footer.
* Halaman Mitra baru (dibuat otomatis saat admin membuka wp-admin): untuk siapa, cara kerja, tabel komisi per paket, tanya jawab, dan tombol "Daftar jadi mitra" ke portal.
* Istilah "Reseller" diganti "Mitra" di seluruh situs, termasuk portal dan wp-admin dari plugin Undangan Digital Bali (lewat filter terjemahan tema, tanpa mengubah plugin).
* SEO: judul & deskripsi Rank Math untuk halaman Mitra.

= 1.17.2 =
* Artikel blog baru (13 November 2026): "Fitur Undangan Digital Uvasara: RSVP, QR Kamera Tamu, dan Panduan Khas Bali", terpasang otomatis saat admin membuka wp-admin.
* Gambar unggulan artikel "Susunan Acara Pernikahan Adat Bali" yang dulu tersalin dari foto lama diganti foto lokal terbaru; salinan lama dihapus dari Media.
* Semua foto tema (termasuk preset film di halaman Fitur) kini memakai versi berkas di alamatnya, sehingga foto pengganti tidak lagi tertahan cache peramban/CDN.

= 1.17.1 =
* Hero: label "Mudah dibagikan / RSVP tertata / QR Kamera Tamu" dihapus; tombol "Buat pratinjau gratis" dan "Lihat contoh undangan" kini sebaris di semua layar (di ponsel: "Lihat contoh").
* Ponsel: foto hero di atas, lalu teks; ukuran foto mengikuti tinggi layar sehingga kedua tombol tetap terlihat di layar pertama (diuji pada 375×667 dan 390×844).
* Ponsel: banner cookie lebih ringkas dan muncul setelah pengunjung menggulir atau 8 detik, agar tidak menutupi tombol hero. Analitik tetap menunggu persetujuan.

= 1.17.0 =
* Copy baru "Undangan untuk Beragam Acara" mengikuti panduan branding: hero (label, judul, subjudul, tombol "Buat pratinjau gratis", teks bantuan), ringkasan lima manfaat, lima kategori acara yang sesuai editor, Kamera Tamu dan fitur khas Bali sebagai fitur pelengkap, serta tiga langkah cara kerja di beranda.
* Halaman Fitur, Harga, dan Contoh: judul dan pengantar baru; tombol paket "Pilih Silver/Gold/Titanium"; batas Kamera Tamu di dekat paket Gold dan Titanium diambil dari pengaturan plugin yang berlaku; kebijakan refund dan tautan Kebijakan Privasi di dekat cara bayar; tombol contoh "Gunakan tema ini".
* Tabel perbandingan dengan "undangan online umumnya" dihapus; yang dibandingkan hanya paket Uvasara.
* FAQ: pertanyaan baru (jenis acara, hanya untuk Bali?, batas Kamera Tamu, siapa yang melihat foto, kapan membayar) dijawab sesuai perilaku sistem.
* SEO: judul & deskripsi Rank Math baru untuk Beranda, Fitur, Harga, dan Contoh, diterapkan otomatis sekali; deskripsi schema produk diperbarui.
* Teks hero dan catatan harga lama yang tersimpan di Customizer direset sekali agar copy baru tampil.

= 1.16.1 =
* Hero: foto bergeser di dalam bentuk lengkung (gapura) dengan bingkai tipis dan puncak segitiga, tidak lagi tampil sebagai kotak di Safari/iPhone. Kliping memakai clip-path di lapisan tersendiri.

= 1.16.0 =
* Gaya "dreamy" di seluruh situs: langit pastel lembut di belakang halaman, permukaan kaca, judul miring bergradasi emas–mawar–lila, panel gelap bernuansa senja, bola cahaya di hero.
* Huruf baru yang elegan dan tegas: Playfair Display (judul) dan Plus Jakarta Sans (teks), di-host sendiri — tidak ada lagi permintaan ke Google Fonts.

= 1.15.1 =
* Tombol hero baru: tombol utama dengan panah emas dan keterangan "Gratis · bayar hanya saat terbit", tombol contoh dengan ikon putar.
* "Undangan yang sudah dibagikan" kini panel gelap dengan kartu bergaya layar ponsel; undangan tanpa foto sampul memakai foto jenis acaranya.
* Kartu jelajah diberi judul seksi, foto berbingkai lengkung, nomor, dan tombol "Buka"; di ponsel bisa digeser ke samping.
* Perbaikan: laci menu ponsel yang tertutup tidak lagi membuat halaman melebar/zoom-out di ponsel.

= 1.15.0 =
* Beranda: label "Untuk pawiwahan & acara keluarga" dihapus dari hero.
* Animasi hero baru: judul muncul per baris, kelopak jepun berjatuhan, notifikasi aktivitas tamu, foto album "tercetak", efek Ken Burns, ponsel melayang, dan parallax mengikuti kursor (mati otomatis bila pengguna memilih kurangi gerakan).
* Foto diganti dengan subjek Indonesia/Bali di seluruh situs: ragam, preset, dan foto jenis acara (wiwaha, otonan, ulang tahun, sweet seventeen, wisuda, grand opening, product launching, pameran, rapat) lewat tema tanpa mengubah plugin.

= 1.14.0 =
* Cache dibersihkan otomatis setiap kali tema atau plugin Uvasara diperbarui (LiteSpeed, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache, SiteGround, Breeze, Autoptimize, Cache Enabler, Hummingbird), plus tombol "Bersihkan cache" di bilah admin. Versi CSS/JS mengikuti waktu berkas.
* Teks diperbarui untuk Bridal Shower, Arisan, dan Sweet Seventeen (16 jenis acara).
= 1.13.0 =
* Blog: halaman Blog dibuat otomatis (Pengaturan Membaca diatur ke beranda statis; tampilan beranda tidak berubah) dan menu "Kabar" menjadi "Blog".
* 6 artikel awal langsung terbit, masing-masing dengan kategori, tag, gambar unggulan, tautan internal, dan meta Rank Math: rincian biaya pernikahan adat Bali (contoh RAB), cara membuat undangan digital, susunan acara pernikahan adat Bali, dewasa ayu menikah, 25 kata-kata undangan digital WhatsApp, dan Kamera Tamu.
* Gaya artikel: tabel yang bisa digeser di ponsel, daftar, kode, dan kotak catatan.
= 1.12.0 =
* SEO dengan Rank Math: menu Alat → SEO Uvasara berisi judul, deskripsi, dan kata kunci fokus untuk Beranda, Fitur, Harga, Contoh Undangan, Blog, dan halaman Untuk Acara; tombol "Terapkan ke Rank Math" (isian yang sudah diubah sendiri tidak ditimpa kecuali dicentang).
* Schema Product dengan penawaran per paket di halaman Harga (harga bisa tampil di hasil Google).
* Undangan dan album foto tamu (berisi data pribadi) dikeluarkan dari sitemap Rank Math dan diberi noindex.
= 1.11.0 =
* Beranda: bagian 2 berisi slider undangan yang sudah tayang (hanya yang disetujui pemiliknya) lalu slider contoh undangan; bagian 3 fitur unggulan bergaya bento dengan ilustrasi Kamera Tamu, RAB Pernikahan, editor visual, add-on, dan reseller.
* Halaman Fitur: ilustrasi khusus (kamera terbuka/tertutup, filter, galeri; tabel & grafik RAB; editor visual), ditambah bagian Add-on dan Program Reseller; tabel perbandingan paket lebih lengkap.
* Halaman Harga lebih detail: perbandingan paket, tabel harga add-on (diskon 30%), komisi reseller per paket, dan langkah pembayaran.
* Halaman Contoh Undangan: slider undangan tayang di atas.
* "Rencana Biaya" menjadi "RAB Pernikahan".
= 1.10.0 =
* Tombol "Pesan paket" di halaman Harga langsung ke pembayaran di portal (daftar dulu bila belum punya akun).
* Catatan harga: satu paket untuk satu undangan, add-on 30%, dan tautan Program Mitra.
* Tanya jawab: alur pesan & bayar diperbarui, ditambah pertanyaan program referral/reseller.
* Nomor WhatsApp bawaan 087769642500.
= 1.9.0 =
* Tanya jawab kembali di beranda dengan 10 pertanyaan yang paling sering ditanyakan (perangkat & izin kamera, keamanan data, masa aktif, retensi foto, kuota tamu, cara pesan, pengerjaan, beda paket, acara non-pernikahan, refund).
* Bagian Customizer baru "Kebijakan Layanan" untuk jawaban masa aktif, retensi foto, pengerjaan, dan refund.
* Tampilan beranda tidak lagi berpusat pada pernikahan: foto hero bergantian antar jenis acara, mockup galeri dan kamera memakai foto reuni, wisuda, pameran, dll.
* Footer "Jenis Acara" menaut ke kategori di halaman Contoh Undangan.
= 1.8.0 =
* Beranda dipadatkan: portofolio contoh undangan per kategori dan fitur unggulan; bagian lain diarahkan ke halamannya.
* Cara kerja, preset film, perbandingan, dan tanya jawab pindah ke halaman Fitur; kisah tamu ke Contoh Undangan.
* Menu utama memuat semua halaman (Beranda, Fitur, Contoh Undangan, Harga, Rencana Biaya); menu buatan admin
  otomatis ditambah halaman Fitur, Contoh Undangan, dan Harga sekali jalan.
* Header lebar penuh dan lebih lega; menu laci aktif di bawah 1100 px.

= 1.7.0 =
* Halaman baru Fitur, Harga, dan Contoh Undangan (per kategori), dibuat otomatis sekali jalan.
* Paket Pratinjau, Silver, Gold, Titanium mengikuti Undangan Digital Bali 2.4.
* Beranda menampilkan foto per jenis acara, bukan hanya pernikahan.

= 1.6.0 =
* Sisa nama lama tema dihapus. Templat album berganti nama menjadi single-uvasara_album.php, sehingga
  halaman album kembali memakai templat album (sebelumnya jatuh ke single.php).
* Kunci data album _mk_* menjadi _uvs_* (dipindahkan otomatis sekali jalan); kelas CSS mk-* menjadi uvs-*.
  Tamu yang sudah bergabung tetap dikenali.

= 1.5.3 =
* Teks hero menyebut jenis undangan baru (Otonan, Ngaben, wisuda, grand opening).

= 1.5.2 =
* Foto beranda diperbarui; setiap preset film menampilkan pasangan berbeda.
* Huruf kedua diganti menjadi Figtree.

= 1.5.1 =
* Teks bingkai foto album memakai Lora.

= 1.5.0 =
* Beranda: fokus Undangan Acara Online, bagian fitur Kamera Tamu & Rencana Biaya, perbandingan, dan ragam pasangan.
* Huruf baru yang lebih tebal dan mudah dibaca (Lora, Plus Jakarta Sans); kontras teks dinaikkan.
= 1.4.0 =
* Tombol utama menuju formulir daftar; penawaran disatukan: undangan pawiwahan + album QR tamu.
* Bagian #harga di beranda dengan empat paket (Tampilan → Sesuaikan → Uvasara → Harga), juga dipakai templat Harga.
* Testimoni contoh, angka penggunaan, nomor contoh, logo pembayaran, dan hitung mundur bergulir tidak lagi tampil secara bawaan.
* Rencana Biaya hanya tampil di menu untuk pengguna yang masuk; tautan Kabar disembunyikan bila belum ada halaman tulisan.
* lang="id-ID" untuk situs berbahasa Indonesia.
* Album: metadata foto dihapus, nama berkas acak, batas laju, foto tamu tidak muncul di REST media.
= 1.3.0 =
* Nama tema baru: Uvasara (sebelumnya Adsterra). Fungsi, konstanta, kelas CSS, dan text domain ikut berganti (uvasara_, UVASARA_, uvasara).
* Sekali jalan saat aktif: isian Customizer & menu, album, kisah tamu, tanya jawab, dan doa restu dari tema Adsterra dipindahkan otomatis.
= 1.3.1 =
* Bila plugin Uvasara Rencana Biaya aktif, menu utama & footer mendapat "Rencana Biaya".
