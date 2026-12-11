<?php

namespace App\Http\Controllers;

use App\Support\Portfolio;

/** The online CV: a print-friendly page built from the same data as the home page. */
class CvController extends Controller
{
    public function __invoke()
    {
        return view('cv', [
            'experiences' => Portfolio::experiences(),
            'skillGroups' => Portfolio::skillGroups(),
            'projects' => Portfolio::projects(),
            'cvUrl' => Portfolio::cvUrl(),
        ]);
    }
}
