@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.dashboard')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.dashboard')</li>
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <div class="content">
            <div class="container-fluid">

                <!-- small boxes -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3>{{$studentsCount}}</h3>
                                <p>@lang('admin.students')</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <a href="{{url('dashboard/students')}}" class="small-box-footer stretched-link">
                                @lang('admin.moreInfo') <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>{{$catsCount}}</h3>
                                <p>@lang('admin.categories')</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-list"></i>
                            </div>
                            <a href="{{url('dashboard/categories')}}" class="small-box-footer stretched-link">
                                @lang('admin.moreInfo') <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3>{{$skillsCount}}</h3>
                                <p>@lang('admin.skills')</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-brain"></i>
                            </div>
                            <a href="{{url('dashboard/skills')}}" class="small-box-footer stretched-link">
                                @lang('admin.moreInfo') <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3>{{$examsCount}}</h3>
                                <p>{{ __('admin.examsCard', ['active' => $activeExamsCount]) }}</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-clipboard"></i>
                            </div>
                            <a href="{{url('dashboard/exams')}}" class="small-box-footer stretched-link">
                                @lang('admin.moreInfo') <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3>{{$messagesCount}}</h3>
                                <p>@lang('admin.messages')</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <a href="{{url('dashboard/messages')}}" class="small-box-footer stretched-link">
                                @lang('admin.moreInfo') <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    @if(isset($adminsCount))
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-secondary">
                            <div class="inner">
                                <h3>{{$adminsCount}}</h3>
                                <p>@lang('admin.admins')</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-cog"></i>
                            </div>
                            <a href="{{url('dashboard/admins')}}" class="small-box-footer stretched-link">
                                @lang('admin.moreInfo') <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
                <!-- /.row -->

                <div class="row">
                    <!-- newest students -->
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.newestStudents')</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-striped">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('admin.name')</th>
                                        <th>@lang('admin.email')</th>
                                        <th>@lang('admin.joined')</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($newestStudents as $student)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{$student->name}}</td>
                                            <td>{{$student->email}}</td>
                                            <td>{{ \Carbon\Carbon::parse($student->created_at)->translatedFormat('d M, Y') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center">@lang('admin.noStudents')</td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- /.newest students -->

                    <!-- newest messages -->
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.newestMessages')</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-striped">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('admin.name')</th>
                                        <th>@lang('admin.subject')</th>
                                        <th>@lang('admin.date')</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($newestMessages as $message)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{$message->name}}</td>
                                            <td>{{$message->subject}}</td>
                                            <td>{{ \Carbon\Carbon::parse($message->created_at)->translatedFormat('d M, Y') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center">@lang('admin.noMessages')</td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- /.newest messages -->
                </div>
                <!-- /.row -->

                <div class="row">
                    <!-- latest attempts -->
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.latestExams')</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-striped">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('admin.student')</th>
                                        <th>@lang('admin.exam')</th>
                                        <th>@lang('admin.score')</th>
                                        <th>@lang('admin.timeMins')</th>
                                        <th>@lang('admin.submitted')</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($attempts as $attempt)
                                        <tr>
                                            <td>{{$loop->iteration}}</td>
                                            <td>{{ optional($attemptUsers->get($attempt->user_id))->name ?? '-' }}</td>
                                            <td>{{ optional($attemptExams->get($attempt->exam_id))->name() ?? '-' }}</td>
                                            <td>{{$attempt->score}}%</td>
                                            <td>{{$attempt->time_mins}}</td>
                                            <td>{{ \Carbon\Carbon::parse($attempt->updated_at)->translatedFormat('d M, Y H:i') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">@lang('admin.noSubmitted')</td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- /.latest attempts -->
                </div>
                <!-- /.row -->

            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

@endsection
