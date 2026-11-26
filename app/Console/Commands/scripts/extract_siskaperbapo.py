#!/usr/bin/env python3
"""
Ekstraktor Data Harga Komoditas Pangan & Pupuk SISKAPERBAPO Jawa Timur
Kabupaten Banyuwangi (Rata-rata Kabupaten + 5 Pasar Utama)
Mendukung checkpoint/resume via SQLite, ekspor CSV/XLSX, dan sinkronisasi incremental.
"""

import argparse
import csv
import datetime as dt
import http.client
import json
import os
import queue
import re
import sqlite3
import sys
import threading
import time
import urllib.parse
import zipfile
from xml.sax.saxutils import escape as xml_escape

HOST = "siskaperbapo.jatimprov.go.id"

SCOPES = [
    ("0", "", "Rata-rata Kabupaten Banyuwangi"),
    ("32", "32", "Pasar Banyuwangi"),
    ("33", "33", "Pasar Rogojampi"),
    ("34", "34", "Pasar Genteng I"),
    ("35", "35", "Pasar Jajag"),
    ("128", "128", "Pasar Blambangan"),
]

CATEGORIES = [
    ("01", "BERAS", "Padi & Palawija"),
    ("02", "GULA", "Bapokting Olahan"),
    ("03", "MINYAK GORENG", "Bapokting Olahan"),
    ("04", "DAGING", "Peternakan"),
    ("05", "TELUR AYAM", "Peternakan"),
    ("06", "SUSU", "Industri & Garam"),
    ("07", "JAGUNG PIPILAN KERING", "Padi & Palawija"),
    ("08", "GARAM BERYODIUM", "Industri & Garam"),
    ("09", "TEPUNG TERIGU", "Bapokting Olahan"),
    ("10", "KACANG KEDELAI", "Padi & Palawija"),
    ("11", "MIE INSTANT", "Industri & Garam"),
    ("12", "CABE", "Hortikultura"),
    ("13", "BAWANG", "Hortikultura"),
    ("14", "IKAN ASIN TERI", "Perikanan"),
    ("15", "KACANG HIJAU", "Padi & Palawija"),
    ("16", "KACANG TANAH", "Padi & Palawija"),
    ("17", "KETELA POHON", "Padi & Palawija"),
    ("18", "SAYUR MAYUR", "Hortikultura"),
    ("20", "IKAN SEGAR", "Perikanan"),
    ("28", "PUPUK", "Pupuk Non-Subsidi"),
]

HEADERS = {
    "User-Agent": "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
    "Accept-Language": "id-ID,id;q=0.9,en;q=0.8",
    "Connection": "keep-alive",
}


def parse_col_label(label: str):
    """Parse label kolom SISKAPERBAPO menjadi (nama_komoditas, satuan) yang bersih."""
    clean = re.sub(r"\s+", " ", label).strip()

    # Tangani pola seperti: 'Susu Bubuk ... / (400 gr/dos)', 'Susu Kental Manis ... (370 gr/kl)', 'Kol/kubis (kg)'
    m = re.match(r"^(.*?)\s*(?:/\s*)?\((\d+\s*(?:gr/dos|gr/kl)|kg|Kg|liter|buah|bungkus|ekor)\)\s*$", clean, re.I)
    if m:
        name = m.group(1).rstrip(" /").strip()
        unit = m.group(2).strip()
        if name.lower() == "kol/kubis":
            name = "Kol/Kubis"
        return name, unit

    if "/" in clean:
        parts = clean.rsplit("/", 1)
        name = parts[0].strip()
        unit = parts[1].strip().strip("()")
        if name.endswith("370 gr") or name.endswith("400 gr"):
            name, gr = name.rsplit(" ", 1)
            unit = f"{gr}/{unit}"
        name = name.rstrip(" /").strip()
        if name.lower() == "kol/kubis":
            name = "Kol/Kubis"
        return name, unit

    return clean, "kg"


def fetch_window(conn_holder, anchor_date: str, pasar_param: str, cat_code: str, retries: int = 4):
    qs = urllib.parse.urlencode({
        "tanggal": anchor_date,
        "kabkota": "banyuwangikab",
        "pasar": pasar_param,
        "bhnpokok": cat_code,
    })
    path = f"/harga/grafik?{qs}"

    for attempt in range(retries):
        try:
            conn = conn_holder.get("conn")
            if conn is None:
                conn = http.client.HTTPSConnection(HOST, timeout=20)
                conn_holder["conn"] = conn

            conn.request("GET", path, headers=HEADERS)
            resp = conn.getresponse()
            body = resp.read().decode("utf-8", errors="ignore")

            if resp.status == 200:
                m = re.search(r"jsonData\s*=\s*(\{.*?\});", body, re.S)
                if not m:
                    return []
                raw = re.sub(r",\s*([\]}])", r"\1", m.group(1))
                data = json.loads(raw)
                cols = data.get("cols", [])
                rows = data.get("rows", [])
                parsed_cols = [parse_col_label(c.get("label", "")) for c in cols[1:]]
                records = []
                for row in rows:
                    cells = row.get("c", [])
                    if not cells:
                        continue
                    tgl = cells[0].get("v")
                    if not tgl:
                        continue
                    for idx, (cname, unit) in enumerate(parsed_cols):
                        val = cells[idx + 1].get("v") if (idx + 1) < len(cells) else None
                        if val is not None:
                            try:
                                val = float(val)
                            except (TypeError, ValueError):
                                val = None
                        records.append((tgl, cname, unit, val))
                return records

            if resp.status in (429, 500, 502, 503, 504):
                conn.close()
                conn_holder["conn"] = None
                time.sleep(1.5 * (attempt + 1))
                continue

            # Other status
            conn.close()
            conn_holder["conn"] = None
            return None
        except Exception:
            if conn_holder.get("conn") is not None:
                try:
                    conn_holder["conn"].close()
                except Exception:
                    pass
                conn_holder["conn"] = None
            time.sleep(1.0 * (attempt + 1))
    return None


def init_db(db_path: str):
    os.makedirs(os.path.dirname(db_path), exist_ok=True)
    db = sqlite3.connect(db_path, timeout=60)
    db.execute("PRAGMA journal_mode=WAL;")
    db.execute("PRAGMA synchronous=NORMAL;")
    db.execute("""
        CREATE TABLE IF NOT EXISTS done_tasks (
            anchor_date TEXT NOT NULL,
            pasar_code TEXT NOT NULL,
            cat_code TEXT NOT NULL,
            PRIMARY KEY (anchor_date, pasar_code, cat_code)
        )
    """)
    db.execute("""
        CREATE TABLE IF NOT EXISTS prices (
            tanggal TEXT NOT NULL,
            pasar_code TEXT NOT NULL,
            pasar_nama TEXT NOT NULL,
            cat_code TEXT NOT NULL,
            cat_nama TEXT NOT NULL,
            kelompok TEXT NOT NULL,
            komoditas TEXT NOT NULL,
            satuan TEXT NOT NULL,
            harga REAL,
            PRIMARY KEY (tanggal, pasar_code, cat_code, komoditas)
        )
    """)
    db.commit()
    return db


def build_anchors(end_date: dt.date, start_date: dt.date):
    anchors = []
    cur = end_date
    while cur >= start_date:
        anchors.append(cur.strftime("%Y-%m-%d"))
        cur = cur - dt.timedelta(days=30)
    return anchors


def run_extraction(args):
    end_date = dt.date.fromisoformat(args.end_date)
    start_date = end_date - dt.timedelta(days=args.days)
    anchors = build_anchors(end_date, start_date)

    selected_cats = CATEGORIES
    if args.categories:
        wanted = {c.strip() for c in args.categories.split(",")}
        selected_cats = [c for c in CATEGORIES if c[0] in wanted]

    selected_scopes = SCOPES
    if args.scopes:
        wanted_s = {s.strip() for s in args.scopes.split(",")}
        selected_scopes = [s for s in SCOPES if s[0] in wanted_s]

    db = init_db(args.cache_db)
    done_set = set(db.execute("SELECT anchor_date, pasar_code, cat_code FROM done_tasks").fetchall())

    tasks = []
    for idx, anchor in enumerate(anchors):
        force_this = getattr(args, "refresh", False) and idx == 0
        for p_code, p_param, p_name in selected_scopes:
            for c_code, c_name, c_group in selected_cats:
                if force_this or (anchor, p_code, c_code) not in done_set:
                    tasks.append((anchor, p_code, p_param, p_name, c_code, c_name, c_group))

    total_all = len(anchors) * len(selected_scopes) * len(selected_cats)
    print(f"Periode target : {start_date} s/d {end_date} ({len(anchors)} jendela 30-hari)")
    print(f"Total tugas    : {total_all} | Sudah selesai: {total_all - len(tasks)} | Sisa: {len(tasks)}")
    sys.stdout.flush()

    if not tasks:
        print("Semua jendela sudah terunduh di cache.")
        return db, start_date, end_date

    task_q = queue.Queue()
    for t in tasks:
        task_q.put(t)

    result_q = queue.Queue()
    stop_event = threading.Event()
    failed_count = [0]
    done_count = [0]
    t_start = time.time()

    def worker():
        conn_holder = {"conn": None}
        while not stop_event.is_set():
            try:
                task = task_q.get_nowait()
            except queue.Empty:
                break
            anchor, p_code, p_param, p_name, c_code, c_name, c_group = task
            recs = fetch_window(conn_holder, anchor, p_param, c_code)
            result_q.put((task, recs))
            task_q.task_done()
        if conn_holder.get("conn"):
            try:
                conn_holder["conn"].close()
            except Exception:
                pass

    threads = [threading.Thread(target=worker, daemon=True) for _ in range(args.workers)]
    for th in threads:
        th.start()

    batch_prices = []
    batch_done = []
    total_todo = len(tasks)

    while done_count[0] < total_todo:
        try:
            task, recs = result_q.get(timeout=2.0)
        except queue.Empty:
            if not any(th.is_alive() for th in threads) and result_q.empty():
                break
            continue

        anchor, p_code, p_param, p_name, c_code, c_name, c_group = task
        done_count[0] += 1

        if recs is None:
            failed_count[0] += 1
        else:
            for tgl, cname, unit, val in recs:
                if start_date.isoformat() <= tgl <= end_date.isoformat():
                    batch_prices.append((tgl, p_code, p_name, c_code, c_name, c_group, cname, unit, val))
            batch_done.append((anchor, p_code, c_code))

        if len(batch_done) >= 100 or done_count[0] == total_todo:
            if batch_prices:
                db.executemany(
                    "INSERT OR REPLACE INTO prices VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    batch_prices,
                )
            if batch_done:
                db.executemany(
                    "INSERT OR IGNORE INTO done_tasks VALUES (?, ?, ?)",
                    batch_done,
                )
            db.commit()
            batch_prices.clear()
            batch_done.clear()

            elapsed = time.time() - t_start
            rate = done_count[0] / elapsed if elapsed > 0 else 0
            eta = (total_todo - done_count[0]) / rate if rate > 0 else 0
            print(
                f"Progress: {done_count[0]}/{total_todo} "
                f"({done_count[0]*100//total_todo}%) | "
                f"Speed: {rate:.1f} req/s | ETA: {eta:.0f}s | Gagal: {failed_count[0]}"
            )
            sys.stdout.flush()

    for th in threads:
        th.join(timeout=2)

    print(f"Ekstraksi selesai dalam {time.time() - t_start:.1f} detik. Gagal: {failed_count[0]}")
    return db, start_date, end_date


def write_minimal_xlsx(filepath: str, sheets: list):
    """
    Menulis file .xlsx multi-sheet menggunakan Python stdlib (tanpa openpyxl/pandas).
    sheets: list of (sheet_name, headers_list, rows_iterable)
    """
    def col_letter(idx: int) -> str:
        res = ""
        n = idx + 1
        while n > 0:
            n, rem = divmod(n - 1, 26)
            res = chr(65 + rem) + res
        return res

    with zipfile.ZipFile(filepath, "w", zipfile.ZIP_DEFLATED) as zf:
        # [Content_Types].xml
        overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ]
        for i in range(len(sheets)):
            overrides.append(
                f'<Override PartName="/xl/worksheets/sheet{i+1}.xml" '
                f'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            )
        ct_xml = (
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            '<Default Extension="xml" ContentType="application/xml"/>'
            + "".join(overrides)
            + "</Types>"
        )
        zf.writestr("[Content_Types].xml", ct_xml)

        # _rels/.rels
        zf.writestr(
            "_rels/.rels",
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            "</Relationships>",
        )

        # xl/_rels/workbook.xml.rels
        wb_rels = [
            '<Relationship Id="rIdStyle" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        ]
        wb_sheets = []
        for i, (sname, _, _) in enumerate(sheets):
            rid = f"rId{i+1}"
            wb_rels.append(
                f'<Relationship Id="{rid}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet{i+1}.xml"/>'
            )
            safe_name = xml_escape(sname[:31])
            wb_sheets.append(f'<sheet name="{safe_name}" sheetId="{i+1}" r:id="{rid}"/>')

        zf.writestr(
            "xl/_rels/workbook.xml.rels",
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            + "".join(wb_rels)
            + "</Relationships>",
        )

        zf.writestr(
            "xl/workbook.xml",
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            "<sheets>" + "".join(wb_sheets) + "</sheets></workbook>",
        )

        # Minimal styles (0 = normal, 1 = bold header)
        zf.writestr(
            "xl/styles.xml",
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            '<font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            '<fills count="2"><fill><patternFill patternType="none"/></fill>'
            '<fill><patternFill patternType="solid"><fgColor rgb="FFEAEFEA"/></patternFill></fill></fills>'
            '<borders count="1"><border/></borders>'
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            '<cellXfs count="2">'
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            '<xf numFmtId="0" fontId="1" fillId="1" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            "</cellXfs></styleSheet>",
        )

        for i, (sname, headers, rows) in enumerate(sheets):
            chunks = [
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
                '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>',
            ]
            # Header row
            r_cells = []
            for c_idx, h in enumerate(headers):
                ref = f"{col_letter(c_idx)}1"
                r_cells.append(f'<c r="{ref}" t="inlineStr" s="1"><is><t>{xml_escape(str(h))}</t></is></c>')
            chunks.append(f'<row r="1">{"".join(r_cells)}</row>')

            row_num = 2
            for row in rows:
                r_cells = []
                for c_idx, val in enumerate(row):
                    if val is None or val == "":
                        continue
                    ref = f"{col_letter(c_idx)}{row_num}"
                    if isinstance(val, (int, float)):
                        r_cells.append(f'<c r="{ref}"><v>{val}</v></c>')
                    else:
                        r_cells.append(f'<c r="{ref}" t="inlineStr"><is><t>{xml_escape(str(val))}</t></is></c>')
                chunks.append(f'<row r="{row_num}">{"".join(r_cells)}</row>')
                row_num += 1

            chunks.append("</sheetData></worksheet>")
            zf.writestr(f"xl/worksheets/sheet{i+1}.xml", "".join(chunks))


def export_outputs(db: sqlite3.Connection, export_dir: str, start_date: dt.date, end_date: dt.date):
    os.makedirs(export_dir, exist_ok=True)
    s_iso = start_date.isoformat()
    e_iso = end_date.isoformat()

    # 1. CSV Harian Lengkap (Semua pasar + Kab avg)
    csv_daily = os.path.join(export_dir, "siskaperbapo_banyuwangi_5tahun_harian.csv")
    cur = db.execute("""
        SELECT tanggal, substr(tanggal,1,4) AS tahun, substr(tanggal,6,2) AS bulan,
               pasar_code, pasar_nama, cat_code, cat_nama, kelompok, komoditas, satuan,
               CASE WHEN harga IS NULL THEN '' ELSE CAST(CAST(ROUND(harga) AS INTEGER) AS TEXT) END AS harga_rp
        FROM prices
        WHERE tanggal BETWEEN ? AND ?
        ORDER BY tanggal ASC, CAST(pasar_code AS INTEGER) ASC, cat_code ASC, komoditas ASC
    """, (s_iso, e_iso))
    with open(csv_daily, "w", newline="", encoding="utf-8-sig") as f:
        w = csv.writer(f)
        w.writerow(["tanggal", "tahun", "bulan", "pasar_kode", "pasar_nama", "kategori_kode", "kategori_nama", "kelompok", "komoditas", "satuan", "harga_rp"])
        w.writerows(cur)
    print(f"CSV Harian ditulis: {csv_daily}")

    # 2. CSV Harian Khusus Pupuk
    csv_pupuk = os.path.join(export_dir, "siskaperbapo_banyuwangi_pupuk_5tahun_harian.csv")
    cur_p = db.execute("""
        SELECT tanggal, substr(tanggal,1,4) AS tahun, substr(tanggal,6,2) AS bulan,
               pasar_code, pasar_nama, komoditas, satuan,
               CASE WHEN harga IS NULL THEN '' ELSE CAST(CAST(ROUND(harga) AS INTEGER) AS TEXT) END AS harga_rp
        FROM prices
        WHERE cat_code = '28' AND tanggal BETWEEN ? AND ?
        ORDER BY tanggal ASC, CAST(pasar_code AS INTEGER) ASC, komoditas ASC
    """, (s_iso, e_iso))
    with open(csv_pupuk, "w", newline="", encoding="utf-8-sig") as f:
        w = csv.writer(f)
        w.writerow(["tanggal", "tahun", "bulan", "pasar_kode", "pasar_nama", "komoditas", "satuan", "harga_rp"])
        w.writerows(cur_p)
    print(f"CSV Pupuk ditulis : {csv_pupuk}")

    # 3. CSV Bulanan (Rata-rata, Min, Max, Hari Tercatat)
    csv_monthly = os.path.join(export_dir, "siskaperbapo_banyuwangi_5tahun_bulanan.csv")
    monthly_rows = db.execute("""
        SELECT substr(tanggal,1,7) AS bulan, substr(tanggal,1,4) AS tahun,
               pasar_code, pasar_nama, cat_code, cat_nama, kelompok, komoditas, satuan,
               ROUND(AVG(harga), 2) AS avg_harga,
               ROUND(MIN(harga), 0) AS min_harga,
               ROUND(MAX(harga), 0) AS max_harga,
               COUNT(harga) AS hari_tercatat
        FROM prices
        WHERE harga IS NOT NULL AND harga > 0 AND tanggal BETWEEN ? AND ?
        GROUP BY substr(tanggal,1,7), pasar_code, cat_code, komoditas
        ORDER BY bulan ASC, CAST(pasar_code AS INTEGER) ASC, cat_code ASC, komoditas ASC
    """, (s_iso, e_iso)).fetchall()

    with open(csv_monthly, "w", newline="", encoding="utf-8-sig") as f:
        w = csv.writer(f)
        w.writerow(["bulan", "tahun", "pasar_kode", "pasar_nama", "kategori_kode", "kategori_nama", "kelompok", "komoditas", "satuan", "harga_rata_rp", "harga_min_rp", "harga_max_rp", "hari_tercatat"])
        w.writerows(monthly_rows)
    print(f"CSV Bulanan ditulis: {csv_monthly}")

    # 4. Multi-sheet XLSX Ringkasan & Tren (cepat dibuka di Excel)
    yearly_rows = db.execute("""
        SELECT substr(tanggal,1,4) AS tahun,
               pasar_nama, kelompok, cat_nama, komoditas, satuan,
               ROUND(AVG(harga), 0) AS avg_harga,
               ROUND(MIN(harga), 0) AS min_harga,
               ROUND(MAX(harga), 0) AS max_harga,
               COUNT(harga) AS hari_tercatat
        FROM prices
        WHERE harga IS NOT NULL AND harga > 0 AND tanggal BETWEEN ? AND ?
        GROUP BY substr(tanggal,1,4), pasar_code, cat_code, komoditas
        ORDER BY tahun ASC, CAST(pasar_code AS INTEGER) ASC, cat_code ASC, komoditas ASC
    """, (s_iso, e_iso)).fetchall()

    monthly_kab = [r for r in monthly_rows if r[2] == "0"]
    pupuk_daily = db.execute("""
        SELECT tanggal, pasar_nama, komoditas, satuan, ROUND(harga, 0)
        FROM prices
        WHERE cat_code = '28' AND harga IS NOT NULL AND harga > 0 AND tanggal BETWEEN ? AND ?
        ORDER BY tanggal ASC, CAST(pasar_code AS INTEGER) ASC, komoditas ASC
    """, (s_iso, e_iso)).fetchall()

    xlsx_path = os.path.join(export_dir, "siskaperbapo_banyuwangi_5tahun_ringkasan.xlsx")
    write_minimal_xlsx(xlsx_path, [
        (
            "Ringkasan_Tahunan",
            ["Tahun", "Pasar", "Kelompok", "Kategori", "Komoditas", "Satuan", "Rata_Rp", "Min_Rp", "Max_Rp", "Hari_Tercatat"],
            yearly_rows,
        ),
        (
            "Bulanan_Kabupaten",
            ["Bulan", "Tahun", "Pasar_Kode", "Pasar", "Kat_Kode", "Kategori", "Kelompok", "Komoditas", "Satuan", "Rata_Rp", "Min_Rp", "Max_Rp", "Hari_Tercatat"],
            monthly_kab,
        ),
        (
            "Bulanan_Semua_Pasar",
            ["Bulan", "Tahun", "Pasar_Kode", "Pasar", "Kat_Kode", "Kategori", "Kelompok", "Komoditas", "Satuan", "Rata_Rp", "Min_Rp", "Max_Rp", "Hari_Tercatat"],
            monthly_rows,
        ),
        (
            "Pupuk_Harian_5Tahun",
            ["Tanggal", "Pasar", "Komoditas", "Satuan", "Harga_Rp"],
            pupuk_daily,
        ),
    ])
    print(f"XLSX Ringkasan ditulis: {xlsx_path}")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--days", type=int, default=1826, help="Jumlah hari ke belakang (default 1826 = 5 tahun)")
    parser.add_argument("--end-date", default=dt.date.today().isoformat(), help="Tanggal akhir YYYY-MM-DD")
    parser.add_argument("--workers", type=int, default=8, help="Jumlah thread paralel")
    parser.add_argument("--categories", default="", help="Filter kode kategori dipisah koma, misal 28,01")
    parser.add_argument("--scopes", default="", help="Filter kode pasar dipisah koma, misal 0,32")
    parser.add_argument(
        "--cache-db",
        default="/Volumes/APPLE02/SINORMATANI/sinormatani/storage/app/siskaperbapo_cache.sqlite",
    )
    parser.add_argument(
        "--export-dir",
        default="/Volumes/APPLE02/SINORMATANI/DATA",
    )
    parser.add_argument("--export-only", action="store_true", help="Hanya ekspor ulang dari cache SQLite")
    parser.add_argument("--refresh", action="store_true", help="Paksa tarik ulang jendela terbaru meskipun sudah ada di cache")
    parser.add_argument("--no-export", action="store_true", help="Lewati penulisan ulang CSV/XLSX")
    args = parser.parse_args()

    end_date = dt.date.fromisoformat(args.end_date)
    start_date = end_date - dt.timedelta(days=args.days)

    if args.export_only:
        db = init_db(args.cache_db)
    else:
        db, start_date, end_date = run_extraction(args)

    if not args.no_export:
        bounds = db.execute("SELECT MIN(tanggal), MAX(tanggal) FROM prices").fetchone()
        exp_start = dt.date.fromisoformat(bounds[0]) if bounds and bounds[0] else start_date
        exp_end = dt.date.fromisoformat(bounds[1]) if bounds and bounds[1] else end_date
        export_outputs(db, args.export_dir, exp_start, exp_end)
    total_rows = db.execute("SELECT COUNT(*) FROM prices").fetchone()[0]
    non_null = db.execute("SELECT COUNT(*) FROM prices WHERE harga IS NOT NULL AND harga > 0").fetchone()[0]
    print(f"Total baris di cache: {total_rows:,} | Baris harga valid (>0): {non_null:,}")
    db.close()


if __name__ == "__main__":
    main()
