=== Undangan Digital Bali ===
Contributors: undangandigitalbali
Tags: undangan, invitation, wedding, rsvp, bali
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.11.1
License: GPLv2 or later

Undangan digital dengan sampul amplop beranimasi dan portal pengguna lengkap.

== Deskripsi ==

Tipe undangan:
* Wiwaha / Pernikahan — profil kedua mempelai, mantra, rangkaian acara (mis. Resepsi), konfirmasi kehadiran via WhatsApp.
* Ulang Tahun — foto / inisial, kutipan, waktu perayaan, konfirmasi kehadiran.
* Mepandes / Potong Gigi — daftar peserta, mantra, aksara Bali.
* Undangan Rapat / Meeting — agenda, tempat atau link rapat online, narahubung.
* Upacara Bali: Otonan, Ngaben, Ngenteg Linggih, Nyekah / Memukur.
* Perayaan: Sweet Sixteen, Graduation / Wisuda, Reuni.
* Acara usaha: Grand Opening, Product Launching, Exhibition / Pameran.
  Setiap jenis baru punya tema sendiri (palet, gaya, ikon, motif) dan sampul berlambang ikon, bukan amplop.

Portal pengguna (tanpa wp-admin), di /akun/:
* Daftar, masuk, lupa & reset kata sandi dengan email.
* Masuk dengan Google, Facebook, dan Apple (diaktifkan admin).
* Dashboard: daftar undangan, status, salin link, hapus.
* Pilih tipe undangan beserta contoh desainnya (/akun/contoh/{tipe}).
* Editor bertab dengan pratinjau langsung di bingkai ponsel, pustaka media, link tamu & WhatsApp, impor/ekspor.
* Simpan draf, publikasikan, batalkan publikasi.
* Profil: nama, email, kata sandi, hubungkan akun sosial.

Keamanan:
* Setiap pengguna hanya bisa melihat dan mengubah undangan serta media miliknya.
* Nonce pada semua formulir, pembatasan percobaan login/daftar/lupa sandi, honeypot pendaftaran.
* OAuth dengan parameter state yang terikat ke browser; akun administrator tidak bisa ditautkan otomatis lewat email.

== Instalasi ==

1. Plugin → Tambah Baru → Unggah Plugin, pilih undangan-digital-bali.zip, lalu Aktifkan.
2. Pengaturan → Permalink: pilih selain "Plain".
3. Undangan → Pengaturan: periksa alamat portal, pendaftaran, dan (opsional) login sosial.
4. Tautkan halaman masuk (/akun/masuk/) dan daftar (/akun/daftar/) di menu situs Anda.

== Login sosial ==

Isi kredensial di Undangan → Pengaturan. Redirect URI yang harus didaftarkan di masing-masing konsol ditampilkan di halaman itu.
* Google: OAuth Client ID (Web application) di Google Cloud Console.
* Facebook: aplikasi Meta dengan produk Facebook Login, izin email & public_profile.
* Apple: Apple Developer Program, Services ID + Key (.p8). Situs wajib HTTPS.

Tampilan tombol login sosial sederhana (teks). Sesuaikan dengan pedoman merek tiap penyedia bila diperlukan.

== Email ==

Email selamat datang dan atur ulang kata sandi dikirim melalui wp_mail(). Gunakan plugin SMTP agar email tidak masuk spam.

== Menyesuaikan ==

* Template undangan: salin templates/invitation.php ke tema di undangan-digital-bali/invitation.php.
* Filter: udb_types, udb_palettes, udb_schema_sections, udb_payload, udb_manager_roles, udb_new_user_role.

== Gaya desain ==

* Tradisional Bali — ornamen patra, aksara Bali, debu emas.
* Klasik — bingkai garis ganda dengan sudut ornamen, huruf Cinzel, potret oval.
* Pointilis — tekstur titik-titik dan gugusan titik berwarna, foto bernuansa halftone.
* Post Modern — bentuk geometris, bayangan tegas, judul tebal dengan stabilo warna.
Gaya dan tema warna bisa dipadukan bebas. Contoh: /akun/contoh/wiwaha/?gaya=klasik&warna=biru

== Musik ==

Pilih "File MP3" atau "Link YouTube" di tab Gambar & Musik. Untuk YouTube hanya suaranya yang diputar (pemutar disembunyikan). Catatan: video yang menonaktifkan penyematan tidak bisa diputar, iklan dapat muncul, dan menyembunyikan pemutar tidak sesuai dengan Ketentuan Layanan YouTube API; MP3 tetap pilihan paling andal.

== Hooks untuk plugin lain ==

* udb_invitation_head / udb_invitation_footer ( $payload, $args ) — cetak aset/konten di halaman undangan.
  Elemen ber-atribut data-udb-slot="sebelum-penutup" bisa dipindah ke #udb-slot-sebelum-penutup (di atas Salam Penutup).
* udb_editor_tab_groups ( $groups, $sections ) — tambah grup/tab editor; udb_editor_panels ( $post, $panel_nav ) — cetak panelnya.
* udb_editor_saved ( $post_id, $data ) — setelah undangan disimpan.
* udb_portal_nav ( $nav ) — menu portal; udb_portal_route_{rute} ( $arg, $is_post ) — halaman portal baru,
  render dengan UDB_Portal::render_page( $view, $title, array( 'template' => $file ) ).
* udb_portal_card_actions ( $post_id ) dan udb_editor_share_actions ( $post ) — tombol tambahan.

== Foto ==

Foto kategori di assets/images/types/ berasal dari Pexels (lisensi Pexels, bebas dipakai):
otonan 18889680, ngaben 12735585, ngenteg-linggih 36105988, nyekah 11159342, sweet-sixteen 30148407,
graduation 267885, reuni 6954047, grand-opening 3321793, product-launching 29708266, exhibition 17907844,
ulang-tahun 27176732, rapat 1181406, wiwaha 18258610 (https://www.pexels.com/photo/<nomor>/).

== Changelog ==
= 2.11.1 =
* Nama paket: Bronze → Siki, Silver → Kalih, Gold → Tige, Titanium → Papat. Harga, fitur, pesanan, promo, dan voucher yang sudah ada tidak berubah.

= 2.11.0 =
* Paket baru Bronze Rp99.000 (harga bisa diubah di Pengaturan), tanpa komisi mitra. Berisi publikasi, RSVP, buku tamu, tautan personal, musik, peta, dan hitung mundur. Amplop digital, galeri slide, dan pantauan kunjungan mulai paket Silver.
* Promo otomatis (Undangan → Promo): diskon persen atau nominal tanpa kode, terjadwal, per paket dan jenis pesanan, dengan harga coret. Rancangan promo Galungan & Kuningan sudah disiapkan dan belum aktif.
* Promo dan voucher: bisa diatur boleh digabung; bila tidak, pembeli mendapat potongan yang lebih besar.
* Leads B2B (Undangan → Leads B2B): formulir kerja sama untuk WO, EO, dan usaha lain, status, jadwal tindak lanjut, catatan, WhatsApp dengan templat pesan, pencarian Google Maps, serta impor dan ekspor CSV.
* Pembaruan dari GitHub kini mencakup semua paket Uvasara yang terpasang, dengan ringkasan versi di Dasbor.
* Privasi: rekening amplop digital dan foto galeri yang tidak ditampilkan tidak lagi ikut di sumber halaman undangan.

= 2.10.2 =
* Pembaruan otomatis dari GitHub (arimpranata/uvasara): versi baru muncul di Dasbor → Pembaruan dan bisa dipasang dengan satu klik.

= 2.10.1 =
* Galeri pada setiap contoh undangan kini sesuai jenis acaranya: foto jenis acara ditambah dua foto khusus per jenis (32 foto baru, orang lokal Indonesia/Bali).

= 2.10.0 =
* Dasbor baru (Undangan → Dasbor) dengan tab Pesanan, Reseller, dan Voucher: angka utama, perbandingan periode sebelumnya, grafik, dan daftar teratas; saring 7/30/90 hari, 12 bulan, atau semua.
* Admin bisa mengelola akun reseller langsung: tambah reseller dari akun yang ada, ubah nama, email, kode, status, rekening, WhatsApp, komisi khusus per reseller, catatan admin; ubah status tiap komisi (tertunda/dibayar/dibatalkan); hentikan keanggotaan; riwayat perubahan.
* UU PDP: email pemberitahuan untuk reseller yang didaftarkan admin, data rekening dihapus saat status Berhenti, dukungan Ekspor/Hapus Data Pribadi WordPress untuk data reseller.
* Portal memakai gaya dreamy dan huruf Playfair Display + Plus Jakarta Sans.


= 2.9.0 =
* Voucher & kupon (Undangan → Voucher): diskon persen (dengan batas maksimum) atau nominal; minimum pembelian; berlaku untuk paket dan jenis pesanan tertentu; khusus pembelian pertama; masa berlaku; kuota total dan per pengguna; voucher milik reseller (pembeli tercatat sebagai rujukannya); buat massal kode sekali pakai + ekspor CSV; riwayat pemakaian. Pembeli memasukkan kode di halaman pilih paket atau halaman pesanan; voucher 100% langsung melunasi pesanan.
* Pesanan: administrator bisa menghapus pesanan (bukti transfer dan komisi yang belum dibayar ikut terhapus).
* Administrator bisa menerbitkan undangan mana pun tanpa menunggu pembayaran (tombol Publikasikan di editor portal, dan aksi "Terbitkan sekarang" di daftar Undangan wp-admin).
* Jenis baru: Bridal Shower (kategori Pernikahan) dan Arisan (kategori Perayaan), masing-masing dengan palet, ikon, foto, dan isi bawaan sendiri. Sweet Sixteen menjadi Sweet Seventeen (undangan lama tetap aman).
* Enam gaya desain interaktif baru: Doodle (Gen-Z), Storybook, Retro 90-an & Y2K, Cinematic, Anime & Pop, Boarding Pass. Memakai isian yang sama; huruf disimpan lokal (tanpa Google Fonts).

= 2.8.1 =
* Header portal /akun/ selebar layar dengan ukuran huruf sama seperti beranda (menu 15px, logo 23px, tinggi 84px).
* Ponsel: menu yang bisa digeser kini diberi petunjuk: bayangan di tepi, tombol panah, label "Geser" dan gerakan singkat sekali per sesi; menu aktif otomatis terlihat.

= 2.8.0 =
* Harga add-on kini = harga paket dikurangi diskon (bawaan 30%), mis. Gold Rp599.000 menjadi Rp419.300. Naik paket pada undangan add-on: selisih juga didiskon.
* Referral dan reseller disatukan menjadi Reseller: komisi dari pembayaran klien yang mendaftar lewat tautan reseller dan dari pesanan reseller sendiri. Menu portal & admin bernama Reseller (/akun/reseller/; alamat /akun/mitra/ tetap jalan).
* Galeri undangan tayang: pemilik bisa mencentang "Tampilkan di galeri Uvasara" di editor (tidak tercentang bawaan; persetujuan dicatat). Dipakai slider di beranda dan halaman Contoh Undangan.
* "Rencana Biaya" diganti "RAB Pernikahan".

= 2.7.2 =
* Undangan Saya: bila belum ada undangan, hanya tampil tombol Buat Undangan (tanpa daftar jenis).
* Pesanan: tombol Ganti paket dan Batalkan pesanan dibuat lebih jelas; pembatalan meminta konfirmasi.
* Buat Undangan: pilihan jenis berupa ubin kecil tanpa penjelasan (penjelasan muncul saat kursor diarahkan).

= 2.7.1 =
* Menu portal tidak lagi terlipat dua baris; di ponsel menu bisa digeser ke samping.
* Buat Undangan: setelah memilih jenis, halaman langsung bergulir ke kolom nama undangan.

= 2.7.0 =
* Kait baru untuk plugin Uvasara Studio Tema: filter `udb_render_custom` (render undangan dengan templat sendiri) dan `udb_style_art_style` (warna kartu pilihan Gaya desain).

= 2.6.1 =
* Perbaikan: teks tombol undangan (Simpan ke Kalender, Buka Maps, dll.) tidak terlihat dan baru muncul saat kursor diarahkan. Penyebabnya gaya tombol RSVP (sejak 2.5.0) ikut berlaku di luar blok RSVP; kini gaya tersebut hanya berlaku di dalam blok interaksi tamu. Berlaku untuk semua jenis undangan dan gaya.
* Palet Kuning Kunyit sedikit digelapkan (#A06500) agar teks putih pada tombol memenuhi kontras WCAG AA 4,5:1. Semua 15 palet kini lolos.

= 2.6.0 =
* Coba gratis tanpa daftar: undangan pratinjau dibuat dengan akun tamu sementara (dihapus otomatis setelah 30 hari). Saat Publikasikan, tamu diarahkan ke Daftar dan undangannya ikut pindah ke akun baru (juga lewat Masuk/Google).
* Pembayaran: pilih paket, transfer ke rekening (bawaan BCA 4160199712 a.n. IB Putu Arim Pranata), unggah bukti (JPG/PNG/WEBP/PDF, disimpan tertutup), verifikasi admin di menu Undangan > Pesanan, paket aktif otomatis. Email ke admin dan pembeli; tombol WhatsApp 087769642500 untuk konfirmasi.
* Satu paket = satu undangan. Undangan berikutnya dibeli sebagai add-on seharga 30% dari harga paket; naik paket cukup membayar selisih.
* Program Mitra (referral/reseller): tautan ?ref=KODE, cookie 30 hari, kolom kode referal saat daftar, komisi 30% dari setiap pembayaran lunas, halaman Mitra di portal, dan menu admin Mitra (ubah tipe, tandai komisi dibayar).
* Pengaturan baru: rekening tujuan, WhatsApp admin, email notifikasi, persentase add-on dan komisi.
* Pemberitahuan UU PDP pada formulir daftar, unggah bukti transfer (persetujuan wajib), dan gabung mitra (persetujuan wajib).

= 2.5.0 =
* RSVP & buku tamu: tamu konfirmasi hadir, jumlah orang, dan ucapan/doa. Ucapan tampil publik hanya dengan persetujuan tamu (UU PDP); pengundang bisa menyembunyikan atau menghapus.
* Amplop digital: QRIS dan daftar rekening dengan tombol salin nomor.
* Pelacakan kunjungan: siapa yang membuka undangan lewat tautan personal (?kepada=), kapan pertama/terakhir, berapa kali.
* Galeri slide: foto bergeser otomatis dengan tombol dan titik navigasi.
* Panel editor baru "Interaksi Tamu" (RSVP, Kehadiran & Kunjungan dengan unduh CSV, Amplop Digital).

= 2.4.1 =
* Pilihan jenis undangan di portal (Buat Undangan & dashboard kosong) dikelompokkan per kategori.

= 2.4.0 =
* Paket per undangan: Pratinjau (gratis), Silver, Gold, Titanium. Fitur aktif otomatis sesuai paket:
  publikasi mulai Silver, Kamera Tamu mulai Gold, bantuan tim di Titanium. Admin mengatur paket di editor portal;
  harga di Undangan → Pengaturan. Undangan yang sudah ada otomatis mendapat Gold.
* Kategori undangan (Pernikahan, Upacara Adat Bali, Perayaan, Bisnis & Organisasi) dan foto per jenis acara;
  jenis berfoto memakai foto sampul bawaan sesuai acaranya.
* Simpan & Publikasikan: halaman portal tidak lagi disimpan plugin cache (LiteSpeed dll.) yang membuat nonce
  kedaluwarsa; pesan kini jujur bila publikasi tidak diizinkan atau gagal.
* Warna dan logo portal mengikuti tema Uvasara.

= 2.3.0 =
* 10 jenis undangan baru (Otonan, Ngaben, Ngenteg Linggih, Nyekah, Sweet Sixteen, Graduation, Reuni,
  Grand Opening, Product Launching, Exhibition), masing-masing dengan palet warna, gaya, ikon, dan motif sendiri.
* Portal menampilkan ikon per jenis undangan, menggantikan gambar amplop.
* UU PDP: pemberitahuan pemrosesan data di halaman Buat Undangan; undangan anak (Otonan, Sweet Sixteen,
  Mepandes) wajib persetujuan orang tua/wali, dan bukti persetujuan disimpan (meta _udb_pdp_consent).

= 2.2.3 =
* Teks portal memakai Figtree.

= 2.2.2 =
* Judul portal memakai Lora agar lebih mudah dibaca.

= 2.2.1 =
* Pengunjung yang belum masuk dan membuka /akun/baru/ diarahkan ke formulir daftar, bukan halaman masuk.

= 2.2.0 =
* Hooks untuk plugin lain (editor, portal, halaman undangan) dan slot di atas Salam Penutup.
* Terintegrasi dengan Uvasara Kamera Tamu: tab Kamera Tamu & Galeri Foto, menu Galeri Foto di portal.


= 2.1.0 =
* Bagian baru "Keluarga yang Mengundang": nama & asal ayah dan ibu per keluarga beserta foto.
* Musik dari link YouTube (mendukung ?t= untuk detik mulai).
* Gaya desain: Klasik, Pointilis, Post Modern (selain Tradisional Bali), plus gaya judul "Tegas modern".
* Editor ramah ponsel: tab dikelompokkan dengan ikon dan bisa digeser, tombol sebelumnya/berikutnya, tombol aksi di bawah layar.
* Contoh desain per gaya di halaman pilih tipe.

= 2.0.0 =
* Portal pengguna: daftar, masuk (email, Google, Facebook, Apple), lupa sandi, dashboard, editor dengan pratinjau langsung, profil.
* Empat tipe undangan dan lima tema warna.
* Bagian baru: rangkaian acara, agenda, link acara online, konfirmasi/narahubung WhatsApp.
* Contoh desain per tipe.

= 1.0.0 =
* Rilis pertama.
