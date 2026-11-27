<?php
/**
 * Jenis undangan tambahan: upacara Bali (Otonan, Ngaben, Ngenteg Linggih, Nyekah),
 * perayaan (Sweet Seventeen, Arisan, Graduation, Reuni), dan acara usaha (Grand Opening,
 * Product Launching, Exhibition).
 *
 * Setiap jenis punya tema sendiri: palet warna, gaya desain + gaya judul, ikon,
 * dan motif yang tidak dipakai jenis lain. Sampulnya memakai lambang ikon, bukan amplop.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Types_Acara {

	public static function init() {
		add_filter( 'udb_palettes', array( __CLASS__, 'palettes' ) );
		add_filter( 'udb_types', array( __CLASS__, 'types' ) );
	}

	/** Palet khusus untuk tiap jenis baru (satu palet, satu jenis). */
	public static function palettes( $palettes ) {
		return $palettes + array(
			'kunyit' => array( 'label' => 'Kuning Kunyit', 'accent' => '#A06500', 'light' => '#F3D27A', 'ink' => '#2A1C05', 'seal' => '#6F7D1E' ),
			'abu'    => array( 'label' => 'Abu Arang', 'accent' => '#5B5552', 'light' => '#D9D2C7', 'ink' => '#171513', 'seal' => '#3A3330' ),
			'jingga' => array( 'label' => 'Jingga Pura', 'accent' => '#B4501A', 'light' => '#F4C27A', 'ink' => '#2B1006', 'seal' => '#7E2A0B' ),
			'padma'  => array( 'label' => 'Padma Lembayung', 'accent' => '#6B4C7A', 'light' => '#DCCBE6', 'ink' => '#1D1424', 'seal' => '#4A3157' ),
			'lilac'  => array( 'label' => 'Lilac Manis', 'accent' => '#A23CB0', 'light' => '#F5C6F0', 'ink' => '#26102B', 'seal' => '#7E2A8C' ),
			'toga'   => array( 'label' => 'Biru Toga & Emas', 'accent' => '#1F3A68', 'light' => '#E5C36A', 'ink' => '#0B1426', 'seal' => '#142849' ),
			'retro'  => array( 'label' => 'Teal Retro', 'accent' => '#1D7874', 'light' => '#F6B26B', 'ink' => '#0D2423', 'seal' => '#C2562F' ),
			'pita'   => array( 'label' => 'Merah Pita', 'accent' => '#C2261C', 'light' => '#F7D774', 'ink' => '#2A0806', 'seal' => '#8E1911' ),
			'neon'   => array( 'label' => 'Indigo Neon', 'accent' => '#4F3CC9', 'light' => '#7FE7F2', 'ink' => '#0A0A1F', 'seal' => '#2E2380' ),
			'sakura' => array( 'label' => 'Blush Sakura', 'accent' => '#B4486E', 'light' => '#F7D6E0', 'ink' => '#2B1420', 'seal' => '#8E3456' ),
			'teh'    => array( 'label' => 'Hijau Teh', 'accent' => '#3E7A5C', 'light' => '#EAD9A6', 'ink' => '#10201A', 'seal' => '#8A5A1E' ),
			'galeri' => array( 'label' => 'Terakota Galeri', 'accent' => '#A4472A', 'light' => '#E9D8C4', 'ink' => '#1E1A18', 'seal' => '#3F3A36' ),
		);
	}

	/** Agenda bawaan dari pasangan [jam, kegiatan]. */
	private static function agenda( $title, $rows ) {
		return array(
			'show'  => true,
			'title' => $title,
			'items' => array_map(
				function ( $r ) {
					return array( 'time' => $r[0], 'title' => $r[1], 'note' => '' );
				},
				$rows
			),
		);
	}

	/** Kategori untuk halaman contoh undangan. */
	public static function categories() {
		return apply_filters( 'udb_kategori', array(
			'pernikahan' => array( 'label' => 'Pernikahan', 'desc' => 'Pawiwahan, pernikahan, dan bridal shower dengan profil mempelai, keluarga, dan rangkaian acara.' ),
			'upacara'    => array( 'label' => 'Upacara Adat Bali', 'desc' => 'Manusa Yadnya, Pitra Yadnya, dan Dewa Yadnya, lengkap dengan salam dan doa.' ),
			'perayaan'   => array( 'label' => 'Perayaan', 'desc' => 'Ulang tahun, sweet seventeen, arisan, wisuda, dan reuni yang ceria.' ),
			'bisnis'     => array( 'label' => 'Bisnis & Organisasi', 'desc' => 'Peresmian usaha, peluncuran produk, pameran, dan rapat.' ),
		) );
	}

	public static function types( $types ) {
		$bali_close = 'Om Santih, Santih, Santih Om.';

		$types['otonan'] = array(
			'label'       => 'Otonan',
			'short'       => 'Otonan',
			'description' => 'Undangan upacara Otonan (hari kelahiran menurut pawukon), termasuk Otonan pertama si kecil.',
			'photos'      => true,
			'minor'       => true,
			'icon'        => '<path d="M12 3l6 12H6z"/><path d="M4 15h16l-2 5H6z"/><path d="M9.5 10h5M8 13h8"/><circle cx="12" cy="3" r="1"/>',
			'motif'       => 'janur',
			'tabs'        => array( 'participants' => 'Yang Diotonin', 'mantra' => 'Doa' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama yang diotonin (judul besar)',
				'participants.items.birthOrderNote' => 'Keterangan (mis. Otonan pertama, 6 bulan)',
				'participants.items.ceremonyType'   => 'Wuku / hari kelahiran',
				'participants.items.note'           => 'Putra/putri dari',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'bali', 'theme' => 'kunyit', 'headingStyle' => 'script', 'showOrnaments' => true ),
				'cover'        => array( 'label' => 'Manusa Yadnya', 'subtitle' => 'Upacara Otonan', 'heroNames' => 'Putu Ayu', 'shareDescription' => 'Undangan upacara Otonan. Mohon doa restu Bapak/Ibu/Saudara/i.' ),
				'letter'       => array(
					'scriptTitle' => 'Om Swastyastu',
					'showAksara'  => true,
					'title'       => 'Undangan Otonan',
					'greeting'    => 'Om Swastyastu,',
					'paragraph1'  => 'Atas Asung Kertha Wara Nugraha Ida Sang Hyang Widhi Wasa, kami bermaksud mengundang Bapak/Ibu/Saudara/i pada upacara Otonan putra/putri kami.',
					'paragraph2'  => 'Upacara Otonan dipersembahkan untuk:',
				),
				'participants' => array(
					'show'  => true,
					'title' => 'Yang Diotonin',
					'items' => array( array( 'name' => 'I Putu Nama Anak', 'birthOrderNote' => 'Otonan pertama (6 bulan)', 'ceremonyType' => 'Redite Umanis Wuku Sinta', 'note' => 'Putra dari Bapak ... & Ibu ...', 'gender' => 'male', 'photo' => 0 ) ),
				),
				'families'     => array(
					'show'  => true,
					'title' => 'Orang Tua',
					'text'  => 'Kami yang berbahagia:',
					'items' => array( array( 'label' => 'Orang Tua', 'fatherName' => 'Bapak Nama Ayah', 'fatherOrigin' => 'Banjar / Desa', 'fatherPhoto' => 0, 'motherName' => 'Ibu Nama Ibu', 'motherOrigin' => 'Banjar / Desa', 'motherPhoto' => 0 ) ),
				),
				'mantra'       => array( 'show' => true, 'text' => 'Om Dirghayur astu tat astu astu swaha.', 'label' => 'Doa panjang umur', 'meaningTitle' => 'Artinya :', 'meaning' => 'Ya Tuhan, semoga dianugerahi umur panjang. Semoga demikianlah adanya.' ),
				'event'        => array( 'subtitle' => 'Hari Baik', 'title' => 'Waktu Upacara', 'boxTitle' => 'Upacara Otonan', 'timeStart' => '09:00', 'timeEnd' => '12:00', 'venue' => 'Rumah keluarga, Banjar, Desa', 'sessions' => array() ),
				'location'     => array( 'title' => 'Lokasi Upacara' ),
				'contact'      => array( 'show' => true, 'title' => 'Konfirmasi Kehadiran', 'text' => 'Mohon kabari kehadiran Bapak/Ibu/Saudara/i melalui WhatsApp.', 'buttonText' => 'Konfirmasi via WhatsApp', 'message' => 'Om Swastyastu, saya {nama} ingin mengonfirmasi kehadiran pada upacara Otonan.' ),
				'closing'      => array( 'paragraph1' => 'Merupakan suatu kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.', 'paragraph2' => 'Atas kehadiran dan doa restunya, kami ucapkan terima kasih.', 'salutation' => $bali_close, 'familySignoff' => 'Kami yang berbahagia', 'familyName' => 'Keluarga Besar ...' ),
			),
		);

		$types['ngaben'] = array(
			'label'       => 'Ngaben',
			'short'       => 'Ngaben',
			'description' => 'Pemberitahuan dan undangan upacara Pitra Yadnya (Ngaben) dengan nuansa tenang dan hormat.',
			'photos'      => true,
			'icon'        => '<path d="M12 2l2.5 3h-5z"/><path d="M8.5 5h7l1.5 3h-10z"/><path d="M6.5 8h11l1.5 3.5h-14z"/><path d="M8 11.5h8V18H8z"/><path d="M5 18h14l1 3H4z"/>',
			'motif'       => 'bade',
			'tabs'        => array( 'participants' => 'Almarhum', 'families' => 'Keluarga', 'mantra' => 'Doa' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama almarhum/almarhumah (judul besar)',
				'participants.items.birthOrderNote' => 'Tanggal lahir – wafat',
				'participants.items.ceremonyType'   => 'Upacara',
				'participants.items.note'           => 'Banjar / Desa',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'klasik', 'theme' => 'abu', 'headingStyle' => 'serif', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Pitra Yadnya', 'subtitle' => 'Upacara Ngaben', 'heroNames' => 'Alm. I Wayan ...', 'apologyNote' => '', 'shareDescription' => 'Pemberitahuan upacara Pitra Yadnya (Ngaben).' ),
				'letter'       => array(
					'scriptTitle' => 'Om Swastyastu',
					'showAksara'  => true,
					'title'       => 'Upacara Pitra Yadnya',
					'greeting'    => 'Om Swastyastu,',
					'paragraph1'  => 'Dengan memohon tuntunan Ida Sang Hyang Widhi Wasa, kami keluarga besar memberitahukan bahwa akan dilaksanakan upacara Pitra Yadnya (Ngaben) untuk:',
					'paragraph2'  => 'Kami mohon doa dan kehadiran Bapak/Ibu/Saudara/i.',
				),
				'participants' => array(
					'show'  => true,
					'title' => 'Almarhum / Almarhumah',
					'items' => array( array( 'name' => 'Alm. I Wayan Nama Lengkap', 'birthOrderNote' => 'Lahir ... – Wafat ...', 'ceremonyType' => 'Ngaben', 'note' => 'Banjar / Desa, Kabupaten', 'gender' => 'male', 'photo' => 0 ) ),
				),
				'families'     => array(
					'show'  => true,
					'title' => 'Keluarga yang Berduka',
					'text'  => 'Kami yang berduka:',
					'items' => array( array( 'label' => 'Keluarga', 'fatherName' => 'Nama anggota keluarga', 'fatherOrigin' => '', 'fatherPhoto' => 0, 'motherName' => 'Nama anggota keluarga', 'motherOrigin' => '', 'motherPhoto' => 0 ) ),
				),
				'mantra'       => array( 'show' => true, 'text' => 'Om Swargantu, Moksantu, Sunyantu, Murcantu.', 'label' => 'Doa untuk yang telah berpulang', 'meaningTitle' => 'Artinya :', 'meaning' => 'Ya Tuhan, semoga arwah beliau mendapat tempat yang layak, mencapai moksa, dan menyatu dengan-Mu.' ),
				'event'        => array(
					'subtitle'      => 'Rangkaian Upacara',
					'title'         => 'Waktu Upacara',
					'boxTitle'      => 'Upacara Ngaben',
					'timeStart'     => '10:00',
					'venue'         => 'Rumah duka, Banjar, Desa',
					'sessionsTitle' => 'Rangkaian Upacara',
					'sessions'      => array( array( 'name' => 'Ngaskara & Pemberangkatan', 'date' => '', 'timeStart' => '10:00', 'timeEnd' => '12:00', 'venue' => 'Rumah duka' ), array( 'name' => 'Pembakaran', 'date' => '', 'timeStart' => '13:00', 'timeEnd' => '16:00', 'venue' => 'Setra desa' ) ),
				),
				'location'     => array( 'title' => 'Lokasi Rumah Duka' ),
				'contact'      => array( 'show' => true, 'title' => 'Informasi', 'text' => 'Untuk informasi upacara, silakan hubungi keluarga:', 'buttonText' => 'Hubungi Keluarga', 'message' => 'Om Swastyastu, saya {nama} ingin menyampaikan belasungkawa dan menanyakan informasi upacara.' ),
				'closing'      => array( 'paragraph1' => 'Atas kehadiran, doa, dan perhatian Bapak/Ibu/Saudara/i, kami mengucapkan terima kasih.', 'paragraph2' => '', 'salutation' => $bali_close, 'familySignoff' => 'Kami yang berduka', 'familyName' => 'Keluarga Besar ...' ),
			),
		);

		$types['ngenteg-linggih'] = array(
			'label'       => 'Ngenteg Linggih',
			'short'       => 'Ngenteg Linggih',
			'description' => 'Undangan Karya Dewa Yadnya Ngenteg Linggih di pura, lengkap dengan rangkaian karya.',
			'photos'      => false,
			'icon'        => '<path d="M12 2v2"/><path d="M8 7.5c1.5-.5 3-1.6 4-3.5 1 1.9 2.5 3 4 3.5"/><path d="M6 11c2-.5 4.3-1.7 6-3.5 1.7 1.8 4 3 6 3.5"/><path d="M4 14.5c2.5-.5 5.5-2 8-3.8 2.5 1.8 5.5 3.3 8 3.8"/><path d="M8 14.5V21h8v-6.5M3 21h18M11 21v-3h2v3"/>',
			'motif'       => 'meru',
			'tabs'        => array( 'participants' => 'Panitia Karya', 'mantra' => 'Mantra' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama pura (judul besar)',
				'participants.items.birthOrderNote' => 'Jabatan dalam karya',
				'participants.items.ceremonyType'   => 'Banjar / desa adat',
				'participants.items.note'           => 'Catatan',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'bali', 'theme' => 'jingga', 'headingStyle' => 'serif', 'showOrnaments' => true ),
				'cover'        => array( 'label' => 'Dewa Yadnya', 'subtitle' => 'Karya Ngenteg Linggih', 'heroNames' => 'Pura ...', 'toLabel' => 'Kepada Yth. :', 'defaultGuestName' => 'Umat Sedharma', 'apologyNote' => '', 'shareDescription' => 'Undangan Karya Ngenteg Linggih. Mohon kehadiran untuk ngaturang bakti.' ),
				'letter'       => array(
					'scriptTitle' => 'Om Swastyastu',
					'showAksara'  => true,
					'title'       => 'Karya Ngenteg Linggih',
					'greeting'    => 'Om Swastyastu,',
					'paragraph1'  => 'Atas Asung Kertha Wara Nugraha Ida Sang Hyang Widhi Wasa, kami mengundang umat sedharma untuk ngaturang bakti dan menyaksikan Karya Ngenteg Linggih.',
					'paragraph2'  => 'Karya ini diselenggarakan oleh pengempon pura bersama panitia karya:',
				),
				'participants' => array(
					'show'  => true,
					'title' => 'Panitia Karya',
					'items' => array( array( 'name' => 'Nama Manggala Karya', 'birthOrderNote' => 'Manggala Karya', 'ceremonyType' => 'Desa Adat ...', 'note' => '', 'gender' => 'none', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => 'Om a no bhadrah kratavo yantu visvatah.', 'label' => '(Rgveda I.89.1)', 'meaningTitle' => 'Artinya :', 'meaning' => 'Semoga pikiran yang baik datang dari segala penjuru.' ),
				'event'        => array( 'subtitle' => 'Puncak Karya', 'title' => 'Waktu Karya', 'boxTitle' => 'Puncak Karya Ngenteg Linggih', 'timeStart' => '10:00', 'venue' => 'Pura ..., Desa, Kecamatan, Kabupaten', 'sessions' => array() ),
				'agenda'       => self::agenda( 'Rangkaian Karya', array( array( 'H-7', 'Nuasen karya' ), array( 'H-3', 'Melasti' ), array( '10:00', 'Puncak karya' ), array( 'H+3', 'Nyineb' ) ) ),
				'location'     => array( 'title' => 'Lokasi Pura' ),
				'contact'      => array( 'show' => true, 'title' => 'Panitia Karya', 'text' => 'Informasi punia dan rangkaian karya dapat ditanyakan kepada panitia:', 'buttonText' => 'Hubungi Panitia', 'message' => 'Om Swastyastu, saya {nama} ingin bertanya tentang Karya Ngenteg Linggih.' ),
				'closing'      => array( 'paragraph1' => 'Atas kehadiran dan punia Bapak/Ibu/Saudara/i, kami mengucapkan terima kasih.', 'paragraph2' => '', 'salutation' => $bali_close, 'familySignoff' => 'Hormat kami', 'familyName' => 'Panitia Karya & Pengempon Pura ...' ),
			),
		);

		$types['nyekah'] = array(
			'label'       => 'Nyekah / Memukur',
			'short'       => 'Nyekah',
			'description' => 'Undangan upacara Atma Wedana (Nyekah/Memukur) untuk penyucian lanjutan para leluhur.',
			'photos'      => true,
			'icon'        => '<path d="M12 21c-4.2 0-8-2.2-9-6.5 3.3 0 6.4 1.3 9 4.2 2.6-2.9 5.7-4.2 9-4.2-1 4.3-4.8 6.5-9 6.5z"/><path d="M12 18.5c-2.2-2.3-3.3-5.2-3-8.5 1.4.9 2.4 2.1 3 3.6.6-1.5 1.6-2.7 3-3.6.3 3.3-.8 6.2-3 8.5z"/><path d="M12 13c-.6-3-.4-6 0-9 .4 3 .6 6 0 9z"/>',
			'motif'       => 'padma',
			'tabs'        => array( 'participants' => 'Sang Pitara', 'families' => 'Keluarga', 'mantra' => 'Doa' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Judul (mis. nama keluarga)',
				'participants.items.birthOrderNote' => 'Hubungan keluarga',
				'participants.items.ceremonyType'   => 'Upacara',
				'participants.items.note'           => 'Banjar / Desa',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'pointilis', 'theme' => 'padma', 'headingStyle' => 'serif', 'showOrnaments' => true ),
				'cover'        => array( 'label' => 'Pitra Yadnya', 'subtitle' => 'Upacara Atma Wedana (Nyekah)', 'heroNames' => 'Keluarga Besar ...', 'apologyNote' => '', 'shareDescription' => 'Undangan upacara Atma Wedana (Nyekah).' ),
				'letter'       => array(
					'scriptTitle' => 'Om Swastyastu',
					'showAksara'  => true,
					'title'       => 'Upacara Atma Wedana',
					'greeting'    => 'Om Swastyastu,',
					'paragraph1'  => 'Atas Asung Kertha Wara Nugraha Ida Sang Hyang Widhi Wasa, kami bermaksud mengundang Bapak/Ibu/Saudara/i pada upacara Atma Wedana (Nyekah) untuk leluhur kami:',
					'paragraph2'  => 'Semoga upacara ini menuntun para leluhur menuju alam yang lebih suci.',
				),
				'participants' => array(
					'show'  => true,
					'title' => 'Sang Pitara',
					'items' => array(
						array( 'name' => 'Alm. I Nyoman ...', 'birthOrderNote' => 'Kakek', 'ceremonyType' => 'Nyekah', 'note' => 'Banjar / Desa', 'gender' => 'male', 'photo' => 0 ),
						array( 'name' => 'Almh. Ni Ketut ...', 'birthOrderNote' => 'Nenek', 'ceremonyType' => 'Nyekah', 'note' => 'Banjar / Desa', 'gender' => 'female', 'photo' => 0 ),
					),
				),
				'families'     => array(
					'show'  => true,
					'title' => 'Keluarga yang Mengundang',
					'text'  => 'Kami keluarga besar:',
					'items' => array( array( 'label' => 'Keluarga', 'fatherName' => 'Nama anggota keluarga', 'fatherOrigin' => '', 'fatherPhoto' => 0, 'motherName' => 'Nama anggota keluarga', 'motherOrigin' => '', 'motherPhoto' => 0 ) ),
				),
				'mantra'       => array( 'show' => true, 'text' => 'Om Ksama sampurna ya namah swaha.', 'label' => 'Doa', 'meaningTitle' => 'Artinya :', 'meaning' => 'Ya Tuhan, semoga segala kekurangan disempurnakan.' ),
				'event'        => array( 'subtitle' => 'Puncak Upacara', 'title' => 'Waktu Upacara', 'boxTitle' => 'Upacara Nyekah', 'timeStart' => '09:00', 'venue' => 'Rumah keluarga, Banjar, Desa', 'sessions' => array() ),
				'location'     => array( 'title' => 'Lokasi Upacara' ),
				'contact'      => array( 'show' => true, 'title' => 'Konfirmasi Kehadiran', 'text' => 'Mohon kabari kehadiran Bapak/Ibu/Saudara/i:', 'buttonText' => 'Konfirmasi via WhatsApp', 'message' => 'Om Swastyastu, saya {nama} ingin mengonfirmasi kehadiran pada upacara Nyekah.' ),
				'closing'      => array( 'paragraph1' => 'Atas kehadiran dan doa Bapak/Ibu/Saudara/i, kami mengucapkan terima kasih.', 'paragraph2' => '', 'salutation' => $bali_close, 'familySignoff' => 'Kami yang mengundang', 'familyName' => 'Keluarga Besar ...' ),
			),
		);

		$types['sweet-sixteen'] = array(
			'label'       => 'Sweet Seventeen',
			'short'       => 'Sweet Seventeen',
			'description' => 'Undangan pesta Sweet Seventeen (sweet 17) yang manis, dengan foto, kutipan, dan konfirmasi kehadiran.',
			'photos'      => true,
			'minor'       => true,
			'icon'        => '<path d="M3 9l4.5 3.5L12 5l4.5 7.5L21 9l-2 10H5z"/><path d="M5 19h14"/><circle cx="12" cy="5" r=".8"/>',
			'motif'       => 'bintang',
			'tabs'        => array( 'participants' => 'Yang Berulang Tahun', 'mantra' => 'Kutipan' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama yang berulang tahun (judul besar)',
				'participants.items.birthOrderNote' => 'Keterangan (mis. Sweet Seventeen)',
				'participants.items.ceremonyType'   => 'Keterangan tambahan',
				'participants.items.note'           => 'Putri/putra dari',
				'mantra.show'                       => 'Tampilkan kutipan',
				'mantra.text'                       => 'Teks kutipan',
				'mantra.label'                      => 'Sumber kutipan',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'postmodern', 'theme' => 'lilac', 'headingStyle' => 'script', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Sweet Seventeen', 'subtitle' => 'Perayaan Ulang Tahun ke-17', 'heroNames' => 'Kirana', 'toLabel' => 'Untuk :', 'defaultGuestName' => 'Sahabat & Keluarga', 'apologyNote' => '', 'shareDescription' => 'Kamu diundang ke pesta Sweet Seventeen!' ),
				'letter'       => array( 'scriptTitle' => 'Sweet Seventeen', 'showAksara' => false, 'title' => 'Undangan Sweet Seventeen', 'greeting' => 'Hai!', 'paragraph1' => 'Tujuh belas tahun cuma datang sekali. Yuk, rayakan bersama di hari spesial ini.', 'paragraph2' => 'Pesta ini dipersembahkan untuk:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Yang Berulang Tahun',
					'items' => array( array( 'name' => 'Nama Lengkap', 'birthOrderNote' => 'Sweet Seventeen', 'ceremonyType' => '', 'note' => 'Putri dari Bapak ... & Ibu ...', 'gender' => 'none', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => "Tujuh belas lilin, satu doa:\nsemoga setiap mimpi menemukan jalannya.", 'label' => '', 'meaningTitle' => '', 'meaning' => '' ),
				'event'        => array( 'subtitle' => 'Save the Date', 'title' => 'Waktu Pesta', 'boxTitle' => 'Sweet Seventeen Party', 'timeStart' => '18:00', 'timeEnd' => '21:00', 'venue' => 'Nama Tempat, Alamat', 'sessions' => array() ),
				'location'     => array( 'title' => 'Lokasi Pesta' ),
				'contact'      => array( 'show' => true, 'title' => 'RSVP', 'text' => 'Kabari kami kalau kamu bisa datang ya!', 'buttonText' => 'RSVP via WhatsApp', 'message' => 'Hai, aku {nama} bakal datang ke pesta Sweet Seventeen!' ),
				'closing'      => array( 'paragraph1' => 'Kehadiranmu bikin hari ini makin berkesan.', 'paragraph2' => 'Sampai jumpa di pesta!', 'salutation' => 'Terima Kasih', 'familySignoff' => 'Dengan sayang', 'familyName' => '...' ),
			),
		);

		$types['bridal-shower'] = array(
			'label'       => 'Bridal Shower',
			'short'       => 'Bridal Shower',
			'description' => 'Undangan bridal shower untuk sahabat calon pengantin: tema, dress code, waktu, dan konfirmasi kehadiran.',
			'photos'      => true,
			'icon'        => '<path d="M12 21v-7"/><path d="M8.5 21h7"/><circle cx="9" cy="7.5" r="2.6"/><circle cx="15" cy="7.5" r="2.6"/><circle cx="12" cy="4.6" r="2.6"/><path d="M7 10.5l5 3.5 5-3.5"/>',
			'motif'       => 'pita',
			'tabs'        => array( 'participants' => 'Calon Pengantin', 'mantra' => 'Kutipan' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama calon pengantin (judul besar)',
				'participants.items.birthOrderNote' => 'Keterangan (mis. The Bride to Be)',
				'participants.items.ceremonyType'   => 'Tema / dress code',
				'participants.items.note'           => 'Calon pengantin dari',
				'mantra.show'                       => 'Tampilkan kutipan',
				'mantra.text'                       => 'Teks kutipan',
				'mantra.label'                      => 'Sumber kutipan',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'doodle', 'theme' => 'sakura', 'headingStyle' => 'script', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Bridal Shower', 'subtitle' => 'Pesta Sahabat Calon Pengantin', 'heroNames' => 'Ayu', 'toLabel' => 'Untuk :', 'defaultGuestName' => 'Sahabat Terkasih', 'apologyNote' => '', 'shareDescription' => 'Kamu diundang ke bridal shower!' ),
				'letter'       => array( 'scriptTitle' => 'Bride to Be', 'showAksara' => false, 'title' => 'Undangan Bridal Shower', 'greeting' => 'Hai, bestie!', 'paragraph1' => 'Sebelum hari besarnya tiba, yuk rayakan bersama calon pengantin dengan tawa, cerita, dan doa terbaik.', 'paragraph2' => 'Pesta kecil ini untuk:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Calon Pengantin',
					'items' => array( array( 'name' => 'Nama Calon Pengantin', 'birthOrderNote' => 'The Bride to Be', 'ceremonyType' => 'Dress code: pastel', 'note' => 'Calon pengantin dari ...', 'gender' => 'female', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => "Sahabat sejati ada di setiap babak cerita,\ntermasuk babak paling bahagia ini.", 'label' => '', 'meaningTitle' => '', 'meaning' => '' ),
				'event'        => array( 'subtitle' => 'Save the Date', 'title' => 'Waktu Acara', 'boxTitle' => 'Bridal Shower', 'timeStart' => '15:00', 'timeEnd' => '18:00', 'venue' => 'Nama Kafe / Rumah, Alamat', 'sessions' => array() ),
				'location'     => array( 'title' => 'Lokasi Acara' ),
				'contact'      => array( 'show' => true, 'title' => 'RSVP', 'text' => 'Kabari kami kalau kamu bisa datang, ya. Ssst, ini kejutan!', 'buttonText' => 'RSVP via WhatsApp', 'message' => 'Hai, aku {nama} ikut datang ke bridal shower!' ),
				'closing'      => array( 'paragraph1' => 'Terima kasih sudah jadi bagian dari cerita kami.', 'paragraph2' => 'Sampai jumpa!', 'salutation' => 'With love', 'familySignoff' => 'Dari para sahabat', 'familyName' => '...' ),
			),
		);

		$types['arisan'] = array(
			'label'       => 'Arisan',
			'short'       => 'Arisan',
			'description' => 'Undangan arisan keluarga, banjar, kantor, atau komunitas: tuan rumah, waktu, lokasi, dan konfirmasi kehadiran.',
			'photos'      => true,
			'icon'        => '<circle cx="12" cy="12" r="3.2"/><circle cx="12" cy="3.8" r="1.6"/><circle cx="19.6" cy="9.4" r="1.6"/><circle cx="16.8" cy="18.4" r="1.6"/><circle cx="7.2" cy="18.4" r="1.6"/><circle cx="4.4" cy="9.4" r="1.6"/>',
			'motif'       => 'bingkai',
			'tabs'        => array( 'participants' => 'Tuan Rumah', 'mantra' => 'Catatan' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama arisan (judul besar)',
				'participants.items.birthOrderNote' => 'Keterangan (mis. Tuan rumah bulan ini)',
				'participants.items.ceremonyType'   => 'Keterangan tambahan',
				'participants.items.note'           => 'Alamat singkat',
				'mantra.show'                       => 'Tampilkan catatan',
				'mantra.text'                       => 'Teks catatan (mis. iuran, kocokan)',
				'mantra.label'                      => 'Judul catatan',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'retro', 'theme' => 'teh', 'headingStyle' => 'serif', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Arisan', 'subtitle' => 'Kumpul Rutin Bulan Ini', 'heroNames' => 'Arisan Keluarga Besar', 'toLabel' => 'Untuk :', 'defaultGuestName' => 'Anggota Arisan', 'apologyNote' => '', 'shareDescription' => 'Undangan arisan bulan ini. Jangan lupa datang!' ),
				'letter'       => array( 'scriptTitle' => 'Arisan', 'showAksara' => false, 'title' => 'Undangan Arisan', 'greeting' => 'Halo, para anggota!', 'paragraph1' => 'Saatnya kumpul lagi: bersilaturahmi, berbagi cerita, dan kocokan arisan bulan ini.', 'paragraph2' => 'Tuan rumah bulan ini:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Tuan Rumah',
					'items' => array( array( 'name' => 'Keluarga ...', 'birthOrderNote' => 'Tuan rumah bulan ini', 'ceremonyType' => '', 'note' => 'Jl. ...', 'gender' => 'none', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => "Iuran: Rp ...\nKocokan dimulai pukul ...", 'label' => 'Catatan Arisan', 'meaningTitle' => '', 'meaning' => '' ),
				'event'        => array( 'subtitle' => 'Catat Tanggalnya', 'title' => 'Waktu Arisan', 'boxTitle' => 'Arisan', 'timeStart' => '16:00', 'timeEnd' => '18:00', 'venue' => 'Rumah tuan rumah, Alamat', 'sessions' => array() ),
				'location'     => array( 'title' => 'Lokasi Arisan' ),
				'contact'      => array( 'show' => true, 'title' => 'Konfirmasi Kehadiran', 'text' => 'Kabari tuan rumah bila berhalangan hadir.', 'buttonText' => 'Konfirmasi via WhatsApp', 'message' => 'Halo, saya {nama} akan datang ke arisan.' ),
				'closing'      => array( 'paragraph1' => 'Terima kasih atas kehadirannya. Semoga silaturahmi kita terus terjaga.', 'paragraph2' => '', 'salutation' => 'Salam hangat', 'familySignoff' => 'Tuan rumah', 'familyName' => 'Keluarga ...' ),
			),
		);

		$types['graduation'] = array(
			'label'       => 'Graduation / Wisuda',
			'short'       => 'Graduation',
			'description' => 'Undangan syukuran wisuda dengan profil wisudawan, waktu acara, dan konfirmasi kehadiran.',
			'photos'      => true,
			'icon'        => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c3.5 2.5 8.5 2.5 12 0v-5"/><path d="M22 9v6"/><circle cx="22" cy="16" r="1"/>',
			'motif'       => 'toga',
			'tabs'        => array( 'participants' => 'Wisudawan', 'mantra' => 'Kutipan' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama wisudawan (judul besar)',
				'participants.items.birthOrderNote' => 'Gelar',
				'participants.items.ceremonyType'   => 'Program studi & kampus',
				'participants.items.note'           => 'Catatan',
				'mantra.show'                       => 'Tampilkan kutipan',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'klasik', 'theme' => 'toga', 'headingStyle' => 'script', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Graduation', 'subtitle' => 'Syukuran Wisuda', 'heroNames' => 'Made Arya, S.Kom.', 'toLabel' => 'Kepada :', 'defaultGuestName' => 'Keluarga & Sahabat', 'apologyNote' => '', 'shareDescription' => 'Undangan syukuran wisuda.' ),
				'letter'       => array( 'scriptTitle' => 'Class of 2026', 'showAksara' => false, 'title' => 'Syukuran Wisuda', 'greeting' => 'Dengan hormat,', 'paragraph1' => 'Dengan penuh rasa syukur atas selesainya masa studi, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam syukuran wisuda.', 'paragraph2' => 'Syukuran ini dipersembahkan untuk:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Wisudawan',
					'items' => array( array( 'name' => 'Nama Lengkap Wisudawan', 'birthOrderNote' => 'Sarjana Komputer (S.Kom.)', 'ceremonyType' => 'Informatika, Universitas ...', 'note' => '', 'gender' => 'none', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => 'Akhir dari satu perjalanan adalah awal dari perjalanan berikutnya.', 'label' => '', 'meaningTitle' => '', 'meaning' => '' ),
				'event'        => array( 'subtitle' => 'Catat Tanggalnya', 'title' => 'Waktu Syukuran', 'boxTitle' => 'Syukuran Wisuda', 'timeStart' => '17:00', 'timeEnd' => '20:00', 'venue' => 'Nama Tempat, Alamat', 'sessions' => array() ),
				'location'     => array( 'title' => 'Lokasi Acara' ),
				'contact'      => array( 'show' => true, 'title' => 'Konfirmasi Kehadiran', 'text' => 'Mohon kabari kehadiran Bapak/Ibu/Saudara/i:', 'buttonText' => 'Konfirmasi via WhatsApp', 'message' => 'Halo, saya {nama} akan hadir di syukuran wisuda.' ),
				'closing'      => array( 'paragraph1' => 'Terima kasih atas doa dan dukungan selama masa studi.', 'paragraph2' => 'Sampai jumpa di hari bahagia ini!', 'salutation' => 'Hormat Kami', 'familySignoff' => 'Yang berbahagia', 'familyName' => 'Keluarga ...' ),
			),
		);

		$types['reuni'] = array(
			'label'       => 'Reuni',
			'short'       => 'Reuni',
			'description' => 'Undangan reuni sekolah, kampus, atau keluarga dengan susunan acara dan kontak panitia.',
			'photos'      => false,
			'icon'        => '<circle cx="8" cy="8.5" r="3"/><circle cx="16" cy="8.5" r="3"/><path d="M2 20c0-3.3 2.7-6 6-6 1.6 0 3 .6 4 1.5 1-1 2.4-1.5 4-1.5 3.3 0 6 2.7 6 6"/>',
			'motif'       => 'polaroid',
			'tabs'        => array( 'participants' => 'Panitia', 'mantra' => 'Kutipan', 'contact' => 'Panitia' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama reuni (judul besar)',
				'participants.items.birthOrderNote' => 'Peran',
				'participants.items.ceremonyType'   => 'Angkatan / kelas',
				'participants.items.note'           => 'Catatan',
				'closing.familySignoff'             => 'Label penyelenggara',
				'closing.familyName'                => 'Nama panitia',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'pointilis', 'theme' => 'retro', 'headingStyle' => 'bold', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Reuni', 'subtitle' => 'Temu Kangen Angkatan', 'heroNames' => 'Reuni Angkatan 2010', 'toLabel' => 'Untuk :', 'defaultGuestName' => 'Teman Seangkatan', 'apologyNote' => '', 'shareDescription' => 'Ayo datang ke reuni angkatan kita!' ),
				'letter'       => array( 'scriptTitle' => 'Temu Kangen', 'showAksara' => false, 'title' => 'Undangan Reuni', 'greeting' => 'Halo teman-teman!', 'paragraph1' => 'Sudah lama tidak berjumpa. Mari berkumpul lagi, bernostalgia, dan berbagi cerita.', 'paragraph2' => 'Reuni ini diselenggarakan oleh panitia:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Panitia',
					'items' => array(
						array( 'name' => 'Nama Ketua Panitia', 'birthOrderNote' => 'Ketua Panitia', 'ceremonyType' => 'Angkatan 2010', 'note' => '', 'gender' => 'none', 'photo' => 0 ),
						array( 'name' => 'Nama Bendahara', 'birthOrderNote' => 'Bendahara', 'ceremonyType' => 'Angkatan 2010', 'note' => '', 'gender' => 'none', 'photo' => 0 ),
					),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => 'Waktu boleh berlalu, cerita kita tetap tinggal.', 'label' => '', 'meaningTitle' => '', 'meaning' => '' ),
				'event'        => array( 'subtitle' => 'Catat Tanggalnya', 'title' => 'Waktu Reuni', 'boxTitle' => 'Reuni', 'timeStart' => '16:00', 'timeEnd' => '21:00', 'venue' => 'Nama Tempat, Alamat', 'sessions' => array() ),
				'agenda'       => self::agenda( 'Susunan Acara', array( array( '16:00', 'Registrasi & foto bersama' ), array( '17:00', 'Sambutan panitia' ), array( '18:00', 'Makan malam & nostalgia' ), array( '20:00', 'Hiburan & penutup' ) ) ),
				'location'     => array( 'title' => 'Lokasi Reuni' ),
				'contact'      => array( 'show' => true, 'title' => 'Panitia', 'text' => 'Konfirmasi kehadiran dan iuran ke panitia:', 'buttonText' => 'Hubungi Panitia', 'message' => 'Halo panitia, saya {nama} akan datang ke reuni.' ),
				'closing'      => array( 'paragraph1' => 'Sampai jumpa dan mari buat kenangan baru!', 'paragraph2' => '', 'salutation' => 'Salam hangat', 'familySignoff' => 'Panitia', 'familyName' => 'Panitia Reuni Angkatan 2010', 'footer' => 'Undangan Digital' ),
			),
		);

		$types['grand-opening'] = array(
			'label'       => 'Grand Opening',
			'short'       => 'Grand Opening',
			'description' => 'Undangan peresmian toko, kafe, kantor, atau usaha baru dengan susunan acara.',
			'photos'      => false,
			'icon'        => '<path d="M3 10l2-6h14l2 6"/><path d="M4 10v10h16V10"/><path d="M3 10c1 1.6 3.7 1.6 4.5 0 .8 1.6 3.7 1.6 4.5 0 .8 1.6 3.7 1.6 4.5 0 .8 1.6 3.5 1.6 4.5 0"/><path d="M2 15h20M10 15l-2 4M14 15l2 4"/>',
			'motif'       => 'pita',
			'tabs'        => array( 'participants' => 'Tamu Kehormatan', 'mantra' => 'Kutipan', 'contact' => 'Reservasi' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama usaha (judul besar)',
				'participants.items.birthOrderNote' => 'Jabatan',
				'participants.items.ceremonyType'   => 'Instansi',
				'participants.items.note'           => 'Catatan',
				'closing.familySignoff'             => 'Label penyelenggara',
				'closing.familyName'                => 'Nama usaha',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'postmodern', 'theme' => 'pita', 'headingStyle' => 'bold', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Grand Opening', 'subtitle' => 'Peresmian & Pembukaan', 'heroNames' => 'Nama Usaha', 'letterLabel' => 'Undangan Peresmian', 'toLabel' => 'Kepada Yth. :', 'defaultGuestName' => 'Bapak / Ibu / Rekan', 'apologyNote' => '', 'shareDescription' => 'Undangan Grand Opening. Kami tunggu kehadiran Anda!' ),
				'letter'       => array( 'scriptTitle' => '', 'showAksara' => false, 'title' => 'Grand Opening', 'greeting' => 'Dengan hormat,', 'paragraph1' => 'Dengan penuh rasa syukur, kami mengundang Bapak/Ibu/Rekan untuk hadir pada peresmian dan pembukaan usaha kami.', 'paragraph2' => 'Akan ada promo pembukaan khusus untuk tamu undangan.' ),
				'participants' => array(
					'show'  => false,
					'title' => 'Tamu Kehormatan',
					'items' => array( array( 'name' => 'Nama Tamu Kehormatan', 'birthOrderNote' => 'Jabatan', 'ceremonyType' => 'Instansi', 'note' => '', 'gender' => 'none', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => false ),
				'event'        => array( 'subtitle' => 'Hari Peresmian', 'title' => 'Waktu Acara', 'boxTitle' => 'Grand Opening', 'timeStart' => '10:00', 'timeEnd' => '13:00', 'venue' => 'Alamat usaha', 'sessions' => array() ),
				'agenda'       => self::agenda( 'Susunan Acara', array( array( '10:00', 'Penyambutan tamu' ), array( '10:30', 'Sambutan & doa bersama' ), array( '11:00', 'Pengguntingan pita' ), array( '11:15', 'Tur & promo pembukaan' ) ) ),
				'location'     => array( 'title' => 'Lokasi Usaha' ),
				'contact'      => array( 'show' => true, 'title' => 'Reservasi', 'text' => 'Konfirmasi kehadiran atau tanya promo pembukaan:', 'buttonText' => 'Hubungi via WhatsApp', 'message' => 'Halo, saya {nama} akan hadir di Grand Opening.' ),
				'closing'      => array( 'paragraph1' => 'Kehadiran Bapak/Ibu/Rekan adalah kebahagiaan bagi kami.', 'paragraph2' => '', 'salutation' => 'Hormat Kami', 'familySignoff' => 'Manajemen', 'familyName' => 'Nama Usaha', 'footer' => 'Undangan Digital' ),
			),
		);

		$types['product-launching'] = array(
			'label'       => 'Product Launching',
			'short'       => 'Product Launch',
			'description' => 'Undangan peluncuran produk dengan agenda, pembicara, dan tautan siaran online.',
			'photos'      => true,
			'icon'        => '<path d="M12 2c3.4 2 5.5 5.8 5.5 9.8L15 16H9l-2.5-4.2C6.5 7.8 8.6 4 12 2z"/><circle cx="12" cy="9.5" r="2"/><path d="M9 16l-3 2.5 1-4.5M15 16l3 2.5-1-4.5M10.5 18.5c0 1.8 1.5 3.5 1.5 3.5s1.5-1.7 1.5-3.5"/>',
			'motif'       => 'orbit',
			'tabs'        => array( 'participants' => 'Pembicara', 'mantra' => 'Kutipan', 'contact' => 'Narahubung' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Nama produk (judul besar)',
				'participants.items.birthOrderNote' => 'Jabatan',
				'participants.items.ceremonyType'   => 'Perusahaan',
				'participants.items.note'           => 'Topik',
				'participants.items.gender'         => 'Avatar (bila foto kosong)',
				'closing.familySignoff'             => 'Label penyelenggara',
				'closing.familyName'                => 'Nama perusahaan',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'postmodern', 'theme' => 'neon', 'headingStyle' => 'serif', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Product Launch', 'subtitle' => 'Peluncuran Produk', 'heroNames' => 'Nama Produk', 'letterLabel' => 'Undangan Peluncuran', 'toLabel' => 'Kepada Yth. :', 'defaultGuestName' => 'Rekan Media & Mitra', 'apologyNote' => '', 'shareDescription' => 'Undangan peluncuran produk.' ),
				'letter'       => array( 'scriptTitle' => '', 'showAksara' => false, 'title' => 'Product Launching', 'greeting' => 'Dengan hormat,', 'paragraph1' => 'Kami dengan bangga mengundang Bapak/Ibu untuk menyaksikan peluncuran produk terbaru kami.', 'paragraph2' => 'Acara akan menghadirkan demo produk dan sesi tanya jawab bersama:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Pembicara',
					'items' => array( array( 'name' => 'Nama Pembicara', 'birthOrderNote' => 'Chief Executive Officer', 'ceremonyType' => 'Nama Perusahaan', 'note' => 'Visi produk', 'gender' => 'none', 'photo' => 0 ) ),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => false ),
				'event'        => array( 'subtitle' => 'Launch Day', 'title' => 'Waktu Peluncuran', 'boxTitle' => 'Product Launching', 'timeStart' => '14:00', 'timeEnd' => '16:00', 'venue' => 'Nama Venue, Alamat', 'sessions' => array() ),
				'agenda'       => self::agenda( 'Agenda', array( array( '13:30', 'Registrasi' ), array( '14:00', 'Pembukaan' ), array( '14:15', 'Peluncuran & demo produk' ), array( '15:15', 'Tanya jawab & sesi foto' ) ) ),
				'location'     => array( 'title' => 'Lokasi', 'onlineButtonText' => 'Tonton Siaran Langsung' ),
				'contact'      => array( 'show' => true, 'title' => 'Narahubung', 'text' => 'Konfirmasi kehadiran atau permintaan wawancara:', 'buttonText' => 'Hubungi via WhatsApp', 'message' => 'Halo, saya {nama} akan hadir di peluncuran produk.' ),
				'closing'      => array( 'paragraph1' => 'Terima kasih atas perhatian dan kehadiran Bapak/Ibu.', 'paragraph2' => '', 'salutation' => 'Hormat Kami', 'familySignoff' => 'Penyelenggara', 'familyName' => 'Nama Perusahaan', 'footer' => 'Undangan Digital' ),
			),
		);

		$types['exhibition'] = array(
			'label'       => 'Exhibition / Pameran',
			'short'       => 'Exhibition',
			'description' => 'Undangan pembukaan pameran seni, foto, atau produk dengan jadwal dan daftar peserta.',
			'photos'      => true,
			'icon'        => '<rect x="3" y="3" width="18" height="13" rx="1"/><path d="M3 13l5-5 4 4 3-3 6 6"/><circle cx="16" cy="7" r="1.5"/><path d="M8 21l2-5M16 21l-2-5"/>',
			'motif'       => 'bingkai',
			'tabs'        => array( 'participants' => 'Seniman', 'mantra' => 'Kuratorial', 'contact' => 'Narahubung' ),
			'labels'      => array(
				'cover.heroNames'                   => 'Judul pameran (judul besar)',
				'participants.items.birthOrderNote' => 'Peran (mis. Seniman, Kurator)',
				'participants.items.ceremonyType'   => 'Asal / komunitas',
				'participants.items.note'           => 'Karya',
				'mantra.show'                       => 'Tampilkan catatan kuratorial',
				'mantra.text'                       => 'Catatan kuratorial',
				'mantra.label'                      => 'Penulis',
				'closing.familySignoff'             => 'Label penyelenggara',
				'closing.familyName'                => 'Nama galeri / penyelenggara',
			),
			'defaults'    => array(
				'design'       => array( 'style' => 'klasik', 'theme' => 'galeri', 'headingStyle' => 'bold', 'showOrnaments' => false ),
				'cover'        => array( 'label' => 'Exhibition', 'subtitle' => 'Pembukaan Pameran', 'heroNames' => 'Judul Pameran', 'letterLabel' => 'Undangan Pembukaan', 'toLabel' => 'Kepada Yth. :', 'defaultGuestName' => 'Pecinta Seni', 'apologyNote' => '', 'shareDescription' => 'Undangan pembukaan pameran.' ),
				'letter'       => array( 'scriptTitle' => '', 'showAksara' => false, 'title' => 'Pembukaan Pameran', 'greeting' => 'Dengan hormat,', 'paragraph1' => 'Kami mengundang Bapak/Ibu untuk hadir pada pembukaan pameran kami.', 'paragraph2' => 'Pameran ini menampilkan karya-karya dari:' ),
				'participants' => array(
					'show'  => true,
					'title' => 'Seniman',
					'items' => array(
						array( 'name' => 'Nama Seniman', 'birthOrderNote' => 'Seniman', 'ceremonyType' => 'Ubud, Bali', 'note' => 'Lukisan', 'gender' => 'none', 'photo' => 0 ),
						array( 'name' => 'Nama Kurator', 'birthOrderNote' => 'Kurator', 'ceremonyType' => 'Denpasar, Bali', 'note' => '', 'gender' => 'none', 'photo' => 0 ),
					),
				),
				'families'     => array( 'show' => false ),
				'mantra'       => array( 'show' => true, 'text' => 'Tuliskan pengantar singkat tentang tema pameran di sini.', 'label' => 'Kurator', 'meaningTitle' => '', 'meaning' => '' ),
				'event'        => array(
					'subtitle'      => 'Opening Night',
					'title'         => 'Pembukaan',
					'boxTitle'      => 'Pembukaan Pameran',
					'timeStart'     => '18:30',
					'timeEnd'       => '21:00',
					'venue'         => 'Nama Galeri, Alamat',
					'sessionsTitle' => 'Jadwal Pameran',
					'sessions'      => array( array( 'name' => 'Pameran dibuka untuk umum', 'date' => '', 'timeStart' => '10:00', 'timeEnd' => '18:00', 'venue' => 'Nama Galeri' ) ),
				),
				'agenda'       => self::agenda( 'Acara Pembukaan', array( array( '18:30', 'Registrasi & ramah tamah' ), array( '19:00', 'Sambutan & pembukaan resmi' ), array( '19:30', 'Tur bersama kurator' ) ) ),
				'location'     => array( 'title' => 'Lokasi Pameran' ),
				'contact'      => array( 'show' => true, 'title' => 'Narahubung', 'text' => 'Informasi pameran dan kunjungan rombongan:', 'buttonText' => 'Hubungi via WhatsApp', 'message' => 'Halo, saya {nama} ingin datang ke pembukaan pameran.' ),
				'closing'      => array( 'paragraph1' => 'Terima kasih atas perhatian dan kehadiran Bapak/Ibu.', 'paragraph2' => '', 'salutation' => 'Salam budaya', 'familySignoff' => 'Penyelenggara', 'familyName' => 'Nama Galeri', 'footer' => 'Undangan Digital' ),
			),
		);

		// Kategori, foto kartu, dan (untuk jenis berfoto) foto sampul bawaan.
		$meta = array(
			'wiwaha'            => array( 'pernikahan', 'images/types/wiwaha.jpg', false ),
			'mepandes'          => array( 'upacara', 'images/bali_temple_hero.webp', false ),
			'otonan'            => array( 'upacara', 'images/types/otonan.jpg', true ),
			'ngaben'            => array( 'upacara', 'images/types/ngaben.jpg', true ),
			'nyekah'            => array( 'upacara', 'images/types/nyekah.jpg', true ),
			'ngenteg-linggih'   => array( 'upacara', 'images/types/ngenteg-linggih.jpg', true ),
			'bridal-shower'     => array( 'pernikahan', 'images/types/bridal-shower.jpg', true ),
			'ulang-tahun'       => array( 'perayaan', 'images/types/ulang-tahun.jpg', false ),
			'arisan'            => array( 'perayaan', 'images/types/arisan.jpg', true ),
			'sweet-sixteen'     => array( 'perayaan', 'images/types/sweet-sixteen.jpg', true ),
			'graduation'        => array( 'perayaan', 'images/types/graduation.jpg', true ),
			'reuni'             => array( 'perayaan', 'images/types/reuni.jpg', true ),
			'grand-opening'     => array( 'bisnis', 'images/types/grand-opening.jpg', true ),
			'product-launching' => array( 'bisnis', 'images/types/product-launching.jpg', true ),
			'exhibition'        => array( 'bisnis', 'images/types/exhibition.jpg', true ),
			'rapat'             => array( 'bisnis', 'images/types/rapat.jpg', false ),
		);
		foreach ( $meta as $key => $m ) {
			if ( isset( $types[ $key ] ) ) {
				$types[ $key ]['kategori'] = $m[0];
				$types[ $key ]['gambar']   = $m[1];
				if ( $m[2] ) {
					$types[ $key ]['hero'] = $m[1];
				}
			}
		}
		return $types;
	}

	/** URL foto kartu sebuah jenis undangan. */
	public static function image_url( $type ) {
		$t = UDB_Types::get( $type );
		return UDB_URL . 'assets/' . ( ! empty( $t['gambar'] ) ? $t['gambar'] : 'images/bali_temple_hero.webp' );
	}
}

UDB_Types_Acara::init();
