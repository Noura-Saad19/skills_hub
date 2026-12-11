@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">{{$exams->name('en')}} @lang('admin.questions')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/exams")}}">@lang('admin.exams')</a> </li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/exams/show/$exams->id")}}">{{$exams->name('en')}}</a></li>
                            <li class="breadcrumb-item active">@lang('admin.questions')</li>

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
                    <div class="col-md-12  pb-3">
                        <div class="card ">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.examQuestions')</h3>
                            </div>

                            <div class="card-body table-responsive p-0">
                                <table class="table table-hover text-nowrap">
                                    <thead>
                                    <tr>
                                        <th>@lang('admin.id')</th>
                                        <th>@lang('admin.title')</th>
                                        <th>@lang('admin.options')</th>
                                        <th>@lang('admin.rightAns')</th>
                                        <th>@lang('admin.actions')</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($exams->questions as $ques)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{$ques->title}}</td>
                                            <td>
                                                {{$ques->option_1}} | <br>
                                                {{$ques->option_2}} | <br>
                                                {{$ques->option_3}} | <br>
                                                {{$ques->option_4}} <br>
                                            </td>
                                            <td> {{$ques->right_ans}} </td>
                                            <td>

                                                <a href="{{url("dashboard/exams/edit-questions/$exams->id/$ques->id")}}"
                                                   class="btn btn-sm btn-info ">
                                                    <i class="fas fa-edit"></i>
                                                </a>

                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <a href="{{url()->previous()}}" class="btn btn-sm btn-primary">@lang('admin.back')</a>
                        <a href="{{url("dashboard/exams")}}" class="btn btn-sm btn-primary">@lang('admin.backToAllExams')</a>
                    </div>
                </div>
                <!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

@endsection


