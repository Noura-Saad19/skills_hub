@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.messages')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.messages')</li>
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
                        @include('admin.inc.messages')
                        <div class="card ">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.allMessages')</h3>

                                <div class="card-tools">
                                    <x-admin.search
                                        action="{{ url('dashboard/messages') }}"
                                        id="message-search"
                                        :value="$search"
                                        :label="__('admin.searchMessages')" />
                                </div>
                            </div>

                            <div class="card-body table-responsive p-0">
                                <table class="table table-md">
                                    <thead>
                                    <th>@lang('admin.id')</th>
                                    <th>@lang('admin.name')</th>
                                    <th>@lang('admin.email')</th>
                                    <th>@lang('admin.subject')</th>
                                    <th>@lang('admin.actions')</th>
                                    </thead>


                                    <tbody>
                                    @forelse($messages as $message)
                                        <tr>
                                            <td>{{$messages->firstItem() + $loop->index}}</td>
                                            <td>
                                                @if($message->isUnread())
                                                    <span class="badge badge-info" data-unread-message="{{ $message->id }}">@lang('admin.newMessage')</span>
                                                @endif
                                                {{$message->name}}
                                            </td>
                                            <td>{{$message->email}}</td>
                                            <td>
                                                {{$message->subject ?? "..." }}
                                                @if($message->isAnswered())
                                                    <span class="badge badge-success"
                                                          data-answered-message="{{ $message->id }}">@lang('admin.replied')</span>
                                                @endif
                                            </td>
                                            <td>

                                                <a href="{{url("/dashboard/messages/show/{$message->id}")}}"
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center">@lang('admin.noMessages')</td>
                                        </tr>
                                    @endforelse
                                    </tbody>

                                </table>

                                <div class="d-flex my-3 justify-content-center">
                                    {{$messages->links()}}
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

@endsection


