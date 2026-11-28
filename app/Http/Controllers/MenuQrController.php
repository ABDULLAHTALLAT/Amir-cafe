<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class MenuQrController extends Controller
{
    public function edit()
    {
        $url = Setting::shop()['menu_url'] ?: route('menu');
        $host = (string) parse_url($url, PHP_URL_HOST);

        return view('menu.qr', [
            'url' => $url,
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
