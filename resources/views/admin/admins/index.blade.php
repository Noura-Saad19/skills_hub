@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.admins')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url("dashboard/admins")}}">@lang('admin.admins')</a></li>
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
                                <h3 class="card-title">@lang('admin.allAdmins')</h3>
                                <div class="card-tools">

                                    <x-admin.search
                                        action="{{ url('dashboard/admins') }}"
                                        id="admin-search"
                                        :value="$search"
                                        :label="__('admin.searchAdmins')" />

                                    <a href="{{url('dashboard/admins/create')}}" class="btn btn-default">
                                        @lang('admin.addNew')
                                    </a>
                                </div>

                            </div>

                            <div class="card-body table-responsive p-0">
                                <table class="table table-md">
                                    <thead>
                                    <th>@lang('admin.id')</th>
                                    <th>@lang('admin.name')</th>
                                    <th>@lang('admin.email')</th>
                                    <th>@lang('admin.role')</th>
                                    <th>@lang('admin.verified')</th>
                                    <th>@lang('admin.actions')</th>
                                    </thead>


                                    <tbody>
                                    @forelse($admins as $admin)
                                        <tr>
                                            <td>{{$admins->firstItem() + $loop->index}}</td>
                                            <td>{{$admin->name}}</td>
                                            <td>{{$admin->email}}</td>
                                            <td>{{ trans()->has('admin.roles.' . optional($admin->role)->name) ? __('admin.roles.' . optional($admin->role)->name) : optional($admin->role)->name }}</td>
                                            <td>   @if($admin->email_verified_at !==null)
                                                    <span class="badge bg-success">@lang('admin.yes')</span>
                                                @else
                                                    <span class="badge bg-danger">@lang('admin.no')</span>

                                                @endif
                                            </td>
                                            <td>
                                                @if($admin->role->name == 'admin')
                                                    <form method="post" action="{{url("/dashboard/admins/promote/{$admin->id}")}}" style="display:inline-block">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="fas fa-level-up-alt"></i>
                                                    </button>
                                                </form>

                                                @else
                                                    <form method="post" action="{{url("/dashboard/admins/demote/{$admin->id}")}}" style="display:inline-block">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-level-down-alt"></i>
                                                    </button>
                                                </form>
                                                @endif
                                                <form method="post" action="{{url("/dashboard/admins/delete/{$admin->id}")}}" style="display:inline-block">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">
                                                {{-- an empty list is two different things: no admins
                                                     at all, or a search that matched nothing --}}
                                                @if(!empty($search))
                                                    @lang('admin.noAdminsMatch', ['term' => $search])
                                                @else
                                                    @lang('admin.noAdmins')
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>

                                </table>
                            </div>

                            <div class="card-footer clearfix">
                                {{ $admins->links() }}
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


