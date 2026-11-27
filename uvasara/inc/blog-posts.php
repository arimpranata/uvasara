<?php
/**
 * Artikel blog awal Uvasara (dipasang sekali oleh inc/blog.php).
 *
 * Penanda tautan: {fitur} {harga} {contoh} {buat} {reseller} diganti URL situs saat dipasang.
 *
 * @package uvasara
 */

defined( 'ABSPATH' ) || exit;

function uvasara_blog_posts() {
	return array(

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'fitur-undangan-digital-untuk-beragam-acara',
			'date'     => '2026-11-13 09:00:00',
			'title'    => 'Fitur Undangan Digital Uvasara: RSVP, QR Kamera Tamu, dan Panduan Khas Bali',
			'excerpt'  => 'Kenali fitur undangan digital Uvasara untuk pawiwahan, upacara adat, perayaan keluarga, komunitas, dan acara bisnis: tautan personal, RSVP, QR Kamera Tamu, sepuluh gaya desain, hingga RAB dan Wariga untuk acara di Bali.',
			'category' => 'Panduan Undangan Digital',
			'tags'     => array( 'fitur undangan digital', 'RSVP', 'QR Kamera Tamu', 'undangan acara' ),
			'image'    => array( 'theme', 'ragam-bali.jpg' ),
			'seo'      => array(
				'title' => 'Fitur Undangan Digital: RSVP, Kamera Tamu & Tema | Uvasara',
				'desc'  => 'Panduan fitur undangan digital Uvasara: tautan personal, RSVP dan buku tamu, QR Kamera Tamu, sepuluh gaya desain, serta RAB dan Wariga untuk acara di Bali.',
				'kw'    => array( 'fitur undangan digital', 'undangan digital RSVP', 'QR Kamera Tamu', 'undangan acara' ),
			),
			'content'  => <<<'HTML'
<p>Undangan digital kini bukan hanya pengganti kartu cetak. Bagi tuan rumah, undangan yang baik membantu menyampaikan informasi acara dengan jelas, mengetahui siapa yang akan hadir, dan menyimpan kenangan setelah acara usai. Artikel ini merangkum fitur undangan digital Uvasara, untuk siapa fitur itu berguna, dan cara memilih paket yang sesuai.</p>

<p>Uvasara dipakai untuk beragam acara: pawiwahan dan bridal shower, upacara adat seperti otonan, mepandes, dan ngaben, perayaan keluarga seperti ulang tahun dan wisuda, acara komunitas seperti reuni dan arisan, hingga peresmian usaha, peluncuran produk, pameran, dan rapat. Setiap jenis acara sudah berisi susunan bagian dan teks pembuka yang sesuai, lalu bisa Anda ubah sendiri.</p>

<h2>1. Satu tautan, mudah dibagikan</h2>
<p>Semua informasi acara, mulai dari tanggal, jam, lokasi dengan peta, hingga rangkaian acara, ada di satu halaman yang bisa dibuka di ponsel tanpa aplikasi. Anda juga bisa membuat <strong>tautan personal per tamu</strong>, sehingga nama tamu tampil di sampul undangan. Daftar tamu dan templat pesan WhatsApp di portal memudahkan pengiriman satu per satu. Butuh inspirasi kalimatnya? Lihat <a href="{post:kata-kata-undangan-digital-whatsapp}">contoh kata-kata undangan untuk WhatsApp</a>.</p>

<h2>2. RSVP dan buku tamu yang lebih tertata</h2>
<p>Tamu mengisi konfirmasi kehadiran langsung di undangan, dan Anda melihat rekapnya di portal. Tamu juga bisa menulis ucapan dan doa di buku tamu; ucapan hanya tampil untuk umum bila tamu menyetujuinya. Dengan RSVP, perkiraan jumlah tamu untuk konsumsi dan tempat duduk menjadi lebih mudah dihitung.</p>

<h2>3. QR Kamera Tamu: momen dari sudut pandang tamu</h2>
<p>Pasang QR di meja tamu atau bagikan tombol kamera di undangan. Tamu memotret langsung dari peramban ponsel, tanpa memasang aplikasi dan tanpa membuat akun. Foto bisa diberi filter film bernuansa Bali (Kamasan, Prada, Batuan, Kelir, Segara, dan Senja Ubud), lalu terkumpul di galeri halaman undangan.</p>
<ul>
<li><strong>Kamera hanya terbuka saat acara</strong>, sesuai tanggal dan jam yang Anda tentukan (WIB, WITA, atau WIT).</li>
<li><strong>Batas penggunaan:</strong> maksimal 25 peserta dan 150 foto per acara, dengan batas 15 foto per peserta.</li>
<li><strong>Pemilik undangan memegang kendali</strong>: tampilkan, sembunyikan, atau hapus foto, lalu unduh semuanya dalam satu berkas .zip.</li>
</ul>
<p>Kamera Tamu melengkapi dokumentasi acara, bukan menggantikan fotografer. Baca cara kerjanya lebih rinci di <a href="{post:kamera-tamu-foto-dari-tamu-tanpa-aplikasi}">panduan Kamera Tamu</a>.</p>

<h2>4. Sepuluh gaya desain untuk berbagai suasana</h2>
<p>Pilih gaya yang cocok dengan acara Anda, lalu atur tema warna dan gaya judulnya:</p>
<ul>
<li><strong>Tradisional Bali</strong> dan <strong>Klasik</strong> untuk pawiwahan dan upacara adat.</li>
<li><strong>Pointilis</strong>, <strong>Post Modern</strong>, dan <strong>Cinematic</strong> untuk acara yang ingin tampil artistik.</li>
<li><strong>Doodle (Gen-Z)</strong>, <strong>Storybook</strong>, <strong>Retro 90-an &amp; Y2K</strong>, dan <strong>Anime &amp; Pop</strong> untuk ulang tahun, sweet seventeen, atau reuni yang santai.</li>
<li><strong>Boarding Pass</strong>, undangan bergaya tiket, cocok untuk acara bertema perjalanan.</li>
</ul>
<p>Semua gaya memakai isian yang sama, jadi Anda bisa berganti gaya kapan saja tanpa mengetik ulang. Lihat hasilnya di <a href="{contoh}">halaman contoh undangan</a>.</p>

<h2>5. Editor visual dengan pratinjau langsung</h2>
<p>Ketik nama, acara, lokasi, dan foto di kiri; pratinjau di bingkai ponsel berubah seketika di kanan. Anda bisa menyimpan draf, mempublikasikan, atau menarik kembali undangan kapan saja dari portal. Pratinjau dapat dibuat tanpa biaya, dan paket dipilih saat undangan siap dipublikasikan. Langkah lengkapnya ada di <a href="{post:cara-membuat-undangan-digital}">cara membuat undangan digital di HP</a>.</p>

<h2>6. Fitur tambahan untuk acara di Bali: RAB, Wariga, dan checklist</h2>
<p>Untuk acara yang memerlukannya, terutama pawiwahan dan upacara adat Bali, Uvasara menyediakan panduan persiapan:</p>
<ul>
<li><strong>RAB Pernikahan</strong> dengan templat anggaran, pencatatan vendor, DP, dan pelunasan. Lihat <a href="{post:rincian-biaya-pernikahan-adat-bali}">contoh rincian biaya pernikahan adat Bali</a>.</li>
<li><strong>Kalender Wariga</strong> untuk membantu mencari hari baik. Baca juga <a href="{post:dewasa-ayu-menikah}">panduan dewasa ayu menikah</a>.</li>
<li><strong>Checklist persiapan</strong> yang tercentang otomatis saat undangan dibuat dan dibagikan.</li>
</ul>
<p>Fitur ini sifatnya pelengkap; undangan untuk acara lain tetap bisa dibuat tanpa memakainya.</p>

<h2>7. Privasi tamu dijaga</h2>
<p>Setiap akun hanya bisa membuka undangan miliknya. Foto tamu disimpan tanpa metadata lokasi dengan nama berkas acak, dan halaman kamera menjelaskan siapa yang dapat melihat foto serta cara meminta penghapusan. Untuk undangan anak, seperti otonan atau mepandes, tersedia persetujuan orang tua atau wali.</p>

<h2>Memilih paket yang sesuai</h2>
<ul>
<li><strong>Silver</strong> untuk undangan yang siap dibagikan: tautan sendiri, tautan personal, RSVP, buku tamu, musik, peta, dan hitung mundur.</li>
<li><strong>Gold</strong> menambahkan QR Kamera Tamu dan galeri foto tamu.</li>
<li><strong>Titanium</strong> menambahkan pengisian undangan oleh tim kami dan bantuan prioritas lewat WhatsApp.</li>
</ul>
<p>Setiap paket berlaku untuk satu undangan, dan undangan berikutnya mendapat diskon add-on. Bandingkan isinya di <a href="{harga}">halaman harga</a>, pelajari <a href="{fitur}">semua fitur</a>, atau langsung <a href="{buat}">buat pratinjau gratis</a>.</p>
HTML
			,
		),

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'rincian-biaya-pernikahan-adat-bali',
			'title'    => 'Rincian Biaya Pernikahan Adat Bali: Contoh RAB Rp50, 85, dan 150 Juta',
			'excerpt'  => 'Contoh rencana anggaran biaya (RAB) pawiwahan Bali untuk tiga skala acara, lengkap dengan porsi tiap pos: banten, sulinggih, catering, dekorasi, payas, hingga dokumentasi.',
			'category' => 'Pernikahan Bali',
			'tags'     => array( 'RAB pernikahan', 'biaya pernikahan', 'pawiwahan' ),
			'image'    => array( 'theme', 'pasangan-2.jpg' ),
			'seo'      => array(
				'title' => 'Rincian Biaya Pernikahan Adat Bali + Contoh RAB | Uvasara',
				'desc'  => 'Contoh RAB pernikahan adat Bali Rp50, 85, dan 150 juta: porsi banten, sulinggih, catering, dekorasi, payas, dan dokumentasi, plus tips menghemat.',
				'kw'    => array( 'rincian biaya pernikahan adat Bali', 'RAB pernikahan', 'biaya pawiwahan', 'anggaran pernikahan Bali' ),
			),
			'content'  => <<<'HTML'
<p>Pertanyaan pertama hampir setiap pasangan sebelum <em>pawiwahan</em> adalah: <strong>berapa biaya pernikahan adat Bali?</strong> Jawabannya sangat bergantung pada desa, jumlah tamu, dan tingkat upakara yang dipilih keluarga. Karena itu, cara paling aman adalah menyusun <strong>RAB (rencana anggaran biaya) pernikahan</strong> sejak awal, lalu menyesuaikannya dengan kemampuan.</p>
<p>Di bawah ini contoh RAB untuk tiga skala acara. Angkanya berasal dari templat anggaran di <a href="{fitur}#rencana-biaya">RAB Pernikahan Uvasara</a>, bukan survei harga pasar, jadi gunakan sebagai titik awal, bukan patokan pasti.</p>

<h2>Tiga skala acara yang umum</h2>
<ul>
<li><strong>Sederhana, sekitar Rp50 juta</strong>: upacara di rumah, ±150 tamu.</li>
<li><strong>Menengah, sekitar Rp85 juta</strong>: upacara dan resepsi, ±300 tamu.</li>
<li><strong>Lengkap, sekitar Rp150 juta</strong>: resepsi di venue, ±500 tamu.</li>
</ul>

<h2>Contoh RAB pernikahan adat Bali per pos</h2>
<p>Porsi tiap pos dibuat sama untuk ketiga skala supaya mudah dibandingkan. Yang berubah hanya total anggarannya.</p>
<figure class="wp-block-table"><table>
<thead><tr><th>Pos biaya</th><th>Porsi</th><th>Rp50 juta</th><th>Rp85 juta</th><th>Rp150 juta</th></tr></thead>
<tbody>
<tr><td>Banten &amp; Upakara</td><td>15%</td><td>Rp7.500.000</td><td>Rp12.750.000</td><td>Rp22.500.000</td></tr>
<tr><td>Sulinggih &amp; Pemangku</td><td>5%</td><td>Rp2.500.000</td><td>Rp4.250.000</td><td>Rp7.500.000</td></tr>
<tr><td>Catering</td><td>28%</td><td>Rp14.000.000</td><td>Rp23.800.000</td><td>Rp42.000.000</td></tr>
<tr><td>Dekorasi &amp; Tenda</td><td>14%</td><td>Rp7.000.000</td><td>Rp11.900.000</td><td>Rp21.000.000</td></tr>
<tr><td>Payas / MUA</td><td>9%</td><td>Rp4.500.000</td><td>Rp7.650.000</td><td>Rp13.500.000</td></tr>
<tr><td>Busana Adat</td><td>5%</td><td>Rp2.500.000</td><td>Rp4.250.000</td><td>Rp7.500.000</td></tr>
<tr><td>Foto &amp; Video</td><td>10%</td><td>Rp5.000.000</td><td>Rp8.500.000</td><td>Rp15.000.000</td></tr>
<tr><td>Hiburan Adat</td><td>5%</td><td>Rp2.500.000</td><td>Rp4.250.000</td><td>Rp7.500.000</td></tr>
<tr><td>Venue &amp; Gedung</td><td>4%</td><td>Rp2.000.000</td><td>Rp3.400.000</td><td>Rp6.000.000</td></tr>
<tr><td>Undangan &amp; Suvenir</td><td>3%</td><td>Rp1.500.000</td><td>Rp2.550.000</td><td>Rp4.500.000</td></tr>
<tr><td>Lain-lain</td><td>2%</td><td>Rp1.000.000</td><td>Rp1.700.000</td><td>Rp3.000.000</td></tr>
</tbody>
</table></figure>

<h2>Penjelasan tiap pos</h2>
<h3>Banten &amp; upakara</h3>
<p>Inti dari pawiwahan. Besarnya ditentukan tingkatan upacara (nista, madya, utama) yang disepakati keluarga bersama <em>tukang banten</em> atau griya. Pesan jauh hari, karena pada bulan-bulan dengan banyak <em>dewasa ayu</em> pesanan banten biasanya padat.</p>
<h3>Sulinggih &amp; pemangku</h3>
<p>Mencakup <em>punia</em> untuk pemuput upacara dan perlengkapannya. Tanyakan sejak awal siapa yang akan muput, karena jadwal sulinggih juga ikut menentukan hari.</p>
<h3>Catering</h3>
<p>Pos terbesar. Hitung dari jumlah tamu, bukan jumlah undangan yang disebar: satu undangan sering datang berdua atau sekeluarga. Konfirmasi kehadiran (RSVP) membantu menebak porsi dengan lebih tepat.</p>
<h3>Dekorasi, tenda, venue</h3>
<p>Upacara di rumah menekan biaya venue, tetapi biasanya menambah biaya tenda, kursi, dan penerangan. Bandingkan keduanya dalam satu tabel sebelum memutuskan.</p>
<h3>Payas, busana, foto &amp; video</h3>
<p>Payas agung dan sewa busana adat sering satu paket. Untuk dokumentasi, tentukan dulu apakah butuh video sinematik atau cukup foto, karena selisihnya besar.</p>
<h3>Undangan &amp; suvenir</h3>
<p>Undangan cetak untuk ratusan tamu cepat membengkak. Banyak keluarga kini memakai <strong>undangan digital</strong> untuk sebagian besar tamu dan mencetak sedikit saja untuk keluarga sepuh. Lihat <a href="{harga}">harga undangan digital Uvasara</a> sebagai pembanding.</p>

<h2>Tips menghemat tanpa mengurangi makna</h2>
<ul>
<li><strong>Kunci tanggal lebih awal.</strong> Vendor dan banten lebih mudah dipesan 6–12 bulan sebelumnya.</li>
<li><strong>Catat DP dan pelunasan.</strong> Sisa anggaran paling sering bocor di pembayaran kecil yang tidak tercatat.</li>
<li><strong>Pakai RSVP.</strong> Jumlah tamu yang pasti membuat catering tidak berlebih.</li>
<li><strong>Siapkan pos lain-lain 2–5%.</strong> Selalu ada biaya tak terduga: transport keluarga, canang tambahan, konsumsi panitia.</li>
<li><strong>Ajak tamu ikut memotret.</strong> Fitur <a href="{fitur}#kamera">Kamera Tamu</a> mengumpulkan foto candid dari ponsel tamu, sehingga paket dokumentasi bisa lebih ringkas.</li>
</ul>

<h2>Susun RAB Anda sendiri</h2>
<p>Di <a href="{fitur}#rencana-biaya">RAB Pernikahan Uvasara</a> Anda bisa memulai dari salah satu templat di atas, mengubah porsi tiap pos, mencatat vendor, DP, dan pelunasan, lalu melihat sisa anggaran secara langsung. Semuanya tersambung dengan undangan digital Anda. <a href="{buat}">Coba gratis</a>.</p>
<p><em>Catatan: angka di artikel ini adalah contoh perencanaan. Biaya nyata berbeda per daerah dan kesepakatan keluarga; mintalah penawaran langsung dari griya, tukang banten, dan vendor.</em></p>
HTML
			,
		),

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'cara-membuat-undangan-digital',
			'title'    => 'Cara Membuat Undangan Digital di HP dalam 10 Menit (Gratis Dicoba)',
			'excerpt'  => 'Langkah demi langkah membuat undangan digital pernikahan atau acara langsung dari ponsel: pilih tema, isi data, pratinjau, lalu bagikan lewat WhatsApp dengan nama tamu.',
			'category' => 'Panduan Undangan Digital',
			'tags'     => array( 'undangan digital', 'undangan online', 'tutorial' ),
			'image'    => array( 'theme', 'pasangan-1.jpg' ),
			'seo'      => array(
				'title' => 'Cara Membuat Undangan Digital di HP, Gratis Dicoba | Uvasara',
				'desc'  => 'Panduan membuat undangan digital dari HP: pilih jenis acara, isi data, atur foto dan musik, pratinjau, lalu bagikan ke tamu lewat WhatsApp dengan nama masing-masing.',
				'kw'    => array( 'cara membuat undangan digital', 'membuat undangan online', 'undangan digital gratis', 'undangan digital di HP' ),
			),
			'content'  => <<<'HTML'
<p>Undangan digital kini menjadi pilihan utama untuk pernikahan, Otonan, ulang tahun, hingga acara kantor. Praktis disebar lewat WhatsApp, tamu langsung mendapat peta lokasi, dan Anda bisa tahu siapa yang akan hadir. Berikut <strong>cara membuat undangan digital</strong> langsung dari HP.</p>

<h2>1. Pilih jenis acara</h2>
<p>Buka halaman <a href="{buat}">Buat Undangan</a> dan pilih jenisnya: pernikahan, Mepandes, Otonan, Ngaben, Ngenteg Linggih, ulang tahun, wisuda, reuni, grand opening, dan lainnya. Setiap jenis sudah berisi susunan bagian, teks pembuka, dan salam yang sesuai, sehingga Anda tidak mulai dari halaman kosong. Anda bisa <strong>mencoba gratis tanpa daftar</strong>.</p>

<h2>2. Isi data acara</h2>
<p>Editor dibagi per tab: Sampul, Surat, Peserta atau Mempelai, Keluarga, Acara, Lokasi, dan seterusnya. Yang paling penting:</p>
<ul>
<li><strong>Nama</strong> mempelai atau penyelenggara, seperti yang ingin tampil besar di sampul.</li>
<li><strong>Tanggal, jam, dan zona waktu</strong> (WIB, WITA, atau WIT). Hitung mundur dan tombol "Simpan ke Kalender" otomatis mengikuti.</li>
<li><strong>Lokasi</strong>: alamat dan nama tempat untuk peta Google Maps.</li>
</ul>

<h2>3. Atur tampilan</h2>
<p>Pilih gaya desain (Tradisional Bali, Klasik, Pointilis, Post Modern), tema warna, foto sampul, dan musik latar. Pratinjau di bingkai ponsel berubah seketika saat Anda mengetik, jadi tidak perlu menebak hasilnya. Lihat juga <a href="{contoh}">contoh undangan digital</a> per jenis acara.</p>

<h2>4. Aktifkan fitur interaksi tamu</h2>
<ul>
<li><strong>RSVP dan buku tamu</strong>: tamu mengonfirmasi kehadiran dan menulis ucapan.</li>
<li><strong>Amplop digital</strong>: QRIS dan nomor rekening dengan tombol salin.</li>
<li><strong>Galeri slide</strong> untuk foto prewedding atau dokumentasi keluarga.</li>
<li><strong>Kamera Tamu</strong> (paket Gold ke atas): tamu memotret saat acara lewat QR, fotonya masuk ke galeri undangan.</li>
</ul>

<h2>5. Publikasikan dan bagikan</h2>
<p>Tekan <strong>Publikasikan</strong>, buat akun, pilih paket, dan selesaikan pembayaran. Setelah aktif, bagikan tautan personal ke setiap tamu, misalnya <code>…/undangan/nama-acara/?kepada=Bu%20Made</code>, sehingga nama tamu tampil di sampul. Anda juga bisa melihat siapa saja yang sudah membuka undangannya.</p>

<h2>Tips agar undangan digital terasa personal</h2>
<ul>
<li>Kirim satu per satu dengan nama, jangan hanya di grup.</li>
<li>Sertakan sapaan singkat di pesan WhatsApp. Lihat <a href="{post:kata-kata-undangan-digital-whatsapp}">contoh kata-kata undangan lewat WhatsApp</a>.</li>
<li>Cetak sedikit undangan fisik untuk keluarga sepuh yang tidak memakai ponsel.</li>
</ul>
<p>Siap mencoba? <a href="{buat}">Buat undangan digital gratis</a> dan lihat hasilnya sekarang, lalu cek <a href="{harga}">pilihan paket</a> saat sudah siap disebar.</p>
HTML
			,
		),

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'susunan-acara-pernikahan-adat-bali',
			'title'    => 'Susunan Acara Pernikahan Adat Bali, dari Mapadik sampai Mejauman',
			'excerpt'  => 'Urutan prosesi pawiwahan Bali yang umum dijalankan: mapadik, penentuan dewasa ayu, ngekeb, mesegehagung, mekala-kalaan, mewidhi widana, hingga mejauman.',
			'category' => 'Pernikahan Bali',
			'tags'     => array( 'pawiwahan', 'adat Bali', 'susunan acara' ),
			'image'    => array( 'theme', 'ragam-bali.jpg' ),
			'seo'      => array(
				'title' => 'Susunan Acara Pernikahan Adat Bali Lengkap | Uvasara',
				'desc'  => 'Urutan prosesi pawiwahan Bali: mapadik, dewasa ayu, ngekeb, mesegehagung, mekala-kalaan, mewidhi widana, dan mejauman, beserta tips menyiapkan rundown acara.',
				'kw'    => array( 'susunan acara pernikahan adat Bali', 'prosesi pawiwahan', 'urutan pernikahan Bali', 'mekala-kalaan' ),
			),
			'content'  => <<<'HTML'
<p>Pawiwahan bukan hanya pesta, tetapi rangkaian upacara yang menyatukan dua keluarga di hadapan leluhur. Urutan dan nama tiap tahap bisa berbeda antardesa sesuai <em>desa kala patra</em>, jadi selalu ikuti petunjuk keluarga dan pemuput upacara. Berikut susunan yang umum dijalankan.</p>

<h2>1. Mapadik (meminang)</h2>
<p>Keluarga calon pengantin pria datang secara resmi ke rumah keluarga calon pengantin wanita untuk meminang. Di sini biasanya mulai dibicarakan rencana waktu dan bentuk upacara.</p>

<h2>2. Menentukan dewasa ayu</h2>
<p>Keluarga meminta petunjuk sulinggih atau pemangku untuk mencari <em>dewasa ayu</em>, hari baik yang dihitung dari wariga (wewaran, wuku, sasih, penanggal dan pangelong). Penjelasan lebih lengkap ada di artikel <a href="{post:dewasa-ayu-menikah}">cara mencari dewasa ayu menikah</a>.</p>

<h2>3. Ngekeb</h2>
<p>Calon pengantin wanita menjalani masa persiapan di rumah: luluran dengan ramuan tradisional dan tidak keluar rumah sampai dijemput. Maknanya persiapan lahir dan batin sebelum memasuki kehidupan berumah tangga.</p>

<h2>4. Penjemputan dan mesegehagung</h2>
<p>Pengantin pria beserta keluarga menjemput pengantin wanita. Setibanya di rumah pengantin pria, dilakukan <em>mesegehagung</em>, upacara penyambutan pengantin wanita.</p>

<h2>5. Mekala-kalaan (madengen-dengen)</h2>
<p>Upacara penyucian kedua pengantin dari pengaruh buruk, dipimpin pemangku. Prosesinya kaya simbol, seperti menusuk tikeh dadakan dan memutus benang, yang melambangkan kesiapan memasuki masa grihasta.</p>

<h2>6. Mewidhi widana</h2>
<p>Upacara di merajan atau sanggah keluarga pria untuk memohon restu leluhur dan Ida Sang Hyang Widhi, menandai pengantin wanita resmi menjadi bagian keluarga.</p>

<h2>7. Mejauman (ngaba jauman)</h2>
<p>Beberapa hari kemudian, kedua pengantin dan keluarga pria berkunjung ke rumah keluarga wanita membawa jajan dan banten untuk <em>mepamit</em>, berpamitan kepada leluhur keluarga wanita.</p>

<h2>Contoh rundown hari upacara</h2>
<figure class="wp-block-table"><table>
<thead><tr><th>Waktu</th><th>Kegiatan</th></tr></thead>
<tbody>
<tr><td>06.00</td><td>Persiapan banten dan payas pengantin</td></tr>
<tr><td>08.00</td><td>Penjemputan dan mesegehagung</td></tr>
<tr><td>09.30</td><td>Mekala-kalaan</td></tr>
<tr><td>11.00</td><td>Mewidhi widana di merajan</td></tr>
<tr><td>12.00</td><td>Ramah tamah dan makan siang</td></tr>
<tr><td>16.00</td><td>Resepsi (bila ada)</td></tr>
</tbody>
</table></figure>
<p><em>Jam di atas hanya contoh; sesuaikan dengan dewasa ayu dan petunjuk pemuput.</em></p>

<h2>Bagikan rangkaian acara ke tamu</h2>
<p>Undangan digital Uvasara memuat rangkaian acara dan agenda, jadi tamu tahu kapan harus hadir di upacara dan kapan di resepsi. Lihat <a href="{contoh}">contoh undangan pawiwahan</a> atau <a href="{buat}">buat undangan Anda</a>.</p>
HTML
			,
		),

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'dewasa-ayu-menikah',
			'title'    => 'Dewasa Ayu Menikah: Cara Mencari Hari Baik Pawiwahan Bali',
			'excerpt'  => 'Memahami dewasa ayu untuk pernikahan: unsur wariga yang dihitung (wewaran, wuku, sasih, penanggal/pangelong), kapan mulai mencari, dan cara mengeceknya.',
			'category' => 'Pernikahan Bali',
			'tags'     => array( 'dewasa ayu', 'wariga', 'hari baik' ),
			'image'    => array( 'plugin', 'ngenteg-linggih.jpg' ),
			'seo'      => array(
				'title' => 'Dewasa Ayu Menikah: Cara Mencari Hari Baik Bali | Uvasara',
				'desc'  => 'Cara mencari dewasa ayu menikah menurut wariga Bali: wewaran, wuku, sasih, penanggal dan pangelong, kapan mulai mencari, dan langkah konsultasi dengan sulinggih.',
				'kw'    => array( 'dewasa ayu menikah', 'hari baik menikah Bali', 'dewasa ayu pawiwahan', 'kalender Bali' ),
			),
			'content'  => <<<'HTML'
<p>Dalam tradisi Bali, tanggal pernikahan tidak dipilih sembarangan. Keluarga mencari <strong>dewasa ayu</strong>, yaitu hari baik menurut perhitungan <em>wariga</em>. Artikel ini menjelaskan unsur-unsur yang dihitung dan langkah praktis mencarinya. Keputusan akhir tetap ada pada sulinggih atau pemangku yang Anda percaya.</p>

<h2>Apa yang dihitung dalam wariga?</h2>
<h3>Wewaran</h3>
<p>Siklus hari dari <em>eka wara</em> sampai <em>dasa wara</em> yang berjalan bersamaan, misalnya pancawara (Umanis, Paing, Pon, Wage, Kliwon) dan saptawara (Redite sampai Saniscara). Pertemuan wewaran tertentu dianggap baik atau kurang baik untuk suatu kegiatan.</p>
<h3>Wuku</h3>
<p>Kalender pawukon terdiri dari 30 wuku, masing-masing tujuh hari, dari Sinta sampai Watugunung. Beberapa wuku lazim dihindari untuk upacara tertentu.</p>
<h3>Sasih, penanggal, dan pangelong</h3>
<p>Kalender saka-Bali mengikuti bulan: penanggal (bulan menuju purnama) dan pangelong (menuju tilem). Banyak keluarga memilih hari pada masa penanggal, tetapi aturan pastinya mengikuti petunjuk pemuput.</p>
<h3>Urip</h3>
<p>Nilai angka (urip) dari wewaran yang dijumlahkan untuk membaca watak suatu hari. Inilah yang sering dipakai dalam perhitungan <em>ala ayuning dewasa</em>.</p>

<h2>Kapan mulai mencari?</h2>
<p>Idealnya <strong>6 sampai 12 bulan</strong> sebelum acara. Bulan dengan banyak dewasa ayu cenderung ramai, sehingga sulinggih, tukang banten, payas, dan venue cepat penuh. Dengan tanggal yang pasti lebih awal, <a href="{post:rincian-biaya-pernikahan-adat-bali}">RAB pernikahan</a> pun lebih mudah disusun.</p>

<h2>Langkah praktis</h2>
<ol>
<li><strong>Kumpulkan beberapa pilihan tanggal</strong> yang memungkinkan dari sisi keluarga dan pekerjaan.</li>
<li><strong>Cek kalender Bali</strong> untuk melihat wewaran, wuku, sasih, dan purnama/tilem pada tanggal tersebut. Kalender wariga di <a href="{fitur}#rencana-biaya">RAB Pernikahan Uvasara</a> menghitungnya otomatis dan menautkan ke ala ayuning dewasa di kalenderbali.com.</li>
<li><strong>Bawa pilihan tanggal ke sulinggih atau pemangku</strong> untuk dicocokkan dengan otonan kedua calon pengantin dan kebiasaan desa.</li>
<li><strong>Kunci tanggal</strong> lalu segera pesan banten dan pemuput.</li>
</ol>

<h2>Setelah tanggal ditetapkan</h2>
<p>Masukkan tanggal dan jam ke undangan digital agar tamu mendapat hitung mundur, tombol simpan ke kalender, dan peta lokasi. Kamera Tamu juga bisa diatur hanya terbuka pada jam upacara. <a href="{buat}">Mulai buat undangan</a>.</p>
<p><em>Artikel ini adalah panduan umum. Perhitungan dewasa ayu berbeda antardesa dan antarlontar; ikuti petunjuk sulinggih atau pemangku setempat.</em></p>
HTML
			,
		),

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'kata-kata-undangan-digital-whatsapp',
			'title'    => '25 Contoh Kata-kata Undangan Digital untuk WhatsApp (Sopan & Hangat)',
			'excerpt'  => 'Contoh pesan WhatsApp untuk menyebar undangan digital pernikahan, upacara adat Bali, ulang tahun, dan acara kantor, plus etika mengirimnya.',
			'category' => 'Panduan Undangan Digital',
			'tags'     => array( 'kata-kata undangan', 'WhatsApp', 'etika undangan' ),
			'image'    => array( 'theme', 'pasangan-3.jpg' ),
			'seo'      => array(
				'title' => 'Contoh Kata-kata Undangan Digital di WhatsApp | Uvasara',
				'desc'  => 'Contoh kata-kata undangan digital untuk WhatsApp: pernikahan, upacara adat Bali, ulang tahun, reuni, dan acara kantor, lengkap dengan etika menyebar undangan online.',
				'kw'    => array( 'kata-kata undangan digital', 'kata-kata undangan WhatsApp', 'pesan undangan online', 'etika undangan digital' ),
			),
			'content'  => <<<'HTML'
<p>Undangan digital yang indah tetap perlu pesan pengantar yang sopan. Berikut contoh kata-kata yang bisa Anda salin dan sesuaikan. Ganti <strong>[Nama]</strong> dengan nama tamu dan tempel tautan undangan personal di akhir pesan.</p>

<h2>Etika mengirim undangan lewat WhatsApp</h2>
<ul>
<li><strong>Kirim pribadi, bukan hanya di grup.</strong> Pesan pribadi terasa lebih menghormati.</li>
<li><strong>Sebut nama tamu</strong> dan pakai tautan personal (<code>?kepada=Nama</code>) agar namanya tampil di sampul undangan.</li>
<li><strong>Kirim 2–4 minggu sebelum acara</strong>, lalu ingatkan 1–3 hari sebelumnya.</li>
<li><strong>Untuk orang yang lebih tua</strong>, telepon atau datangi bila memungkinkan, lalu kirim undangan digital sebagai pengingat lokasi.</li>
</ul>

<h2>Pernikahan (umum)</h2>
<ol>
<li>Om Swastyastu. Dengan penuh rasa syukur, kami mengundang Bapak/Ibu/Saudara/i [Nama] untuk hadir di hari pernikahan kami. Rincian acara dan lokasi ada di tautan berikut. Kehadiran dan doa restu Anda sangat berarti bagi kami.</li>
<li>Halo [Nama], kami akan menikah! Kami ingin sekali merayakannya bersamamu. Detail acaranya di sini, dan mohon konfirmasi kehadiranmu lewat undangan ya.</li>
<li>Kepada Yth. [Nama], tanpa mengurangi rasa hormat, perkenankan kami menyampaikan undangan pernikahan melalui pesan ini. Mohon maaf belum dapat menyampaikannya secara langsung.</li>
<li>[Nama], terima kasih sudah menjadi bagian dari perjalanan kami. Kami menantikan kehadiranmu di hari bahagia kami.</li>
<li>Dengan memohon asung kerta wara nugraha Ida Sang Hyang Widhi Wasa, kami mengundang [Nama] untuk menghadiri upacara pawiwahan kami.</li>
</ol>

<h2>Upacara adat Bali</h2>
<ol start="6">
<li>Om Swastyastu. Kami sekeluarga memohon kehadiran [Nama] pada upacara Mepandes putra-putri kami. Rincian waktu dan tempat terlampir.</li>
<li>Om Swastyastu. Dengan hormat kami mengundang [Nama] untuk hadir dan memberikan doa pada upacara Otonan putri kami.</li>
<li>Om Swastyastu. Kami sekeluarga mohon kehadiran dan doa [Nama] pada upacara Ngenteg Linggih di merajan kami.</li>
<li>Om Swastyastu. Dengan rasa duka, kami memberitahukan sekaligus memohon doa [Nama] pada upacara Ngaben mendiang [nama]. Rincian rangkaian upacara ada di tautan berikut.</li>
<li>Om Swastyastu. Kami mengundang [Nama] untuk hadir pada upacara Nyekah (Atma Wedana) leluhur kami.</li>
</ol>

<h2>Ulang tahun, sweet seventeen, wisuda</h2>
<ol start="11">
<li>Halo [Nama]! Aku ulang tahun minggu depan dan pengin rayain bareng kamu. Cek detailnya di undangan ini ya.</li>
<li>Hai [Nama], kamu diundang ke Sweet Seventeen-ku! Dress code dan lokasinya ada di sini.</li>
<li>[Nama], aku akhirnya wisuda! Datang ke syukuran kecil-kecilan kami, ya. Info lengkapnya di tautan.</li>
<li>Kepada [Nama], kami mengundang Bapak/Ibu untuk hadir di syukuran wisuda putra kami.</li>
<li>Halo [Nama], pesta kecil untuk ulang tahun si kecil. Kami tunggu kedatanganmu bersama keluarga!</li>
</ol>

<h2>Reuni, kantor, dan bisnis</h2>
<ol start="16">
<li>Halo [Nama], Reuni Angkatan sudah ditetapkan tanggalnya! Konfirmasi kehadiranmu lewat undangan ini supaya panitia bisa menyiapkan tempat.</li>
<li>Yth. [Nama], dengan hormat kami mengundang Bapak/Ibu dalam Rapat Kerja Tahunan. Agenda dan lokasi terlampir.</li>
<li>Kepada [Nama], kami dengan bangga mengundang Anda ke Grand Opening kami. Ada penawaran khusus untuk tamu undangan.</li>
<li>Yth. [Nama], kami mengundang Anda pada peluncuran produk terbaru kami. Mohon konfirmasi kehadiran melalui tautan berikut.</li>
<li>Halo [Nama], pameran kami dibuka akhir pekan ini. Kami senang sekali bila Anda bisa datang.</li>
</ol>

<h2>Pengingat dan ucapan terima kasih</h2>
<ol start="21">
<li>Halo [Nama], sekadar mengingatkan, acara kami besok pukul [jam]. Peta lokasi ada di undangan.</li>
<li>[Nama], terima kasih sudah mengonfirmasi kehadiran. Sampai jumpa di hari H!</li>
<li>Terima kasih atas doa dan kehadiran [Nama] kemarin. Foto-foto dari para tamu bisa dilihat di galeri undangan kami.</li>
<li>[Nama], terima kasih atas ucapan dan hadiahnya. Semoga kebaikanmu kembali berlipat.</li>
<li>Om Santih, Santih, Santih, Om. Terima kasih atas doa dan kehadiran [Nama] pada upacara kami.</li>
</ol>

<h2>Sudah punya undangan digitalnya?</h2>
<p>Di Uvasara, setiap tamu bisa mendapat tautan personal dengan namanya, dan Anda bisa melihat siapa yang sudah membuka undangan. <a href="{contoh}">Lihat contoh undangan</a> atau <a href="{buat}">buat sekarang, gratis dicoba</a>.</p>
HTML
			,
		),

		/* ------------------------------------------------------------------ */
		array(
			'slug'     => 'kamera-tamu-foto-dari-tamu-tanpa-aplikasi',
			'title'    => 'Kamera Tamu: Cara Mengumpulkan Foto dari Tamu Tanpa Aplikasi',
			'excerpt'  => 'Tamu memindai QR, memotret dari ponsel, dan semua foto masuk ke satu galeri undangan. Begini cara kerja Kamera Tamu dan tips agar tamu ikut memotret.',
			'category' => 'Fitur Uvasara',
			'tags'     => array( 'kamera tamu', 'QR code', 'galeri foto tamu' ),
			'image'    => array( 'plugin', 'reuni.jpg' ),
			'seo'      => array(
				'title' => 'Kamera Tamu: Kumpulkan Foto Tamu Lewat QR Code | Uvasara',
				'desc'  => 'Kumpulkan foto dari tamu tanpa aplikasi: tamu memindai QR, memotret dengan filter film, dan foto masuk ke galeri undangan. Cara kerja dan tips penggunaannya.',
				'kw'    => array( 'kamera tamu', 'foto tamu QR code', 'galeri foto tamu pernikahan', 'undangan digital dengan galeri' ),
			),
			'content'  => <<<'HTML'
<p>Fotografer tidak bisa berada di semua sudut. Momen paling jujur justru sering tertangkap ponsel tamu: tawa di meja keluarga, sepupu yang menari, atau nenek yang menyuapi cucu. Masalahnya, foto-foto itu tersebar di banyak WhatsApp dan jarang sampai ke pengantin. <strong>Kamera Tamu</strong> menyelesaikannya.</p>

<h2>Cara kerjanya</h2>
<ol>
<li><strong>Tamu memindai QR</strong> di meja atau menekan tombol di undangan digital.</li>
<li><strong>Kamera terbuka di peramban ponsel</strong>, tanpa memasang aplikasi dan tanpa membuat akun. Bisa di iPhone (Safari) dan Android (Chrome).</li>
<li><strong>Tamu memotret</strong> dengan jatah jepretan terbatas, seperti kamera sekali pakai, lengkap dengan filter film bernuansa Bali.</li>
<li><strong>Semua foto terkumpul</strong> di galeri halaman undangan. Galeri terbuka setelah kamera ditutup, jadi ada kejutan seperti mencuci film.</li>
</ol>

<h2>Mengapa jatah jepretan dibatasi?</h2>
<p>Batas jepretan membuat tamu memilih momen dengan sungguh-sungguh, bukan menembak seratus foto yang mirip. Hasilnya galeri yang lebih rapi dan berkesan.</p>

<h2>Kamera hanya terbuka saat acara</h2>
<p>Anda menentukan tanggal dan jam kamera terbuka (WIB, WITA, atau WIT). Sebelum dan sesudahnya, halaman kamera tertutup, sehingga tidak ada foto acak di luar acara.</p>

<h2>Privasi tamu tetap terjaga</h2>
<ul>
<li>Foto disimpan tanpa metadata lokasi, dengan nama berkas acak.</li>
<li>Pemilik undangan bisa menyembunyikan atau menghapus foto kapan saja.</li>
<li>Halaman kamera menjelaskan siapa yang bisa melihat foto dan cara meminta penghapusan.</li>
</ul>

<h2>Tips agar banyak tamu ikut memotret</h2>
<ul>
<li><strong>Letakkan QR di setiap meja</strong> dan di dekat meja penerima tamu.</li>
<li><strong>Minta MC mengumumkan</strong> satu kali setelah acara inti, misalnya "Abadikan momen hari ini dari ponsel Anda, pindai QR di meja".</li>
<li><strong>Buka kamera sedikit lebih awal</strong> dari jam acara agar tamu yang datang cepat bisa mencoba.</li>
<li><strong>Bagikan galeri</strong> ke tamu setelah acara sebagai ucapan terima kasih.</li>
</ul>

<h2>Unduh semua foto sekaligus</h2>
<p>Setelah acara, unduh seluruh foto dalam satu berkas .zip dari portal. Cocok sebagai pelengkap dokumentasi profesional.</p>
<p>Kamera Tamu tersedia di paket Gold dan Titanium. <a href="{harga}">Lihat perbandingan paket</a> atau pelajari <a href="{fitur}#kamera">fitur lengkapnya</a>.</p>
HTML
			,
		),
	);
}
