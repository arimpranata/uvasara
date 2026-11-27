<?php
/**
 * Kerangka awal tema baru.
 *
 * @package UvasaraStudio
 */

defined( 'ABSPATH' ) || exit;

function uvs_starter( $mode ) {
	if ( 'html' === $mode ) {
		return array(
			'css'  => <<<'CSS'
/* Tema mode HTML: seluruh tampilan ditulis di sini.
   Warna dari palet tersedia sebagai variabel: rgb(var(--udb-accent)), --udb-accent-light, --udb-ink, --udb-gild, --udb-seal. */
* { box-sizing: border-box; }
body { margin: 0; background: #fffaf4; color: rgb(var(--udb-ink)); font: 16px/1.7 Georgia, "Times New Roman", serif; }
img { max-width: 100%; display: block; }
.halaman { max-width: 520px; margin: 0 auto; background: #fff; min-height: 100vh; box-shadow: 0 0 40px rgba(0,0,0,.06); }

/* Sampul: menutupi layar sampai tombol buka ditekan (kelas html.uvs-terbuka). */
.sampul { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 32px; text-align: center; color: #fff;
  background: linear-gradient(rgba(0,0,0,.35), rgba(0,0,0,.65)), var(--foto) center/cover; transition: transform .9s ease, opacity .9s ease; }
html.uvs-terbuka .sampul { transform: translateY(-100%); opacity: 0; pointer-events: none; }
.sampul__label { letter-spacing: .3em; text-transform: uppercase; font-size: 12px; }
.sampul__nama { font-size: clamp(36px, 10vw, 56px); line-height: 1.1; margin: 12px 0; font-style: italic; }
.sampul__tamu { margin: 28px 0 18px; font-size: 14px; }
.sampul__tamu strong { display: block; font-size: 20px; margin-top: 4px; }
.uvs-buka { border: 0; border-radius: 999px; padding: 14px 30px; background: rgb(var(--udb-accent)); color: #fff; font: 600 14px/1 system-ui, sans-serif; letter-spacing: .12em; text-transform: uppercase; cursor: pointer; }

.bagian { padding: 64px 28px; text-align: center; }
.bagian--gelap { background: rgb(var(--udb-ink)); color: #fff; }
.judul { font-size: 30px; font-style: italic; color: rgb(var(--udb-accent)); margin: 0 0 16px; }
.bagian--gelap .judul { color: rgb(var(--udb-accent-light)); }
.orang { margin: 28px 0; }
.orang img { width: 140px; height: 140px; border-radius: 50%; object-fit: cover; margin: 0 auto 12px; border: 4px solid rgb(var(--udb-accent-light)); }
.orang h3 { margin: 0; font-size: 22px; }
.acara { margin: 24px auto; padding: 22px; border: 1px solid rgb(var(--udb-accent) / .3); border-radius: 16px; max-width: 360px; }
.tombol { display: inline-block; margin-top: 12px; padding: 12px 24px; border-radius: 999px; background: rgb(var(--udb-accent)); color: #fff; text-decoration: none; font: 600 13px/1 system-ui, sans-serif; letter-spacing: .1em; text-transform: uppercase; }
.uvs-kalender { display: inline-block; margin-top: 12px; color: inherit; }
.uvs-countdown { display: flex; justify-content: center; gap: 10px; margin: 24px 0; }
.uvs-countdown span { width: 70px; padding: 10px 0; border-radius: 12px; background: rgb(var(--udb-accent-light) / .25); }
.uvs-countdown b { display: block; font-size: 24px; }
.uvs-countdown small { font: 11px system-ui, sans-serif; text-transform: uppercase; letter-spacing: .1em; }
.uvs-peta { border-radius: 16px; margin-top: 18px; }
.uvs-musik { position: fixed; right: 16px; bottom: 16px; z-index: 40; width: 46px; height: 46px; border-radius: 50%; border: 0; background: rgb(var(--udb-accent)); color: #fff; font-size: 20px; cursor: pointer; }
html:not(.uvs-musik-on) .uvs-musik { opacity: .6; }
.penutup { padding: 56px 28px 80px; text-align: center; }
CSS
			,
			'html' => <<<'HTML'
<div class="halaman">
  <header class="sampul" style="--foto:url('{{ media.heroImage | url }}')">
    <div>
      <p class="sampul__label">{{ cover.label }}</p>
      <h1 class="sampul__nama">{{ cover.heroNames }}</h1>
      <p>{{ cover.subtitle }}</p>
      <p class="sampul__tamu">{{ cover.toLabel }}<strong>{{ _.tamu }}</strong></p>
      {{> tombol_buka }}
    </div>
  </header>

  <main data-uvs-isi>
    <section class="bagian" data-uvs-reveal>
      <p>{{ letter.scriptTitle }}</p>
      <h2 class="judul">{{ letter.title }}</h2>
      <p>{{ letter.greeting | nl2br }}</p>
    </section>

    {{#participants.show}}
    <section class="bagian" data-uvs-reveal>
      <h2 class="judul">{{ participants.title }}</h2>
      {{#participants.items}}
      <div class="orang">
        {{#photo}}<img src="{{ photo | url }}" alt="{{ name }}" loading="lazy">{{/photo}}
        <h3>{{ name }}</h3>
        <p>{{ birthOrderNote }}</p>
      </div>
      {{/participants.items}}
    </section>
    {{/participants.show}}

    <section class="bagian bagian--gelap" data-uvs-reveal>
      <h2 class="judul">{{ event.title }}</h2>
      <div class="acara">
        <strong>{{ event.boxTitle }}</strong>
        <p>{{ event.date | tanggal }}<br>{{ event.timeStart | jam }}{{#event.timeEnd}} – {{ event.timeEnd | jam }}{{/event.timeEnd}} {{ event.timezone }}</p>
        <p>{{ event.venue }}</p>
      </div>
      {{#event.sessions}}
      <div class="acara">
        <strong>{{ name }}</strong>
        <p>{{ date | tanggal }}<br>{{ timeStart | jam }} {{ event.timezone }}</p>
        <p>{{ venue }}</p>
      </div>
      {{/event.sessions}}
      {{#event.showCountdown}}{{> hitung_mundur }}{{/event.showCountdown}}
      {{> kalender }}
    </section>

    {{#location.show}}
    <section class="bagian" data-uvs-reveal>
      <h2 class="judul">{{ location.title }}</h2>
      <p>{{ location.address | nl2br }}</p>
      {{> peta }}
      <a class="tombol" href="{{ _.peta_url | url }}" target="_blank" rel="noopener">{{ location.buttonText | atau:Buka Peta }}</a>
    </section>
    {{/location.show}}

    {{! RSVP, buku tamu, amplop digital, galeri slide, dan Kamera Tamu muncul di sini. }}
    {{> interaksi }}

    <footer class="penutup" data-uvs-reveal>
      <p>{{ closing.salutation }}</p>
      <p>{{ closing.familySignoff }}<br><strong>{{ closing.familyName }}</strong></p>
    </footer>
  </main>
  {{> musik }}
</div>
HTML
			,
		);
	}
	return array(
		'css'  => <<<'CSS'
/* Tema mode skin: mengubah tampilan undangan standar tanpa mengubah susunannya.
   Awali selektor dengan @tema agar hanya berlaku untuk tema ini, mis. "@tema .udb-btn".
   Kait yang tersedia: .udb-cover, .udb-envelope, .udb-hero, .udb-sec--light, .udb-sec--dark,
   .udb-btn, .udb-btn--cover, .udb-card, .udb-rule, .udb-portrait, .udb-ring, .udb-family__label,
   .udb-x (RSVP, buku tamu, amplop, galeri slide). */

@tema .udb-sec--light { background: #fbf7f1 !important; }
@tema .udb-sec--dark { background: rgb(var(--udb-ink)) !important; }
@tema .udb-btn { border-radius: 10px !important; letter-spacing: .14em; }
@tema .udb-card { border-radius: 22px !important; border-color: rgb(var(--udb-accent) / .35) !important; }
@tema .udb-rule { width: 64px !important; height: 3px !important; border-radius: 3px; background: rgb(var(--udb-accent)) !important; }
@tema .udb-portrait { border-radius: 28px !important; }
CSS
		,
		'html' => '',
	);
}
