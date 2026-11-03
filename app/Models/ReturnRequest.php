<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnRequest extends Model
{
    public const STATUSES = ['new' => 'New', 'in_review' => 'In review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Completed'];

    public const REASONS = [
        'Wrong size or fit',
        'Received a different item',
        'Damaged or defective',
        'Colour not as expected',
        'Other',
    ];

    protected $guarded = ['id'];
}
