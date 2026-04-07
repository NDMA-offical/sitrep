<?php

namespace App\Http\Controllers;

use App\Models\Province;
use App\Http\Requests\Provinces\{StoreProvinceRequest, UpdateProvinceRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;

class ProvinceController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:province view', only: ['index', 'show']),
            // new Middleware('permission:province create', only: ['create', 'store']),
            // new Middleware('permission:province edit', only: ['edit', 'update']),
            // new Middleware('permission:province delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $provinces = Province::query();

            return DataTables::of($provinces)
                ->addColumn('created_at', function($row){
                    return Carbon::parse($row->created_at)->format('Y-m-d');
                })
                ->addColumn('action', 'provinces.include.action')
                ->toJson();
        }

        return view('provinces.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('provinces.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProvinceRequest $request): RedirectResponse
    {
        
        Province::create($request->validated());

        return to_route('provinces.index')->with('success', __('The province was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Province $province): View
    {
        return view('provinces.show', compact('province'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Province $province): View
    {
        return view('provinces.edit', compact('province'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProvinceRequest $request, Province $province): RedirectResponse
    {
        
        $province->update($request->validated());

        return to_route('provinces.index')->with('success', __('The province was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Province $province): RedirectResponse
    {
        try {
            $province->delete();

            return to_route('provinces.index')->with('success', __('The province was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('provinces.index')->with('error', __("The province can't be deleted because it's related to another table."));
        }
    }
}
