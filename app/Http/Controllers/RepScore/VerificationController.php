<?php

namespace App\Http\Controllers\RepScore;

use App\Http\Controllers\Controller;
use App\RepScore\Verification\VerificationFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerificationController extends Controller
{
    /**
     * Handle the incoming request. Minimal inputs are step_id and verifier_type.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\RepScore\Verification\VerificationFactory  $factory
     * @return \Illuminate\Http\JsonResponse
     */
    public function handle(Request $request, VerificationFactory $factory)
    {
        $this->validatePreviewMode($request);

        $verifierType = $request->input('verifier_type');
        $verifier = $factory->make($verifierType);

        $result = $verifier->verify(
            $request->input('step_id'),
            $request->all()
        );

        return response()->json($result->toArray());
    }

    private function validatePreviewMode(Request $request)
    {
        $referer = $request->headers->get('referer');

        if (str_contains($referer, 'preview')) {
            abort(403, 'Preview mode active. Data will not be saved.');
        }
    }
}
