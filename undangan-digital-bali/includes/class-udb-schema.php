<?php
/**
 * Field schema, defaults (per invitation type), sanitizing and the
 * payload sent to the front-end app.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Schema {

	const META_KEY = '_udb_data';

	/** Base sections shared by all types (Mepandes texts as base defaults). */
	private static function base_sections() {
		$palettes = array();
		foreach ( UDB_Types::palettes() as $k => $p ) {
			$palettes[ $k ] = $p['label'];
		}

		return array(
			'cover'        => array(
				'title'  => 'Sampul',
				'intro'  => 'Teks pada amplop pembuka dan bagian atas undangan.',
				'fields' => array(
					'label'            => array( 'type' => 'text', 'label' => 'Label acara', 'default' => 'Karya Manusa Yadnya' ),
					'subtitle'         => array( 'type' => 'text', 'label' => 'Subjudul', 'default' => 'Ngeraja Singa, Ngeraja Sewala, lan Mepandes' ),
					'heroNames'        => array( 'type' => 'text', 'label' => 'Nama panggilan peserta (judul besar)', 'default' => 'Putu, Kadek & Komang' ),
					'letterLabel'      => array( 'type' => 'text', 'label' => 'Label pada surat di dalam amplop', 'default' => 'Undangan' ),
					'toLabel'          => array( 'type' => 'text', 'label' => 'Label penerima', 'default' => 'Kpd. Bapak/Ibu/Saudara/i :' ),
					'defaultGuestName' => array( 'type' => 'text', 'label' => 'Nama tamu bawaan', 'default' => 'Bapak / Ibu / Saudara / i', 'help' => 'Ditampilkan bila link dibuka tanpa nama tamu.' ),
					'apologyNote'      => array( 'type' => 'text', 'label' => 'Catatan kecil di bawah nama tamu', 'default' => 'Mohon maaf bila ada kesalahan penulisan nama dan gelar', 'help' => 'Kosongkan untuk menyembunyikan.' ),
					'ctaButtonText'    => array( 'type' => 'text', 'label' => 'Teks tombol buka', 'default' => 'Buka Undangan' ),
					'shareDescription' => array( 'type' => 'textarea', 'rows' => 2, 'label' => 'Deskripsi saat link dibagikan', 'default' => 'Undangan Karya Manusa Yadnya: Ngeraja Singa, Ngeraja Sewala, lan Mepandes.', 'help' => 'Muncul di pratinjau WhatsApp / Facebook. Judul pratinjau memakai judul undangan.' ),
				),
			),
			'letter'       => array(
				'title'  => 'Surat Undangan',
				'intro'  => 'Kalimat pembuka undangan dan kotak jadwal.',
				'fields' => array(
					'scriptTitle'        => array( 'type' => 'text', 'label' => 'Salam pembuka (judul indah)', 'default' => 'Om Swastyastu', 'help' => 'Kosongkan untuk menyembunyikan.' ),
					'showAksara'         => array( 'type' => 'checkbox', 'label' => 'Tampilkan aksara Bali', 'default' => true ),
					'title'              => array( 'type' => 'text', 'label' => 'Judul surat', 'default' => 'Mohon Perhatian' ),
					'greeting'           => array( 'type' => 'text', 'label' => 'Salam', 'default' => 'Om Swastyastu,' ),
					'paragraph1'         => array( 'type' => 'textarea', 'rows' => 3, 'label' => 'Paragraf 1', 'default' => 'Sebelumnya kami mohon maaf, karena keterbatasan waktu, kiranya Bapak/Ibu/Saudara/i berkenan menerima undangan ini melalui grup WhatsApp.' ),
					'paragraph2'         => array( 'type' => 'textarea', 'rows' => 3, 'label' => 'Paragraf 2', 'default' => 'Dengan penuh rasa syukur dan bahagia, kami dapat melaksanakan Karya Manusa Yadnya untuk menuntaskan upacara putra-putri kami, yaitu Ngeraja Singa, Ngeraja Sewala, sekaligus Mepandes yang pertama, yang diikuti oleh:' ),
					'showCalendarButton' => array( 'type' => 'checkbox', 'label' => 'Tampilkan tombol "Simpan ke Kalender"', 'default' => true ),
					'calendarButtonText' => array( 'type' => 'text', 'label' => 'Teks tombol kalender', 'default' => 'Simpan ke Kalender' ),
				),
			),
			'participants' => array(
				'title'    => 'Peserta',
				'intro'    => 'Urutan bisa diubah dengan tombol panah.',
				'fields'   => array(
					'show'  => array( 'type' => 'checkbox', 'label' => 'Tampilkan bagian ini', 'default' => true ),
					'title' => array( 'type' => 'text', 'label' => 'Judul bagian', 'default' => 'Mepandes (Potong Gigi) :' ),
				),
				'repeater' => array(
					'key'         => 'items',
					'label'       => 'Orang',
					'add_label'   => 'Tambah orang',
					'title_field' => 'name',
					'fields'      => array(
						'name'           => array( 'type' => 'text', 'label' => 'Nama lengkap', 'default' => '' ),
						'birthOrderNote' => array( 'type' => 'text', 'label' => 'Urutan / keterangan', 'default' => '', 'placeholder' => 'Putri Pertama' ),
						'ceremonyType'   => array( 'type' => 'text', 'label' => 'Upacara yang diikuti', 'default' => '', 'placeholder' => 'Ngeraja Sewala & Mepandes' ),
						'note'           => array( 'type' => 'text', 'label' => 'Catatan kecil (griya / alamat)', 'default' => '' ),
						'gender'         => array(
							'type'    => 'select',
							'label'   => 'Ilustrasi bila foto kosong',
							'default' => 'female',
							'options' => array(
								'female' => 'Potret perempuan',
								'male'   => 'Potret laki-laki',
								'none'   => 'Inisial nama',
							),
						),
						'photo'          => array( 'type' => 'image', 'label' => 'Foto (opsional)', 'default' => 0 ),
					),
					'default'     => array(
						array( 'name' => 'Nama Lengkap Peserta Pertama', 'birthOrderNote' => 'Putri Pertama', 'ceremonyType' => 'Ngeraja Sewala & Mepandes', 'note' => 'Nama Griya / Alamat', 'gender' => 'female', 'photo' => 0 ),
						array( 'name' => 'Nama Lengkap Peserta Kedua', 'birthOrderNote' => 'Putra Kedua', 'ceremonyType' => 'Ngeraja Singa & Mepandes', 'note' => 'Nama Griya / Alamat', 'gender' => 'male', 'photo' => 0 ),
					),
				),
			),
			'families'     => array(
				'title'    => 'Keluarga',
				'intro'    => 'Keluarga yang mengundang: nama dan asal ayah & ibu, beserta fotonya. Tambah keluarga sebanyak yang diperlukan.',
				'fields'   => array(
					'show'  => array( 'type' => 'checkbox', 'label' => 'Tampilkan bagian ini', 'default' => true ),
					'title' => array( 'type' => 'text', 'label' => 'Judul bagian', 'default' => 'Keluarga yang Mengundang' ),
					'text'  => array( 'type' => 'textarea', 'rows' => 2, 'label' => 'Kalimat pengantar (opsional)', 'default' => '' ),
				),
				'repeater' => array(
					'key'         => 'items',
					'label'       => 'Keluarga',
					'add_label'   => 'Tambah keluarga',
					'title_field' => 'label',
					'fields'      => array(
						'label'        => array( 'type' => 'text', 'label' => 'Nama keluarga', 'default' => '', 'placeholder' => 'Keluarga A' ),
						'fatherName'   => array( 'type' => 'text', 'label' => 'Nama ayah', 'default' => '' ),
						'fatherOrigin' => array( 'type' => 'text', 'label' => 'Asal ayah', 'default' => '' ),
						'fatherPhoto'  => array( 'type' => 'image', 'label' => 'Foto ayah (opsional)', 'default' => 0 ),
						'motherName'   => array( 'type' => 'text', 'label' => 'Nama ibu', 'default' => '' ),
						'motherOrigin' => array( 'type' => 'text', 'label' => 'Asal ibu', 'default' => '' ),
						'motherPhoto'  => array( 'type' => 'image', 'label' => 'Foto ibu (opsional)', 'default' => 0 ),
					),
					'default'     => array(
						array( 'label' => 'Keluarga Besar', 'fatherName' => 'Nama Ayah', 'fatherOrigin' => 'Asal / Griya Ayah', 'fatherPhoto' => 0, 'motherName' => 'Nama Ibu', 'motherOrigin' => 'Asal Ibu', 'motherPhoto' => 0 ),
					),
				),
			),
			'mantra'       => array(
				'title'  => 'Mantra',
				'intro'  => 'Satu baris teks per baris.',
				'fields' => array(
					'show'         => array( 'type' => 'checkbox', 'label' => 'Tampilkan bagian ini', 'default' => true ),
					'text'         => array( 'type' => 'textarea', 'rows' => 4, 'label' => 'Teks mantra', 'default' => "Om Dipa jaya maha teja,\nSarira alita wacana manah suddha mana.\nOm Santih, Santih, Santih, Om." ),
					'label'        => array( 'type' => 'text', 'label' => 'Keterangan', 'default' => '(Mantra Mepandes)' ),
					'meaningTitle' => array( 'type' => 'text', 'label' => 'Judul arti', 'default' => 'Artinya :' ),
					'meaning'      => array( 'type' => 'textarea', 'rows' => 3, 'label' => 'Arti', 'default' => 'Semoga cahaya terang menerangi jiwa, badan, ucapan, dan pikiran menjadi suci. Semoga damai, damai, damai senantiasa.' ),
				),
			),
			'event'        => array(
				'title'    => 'Waktu & Tempat',
				'intro'    => 'Nama hari, bulan, hitung mundur dan link kalender dihitung otomatis dari tanggal.',
				'fields'   => array(
					'date'          => array( 'type' => 'date', 'label' => 'Tanggal acara', 'default' => '' ),
					'timeStart'     => array( 'type' => 'time', 'label' => 'Jam mulai', 'default' => '08:00' ),
					'timeEnd'       => array( 'type' => 'time', 'label' => 'Jam selesai (opsional)', 'default' => '', 'help' => 'Kosongkan untuk menampilkan teks di bawah.' ),
					'endLabel'      => array( 'type' => 'text', 'label' => 'Teks bila jam selesai kosong', 'default' => 'Selesai' ),
					'timezone'      => array(
						'type'    => 'select',
						'label'   => 'Zona waktu',
						'default' => 'WITA',
						'options' => array(
							'WIB'  => 'WIB (UTC+7)',
							'WITA' => 'WITA (UTC+8)',
							'WIT'  => 'WIT (UTC+9)',
						),
					),
					'dayLabel'      => array( 'type' => 'text', 'label' => 'Nama hari (opsional)', 'default' => '', 'help' => 'Kosongkan agar otomatis. Isi untuk menimpa, mis. "Minggu, Redite Umanis Ukir".' ),
					'venue'         => array( 'type' => 'textarea', 'rows' => 2, 'label' => 'Tempat', 'default' => 'Nama Griya / Pura, Desa, Kecamatan, Kabupaten' ),
					'subtitle'      => array( 'type' => 'text', 'label' => 'Subjudul bagian', 'default' => 'Acara Spesial Kami' ),
					'title'         => array( 'type' => 'text', 'label' => 'Judul bagian', 'default' => 'Tanggal Upacara' ),
					'boxTitle'      => array( 'type' => 'text', 'label' => 'Judul kotak acara utama', 'default' => 'Upacara' ),
					'showCountdown' => array( 'type' => 'checkbox', 'label' => 'Tampilkan hitung mundur', 'default' => true ),
					'passedTitle'   => array( 'type' => 'text', 'label' => 'Teks setelah acara dimulai', 'default' => 'Acara Sedang / Telah Berlangsung' ),
					'passedText'    => array( 'type' => 'text', 'label' => 'Ucapan setelah acara dimulai', 'default' => 'Terima kasih atas doa dan restu Bapak/Ibu/Saudara/i sekalian' ),
					'sessionsTitle' => array( 'type' => 'text', 'label' => 'Judul acara tambahan', 'default' => 'Rangkaian Acara' ),
				),
				'repeater' => array(
					'key'         => 'sessions',
					'label'       => 'Acara tambahan',
					'add_label'   => 'Tambah acara (mis. Resepsi)',
					'title_field' => 'name',
					'fields'      => array(
						'name'      => array( 'type' => 'text', 'label' => 'Nama acara', 'default' => '', 'placeholder' => 'Resepsi' ),
						'date'      => array( 'type' => 'date', 'label' => 'Tanggal', 'default' => '' ),
						'timeStart' => array( 'type' => 'time', 'label' => 'Jam mulai', 'default' => '' ),
						'timeEnd'   => array( 'type' => 'time', 'label' => 'Jam selesai', 'default' => '' ),
						'venue'     => array( 'type' => 'text', 'label' => 'Tempat', 'default' => '' ),
					),
					'default'     => array(),
				),
			),
			'agenda'       => array(
				'title'    => 'Agenda',
				'intro'    => 'Susunan acara berurutan, mis. untuk rapat atau resepsi.',
				'fields'   => array(
					'show'  => array( 'type' => 'checkbox', 'label' => 'Tampilkan bagian ini', 'default' => false ),
					'title' => array( 'type' => 'text', 'label' => 'Judul bagian', 'default' => 'Susunan Acara' ),
				),
				'repeater' => array(
					'key'         => 'items',
					'label'       => 'Agenda',
					'add_label'   => 'Tambah agenda',
					'title_field' => 'title',
					'fields'      => array(
						'time'  => array( 'type' => 'text', 'label' => 'Jam', 'default' => '', 'placeholder' => '09:00' ),
						'title' => array( 'type' => 'text', 'label' => 'Kegiatan', 'default' => '' ),
						'note'  => array( 'type' => 'text', 'label' => 'Keterangan (opsional)', 'default' => '' ),
					),
					'default'     => array(),
				),
			),
			'location'     => array(
				'title'  => 'Lokasi',
				'intro'  => 'Peta Google Maps disematkan otomatis dari kata kunci lokasi.',
				'fields' => array(
					'show'             => array( 'type' => 'checkbox', 'label' => 'Tampilkan bagian ini', 'default' => true ),
					'subtitle'         => array( 'type' => 'text', 'label' => 'Subjudul', 'default' => 'Google Maps' ),
					'title'            => array( 'type' => 'text', 'label' => 'Judul', 'default' => 'Lokasi Upacara' ),
					'address'          => array( 'type' => 'textarea', 'rows' => 2, 'label' => 'Alamat yang ditampilkan', 'default' => 'Nama Griya / Pura, Desa, Kecamatan, Kabupaten, Bali' ),
					'mapQuery'         => array( 'type' => 'text', 'label' => 'Kata kunci peta (opsional)', 'default' => '', 'help' => 'Nama tempat untuk pencarian Google Maps. Kosongkan untuk memakai alamat.' ),
					'mapUrl'           => array( 'type' => 'url', 'label' => 'Link Google Maps (opsional)', 'default' => '', 'placeholder' => 'https://maps.app.goo.gl/...' ),
					'buttonText'       => array( 'type' => 'text', 'label' => 'Teks tombol peta', 'default' => 'Buka Maps' ),
					'onlineUrl'        => array( 'type' => 'url', 'label' => 'Link acara online (opsional)', 'default' => '', 'placeholder' => 'https://zoom.us/j/... atau https://meet.google.com/...' ),
					'onlineButtonText' => array( 'type' => 'text', 'label' => 'Teks tombol online', 'default' => 'Gabung Secara Online' ),
				),
			),
			'contact'      => array(
				'title'  => 'Konfirmasi',
				'intro'  => 'Tombol WhatsApp untuk konfirmasi kehadiran atau narahubung. Muncul bila nomor diisi.',
				'fields' => array(
					'show'       => array( 'type' => 'checkbox', 'label' => 'Tampilkan bagian ini', 'default' => false ),
					'title'      => array( 'type' => 'text', 'label' => 'Judul', 'default' => 'Konfirmasi Kehadiran' ),
					'text'       => array( 'type' => 'textarea', 'rows' => 2, 'label' => 'Keterangan', 'default' => '' ),
					'name'       => array( 'type' => 'text', 'label' => 'Nama kontak (opsional)', 'default' => '' ),
					'phone'      => array( 'type' => 'text', 'label' => 'Nomor WhatsApp', 'default' => '', 'placeholder' => '0812xxxxxxx' ),
					'buttonText' => array( 'type' => 'text', 'label' => 'Teks tombol', 'default' => 'Konfirmasi via WhatsApp' ),
					'message'    => array( 'type' => 'textarea', 'rows' => 2, 'label' => 'Pesan otomatis', 'default' => 'Halo, saya {nama} ingin mengonfirmasi kehadiran.', 'help' => '{nama} diganti dengan nama tamu dari link.' ),
				),
			),
			'closing'      => array(
				'title'  => 'Penutup',
				'intro'  => '',
				'fields' => array(
					'paragraph1'    => array( 'type' => 'textarea', 'rows' => 4, 'label' => 'Paragraf penutup', 'default' => 'Atas kesediaan Bapak/Ibu/Saudara/i sekalian untuk hadir sebagai saksi serta memberikan doa restu, agar karya kami dapat berjalan lancar dan berhasil sesuai harapan, kami mengucapkan terima kasih yang sebesar-besarnya.' ),
					'paragraph2'    => array( 'type' => 'text', 'label' => 'Kalimat sebelum salam', 'default' => 'Sebagai penutup, kami haturkan salam:' ),
					'salutation'    => array( 'type' => 'text', 'label' => 'Salam penutup', 'default' => 'Om Santi Santi Santi Om.' ),
					'familySignoff' => array( 'type' => 'text', 'label' => 'Label pengundang', 'default' => 'Keluarga Besar' ),
					'familyName'    => array( 'type' => 'text', 'label' => 'Nama pengundang', 'default' => 'Nama Keluarga / Griya' ),
					'footer'        => array( 'type' => 'text', 'label' => 'Teks footer', 'default' => 'Undangan Digital Bali' ),
				),
			),
			'design'       => array(
				'title'  => 'Tema',
				'intro'  => 'Warna dan gaya tampilan undangan.',
				'fields' => array(
					'style'         => array(
						'type'    => 'style',
						'label'   => 'Gaya desain',
						'default' => 'bali',
						'options' => array(
							'bali'       => 'Tradisional Bali',
							'klasik'     => 'Klasik',
							'pointilis'  => 'Pointilis',
							'postmodern' => 'Post Modern',
							'doodle'     => 'Doodle (Gen-Z)',
							'storybook'  => 'Storybook',
							'retro'      => 'Retro 90-an & Y2K',
							'cinematic'  => 'Cinematic',
							'anime'      => 'Anime & Pop',
							'boarding'   => 'Boarding Pass',
						),
					),
					'theme'         => array( 'type' => 'theme', 'label' => 'Tema warna', 'default' => 'emas', 'options' => $palettes ),
					'headingStyle'  => array(
						'type'    => 'select',
						'label'   => 'Gaya judul',
						'default' => 'script',
						'options' => array(
							'script' => 'Huruf indah (latin tegak bersambung)',
							'serif'  => 'Klasik tegak (resmi)',
							'bold'   => 'Tegas modern',
						),
						'help'    => 'Gaya Klasik dan Post Modern memakai huruf judul khasnya sendiri.',
					),
					'showOrnaments' => array( 'type' => 'checkbox', 'label' => 'Tampilkan ornamen patra Bali di sisi halaman (layar lebar)', 'default' => true ),
				),
			),
			'media'        => array(
				'title'  => 'Gambar & Musik',
				'intro'  => 'Kosongkan untuk memakai tampilan bawaan. Gunakan foto JPG/WebP ukuran wajar agar undangan cepat dibuka.',
				'fields' => array(
					'heroImage'   => array( 'type' => 'image', 'label' => 'Foto sampul (potret)', 'default' => 0, 'fallback' => 'images/bali_temple_hero.webp' ),
					'eventImage'  => array( 'type' => 'image', 'label' => 'Foto latar bagian tanggal', 'default' => 0, 'fallback' => 'images/bali_temple_event.webp' ),
					'aksaraImage' => array( 'type' => 'image', 'label' => 'Gambar aksara / logo', 'default' => 0, 'fallback' => 'images/swastyastu.svg', 'help' => 'Gambar bertinta hitam dengan latar transparan (diwarnai otomatis).' ),
					'musicSource' => array(
						'type'    => 'select',
						'label'   => 'Sumber musik latar',
						'default' => 'mp3',
						'options' => array(
							'mp3'     => 'File MP3 (unggah)',
							'youtube' => 'Link YouTube',
							'none'    => 'Tanpa musik',
						),
					),
					'audio'       => array( 'type' => 'audio', 'label' => 'File MP3', 'default' => 0, 'help' => 'Diputar saat amplop dibuka. Disarankan MP3 64–128 kbps.' ),
					'youtubeUrl'  => array( 'type' => 'url', 'label' => 'Link YouTube', 'default' => '', 'placeholder' => 'https://www.youtube.com/watch?v=... atau https://youtu.be/...', 'help' => 'Hanya suaranya yang diputar. Tambahkan ?t=30 di link untuk mulai dari detik ke-30. Video yang tidak mengizinkan disematkan tidak bisa diputar.' ),
				),
			),
		);
	}

	/** Sections for a type (labels and tab names adjusted). */
	public static function sections( $type = 'mepandes' ) {
		static $cache = array();
		if ( isset( $cache[ $type ] ) ) {
			return $cache[ $type ];
		}
		$sections = self::base_sections();
		$def      = UDB_Types::get( $type );

		if ( empty( $def['photos'] ) ) {
			$sections['media']['fields']['heroImage']['fallback']  = '';
			$sections['media']['fields']['eventImage']['fallback'] = '';
		}
		if ( ! empty( $def['hero'] ) ) {
			// Foto sampul bawaan sesuai jenis acara (bisa diganti pengguna di tab Media).
			$sections['media']['fields']['heroImage']['fallback']  = $def['hero'];
			$sections['media']['fields']['eventImage']['fallback'] = $def['hero'];
		}
		foreach ( (array) $def['tabs'] as $sid => $title ) {
			if ( isset( $sections[ $sid ] ) ) {
				$sections[ $sid ]['title'] = $title;
			}
		}
		foreach ( (array) $def['labels'] as $path => $label ) {
			$p = explode( '.', $path );
			if ( 2 === count( $p ) && isset( $sections[ $p[0] ]['fields'][ $p[1] ] ) ) {
				$sections[ $p[0] ]['fields'][ $p[1] ]['label'] = $label;
			} elseif ( 3 === count( $p ) && isset( $sections[ $p[0] ]['repeater']['fields'][ $p[2] ] ) ) {
				$sections[ $p[0] ]['repeater']['fields'][ $p[2] ]['label'] = $label;
			}
		}

		$cache[ $type ] = apply_filters( 'udb_schema_sections', $sections, $type );
		return $cache[ $type ];
	}

	/** Default data for a type (event date defaults to 30 days from today). */
	public static function defaults( $type = 'mepandes' ) {
		$data = array();
		foreach ( self::sections( $type ) as $sid => $section ) {
			$data[ $sid ] = array();
			foreach ( $section['fields'] as $key => $field ) {
				$data[ $sid ][ $key ] = $field['default'];
			}
			if ( ! empty( $section['repeater'] ) ) {
				$data[ $sid ][ $section['repeater']['key'] ] = $section['repeater']['default'];
			}
		}
		$def = UDB_Types::get( $type );
		foreach ( (array) $def['defaults'] as $sid => $values ) {
			foreach ( (array) $values as $key => $value ) {
				$data[ $sid ][ $key ] = $value;
			}
		}
		$data['event']['date'] = wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS );
		foreach ( $data['event']['sessions'] as $i => $s ) {
			if ( empty( $s['date'] ) ) {
				$data['event']['sessions'][ $i ]['date'] = $data['event']['date'];
			}
		}
		return $data;
	}

	/** Stored data merged over the defaults of the post's type. */
	public static function get( $post_id ) {
		$type     = UDB_Types::of( $post_id );
		$defaults = self::defaults( $type );
		$saved    = $post_id ? get_post_meta( $post_id, self::META_KEY, true ) : '';
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		$data = $defaults;
		foreach ( self::sections( $type ) as $sid => $section ) {
			if ( empty( $saved[ $sid ] ) || ! is_array( $saved[ $sid ] ) ) {
				continue;
			}
			foreach ( $section['fields'] as $key => $field ) {
				if ( array_key_exists( $key, $saved[ $sid ] ) ) {
					$data[ $sid ][ $key ] = $saved[ $sid ][ $key ];
				}
			}
			if ( ! empty( $section['repeater'] ) ) {
				$rk = $section['repeater']['key'];
				if ( isset( $saved[ $sid ][ $rk ] ) && is_array( $saved[ $sid ][ $rk ] ) ) {
					$data[ $sid ][ $rk ] = $saved[ $sid ][ $rk ];
				}
			}
		}
		return $data;
	}

	/** Sanitize a single value according to its field definition. */
	public static function sanitize_field( $field, $value ) {
		if ( is_array( $value ) ) {
			$value = '';
		}
		switch ( $field['type'] ) {
			case 'checkbox':
				return ! empty( $value );
			case 'textarea':
				return sanitize_textarea_field( (string) $value );
			case 'date':
				$value = sanitize_text_field( (string) $value );
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
			case 'time':
				$value = sanitize_text_field( (string) $value );
				return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ? $value : '';
			case 'select':
			case 'theme':
			case 'style':
				$value = (string) $value;
				foreach ( $field['options'] as $k => $label ) {
					if ( strtolower( (string) $k ) === strtolower( $value ) ) {
						return $k;
					}
				}
				return $field['default'];
			case 'url':
				return esc_url_raw( trim( (string) $value ) );
			case 'image':
				$id = absint( $value );
				return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
			case 'audio':
				$id = absint( $value );
				return ( $id && 'attachment' === get_post_type( $id ) && wp_attachment_is( 'audio', $id ) ) ? $id : 0;
			case 'text':
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Sanitize a full raw submission.
	 *
	 * @param array  $raw         Raw (already unslashed) input: udb[...].
	 * @param array  $current     Current data (used to keep media when $keep_media).
	 * @param string $type        Invitation type.
	 * @param bool   $keep_media  Keep current media IDs (JSON import).
	 */
	public static function sanitize( $raw, $current, $type = 'mepandes', $keep_media = false ) {
		$clean = array();
		foreach ( self::sections( $type ) as $sid => $section ) {
			$in            = ( isset( $raw[ $sid ] ) && is_array( $raw[ $sid ] ) ) ? $raw[ $sid ] : array();
			$clean[ $sid ] = array();
			foreach ( $section['fields'] as $key => $field ) {
				if ( $keep_media && in_array( $field['type'], array( 'image', 'audio' ), true ) ) {
					$clean[ $sid ][ $key ] = isset( $current[ $sid ][ $key ] ) ? $current[ $sid ][ $key ] : $field['default'];
					continue;
				}
				if ( array_key_exists( $key, $in ) ) {
					$val = $in[ $key ];
				} elseif ( $keep_media ) {
					$val = isset( $current[ $sid ][ $key ] ) ? $current[ $sid ][ $key ] : $field['default'];
				} else {
					$val = 'checkbox' === $field['type'] ? false : $field['default'];
				}
				$clean[ $sid ][ $key ] = self::sanitize_field( $field, $val );
			}
			if ( ! empty( $section['repeater'] ) ) {
				$rep = $section['repeater'];
				if ( ! isset( $in[ $rep['key'] ] ) && $keep_media ) {
					$clean[ $sid ][ $rep['key'] ] = isset( $current[ $sid ][ $rep['key'] ] ) ? $current[ $sid ][ $rep['key'] ] : array();
					continue;
				}
				$items = ( isset( $in[ $rep['key'] ] ) && is_array( $in[ $rep['key'] ] ) ) ? $in[ $rep['key'] ] : array();
				$out   = array();
				foreach ( $items as $item ) {
					if ( ! is_array( $item ) ) {
						continue;
					}
					$row = array();
					foreach ( $rep['fields'] as $fk => $fdef ) {
						if ( $keep_media && 'image' === $fdef['type'] ) {
							$row[ $fk ] = 0;
							continue;
						}
						$row[ $fk ] = self::sanitize_field( $fdef, isset( $item[ $fk ] ) ? $item[ $fk ] : $fdef['default'] );
					}
					if ( '' === trim( (string) $row[ $rep['title_field'] ] ) ) {
						continue; // Skip empty rows.
					}
					$out[] = $row;
				}
				$clean[ $sid ][ $rep['key'] ] = array_slice( $out, 0, 50 );
			}
		}
		return $clean;
	}

	/** Data for export (no media IDs, they are site specific). */
	public static function export( $post_id ) {
		$type = UDB_Types::of( $post_id );
		$data = self::get( $post_id );
		foreach ( self::sections( $type ) as $sid => $section ) {
			foreach ( $section['fields'] as $key => $field ) {
				if ( in_array( $field['type'], array( 'image', 'audio' ), true ) ) {
					unset( $data[ $sid ][ $key ] );
				}
			}
			if ( ! empty( $section['repeater'] ) ) {
				$rk = $section['repeater']['key'];
				foreach ( $data[ $sid ][ $rk ] as $i => $row ) {
					unset( $data[ $sid ][ $rk ][ $i ]['photo'], $data[ $sid ][ $rk ][ $i ]['fatherPhoto'], $data[ $sid ][ $rk ][ $i ]['motherPhoto'] );
				}
			}
		}
		unset( $data['media'] );
		return $data;
	}

	private static function image_url( $id, $size, $fallback ) {
		$url = $id ? wp_get_attachment_image_url( $id, $size ) : '';
		return $url ? $url : ( $fallback ? UDB_URL . 'assets/' . $fallback : '' );
	}

	/** Payload printed as window.UDB_DATA. */
	public static function payload_from_data( $d, $type, $title ) {
		$media = self::sections( $type )['media']['fields'];

		$items = array();
		foreach ( (array) $d['participants']['items'] as $row ) {
			$photo = ! empty( $row['photo'] ) ? wp_get_attachment_image_url( (int) $row['photo'], 'medium_large' ) : '';
			unset( $row['photo'] );
			$row['photoUrl'] = $photo ? $photo : '';
			$items[]         = $row;
		}

		$families = array();
		foreach ( (array) ( $d['families']['items'] ?? array() ) as $row ) {
			foreach ( array( 'father', 'mother' ) as $who ) {
				$id                       = ! empty( $row[ $who . 'Photo' ] ) ? (int) $row[ $who . 'Photo' ] : 0;
				$url                      = $id ? wp_get_attachment_image_url( $id, 'medium_large' ) : '';
				$row[ $who . 'PhotoUrl' ] = $url ? $url : '';
				unset( $row[ $who . 'Photo' ] );
			}
			$families[] = $row;
		}

		$payload                          = $d;
		$payload['type']                  = $type;
		$payload['participants']['items'] = $items;
		$payload['families']['items']     = $families;
		$payload['meta']                  = array(
			'title'       => html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ),
			'description' => $d['cover']['shareDescription'],
		);
		$payload['media']                 = array(
			'heroImage'   => self::image_url( (int) $d['media']['heroImage'], '1536x1536', $media['heroImage']['fallback'] ),
			'eventImage'  => self::image_url( (int) $d['media']['eventImage'], 'large', $media['eventImage']['fallback'] ),
			'aksaraImage' => self::image_url( (int) $d['media']['aksaraImage'], 'medium', $media['aksaraImage']['fallback'] ),
			'audio'       => '',
			'youtubeId'   => '',
			'youtubeStart' => 0,
		);
		$source = $d['media']['musicSource'] ?? 'mp3';
		if ( 'mp3' === $source && ! empty( $d['media']['audio'] ) ) {
			$payload['media']['audio'] = (string) wp_get_attachment_url( (int) $d['media']['audio'] );
		} elseif ( 'youtube' === $source ) {
			$yt                                = self::parse_youtube( (string) ( $d['media']['youtubeUrl'] ?? '' ) );
			$payload['media']['youtubeId']    = $yt['id'];
			$payload['media']['youtubeStart'] = $yt['start'];
		}

		return apply_filters( 'udb_payload', $payload, $type );
	}

	public static function payload( $post_id ) {
		return self::payload_from_data( self::get( $post_id ), UDB_Types::of( $post_id ), get_the_title( $post_id ) );
	}

	/** Video id and start second from a YouTube link. */
	public static function parse_youtube( $url ) {
		$id    = '';
		$start = 0;
		if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~', $url, $m ) ) {
			$id = $m[1];
		}
		if ( preg_match( '~[?&#](?:t|start)=(?:(\d+)h)?(?:(\d+)m)?(\d+)s?~', $url, $t ) ) {
			$start = ( (int) ( $t[1] ?? 0 ) ) * 3600 + ( (int) ( $t[2] ?? 0 ) ) * 60 + (int) $t[3];
		}
		return array(
			'id'    => $id,
			'start' => $start,
		);
	}

	/** Image used for share previews (og:image) — always a real photo. */
	public static function share_image( $payload ) {
		return $payload['media']['heroImage'] ? $payload['media']['heroImage'] : UDB_URL . 'assets/images/bali_temple_hero.webp';
	}
}
