<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Outl1ne\NovaSortable\Traits\HasSortableRows;

class RepSysFAQ extends Model
{
    use HasFactory;
    use HasSortableRows;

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
