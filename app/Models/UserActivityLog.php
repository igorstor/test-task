<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class UserActivityLog extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'user_activity_logs';

    protected $fillable = [
        'user_id',
        'action',
        'created_at'
    ];
}
