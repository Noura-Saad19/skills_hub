@extends('admin.layout')

@section('main')

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.siteSettings')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.siteSettings')</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-10 offset-md-1 pb-3">
                        <p class="text-muted small">@lang('admin.settingsSectionsHint')</p>

                        {{-- one form per section: each button saves its own half and
                             sends only its own fields, so the other half is neither
                             validated nor written, and a file chosen in one section is
                             never carried by the other one's save --}}
                        <form method="post" action="{{ url('dashboard/settings/update') }}"
                              enctype="multipart/form-data" data-settings-form="identity">
                            @csrf
                            <input type="hidden" name="section" value="identity">

                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">@lang('admin.siteIdentity')</h3>
                                </div>
                                <div class="card-body">
                                    @include('admin.settings.partials.feedback', ['section' => 'identity'])

                                    <p class="text-muted small mb-4">@lang('admin.siteIdentityHint')</p>

                                    <div class="form-group">
                                        <label for="site-name">@lang('admin.siteName') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="site-name" name="name" required
                                               maxlength="100" value="{{ old('name', $siteName) }}">
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">@lang('admin.siteNameHint')</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="site-color">@lang('admin.primaryColor') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="settings-color">
                                            <input type="color" id="site-color" name="primary_color"
                                                   value="{{ old('primary_color', $siteColor) }}" required>
                                            <input type="text" class="form-control settings-color__text @error('primary_color') is-invalid @enderror" id="site-color-text"
                                                   value="{{ old('primary_color', $siteColor) }}" maxlength="7" spellcheck="false"
                                                   aria-label="@lang('admin.primaryColor')" data-color-text>
                                            <span class="settings-color__preview" data-color-preview>
                                                @lang('admin.colorPreview')
                                            </span>
                                        </div>
                                        @error('primary_color')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">@lang('admin.primaryColorHint')</small>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="site-logo">@lang('admin.siteLogo')</label>
                                                <div class="settings-mark">
                                                    <span class="settings-mark__box">
                                                        <img src="{{ $logoUrl }}" alt="" data-logo-preview>
                                                    </span>
                                                    <div class="settings-mark__fields">
                                                        <div class="custom-file">
                                                            <input type="file" class="custom-file-input @error('logo') is-invalid @enderror" id="site-logo"
                                                                   name="logo" accept=".png,.jpg,.jpeg,.webp,.svg">
                                                            <label class="custom-file-label" for="site-logo">@lang('admin.chooseFile')</label>
                                                        </div>
                                                        @error('logo')
                                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                                        @enderror
                                                        <small class="form-text text-muted">@lang('admin.siteLogoHint')</small>
                                                        @if($settings->logo)
                                                            <div class="form-check mt-2">
                                                                <input type="checkbox" class="form-check-input" id="remove-logo"
                                                                       name="remove_logo" value="1">
                                                                <label class="form-check-label" for="remove-logo">@lang('admin.removeLogo')</label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="site-favicon">@lang('admin.siteFavicon')</label>
                                                <div class="settings-mark">
                                                    <span class="settings-mark__box settings-mark__box--icon">
                                                        <img src="{{ $faviconUrl }}" alt="" data-favicon-preview>
                                                    </span>
                                                    <div class="settings-mark__fields">
                                                        <div class="custom-file">
                                                            <input type="file" class="custom-file-input @error('favicon') is-invalid @enderror" id="site-favicon"
                                                                   name="favicon" accept=".png,.jpg,.jpeg,.ico,.svg">
                                                            <label class="custom-file-label" for="site-favicon">@lang('admin.chooseFile')</label>
                                                        </div>
                                                        @error('favicon')
                                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                                        @enderror
                                                        <small class="form-text text-muted">@lang('admin.siteFaviconHint')</small>
                                                        @if($settings->favicon)
                                                            <div class="form-check mt-2">
                                                                <input type="checkbox" class="form-check-input" id="remove-favicon"
                                                                       name="remove_favicon" value="1">
                                                                <label class="form-check-label" for="remove-favicon">@lang('admin.removeFavicon')</label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-primary" data-settings-submit
                                            data-saving-label="@lang('admin.saving')">
                                        <span class="spinner-border spinner-border-sm mr-1 d-none" role="presentation"
                                              aria-hidden="true" data-settings-spinner></span>
                                        <span data-settings-submit-label>@lang('admin.save')</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <form method="post" action="{{ url('dashboard/settings/update') }}"
                              data-settings-form="contact">
                            @csrf
                            <input type="hidden" name="section" value="contact">

                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">@lang('admin.contactDetails')</h3>
                                </div>
                                <div class="card-body">
                                    @include('admin.settings.partials.feedback', ['section' => 'contact'])

                                    <p class="text-muted small mb-4">@lang('admin.contactDetailsHint')</p>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="site-email">@lang('admin.email')</label>
                                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="site-email" name="email"
                                                       value="{{ old('email', $settings->email) }}" maxlength="255">
                                                @error('email')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="site-phone">@lang('admin.phoneLabel')</label>
                                                <input type="text" class="form-control @error('phone') is-invalid @enderror" id="site-phone" name="phone"
                                                       value="{{ old('phone', $settings->phone) }}" maxlength="30">
                                                @error('phone')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="form-text text-muted">@lang('admin.phoneHint')</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        @foreach(['facebook' => 'Facebook', 'twitter' => 'Twitter', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'] as $field => $label)
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="site-{{ $field }}">{{ $label }}</label>
                                                    <input type="url" class="form-control @error($field) is-invalid @enderror" id="site-{{ $field }}" name="{{ $field }}"
                                                           value="{{ old($field, $settings->{$field}) }}" maxlength="255"
                                                           placeholder="https://">
                                                    @error($field)
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-primary" data-settings-submit
                                            data-saving-label="@lang('admin.saving')">
                                        <span class="spinner-border spinner-border-sm mr-1 d-none" role="presentation"
                                              aria-hidden="true" data-settings-spinner></span>
                                        <span data-settings-submit-label>@lang('admin.save')</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('styles')
    <style>
        /* the colour is picked and typed in one row, and the swatch beside it is
           the button a visitor will actually press, so the choice is seen before
           it is saved */
        .settings-color {
            display: flex;
            align-items: center;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .settings-color input[type="color"] {
            width: 3rem;
            height: 2.4rem;
            padding: 0;
            border: 1px solid #CED4DA;
            border-radius: .25rem;
            background: #FFF;
        }

        .settings-color__text {
            width: 8rem;
            font-family: monospace;
            text-transform: uppercase;
        }

        .settings-color__preview {
            display: inline-flex;
            align-items: center;
            padding: .45rem 1.1rem;
            border-radius: .25rem;
            color: #FFF;
            font-size: .875rem;
            background: var(--brand);
        }

        /* the two marks: the file the site shows now, and the field that replaces it */
        .settings-mark {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .settings-mark__box {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 auto;
            width: 8rem;
            height: 3.4rem;
            padding: .4rem;
            border: 1px solid #EBEBEB;
            border-radius: .25rem;
            background: #F7F8FA;
        }

        .settings-mark__box img {
            max-width: 100%;
            max-height: 100%;
        }

        .settings-mark__box--icon {
            width: 3.4rem;
        }

        .settings-mark__fields {
            flex: 1 1 auto;
            min-width: 0;
        }

        /* a save reports in its own section, above the fields it saved */
        .settings-feedback {
            font-size: .9375rem;
        }

        .settings-feedback ul {
            font-size: .875rem;
        }

        /* while the browser is sending this section, its own button says so */
        .btn[data-settings-submit][disabled] {
            opacity: .75;
        }
    </style>
@endsection

@section('scripts')
    <script>
        /* The colour and the two marks are shown as they will be, before saving. */
        (function () {
            'use strict';

            var picker = document.getElementById('site-color');
            var text = document.getElementById('site-color-text');
            var preview = document.querySelector('[data-color-preview]');

            function paint(value) {
                if (!/^#[0-9a-f]{6}$/i.test(value)) {
                    return;
                }

                if (preview) {
                    preview.style.background = value;
                }

                if (picker && picker.value !== value) {
                    picker.value = value;
                }

                if (text && text.value !== value) {
                    text.value = value;
                }
            }

            if (picker) {
                picker.addEventListener('input', function () {
                    paint(picker.value);
                });
            }

            if (text) {
                text.addEventListener('input', function () {
                    paint(text.value.trim());
                });
            }

            function showFile(input, image) {
                if (!input || !image || !input.files || !input.files[0]) {
                    return;
                }

                image.src = URL.createObjectURL(input.files[0]);
            }

            var logo = document.getElementById('site-logo');
            var favicon = document.getElementById('site-favicon');

            if (logo) {
                logo.addEventListener('change', function () {
                    showFile(logo, document.querySelector('[data-logo-preview]'));
                });
            }

            if (favicon) {
                favicon.addEventListener('change', function () {
                    showFile(favicon, document.querySelector('[data-favicon-preview]'));
                });
            }
        })();

        /* Each section sends itself. On the way out, that section's own button says
           it is saving and cannot be pressed twice; the other section's button is
           left alone, because it is not sending anything. Without JavaScript the
           form still submits, the page still comes back with the section's
           message, and nothing here is needed for a save to work. */
        (function () {
            'use strict';

            var forms = document.querySelectorAll('[data-settings-form]');

            Array.prototype.forEach.call(forms, function (form) {
                form.addEventListener('submit', function () {
                    if (form.getAttribute('data-submitting') === 'true') {
                        return;
                    }

                    form.setAttribute('data-submitting', 'true');
                    form.setAttribute('aria-busy', 'true');

                    var button = form.querySelector('[data-settings-submit]');

                    if (!button) {
                        return;
                    }

                    button.disabled = true;

                    var spinner = button.querySelector('[data-settings-spinner]');
                    var label = button.querySelector('[data-settings-submit-label]');

                    if (spinner) {
                        spinner.classList.remove('d-none');
                    }

                    if (label && button.getAttribute('data-saving-label')) {
                        label.textContent = button.getAttribute('data-saving-label');
                    }
                });
            });
        })();
    </script>
@endsection
