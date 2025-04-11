<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;
use App\Models\ReputationScoreCategory;


Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('radar', function (User $user) {
    $category = null;
    
    if (isset($user->profile) && isset($user->profile['preferredRole'])) {
        $category = ReputationScoreCategory::where('id', $user->profile['preferredRole'])->first();
    }
    
    if (!$category) {
        $category = new \stdClass();
        $category->name = 'Recruit';
        $category->color = '#A1B3A0';
    }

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

// Public space chat channel
Broadcast::channel('space.chat.public', function ($user) {
    return [
        'id' => $user->id,
        'name' => $user->name,
        'avatar' => $user->profile->avatar ?? null,
        'followingsIds' => $user->followings->pluck('id')->toArray()
    ];
});

// Private space chat channel for direct messages
Broadcast::channel('space.chat.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
