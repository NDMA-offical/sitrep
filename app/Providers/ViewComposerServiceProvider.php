<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class ViewComposerServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        View::composer(['users.create', 'users.edit'], function ($view) {
            return $view->with(
                'roles',
                Role::select('id', 'name')->get()
            );
        });
  

		View::composer(['districts.create', 'districts.edit'], function ($view) {
            return $view->with(
                'provinces',
                \App\Models\Province::select('id', 'name')->get()
            );
        });

		View::composer(['sitreps.create', 'sitreps.edit'], function ($view) {
            return $view->with(
                'provinces',
                \App\Models\Province::select('id', 'name')->get()
            );
        });

        View::composer(['sitreps.create', 'sitreps.edit'], function ($view) {
            return $view->with(
                'districts',
                \App\Models\District::select('id', 'name')->get()
            );
        });
        View::composer(['sitreps.create', 'sitreps.edit'], function ($view) {
            return $view->with(
                'roads',
                \App\Models\Road::select('id', 'name')->get()
            );
        });
        View::composer(['sitreps.create', 'sitreps.edit'], function ($view) {
            return $view->with(
                'bridges',
                \App\Models\Bridge::select('id', 'name')->get()
            );
        });
        View::composer(['sitreps.create', 'sitreps.edit'], function ($view) {
            return $view->with(
                'floodReliefActivities',
                \App\Models\FloodReliefActivity::select('id', 'name')->get()
            );
        });

        View::composer(['flood-relief-activities.create', 'flood-relief-activities.edit'], function ($view) {
            return $view->with(
                'ReliefCategory',
                \App\Models\ReliefCategory::select('id', 'name')->get()
            );
        });

 

		View::composer(['union-councils.create', 'union-councils.edit'], function ($view) {
            return $view->with(
                'tehsils',
                \App\Models\Tehsil::select('id', 'name')->get()
            );
        });

        // View::composer(['union-councils.create', 'union-councils.edit'], function ($view) {
        //     return $view->with(
        //         'districts',
        //         \App\Models\District::select('id', 'province_id')->get()
        //     );
        // });

		View::composer(['tehsils.create', 'tehsils.edit'], function ($view) {
            return $view->with(
                'districts',
                \App\Models\District::select('id', 'name')->get()
            );
        });

	}
}