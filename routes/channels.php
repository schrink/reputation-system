<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;
use App\Models\ReputationScoreCategory;


Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('radar', function (User $user) {
    $category = ReputationScoreCategory::where('id', $user->profile['preferredRole'])->first();
    $followers = $user->followers;
   
    return [
        'id' => $user->id, 
        'name' => $user->name, 
        'category' => $category->name,
        'categoryColor' => $category->color,
        'scores' => $user->getReputationScores(),
        'totalScore' => array_sum($user->getReputationScores()) / count($user->getReputationScores()),
        'followingsIds' => $followers->pluck('id')->toArray()
    ];
});
