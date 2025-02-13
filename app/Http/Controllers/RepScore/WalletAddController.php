<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WalletAddController extends Controller
{
     public function sign()
    {
        return view('wallet-sign');
    }
}
