<?php

namespace App\Models;

use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestStep extends Model implements HasMedia, Sortable
{
    use HasFactory, InteractsWithMedia;
    use SortableTrait;

    protected $fillable = ['name', 'description', 'script_path', 'quest_id', 'media_embed', 'validation_type', 'script_params'];

    protected $casts = ['script_params' => 'array'];

    public $sortable = [
        'order_column_name' => 'sort_order',
        'sort_when_creating' => true,
        'sort_on_has_many' => true,
    ];

    public static function boot()
    {
        parent::boot();

        static::saving(function ($questStep) {
            // Access script parameters and iterate through each quiz layout
            foreach ($questStep->script_params as $layout) {
                if ($layout['layout'] === 'quiz') {
                    foreach ($layout['attributes']['questions'] as $question) {
                        $answers = $question['attributes']['answers'];

                        // Ensure exactly 4 answers
                        if (count($answers) !== 4) {
                            throw new \Exception("Each question must have exactly 4 answers.");
                        }

                        // Ensure only one answer is marked as correct
                        $correctAnswers = array_filter($answers, function ($answer) {
                            return $answer['attributes']['is_correct'] ?? false;
                        });

                        if (count($correctAnswers) !== 1) {
                            throw new \Exception("Each question must have exactly one correct answer.");
                        }
                    }
                }
            }
        });
    }

    public function quest()
    {
        return $this->belongsTo(Quest::class);
    }

    public function userCompletions()
    {
        return $this->hasMany(QuestStepCompletion::class);
    }

    public function stepCompletions()
    {
        return $this->hasMany(QuestStepCompletion::class);
    }
}
