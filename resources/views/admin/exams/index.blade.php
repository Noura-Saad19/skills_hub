@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.exams')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.exams')</li>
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
                                <h3 class="card-title">@lang('admin.allExams')</h3>
                                <div class="card-tools">

                                    <x-admin.search
                                        action="{{ url('dashboard/exams') }}"
                                        id="exam-search"
                                        :value="$search"
                                        :label="__('admin.searchExams')" />

                                    <a href="{{url('dashboard/exams/create')}}" class="btn btn-primary" >
                                        @lang('admin.addNew')
                                    </a>
                                </div>
                            </div>


                            <div class="card-body table-responsive p-0">
                                <table class="table table-hover text-nowrap">
                                    <thead>
                                    <tr>
                                        <th>@lang('admin.id')</th>
                                        <th>@lang('admin.nameEn')</th>
                                        <th>@lang('admin.nameAr')</th>
                                        <th>@lang('admin.image')</th>
                                        <th>@lang('admin.skill')</th>
                                        <th>@lang('admin.questionsNo')</th>
                                        <th>@lang('admin.active')</th>
                                        <th>@lang('admin.actions')</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($exams as $exam)
                                        <tr>
                                            <td>{{$exams->firstItem() + $loop->index}}</td>
                                            <td>{{$exam->name('en')}}</td>
                                            <td>{{$exam->name('ar')}}</td>
                                            <td>

                                                <img src="{{asset("uploads/$exam->img")}}" height="50px" alt="{{$exam->name()}}">
                                            </td>
                                            <td>{{$exam->skill->name('en')}}</td>
                                            <td>{{$exam->question_no}}</td>

                                            <td data-row-status data-label-yes="{{ __('admin.yes') }}" data-label-no="{{ __('admin.no') }}">
                                                @if($exam->active)
                                                    <span class="badge bg-success">@lang('admin.yes')</span>
                                                @else
                                                    <span class="badge bg-danger">@lang('admin.no')</span>
                                                @endif
                                            </td>

                                            <td>
                                                <a href="{{url("dashboard/exams/show/$exam->id")}}"
                                                   class="btn btn-sm btn-primary ">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{url("dashboard/exams/show-questions/$exam->id")}}"
                                                   class="btn btn-sm btn-success">
                                                    <i class="fas fa-question"></i>
                                                </a>
                                                <a href="{{url("dashboard/exams/edit/$exam->id")}}"
                                                        class="btn btn-sm btn-info ">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="post" action="{{url("dashboard/exams/delete/$exam->id")}}" style="display:inline-block" data-row-action="delete" data-confirm="{{ __('admin.confirmDelete') }}" data-msg-failed="{{ __('admin.actionFailed') }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                </form>
                                                <form method="post" action="{{url("dashboard/exams/toggle/$exam->id")}}" style="display:inline-block" data-row-action="toggle" data-msg-failed="{{ __('admin.actionFailed') }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-secondary">
                                                    <i class="fas fa-toggle-on"></i>
                                                </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                {{-- an empty list is two different things: no exams at
                                                     all, or a search that matched nothing --}}
                                                @if(!empty($search))
                                                    @lang('admin.noExamsMatch', ['term' => $search])
                                                @else
                                                    @lang('admin.noExams')
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>

                                <div class="my-4 d-flex justify-content-center">
                                    {{$exams->links()}}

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

{{--    --}}{{--    Create Category--}}
{{--    <div class="modal fade" id="modal-lg" style="display: none;" aria-hidden="true">--}}
{{--        <div class="modal-dialog modal-lg">--}}
{{--            <div class="modal-content">--}}
{{--                <div class="modal-header">--}}
{{--                    <h4 class="modal-title">Add New</h4>--}}
{{--                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">--}}
{{--                        <span aria-hidden="true">×</span>--}}
{{--                    </button>--}}
{{--                </div>--}}
{{--                <div class="modal-body my-3">--}}
{{--                    @include('admin.inc.errors')--}}

{{--                    <form id="add-form" method="post" enctype="multipart/form-data"--}}
{{--                          action="{{url('dashboard/skills/store')}}">--}}
{{--                        @csrf--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-6">--}}
{{--                                <div class="form-group">--}}
{{--                                    <label>Name (en)</label>--}}
{{--                                    <input type="text" name="name_en" class="form-control" id=""--}}
{{--                                           placeholder="Enter Name In English">--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                            <div class="col-6">--}}

{{--                                <div class="form-group">--}}
{{--                                    <label>Name (ar)</label>--}}
{{--                                    <input type="text" name="name_ar" class="form-control" id=""--}}
{{--                                           placeholder="Enter Name In Arabic">--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-6">--}}
{{--                                <div class="form-group">--}}
{{--                                    <label>Image</label>--}}
{{--                                    <div class="input-group">--}}
{{--                                        <div class="custom-file">--}}
{{--                                            <input type="file" name="img" class="custom-file-input">--}}
{{--                                            <label class="custom-file-label">Choose file</label>--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                            <div class="col-6">--}}

{{--                                <div class="form-group">--}}
{{--                                    <label>Category</label>--}}
{{--                                    <select class="custom-select form-control" name="cat_id">--}}
{{--                                        @foreach($cats as $cat)--}}
{{--                                            <option value="{{$cat->id}}">{{$cat->name('en')}}</option>--}}
{{--                                        @endforeach--}}

{{--                                    </select>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </form>--}}

{{--                </div>--}}
{{--                <div class="modal-footer justify-content-between">--}}
{{--                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>--}}
{{--                    <button type="submit" form="add-form" class="btn btn-primary">Submit</button>--}}
{{--                </div>--}}
{{--            </div>--}}

{{--        </div>--}}

{{--    </div>--}}
{{--    --}}{{--End of create Category--}}

{{--    --}}{{--Update Category--}}
{{--    <div class="modal fade" id="edit-modal" style="display: none;" aria-hidden="true">--}}
{{--        <div class="modal-dialog modal-lg">--}}
{{--            <div class="modal-content">--}}
{{--                <div class="modal-header">--}}
{{--                    <h4 class="modal-title">Edit</h4>--}}
{{--                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">--}}
{{--                        <span aria-hidden="true">×</span>--}}
{{--                    </button>--}}
{{--                </div>--}}
{{--                <div class="modal-body my-3">--}}
{{--                    @include('admin.inc.errors')--}}
{{--                    <form id="edit-form" method="post" action="{{url('dashboard/skills/update')}}"--}}
{{--                          enctype="multipart/form-data">--}}
{{--                        @csrf--}}
{{--                        <input type="hidden" name="id" id="edit-form-id">--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-6">--}}
{{--                                <div class="form-group">--}}
{{--                                    <label>Name (en)</label>--}}
{{--                                    <input type="text" name="name_en" class="form-control"--}}
{{--                                           placeholder="Enter Name In English" id="edit-form-name-en">--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                            <div class="col-6">--}}
{{--                                <div class="form-group">--}}
{{--                                    <label>Name (ar)</label>--}}
{{--                                    <input type="text" name="name_ar" class="form-control" id="edit-form-name-ar"--}}
{{--                                           placeholder="Enter Name In Arabic">--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                        </div>--}}
{{--                        <div class="row">--}}
{{--                            <div class="col-6">--}}
{{--                                <div class="form-group">--}}
{{--                                    <label>Image</label>--}}
{{--                                    <div class="input-group">--}}
{{--                                        <div class="custom-file">--}}
{{--                                            <input type="file" name="img" class="custom-file-input">--}}
{{--                                            <label class="custom-file-label">Choose file</label>--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                            <div class="col-6">--}}

{{--                                <div class="form-group">--}}
{{--                                    <label>Category</label>--}}
{{--                                    <select id="edit-form-cat-id" class="custom-select form-control" name="cat_id">--}}
{{--                                        @foreach($cats as $cat)--}}
{{--                                            <option value="{{$cat->id}}">{{$cat->name('en')}}</option>--}}
{{--                                        @endforeach--}}

{{--                                    </select>--}}
{{--                                </div>--}}

{{--                            </div>--}}
{{--                        </div>--}}
{{--                    </form>--}}

{{--                </div>--}}
{{--                <div class="modal-footer justify-content-between">--}}
{{--                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>--}}
{{--                    <button type="submit" form="edit-form" class="btn btn-primary">Submit</button>--}}
{{--                </div>--}}
{{--            </div>--}}

{{--        </div>--}}

{{--    </div>--}}
{{--    --}}{{--End of Update Category--}}

@endsection

{{--@section('scripts')--}}
{{--    <script>--}}
{{--        $('.edit-btn').click(function () {--}}
{{--            let id = $(this).attr('data-id');--}}
{{--            let nameEn = $(this).attr('data-name-en');--}}
{{--            let nameAr = $(this).attr('data-name-ar');--}}
{{--            let catId = $(this).attr('data-cat-id');--}}
{{--            // console.log(id,nameEn,nameAr);--}}
{{--            $('#edit-form-id').val(id);--}}
{{--            $('#edit-form-name-en').val(nameEn);--}}
{{--            $('#edit-form-name-ar').val(nameAr);--}}
{{--            $('#edit-form-cat-id').val(catId);--}}
{{--        })--}}
{{--    </script>--}}
{{--@endsection--}}
