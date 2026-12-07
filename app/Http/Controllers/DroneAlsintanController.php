<?php

namespace App\Http\Controllers;

use App\Models\AlsintanUnit;
use App\Models\AlsintanUnitAssignment;
use App\Models\District;
use App\Models\DroneFlight;
use App\Models\DroneMission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DroneAlsintanController extends Controller
{
    /**
     * Halaman Utama Dashboard Armada Drone Pertanian & Peta Analitik Telemetri
     */
    public function index(): View
    {
        $user = FuncController::getUser();

        $units = AlsintanUnit::with(['assignments' => fn ($q) => $q->orderBy('assigned_from')])
            ->orderByRaw("FIELD(asset_status, 'Aktif Beroperasi', 'Rencana Penempatan', 'Dalam Perbaikan', 'Nonaktif')")
            ->orderBy('id')
            ->get();

        $assignments = AlsintanUnitAssignment::with('unit:id,unit_name,tank_capacity_liter,funding_source')
            ->orderBy('assigned_from', 'desc')
            ->get();

        $districts = District::orderBy('name')->get();

        $years = DroneFlight::selectRaw('DISTINCT YEAR(flight_date) as y')
            ->whereNotNull('flight_date')
            ->orderByDesc('y')
            ->pluck('y')
            ->filter()
            ->values();

        if ($years->isEmpty()) {
            $years = collect([2026, 2025, 2024, 2023]);
        }

        return view('dashboard.drone_alsintan.index', compact(
            'user',
            'units',
            'assignments',
            'districts',
            'years'
        ));
    }

    /**
     * API JSON: KPI, Komparasi Pengelola/Kapasitas, dan Data Grafik Analitik
     */
    public function getAnalytics(Request $request): JsonResponse
    {
        $flightQuery = DroneFlight::query();
        $this->applyFlightFilters($flightQuery, $request);

        $agg = (clone $flightQuery)->selectRaw("
            COUNT(*) as total_flights,
            SUM(CASE WHEN flight_mode = 'Auto' THEN 1 ELSE 0 END) as auto_flights,
            SUM(CASE WHEN flight_mode = 'Manual' THEN 1 ELSE 0 END) as manual_flights,
            SUM(CASE WHEN task_type = 'Spray' THEN 1 ELSE 0 END) as spray_flights,
            SUM(CASE WHEN task_type = 'Spread' THEN 1 ELSE 0 END) as spread_flights,
            COALESCE(SUM(area_ha), 0) as total_area_ha,
            COALESCE(SUM(spray_l), 0) as total_spray_l,
            COALESCE(SUM(spread_kg), 0) as total_spread_kg,
            COALESCE(SUM(duration_seconds), 0) as total_duration_s,
            SUM(CASE WHEN use_rtk = 1 THEN 1 ELSE 0 END) as rtk_flights,
            COALESCE(SUM(obstacle_hits), 0) as total_obstacle_hits,
            COUNT(DISTINCT CASE WHEN district_id IS NOT NULL THEN district_id END) as districts_covered,
            COUNT(DISTINCT CASE WHEN subdistrict_id IS NOT NULL THEN subdistrict_id END) as villages_covered,
            COUNT(DISTINCT flight_date) as active_days
        ")->first();

        $missionQuery = DroneMission::query();
        $this->applyMissionFilters($missionQuery, $request);
        $totalMissions = (clone $missionQuery)->count();

        $totalFlights = (int) ($agg->total_flights ?? 0);
        $autoFlights = (int) ($agg->auto_flights ?? 0);
        $manualFlights = (int) ($agg->manual_flights ?? 0);
        $totalHours = round(((int) ($agg->total_duration_s ?? 0)) / 3600.0, 2);
        $totalAreaHa = round((float) ($agg->total_area_ha ?? 0), 2);
        $rtkFlights = (int) ($agg->rtk_flights ?? 0);

        $totalUnits = AlsintanUnit::count();
        $activeUnits = AlsintanUnit::where('asset_status', 'Aktif Beroperasi')->count();
        $plannedUnits = AlsintanUnit::where('asset_status', 'Rencana Penempatan')->count();

        // 1. Rekap Per Unit (7 Armada)
        $unitFlightStats = DB::table('drone_flights')
            ->selectRaw("
                unit_id,
                COUNT(*) as flights,
                COUNT(DISTINCT flight_date) as active_days,
                COALESCE(SUM(area_ha), 0) as area_ha,
                COALESCE(SUM(spray_l), 0) as spray_l,
                COALESCE(SUM(spread_kg), 0) as spread_kg,
                COALESCE(SUM(duration_seconds), 0) as duration_s,
                SUM(CASE WHEN flight_mode = 'Auto' THEN 1 ELSE 0 END) as auto_flights,
                COUNT(DISTINCT district_id) as districts_count,
                MIN(flight_date) as first_flight,
                MAX(flight_date) as last_flight
            ")
            ->groupBy('unit_id')
            ->get()
            ->keyBy('unit_id');

        $unitsSummary = AlsintanUnit::with(['assignments' => fn ($q) => $q->orderBy('assigned_from')])
            ->orderByRaw("FIELD(asset_status, 'Aktif Beroperasi', 'Rencana Penempatan', 'Dalam Perbaikan', 'Nonaktif')")
            ->orderBy('id')
            ->get()
            ->map(function ($u) use ($unitFlightStats) {
                $st = $unitFlightStats->get($u->id);
                $hrs = $st ? round(((int) $st->duration_s) / 3600.0, 2) : 0.0;
                $ha = $st ? round((float) $st->area_ha, 2) : 0.0;
                $fl = $st ? (int) $st->flights : 0;

                return [
                    'id' => $u->id,
                    'unit_code' => $u->unit_code,
                    'unit_name' => $u->unit_name,
                    'brand' => $u->brand,
                    'model_type' => $u->model_type,
                    'hardware_sn' => $u->hardware_sn ?: '-',
                    'tank_capacity_liter' => $u->tank_capacity_liter,
                    'funding_source' => $u->funding_source,
                    'telemetry_source' => $u->telemetry_source,
                    'asset_status' => $u->asset_status,
                    'current_manager_type' => $u->current_manager_type,
                    'current_manager_name' => $u->current_manager_name,
                    'current_pilot_name' => $u->current_pilot_name ?: 'Belum Ditetapkan',
                    'homebase_kecamatan' => $u->homebase_kecamatan,
                    'homebase_desa' => $u->homebase_desa,
                    'notes' => $u->notes,
                    'flights' => $fl,
                    'active_days' => $st ? (int) $st->active_days : 0,
                    'area_ha' => $ha,
                    'spray_l' => $st ? round((float) $st->spray_l, 1) : 0.0,
                    'spread_kg' => $st ? round((float) $st->spread_kg, 1) : 0.0,
                    'hours' => $hrs,
                    'ha_per_hour' => $hrs > 0 ? round($ha / $hrs, 2) : 0.0,
                    'auto_pct' => $fl > 0 ? round(((int) $st->auto_flights / $fl) * 100, 1) : 0.0,
                    'districts_count' => $st ? (int) $st->districts_count : 0,
                    'first_flight' => $st?->first_flight,
                    'last_flight' => $st?->last_flight,
                    'assignments' => $u->assignments->map(fn ($a) => [
                        'id' => $a->id,
                        'manager_type' => $a->manager_type,
                        'manager_name' => $a->manager_name,
                        'pilot_name' => $a->pilot_name ?: 'Belum Ditetapkan',
                        'kecamatan' => $a->kecamatan,
                        'assigned_from' => $a->assigned_from?->format('d M Y'),
                        'assigned_to' => $a->assigned_to ? $a->assigned_to->format('d M Y') : 'Sekarang',
                        'status' => $a->status,
                        'is_current' => $a->is_current,
                    ])->values(),
                ];
            });

        // 2. Komparasi Fase Pengelola (Cut-Off Custody)
        $assignFlightQuery = DB::table('alsintan_unit_assignments as a')
            ->join('alsintan_units as u', 'u.id', '=', 'a.unit_id')
            ->leftJoin('drone_flights as f', 'f.assignment_id', '=', 'a.id')
            ->selectRaw("
                a.id as assignment_id,
                u.unit_name,
                u.tank_capacity_liter,
                u.funding_source,
                u.telemetry_source,
                a.manager_type,
                a.manager_name,
                a.pilot_name,
                a.kecamatan,
                a.assigned_from,
                a.assigned_to,
                a.status,
                a.is_current,
                COUNT(f.id) as flights,
                COUNT(DISTINCT f.flight_date) as active_days,
                COALESCE(SUM(f.area_ha), 0) as area_ha,
                COALESCE(SUM(f.spray_l), 0) as spray_l,
                COALESCE(SUM(f.spread_kg), 0) as spread_kg,
                COALESCE(SUM(f.duration_seconds), 0) as duration_s,
                SUM(CASE WHEN f.flight_mode = 'Auto' THEN 1 ELSE 0 END) as auto_flights,
                COUNT(DISTINCT f.district_id) as districts_count
            ")
            ->groupBy(
                'a.id', 'u.unit_name', 'u.tank_capacity_liter', 'u.funding_source', 'u.telemetry_source',
                'a.manager_type', 'a.manager_name', 'a.pilot_name', 'a.kecamatan',
                'a.assigned_from', 'a.assigned_to', 'a.status', 'a.is_current'
            )
            ->orderByDesc('area_ha')
            ->orderBy('a.id')
            ->get()
            ->map(function ($row) {
                $hrs = round(((int) $row->duration_s) / 3600.0, 2);
                $ha = round((float) $row->area_ha, 2);
                $fl = (int) $row->flights;
                return [
                    'assignment_id' => $row->assignment_id,
                    'label' => "{$row->manager_name} ({$row->unit_name})",
                    'unit_name' => $row->unit_name,
                    'tank_capacity_liter' => (int) $row->tank_capacity_liter,
                    'funding_source' => $row->funding_source,
                    'telemetry_source' => $row->telemetry_source,
                    'manager_type' => $row->manager_type,
                    'manager_name' => $row->manager_name,
                    'pilot_name' => $row->pilot_name ?: '-',
                    'kecamatan' => $row->kecamatan,
                    'period' => date('d M Y', strtotime($row->assigned_from)) . ' – ' . ($row->assigned_to ? date('d M Y', strtotime($row->assigned_to)) : 'Sekarang'),
                    'status' => $row->status,
                    'flights' => $fl,
                    'active_days' => (int) $row->active_days,
                    'area_ha' => $ha,
                    'spray_l' => round((float) $row->spray_l, 1),
                    'spread_kg' => round((float) $row->spread_kg, 1),
                    'hours' => $hrs,
                    'ha_per_hour' => $hrs > 0 ? round($ha / $hrs, 2) : 0.0,
                    'auto_pct' => $fl > 0 ? round(((int) $row->auto_flights / $fl) * 100, 1) : 0.0,
                    'districts_count' => (int) $row->districts_count,
                ];
            });

        // 3. Chart Tren Bulanan
        $monthlyRows = (clone $flightQuery)
            ->selectRaw("
                DATE_FORMAT(flight_date, '%Y-%m') as ym,
                COUNT(*) as flights,
                COALESCE(SUM(area_ha), 0) as area_ha,
                COALESCE(SUM(spray_l), 0) as spray_l,
                COALESCE(SUM(spread_kg), 0) as spread_kg
            ")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        // 4. Chart Distribusi Jam Terbang WIB (05..20)
        $hourRows = (clone $flightQuery)
            ->whereNotNull('takeoff_at')
            ->selectRaw('HOUR(takeoff_at) as hr, COUNT(*) as flights')
            ->groupBy('hr')
            ->pluck('flights', 'hr')
            ->toArray();

        $hourlyLabels = [];
        $hourlyValues = [];
        for ($h = 5; $h <= 20; $h++) {
            $hourlyLabels[] = sprintf('%02d:00', $h);
            $hourlyValues[] = (int) ($hourRows[$h] ?? 0);
        }

        // 5. Rekap 25 Kecamatan (Termasuk Kecamatan Belum Terlayani)
        $flightByDist = (clone $flightQuery)
            ->whereNotNull('district_id')
            ->selectRaw('
                district_id,
                COUNT(*) as flights,
                COALESCE(SUM(area_ha), 0) as area_ha,
                COALESCE(SUM(spray_l), 0) as spray_l,
                COALESCE(SUM(spread_kg), 0) as spread_kg,
                COUNT(DISTINCT subdistrict_id) as desas_count
            ')
            ->groupBy('district_id')
            ->get()
            ->keyBy('district_id');

        $districtCoverage = District::orderBy('name')->get()->map(function ($d) use ($flightByDist) {
            $st = $flightByDist->get($d->id);
            return [
                'id' => $d->id,
                'kecamatan' => $d->name,
                'flights' => $st ? (int) $st->flights : 0,
                'area_ha' => $st ? round((float) $st->area_ha, 2) : 0.0,
                'spray_l' => $st ? round((float) $st->spray_l, 1) : 0.0,
                'spread_kg' => $st ? round((float) $st->spread_kg, 1) : 0.0,
                'desas_count' => $st ? (int) $st->desas_count : 0,
                'is_uncovered' => !$st || ((int) $st->flights === 0),
            ];
        })->sortByDesc('area_ha')->values();

        return response()->json([
            'status' => true,
            'kpi' => [
                'total_units' => $totalUnits,
                'active_units' => $activeUnits,
                'planned_units' => $plannedUnits,
                'total_flights' => $totalFlights,
                'total_missions' => $totalMissions,
                'auto_flights' => $autoFlights,
                'manual_flights' => $manualFlights,
                'auto_pct' => $totalFlights > 0 ? round(($autoFlights / $totalFlights) * 100, 1) : 0.0,
                'total_area_ha' => $totalAreaHa,
                'total_spray_l' => round((float) ($agg->total_spray_l ?? 0), 1),
                'total_spread_kg' => round((float) ($agg->total_spread_kg ?? 0), 1),
                'total_hours' => $totalHours,
                'efficiency_ha_per_hr' => $totalHours > 0 ? round($totalAreaHa / $totalHours, 2) : 0.0,
                'rtk_flights' => $rtkFlights,
                'rtk_pct' => $totalFlights > 0 ? round(($rtkFlights / $totalFlights) * 100, 2) : 0.0,
                'districts_covered' => (int) ($agg->districts_covered ?? 0),
                'villages_covered' => (int) ($agg->villages_covered ?? 0),
                'active_days' => (int) ($agg->active_days ?? 0),
            ],
            'units_summary' => $unitsSummary,
            'custody_comparison' => $assignFlightQuery,
            'charts' => [
                'monthly' => [
                    'labels' => $monthlyRows->pluck('ym'),
                    'area_ha' => $monthlyRows->pluck('area_ha')->map(fn ($v) => round((float) $v, 2)),
                    'flights' => $monthlyRows->pluck('flights')->map(fn ($v) => (int) $v),
                    'spray_l' => $monthlyRows->pluck('spray_l')->map(fn ($v) => round((float) $v, 1)),
                    'spread_kg' => $monthlyRows->pluck('spread_kg')->map(fn ($v) => round((float) $v, 1)),
                ],
                'hourly' => [
                    'labels' => $hourlyLabels,
                    'flights' => $hourlyValues,
                ],
                'task_mix' => [
                    'Spray (Cair)' => (int) ($agg->spray_flights ?? 0),
                    'Spread (Granul)' => (int) ($agg->spread_flights ?? 0),
                ],
                'mode_mix' => [
                    'Auto (Otonom)' => $autoFlights,
                    'Manual' => $manualFlights,
                ],
                'district_coverage' => $districtCoverage,
            ],
        ]);
    }

    /**
     * API GeoJSON: Homebase 7 Unit, Titik Misi Terfilter, & Choropleth Kecamatan
     */
    public function getGeojson(Request $request): JsonResponse
    {
        // 1. Unit Homebase Features
        $unitFlightCounts = DB::table('drone_flights')
            ->selectRaw('unit_id, COUNT(*) as flights, COALESCE(SUM(area_ha), 0) as area_ha')
            ->groupBy('unit_id')
            ->get()
            ->keyBy('unit_id');

        $unitFeatures = [];
        foreach (AlsintanUnit::all() as $u) {
            if (!$u->homebase_lat || !$u->homebase_lng) {
                continue;
            }
            $st = $unitFlightCounts->get($u->id);
            $unitFeatures[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $u->homebase_lng, (float) $u->homebase_lat],
                ],
                'properties' => [
                    'id' => $u->id,
                    'unit_code' => $u->unit_code,
                    'unit_name' => $u->unit_name,
                    'brand' => $u->brand,
                    'model_type' => $u->model_type,
                    'hardware_sn' => $u->hardware_sn ?: '-',
                    'tank_capacity_liter' => $u->tank_capacity_liter,
                    'funding_source' => $u->funding_source,
                    'telemetry_source' => $u->telemetry_source,
                    'asset_status' => $u->asset_status,
                    'current_manager_type' => $u->current_manager_type,
                    'current_manager_name' => $u->current_manager_name,
                    'current_pilot_name' => $u->current_pilot_name ?: 'Belum Ditetapkan',
                    'homebase_kecamatan' => $u->homebase_kecamatan,
                    'homebase_desa' => $u->homebase_desa,
                    'service_radius_km' => (float) $u->service_radius_km,
                    'flights' => $st ? (int) $st->flights : 0,
                    'area_ha' => $st ? round((float) $st->area_ha, 2) : 0.0,
                ],
            ];
        }

        // 2. Mission Marker Features (Terfilter)
        $missionQuery = DroneMission::with(['unit:id,unit_name,tank_capacity_liter,funding_source', 'assignment:id,manager_type,manager_name,pilot_name'])
            ->whereNotNull('centroid_lat')
            ->whereNotNull('centroid_lng');
        $this->applyMissionFilters($missionQuery, $request);

        $missions = $missionQuery->orderByDesc('mission_date')->limit(1000)->get();
        $missionFeatures = [];
        foreach ($missions as $m) {
            $missionFeatures[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $m->centroid_lng, (float) $m->centroid_lat],
                ],
                'properties' => [
                    'id' => $m->id,
                    'mission_code' => $m->mission_code,
                    'unit_id' => $m->unit_id,
                    'unit_name' => $m->unit?->unit_name ?: '-',
                    'tank_capacity_liter' => $m->unit?->tank_capacity_liter ?: 20,
                    'manager_type' => $m->assignment?->manager_type ?: '-',
                    'manager_name' => $m->assignment?->manager_name ?: '-',
                    'pilot_name' => $m->pilot_name_reported ?: ($m->assignment?->pilot_name ?: '-'),
                    'kecamatan' => $m->kecamatan ?: '-',
                    'desa' => $m->desa ?: '-',
                    'mission_date' => $m->mission_date?->format('Y-m-d'),
                    'mission_date_fmt' => $m->mission_date?->format('d M Y'),
                    'task_category' => $m->task_category,
                    'flight_count' => $m->flight_count,
                    'total_area_ha' => round($m->total_area_ha, 2),
                    'total_spray_l' => round($m->total_spray_l, 1),
                    'total_spread_kg' => round($m->total_spread_kg, 1),
                    'duration_min' => round($m->total_duration_s / 60.0, 1),
                    'auto_pct' => $m->flight_count > 0 ? round(($m->auto_flights / $m->flight_count) * 100, 1) : 0,
                ],
            ];
        }

        // 3. District Choropleth Stats
        $flightQuery = DroneFlight::query();
        $this->applyFlightFilters($flightQuery, $request);

        $distAgg = (clone $flightQuery)
            ->whereNotNull('district_id')
            ->selectRaw('
                district_id,
                COUNT(*) as flights,
                COALESCE(SUM(area_ha), 0) as area_ha,
                COALESCE(SUM(spray_l), 0) as spray_l,
                COALESCE(SUM(spread_kg), 0) as spread_kg,
                COUNT(DISTINCT subdistrict_id) as desas_count
            ')
            ->groupBy('district_id')
            ->get()
            ->keyBy('district_id');

        $districtMap = [];
        foreach (District::all() as $d) {
            $st = $distAgg->get($d->id);
            $districtMap[strtolower(trim($d->name))] = [
                'name' => $d->name,
                'flights' => $st ? (int) $st->flights : 0,
                'area_ha' => $st ? round((float) $st->area_ha, 2) : 0.0,
                'spray_l' => $st ? round((float) $st->spray_l, 1) : 0.0,
                'spread_kg' => $st ? round((float) $st->spread_kg, 1) : 0.0,
                'desas_count' => $st ? (int) $st->desas_count : 0,
            ];
        }

        return response()->json([
            'status' => true,
            'units' => [
                'type' => 'FeatureCollection',
                'features' => $unitFeatures,
            ],
            'missions' => [
                'type' => 'FeatureCollection',
                'features' => $missionFeatures,
            ],
            'district_stats' => $districtMap,
        ]);
    }

    /**
     * API JSON: Ambil Jalur Terbang 10Hz (Simplified GeoJSON) & Detail Sortie dalam 1 Misi
     */
    public function getMissionTracks(int $id): JsonResponse
    {
        $mission = DroneMission::with([
            'unit:id,unit_name,tank_capacity_liter,funding_source,hardware_sn',
            'assignment:id,manager_type,manager_name,pilot_name',
            'flights' => fn ($q) => $q->orderBy('takeoff_at'),
        ])->findOrFail($id);

        $trackFeatures = [];
        $flightRows = [];

        foreach ($mission->flights as $fl) {
            $geom = $fl->track_geojson ? json_decode($fl->track_geojson, true) : null;
            if ($geom) {
                $trackFeatures[] = [
                    'type' => 'Feature',
                    'geometry' => $geom,
                    'properties' => [
                        'flight_id' => $fl->id,
                        'external_record_id' => $fl->external_record_id,
                        'task_type' => $fl->task_type,
                        'flight_mode' => $fl->flight_mode,
                        'takeoff_at' => $fl->takeoff_at?->format('H:i:s'),
                        'area_ha' => round($fl->area_ha, 3),
                        'spray_l' => round($fl->spray_l, 2),
                        'spread_kg' => round($fl->spread_kg, 2),
                        'battery_start_pct' => $fl->battery_start_pct,
                        'battery_end_pct' => $fl->battery_end_pct,
                    ],
                ];
            }

            $flightRows[] = [
                'id' => $fl->id,
                'external_record_id' => $fl->external_record_id,
                'takeoff_at' => $fl->takeoff_at?->format('H:i:s') ?: '-',
                'duration_seconds' => $fl->duration_seconds,
                'task_type' => $fl->task_type,
                'flight_mode' => $fl->flight_mode,
                'area_ha' => round($fl->area_ha, 3),
                'spray_l' => round($fl->spray_l, 2),
                'spread_kg' => round($fl->spread_kg, 2),
                'max_speed_ms' => $fl->max_speed_ms,
                'radar_height_m' => $fl->radar_height_m,
                'battery_start_pct' => $fl->battery_start_pct,
                'battery_end_pct' => $fl->battery_end_pct,
                'rtk_status' => $fl->rtk_status ?: 'SINGLE_POINT',
                'obstacle_hits' => $fl->obstacle_hits,
                'playback_url' => $fl->playback_url,
            ];
        }

        return response()->json([
            'status' => true,
            'mission' => [
                'id' => $mission->id,
                'mission_code' => $mission->mission_code,
                'mission_date' => $mission->mission_date?->format('d M Y'),
                'unit_name' => $mission->unit?->unit_name ?: '-',
                'manager_name' => $mission->assignment?->manager_name ?: '-',
                'pilot_name' => $mission->pilot_name_reported ?: ($mission->assignment?->pilot_name ?: '-'),
                'kecamatan' => $mission->kecamatan ?: '-',
                'desa' => $mission->desa ?: '-',
                'task_category' => $mission->task_category,
                'flight_count' => $mission->flight_count,
                'total_area_ha' => round($mission->total_area_ha, 2),
                'total_spray_l' => round($mission->total_spray_l, 1),
                'total_spread_kg' => round($mission->total_spread_kg, 1),
                'centroid_lat' => $mission->centroid_lat,
                'centroid_lng' => $mission->centroid_lng,
            ],
            'tracks' => [
                'type' => 'FeatureCollection',
                'features' => $trackFeatures,
            ],
            'flights' => $flightRows,
        ]);
    }

    /**
     * API DataTables Server-Side: Daftar Misi Harian Drone
     */
    public function getMissionsTable(Request $request): JsonResponse
    {
        $query = DroneMission::with([
            'unit:id,unit_name,tank_capacity_liter,funding_source',
            'assignment:id,manager_type,manager_name,pilot_name',
        ]);

        $this->applyMissionFilters($query, $request);

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kecamatan', 'LIKE', "%{$search}%")
                    ->orWhere('desa', 'LIKE', "%{$search}%")
                    ->orWhere('pilot_name_reported', 'LIKE', "%{$search}%")
                    ->orWhere('mission_code', 'LIKE', "%{$search}%")
                    ->orWhereHas('unit', fn ($uq) => $uq->where('unit_name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('assignment', fn ($aq) => $aq->where('manager_name', 'LIKE', "%{$search}%"));
            });
        }

        $recordsTotal = DroneMission::count();
        $recordsFiltered = (clone $query)->count();

        $columns = [
            0 => 'id',
            1 => 'mission_date',
            2 => 'unit_id',
            3 => 'assignment_id',
            4 => 'kecamatan',
            5 => 'task_category',
            6 => 'flight_count',
            7 => 'total_area_ha',
            8 => 'total_spray_l',
            9 => 'total_duration_s',
            10 => 'id',
        ];

        $orderColIndex = (int) $request->input('order.0.column', 1);
        $rawDir = strtolower((string) $request->input('order.0.dir', 'desc'));
        $orderDir = in_array($rawDir, ['asc', 'desc'], true) ? $rawDir : 'desc';
        $orderCol = $columns[$orderColIndex] ?? 'mission_date';

        $start = max(0, (int) $request->input('start', 0));
        $rawLength = (int) $request->input('length', 10);
        $length = max(1, min($rawLength > 0 ? $rawLength : 10, 100));

        $rows = $query->orderBy($orderCol, $orderDir)
            ->orderByDesc('id')
            ->skip($start)
            ->take($length)
            ->get()
            ->map(function ($m) {
                return [
                    'id' => $m->id,
                    'mission_code' => $m->mission_code,
                    'mission_date' => $m->mission_date?->format('d M Y') ?: '-',
                    'unit_name' => $m->unit?->unit_name ?: '-',
                    'tank_capacity_liter' => $m->unit?->tank_capacity_liter ?: 20,
                    'manager_type' => $m->assignment?->manager_type ?: '-',
                    'manager_name' => $m->assignment?->manager_name ?: '-',
                    'pilot_name' => $m->pilot_name_reported ?: ($m->assignment?->pilot_name ?: '-'),
                    'kecamatan' => $m->kecamatan ?: '-',
                    'desa' => $m->desa ?: '-',
                    'task_category' => $m->task_category,
                    'flight_count' => $m->flight_count,
                    'total_area_ha' => round($m->total_area_ha, 2),
                    'total_spray_l' => round($m->total_spray_l, 1),
                    'total_spread_kg' => round($m->total_spread_kg, 1),
                    'duration_min' => round($m->total_duration_s / 60.0, 1),
                    'auto_pct' => $m->flight_count > 0 ? round(($m->auto_flights / $m->flight_count) * 100, 0) : 0,
                    'centroid_lat' => $m->centroid_lat,
                    'centroid_lng' => $m->centroid_lng,
                ];
            });

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }

    protected function applyFlightFilters($query, Request $request): void
    {
        if ($request->filled('unit_id')) {
            $query->where('unit_id', (int) $request->input('unit_id'));
        }
        if ($request->filled('assignment_id')) {
            $query->where('assignment_id', (int) $request->input('assignment_id'));
        }
        if ($request->filled('manager_type')) {
            $mType = trim((string) $request->input('manager_type'));
            $query->whereHas('assignment', fn ($q) => $q->where('manager_type', $mType));
        }
        if ($request->filled('district_ids')) {
            $ids = is_array($request->input('district_ids'))
                ? array_filter(array_map('intval', $request->input('district_ids')))
                : array_filter(array_map('intval', explode(',', (string) $request->input('district_ids'))));
            if (!empty($ids)) {
                $query->whereIn('district_id', $ids);
            }
        }
        if ($request->filled('task_type')) {
            $query->where('task_type', (string) $request->input('task_type'));
        }
        if ($request->filled('flight_mode')) {
            $query->where('flight_mode', (string) $request->input('flight_mode'));
        }
        if ($request->filled('year')) {
            $query->whereYear('flight_date', (int) $request->input('year'));
        }
    }

    protected function applyMissionFilters($query, Request $request): void
    {
        if ($request->filled('unit_id')) {
            $query->where('unit_id', (int) $request->input('unit_id'));
        }
        if ($request->filled('assignment_id')) {
            $query->where('assignment_id', (int) $request->input('assignment_id'));
        }
        if ($request->filled('manager_type')) {
            $mType = trim((string) $request->input('manager_type'));
            $query->whereHas('assignment', fn ($q) => $q->where('manager_type', $mType));
        }
        if ($request->filled('district_ids')) {
            $ids = is_array($request->input('district_ids'))
                ? array_filter(array_map('intval', $request->input('district_ids')))
                : array_filter(array_map('intval', explode(',', (string) $request->input('district_ids'))));
            if (!empty($ids)) {
                $query->whereIn('district_id', $ids);
            }
        }
        if ($request->filled('task_type')) {
            $tt = (string) $request->input('task_type');
            if ($tt === 'Spray') {
                $query->whereIn('task_category', ['Spray', 'Mixed']);
            } elseif ($tt === 'Spread') {
                $query->whereIn('task_category', ['Spread', 'Mixed']);
            }
        }
        if ($request->filled('flight_mode')) {
            $mode = (string) $request->input('flight_mode');
            if ($mode === 'Auto') {
                $query->where('auto_flights', '>', 0);
            } elseif ($mode === 'Manual') {
                $query->where('manual_flights', '>', 0);
            }
        }
        if ($request->filled('year')) {
            $query->whereYear('mission_date', (int) $request->input('year'));
        }
    }
}
