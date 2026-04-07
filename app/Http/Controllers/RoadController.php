<?php

namespace App\Http\Controllers;

use App\Models\Road;
use App\Http\Requests\Roads\{StoreRoadRequest, UpdateRoadRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;

class RoadController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:road view', only: ['index', 'show']),
            // new Middleware('permission:road create', only: ['create', 'store']),
            // new Middleware('permission:road edit', only: ['edit', 'update']),
            // new Middleware('permission:road delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $roads = Road::query();

            return DataTables::of($roads)
                ->addColumn('created_at', function($row){
                    return Carbon::parse($row->created_at)->format('d-m-Y');
                })
                ->addColumn('action', 'roads.include.action')
                ->toJson();
        }

        return view('roads.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('roads.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoadRequest $request): RedirectResponse
    {
        
        Road::create($request->validated());

        return to_route('roads.index')->with('success', __('The road was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Road $road): View
    {
        return view('roads.show', compact('road'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Road $road): View
    {
        return view('roads.edit', compact('road'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRoadRequest $request, Road $road): RedirectResponse
    {
        
        $road->update($request->validated());

        return to_route('roads.index')->with('success', __('The road was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Road $road): RedirectResponse
    {
        try {
            $road->delete();

            return to_route('roads.index')->with('success', __('The road was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('roads.index')->with('error', __("The road can't be deleted because it's related to another table."));
        }
    }
}
