<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One sheet of the Plan tab's Spreadsheet (a tab across its top): its name,
// and what's typed in each cell, e.g. ["A1" => "180+4"].
class Spreadsheet extends Model
{
    protected $fillable = ['account_id', 'name', 'position', 'cells'];

    protected $casts = [
        'cells' => 'array',
    ];
}
