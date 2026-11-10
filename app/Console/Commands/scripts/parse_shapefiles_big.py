import struct, os, sys, json, math

def signed_area(ring):
    n = len(ring)
    if n < 3: return 0.0
    area = 0.0
    for i in range(n):
        x1, y1 = ring[i]
        x2, y2 = ring[(i + 1) % n]
        area += (x1 * y2 - x2 * y1)
    return area / 2.0

def point_in_ring(pt, ring):
    x, y = pt
    inside = False
    n = len(ring)
    for i in range(n):
        x1, y1 = ring[i]
        x2, y2 = ring[(i + 1) % n]
        if ((y1 > y) != (y2 > y)) and (x < (x2 - x1) * (y - y1) / (y2 - y1 + 1e-12) + x1):
            inside = not inside
    return inside

def rings_to_geometry(rings):
    if not rings: return None
    exteriors = []
    interiors = []
    for r in rings:
        # Pastikan ring tertutup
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

def parse_dataset(shp_path, dbf_path, kategori, label, warna_hex, keterangan):
    if not os.path.exists(shp_path) or not os.path.exists(dbf_path):
        return []
        
    dbf_records = []
    with open(dbf_path, 'rb') as f:
        buf = f.read()
        num_records = struct.unpack('<I', buf[4:8])[0]
        header_len = struct.unpack('<H', buf[8:10])[0]
        record_len = struct.unpack('<H', buf[10:12])[0]
        num_fields = (header_len - 33) // 32
        fields = []
        for i in range(num_fields):
            off = 32 + i * 32
            name = buf[off:off+11].replace(b'\x00', b'').strip().decode('ascii', errors='ignore')
            flen = buf[off+16]
            fields.append((name, flen))
            
        for r in range(num_records):
            rec_off = header_len + r * record_len
            pos = rec_off + 1
            row = {}
            for name, flen in fields:
                val = buf[pos:pos+flen].strip().decode('utf-8', errors='ignore')
                row[name] = val
                pos += flen
            dbf_records.append(row)
            
    items = []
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
            for i in range(num_points):
                x, y = struct.unpack('<2d', content[pts_offset + i*16:pts_offset + (i+1)*16])
                all_pts.append([round(x, 7), round(y, 7)])
                
            rings = [all_pts[parts[p]:parts[p+1]] for p in range(num_parts)]
            geom = rings_to_geometry(rings)
            props = dbf_records[rec_idx] if rec_idx < len(dbf_records) else {}
            
            if geom:
                items.append({
                    'kategori': kategori,
                    'nama': label,
                    'fcode': props.get('FCODE', ''),
                    'remark': props.get('REMARK', ''),
                    'warna_hex': warna_hex,
                    'sumber': 'Badan Informasi Geospasial (BIG) RBI 1:25.000',
                    'keterangan': keterangan,
                    'properties': props,
                    'geometry': geom
                })
            rec_idx += 1
    return items

def main():
    base_dir = sys.argv[1] if len(sys.argv) > 1 else r'D:\laragon\OTHER\database\Banyuwangi_Jawa Timur_25K_LapakGIS'
    out_file = sys.argv[2] if len(sys.argv) > 2 else r'tutupan_lahan_big.json'

    print(f"Reading shapefiles from: {base_dir}")
    
    datasets = [
        ('PERKEBUNAN_AR_25K', 'perkebunan', '[BIG] Lahan Perkebunan', '#7F9C66', 
         'Kawasan budidaya tanaman perkebunan monokultur/tahunan (kopi, kelapa, kakao, karet, tebu) hasil interpretasi citra satelit resolusi tinggi BIG.'),
        ('LADANG_AR_25K', 'ladang', '[BIG] Lahan Ladang / Tegalan', '#D4A373', 
         'Lahan kering pertanian tanaman pangan dan hortikultura semusim (jagung, ubi kayu, palawija, cabai) tanpa pematang genangan air.'),
        ('TANAMANCAMPUR_AR_25K', 'tanaman_campur', '[BIG] Lahan Kebun Campuran', '#A7C957', 
         'Kawasan pertanaman campuran heterogen (pekarangan, buah-buahan, tanaman obat) di zona transisi pemukiman dan batas kawasan budidaya.')
    ]
    
    all_features = []
    for shp_name, kat, label, color, ket in datasets:
        shp_p = os.path.join(base_dir, f"{shp_name}.shp")
        dbf_p = os.path.join(base_dir, f"{shp_name}.dbf")
        items = parse_dataset(shp_p, dbf_p, kat, label, color, ket)
        print(f"Loaded {len(items)} features for {shp_name}")
        all_features.extend(items)
        
    print(f"Writing {len(all_features)} features to {out_file}...")
    with open(out_file, 'w', encoding='utf-8') as f:
        json.dump(all_features, f)
    print("Done!")

if __name__ == '__main__':
    main()
