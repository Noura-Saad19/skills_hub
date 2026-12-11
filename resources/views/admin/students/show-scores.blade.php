@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.showScoresOf') {{$students->name}}</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/students")}}">@lang('admin.students')</a></li>
                            <li class="breadcrumb-item active"><a>@lang('admin.showScoresOf') {{$students->name}}</a></li>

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
                                <h3 class="card-title">@lang('admin.allScores')</h3>
                            </div>

                            <div class="card-body table-responsive p-0">
                                <table class="table table-md">
                                    <thead>
                                    <th>@lang('admin.id')</th>
                                    <th>@lang('admin.exam')</th>
                                    <th>@lang('admin.score')</th>
                                    <th>@lang('admin.timeMins')</th>
                                    <th>@lang('admin.at')</th>
                                    <th>@lang('admin.status')</th>
                                    <th>@lang('admin.actions')</th>
                                    </thead>


                                    <tbody>
                                    @foreach($exams as $exam)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{$exam->name('en')}}</td>
                                            <td>{{$exam->pivot->score}}</td>
                                            <td>{{$exam->pivot->time_mins}}</td>
                                            <td>{{ \Carbon\Carbon::parse($exam->pivot->created_at)->translatedFormat('d M, Y H:i') }}</td>
                                            <td>{{$exam->pivot->status}}</td>
                                            <td>
                                                @if($exam->pivot->status == 'closed')
                                                <form method="post" action="{{url("/dashboard/students/open-exam/{$students->id}/{$exam->id}")}}" style="display:inline-block">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-lock-open"></i>
                                                </button>
                                                </form>
                                                @else
                                                    <form method="post" action="{{url("/dashboard/students/close-exam/{$students->id}/{$exam->id}")}}" style="display:inline-block">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-lock"></i>
                                                    </button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>

                                </table>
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

@endsection


