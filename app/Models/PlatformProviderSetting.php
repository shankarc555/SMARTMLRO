<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformProviderSetting extends Model
{
    protected $table = 'platform_provider_settings';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'screening_provider',
        'screening_external_data_approved',
        'screening_api_key_mode',
        'screening_api_key_ciphertext',
        'screening_match_threshold',
        'screening_match_limit',
        'screening_terms_reference',
        'screening_terms_version',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'screening_external_data_approved' => 'boolean',
            'screening_match_threshold' => 'float',
            'screening_match_limit' => 'integer',
        ];
    }
}
