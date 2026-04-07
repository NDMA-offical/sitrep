<?php

namespace App\Http\Controllers;

use App\Models\Tehsil;
use App\Http\Requests\Tehsils\{StoreTehsilRequest, UpdateTehsilRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};

class TehsilController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:tehsil view', only: ['index', 'show']),
            // new Middleware('permission:tehsil create', only: ['create', 'store']),
            // new Middleware('permission:tehsil edit', only: ['edit', 'update']),
            // new Middleware('permission:tehsil delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $tehsils = Tehsil::with(['district:id,name']);

            return DataTables::of($tehsils)
                ->addColumn('district', function ($row) {
                    return $row?->district?->name ?? '';
                })
                ->addColumn('created_at', function($row){
                    return $row->created_at->format('d-m-Y');
                })
                ->addColumn('action', 'tehsils.include.action')
                ->toJson();
        }

        return view('tehsils.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('tehsils.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTehsilRequest $request): RedirectResponse
    {
        
        Tehsil::create($request->validated());

        return to_route('tehsils.index')->with('success', __('The tehsil was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Tehsil $tehsil): View
    {
        $tehsil->load(['district:id,province_id']);

		return view('tehsils.show', compact('tehsil'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Tehsil $tehsil): View
    {
        $tehsil->load(['district:id,province_id']);

		return view('tehsils.edit', compact('tehsil'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTehsilRequest $request, Tehsil $tehsil): RedirectResponse
    {
        
        $tehsil->update($request->validated());

        return to_route('tehsils.index')->with('success', __('The tehsil was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Tehsil $tehsil): RedirectResponse
    {
        try {
            $tehsil->delete();

            return to_route('tehsils.index')->with('success', __('The tehsil was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('tehsils.index')->with('error', __("The tehsil can't be deleted because it's related to another table."));
        }
    }
}
