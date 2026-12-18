{{-- One search box for a dashboard list that grows.
     It is a plain GET form, so the term sits in the address, the pager keeps it
     in its links, and the page can be reloaded or bookmarked without losing it.

     The clear button is inside the field and goes back to the list's own address,
     which is the same request an empty search makes: every row again. A native
     search box draws its own cross, and that one only empties the text without
     asking the server for anything, which is why a list stayed filtered with an
     empty box. This one is ours and it reloads the list.

     The field and the button are the default size, the same as the card's other
     button, so the header reads as one row rather than three heights. --}}
@props([
    'action',
    'value' => '',
    'label',
    'id',
])

<form method="get" action="{{ $action }}" class="admin-search" role="search">
    <div class="admin-search__field">
        <i class="fas fa-search admin-search__icon" aria-hidden="true"></i>
        <label class="sr-only" for="{{ $id }}">{{ $label }}</label>
        <input type="text" class="form-control" id="{{ $id }}" name="q" autocomplete="off"
               value="{{ $value }}" placeholder="{{ $label }}">
        <a href="{{ $action }}" class="admin-search__clear" data-admin-search-clear
           @if((string) $value === '') hidden @endif
           aria-label="@lang('admin.clearSearch')" title="@lang('admin.clearSearch')">
            <i class="fas fa-times" aria-hidden="true"></i>
        </a>
    </div>
    <button type="submit" class="btn btn-default">@lang('admin.search')</button>
</form>
