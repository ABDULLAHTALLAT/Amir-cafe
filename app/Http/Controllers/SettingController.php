<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name_ar' => 'required|string|max:80',
            'name_en' => 'required|string|max:80',
            'phone' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:200',
            'footer' => 'nullable|string|max:200',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'meta_description' => 'nullable|string|max:200',
            'prep_minutes' => 'sometimes|required|integer|min:1|max:180',
            'delivery_minutes' => 'sometimes|required|integer|min:1|max:180',
            'shop_lat' => 'nullable|numeric|between:-90,90',
            'shop_lng' => 'nullable|required_with:shop_lat|numeric|between:-180,180',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:2048',
        ]);
        unset($data['logo']);
        $data['shifts_enabled'] = $request->boolean('shifts_enabled') ? '1' : '0';
        $data['ordering_enabled'] = $request->boolean('ordering_enabled') ? '1' : '0';

        if ($file = $request->file('logo')) {
            $name = 'logo-'.Str::random(12).'.'.$file->guessExtension();
            $file->move(public_path('uploads'), $name);
            $data['logo'] = 'uploads/'.$name;
        }

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }

        return back()->with('ok', __('Saved successfully'));
    }
}
