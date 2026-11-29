<?php

namespace App\Models;

use Database\Factories\AuthenticityCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuthenticityCode extends Model
{
    /** @use HasFactory<AuthenticityCodeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'batch'];

    protected function casts(): array
    {
        return [
            'scans' => 'integer',
            'first_scanned_at' => 'datetime',
            'last_scanned_at' => 'datetime',
        ];
    }
}
