@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.editQuestions')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a>@lang('admin.exams')</a></li>
                            <li class="breadcrumb-item active"><a>@lang('admin.editQuestions')</a></li>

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
                        <form method="post" action="{{url("dashboard/exams/update-questions/{$exam->id}/{$ques->id}")}}">
                            @csrf
                            <div class="card-body">

                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-title">@lang('admin.title') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-title" type="text" class="form-control" name="title"
                                                       value="{{ old('title', $ques->title) }}" required>
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-right-ans">@lang('admin.rightAns') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-right-ans" type="number" class="form-control" name="right_ans"
                                                       value="{{ old('right_ans', $ques->right_ans) }}" required>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-option-1">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-option-1" type="text" class="form-control" name="option_1"
                                                       value="{{ old('option_1', $ques->option_1) }}" required>
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-option-2">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-option-2" type="text" class="form-control" name="option_2"
                                                       value="{{ old('option_2', $ques->option_2) }}" required>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-option-3">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-option-3" type="text" class="form-control" name="option_3"
                                                       value="{{ old('option_3', $ques->option_3) }}" required>
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-option-4">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-option-4" type="text" class="form-control" name="option_4"
                                                       value="{{ old('option_4', $ques->option_4) }}" required>
                                            </div>
                                        </div>
                                    </div>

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
