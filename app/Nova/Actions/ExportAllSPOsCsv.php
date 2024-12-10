<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use League\Csv\Writer;
use SplTempFileObject;
use App\Jobs\DeleteExportedFile;
use App\Models\User;

class ExportAllSpoCsv extends Action
{
    use InteractsWithQueue, Queueable;

    /**
     * Perform the action on the given models.
     *
     * @param \Laravel\Nova\Fields\ActionFields $fields
     * @param \Illuminate\Support\Collection $models
     * @return mixed
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        // Filter models to only include those with SPO field set to true
        $filteredModels = $models->filter(function ($model) {
            return $model->profile['spo'] ?? false;
        });

        // If there are no models with SPO set to true, return an error
        if ($filteredModels->isEmpty()) {
            return Action::danger('No users with SPO set to true.');
        }

        // Create a CSV writer instance
        $csv = Writer::createFromFileObject(new SplTempFileObject());

        // Insert the headers
        $csv->insertOne(array_keys($filteredModels->first()->toArray()));

        // Insert the rows
        foreach ($filteredModels as $model) {
            $data = $model->toArray();

            // Convert JSON fields to strings
            foreach ($data as $key => $value) {
                if (is_array($value) || is_object($value)) {
                    $data[$key] = json_encode($value, JSON_UNESCAPED_UNICODE);
                }
            }

            $csv->insertOne($data);
        }

        $fileName = now()->format('Y-m-d_H-i-s') . '_spos_export.csv';
        // Create a file path
        $filePath = 'csv-exports/' . $fileName;

        // Store the CSV content to a file
        Storage::disk('public')->put($filePath, $csv->getContent());

        // Check if file exists
        if (!Storage::disk('public')->exists($filePath)) {
            return Action::danger('File could not be saved.');
        }

        // Dispatch a job to delete the file after a short delay
        DeleteExportedFile::dispatch($filePath)->delay(now()->addMinutes(1));

        // Return the download link
        return Action::download(Storage::url($filePath), $fileName);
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
