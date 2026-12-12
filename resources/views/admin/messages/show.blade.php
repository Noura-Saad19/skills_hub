@extends('admin.layout')
@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.message')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url('dashboard/messages')}}">@lang('admin.messages')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.showMessage')</li>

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
                                <h3 class="card-title">@lang('admin.message')</h3>

                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-md">

                                    <tbody>
                                    <tr>
                                        <th>@lang('admin.name')</th>
                                        <td>{{$messages->name}}</td>
                                    </tr>

                                    <tr>
                                        <th>@lang('admin.email')</th>
                                        <td>{{$messages->email}}</td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.subject')</th>
                                        <td>{{$messages->subject ?? "..." }}</td>
                                    </tr>
                                    <tr>
                                        <th>@lang('admin.body')</th>
                                        <td dir="auto">{{$messages->body}}</td>
                                    </tr>

                                    </tbody>

                                </table>

                            </div>

                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.replyThread')</h3>
                                @if($messages->isAnswered())
                                    <span class="badge badge-success float-right"
                                          data-answered-message="{{ $messages->id }}">@lang('admin.replied')</span>
                                @endif
                            </div>
                            <div class="card-body">
                                <div class="mb-3" data-thread-entry="message">
                                    <div class="text-muted small">
                                        {{ $messages->name }} &middot;
                                        {{ $messages->created_at->translatedFormat('d M, Y H:i') }}
                                    </div>
                                    <p class="mb-0" dir="auto">{{ $messages->body }}</p>
                                </div>
                                @forelse($messages->replies as $reply)
                                    <div class="mb-3" data-thread-entry="reply" data-reply-id="{{ $reply->id }}">
                                        <div class="text-muted small">
                                            {{ optional($reply->author)->name ?? __('admin.replyAuthorUnknown') }} &middot;
                                            {{ $reply->created_at->translatedFormat('d M, Y H:i') }}
                                        </div>
                                        <p class="mb-0" dir="auto">{{ $reply->body }}</p>
                                    </div>
                                @empty
                                    <p class="text-muted mb-0">@lang('admin.noReplies')</p>
                                @endforelse
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.sendResponse')</h3>
                            </div>
                            <form method="post" action="{{url("dashboard/messages/response/$messages->id")}}"
                                  enctype="multipart/form-data">
                                @csrf
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="reply-title">@lang('admin.title') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="reply-title" class="form-control" type="text" name="title"
                                               value="{{ old('title') }}" required>

                                    </div>
                                    <div class="form-group">
                                        <label for="reply-body">@lang('admin.body') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <textarea id="reply-body" class="form-control" rows="5" name="body" required>{{ old('body') }}</textarea>
                                    </div>

                                    <div>
                                        <button type="submit" class="btn btn-success">@lang('admin.submit')</button>
                                        <a href="{{url()->previous()}}" class="btn btn-primary" data-busy-block>@lang('admin.back')</a>
                                    </div>
                                </div>
                            </form>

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


