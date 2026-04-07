<?php

namespace App\Http\Controllers;

use App\Models\Agriculture;
use App\Http\Requests\Agricultures\{StoreAgricultureRequest, UpdateAgricultureRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use App\Generators\Services\ImageService;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};

class AgricultureController extends Controller implements HasMiddleware
{
    public function __construct(public ImageService $imageService, public string $imageOnePath = '', public string $imageTwoPath = '')
    {
        $this->imageOnePath = storage_path('app/public/uploads/image-ones/');
		$this->imageTwoPath = storage_path('app/public/uploads/image-twos/');
		
    }

    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:agriculture view', only: ['index', 'show']),
            // new Middleware('permission:agriculture create', only: ['create', 'store']),
            // new Middleware('permission:agriculture edit', only: ['edit', 'update']),
            // new Middleware('permission:agriculture delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $agricultures = Agriculture::query();

            return Datatables::of($agricultures)
                ->addColumn('description_one', function($row) {
                        return str($row->description_one)->limit(100);
                    })
				->addColumn('description_two', function($row) {
                        return str($row->description_two)->limit(100);
                    })
				
                ->addColumn('image_one', function ($agriculture) {
                    if (!$agriculture->image_one) return 'https://via.placeholder.com/350?text=No+Image+Avaiable';

                    return asset('storage/uploads/image-ones/' . $agriculture->image_one);
                })
                ->addColumn('image_two', function ($agriculture) {
                    if (!$agriculture->image_two) return 'https://via.placeholder.com/350?text=No+Image+Avaiable';

                    return asset('storage/uploads/image-twos/' . $agriculture->image_two);
                })

                ->addColumn('action', 'agricultures.include.action')
                ->toJson();
        }

        return view('agricultures.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('agricultures.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAgricultureRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        // Store Image One
        if ($request->hasFile('image_one')) {
            $validated['image_one'] = $request->file('image_one')
                ->store('uploads/image-ones', 'public');
        }
        // Store Image Two
        if ($request->hasFile('image_two')) {
            $validated['image_two'] = $request->file('image_two')
                ->store('uploads/image-twos', 'public');
        }
        // $validated['image_one'] = $this->imageService->upload(name: 'image_one', path: $this->imageOnePath);
        // $validated['image_two'] = $this->imageService->upload(name: 'image_two', path: $this->imageTwoPath);

        Agriculture::create($validated);

        return to_route('agricultures.index')->with('success', __('The agriculture was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Agriculture $agriculture): View
    {
        return view('agricultures.show', compact('agriculture'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Agriculture $agriculture): View
    {
        return view('agricultures.edit', compact('agriculture'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAgricultureRequest $request, Agriculture $agriculture): RedirectResponse
    {
        $validated = $request->validated();
        
        $validated['image_one'] = $this->imageService->upload(name: 'image_one', path: $this->imageOnePath, defaultImage: $agriculture?->image_one);
        $validated['image_two'] = $this->imageService->upload(name: 'image_two', path: $this->imageTwoPath, defaultImage: $agriculture?->image_two);

        $agriculture->update($validated);

        return to_route('agricultures.index')->with('success', __('The agriculture was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Agriculture $agriculture): RedirectResponse
    {
        try {
            $imageOne = $agriculture->image_one;
			$imageTwo = $agriculture->image_two;
			
            $agriculture->delete();

            $this->imageService->delete(image: $this->imageOnePath . $imageOne);
			$this->imageService->delete(image: $this->imageTwoPath . $imageTwo);
			
            return to_route('agricultures.index')->with('success', __('The agriculture was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('agricultures.index')->with('error', __("The agriculture can't be deleted because it's related to another table."));
        }
    }
}
