<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Illuminate\Http\Request;
use App\Notifications\AppealResolved;

class ResolveAppeal extends Action
{
    use InteractsWithQueue, Queueable;

    public function authorizedToSee(Request $request)
    {
        return true;
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $model) {
            $proofs = $model->proofs;
            $proofs['appeal']['status'] = $fields->decision;
            $proofs['appeal']['admin_response'] = $fields->response;
            $proofs['appeal']['resolved_at'] = now();

            $model->update([
                'proofs' => $proofs,
                'status' => $fields->decision === 'approved' ? 'not_started' : 'rejected'
            ]);

            // Send notification to the user
            $model->user->notify(new AppealResolved(
                $model,
                $fields->decision === 'approved',
                $fields->response
            ));
        }

        return Action::message('Appeal(s) have been resolved!');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make('Decision')
                ->options([
                    'approved' => 'Approve Appeal',
                    'rejected' => 'Reject Appeal'
                ])
                ->rules('required'),

            Textarea::make('Response', 'response')
                ->help('This message will be shown to the user')
                ->rules('required'),
        ];
    }
}
