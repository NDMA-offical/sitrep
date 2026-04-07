<?php

namespace App\Http\Controllers;

use App\Models\Inundation;
use App\Http\Requests\Inundations\{StoreInundationRequest, UpdateInundationRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use App\Generators\Services\ImageService;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Illuminate\Support\Facades\Storage;

class InundationController extends Controller implements HasMiddleware
{
    public function __construct(public ImageService $imageService, public string $jsonFilePath = '')
    {
        $this->jsonFilePath = storage_path('app/public/uploads/json-files/');
		
    }

    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:inundation view', only: ['index', 'show']),
            // new Middleware('permission:inundation create', only: ['create', 'store']),
            // new Middleware('permission:inundation edit', only: ['edit', 'update']),
            // new Middleware('permission:inundation delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $inundations = Inundation::query();

            return Datatables::of($inundations)
                
                ->addColumn('json_file', function ($inundation) {
                    if (!$inundation->json_file) return 'no File';

                    return asset('storage/uploads/json-files/' . $inundation->json_file);
                })
                ->addColumn('image_one', function($row){
                    if (!$row->image_one) return 'no File';

                    return asset('storage/' . $row->image_one);
                })
                ->addColumn('image_two', function($row){
                    if (!$row->image_two) return 'no File';

                    return asset('storage/' . $row->image_two);
                })
                ->addColumn('image_three', function($row){
                    if (!$row->image_three) return 'no File';

                    return asset('storage/' . $row->image_three);
                })
                ->addColumn('image_four', function($row){
                    if (!$row->image_four) return 'no File';

                    return asset('storage/' . $row->image_four);
                })

                ->addColumn('action', 'inundations.include.action')
                ->toJson();
        }

        return view('inundations.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('inundations.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInundationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        
        $jsonFile     = $request->file('json_file');
        $extension    = $jsonFile->getClientOriginalExtension();
        $jsonFileName     = 'inundation_' . date('Ymd_His') . '.' . $extension; 
        $filePath     = $jsonFile->storeAs('uploads/json-files', $jsonFileName, 'public');
        // Store Image One
        if ($request->hasFile('image_one')) {
            $extension = $request->file('image_one')->getClientOriginalExtension();
            $fileName  = 'inundation_image_one_' . date('Ymd_His') . '.' . $extension;
            $validated['image_one'] = $request->file('image_one')
                ->storeAs('uploads/image-ones', $fileName, 'public');
        }

        // Store Image Two
        if ($request->hasFile('image_two')) {
            $extension = $request->file('image_two')->getClientOriginalExtension();
            $fileName  = 'inundation_image_two_' . date('Ymd_His') . '.' . $extension;
            $validated['image_two'] = $request->file('image_two')
                ->storeAs('uploads/image-twos', $fileName, 'public');
        }

        // Store Image Three
        if ($request->hasFile('image_three')) {
            $extension = $request->file('image_three')->getClientOriginalExtension();
            $fileName  = 'inundation_image_three_' . date('Ymd_His') . '.' . $extension;
            $validated['image_three'] = $request->file('image_three')
                ->storeAs('uploads/image-threes', $fileName, 'public');
        }

        // Store Image Four
        if ($request->hasFile('image_four')) {
            $extension = $request->file('image_four')->getClientOriginalExtension();
            $fileName  = 'inundation_image_four_' . date('Ymd_His') . '.' . $extension;
            $validated['image_four'] = $request->file('image_four')
                ->storeAs('uploads/image-fours', $fileName, 'public');
        }

        $validated['json_file'] = $jsonFileName;


        Inundation::create($validated);

        return to_route('inundations.index')->with('success', __('The inundation was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Inundation $inundation): View
    {
        return view('inundations.show', compact('inundation'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Inundation $inundation): View
    {
        return view('inundations.edit', compact('inundation'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInundationRequest $request, Inundation $inundation): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('json_file')) {
            // Delete old file if it exists
            if ($inundation->json_file && Storage::disk('public')->exists('uploads/json-files/' . $inundation->json_file)) {
                Storage::disk('public')->delete('uploads/json-files/' . $inundation->json_file);
            }

            // Upload new file
            $jsonFile = $request->file('json_file');
            $fileName = 'json_' . now()->format('Ymd_His') . '.json';

            $jsonFile->storeAs('uploads/json-files', $fileName, 'public');

            $validated['json_file'] = $fileName;
        }

        $inundation->update($validated);

        return to_route('inundations.index')
            ->with('success', __('The inundation was updated successfully.'));
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Inundation $inundation): RedirectResponse
    {
        try {
            $jsonFile = $inundation->json_file;
			
            $inundation->delete();

            $this->imageService->delete(image: $this->jsonFilePath . $jsonFile);
			
            return to_route('inundations.index')->with('success', __('The inundation was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('inundations.index')->with('error', __("The inundation can't be deleted because it's related to another table."));
        }
    }
}
