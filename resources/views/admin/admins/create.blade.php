@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.addNewAdmins')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard/admins')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.admins')</li>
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
                        @include('admin.inc.errors')
                        <div class="card">
                            <form method="post" action="{{url('dashboard/admins/store')}}" enctype="multipart/form-data">
                                @csrf
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="admin-name">@lang('admin.name') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="admin-name" class="form-control" type="text" name="name"
                                                       value="{{ old('name') }}" required>

                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="admin-email">@lang('admin.email') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="admin-email" class="form-control" type="email" name="email"
                                                       value="{{ old('email') }}" required>

                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="admin-password">@lang('admin.password') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="admin-password" class="form-control" type="password" name="password" required>

                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="admin-password-confirmation">@lang('admin.confirmNewPassword') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="admin-password-confirmation" class="form-control" type="password" name="password_confirmation" required>

                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="admin-role">@lang('admin.role') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <select id="admin-role" class="custom-select form-control" name="role_id" required>
                                                    @foreach($roles as $role)
                                                        <option value="{{$role->id}}" @if((string) old('role_id') === (string) $role->id) selected @endif>{{$role->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                    </div>
                                    <div>
                                        <button type="submit" class="btn btn-success">@lang('admin.submit')</button>
                                        <a href="{{url()->previous()}}" class="btn btn-primary" data-busy-block>@lang('admin.back')</a>
                                    </div>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
