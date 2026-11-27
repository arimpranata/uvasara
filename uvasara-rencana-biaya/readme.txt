=== Uvasara RAB Pernikahan ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later

Template costing pernikahan Bali untuk calon pengantin: anggaran & distribusi biaya, database vendor,
Kalender Dewasa Ayu, cashback vendor partner, dan checklist 12 bulan. Tampilan mengikuti tema Uvasara.

== Fitur ==
* Dashboard: total anggaran, terpakai & sisa, jumlah vendor, vendor lunas, hari menuju acara,
  progres checklist, dan distribusi anggaran per kategori (porsi vs biaya vendor DP/lunas).
* Templat anggaran: Sederhana (Rp50 juta), Menengah (Rp85 juta), Lengkap (Rp150 juta) dengan
  11 kategori biaya pawiwahan Bali (Banten & Upakara, Sulinggih & Pemangku, Catering, Dekorasi,
  Payas/MUA, Busana Adat, Foto & Video, Hiburan Adat, Venue, Undangan & Suvenir, Lain-lain).
  Total anggaran, nama & porsi kategori bisa diubah.
* Vendor: vendor tersimpan dengan harga, jumlah dibayar, status (Disimpan / DP / Lunas), plus
  direktori vendor partner yang dikelola admin (harga mulai, cashback, WhatsApp) dengan pencarian.
  Vendor yang tidak ada di daftar bisa ditambahkan sendiri (kontak/WhatsApp & wilayah).
* Kalender Dewasa Ayu: daftar hari baik dari admin, cek tanggal mana pun. Saptawara, pancawara &
  wuku dihitung otomatis (tanpa batas tahun). Hari baik tetap dikonfirmasi ke sulinggih/griya.
* Cashback: total cashback dari vendor partner yang sudah DP/lunas, dan kode voucher.
* Checklist 12 bulan: 43 tugas persiapan pawiwahan Bali, bisa ditambah.
* Ekspor CSV, simpan otomatis.

== Terhubung dengan ==
* Undangan Digital Bali 2.2+: menu "Rencana Biaya" di portal (/akun/biaya/), tombol "Rencana Biaya"
  di kartu undangan & editor. Rencana dapat dihubungkan ke undangan: tanggal acara, status terbit,
  dan link undangan tampil di dashboard; checklist "Buat/Sebar undangan digital" tercentang otomatis.
* Uvasara Kamera Tamu 3.0+: status kamera & jumlah foto tamu tampil di dashboard; checklist
  "Aktifkan Kamera Tamu" tercentang otomatis.
* Tema Uvasara 1.3.1+: menu "Rencana Biaya" di header & footer, warna & huruf yang sama.
* Tanpa portal undangan: pasang shortcode [rencana_biaya] di sebuah halaman.

== Pemasangan ==
1. Plugin → Tambah Baru → Unggah Plugin → uvasara-rencana-biaya.zip → Aktifkan.
2. Rencana Biaya → Direktori Vendor: ganti 8 contoh vendor dengan vendor partner Anda.
3. Rencana Biaya → Hari Baik & Pengaturan: isi daftar hari baik (YYYY-MM-DD | catatan) dan kode voucher.

== Catatan ==
* Data rencana disimpan per akun (post type uvc_rencana, meta _uvc_data); pengguna hanya bisa
  membuka rencananya sendiri. REST: /wp-json/uvc/v1/.
* Halaman berisi aplikasi tidak di-cache.
* Contoh vendor & contoh hari baik bertanda "Contoh"; nama vendor fiktif.

== Changelog ==
= 1.4.1 =
* Pembaruan otomatis dari GitHub (arimpranata/uvasara): versi baru muncul di Dasbor → Pembaruan dan bisa dipasang dengan satu klik.

= 1.4.0 =
* Tombol "Atur porsi anggaran" lebih jelas: ikon, label, dan penanda total (hijau bila 100%, jingga bila belum); membuka pengaturan langsung di kolom porsi.
* Huruf Playfair Display + Plus Jakarta Sans di-host sendiri (tanpa Google Fonts) dan gaya dreamy.


= 1.3.0 =
* Nama tampilan menjadi "RAB Pernikahan" di portal, tema, dan wp-admin. Alamat /akun/biaya/ dan data tidak berubah.
= 1.2.0 =
* Kalender wariga lengkap: eka wara–dasa wara, urip, ingkel jejepan, watek, panca suda, pararasan, lintang,
  sasih (termasuk nampih Mala Jiyestha), penanggal/pangelong, purnama & tilem. Dicocokkan dengan
  kalenderbali.com untuk Desember 2025 – Desember 2028.
* Tautan ke ala ayuning dewasa kalenderbali.com untuk tanggal terpilih dan dewasa ayu Manusa Yadnya per bulan.

= 1.1.2 =
* Teks memakai Figtree.

= 1.1.1 =
* Huruf baru yang lebih mudah dibaca (Lora, Plus Jakarta Sans) dan kontras teks lebih tinggi.

= 1.1.0 =
* Pencarian di direktori vendor partner (nama, layanan, wilayah).
* Vendor sendiri: bila vendor tidak ada di daftar, tambahkan langsung dari direktori (nama & kategori
  terisi dari pencarian/filter), lengkap dengan kontak/WhatsApp dan wilayah. Ditandai "Vendor sendiri".
* Ekspor CSV menyertakan kolom Kontak & Wilayah.

= 1.0.0 =
* Rilis pertama.
