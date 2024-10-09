<?php

namespace App\Http\Controllers;

use App\Models\BadgeElement;
use Illuminate\Http\Request;

class BadgeElementController extends Controller
{
    public function getBadgeElements()
    {
        $backgrounds = BadgeElement::where('type', 'background')
            ->get(['id', 'name', 'file_path', 'type']);

        $figures = BadgeElement::where('type', 'figure')
            ->get(['id', 'name', 'file_path', 'type']);

        // The 'url' attribute will be appended automatically via the accessor

        return response()->json([
            'backgrounds' => $backgrounds,
            'figures' => $figures,
        ]);
    }
}
