<?php
/**
 * Beranda: portofolio contoh undangan dan fitur unggulan; bagian lain ada di halamannya sendiri.
 *
 * @package uvasara
 */

get_header();

get_template_part( 'template-parts/section', 'hero' );
get_template_part( 'template-parts/section', 'manfaat' );
get_template_part( 'template-parts/section', 'portfolio' );
get_template_part( 'template-parts/section', 'fitur' );
get_template_part( 'template-parts/section', 'cara-kerja' );
get_template_part( 'template-parts/section', 'jelajah' );
get_template_part( 'template-parts/section', 'faq', array( 'group' => 'umum' ) );
get_template_part( 'template-parts/section', 'cta' );

get_footer();
