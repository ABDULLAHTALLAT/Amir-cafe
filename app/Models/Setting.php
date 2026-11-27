<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const DEFAULTS = [
        'name_ar' => 'كافيه أمير',
        'name_en' => 'Amir Cafe',
        'phone' => '',
        'address' => '',
        'footer' => 'شكراً لزيارتكم - Thank you',
        'tax_rate' => '0',
        'logo' => 'img/logo.svg',
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['key', 'value'];

    public static function shop(): array
    {
        $shop = array_merge(self::DEFAULTS, self::query()->pluck('value', 'key')->map(fn ($v) => (string) $v)->all());
        $shop['name'] = app()->getLocale() === 'ar' ? $shop['name_ar'] : $shop['name_en'];

        return $shop;
    }
}
