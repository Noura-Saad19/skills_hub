{{--
    The one search control: a rounded field with the magnifier inside it on the
    side the text starts from, and a button beside it that sends the search. The
    sidebar filter and the two page searches all render this, so their height,
    radius and submit affordance cannot drift apart again.

    Every control carries a clear button at the end of the field, shown only once
    there is something to clear. It does the same thing the search does with an
    empty box: a control that sends a request sends one that asks for everything
    again, and a control that filters in the browser simply empties itself. A
    search that found nothing is therefore one click from showing all of it.

    With no action the control filters in the browser instead of sending a
    request, so it carries no submit button: a button on something that filters
    as you type only suggests it has to be pressed.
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
    'submit' => true,
])

<form @if($action) method="get" action="{{ $action }}" @else data-busy="off" @endif
      id="{{ $formId }}" role="search"
      class="search-control{{ $stacked ? ' search-control--stacked' : '' }}{{ $submit ? '' : ' search-control--live' }}">
    <div class="search-control__field">
        <i class="fa fa-search" aria-hidden="true"></i>
        <input class="input search-control__input" type="text" name="{{ $name }}" id="{{ $inputId }}"
               value="{{ $value }}" autocomplete="off"
               aria-label="{{ $label ?? $placeholder }}" placeholder="{{ $placeholder }}">
        <button type="button" class="search-control__clear"@if((string) $value === '') hidden @endif
                aria-label="{{ __('web.clearSearch') }}" title="{{ __('web.clearSearch') }}">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
    </div>
    @if($submit)
        <button type="submit" class="main-button search-control__button" id="{{ $buttonId }}">
            <span class="search-label">{{ $buttonLabel ?? __('web.searchBtn') }}</span>
            @if($busy)
                <span class="search-busy"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> {{ __('web.searching') }}</span>
            @endif
        </button>
    @endif
</form>

@once
<script>
    /* The clear button of a search control. One listener on the page, so a
       control added later needs nothing else. */
    (function () {
        'use strict';

        function clearButtonOf(input) {
            var field = input.closest('.search-control__field');

            return field ? field.querySelector('.search-control__clear') : null;
        }

        document.addEventListener('input', function (event) {
            var input = event.target;

            if (!input.classList || !input.classList.contains('search-control__input')) {
                return;
            }

            var button = clearButtonOf(input);

            if (button) {
                button.hidden = input.value === '';
            }
        });

        document.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('.search-control__clear') : null;

            if (!button) {
                return;
            }

            var field = button.closest('.search-control__field');
            var input = field ? field.querySelector('.search-control__input') : null;

            if (!input) {
                return;
            }

            var form = input.form;

            input.value = '';
            button.hidden = true;
            input.dispatchEvent(new Event('input', {bubbles: true}));
            input.focus();

            // A control that sends its search sends it again with an empty box,
            // which is the request that asks for everything. A control that
            // filters as you type has no action and needs no request: the input
            // event above is what makes it filter again.
            if (form && form.getAttribute('action')) {
                if (form.requestSubmit) {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }
        });
    })();
</script>
@endonce
