@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.editExam')</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.exams')</li>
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
                        <form method="post" action="{{url("dashboard/exams/update/$exam->id")}}" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="edit-name-en">@lang('admin.nameEn') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="edit-name-en" type="text" class="form-control" name="name_en"
                                                   value="{{ old('name_en', $exam->name('en')) }}" required>
                                        </div>

                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="edit-name-ar">@lang('admin.nameAr') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="edit-name-ar" type="text" class="form-control" name="name_ar"
                                                   value="{{ old('name_ar', $exam->name('ar')) }}" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="edit-form-cat-id">@lang('admin.skill') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <select data-searchable class="custom-select form-control" id="edit-form-cat-id"
                                                    name="skill_id" required>
                                                @foreach($skills as $skill)
                                                    <option value="{{$skill->id}}" @if((string) old('skill_id', $exam->skill_id) === (string) $skill->id)
                                                    selected @endif >
                                                        {{$skill->name('en')}}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                    </div>
                                    <div class="col-6">
                                        <x-image-input id="exam-img-input" label="{{ __('admin.image') }}"
                                                   saved="{{ $exam->img ? asset('uploads/'.$exam->img) : '' }}"
                                                   saved-name="{{ $exam->img }}" />
                                    </div>
                                </div>


                                <div class="row">


                                    <div class="col-3">
                                        <div class="form-group">
                                            <label for="edit-difficulty">@lang('admin.difficulty') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="edit-difficulty" type="number" class="form-control" name="difficulty"
                                                   value="{{ old('difficulty', $exam->difficulty) }}" required>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="form-group">
                                            <label for="edit-duration-mins">@lang('admin.durationMins') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="edit-duration-mins" type="number" class="form-control"
                                                   value="{{ old('duration_mins', $exam->duration_mins) }}" name="duration_mins" required>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="form-group">
                                            <label for="edit-attempts-allowed">@lang('admin.attemptsAllowed')</label>
                                            <input id="edit-attempts-allowed" type="number" class="form-control" name="attempts_allowed"
                                                   min="1" max="10" value="{{ old('attempts_allowed', $exam->attempts_allowed) }}" required>
                                            <small class="form-text text-muted">@lang('admin.attemptsAllowedHint')</small>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="form-group">
                                            <label for="edit-passing-score">@lang('admin.passingScore')</label>
                                            <input id="edit-passing-score" type="number" class="form-control" name="passing_score"
                                                   min="0" max="100" value="{{ old('passing_score', $exam->passing_score) }}" required>
                                            <small class="form-text text-muted">@lang('admin.passingScoreHint')</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <input type="hidden" name="lock_after_pass" value="0">
                                    <div class="form-check">
                                        <input id="edit-lock-after-pass" type="checkbox" class="form-check-input" name="lock_after_pass"
                                               value="1" aria-describedby="edit-lock-after-pass-hint" @checked(old('lock_after_pass', $exam->lock_after_pass))>
                                        <label for="edit-lock-after-pass" class="form-check-label">@lang('admin.lockAfterPass')</label>
                                    </div>
                                    <small id="edit-lock-after-pass-hint" class="form-text text-muted">@lang('admin.lockAfterPassHint')</small>
                                </div>
                                <div class="form-group">
                                    <label for="edit-desc-en">@lang('admin.descriptionEn') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="edit-desc-en" rows="5" class="form-control" name="desc_en" required>{{ old('desc_en', $exam->desc('en')) }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label for="edit-desc-ar">@lang('admin.descriptionAr') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="edit-desc-ar" rows="5" class="form-control" name="desc_ar" required>{{ old('desc_ar', $exam->desc('ar')) }}</textarea>
                                </div>

                                <div>
                                    <button type="submit" class="btn btn-success">@lang('admin.submit')</button>
                                    <a href="{{url()->previous()}}" class="btn btn-default" data-busy-block>@lang('admin.back')</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection


