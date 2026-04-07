<?php

namespace App\Http\Controllers;

use App\Models\Bridge;
use App\Http\Requests\Bridges\{StoreBridgeRequest, UpdateBridgeRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;

class BridgeController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:bridge view', only: ['index', 'show']),
            // new Middleware('permission:bridge create', only: ['create', 'store']),
            // new Middleware('permission:bridge edit', only: ['edit', 'update']),
            // new Middleware('permission:bridge delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $bridges = Bridge::query();

            return DataTables::of($bridges)
                ->addColumn('created_at', function($row){
                    return Carbon::parse($row->created_at)->format('d-m-Y');
                })
                ->addColumn('action', 'bridges.include.action')
                ->toJson();
        }

        return view('bridges.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('bridges.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBridgeRequest $request): RedirectResponse
    {
        
        Bridge::create($request->validated());

        return to_route('bridges.index')->with('success', __('The bridge was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Bridge $bridge): View
    {
        return view('bridges.show', compact('bridge'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Bridge $bridge): View
    {
        return view('bridges.edit', compact('bridge'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBridgeRequest $request, Bridge $bridge): RedirectResponse
    {
        
        $bridge->update($request->validated());

        return to_route('bridges.index')->with('success', __('The bridge was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bridge $bridge): RedirectResponse
    {
        try {
            $bridge->delete();

            return to_route('bridges.index')->with('success', __('The bridge was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('bridges.index')->with('error', __("The bridge can't be deleted because it's related to another table."));
        }
    }
}
