{{-- 1. MASUKKAN INI DI ATAS (Bisa di bagian atas file blade Anda) --}}
@push('styles')
    <style>
        .leaflet-gap-legend-container {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            padding: 10px 12px;
            min-width: 240px;
            max-width: 300px;
            font-size: 12px;
            line-height: 1.5;
            color: #1f2937;
            pointer-events: auto;
        }

        .leaflet-bottom.leaflet-right .leaflet-gap-legend-container {
            margin-right: 12px;
            margin-bottom: 12px;
        }

        .leaflet-gap-legend-container h6 {
            margin: 0 0 8px 0;
            font-size: 12px;
            font-weight: 700;
            color: #111827;
        }
    </style>
@endpush


{{-- 2. HAPUS @push('script') LAMA, LALU GANTI DENGAN INI --}}
@push('script')
    <!-- Aset JS Plugin Fullscreen (Updated to jsDelivr) -->
    <script src="https://cdn.jsdelivr.net/npm/leaflet-fullscreen/dist/Leaflet.fullscreen.min.js"></script>

    <!-- Aset JS MarkerCluster -->
    <script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script>

    <!-- Aset Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        // Dictionary/Map untuk menampung layer cluster per program_id
        let programClusterGroups = {}; 
        let globalMap;
        let gapLegendControl = null; // Referensi Custom Control Legend Leaflet
        let currentGapRequest = null; // Referensi jqXHR Request untuk Gap Analysis

        // ====================================================================
        // DONUT / PIE CHART CLUSTER HELPER & SINGLE MASTER CLUSTER
        // ====================================================================
        const pieClusterIconCache = {};

        function polarToCartesian(cx, cy, r, angleDeg) {
            const rad = (angleDeg - 90) * Math.PI / 180;
            return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
        }

        function createSvgArc(startAngle, endAngle, color) {
            const cx = 21, cy = 21, rOuter = 20, rInner = 11;

            if (Math.abs(endAngle - startAngle) >= 359.9) {
                endAngle = startAngle + 359.9;
            }

            const startOuter = polarToCartesian(cx, cy, rOuter, endAngle);
            const endOuter = polarToCartesian(cx, cy, rOuter, startAngle);
            const startInner = polarToCartesian(cx, cy, rInner, endAngle);
            const endInner = polarToCartesian(cx, cy, rInner, startAngle);
            const largeArc = (endAngle - startAngle) > 180 ? 1 : 0;

            return `
                <path fill="${color}"
                    d="
                        M ${startOuter.x} ${startOuter.y}
                        A ${rOuter} ${rOuter} 0 ${largeArc} 0 ${endOuter.x} ${endOuter.y}
                        L ${endInner.x} ${endInner.y}
                        A ${rInner} ${rInner} 0 ${largeArc} 1 ${startInner.x} ${startInner.y}
                        Z
                    " />
            `;
        }

        const masterHelpCluster = L.markerClusterGroup({
            chunkedLoading: true,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            maxClusterRadius: 40,
            iconCreateFunction: function (cluster) {
                const markers = cluster.getAllChildMarkers();
                const total = markers.length;
                const counts = {};

                markers.forEach((m) => {
                    let c = m.options.programColor;
                    if (!c || c === 'null' || c === 'undefined') {
                        c = '#3caea3';
                    }
                    counts[c] = (counts[c] || 0) + 1;
                });

                const cacheKey = JSON.stringify(counts) + '|' + total;
                if (pieClusterIconCache[cacheKey]) return pieClusterIconCache[cacheKey];

                let svgSections = '';
                const colorKeys = Object.keys(counts);

                if (colorKeys.length === 1) {
                    const singleColor = colorKeys[0];
                    svgSections = `
                        <circle cx="21" cy="21" r="15.5" fill="none" stroke="${singleColor}" stroke-width="9" />
                    `;
                } 
                else {
                    let startAngle = 0;
                    Object.entries(counts).forEach(([color, count]) => {
                        const angle = (count / total) * 360;
                        svgSections += createSvgArc(startAngle, startAngle + angle, color);
                        startAngle += angle;
                    });
                }

                const icon = L.divIcon({
                    className: 'custom-pie-cluster',
                    html: `
                        <div style="position:relative; width:44px; height:44px; display:flex; align-items:center; justify-content:center;">
                            <svg width="42" height="42" viewBox="0 0 42 42" style="position:absolute; top:1px; left:1px;">
                                ${svgSections}
                            </svg>
                            <div style="
                                position: relative;
                                z-index: 2;
                                width: 22px;
                                height: 22px;
                                border-radius: 50%;
                                background: rgba(15, 23, 42, 0.35);
                                border: 1px solid rgba(255, 255, 255, 0.7);
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                color: #ffffff;
                                font-weight: 800;
                                font-size: 11px;
                                box-shadow: 0 1px 4px rgba(0,0,0,0.4);
                                font-family: system-ui, -apple-system, sans-serif;
                            ">
                                ${total}
                            </div>
                        </div>
                    `,
                    iconSize: [44, 44],
                    iconAnchor: [22, 22]
                });

                pieClusterIconCache[cacheKey] = icon;
                return icon;
            }
        });

        // ====================================================================
        // GAP ANALYSIS LAYER & CHOROPLETH RENDERER
        // ====================================================================
        let gapPolygonLayer = null;       // L.geoJSON desa-layer
        let gapPoktanLayer = null;        // Marker group layer
        let currentMapMode = 'bantuan';    // 'bantuan' | 'gap'
        let currentRawVillagesData = [];   // Data mentah desa untuk kebutuhan filtering lokal

        function ensurePaneSetup(map) {
            if (!map || !map.getPane) return;
            if (!map.getPane('gap-polygon-pane')) {
                map.createPane('gap-polygon-pane');
                map.getPane('gap-polygon-pane').style.zIndex = 400;
                map.getPane('gap-polygon-pane').style.pointerEvents = 'auto';
            }
            if (!map.getPane('gap-marker-pane')) {
                map.createPane('gap-marker-pane');
                map.getPane('gap-marker-pane').style.zIndex = 650;
                map.getPane('gap-marker-pane').style.pointerEvents = 'auto';
            }
        }

        function initLeafletLegend(map) {
            if (gapLegendControl) return;

            gapLegendControl = L.control({ position: 'bottomright' });

            gapLegendControl.onAdd = function () {
                const div = L.DomUtil.create('div', 'leaflet-gap-legend-container');
                const legendHtml = $('#gap-legend').html();
                div.innerHTML = legendHtml || '';
                
                L.DomEvent.disableClickPropagation(div);
                L.DomEvent.disableScrollPropagation(div);
                
                return div;
            };
        }

        function applyCoordinateJitter(lat, lng, index) {
            if (index === 0) return { lat: lat, lng: lng };
            
            const angle = (index * 137.5) * (Math.PI / 180);
            const radius = 0.00025 * Math.sqrt(index);
            
            return {
                lat: lat + (radius * Math.cos(angle)),
                lng: lng + (radius * Math.sin(angle))
            };
        }

        function clearGapLayers(map) {
            if (!map) return;

            if (gapPolygonLayer) {
                map.removeLayer(gapPolygonLayer);
                gapPolygonLayer = null;
            }
            if (gapPoktanLayer) {
                map.removeLayer(gapPoktanLayer);
                gapPoktanLayer = null;
            }

            if (gapLegendControl && gapLegendControl._map) {
                map.removeControl(gapLegendControl);
            }

            currentRawVillagesData = [];

            map.off('popupopen');
            map.off('popupclose');
        }

        function getVillageColor(category) {
            switch (category) {
                case 'Tanpa Data':       return '#9CA3AF';
                case 'Prioritas Tinggi': return '#DC2626';
                case 'Sedang':           return '#F59E0B';
                case 'Coverage Baik':    return '#10B981';
                default:                 return '#9CA3AF';
            }
        }

        function buildGapPoktanLayer(villagesData, targetSubdistrictId = null, filterHasBantuan = null) {
            const markers = [];
            const bounds = L.latLngBounds([]);

            if (!villagesData || villagesData.length === 0) {
                return {
                    layer: L.layerGroup(markers),
                    bounds: bounds
                };
            }

            villagesData.forEach((v) => {
                if (targetSubdistrictId !== null && parseInt(v.subdistrict_id) !== parseInt(targetSubdistrictId)) {
                    return;
                }

                (v.farmer_groups || []).forEach((p, idx) => {
                    if (filterHasBantuan !== null && p.has_bantuan !== filterHasBantuan) {
                        return;
                    }

                    if (!p.coordinate || !p.coordinate.includes(',')) return;

                    const coords = p.coordinate.split(',');
                    let rawLat = parseFloat(coords[0].trim());
                    let rawLng = parseFloat(coords[1].trim());

                    if (isNaN(rawLat) || isNaN(rawLng)) return;

                    const jittered = applyCoordinateJitter(rawLat, rawLng, idx);
                    const lat = jittered.lat;
                    const lng = jittered.lng;

                    const iconColor = p.has_bantuan ? '#10B981' : '#DC2626';
                    const statusLabel = p.has_bantuan ? '✅ Sudah Menerima' : '🔴 Belum Menerima';

                    const marker = L.circleMarker([lat, lng], {
                        radius: 8,
                        fillColor: iconColor,
                        color: p.has_bantuan ? '#065F46' : '#7F1D1D',
                        weight: 2,
                        opacity: 1,
                        fillOpacity: 0.95,
                        pane: 'gap-marker-pane',
                    });

                    let programsHtml = '';
                    if (p.has_bantuan && p.programs_received && p.programs_received.length > 0) {
                        programsHtml = `
                            <tr>
                                <td colspan="2" class="pt-2">
                                    <small class="text-muted font-weight-bold d-block mb-1">PROGRAM DITERIMA (${p.total_frequency ?? 0}x Total):</small>
                                    <div style="max-height: 90px; overflow-y: auto; background: #f8f9fa; padding: 6px; border-radius: 4px; border: 1px solid #e9ecef;">
                        `;
                        p.programs_received.forEach(pr => {
                            programsHtml += `
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 11px;">
                                    <span class="text-dark"><i class="fas fa-check-circle text-success me-1"></i> ${escapeHtml(pr.program_name)}</span>
                                    <span class="badge badge-primary rounded-pill px-2" style="font-size: 10px;">${pr.count}x</span>
                                </div>
                            `;
                        });
                        programsHtml += `</div></td></tr>`;
                    } else if (p.has_bantuan) {
                        programsHtml = `<tr><td colspan="2" class="text-success small"><i class="fas fa-check"></i> Pernah menerima bantuan</td></tr>`;
                    } else {
                        programsHtml = `<tr><td colspan="2" class="text-danger small pt-1"><i class="fas fa-bullhorn"></i> Prioritas pengusulan program berikutnya</td></tr>`;
                    }

                    const popupHtml = `
                        <div style="min-width: 250px;">
                            <h6 class="mb-2">
                                <i class="fas fa-users"></i> <b>${escapeHtml(p.name || '-')}</b>
                            </h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr><td class="text-muted">ID Poktan</td><td><b>#${p.id || '-'}</b></td></tr>
                                <tr><td class="text-muted">Gapoktan</td><td>${escapeHtml(p.gapoktan || '-')}</td></tr>
                                <tr><td class="text-muted">Subsektor</td><td>${escapeHtml(p.subsector || '-')}</td></tr>
                                <tr><td class="text-muted">Desa</td><td>${escapeHtml(v.desa || '-')}</td></tr>
                                <tr><td class="text-muted">Kecamatan</td><td>${escapeHtml(v.kecamatan || '-')}</td></tr>
                                <tr><td class="text-muted">Status</td>
                                    <td><span class="badge badge-${p.has_bantuan ? 'success' : 'danger'}">${statusLabel}</span></td>
                                </tr>
                                ${programsHtml}
                            </table>
                        </div>
                    `;
                    marker.bindPopup(popupHtml);
                    markers.push(marker);
                    bounds.extend([lat, lng]);
                });
            });

            return {
                layer: L.layerGroup(markers),
                bounds: bounds
            };
        }

        function isolatePoktanMarkers(subdistrictId, hasBantuan) {
            if (!globalMap || currentMapMode !== 'gap') return;
            ensurePaneSetup(globalMap);

            if (gapPoktanLayer) {
                globalMap.removeLayer(gapPoktanLayer);
            }

            const result = buildGapPoktanLayer(currentRawVillagesData, subdistrictId, hasBantuan);
            gapPoktanLayer = result.layer;
            gapPoktanLayer.addTo(globalMap);

            if (result.bounds.isValid()) {
                globalMap.fitBounds(result.bounds, { padding: [50, 50], maxZoom: 16 });
            }
        }

        function resetPoktanMarkers() {
            if (!globalMap || currentMapMode !== 'gap') return;
            ensurePaneSetup(globalMap);

            if (gapPoktanLayer) {
                globalMap.removeLayer(gapPoktanLayer);
            }

            if (!currentRawVillagesData || currentRawVillagesData.length === 0) return;

            const selectedDistricts = $('#filter-gap-district').val() || [];
            const selectedSubdistricts = $('#filter-gap-subdistrict').val() || [];

            const statusFilterValue = ($('input[name="poktan_status"]:checked').val() || 'all').toLowerCase();
            const statusBoolean = statusFilterValue === 'sudah'
                ? true
                : (statusFilterValue === 'belum' ? false : null);

            const filteredVillages = currentRawVillagesData.filter(village => {
                const districtMatch =
                    selectedDistricts.length === 0 ||
                    selectedDistricts.includes(String(village.district_id || village.district_id_fk));

                const subdistrictMatch =
                    selectedSubdistricts.length === 0 ||
                    selectedSubdistricts.includes(String(village.subdistrict_id));

                return districtMatch && subdistrictMatch;
            });

            const result = buildGapPoktanLayer(filteredVillages, null, statusBoolean);
            gapPoktanLayer = result.layer;
            gapPoktanLayer.addTo(globalMap);
        }

        function renderGapChoropleth(map, villagesData) {
            if (currentMapMode !== 'gap') return;

            ensurePaneSetup(map);
            clearGapLayers(map);
            currentRawVillagesData = villagesData;

            if (gapLegendControl && map) {
                gapLegendControl.addTo(map);
            }

            const features = villagesData
                .filter((v) => v.geojson && v.geojson.type)
                .map((v) => ({
                    type: 'Feature',
                    properties: {
                        subdistrict_id: v.subdistrict_id,
                        desa: v.desa,
                        kecamatan: v.kecamatan,
                        total_poktan: v.total_poktan,
                        poktan_sudah_bantuan: v.poktan_sudah_bantuan,
                        poktan_belum_bantuan: v.poktan_belum_bantuan,
                        total_petani: v.total_petani,
                        petani_sudah_bantuan: v.petani_sudah_bantuan,
                        petani_belum_bantuan: v.petani_belum_bantuan,
                        unassisted_percentage: v.unassisted_percentage,
                        coverage_ratio: v.coverage_ratio,
                        category: v.category,
                        status_color: v.status_color,
                        district_id: v.district_id,
                    },
                    geometry: v.geojson,
                }));

            const featureCollection = { type: 'FeatureCollection', features: features };

            gapPolygonLayer = L.geoJSON(featureCollection, {
                pane: 'gap-polygon-pane',
                style: function (feature) {
                    return {
                        fillColor: feature.properties.status_color || '#9CA3AF',
                        weight: 1.5,
                        opacity: 0.85,
                        color: '#1F2937',
                        fillOpacity: 0.55,
                    };
                },
                onEachFeature: function (feature, layer) {
                    const p = feature.properties;
                    const popupHtml = `
                        <div style="min-width: 280px;">
                            <h6 class="mb-2">
                                <i class="fas fa-map-marked-alt"></i> 
                                <b>${escapeHtml(p.desa || '-')}</b>
                                <small class="text-muted">Kec. ${escapeHtml(p.kecamatan || '-')}</small>
                            </h6>
                            <div class="alert" style="background: ${p.status_color}22; border-left: 4px solid ${p.status_color}; padding: 6px 10px; margin-bottom: 8px;">
                                <b style="color: ${p.status_color};">${escapeHtml(p.category)}</b> ―
                                <small>${p.unassisted_percentage}% Poktan belum menerima bantuan</small>
                            </div>
                            <table class="table table-sm table-borderless mb-2">
                                <tr>
                                    <td class="text-muted">Total Poktan</td>
                                    <td><b>${p.total_poktan}</b></td>
                                </tr>
                                <tr class="btn-filter-poktan" data-subdistrict="${p.subdistrict_id}" data-status="sudah" style="cursor: pointer;" title="Klik untuk isolasi titik hijau di desa ini">
                                    <td class="text-success">✅ <u>Sudah Dapat Bantuan</u></td>
                                    <td><b class="badge badge-success px-2 py-1">${p.poktan_sudah_bantuan} Poktan</b></td>
                                </tr>
                                <tr class="btn-filter-poktan" data-subdistrict="${p.subdistrict_id}" data-status="belum" style="cursor: pointer;" title="Klik untuk isolasi titik merah di desa ini">
                                    <td class="text-danger">🔴 <u>Priority (Belum)</u></td>
                                    <td><b class="badge badge-danger px-2 py-1">${p.poktan_belum_bantuan} Poktan (${p.unassisted_percentage}%)</b></td>
                                </tr>
                                <tr><td class="text-muted">Total Petani (NIK)</td><td><b>${p.total_petani}</b></td></tr>
                                <tr><td class="text-muted">Petani Sudah</td><td><b class="text-success">${p.petani_sudah_bantuan}</b></td></tr>
                                <tr><td class="text-muted">Petani Belum</td><td><b class="text-danger">${p.petani_belum_bantuan}</b> NIK</td></tr>
                                <tr><td class="text-muted">Coverage Ratio</td>
                                    <td>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar" role="progressbar"
                                                 style="width: ${p.coverage_ratio}%; background-color: ${p.status_color};">
                                            </div>
                                        </div>
                                        <small>${p.coverage_ratio}% cakupan bantuan</small>
                                    </td>
                                </tr>
                            </table>
                            <div class="text-center pt-1 border-top">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-reset-poktan" style="font-size: 11px;">
                                    <i class="fas fa-sync-alt"></i> Tampilkan Semua Titik
                                </button>
                            </div>
                        </div>
                    `;
                    layer.bindPopup(popupHtml);

                    layer.on({
                        mouseover: function (e) {
                            e.target.setStyle({ weight: 3, fillOpacity: 0.75 });
                        },
                        mouseout: function (e) {
                            gapPolygonLayer.resetStyle(e.target);
                        },
                    });
                },
            }).addTo(map);

            resetPoktanMarkers();

            try {
                const bounds = gapPolygonLayer.getBounds();
                if (bounds.isValid()) {
                    map.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 });
                }
            } catch (e) {
                console.warn('fitBounds gagal:', e);
            }

            map.off('popupopen').on('popupopen', function (e) {
                const popupNode = e.popup.getElement();

                $(popupNode).find('.btn-filter-poktan[data-status="sudah"]').off('click').on('click', function () {
                    const sid = $(this).data('subdistrict');
                    isolatePoktanMarkers(sid, true);
                });

                $(popupNode).find('.btn-filter-poktan[data-status="belum"]').off('click').on('click', function () {
                    const sid = $(this).data('subdistrict');
                    isolatePoktanMarkers(sid, false);
                });

                $(popupNode).find('.btn-reset-poktan').off('click').on('click', function () {
                    resetPoktanMarkers();
                });
            });

            map.off('popupclose').on('popupclose', function () {
                resetPoktanMarkers();
            });
        }

        function loadGapData(map) {
            if (!map) return;
            $('#loading-overlay').show();

            const programs = $('#filter-gap-program').val() || [];
            const years = $('#filter-gap-year').val() || [];
            const gapDistricts = $('#filter-gap-district').val() || [];
            const gapSubdistricts = $('#filter-gap-subdistrict').val() || [];

            const programIds = programs.length > 0 ? programs.join(',') : null;
            const year = years.length > 0 ? years[0] : null;
            const districtIds = gapDistricts.length > 0 ? gapDistricts.join(',') : null;
            const subdistrictIds = gapSubdistricts.length > 0 ? gapSubdistricts.join(',') : null;

            const poktanStatus = ($('input[name="poktan_status"]:checked').val() || 'all').toLowerCase();

            const queryParams = $.param({
                program_ids: programIds,
                year: year,
                id_districts: districtIds,       
                id_subdistricts: subdistrictIds, 
                poktan_status: poktanStatus,
            });

            if (currentGapRequest && currentGapRequest.readyState !== 4) {
                currentGapRequest.abort();
            }

            currentGapRequest = $.ajax({
                url: get_api_url() + '/gap-analysis/by-village?' + queryParams,
                type: 'GET',
                headers: { Authorization: getAuthorization() },
                error: function (xhr, status, err) {
                    if (status !== 'abort') {
                        $('#loading-overlay').fadeOut();
                        console.error('[GAP] Error:', err, xhr.responseText);
                        Swal.fire('Gagal', 'Gagal memuat data gap analysis: ' + (xhr.responseJSON?.message || err), 'error');
                    }
                },
                success: function (res) {
                    if (currentMapMode !== 'gap') {
                        return;
                    }

                    $('#loading-overlay').fadeOut();

                    if (!res.data || res.data.length === 0) {
                        Swal.fire('Info', 'Tidak ada data boundary desa untuk filter ini.', 'info');
                        clearGapLayers(map);
                        return;
                    }

                    renderGapChoropleth(map, res.data);
                },
                complete: function () {
                    currentGapRequest = null;
                }
            });
        }

        function switchMapMode(mode, map) {
            currentMapMode = mode;

            if (mode === 'gap') {
                clearAllClusters(map);

                if (gapLegendControl && map) {
                    gapLegendControl.addTo(map);
                }

                loadGapData(map);
            } else {
                if (currentGapRequest && currentGapRequest.readyState !== 4) {
                    currentGapRequest.abort();
                    currentGapRequest = null;
                }

                clearGapLayers(map);
                loadData(map);
            }
        }

        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatNumber(value) {
            if (value === null || value === undefined) return '0';
            return Number(value).toLocaleString('id-ID');
        }

        function getCsrfToken() {
            return $('meta[name="csrf-token"]').attr('content') || '';
        }

        function createDataSupportMarkerIcon(color) {
            return L.divIcon({
                className: '',
                html: `<div style="width:14px;height:14px;border-radius:50%;background:${color};border:1px solid #000;opacity:.9;"></div>`,
                iconSize: [14, 14],
                iconAnchor: [7, 7],
                popupAnchor: [0, -8]
            });
        }

        let currentProgramSummaryList = Array.isArray(window.initialProgramsSummary) ? window.initialProgramsSummary : [];
        let currentProgramPage = 1;
        const programItemsPerPage = 6;

        function syncSelectedProgramCards() {
            const selected = ($('#filter').val() || []).map(String);
            $('.program-stat-card-item').each(function () {
                const id = String($(this).data('program-id'));
                if (selected.includes(id)) {
                    $(this).addClass('selected-card');
                } else {
                    $(this).removeClass('selected-card');
                }
            });

            if (selected.length > 0) {
                $('#btn-reset-program-filter').show();
            } else {
                $('#btn-reset-program-filter').hide();
            }
        }

        function renderProgramPaginationControls(totalPages, currentPage) {
            const paginationEl = $('#program-table-pagination');
            if (!paginationEl.length) return;
            paginationEl.empty();

            if (totalPages <= 1) {
                paginationEl.html(`
                    <li class="page-item disabled"><span class="page-link">&laquo;</span></li>
                    <li class="page-item disabled"><span class="page-link">&lsaquo;</span></li>
                    <li class="page-item active"><span class="page-link">1</span></li>
                    <li class="page-item disabled"><span class="page-link">&rsaquo;</span></li>
                    <li class="page-item disabled"><span class="page-link">&raquo;</span></li>
                `);
                return;
            }

            let html = '';

            // Tombol First Page « dan Prev Page ‹
            if (currentPage > 1) {
                html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="1" title="Halaman Pertama">&laquo;</a></li>`;
                html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="${currentPage - 1}" title="Halaman Sebelumnya">&lsaquo;</a></li>`;
            } else {
                html += `<li class="page-item disabled"><span class="page-link">&laquo;</span></li>`;
                html += `<li class="page-item disabled"><span class="page-link">&lsaquo;</span></li>`;
            }

            // Angka Halaman
            let startP = Math.max(1, currentPage - 2);
            let endP = Math.min(totalPages, currentPage + 2);

            if (startP > 1) {
                html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="1">1</a></li>`;
                if (startP > 2) {
                    html += `<li class="page-item disabled"><span class="page-link border-0 bg-transparent text-muted px-1" style="min-width:auto;box-shadow:none;">...</span></li>`;
                }
            }

            for (let p = startP; p <= endP; p++) {
                if (p === currentPage) {
                    html += `<li class="page-item active"><span class="page-link">${p}</span></li>`;
                } else {
                    html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="${p}">${p}</a></li>`;
                }
            }

            if (endP < totalPages) {
                if (endP < totalPages - 1) {
                    html += `<li class="page-item disabled"><span class="page-link border-0 bg-transparent text-muted px-1" style="min-width:auto;box-shadow:none;">...</span></li>`;
                }
                html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="${totalPages}">${totalPages}</a></li>`;
            }

            // Tombol Next › dan Last Page »
            if (currentPage < totalPages) {
                html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="${currentPage + 1}" title="Halaman Selanjutnya">&rsaquo;</a></li>`;
                html += `<li class="page-item"><a class="page-link btn-program-page" href="javascript:void(0)" data-page="${totalPages}" title="Halaman Terakhir">&raquo;</a></li>`;
            } else {
                html += `<li class="page-item disabled"><span class="page-link">&rsaquo;</span></li>`;
                html += `<li class="page-item disabled"><span class="page-link">&raquo;</span></li>`;
            }

            paginationEl.html(html);
        }

        function detectProgramCategory(name) {
            const lower = (name || '').toLowerCase();
            if (/(traktor|cultivator|pompa|transplanter|combine|thresher|alsintan|mesin|sprayer)/i.test(lower)) {
                return 'alsintan';
            } else if (/(benih|bibit|inbrida|hibrida|varietas|semai)/i.test(lower)) {
                return 'benih';
            } else if (/(pupuk|npk|urea|organik|kompos|poc|nutrisi)/i.test(lower)) {
                return 'pupuk';
            }
            return 'sarpras';
        }

        let activeSubsektorFilter = 'all';

        function renderProgramCards(items) {
            currentProgramSummaryList = items || [];
            const container = $('#program-cards-container');
            if (!container.length) return;

            const searchQuery = ($('#program-search-box').val() || '').trim().toLowerCase();
            const activeYearPill = $('.btn-timeline-year.active').data('year');
            const targetYear = (activeYearPill && activeYearPill !== 'all') ? String(activeYearPill) : null;

            // Filter items by search query, category, and optionally year
            let filtered = currentProgramSummaryList.filter(function (item) {
                const name = (item.name || '').toLowerCase();
                if (searchQuery && !name.includes(searchQuery)) {
                    return false;
                }
                const category = detectProgramCategory(item.name);
                if (activeSubsektorFilter !== 'all' && category !== activeSubsektorFilter) {
                    return false;
                }
                if (targetYear && item.year && String(item.year) !== targetYear) {
                    return false;
                }
                return true;
            });

            container.empty();

            $('#badge-total-programs').text(filtered.length + ' Program');
            $('#program-cards-info').text('Menampilkan ' + filtered.length + ' program');

            let totalBeneficiaries = 0;

            if (filtered.length === 0) {
                container.append(`
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-search-minus fa-2x mb-2 text-muted" style="opacity: 0.5;"></i>
                        <div class="font-weight-bold" style="font-size: 13px;">Tidak ada program ditemukan</div>
                        <small class="text-muted">Coba ubah kata kunci pencarian atau kategori filter.</small>
                    </div>
                `);
                $('#program-total-beneficiaries').text('Total: 0 Petani');
                syncSelectedProgramCards();
                return;
            }

            filtered.forEach(function (item) {
                const safeName = escapeHtml(item.name || '-');
                const safeColor = item.color || '#059669';
                const formatted = formatNumber(item.jumlah_petani || 0);
                const category = detectProgramCategory(item.name);
                const displayYear = item.year || '2024';
                totalBeneficiaries += (item.jumlah_petani || 0);

                container.append(`
                    <div class="program-rich-card program-stat-card-item" 
                         data-program-id="${item.id}" 
                         data-program-name="${safeName.toLowerCase()}" 
                         data-program-category="${category}"
                         data-program-year="${item.year || ''}"
                         style="border-left: 4px solid ${safeColor} !important;"
                         title="Klik untuk memfilter sebaran bantuan di peta">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="d-flex align-items-center pr-2" style="flex: 1; min-width: 0;">
                                <div class="mr-2 flex-shrink-0" style="width: 12px; height: 12px; border-radius: 50%; background: ${safeColor}; border: 1.5px solid #fff; box-shadow: 0 0 0 1px ${safeColor};"></div>
                                <div class="text-truncate">
                                    <div class="program-name-title font-weight-bold text-dark text-truncate" style="font-size: 13px; line-height: 1.3;" title="${safeName}">
                                        ${safeName}
                                    </div>
                                </div>
                            </div>
                            <div class="flex-shrink-0 ml-1">
                                <span class="badge badge-filter-status">
                                    <i class="fas fa-map-pin mr-1 text-muted"></i> Sorot
                                </span>
                                <span class="badge badge-filter-status-active">
                                    <i class="fas fa-check-circle mr-1"></i> Aktif di Peta
                                </span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mt-2 pt-1.5 border-top" style="font-size: 11px;">
                            <div class="d-flex align-items-center">
                                <span class="badge badge-light mr-1 px-1.5 py-0.5 border text-muted font-weight-normal">
                                    <i class="far fa-calendar-alt mr-0.5 text-success"></i> ${displayYear}
                                </span>
                                <span class="badge badge-light px-1.5 py-0.5 border text-muted font-weight-normal text-capitalize">
                                    <i class="fas fa-tag mr-0.5 text-primary"></i> ${category}
                                </span>
                            </div>
                            <div class="font-weight-bold" style="color: #047857;">
                                <i class="fas fa-user-check mr-1"></i> ${formatted} Petani
                            </div>
                        </div>
                    </div>
                `);
            });

            $('#program-total-beneficiaries').text('Total: ' + formatNumber(totalBeneficiaries) + ' Petani');
            syncSelectedProgramCards();
        }

        function renderProgramSummaryTable(items, page = 1) {
            currentProgramSummaryList = items || [];
            renderProgramCards(currentProgramSummaryList);
        }

        function updateProgramSummary() {
            let params;

            if (typeof currentMapMode !== 'undefined' && currentMapMode === 'gap') {
                params = {
                    selected_programs: $('#filter-gap-program').val() || [],
                    selected_districts: $('#filter-gap-district').val() || [],
                    selected_subdistricts: $('#filter-gap-subdistrict').val() || [],
                    selected_years: $('#filter-gap-year').val() || [],
                };
            } else {
                params = {
                    selected_programs: [], // Selalu tampilkan seluruh program agar user dapat memilih antar baris tabel
                    selected_districts: $('#filter-map-district').val() || [],
                    selected_years: $('#filter-map-year').val() || [],
                    selected_officers: $('#filter-map-officer').val() || [],
                };
            }

            $.ajax({
                url: get_api_url() + '/datahelper/program-summary',
                type: 'GET',
                data: params,
                headers: { Authorization: getAuthorization() },
                success: function (res) {
                    const items = res && res.data ? res.data : [];
                    renderProgramSummaryTable(items, currentProgramPage || 1);
                },
                error: function (xhr, status, err) {
                    console.error('[Program Summary] Error:', err, xhr.responseText);
                }
            });
        }

        function initializeMap() {
            var mapEl = $('#map-bantuan');
            if (mapEl.length === 0) return null;

            $('#loading-overlay').show();
            var map = L.map('map-bantuan').setView([-8.2139, 114.3684], 11);

            try {
                map.addControl(new L.Control.Fullscreen({
                    title: { 'false': 'Lihat Layar Penuh', 'true': 'Keluar Layar Penuh' }
                }));
            } catch (e) {
                console.warn('Fullscreen control gagal dimuat:', e);
            }

            // 1. Base Layer OpenStreetMap Standar (Tanpa API Key)
            const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
            }).addTo(map);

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
            L.control.layers(baseMaps, null, { position: 'topright' }).addTo(map);

            initLeafletLegend(map);

            $('#loading-overlay').fadeOut();
            return map;
        }

        function clearAllClusters(map) {
            if (masterHelpCluster) {
                masterHelpCluster.clearLayers();
                if (map && map.hasLayer(masterHelpCluster)) {
                    map.removeLayer(masterHelpCluster);
                }
            }

            for (let pId in programClusterGroups) {
                if (programClusterGroups.hasOwnProperty(pId)) {
                    programClusterGroups[pId].clearLayers();
                    if (map && map.hasLayer(programClusterGroups[pId])) {
                        map.removeLayer(programClusterGroups[pId]);
                    }
                }
            }
            programClusterGroups = {};
        }

        function loadData(map, start = 0, length = 100000) {
            if (!map) return;
            $('#loading-overlay').show();

            const districts = $('#filter-map-district').val() || [];
            const years = $('#filter-map-year').val() || [];
            const officers = $('#filter-map-officer').val() || [];
            const programs = $('#filter').val() || [];

            const queryParams = $.param({
                length: length,
                selected_programs: programs,
                selected_districts: districts,
                selected_years: years,
                selected_officers: officers
            });

            $.ajax({
                url: get_api_url() + `/datahelper?` + queryParams,
                type: 'GET',
                headers: { Authorization: getAuthorization() },
                error: function (err) {
                    $('#loading-overlay').fadeOut();
                    console.error('Error:', err);
                },
                success: function (res) {
                    if (currentMapMode !== 'bantuan') return;

                    $('#loading-overlay').fadeOut();
                    clearAllClusters(map);

                    masterHelpCluster.addTo(map);

                    let rawData = res.data ? res.data : (Array.isArray(res) ? res : []);

                    if (rawData && rawData.length > 0) {
                        rawData.forEach(function (item) {
                            let finalCoordinate = item.koordinat;
                            let fallbackSource = (item.koordinat && 
                                                  item.koordinat.trim() !== '' && 
                                                  item.koordinat !== 'null') 
                                                  ? 'precision' : 'none';

                            if ((!finalCoordinate || 
                                 finalCoordinate.trim() === '' || 
                                 finalCoordinate === 'null') && 
                                item.farmer_group_coordinate && 
                                item.farmer_group_coordinate.trim() !== '' && 
                                item.farmer_group_coordinate !== 'null') {
                                finalCoordinate = item.farmer_group_coordinate;
                                fallbackSource = 'poktan';
                            }

                            if ((!finalCoordinate || 
                                 finalCoordinate.trim() === '' || 
                                 finalCoordinate === 'null') && 
                                item.subdistrict_coordinate && 
                                item.subdistrict_coordinate.trim() !== '' && 
                                item.subdistrict_coordinate !== 'null') {
                                finalCoordinate = item.subdistrict_coordinate;
                                fallbackSource = 'subdistrict';
                            }

                            if (finalCoordinate && typeof finalCoordinate === 'string' && finalCoordinate.includes(',')) {
                                const coords = finalCoordinate.split(',');
                                let lat = parseFloat(coords[0].trim());
                                let lng = parseFloat(coords[1].trim());

                                // Safeguard: Banyuwangi terletak di Lintang Selatan (-7.0 s/d -9.5), jika typo tanpa minus otomatis dinetralkan
                                if (lat > 7.0 && lat < 9.5) {
                                    lat = -lat;
                                }
                                const color = item.program_color ? item.program_color : '#3caea3';

                                if (!isNaN(lat) && !isNaN(lng)) {
                                    const statusLokasiBadge = 
                                        fallbackSource === 'subdistrict'
                                            ? '<span style="color: #e0833a; font-size: 11px;"><b>(Lokasi Default Desa)</b></span>'
                                            : (fallbackSource === 'poktan'
                                                ? '<span style="color: #d9534f; font-size: 11px;"><b>(Lokasi Default Poktan)</b></span>'
                                                : '<span style="color: #5cb85c; font-size: 11px;"><b>(Lokasi Presisi Bantuan)</b></span>');

                                    const imageHtml = item.picture && item.picture !== 'null' && item.picture.trim() !== '' 
                                        ? `<center><img src="/uploads/${item.picture}" style="width: auto; height: 100px; object-fit: cover; border-radius:4px;" onerror="this.style.display='none'"></center><br>` 
                                        : `<div class="text-muted text-center small mb-2"><i>Belum ada foto kegiatan</i></div>`;

                                    const marker = L.marker([lat, lng], {
                                        icon: createDataSupportMarkerIcon(color),
                                        programColor: color,
                                        draggable: false
                                    });

                                    let savedLatLng = L.latLng(lat, lng);
                                    let tempLatLng = L.latLng(lat, lng);
                                    let isEditMode = false;
                                    let currentBoundaryStatus = 'unknown'; // 'inside' | 'outside' | 'loading' | 'unknown'
                                    let currentBoundaryMsg = '';
                                    let checkLocationTimeout = null;

                                    const getViewPopupHtml = () => `
                                        ${imageHtml}
                                        <strong>Nama Petani:</strong> ${escapeHtml(item.farmer_name ?? '-')}<br>
                                        <strong>NIK Petani:</strong> ${escapeHtml(item.farmer_nik ?? (item.nik ?? '-'))}<br>
                                        <strong>Kelompok Tani:</strong> ${escapeHtml(item.farmer_group ?? '-')}<br>
                                        <strong>Kecamatan:</strong> ${escapeHtml(item.district ?? '-')}<br>
                                        <strong>Desa:</strong> ${escapeHtml(item.subdistrict ?? '-')}<br>
                                        <strong>Program:</strong> ${escapeHtml(item.program_name ?? '-')}<br>
                                        <strong>Bantuan:</strong> ${escapeHtml(String(item.unit ?? '-'))} ${escapeHtml(item.satuan ?? '')}<br>
                                        <strong>Tahun:</strong> ${escapeHtml(item.year ?? (item.tahun ?? '-'))}<br>
                                        <strong>Petugas:</strong> ${escapeHtml(item.officer_name ?? (item.employee_name ?? '-'))}<br>
                                        <strong>Status:</strong> ${escapeHtml(item.status ?? '-')}<br>
                                        <strong>Titik Peta:</strong> ${statusLokasiBadge}<br>
                                        <strong>Koordinat:</strong> ${savedLatLng.lat.toFixed(6)}, ${savedLatLng.lng.toFixed(6)}
                                        <div class="pt-2 border-top mt-2">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-location">
                                                <i class="fas fa-arrows-alt mr-1"></i> Edit / Geser Lokasi
                                            </button>
                                        </div>
                                    `;

                                    const getEditPopupHtml = () => {
                                        let alertBox = '';
                                        if (currentBoundaryStatus === 'loading') {
                                            alertBox = `<div class="alert alert-light py-1 px-2 mb-2 small border text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa batas wilayah desa...</div>`;
                                        } else if (currentBoundaryStatus === 'inside') {
                                            alertBox = `<div class="alert alert-success py-1 px-2 mb-2 small" style="background-color: #f0fdf4; border-color: #86efac; color: #15803d;"><i class="fas fa-check-circle mr-1"></i> <b>Sesuai:</b> Titik di dalam batas Desa ${escapeHtml(item.subdistrict || '')}</div>`;
                                        } else if (currentBoundaryStatus === 'outside') {
                                            alertBox = `<div class="alert alert-warning py-1 px-2 mb-2 small" style="background-color: #fffbeb; border-color: #fde68a; color: #b45309;"><i class="fas fa-exclamation-triangle mr-1"></i> <b>Perhatian:</b> Titik di luar batas Desa ${escapeHtml(item.subdistrict || '')} (Dipertanyakan)</div>`;
                                        }

                                        return `
                                            <div style="min-width:270px;">
                                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                                    <span class="font-weight-bold text-primary"><i class="fas fa-map-marker-alt mr-1"></i>Geser Lokasi Bantuan</span>
                                                    <span class="badge badge-warning" style="font-size:10px;">Mode Edit</span>
                                                </div>
                                                <div class="small text-muted mb-2">
                                                    <i class="fas fa-hand-pointer mr-1"></i> Geser/tarik marker pada peta atau masukkan koordinat baru:
                                                </div>
                                                ${alertBox}
                                                <div class="form-group mb-2">
                                                    <label class="mb-1 small font-weight-bold">Latitude</label>
                                                    <input type="text" class="form-control form-control-sm input-edit-lat" value="${tempLatLng.lat.toFixed(6)}">
                                                </div>
                                                <div class="form-group mb-2">
                                                    <label class="mb-1 small font-weight-bold">Longitude</label>
                                                    <input type="text" class="form-control form-control-sm input-edit-lng" value="${tempLatLng.lng.toFixed(6)}">
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                                    <button type="button" class="btn btn-sm btn-light btn-cancel-location">
                                                        <i class="fas fa-times mr-1"></i>Batal
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-success btn-save-location shadow-sm font-weight-bold">
                                                        <i class="fas fa-check mr-1"></i> Simpan Lokasi
                                                    </button>
                                                </div>
                                            </div>
                                        `;
                                    };

                                    function checkBoundaryForMarker(latVal, lngVal) {
                                        const subId = item.subdistrict_id;
                                        const subName = item.subdistrict;
                                        if (!subId && !subName) return;

                                        currentBoundaryStatus = 'loading';
                                        updateEditPopupContent();

                                        clearTimeout(checkLocationTimeout);
                                        checkLocationTimeout = setTimeout(() => {
                                            $.ajax({
                                                url: '/api/farmer-groups-check-coordinate',
                                                type: 'POST',
                                                headers: { Authorization: getAuthorization() },
                                                data: {
                                                    id_subdistrict: subId || '',
                                                    subdistrict_name: subName || '',
                                                    coordinate: `${latVal}, ${lngVal}`
                                                },
                                                success: function(res) {
                                                    currentBoundaryStatus = res.status === 'inside' ? 'inside' : 'outside';
                                                    currentBoundaryMsg = res.message || '';
                                                    updateEditPopupContent();
                                                },
                                                error: function() {
                                                    currentBoundaryStatus = 'unknown';
                                                    updateEditPopupContent();
                                                }
                                            });
                                        }, 200);
                                    }

                                    function updateEditPopupContent() {
                                        if (!isEditMode) return;
                                        const popup = marker.getPopup();
                                        if (!popup) return;

                                        const popupEl = popup.getElement();
                                        let isLatFocused = false;
                                        let isLngFocused = false;
                                        if (popupEl) {
                                            isLatFocused = $(popupEl).find('.input-edit-lat').is(':focus');
                                            isLngFocused = $(popupEl).find('.input-edit-lng').is(':focus');
                                        }

                                        marker.setPopupContent(getEditPopupHtml());
                                        refreshPopupHandlers();

                                        if (popupEl) {
                                            if (isLatFocused) $(popupEl).find('.input-edit-lat').focus();
                                            if (isLngFocused) $(popupEl).find('.input-edit-lng').focus();
                                        }
                                    }

                                    function executeSaveLocation(latVal, lngVal) {
                                        const $btn = marker.getPopup() && marker.getPopup().getElement() 
                                            ? $(marker.getPopup().getElement()).find('.btn-save-location') 
                                            : null;
                                        if ($btn) {
                                            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
                                        }

                                        fetch(`/dashboard/data-support/update-location/${item.id}`, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': getCsrfToken(),
                                                'X-Requested-With': 'XMLHttpRequest'
                                            },
                                            body: JSON.stringify({
                                                latitude: latVal,
                                                longitude: lngVal
                                            })
                                        })
                                        .then(async (res) => {
                                            const json = await res.json();
                                            if (!res.ok || !json.status) {
                                                throw new Error(json.message || 'Gagal update lokasi.');
                                            }
                                            return json;
                                        })
                                        .then(() => {
                                            savedLatLng = L.latLng(latVal, lngVal);
                                            tempLatLng = L.latLng(latVal, lngVal);
                                            item.koordinat = `${latVal}, ${lngVal}`;
                                            isEditMode = false;
                                            currentBoundaryStatus = 'unknown';
                                            marker.dragging.disable();
                                            marker.setPopupContent(getViewPopupHtml());
                                            refreshPopupHandlers();
                                            marker.openPopup();
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Berhasil Disimpan',
                                                text: 'Koordinat lokasi bantuan berhasil diperbarui.',
                                                timer: 2000,
                                                showConfirmButton: false
                                            });
                                        })
                                        .catch((err) => {
                                            if ($btn) {
                                                $btn.prop('disabled', false).html('<i class="fas fa-check mr-1"></i> Simpan Lokasi');
                                            }
                                            Swal.fire('Gagal', err.message || 'Gagal menyimpan koordinat.', 'error');
                                        });
                                    }

                                    function refreshPopupHandlers() {
                                        const popupEl = marker.getPopup() ? marker.getPopup().getElement() : null;
                                        if (!popupEl) return;

                                        const $popup = $(popupEl);

                                        $popup.find('.btn-edit-location').off('click').on('click', function () {
                                            isEditMode = true;
                                            tempLatLng = marker.getLatLng();
                                            marker.dragging.enable();
                                            marker.setPopupContent(getEditPopupHtml());
                                            refreshPopupHandlers();
                                            checkBoundaryForMarker(tempLatLng.lat, tempLatLng.lng);
                                        });

                                        $popup.find('.btn-cancel-location').off('click').on('click', function () {
                                            marker.setLatLng(savedLatLng);
                                            tempLatLng = L.latLng(savedLatLng.lat, savedLatLng.lng);
                                            isEditMode = false;
                                            currentBoundaryStatus = 'unknown';
                                            marker.dragging.disable();
                                            marker.setPopupContent(getViewPopupHtml());
                                            refreshPopupHandlers();
                                        });

                                        $popup.find('.input-edit-lat, .input-edit-lng').off('input').on('input', function () {
                                            const latVal = parseFloat($popup.find('.input-edit-lat').val());
                                            const lngVal = parseFloat($popup.find('.input-edit-lng').val());

                                            if (Number.isFinite(latVal) && Number.isFinite(lngVal) &&
                                                latVal >= -90 && latVal <= 90 &&
                                                lngVal >= -180 && lngVal <= 180) {
                                                tempLatLng = L.latLng(latVal, lngVal);
                                                marker.setLatLng(tempLatLng);
                                                checkBoundaryForMarker(latVal, lngVal);
                                            }
                                        });

                                        $popup.find('.btn-save-location').off('click').on('click', function () {
                                            const latVal = parseFloat($popup.find('.input-edit-lat').val());
                                            const lngVal = parseFloat($popup.find('.input-edit-lng').val());

                                            if (!Number.isFinite(latVal) || !Number.isFinite(lngVal) ||
                                                latVal < -90 || latVal > 90 || lngVal < -180 || lngVal > 180) {
                                                Swal.fire('Validasi', 'Latitude/Longitude tidak valid.', 'warning');
                                                return;
                                            }

                                            // Jika di luar batas desa: tampilkan dialog konfirmasi dengan opsi Paksa Simpan
                                            if (currentBoundaryStatus === 'outside') {
                                                Swal.fire({
                                                    title: 'Konfirmasi Lokasi',
                                                    html: `Titik koordinat berada di <b>luar batas administratif Desa ${escapeHtml(item.subdistrict || '')}</b>.<br><br>Apakah Anda yakin ingin <b>tetap menyimpan (paksa simpan)</b>?`,
                                                    icon: 'warning',
                                                    showCancelButton: true,
                                                    confirmButtonColor: '#10b981',
                                                    cancelButtonColor: '#6c757d',
                                                    confirmButtonText: '<i class="fas fa-check mr-1"></i> Ya, Tetap Simpan',
                                                    cancelButtonText: 'Batal / Geser Lagi',
                                                    reverseButtons: true
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        executeSaveLocation(latVal, lngVal);
                                                    }
                                                });
                                            } else {
                                                executeSaveLocation(latVal, lngVal);
                                            }
                                        });
                                    }

                                    marker.bindPopup(getViewPopupHtml());

                                    marker.on('popupopen', function () {
                                        refreshPopupHandlers();
                                    });

                                    marker.on('dragend', function () {
                                        tempLatLng = marker.getLatLng();
                                        marker.openPopup();
                                        marker.setPopupContent(getEditPopupHtml());
                                        refreshPopupHandlers();
                                        checkBoundaryForMarker(tempLatLng.lat, tempLatLng.lng);
                                    });

                                    masterHelpCluster.addLayer(marker);
                                }
                            }
                        });

                        setTimeout(() => {
                            try {
                                const b = masterHelpCluster.getBounds();
                                if (b.isValid()) {
                                    map.fitBounds(b, { padding: [30, 30], maxZoom: 14 });
                                }
                            } catch (e) {
                                console.warn('fitBounds gagal:', e);
                            }
                        }, 250);
                    }
                }
            });
        }

        function initGapDistrictCascade() {
            if ($('#filter-gap-district').length === 0) return;

            $.ajax({
                url: get_api_url() + '/distric',
                type: 'GET',
                headers: { Authorization: getAuthorization() },
                success: function (data) {
                    let districtSelect = $('#filter-gap-district');
                    districtSelect.empty().prop('disabled', false);
                    const listDistricts = data && data.data ? data.data : (data || []);
                    $.each(listDistricts, function (i, item) {
                        districtSelect.append(`<option value="${item.id}">${escapeHtml(item.name)}</option>`);
                    });
                    districtSelect.trigger('change.select2');
                },
                error: function () {
                    $('#filter-gap-district').empty().append('<option value="">Gagal memuat kecamatan</option>').prop('disabled', true);
                }
            });

            $('#filter-gap-district').on('change', function () {
                const selectedIds = $(this).val() || [];

                let subdistrictSelect = $('#filter-gap-subdistrict');
                if (selectedIds.length === 0) {
                    subdistrictSelect.empty().append('<option value="">Pilih kecamatan dulu...</option>').prop('disabled', true).trigger('change.select2');

                    if (typeof currentMapMode !== 'undefined' && currentMapMode === 'gap' && typeof globalMap !== 'undefined' && globalMap) {
                        loadGapData(globalMap);
                    }
                    updateProgramSummary();
                    return;
                }

                subdistrictSelect.empty().prop('disabled', false).append('<option value="">Memuat desa...</option>').trigger('change.select2');

                $.ajax({
                    url: get_api_url() + '/subdistric?id_districts=' + selectedIds.join(','),
                    type: 'GET',
                    headers: { Authorization: getAuthorization() },
                    success: function (data) {
                        subdistrictSelect.empty();
                        const listDesa = data || [];
                        if (listDesa.length === 0) {
                            subdistrictSelect.prop('disabled', true).append('<option value="">Tidak ada desa</option>').trigger('change.select2');
                            return;
                        }
                        subdistrictSelect.prop('disabled', false);
                        $.each(listDesa, function (i, item) {
                            subdistrictSelect.append(`<option value="${item.id}">${escapeHtml(item.name)}</option>`);
                        });
                        subdistrictSelect.trigger('change.select2');
                    },
                    error: function () {
                        subdistrictSelect.empty().prop('disabled', true).append('<option value="">Gagal memuat desa</option>').trigger('change.select2');
                    }
                });

                if (typeof currentMapMode !== 'undefined' && currentMapMode === 'gap' && typeof globalMap !== 'undefined' && globalMap) {
                    loadGapData(globalMap);
                }
                updateProgramSummary();
            });

            $('#filter-gap-subdistrict').on('change', function () {
                if (typeof currentMapMode !== 'undefined' && currentMapMode === 'gap' && typeof globalMap !== 'undefined' && globalMap) {
                    loadGapData(globalMap);
                }
                updateProgramSummary();
            });

            $('#btn-reset-gap-filter').on('click', function () {
                $('#filter-gap-district').val(null).trigger('change.select2');
                $('#filter-gap-subdistrict').val(null).trigger('change.select2').prop('disabled', true);
                $('#filter-gap-program').val(null).trigger('change.select2');
                $('#filter-gap-year').val(null).trigger('change.select2');
                $('input[name="poktan_status"][value="all"]').prop('checked', true).parent().addClass('active').siblings().removeClass('active');
                
                if (typeof currentMapMode !== 'undefined' && currentMapMode === 'gap' && typeof globalMap !== 'undefined' && globalMap) {
                    loadGapData(globalMap);
                }

                updateProgramSummary();
            });
        }

        function initDropdownFilters() {
            if ($('.filter-peta-bersih').length > 0) {
                $('#filter').select2({
                    width: '100%',
                    placeholder: 'Semua Program...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-map-district').select2({
                    width: '100%',
                    placeholder: 'Pilih Kecamatan...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-map-year').select2({
                    width: '100%',
                    placeholder: 'Semua Tahun...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-map-officer').select2({
                    width: '100%',
                    placeholder: 'Semua Petugas...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-gap-program').select2({
                    width: '100%',
                    placeholder: 'Semua Program...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-gap-year').select2({
                    width: '100%',
                    placeholder: 'Semua Tahun...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-gap-district').select2({
                    width: '100%',
                    placeholder: 'Pilih Kecamatan...',
                    allowClear: true,
                    closeOnSelect: false
                });
                $('#filter-gap-subdistrict').select2({
                    width: '100%',
                    placeholder: 'Pilih kecamatan dulu...',
                    allowClear: true,
                    closeOnSelect: false
                });
            }

            if ($('#filter-map-district').length > 0) {
                $.ajax({
                    url: '/api/distric',
                    type: 'GET',
                    headers: { Authorization: getAuthorization() },
                    success: function (data) {
                        let districtSelect = $('#filter-map-district');
                        districtSelect.empty(); 
                        let listDistricts = data.data ? data.data : data;
                        $.each(listDistricts, function (i, item) {
                            districtSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                        districtSelect.trigger('change.select2');
                    }
                });
            }

            initGapDistrictCascade();

            if ($('#filter-map-officer').length > 0) {
                $.ajax({
                    url: get_api_url() + '/employee?length=500',
                    type: 'GET',
                    headers: { Authorization: getAuthorization() },
                    success: function (res) {
                        let officerSelect = $('#filter-map-officer');
                        officerSelect.empty();
                        let employees = res.data ? res.data : res;
                        $.each(employees, function (i, item) {
                            officerSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                        officerSelect.trigger('change.select2');
                    }
                });
            }
        }

        $(document).ready(function () {
            if ($('#map-bantuan').length > 0) {
                globalMap = initializeMap();
                initDropdownFilters();
                
                loadData(globalMap);

                // Inisialisasi tampilan tabel rekapitulasi program dari data awal
                if (window.initialProgramsSummary && window.initialProgramsSummary.length > 0) {
                    renderProgramSummaryTable(window.initialProgramsSummary, 1);
                }
                updateProgramSummary();

                // Klik tombol paginasi tabel program bantuan («, ‹, angka, ›, »)
                $(document).on('click', '.btn-program-page', function (e) {
                    e.preventDefault();
                    const targetPage = parseInt($(this).data('page'), 10);
                    if (targetPage && targetPage !== currentProgramPage) {
                        renderProgramSummaryTable(currentProgramSummaryList, targetPage);
                    }
                });

                // Live search program di panel kiri
                $(document).on('input', '#program-search-box', function () {
                    const q = ($(this).val() || '').trim();
                    if (q.length > 0) {
                        $('#btn-clear-search-group').show();
                    } else {
                        $('#btn-clear-search-group').hide();
                    }
                    renderProgramCards(currentProgramSummaryList);
                });

                $(document).on('click', '#btn-clear-search', function () {
                    $('#program-search-box').val('');
                    $('#btn-clear-search-group').hide();
                    renderProgramCards(currentProgramSummaryList);
                });

                // Filter Subsektor di panel kiri
                $(document).on('click', '.subsektor-pill', function (e) {
                    e.preventDefault();
                    $('.subsektor-pill').removeClass('active');
                    $(this).addClass('active');
                    activeSubsektorFilter = $(this).data('category') || 'all';
                    renderProgramCards(currentProgramSummaryList);
                });

                // Klik Navigator Pita Timeline Tahun
                $(document).on('click', '.btn-timeline-year', function (e) {
                    e.preventDefault();
                    $('.btn-timeline-year').removeClass('active');
                    $(this).addClass('active');

                    const yearVal = $(this).data('year');
                    if (yearVal === 'all') {
                        $('#filter-map-year').val(null).trigger('change');
                        $('#filter-gap-year').val(null).trigger('change');
                        $('#timeline-active-count-badge').html('<i class="fas fa-layer-group mr-1.5"></i> ' + (currentProgramSummaryList.length) + ' Program Terdata');
                    } else {
                        $('#filter-map-year').val([String(yearVal)]).trigger('change');
                        $('#filter-gap-year').val([String(yearVal)]).trigger('change');
                        $('#timeline-active-count-badge').html('<i class="fas fa-calendar-check mr-1.5"></i> Tahun ' + yearVal);
                    }
                });

                // Klik kartu program untuk memfilter peta secara instan
                $(document).on('click', '.program-stat-card-item', function (e) {
                    const progId = $(this).data('program-id');
                    if (!progId) return;

                    const currentFilterVal = ($('#filter').val() || []).map(String);
                    const isAlreadySelectedOnly = currentFilterVal.length === 1 && currentFilterVal[0] === String(progId);

                    if (isAlreadySelectedOnly) {
                        // Toggle OFF: reset filter program (tampilkan semua program di peta)
                        $('#filter').val(null).trigger('change');
                    } else {
                        // Pilih program ini di select2 filter peta
                        $('#filter').val([String(progId)]).trigger('change');

                        // Jika sedang di mode Gap Analysis, alihkan ke Sebaran Bantuan
                        if ($('#tab-bantuan').length && !$('#tab-bantuan').hasClass('active')) {
                            $('#tab-bantuan').tab('show');
                        }

                        // Gulir halus ke peta HANYA pada layar mobile (< 992px)
                        if ($(window).width() < 992) {
                            const mapEl = $('#map-bantuan');
                            if (mapEl.length) {
                                $('html, body').animate({ scrollTop: mapEl.offset().top - 70 }, 400);
                            }
                        }
                    }
                });

                // Tombol reset filter program di header rekapitulasi
                $(document).on('click', '#btn-reset-program-filter', function (e) {
                    e.preventDefault();
                    $('#filter').val(null).trigger('change');
                });

                // Tombol toggle manual Buka/Ciutkan Rekapitulasi Program
                $(document).on('click', '#btn-toggle-program-expand', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const box = $('#program-summary-box');
                    box.toggleClass('is-expanded');
                    const isExp = box.hasClass('is-expanded');
                    $(this).find('.expand-text').html(isExp ? '<i class="fas fa-chevron-up mr-1"></i> Ciutkan' : '<i class="fas fa-chevron-down mr-1"></i> Buka Semua');
                });

                $('#filter, #filter-map-district, #filter-map-year, #filter-map-officer').on('change', function () {
                    if (currentMapMode === 'bantuan' && globalMap) {
                        loadData(globalMap);
                    }
                    syncSelectedProgramCards();
                    updateProgramSummary();
                });

                $('a[data-toggle="pill"], button[data-toggle="pill"], a[data-bs-toggle="pill"], button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
                    let target = $(e.target).attr('href') || $(e.target).attr('data-target') || $(e.target).data('bs-target');
                    
                    if (!target) {
                        const txt = $(e.target).text().toLowerCase();
                        if (txt.includes('gap')) target = '#mode-gap';
                        else target = '#mode-bantuan';
                    }

                    if (target === '#mode-gap' || target.includes('gap')) {
                        switchMapMode('gap', globalMap);
                    } else {
                        switchMapMode('bantuan', globalMap);
                    }

                    if (globalMap) {
                        setTimeout(function () {
                            try { globalMap.invalidateSize(); } catch (e) {}
                        }, 150);
                    }

                    updateProgramSummary();
                });

                $('input[name="poktan_status"]').on('change', function () {
                    if (currentMapMode === 'gap' && globalMap) {
                        loadGapData(globalMap);
                    }
                    updateProgramSummary();
                });

                $('#filter-gap-program, #filter-gap-year').on('change', function () {
                    if (currentMapMode === 'gap' && globalMap) {
                        loadGapData(globalMap);
                    }
                    updateProgramSummary();
                });
            }
        });
    </script>
@endpush