@extends('admin.layout')

@section('styles')
    <style>
        /* show / hide toggle inside the password fields */
        .password-field {
            position: relative;
        }

        .password-field .form-control {
            padding-right: 2.6rem;
        }

        .password-field .password-toggle {
            position: absolute;
            top: 50%;
            right: .5rem;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #6c757d;
            padding: 0 .35rem;
            line-height: 1;
            cursor: pointer;
        }

        .password-field .password-toggle:focus {
            outline: none;
            color: #FF6700;
        }

        [dir="rtl"] .password-field .form-control {
            padding-right: .75rem;
            padding-left: 2.6rem;
        }

        [dir="rtl"] .password-field .password-toggle {
            right: auto;
            left: .5rem;
        }
    </style>
@endsection

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.myProfile')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.profile')</li>
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12 pb-3">
                        @include('admin.inc.messages')
                        @include('admin.inc.errors')
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <form method="post" action="{{url('dashboard/profile/update-info')}}">
                                @csrf
                                <div class="card-header">
                                    <h3 class="card-title">@lang('admin.accountInfo')</h3>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="profile_name">@lang('admin.name') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input class="form-control" type="text" id="profile_name" name="name"
                                               value="{{ old('name', $admin->name) }}" autocomplete="name" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="profile_email">@lang('admin.email') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input class="form-control" type="email" id="profile_email" name="email"
                                               value="{{ old('email', $admin->email) }}" autocomplete="email" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="profile_role">@lang('admin.role')</label>
                                        <input class="form-control" type="text" id="profile_role"
                                               value="{{ trans()->has('admin.roles.' . optional($admin->role)->name) ? __('admin.roles.' . optional($admin->role)->name) : optional($admin->role)->name }}"
                                               disabled>
                                    </div>
                                    <button type="submit" class="btn btn-success">@lang('admin.saveChanges')</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <form method="post" action="{{url('dashboard/profile/update-password')}}">
                                @csrf
                                <div class="card-header">
                                    <h3 class="card-title">@lang('admin.changePassword')</h3>
                                </div>
                                <div class="card-body">
                                    @if(!empty($needsCurrentPassword))
                                        {{-- a session older than the recheck window has to confirm the current password --}}
                                        <div class="form-group">
                                            <label for="current_password">@lang('admin.currentPassword') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <div class="password-field">
                                                <input class="form-control" type="password" id="current_password"
                                                       name="current_password" autocomplete="new-password" required>
                                                <button type="button" class="password-toggle"
                                                        data-target="current_password"
                                                        data-show-label="@lang('admin.showPassword')"
                                                        data-hide-label="@lang('admin.hidePassword')"
                                                        aria-label="@lang('admin.showPassword')" aria-pressed="false"
                                                        title="@lang('admin.showPassword')">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="form-group">
                                        <label for="new_password">@lang('admin.newPassword') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="password-field">
                                            <input class="form-control" type="password" id="new_password"
                                                   name="password" autocomplete="new-password" required>
                                            <button type="button" class="password-toggle"
                                                    data-target="new_password"
                                                    data-show-label="@lang('admin.showPassword')"
                                                    data-hide-label="@lang('admin.hidePassword')"
                                                    aria-label="@lang('admin.showPassword')" aria-pressed="false"
                                                    title="@lang('admin.showPassword')">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password">@lang('admin.confirmNewPassword') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <div class="password-field">
                                            <input class="form-control" type="password" id="confirm_password"
                                                   name="password_confirmation" autocomplete="new-password" required>
                                            <button type="button" class="password-toggle"
                                                    data-target="confirm_password"
                                                    data-show-label="@lang('admin.showPassword')"
                                                    data-hide-label="@lang('admin.hidePassword')"
                                                    aria-label="@lang('admin.showPassword')" aria-pressed="false"
                                                    title="@lang('admin.showPassword')">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-success">@lang('admin.changePassword')</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- the API tokens this account holds. A token is a password
                         that never changes, so there has to be one control that
                         cuts all of them off from here --}}
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title m-0">@lang('admin.apiTokens')</h3>
                            </div>
                            <div class="card-body">
                                <p class="mb-3">
                                    <strong>{{ trans_choice('admin.apiTokensCount', $tokenCount, ['count' => $tokenCount]) }}</strong>
                                    @lang('admin.apiTokensHint')
                                </p>
                                <form method="post" action="{{url('profile/tokens/revoke')}}"
                                      onsubmit="return confirm(@json(__('admin.apiTokensConfirm')))">
                                    @csrf
                                    <button type="submit" class="btn btn-danger">@lang('admin.apiTokensRevoke')</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



@endsection

@section('scripts')
    <script>
        // Chrome can still fill a password field from the saved login; start empty
        document.querySelectorAll('.password-field input').forEach(function (input) {
            var touched = false;
            input.addEventListener('input', function () {
                touched = true;
            });

            var clear = function () {
                if (!touched) {
                    input.value = '';
                }
            };

            clear();
            setTimeout(clear, 400);
        });

        document.querySelectorAll('.password-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-target'));
                var icon = button.querySelector('i');
                var revealed = input.type === 'password';

                input.type = revealed ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !revealed);
                icon.classList.toggle('fa-eye-slash', revealed);

                var label = revealed ? button.getAttribute('data-hide-label') : button.getAttribute('data-show-label');
                button.setAttribute('aria-label', label);
                button.setAttribute('title', label);
                button.setAttribute('aria-pressed', revealed ? 'true' : 'false');
            });
        });
    </script>
@endsection
