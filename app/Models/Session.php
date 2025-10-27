<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    protected $fillable = [
        'user_id',
        'ip_address',
        'country',
        'city',
        'created_at',
        'updated_at'
    ];

    //Obtener el usuario y sus sessiones
    //Un usuario tendra muchas sesiones
    public function user():BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
