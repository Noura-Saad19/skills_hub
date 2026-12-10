@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.addNewExamStep2')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a>@lang('admin.exams')</a></li>
                            <li class="breadcrumb-item active"><a>@lang('admin.addNewStep2')</a></li>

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
                        <form method="post" action="{{url("dashboard/exams/store-questions/{$exam_id}")}}">
                            @csrf
                            <div class="card-body">
                                @for($i=1 ; $i <= $questions_no ; $i++)
                                    <h5>@lang('admin.question') {{$i}}</h5>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>@lang('admin.title')</label>
                                                <input type="text" class="form-control" name="titles[]">
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>@lang('admin.rightAns')</label>
                                                <input type="number" class="form-control" name="right_ans[]" >
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>@lang('admin.option')</label>
                                                <input type="text" class="form-control" name="options_1s[]">
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>@lang('admin.option')</label>
                                                <input type="text" class="form-control" name="options_2s[]">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>@lang('admin.option')</label>
                                                <input type="text" class="form-control" name="options_3s[]">
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label>@lang('admin.option')</label>
                                                <input type="text" class="form-control" name="options_4s[]">
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                @endfor

                                <div>
                                    <button type="submit" class="btn btn-success">@lang('admin.submit')</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
