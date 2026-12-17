{{-- One image field, with the feedback the browser owes the person using it.

     A plain <input type="file"> says nothing after a pick: the control keeps its
     "choose file" text, so a file that was picked looks like one that was not.
     This component shows the chosen file's name, a thumbnail of it before it is
     saved, a way to clear the choice, and a polite status line that announces
     the change to a screen reader.

     The behaviour lives in public/js/image-input.js, which wires every
     [data-image-input] on the page, so the field works the same in the add and
     the edit dialog and on both dashboards. --}}
@props([
    'id',
    'name' => 'img',
    'label',
    'required' => false,
    'saved' => null,
    'savedName' => null,
])

@php
    $statusId = $id.'-status';
    $hintId = $id.'-hint';
    $errorId = $id.'-error';
@endphp

<div class="form-group image-input"
     data-image-input
     data-image-id="{{ $id }}"
     data-msg-chosen="{{ __('admin.fileChosen') }}"
     data-msg-cleared="{{ __('admin.fileCleared') }}"
     data-msg-not-image="{{ __('admin.notAnImage') }}"
     data-msg-too-big="{{ __('admin.imageTooBig') }}"
     data-max-bytes="{{ \App\Services\RasterUpload::MAX_KILOBYTES * 1024 }}">
    <label for="{{ $id }}">{{ $label }} @if($required)<span class="text-danger" aria-hidden="true">*</span>@endif</label>

    <div class="custom-file">
        <input type="file" class="custom-file-input" id="{{ $id }}" name="{{ $name }}" accept="image/*"
               @if($required) required @endif
               aria-describedby="{{ $hintId }} {{ $statusId }} {{ $errorId }}">
        <label class="custom-file-label" for="{{ $id }}"
               data-default="{{ __('admin.chooseFile') }}">{{ __('admin.chooseFile') }}</label>
    </div>

    <div class="img-preview @if($saved) is-visible @endif" id="{{ $id }}-preview">
        <img src="{{ $saved }}" alt="{{ $saved ? __('admin.currentImage') : '' }}" id="{{ $id }}-thumb">
        <div class="img-preview-body">
            <span class="img-preview-name" id="{{ $id }}-name">{{ $savedName }}</span>
            <button type="button" class="btn btn-sm btn-link text-danger p-0" data-image-clear
                    aria-describedby="{{ $statusId }}">{{ __('admin.clearChoice') }}</button>
        </div>
    </div>

    {{-- the limit is enforced by the server, so the field says it before a file
         is picked rather than after one is refused --}}
    <p class="small text-muted mt-2 mb-0" id="{{ $hintId }}">
        {{ __('admin.imageHint', ['size' => \App\Services\RasterUpload::MAX_KILOBYTES / 1024]) }}
    </p>
    <p class="small text-muted mb-0" id="{{ $statusId }}" role="status" aria-live="polite"></p>
    {{-- the refusal is announced when it appears, so the sentence is not also
         repeated in the status line above --}}
    <p class="text-danger small mt-1 mb-0" id="{{ $errorId }}" role="alert" hidden></p>
</div>
