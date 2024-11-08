<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\Models\RepSysFAQ;
use Illuminate\Http\Request;

class FAQController extends Controller
{
    public function index()
    {
        return RepSysFAQ::select('question', 'answer', 'sort_order')->orderBy('sort_order')->get();
    }
}
