<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Http\Requests\Districts\{StoreDistrictRequest, UpdateDistrictRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;
use Illuminate\Http\Request;

class DistrictController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:district view', only: ['index', 'show']),
            // new Middleware('permission:district create', only: ['create', 'store']),
            // new Middleware('permission:district edit', only: ['edit', 'update']),
            // new Middleware('permission:district delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $districts = District::with(['province:id,name']);

            return DataTables::of($districts)
                ->addColumn('province', function ($row) {
                    return $row?->province?->name ?? '';
                })
                ->addCOlumn('created_at', function($row){
                    return Carbon::parse($row->created_at)->format('Y-m-d');
                })
                ->addColumn('action', 'districts.include.action')
                ->toJson();
        }

        return view('districts.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('districts.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDistrictRequest $request): RedirectResponse
    {
        
        District::create($request->validated());

        return to_route('districts.index')->with('success', __('The district was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(District $district): View
    {
        $district->load(['province:id,name']);

		return view('districts.show', compact('district'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(District $district): View
    {
        $district->load(['province:id,name']);

		return view('districts.edit', compact('district'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDistrictRequest $request, District $district): RedirectResponse
    {
        
        $district->update($request->validated());

        return to_route('districts.index')->with('success', __('The district was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(District $district): RedirectResponse
    {
        try {
            $district->delete();

            return to_route('districts.index')->with('success', __('The district was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('districts.index')->with('error', __("The district can't be deleted because it's related to another table."));
        }
    }

    public function getDistricts(Request $request)
    {
        $provinceId = $request->province_id;
        $districts = District::where('province_id', $provinceId)->get();

        return response()->json($districts);
    }
}
