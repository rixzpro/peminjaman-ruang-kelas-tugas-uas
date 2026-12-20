#!/usr/bin/env python3
"""Deck presentasi proyek Peminjaman Ruang Kelas, 8 slide, gaya geometris biru.

Isi diambil dari hasil kerja yang terukur: laporan kelompok, laporan QA,
hasil uji 17 tes / 82 asersi, dan jam layanan 08.00-18.00 (20 slot).
"""
from pptx import Presentation
from pptx.util import Inches, Pt, Emu
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE

NAVY = RGBColor(0x1A, 0x2E, 0x5B)
BLUE = RGBColor(0x1D, 0x4E, 0xD8)
BLUE_SOFT = RGBColor(0xE8, 0xEF, 0xFD)
SKY = RGBColor(0xCF, 0xE0, 0xEF)
CREAM = RGBColor(0xF3, 0xF5, 0xF9)
INK = RGBColor(0x0F, 0x17, 0x2A)
MUTED = RGBColor(0x5A, 0x68, 0x80)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
LINE = RGBColor(0xDD, 0xE5, 0xF0)

FONT = "Segoe UI"
W, H = 13.333, 7.5

prs = Presentation()
prs.slide_width, prs.slide_height = Inches(W), Inches(H)
BLANK = prs.slide_layouts[6]


def slide():
    s = prs.slides.add_slide(BLANK)
    bg = s.shapes.add_shape(MSO_SHAPE.RECTANGLE, 0, 0, Inches(W), Inches(H))
    bg.fill.solid(); bg.fill.fore_color.rgb = WHITE; bg.line.fill.background(); bg.shadow.inherit = False
    return s


def rect(s, x, y, w, h, fill=None, line=None, shape=MSO_SHAPE.RECTANGLE, lw=1.2):
    sh = s.shapes.add_shape(shape, Inches(x), Inches(y), Inches(w), Inches(h))
    if fill is None:
        sh.fill.background()
    else:
        sh.fill.solid(); sh.fill.fore_color.rgb = fill
    if line is None:
        sh.line.fill.background()
    else:
        sh.line.color.rgb = line; sh.line.width = Pt(lw)
    sh.shadow.inherit = False
    return sh


def text(s, x, y, w, h, runs, size=12, color=INK, bold=False, align=PP_ALIGN.LEFT,
         space=2, line=1.0, anchor=MSO_ANCHOR.TOP):
    tb = s.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = tb.text_frame
    tf.word_wrap = True
    tf.vertical_anchor = anchor
    tf.margin_left = tf.margin_right = tf.margin_top = tf.margin_bottom = Emu(0)
    if isinstance(runs, str):
        runs = [runs]
    for i, item in enumerate(runs):
        opts = {}
        if isinstance(item, tuple):
            item, opts = item
        p = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        p.alignment = opts.get("align", align)
        p.space_after = Pt(opts.get("space", space))
        p.line_spacing = opts.get("line", line)
        r = p.add_run(); r.text = item
        f = r.font
        f.name = FONT
        f.size = Pt(opts.get("size", size))
        f.bold = opts.get("bold", bold)
        f.color.rgb = opts.get("color", color)
        f.underline = False
    return tb


def dots(s, x, y, w, n=20, color=BLUE, size=0.05):
    gap = w / n
    for i in range(n):
        rect(s, x + i * gap, y, size, size, fill=color)


def footer(s, n):
    rect(s, 0.6, 6.92, 12.13, 0.012, fill=LINE)
    text(s, 0.6, 7.0, 9.4, 0.3,
         "Project Akhir PBKK • Kelompok 1 • Informatika Universitas Bengkulu (2026)", size=8.5, color=MUTED)
    text(s, 11.2, 7.0, 1.53, 0.3, f"{n} / 8", size=8.5, color=MUTED, align=PP_ALIGN.RIGHT)


def head(s, nomor, judul, sub, n):
    rect(s, 0, 0, W, 0.09, fill=BLUE)
    text(s, 0.6, 0.42, 7, 0.28, nomor, size=10.5, bold=True, color=BLUE)
    text(s, 0.6, 0.68, 10.4, 0.55, judul, size=25, bold=True, color=NAVY, line=0.95)
    text(s, 0.6, 1.3, 10.6, 0.3, sub, size=11.5, color=MUTED)
    footer(s, n)


def card(s, x, y, w, h, nomor, judul, isi, accent=BLUE):
    rect(s, x, y, w, h, fill=CREAM)
    rect(s, x, y, 0.055, h, fill=accent)
    text(s, x + 0.26, y + 0.18, 0.5, 0.32, nomor, size=14.5, bold=True, color=accent)
    text(s, x + 0.7, y + 0.18, w - 0.92, 0.3, judul, size=11.2, bold=True, color=NAVY)
    text(s, x + 0.26, y + 0.58, w - 0.5, h - 0.7, isi, size=9.6, color=INK, line=1.15)


def kotak(s, x, y, w, h, judul, isi, fill=BLUE_SOFT):
    rect(s, x, y, w, h, fill=fill)
    text(s, x + 0.14, y + 0.12, w - 0.28, 0.28, judul, size=9.8, bold=True, color=NAVY)
    text(s, x + 0.14, y + 0.42, w - 0.26, h - 0.54, isi, size=9.0, color=INK, line=1.12)


# ----------------------------------------------------------- 1 COVER
s = slide()
rect(s, 9.2, 0, 4.13, 1.0, fill=SKY)
tri = s.shapes.add_shape(MSO_SHAPE.RIGHT_TRIANGLE, Inches(9.6), Inches(0), Inches(3.73), Inches(2.5))
tri.fill.solid(); tri.fill.fore_color.rgb = BLUE; tri.line.fill.background(); tri.shadow.inherit = False
hexes = [(-1.2, 4.6, 2.5, 2.8, BLUE_SOFT), (-0.6, 2.0, 1.3, 1.5, SKY)]
for x, y, w, h, f in hexes:
    rect(s, x, y, w, h, fill=f, shape=MSO_SHAPE.HEXAGON)
rect(s, 1.5, 5.9, 1.9, 2.1, line=NAVY, shape=MSO_SHAPE.HEXAGON)
rect(s, 4.5, 4.35, 1.5, 0.3, fill=BLUE, shape=MSO_SHAPE.ROUNDED_RECTANGLE)

rect(s, 0.7, 0.9, 8.8, 5.8, fill=CREAM)
dots(s, 0.7, 0.77, 5.6)
dots(s, 0.7, 6.5, 5.2)

text(s, 1.05, 1.28, 8, 0.3, "APLIKASI WEB", size=12.5, bold=True, color=BLUE)
text(s, 1.05, 1.62, 8.2, 2.1,
     [("PEMINJAMAN", {"size": 42, "bold": True, "color": INK, "line": 0.92, "space": 0}),
      ("RUANG KELAS", {"size": 42, "bold": True, "color": INK, "line": 0.92, "space": 0})])
text(s, 1.05, 3.55, 8.0, 0.95,
     "Papan Ketersediaan yang Dihitung dari Jadwal Kuliah, Peminjaman Disetujui, "
     "dan Penutupan Ruang", size=13, color=INK, line=1.2)
text(s, 1.05, 4.55, 8.0, 0.3, "Laravel 13 + PostgreSQL 18  •  Constraint EXCLUDE anti-bentrok", size=10.5, color=MUTED)
text(s, 1.05, 4.95, 8.0, 0.3, "17 uji PHPUnit  •  82 asersi  •  uji HTTP 19 cek", size=10.5, color=MUTED)
text(s, 1.05, 5.45, 8.0, 0.3, "Seminar Proposal  •  Kelompok 1  •  2026", size=10.5, bold=True, color=NAVY)

text(s, 7.3, 5.35, 4.6, 0.3, "DISUSUN OLEH", size=8.5, bold=True, color=BLUE, align=PP_ALIGN.RIGHT)
text(s, 6.9, 5.62, 5.05, 0.8,
     [("Kelompok 1", {"size": 11, "bold": True, "color": INK, "align": PP_ALIGN.RIGHT, "space": 2}),
      ("Informatika, Fakultas Teknik", {"size": 9.6, "color": MUTED, "align": PP_ALIGN.RIGHT, "space": 2}),
      ("Universitas Bengkulu", {"size": 9.6, "color": MUTED, "align": PP_ALIGN.RIGHT, "space": 2})])
text(s, 6.9, 6.5, 5.05, 0.3, "Tugas UAS  •  Pemrograman Berbasis Kerangka Kerja",
     size=8.6, color=NAVY, align=PP_ALIGN.RIGHT)

# ----------------------------------------------------------- 2 MASALAH
s = slide()
head(s, "01 / MASALAH & TUJUAN", "Meminjam ruang masih dikerjakan lewat chat dan tebak-tebakan",
     "Pengelola mengecek jadwal satu per satu di berkas terpisah, dan mahasiswa menanyakan ketersediaan lewat pesan pribadi.", 2)
card(s, 0.6, 1.85, 2.95, 2.05, "1", "Ketersediaan tidak terlihat",
     "Tidak ada satu tempat yang menunjukkan ruang mana kosong pada jam tertentu, sehingga mahasiswa harus bertanya dulu.")
card(s, 3.68, 1.85, 2.95, 2.05, "2", "Bentrok ditemukan belakangan",
     "Dua pengajuan untuk ruang dan jam yang sama sempat lolos, karena pemeriksaan hanya dilakukan manusia.")
card(s, 6.76, 1.85, 2.95, 2.05, "3", "Riwayat pengajuan hilang",
     "Persetujuan lewat pesan singkat, tanpa catatan siapa menyetujui dan kapan dipakai.")
card(s, 9.84, 1.85, 2.89, 2.05, "4", "Pengelola tidak punya papan",
     "Tidak ada tampilan ringkas untuk melihat beban pemakaian seluruh ruang dalam satu hari.")

rect(s, 0.6, 4.12, 12.13, 0.028, fill=LINE)
text(s, 0.6, 4.28, 9, 0.3, "TUJUAN YANG DIUJI, BUKAN HANYA DITULIS", size=10.5, bold=True, color=NAVY)

kotak(s, 0.6, 4.62, 3.9, 1.5, "Tujuan 1 · Ketersediaan terbuka",
      "Papan bisa dibuka siapa pun tanpa akun, memuat 15 ruang dan 20 slot per hari "
      "pada jam layanan 08.00-18.00.")
kotak(s, 4.72, 4.62, 3.9, 1.5, "Tujuan 2 · Bentrok mustahil",
      "Bentrok dicegah di level basis data dengan constraint rentang waktu PostgreSQL, "
      "bukan hanya pemeriksaan di controller.")
kotak(s, 8.84, 4.62, 3.89, 1.5, "Tujuan 3 · Jejak yang bisa diaudit",
      "Setiap pengajuan punya status dan log: diajukan, disetujui, ditolak, dibatalkan, "
      "beserta pengelola yang memutuskan.")

# ----------------------------------------------------------- 3 ALTERNATIF
s = slide()
head(s, "02 / ALTERNATIF & KEPUTUSAN", "Dua keputusan desain yang menentukan seluruh sistem",
     "Setiap alternatif dinilai dari risiko bentrok, beban perawatan, dan kemudahan audit.", 3)

rows = [("Aspek", "Opsi A (ditolak)", "Opsi B (dipakai)"),
        ("Menyimpan ketersediaan", "Kolom status per slot diisi ulang tiap malam",
         "Dihitung saat dibuka dari jadwal, peminjaman, dan penutupan"),
        ("Mencegah bentrok", "Cek ketersediaan di controller sebelum simpan",
         "Constraint EXCLUDE USING gist pada rentang waktu"),
        ("Kapan data benar", "Basi kalau jadwal berubah siang hari",
         "Selalu mengikuti data terbaru, tanpa pekerjaan malam"),
        ("Risiko", "Data status dan jadwal bisa berbeda",
         "Dua persetujuan bersamaan tetap ditolak basis data")]
tbl = s.shapes.add_table(len(rows), 3, Inches(0.6), Inches(1.82), Inches(12.13), Inches(2.3)).table
for w, col in zip([2.35, 4.7, 5.08], tbl.columns):
    col.width = Inches(w)
for r, row in enumerate(rows):
    for c, val in enumerate(row):
        cell = tbl.cell(r, c)
        cell.text = val
        cell.margin_left = Inches(0.12); cell.margin_right = Inches(0.1)
        cell.margin_top = Inches(0.05); cell.margin_bottom = Inches(0.05)
        cell.vertical_anchor = MSO_ANCHOR.MIDDLE
        cell.fill.solid(); cell.fill.fore_color.rgb = BLUE if r == 0 else (CREAM if r % 2 else WHITE)
        p = cell.text_frame.paragraphs[0]
        p.font.size = Pt(9.8 if r else 10)
        p.font.bold = (r == 0) or c == 2
        p.font.color.rgb = WHITE if r == 0 else (NAVY if c == 2 else INK)
        p.font.name = FONT

text(s, 0.6, 4.35, 9, 0.3, "ALASAN TEKNIS", size=10.5, bold=True, color=NAVY)
kotak(s, 0.6, 4.68, 6.0, 1.45, "Constraint rentang waktu di PostgreSQL",
      "EXCLUDE USING gist (room_id WITH =, tsrange(...) WITH &&) menolak dua baris yang "
      "rentangnya bertumpuk, termasuk saat dua pengelola menekan setujui pada detik yang sama.")
kotak(s, 6.73, 4.68, 6.0, 1.45, "Satu sumber kebenaran",
      "Jadwal kuliah disimpan sekali lewat impor CSV; papan dan formulir membaca sumber yang "
      "sama, sehingga tidak ada dua daftar yang harus disamakan manual.")

# ----------------------------------------------------------- 4 ARSITEKTUR
s = slide()
head(s, "03 / ARSITEKTUR & ALUR STATUS", "Lima lapis, satu alur persetujuan",
     "Laravel 13 dengan service layer, validasi di request, dan basis data yang menahan bentrok terakhir.", 4)

alur = ["Blade + CSS\npapan & formulir", "FormRequest\nvalidasi & pesan", "Controller\n+ Policy peran",
        "AvailabilityService\n+ BookingService", "PostgreSQL 18\nEXCLUDE gist"]
x = 0.6
for i, a in enumerate(alur):
    fill = BLUE if i == 3 else BLUE_SOFT
    warna = WHITE if i == 3 else INK
    rect(s, x, 1.85, 2.2, 0.95, fill=fill)
    text(s, x + 0.1, 1.95, 2.0, 0.75, a.replace("\n", " "), size=9.2, bold=(i == 3), color=warna,
         align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE, line=1.05)
    if i < 4:
        text(s, x + 2.23, 2.07, 0.32, 0.4, "›", size=20, bold=True, color=BLUE, align=PP_ALIGN.CENTER)
    x += 2.53

text(s, 0.6, 3.05, 9, 0.3, "ALUR STATUS PEMINJAMAN", size=10.5, bold=True, color=NAVY)
status = [("menunggu", "diajukan mahasiswa, belum memakai slot", BLUE_SOFT, INK),
          ("disetujui", "slot terkunci oleh constraint", SKY, INK),
          ("ditolak", "alasan wajib diisi, slot bebas lagi", CREAM, INK),
          ("dibatalkan", "dibatalkan pemohon atau pengelola", CREAM, INK)]
x = 0.6
for nama, ket, fill, warna in status:
    rect(s, x, 3.4, 2.95, 1.0, fill=fill)
    text(s, x + 0.14, 3.5, 2.7, 0.28, nama, size=10.5, bold=True, color=NAVY)
    text(s, x + 0.14, 3.8, 2.7, 0.5, ket, size=8.8, color=warna, line=1.1)
    x += 3.06

text(s, 0.6, 4.65, 9, 0.3, "PERAN DAN BATASNYA (DITEGAKKAN DI SISI SERVER)", size=10.5, bold=True, color=NAVY)
row_peran = [("Mahasiswa", "mengajukan, membatalkan pengajuan sendiri, melihat riwayat sendiri"),
             ("Pengelola", "menyetujui atau menolak dengan alasan, mencatat penutupan ruang"),
             ("Admin", "mengelola ruang, mengimpor jadwal kuliah, mengatur peran pengguna")]
y = 5.0
for nama, ket in row_peran:
    rect(s, 0.6, y, 12.13, 0.5, fill=CREAM)
    text(s, 0.75, y + 0.14, 2.2, 0.3, nama, size=10, bold=True, color=NAVY)
    text(s, 3.0, y + 0.14, 9.5, 0.3, ket, size=9.4, color=INK)
    y += 0.58

# ----------------------------------------------------------- 5 BASIS DATA
s = slide()
head(s, "04 / BASIS DATA", "Enam tabel, satu constraint yang mencegah bentrok",
     "PostgreSQL 18 dengan ekstensi btree_gist supaya kolom ruang dan rentang waktu bisa diuji bersamaan.", 5)

tabel = [("rooms", "kode, nama, kapasitas, lantai"), ("course_schedules", "ruang, hari, jam, mata kuliah"),
         ("bookings", "ruang, tanggal, jam, status, pemohon"), ("booking_logs", "aksi, pelaku, catatan, waktu"),
         ("room_blackouts", "penutupan ruang terjadwal"), ("users", "peran: mahasiswa, pengelola, admin")]
x = 0.6
for nama, ket in tabel:
    rect(s, x, 1.82, 1.95, 1.05, fill=CREAM)
    text(s, x + 0.12, 1.92, 1.7, 0.28, nama, size=9.6, bold=True, color=NAVY)
    text(s, x + 0.12, 2.2, 1.7, 0.6, ket, size=8.2, color=INK, line=1.1)
    x += 2.0

rect(s, 0.6, 3.05, 12.13, 1.15, fill=NAVY)
text(s, 0.85, 3.18, 11.6, 0.85,
     [("EXCLUDE USING gist (room_id WITH =, tsrange(date + start_time, date + end_time) WITH &&)",
       {"size": 13, "bold": True, "color": WHITE, "space": 3}),
      ("berlaku hanya untuk status menunggu dan disetujui, sehingga penolakan tidak mengunci slot selamanya",
       {"size": 9.5, "color": SKY, "space": 0})])

text(s, 0.6, 4.35, 9, 0.3, "YANG DIKUNCI DAN YANG TIDAK", size=10.5, bold=True, color=NAVY)
kotak(s, 0.6, 4.68, 5.9, 1.45, "Dikunci oleh basis data",
      "Dua pengajuan bertumpuk pada ruang dan jam yang sama. Diuji: pengajuan kedua ditolak, "
      "pesannya menyebut slot yang sudah terpakai beserta statusnya.")
kotak(s, 6.83, 4.68, 5.9, 1.45, "Tidak dikunci, ditangani logika",
      "Batas 4 jam per pengajuan, pengajuan paling cepat H+1, jam di luar 08.00-18.00, dan "
      "pembatalan hanya oleh pemilik atau pengelola.")

# ----------------------------------------------------------- 6 INOVASI
s = slide()
head(s, "05 / KONTRIBUSI", "Papan yang dihitung, pemadatan rentang, dan API tanpa nama peminjam",
     "Tiga hal yang membedakan dari daftar peminjaman biasa, semuanya bisa diuji.", 6)

kotak(s, 0.6, 1.85, 3.9, 1.75, "1 · Ketersediaan = hasil hitung",
      "Slot 30 menit dibentuk dari jam layanan 08.00-18.00, lalu dipotong jadwal kuliah, "
      "peminjaman berstatus menunggu dan disetujui, serta penutupan ruang. Tidak ada kolom "
      "status yang perlu diisi ulang tiap malam.")
kotak(s, 4.72, 1.85, 3.9, 1.75, "2 · Pemadatan rentang untuk ponsel",
      "Slot kosong berurutan digabung menjadi rentang, misalnya 10.00-18.00, bukan 16 kotak "
      "terpisah. Di layar lebar digambar sebagai matriks, di ponsel menjadi kartu per ruang.")
kotak(s, 8.84, 1.85, 3.89, 1.75, "3 · API ketersediaan aman dibagikan",
      "GET /ketersediaan?ruang=&tanggal= mengembalikan 20 slot berstatus, tanpa nama "
      "peminjam. Bisa dipakai aplikasi lain kampus tanpa membocorkan data pribadi.")

text(s, 0.6, 3.85, 9, 0.3, "YANG DILIHAT PENGGUNA", size=10.5, bold=True, color=NAVY)
demo = [("Papan publik", "tanpa akun, 15 ruang, saringan lantai, penanda jam sekarang"),
        ("Formulir bertahap", "1 ruang dan tanggal, 2 jam, 3 keperluan; ringkasan sebelum kirim"),
        ("Papan pengelola", "setujui atau tolak dengan alasan, riwayat 20 terakhir"),
        ("Impor jadwal", "CSV divalidasi baris per baris, laporan hasil per baris")]
x = 0.6
for judul, isi in demo:
    rect(s, x, 4.2, 2.95, 1.05, fill=CREAM)
    text(s, x + 0.14, 4.3, 2.7, 0.28, judul, size=10, bold=True, color=NAVY)
    text(s, x + 0.14, 4.6, 2.7, 0.55, isi, size=8.6, color=INK, line=1.1)
    x += 3.06

text(s, 0.6, 5.45, 12.13, 1.0,
     "Antarmuka memakai satu palet biru terukur: teks utama 17,85:1, teks redup 5,64:1, tombol putih "
     "di atas biru 6,70:1, dan lima warna status antara 5,84 sampai 8,71:1. Status tidak dibedakan "
     "warna saja, tetapi juga huruf K/P/M/T dan label, sehingga tetap terbaca oleh pengguna buta warna.",
     size=9.4, color=MUTED, line=1.2)

# ----------------------------------------------------------- 7 PENGUJIAN
s = slide()
head(s, "06 / PENGUJIAN & HASIL", "Angka yang bisa diperiksa ulang",
     "Uji otomatis, uji HTTP semua peran, dan pengukuran tata letak di empat lebar layar.", 7)

angka = [("17", "tes PHPUnit"), ("82", "asersi"), ("19", "cek HTTP"), ("0", "gagal"), ("4", "lebar layar")]
x = 0.6
for i, (n, l) in enumerate(angka):
    rect(s, x, 1.82, 2.33, 0.95, fill=BLUE if i in (0, 2) else CREAM)
    text(s, x + 0.14, 1.9, 2.05, 0.42, n, size=22, bold=True, color=WHITE if i in (0, 2) else NAVY)
    text(s, x + 0.14, 2.38, 2.05, 0.3, l, size=9, color=WHITE if i in (0, 2) else MUTED)
    x += 2.45

text(s, 0.6, 2.95, 9, 0.3, "APA YANG DIUJI, BUKAN HANYA DIJALANKAN", size=10.5, bold=True, color=NAVY)
uji = [("Ketersediaan", "32 slot awal menjadi 20 slot 08.00-18.00, pemadatan rentang, status tiap slot"),
       ("Anti-bentrok", "pengajuan bertumpuk ditolak dengan pesan slot dan statusnya"),
       ("Batas aturan", "durasi lebih dari 4 jam, jam di luar layanan, pengajuan hari ini ditolak"),
       ("Hak akses", "mahasiswa tidak bisa membuka kelola dan impor, balasan 403"),
       ("API & tata letak", "20 slot tanpa nama peminjam, 422 untuk ruang asing, 404 ruang nonaktif"),
       ("Tampilan", "overflow mendatar 0 dan tidak ada kontrol di bawah 44 piksel pada 390-1400 px")]
y = 3.32
for nama, ket in uji:
    rect(s, 0.6, y, 12.13, 0.45, fill=CREAM)
    text(s, 0.75, y + 0.11, 2.3, 0.28, nama, size=9.6, bold=True, color=NAVY)
    text(s, 3.1, y + 0.11, 9.4, 0.28, ket, size=9.2, color=INK)
    y += 0.5

text(s, 0.6, 6.35, 12.13, 0.4,
     "Keterbatasan yang dinyatakan terbuka: uji kegunaan baru dilakukan internal satu pelaksana, "
     "belum ada responden luar; pengujian peramban hanya Chromium.", size=9.3, color=MUTED)

# ----------------------------------------------------------- 8 PENUTUP
s = slide()
head(s, "07 / PENUTUP", "Yang selesai, yang belum, dan tautan berkas",
     "Semua klaim di slide sebelumnya berasal dari berkas uji yang disertakan di repositori.", 8)

simpul = [("Masalah terpecahkan", "Ketersediaan ruang kini terlihat tanpa bertanya, dan bentrok ditolak basis data, bukan ditebak manusia."),
          ("Keputusan yang bisa dipertahankan", "Ketersediaan dihitung, bukan disimpan; bentrok dijaga constraint; peran ditegakkan di server."),
          ("Bukti, bukan klaim", "17 tes PHPUnit dengan 82 asersi lulus, 19 cek HTTP tanpa kegagalan, tata letak diuji 390 sampai 1400 piksel."),
          ("Pengembangan lanjutan", "Notifikasi persetujuan, saringan rentang jam, riwayat penuh dengan ekspor, dan uji kegunaan dengan responden luar.")]
pos = [(0.6, 1.82), (6.83, 1.82), (0.6, 3.33), (6.83, 3.33)]
for (judul, isi), (x, y) in zip(simpul, pos):
    rect(s, x, y, 5.9, 1.35, fill=CREAM)
    rect(s, x, y, 0.055, 1.35, fill=BLUE)
    text(s, x + 0.26, y + 0.14, 5.4, 0.3, judul, size=11, bold=True, color=NAVY)
    text(s, x + 0.26, y + 0.5, 5.35, 0.75, isi, size=9.2, color=INK, line=1.12)

rect(s, 0.6, 4.95, 12.13, 1.05, fill=BLUE_SOFT)
text(s, 0.85, 5.05, 11.6, 0.28, "BERKAS YANG DISERTAKAN", size=9.5, bold=True, color=NAVY)
text(s, 0.85, 5.36, 11.6, 0.55,
     "Repositori github.com/rixzpro/peminjaman-ruang-kelas-tugas-uas  •  proposal 1 halaman  •  laporan kelompok  •  "
     "laporan antarmuka  •  laporan QA  •  logbook & refleksi  •  ERD dan diagram arsitektur  •  hasil uji",
     size=8.8, color=INK, line=1.15)

text(s, 0.6, 6.2, 7.4, 0.6,
     [("Transparansi: AI generatif dipakai sebagai alat bantu menulis kode dan dokumen; seluruh keluaran "
       "diuji ulang oleh kelompok.", {"size": 8.4, "color": MUTED, "space": 0})])
text(s, 7.9, 6.15, 4.83, 0.6,
     [("Terima kasih", {"size": 16, "bold": True, "color": NAVY, "align": PP_ALIGN.RIGHT, "space": 1}),
      ("Kelompok 1 · Informatika Universitas Bengkulu", {"size": 8.8, "color": MUTED, "align": PP_ALIGN.RIGHT, "space": 0})])

out = "/home/ubuntu/ruang-kelas/docs/Presentasi_Ruang_Kelas_Kelompok_1.pptx"
prs.save(out)
print("tersimpan:", out)