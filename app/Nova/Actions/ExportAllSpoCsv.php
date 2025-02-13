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

        // Flatten the first model to determine all possible columns
        $headers = $this->flattenArray($filteredModels->first()->toArray(), '', '_');
        $csv->insertOne(array_keys($headers));

        // Insert the rows
        foreach ($filteredModels as $model) {
            $data = $this->flattenArray($model->toArray(), '', '_');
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
     * Flatten a nested array or JSON object.
     *
     * @param array $array
     * @param string $prefix
     * @param string $separator
     * @return array
     */
    private function flattenArray(array $array, string $prefix = '', string $separator = '_')
    {
        $flattened = [];

        foreach ($array as $key => $value) {
            $flattenedKey = $prefix . $key;

            if (is_array($value) || is_object($value)) {
                $flattened += $this->flattenArray((array)$value, $flattenedKey . $separator, $separator);
            } else {
                $flattened[$flattenedKey] = $value;
            }
        }

        return $flattened;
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
