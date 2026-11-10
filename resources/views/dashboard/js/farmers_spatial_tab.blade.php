<script>
(function () {
    'use strict';

    $(function () {
        if ($('#farmer-spatial-map').length === 0) return;

        const API_BASE = (typeof BASE_URL !== 'undefined' ? BASE_URL : window.location.origin);
        const TOKEN = (typeof getAuthorization === 'function' ? getAuthorization() : 'Bearer ' + (Cookies.get("sinorma-access-token") || ''));

        let fmap = null, choroplethLayer = null, markerCluster = null, loadDataTimeout = null;

        const SUBSEKTOR_COLOR = {
            'TANAMAN PANGAN': '#10B981',
            'HORTIKULTURA':   '#F59E0B',
            'PERKEBUNAN':     '#3B82F6',
            'PETERNAKAN':     '#8B5CF6',
        };

        const KOMODITAS_EMOJI = {
            'PADI': '🌾', 'JAGUNG': '🌽', 'BAWANG': '🧅', 'CABAI': '🌶️',
            'KOPI': '☕', 'KAKAO': '🍫', 'SINGKONG': '🥔', 'KEDELAI': '🫘', 'BERA': '🟫',
        };

        function colorFor(subsector) {
            const k = (subsector || '').toUpperCase().trim();
            return SUBSEKTOR_COLOR[k] || '#6B7280';
        }

        function emojiFor(komoditas) {
            const k = (komoditas || '').toUpperCase().trim();
            return KOMODITAS_EMOJI[k] || '📍';
        }

        function esc(s) {
            return (s == null ? '' : String(s)).replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            })[c]);
        }

        function divIcon(color, emoji) {
            return L.divIcon({
                className: 'farmer-marker-wrapper',
                iconSize: [28, 28],
                html: `<div style="background:${color};color:#fff;border:2px solid #fff;box-shadow: 0 2px 4px rgba(0,0,0,0.3);border-radius:50%;width:28px;height:28px;display:flex;align-items:center;justify-content:center;font-size:14px;">${emoji || '📍'}</div>`,
                iconAnchor: [14, 14],
            });
        }

        function styleVillage(p) {
            return { color: p.status_color, weight: 2, fillColor: p.status_color, fillOpacity: .35 };
        }

        function attachVillagePopup(p, layer) {
            layer.bindPopup(`
                <div style="min-width:240px;">
                    <h6 style="margin-bottom:6px;">Desa ${esc(p.desa)} - Kec. ${esc(p.kecamatan)}</h6>
                    <hr style="margin:4px 0;">
                    <div>Total Petani: <strong>${p.total_petani}</strong> Orang</div>
                    <div>Petani Rentan (Desil 1–3): <strong style="color:#DC2626">${p.total_desil_rendah}</strong> (${p.pct_desil_rendah}%)</div>
                    <div>Rata-rata Desil: <strong>${p.avg_desil}</strong></div>
                    <hr style="margin:4px 0;">
                    <div>Pola Tanam Dominan:</div>
                    <div style="font-size:12px;">
                        MT1: <strong>${esc(p.pola_tanam.mt1)}</strong> &nbsp;|&nbsp;
                        MT2: <strong>${esc(p.pola_tanam.mt2)}</strong> &nbsp;|&nbsp;
                        MT3: <strong>${esc(p.pola_tanam.mt3)}</strong>
                    </div>
                </div>`);
        }

        // API call wrapper
        async function apiGet(url) {
            const resp = await fetch(url, {
                headers: { 'Authorization': TOKEN, 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            const txt = await resp.text();
            try { 
                return JSON.parse(txt); 
            } catch(e) { 
                throw new Error('Invalid JSON response (' + resp.status + '): ' + txt.substring(0, 200)); 
            }
        }

        function renderMap() {
            if (fmap) return fmap;

            // Inisialisasi Map dengan Opsi Fullscreen & Render Canvas Cepat
            fmap = L.map('farmer-spatial-map', {
                zoomControl: true,
                preferCanvas: true, // ⚡ Render ringan via HTML5 Canvas
                fullscreenControl: true,
                fullscreenControlOptions: {
                    position: 'topleft',
                    title: 'Layar Penuh',
                    titleCancel: 'Keluar Layar Penuh'
                }
            }).setView([-8.21, 114.30], 10);

            // 1. Base Layer OpenStreetMap Standar (Tanpa API Key)
            const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
            }).addTo(fmap);

            // 2. Base Layer Citra Satelit Esri (Opsional untuk inspeksi fisik lahan)
            const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
            });

            // Kontrol Pemilih Basemap (OSM vs Satelit)
            const baseMaps = {
                "🗺️ Peta Standar (OSM)": osmLayer,
                "🛰️ Citra Satelit (Esri)": satelliteLayer
            };
            L.control.layers(baseMaps, null, { position: 'topright' }).addTo(fmap);

            choroplethLayer = L.geoJSON(null, {
                style: (f) => styleVillage(f.properties),
                onEachFeature: (f, lyr) => attachVillagePopup(f.properties, lyr),
            }).addTo(fmap);

            markerCluster = L.markerClusterGroup({
                showCoverageOnHover: false, 
                spiderfyOnMaxZoom: true,
                chunkedLoading: true // ⚡ Pemuatan marker secara bertahap agar UI tidak freeze
            }).addTo(fmap);

            return fmap;
        }

        function fillSelect(selId, items, placeholder, multi) {
            const $sel = $('#' + selId);
            if (!$sel.length) return;
            if (!placeholder) placeholder = '-- Semua --';
            if (!multi) $sel.empty().append(`<option value="">${placeholder}</option>`);
            else $sel.empty();
            (items || []).forEach(it => {
                const v = (typeof it === 'object') ? (it.id || it.value) : it;
                const t = (typeof it === 'object') ? (it.name || it.label || v) : it;
                $sel.append(`<option value="${esc(v)}">${esc(t)}</option>`);
            });
        }

        function renderAll(json) {
            console.log('[SPATIAL] API response:', json);

            const s = json.summary || {};
            $('#fs-total-petani').text((s.total_petani || 0).toLocaleString('id-ID'));
            $('#fs-avg-desil').text(s.avg_desil || '-');
            $('#fs-pct-rentan').text((s.pct_desil_rendah || 0) + '% dari ' + (s.total_petani || 0).toLocaleString('id-ID'));
            $('#fs-dominant-mt1').text(s.mt1_dominant || '-');
            $('#fs-dominant-mt2').text(s.mt2_dominant || '-');
            $('#fs-dominant-mt3').text(s.mt3_dominant || '-');

            const collection = { type: 'FeatureCollection', features: [] };
            const allMarkers = [];
            let dataCount = 0, markerCount = 0;

            (json.data || []).forEach(v => {
                dataCount++;
                if (v.geojson) collection.features.push(v.geojson);
                (v.sample_farmers || []).forEach(f => {
                    const subColor = colorFor(f.subsector);
                    const emoji = emojiFor(f.mt1);
                    const m = L.marker([f.lat, f.lng], { icon: divIcon(subColor, emoji) });
                    m.bindPopup(`
                        <div style="min-width:220px;">
                            <h6 style="margin-bottom:4px;">Detail Petani</h6>
                            <div>Nama / NIK: <strong>${esc(f.name)}</strong> (<code>${esc(f.nik)}</code>)</div>
                            <div>Kelompok Tani: <strong>${esc(f.poktan)}</strong></div>
                            <div>Tingkat Kesejahteraan: <strong style="color:${(f.desil || 0) <= 3 ? '#DC2626' : (f.desil || 0) <= 7 ? '#F59E0B' : '#10B981'}">Desil ${f.desil ?? '-'}</strong></div>
                            <hr style="margin:4px 0;">
                            <div>Pola Tanam:</div>
                            <div style="font-size:12px;">
                                MT1: <strong>${esc(f.mt1)}</strong> &nbsp;|&nbsp;
                                MT2: <strong>${esc(f.mt2)}</strong> &nbsp;|&nbsp;
                                MT3: <strong>${esc(f.mt3)}</strong>
                            </div>
                            <div>Subsektor: <strong>${esc(f.subsector)}</strong></div>
                            <div>Luas Lahan: <strong>${f.land_area ?? 0} Ha</strong></div>
                        </div>`);
                    allMarkers.push(m);
                    markerCount++;
                });
            });

            choroplethLayer.clearLayers();
            choroplethLayer.addData(collection);
            markerCluster.clearLayers();
            markerCluster.addLayers(allMarkers);

            console.log(`[SPATIAL] Rendered ${dataCount} villages, ${markerCount} markers`);

            if (collection.features.length > 0) {
                try {
                    const b = choroplethLayer.getBounds();
                    if (b.isValid()) fmap.fitBounds(b.pad(.05));
                } catch(e) {}
            }
        }

        // loadData dengan Debounce (Membuang Request Ganda dalam rentang 250ms)
        async function loadData() {
            clearTimeout(loadDataTimeout);
            loadDataTimeout = setTimeout(async () => {
                try {
                    // 2a) Ambil value desil sebagai array
                    const desil  = $('#fs-filter-desil').val() || [];
                    const subArr = $('#fs-filter-subsektor').val() || [];
                    const mt1    = $('#fs-filter-mt1').val() || [];
                    const mt2    = $('#fs-filter-mt2').val() || [];
                    const mt3    = $('#fs-filter-mt3').val() || [];
                    const did    = $('#fs-filter-district').val() || '';
                    const sid    = $('#fs-filter-subdistrict').val() || '';

                    const qp = {
                        // 2b) Ubah query param desil_band menjadi desil_categories (CSV string)
                        desil_categories: desil.join(','),
                        subsektor: subArr.join(','),
                        komoditas_mt1: mt1.join(','),
                        komoditas_mt2: mt2.join(','),
                        komoditas_mt3: mt3.join(','),
                        id_districts: did,
                        id_subdistricts: sid,
                    };

                    const url = API_BASE + '/api/farmer-gap-analysis?' + $.param(qp);
                    console.log('[SPATIAL] GET', url);
                    const json = await apiGet(url);

                    if (json.status !== 'success') {
                        console.error('[SPATIAL] API error:', json);
                        if (typeof toastr !== 'undefined') toastr.error('Gagal memuat data');
                        return;
                    }

                    renderAll(json);
                } catch(e) {
                    console.error('[SPATIAL] loadData error:', e);
                    if (typeof toastr !== 'undefined') toastr.error('Error: ' + e.message);
                }
            }, 250);
        }

        async function loadDistinctDropdown() {
            try {
                const url = API_BASE + '/api/farmer-gap-analysis?sample_limit=0';
                const json = await apiGet(url);
                const d = json.dropdown_values || {};
                fillSelect('fs-filter-subsektor', d.subsektor   || [], '', true);
                fillSelect('fs-filter-mt1',       d.komoditas_mt1 || [], '', true);
                fillSelect('fs-filter-mt2',       d.komoditas_mt2 || [], '', true);
                fillSelect('fs-filter-mt3',       d.komoditas_mt3 || [], '', true);
                console.log('[SPATIAL] Dropdown values loaded');
            } catch(e) {
                console.error('[SPATIAL] loadDistinct error:', e);
            }
        }

        async function loadDistrictDropdown() {
            try {
                const districts = await apiGet(API_BASE + '/api/distric');
                fillSelect('fs-filter-district', districts, '-- Semua Kecamatan --', false);
            } catch(e) {
                console.error('[SPATIAL] loadDistrict error:', e);
            }
        }

        async function loadVillageDropdown(districtId) {
            const $sel = $('#fs-filter-subdistrict');
            $sel.empty().append('<option value="">-- Semua Desa --</option>');
            if (!districtId) { $sel.prop('disabled', true); return; }
            try {
                const subs = await apiGet(API_BASE + '/api/subdistric?id_district=' + districtId);
                fillSelect('fs-filter-subdistrict', subs, '-- Semua Desa --', false);
                $sel.prop('disabled', false);
            } catch(e) {
                console.error('[SPATIAL] loadVillage error:', e);
            }
        }

        function bindEvents() {
            $('#fs-filter-desil, #fs-filter-subsektor, #fs-filter-mt1, #fs-filter-mt2, #fs-filter-mt3, #fs-filter-subdistrict')
                .off('change').on('change', loadData);
            $('#fs-filter-district').off('change').on('change', async function () {
                await loadVillageDropdown($(this).val());
                loadData();
            });
            $('#fs-reset-filter').off('click').on('click', () => {
                // 2c) Reset filter multi-select desil & trigger change untuk Select2
                $('#fs-filter-desil').val([]).trigger('change.select2');
                $('#fs-filter-subsektor').val([]).trigger('change.select2');
                $('#fs-filter-mt1').val([]).trigger('change.select2');
                $('#fs-filter-mt2').val([]).trigger('change.select2');
                $('#fs-filter-mt3').val([]).trigger('change.select2');
                $('#fs-filter-district').val('').trigger('change');
                $('#fs-filter-subdistrict').val([]);
                loadData();
            });
        }

        async function initSpatialTab() {
            console.log('[SPATIAL] Init started');
            renderMap();
            setTimeout(() => fmap && fmap.invalidateSize(), 200);
            bindEvents();
            await loadDistinctDropdown();
            await loadDistrictDropdown();
            await loadData();
            setTimeout(() => fmap && fmap.invalidateSize(), 600);
            console.log('[SPATIAL] Init done');
        }

        // ============================================
        // EVENT LISTENER (Bootstrap Tab + Default)
        // ============================================
        $('body').on('shown.bs.tab', 'a[href="#tab-spatial"]', function () {
            if (!window._spatialInitialized) {
                window._spatialInitialized = true;
                initSpatialTab();
            } else if (fmap) {
                setTimeout(() => fmap.invalidateSize(), 200);
            }
        });

        // Default load jika tab aktif
        if (window.location.hash === '#tab-spatial' || $('#tab-spatial').hasClass('active') || $('#tab-spatial').hasClass('show')) {
            setTimeout(() => {
                if (!window._spatialInitialized) {
                    window._spatialInitialized = true;
                    initSpatialTab();
                }
            }, 100);
        }
    });
})();
</script>