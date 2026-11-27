@if($page->hasPages())
<div class="pager">
    @if($page->previousPageUrl())<a class="btn" href="{{ $page->previousPageUrl() }}">{{ __('Previous') }}</a>@endif
    <span class="num">{{ $page->currentPage() }} / {{ $page->lastPage() }}</span>
    @if($page->nextPageUrl())<a class="btn" href="{{ $page->nextPageUrl() }}">{{ __('Next') }}</a>@endif
</div>
@endif
