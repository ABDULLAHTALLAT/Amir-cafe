<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class MenuQrController extends Controller
{
    public function edit(Request $request)
    {
        $table = $request->validate(['table' => 'nullable|alpha_num|max:10'])['table'] ?? null;
        $url = Setting::shop()['menu_url'] ?: route('menu');
        $base = $url;
        // A table card opens the menu with the table number already filled in.
        if ($table !== null) {
            $url .= (str_contains($url, '?') ? '&' : '?').'table='.$table;
        }
        $host = (string) parse_url($url, PHP_URL_HOST);

        return view('menu.qr', [
            'url' => $url,
            'base' => $base,
            'table' => $table,
            // A phone cannot open an address that means "this computer".
            'isLocal' => in_array($host, ['127.0.0.1', 'localhost', '0.0.0.0', '[::1]'], true),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['menu_url' => 'nullable|url:http,https|max:300']);
        Setting::updateOrCreate(['key' => 'menu_url'], ['value' => $data['menu_url'] ?? '']);

        return back()->with('ok', __('Saved successfully'));
    }
}
