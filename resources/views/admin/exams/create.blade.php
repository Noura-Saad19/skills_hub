@extends('admin.layout')

@section('main')

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.addNewExam')</h1>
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
                        <form method="post" action="{{url("dashboard/exams/store")}}" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="create-name-en">@lang('admin.nameEn') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="create-name-en" type="text" class="form-control" name="name_en"
                                                   value="{{ old('name_en') }}" required>
                                        </div>

                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="create-name-ar">@lang('admin.nameAr') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="create-name-ar" type="text" class="form-control" name="name_ar"
                                                   value="{{ old('name_ar') }}" required>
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
                                                <option value="{{$skill->id}}" @if((string) old('skill_id') === (string) $skill->id) selected @endif>{{$skill->name('en')}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                </div>
                                <div class="col-6">
                                    <x-image-input id="exam-img-input" label="{{ __('admin.image') }}" required />
                                </div>
                            </div>


                            <div class="row">
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="create-questions-no">@lang('admin.questionsNo') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="create-questions-no" type="number" class="form-control" name="questions_no"
                                               value="{{ old('questions_no') }}" required>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="create-difficulty">@lang('admin.difficulty') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="create-difficulty" type="number" class="form-control" name="difficulty"
                                               value="{{ old('difficulty') }}" required>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="create-duration-mins">@lang('admin.durationMins') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="create-duration-mins" type="number" class="form-control" name="duration_mins"
                                               value="{{ old('duration_mins') }}" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="create-attempts-allowed">@lang('admin.attemptsAllowed') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="create-attempts-allowed" type="number" class="form-control" name="attempts_allowed"
                                               min="1" max="10" value="{{ old('attempts_allowed', 1) }}" required>
                                        <small class="form-text text-muted">@lang('admin.attemptsAllowedHint')</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label for="create-passing-score">@lang('admin.passingScore') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="create-passing-score" type="number" class="form-control" name="passing_score"
                                               min="0" max="100" value="{{ old('passing_score', 60) }}" required>
                                        <small class="form-text text-muted">@lang('admin.passingScoreHint')</small>
                                    </div>
                                </div>
                            </div>
                                <div class="form-group">
                                    <input type="hidden" name="lock_after_pass" value="0">
                                    <div class="form-check">
                                        <input id="create-lock-after-pass" type="checkbox" class="form-check-input" name="lock_after_pass"
                                               value="1" aria-describedby="create-lock-after-pass-hint" @checked(old('lock_after_pass', true))>
                                        <label for="create-lock-after-pass" class="form-check-label">@lang('admin.lockAfterPass')</label>
                                    </div>
                                    <small id="create-lock-after-pass-hint" class="form-text text-muted">@lang('admin.lockAfterPassHint')</small>
                                </div>
                                <div class="form-group">
                                    <label for="create-desc-en">@lang('admin.descriptionEn') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="create-desc-en" rows="5" class="form-control" name="desc_en" required>{{ old('desc_en') }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label for="create-desc-ar">@lang('admin.descriptionAr') <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="create-desc-ar" rows="5" class="form-control" name="desc_ar" required>{{ old('desc_ar') }}</textarea>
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


