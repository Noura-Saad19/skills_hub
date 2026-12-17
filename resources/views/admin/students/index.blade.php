@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.students')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/students")}}">@lang('admin.students')</a></li>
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
                                <h3 class="card-title">@lang('admin.allStudents')</h3>
                                <div class="card-tools">
                                    <x-admin.search
                                        action="{{ url('dashboard/students') }}"
                                        id="student-search"
                                        :value="$search"
                                        :label="__('admin.searchStudents')" />
                                </div>
                            </div>

                            <div class="card-body table-responsive p-0">
                                <table class="table table-md">
                                    <thead>
                                    <th>@lang('admin.id')</th>
                                    <th>@lang('admin.name')</th>
                                    <th>@lang('admin.email')</th>
                                    <th>@lang('admin.verified')</th>
                                    <th>@lang('admin.actions')</th>
                                    </thead>


                                    <tbody>
                                    @forelse($students as $student)
                                        <tr>
                                            <td>{{$students->firstItem() + $loop->index}}</td>
                                            <td>{{$student->name}}</td>
                                            <td>{{$student->email}}</td>
                                            <td>   @if($student->email_verified_at !==null)
                                                    <span class="badge bg-success">@lang('admin.yes')</span>
                                                @else
                                                    <span class="badge bg-danger">@lang('admin.no')</span>

                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{url("/dashboard/students/show-scores/{$student->id}")}}" class="btn btn-sm btn-success">
                                                    <i class="fas fa-percent"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center">@lang('admin.noStudents')</td>
                                        </tr>
                                    @endforelse
                                    </tbody>

                                </table>
                            </div>

                            <div class="card-footer clearfix">
                                {{ $students->links() }}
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


