@extends('admin.layout')

@section('main')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.categories')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.categories')</li>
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
                    <div class="col-12">
                        @include('admin.inc.messages')
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.allCategories')</h3>
                                <div class="card-tools">

                                    <x-admin.search
                                        action="{{ url('dashboard/categories') }}"
                                        id="cat-search"
                                        :value="$search"
                                        :label="__('admin.searchCategories')" />

                                    <button type="button" class="btn btn-default" data-toggle="modal"
                                            data-target="#modal-lg">
                                        @lang('admin.addNew')
                                    </button>
                                    {{--                                    <a href="#" class="btn btn-sm btn-primary ">Add New</a>--}}
                                </div>
                            </div>


                            <div class="card-body table-responsive p-0">
                                <table class="table table-hover text-nowrap">
                                    <thead>
                                    <tr>
                                        <th>@lang('admin.id')</th>
                                        <th>@lang('admin.nameEn')</th>
                                        <th>@lang('admin.nameAr')</th>
                                        <th>@lang('admin.active')</th>
                                        <th>@lang('admin.actions')</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($cats as $cat)
                                        <tr>
                                            <td>{{$cats->firstItem() + $loop->index}}</td>
                                            <td>{{$cat->name('en')}}</td>
                                            <td>{{$cat->name('ar')}}</td>
                                            <td data-row-status data-label-yes="{{ __('admin.yes') }}" data-label-no="{{ __('admin.no') }}">
                                                @if($cat->active)
                                                    <span class="badge bg-success">@lang('admin.yes')</span>
                                                @else
                                                    <span class="badge bg-danger">@lang('admin.no')</span>
                                                @endif
                                            </td>

                                            <td>
                                                <button type="button"
                                                        class="btn btn-sm btn-info edit-btn"
                                                        data-toggle="modal"
                                                        data-target="#edit-modal"
                                                        data-name-ar="{{$cat->name('ar')}}"
                                                        data-name-en="{{$cat->name('en')}}"
                                                        data-id="{{$cat->id}}">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="post" action="{{url("dashboard/categories/delete/$cat->id")}}" style="display:inline-block" data-row-action="delete" data-confirm="{{ __('admin.confirmDelete') }}" data-msg-failed="{{ __('admin.actionFailed') }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                </form>
                                                <form method="post" action="{{url("dashboard/categories/toggle/$cat->id")}}" style="display:inline-block" data-row-action="toggle" data-msg-failed="{{ __('admin.actionFailed') }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-secondary">
                                                    <i class="fas fa-toggle-on"></i>
                                                </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center">
                                                {{-- an empty list is two different things: no categories
                                                     at all, or a search that matched nothing --}}
                                                @if(!empty($search))
                                                    @lang('admin.noCategoriesMatch', ['term' => $search])
                                                @else
                                                    @lang('admin.noCategories')
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>

                                <div class="my-4 d-flex justify-content-center">
                                    {{$cats->links()}}

                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
    {{--    Create Category--}}
    <div class="modal fade" id="modal-lg" style="display: none;" aria-hidden="true" @if($errors->any() && !old('id')) data-open-on-load @endif>
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('admin.addNew')</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body my-3">
                    {{-- the banner goes in the dialog that opens with the form that
                         failed, and nowhere else: both dialogs are on the page, so an
                         include in each one showed the same sentence twice --}}
                    @if($errors->any() && !old('id'))
                        @include('admin.inc.errors')
                    @endif
                    <form id="add-form" method="post" action="{{url('dashboard/categories/store')}}">
                        @csrf
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="add-name-en">@lang('admin.nameEn') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="text" name="name_en" class="form-control" id="add-name-en"
                                           value="{{ old('id') ? '' : old('name_en') }}" placeholder="{{ __('admin.enterNameEn') }}" required>
                                </div>
                            </div>
                            <div class="col-6">

                                <div class="form-group">
                                    <label for="add-name-ar">@lang('admin.nameAr') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="text" name="name_ar" class="form-control" id="add-name-ar"
                                           value="{{ old('id') ? '' : old('name_ar') }}" placeholder="{{ __('admin.enterNameAr') }}" required>
                                </div>
                            </div>
                        </div>

                    </form>

                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('admin.close')</button>
                    <button type="submit" form="add-form" class="btn btn-success">@lang('admin.submit')</button>
                </div>
            </div>

        </div>

    </div>
    {{--End of create Category--}}

    {{--Update Category--}}
    <div class="modal fade" id="edit-modal" style="display: none;" aria-hidden="true"
         @if(old('id')) data-open-on-load @endif>
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('admin.edit')</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body my-3">
                    @if($errors->any() && old('id'))
                        @include('admin.inc.errors')
                    @endif
                    <form id="edit-form" method="post" action="{{url('dashboard/categories/update')}}">
                        @csrf
                        <input type="hidden" name="id" id="edit-form-id" value="{{ old('id') }}">
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="edit-form-name-en">@lang('admin.nameEn') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="text" name="name_en" class="form-control"
                                           value="{{ old('id') ? old('name_en') : '' }}"
                                           placeholder="{{ __('admin.enterNameEn') }}" id="edit-form-name-en" required>
                                </div>
                            </div>
                            <div class="col-6">

                                <div class="form-group">
                                    <label for="edit-form-name-ar">@lang('admin.nameAr') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="text" name="name_ar" class="form-control" id="edit-form-name-ar"
                                           value="{{ old('id') ? old('name_ar') : '' }}"
                                           placeholder="{{ __('admin.enterNameAr') }}" required>
                                </div>
                            </div>
                        </div>

                    </form>

                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">@lang('admin.close')</button>
                    <button type="submit" form="edit-form" class="btn btn-success">@lang('admin.submit')</button>
                </div>
            </div>

        </div>

    </div>
    {{--End of Update Category--}}

@endsection
