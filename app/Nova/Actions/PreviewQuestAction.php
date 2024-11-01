<?php

namespace App\Nova\Actions;

use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Nova\Http\Requests\NovaRequest;

class PreviewQuestAction extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Preview Quest';

    // Onemogućava potvrdu akcije
    public $withoutConfirmation = true;

    // Postavljanje akcije kao inline
//    public $onlyOnIndex = true;

    /**
     * Perform the action on the given models.
     *
     * @param  \Laravel\Nova\Fields\ActionFields  $fields
     * @param  \Illuminate\Support\Collection  $models
     * @return mixed
     */
    public function handle(ActionFields $fields, \Illuminate\Support\Collection $models)
    {
        $quest = $models->first(); // Uzimamo samo prvi model za pregled

        return Action::openInNewTab(route('quests.preview', ['quest' => $quest->id]));
    }

    /**
     * Get the fields available on the action.
     *
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [];
    }
}
