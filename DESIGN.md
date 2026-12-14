# HelmCraft Design Direction

**Design Read:** Konsol operasional bengkel cat kustom (`HelmCraft`) dan workbench telemetri API dengan estetika **Pastel Paint-Swatch Atelier & Orbital Navigation**, dial **ENERGY 2 / RHYTHM 3 / MOTION 2**.

## Three Dials

- **ENERGY 2 (Balanced):** Lembut dan ramah dengan palet pastel cat helm (sage, peach, lavender, sky) yang diimbangi tinta plum gelap `#1F1D24` agar tetap tajam dibaca untuk kerja harian.
- **RHYTHM 3 (Asymmetric & Varied):** Tidak ada barisan 4 kartu seragam. Setiap blok memiliki proporsi, radius sudut, dan warna swatch berbeda sesuai peran datanya (omzet utama lebar, antrean bertumpuk vertikal, total dengan aksi langsung, serta telemetri asimetris).
- **MOTION 2 (Purposeful Orbital Transitions):** Menu navigasi melingkar bergaya rotasi tata surya yang mekar bertahap (staggered orbital arc) saat dibuka dan berhenti tenang di orbitnya tanpa animasi berulang terus-menerus, serta mematuhi `prefers-reduced-motion`.

## Color Palette (Arah Pemilik Produk, Terverifikasi WCAG AA)

| Token | Hex | Peran & Alasan |
|---|---|---|
| `--canvas` | `#F9F7F3` | Kanvas kapur hangat agar permukaan pastel terasa menyatu dan tidak menyilaukan. |
| `--surface` | `#FFFFFF` | Buku besar pesanan dan area grafik agar angka dan baris tabel tetap jernih. |
| `--ink` | `#1F1D24` | Teks utama plum-arang (16.67:1 di atas putih, 15.58:1 di atas kanvas). |
| `--ink-muted` | `#575363` | Teks pendukung (7.44:1 di atas putih). |
| `--pastel-sage` | `#DFECE2` | Swatch omzet selesai & status sehat (tinta `#1B4332`, rasio 9.09:1). |
| `--pastel-peach` | `#FBE5DA` | Swatch antrean & peringatan (tinta `#7C2D12`, rasio 7.73:1). |
| `--pastel-lavender` | `#E9E4F8` | Swatch latensi & orbit navigasi (tinta `#312E81`, rasio 9.20:1). |
| `--pastel-sky` | `#DFEEFA` | Swatch tahap proses & trafik (tinta `#1E3A8A`, rasio 8.75:1). |
| `--pastel-rose` | `#FCE2E5` | Swatch error & konfirmasi hapus (tinta `#881337`, rasio 7.81:1). |
| `--accent` | `#4F46A5` | Aksen primer periwinkle-indigo untuk CTA utama dan indikator fokus (7.63:1 dengan putih). |
| `--hub` | `#2D283E` | Inti tombol orbital dan aksi sekunder gelap (14.14:1 dengan putih). |

## Typography

- **Heading & Angka Utama (`Bricolage Grotesque`, 600/700):** Hangat, ekspresif, dan berkarakter studio kreatif dalam huruf kapital natural (bukan ALL CAPS kaku).
- **Body & Kontrol (`DM Sans`, 400/500/600):** Bersih, ringan dibaca di tabel dan formulir berbahasa Indonesia.
- **Data Teknis (`IBM Plex Mono`, 400/500):** Khusus kode tiket (`HC-0001`), waktu, endpoint API, dan metrik latensi.

## Identity Motif

- **Navigasi Orbital Radial:** Header atas super minimalis tanpa sidebar berat; seluruh perpindahan halaman diluncurkan dari tombol inti orbital di sudut kanan bawah yang memekarkan planet-planet menu di sepanjang lintasan lingkaran tata surya.
- **Komposisi Swatch Asimetris:** Radius sudut bervariasi sengaja (`24px` kartu fokus, `18px` lembar data, `10px` input/kontrol, `999px` chip & planet orbit) agar tiap komponen punya hirarki visual yang jelas.
