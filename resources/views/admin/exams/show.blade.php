@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">{{$exams->name('en')}}</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/exams")}}">@lang('admin.exams')</a> </li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/exams")}}">{{$exams->name('en')}}</a></li>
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
                    <div class="col-md-10 offset-md-1 pb-3">
                        <div class="card ">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.examDetails')</h3>
                            </div>

                            <div class="card-body table-responsive p-0">
                                <table class="table table-md">
                                    <tbody>
                                    <tr>
                                        <th>@lang('admin.nameEn')</th>
                                        <td>{{$exams->name('en')}}</td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.nameAr')</th>
                                        <td>{{$exams->name('ar')}}</td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.skill')</th>
                                        <td>{{$exams->skill->name('en')}}</td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.image')</th>
                                        <td>
                                            <img src="{{asset("uploads/$exams->img")}}" height="50px" alt="{{$exams->name()}}">
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.questionsNo')</th>
                                        <td>{{$exams->question_no}}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.difficulty')</th>
                                        <td>{{$exams->difficulty}}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.durationMins')</th>
                                        <td>{{$exams->duration_mins}}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.attemptsAllowed')</th>
                                        <td>{{$exams->attempts_allowed}}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.passingScore')</th>
                                        <td>{{$exams->passing_score}}%
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.active')</th>
                                        <td>
                                            @if($exams->active)
                                                <span class="badge bg-success">@lang('admin.yes')</span>
                                            @else
                                                <span class="badge bg-danger">@lang('admin.no')</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.descriptionEn')</th>
                                        <td>{{$exams->desc('en')}}</td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.descriptionAr')</th>
                                        <td>{{$exams->desc('ar')}}</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                        </div>
                        <a href="{{url("dashboard/exams/show-questions/$exams->id")}}" class="btn btn-sm btn-success">@lang('admin.showQuestions')</a>
                        <a href="{{url()->previous()}}" class="btn btn-sm btn-primary">@lang('admin.back')</a>
                    </div>

                </div>
                <!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

@endsection


