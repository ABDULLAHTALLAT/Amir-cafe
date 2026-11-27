@extends('layouts.app')
@section('title', __('Products'))
@section('content')
<div class="head"><h1>{{ __('Products') }}</h1><a class="btn primary" href="{{ route('products.create') }}">+ {{ __('Add product') }}</a></div>
<form class="card row" method="get"><input name="q" value="{{ request('q') }}" placeholder="{{ __('Search') }}"><button class="btn">{{ __('Search') }}</button></form>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Category') }}</th><th>{{ __('Price') }}</th><th>{{ __('Cost') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        @foreach($products as $p)
            <tr>
                <td>{{ $p->icon }} <b>{{ $p->name }}</b></td><td>{{ $p->category->name }}</td>
                <td class="num">{{ App\Support\Money::format($p->price) }}</td><td class="num">{{ App\Support\Money::format($p->cost) }}</td>
                <td>{{ $p->track_stock ? $p->stock : '∞' }}</td>
                <td><span @class(['badge', 'bad' => ! $p->is_active])>{{ __($p->is_active ? 'Active' : 'Hidden') }}</span></td>
                <td><div class="row" style="flex-wrap:nowrap">
                    <a class="btn" href="{{ route('products.edit', $p) }}">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('products.destroy', $p) }}" onsubmit="return confirm(@js(__('Delete this product?')))">@csrf @method('delete')<button class="btn">{{ __('Delete') }}</button></form>
                </div></td>
            </tr>
        @endforeach
    </table></div>
    @include('layouts.pager', ['page' => $products])
</div>
<form class="card" method="post" action="{{ route('categories.store') }}">
    @csrf
    <h2>{{ __('Add category') }}</h2>
    <div class="row"><input name="name_ar" required placeholder="{{ __('Arabic name') }}"><input name="name_en" required placeholder="{{ __('English name') }}"><button class="btn primary">{{ __('Add') }}</button></div>
</form>
@endsection
