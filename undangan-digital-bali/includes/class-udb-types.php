<?php
/**
 * Invitation types (Mepandes, Wiwaha, Ulang Tahun, Rapat) and colour themes.
 *
 * Each type overrides default texts, tab names and field labels of the
 * base schema. Data keys are shared so every section stays available.
 *
 * @package UndanganDigitalBali
 */

defined( 'ABSPATH' ) || exit;

class UDB_Types {

	const META_KEY = '_udb_type';
	const DEFAULT  = 'mepandes';

	/** Colour themes (hex values used for swatches in the UI). */
	public static function palettes() {
		return apply_filters(
			'udb_palettes',
			array(
				'emas'  => array( 'label' => 'Bali Emas', 'accent' => '#8F6B00', 'light' => '#DCBD71', 'ink' => '#1F1611', 'seal' => '#6E1A14' ),
				'marun' => array( 'label' => 'Marun & Emas', 'accent' => '#8C1C2C', 'light' => '#E8C77F', 'ink' => '#24090D', 'seal' => '#5E0F19' ),
				'mawar' => array( 'label' => 'Merah Muda', 'accent' => '#B03A6A', 'light' => '#F4C3D6', 'ink' => '#2A1220', 'seal' => '#9C2F5C' ),
				'biru'  => array( 'label' => 'Biru Formal', 'accent' => '#1E4E8C', 'light' => '#A8C8EE', 'ink' => '#0E1726', 'seal' => '#1B3D6E' ),
				'hijau' => array( 'label' => 'Hijau Sage', 'accent' => '#3F6B4F', 'light' => '#CFE3C8', 'ink' => '#121C16', 'seal' => '#2E5A3F' ),
			)
		);
	}

	public static function all() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}

		$types = array(
			'wiwaha'      => array(
				'label'       => 'Wiwaha / Pernikahan',
				'short'       => 'Pernikahan',
				'description' => 'Undangan pawiwahan dengan profil kedua mempelai, rangkaian acara, dan konfirmasi kehadiran.',
				'photos'      => true,
				'tabs'        => array( 'participants' => 'Mempelai', 'mantra' => 'Mantra' ),
				'labels'      => array(
					'cover.heroNames'                    => 'Nama panggilan mempelai (judul besar)',
					'participants.items.birthOrderNote'  => 'Keterangan (mis. Putra pertama dari pasangan)',
					'participants.items.ceremonyType'    => 'Nama orang tua',
					'participants.items.note'            => 'Alamat / asal',
				),
				'defaults'    => array(
					'design'       => array( 'style' => 'bali', 'theme' => 'marun', 'headingStyle' => 'script', 'showOrnaments' => true ),
					'cover'        => array(
						'label'            => 'Pawiwahan',
						'subtitle'         => 'Upacara Pernikahan',
						'heroNames'        => 'Putu & Made',
						'shareDescription' => 'Undangan Pawiwahan (Pernikahan). Mohon doa restu Bapak/Ibu/Saudara/i.',
					),
					'letter'       => array(
						'scriptTitle' => 'Om Swastyastu',
						'showAksara'  => true,
						'title'       => 'Undangan Pawiwahan',
						'greeting'    => 'Om Swastyastu,',
						'paragraph1'  => 'Atas Asung Kertha Wara Nugraha Ida Sang Hyang Widhi Wasa, kami bermaksud mengundang Bapak/Ibu/Saudara/i pada upacara pernikahan putra-putri kami.',
						'paragraph2'  => 'Dengan penuh rasa syukur, kami mempersembahkan kedua mempelai:',
					),
					'participants' => array(
						'show'  => true,
						'title' => 'Mempelai',
						'items' => array(
							array( 'name' => 'I Putu Nama Mempelai Pria', 'birthOrderNote' => 'Putra pertama dari pasangan', 'ceremonyType' => 'Bapak Nama Ayah & Ibu Nama Ibu', 'note' => 'Banjar / Desa, Kabupaten', 'gender' => 'male', 'photo' => 0 ),
							array( 'name' => 'Ni Made Nama Mempelai Wanita', 'birthOrderNote' => 'Putri kedua dari pasangan', 'ceremonyType' => 'Bapak Nama Ayah & Ibu Nama Ibu', 'note' => 'Banjar / Desa, Kabupaten', 'gender' => 'female', 'photo' => 0 ),
						),
					),
					'families'     => array(
						'show'  => true,
						'title' => 'Keluarga yang Mengundang',
						'text'  => 'Kami yang berbahagia, keluarga kedua mempelai:',
						'items' => array(
							array( 'label' => 'Keluarga Mempelai Pria', 'fatherName' => 'Bapak Nama Ayah', 'fatherOrigin' => 'Banjar / Desa', 'fatherPhoto' => 0, 'motherName' => 'Ibu Nama Ibu', 'motherOrigin' => 'Banjar / Desa', 'motherPhoto' => 0 ),
							array( 'label' => 'Keluarga Mempelai Wanita', 'fatherName' => 'Bapak Nama Ayah', 'fatherOrigin' => 'Banjar / Desa', 'fatherPhoto' => 0, 'motherName' => 'Ibu Nama Ibu', 'motherOrigin' => 'Banjar / Desa', 'motherPhoto' => 0 ),
						),
					),
					'mantra'       => array(
						'show'         => true,
						'text'         => "Ihaiva stam ma vi yaustam,\nvisvam ayur vyasnutam,\nkridantau putrair naptrbhih,\nmodamanau sve grhe.",
						'label'        => '(Rgveda X.85.42)',
						'meaningTitle' => 'Artinya :',
						'meaning'      => 'Wahai pasangan suami istri, semoga kalian tetap bersatu dan tidak pernah terpisahkan. Semoga kalian mencapai hidup penuh kebahagiaan, tinggal di rumah yang penuh kegembiraan bersama seluruh keturunan kalian.',
					),
					'event'        => array(
						'subtitle'      => 'Hari Bahagia',
						'title'         => 'Tanggal Pernikahan',
						'boxTitle'      => 'Upacara Pawiwahan',
						'timeStart'     => '09:00',
						'venue'         => 'Nama Griya / Rumah, Desa, Kecamatan, Kabupaten',
						'sessionsTitle' => 'Rangkaian Acara',
						'sessions'      => array(
							array( 'name' => 'Resepsi', 'date' => '', 'timeStart' => '18:00', 'timeEnd' => '21:00', 'venue' => 'Nama Tempat Resepsi' ),
						),
					),
					'location'     => array( 'title' => 'Lokasi Acara' ),
					'contact'      => array(
						'show'       => true,
						'title'      => 'Konfirmasi Kehadiran',
						'text'       => 'Mohon konfirmasi kehadiran Bapak/Ibu/Saudara/i melalui WhatsApp.',
						'buttonText' => 'Konfirmasi via WhatsApp',
						'message'    => 'Om Swastyastu, saya {nama} ingin mengonfirmasi kehadiran pada acara pernikahan.',
					),
					'closing'      => array(
						'paragraph1'    => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu kepada kedua mempelai.',
						'paragraph2'    => 'Atas kehadiran dan doa restunya, kami ucapkan terima kasih.',
						'salutation'    => 'Om Santi Santi Santi Om.',
						'familySignoff' => 'Kami yang berbahagia',
						'familyName'    => 'Keluarga Besar Kedua Mempelai',
					),
				),
			),
			'ulang-tahun' => array(
				'label'       => 'Ulang Tahun',
				'short'       => 'Ulang Tahun',
				'description' => 'Undangan pesta ulang tahun yang ceria, dengan foto, waktu perayaan, dan konfirmasi kehadiran.',
				'photos'      => false,
				'tabs'        => array( 'participants' => 'Yang Berulang Tahun', 'mantra' => 'Kutipan' ),
				'labels'      => array(
					'cover.heroNames'                   => 'Nama yang berulang tahun (judul besar)',
					'participants.items.birthOrderNote' => 'Keterangan (mis. Ulang tahun ke-17)',
					'participants.items.ceremonyType'   => 'Keterangan tambahan',
					'participants.items.note'           => 'Catatan kecil',
					'mantra.show'                       => 'Tampilkan kutipan',
					'mantra.text'                       => 'Teks kutipan',
					'mantra.label'                      => 'Sumber kutipan',
				),
				'defaults'    => array(
					'design'       => array( 'style' => 'postmodern', 'theme' => 'mawar', 'headingStyle' => 'bold', 'showOrnaments' => false ),
					'cover'        => array(
						'label'            => 'Ulang Tahun',
						'subtitle'         => 'Perayaan Ulang Tahun ke-17',
						'heroNames'        => 'Ayu',
						'toLabel'          => 'Untuk :',
						'defaultGuestName' => 'Sahabat & Keluarga',
						'apologyNote'      => '',
						'shareDescription' => 'Kamu diundang ke perayaan ulang tahun!',
					),
					'letter'       => array(
						'scriptTitle' => 'Mari Merayakan',
						'showAksara'  => false,
						'title'       => 'Undangan Ulang Tahun',
						'greeting'    => 'Halo!',
						'paragraph1'  => 'Dengan penuh sukacita, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dan berbagi kebahagiaan di hari spesial ini.',
						'paragraph2'  => 'Pesta ulang tahun ini dipersembahkan untuk:',
					),
					'participants' => array(
						'show'  => true,
						'title' => 'Yang Berulang Tahun',
						'items' => array(
							array( 'name' => 'Nama Lengkap', 'birthOrderNote' => 'Ulang tahun ke-17', 'ceremonyType' => '', 'note' => 'Putri dari Bapak ... & Ibu ...', 'gender' => 'none', 'photo' => 0 ),
						),
					),
					'families'     => array(
						'show'  => false,
						'title' => 'Orang Tua',
						'text'  => '',
						'items' => array(
							array( 'label' => 'Orang Tua', 'fatherName' => 'Nama Ayah', 'fatherOrigin' => '', 'fatherPhoto' => 0, 'motherName' => 'Nama Ibu', 'motherOrigin' => '', 'motherPhoto' => 0 ),
						),
					),
					'mantra'       => array(
						'show'         => true,
						'text'         => "Bertambah usia, bertambah syukur,\nsemoga setiap langkah selalu diberkati.",
						'label'        => '',
						'meaningTitle' => '',
						'meaning'      => '',
					),
					'event'        => array(
						'subtitle'  => 'Catat Tanggalnya',
						'title'     => 'Waktu Perayaan',
						'boxTitle'  => 'Pesta Ulang Tahun',
						'timeStart' => '16:00',
						'timeEnd'   => '19:00',
						'venue'     => 'Nama Tempat, Alamat',
					),
					'location'     => array(
						'title'   => 'Lokasi Pesta',
						'address' => 'Nama Tempat, Alamat lengkap',
					),
					'contact'      => array(
						'show'       => true,
						'title'      => 'Konfirmasi Kehadiran',
						'text'       => 'Kabari kami jika kamu bisa datang ya!',
						'buttonText' => 'Konfirmasi via WhatsApp',
						'message'    => 'Halo, saya {nama} akan hadir di pesta ulang tahun.',
					),
					'closing'      => array(
						'paragraph1'    => 'Kehadiran dan doa Bapak/Ibu/Saudara/i adalah kado terindah bagi kami.',
						'paragraph2'    => 'Sampai jumpa di pesta!',
						'salutation'    => 'Terima Kasih',
						'familySignoff' => 'Kami yang berbahagia',
						'familyName'    => 'Keluarga ...',
					),
				),
			),
			'mepandes'    => array(
				'label'       => 'Mepandes / Potong Gigi',
				'short'       => 'Mepandes',
				'description' => 'Undangan Karya Manusa Yadnya: Mepandes, Ngeraja Singa, dan Ngeraja Sewala dengan daftar peserta dan mantra.',
				'photos'      => true,
				'tabs'        => array(),
				'labels'      => array(),
				'defaults'    => array(
					'design' => array( 'style' => 'bali', 'theme' => 'emas', 'headingStyle' => 'script', 'showOrnaments' => true ),
				),
			),
			'rapat'       => array(
				'label'       => 'Undangan Rapat / Meeting',
				'short'       => 'Rapat',
				'description' => 'Undangan resmi dengan agenda, tempat atau link rapat online, dan narahubung.',
				'photos'      => false,
				'tabs'        => array( 'participants' => 'Narasumber', 'mantra' => 'Kutipan', 'contact' => 'Narahubung' ),
				'labels'      => array(
					'cover.heroNames'                   => 'Judul rapat (judul besar)',
					'cover.subtitle'                    => 'Subjudul / jenis rapat',
					'participants.show'                 => 'Tampilkan daftar narasumber',
					'participants.items.birthOrderNote' => 'Jabatan',
					'participants.items.ceremonyType'   => 'Instansi',
					'participants.items.note'           => 'Catatan',
					'participants.items.gender'         => 'Avatar (bila foto kosong)',
					'mantra.show'                       => 'Tampilkan kutipan',
					'closing.familySignoff'             => 'Label penyelenggara',
					'closing.familyName'                => 'Nama instansi / organisasi',
				),
				'defaults'    => array(
					'design'       => array( 'style' => 'klasik', 'theme' => 'biru', 'headingStyle' => 'serif', 'showOrnaments' => false ),
					'cover'        => array(
						'label'            => 'Undangan Rapat',
						'subtitle'         => 'Rapat Koordinasi',
						'heroNames'        => 'Rapat Koordinasi Tahunan',
						'letterLabel'      => 'Undangan Resmi',
						'toLabel'          => 'Kepada Yth. :',
						'defaultGuestName' => 'Bapak / Ibu Peserta Rapat',
						'apologyNote'      => '',
						'shareDescription' => 'Undangan rapat. Mohon kehadiran Bapak/Ibu tepat waktu.',
					),
					'letter'       => array(
						'scriptTitle' => '',
						'showAksara'  => false,
						'title'       => 'Undangan Rapat',
						'greeting'    => 'Dengan hormat,',
						'paragraph1'  => 'Sehubungan dengan agenda kerja organisasi, kami mengundang Bapak/Ibu untuk menghadiri rapat yang akan dilaksanakan pada:',
						'paragraph2'  => 'Mengingat pentingnya rapat ini, kami mengharapkan kehadiran Bapak/Ibu tepat waktu.',
					),
					'participants' => array(
						'show'  => false,
						'title' => 'Narasumber',
						'items' => array(
							array( 'name' => 'Nama Narasumber', 'birthOrderNote' => 'Jabatan', 'ceremonyType' => 'Instansi', 'note' => '', 'gender' => 'none', 'photo' => 0 ),
						),
					),
					'families'     => array( 'show' => false ),
					'mantra'       => array( 'show' => false ),
					'event'        => array(
						'subtitle'  => 'Jadwal',
						'title'     => 'Waktu Rapat',
						'boxTitle'  => 'Rapat',
						'timeStart' => '09:00',
						'timeEnd'   => '12:00',
						'venue'     => 'Ruang Rapat, Nama Gedung, Alamat',
					),
					'agenda'       => array(
						'show'  => true,
						'title' => 'Agenda Rapat',
						'items' => array(
							array( 'time' => '08:30', 'title' => 'Registrasi peserta', 'note' => '' ),
							array( 'time' => '09:00', 'title' => 'Pembukaan dan sambutan', 'note' => '' ),
							array( 'time' => '09:30', 'title' => 'Pembahasan agenda utama', 'note' => '' ),
							array( 'time' => '11:30', 'title' => 'Kesimpulan dan penutup', 'note' => '' ),
						),
					),
					'location'     => array(
						'title'            => 'Tempat Rapat',
						'address'          => 'Ruang Rapat, Nama Gedung, Alamat lengkap',
						'onlineButtonText' => 'Gabung Rapat Online',
					),
					'contact'      => array(
						'show'       => true,
						'title'      => 'Narahubung',
						'text'       => 'Untuk informasi lebih lanjut, silakan hubungi:',
						'buttonText' => 'Hubungi via WhatsApp',
						'message'    => 'Halo, saya {nama} ingin bertanya terkait undangan rapat.',
					),
					'closing'      => array(
						'paragraph1'    => 'Demikian undangan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.',
						'paragraph2'    => '',
						'salutation'    => 'Hormat Kami',
						'familySignoff' => 'Penyelenggara',
						'familyName'    => 'Nama Instansi / Organisasi',
						'footer'        => 'Undangan Digital',
					),
				),
			),
		);

		$types = apply_filters( 'udb_types', $types );
		return $types;
	}

	public static function exists( $type ) {
		return isset( self::all()[ $type ] );
	}

	public static function get( $type ) {
		$all = self::all();
		return isset( $all[ $type ] ) ? $all[ $type ] : $all[ self::DEFAULT ];
	}

	/** Type of an invitation post (old invitations default to Mepandes). */
	public static function of( $post_id ) {
		$type = $post_id ? get_post_meta( $post_id, self::META_KEY, true ) : '';
		return self::exists( $type ) ? $type : self::DEFAULT;
	}

	/** Indonesian date, e.g. "Minggu, 15 November 2026" (independent of the site language). */
	public static function date_id( $ymd, $with_day = true ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
			return '';
		}
		$days   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
		$months = array( 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
		$w      = (int) gmdate( 'w', gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] ) );
		$text   = (int) $m[3] . ' ' . $months[ (int) $m[2] - 1 ] . ' ' . $m[1];
		return $with_day ? $days[ $w ] . ', ' . $text : $text;
	}

	/** Ikon garis (isi <svg viewBox="0 0 24 24">) untuk setiap jenis undangan. */
	public static function icon( $type ) {
		$builtin = array(
			'wiwaha'      => '<circle cx="9" cy="14" r="5"/><circle cx="15" cy="14" r="5"/><path d="M10 6.5L12 4l2 2.5-2 1.5z"/>',
			'ulang-tahun' => '<path d="M4 20h16M5 20v-7h14v7M5 16c2.3 1.6 4.7 1.6 7 0s4.7-1.6 7 0M12 13v-3"/><path d="M12 7.5c1-1 1-2 0-3-1 1-1 2 0 3z"/>',
			'mepandes'    => '<path d="M7 4C5 4 4 6 4 8c0 3 1.5 4 2 7 .4 2.5 1 5 2.3 5 1.5 0 1.5-4 3.7-4s2.2 4 3.7 4c1.3 0 1.9-2.5 2.3-5 .5-3 2-4 2-7 0-2-1-4-3-4-1.8 0-3 1-5 1S8.8 4 7 4z"/>',
			'rapat'       => '<rect x="3" y="7" width="18" height="12" rx="2"/><path d="M9 7V5h6v2M3 12h18"/>',
		);
		$t = self::get( $type );
		if ( ! empty( $t['icon'] ) ) {
			return $t['icon'];
		}
		return isset( $builtin[ $type ] ) ? $builtin[ $type ] : $builtin['mepandes'];
	}

	/** Jenis undangan untuk anak (di bawah 18 tahun): perlu persetujuan orang tua/wali (UU PDP Pasal 25). */
	public static function is_minor( $type ) {
		$t = self::get( $type );
		return ! empty( $t['minor'] );
	}

	/** SVG ikon dengan warna garis tertentu. */
	public static function icon_svg( $type, $color = 'currentColor', $class = '' ) {
		return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="' . esc_attr( $color ) . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . self::icon( $type ) . '</svg>';
	}

	/** Garis-garis motif latar per tema (koordinat petak 120x120). */
	private static function motif_shapes( $motif ) {
		$m = array(
			'janur'    => '<path d="M0 108l10-8 10 8 10-8 10 8 10-8 10 8 10-8 10 8 10-8 10 8 10-8 10 8"/>',
			'bade'     => '<path d="M98 62c-5-6 5-10 0-16s5-10 0-16M108 66c-4-5 4-8 0-13s4-8 0-13"/>',
			'meru'     => '<path d="M8 112l12-16 12 16zM84 46l10-13 10 13zM90 33l4-6 4 6"/>',
			'padma'    => '<circle cx="96" cy="26" r="4"/><circle cx="96" cy="26" r="10"/><circle cx="26" cy="100" r="6"/>',
			'bintang'  => '<path d="M98 14l2.5 7 7 2.5-7 2.5-2.5 7-2.5-7-7-2.5 7-2.5zM24 92l1.5 4 4 1.5-4 1.5-1.5 4-1.5-4-4-1.5 4-1.5z"/>',
			'toga'     => '<path d="M96 10v20M91 30h10M18 104c4-8 10-12 18-12M22 96l4 4M30 92l2 5"/>',
			'polaroid' => '<rect x="80" y="8" width="28" height="32" rx="1" transform="rotate(10 94 24)"/><rect x="84" y="12" width="20" height="18" transform="rotate(10 94 21)"/>',
			'pita'     => '<path d="M0 120L120 0M-10 110L110-10M10 130L130 10"/>',
			'orbit'    => '<circle cx="60" cy="60" r="48" stroke-dasharray="3 7"/><circle cx="102" cy="36" r="4"/>',
			'bingkai'  => '<rect x="6" y="72" width="36" height="28"/><rect x="11" y="77" width="26" height="18"/><rect x="82" y="8" width="26" height="34"/>',
		);
		return isset( $m[ $motif ] ) ? $m[ $motif ] : '';
	}

	private static function svg_url( $viewbox, $inner, $stroke_width ) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $viewbox . '" fill="none" stroke="#000" stroke-width="' . $stroke_width . '" stroke-linecap="round" stroke-linejoin="round">' . $inner . '</svg>';
		return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
	}

	/**
	 * CSS tema untuk jenis yang punya motif sendiri: sampul berlambang ikon (bukan amplop)
	 * dan motif latar. Warna mengikuti palet aktif lewat mask, jadi tetap cocok bila warna diganti.
	 */
	public static function theme_css( $type ) {
		$t = self::get( $type );
		if ( empty( $t['motif'] ) ) {
			return '';
		}
		$icon = self::svg_url( '0 0 24 24', self::icon( $type ), '1.6' );
		$tile = self::svg_url( '0 0 120 120', self::motif_shapes( $t['motif'] ) . '<g transform="translate(18 22) scale(1.5)" stroke-width="1.1">' . self::icon( $type ) . '</g><g transform="translate(70 72) scale(1.1) rotate(8 12 12)" stroke-width="1.3">' . self::icon( $type ) . '</g>', '1.2' );
		$h    = 'html[data-udb-type="' . esc_attr( $type ) . '"]';
		$css  = "$h .udb-envelope>svg,$h .udb-envelope>div.origin-top,$h .udb-envelope>div[class*=\"left-1/2\"]{display:none!important}"
			. "$h .udb-envelope>div:first-child{background-image:linear-gradient(155deg,rgb(var(--udb-accent)),rgb(var(--udb-ink)))!important}"
			. "$h .udb-envelope>div:nth-child(2)>div{padding-top:46px!important}"
			. "$h .udb-envelope::before{content:\"\";position:absolute;z-index:30;left:50%;top:-34px;width:68px;height:68px;margin-left:-34px;border-radius:50%;background:rgb(var(--udb-ink));border:2px solid rgb(var(--udb-accent-light));box-shadow:0 10px 24px -8px rgba(0,0,0,.6)}"
			. "$h .udb-envelope::after{content:\"\";position:absolute;z-index:31;left:50%;top:-19px;width:38px;height:38px;margin-left:-19px;background:rgb(var(--udb-accent-light));-webkit-mask:$icon center/contain no-repeat;mask:$icon center/contain no-repeat}"
			. "$h .udb-sec--light::before,$h .udb-sec--dark::before,$h .udb-cover::before{content:\"\";position:absolute;inset:0;z-index:0;pointer-events:none;background:rgb(var(--udb-accent));opacity:.07;-webkit-mask:$tile 0 0/132px 132px repeat;mask:$tile 0 0/132px 132px repeat}"
			. "$h .udb-sec--dark::before,$h .udb-cover::before{background:rgb(var(--udb-accent-light));opacity:.09;z-index:1}";
		return $css;
	}

	public static function label( $type ) {
		$t = self::get( $type );
		return $t['label'];
	}
}
