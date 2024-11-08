<?php

namespace App\Models;

use Spatie\EloquentSortable\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Outl1ne\NovaSortable\Traits\HasSortableRows;
use Spatie\EloquentSortable\SortableTrait;

class RepSysFAQ extends Model implements Sortable
{
    use HasFactory;
    use SortableTrait;

    protected $table = 'repsys_faq';

    public $sortable = [
        'order_column_name' => 'sort_order',
        'sort_when_creating' => true,
    ];

    protected $fillable = [
        'question',
        'answer',
    ];
}
