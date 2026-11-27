/**
 * SINORMATANI Unified Photo & Smart Coordinate Helper
 * Diadaptasi & ditingkatkan dari modul SILILA:
 * - Universal Coordinate Parser (DD, DD koma ID, DMS, DDM, Labeled Lat/Lng, UTM 49S/50S, TM-3° BPN 49.2/50.1, CEA EPSG:6933, Google Maps URL)
 * - Auto-Guard Kab. Banyuwangi (Auto-swap Lng/Lat terbalik, auto-koreksi lupa tanda minus LS)
 * - Ekstraksi GPS dari Foto 2 Tahap:
 *   1) EXIF GPS original via exifr (lazy-load + fallback CDN)
 *   2) OCR Watermark OpenCamera / Timestamp / GPS Map Camera via Tesseract.js v5 + Canvas multi-pass preprocessing
 * - Kompresi & Resize Otomatis Client-Side (setelah EXIF & OCR dibaca) agar foto kamera HP / clipboard selalu lolos batas 5MB
 * - Support Kamera Langsung, Galeri, Drag & Drop, Paste Gambar (Ctrl+V / Cmd+V), GPS Perangkat, & Shareloc WA Resolver
 * - Dua mode widget terpadu:
 *   1) mountPhotoCoordWidget(): untuk modul upload foto dokumentasi + koordinat (Alsintan Publik, Alsintan Admin, Data Bantuan)
 *   2) mountSmartCoordInput(): untuk modul input koordinat pintar tanpa simpan foto (Kelompok Tani, Sebaran Tanaman)
 */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.SinormaCoordHelper = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    // Bounding box indikatif Kab. Banyuwangi (dengan margin aman di perbatasan)
    const BWI_BOUNDS = {
        latMin: -8.95,
        latMax: -7.65,
        lngMin: 113.60,
        lngMax: 114.70
    };

    // Bounding box indikatif Indonesia (untuk disambiguasi OCR)
    const ID_BOUNDS = {
        latMin: -11.5,
        latMax: 6.5,
        lngMin: 94.5,
        lngMax: 141.5
    };

    const PROJ_DEFS = {
        'EPSG:4326': '+proj=longlat +datum=WGS84 +no_defs',
        'EPSG:6933': '+proj=cea +lon_0=0 +lat_ts=30 +x_0=0 +y_0=0 +datum=WGS84 +units=m +no_defs',
        'EPSG:32749': '+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs',
        'EPSG:32750': '+proj=utm +zone=50 +south +datum=WGS84 +units=m +no_defs',
        'EPSG:23836': '+proj=tmerc +lat_0=0 +lon_0=112.5 +k=0.9999 +x_0=200000 +y_0=1500000 +ellps=WGS84 +towgs84=0,0,0,0,0,0,0 +units=m +no_defs',
        'EPSG:23837': '+proj=tmerc +lat_0=0 +lon_0=115.5 +k=0.9999 +x_0=200000 +y_0=1500000 +ellps=WGS84 +towgs84=0,0,0,0,0,0,0 +units=m +no_defs'
    };

    const SCRIPT_URLS = {
        exifr: [
            'https://cdn.jsdelivr.net/npm/exifr@7.1.3/dist/lite.umd.js',
            'https://unpkg.com/exifr@7.1.3/dist/lite.umd.js'
        ],
        tesseract: [
            'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js',
            'https://unpkg.com/tesseract.js@5.1.1/dist/tesseract.min.js'
        ],
        proj4: [
            '/assets/scripts/proj4.min.js',
            'https://cdn.jsdelivr.net/npm/proj4@2.9.2/dist/proj4.min.js'
        ]
    };

    const loadedScripts = {};
    let tesseractWorkerPromise = null;

    function getProj4Instance(customProj4) {
        const p = customProj4 || (typeof proj4 !== 'undefined' ? proj4 : null);
        if (!p) return null;
        Object.keys(PROJ_DEFS).forEach(function (code) {
            if (!p.defs || !p.defs[code]) {
                try {
                    p.defs(code, PROJ_DEFS[code]);
                } catch (e) {}
            }
        });
        return p;
    }

    function isInBanyuwangi(lat, lng) {
        return (
            typeof lat === 'number' && typeof lng === 'number' &&
            !isNaN(lat) && !isNaN(lng) &&
            lat >= BWI_BOUNDS.latMin && lat <= BWI_BOUNDS.latMax &&
            lng >= BWI_BOUNDS.lngMin && lng <= BWI_BOUNDS.lngMax
        );
    }

    function isInIndonesia(lat, lng) {
        return (
            typeof lat === 'number' && typeof lng === 'number' &&
            !isNaN(lat) && !isNaN(lng) &&
            lat >= ID_BOUNDS.latMin && lat <= ID_BOUNDS.latMax &&
            lng >= ID_BOUNDS.lngMin && lng <= ID_BOUNDS.lngMax
        );
    }

    function isValidLatLng(lat, lng) {
        return (
            typeof lat === 'number' && typeof lng === 'number' &&
            isFinite(lat) && isFinite(lng) &&
            lat >= -90 && lat <= 90 &&
            lng >= -180 && lng <= 180 &&
            !(lat === 0 && lng === 0)
        );
    }

    function roundCoord(val) {
        return Math.round(val * 1000000) / 1000000;
    }

    function formatCoordString(lat, lng) {
        return Number(lat).toFixed(6) + ', ' + Number(lng).toFixed(6);
    }

    function formatBytes(bytes) {
        if (!bytes || bytes < 1024) return (bytes || 0) + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function toFloat(str) {
        if (typeof str === 'number') return str;
        if (!str && str !== 0) return NaN;
        let s = String(str).trim()
            .replace(/[−–—]/g, '-')
            .replace(/\s+/g, '');
        if (s.indexOf(',') !== -1 && s.indexOf('.') === -1) {
            s = s.replace(',', '.');
        }
        return parseFloat(s);
    }

    function convertProjectedToLatLng(epsgCode, x, y, customProj4) {
        const p = getProj4Instance(customProj4);
        if (!p) return null;
        const nx = toFloat(x);
        const ny = toFloat(y);
        if (!isFinite(nx) || !isFinite(ny)) return null;
        try {
            const res = p(epsgCode, 'EPSG:4326', [nx, ny]);
            if (!res || !isFinite(res[0]) || !isFinite(res[1])) return null;
            const lat = res[1];
            const lng = res[0];
            if (!isValidLatLng(lat, lng)) return null;
            return { lat: roundCoord(lat), lng: roundCoord(lng) };
        } catch (e) {
            return null;
        }
    }

    function normalizeText(raw) {
        if (!raw) return '';
        return String(raw)
            .replace(/[\u2018\u2019\u2032\u00B4`]/g, "'")
            .replace(/[\u201C\u201D\u2033]/g, '"')
            .replace(/''/g, '"')
            .replace(/[\u2212\u2013\u2014]/g, '-')
            .replace(/[\u00BA\u02DA\u030A]/g, '°')
            .replace(/\u00A0/g, ' ')
            .trim();
    }

    function applyBanyuwangiGuard(lat, lng, meta) {
        const warnings = (meta && Array.isArray(meta.warnings)) ? meta.warnings.slice() : [];
        let finalLat = lat;
        let finalLng = lng;
        let swapped = false;
        let signFixed = false;
        const hasExplicitNorth = !!(meta && meta.explicitNorth);

        // 1. Auto-swap jika tertukar (Lng, Lat): mis. (114.025, -8.288)
        if (Math.abs(finalLat) > 90 && Math.abs(finalLng) <= 90) {
            const tmp = finalLat;
            finalLat = finalLng;
            finalLng = tmp;
            swapped = true;
            warnings.push('Urutan Longitude & Latitude terdeteksi terbalik dan otomatis disesuaikan.');
        }

        // 2. Auto-koreksi jika lupa tanda minus (-) Lintang Selatan Banyuwangi
        if (
            !hasExplicitNorth &&
            finalLat >= 7.65 && finalLat <= 8.95 &&
            finalLng >= BWI_BOUNDS.lngMin && finalLng <= BWI_BOUNDS.lngMax
        ) {
            finalLat = -finalLat;
            signFixed = true;
            warnings.push('Tanda minus (-) Lintang Selatan otomatis dikoreksi ke wilayah Banyuwangi (' + roundCoord(finalLat) + ').');
        }

        if (!isValidLatLng(finalLat, finalLng)) {
            return null;
        }

        const inBwi = isInBanyuwangi(finalLat, finalLng);
        if (!inBwi) {
            warnings.push('Koordinat berada di luar batas wilayah Kab. Banyuwangi. Pastikan angka dan tanda minus sudah benar.');
        }

        return {
            lat: roundCoord(finalLat),
            lng: roundCoord(finalLng),
            format: (meta && meta.format) || 'DD',
            formatLabel: (meta && meta.formatLabel) || 'Decimal Degrees (LatLng)',
            rawMatched: (meta && meta.rawMatched) || '',
            inBanyuwangi: inBwi,
            swapped: swapped,
            signFixed: signFixed,
            warnings: warnings
        };
    }

    function parseGoogleMapsUrl(rawText) {
        const urlMatch = rawText.match(/https?:\/\/[^\s<>"']+/i);
        if (!urlMatch) return null;

        const cleanUrl = urlMatch[0].replace(/[.,;)\]}]+$/, '');
        let parsedUrl;
        try {
            parsedUrl = new URL(cleanUrl);
        } catch (e) {
            return null;
        }

        const host = parsedUrl.hostname.toLowerCase();
        const isMapsHost = (
            host === 'maps.app.goo.gl' ||
            host === 'maps.google.com' ||
            host === 'maps.google.co.id' ||
            host === 'g.page' ||
            host === 'share.google' ||
            (host === 'goo.gl' && parsedUrl.pathname.indexOf('/maps') === 0) ||
            ((host === 'www.google.com' || host === 'google.com' || host === 'www.google.co.id' || host === 'google.co.id') &&
                (parsedUrl.pathname.indexOf('/maps') === 0 || parsedUrl.pathname.indexOf('/url') === 0))
        );

        if (!isMapsHost) return null;

        let decoded = cleanUrl;
        try {
            decoded = decodeURIComponent(cleanUrl);
        } catch (e) {}

        let m = decoded.match(/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/);
        if (m) {
            return applyBanyuwangiGuard(parseFloat(m[1]), parseFloat(m[2]), {
                format: 'GMAPS_URL',
                formatLabel: 'Link Google Maps (Pin)',
                rawMatched: m[0]
            });
        }

        const keys = ['q', 'query', 'll', 'center', 'sll', 'destination', 'daddr', 'viewpoint'];
        for (let i = 0; i < keys.length; i++) {
            const val = parsedUrl.searchParams.get(keys[i]);
            if (val) {
                const sub = parseDmsOrDdm(val, false) || parsePlainDD(val);
                if (sub) {
                    sub.format = 'GMAPS_URL';
                    sub.formatLabel = 'Link Google Maps / Shareloc';
                    return sub;
                }
            }
        }

        let decodedPath = parsedUrl.pathname.replace(/\+/g, ' ');
        try {
            decodedPath = decodeURIComponent(decodedPath);
        } catch (e) {}
        const fromPath = parseDmsOrDdm(decodedPath, false) || parsePlainDD(decodedPath);
        if (fromPath) {
            fromPath.format = 'GMAPS_URL';
            fromPath.formatLabel = 'Link Google Maps (Path)';
            return fromPath;
        }

        m = decoded.match(/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/);
        if (m) {
            return applyBanyuwangiGuard(parseFloat(m[1]), parseFloat(m[2]), {
                format: 'GMAPS_URL',
                formatLabel: 'Link Google Maps (Viewport)',
                rawMatched: m[0]
            });
        }

        return {
            needsServerResolve: true,
            url: cleanUrl,
            format: 'GMAPS_SHORTLINK',
            formatLabel: 'Shortlink Google Maps / Shareloc WA'
        };
    }

    function dmsToDecimal(deg, min, sec, signOrDir) {
        const d = Math.abs(toFloat(deg));
        const mn = toFloat(min);
        const sc = toFloat(sec || 0);
        if (!isFinite(d) || !isFinite(mn) || !isFinite(sc)) return NaN;
        if (mn < 0 || mn >= 60 || sc < 0 || sc >= 60) return NaN;

        let dec = d + (mn / 60) + (sc / 3600);
        const dir = signOrDir ? String(signOrDir).toUpperCase().trim() : '';
        if (dir === '-' || dir === 'S' || dir === 'LS' || dir === 'W' || dir === 'BB') {
            dec = -dec;
        }
        return dec;
    }

    function tryRecoverOcrDegreeZero(rawDeg, rawMin, isLng) {
        const degAbs = Math.abs(parseInt(rawDeg, 10));
        const hasMinus = String(rawDeg).trim().charAt(0) === '-';
        const maxDeg = isLng ? 180 : 90;

        if (!isNaN(degAbs) && degAbs <= maxDeg && rawMin !== null && rawMin !== undefined && rawMin !== '') {
            return { sign: hasMinus ? '-' : '', deg: degAbs, min: parseInt(rawMin, 10) };
        }

        const digits = String(rawDeg).replace(/[^0-9]/g, '');
        if (!isLng && digits.length >= 3 && digits.length <= 4) {
            const candidates = [
                { d: digits.slice(0, 1), sep: digits.slice(1, 2), m: digits.slice(2) },
                { d: digits.slice(0, 2), sep: digits.slice(2, 3), m: digits.slice(3) }
            ];
            for (let i = 0; i < candidates.length; i++) {
                const c = candidates[i];
                const dv = parseInt(c.d, 10);
                const mv = parseInt(c.m, 10);
                if (c.sep === '0' && c.m.length >= 1 && c.m.length <= 2 && dv <= 15 && mv < 60) {
                    return { sign: hasMinus ? '-' : '', deg: dv, min: mv };
                }
            }
        }
        if (isLng && digits.length >= 5 && digits.length <= 6) {
            const d3 = digits.slice(0, 3);
            const sep = digits.slice(3, 4);
            const mRest = digits.slice(4);
            const dv = parseInt(d3, 10);
            const mv = parseInt(mRest, 10);
            if (sep === '0' && mRest.length >= 1 && mRest.length <= 2 && dv >= 94 && dv <= 142 && mv < 60) {
                return { sign: hasMinus ? '-' : '', deg: dv, min: mv };
            }
        }
        return null;
    }

    function parseDmsOrDdm(text, ocrMode) {
        const clean = normalizeText(text);

        const dmsSuffixDir = /(\d{1,2})\s*(?:°|[oO*°]|\s)\s*(\d{1,2})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?\s*(LS|LU|[NS])[\s,;|/]+(\d{1,3})\s*(?:°|[oO*°]|\s)\s*(\d{1,2})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?\s*(BT|BB|[EW])/i;
        let m = clean.match(dmsSuffixDir);
        if (m) {
            const lat = dmsToDecimal(m[1], m[2], m[3], m[4]);
            const lng = dmsToDecimal(m[5], m[6], m[7], m[8]);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DMS',
                    formatLabel: 'DMS (Derajat Menit Detik)',
                    rawMatched: m[0],
                    explicitNorth: /^(N|LU)$/i.test(m[4])
                });
            }
        }

        const dmsPrefixDir = /(LS|LU|[NS])\s*(\d{1,2})\s*(?:°|[oO*]|\s)\s*(\d{1,2})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?[\s,;|/]+(BT|BB|[EW])\s*(\d{1,3})\s*(?:°|[oO*]|\s)\s*(\d{1,2})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?/i;
        m = clean.match(dmsPrefixDir);
        if (m) {
            const lat = dmsToDecimal(m[2], m[3], m[4], m[1]);
            const lng = dmsToDecimal(m[6], m[7], m[8], m[5]);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DMS',
                    formatLabel: 'DMS (Derajat Menit Detik)',
                    rawMatched: m[0],
                    explicitNorth: /^(N|LU)$/i.test(m[1])
                });
            }
        }

        const dmsSigned = /([+-]?\d{1,2})\s*(?:°|[oO*®˚]|\s+)\s*(\d{1,2})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?[\s,;|/]+([+-]?\d{1,3})\s*(?:°|[oO*®˚]|\s+)\s*(\d{1,2})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?/;
        m = clean.match(dmsSigned);
        if (m) {
            const latSign = m[1].charAt(0) === '-' ? '-' : '+';
            const lngSign = m[4].charAt(0) === '-' ? '-' : '+';
            const lat = dmsToDecimal(m[1], m[2], m[3], latSign);
            const lng = dmsToDecimal(m[4], m[5], m[6], lngSign);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DMS',
                    formatLabel: 'DMS (Timestamp / Geotag)',
                    rawMatched: m[0]
                });
            }
        }

        if (ocrMode) {
            const ocrDmsZero = /([+-]?\d{3,4})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?[\s,;|/]+([+-]?\d{5,6})\s*[']\s*(\d{1,2}(?:[.,]\d+)?)\s*"?/;
            m = clean.match(ocrDmsZero);
            if (m) {
                const latRec = tryRecoverOcrDegreeZero(m[1], '', false);
                const lngRec = tryRecoverOcrDegreeZero(m[3], '', true);
                if (latRec && lngRec) {
                    const lat = dmsToDecimal(latRec.deg, latRec.min, m[2], latRec.sign || '+');
                    const lng = dmsToDecimal(lngRec.deg, lngRec.min, m[4], lngRec.sign || '+');
                    if (isValidLatLng(lat, lng)) {
                        return applyBanyuwangiGuard(lat, lng, {
                            format: 'DMS',
                            formatLabel: 'DMS (OCR Terkoreksi)',
                            rawMatched: m[0]
                        });
                    }
                }
            }

            const ocrDmsFlexible = /([+-]?\d{1,4})\s*(?:[°oO*®˚\s]{0,2})(\d{1,2})?\s*['!|lI]\s*(\d{1,2}(?:[.,]\d+)?)\s*(?:"|''|”)?[\s,;|/]+([+-]?\d{2,6})\s*(?:[°oO*®˚\s]{0,2})(\d{1,2})?\s*['!|lI]\s*(\d{1,2}(?:[.,]\d+)?)\s*(?:"|''|”)?/;
            m = clean.match(ocrDmsFlexible);
            if (m) {
                const latRec = tryRecoverOcrDegreeZero(m[1], m[2], false);
                const lngRec = tryRecoverOcrDegreeZero(m[4], m[5], true);
                if (latRec && lngRec) {
                    const lat = dmsToDecimal(latRec.deg, latRec.min, m[3], latRec.sign || '+');
                    const lng = dmsToDecimal(lngRec.deg, lngRec.min, m[6], lngRec.sign || '+');
                    if (isValidLatLng(lat, lng) && isInIndonesia(Math.abs(lat) > 0 ? -Math.abs(lat) : lat, lng)) {
                        return applyBanyuwangiGuard(lat, lng, {
                            format: 'DMS',
                            formatLabel: 'DMS (OCR Terkoreksi)',
                            rawMatched: m[0]
                        });
                    }
                }
            }

            const ocrDmsNoQuote = /([+-]?\d{1,2})\s*[°oO*]\s*(\d{1,2})\s+(\d{1,2}(?:[.,]\d+)?)\s*"?\s*(LS|LU|[NS])?[\s,;|/]+([+-]?\d{1,3})\s*[°oO*]\s*(\d{1,2})\s+(\d{1,2}(?:[.,]\d+)?)\s*"?\s*(BT|BB|[EW])?/i;
            m = clean.match(ocrDmsNoQuote);
            if (m) {
                const latDir = m[4] || (m[1].charAt(0) === '-' ? '-' : '+');
                const lngDir = m[8] || (m[5].charAt(0) === '-' ? '-' : '+');
                const lat = dmsToDecimal(m[1], m[2], m[3], latDir);
                const lng = dmsToDecimal(m[5], m[6], m[7], lngDir);
                if (isValidLatLng(lat, lng)) {
                    return applyBanyuwangiGuard(lat, lng, {
                        format: 'DMS',
                        formatLabel: 'DMS (OCR)',
                        rawMatched: m[0],
                        explicitNorth: /^(N|LU)$/i.test(m[4] || '')
                    });
                }
            }
        }

        const ddmRegex = /([+-]?\d{1,2})\s*°\s*(\d{1,2}[.,]\d+)\s*'?\s*(LS|LU|[NS])?[\s,;|/]+([+-]?\d{1,3})\s*°\s*(\d{1,2}[.,]\d+)\s*'?\s*(BT|BB|[EW])?/i;
        m = clean.match(ddmRegex);
        if (m) {
            const latDir = m[3] || (m[1].charAt(0) === '-' ? '-' : '+');
            const lngDir = m[6] || (m[4].charAt(0) === '-' ? '-' : '+');
            const lat = dmsToDecimal(m[1], m[2], 0, latDir);
            const lng = dmsToDecimal(m[4], m[5], 0, lngDir);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DDM',
                    formatLabel: 'DDM (Derajat Menit Desimal)',
                    rawMatched: m[0],
                    explicitNorth: /^(N|LU)$/i.test(m[3] || '')
                });
            }
        }

        const dmsSpaceDir = /(\d{1,2})\s+(\d{1,2})\s+(\d{1,2}(?:[.,]\d+)?)\s*(LS|LU|[NS])[\s,;|/]+(\d{1,3})\s+(\d{1,2})\s+(\d{1,2}(?:[.,]\d+)?)\s*(BT|BB|[EW])/i;
        m = clean.match(dmsSpaceDir);
        if (m) {
            const lat = dmsToDecimal(m[1], m[2], m[3], m[4]);
            const lng = dmsToDecimal(m[5], m[6], m[7], m[8]);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DMS',
                    formatLabel: 'DMS (Format Spasi)',
                    rawMatched: m[0],
                    explicitNorth: /^(N|LU)$/i.test(m[4])
                });
            }
        }

        return null;
    }

    function parseLabeledDD(text) {
        const clean = normalizeText(text);
        const latRegex = /(?:lat(?:itude)?|lintang)\s*[:=]?\s*([+-]?\d{1,2}[.,]\d{2,})\s*°?\s*(LS|LU|[NS])?/i;
        const lngRegex = /(?:lon(?:g(?:itude)?)?|lng|bujur)\s*[:=]?\s*([+-]?\d{1,3}[.,]\d{2,})\s*°?\s*(BT|BB|[EW])?/i;

        const mLat = clean.match(latRegex);
        const mLng = clean.match(lngRegex);
        if (mLat && mLng) {
            let lat = toFloat(mLat[1]);
            let lng = toFloat(mLng[1]);
            if (mLat[2] && /^(S|LS)$/i.test(mLat[2])) lat = -Math.abs(lat);
            if (mLng[2] && /^(W|BB)$/i.test(mLng[2])) lng = -Math.abs(lng);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DD_LABELED',
                    formatLabel: 'Decimal Degrees (Berlabel)',
                    rawMatched: mLat[0] + ' ' + mLng[0],
                    explicitNorth: !!(mLat[2] && /^(N|LU)$/i.test(mLat[2]))
                });
            }
        }
        return null;
    }

    function parseProjected(text, customProj4) {
        const clean = normalizeText(text);

        const utmExplicit = /(?:UTM\s*)?(49|50)\s*([SMKL])?[\s,;:|/]+(?:[XE]\s*[:=]?\s*)?(\d{6}(?:[.,]\d+)?)[\s,;:|/]+(?:[YN]\s*[:=]?\s*)?(\d{7}(?:[.,]\d+)?)/i;
        let m = clean.match(utmExplicit);
        if (m) {
            const zone = m[1];
            const epsg = zone === '49' ? 'EPSG:32749' : 'EPSG:32750';
            const conv = convertProjectedToLatLng(epsg, m[3], m[4], customProj4);
            if (conv) {
                return applyBanyuwangiGuard(conv.lat, conv.lng, {
                    format: 'UTM_' + zone + 'S',
                    formatLabel: 'UTM Zone ' + zone + 'S (' + epsg + ')',
                    rawMatched: m[0]
                });
            }
        }

        const tm3Explicit = /TM-?3°?\s*(?:BPN\s*)?(49\.2|50\.1)?[\s,;:|/]+(?:[XE]\s*[:=]?\s*)?(\d{5,6}(?:[.,]\d+)?)[\s,;:|/]+(?:[YN]\s*[:=]?\s*)?(\d{5,7}(?:[.,]\d+)?)/i;
        m = clean.match(tm3Explicit);
        if (m) {
            const zones = m[1] === '49.2' ? ['EPSG:23836'] : (m[1] === '50.1' ? ['EPSG:23837'] : ['EPSG:23836', 'EPSG:23837']);
            for (let i = 0; i < zones.length; i++) {
                const conv = convertProjectedToLatLng(zones[i], m[2], m[3], customProj4);
                if (conv && (zones.length === 1 || isInBanyuwangi(conv.lat, conv.lng))) {
                    const label = zones[i] === 'EPSG:23836' ? 'TM-3° BPN Zone 49.2' : 'TM-3° BPN Zone 50.1';
                    return applyBanyuwangiGuard(conv.lat, conv.lng, {
                        format: zones[i],
                        formatLabel: label,
                        rawMatched: m[0]
                    });
                }
            }
        }

        const bigPair = /([+-]?\d{6,8}(?:\.\d+)?)\s*[,;\s/|]+\s*([+-]?\d{6,8}(?:\.\d+)?)/;
        m = clean.match(bigPair);
        if (m) {
            const a = parseFloat(m[1]);
            const b = parseFloat(m[2]);

            if (a > 10000000 && a < 16000000 && b < -500000 && b > -1600000) {
                const conv = convertProjectedToLatLng('EPSG:6933', a, b, customProj4);
                if (conv) {
                    return applyBanyuwangiGuard(conv.lat, conv.lng, {
                        format: 'CEA',
                        formatLabel: 'CEA (EPSG:6933)',
                        rawMatched: m[0]
                    });
                }
            }

            let easting = null;
            let northing = null;
            if (a >= 100000 && a <= 900000 && b >= 8950000 && b <= 9250000) {
                easting = a;
                northing = b;
            } else if (b >= 100000 && b <= 900000 && a >= 8950000 && a <= 9250000) {
                easting = b;
                northing = a;
            }

            if (easting !== null && northing !== null) {
                const tryZones = [
                    { epsg: 'EPSG:32750', label: 'UTM Zone 50S (Auto)' },
                    { epsg: 'EPSG:32749', label: 'UTM Zone 49S (Auto)' }
                ];
                for (let i = 0; i < tryZones.length; i++) {
                    const conv = convertProjectedToLatLng(tryZones[i].epsg, easting, northing, customProj4);
                    if (conv && isInBanyuwangi(conv.lat, conv.lng)) {
                        return applyBanyuwangiGuard(conv.lat, conv.lng, {
                            format: tryZones[i].epsg,
                            formatLabel: tryZones[i].label,
                            rawMatched: m[0]
                        });
                    }
                }
            }
        }

        return null;
    }

    function parsePlainDD(text) {
        const clean = normalizeText(text);

        const ddDir = /(\d{1,3}[.,]\d{2,})\s*°?\s*(LS|LU|[NS])[\s,;|/]+(\d{1,3}[.,]\d{2,})\s*°?\s*(BT|BB|[EW])/i;
        let m = clean.match(ddDir);
        if (m) {
            let lat = toFloat(m[1]);
            let lng = toFloat(m[3]);
            if (/^(S|LS)$/i.test(m[2])) lat = -Math.abs(lat);
            if (/^(W|BB)$/i.test(m[4])) lng = -Math.abs(lng);
            if (isValidLatLng(lat, lng)) {
                return applyBanyuwangiGuard(lat, lng, {
                    format: 'DD',
                    formatLabel: 'Decimal Degrees (Arah)',
                    rawMatched: m[0],
                    explicitNorth: /^(N|LU)$/i.test(m[2])
                });
            }
        }

        const ddCommaId = /([+-]?\d{1,3},\d{3,})\s*°?\s*[;\s/|]+\s*([+-]?\d{1,3},\d{3,})\s*°?/;
        m = clean.match(ddCommaId);
        if (m) {
            const a = toFloat(m[1]);
            const b = toFloat(m[2]);
            const guarded = applyBanyuwangiGuard(a, b, {
                format: 'DD_ID',
                formatLabel: 'Decimal Degrees (Koma Indonesia)',
                rawMatched: m[0]
            });
            if (guarded) return guarded;
        }

        const ddDot = /([+-]?\d{1,3}\.\d{2,})\s*°?\s*[,;\s/|]+\s*([+-]?\d{1,3}\.\d{2,})\s*°?/;
        m = clean.match(ddDot);
        if (m) {
            const a = parseFloat(m[1]);
            const b = parseFloat(m[2]);
            const guarded = applyBanyuwangiGuard(a, b, {
                format: 'DD',
                formatLabel: 'Decimal Degrees (LatLng)',
                rawMatched: m[0]
            });
            if (guarded) return guarded;
        }

        return null;
    }

    function parseCoordinateText(rawText, options) {
        if (!rawText || !String(rawText).trim()) return null;
        const opts = options || {};
        const ocrMode = !!opts.ocrMode;
        const customProj4 = opts.proj4 || null;
        const text = String(rawText).trim();

        const fromUrl = parseGoogleMapsUrl(text);
        if (fromUrl) return fromUrl;

        const fromDms = parseDmsOrDdm(text, ocrMode);
        if (fromDms) return fromDms;

        const fromLabeled = parseLabeledDD(text);
        if (fromLabeled) return fromLabeled;

        const fromProj = parseProjected(text, customProj4);
        if (fromProj) return fromProj;

        const fromDD = parsePlainDD(text);
        if (fromDD) return fromDD;

        return null;
    }

    function looksLikeProjectedText(text) {
        return /(?:UTM|TM-?3|\d{6,8}[\s,;|/]+\d{6,8})/i.test(String(text || ''));
    }

    function loadScriptWithFallback(key, globalCheckFn) {
        if (globalCheckFn()) return Promise.resolve();
        if (loadedScripts[key]) return loadedScripts[key];

        const urls = SCRIPT_URLS[key] || [];
        loadedScripts[key] = new Promise(function (resolve, reject) {
            let index = 0;

            function tryNext() {
                if (globalCheckFn()) {
                    resolve();
                    return;
                }
                if (index >= urls.length) {
                    delete loadedScripts[key];
                    reject(new Error('Gagal memuat pustaka ' + key + '. Periksa koneksi internet Anda.'));
                    return;
                }
                const script = document.createElement('script');
                script.src = urls[index++];
                script.async = true;
                script.crossOrigin = 'anonymous';
                script.onload = function () {
                    if (globalCheckFn()) {
                        resolve();
                    } else {
                        tryNext();
                    }
                };
                script.onerror = function () {
                    tryNext();
                };
                document.head.appendChild(script);
            }

            tryNext();
        });

        return loadedScripts[key];
    }

    async function ensureProj4Loaded() {
        try {
            await loadScriptWithFallback('proj4', function () {
                return typeof proj4 !== 'undefined';
            });
            return typeof proj4 !== 'undefined' ? proj4 : null;
        } catch (e) {
            return null;
        }
    }

    async function parseCoordinateAsync(rawText, apiEndpoint) {
        const text = String(rawText || '').trim();
        if (!text) return null;

        if (looksLikeProjectedText(text) && typeof proj4 === 'undefined') {
            await ensureProj4Loaded();
        }

        const parsed = parseCoordinateText(text);
        if (!parsed) return null;

        if (parsed.needsServerResolve && parsed.url) {
            return resolveGoogleMapsLink(parsed.url, apiEndpoint);
        }
        return parsed;
    }

    /**
     * Tahap 1 Ekstraksi Foto: Baca Metadata EXIF GPS di browser (instan & gratis).
     */
    async function extractExifGps(file) {
        try {
            await loadScriptWithFallback('exifr', function () {
                return typeof window !== 'undefined' && typeof window.exifr !== 'undefined';
            });

            const gps = await window.exifr.gps(file);
            if (gps && typeof gps.latitude === 'number' && typeof gps.longitude === 'number' && isValidLatLng(gps.latitude, gps.longitude)) {
                let metaInfo = {};
                try {
                    const parsedMeta = await window.exifr.parse(file, ['DateTimeOriginal', 'Make', 'Model']);
                    if (parsedMeta) metaInfo = parsedMeta;
                } catch (e) {}

                const guarded = applyBanyuwangiGuard(gps.latitude, gps.longitude, {
                    format: 'EXIF_GPS',
                    formatLabel: 'Metadata EXIF GPS (Foto Asli)',
                    rawMatched: roundCoord(gps.latitude) + ', ' + roundCoord(gps.longitude)
                });
                if (guarded) {
                    guarded.source = 'exif';
                    guarded.exifMeta = {
                        camera: [metaInfo.Make, metaInfo.Model].filter(Boolean).join(' ') || null,
                        takenAt: metaInfo.DateTimeOriginal ? String(metaInfo.DateTimeOriginal) : null
                    };
                    return guarded;
                }
            }
        } catch (err) {
            // Tidak ada EXIF -> lanjut ke OCR
        }
        return null;
    }

    function loadImageElement(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = function () {
                URL.revokeObjectURL(url);
                resolve(img);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('File gambar tidak dapat dibaca oleh browser.'));
            };
            img.src = url;
        });
    }

    function buildPreprocessedCanvas(img, cropRect, mode) {
        const sx = Math.max(0, Math.floor(cropRect.x));
        const sy = Math.max(0, Math.floor(cropRect.y));
        const sw = Math.max(1, Math.min(img.naturalWidth - sx, Math.floor(cropRect.w)));
        const sh = Math.max(1, Math.min(img.naturalHeight - sy, Math.floor(cropRect.h)));

        let scale = 1;
        if (sw < 1100) {
            scale = Math.min(2.2, 1500 / sw);
        } else if (sw > 1800) {
            scale = 1600 / sw;
        }

        const cw = Math.max(1, Math.round(sw * scale));
        const ch = Math.max(1, Math.round(sh * scale));

        const canvas = document.createElement('canvas');
        canvas.width = cw;
        canvas.height = ch;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, sx, sy, sw, sh, 0, 0, cw, ch);

        if (mode === 'raw') {
            return { canvas: canvas, isBrightTextLikely: false };
        }

        const imgData = ctx.getImageData(0, 0, cw, ch);
        const data = imgData.data;
        const len = data.length;
        let sumLum = 0;
        let brightCount = 0;
        const pixelCount = len / 4;

        const lums = new Uint8Array(pixelCount);
        for (let i = 0, p = 0; i < len; i += 4, p++) {
            const lum = Math.round(0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]);
            lums[p] = lum;
            sumLum += lum;
            if (lum >= 210) brightCount++;
        }

        const avgLum = sumLum / pixelCount;
        const isBrightTextLikely = (avgLum < 155 && brightCount > pixelCount * 0.004);

        if (mode === 'invert-contrast') {
            const lowCut = Math.max(150, Math.min(205, avgLum + 55));
            for (let i = 0, p = 0; i < len; i += 4, p++) {
                const l = lums[p];
                let out;
                if (l >= lowCut) {
                    const ratio = (l - lowCut) / Math.max(1, 255 - lowCut);
                    out = Math.max(0, Math.round(255 * (1 - Math.min(1, ratio * 1.45))));
                } else {
                    out = 255;
                }
                data[i] = out;
                data[i + 1] = out;
                data[i + 2] = out;
                data[i + 3] = 255;
            }
        } else if (mode === 'invert-soft') {
            for (let i = 0, p = 0; i < len; i += 4, p++) {
                let inv = 255 - lums[p];
                inv = Math.max(0, Math.min(255, Math.round((inv - 128) * 1.6 + 128)));
                data[i] = inv;
                data[i + 1] = inv;
                data[i + 2] = inv;
                data[i + 3] = 255;
            }
        } else if (mode === 'contrast') {
            for (let i = 0, p = 0; i < len; i += 4, p++) {
                let c = Math.max(0, Math.min(255, Math.round((lums[p] - 128) * 1.7 + 128)));
                data[i] = c;
                data[i + 1] = c;
                data[i + 2] = c;
                data[i + 3] = 255;
            }
        }

        ctx.putImageData(imgData, 0, 0);
        return { canvas: canvas, isBrightTextLikely: isBrightTextLikely };
    }

    async function getTesseractWorker(onProgress) {
        await loadScriptWithFallback('tesseract', function () {
            return typeof window !== 'undefined' && typeof window.Tesseract !== 'undefined';
        });

        if (!tesseractWorkerPromise) {
            tesseractWorkerPromise = (async function () {
                const worker = await window.Tesseract.createWorker('eng', 1, {
                    logger: function (m) {
                        if (typeof onProgress === 'function' && m && m.status) {
                            const pct = typeof m.progress === 'number' ? Math.round(m.progress * 100) : null;
                            if (m.status === 'loading tesseract core' || m.status === 'loading language traineddata') {
                                onProgress('Memuat mesin OCR (sekali unduh, tersimpan di cache browser)...', pct !== null ? Math.min(45, Math.round(pct * 0.45)) : null);
                            }
                        }
                    }
                });
                await worker.setParameters({
                    tessedit_pageseg_mode: '6'
                });
                return worker;
            })().catch(function (err) {
                tesseractWorkerPromise = null;
                throw err;
            });
        }

        return tesseractWorkerPromise;
    }

    async function extractWatermarkOcr(file, onProgress) {
        const notify = typeof onProgress === 'function' ? onProgress : function () {};

        notify('Menyiapkan pratinjau gambar untuk OCR...', 15);
        const img = await loadImageElement(file);
        const w = img.naturalWidth;
        const h = img.naturalHeight;

        const regions = [
            {
                name: 'Watermark Bawah',
                rect: { x: 0, y: Math.floor(h * 0.72), w: w, h: Math.ceil(h * 0.28) }
            },
            {
                name: 'Watermark Atas',
                rect: { x: 0, y: 0, w: w, h: Math.ceil(h * 0.26) }
            },
            {
                name: 'Seluruh Gambar',
                rect: { x: 0, y: 0, w: w, h: h }
            }
        ];

        notify('Memuat mesin OCR Tesseract.js...', 25);
        const worker = await getTesseractWorker(notify);

        let lastOcrText = '';
        const bottomRaw = buildPreprocessedCanvas(img, regions[0].rect, 'raw');
        const previewDataUrl = bottomRaw.canvas.toDataURL('image/jpeg', 0.85);

        const totalSteps = 5;
        let step = 0;

        for (let r = 0; r < regions.length; r++) {
            const region = regions[r];
            const probe = buildPreprocessedCanvas(img, region.rect, 'invert-contrast');
            const modes = r < 2
                ? (probe.isBrightTextLikely ? ['invert-contrast', 'invert-soft', 'contrast'] : ['contrast', 'invert-contrast'])
                : ['contrast', 'invert-contrast'];

            for (let mIdx = 0; mIdx < modes.length; mIdx++) {
                step++;
                const mode = modes[mIdx];
                const pct = Math.min(95, 45 + Math.round((step / totalSteps) * 50));
                notify('Memindai ' + region.name + ' (' + (mIdx + 1) + '/' + modes.length + ')...', pct);

                const built = (mIdx === 0 && mode === 'invert-contrast')
                    ? probe
                    : buildPreprocessedCanvas(img, region.rect, mode);

                const result = await worker.recognize(built.canvas);
                const text = (result && result.data && result.data.text) ? result.data.text.trim() : '';
                if (text) {
                    lastOcrText = text;
                    const parsed = parseCoordinateText(text, { ocrMode: true });
                    if (parsed && !parsed.needsServerResolve) {
                        const hitPreview = buildPreprocessedCanvas(img, region.rect, 'raw').canvas.toDataURL('image/jpeg', 0.85);
                        parsed.source = 'ocr';
                        parsed.ocrRegion = region.name;
                        parsed.ocrMode = mode;
                        parsed.ocrRawText = text;
                        parsed.previewDataUrl = hitPreview;
                        notify('Koordinat berhasil dibaca dari ' + region.name + '!', 100);
                        return parsed;
                    }
                }
            }
        }

        return {
            found: false,
            source: 'none',
            ocrRawText: lastOcrText,
            previewDataUrl: previewDataUrl
        };
    }

    async function extractCoordinateFromImage(file, onProgress) {
        const notify = typeof onProgress === 'function' ? onProgress : function () {};

        if (!file || !file.type || file.type.indexOf('image/') !== 0) {
            throw new Error('Berkas harus berupa gambar (JPG, PNG, atau WebP).');
        }

        notify('Memeriksa metadata GPS (EXIF) foto...', 8);
        const exifResult = await extractExifGps(file);
        if (exifResult) {
            notify('Koordinat GPS asli (EXIF) ditemukan!', 100);
            return exifResult;
        }

        notify('Metadata EXIF kosong. Memindai teks watermark koordinat (OCR)...', 12);
        return extractWatermarkOcr(file, notify);
    }

    /**
     * Kompresi & resize gambar client-side (wajib dipanggil SETELAH ekstraksi EXIF/OCR).
     * Menjaga ukuran file tetap aman di bawah batas server (5 MB) dan menormalkan nama file clipboard.
     */
    async function compressImageForUpload(file, options) {
        const opts = options || {};
        const maxDimension = opts.maxDimension || 1600;
        const triggerSizeBytes = opts.triggerSizeBytes || Math.round(2.0 * 1024 * 1024); // Kompres jika > 2 MB
        const hardCapBytes = opts.hardCapBytes || Math.round(4.5 * 1024 * 1024);         // Batas aman < 5 MB server
        const isClipboardPng = (!file.name || /^image\.(png|jpg|jpeg)$/i.test(file.name)) && file.type === 'image/png';
        const originalSize = file.size || 0;

        // Pastikan nama file valid jika berasal dari paste clipboard
        function buildFilename(ext) {
            const now = new Date();
            const pad = function (n) { return String(n).padStart(2, '0'); };
            const stamp = now.getFullYear() + pad(now.getMonth() + 1) + pad(now.getDate()) + '_' + pad(now.getHours()) + pad(now.getMinutes()) + pad(now.getSeconds());
            if (!file.name || /^image\.(png|jpe?g|webp)$/i.test(file.name)) {
                return 'foto_' + stamp + '.' + ext;
            }
            const base = file.name.replace(/\.[^.]+$/, '').replace(/[^A-Za-z0-9_-]/g, '_').slice(0, 50) || ('foto_' + stamp);
            return base + '.' + ext;
        }

        // Jika bukan gambar atau sudah kecil dan berformat didukung, tidak perlu re-encode
        const supportedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        const isUnsupportedType = supportedTypes.indexOf(file.type) === -1;

        if (!isUnsupportedType && !isClipboardPng && originalSize <= triggerSizeBytes) {
            return {
                file: file,
                compressed: false,
                originalSize: originalSize,
                finalSize: originalSize
            };
        }

        try {
            const img = await loadImageElement(file);
            const origW = img.naturalWidth;
            const origH = img.naturalHeight;

            if (!origW || !origH) {
                return { file: file, compressed: false, originalSize: originalSize, finalSize: originalSize };
            }

            // Jika dimensi kecil, format valid, dan ukuran <= hardCap, cukup rapikan nama file bila perlu
            if (!isUnsupportedType && originalSize <= triggerSizeBytes && Math.max(origW, origH) <= maxDimension) {
                if (isClipboardPng && originalSize <= 800 * 1024) {
                    const renamed = new File([file], buildFilename('png'), { type: 'image/png', lastModified: Date.now() });
                    return { file: renamed, compressed: false, originalSize: originalSize, finalSize: renamed.size };
                }
                return { file: file, compressed: false, originalSize: originalSize, finalSize: originalSize };
            }

            const renderToBlob = function (targetMaxDim, quality) {
                return new Promise(function (resolve) {
                    const ratio = Math.min(1, targetMaxDim / Math.max(origW, origH));
                    const w = Math.max(1, Math.round(origW * ratio));
                    const h = Math.max(1, Math.round(origH * ratio));
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                    ctx.drawImage(img, 0, 0, w, h);
                    canvas.toBlob(function (blob) {
                        resolve({ blob: blob, width: w, height: h });
                    }, 'image/jpeg', quality);
                });
            };

            const attempts = [
                { dim: maxDimension, q: 0.84 },
                { dim: maxDimension, q: 0.72 },
                { dim: 1280, q: 0.68 },
                { dim: 1024, q: 0.62 }
            ];

            let best = null;
            for (let i = 0; i < attempts.length; i++) {
                const res = await renderToBlob(attempts[i].dim, attempts[i].q);
                if (!res || !res.blob) continue;
                best = res;
                if (res.blob.size <= hardCapBytes) {
                    break;
                }
            }

            if (best && best.blob) {
                // Gunakan file hasil kompresi jika lebih kecil atau jika format awal tidak didukung / melebihi batas
                if (isUnsupportedType || originalSize > hardCapBytes || best.blob.size < originalSize) {
                    const outFile = new File([best.blob], buildFilename('jpg'), {
                        type: 'image/jpeg',
                        lastModified: Date.now()
                    });
                    return {
                        file: outFile,
                        compressed: true,
                        originalSize: originalSize,
                        finalSize: outFile.size,
                        width: best.width,
                        height: best.height
                    };
                }
            }
        } catch (err) {
            // Fallback ke file asli jika canvas gagal
        }

        return {
            file: file,
            compressed: false,
            originalSize: originalSize,
            finalSize: originalSize
        };
    }

    async function resolveGoogleMapsLink(url, apiEndpoint) {
        const endpoint = apiEndpoint || '/api/coordinate/resolve-link';
        const csrfMeta = typeof document !== 'undefined' ? document.querySelector('meta[name="csrf-token"]') : null;
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };
        if (csrfMeta && csrfMeta.getAttribute('content')) {
            headers['X-CSRF-TOKEN'] = csrfMeta.getAttribute('content');
        }

        const resp = await fetch(endpoint, {
            method: 'POST',
            headers: headers,
            body: JSON.stringify({ url: url })
        });

        const data = await resp.json().catch(function () { return {}; });
        if (!resp.ok || !data.success) {
            throw new Error(data.message || 'Gagal mengekstrak koordinat dari tautan Google Maps.');
        }

        return applyBanyuwangiGuard(Number(data.lat), Number(data.lng), {
            format: 'GMAPS_SHORTLINK',
            formatLabel: 'Link Shareloc / Google Maps',
            rawMatched: data.resolved_url || url
        });
    }

    function getDeviceLocation() {
        return new Promise(function (resolve, reject) {
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                reject(new Error('Browser Anda tidak mendukung fitur GPS / Geolocation.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    const accuracy = Math.round(pos.coords.accuracy || 0);
                    const guarded = applyBanyuwangiGuard(lat, lng, {
                        format: 'DEVICE_GPS',
                        formatLabel: 'GPS Perangkat (±' + accuracy + 'm)',
                        rawMatched: roundCoord(lat) + ', ' + roundCoord(lng)
                    });
                    if (guarded) {
                        guarded.accuracy = accuracy;
                        guarded.source = 'geolocation';
                        resolve(guarded);
                    } else {
                        reject(new Error('Koordinat GPS perangkat tidak valid.'));
                    }
                },
                function (err) {
                    let msg = 'Gagal mengambil lokasi perangkat.';
                    if (err.code === 1) {
                        const isInsecure = typeof window !== 'undefined' && window.isSecureContext === false;
                        msg = isInsecure
                            ? 'Akses GPS diblokir browser karena halaman belum menggunakan HTTPS. Gunakan unggah foto GPS/OCR atau tempel link Shareloc WA.'
                            : 'Izin akses lokasi ditolak oleh browser. Aktifkan izin lokasi lalu coba lagi.';
                    } else if (err.code === 2) {
                        msg = 'Sinyal lokasi/GPS tidak tersedia saat ini.';
                    } else if (err.code === 3) {
                        msg = 'Waktu permintaan GPS habis. Coba lagi di area terbuka.';
                    }
                    reject(new Error(msg));
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        });
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function attachFileToInput(fileInput, file) {
        if (!fileInput || !file) return false;
        try {
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
            return true;
        } catch (e) {
            return false;
        }
    }

    function renderResultStatusHtml(result, extraNote) {
        const badgeText = escapeHtml(result.formatLabel || 'LatLng');
        const coordText = formatCoordString(result.lat, result.lng);
        let html = '<div class="scw-result-card">';
        if (result.previewDataUrl && result.source === 'ocr') {
            html += '<img src="' + result.previewDataUrl + '" alt="Potongan area watermark foto" class="scw-ocr-thumb">';
        }
        html += '<div class="scw-result-body">'
            + '<div class="scw-result-title">'
            + '  <span class="scw-badge">' + badgeText + '</span>'
            + '  <strong>' + escapeHtml(coordText) + '</strong>'
            + '</div>';

        if (result.rawMatched && result.source === 'ocr') {
            html += '<div class="scw-result-raw">Teks watermark terbaca: <code>' + escapeHtml(result.rawMatched) + '</code></div>';
        } else if (result.exifMeta && (result.exifMeta.camera || result.exifMeta.takenAt)) {
            const infoParts = [result.exifMeta.camera, result.exifMeta.takenAt].filter(Boolean);
            html += '<div class="scw-result-raw">Info foto: ' + escapeHtml(infoParts.join(' • ')) + '</div>';
        }

        if (extraNote) {
            html += '<div class="scw-result-raw">' + escapeHtml(extraNote) + '</div>';
        }

        if (result.warnings && result.warnings.length > 0) {
            html += '<div class="scw-result-warn"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>' + escapeHtml(result.warnings.join(' ')) + '</div>';
        }

        html += '</div></div>';
        return html;
    }

    function buildTipBoxHtml(uid) {
        return ''
            + '<div id="' + uid + '-tipbox" class="scw-tipbox" hidden>'
            + '  <div class="scw-tip-head">'
            + '    <strong><i class="fab fa-whatsapp text-success mr-1" aria-hidden="true"></i>Tips Foto &amp; Koordinat via WhatsApp</strong>'
            + '    <button type="button" class="scw-btn-copy-tip" id="' + uid + '-copy-tip">Salin Panduan</button>'
            + '  </div>'
            + '  <ul class="scw-tip-list">'
            + '    <li><strong>Paling Akurat:</strong> Kirim foto lewat WhatsApp sebagai <strong>Dokumen (Document)</strong> agar metadata EXIF GPS asli tidak terhapus.</li>'
            + '    <li><strong>Foto OpenCamera / Timestamp:</strong> Watermark koordinat di foto akan dibaca otomatis dengan <strong>OCR</strong> (cukup drag &amp; drop atau <code>Ctrl+V</code> dari WA Web).</li>'
            + '    <li><strong>Shareloc WA:</strong> Tempel langsung tautan <code>maps.app.goo.gl/...</code>, DMS, UTM, atau TM-3° di kolom koordinat.</li>'
            + '  </ul>'
            + '</div>';
    }

    function bindCopyTipButton(btn) {
        if (!btn) return;
        btn.addEventListener('click', function () {
            const msg = 'Mohon kirim foto lokasi melalui WhatsApp sebagai *Dokumen (Document)* agar titik koordinat GPS aslinya tidak hilang, atau kirim *Share Location*. Jika memakai kamera geotagging (OpenCamera / Timestamp / GPS Map Camera), pastikan tulisan koordinat terlihat jelas. Terima kasih.';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(msg).then(function () {
                    btn.textContent = 'Tersalin!';
                    setTimeout(function () { btn.textContent = 'Salin Panduan'; }, 2000);
                });
            }
        });
    }

    /**
     * MODE 1: Widget Terpadu Upload Foto Dokumentasi + Ekstraksi & Input Koordinat Pintar
     * Digunakan di: Form Publik Alsintan, Dashboard Alsintan, Dashboard Data Bantuan.
     */
    function mountPhotoCoordWidget(config) {
        const cfg = config || {};
        const photoRoot = typeof cfg.photoContainer === 'string' ? document.querySelector(cfg.photoContainer) : cfg.photoContainer;
        const coordRoot = typeof cfg.coordContainer === 'string' ? document.querySelector(cfg.coordContainer) : cfg.coordContainer;
        const coordInput = typeof cfg.coordInput === 'string' ? document.querySelector(cfg.coordInput) : cfg.coordInput;
        const fileInput = typeof cfg.fileInput === 'string' ? document.querySelector(cfg.fileInput) : cfg.fileInput;

        if (!photoRoot || !coordInput || !fileInput) return null;
        if (photoRoot.dataset.sinormaPhotoMounted === '1') return photoRoot._sinormaHandle || null;
        photoRoot.dataset.sinormaPhotoMounted = '1';

        const uid = 'spw-' + Math.random().toString(36).slice(2, 8);
        const compact = !!cfg.compact;
        const compressEnabled = cfg.compressUpload !== false;
        const autoGpsOnCameraFallback = cfg.autoGpsOnCameraFallback !== false;
        const apiEndpoint = cfg.apiEndpoint || '/api/coordinate/resolve-link';

        // Pastikan atribut bantu aksesibilitas pada input koordinat
        coordInput.setAttribute('autocorrect', 'off');
        coordInput.setAttribute('autocapitalize', 'none');
        coordInput.setAttribute('spellcheck', 'false');

        // Render UI Foto (Tombol Kamera, Galeri, Dropzone Drag&Drop/Paste, Preview)
        photoRoot.innerHTML = ''
            + '<div class="scw-photo-wrap ' + (compact ? 'scw-compact' : '') + '">'
            + '  <div class="scw-photo-actions">'
            + '    <button type="button" class="scw-btn-cam" id="' + uid + '-btn-cam">'
            + '      <i class="fas fa-camera" aria-hidden="true"></i> <span>Ambil Foto Kamera Langsung</span>'
            + '    </button>'
            + '    <button type="button" class="scw-btn-gal" id="' + uid + '-btn-gal">'
            + '      <i class="fas fa-images" aria-hidden="true"></i> <span>Pilih dari Galeri</span>'
            + '    </button>'
            + '  </div>'
            + '  <input type="file" id="' + uid + '-cam-input" accept="image/*" capture="environment" class="scw-visually-hidden" tabindex="-1">'
            + '  <div id="' + uid + '-dropzone" class="scw-dropzone">'
            + '    <input type="file" id="' + uid + '-gal-input" accept="image/*" class="scw-visually-hidden">'
            + '    <label for="' + uid + '-gal-input" class="scw-drop-label">'
            + '      <i class="fas fa-cloud-upload-alt scw-drop-icon" aria-hidden="true"></i>'
            + '      <span class="scw-drop-title">Seret foto ke sini, klik pilih, atau tekan <kbd>Ctrl+V</kbd> / <kbd>⌘V</kbd> dari WA Web</span>'
            + '      <span class="scw-drop-sub">Otomatis baca GPS EXIF &amp; Watermark OpenCamera (OCR) &bull; Kompresi otomatis &lt; 5MB</span>'
            + '    </label>'
            + '  </div>'
            + '  <div id="' + uid + '-preview-box" class="scw-preview-box" hidden>'
            + '    <div class="scw-preview-head">'
            + '      <div class="scw-preview-meta">'
            + '        <span><i class="fas fa-check-circle mr-1" aria-hidden="true"></i><span id="' + uid + '-preview-label">Foto Siap Dilampirkan</span></span>'
            + '        <span id="' + uid + '-size-badge" class="scw-size-badge" hidden></span>'
            + '      </div>'
            + '      <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="' + uid + '-btn-clear" title="Hapus Foto">'
            + '        <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i>Hapus'
            + '      </button>'
            + '    </div>'
            + '    <div class="scw-preview-img-wrap">'
            + '      <img id="' + uid + '-preview-img" src="" alt="Pratinjau foto dokumentasi" class="scw-preview-photo">'
            + '    </div>'
            + '  </div>'
            + '</div>';

        // Render UI Kontrol Koordinat Pintar (Toolbar Konversi + GPS + Tips WA + Progress + Status)
        const targetCoordHost = coordRoot || photoRoot;
        const coordControlsEl = document.createElement('div');
        coordControlsEl.className = 'scw-coord-controls';
        coordControlsEl.innerHTML = ''
            + '<div class="scw-toolbar">'
            + '  <button type="button" class="scw-btn-chip scw-btn-chip-primary" id="' + uid + '-btn-parse" title="Deteksi & konversi DD/DMS/UTM/TM3/Link Shareloc WA">'
            + '    <i class="fas fa-magic" aria-hidden="true"></i> <span>Konversi</span>'
            + '  </button>'
            + (cfg.hideInlineGpsButton ? '' : (
                '  <button type="button" class="scw-btn-chip" id="' + uid + '-btn-gps" title="Ambil koordinat GPS perangkat saat ini">'
                + '    <i class="fas fa-crosshairs text-success" aria-hidden="true"></i> <span>GPS Saya</span>'
                + '  </button>'
            ))
            + '  <button type="button" class="scw-btn-chip" id="' + uid + '-btn-tip" aria-expanded="false" aria-controls="' + uid + '-tipbox" title="Tips foto & Shareloc WhatsApp">'
            + '    <i class="fab fa-whatsapp text-success" aria-hidden="true"></i> <span>Tips WA</span>'
            + '  </button>'
            + '</div>'
            + '<div class="scw-smart-hint">Mendukung tempel langsung <strong>Link Shareloc WA / Google Maps</strong>, <strong>DMS</strong> (<code>-8°17\'17&quot;, 114°1\'32&quot;</code>), <strong>UTM/TM-3°</strong>, atau <strong>Lat, Lng</strong>.</div>'
            + buildTipBoxHtml(uid)
            + '<div id="' + uid + '-progress-wrap" class="scw-progress-wrap" hidden>'
            + '  <div class="scw-progress-meta">'
            + '    <span id="' + uid + '-progress-label">Memproses...</span>'
            + '    <span id="' + uid + '-progress-pct"></span>'
            + '  </div>'
            + '  <progress id="' + uid + '-progress" class="scw-progress" max="100" aria-labelledby="' + uid + '-progress-label"></progress>'
            + '</div>'
            + '<div id="' + uid + '-status" class="scw-status" role="status" aria-live="polite" hidden></div>';

        targetCoordHost.appendChild(coordControlsEl);

        const btnCam = document.getElementById(uid + '-btn-cam');
        const btnGal = document.getElementById(uid + '-btn-gal');
        const camInput = document.getElementById(uid + '-cam-input');
        const galInput = document.getElementById(uid + '-gal-input');
        const dropzone = document.getElementById(uid + '-dropzone');
        const previewBox = document.getElementById(uid + '-preview-box');
        const previewImg = document.getElementById(uid + '-preview-img');
        const previewLabel = document.getElementById(uid + '-preview-label');
        const sizeBadge = document.getElementById(uid + '-size-badge');
        const btnClear = document.getElementById(uid + '-btn-clear');

        const btnParse = document.getElementById(uid + '-btn-parse');
        const btnGps = cfg.externalGpsButton
            ? (typeof cfg.externalGpsButton === 'string' ? document.querySelector(cfg.externalGpsButton) : cfg.externalGpsButton)
            : document.getElementById(uid + '-btn-gps');
        const btnTip = document.getElementById(uid + '-btn-tip');
        const tipbox = document.getElementById(uid + '-tipbox');
        const copyTipBtn = document.getElementById(uid + '-copy-tip');
        const progressWrap = document.getElementById(uid + '-progress-wrap');
        const progressEl = document.getElementById(uid + '-progress');
        const progressLabel = document.getElementById(uid + '-progress-label');
        const progressPct = document.getElementById(uid + '-progress-pct');
        const statusEl = document.getElementById(uid + '-status');

        let isBusy = false;
        let currentFile = null;
        let currentPreviewObjectUrl = null;

        bindCopyTipButton(copyTipBtn);

        function setProgress(text, pct) {
            progressWrap.hidden = false;
            progressLabel.textContent = text;
            if (typeof pct === 'number' && isFinite(pct)) {
                progressEl.value = Math.max(0, Math.min(100, pct));
                progressPct.textContent = Math.round(pct) + '%';
            } else {
                progressEl.removeAttribute('value');
                progressPct.textContent = '';
            }
        }

        function hideProgress() {
            progressWrap.hidden = true;
        }

        function showStatus(variant, html) {
            statusEl.className = 'scw-status scw-status-' + variant;
            statusEl.innerHTML = html;
            statusEl.hidden = false;
        }

        function hideStatus() {
            statusEl.hidden = true;
            statusEl.innerHTML = '';
        }

        function revokePreviewUrl() {
            if (currentPreviewObjectUrl) {
                try { URL.revokeObjectURL(currentPreviewObjectUrl); } catch (e) {}
                currentPreviewObjectUrl = null;
            }
        }

        function showPhotoPreview(src, labelText, badgeText) {
            previewImg.src = src;
            previewLabel.textContent = labelText || 'Foto Siap Dilampirkan';
            if (badgeText) {
                sizeBadge.textContent = badgeText;
                sizeBadge.hidden = false;
            } else {
                sizeBadge.hidden = true;
                sizeBadge.textContent = '';
            }
            previewBox.hidden = false;
        }

        function applyCoordinateResult(result, extraNote) {
            if (!result || typeof result.lat !== 'number' || typeof result.lng !== 'number') return;
            const coordStr = formatCoordString(result.lat, result.lng);
            coordInput.value = coordStr;
            coordInput.setAttribute('aria-invalid', 'false');
            showStatus(result.inBanyuwangi ? 'success' : 'warning', renderResultStatusHtml(result, extraNote));
            if (typeof cfg.onCoordinateChange === 'function') {
                cfg.onCoordinateChange(coordStr, result);
            }
        }

        async function handleCoordinateText(raw, silentIfPlainValid) {
            const val = String(raw || '').trim();
            if (!val) {
                coordInput.setAttribute('aria-invalid', 'false');
                hideStatus();
                return null;
            }
            if (isBusy) return null;

            const isAlreadyCleanDD = /^[-+]?\d{1,2}\.\d+,\s*[-+]?\d{1,3}\.\d+$/.test(val);
            if (silentIfPlainValid && isAlreadyCleanDD) {
                const quickCheck = parseCoordinateText(val);
                if (quickCheck && quickCheck.inBanyuwangi && !quickCheck.swapped && !quickCheck.signFixed) {
                    coordInput.setAttribute('aria-invalid', 'false');
                    if (typeof cfg.onCoordinateChange === 'function') {
                        cfg.onCoordinateChange(val, quickCheck);
                    }
                    return quickCheck;
                }
            }

            isBusy = true;
            btnParse.disabled = true;
            try {
                if (looksLikeProjectedText(val) && typeof proj4 === 'undefined') {
                    setProgress('Memuat pustaka proyeksi koordinat (UTM / TM-3°)...', null);
                    await ensureProj4Loaded();
                }

                const parsed = parseCoordinateText(val);
                if (!parsed) {
                    hideProgress();
                    coordInput.setAttribute('aria-invalid', 'true');
                    showStatus('error', '<i class="fas fa-times-circle mr-1" aria-hidden="true"></i>Format koordinat atau tautan tidak dikenali. Contoh valid: <code>-8.288056, 114.025556</code>, <code>-8°17\'17&quot;, 114°1\'32&quot;</code>, atau link Shareloc Google Maps.');
                    return null;
                }

                if (parsed.needsServerResolve && parsed.url) {
                    setProgress('Membuka tautan Shareloc WA / Google Maps...', null);
                    const resolved = await resolveGoogleMapsLink(parsed.url, apiEndpoint);
                    hideProgress();
                    applyCoordinateResult(resolved);
                    return resolved;
                }

                hideProgress();
                applyCoordinateResult(parsed);
                return parsed;
            } catch (err) {
                hideProgress();
                coordInput.setAttribute('aria-invalid', 'true');
                showStatus('error', '<i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>' + escapeHtml(err.message || 'Gagal membaca koordinat.'));
                return null;
            } finally {
                isBusy = false;
                btnParse.disabled = false;
            }
        }

        async function runGpsCapture(prefixNote) {
            if (isBusy) return;
            isBusy = true;
            if (btnGps) btnGps.disabled = true;
            setProgress('Mengambil titik GPS dari perangkat Anda...', null);
            try {
                const res = await getDeviceLocation();
                hideProgress();
                applyCoordinateResult(res, prefixNote);
            } catch (err) {
                hideProgress();
                showStatus('warning', '<i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>' + escapeHtml(err.message));
            } finally {
                isBusy = false;
                if (btnGps) btnGps.disabled = false;
            }
        }

        async function processPhotoFile(rawFile, isFromCamera) {
            if (!rawFile || isBusy) return;
            if (!rawFile.type || rawFile.type.indexOf('image/') !== 0) {
                showStatus('error', '<i class="fas fa-times-circle mr-1" aria-hidden="true"></i>Berkas harus berupa gambar (JPG, PNG, atau WebP).');
                return;
            }

            isBusy = true;
            hideStatus();

            // Tampilkan pratinjau cepat dari file terpilih
            revokePreviewUrl();
            currentPreviewObjectUrl = URL.createObjectURL(rawFile);
            showPhotoPreview(currentPreviewObjectUrl, 'Memproses foto...', formatBytes(rawFile.size));

            try {
                // 1. Ekstrak EXIF GPS terlebih dahulu, lalu fallback OCR watermark (sebelum kompresi agar EXIF utuh!)
                const coordResult = await extractCoordinateFromImage(rawFile, setProgress);

                // 2. Kompresi otomatis jika file besar atau PNG clipboard, agar aman di bawah 5 MB
                let finalFile = rawFile;
                let badgeText = formatBytes(rawFile.size);
                if (compressEnabled) {
                    setProgress('Mengoptimalkan ukuran foto untuk unggahan...', 97);
                    const comp = await compressImageForUpload(rawFile);
                    finalFile = comp.file;
                    if (comp.compressed) {
                        badgeText = formatBytes(comp.originalSize) + ' → ' + formatBytes(comp.finalSize);
                    } else {
                        badgeText = formatBytes(comp.finalSize);
                    }
                }

                // 3. Pasang file siap-unggah ke input form asli
                currentFile = finalFile;
                attachFileToInput(fileInput, finalFile);
                showPhotoPreview(currentPreviewObjectUrl, 'Foto Siap Dilampirkan', badgeText);

                if (typeof cfg.onPhotoChange === 'function') {
                    cfg.onPhotoChange(finalFile, { isFromCamera: !!isFromCamera });
                }

                hideProgress();

                // 4. Terapkan koordinat sesuai prioritas: EXIF -> OCR -> (khusus Kamera Langsung) fallback GPS perangkat
                if (coordResult && typeof coordResult.lat === 'number' && typeof coordResult.lng === 'number') {
                    applyCoordinateResult(coordResult);
                } else if (isFromCamera && autoGpsOnCameraFallback) {
                    // Lepas kunci busy sementara untuk memanggil GPS perangkat
                    isBusy = false;
                    await runGpsCapture('EXIF kamera tidak memuat GPS; menggunakan GPS perangkat saat memotret.');
                    return;
                } else {
                    let msg = '<div class="scw-result-card">';
                    if (coordResult && coordResult.previewDataUrl) {
                        msg += '<img src="' + coordResult.previewDataUrl + '" alt="Potongan area bawah foto" class="scw-ocr-thumb">';
                    }
                    msg += '<div class="scw-result-body">'
                        + '<div><strong><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Foto berhasil dilampirkan, namun koordinat tidak ditemukan pada foto.</strong></div>'
                        + '<div class="scw-result-raw">Metadata EXIF GPS kosong (kemungkinan foto terkompresi WA tanpa watermark koordinat). Silakan tempel <strong>Link Shareloc WA</strong>, ketik koordinat, atau klik <strong>GPS</strong> jika berada di lokasi.</div>'
                        + '</div></div>';
                    showStatus('warning', msg);
                }
            } catch (err) {
                hideProgress();
                // Tetap lampirkan file asli jika memungkinkan
                currentFile = rawFile;
                attachFileToInput(fileInput, rawFile);
                showPhotoPreview(currentPreviewObjectUrl, 'Foto Siap Dilampirkan', formatBytes(rawFile.size));
                showStatus('warning', '<i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>Foto dilampirkan, namun pembacaan koordinat otomatis gagal: ' + escapeHtml(err.message || 'kesalahan tidak diketahui'));
            } finally {
                isBusy = false;
                camInput.value = '';
                galInput.value = '';
            }
        }

        function clearPhoto() {
            currentFile = null;
            fileInput.value = '';
            camInput.value = '';
            galInput.value = '';
            revokePreviewUrl();
            previewImg.src = '';
            previewBox.hidden = true;
            if (typeof cfg.onPhotoChange === 'function') {
                cfg.onPhotoChange(null, { cleared: true });
            }
        }

        // Event bindings
        btnCam.addEventListener('click', function () {
            camInput.click();
        });

        btnGal.addEventListener('click', function () {
            galInput.click();
        });

        camInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                processPhotoFile(this.files[0], true);
            }
        });

        galInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                processPhotoFile(this.files[0], false);
            }
        });

        btnClear.addEventListener('click', function () {
            clearPhoto();
        });

        ['dragenter', 'dragover'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('scw-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('scw-dragover');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (files && files[0]) {
                processPhotoFile(files[0], false);
            }
        });

        btnParse.addEventListener('click', function () {
            handleCoordinateText(coordInput.value, false);
        });

        if (btnGps) {
            btnGps.addEventListener('click', function () {
                runGpsCapture('');
            });
        }

        btnTip.addEventListener('click', function () {
            const willShow = tipbox.hidden;
            tipbox.hidden = !willShow;
            btnTip.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        });

        // Clear invalid state on typing (validate on blur / Enter / paste per modern form UX)
        coordInput.addEventListener('input', function () {
            if (coordInput.getAttribute('aria-invalid') === 'true') {
                coordInput.setAttribute('aria-invalid', 'false');
            }
            if (!coordInput.value.trim()) {
                hideStatus();
            }
        });

        coordInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.isComposing) {
                e.preventDefault();
                handleCoordinateText(coordInput.value, false);
            }
        });

        coordInput.addEventListener('blur', function () {
            const val = coordInput.value.trim();
            if (val) {
                handleCoordinateText(val, true);
            }
        });

        coordInput.addEventListener('paste', function (e) {
            const items = e.clipboardData && e.clipboardData.items;
            if (items) {
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type && items[i].type.indexOf('image/') === 0) {
                        const pastedImg = items[i].getAsFile();
                        if (pastedImg) {
                            e.preventDefault();
                            processPhotoFile(pastedImg, false);
                            return;
                        }
                    }
                }
            }
            setTimeout(function () {
                if (coordInput.value.trim()) {
                    handleCoordinateText(coordInput.value, false);
                }
            }, 30);
        });

        // Paste Gambar (Ctrl+V / Cmd+V) global atau scoped dalam modal terbuka
        if (cfg.enableGlobalPaste || cfg.pasteScopeModal) {
            document.addEventListener('paste', function (e) {
                if (cfg.pasteScopeModal) {
                    const modalEl = document.querySelector(cfg.pasteScopeModal);
                    if (!modalEl || !modalEl.classList.contains('show')) return;
                }
                const active = document.activeElement;
                if (active === coordInput) return; // Sudah ditangani di listener coordInput

                const items = e.clipboardData && e.clipboardData.items;
                if (!items) return;
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type && items[i].type.indexOf('image/') === 0) {
                        const imgFile = items[i].getAsFile();
                        if (imgFile) {
                            e.preventDefault();
                            processPhotoFile(imgFile, false);
                            break;
                        }
                    }
                }
            });
        }

        const handle = {
            getFile: function () {
                return currentFile || (fileInput.files && fileInput.files[0]) || null;
            },
            setExistingPhoto: function (url, label) {
                currentFile = null;
                fileInput.value = '';
                revokePreviewUrl();
                if (url) {
                    showPhotoPreview(url, label || 'Foto Tersimpan Saat Ini', null);
                } else {
                    previewImg.src = '';
                    previewBox.hidden = true;
                }
            },
            clearPhoto: clearPhoto,
            clearStatus: function () {
                hideProgress();
                hideStatus();
                coordInput.setAttribute('aria-invalid', 'false');
            },
            reset: function () {
                clearPhoto();
                hideProgress();
                hideStatus();
                coordInput.setAttribute('aria-invalid', 'false');
            },
            parseCurrentCoordinate: function () {
                return handleCoordinateText(coordInput.value, false);
            }
        };

        photoRoot._sinormaHandle = handle;
        return handle;
    }

    /**
     * MODE 2: Widget Input Koordinat Pintar (Tanpa Simpan Foto — Foto Hanya untuk Ekstraksi Koordinat)
     * Digunakan di: Kelompok Tani (Poktan) & Sebaran Tanaman (Jump to Coordinate).
     */
    function mountSmartCoordInput(config) {
        const cfg = config || {};
        const container = typeof cfg.container === 'string' ? document.querySelector(cfg.container) : cfg.container;
        const coordInput = typeof cfg.coordInput === 'string' ? document.querySelector(cfg.coordInput) : cfg.coordInput;
        if (!container || !coordInput) return null;
        if (container.dataset.sinormaSmartMounted === '1') return container._sinormaSmartHandle || null;
        container.dataset.sinormaSmartMounted = '1';

        const uid = 'ssi-' + Math.random().toString(36).slice(2, 8);
        const apiEndpoint = cfg.apiEndpoint || '/api/coordinate/resolve-link';

        coordInput.setAttribute('autocorrect', 'off');
        coordInput.setAttribute('autocapitalize', 'none');
        coordInput.setAttribute('spellcheck', 'false');

        container.innerHTML = ''
            + '<div class="scw-smart-box">'
            + '  <div class="scw-toolbar" style="margin-top:0;">'
            + '    <button type="button" class="scw-btn-chip scw-btn-chip-primary" id="' + uid + '-btn-parse" title="Konversi format DD / DMS / UTM / TM-3° / Shareloc WA">'
            + '      <i class="fas fa-magic" aria-hidden="true"></i> <span>Konversi</span>'
            + '    </button>'
            + '    <button type="button" class="scw-btn-chip" id="' + uid + '-btn-photo-toggle" aria-expanded="false" aria-controls="' + uid + '-dropzone" title="Ekstrak koordinat dari foto EXIF / Watermark OpenCamera">'
            + '      <i class="fas fa-camera text-success" aria-hidden="true"></i> <span>Dari Foto</span>'
            + '    </button>'
            + '    <button type="button" class="scw-btn-chip" id="' + uid + '-btn-gps" title="Ambil titik GPS perangkat saat ini">'
            + '      <i class="fas fa-crosshairs text-primary" aria-hidden="true"></i> <span>GPS Saya</span>'
            + '    </button>'
            + '    <button type="button" class="scw-btn-chip" id="' + uid + '-btn-tip" aria-expanded="false" aria-controls="' + uid + '-tipbox" title="Panduan kirim foto & Shareloc WhatsApp">'
            + '      <i class="fab fa-whatsapp text-success" aria-hidden="true"></i> <span>Tips WA</span>'
            + '    </button>'
            + '  </div>'
            + '  <div id="' + uid + '-dropzone" class="scw-dropzone" style="margin-top:8px; margin-bottom:0;" hidden>'
            + '    <input type="file" id="' + uid + '-file" accept="image/*" class="scw-visually-hidden">'
            + '    <label for="' + uid + '-file" class="scw-drop-label">'
            + '      <i class="fas fa-cloud-upload-alt scw-drop-icon" aria-hidden="true"></i>'
            + '      <span class="scw-drop-title">Pilih foto, seret ke sini, atau tekan <kbd>Ctrl+V</kbd> / <kbd>⌘V</kbd> dari WA Web</span>'
            + '      <span class="scw-drop-sub">Hanya membaca titik GPS EXIF / Watermark OpenCamera (foto tidak diunggah ke server)</span>'
            + '    </label>'
            + '  </div>'
            + buildTipBoxHtml(uid)
            + '  <div id="' + uid + '-progress-wrap" class="scw-progress-wrap" hidden>'
            + '    <div class="scw-progress-meta">'
            + '      <span id="' + uid + '-progress-label">Memproses...</span>'
            + '      <span id="' + uid + '-progress-pct"></span>'
            + '    </div>'
            + '    <progress id="' + uid + '-progress" class="scw-progress" max="100" aria-labelledby="' + uid + '-progress-label"></progress>'
            + '  </div>'
            + '  <div id="' + uid + '-status" class="scw-status" role="status" aria-live="polite" hidden></div>'
            + '</div>';

        const btnParse = document.getElementById(uid + '-btn-parse');
        const btnPhotoToggle = document.getElementById(uid + '-btn-photo-toggle');
        const btnGps = document.getElementById(uid + '-btn-gps');
        const btnTip = document.getElementById(uid + '-btn-tip');
        const dropzone = document.getElementById(uid + '-dropzone');
        const fileInput = document.getElementById(uid + '-file');
        const tipbox = document.getElementById(uid + '-tipbox');
        const copyTipBtn = document.getElementById(uid + '-copy-tip');
        const progressWrap = document.getElementById(uid + '-progress-wrap');
        const progressEl = document.getElementById(uid + '-progress');
        const progressLabel = document.getElementById(uid + '-progress-label');
        const progressPct = document.getElementById(uid + '-progress-pct');
        const statusEl = document.getElementById(uid + '-status');

        let isBusy = false;
        bindCopyTipButton(copyTipBtn);

        function setProgress(text, pct) {
            progressWrap.hidden = false;
            progressLabel.textContent = text;
            if (typeof pct === 'number' && isFinite(pct)) {
                progressEl.value = Math.max(0, Math.min(100, pct));
                progressPct.textContent = Math.round(pct) + '%';
            } else {
                progressEl.removeAttribute('value');
                progressPct.textContent = '';
            }
        }

        function hideProgress() {
            progressWrap.hidden = true;
        }

        function showStatus(variant, html) {
            statusEl.className = 'scw-status scw-status-' + variant;
            statusEl.innerHTML = html;
            statusEl.hidden = false;
        }

        function hideStatus() {
            statusEl.hidden = true;
            statusEl.innerHTML = '';
        }

        function applyParsed(result, triggerAction) {
            if (!result || typeof result.lat !== 'number' || typeof result.lng !== 'number') return;
            const coordStr = formatCoordString(result.lat, result.lng);
            coordInput.value = coordStr;
            coordInput.setAttribute('aria-invalid', 'false');
            showStatus(result.inBanyuwangi ? 'success' : 'warning', renderResultStatusHtml(result));
            if (typeof cfg.onCoordinateChange === 'function') {
                cfg.onCoordinateChange(coordStr, result, !!triggerAction);
            }
        }

        async function parseInput(raw, triggerAction) {
            const val = String(raw || '').trim();
            if (!val) {
                hideStatus();
                return null;
            }
            if (isBusy) return null;
            isBusy = true;
            btnParse.disabled = true;
            try {
                if (looksLikeProjectedText(val) && typeof proj4 === 'undefined') {
                    setProgress('Memuat pustaka proyeksi koordinat...', null);
                    await ensureProj4Loaded();
                }
                const parsed = parseCoordinateText(val);
                if (!parsed) {
                    hideProgress();
                    coordInput.setAttribute('aria-invalid', 'true');
                    showStatus('error', '<i class="fas fa-times-circle mr-1" aria-hidden="true"></i>Format tidak dikenali. Gunakan LatLng, DMS, UTM, TM-3°, atau link Shareloc WA.');
                    return null;
                }
                if (parsed.needsServerResolve && parsed.url) {
                    setProgress('Membuka tautan Shareloc WA / Google Maps...', null);
                    const resolved = await resolveGoogleMapsLink(parsed.url, apiEndpoint);
                    hideProgress();
                    applyParsed(resolved, triggerAction);
                    return resolved;
                }
                hideProgress();
                applyParsed(parsed, triggerAction);
                return parsed;
            } catch (err) {
                hideProgress();
                coordInput.setAttribute('aria-invalid', 'true');
                showStatus('error', '<i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>' + escapeHtml(err.message || 'Gagal membaca koordinat.'));
                return null;
            } finally {
                isBusy = false;
                btnParse.disabled = false;
            }
        }

        async function handleImageExtract(file) {
            if (!file || isBusy) return;
            isBusy = true;
            hideStatus();
            dropzone.hidden = false;
            btnPhotoToggle.setAttribute('aria-expanded', 'true');
            try {
                const res = await extractCoordinateFromImage(file, setProgress);
                hideProgress();
                if (res && typeof res.lat === 'number' && typeof res.lng === 'number') {
                    applyParsed(res, true);
                } else {
                    let msg = '<div class="scw-result-card">';
                    if (res && res.previewDataUrl) {
                        msg += '<img src="' + res.previewDataUrl + '" alt="Potongan foto" class="scw-ocr-thumb">';
                    }
                    msg += '<div class="scw-result-body"><strong>Koordinat tidak ditemukan pada foto.</strong><div class="scw-result-raw">Pastikan foto memiliki EXIF GPS (kirim via WA Dokumen) atau watermark koordinat yang jelas.</div></div></div>';
                    showStatus('warning', msg);
                }
            } catch (err) {
                hideProgress();
                showStatus('error', '<i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>' + escapeHtml(err.message || 'Gagal memproses foto.'));
            } finally {
                isBusy = false;
                fileInput.value = '';
            }
        }

        btnParse.addEventListener('click', function () {
            parseInput(coordInput.value, true);
        });

        btnPhotoToggle.addEventListener('click', function () {
            const willShow = dropzone.hidden;
            dropzone.hidden = !willShow;
            btnPhotoToggle.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        });

        btnTip.addEventListener('click', function () {
            const willShow = tipbox.hidden;
            tipbox.hidden = !willShow;
            btnTip.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        });

        btnGps.addEventListener('click', async function () {
            if (isBusy) return;
            isBusy = true;
            btnGps.disabled = true;
            setProgress('Mengambil titik GPS dari perangkat...', null);
            try {
                const res = await getDeviceLocation();
                hideProgress();
                applyParsed(res, true);
            } catch (err) {
                hideProgress();
                showStatus('warning', '<i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>' + escapeHtml(err.message));
            } finally {
                isBusy = false;
                btnGps.disabled = false;
            }
        });

        fileInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                handleImageExtract(this.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('scw-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (ev) {
            dropzone.addEventListener(ev, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('scw-dragover');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (files && files[0]) {
                handleImageExtract(files[0]);
            }
        });

        coordInput.addEventListener('paste', function (e) {
            const items = e.clipboardData && e.clipboardData.items;
            if (items) {
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type && items[i].type.indexOf('image/') === 0) {
                        const imgFile = items[i].getAsFile();
                        if (imgFile) {
                            e.preventDefault();
                            handleImageExtract(imgFile);
                            return;
                        }
                    }
                }
            }
            setTimeout(function () {
                if (coordInput.value.trim()) {
                    parseInput(coordInput.value, !!cfg.autoActionOnPaste);
                }
            }, 30);
        });

        if (cfg.pasteScopeSelector) {
            document.addEventListener('paste', function (e) {
                const scopeEl = document.querySelector(cfg.pasteScopeSelector);
                if (!scopeEl) return;
                const isVisible = scopeEl.classList.contains('show') || (!scopeEl.classList.contains('d-none') && scopeEl.offsetParent !== null);
                if (!isVisible) return;
                if (document.activeElement === coordInput) return;

                const items = e.clipboardData && e.clipboardData.items;
                if (!items) return;
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type && items[i].type.indexOf('image/') === 0) {
                        const imgFile = items[i].getAsFile();
                        if (imgFile) {
                            e.preventDefault();
                            handleImageExtract(imgFile);
                            break;
                        }
                    }
                }
            });
        }

        const handle = {
            parseInput: parseInput,
            reset: function () {
                hideProgress();
                hideStatus();
                dropzone.hidden = true;
                tipbox.hidden = true;
                btnPhotoToggle.setAttribute('aria-expanded', 'false');
                btnTip.setAttribute('aria-expanded', 'false');
                coordInput.setAttribute('aria-invalid', 'false');
            }
        };

        container._sinormaSmartHandle = handle;
        return handle;
    }

    return {
        BWI_BOUNDS: BWI_BOUNDS,
        PROJ_DEFS: PROJ_DEFS,
        isInBanyuwangi: isInBanyuwangi,
        formatCoordString: formatCoordString,
        formatBytes: formatBytes,
        parseCoordinateText: parseCoordinateText,
        parseCoordinateAsync: parseCoordinateAsync,
        extractExifGps: extractExifGps,
        extractWatermarkOcr: extractWatermarkOcr,
        extractCoordinateFromImage: extractCoordinateFromImage,
        compressImageForUpload: compressImageForUpload,
        resolveGoogleMapsLink: resolveGoogleMapsLink,
        getDeviceLocation: getDeviceLocation,
        mountPhotoCoordWidget: mountPhotoCoordWidget,
        mountSmartCoordInput: mountSmartCoordInput
    };
}));
