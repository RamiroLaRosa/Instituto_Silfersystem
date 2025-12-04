<?php

// app/Models/Sistema.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sistema extends Model
{
    protected $table = 'sistemas';

    protected $fillable = [
        'nombre',
        'icono',   // guarda el valor de la clase FA (p.ej. "fa-solid fa-user")
        'link',
    ];
}
