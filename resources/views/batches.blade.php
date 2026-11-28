@extends('layouts.app')
@section('title', __('Bean bags'))
@section('content')
@php($grams = fn (int $g) => number_format($g).' '.__('unit.base.g'))
<div class="head"><h1>🛍️ {{ __('Follow each bag of beans') }}</h1></div>
<p class="muted">{{ __('Open a bag, sell as usual, then weigh what is left and close it. You get the real number of cups and the waste.') }}</p>
@if($beans->isNotEmpty())
<form class="card row" method="post" action="{{ route('batches.store') }}">
    @csrf
    <select name="ingredient_id" aria-label="{{ __('Coffee beans in stock') }}">@foreach($beans as $b)<option value="{{ $b->id }}">{{ $b->name }} — {{ $b->displayStock() }}</option>@endforeach</select>
    <input type="number" name="weight" min="0.05" max="100" step="0.001" value="{{ old('weight', 1) }}" required aria-label="{{ __('Bag weight in kg') }}">
    <span class="muted">{{ __('unit.g') }}</span>
    <button class="btn primary">{{ __('Open a bag') }}</button>
</form>
@endif
<div class="grid g2">
@foreach($open as ['batch' => $batch, 'progress' => $p])
    <div class="card">
        <h2>{{ $batch->ingredient->name }} <span class="badge">{{ __('Open') }}</span></h2>
        <p class="muted">{{ $batch->created_at->format('Y-m-d h:i A') }} · {{ $grams($batch->weight) }}</p>
        <div class="figures">
            <div><small>{{ __('Cups sold so far') }}</small><b>{{ $p['cups'] }}</b></div>
            <div><small>{{ __('Beans in those cups') }}</small><b>{{ $grams($p['sold_grams']) }}</b></div>
            <div><small>{{ __('Waste recorded') }}</small><b dir="ltr">{{ $grams($p['recorded_loss']) }}</b></div>
            <div><small>{{ __('Should be left in the bag') }}</small><b dir="ltr">{{ $grams($batch->weight - $p['sold_grams'] - $p['recorded_loss']) }}</b></div>
        </div>
        <table>@foreach($p['drinks'] as $d)<tr><td>{{ app()->getLocale() === 'ar' ? $d->name_ar : $d->name_en }}</td><td class="num">× {{ $d->qty }}</td><td class="num">{{ $grams((int) $d->grams) }}</td></tr>@endforeach</table>
        <form class="row" style="margin-top:12px" method="post" action="{{ route('batches.close', $batch) }}" onsubmit="return confirm(@js(__('Close this bag?')))">
            @csrf
            <input type="number" name="leftover" min="0" max="{{ $batch->weight }}" step="1" required placeholder="{{ __('Grams left in the bag') }}">
            <button class="btn danger">{{ __('Close bag') }}</button>
        </form>
    </div>
@endforeach
</div>
<div class="card" style="margin-top:16px">
    <h2>{{ __('Closed bags') }}</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>{{ __('Coffee beans in stock') }}</th><th>{{ __('Date') }}</th><th>{{ __('Grams used') }}</th><th>{{ __('Cups sold') }}</th><th>{{ __('Beans in those cups') }}</th><th>{{ __('Waste') }}</th><th>{{ __('Real cups per kg') }}</th></tr></thead>
        @forelse($closed as $b)
            <tr>
                <td>{{ $b->id }}</td><td>{{ $b->ingredient->name }}</td><td class="num">{{ $b->closed_at->format('Y-m-d') }}</td>
                <td class="num">{{ $grams($b->usedGrams()) }}</td><td class="num"><b>{{ $b->cups }}</b></td><td class="num">{{ $grams($b->sold_grams) }}</td>
                <td><span @class(['badge', 'bad' => $b->wasteGrams() !== 0])><bdi dir="ltr">{{ $grams($b->wasteGrams()) }}</bdi></span>@if($b->usedGrams() > 0 && $b->wasteGrams() > 0) <small class="muted">{{ round($b->wasteGrams() / $b->usedGrams() * 100, 1) }}%</small>@endif</td>
                <td class="num">{{ $b->cupsPerKilo() ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted center">{{ __('No closed bags yet') }}</td></tr>
        @endforelse
    </table></div>
    <p class="muted">{{ __('A negative waste means the cups used less than the recipes say. Check the grams in the recipes.') }}</p>
    @include('layouts.pager', ['page' => $closed])
</div>
@endsection
