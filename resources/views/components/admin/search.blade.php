{{-- One search box for a dashboard list that grows.
     It is a plain GET form, so the term sits in the address, the pager keeps it
     in its links, and the page can be reloaded or bookmarked without losing it. --}}
@props([
    'action',
    'value' => '',
    'label',
    'id',
])

<form method="get" action="{{ $action }}" class="form-inline admin-search" role="search">
    <label class="sr-only" for="{{ $id }}">{{ $label }}</label>
    <input type="search" class="form-control form-control-sm mr-2" id="{{ $id }}" name="q"
           value="{{ $value }}" placeholder="{{ $label }}">
    <button type="submit" class="btn btn-sm btn-default">@lang('admin.search')</button>
    @if($value !== '')
        <a href="{{ $action }}" class="btn btn-sm btn-link">@lang('admin.clearSearch')</a>
    @endif
</form>
