#!/usr/bin/env python3
"""Membangun dek seminar proposal 8 slide dari teks Presentasi Kelompok 15.

Gaya mengikuti templat "Modern Geometris Biru Putih": latar putih, panel krem,
aksen navy dan biru pucat, garis titik teal, heksagon dan segitiga datar.
Isi diambil apa adanya dari dek Kelompok 15 (helpdesk tiket layanan).
"""
from pptx import Presentation
from pptx.util import Inches, Pt, Emu
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE

NAVY = RGBColor(0x23, 0x46, 0x5B)
NAVY_DARK = RGBColor(0x1A, 0x35, 0x46)
TEAL = RGBColor(0x4D, 0x7D, 0x8B)
SKY = RGBColor(0xCF, 0xE0, 0xEF)
SKY_SOFT = RGBColor(0xE8, 0xF0, 0xF6)
CREAM = RGBColor(0xF1, 0xEF, 0xEC)
INK = RGBColor(0x33, 0x33, 0x33)
MUTED = RGBColor(0x5B, 0x6B, 0x73)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)
LINE = RGBColor(0xD8, 0xDF, 0xE4)

FONT = "Segoe UI"
W, H = 13.333, 7.5

prs = Presentation()
prs.slide_width = Inches(W)
prs.slide_height = Inches(H)
BLANK = prs.slide_layouts[6]


def slide():
    s = prs.slides.add_slide(BLANK)
    bg = s.shapes.add_shape(MSO_SHAPE.RECTANGLE, 0, 0, Inches(W), Inches(H))
    bg.fill.solid(); bg.fill.fore_color.rgb = WHITE; bg.line.fill.background()
    bg.shadow.inherit = False
    return s


def rect(s, x, y, w, h, fill=None, line=None, shape=MSO_SHAPE.RECTANGLE, lw=1.0):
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
         space=2, line=1.0, anchor=MSO_ANCHOR.TOP, font=FONT):
    """runs: str atau list[str] atau list[(teks, {opsi})]"""
    tb = s.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = tb.text_frame
    tf.word_wrap = True
    tf.vertical_anchor = anchor
    tf.margin_left = tf.margin_right = Emu(0)
    tf.margin_top = tf.margin_bottom = Emu(0)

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
        r = p.add_run()
        r.text = item
        f = r.font
        f.name = opts.get("font", font)
        f.size = Pt(opts.get("size", size))
        f.bold = opts.get("bold", bold)
        f.color.rgb = opts.get("color", color)
        f.italic = opts.get("italic", False)
        f.underline = False
    return tb


def dots(s, x, y, w, n=18, color=TEAL, size=0.055, gap=None):
    gap = gap or (w / n)
    for i in range(n):
        rect(s, x + i * gap, y, size, size, fill=color)


def hexes(s, ops):
    for (x, y, w, h, fill, line, lw) in ops:
        rect(s, x, y, w, h, fill=fill, line=line, shape=MSO_SHAPE.HEXAGON, lw=lw)


def footer(s, n, label="Project Akhir PBKK • Kelompok 15 • Informatika Universitas Bengkulu (2026)"):
    rect(s, 0.6, 6.92, 12.13, 0.012, fill=LINE)
    text(s, 0.6, 7.0, 9.2, 0.3, label, size=8.5, color=MUTED)
    text(s, 11.2, 7.0, 1.55, 0.3, f"{n} / 8", size=8.5, color=MUTED, align=PP_ALIGN.RIGHT)


def head(s, nomor, judul, sub, n):
    rect(s, 0, 0, W, 0.09, fill=NAVY)
    text(s, 0.6, 0.42, 6, 0.28, nomor, size=10.5, bold=True, color=TEAL)
    text(s, 0.6, 0.68, 9.6, 0.55, judul, size=26, bold=True, color=NAVY, line=0.95)
    text(s, 0.6, 1.28, 9.6, 0.3, sub, size=11.5, color=MUTED)
    footer(s, n)


def card(s, x, y, w, h, nomor, judul, isi, accent=NAVY):
    rect(s, x, y, w, h, fill=CREAM)
    rect(s, x, y, 0.055, h, fill=accent)
    text(s, x + 0.28, y + 0.2, 0.5, 0.35, nomor, size=15, bold=True, color=accent)
    text(s, x + 0.72, y + 0.2, w - 0.95, 0.3, judul, size=11.5, bold=True, color=NAVY)
    text(s, x + 0.28, y + 0.62, w - 0.5, h - 0.72, isi, size=9.8, color=INK, line=1.15)


def kotak(s, x, y, w, h, judul, isi, fill=SKY_SOFT, judul_color=NAVY):
    rect(s, x, y, w, h, fill=fill)
    text(s, x + 0.14, y + 0.13, w - 0.28, 0.28, judul, size=10, bold=True, color=judul_color)
    text(s, x + 0.14, y + 0.44, w - 0.24, h - 0.54, isi, size=9.2, color=INK, line=1.12)


# ---------------------------------------------------------------- 1. COVER
s = slide()
# dekorasi kanan atas
rect(s, 9.1, 0, 4.23, 1.05, fill=TEAL)
tri = s.shapes.add_shape(MSO_SHAPE.RIGHT_TRIANGLE, Inches(9.55), Inches(0), Inches(3.78), Inches(2.55))
tri.fill.solid(); tri.fill.fore_color.rgb = NAVY; tri.line.fill.background(); tri.shadow.inherit = False
tri.rotation = 0
garis = s.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(10.35), Inches(0.15), Inches(0.02), Inches(2.2))
garis.fill.solid(); garis.fill.fore_color.rgb = WHITE; garis.line.fill.background(); garis.shadow.inherit = False
garis.rotation = 45

hexes(s, [
    (-1.15, 4.5, 2.5, 2.85, SKY, None, 0),
    (-0.55, 2.05, 1.35, 1.55, SKY_SOFT, None, 0),
    (1.5, 5.85, 1.9, 2.1, None, NAVY, 1.6),
])
rect(s, 4.55, 4.35, 1.45, 0.34, fill=NAVY, shape=MSO_SHAPE.ROUNDED_RECTANGLE)

rect(s, 0.7, 0.85, 8.85, 5.9, fill=CREAM)
dots(s, 0.7, 0.72, 5.9, n=22, size=0.05)
dots(s, 0.7, 6.55, 5.4, n=20, size=0.05)

text(s, 1.05, 1.25, 8, 0.3, "APLIKASI WEB", size=13, bold=True, color=TEAL)
text(s, 1.05, 1.62, 8.3, 2.2,
     [("HELPDESK TIKET", {"size": 44, "bold": True, "color": INK, "line": 0.92, "space": 0}),
      ("LAYANAN", {"size": 44, "bold": True, "color": INK, "line": 0.92, "space": 0})])
text(s, 1.05, 3.62, 8.1, 1.1,
     "Perhitungan Skor Prioritas Otomatis Berbasis Kategori dan "
     "Eskalasi Service Level Agreement Terjadwal", size=13, color=INK, line=1.2)
text(s, 1.05, 4.62, 8.1, 0.3, "Laravel 13 + PHP 8.5  •  MVC, Service & Policy Layer", size=10.5, color=MUTED)
text(s, 1.05, 5.05, 8.1, 0.3, "19 uji PHPUnit  •  103 assertions  •  RBAC sisi server", size=10.5, color=MUTED)
text(s, 1.05, 5.62, 8.1, 0.3, "Seminar Proposal  •  Kelompok 15  •  2026", size=10.5, bold=True, color=NAVY)

text(s, 7.35, 5.35, 4.6, 0.3, "DISUSUN OLEH", size=8.5, bold=True, color=TEAL, align=PP_ALIGN.RIGHT)
text(s, 6.9, 5.62, 5.05, 1.15,
     [("Atikah Putri Utami (G1A024027)", {"size": 10.5, "bold": True, "color": INK, "align": PP_ALIGN.RIGHT, "space": 3}),
      ("Aulia Afdhal Hafidzah (G1A024029)", {"size": 10.5, "bold": True, "color": INK, "align": PP_ALIGN.RIGHT, "space": 3}),
      ("Ali Akbar Bermano (G1A024041)", {"size": 10.5, "bold": True, "color": INK, "align": PP_ALIGN.RIGHT, "space": 3})])
text(s, 6.9, 6.72, 5.05, 0.3, "Informatika, Fakultas Teknik  •  Universitas Bengkulu",
     size=8.8, color=NAVY, align=PP_ALIGN.RIGHT)

# --------------------------------------------- 2. MASALAH & ASUMSI
s = slide()
head(s, "01 / MASALAH & ASUMSI", "Empat kelemahan pengaduan manual",
     "Pengaduan Wi-Fi, SIAKAD, laboratorium, dan administrasi lewat chat, lisan, atau formulir terpisah.", 2)
card(s, 0.6, 1.85, 3.0, 2.1, "1", "Tanpa nomor pelacakan",
     "Laporan tenggelam di riwayat percakapan, status penanganan tidak jelas bagi pelapor.")
card(s, 3.75, 1.85, 3.0, 2.1, "2", "Prioritas subjektif",
     "Penanganan hanya urutan masuk, tanpa mengukur luas dampak dan tingkat urgensi.")
card(s, 6.9, 1.85, 3.0, 2.1, "3", "Tanpa target SLA",
     "Gangguan kritis rawan terlambat karena tidak ada tenggat waktu otomatis.")
card(s, 10.05, 1.85, 2.68, 2.1, "4", "Tanpa arsip terkunci",
     "Riwayat status dan solusi tidak tercatat konsisten, masih bisa diubah setelah ditutup.")

rect(s, 0.6, 4.15, 12.13, 0.028, fill=LINE)
text(s, 0.6, 4.28, 9, 0.3, "REFLEKSI KRITIS ASUMSI AWAL", size=10.5, bold=True, color=NAVY)

kotak(s, 0.6, 4.65, 5.9, 1.05, "Asumsi 1 · urgensi cukup ditulis bebas oleh pelapor",
      "Pelapor cenderung menilai kendala pribadi sebagai darurat. Diganti matriks Dampak (1–3) × Urgensi (1–3), "
      "terintegrasi SLA dasar kategori dan diverifikasi triase Koordinator.")
kotak(s, 6.83, 4.65, 5.9, 1.05, "Asumsi 2 · keterlambatan SLA cukup dicek manual",
      "Pengecekan manual terlewat saat volume naik. Diganti eskalasi otomatis terjadwal "
      "Laravel Scheduler setiap 5 menit yang langsung menaikkan prioritas.")
text(s, 0.6, 5.85, 12.13, 0.75,
     "Fokus dan batasan: satu alur utama Lapor → Triase Prioritas → Ditanggapi → Selesai → Terkunci; "
     "3 peran RBAC di sisi server (Pelapor, Petugas, Koordinator); data sintetis @contoh.local.",
     size=10, color=INK, line=1.2)

# --------------------------------------------- 3. DESAIN & ARSITEKTUR
s = slide()
head(s, "02 / DESAIN & ARSITEKTUR", "Dua alternatif rancangan, satu yang dipilih",
     "Perbandingan keputusan desain dan alasan memilih Laravel 13 (PHP 8.5).", 3)

rows = [
    ("Aspek", "Opsi A: FIFO + fat controller", "Opsi B (dipilih): SLA + service/policy"),
    ("Prioritas & SLA", "Subjektif, tanpa target per kategori", "Deterministik: Dampak × Urgensi × SLA kategori"),
    ("Cek terlambat", "Manual di tabel oleh Koordinator", "Otomatis tiap 5 menit, prioritas naik"),
    ("Struktur kode", "Validasi dan logika bercampur di controller", "Terpisah: FormRequest, Policy, Service, Model"),
    ("Keamanan & uji", "Rentan celah, sulit diuji otomatis", "RBAC server (403), 19 kasus PHPUnit"),
]
tbl_shape = s.shapes.add_table(len(rows), 3, Inches(0.6), Inches(1.8), Inches(12.13), Inches(2.45))
tbl = tbl_shape.table
tbl.columns[0].width = Inches(2.25)
tbl.columns[1].width = Inches(4.6)
tbl.columns[2].width = Inches(5.28)
for r, row in enumerate(rows):
    for c, val in enumerate(row):
        cell = tbl.cell(r, c)
        cell.text = val
        cell.margin_left = Inches(0.12); cell.margin_right = Inches(0.1)
        cell.margin_top = Inches(0.05); cell.margin_bottom = Inches(0.05)
        cell.vertical_anchor = MSO_ANCHOR.MIDDLE
        cell.fill.solid()
        cell.fill.fore_color.rgb = NAVY if r == 0 else (CREAM if r % 2 else WHITE)
        p = cell.text_frame.paragraphs[0]
        p.font.size = Pt(9.8 if r else 10.0)
        p.font.bold = (r == 0) or (c == 2 and r > 0)
        p.font.color.rgb = WHITE if r == 0 else (NAVY if c == 2 else INK)
        p.font.name = FONT

text(s, 0.6, 4.42, 9, 0.3, "ARSITEKTUR MVC + SERVICE & POLICY LAYER + SCHEDULER", size=10.5, bold=True, color=NAVY)
alur = ["Blade + Bootstrap 5\nBento UI", "Middleware &\nFormRequest", "Controller\n& Policy",
        "Service Layer\nPriority · SLA · Workflow", "MySQL 9 /\nSQLite"]
x = 0.6
for i, a in enumerate(alur):
    fill = NAVY if i == 3 else SKY_SOFT
    warna = WHITE if i == 3 else INK
    rect(s, x, 4.8, 2.2, 0.95, fill=fill)
    text(s, x + 0.12, 4.9, 1.96, 0.75, a.replace("\n", " "), size=9.2, bold=(i == 3), color=warna,
         align=PP_ALIGN.CENTER, anchor=MSO_ANCHOR.MIDDLE, line=1.05)
    if i < 4:
        text(s, x + 2.24, 5.02, 0.32, 0.4, "›", size=20, bold=True, color=TEAL, align=PP_ALIGN.CENTER)
    x += 2.53

text(s, 0.6, 6.05, 12.13, 0.6,
     "Laravel dipilih karena menyediakan Eloquent ORM, migrations dan seeder, FormRequest, middleware dan policy, "
     "Laravel Scheduler, serta PHPUnit dalam satu ekosistem.", size=9.5, color=MUTED, line=1.2)

# --------------------------------------------- 4. BASIS DATA & RBAC
s = slide()
head(s, "03 / BASIS DATA & RBAC", "Lima entitas berelasi dan hak akses sisi server",
     "Skema helpdesk_pbkk, kebersihan data, dan matriks peran yang ditegakkan middleware serta policy.", 4)

entitas = [("users", "akun, peran, kata sandi ter-hash"), ("categories", "kategori layanan, default_sla_hours"),
           ("tickets", "kode unik, dampak, urgensi, skor, SLA, status"), ("ticket_responses", "tanggapan publik dan catatan internal"),
           ("ticket_logs", "audit trail otomatis")]
x = 0.6
for nama, ket in entitas:
    rect(s, x, 1.8, 2.33, 1.1, fill=CREAM)
    text(s, x + 0.14, 1.92, 2.05, 0.28, nama, size=10, bold=True, color=NAVY)
    text(s, x + 0.14, 2.2, 2.05, 0.6, ket, size=8.3, color=INK, line=1.1)
    x += 2.45

text(s, 0.6, 3.08, 9, 0.3, "MATRIKS RBAC (MIDDLEWARE + TICKET POLICY & CATEGORY POLICY)", size=10.5, bold=True, color=NAVY)
rbac = [
    ("Fitur / aksi", "Pelapor", "Petugas", "Koordinator"),
    ("Registrasi & login", "daftar → pelapor", "akun terdaftar", "akun terdaftar"),
    ("Buat / ubah / hapus tiket", "milik sendiri", "ditolak (403)", "hapus (non-locked)"),
    ("CRUD kategori & SLA", "ditolak (403)", "ditolak (403)", "akses penuh"),
    ("Triase & penugasan", "ditolak (403)", "ditolak (403)", "ya, hitung ulang SLA"),
    ("Tanggapan & kunci", "publik (non-locked)", "internal + selesai", "semua + kunci (403)"),
]
t2 = s.shapes.add_table(len(rbac), 4, Inches(0.6), Inches(3.45), Inches(12.13), Inches(2.5)).table
for w, col in zip([3.4, 2.9, 2.9, 2.93], t2.columns):
    col.width = Inches(w)
for r, row in enumerate(rbac):
    for c, val in enumerate(row):
        cell = t2.cell(r, c)
        cell.text = val
        cell.margin_left = Inches(0.12); cell.margin_top = Inches(0.04); cell.margin_bottom = Inches(0.04)
        cell.vertical_anchor = MSO_ANCHOR.MIDDLE
        cell.fill.solid()
        cell.fill.fore_color.rgb = NAVY if r == 0 else (CREAM if r % 2 else WHITE)
        p = cell.text_frame.paragraphs[0]
        p.font.size = Pt(9.7)
        p.font.name = FONT
        p.font.bold = (r == 0) or c == 0
        p.font.color.rgb = WHITE if r == 0 else (NAVY if c == 0 else INK)

text(s, 0.6, 6.15, 12.13, 0.4,
     "Keamanan: seluruh data contoh bersifat sintetis (@contoh.local), kata sandi ter-hash, dan penolakan akses "
     "dikembalikan sebagai HTTP 403 di sisi server, bukan sekadar menyembunyikan tombol.",
     size=9.3, color=MUTED, line=1.15)

# --------------------------------------------- 5. INOVASI
s = slide()
head(s, "04 / KONTRIBUSI INOVASI", "Prioritas otomatis dan eskalasi SLA terjadwal",
     "Dua mekanisme yang membedakan sistem ini dari antrean First-In-First-Out.", 5)

rect(s, 0.6, 1.82, 12.13, 0.95, fill=NAVY)
text(s, 0.85, 1.98, 11.6, 0.6,
     [("Skor = Dampak (1–3) × Urgensi (1–3)        SLA_jam = max(1, ceil(default_sla_hours × faktor))",
       {"size": 15, "bold": True, "color": WHITE, "align": PP_ALIGN.CENTER})])

kotak(s, 0.6, 3.0, 5.9, 1.5, "1 · PriorityCalculatorService + live preview",
      "Menghubungkan default_sla_hours tiap kategori dengan matriks Dampak × Urgensi, dan menampilkan "
      "pratinjau langsung di formulir tiket. Saat Koordinator mengubah kategori, dampak, atau urgensi pada "
      "triase, skor, level prioritas, dan sla_deadline_at dihitung ulang otomatis.")
kotak(s, 6.83, 3.0, 5.9, 1.5, "2 · Eskalasi SLA otomatis lewat scheduler",
      "Command php artisan tickets:escalate-sla berjalan tiap 5 menit lewat routes/console.php "
      "dengan withoutOverlapping, dan juga diperiksa saat dashboard dibuka.", fill=SKY)

langkah = [("Jadwal cron", "*/5 menit, tanpa tumpang tindih"),
           ("Saring tiket aktif", "open, triaged, in_progress dengan SLA lewat"),
           ("Promosi prioritas", "Low → Medium → High → Critical, is_escalated = true"),
           ("Audit & proteksi", "aksi escalated dicatat; tiket selesai tidak pernah dieskalasi")]
x = 0.6
for i, (j, k) in enumerate(langkah, 1):
    rect(s, x, 4.75, 2.85, 1.35, fill=CREAM)
    text(s, x + 0.16, 4.88, 2.5, 0.28, f"{i}. {j}", size=10, bold=True, color=NAVY)
    text(s, x + 0.16, 5.2, 2.55, 0.8, k, size=8.8, color=INK, line=1.12)
    x += 3.09
text(s, 0.6, 6.3, 12.13, 0.35, "Batas minimum SLA adalah 1 jam, dan tingkat prioritas hanya naik satu langkah per siklus eskalasi.",
     size=9.3, color=MUTED)

# --------------------------------------------- 6. PROTOTIPE & DEMO
s = slide()
head(s, "05 / PROTOTIPE & DEMO", "Alur lima tahap dan skenario demo langsung",
     "Bento UI dengan mode terang dan gelap, responsif hingga 390×844 piksel.", 6)

tahap = [("1", "Lapor", "open"), ("2", "Triase", "triaged"), ("3", "Ditanggapi", "in_progress"),
         ("4", "Selesai", "resolved"), ("5", "Terkunci", "locked · 403")]
x = 0.6
for i, (no, nama, status) in enumerate(tahap):
    fill = NAVY if i == 4 else SKY_SOFT
    warna = WHITE if i == 4 else INK
    rect(s, x, 1.8, 2.2, 0.95, fill=fill)
    text(s, x + 0.14, 1.92, 1.92, 0.55, [(f"{no}. {nama}", {"size": 12, "bold": True, "color": warna, "space": 1}),
                                          (status, {"size": 8.5, "color": WHITE if i == 4 else MUTED})])
    if i < 4:
        text(s, x + 2.24, 2.05, 0.32, 0.4, "›", size=20, bold=True, color=TEAL, align=PP_ALIGN.CENTER)
    x += 2.53

demo = [("(a)", "Dashboard Koordinator", "mode terang dan gelap"),
        ("(b)", "Form tiket", "pratinjau SLA langsung"),
        ("(c)", "Detail tiket terkunci", "audit trail terlihat"),
        ("(d)", "Tampilan ponsel", "390 × 844 piksel")]
x = 0.6
for kode, judul, isi in demo:
    rect(s, x, 3.0, 2.85, 1.15, fill=CREAM)
    text(s, x + 0.16, 3.12, 2.5, 0.28, f"{kode} {judul}", size=10, bold=True, color=NAVY)
    text(s, x + 0.16, 3.44, 2.55, 0.6, isi, size=8.8, color=INK, line=1.1)
    x += 3.09

rect(s, 0.6, 4.4, 12.13, 1.85, fill=SKY_SOFT)
text(s, 0.85, 4.55, 11.6, 0.3, "SKENARIO DEMO LOKAL (http://127.0.0.1:8000) · SELURUH AKUN SINTETIS, SANDI password123",
     size=9.5, bold=True, color=NAVY)
text(s, 0.85, 4.9, 11.6, 1.2,
     [("1) pelapor1@contoh.local  —  membuat tiket dan melihat live SLA",
       {"size": 10.5, "color": INK, "space": 5}),
      ("2) koordinator@contoh.local  —  triase, mengubah prioritas, dan menugaskan petugas",
       {"size": 10.5, "color": INK, "space": 5}),
      ("3) petugas1@contoh.local  —  memberi tanggapan, catatan internal, lalu menyelesaikan tiket",
       {"size": 10.5, "color": INK, "space": 5}),
      ("4) koordinator  —  mengunci arsip; tiket terkunci menolak perubahan dengan HTTP 403",
       {"size": 10.5, "color": INK, "space": 5})])

# --------------------------------------------- 7. PENGUJIAN & REVISI
s = slide()
head(s, "06 / PENGUJIAN & REVISI", "Verifikasi otomatis, revisi berbukti commit, dan efektivitas",
     "Sepuluh skenario teruji: jalur normal, masukan tidak valid, akses tanpa izin, kasus batas SLA dan arsip terkunci.", 7)

angka = [("19", "tes PHPUnit"), ("100%", "lulus"), ("103", "assertions"), ("0", "error"), ("10", "skenario E2E & mobile")]
x = 0.6
for i, (n, l) in enumerate(angka):
    w = 2.33 if i < 4 else 2.6
    rect(s, x, 1.8, w, 0.95, fill=NAVY if i in (0, 2) else CREAM)
    text(s, x + 0.14, 1.88, w - 0.28, 0.45, n, size=22, bold=True, color=WHITE if i in (0, 2) else NAVY)
    text(s, x + 0.14, 2.38, w - 0.28, 0.3, l, size=9, color=WHITE if i in (0, 2) else MUTED)
    x += w + 0.12

text(s, 0.6, 2.92, 9, 0.3, "REVISI BERPANGKAL TEMUAN, DIBUKTIKAN COMMIT", size=10.5, bold=True, color=NAVY)
rev = [("Temuan", "Perbaikan nyata", "Commit"),
       ("SLA kategori statis", "default_sla_hours × faktor + live preview", "ea194b4"),
       ("Eskalasi tanpa naik level", "promosi prioritas +1 level, scheduler */5 menit", "ea194b4"),
       ("UI terkotak dan terpotong", "Bento full-viewport, nav tetap, kontras mode gelap", "d8065a1, 0d4b6bc"),
       ("Revisi dari uji pengguna", "label dan live preview SLA saat triase, confirm() saat kunci", "6aeead0")]
t3 = s.shapes.add_table(len(rev), 3, Inches(0.6), Inches(3.3), Inches(7.5), Inches(2.2)).table
for w, col in zip([2.3, 3.85, 1.35], t3.columns):
    col.width = Inches(w)
for r, row in enumerate(rev):
    for c, val in enumerate(row):
        cell = t3.cell(r, c)
        cell.text = val
        cell.margin_left = Inches(0.1); cell.margin_top = Inches(0.03); cell.margin_bottom = Inches(0.03)
        cell.vertical_anchor = MSO_ANCHOR.MIDDLE
        cell.fill.solid(); cell.fill.fore_color.rgb = NAVY if r == 0 else (CREAM if r % 2 else WHITE)
        p = cell.text_frame.paragraphs[0]
        p.font.size = Pt(9.1); p.font.name = FONT
        p.font.bold = r == 0 or c == 0
        p.font.color.rgb = WHITE if r == 0 else (NAVY if c == 0 else INK)

rect(s, 8.3, 3.3, 4.43, 2.2, fill=CREAM)
text(s, 8.45, 3.42, 4.1, 0.3, "EFEKTIVITAS: MANUAL → APLIKASI", size=9.5, bold=True, color=NAVY)
text(s, 8.45, 3.75, 4.15, 1.6,
     [("Keberhasilan 5 tugas   60% → 100%", {"size": 9.6, "color": INK, "space": 4}),
      ("Waktu penyelesaian   425 → 195 detik (−54,1%)", {"size": 9.6, "color": INK, "space": 4}),
      ("Kesalahan prioritas / SLA   3 → 0", {"size": 9.6, "color": INK, "space": 4}),
      ("Simulasi ≥ 2 peserta, data sintetis, lingkungan lokal.", {"size": 8.3, "color": MUTED, "space": 0})])

text(s, 0.6, 5.65, 12.13, 0.8,
     "Keterbatasan yang dinyatakan terbuka: pengukuran efektivitas adalah simulasi skala kecil (≥ 2 peserta) "
     "di lingkungan lokal dengan data sintetis, bukan uji lapangan. Sumber data: docs/Catatan_Uji_Pengguna_Kelompok_15.docx.",
     size=9.3, color=MUTED, line=1.2)

# --------------------------------------------- 8. PENUTUP
s = slide()
head(s, "07 / PENUTUP & INTEGRITAS", "Kesimpulan, transparansi AI, dan dokumentasi",
     "Ringkasan kontribusi, batas pengembangan, serta berkas yang menyertai proyek.", 8)

simpul = [("Arsitektur terstruktur", "Laravel 13 dengan pemisahan FormRequest, Policy, Service Layer, dan Eloquent ORM di atas 5 entitas berelasi."),
          ("Kontribusi orisinal", "Prioritas deterministik Dampak × Urgensi terintegrasi default_sla_hours kategori, plus eskalasi otomatis tiap 5 menit."),
          ("Keamanan dan kualitas teruji", "RBAC sisi server (HTTP 403), penguncian arsip, 19 uji PHPUnit (103 assertions), E2E desktop dan mobile."),
          ("Pengembangan lanjutan", "Notifikasi email atau WhatsApp untuk perubahan status dan eskalasi, serta ekspor laporan PDF dan Excel.")]
pos = [(0.6, 1.8), (6.83, 1.8), (0.6, 3.35), (6.83, 3.35)]
for (judul, isi), (x, y) in zip(simpul, pos):
    rect(s, x, y, 5.9, 1.35, fill=CREAM)
    rect(s, x, y, 0.055, 1.35, fill=NAVY)
    text(s, x + 0.28, y + 0.15, 5.4, 0.3, judul, size=11, bold=True, color=NAVY)
    text(s, x + 0.28, y + 0.5, 5.35, 0.75, isi, size=9, color=INK, line=1.12)

rect(s, 0.6, 4.95, 12.13, 1.15, fill=SKY_SOFT)
text(s, 0.85, 5.05, 11.6, 0.3, "TRANSPARANSI PENGGUNAAN AI GENERATIF", size=9.5, bold=True, color=NAVY)
text(s, 0.85, 5.38, 11.6, 0.65,
     "AI generatif dipakai sebagai alat bantu untuk memahami struktur Laravel 13, menyusun kerangka awal kode, "
     "merancang kasus uji PHPUnit, meninjau kode, dan merapikan dokumentasi. Seluruh keluaran diverifikasi dan diuji "
     "ulang oleh kelompok, mematuhi lisensi MIT, dan tidak ada rekayasa data pengujian.",
     size=8.8, color=INK, line=1.12)

text(s, 0.6, 6.25, 7.2, 0.55,
     [("Repositori: github.com/tikakukeko/PROJECT_AKHIR_PBKK_KELOMPOK_15",
       {"size": 9.5, "bold": True, "color": NAVY, "space": 2}),
      ("Proposal 1 halaman · laporan 8 halaman · logbook · refleksi · catatan uji pengguna · diagram dan bukti uji",
       {"size": 8.3, "color": MUTED, "space": 0})])
text(s, 7.9, 6.2, 4.83, 0.6,
     [("Terima kasih", {"size": 16, "bold": True, "color": NAVY, "align": PP_ALIGN.RIGHT, "space": 1}),
      ("Kelompok 15 · Informatika Universitas Bengkulu", {"size": 8.8, "color": MUTED, "align": PP_ALIGN.RIGHT, "space": 0})])

out = "/home/ubuntu/ruang-kelas/docs/Presentasi_Seminar_Proposal_Kelompok_15.pptx"
prs.save(out)
print("tersimpan:", out, "| slide:", len(prs.slides.__iter__.__self__._sldIdLst))