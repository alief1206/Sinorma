<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Dtsen extends Model
{
    protected $table = 'DTSEN';
    public $timestamps = false;

    protected $guarded = [];

    /**
     * Resolusi nama tabel yang adaptif (case-sensitive di Linux vs Windows)
     */
    public static function getTableName(): string
    {
        static $tableName = null;
        if ($tableName === null) {
            $tableName = Schema::hasTable('DTSEN') ? 'DTSEN' : 'dtsen';
        }
        return $tableName;
    }
}
