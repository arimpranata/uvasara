=== Uvasara Studio Tema ===
Contributors: uvasara
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later

Studio khusus administrator untuk mengembangkan dan menerbitkan tema undangan baru secara manual, tetap memakai semua isian undangan Undangan Digital Bali.

== Deskripsi ==

Menu **Studio Tema** di wp-admin (hanya administrator):

* **Dua mode tema**
  * *Skin (CSS)*: ubah warna, huruf, bentuk, dan ornamen di atas tata letak undangan standar. Semua fitur tetap jalan: amplop pembuka, musik, hitung mundur, RSVP, buku tamu, amplop digital, galeri, Kamera Tamu.
  * *Templat HTML*: tulis tata letak sendiri. Isian undangan disisipkan dengan placeholder `{{ cover.heroNames }}`, daftar diulang dengan `{{#participants.items}}…{{/participants.items}}`, dan blok interaktif lewat partial `{{> interaksi }}`, `{{> hitung_mundur }}`, `{{> musik }}`, `{{> peta }}`, `{{> kalender }}`, `{{> tombol_buka }}`.
* **Editor kode** CSS / HTML / JS dengan penyorotan sintaks, sisip gambar dari Media, dan panel referensi isian (klik untuk menyisipkan).
* **Pratinjau langsung** di bingkai ponsel atau lebar penuh, dengan data contoh jenis undangan apa pun atau data undangan nyata, tanpa perlu menyimpan.
* **Terbitkan**: tema terbit langsung muncul sebagai pilihan "Gaya desain" di editor pemilik undangan (bisa dibatasi per jenis undangan). Kunci tema terkunci setelah terbit agar undangan tidak terputus.
* **Riwayat kode** (10 versi terakhir), **Salin**, **Ekspor/Impor** JSON antar-situs, dan hitungan undangan yang memakai tema.

Nilai isian dari pemilik undangan selalu di-escape. Templat HTML dan JS hanya bisa disimpan oleh akun dengan izin `unfiltered_html`.

== Catatan UU PDP ==

Plugin ini tidak mengumpulkan data pribadi baru. Formulir RSVP, buku tamu, dan amplop digital tetap memakai blok Undangan Digital Bali beserta pemberitahuan privasinya. Bila tema memuat huruf Google Fonts atau peta Google Maps, alamat IP tamu dikirim ke server Google di luar negeri (Pasal 56); pertimbangkan huruf lokal.

== Changelog ==
= 1.0.2 =
* Pembaruan otomatis dari GitHub (arimpranata/uvasara): versi baru muncul di Dasbor → Pembaruan dan bisa dipasang dengan satu klik.


= 1.0.1 =
* Sisipan referensi kini masuk ke editor yang tepat: @tema ke CSS, placeholder {{ }} dan atribut data-uvs ke templat HTML.
* Di mode Skin, placeholder tidak lagi tersisip ke CSS (yang merusak CSS); muncul penjelasan cara memakainya.

= 1.0.0 =
* Rilis pertama: mode Skin dan Templat HTML, editor kode, pratinjau langsung, terbitkan ke Gaya desain, riwayat, salin, ekspor/impor.
