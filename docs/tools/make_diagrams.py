#!/usr/bin/env python3
"""Menghasilkan dua diagram SVG: ERD dan arsitektur aplikasi.

Dibuat dari data, bukan digambar tangan, supaya kolom dan garis tetap konsisten
ketika skema berubah. Jalankan: python3 docs/tools/make_diagrams.py
"""
import pathlib

OUT = pathlib.Path(__file__).resolve().parents[1]

INK = "#0e1521"
MUTED = "#5a6472"
LINE = "#c9d0db"
ACCENT = "#0b6b5b"
HEAD = "#e8f5ef"

TABLES = {
    "users": (30, 40, ["id  bigserial PK", "name  varchar", "email  varchar UQ",
                       "role  varchar", "prodi  varchar", "password  varchar"]),
    "rooms": (30, 250, ["id  bigserial PK", "code  varchar UQ", "name  varchar",
                        "capacity  smallint", "floor  smallint", "kind  varchar",
                        "is_active  boolean"]),
    "bookings": (350, 40, ["id  bigserial PK", "room_id  FK rooms", "user_id  FK users",
                           "purpose  varchar", "activity_type  varchar", "date  date",
                           "start_time  time", "end_time  time", "status  varchar",
                           "decided_by  FK users", "decided_at  timestamp"]),
    "booking_logs": (350, 330, ["id  bigserial PK", "booking_id  FK bookings",
                                "actor_id  FK users", "from_status  varchar",
                                "to_status  varchar", "note  varchar"]),
    "course_schedules": (660, 40, ["id  bigserial PK", "room_id  FK rooms",
                                   "course_code  varchar", "course_name  varchar",
                                   "day_of_week  smallint", "start_time  time",
                                   "end_time  time", "semester  varchar"]),
    "room_blackouts": (660, 230, ["id  bigserial PK", "room_id  FK rooms",
                                  "date  date", "start_time  time",
                                  "end_time  time", "reason  varchar"]),
}

W = 250
ROW = 17
PAD = 10


def box(name, x, y, cols):
    h = 30 + len(cols) * ROW + PAD
    parts = [
        f'<rect x="{x}" y="{y}" width="{W}" height="{h}" rx="6" fill="#ffffff" stroke="{LINE}"/>',
        f'<path d="M{x} {y + 26} h{W}" stroke="{LINE}"/>',
        f'<rect x="{x}" y="{y}" width="{W}" height="26" rx="6" fill="{HEAD}"/>',
        f'<path d="M{x} {y + 20} h{W}" stroke="{HEAD}"/>',
        f'<text x="{x + 12}" y="{y + 18}" font-family="Segoe UI, Arial" font-size="12.5" '
        f'font-weight="700" fill="{INK}">{name}</text>',
    ]
    for i, c in enumerate(cols):
        parts.append(
            f'<text x="{x + 12}" y="{y + 42 + i * ROW}" font-family="Consolas, monospace" '
            f'font-size="10.5" fill="{MUTED}">{c}</text>')
    return "\n".join(parts), h


def edge(x1, y1, x2, y2, label1="1", label2="N"):
    mid = (x1 + x2) / 2
    return (f'<path d="M{x1} {y1} H{mid} V{y2} H{x2}" fill="none" stroke="{ACCENT}" '
            f'stroke-width="1.4" opacity="0.85"/>'
            f'<circle cx="{x1}" cy="{y1}" r="3" fill="{ACCENT}"/>'
            f'<text x="{x1 + 6}" y="{y1 - 6}" font-family="Segoe UI" font-size="10" fill="{ACCENT}">{label1}</text>'
            f'<text x="{x2 - 14}" y="{y2 - 6}" font-family="Segoe UI" font-size="10" fill="{ACCENT}">{label2}</text>')


def erd():
    boxes, heights = [], {}
    for name, (x, y, cols) in TABLES.items():
        svg, h = box(name, x, y, cols)
        boxes.append(svg)
        heights[name] = (x, y, h)

    ux, uy, uh = heights["users"]
    rx, ry, rh = heights["rooms"]
    bx, by, bh = heights["bookings"]
    lx, ly, lh = heights["booking_logs"]
    cx, cy, ch = heights["course_schedules"]
    kx, ky, kh = heights["room_blackouts"]

    lines = [
        edge(ux + W, uy + 60, bx, by + 44, "1", "N"),
        edge(rx + W, ry + 60, bx, by + 78, "1", "N"),
        edge(rx + W, ry + 130, cx, cy + 60, "1", "N"),
        edge(rx + W, ry + 160, kx, ky + 60, "1", "N"),
        edge(bx + W, by + 200, lx, ly + 44, "1", "N"),
        edge(ux + W, uy + 110, lx, ly + 80, "1", "N"),
    ]

    note = (
        f'<text x="30" y="470" font-family="Segoe UI" font-size="11.5" fill="{MUTED}">'
        'Kunci anti-bentrok: EXCLUDE USING gist (room_id WITH =, '
        'tsrange(date + start_time, date + end_time) WITH &amp;&amp;) WHERE status = '
        '&#39;disetujui&#39;</text>'
    )

    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="950" height="500" viewBox="0 0 950 500">
<rect width="950" height="500" fill="#ffffff"/>
{chr(10).join(boxes)}
{chr(10).join(lines)}
{note}
</svg>'''


def arsitektur():
    def blok(x, y, w, h, judul, isi, fill="#ffffff"):
        out = [f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="7" fill="{fill}" stroke="{LINE}"/>',
               f'<text x="{x + 14}" y="{y + 21}" font-family="Segoe UI" font-size="12.5" '
               f'font-weight="700" fill="{INK}">{judul}</text>']
        for i, baris in enumerate(isi):
            out.append(f'<text x="{x + 14}" y="{y + 40 + i * 15}" font-family="Segoe UI" '
                       f'font-size="10.5" fill="{MUTED}">{baris}</text>')
        return "\n".join(out)

    def panah(x1, y1, x2, y2, teks=""):
        s = (f'<path d="M{x1} {y1} L{x2} {y2}" stroke="{ACCENT}" stroke-width="1.5" '
             f'marker-end="url(#a)"/>')
        if teks:
            s += (f'<text x="{(x1 + x2) / 2 + 6}" y="{(y1 + y2) / 2 - 6}" font-family="Segoe UI" '
                  f'font-size="10" fill="{ACCENT}">{teks}</text>')
        return s

    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="900" height="560" viewBox="0 0 900 560">
<defs><marker id="a" markerWidth="9" markerHeight="9" refX="7" refY="3.2" orient="auto">
<path d="M0 0 L7 3.2 L0 6.4 z" fill="{ACCENT}"/></marker></defs>
<rect width="900" height="560" fill="#ffffff"/>

{blok(30, 30, 230, 96, "Peramban", ["Pengunjung tanpa akun", "Mahasiswa, pengelola, admin", "HTTPS lewat reverse proxy"], "#f7f8fa")}

{blok(330, 30, 260, 150, "Lapisan HTTP (Laravel)", [
    "routes/web.php",
    "Middleware auth, gate peran",
    "BoardController, BookingController",
    "ManagerController, ScheduleImportController"], HEAD)}

{blok(660, 30, 210, 130, "Antarmuka", [
    "Blade, CSS di sumber",
    "Papan matriks dan daftar",
    "Formulir dengan pratinjau"], "#f7f8fa")}

{blok(330, 230, 260, 175, "Lapisan domain", [
    "AvailabilityService",
    "  slot 30 menit, rentang kosong",
    "BookingService",
    "  aturan, setujui, tolak, batal",
    "ScheduleImportService",
    "  impor per baris, laporan galat"])}

{blok(330, 445, 260, 90, "Model Eloquent", [
    "User, Room, CourseSchedule",
    "Booking, BookingLog, RoomBlackout"], "#f7f8fa")}

{blok(660, 230, 210, 175, "PostgreSQL 18", [
    "6 tabel relasional",
    "EXCLUDE USING gist",
    "  bookings_no_overlap",
    "  blackouts_no_overlap",
    "btree_gist"], HEAD)}

{blok(30, 230, 230, 120, "Berkas jadwal", [
    "CSV dari BAAK", "Unggah lewat /impor-jadwal", "Baris rusak dilaporkan"], "#f7f8fa")}

{panah(260, 78, 330, 78, "HTTP")}
{panah(590, 90, 660, 90)}
{panah(590, 300, 660, 300, "SQL")}
{panah(460, 405, 460, 445)}
{panah(260, 290, 330, 290, "CSV")}
</svg>'''


(OUT / "erd.svg").write_text(erd(), encoding="utf-8")
(OUT / "arsitektur.svg").write_text(arsitektur(), encoding="utf-8")
print("erd.svg dan arsitektur.svg ditulis di", OUT)