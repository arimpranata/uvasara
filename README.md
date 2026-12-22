# Uvasara

Undangan online dengan fitur Kamera Tamu, RAB Pernikahan, dan Mitra. Repositori ini berisi tema dan plugin WordPress Uvasara:

| Folder | Jenis | Isi |
|---|---|---|
| `uvasara/` | Tema | Tema situs uvasara.com |
| `undangan-digital-bali/` | Plugin | Undangan digital, portal akun, pesanan, mitra, voucher, promo, leads B2B, dasbor |
| `uvasara-kamera-tamu/` | Plugin | QR Kamera Tamu dan galeri foto tamu |
| `uvasara-rencana-biaya/` | Plugin | RAB Pernikahan, kalender Wariga, checklist |
| `uvasara-studio-tema/` | Plugin | Studio tema undangan (khusus administrator) |

## Pembaruan dari WordPress

Setiap paket memuat `class-uvasara-updater.php`. Situs membaca [`updates.json`](updates.json) di cabang `main`; bila versinya lebih baru dari yang terpasang, pembaruan muncul di **Dasbor → Pembaruan** dan bisa dipasang dengan satu klik. Berkas zip diambil dari [Releases](https://github.com/arimpranata/uvasara/releases).

Pemasangan pertama dilakukan sekali secara manual dengan mengunggah zip dari Releases. Cukup tema (≥ 1.19.0) atau Undangan Digital Bali (≥ 2.11.0): pembarunya menawarkan pembaruan untuk semua paket Uvasara yang terpasang.

## Menerbitkan versi baru

1. Naikkan `Version` di header paket (dan `Stable tag` / changelog di `readme.txt`).
2. Dari akar repo jalankan `python3 tools/release.py --publish` (butuh `gh` yang sudah login).

Skrip membuat zip tiap paket, memperbarui `updates.json`, melakukan commit dan push, lalu menerbitkan GitHub Release berisi zip.
