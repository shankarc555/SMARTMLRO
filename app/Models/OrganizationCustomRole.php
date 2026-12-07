<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationCustomRole extends Model
{
    protected $fillable = [
        'organization_id', 'role_key', 'name', 'description', 'permissions', 'created_by',
    ];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

}
