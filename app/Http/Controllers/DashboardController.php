<?php

namespace App\Http\Controllers;

use App\Models\Sitrep;
use App\Models\Province;
use App\Models\Cause;
use App\Models\ActivityLog;
use App\Models\FloodReliefActivity;
use App\Models\Road;
use App\Models\Bridge;
use App\Models\District;
use App\Models\SitrepAnnex;
use App\Models\FederalRelief;
use App\Models\Agriculture;
use App\Models\Inundation;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $todaySitreps = Sitrep::whereDate('date', $today)->get();
        $allSitreps = Sitrep::all();

        // Call method with $this
        $todayTotals = $this->calculateSitrepTotals($todaySitreps);
        $overallTotals = $this->calculateSitrepTotals($allSitreps);
        // dd($todayTotals);
        // Example return (you can pass both to the view)
        return view('dashboard', compact('todayTotals', 'overallTotals'));
    }

    public function pindex(Request $request)
    {
        $today = Carbon::today();

        $todaySitreps = Sitrep::whereDate('date', $today)->get();
        $allSitreps = Sitrep::all();

        // Call method with $this
        $todayTotals = $this->calculateSitrepTotals($todaySitreps);
        $overallTotals = $this->calculateSitrepTotals($allSitreps);
        // dd($todayTotals);
        // Example return (you can pass both to the view)
        return view('pdashboard', compact('todayTotals', 'overallTotals'));
    }

    public function findex(Request $request)
    {
        try {
            // Fetch Sitrep entries within date range
            $lastSitrep = Sitrep::latest('date')->first();
            $sitrep = Sitrep::where('date', $lastSitrep->date)->get();
            $allSitrep = Sitrep::get();

            foreach ($sitrep as $report) {
                $report->decoded_deaths = json_decode($report->deaths, true);
            }

            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
            // dd($lastSitrep);
            return view('fdashboard', compact('lastSitrep', 'sitrep', 'roads', 'bridges', 'floodReliefActivities', 'causesList', 'uploadedAnnexes', 'allSitrep'));
        } catch (\Throwable $th) {
            dd($th);
        }
    }


    public function findexn(Request $request)
    {
        try {
            // Get date range from request
            $reqDateFrom = $dateFrom = $request->input('from_date');
            $reqDateTo = $dateTo = $request->input('to_date');
            
            if (!$dateFrom && !$dateTo) {
                // 👉 Case 1: No date selected → only latest record
                $lastSitrep = Sitrep::latest('date')->first();
                    $sitrep = Sitrep::where('date', $lastSitrep->date)->get(); // ensure collection
                    $dateFrom = $dateTo = $lastSitrep->date;
                
            } else {
                // 👉 Case 2: Dates selected → get range
                if (!$dateTo) {
                    $dateTo = Sitrep::latest('date')->value('date');
                }
                if (!$dateFrom) {
                    $dateFrom = Sitrep::oldest('date')->value('date');
                }

                $startDate = Carbon::parse($dateFrom)->startOfDay();
                $endDate   = Carbon::parse($dateTo)->endOfDay();

                $lastSitrep = Sitrep::whereBetween('date', [$startDate, $endDate])
                    ->orderBy('date', 'desc')
                    ->first();

                if (!$lastSitrep) {
                    $lastSitrep = Sitrep::latest('date')->first();
                }

                $sitrep = Sitrep::whereBetween('date', [$startDate, $endDate])
                    ->orderBy('date', 'desc')
                    ->get();
            }

            // Decode deaths JSON safely
            foreach ($sitrep as $report) {
                $report->decoded_deaths = json_decode($report->deaths, true);
            }

            // All sitreps (for dropdowns, lists, etc.)
            $allSitrep = Sitrep::all();

            // ✅ Federal Relief Data
            $federalReliefs = FederalRelief::with('province')->get();

            if ($reqDateFrom && $reqDateTo) {
                $federalReliefSingle = FederalRelief::with('province')
                    ->whereBetween('date', [
                        Carbon::parse($dateFrom)->startOfDay(),
                        Carbon::parse($dateTo)->endOfDay()
                    ])
                    ->orderBy('date', 'desc')
                    ->get();
            } else {
                // $lastDate = FederalRelief::max('date');

                // $federalReliefSingle = FederalRelief::with('province')
                //     ->whereDate('date', $lastDate)
                //     ->get();
                $federalReliefSingle = FederalRelief::with('province')
                    ->whereDate('date', $lastSitrep->date)
                    ->get();   
            }
            // Related data
            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::with('ReliefCategory')
                                    ->select('id', 'name', 'relief_category_id')
                                    ->get();

            // Uploaded annexes for the filtered sitrep IDs
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
            $agriculture = Agriculture::latest('last_updated_at')->first();
            // if ($reqDateFrom && $reqDateTo) {
            //     $agriculture = Agriculture::where('last_updated_at', $reqDateTo)->first();
            // }
            $minDate = $sitrep->min('date');
            $maxDate = $sitrep->max('date');
            $latestInun = Inundation::latest()->first();
            $inun = $this->getProvinceSummary();
            // dd($inun);
            return view('fdashboardn', compact(
                'lastSitrep',
                'sitrep',
                'roads',
                'bridges',
                'floodReliefActivities',
                'causesList',
                'uploadedAnnexes',
                'allSitrep',
                'federalReliefs',
                'federalReliefSingle',
                'minDate',
                'maxDate',
                'dateFrom',
                'dateTo',
                'agriculture',
                'inun',
                'latestInun'
            ));
        } catch (\Throwable $th) {
            dd($th);
        }
    }

    public function inundationReport(Request $request)
    {
        try {

            $latestInun = Inundation::latest()->first();
            $inun = $this->getProvinceSummary();
            // dd($inun);
            return view('inundateReport', compact(
                'inun',
                'latestInun'
            ));
        } catch (\Throwable $th) {
            dd($th);
        }
    }


    public function findexneocn(Request $request)
    {
        try {
            // Get date range from request
            $reqDateFrom = $dateFrom = $request->input('from_date');
            $reqDateTo = $dateTo = $request->input('to_date');
            
            if (!$dateFrom && !$dateTo) {
                // 👉 Case 1: No date selected → only latest record
                $lastSitrep = Sitrep::latest('date')->first();
                    $sitrep = Sitrep::where('date', $lastSitrep->date)->get(); // ensure collection
                    $dateFrom = $dateTo = $lastSitrep->date;
                
            } else {
                // 👉 Case 2: Dates selected → get range
                if (!$dateTo) {
                    $dateTo = Sitrep::latest('date')->value('date');
                }
                if (!$dateFrom) {
                    $dateFrom = Sitrep::oldest('date')->value('date');
                }

                $startDate = Carbon::parse($dateFrom)->startOfDay();
                $endDate   = Carbon::parse($dateTo)->endOfDay();

                $lastSitrep = Sitrep::whereBetween('date', [$startDate, $endDate])
                    ->orderBy('date', 'desc')
                    ->first();

                if (!$lastSitrep) {
                    $lastSitrep = Sitrep::latest('date')->first();
                }

                $sitrep = Sitrep::whereBetween('date', [$startDate, $endDate])
                    ->orderBy('date', 'desc')
                    ->get();
            }

            // Decode deaths JSON safely
            foreach ($sitrep as $report) {
                $report->decoded_deaths = json_decode($report->deaths, true);
            }

            // All sitreps (for dropdowns, lists, etc.)
            $allSitrep = Sitrep::all();

            // ✅ Federal Relief Data
            $federalReliefs = FederalRelief::with('province')->get();

            if ($reqDateFrom && $reqDateTo) {
                $federalReliefSingle = FederalRelief::with('province')
                    ->whereBetween('date', [
                        Carbon::parse($dateFrom)->startOfDay(),
                        Carbon::parse($dateTo)->endOfDay()
                    ])
                    ->orderBy('date', 'desc')
                    ->get();
            } else {
                $lastDate = FederalRelief::max('date');

                $federalReliefSingle = FederalRelief::with('province')
                    ->whereDate('date', $lastDate)
                    ->get();

            }

            // Related data
            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::with('ReliefCategory')
                                    ->select('id', 'name', 'relief_category_id')
                                    ->get();
            $minDate = $sitrep->min('date');
            $maxDate = $sitrep->max('date');
            // Uploaded annexes for the filtered sitrep IDs
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
            // dd($federalReliefs);
            return view('fdashboardneoc', compact(
                'lastSitrep',
                'sitrep',
                'roads',
                'bridges',
                'floodReliefActivities',
                'causesList',
                'uploadedAnnexes',
                'allSitrep',
                'dateFrom',
                'dateTo',
                'federalReliefs',
                'federalReliefSingle',
                'minDate',
                'maxDate'
            ));
        } catch (\Throwable $th) {
            dd($th);
        }
    }


    // new with full width
    public function findexneoc(Request $request)
    {
        try {
            // Get date range from request (default: latest available date)
            $dateFrom = $request->input('from_date');
            $dateTo   = $request->input('to_date');

            // If no date_to provided, use the latest Sitrep date
            if (!$dateTo) {
                $dateTo = Sitrep::latest('date')->value('date');
            }

            // Get lastSitrep based on date_to, fallback to latest record if not found
            $lastSitrep = Sitrep::whereDate('date', $dateTo)->first();
            if (!$lastSitrep) {
                $lastSitrep = Sitrep::latest('date')->first();
            }

            // If no date_from provided, use earliest sitrep date
            if (!$dateFrom) {
                $dateFrom = Sitrep::oldest('date')->value('date');
            }

            // Ensure we include the entire end date (if datetime field)
            $startDate = Carbon::parse($dateFrom)->startOfDay();
            $endDate   = Carbon::parse($dateTo)->endOfDay();

            // Fetch Sitrep entries in date range
            $sitrep = Sitrep::whereBetween('date', [$startDate, $endDate])
                ->orderBy('date', 'desc')
                ->get();

            // Decode deaths JSON
            foreach ($sitrep as $report) {
                $report->decoded_deaths = json_decode($report->deaths, true);
            }

            // Related data
            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::with('ReliefCategory')
                                    ->select('id', 'name', 'relief_category_id')
                                    ->get();
            
            // Uploaded annexes for the filtered sitrep IDs
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();

            // All sitreps in same date range
            $allSitrep = Sitrep::whereBetween('date', [$startDate, $endDate])
                ->orderBy('date', 'desc')
                ->get();

            // ✅ Fetch ALL Federal Relief data (not limited by sitrep IDs)
            $federalReliefs = FederalRelief::with('province')->get();
            // dd($federalReliefs);
            return view('fdashboardneoc', compact(
                'lastSitrep',
                'sitrep',
                'roads',
                'bridges',
                'floodReliefActivities',
                'causesList',
                'uploadedAnnexes',
                'allSitrep',
                'federalReliefs',
                'dateFrom',
                'dateTo'
            ));
        } catch (\Throwable $th) {
            dd($th);
        }
    }




    // Function to calculate totals
    private function calculateSitrepTotals($sitreps)
    {
        $totals = [
            'deaths' => ['male' => 0, 'female' => 0, 'children' => 0, 'total' => 0],
            'injuries' => ['male' => 0, 'female' => 0, 'children' => 0, 'total' => 0],
            'houses' => ['partial' => 0, 'full' => 0, 'total' => 0],
            'livestock' => 0,
            'flood_reliefs' => ['total' => 0, 'activities' => []],
            'relief_camps' => ['no_of_camps' => 0, 'population' => 0],
            'medical_camps' => ['no_of_camps' => 0, 'patient' => 0],
            'rescue_operations' => ['no_of_operation' => 0, 'no_of_people_rescue' => 0],
        ];

        foreach ($sitreps as $sitrep) {
            // Deaths
            $deaths = json_decode($sitrep->deaths, true);
            if (is_array($deaths)) {
                foreach ($deaths as $d) {
                    $totals['deaths']['male'] += $d['male'] ?? 0;
                    $totals['deaths']['female'] += $d['female'] ?? 0;
                    $totals['deaths']['children'] += $d['children'] ?? 0;
                }
            }

            // Injuries
            $injuries = json_decode($sitrep->injuries, true);
            if (is_array($injuries)) {
                foreach ($injuries as $i) {
                    $totals['injuries']['male'] += $i['male'] ?? 0;
                    $totals['injuries']['female'] += $i['female'] ?? 0;
                    $totals['injuries']['children'] += $i['children'] ?? 0;
                }
            }

            // Houses & Livestock
            $houses = json_decode($sitrep->houses_livestocks, true);
            if (is_array($houses)) {
                foreach ($houses as $h) {
                    $totals['houses']['partial'] += $h['partial'] ?? 0;
                    $totals['houses']['full'] += $h['full'] ?? 0;
                    $totals['livestock'] += $h['livestock_perished'] ?? 0;
                }
            }

            // Flood Reliefs
            $activityNames = FloodReliefActivity::pluck('name', 'id')->toArray(); // Add this before loop
            // Inside flood relief processing in calculateSitrepTotals():
            $floodReliefs = json_decode($sitrep->flood_reliefs, true);
            if (is_array($floodReliefs)) {
                foreach ($floodReliefs as $relief) {
                    if (is_array($relief)) {
                        foreach ($relief as $key => $value) {
                            if ($key !== 'remarks') {
                                $totals['flood_reliefs']['total'] += (int)$value;
                                $activityName = $activityNames[$key] ?? "Activity #$key";
                                $totals['flood_reliefs']['activities'][$activityName] =
                                    ($totals['flood_reliefs']['activities'][$activityName] ?? 0) + (int)$value;
                            }
                        }
                    }
                }
            }


            // Relief Camps
            $reliefCamps = json_decode($sitrep->relief_camps, true);
            if (is_array($reliefCamps)) {
                foreach ($reliefCamps as $camp) {
                    $totals['relief_camps']['no_of_camps'] += $camp['no_of_camps'] ?? 0;
                    $totals['relief_camps']['population'] += $camp['population'] ?? 0;
                }
            }

            // Medical Camps
            $medicalCamps = json_decode($sitrep->medical_camps, true);
            if (is_array($medicalCamps)) {
                foreach ($medicalCamps as $camp) {
                    $totals['medical_camps']['no_of_camps'] += $camp['no_of_camps'] ?? 0;
                    $totals['medical_camps']['patient'] += $camp['patient'] ?? 0;
                }
            }

            // Rescue Operations
            $rescue = json_decode($sitrep->rescue_operation, true);
            if (is_array($rescue)) {
                foreach ($rescue as $r) {
                    $totals['rescue_operations']['no_of_operation'] += $r['no_of_operation'] ?? 0;
                    $totals['rescue_operations']['no_of_people_rescue'] += $r['no_of_people_rescue'] ?? 0;
                }
            }
        }

        // Finalize totals
        $totals['deaths']['total'] = $totals['deaths']['male'] + $totals['deaths']['female'] + $totals['deaths']['children'];
        $totals['injuries']['total'] = $totals['injuries']['male'] + $totals['injuries']['female'] + $totals['injuries']['children'];
        $totals['houses']['total'] = $totals['houses']['partial'] + $totals['houses']['full'];

        return $totals;
    }

    public function deathsChart(Request $request)
    {
        $from = $request->input('date_from', now()->toDateString());
        $to = $request->input('date_to', now()->toDateString());

        $provinces = Province::pluck('name', 'id')->toArray();
        $data = array_fill_keys(array_values($provinces), 0);

        $sitreps = Sitrep::whereBetween('date', [$from, $to])->get();

        foreach ($sitreps as $sitrep) {
            $province = $provinces[$sitrep->province_id] ?? 'Unknown';
            foreach (json_decode($sitrep->deaths, true) ?? [] as $d) {
                $data[$province] += ($d['male'] ?? 0) + ($d['female'] ?? 0) + ($d['children'] ?? 0);
            }
        }

        return response()->json([
            'labels' => array_keys($data),
            'data' => array_values($data),
        ]);
    }
    public function deathsCause(Request $request)
    {
        $from = $request->input('date_from', now()->toDateString());
        $to = $request->input('date_to', now()->toDateString());

        // Get provinces: [id => name]
        $provinces = Province::pluck('name', 'id')->toArray();

        // Get causes: [id => title]
        $causes = Cause::pluck('title', 'id')->toArray();
        
        // Prepare result structure
        $result = [];

        // Get sitreps for range
        $sitreps = Sitrep::whereBetween('date', [$from, $to])->get();

        foreach ($sitreps as $sitrep) {
            $province = $provinces[$sitrep->province_id];

            // Initialize province block
            if (!isset($result[$province])) {
                $result[$province] = [];
            }

            $deaths = json_decode($sitrep->deaths, true);

            foreach ($deaths ?? [] as $death) {
                $causeId = $death['cause_of_death'];
                $causeTitle = $causes[$causeId];
                
                $count = ($death['male'] ?? 0) + ($death['female'] ?? 0) + ($death['children'] ?? 0);

                // Initialize cause count under province
                if (!isset($result[$province][$causeTitle])) {
                    $result[$province][$causeTitle] = 0;
                }

                $result[$province][$causeTitle] += $count;
            }
        }

        return response()->json($result);
    }

    public function injuriesChart(Request $request)
    {
        $from = $request->input('date_from', now()->toDateString());
        $to = $request->input('date_to', now()->toDateString());

        $provinces = Province::pluck('name', 'id')->toArray();
        $data = array_fill_keys(array_values($provinces), 0);

        $sitreps = Sitrep::whereBetween('date', [$from, $to])->get();

        foreach ($sitreps as $sitrep) {
            $province = $provinces[$sitrep->province_id] ?? 'Unknown';
            foreach (json_decode($sitrep->injuries, true) ?? [] as $d) {
                $data[$province] += ($d['male'] ?? 0) + ($d['female'] ?? 0) + ($d['children'] ?? 0);
            }
        }

        return response()->json([
            'labels' => array_keys($data),
            'data' => array_values($data),
        ]);
    }
    public function damagesChart(Request $request)
    {
        $from = $request->input('date_from', now()->toDateString());
        $to = $request->input('date_to', now()->toDateString());

        $provinces = Province::pluck('name', 'id')->toArray();
        $data = array_fill_keys(array_values($provinces), 0);

        $sitreps = Sitrep::whereBetween('date', [$from, $to])->get();

        foreach ($sitreps as $sitrep) {
            $province = $provinces[$sitrep->province_id] ?? 'Unknown';
            foreach (json_decode($sitrep->houses_livestocks, true) ?? [] as $d) {
                $data[$province] += ($d['partial'] ?? 0) + ($d['full'] ?? 0) + ($d['livestock_perished'] ?? 0);
            }
        }

        return response()->json([
            'labels' => array_keys($data),
            'data' => array_values($data),
        ]);
    }

    public function getActivityLogs()
    {
        $activityLog = ActivityLog::get();
        return view('activity', compact('activityLog'));
    }

    // Function to load Province wise Data
    public function provinceDetail(Request $request, $id)
    {
        try {
            // Get date range from request
            $reqDateFrom = $dateFrom = $request->input('from_date');
            $reqDateTo   = $dateTo   = $request->input('to_date');

            if (!$dateFrom && !$dateTo) {
                // 👉 Case 1: No date selected → only latest record for this province
                $lastSitrep = Sitrep::where('province_id', (int)$id)
                    ->latest('date')
                    ->first();

                $sitrep = Sitrep::where('province_id', (int)$id)
                    ->where('date', $lastSitrep->date)
                    ->get();
                
                // All sitreps (province filtered, for dropdowns, lists, etc.)
                $allSitrep = Sitrep::where('province_id', (int)$id)->get();

                $dateFrom = $dateTo = $lastSitrep->date;

            } else {
                // 👉 Case 2: Dates selected → get range
                if (!$dateTo) {
                    $dateTo = Sitrep::where('province_id', (int)$id)
                        ->latest('date')
                        ->value('date');
                }
                if (!$dateFrom) {
                    $dateFrom = Sitrep::where('province_id', (int)$id)
                        ->oldest('date')
                        ->value('date');
                }

                $startDate = Carbon::parse($dateFrom)->startOfDay();
                $endDate   = Carbon::parse($dateTo)->endOfDay();

                $lastSitrep = Sitrep::where('province_id', (int)$id)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->orderBy('date', 'desc')
                    ->first();
                
                // All sitreps (province filtered, for dropdowns, lists, etc.)
                $allSitrep = Sitrep::where('province_id', (int)$id)->whereBetween('date', [$startDate, $endDate])->get();
                if (!$lastSitrep) {
                    $lastSitrep = Sitrep::where('province_id', (int)$id)
                        ->latest('date')
                        ->first();
                }

                $sitrep = Sitrep::where('province_id', (int)$id)
                    ->whereBetween('date', [$startDate, $endDate])
                    ->orderBy('date', 'desc')
                    ->get();
            }

            // Decode deaths JSON safely
            foreach ($sitrep as $report) {
                $report->decoded_deaths = json_decode($report->deaths, true);
            }


            // ✅ Federal Relief Data (all provinces)
            $federalReliefs = FederalRelief::with('province')->get();

            if ($reqDateFrom && $reqDateTo) {
                $federalReliefSingle = FederalRelief::with('province')
                    ->whereBetween('date', [
                        Carbon::parse($dateFrom)->startOfDay(),
                        Carbon::parse($dateTo)->endOfDay()
                    ])
                    ->orderBy('date', 'desc')
                    ->get();
            } else {
                $federalReliefSingle = FederalRelief::with('province')
                    ->whereDate('date', $lastSitrep->date)
                    ->get();
            }

            // Related data
            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::with('ReliefCategory')
                ->select('id', 'name', 'relief_category_id')
                ->get();

            // Uploaded annexes for the filtered sitrep IDs
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();

            $agriculture = Agriculture::latest('last_updated_at')->first();

            $minDate = $sitrep->min('date');
            $maxDate = $sitrep->max('date');
            $causeMap = collect($causesList)->pluck('title', 'id')->toArray();
            
            // Get Death & Damages Details 
            $deathsData   = $this->getDeaths($sitrep, $allSitrep);
            $injuriesData   = $this->getInjuries($sitrep, $allSitrep);
            $deathChartData = $this->getDeathsInjuriesChartData($deathsData, $injuriesData);
            $causesChartData   = $this->getCauseOfDeathChartData($deathsData, $causeMap);
            // Get Damages Details
            $damagesData   = $this->getDamages($sitrep, $allSitrep);
            // dd($deathsData);
            return view('provinceDetail', compact(
                'sitrep',
                'lastSitrep',
                'allSitrep',
                'deathsData',
                'injuriesData',
                'deathChartData',
                'causesChartData',
                'minDate',
                'maxDate',
                'dateFrom',
                'dateTo'
            ));
        } catch (\Throwable $th) {
            dd($th);
        }
    }

    /***** Calculating Data For Deaths & Injuries Start ********/
    // Latest & Cumulative deaths
    private function getDeaths($sitrep, $allSitrep)
    {
        $latest = [];
        $cumulative = [];

        $lastSitrep = $sitrep->first();

        // ✅ Latest deaths with district name (merged per district)
        if ($lastSitrep && $lastSitrep->deaths) {
            $entries = json_decode($lastSitrep->deaths, true) ?? [];
            foreach ($entries as $entry) {
                $districtId = $entry['district_id'] ?? null;
                if (!$districtId) continue;

                $districtName = District::find($districtId)->name ?? 'Unknown District';
                if ($districtName === 'N/A' || $districtName === 'Unknown District') continue;

                if (!isset($latest[$districtName])) {
                    $latest[$districtName] = [
                        'district_id'   => $districtId,
                        'district_name' => $districtName,
                        'male'          => 0,
                        'female'        => 0,
                        'children'      => 0,
                        'total'         => 0,
                    ];
                }

                // ✅ Add to existing values if district repeats
                $latest[$districtName]['male']    += (int) ($entry['male'] ?? 0);
                $latest[$districtName]['female']  += (int) ($entry['female'] ?? 0);
                $latest[$districtName]['children']+= (int) ($entry['children'] ?? 0);
                $latest[$districtName]['total']   = $latest[$districtName]['male']
                                                + $latest[$districtName]['female']
                                                + $latest[$districtName]['children'];
            }
        }

        // ✅ Cumulative deaths (merged per district)
        foreach ($allSitrep as $report) {
            $entries = json_decode($report->deaths, true) ?? [];

            foreach ($entries as $entry) {
                $districtId = $entry['district_id'] ?? null;
                if (!$districtId) continue;

                $districtName = District::find($districtId)->name ?? 'Unknown District';
                if ($districtName === 'N/A' || $districtName === 'Unknown District' ||  $districtName === '-' ) continue;

                // If district not set yet, initialize
                if (!isset($cumulative[$districtName])) {
                    $cumulative[$districtName] = [
                        'district_id'   => $districtId,
                        'district_name' => $districtName,
                        'male'          => 0,
                        'female'        => 0,
                        'children'      => 0,
                        'total'         => 0,
                    ];
                }

                // ✅ Always sum values (never overwrite)
                $cumulative[$districtName]['male']    += isset($entry['male']) ? (int)$entry['male'] : 0;
                $cumulative[$districtName]['female']  += isset($entry['female']) ? (int)$entry['female'] : 0;
                $cumulative[$districtName]['children']+= isset($entry['children']) ? (int)$entry['children'] : 0;

                // Recalculate total
                $cumulative[$districtName]['total'] = 
                    $cumulative[$districtName]['male'] +
                    $cumulative[$districtName]['female'] +
                    $cumulative[$districtName]['children'];
            }
        }
        // return $cumulative;
        return [
            'latest'     => array_values($latest),     // reset keys, unique per district
            'cumulative' => array_values($cumulative)  // reset keys, unique per district
        ];
    }

    // Latest & Cumulative Injuries
    private function getInjuries($sitrep, $allSitrep)
    {
        $latest = [];
        $cumulative = [];

        $lastSitrep = $sitrep->first();

        // ✅ Latest injuries with district name (keep as is, but merge duplicates if needed)
        if ($lastSitrep && $lastSitrep->injuries) {
            $entries = json_decode($lastSitrep->injuries, true) ?? [];
            $latestMerged = [];

            foreach ($entries as $entry) {
                $districtId = $entry['district_id'] ?? null;
                if (!$districtId) continue;

                $districtName = \App\Models\District::find($districtId)->name ?? 'Unknown District';
                if ($districtName === 'N/A' || $districtName === 'Unknown District') continue;

                if (!isset($latestMerged[$districtName])) {
                    $latestMerged[$districtName] = [
                        'district_id'   => $districtId,
                        'district_name' => $districtName,
                        'male'          => 0,
                        'female'        => 0,
                        'children'      => 0,
                        'cause'         => $entry['cause_of_injury'] ?? '-',
                        'remarks'       => $entry['remarks'] ?? '-',
                    ];
                }

                $latestMerged[$districtName]['male']    += (int) ($entry['male'] ?? 0);
                $latestMerged[$districtName]['female']  += (int) ($entry['female'] ?? 0);
                $latestMerged[$districtName]['children']+= (int) ($entry['children'] ?? 0);
            }

            $latest = array_values($latestMerged);
        }

        // ✅ Cumulative injuries with district name (merge duplicates per district)
        foreach ($allSitrep as $report) {
            $entries = json_decode($report->injuries, true) ?? [];

            foreach ($entries as $entry) {
                $districtId = $entry['district_id'] ?? null;
                if (!$districtId) continue;

                $districtName = \App\Models\District::find($districtId)->name ?? 'Unknown District';
                if ($districtName === 'N/A' || $districtName === 'Unknown District') continue;

                if (!isset($cumulative[$districtName])) {
                    $cumulative[$districtName] = [
                        'district_id'   => $districtId,
                        'district_name' => $districtName,
                        'male'          => 0,
                        'female'        => 0,
                        'children'      => 0,
                    ];
                }

                $cumulative[$districtName]['male']    += (int) ($entry['male'] ?? 0);
                $cumulative[$districtName]['female']  += (int) ($entry['female'] ?? 0);
                $cumulative[$districtName]['children']+= (int) ($entry['children'] ?? 0);
            }
        }

        return [
            'latest'     => $latest,
            'cumulative' => array_values($cumulative), // reset keys
        ];
    }

    // Calculate Data for Graph 
    private function getDeathsInjuriesChartData($deathsData, $injuriesData)
    {
        $latestDistricts = [];
        $cumulativeDistricts = [];

        // 🔹 Latest deaths
        foreach ($deathsData['latest'] as $death) {
            $districtId = $death['district_id'] ?? null;
            $districtName = $death['district_name'] ?? 'Unknown';
            if($districtName === 'Unknown') continue;
            $total = ($death['male'] ?? 0)
                + ($death['female'] ?? 0)
                + ($death['children'] ?? 0);

            if (!isset($latestDistricts[$districtId])) {
                $latestDistricts[$districtId] = [
                    'district_id'   => $districtId,
                    'district_name' => $districtName,
                    'deaths'        => 0,
                    'injuries'      => 0,
                ];
            }
            $latestDistricts[$districtId]['deaths'] += $total;
        }

        // 🔹 Latest injuries
        foreach ($injuriesData['latest'] as $injury) {
            $districtId = $injury['district_id'] ?? null;
            $districtName = $injury['district_name'] ?? 'Unknown';
            if($districtName === 'Unknown') continue;
            $total = ($injury['male'] ?? 0)
                + ($injury['female'] ?? 0)
                + ($injury['children'] ?? 0);

            if (!isset($latestDistricts[$districtId])) {
                $latestDistricts[$districtId] = [
                    'district_id'   => $districtId,
                    'district_name' => $districtName,
                    'deaths'        => 0,
                    'injuries'      => 0,
                ];
            }
            $latestDistricts[$districtId]['injuries'] += $total;
        }

        // 🔹 Cumulative deaths
        foreach ($deathsData['cumulative'] as $death) {
            $districtId = $death['district_id'] ?? null;
            $districtName = $death['district_name'] ?? 'Unknown';
            if($districtName === 'Unknown') continue;
            $total = ($death['male'] ?? 0)
                + ($death['female'] ?? 0)
                + ($death['children'] ?? 0);

            if (!isset($cumulativeDistricts[$districtId])) {
                $cumulativeDistricts[$districtId] = [
                    'district_id'   => $districtId,
                    'district_name' => $districtName,
                    'deaths'        => 0,
                    'injuries'      => 0,
                ];
            }
            $cumulativeDistricts[$districtId]['deaths'] += $total;
        }

        // 🔹 Cumulative injuries
        foreach ($injuriesData['cumulative'] as $injury) {
            $districtId = $injury['district_id'] ?? null;
            $districtName = $injury['district_name'] ?? 'Unknown';
            if($districtName === 'Unknown') continue;
            $total = ($injury['male'] ?? 0)
                + ($injury['female'] ?? 0)
                + ($injury['children'] ?? 0);

            if (!isset($cumulativeDistricts[$districtId])) {
                $cumulativeDistricts[$districtId] = [
                    'district_id'   => $districtId,
                    'district_name' => $districtName,
                    'deaths'        => 0,
                    'injuries'      => 0,
                ];
            }
            $cumulativeDistricts[$districtId]['injuries'] += $total;
        }

        return [
            'latest'     => array_values($latestDistricts),
            'cumulative' => array_values($cumulativeDistricts),
        ];
    }

    // Caluclate Data for Causes of Death 
    private function getCauseOfDeathChartData($deathsData, $causeMap)
    {
        $latestCounts = [];
        $cumulativeCounts = [];

        // 🔹 Latest deaths
        foreach ($deathsData['latest'] as $death) {
            $causeId = $death['cause'] ?? null;
            if (!$causeId || $causeId === '-') continue;

            $causeTitle = $causeMap[$causeId] ?? 'Unknown';
            if($causeTitle === 'Unknown') continue;
            $total = ($death['male'] ?? 0) 
                + ($death['female'] ?? 0) 
                + ($death['children'] ?? 0);

            if (!isset($latestCounts[$causeTitle])) {
                $latestCounts[$causeTitle] = 0;
            }
            $latestCounts[$causeTitle] += $total;
        }

        // 🔹 Cumulative deaths
        foreach ($deathsData['cumulative'] as $death) {
            $causeId = $death['cause'] ?? null;
            if (!$causeId || $causeId === '-') continue;

            $causeTitle = $causeMap[$causeId] ?? 'Unknown';
            if($causeTitle === 'Unknown') continue;
            $total = ($death['male'] ?? 0) 
                + ($death['female'] ?? 0) 
                + ($death['children'] ?? 0);

            if (!isset($cumulativeCounts[$causeTitle])) {
                $cumulativeCounts[$causeTitle] = 0;
            }
            $cumulativeCounts[$causeTitle] += $total;
        }

        // 🔹 Format result for charts
        $formatData = function ($counts) {
            $result = [];
            foreach ($counts as $cause => $count) {
                $result[] = [
                    'cause' => $cause,
                    'count' => $count,
                ];
            }
            return $result;
        };

        return [
            'latest'     => $formatData($latestCounts),
            'cumulative' => $formatData($cumulativeCounts),
        ];
    }
    /***** Calculating Data For Deaths & Injuries End ********/

    /***** Calculating Data For Damages Start ********/
    // Latest & Cumulative deaths
    private function getDamages($sitrep, $allSitrep)
    {
        $latest = [];
        $cumulative = [];

        $lastSitrep = $sitrep->first();

        // ✅ Latest deaths with district name (merged per district)
        if ($lastSitrep && $lastSitrep->deaths) {
            $entries = json_decode($lastSitrep->deaths, true) ?? [];
            foreach ($entries as $entry) {
                $districtId = $entry['district_id'] ?? null;
                if (!$districtId) continue;

                $districtName = District::find($districtId)->name ?? 'Unknown District';
                if ($districtName === 'N/A' || $districtName === 'Unknown District') continue;

                if (!isset($latest[$districtName])) {
                    $latest[$districtName] = [
                        'district_id'   => $districtId,
                        'district_name' => $districtName,
                        'male'          => 0,
                        'female'        => 0,
                        'children'      => 0,
                        'total'         => 0,
                    ];
                }

                // ✅ Add to existing values if district repeats
                $latest[$districtName]['male']    += (int) ($entry['male'] ?? 0);
                $latest[$districtName]['female']  += (int) ($entry['female'] ?? 0);
                $latest[$districtName]['children']+= (int) ($entry['children'] ?? 0);
                $latest[$districtName]['total']   = $latest[$districtName]['male']
                                                + $latest[$districtName]['female']
                                                + $latest[$districtName]['children'];
            }
        }

        // ✅ Cumulative deaths (merged per district)
        foreach ($allSitrep as $report) {
            $entries = json_decode($report->deaths, true) ?? [];

            foreach ($entries as $entry) {
                $districtId = $entry['district_id'] ?? null;
                if (!$districtId) continue;

                $districtName = District::find($districtId)->name ?? 'Unknown District';
                if ($districtName === 'N/A' || $districtName === 'Unknown District' ||  $districtName === '-' ) continue;

                // If district not set yet, initialize
                if (!isset($cumulative[$districtName])) {
                    $cumulative[$districtName] = [
                        'district_id'   => $districtId,
                        'district_name' => $districtName,
                        'male'          => 0,
                        'female'        => 0,
                        'children'      => 0,
                        'total'         => 0,
                    ];
                }

                // ✅ Always sum values (never overwrite)
                $cumulative[$districtName]['male']    += isset($entry['male']) ? (int)$entry['male'] : 0;
                $cumulative[$districtName]['female']  += isset($entry['female']) ? (int)$entry['female'] : 0;
                $cumulative[$districtName]['children']+= isset($entry['children']) ? (int)$entry['children'] : 0;

                // Recalculate total
                $cumulative[$districtName]['total'] = 
                    $cumulative[$districtName]['male'] +
                    $cumulative[$districtName]['female'] +
                    $cumulative[$districtName]['children'];
            }
        }
        // return $cumulative;
        return [
            'latest'     => array_values($latest),     // reset keys, unique per district
            'cumulative' => array_values($cumulative)  // reset keys, unique per district
        ];
    }
    /***** Calculating Data For Damages End ********/


    /**
     * Fetch Data from JSON file
     */
    public function getFloodExtentData()
    {
        $latest = Inundation::latest()->first();
        
        if (!$latest) {
            return [];
        }
        // Build full path to file stored in public/uploads/json-files
        $path = public_path('storage/uploads/json-files/'.$latest->json_file);
        
        if (!file_exists($path)) {
            return [];
        }

        // Read file content
        $jsonData = file_get_contents($path);
        $data = json_decode($jsonData, true);
        $results = [];
        
        // Check if "features" key exists
        if (isset($data['features']) && is_array($data['features'])) {
            foreach ($data['features'] as $feature) {
                if (isset($feature['attributes'])) {
                    $attributes = $feature['attributes'];

                    $results[] = [
                        'province' => $attributes['Province'] ?? null,
                        'district' => $attributes['District'] ?? null,
                        'tehsil'   => $attributes['Tehsil'] ?? null,
                        'uc_name'  => $attributes['UC_NAME'] ?? null,
                    ];
                }
            }
        }

        return response()->json($results);
    }

    private function loadData()
    {
        $latest = Inundation::latest()->first();
        
        if (!$latest) {
            return [];
        }

        // Correct path (no 'storage' prefix since file is in public/uploads/json-files)
        $path = public_path('storage/uploads/json-files/'.$latest->json_file);
        if (!file_exists($path)) {
            return [];
        }

        $jsonData = file_get_contents($path);

        // 1. Remove "var inun =" and trailing semicolon
        $jsonData = preg_replace('/^var\s+\w+\s*=\s*/', '', $jsonData);
        $jsonData = rtrim($jsonData, ";\n\r\t ");

        // 2. Quote unquoted keys (only outside of quotes)
        $jsonData = preg_replace('/([{,]\s*)([A-Za-z0-9_]+)\s*:/', '$1"$2":', $jsonData);

        // 3. Remove trailing commas before object/array ends
        $jsonData = preg_replace('/,\s*([\]}])/', '$1', $jsonData);
        // Now decode
        $data = json_decode($jsonData, true);
        // dd($data);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        $records = [];

        foreach ($data['features'] as $feature) {
            if (isset($feature['properties'])) {
                $attr = $feature['properties'];
                $records[] = [
                    'province' => $attr['Province'] ?? null,
                    'district' => $attr['District'] ?? null,
                    'tehsil'   => $attr['Tehsil'] ?? null,
                    'uc_name'  => $attr['UC_NAME'] ?? null,
                ];
            }
        }

        return $records;
    }


    // 1. Province with total District, Tehsil, UC
    public function getProvinceSummary()
    {
        $records = $this->loadData();
        $summary = [];

        foreach ($records as $r) {
            $prov = $r['province'];

            if (!isset($summary[$prov])) {
                $summary[$prov] = [
                    'province' => $prov,
                    'districts' => [],
                    'tehsils'   => [],
                    'ucs'       => [],
                ];
            }

            $summary[$prov]['districts'][$r['district']] = true;
            $summary[$prov]['tehsils'][$r['tehsil']] = true;
            $summary[$prov]['ucs'][$r['uc_name']] = true;
        }

        $result = [];
        foreach ($summary as $prov => $data) {
            $result[] = [
                'province'       => $prov,
                'total_district' => count($data['districts']),
                'total_tehsil'   => count($data['tehsils']),
                'total_uc'       => count($data['ucs']),
            ];
        }
        return $result;
        // return response()->json($result);
    }

    // 2. District with total Tehsil, UC
    public function getDistrictSummary()
    {
        $records = $this->loadData();
        $summary = [];

        foreach ($records as $r) {
            $dist = $r['district'];

            if (!isset($summary[$dist])) {
                $summary[$dist] = [
                    'district' => $dist,
                    'tehsils'  => [],
                    'ucs'      => [],
                ];
            }

            $summary[$dist]['tehsils'][$r['tehsil']] = true;
            $summary[$dist]['ucs'][$r['uc_name']] = true;
        }

        $result = [];
        foreach ($summary as $dist => $data) {
            $result[] = [
                'district'     => $dist,
                'total_tehsil' => count($data['tehsils']),
                'total_uc'     => count($data['ucs']),
            ];
        }

        return response()->json($result);
    }

    // 3. Tehsil with total UC
    public function getTehsilSummary()
    {
        $records = $this->loadData();
        $summary = [];

        foreach ($records as $r) {
            $teh = $r['tehsil'];

            if (!isset($summary[$teh])) {
                $summary[$teh] = [
                    'tehsil' => $teh,
                    'ucs'    => [],
                ];
            }

            $summary[$teh]['ucs'][$r['uc_name']] = true;
        }

        $result = [];
        foreach ($summary as $teh => $data) {
            $result[] = [
                'tehsil'    => $teh,
                'total_uc'  => count($data['ucs']),
            ];
        }

        return response()->json($result);
    }
}
