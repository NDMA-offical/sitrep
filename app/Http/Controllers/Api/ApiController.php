<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Sitrep;
use App\Models\Road;
use App\Models\Bridge;
use App\Models\Province;
use App\Models\District;
use App\Models\FloodReliefActivity;
use App\Models\Cause;
use App\Models\SitrepAnnex;
use Carbon\Carbon;

class ApiController extends Controller
{
    // Get All Deaths Data
    public function deaths(Request $request)
    {
        try {
            [$from, $to] = $this->getDateRange($request);

            $sitreps = $this->getSitrepData($from, $to);

            $result = $this->processSitrepData($sitreps, 'deaths');

            return response()->json($result, 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }

    // Get All Injuri Data
    public function injuries(Request $request)
    {
        try {
            [$from, $to] = $this->getDateRange($request);

            $sitreps = $this->getSitrepData($from, $to);

            $result = $this->processSitrepData($sitreps, 'injuries');

            return response()->json($result, 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }

    // Get All Damages Data
    public function damages(Request $request)
    {
        try {
            [$from, $to] = $this->getDateRange($request);

            $sitreps = $this->getSitrepData($from, $to);

            $result = $this->processDamagedData($sitreps, 'damages');

            return response()->json($result, 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }


    // Get All Flood activity 
    public function floodActivity(Request $request)
    {
        try {
            [$from, $to] = $this->getDateRange($request);

            $sitreps = $this->getSitrepData($from, $to);

            $activities = FloodReliefActivity::pluck('name', 'id')->toArray();

            $result = $this->processSitrepData($sitreps, 'flood_reliefs', $activities);

            return response()->json($result, 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }

    // Get All Camps (medical & Relief) and Rescue Operations
    public function campOperation(Request $request)
    {
        try {
            [$from, $to] = $this->getDateRange($request);

            $sitreps = $this->getSitrepData($from, $to);

            $result = $this->processDamagedData($sitreps, 'campOpe');

            return response()->json($result, 200);
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }

    // Generic Function For Date Range
    private function getDateRange(Request $request)
    {
        $from = $request->input('date_from')
            ? Carbon::parse($request->input('date_from'))->startOfDay()
            : null;

        $to = $request->input('date_to')
            ? Carbon::parse($request->input('date_to'))->endOfDay()
            : null;

        return [$from, $to];
    }
    // Get Sitrep Data 
    private function getSitrepData($from, $to)
    {
        $query = Sitrep::with('province');

        if ($from && $to) {
            $query->whereBetween('date', [$from, $to]);
        }

        return $query->get();
    }
    // Process Sitrep Data 
    private function processSitrepData($sitreps, $column, $activities = [])
    {
        $grouped = [];

        foreach ($sitreps as $sitrepData) {
            $provinceName = $sitrepData->province->name ?? 'Unknown Province';
            $jsonData = json_decode($sitrepData->$column, true);

            if (is_array($jsonData)) {
                // 1️⃣ DEATHS format = array of entries
                if (array_is_list($jsonData)) {
                    foreach ($jsonData as $entry) {
                        $district = District::find($entry['district_id']);
                        $districtName = $district ? $district->name : 'Unknown District';
                        $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                        $grouped[$provinceName][] = [
                            'district' => $districtName,
                            'data' => [

                                'male' => $entry['male'] ?? 0,
                                'female' => $entry['female'] ?? 0,
                                'children' => $entry['children'] ?? 0,
                                'cause_of_death' => $entry['cause_of_death'] ?? '-',
                                'remarks' => $entry['remarks'] ?? '-',
                            ]
                        ];
                    }
                }

                // 2️⃣ FLOOD_RELIEFS format = keyed by district ID
                else {
                    foreach ($jsonData as $districtId => $entry) {
                        $district = District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';
                        $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                        $remarks = $entry['remarks'] ?? '-';
                        unset($entry['remarks']);

                        $newData = [];

                        if (!empty($activities)) {
                            foreach ($entry as $activityId => $value) {
                                $activityName = $activities[$activityId] ?? "Activity #$activityId";
                                $newData[$activityName] = $value;
                            }
                        } else {
                            $newData = $entry;
                        }

                        $grouped[$provinceName][] = [
                            'district' => $districtName,
                            'data' => $newData,
                            'remarks' => $remarks
                        ];
                    }
                }
            }
        }

        return $grouped;
    }


    private function processDamagedData($sitreps, $type)
    {
        $damagesByDistrict = [];

        foreach ($sitreps as $sitrep) {
            // --- Houses & Livestock ---
            if ($type === 'damages' && !empty($sitrep->houses_livestocks)) {
                $houses = json_decode($sitrep->houses_livestocks, true);
                foreach ($houses as $districtId => $data) {
                    $districtInfo = $this->getDistrictInfo($districtId);
                    if (!$districtInfo || !$districtInfo->province) continue;

                    $key = $districtId;

                    if (!isset($damagesByDistrict[$key])) {
                        $damagesByDistrict[$key] = [
                            'province_name' => $districtInfo->province->name,
                            'district' => $districtInfo->name,
                            'data' => [
                                'partial_houses' => 0,
                                'full_houses' => 0,
                                'livestock_perished' => 0,
                                'roads_damaged_length' => 0,
                                'bridges_damaged' => 0,
                            ]
                        ];
                    }

                    $damagesByDistrict[$key]['data']['partial_houses'] += is_numeric($data['partial'] ?? null) ? (int)$data['partial'] : 0;
                    $damagesByDistrict[$key]['data']['full_houses'] += is_numeric($data['full'] ?? null) ? (int)$data['full'] : 0;
                    $damagesByDistrict[$key]['data']['livestock_perished'] += is_numeric($data['livestock_perished'] ?? null) ? (int)$data['livestock_perished'] : 0;
                }
            }

            // --- Roads ---
            if ($type === 'damages' && !empty($sitrep->roads)) {
                $roads = json_decode($sitrep->roads, true);
                foreach ($roads as $districtId => $data) {
                    $districtInfo = $this->getDistrictInfo($districtId);
                    if (!$districtInfo || !$districtInfo->province) continue;

                    $key = $districtId;

                    if (!isset($damagesByDistrict[$key])) {
                        $damagesByDistrict[$key] = [
                            'province_name' => $districtInfo->province->name,
                            'district' => $districtInfo->name,
                            'data' => [
                                'partial_houses' => 0,
                                'full_houses' => 0,
                                'livestock_perished' => 0,
                                'roads_damaged_length' => 0,
                                'bridges_damaged' => 0,
                            ]
                        ];
                    }

                    foreach ($data as $k => $val) {
                        if ($k !== 'remarks' && is_numeric($val)) {
                            $damagesByDistrict[$key]['data']['roads_damaged_length'] += (int)$val;
                        }
                    }
                }
            }

            // --- Bridges ---
            if ($type === 'damages' && !empty($sitrep->bridges)) {
                $bridges = json_decode($sitrep->bridges, true);

                foreach ($bridges as $districtId => $data) {
                    $districtInfo = $this->getDistrictInfo($districtId);
                    if (!$districtInfo || !$districtInfo->province) continue;

                    $key = $districtId;

                    if (!isset($damagesByDistrict[$key])) {
                        $damagesByDistrict[$key] = [
                            'province_name' => $districtInfo->province->name,
                            'district'      => $districtInfo->name,
                            'data'          => [
                                'partial_houses'       => 0,
                                'full_houses'          => 0,
                                'livestock_perished'   => 0,
                                'roads_damaged_length' => 0,
                                'bridges_damaged'      => 0,
                            ]
                        ];
                    }

                    foreach ($data as $k => $val) {
                        if ($k === 'remarks') continue;

                        // Extract number before any text/parenthesis
                        if (preg_match('/^\d+/', $val, $matches)) {
                            $number = (int)$matches[0];
                            $damagesByDistrict[$key]['data']['bridges_damaged'] += $number;
                        }
                    }
                }
            }


            // --- Camps and Opesration ---
            if($type === 'campOpe' && !empty($sitrep->relief_camps)){
                $relief_camps = json_decode($sitrep->relief_camps, true);
                foreach ($relief_camps as $districtId => $data) {
                    $districtInfo = $this->getDistrictInfo($districtId);
                    if (!$districtInfo || !$districtInfo->province) continue;

                    $key = $districtId;

                    if (!isset($damagesByDistrict[$key])) {
                        $damagesByDistrict[$key] = [
                            'province_name' => $districtInfo->province->name,
                            'district' => $districtInfo->name,
                            'data' => [
                                'no_of_relief_camps' => 0,
                                'no_of_medical_camps' => 0,
                                'no_of_rescue_operation' => 0,
                            ]
                        ];
                    }

                    foreach ($data as $k => $val) {
                        if ($k !== 'remarks' && is_numeric($val)) {
                            $damagesByDistrict[$key]['data']['no_of_relief_camps'] += (int)$val;
                        }
                    }
                }
            }
            if($type === 'campOpe' && !empty($sitrep->medical_camps)){
                $medical_camps = json_decode($sitrep->medical_camps, true);
                foreach ($medical_camps as $districtId => $data) {
                    $districtInfo = $this->getDistrictInfo($districtId);
                    if (!$districtInfo || !$districtInfo->province) continue;

                    $key = $districtId;

                    if (!isset($damagesByDistrict[$key])) {
                        $damagesByDistrict[$key] = [
                            'province_name' => $districtInfo->province->name,
                            'district' => $districtInfo->name,
                            'data' => [
                                'no_of_relief_camps' => 0,
                                'no_of_medical_camps' => 0,
                                'no_of_rescue_operation' => 0,
                            ]
                        ];
                    }

                    foreach ($data as $k => $val) {
                        if ($k !== 'remarks' && is_numeric($val)) {
                            $damagesByDistrict[$key]['data']['no_of_medical_camps'] += (int)$val;
                        }
                    }
                }
            }
            if($type === 'campOpe' && !empty($sitrep->rescue_operation)){
                $rescue_operation = json_decode($sitrep->rescue_operation, true);
                foreach ($rescue_operation as $districtId => $data) {
                    $districtInfo = $this->getDistrictInfo($districtId);
                    if (!$districtInfo || !$districtInfo->province) continue;

                    $key = $districtId;

                    if (!isset($damagesByDistrict[$key])) {
                        $damagesByDistrict[$key] = [
                            'province_name' => $districtInfo->province->name,
                            'district' => $districtInfo->name,
                            'data' => [
                                'no_of_relief_camps' => 0,
                                'no_of_medical_camps' => 0,
                                'no_of_rescue_operation' => 0,
                            ]
                        ];
                    }

                    foreach ($data as $k => $val) {
                        if ($k !== 'remarks' && is_numeric($val)) {
                            $damagesByDistrict[$key]['data']['no_of_rescue_operation'] += (int)$val;
                        }
                    }
                }
            }
        }

        // Group by province name
        $grouped = collect($damagesByDistrict)
            ->groupBy('province_name')
            ->map(function ($districts) {
                return $districts->values()->map(function ($item) {
                    return [
                        'district' => $item['district'],
                        'data' => $item['data'],
                    ];
                });
            });

        return $grouped;
    }

    private function getDistrictInfo($districtId)
    {
        return District::with('province') // 👈 this is the fix
            ->select('id', 'name', 'province_id') // include province_id if needed
            ->where('id', $districtId)
            ->first();
    }





}
