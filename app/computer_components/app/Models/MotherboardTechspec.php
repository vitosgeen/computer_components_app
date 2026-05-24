<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MotherboardTechspec extends Model
{
    const TYPE_CPU = 'cpu';

    const TYPE_CPU_SOCKET = 'CPU Socket';

    const TYPE_CHIPSET = 'Chipset';

    const TYPE_FORM_FACTOR = 'Form Factor';

    const TYPE_MEMORY = 'Memory';

    const TYPE_TECHSPEC = 'Techspec';

    /** @use HasFactory<\Database\Factories\MotherboardTechspecFactory> */
    use HasFactory;
}
