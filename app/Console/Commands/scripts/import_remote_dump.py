#!/usr/bin/env python3
import os, sys, time, gzip, subprocess

dump_path = sys.argv[1] if len(sys.argv) > 1 else '/Volumes/APPLE02/SINORMATANI/isumcclp_sinorma_full.sql.gz'
mysql_bin = '/opt/homebrew/Cellar/mariadb@10.11/10.11.19_1/bin/mariadb'

if not os.path.exists(dump_path):
    print(f"Berkas dump tidak ditemukan di: {dump_path}")
    sys.exit(1)

print(f"[1/3] Menyiapkan database lokal `isumcclp_sinorma`...")
subprocess.run([
    mysql_bin, '-h', '127.0.0.1', '-P', '3306', '-u', 'root', '-proot',
    '-e', 'DROP DATABASE IF EXISTS isumcclp_sinorma; CREATE DATABASE isumcclp_sinorma CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
], check=True)

# Pastikan user isumcclp_sinorma ada agar view definer tidak error
subprocess.run([
    mysql_bin, '-h', '127.0.0.1', '-P', '3306', '-u', 'root', '-proot',
    '-e', "CREATE USER IF NOT EXISTS 'isumcclp_sinorma'@'localhost' IDENTIFIED BY 'gwL]q-mypPysKi}='; GRANT ALL PRIVILEGES ON isumcclp_sinorma.* TO 'isumcclp_sinorma'@'localhost'; FLUSH PRIVILEGES;"
], check=True)

print(f"[2/3] Mengalirkan data dump ke MariaDB lokal (binary-safe stream)...")
start_time = time.time()

mysql_cmd = [
    mysql_bin, '-h', '127.0.0.1', '-P', '3306', '-u', 'root', '-proot',
    '--max_allowed_packet=512M', 'isumcclp_sinorma'
]

proc = subprocess.Popen(mysql_cmd, stdin=subprocess.PIPE, bufsize=1048576)

skip_temp_view = False
skip_final_view = False
line_count = 0

with gzip.open(dump_path, 'rb') as gz:
    for line in gz:
        line_count += 1
        if line_count == 1 and b'enable the sandbox mode' in line:
            continue
            
        # Lewati blok temporary view LP2B_2026 (penyebab bentrok case-insensitive di Mac)
        if b'Temporary table structure for view `LP2B_2026`' in line:
            skip_temp_view = True
            continue
        if skip_temp_view and b'Table structure for table `agroklimat_forecasts`' in line:
            skip_temp_view = False
            
        if skip_temp_view:
            continue

        # Lewati blok final view structure LP2B_2026 (karena lp2b_2026 sudah ada sebagai tabel fisik)
        if b'Final view structure for view `LP2B_2026`' in line:
            skip_final_view = True
            continue
        if skip_final_view and b'SET TIME_ZONE=@OLD_TIME_ZONE' in line:
            skip_final_view = False
            proc.stdin.write(line)
            continue
        if skip_final_view:
            continue
            
        # Sebelum create table lp2b_2026, pastikan view lama tidak tersisa
        if b'DROP TABLE IF EXISTS `lp2b_2026`;' in line:
            proc.stdin.write(b"DROP VIEW IF EXISTS `LP2B_2026`; DROP VIEW IF EXISTS `lp2b_2026`; DROP TABLE IF EXISTS `lp2b_2026`;\n")
            continue
            
        proc.stdin.write(line)

proc.stdin.close()
ret = proc.wait()

if ret != 0:
    print(f"\n[ERROR] Proses import gagal dengan kode keluar: {ret}")
    sys.exit(ret)

elapsed = time.time() - start_time
print(f"[3/3] Import selesai dalam {elapsed:.1f} detik!")
