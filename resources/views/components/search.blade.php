{{--
    The one search control: a rounded field with the magnifier inside it on the
    side the text starts from, and a button beside it that sends the search. The
    sidebar filter and the two page searches all render this, so their height,
    radius and submit affordance cannot drift apart again.

    With no action the control filters in the browser instead of sending a
    request: that form opts out of the shared waiting state and the page's own
    script listens for its submit.
--}}
@props([
    'action' => null,
    'value' => '',
    'placeholder' => '',
    'label' => null,
    'name' => 'q',
    'formId' => 'search-form',
    'inputId' => 'search-input',
    'buttonId' => 'search-btn',
    'buttonLabel' => null,
    'busy' => true,
    'stacked' => false,
])

<form @if($action) method="get" action="{{ $action }}" @else data-busy="off" @endif
      id="{{ $formId }}" role="search"
      class="search-control{{ $stacked ? ' search-control--stacked' : '' }}">
    <div class="search-control__field">
        <i class="fa fa-search" aria-hidden="true"></i>
        <input class="input search-control__input" type="text" name="{{ $name }}" id="{{ $inputId }}"
               value="{{ $value }}" autocomplete="off"
               aria-label="{{ $label ?? $placeholder }}" placeholder="{{ $placeholder }}">
    </div>
    <button type="submit" class="main-button search-control__button" id="{{ $buttonId }}">
        <span class="search-label">{{ $buttonLabel ?? __('web.searchBtn') }}</span>
        @if($busy)
            <span class="search-busy"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> {{ __('web.searching') }}</span>
        @endif
    </button>
</form>
