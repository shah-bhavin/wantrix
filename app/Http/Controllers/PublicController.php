<?php

namespace App\Http\Controllers;

use App\Models\Plan;

class PublicController extends Controller
{
    /** The public home page with pricing. Logged-in users go straight to their own area. */
    public function landing()
    {
        if (auth()->check()) {
            return redirect(auth()->user()->type->home());
        }
        return view('public.landing', ['plans' => Plan::where('is_active', true)->where('price_paise', '>', 0)->orderBy('sort_order')->get()]);
    }
}
