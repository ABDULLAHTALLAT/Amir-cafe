<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const DEFAULT_LOGO = 'img/logo.png';

    public const DEFAULTS = [
        'name_ar' => 'أورورا',
        'name_en' => 'AURORA',
        'phone' => '',
        'address' => '',
        'footer' => 'شكراً لزيارتكم - Thank you',
        'tax_rate' => '0',
        'logo' => self::DEFAULT_LOGO,
        'meta_description' => 'منيو أورورا: قهوة تركي وإسبريسو، مشروبات ساخنة وساقعة، عصائر فريش وحلويات. AURORA café menu.',
        'menu_url' => '',
        'shifts_enabled' => '0',
        'ordering_enabled' => '1',
        'prep_minutes' => '15',
        'delivery_minutes' => '25',
        'shop_lat' => '',
        'shop_lng' => '',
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

        // The old default logo files no longer exist.
        if (in_array($shop['logo'], ['img/logo.svg', 'img/logo.jpg'], true)) {
            $shop['logo'] = self::DEFAULT_LOGO;
        }
        $isDefault = $shop['logo'] === self::DEFAULT_LOGO;
        // The default logo has no background. The white version is for dark screens, the dark one for white pages.
        $shop['mark'] = $isDefault ? 'img/logo-mark.png' : $shop['logo'];
        $shop['mark_dark'] = $isDefault ? 'img/logo-mark-dark.png' : $shop['logo'];
        $shop['logo_dark'] = $isDefault ? 'img/logo-dark.png' : $shop['logo'];
        // Thermal printers need black on white.
        $shop['print_logo'] = $isDefault ? 'img/logo-print.png' : $shop['logo'];

        return $shop;
    }
}
