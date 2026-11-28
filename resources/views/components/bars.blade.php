{{-- Bar chart. $rows: list of ['label' => string, 'total' => piasters]. --}}
@props(['rows'])
@php($max = max(1, collect($rows)->max('total')))
<div class="table-wrap"><div class="bars dense">
    @foreach($rows as $row)
        <div title="{{ $row['label'] }}: {{ App\Support\Money::format($row['total']) }}">
            <span class="num">{{ $row['total'] ? number_format($row['total'] / 100) : '' }}</span>
            <i style="height:{{ round($row['total'] / $max * 75) }}%"></i><span>{{ $row['label'] }}</span>
        </div>
    @endforeach
</div></div>
