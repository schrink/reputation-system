<?php

namespace Hal8\Badgebuilder;

use App\Models\BadgeElement;
use Laravel\Nova\Fields\Field;

class Badgebuilder extends Field
{
    public $component = 'badgebuilder';

    public function fillAttributeFromRequest($request, $requestAttribute, $model, $attribute)
    {
        $value = json_decode($request->input($requestAttribute), true);

        $model->{$attribute} = $value;
    }

    public function resolveForDisplay($resource, $attribute = null)
    {
        parent::resolveForDisplay($resource, $attribute);

        if ($this->value) {
            $background = BadgeElement::find($this->value['background_id']);
            $figure = BadgeElement::find($this->value['figure_id']);

            $this->value = json_encode([
                'background' => $background ? $background->url : null,
                'figure' => $figure ? $figure->url : null,
                'text' => $this->value['text'],
                'text_position' => $this->value['text_position'] ?? ['x' => 50, 'y' => 50],
                'figure_position' => $this->value['figure_position'] ?? 50,
                'figure_scale' => $this->value['figure_scale'] ?? 100,
                'text_color' => $this->value['text_color'] ?? '#FFFFFF',
                'text_glow_color' => $this->value['text_glow_color'] ?? '#FF0000',
                'text_glow_amount' => $this->value['text_glow_amount'] ?? 0,
                'text_scale' => $this->value['text_scale'] ?? 100,
            ]);
        }
    }
}
