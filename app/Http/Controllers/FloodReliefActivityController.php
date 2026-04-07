<?php

namespace App\Http\Controllers;

use App\Models\FloodReliefActivity;
use App\Http\Requests\FloodReliefActivities\{StoreFloodReliefActivityRequest, UpdateFloodReliefActivityRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;

class FloodReliefActivityController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:flood relief activity view', only: ['index', 'show']),
            // new Middleware('permission:flood relief activity create', only: ['create', 'store']),
            // new Middleware('permission:flood relief activity edit', only: ['edit', 'update']),
            // new Middleware('permission:flood relief activity delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $floodReliefActivities = FloodReliefActivity::query();

            return DataTables::of($floodReliefActivities)
                ->addCOlumn('created_at', function($row){
                    return Carbon::parse($row->created_at)->format('d-m-Y');
                })
                ->addColumn('relief_category_id', function($row){
                    return $row->ReliefCategory?->name;
                })
                ->addColumn('action', 'flood-relief-activities.include.action')
                ->toJson();
        }

        return view('flood-relief-activities.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('flood-relief-activities.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreFloodReliefActivityRequest $request): RedirectResponse
    {
        
        FloodReliefActivity::create($request->validated());

        return to_route('flood-relief-activities.index')->with('success', __('The flood relief activity was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(FloodReliefActivity $floodReliefActivity): View
    {
        return view('flood-relief-activities.show', compact('floodReliefActivity'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FloodReliefActivity $floodReliefActivity): View
    {
        return view('flood-relief-activities.edit', compact('floodReliefActivity'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFloodReliefActivityRequest $request, FloodReliefActivity $floodReliefActivity): RedirectResponse
    {
        
        $floodReliefActivity->update($request->validated());

        return to_route('flood-relief-activities.index')->with('success', __('The flood relief activity was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FloodReliefActivity $floodReliefActivity): RedirectResponse
    {
        try {
            $floodReliefActivity->delete();

            return to_route('flood-relief-activities.index')->with('success', __('The flood relief activity was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('flood-relief-activities.index')->with('error', __("The flood relief activity can't be deleted because it's related to another table."));
        }
    }
}
