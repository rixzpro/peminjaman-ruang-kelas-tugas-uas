#!/usr/bin/env python3
"""Crawl HTTP semua rute untuk setiap peran, catat status dan galat server.

Tanpa peramban: ini lapisan pertama. Yang dicari: 500, halaman galat Laravel,
redirect yang salah, dan aksi yang tidak mengubah keadaan.
"""
import http.cookiejar
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE = "http://127.0.0.1:8085"
hasil = []


def sesi():
    cj = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))


def ambil(op, path, data=None, json_mode=False):
    url = BASE + path
    body = urllib.parse.urlencode(data).encode() if data else None
    req = urllib.request.Request(url, data=body, method="POST" if data else "GET")
    if data:
        req.add_header("Content-Type", "application/x-www-form-urlencoded")
    if json_mode:
        req.add_header("Accept", "application/json")
    try:
        with op.open(req, timeout=30) as r:
            raw = r.read().decode("utf-8", "ignore")
            return r.status, raw, r.geturl()
    except urllib.error.HTTPError as e:
        raw = e.read().decode("utf-8", "ignore")
        return e.code, raw, url
    except Exception as exc:                                  # noqa: BLE001
        return 0, str(exc), url


def token(html):
    m = re.search(r'name="_token"\s+value="([^"]+)"', html)
    return m.group(1) if m else None


def cek(label, status, raw, url, harap=200):
    galat = ""
    if status >= 500:
        galat = "SERVER ERROR"
    elif "Whoops" in raw or "SQLSTATE" in raw or "Stack trace" in raw:
        galat = "halaman galat Laravel"
    elif status != harap:
        galat = f"status {status}, harap {harap}"

    hasil.append({"cek": label, "status": status, "url": url.replace(BASE, ""), "galat": galat})
    tanda = "OK " if not galat else "!! "
    print(f"{tanda}{label:42s} {status:3d}  {url.replace(BASE, '')[:44]:44s} {galat}")


print("== TAMU ==")
g = sesi()
for path in ("/", "/papan", "/masuk", "/?tanggal=2026-12-24"):
    s, raw, u = ambil(g, path)
    cek("tamu " + path, s, raw, u)

for path in ("/peminjaman", "/kelola", "/impor-jadwal"):
    s, raw, u = ambil(g, path)
    # urllib mengikuti redirect, jadi hasil akhirnya halaman /masuk (200).
    # Yang diuji: tamu TIDAK pernah melihat halaman terlarang itu.
    sampai_masuk = u.rstrip("/").endswith("/masuk")
    cek("tamu " + path + " dialihkan ke masuk", 302 if sampai_masuk else s, raw, u, harap=302)

s, raw, u = ambil(g, "/ketersediaan?ruang=1&tanggal=2026-12-23", json_mode=True)
ok_json = False
try:
    d = json.loads(raw)
    ok_json = "slots" in d and len(d["slots"]) == 32
except Exception:                                             # noqa: BLE001
    pass
hasil.append({"cek": "tamu ketersediaan json", "status": s, "url": "/ketersediaan",
              "galat": "" if ok_json else "JSON tidak sesuai"})
print(("OK " if ok_json else "!! ") + "tamu ketersediaan json" + f" {s} slots32={ok_json}")

print("\n== MAHASISWA ==")
m = sesi()
s, raw, _ = ambil(m, "/masuk")
t = token(raw)
s, raw, u = ambil(m, "/masuk", {"_token": t, "email": "mahasiswa@kampus.test", "password": "password"})
cek("login mahasiswa", s, raw, u, harap=200)

s, raw, u = ambil(m, "/peminjaman")
t = token(raw or "")
cek("mahasiswa /peminjaman", s, raw, u)

# tanggal acak 20-40 hari ke depan supaya uji bisa dijalankan berulang
import random
from datetime import date, timedelta
_hari = (date.today() + timedelta(days=random.randint(20, 40))).isoformat()

# ajukan peminjaman
s, raw, u = ambil(m, "/peminjaman", {"_token": t, "room_id": "1", "date": _hari,
                                     "start_time": "13:00", "end_time": "15:00",
                                     "activity_type": "rapat",
                                     "purpose": "QA otomatis: uji alur pengajuan"})
punya_alert = "Pengajuan terkirim" in raw
hasil.append({"cek": "ajukan peminjaman", "status": s, "url": u.replace(BASE, ""),
              "galat": "" if punya_alert else "tidak ada konfirmasi"})
print(("OK " if punya_alert else "!! ") + f"ajukan peminjaman {s} konfirmasi={punya_alert}")

# cek bentrok: ajukan lagi slot sama, harus ditolak
t2 = token(raw or "")
s, raw, u = ambil(m, "/peminjaman", {"_token": t2, "room_id": "1", "date": _hari,
                                     "start_time": "14:00", "end_time": "16:00",
                                     "activity_type": "rapat",
                                     "purpose": "QA otomatis: uji bentrok"})
ditolak = "sudah terpakai" in raw
hasil.append({"cek": "tolak bentrok", "status": s, "url": u.replace(BASE, ""),
              "galat": "" if ditolak else "bentrok tidak dilaporkan"})
print(("OK " if ditolak else "!! ") + f"tolak bentrok {s} pesan={ditolak}")

# validasi: durasi 6 jam
t3 = token(raw or "")
s, raw, u = ambil(m, "/peminjaman", {"_token": t3, "room_id": "1", "date": "2026-12-27",
                                     "start_time": "08:00", "end_time": "14:00",
                                     "purpose": "QA otomatis: durasi terlalu panjang"})
tolak_durasi = "maksimal 4 jam" in raw
hasil.append({"cek": "tolak durasi >4 jam", "status": s, "url": u.replace(BASE, ""),
              "galat": "" if tolak_durasi else "durasi 6 jam lolos"})
print(("OK " if tolak_durasi else "!! ") + f"tolak durasi {s} pesan={tolak_durasi}")

s, raw, u = ambil(m, "/kelola")
cek("mahasiswa /kelola (harus 403)", s, raw, u, harap=403)
s, raw, u = ambil(m, "/impor-jadwal")
cek("mahasiswa /impor-jadwal (harus 403)", s, raw, u, harap=403)

print("\n== PENGELOLA ==")
p = sesi()
s, raw, _ = ambil(p, "/masuk")
t = token(raw)
s, raw, u = ambil(p, "/masuk", {"_token": t, "email": "pengelola@kampus.test", "password": "password"})
cek("login pengelola", s, raw, u, harap=200)
s, raw, u = ambil(p, "/kelola")
t = token(raw or "")
cek("pengelola /kelola", s, raw, u)
ada_pengajuan = "QA otomatis" in raw
print(("OK " if ada_pengajuan else "!! ") + f"pengajuan tampil di kelola={ada_pengajuan}")

print("\n== ADMIN ==")
a = sesi()
s, raw, _ = ambil(a, "/masuk")
t = token(raw)
s, raw, u = ambil(a, "/masuk", {"_token": t, "email": "admin@kampus.test", "password": "password"})
cek("login admin", s, raw, u, harap=200)
s, raw, u = ambil(a, "/impor-jadwal")
cek("admin /impor-jadwal", s, raw, u)

print("\n== RINGKASAN ==")
gagal = [h for h in hasil if h["galat"]]
print(f"{len(hasil)} cek, {len(gagal)} bermasalah")
for h in gagal:
    print("  !!", h["cek"], "|", h["status"], "|", h["galat"])

open("/tmp/qa_http.json", "w").write(json.dumps(hasil, indent=1))
sys.exit(0 if not gagal else 1)