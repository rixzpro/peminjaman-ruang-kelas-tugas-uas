#!/usr/bin/env python3
"""Selaraskan seluruh dokumen dan kode dengan jam layanan 08.00-18.00 (20 slot).

Dijalankan sekali setelah jam operasional diubah dari 06.00-22.00. Aman diulang:
penggantian hanya terjadi bila pola lama masih ada.
"""
import pathlib

ROOT = pathlib.Path("/home/ubuntu/ruang-kelas")
GANTI = [
    ("06.00-22.00", "08.00-18.00"),
    ("06:00-22:00", "08:00-18:00"),
    ("06.00-22.00 (32 slot)", "08.00-18.00 (20 slot)"),
    ("32 slot 30 menit", "20 slot 30 menit"),
    ("15 ruang kali 32 slot", "15 ruang kali 20 slot"),
    ("15 ruang x 32 slot", "15 ruang x 20 slot"),
    ("32 slot", "20 slot"),
    ("mendapat_32_slot", "mendapat_20_slot"),
]

BERKAS = [
    "README.md", "DESIGN.md",
    "docs/proposal-1-halaman.md", "docs/proposal-1-halaman.html",
    "docs/laporan-kelompok.html", "docs/laporan-antarmuka.html",
    "docs/TEST-RESULTS.md", "docs/logbook.md", "docs/QA-REPORT.md",
    "app/Services/AvailabilityService.php",
]

total = 0
for rel in BERKAS:
    p = ROOT / rel
    if not p.exists():
        print("lewat:", rel)
        continue
    teks = p.read_text(encoding="utf-8")
    asli = teks
    for lama, baru in GANTI:
        teks = teks.replace(lama, baru)
    if teks != asli:
        p.write_text(teks, encoding="utf-8")
        n = sum(asli.count(l) for l, _ in GANTI)
        total += n
        print(f"diperbarui: {rel} ({n} penggantian)")
    else:
        print("tidak berubah:", rel)

print("total penggantian:", total)