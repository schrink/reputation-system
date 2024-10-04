<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class RepScoreController extends Controller
{
    public function index()
    {
          return Inertia::render('RepScore/HomePage', [
            'title' => 'Reputation Score',
        ]);
    }

    public function afns()
    {
        return Inertia::render('RepScore/Afns', [
            'title' => 'Register Name Service',
        ]);
    }
}
