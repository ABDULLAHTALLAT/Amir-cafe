@props(['label', 'value', 'hint' => null])
<div class="card stat"><small>{{ $label }}</small><b>{{ $value }}</b>@if($hint)<small>{{ $hint }}</small>@endif{{ $slot }}</div>
