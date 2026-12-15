<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonProfilePhoto extends Model
{
    protected $primaryKey = 'person_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'person_id',
        'contents',
        'mime_type',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
