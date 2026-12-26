<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MyRegistrationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        return view('my.registrations', [
            'registrations' => $request->user()->registrations()->with('event')->latest()->get(),
        ]);
    }
}
