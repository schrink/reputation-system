<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Service Settings
    |--------------------------------------------------------------------------
    |
    | These settings control the behavior of the AI service.
    |
    */
    'default_quest_type_id' => env('AI_DEFAULT_QUEST_TYPE_ID', 1),
    'max_quest_steps' => env('AI_MAX_QUEST_STEPS', 10),
    'max_quest_score' => env('AI_MAX_QUEST_SCORE', 1000),
]; 