<?php

namespace App\Http\Controllers;

use App\Models\JobOpening;
use App\Support\CampusInfo;

class JobsController extends Controller
{
    public function index()
    {
        return view('public.jobs', [
            'campus' => CampusInfo::get(),
            'open' => JobOpening::visible()->whereDate('closes_on', '>=', now())->orderBy('closes_on')->get(),
            'closed' => JobOpening::visible()->whereDate('closes_on', '<', now())->latest('closes_on')->take(5)->get(),
        ]);
    }

    public function show(string $slug)
    {
        $o = JobOpening::visible()->where('slug', $slug)->firstOrFail();

        return view('public.job', ['campus' => CampusInfo::get(), 'o' => $o]);
    }
}
