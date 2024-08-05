<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Documentation;

// TODO - not implemented anywhere, work in progress
class CheckDocsPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $pageRole = null): Response
    {
        // basically, if the user is a guest, check if the role is guest. If not, restrict from viewing.
        $slug =$request->route('slug');
        $page = Documentation::where('slug',$slug)->first();

        // check if user is authenticated
        // if page is for authenticated users, and they arent authenticated, redirect to login
        // if page is for authenticated users, and they are authenticated, check page role
        // confirm which page roles there are. Also, check which user roles there are
        // each page says: visible to: 'public, super-admin','admin','user',

        
        // if page missing, or user not authenticated, or authed user is guest but page is not for guests
        if (!$page || !Auth::check() || (Auth::user()->isGuest() && $page->role !== 'guest')) {
            return abort(403); // Redirect to home if the user is not an admin
        }
        return $next($request);

    }
}
