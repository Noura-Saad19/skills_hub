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
                                            <select class="custom-select form-control" id="edit-form-cat-id"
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
                                        <div class="form-group">
                                            <label for="exam-img-input">@lang('admin.image')</label>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input" name="img" id="exam-img-input" accept="image/*">
                                                <label class="custom-file-label" for="exam-img-input"
                                                       data-default="@lang('admin.chooseFile')">@lang('admin.chooseFile')</label>
                                            </div>

                                            <div class="img-preview" id="exam-img-preview"
                                                 data-saved="{{ $exam->img ? asset("uploads/$exam->img") : '' }}"
                                                 data-saved-name="{{ $exam->img }}">
                                                <img src="" alt="" id="exam-img-thumb">
                                                <div class="img-preview-body">
                                                    <span class="img-preview-name" id="exam-img-name"></span>
                                                    <button type="button" class="btn btn-sm btn-link text-danger p-0"
                                                            id="exam-img-clear">@lang('admin.clearChoice')</button>
                                                </div>
                                            </div>
                                            <p class="text-danger small mt-2 mb-0" id="exam-img-error" hidden></p>
                                        </div>
                                    </div>
                                </div>


                                <div class="row">


                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="edit-difficulty">@lang('admin.difficulty') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="edit-difficulty" type="number" class="form-control" name="difficulty"
                                                   value="{{ old('difficulty', $exam->difficulty) }}" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="edit-duration-mins">@lang('admin.durationMins') <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="edit-duration-mins" type="number" class="form-control"
                                                   value="{{ old('duration_mins', $exam->duration_mins) }}" name="duration_mins" required>
                                        </div>
                                    </div>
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
                                    <a href="{{url()->previous()}}" class="btn btn-primary">@lang('admin.back')</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('styles')
    <style>
        /* the image field: a thumbnail of what she picked, before it is saved */
        .img-preview {
            display: none;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .img-preview.is-visible {
            display: flex;
        }

        .img-preview img {
            width: 96px;
            height: 64px;
            object-fit: cover;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            background: #f4f6f9;
            flex: 0 0 auto;
        }

        .img-preview-body {
            min-width: 0;
        }

        .img-preview-name {
            display: block;
            font-size: 13px;
            color: #6c757d;
            word-break: break-all;
        }
    </style>
@endsection

@section('scripts')
    <script>
        /* The image field: show the picked file straight away, without waiting for
           the save. Nothing here touches the upload itself: the input keeps its
           name, and the form still posts the same file. */
        (function () {
            var input = document.getElementById('exam-img-input');
            var wrap = document.getElementById('exam-img-preview');
            var thumb = document.getElementById('exam-img-thumb');
            var nameEl = document.getElementById('exam-img-name');
            var clearBtn = document.getElementById('exam-img-clear');
            var errorEl = document.getElementById('exam-img-error');

            if (!input || !wrap || !thumb || !nameEl) {
                return;
            }

            var savedSrc = wrap.getAttribute('data-saved') || '';
            var savedName = wrap.getAttribute('data-saved-name') || '';
            var objectUrl = null;
            var notAnImage = {!! json_encode(__('admin.notAnImage')) !!};

            function release() {
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
            }

            function show(src, name) {
                thumb.src = src;
                thumb.alt = name || '';
                nameEl.textContent = name || '';
                wrap.classList.add('is-visible');
            }

            function hide() {
                wrap.classList.remove('is-visible');
                thumb.removeAttribute('src');
                nameEl.textContent = '';
            }

            function say(text) {
                if (!errorEl) {
                    return;
                }

                errorEl.textContent = text || '';
                errorEl.hidden = !text;
            }

            function label() {
                return input.parentNode ? input.parentNode.querySelector('.custom-file-label') : null;
            }

            function backToSaved() {
                release();
                say('');
                input.value = '';

                var l = label();
                if (l) {
                    l.textContent = l.getAttribute('data-default') || l.textContent;
                }

                if (savedSrc) {
                    show(savedSrc, savedName);
                } else {
                    hide();
                }
            }

            input.addEventListener('change', function () {
                var file = input.files && input.files[0];

                say('');

                if (!file) {
                    backToSaved();
                    return;
                }

                // the field itself confirms the pick, the way the theme intends
                var l = label();
                if (l) {
                    l.textContent = file.name;
                }

                // a file that is not an image would only give a broken thumbnail
                if (file.type.indexOf('image/') !== 0) {
                    release();
                    if (savedSrc) {
                        show(savedSrc, savedName);
                    } else {
                        hide();
                    }
                    say(notAnImage);
                    return;
                }

                release();
                objectUrl = URL.createObjectURL(file);
                show(objectUrl, file.name);
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', backToSaved);
            }

            // on edit the saved image is already on the page
            if (savedSrc) {
                show(savedSrc, savedName);
            }
        })();
    </script>
@endsection
