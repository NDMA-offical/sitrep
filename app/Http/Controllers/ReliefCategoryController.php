<?php

namespace App\Http\Controllers;

use App\Models\ReliefCategory;
use App\Http\Requests\ReliefCategories\{StoreReliefCategoryRequest, UpdateReliefCategoryRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};

class ReliefCategoryController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:relief category view', only: ['index', 'show']),
            // new Middleware('permission:relief category create', only: ['create', 'store']),
            // new Middleware('permission:relief category edit', only: ['edit', 'update']),
            // new Middleware('permission:relief category delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $reliefCategories = ReliefCategory::query();
            
            return DataTables::of($reliefCategories)
                ->addColumn('action', 'relief-categories.include.action')
                ->addColumn('created_at', function($row){
                    return $row->created_at->format('d-m-Y');
                })
                ->toJson();
        }

        return view('relief-categories.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('relief-categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReliefCategoryRequest $request): RedirectResponse
    {
        
        ReliefCategory::create($request->validated());

        return to_route('relief-categories.index')->with('success', __('The relief category was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(ReliefCategory $reliefCategory): View
    {
        return view('relief-categories.show', compact('reliefCategory'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ReliefCategory $reliefCategory): View
    {
        return view('relief-categories.edit', compact('reliefCategory'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateReliefCategoryRequest $request, ReliefCategory $reliefCategory): RedirectResponse
    {
        
        $reliefCategory->update($request->validated());

        return to_route('relief-categories.index')->with('success', __('The relief category was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ReliefCategory $reliefCategory): RedirectResponse
    {
        try {
            $reliefCategory->delete();

            return to_route('relief-categories.index')->with('success', __('The relief category was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('relief-categories.index')->with('error', __("The relief category can't be deleted because it's related to another table."));
        }
    }
}
