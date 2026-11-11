#!/usr/bin/env python3
import struct, os, sys, json, math, subprocess, time

# --- 1. KOORDINAT INVERSE WORLD CYLINDRICAL EQUAL AREA (ESRI:54034 / Snyder CEA) -> WGS84 ---
A_WGS84 = 6378137.0
F_WGS84 = 1.0 / 298.257223563
E2_WGS84 = 2.0 * F_WGS84 - F_WGS84 * F_WGS84
E_WGS84 = math.sqrt(E2_WGS84)

def q_func(phi):
    sin_p = math.sin(phi)
    # Snyder equation 3-12 for authalic latitude
    return (1.0 - E2_WGS84) * (sin_p / (1.0 - E2_WGS84 * sin_p**2) - (1.0 / (2.0 * E_WGS84)) * math.log((1.0 - E_WGS84 * sin_p) / (1.0 + E_WGS84 * sin_p)))

QP_WGS84 = q_func(math.pi / 2.0)

def inverse_cea(x, y):
    lon_deg = math.degrees(x / A_WGS84)
    q = (2.0 * y) / A_WGS84
    sin_beta = max(-1.0, min(1.0, q / QP_WGS84))
    phi = math.asin(sin_beta)
    for _ in range(5):
        sin_p = math.sin(phi)
        cos_p = math.cos(phi)
        den = (1.0 - E2_WGS84 * sin_p**2)
        q_cur = q_func(phi)
        dq_dphi = 2.0 * (1.0 - E2_WGS84) * cos_p / (den**2)
        diff = (q - q_cur) / dq_dphi
        phi += diff
        if abs(diff) < 1e-11:
            break
    lat_deg = math.degrees(phi)
    return round(lon_deg, 7), round(lat_deg, 7)

# --- 2. GEOMETRY HELPERS ---
def signed_area(ring):
    n = len(ring)
    if n < 3: return 0.0
    area = 0.0
    for i in range(n):
        x1, y1 = ring[i][0], ring[i][1]
        x2, y2 = ring[(i + 1) % n][0], ring[(i + 1) % n][1]
        area += (x1 * y2 - x2 * y1)
    return area / 2.0

def point_in_ring(pt, ring):
    x, y = pt[0], pt[1]
    inside = False
    n = len(ring)
    for i in range(n):
        x1, y1 = ring[i][0], ring[i][1]
        x2, y2 = ring[(i + 1) % n][0], ring[(i + 1) % n][1]
        if ((y1 > y) != (y2 > y)) and (x < (x2 - x1) * (y - y1) / (y2 - y1 + 1e-12) + x1):
            inside = not inside
    return inside

def point_in_geojson_polygon(pt, geo):
    gtype = geo.get('type')
    coords = geo.get('coordinates', [])
    if gtype == 'Polygon':
        if not coords or not point_in_ring(pt, coords[0]):
            return False
        for hole in coords[1:]:
            if point_in_ring(pt, hole):
                return False
        return True
    elif gtype == 'MultiPolygon':
        for poly in coords:
            if not poly or not point_in_ring(pt, poly[0]):
                continue
            in_hole = False
            for hole in poly[1:]:
                if point_in_ring(pt, hole):
                    in_hole = True
                    break
            if not in_hole:
                return True
        return False
    return False

def rings_to_geometry(rings):
    if not rings: return None
    exteriors = []
    interiors = []
    for r in rings:
        if r[0] != r[-1]:
            r.append(r[0])
        if len(r) < 4:
            continue
        sa = signed_area(r)
        if sa < 0:
            exteriors.append(r)
        else:
            interiors.append(r)
            
    if not exteriors:
        exteriors = interiors
        interiors = []
        
    polygons = []
    for ext in exteriors:
        poly_rings = [ext]
        for hole in list(interiors):
            if point_in_ring(hole[0], ext):
                poly_rings.append(hole)
        polygons.append(poly_rings)
        
    if not polygons:
        return None
    if len(polygons) == 1:
        return {'type': 'Polygon', 'coordinates': polygons[0]}
    else:
        return {'type': 'MultiPolygon', 'coordinates': polygons}

# --- 3. DATABASE CONNECTION & SUBDISTRICT BOUNDARIES LOADING ---
def get_mysql_cmd():
    return [
        '/Users/Shared/DBngin/mariadb/10.11.6_arm/bin/mysql',
        '-h', '127.0.0.1', '-P', '3306', '-u', 'root', 'isumcclp_sinorma'
    ]

def load_subdistrict_boundaries():
    print("[1/4] Memuat 245 batas administrasi desa/kecamatan Banyuwangi...")
    mysql_cmd = get_mysql_cmd() + [
        '-N', '-B', '-e',
        'SELECT subdistrict_id, district_name, village_name, geojson FROM subdistrict_boundaries;'
    ]
    out = subprocess.check_output(mysql_cmd).decode('utf-8', errors='ignore').strip()
    
    subdistricts = []
    for line in out.split('\n'):
        parts = line.split('\t')
        if len(parts) < 4: continue
        sub_id = int(parts[0]) if parts[0].isdigit() else None
        dist_name = parts[1].strip()
        vill_name = parts[2].strip()
        try:
            geo = json.loads(parts[3])
        except:
            continue
            
        coords = geo.get('coordinates', [])
        gtype = geo.get('type', '')
        pts = []
        if gtype == 'Polygon':
            for ring in coords: pts.extend(ring)
        elif gtype == 'MultiPolygon':
            for poly in coords:
                for ring in poly: pts.extend(ring)
                
        if not pts: continue
        lons = [p[0] for p in pts]
        lats = [p[1] for p in pts]
        min_x, max_x = min(lons), max(lons)
        min_y, max_y = min(lats), max(lats)
        cx = sum(lons) / len(lons)
        cy = sum(lats) / len(lats)
        
        subdistricts.append({
            'id': sub_id,
            'district': dist_name,
            'village': vill_name,
            'bbox': (min_x, min_y, max_x, max_y),
            'centroid': (cx, cy),
            'geo': geo
        })
    print(f"      -> Berhasil memuat {len(subdistricts)} batas desa untuk spatial-join.")
    return subdistricts

def match_subdistrict(cx, cy, subdistricts):
    # 1. Bounding box candidate filtering
    candidates = []
    for s in subdistricts:
        bx1, by1, bx2, by2 = s['bbox']
        if bx1 <= cx <= bx2 and by1 <= cy <= by2:
            candidates.append(s)
            
    # 2. Point-in-polygon test
    pt = [cx, cy]
    for cand in candidates:
        if point_in_geojson_polygon(pt, cand['geo']):
            return cand['id'], cand['district'], cand['village']
            
    # 3. Fallback: Jarak terdekat ke centroid
    best_dist = float('inf')
    best_match = None
    target_pool = candidates if candidates else subdistricts
    for s in target_pool:
        scx, scy = s['centroid']
        d2 = (cx - scx)**2 + (cy - scy)**2
        if d2 < best_dist:
            best_dist = d2
            best_match = s
            
    if best_match:
        return best_match['id'], best_match['district'], best_match['village']
    return None, None, None

# --- 4. MAIN IMPORT PROCESS ---
def main():
    shp_path = sys.argv[1] if len(sys.argv) > 1 else '/Volumes/APPLE02/SINORMATANI/DATA/shp LP2B Banyuwangi 2026 juli 26/LP2B_KAB_BANYUWANGI_JULI_2026.shp'
    dbf_path = sys.argv[2] if len(sys.argv) > 2 else '/Volumes/APPLE02/SINORMATANI/DATA/shp LP2B Banyuwangi 2026 juli 26/LP2B_KAB_BANYUWANGI_JULI_2026.dbf'
    
    if not os.path.exists(shp_path) or not os.path.exists(dbf_path):
        print(f"File SHP atau DBF tidak ditemukan di {shp_path}")
        sys.exit(1)
        
    start_time = time.time()
    subdistricts = load_subdistrict_boundaries()
    
    # 1. Baca DBF
    print("[2/4] Membaca tabel atribut DBF...")
    dbf_records = []
    with open(dbf_path, 'rb') as f:
        buf = f.read(32)
        num_records = struct.unpack('<I', buf[4:8])[0]
        header_len = struct.unpack('<H', buf[8:10])[0]
        record_len = struct.unpack('<H', buf[10:12])[0]
        num_fields = (header_len - 33) // 32
        fields = []
        f.seek(32)
        for i in range(num_fields):
            fbuf = f.read(32)
            name = fbuf[0:11].replace(b'\x00', b'').strip().decode('ascii', errors='ignore')
            flen = fbuf[16]
            fields.append((name, flen))
            
        f.seek(header_len)
        for r in range(num_records):
            row_buf = f.read(record_len)
            if len(row_buf) < record_len: break
            pos = 1
            row = {}
            for name, flen in fields:
                val = row_buf[pos:pos+flen].strip().decode('utf-8', errors='ignore')
                row[name] = val
                pos += flen
            dbf_records.append(row)
    print(f"      -> Total data atribut DBF: {len(dbf_records)} record.")

    # 2. Siapkan Tabel MySQL
    print("[3/4] Menyiapkan tabel `LP2B_2026` di database lokal `isumcclp_sinorma`...")
    mysql_cmd = get_mysql_cmd()
    init_sql = """
    CREATE TABLE IF NOT EXISTS `lp2b_2026` (
      `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      `subdistrict_id` bigint(20) unsigned DEFAULT NULL,
      `district_name` varchar(255) DEFAULT NULL,
      `village_name` varchar(255) DEFAULT NULL,
      `lbs` varchar(50) DEFAULT NULL,
      `lp2b` varchar(50) DEFAULT NULL,
      `luas` double DEFAULT NULL,
      `geojson` longtext NOT NULL,
      `created_at` timestamp NULL DEFAULT current_timestamp(),
      `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`id`),
      KEY `idx_lp2b_district_name` (`district_name`),
      KEY `idx_lp2b_subdistrict_id` (`subdistrict_id`),
      KEY `idx_lp2b_status` (`lp2b`),
      KEY `idx_lp2b_lbs` (`lbs`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    TRUNCATE TABLE `lp2b_2026`;
    """
    p_init = subprocess.Popen(mysql_cmd, stdin=subprocess.PIPE)
    p_init.communicate(input=init_sql.encode('utf-8'))
    
    # 3. Baca SHP dan Eksekusi Batch Insert ke MySQL
    print("[4/4] Mengonversi geometri CEA -> WGS84, spatial-join batas desa, dan insert ke MySQL...")
    
    # Buka proses pipa langsung ke MySQL client
    mysql_proc = subprocess.Popen(
        mysql_cmd + ['--max_allowed_packet=512M'],
        stdin=subprocess.PIPE,
        bufsize=1048576
    )
    
    batch = []
    batch_size = 500
    total_inserted = 0
    total_luas = 0.0
    
    with open(shp_path, 'rb') as f:
        f.seek(100)
        rec_idx = 0
        while True:
            head = f.read(8)
            if len(head) < 8: break
            rec_num, content_len = struct.unpack('>ii', head)
            content = f.read(content_len * 2)
            if len(content) < content_len * 2: break
            stype, = struct.unpack('<i', content[0:4])
            if stype == 0:
                rec_idx += 1
                continue
                
            num_parts, num_points = struct.unpack('<2i', content[36:44])
            parts = list(struct.unpack(f'<{num_parts}i', content[44:44 + num_parts*4]))
            parts.append(num_points)
            pts_offset = 44 + num_parts * 4
            all_pts = []
            
            # Konversi semua titik dari CEA ke WGS84
            sum_x = 0.0
            sum_y = 0.0
            for i in range(num_points):
                x, y = struct.unpack('<2d', content[pts_offset + i*16:pts_offset + (i+1)*16])
                lon, lat = inverse_cea(x, y)
                all_pts.append([lon, lat])
                sum_x += lon
                sum_y += lat
                
            cx = sum_x / num_points
            cy = sum_y / num_points
            
            rings = [all_pts[parts[p]:parts[p+1]] for p in range(num_parts)]
            geom = rings_to_geometry(rings)
            props = dbf_records[rec_idx] if rec_idx < len(dbf_records) else {}
            rec_idx += 1
            
            if not geom:
                continue
                
            sub_id, dist_name, vill_name = match_subdistrict(cx, cy, subdistricts)
            lbs_val = props.get('LBS', '').strip()
            lp2b_val = props.get('LP2B', '').strip()
            try:
                luas_val = float(props.get('LUAS_Ha', 0.0))
            except:
                luas_val = 0.0
                
            total_luas += luas_val
            geo_json_str = json.dumps(geom)
            
            # Escape string untuk SQL
            def esc(s):
                if s is None: return "NULL"
                return "'" + str(s).replace("\\", "\\\\").replace("'", "\\'") + "'"
                
            sub_id_sql = str(sub_id) if sub_id else "NULL"
            
            val_tuple = f"({sub_id_sql}, {esc(dist_name)}, {esc(vill_name)}, {esc(lbs_val)}, {esc(lp2b_val)}, {luas_val}, {esc(geo_json_str)})"
            batch.append(val_tuple)
            
            if len(batch) >= batch_size:
                insert_sql = "INSERT INTO `lp2b_2026` (`subdistrict_id`, `district_name`, `village_name`, `lbs`, `lp2b`, `luas`, `geojson`) VALUES\n" + ",\n".join(batch) + ";\n"
                mysql_proc.stdin.write(insert_sql.encode('utf-8'))
                total_inserted += len(batch)
                batch = []
                print(f"      -> Terimpor {total_inserted:,} / {len(dbf_records):,} poligon...", end='\r')
                
        if batch:
            insert_sql = "INSERT INTO `lp2b_2026` (`subdistrict_id`, `district_name`, `village_name`, `lbs`, `lp2b`, `luas`, `geojson`) VALUES\n" + ",\n".join(batch) + ";\n"
            mysql_proc.stdin.write(insert_sql.encode('utf-8'))
            total_inserted += len(batch)
            batch = []
            
    mysql_proc.stdin.close()
    mysql_proc.wait()
    
    elapsed = time.time() - start_time
    print(f"\n[SELESAI] Sukses mengimpor {total_inserted:,} poligon LP2B ke tabel `LP2B_2026`!")
    print(f"          Total Luas LP2B: {total_luas:,.2f} Hektar")
    print(f"          Waktu eksekusi: {elapsed:.1f} detik")

if __name__ == '__main__':
    main()
