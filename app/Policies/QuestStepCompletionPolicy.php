<?php

namespace App\Policies;

use App\Models\QuestStepCompletion;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestStepCompletionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return true;
    }

    public function view(User $user, QuestStepCompletion $questStepCompletion)
    {
        return true;
    }

    public function create(User $user)
    {
        return true;
    }

    public function update(User $user, QuestStepCompletion $questStepCompletion)
    {
        return true;
    }

    public function delete(User $user, QuestStepCompletion $questStepCompletion)
    {
        return true;
    }

    public function restore(User $user, QuestStepCompletion $questStepCompletion)
    {
        return true;
    }

    public function forceDelete(User $user, QuestStepCompletion $questStepCompletion)
    {
        return true;
    }
} 