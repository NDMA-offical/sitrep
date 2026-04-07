<?php

namespace App\Http\Controllers;

use App\Models\LockMonsoon;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function lockMonsoon()
    {
        // fetch all records (latest first)
        $lockmonsoon = LockMonsoon::orderBy('id', 'desc')->latest()->first();
        // dd($lockmonsoon);
        return view('setting.lockMonsoon', compact('lockmonsoon'));
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date'  => 'required|date',
        ]);

        LockMonsoon::create($validated);

        return back()->with('success', __('The Monsoon was Locked successfully.'));
    }
}
