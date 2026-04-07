<?php

namespace App\Http\Controllers;

use App\Models\Cause;
use App\Http\Requests\Causes\{StoreCauseRequest, UpdateCauseRequest};
use Illuminate\Contracts\View\View;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Http\{JsonResponse, RedirectResponse};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Carbon\Carbon;

class CauseController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            // 'auth',

            // TODO: uncomment this code if you are using spatie permission
            // new Middleware('permission:cause view', only: ['index', 'show']),
            // new Middleware('permission:cause create', only: ['create', 'store']),
            // new Middleware('permission:cause edit', only: ['edit', 'update']),
            // new Middleware('permission:cause delete', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            $causes = Cause::query();

            return DataTables::of($causes)
                ->addColumn('created_at', function($row){
                    return Carbon::parse($row->created_at)->format('d-m-Y');
                })
                ->addColumn('action', 'causes.include.action')
                ->toJson();
        }

        return view('causes.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('causes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCauseRequest $request): RedirectResponse
    {
        
        Cause::create($request->validated());

        return to_route('causes.index')->with('success', __('The cause was created successfully.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Cause $cause): View
    {
        return view('causes.show', compact('cause'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cause $cause): View
    {
        return view('causes.edit', compact('cause'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCauseRequest $request, Cause $cause): RedirectResponse
    {
        
        $cause->update($request->validated());

        return to_route('causes.index')->with('success', __('The cause was updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Cause $cause): RedirectResponse
    {
        try {
            $cause->delete();

            return to_route('causes.index')->with('success', __('The cause was deleted successfully.'));
        } catch (\Exception $e) {
            return to_route('causes.index')->with('error', __("The cause can't be deleted because it's related to another table."));
        }
    }
}
