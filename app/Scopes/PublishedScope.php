<?php
namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class PublishedScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        // Check if user is authenticated and is a superadmin
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            // Superadmins can see all quests including drafts
            return;
        }
        
        // Regular users can only see published quests
        $builder->where('status', '!=', 'draft');
    }
}
