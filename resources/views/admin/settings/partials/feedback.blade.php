@php
    // which section the message on this page belongs to, if any: a save reports
    // its own section, so the message appears beside the button that was pressed
    // and the other section keeps the page as it was
    $savedSection = session('settings_saved_section');
    $failedSection = session('settings_error_section');
@endphp

@if($savedSection === $section)
    <div class="alert alert-success settings-feedback" role="status" data-settings-feedback>
        <i class="fas fa-check-circle mr-1" aria-hidden="true"></i>
        {{ session('settings_saved_message') ?? __('admin.settingsSaved') }}
    </div>
@elseif($failedSection === $section)
    <div class="alert alert-danger settings-feedback" role="alert" data-settings-feedback>
        <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>
        {{ __('admin.settingsSectionError') }}
        <ul class="mb-0 mt-1 pl-4">
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
