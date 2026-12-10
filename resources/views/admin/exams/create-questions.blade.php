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
                                {{-- The fields post as arrays, so the browser numbers them from 0
                                     in DOM order while this loop counts from 1: row $i is old
                                     index $i - 1. Keeping the two in step is what puts each
                                     question's text and answer back on its own row. --}}
                                @for($i=1 ; $i <= $questions_no ; $i++)
                                    <h5>@lang('admin.question') {{$i}}</h5>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-{{$i}}-title">@lang('admin.title') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-{{$i}}-title" type="text" class="form-control" name="titles[]"
                                                       value="{{ old('titles.' . ($i - 1)) }}" required>
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-{{$i}}-right-ans">@lang('admin.rightAns') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-{{$i}}-right-ans" type="number" class="form-control" name="right_ans[]"
                                                       value="{{ old('right_ans.' . ($i - 1)) }}" required>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-{{$i}}-option-1">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-{{$i}}-option-1" type="text" class="form-control" name="options_1s[]"
                                                       value="{{ old('options_1s.' . ($i - 1)) }}" required>
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-{{$i}}-option-2">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-{{$i}}-option-2" type="text" class="form-control" name="options_2s[]"
                                                       value="{{ old('options_2s.' . ($i - 1)) }}" required>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-{{$i}}-option-3">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-{{$i}}-option-3" type="text" class="form-control" name="options_3s[]"
                                                       value="{{ old('options_3s.' . ($i - 1)) }}" required>
                                            </div>

                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="question-{{$i}}-option-4">@lang('admin.option') <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input id="question-{{$i}}-option-4" type="text" class="form-control" name="options_4s[]"
                                                       value="{{ old('options_4s.' . ($i - 1)) }}" required>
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
