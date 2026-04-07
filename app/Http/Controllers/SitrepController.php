<?php

namespace App\Http\Controllers;

use App\Models\Sitrep;
use App\Models\Road;
use App\Models\Bridge;
use App\Models\Province;
use App\Models\District;
use App\Models\FloodReliefActivity;
use App\Models\FederalRelief;
use App\Models\Cause;
use App\Models\SitrepAnnex;
use App\Http\Requests\Sitreps\{StoreSitrepRequest, UpdateSitrepRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;
use App\Services\ActivityLoggerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;


class SitrepController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:sitrep view', only: ['index', 'show']),
            // new Middleware('permission:sitrep create', only: ['create', 'store']),
            // new Middleware('permission:sitrep edit', only: ['edit', 'update']),
            // new Middleware('permission:sitrep delete', only: ['destroy']),
        ];
    }

    /** Activity Constructor  */
    protected $activityLogger;

    public function __construct(ActivityLoggerService $activityLogger)
    {
        $this->activityLogger = $activityLogger;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        $latestIds = Sitrep::selectRaw('MAX(id) as id')
                       ->groupBy('date');
   
        $sitreps = Sitrep::whereIn('id', $latestIds)->orderByDesc('id')->get();
        
        if (request()->ajax()) {
            return DataTables::of($sitreps)
                ->addColumn('#', function () {
                    static $i = 0;
                    return ++$i;
                })
                ->addColumn('date', function($row){
                    return Carbon::parse($row->date)->format('d-m-Y');
                })
                ->addColumn('time', function($row){
                    return Carbon::parse($row->date)->format('g:i A');
                })
                // ->addColumn('district', function ($row) {
                //     return $row?->district?->name ?? '';
                // })
                ->addColumn('action', 'sitreps.include.action')
                ->toJson();
        }

        return view('sitreps.index', compact('sitreps'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('sitreps.create');
    }
    /**
     * Show the form for creating a new Sitrep Data.
     */
    public function getDataForm($id): View
    {
        $sitrepId = Sitrep::findOrFail($id);

        // Get all sitreps with same date
        $sitrepData = Sitrep::where('date', $sitrepId->date)->get();

        $districts = District::select('id', 'name', 'province_id')->get();
        $roads = Road::select('id', 'name')->get();
        $causes = Cause::select('id', 'title', 'sort_order')->get();
        $bridges = Bridge::select('id', 'name')->get();
        $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();

        $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrepData->pluck('id'))
                            ->latest()
                            ->get()
                            ->unique('label')
                            ->pluck('file_path', 'label');

        // ✅ Fetch Federal Relief data related to these sitreps
        $federalReliefs = FederalRelief::with('province')
            ->whereIn('sitrep_id', $sitrepData->pluck('id'))
            ->get();
        
        $provinces = Province::all();

        return view('sitreps.add-data', compact(
            'sitrepId',
            'sitrepData',
            'districts',
            'roads',
            'bridges',
            'floodReliefActivities',
            'causes',
            'uploadedAnnexes',
            'federalReliefs',
            'provinces'
        ));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSitrepRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $province = Province::get();
        $firstSitrep = null;
        // Get latest sitrepId and extract the last number
        $latestSitrep = Sitrep::orderBy('id', 'desc')->first();
        $lastNumber = 0;

        if ($latestSitrep && preg_match('/-(\d+)$/', $latestSitrep->sitrepId, $matches)) {
            $lastNumber = (int) $matches[1];
        }

        // Generate new sitrepId
        $newNumber = $lastNumber + 1;
        $newSitrepId = date('dmy', strtotime($data['date'])) . '-' . date('G') . '-' . $newNumber;

        foreach ($province as $key => $value) {
    
            $sitrep = Sitrep::create([
                'sitrepId' => $newSitrepId,
                'date' => $data['date'],
                'province_id' => $value->id
            ]);

            // Save the first sitrep to redirect to
            if ($firstSitrep === null) {
                $firstSitrep = $sitrep;
            }
        }
        // Log the activity
        $this->activityLogger->Activitylogs(
            'Sitrep Added',
            "New Sitrep Added: {$newSitrepId}",
            auth()->id()
        );
        return to_route('sitreps.getDataForm', ['id' => $firstSitrep->id])
            ->with('success', __('The sitrep was created successfully.'));
    }


    /**
     * Display the specified resource.
     */
    public function show($id): View
    {
        $sitrepId = Sitrep::findOrFail($id);
        $sitrep = Sitrep::where('date', $sitrepId->date)->get();

        // decode the deaths for all sitreps
        foreach ($sitrep as $report) {
            $report->decoded_deaths = json_decode($report->deaths, true);
        }
        $roads = Road::select('id', 'name')->get();
        $bridges = Bridge::select('id', 'name')->get();
        $causesList = Cause::select('id', 'title', 'sort_order')->get();
        $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
        $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
        // dd($sitrepId);
        
        return view('sitreps.show', compact('sitrep', 'roads', 'bridges', 'floodReliefActivities', 'causesList', 'uploadedAnnexes'));
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Sitrep $sitrep): View
    {
        $sitrep->load(['province:id,name', 'district:id,province_id']);

		return view('sitreps.edit', compact('sitrep'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSitrepRequest $request, Sitrep $sitrep): RedirectResponse
    {
        // dd($request->all());
        foreach ($request->all() as $section => $data) {
            switch ($section) {
                // Deaths Report 
                case 'deaths':
                    $currentPath = null;
                    $cumulativePath = null;
                    if ($request->hasFile('current_death_image')) {
                        $currentFile = $request->file('current_death_image');
                        if ($sitrep->current_death_image && Storage::disk('public')->exists($sitrep->current_death_image)) {
                            Storage::disk('public')->delete($sitrep->current_death_image);
                        }
                        $currentFilename = "death-current-{$sitrep->sitrepId}.webp";
                        $currentPath = $currentFile->storeAs('sitreps/death', $currentFilename, 'public');
                    }

                    // Handle cumulative_death_image upload
                    if ($request->hasFile('cumulative_death_image')) {
                        $cumulativeFile = $request->file('cumulative_death_image');
                        // Delete old image if exists
                        if ($sitrep->cumulative_death_image && Storage::disk('public')->exists($sitrep->cumulative_death_image)) {
                            Storage::disk('public')->delete($sitrep->cumulative_death_image);
                        }
                        $cumulativeFilename = "death-cumulative-{$sitrep->sitrepId}.webp";
                        $cumulativePath = $cumulativeFile->storeAs('sitreps/death', $cumulativeFilename, 'public');
                    }

                    // dd([$cumulativePath, $currentPath]);
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $male = $value['male'][$index] ?? 0;
                                $female = $value['female'][$index] ?? 0;
                                $children = $value['children'][$index] ?? 0;
                                $cause_of_death = $value['cause_of_death'][$index] ?? '';
                                $remarks = $value['remarks'][$index] ?? '';

                                $districtData[] = [
                                    'district_id' => (int) $districtId,
                                    'male' => (int) $male,
                                    'female' => (int) $female,
                                    'children' => (int) $children,
                                    'cause_of_death' => $cause_of_death,
                                    'remarks' => $remarks,
                                ];

                            }
                        }

                        if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'deaths' => json_encode($districtData),
                                'death_remarks' => $request->death_remarks,
                                'current_death_image' => $currentPath,
                                'cumulative_death_image' => $cumulativePath
                            ]);
                        }else{
                            Sitrep::where('id', $value['id'])->update([
                                'death_remarks' => $request->death_remarks,
                                'current_death_image' => $currentPath ?? null,
                                'cumulative_death_image' => $cumulativePath ?? null
                            ]);
                        }

                    }
                    $this->activityLogger->Activitylogs(
                        'Death Added',
                        "Death Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;
                // Injured Report
                case 'injure':
                    $currentPath = null;
                    $cumulativePath = null;
                    if ($request->hasFile('current_injuri_image')) {
                        $currentFile = $request->file('current_injuri_image');
                        if ($sitrep->current_injuri_image && Storage::disk('public')->exists($sitrep->current_injuri_image)) {
                            Storage::disk('public')->delete($sitrep->current_injuri_image);
                        }
                        $currentFilename = "injuri-current-{$sitrep->sitrepId}.webp";
                        $currentPath = $currentFile->storeAs('sitreps/injuri', $currentFilename, 'public');
                    }

                    // Handle cumulative_death_image upload
                    if ($request->hasFile('cumulative_injuri_image')) {
                        $cumulativeFile = $request->file('cumulative_injuri_image');
                        // Delete old image if exists
                        if ($sitrep->cumulative_injuri_image && Storage::disk('public')->exists($sitrep->cumulative_injuri_image)) {
                            Storage::disk('public')->delete($sitrep->cumulative_injuri_image);
                        }
                        $cumulativeFilename = "injuri-cumulative-{$sitrep->sitrepId}.webp";
                        $cumulativePath = $cumulativeFile->storeAs('sitreps/injuri', $cumulativeFilename, 'public');
                    }
                    foreach ($data as $value) {
                        $injuryEntries = [];

                        // Check if districts array exists and is valid
                        if (isset($value['districts']) && is_array($value['districts']) && count($value['districts']) > 0) {
                            foreach ($value['districts'] as $index => $districtId) {
                                if (empty($districtId)) continue; // skip if district not selected

                                $male = $value['male'][$index] ?? 0;
                                $female = $value['female'][$index] ?? 0;
                                $children = $value['children'][$index] ?? 0;
                                $cause_of_injury = $value['cause_of_injury'][$index] ?? '';
                                $remarks = $value['remarks'][$index] ?? '';

                                $injuryEntries[] = [
                                    'district_id' => (int) $districtId,
                                    'male' => (int) $male,
                                    'female' => (int) $female,
                                    'children' => (int) $children,
                                    'cause_of_injury' => $cause_of_injury,
                                    'remarks' => $remarks,
                                ];
                            }
                        }

                        // Save only if at least one injury entry is available
                        Sitrep::where('id', $value['id'])->update([
                            'injuries' => !empty($injuryEntries) ? json_encode($injuryEntries) : null,
                            'injuri_remarks' => $request->injuri_remarks,
                            'current_injuri_image' => $currentPath,
                            'cumulative_injuri_image' => $cumulativePath
                        ]);
                    }


                    $this->activityLogger->Activitylogs(
                        'Injury Added',
                        "Injury Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;
                
                // House And Livestock Damaged
                case 'houses_damage':
                    foreach ($data as $value) {
                        $districtData = [];
                        
                        if (isset($value['districts']) && is_array($value['districts'])) {
                            
                            foreach ($value['districts'] as $index => $districtId) {
                                $partial = $value['partial'][$index] ?? 0;
                                $full = $value['full'][$index] ?? 0;
                                $livestock_perished = $value['livestock_perished'][$index] ?? 0;
                                $remarks = $value['remarks'][$index] ?? '';

                                $entry = [
                                    'partial' => (int) $partial,
                                    'full' => (int) $full,
                                    'livestock_perished' => (int) $livestock_perished,
                                    'remarks' => $remarks,
                                ];

                                if (isset($districtData[$districtId])) {
                                    // If already exists, convert to array of multiple entries
                                    if (isset($districtData[$districtId][0])) {
                                        $districtData[$districtId][] = $entry;
                                    } else {
                                        $districtData[$districtId] = [$districtData[$districtId], $entry];
                                    }
                                } else {
                                    $districtData[$districtId] = $entry;
                                }

                            }
                        }
                        // Only update if there is district data
                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'houses_livestocks' => json_encode($districtData),
                                'houses_livestock_remarks' => $request->houses_livestock_remarks
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'House & Livestock Damaged Added',
                        "House & Livestock Damaged Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;

                // Road Damaged
                case 'roads':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $entry = [];

                                // Extract all roads with their feature ID as keys
                                if (isset($value['roads']) && is_array($value['roads'])) {
                                    foreach ($value['roads'] as $roadId => $roadValues) {
                                        $entry[$roadId] = $roadValues[$index] ?? '';
                                    }
                                }
                                 $entry['remarks'] = $value['remarks'][$index] ?? '';
                                // If multiple entries per district are NOT expected
                                $districtData[$districtId] = $entry;
                            }
                        }

                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'roads' => json_encode($districtData),
                                'road_remarks' => $request->road_remarks
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Roads Damaged Added',
                        "Roads Damaged Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;

                // Bridge Damaged
                 case 'bridges':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $entry = [];

                                // Extract all bridges with their feature ID as keys
                                if (isset($value['bridges']) && is_array($value['bridges'])) {
                                    foreach ($value['bridges'] as $bridgeId => $bridgeValues) {
                                        $entry[$bridgeId] = $bridgeValues[$index] ?? '';
                                    }
                                }
                                 $entry['remarks'] = $value['remarks'][$index] ?? '';
                                // If multiple entries per district are NOT expected
                                $districtData[$districtId] = $entry;
                            }
                        }

                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'bridges' => json_encode($districtData),
                                'bridge_remarks' => $request->bridge_remarks
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Bridge Damaged Added',
                        "Bridge Damaged Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;
                // Flood Relief
                 case 'flood_relief':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $entry = [];

                                // Extract all flood_relief with their feature ID as keys
                                if (isset($value['flood_relief']) && is_array($value['flood_relief'])) {
                                    foreach ($value['flood_relief'] as $floodId => $floodValues) {
                                        $entry[$floodId] = $floodValues[$index] ?? '';
                                    }
                                }
                                 $entry['remarks'] = $value['remarks'][$index] ?? '';
                                // If multiple entries per district are NOT expected
                                $districtData[$districtId] = $entry;
                            }
                        }

                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'flood_reliefs' => json_encode($districtData),
                                'flood_relief_remarks' =>$request->flood_relief_remarks
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Flood Relief Activity Added',
                        "Flood Relief Activity Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;

                // Relief Camps Report
                case 'relief':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $no_of_camps = $value['no_of_camps'][$index] ?? 0;
                                $population = $value['population'][$index] ?? 0;
                                $remarks = $value['remarks'][$index] ?? '';

                                $entry = [
                                    'no_of_camps' => (int) $no_of_camps,
                                    'population' => (int) $population,
                                    'remarks' => $remarks,
                                ];

                                if (isset($districtData[$districtId])) {
                                    // If already exists, convert to array of multiple entries
                                    if (isset($districtData[$districtId][0])) {
                                        $districtData[$districtId][] = $entry;
                                    } else {
                                        $districtData[$districtId] = [$districtData[$districtId], $entry];
                                    }
                                } else {
                                    $districtData[$districtId] = $entry;
                                }
                            }
                        }

                        // Only update if there is district data
                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'relief_camps' => json_encode($districtData),
                                'relief_camps_remarks' => $request->relief_camps_remarks,
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Relief Camps Added',
                        "Relief Camps Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;

                // Medical Camps Report
                case 'medical':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $no_of_camps = $value['no_of_camps'][$index] ?? 0;
                                $patient = $value['patient'][$index] ?? 0;
                                $remarks = $value['remarks'][$index] ?? '';

                                $entry = [
                                    'no_of_camps' => (int) $no_of_camps,
                                    'patient' => (int) $patient,
                                    'remarks' => $remarks,
                                ];

                                if (isset($districtData[$districtId])) {
                                    // If already exists, convert to array of multiple entries
                                    if (isset($districtData[$districtId][0])) {
                                        $districtData[$districtId][] = $entry;
                                    } else {
                                        $districtData[$districtId] = [$districtData[$districtId], $entry];
                                    }
                                } else {
                                    $districtData[$districtId] = $entry;
                                }
                            }
                        }

                        // Only update if there is district data
                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'medical_camps' => json_encode($districtData),
                                'medical_camps_remarks' => $request->medical_camps_remarks,
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Medical Camps Added',
                        "Medical Camps Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;

                // Rescue Operation Report
                case 'rescue':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $no_of_operation = $value['no_of_operation'][$index] ?? 0;
                                $no_of_people_rescue = $value['no_of_people_rescue'][$index] ?? 0;
                                $remarks = $value['remarks'][$index] ?? '';

                                $entry = [
                                    'no_of_operation' => (int) $no_of_operation,
                                    'no_of_people_rescue' => (int) $no_of_people_rescue,
                                    'remarks' => $remarks,
                                ];

                                if (isset($districtData[$districtId])) {
                                    // If already exists, convert to array of multiple entries
                                    if (isset($districtData[$districtId][0])) {
                                        $districtData[$districtId][] = $entry;
                                    } else {
                                        $districtData[$districtId] = [$districtData[$districtId], $entry];
                                    }
                                } else {
                                    $districtData[$districtId] = $entry;
                                }
                            }
                        }

                        // Only update if there is district data
                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'rescue_operation' => json_encode($districtData),
                                'rescue_operation_remarks' => $request->rescue_operation_remarks,
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Rescue Operation Added',
                        "Rescue Operation Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;
                // Federal Relief
                case 'federal_relief':
                    foreach ($data as $value) {
                        $provinceId = $value['province_id'] ?? null;

                        if (!$provinceId) {
                            continue; // skip if no province
                        }

                        $floodData = [];

                        // Loop through districts
                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $i => $districtId) {
                                if (empty($districtId)) {
                                    continue; // skip empty district
                                }

                                $entry = [];

                                // Collect flood relief activity values for this district
                                if (isset($value['flood_relief']) && is_array($value['flood_relief'])) {
                                    foreach ($value['flood_relief'] as $activityId => $floodValues) {
                                        $entry[$activityId] = $floodValues[$i] ?? null;
                                    }
                                }

                                // Remarks (index aligned with district index)
                                $entry['remarks'] = $value['remarks'][$i] ?? null;

                                // Store under districtId
                                $floodData[$districtId] = $entry;
                            }
                        }

                        // Save or update FederalRelief
                        FederalRelief::updateOrCreate(
                            [
                                'id' => $value['id'] ?? null, // update if exists
                            ],
                            [
                                'sitrep_id'            => $sitrep->id,
                                'province_id'          => $provinceId,
                                'flood_reliefs'        => empty($floodData) ? null : $floodData,
                                'flood_relief_remarks' => $request->flood_relief_remarks ?? null,
                                'date'                 => $sitrep->date,
                            ]
                        );
                    }

                    $this->activityLogger->Activitylogs(
                        'Federal Relief Effort Added',
                        "Federal Relief Effort Added in Sitrep: {$sitrep->id}",
                        auth()->id()
                    );
                    break;

                // Village Report
                case 'village':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $no_of_village = $value['no_of_village'][$index] ?? 0;
                                $no_of_people_affected = $value['no_of_people_affected'][$index] ?? 0;
                                $remarks = $value['remarks'][$index] ?? '';

                                $entry = [
                                    'no_of_village' => (int) $no_of_village,
                                    'no_of_people_affected' => (int) $no_of_people_affected,
                                    'remarks' => $remarks,
                                ];

                                if (isset($districtData[$districtId])) {
                                    // If already exists, convert to array of multiple entries
                                    if (isset($districtData[$districtId][0])) {
                                        $districtData[$districtId][] = $entry;
                                    } else {
                                        $districtData[$districtId] = [$districtData[$districtId], $entry];
                                    }
                                } else {
                                    $districtData[$districtId] = $entry;
                                }
                            }
                        }

                        // Only update if there is district data
                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'village' => json_encode($districtData),
                                'village_remarks' => $request->village_remarks,
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Village Data Added',
                        "Village Data Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;
                // Crop Report
                case 'area':
                    foreach ($data as $value) {
                        $districtData = [];

                        if (isset($value['districts']) && is_array($value['districts'])) {
                            foreach ($value['districts'] as $index => $districtId) {
                                $area = $value['area'][$index] ?? 0;
                                $remarks = $value['remarks'][$index] ?? '';

                                $entry = [
                                    'area' => (int) $area,
                                    'remarks' => $remarks,
                                ];

                                if (isset($districtData[$districtId])) {
                                    // If already exists, convert to array of multiple entries
                                    if (isset($districtData[$districtId][0])) {
                                        $districtData[$districtId][] = $entry;
                                    } else {
                                        $districtData[$districtId] = [$districtData[$districtId], $entry];
                                    }
                                } else {
                                    $districtData[$districtId] = $entry;
                                }
                            }
                        }

                        // Only update if there is district data
                        // if (!empty($districtData)) {
                            Sitrep::where('id', $value['id'])->update([
                                'area' => json_encode($districtData),
                                'area_remarks' => $request->area_remarks,
                            ]);
                        // }
                    }
                    $this->activityLogger->Activitylogs(
                        'Crop Data Added',
                        "Crop Data Added in Sitrep: {$sitrep->sitrepId}",
                        auth()->id()
                    );
                    break;
                default:
                    // Ignore unrecognized sections or log if needed
                    break;
            }
        }

        return back()->with('success', __('The sitrep was updated successfully.'));
    }


    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Sitrep $sitrep): RedirectResponse
    {
        DB::beginTransaction();

        try {
            // Step 1: Get sitrepId group value
            $groupSitrepId = $sitrep->sitrepId;

            // Step 2: Get all sitrep primary keys (IDs) that share the same sitrepId
            $sitrepIds = Sitrep::where('sitrepId', $groupSitrepId)->pluck('id');

            // Step 3: Delete related sitrep_annexes
            DB::table('sitrep_annexes')->whereIn('sitrep_id', $sitrepIds)->delete();

            // Step 4: Delete sitreps
            Sitrep::whereIn('id', $sitrepIds)->delete();

            DB::commit();

            return to_route('sitreps.index')->with('success', __('All sitreps and annexes in the group were deleted successfully.'));
        } catch (\Exception $e) {
            DB::rollBack();

            return to_route('sitreps.index')->with('error', __("An error occurred. Records may be related or locked."));
        }
    }


    /**
     * Upload File 
     */

    public function uploadAnnex(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:pdf|max:5120',
            'label' => 'required|string',
            'sitrep_id' => 'required|integer|exists:sitreps,id',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');

            // Sanitize label for filename (e.g., remove slashes, spaces)
            $safeLabel = Str::slug($request->label, '_');
            $filename = "{$safeLabel}-{$request->sitrep_id}.pdf";

            $path = $file->storeAs('sitreps/annexes', $filename, 'public');

            // Delete previous file if exists
            $existingAnnex = SitrepAnnex::where('sitrep_id', $request->sitrep_id)
                ->where('label', $request->label)
                ->first();

            if ($existingAnnex && $existingAnnex->file_path && $existingAnnex->file_path !== $path) {
                Storage::disk('public')->delete($existingAnnex->file_path);
            }

            // Save or update record
            $annex = SitrepAnnex::updateOrCreate(
                ['sitrep_id' => $request->sitrep_id, 'label' => $request->label],
                ['file_path' => $path]
            );

            return response()->json([
                'success' => true,
                'path' => asset("storage/{$path}"),
                'label' => $annex->label
            ]);
        }

        return response()->json(['success' => false], 400);
    }

    /**
     * View Report 
     */
    // public function report(Request $request)
    // {
    //     try {
    //         // Get date range from request or default to "last 24 hours"
    //         $from = $request->input('date_from') 
    //                 ? Carbon::parse($request->input('date_from'))->startOfDay()
    //                 : Carbon::now()->subDay();

    //         $to = $request->input('date_to') 
    //             ? Carbon::parse($request->input('date_to'))->endOfDay()
    //             : Carbon::now();

    //         // Fetch Sitrep entries within date range
    //         $sitrep = Sitrep::whereBetween('date', [$from, $to])->get();

    //         foreach ($sitrep as $report) {
    //             $report->decoded_deaths = json_decode($report->deaths, true);
    //         }

    //         $roads = Road::select('id', 'name')->get();
    //         $bridges = Bridge::select('id', 'name')->get();
    //         $causesList = Cause::select('id', 'title', 'sort_order')->get();
    //         $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
    //         $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();

    //         return view('sitreps.report', compact('sitrep', 'roads', 'bridges', 'floodReliefActivities', 'causesList', 'uploadedAnnexes', 'from', 'to'));
    //     } catch (\Throwable $th) {
    //         dd($th);
    //     }
    // }


    public function report(Request $request)
    {
        try {
            $from = $request->input('date_from')
                ? Carbon::parse($request->input('date_from'))->startOfDay()
                : Carbon::now()->subDay();

            $to = $request->input('date_to')
                ? Carbon::parse($request->input('date_to'))->endOfDay()
                : Carbon::now();

            $selectedProvinceId = $request->input('province');
            $selectedDistrictId = $request->input('district');
            
            // Fetch all relevant sitreps
            $sitrepQuery = Sitrep::with('province')->whereBetween('date', [$from, $to]);
            if ($selectedProvinceId) {
                $sitrepQuery->where('province_id', $selectedProvinceId);
            }
            $sitrep = $sitrepQuery->get();

            // Preload districts to avoid multiple DB queries
            $districts = District::pluck('name', 'id');
            // Preload Province list
            $provinces = Province::select('id', 'name')->get();

            // Grouped Deaths Array
            $groupedDeaths = [];
            $groupedInjuries = [];
            $groupedHouses = [];
            $groupedRoads = [];
            $groupedBridges = [];
            $groupedFlood = [];
            $groupedReliefCamps = [];
            $groupedMedicalCamps = [];
            $groupedRescueOperation = [];

            foreach ($sitrep as $sitrepData) {
                $provinceName = $sitrepData->province->name ?? 'Unknown Province';
                $deaths = json_decode($sitrepData->deaths, true);
                $injuries = json_decode($sitrepData->injuries, true);
                $houses = json_decode($sitrepData->houses_livestocks, true);
                $roadsData = json_decode($sitrepData->roads, true);
                $bridgesData = json_decode($sitrepData->bridges, true);
                $floodData = json_decode($sitrepData->flood_reliefs, true);
                $reliefCampData = json_decode($sitrepData->relief_camps, true);
                $medicalCampData = json_decode($sitrepData->medical_camps, true);
                $rescueCampData = json_decode($sitrepData->rescue_operation, true);

                if (is_array($deaths)) {
                    foreach ($deaths as $entry) {
                        $districtId = $entry['district_id'] ?? null;
                        if (!$districtId) continue;

                        $districtName = $districts[$districtId] ?? 'Unknown District';

                        $male = (int) ($entry['male'] ?? 0);
                        $female = (int) ($entry['female'] ?? 0);
                        $children = (int) ($entry['children'] ?? 0);

                        $groupedDeaths[$provinceName][] = [
                            'district' => $districtName,
                            'male' => $male,
                            'female' => $female,
                            'children' => $children,
                            'total' => $male + $female + $children,
                            'cause' => $entry['cause_of_death'] ?? '-',
                            'remarks' => $entry['remarks'] ?? '-',
                        ];
                    }
                }
                if (is_array($injuries)) {
                    foreach ($injuries as $entry) {
                        $districtId = $entry['district_id'] ?? null;
                        if (!$districtId) continue;

                        $districtName = $districts[$districtId] ?? 'Unknown District';

                        $male = (int) ($entry['male'] ?? 0);
                        $female = (int) ($entry['female'] ?? 0);
                        $children = (int) ($entry['children'] ?? 0);

                        $groupedInjuries[$provinceName][] = [
                            'district' => $districtName,
                            'male' => $male,
                            'female' => $female,
                            'children' => $children,
                            'total' => $male + $female + $children,
                            'cause' => $entry['cause_of_injury'] ?? '-',
                            'remarks' => $entry['remarks'] ?? '-',
                        ];
                    }
                }
                if (is_array($houses)) {
                    foreach ($houses as $districtId => $entry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';

                        // Handle multiple entries per district
                        $partial = $full = $livestock_perished = 0;
                        $remarks = [];

                        $entries = isset($entry[0]) ? $entry : [$entry];
                        foreach ($entries as $e) {
                            $partial += $e['partial'] ?? 0;
                            $full += $e['full'] ?? 0;
                            $livestock_perished += $e['livestock_perished'] ?? 0;
                            if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                        }

                        $groupedHouses[$provinceName][] = [
                            'district' => $districtName,
                            'full' => $full,
                            'partial' => $partial,
                            'livestock_perished' => $livestock_perished,
                            'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                        ];
                    }
                }
                if (is_array($roadsData)) {
                    foreach ($roadsData as $districtId => $roadEntry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';
                        $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                        $remarks = $roadEntry['remarks'] ?? '-';
                        unset($roadEntry['remarks']); // remove remarks so only road IDs remain

                        $groupedRoads[$provinceName][] = [
                            'district' => $districtName,
                            'data' => $roadEntry, // keys = road_id, values = road info
                            'remarks' => $remarks
                        ];
                    }
                }
                if (is_array($bridgesData)) {
                    foreach ($bridgesData as $districtId => $bridgeEntry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';
                        $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                        $remarks = $bridgeEntry['remarks'] ?? '-';
                        unset($bridgeEntry['remarks']); // remove remarks so only bridge IDs remain

                        $groupedBridges[$provinceName][] = [
                            'district' => $districtName,
                            'data' => $bridgeEntry,
                            'remarks' => $remarks
                        ];
                    }
                }
                if (is_array($floodData)) {
                    foreach ($floodData as $districtId => $floodEntry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';
                        $provinceName = $district && $district->province ? $district->province->name : 'Unknown Province';

                        $remarks = $floodEntry['remarks'] ?? '-';
                        unset($floodEntry['remarks']); // remove remarks so only bridge IDs remain

                        $groupedFlood[$provinceName][] = [
                            'district' => $districtName,
                            'data' => $floodEntry,
                            'remarks' => $remarks
                        ];
                    }
                }
                if (is_array($reliefCampData)) {
                    foreach ($reliefCampData as $districtId => $entry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';

                        // Handle multiple entries per district
                        $no_of_camps = $population = 0;
                        $causes = [];
                        $remarks = [];

                        $entries = isset($entry[0]) ? $entry : [$entry];
                        foreach ($entries as $e) {
                            $no_of_camps += $e['no_of_camps'] ?? 0;
                            $population += $e['population'] ?? 0;
                            if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                        }

                        $groupedReliefCamps[$provinceName][] = [
                            'district' => $districtName,
                            'no_of_camps' => $no_of_camps,
                            'population' => $population,
                            'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                        ];
                    }
                }
                if (is_array($medicalCampData)) {
                    foreach ($medicalCampData as $districtId => $entry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';

                        // Handle multiple entries per district
                        $no_of_camps = $patient = 0;
                        $remarks = [];

                        $entries = isset($entry[0]) ? $entry : [$entry];
                        foreach ($entries as $e) {
                            $no_of_camps += $e['no_of_camps'] ?? 0;
                            $patient += $e['patient'] ?? 0;
                            if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                        }

                        $groupedMedicalCamps[$provinceName][] = [
                            'district' => $districtName,
                            'no_of_camps' => $no_of_camps,
                            'patient' => $patient,
                            'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                        ];
                    }
                }
                if (is_array($rescueCampData)) {
                    foreach ($rescueCampData as $districtId => $entry) {
                        $district = \App\Models\District::find($districtId);
                        $districtName = $district ? $district->name : 'Unknown District';

                        // Handle multiple entries per district
                        $no_of_operation = $no_of_people_rescue = 0;
                        $remarks = [];

                        $entries = isset($entry[0]) ? $entry : [$entry];
                        foreach ($entries as $e) {
                            $no_of_operation += $e['no_of_operation'] ?? 0;
                            $no_of_people_rescue += $e['no_of_people_rescue'] ?? 0;
                            if (!empty($e['remarks'])) $remarks[] = $e['remarks'];
                        }

                        $groupedRescueOperation[$provinceName][] = [
                            'district' => $districtName,
                            'no_of_operation' => $no_of_operation,
                            'no_of_people_rescue' => $no_of_people_rescue,
                            'remarks' => count($remarks) ? implode(', ', array_unique($remarks)) : '-',
                        ];
                    }
                }

            }

            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
            $causeOptions = [];
            foreach ($causesList as $cause) {
                $causeOptions[$cause['id']] = $cause['title'];
            }
            return view('sitreps.report', compact(
                'provinces',
                'districts',
                'sitrep',
                'roads',
                'bridges',
                'floodReliefActivities',
                'causeOptions',
                'uploadedAnnexes',
                'groupedDeaths',
                'from',
                'to',
                'groupedDeaths',
                'groupedInjuries',
                'groupedHouses',
                'groupedRoads',
                'groupedBridges',
                'groupedFlood',
                'groupedReliefCamps',
                'groupedMedicalCamps',
                'groupedRescueOperation',
                'selectedProvinceId',
                'selectedDistrictId'
            ));
        } catch (\Throwable $th) {
            dd($th);
        }
    }


    public function reportJson(Request $request)
    {
        try {
            $from = $request->input('date_from')
                ? Carbon::parse($request->input('date_from'))->startOfDay()
                : Carbon::now()->subMonth();

            $to = $request->input('date_to')
                ? Carbon::parse($request->input('date_to'))->endOfDay()
                : Carbon::now();

            $type = $request->input('type'); // Default 'death'
            $provinceId = $request->input('province_id');

            // Base query for sitrep
            $sitrepQuery = Sitrep::with('province')
                ->whereBetween('date', [$from, $to]);

            if ($provinceId != 'null') {
                $sitrepQuery->where('province_id', $provinceId);
            }
            $sitrep = $sitrepQuery->get();

            // Districts
            $districts = District::pluck('name', 'id');

            // Federal Reliefs
            $federalReliefQuery = FederalRelief::with('province')
                ->whereBetween('date', [$from, $to]);

            if ($provinceId != 'null') {
                $federalReliefQuery->where('province_id', $provinceId);
            }
            $federalReliefs = $federalReliefQuery->get();

            // Roads & Bridges
            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();

            $grouped = [];
            $merged = [];

            foreach ($sitrep as $sitrepData) {
                $provinceName = $sitrepData->province->name ?? 'Unknown Province';
                $data = [];

                switch ($type) {
                    case 'death':
                        $data = json_decode($sitrepData->deaths, true);
                        break;
                    case 'injuri':
                        $data = json_decode($sitrepData->injuries, true);
                        break;
                    case 'house':
                        $decoded = json_decode($sitrepData->houses_livestocks, true);
                        if (is_array($decoded)) {
                            foreach ($decoded as $districtId => $houseData) {
                                $houseData['district_id'] = $districtId; // Add district_id to array
                                $data[] = $houseData;
                            }
                        }
                        break;
                    case 'operation':
                        $decoded = json_decode($sitrepData->rescue_operation, true);
                        if (is_array($decoded)) {
                            foreach ($decoded as $districtId => $operationData) {
                                $operationData['district_id'] = $districtId; // Add district_id to array
                                $data[] = $operationData;
                            }
                        }
                        break;
                    case 'village':
                        $decoded = json_decode($sitrepData->village, true);
                        if (is_array($decoded)) {
                            foreach ($decoded as $districtId => $villageData) {
                                $villageData['district_id'] = $districtId; // Add district_id to array
                                $data[] = $villageData;
                            }
                        }
                        break;
                    case 'relief':
                        $decoded = json_decode($sitrepData->flood_reliefs, true);
                        if (is_array($decoded)) {
                            foreach ($decoded as $districtId => $reliefData) {
                                $reliefData['district_id'] = $districtId; // Add district_id to array
                                $data[] = $reliefData;
                            }
                        }
                        break;
                    case 'Frelief':
                        foreach ($federalReliefs as $fRelief) {
                            $decoded = $fRelief->flood_reliefs ?? [];
                            if (is_array($decoded)) {
                                foreach ($decoded as $districtId => $reliefData) {
                                    $reliefData['district_id'] = $districtId; // same as 'relief'
                                    $data[] = $reliefData;
                                }
                            }
                        }
                        break;


                    case 'rcamp':
                        $relief = json_decode($sitrepData->relief_camps, true) ?? [];
                        // Process relief camps
                        if (is_array($relief)) {
                            foreach ($relief as $districtId => $reliefData) {
                                $reliefData['district_id'] = $districtId;
                                $data[] = $reliefData;
                            }
                        }
                        break;
                    case 'mcamp':
                        $medical = json_decode($sitrepData->medical_camps, true) ?? [];
                        // Process medical camps
                        if (is_array($medical)) {
                            foreach ($medical as $districtId => $medicalData) {
                                $medicalData['district_id'] = $districtId;
                                $data[] = $medicalData;
                            }
                        }
                        break;
                    case 'road':
                        // Roads
                        $roadsDecoded = json_decode($sitrepData->roads, true);
                        if (is_array($roadsDecoded)) {
                            foreach ($roadsDecoded as $districtId => $entry) {
                                $entry['district_id'] = $districtId;
                                $entry['__type'] = 'road';
                                $data[] = $entry;
                            }
                        }

                        // Bridges
                        $bridgesDecoded = json_decode($sitrepData->bridges, true);
                        if (is_array($bridgesDecoded)) {
                            foreach ($bridgesDecoded as $districtId => $entry) {
                                $entry['district_id'] = $districtId;
                                $entry['__type'] = 'bridge';
                                $data[] = $entry;
                            }
                        }
                    break;
                    case 'crop':
                        $decoded = json_decode($sitrepData->area, true);
                        if (is_array($decoded)) {
                            foreach ($decoded as $districtId => $areaData) {
                                $areaData['district_id'] = $districtId; // Add district_id to array
                                $data[] = $areaData;
                            }
                        }
                    break;
                    default:
                        $data = [];
                        break;
                }
                if (is_array($data)) {
                    foreach ($data as $entry) {
                        $districtId = $entry['district_id'] ?? null;
                        if (!$districtId) continue;

                        $districtName = $districts[$districtId] ?? 'Unknown District';
                        if (strtolower($districtName) === 'n/a' || strtolower($districtName) === 'unknown district') {
                            continue;
                        }

                        $key = strtolower($districtName);

                        if (!isset($merged[$provinceName][$key])) {
                            $merged[$provinceName][$key] = [
                                'district' => $districtName,
                            ];
                        }

                        // Different logic per type
                        switch ($type) {
                            case 'death':
                            case 'injuri':
                                $male = (int) ($entry['male'] ?? 0);
                                $female = (int) ($entry['female'] ?? 0);
                                $children = (int) ($entry['children'] ?? 0);
                                $total = $male + $female + $children;

                                $merged[$provinceName][$key]['male'] = ($merged[$provinceName][$key]['male'] ?? 0) + $male;
                                $merged[$provinceName][$key]['female'] = ($merged[$provinceName][$key]['female'] ?? 0) + $female;
                                $merged[$provinceName][$key]['children'] = ($merged[$provinceName][$key]['children'] ?? 0) + $children;
                                $merged[$provinceName][$key]['total'] = ($merged[$provinceName][$key]['total'] ?? 0) + $total;
                                $merged[$provinceName][$key]['cause'] = $entry['cause_of_death'] ?? '-';
                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;

                            case 'house':
                                $full = (int) ($entry['full'] ?? 0);
                                $partial = (int) ($entry['partial'] ?? 0);
                                $livestock = (int) ($entry['livestock_perished'] ?? 0);
                                $total = $full + $partial;

                                $merged[$provinceName][$key]['full'] = ($merged[$provinceName][$key]['full'] ?? 0) + $full;
                                $merged[$provinceName][$key]['partial'] = ($merged[$provinceName][$key]['partial'] ?? 0) + $partial;
                                $merged[$provinceName][$key]['livestock_perished'] = ($merged[$provinceName][$key]['livestock_perished'] ?? 0) + $livestock;
                                $merged[$provinceName][$key]['total'] = ($merged[$provinceName][$key]['total'] ?? 0) + $total;
                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;

                            case 'operation':
                                $operations = (int) ($entry['no_of_operation'] ?? 0);
                                $rescued = (int) ($entry['no_of_people_rescue'] ?? 0);

                                $merged[$provinceName][$key]['no_of_operation'] = ($merged[$provinceName][$key]['no_of_operation'] ?? 0) + $operations;
                                $merged[$provinceName][$key]['no_of_people_rescue'] = ($merged[$provinceName][$key]['no_of_people_rescue'] ?? 0) + $rescued;
                                $merged[$provinceName][$key]['total'] = $merged[$provinceName][$key]['no_of_people_rescue'];
                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;
                            case 'village':
                                $villages = (int) ($entry['no_of_village'] ?? 0);
                                $affected = (int) ($entry['no_of_people_affected'] ?? 0);

                                $merged[$provinceName][$key]['no_of_village'] = ($merged[$provinceName][$key]['no_of_village'] ?? 0) + $villages;
                                $merged[$provinceName][$key]['no_of_people_affected'] = ($merged[$provinceName][$key]['no_of_people_affected'] ?? 0) + $affected;
                                $merged[$provinceName][$key]['total'] = $merged[$provinceName][$key]['no_of_village'];
                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;
                            case 'crop':
                                $area = (int) ($entry['area'] ?? 0);
                                
                                $merged[$provinceName][$key]['area'] = ($merged[$provinceName][$key]['area'] ?? 0) + $area;
                                $merged[$provinceName][$key]['total'] = $merged[$provinceName][$key]['area'];
                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;

                            case 'relief':
                                foreach ($entry as $activityId => $count) {
                                    if (!is_numeric($activityId) || in_array($activityId, ['district_id', 'remarks']) || empty($count)) {
                                        continue;
                                    }

                                    $activityName = \App\Models\FloodReliefActivity::find($activityId)->name ?? 'Unknown Activity';
                                    $count = (int) $count;

                                    $merged[$provinceName][$key]['activities'][$activityName] = ($merged[$provinceName][$key]['activities'][$activityName] ?? 0) + $count;
                                    $merged[$provinceName][$key]['total'] = ($merged[$provinceName][$key]['total'] ?? 0) + $count;
                                }
                                break;
                            case 'Frelief':
                                foreach ($entry as $activityId => $count) {
                                    if (!is_numeric($activityId) || in_array($activityId, ['district_id', 'remarks']) || empty($count)) {
                                        continue;
                                    }

                                    $activityName = \App\Models\FloodReliefActivity::find($activityId)->name ?? 'Unknown Activity';
                                    $count = (int) $count;

                                    $merged[$provinceName][$key]['activities'][$activityName] = ($merged[$provinceName][$key]['activities'][$activityName] ?? 0) + $count;
                                    $merged[$provinceName][$key]['total'] = ($merged[$provinceName][$key]['total'] ?? 0) + $count;
                                }
                                break;
                            case 'rcamp':
                                $noOfCamps = (int) ($entry['no_of_camps'] ?? 0);
                                $population = (int) ($entry['population'] ?? 0);
                                $merged[$provinceName][$key]['no_of_relief_camp'] = ($merged[$provinceName][$key]['no_of_relief_camp'] ?? 0) + $noOfCamps;
                                $merged[$provinceName][$key]['population'] = ($merged[$provinceName][$key]['population'] ?? 0) + $population;

                                // Calculate total camps (relief + medical)
                                $merged[$provinceName][$key]['total'] = 
                                    ($merged[$provinceName][$key]['no_of_relief_camp'] ?? 0);

                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;
                            case 'mcamp':
                                $noOfCamps = (int) ($entry['no_of_camps'] ?? 0);
                                $patients = (int) ($entry['patient'] ?? 0);
                                
                                $campType = $entry['camp_type'] ?? null;
                                $merged[$provinceName][$key]['no_of_medical_camp'] = ($merged[$provinceName][$key]['no_of_medical_camp'] ?? 0) + $noOfCamps;
                                $merged[$provinceName][$key]['patient'] = ($merged[$provinceName][$key]['patient'] ?? 0) + $patients;
                                $merged[$provinceName][$key]['total'] = ($merged[$provinceName][$key]['no_of_medical_camp'] ?? 0);

                                $merged[$provinceName][$key]['remarks'] = $entry['remarks'] ?? '-';
                                break;
                            case 'road':
                                // ——— helpers ———
                                // Sum all numbers inside a value (numeric, "2.5 km", ["1", "2"], etc.)
                                $extractNumbersSum = function ($value): float {
                                    $sum = 0.0;
                                    if (is_numeric($value)) return (float)$value;

                                    if (is_string($value)) {
                                        if (preg_match_all('/-?\d+(?:\.\d+)?/', $value, $m)) {
                                            foreach ($m[0] as $n) $sum += (float)$n;
                                        }
                                        return $sum;
                                    }

                                    if (is_array($value)) {
                                        foreach ($value as $v) $sum += (float)$this($v); // recurse
                                        return $sum;
                                    }

                                    return 0.0;
                                };

                                // Is value effectively empty or zero?
                                $isZeroOrEmpty = function ($value) use ($extractNumbersSum): bool {
                                    if ($value === null) return true;
                                    if (is_string($value)) return trim($value) === '' || $extractNumbersSum($value) == 0.0;
                                    if (is_numeric($value)) return (float)$value == 0.0;
                                    if (is_array($value))   return $extractNumbersSum($value) == 0.0;
                                    return true;
                                };

                                // Resolve district key + ensure base structure exists for both roads & bridges
                                $districtName = $districts[$districtId] ?? 'Unknown District';
                                $key = strtolower($districtName);

                                if (!isset($merged[$provinceName][$key])) {
                                    $merged[$provinceName][$key] = [
                                        'district'       => $districtName,
                                        'total'          => 0,
                                        'roads'          => 0.0,
                                        'road_detail'    => '-',
                                        'bridges'        => 0,
                                        'bridge_detail'  => '-',
                                    ];
                                } else {
                                    foreach (['roads'=>0.0,'road_detail'=>'-','bridges'=>0,'bridge_detail'=>'-','total'=>0] as $k=>$v) {
                                        if (!array_key_exists($k, $merged[$provinceName][$key])) $merged[$provinceName][$key][$k] = $v;
                                    }
                                }

                                // Helper to append detail text nicely
                                $appendDetail = function (&$target, $text) {
                                    $text = trim((string)$text);
                                    if ($text === '' || $text === '-') return;
                                    if ($target === '-' || $target === '') $target = $text;
                                    else $target .= ' | '.$text;
                                };

                                // 🚧 Roads — sum ALL dynamic fields (numbers anywhere)
                                if (($entry['__type'] ?? null) === 'road') {
                                    $sumRoads = 0.0;
                                    $detailBits = [];

                                    foreach ($entry as $roadId => $val) {
                                        if (in_array($roadId, ['district_id','__type','remarks'], true)) continue;
                                        if (!is_numeric($roadId)) continue; // only dynamic road fields keyed by id

                                        // Lookup road name if available
                                        $roadRow  = $roads->firstWhere('id', (int)$roadId);
                                        $roadName = $roadRow ? $roadRow->name : "Road #$roadId";

                                        $valSum = $extractNumbersSum($val);
                                        $sumRoads += $valSum;

                                        // Only show detail if value has a positive numeric part
                                        if (!$isZeroOrEmpty($val)) {
                                            $valStr = is_array($val) ? implode('/', array_map('strval', $val)) : (string)$val;
                                            $detailBits[] = $roadName.' - '.$valStr;
                                        }
                                    }

                                    $merged[$provinceName][$key]['roads'] =
                                        round(($merged[$provinceName][$key]['roads'] ?? 0) + $sumRoads, 3);

                                    if (!empty($entry['remarks']) && trim($entry['remarks']) !== '-') {
                                        $appendDetail($merged[$provinceName][$key]['road_detail'], trim($entry['remarks']));
                                    }
                                    if (!empty($detailBits)) {
                                        $appendDetail($merged[$provinceName][$key]['road_detail'], implode(', ', $detailBits));
                                    }
                                }

                                // 🌉 Bridges — only count numeric amounts (numbers anywhere in the value). Never "1 if non-empty".
                                if (($entry['__type'] ?? null) === 'bridge') {
                                    $sumBridges = 0;
                                    $detailBits = [];

                                    foreach ($entry as $bridgeId => $val) {
                                        if (in_array($bridgeId, ['district_id','__type','remarks'], true)) continue;
                                        if (!is_numeric($bridgeId)) continue;

                                        // Lookup bridge name if available
                                        $bridgeRow  = $bridges->firstWhere('id', (int)$bridgeId);
                                        $bridgeName = $bridgeRow ? $bridgeRow->name : "Bridge #$bridgeId";

                                        // Sum all numbers found in value; cast to int for bridge counts
                                        $count = (int)round($extractNumbersSum($val));
                                        $sumBridges += $count;

                                        // Only show detail if count > 0 (or if text is meaningful but has numbers)
                                        if ($count > 0) {
                                            $valStr = is_array($val) ? implode('/', array_map('strval', $val)) : (string)$val;
                                            $detailBits[] = $bridgeName.' - '.$valStr;
                                        }
                                    }

                                    $merged[$provinceName][$key]['bridges'] =
                                        (int)(($merged[$provinceName][$key]['bridges'] ?? 0) + $sumBridges);

                                    if (!empty($entry['remarks']) && trim($entry['remarks']) !== '-') {
                                        $appendDetail($merged[$provinceName][$key]['bridge_detail'], trim($entry['remarks']));
                                    }
                                    if (!empty($detailBits)) {
                                        $appendDetail($merged[$provinceName][$key]['bridge_detail'], implode(', ', $detailBits));
                                    }
                                }

                                // 🔢 Final total (roads + bridges)
                                $merged[$provinceName][$key]['total'] =
                                    round(($merged[$provinceName][$key]['roads'] ?? 0) + ($merged[$provinceName][$key]['bridges'] ?? 0), 3);

                                break;


                        }
                    }
                }
            }
            // Finally, format $grouped
            foreach ($merged as $provinceName => $districts) {
                foreach ($districts as $districtData) {
                    $grouped[$provinceName][] = $districtData;
                }
            }



            return response()->json(["type"=> $type, "data"=> $grouped]);
        } catch (\Throwable $th) {
            dd($th);
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }



    /**
     * View Report 
     */
    public function dailyReport(Request $request)
    {
        try {
            $lastSitrep = Sitrep::latest('date')->first();

            // Step 1: Determine the reference datetime
            if ($request->filled('date_from') && $request->filled('time_from')) {
                $referenceDateTime = Carbon::parse(
                    $request->input('date_from') . ' ' . $request->input('time_from')
                );
            } elseif ($request->filled('date_from')) {
                // If only date selected, default to start of day
                $referenceDateTime = Carbon::parse($request->input('date_from'))->startOfDay();
            } else {
                // Default to latest sitrep datetime
                $referenceDateTime = Carbon::parse($lastSitrep->date);
            }

            // Step 2: Calculate 6 hours before & after
            $from = (clone $referenceDateTime)->subHours(6);
            $to   = (clone $referenceDateTime)->addHours(6);

            // Step 3: Fetch records
            $sitrep = Sitrep::whereBetween('date', [$from, $to])->get();

            // If no records found, fallback to latest
            if ($sitrep->isEmpty()) {
                $referenceDateTime = Carbon::parse($lastSitrep->date);
                $from = (clone $referenceDateTime)->subHours(6);
                $to   = (clone $referenceDateTime)->addHours(6);
                $sitrep = Sitrep::whereBetween('date', [$from, $to])->get();
            }

            // Decode deaths field
            foreach ($sitrep as $report) {
                $report->decoded_deaths = json_decode($report->deaths, true);
            }

            // Other required data
            $allSitrep = Sitrep::get();
            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
            $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
            // ✅ Federal Relief Data
            $federalReliefs = FederalRelief::with('province')->get();
            
            return view('sitreps.daily-report', compact(
                'sitrep', 'roads', 'bridges', 'floodReliefActivities',
                'causesList', 'uploadedAnnexes', 'allSitrep', 'federalReliefs'
            ));

        } catch (\Throwable $th) {
            dd($th);
        }
    }

    // public function dailyReport(Request $request)
    // {
    //     try {

    //         $lastSitrep = Sitrep::latest('date')->first();

    //         // Fetch Sitrep entries within date range
    //          $from = $request->input('date_from')
    //             ? Carbon::parse($request->input('date_from'))->startOfDay()
    //             : $lastSitrep->date;

    //         $to = $request->input('date_from')
    //             ? Carbon::parse($request->input('date_from'))->endOfDay()
    //             : $lastSitrep->date;

            
    //         $sitrep = Sitrep::whereBetween('date', [$from, $to])->get();
    //         if ($sitrep->isEmpty()) {
    //             $sitrep = Sitrep::where('date', $lastSitrep->date)->get();
    //         }
    //         $allSitrep = Sitrep::get();

    //         foreach ($sitrep as $report) {
    //             $report->decoded_deaths = json_decode($report->deaths, true);
    //         }

    //         $roads = Road::select('id', 'name')->get();
    //         $bridges = Bridge::select('id', 'name')->get();
    //         $causesList = Cause::select('id', 'title', 'sort_order')->get();
    //         $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
    //         $uploadedAnnexes = SitrepAnnex::whereIn('sitrep_id', $sitrep->pluck('id'))->get();
    //         // dd($allSitrep);
    //         return view('sitreps.daily-report', compact('sitrep', 'roads', 'bridges', 'floodReliefActivities', 'causesList', 'uploadedAnnexes', 'allSitrep'));
    //     } catch (\Throwable $th) {
    //         dd($th);
    //     }
    // }

    public function dailyReportf(Request $request)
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
            // dd($allSitrep);
            return view('sitreps.daily-report-f', compact('sitrep', 'roads', 'bridges', 'floodReliefActivities', 'causesList', 'uploadedAnnexes', 'allSitrep'));
        } catch (\Throwable $th) {
            dd($th);
        }
    }

    /**
     * Download Pdf Report
     */
    public function downloadPdf($id)
    {
        $sitrepId = Sitrep::findOrFail($id);
        $sitrep = Sitrep::where('sitrepId', $sitrepId->sitrepId)->get();

        // decode the deaths for all sitreps
        foreach ($sitrep as $report) {
            $report->decoded_deaths = json_decode($report->deaths, true);
        }
        $roads = Road::select('id', 'name')->get();
        $bridges = Bridge::select('id', 'name')->get();
        $causesList = Cause::select('id', 'title', 'sort_order')->get();
        $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
        $data = ['date'=> $sitrepId->date, 'sitrep' => $sitrep, 'roads' => $roads, 'bridge' => $bridges, 'causesList' => $causesList, 'floodRelief' => $floodReliefActivities];
        dd($data);
        return view('sitreps.pdf', compact('data'));
        $pdf = Pdf::loadView('sitreps.pdf', $data);
        return $pdf->download("Sitrep_{$id}.pdf");
    }


    /**
     * View Summary Report 
     */
    public function summaryReport()
    {
        try {
            // Fetch Sitrep entries within date range
            // $allSitrep = Sitrep::get();

            $roads = Road::select('id', 'name')->get();
            $bridges = Bridge::select('id', 'name')->get();
            $causesList = Cause::select('id', 'title', 'sort_order')->get();
            $floodReliefActivities = FloodReliefActivity::select('id', 'name')->get();
            $allProvinces = Province::all();

            //Cumulative Records 
            $allSitrep = Sitrep::with('province')->get();
            $provinceCStats = [];

            foreach ($allSitrep as $sitrepData) {
                if (!$sitrepData->province) continue;

                $provinceName = $sitrepData->province->name;

                // Initialize province entry if not exists
                if (!isset($provinceCStats[$provinceName])) {
                    $provinceCStats[$provinceName] = [
                        // Deaths
                        'deaths_male' => 0, 'deaths_female' => 0, 'deaths_children' => 0,
                        // Injuries
                        'injuries_male' => 0, 'injuries_female' => 0, 'injuries_children' => 0,
                        // Houses & livestock
                        'houses_full' => 0, 'houses_partial' => 0, 'livestock_perished' => 0,
                        // Rescue
                        'no_of_operation' => 0, 'no_of_people_rescue' => 0,
                        // Flood activities
                        'no_of_flood_activities' => 0,
                        // Relief camps
                        'no_of_relief_camps' => 0,
                        'total_population' => 0,
                        // Medical camps
                        'no_of_medical_camps' => 0,
                        'total_patients' => 0,
                    ];
                }

                // ========== Deaths ==========
                $cdeaths = json_decode($sitrepData->deaths, true);
                if (is_array($cdeaths)) {
                    foreach ($cdeaths as $entry) {
                        $provinceCStats[$provinceName]['deaths_male'] += (int) ($entry['male'] ?? 0);
                        $provinceCStats[$provinceName]['deaths_female'] += (int) ($entry['female'] ?? 0);
                        $provinceCStats[$provinceName]['deaths_children'] += (int) ($entry['children'] ?? 0);
                    }
                }

                // ========== Injuries ==========
                $cinjuries = json_decode($sitrepData->injuries, true);
                if (is_array($cinjuries)) {
                    foreach ($cinjuries as $entry) {
                        $provinceCStats[$provinceName]['injuries_male'] += (int) ($entry['male'] ?? 0);
                        $provinceCStats[$provinceName]['injuries_female'] += (int) ($entry['female'] ?? 0);
                        $provinceCStats[$provinceName]['injuries_children'] += (int) ($entry['children'] ?? 0);
                    }
                }

                // ========== Houses & livestock ==========
                $houses = json_decode($sitrepData->houses_livestocks, true);
                if (is_array($houses)) {
                    foreach ($houses as $districtId => $entry) {
                        $entries = isset($entry[0]) ? $entry : [$entry];
                        foreach ($entries as $e) {
                            $provinceCStats[$provinceName]['houses_full'] += (int) ($e['full'] ?? 0);
                            $provinceCStats[$provinceName]['houses_partial'] += (int) ($e['partial'] ?? 0);
                            $provinceCStats[$provinceName]['livestock_perished'] += (int) ($e['livestock_perished'] ?? 0);
                        }
                    }
                }

                // ========== Rescue operations ==========
                $rescueData = json_decode($sitrepData->rescue_operation ?? '[]', true);
                if (is_array($rescueData)) {
                    foreach ($rescueData as $districtId => $entry) {
                        $entries = isset($entry[0]) ? $entry : [$entry];
                        foreach ($entries as $e) {
                            $provinceCStats[$provinceName]['no_of_operation'] += (int) ($e['no_of_operation'] ?? 0);
                            $provinceCStats[$provinceName]['no_of_people_rescue'] += (int) ($e['no_of_people_rescue'] ?? 0);
                        }
                    }
                }

                // ========== Flood activities ==========
                $floodData = json_decode($sitrepData->flood_reliefs ?? '[]', true);
                if (is_array($floodData)) {
                    foreach ($floodData as $districtId => $activities) {
                        foreach ($activities as $activityId => $value) {
                            if ($activityId === 'remarks') continue;
                            $provinceCStats[$provinceName]['no_of_flood_activities'] += (int) $value;
                        }
                    }
                }


                // ========== Relief camps ==========
                $reliefCampData = json_decode($sitrepData->relief_camps ?? '[]', true);
                if (is_array($reliefCampData)) {
                    foreach ($reliefCampData as $districtId => $entry) {
                        $entries = isset($entry[0]) ? $entry : [$entry];
                        $no_of_camps = 0;
                        $population = 0;
                        foreach ($entries as $e) {
                            $no_of_camps += (int) ($e['no_of_camps'] ?? 0);
                            $population += (int) ($e['population'] ?? 0);
                        }
                        $provinceCStats[$provinceName]['no_of_relief_camps'] += $no_of_camps;
                        $provinceCStats[$provinceName]['total_population'] += $population;
                    }
                }

                // ========== Medical camps ==========
                $medicalCampData = json_decode($sitrepData->medical_camps ?? '[]', true);
                if (is_array($medicalCampData)) {
                    foreach ($medicalCampData as $districtId => $entry) {
                        $entries = isset($entry[0]) ? $entry : [$entry];
                        $no_of_camps = 0;
                        $patients = 0;
                        foreach ($entries as $e) {
                            $no_of_camps += (int) ($e['no_of_camps'] ?? 0);
                            $patients += (int) ($e['patient'] ?? 0);
                        }
                        $provinceCStats[$provinceName]['no_of_medical_camps'] += $no_of_camps;
                        $provinceCStats[$provinceName]['total_patients'] += $patients;
                    }
                }
            }

            // dd($provinceCStats);
            return view('sitreps.summary-report', compact('provinceCStats', 'roads', 'bridges', 'floodReliefActivities', 'causesList', 'allSitrep'));
        } catch (\Throwable $th) {
            dd($th);
        }
    }

}