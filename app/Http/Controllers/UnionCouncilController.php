<?php

namespace App\Http\Controllers;

use App\Models\UnionCouncil;
use App\Http\Requests\UnionCouncils\{StoreUnionCouncilRequest, UpdateUnionCouncilRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};

class UnionCouncilController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:union council view', only: ['index', 'show']),
            // new Middleware('permission:union council create', only: ['create', 'store']),
            // new Middleware('permission:union council edit', only: ['edit', 'update']),
            // new Middleware('permission:union council delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $unionCouncils = UnionCouncil::with(['tehsil:id,name']);

            return DataTables::of($unionCouncils)
                ->addColumn('tehsil', function ($row) {
                    return $row?->tehsil?->name ?? '';
                })
                ->addColumn('created_at', function ($row){
                    return $row->created_at->format('d-m-Y');
                })
                ->addColumn('action', 'union-councils.include.action')
                ->toJson();
        }

        return view('union-councils.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('union-councils.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUnionCouncilRequest $request): RedirectResponse
    {
        
        UnionCouncil::create($request->validated());

        return to_route('union-councils.index')->with('success', __('The union council was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(UnionCouncil $unionCouncil): View
    {
        $unionCouncil->load(['tehsil:id,name']);

		return view('union-councils.show', compact('unionCouncil'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(UnionCouncil $unionCouncil): View
    {
        $unionCouncil->load(['tehsil:id,name']);

		return view('union-councils.edit', compact('unionCouncil'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUnionCouncilRequest $request, UnionCouncil $unionCouncil): RedirectResponse
    {
        
        $unionCouncil->update($request->validated());

        return to_route('union-councils.index')->with('success', __('The union council was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(UnionCouncil $unionCouncil): RedirectResponse
    {
        try {
            $unionCouncil->delete();

            return to_route('union-councils.index')->with('success', __('The union council was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('union-councils.index')->with('error', __("The union council can't be deleted because it's related to another table."));
        }
    }
}
