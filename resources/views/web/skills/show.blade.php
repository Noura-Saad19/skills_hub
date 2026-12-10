@extends('web.layout')

@section('title')
    {{__('web.skill')}} - {{ $skill->name() }}
@endsection

@section('styles')
    <style>
        .results-group-title {
            color: #374050;
            font-size: 18px;
            margin: 10px 0 20px;
        }

        .results-group-title span {
            color: #FF6700;
            font-size: 15px;
        }

        /* the label and the waiting label share one box, so the button does not
           change width while the request is on its way */
        .exam-search .main-button {
            flex: 0 0 auto;
            position: relative;
            min-width: 150px;
            padding: 8px 26px;
            text-align: center;
        }

        .exam-search .search-busy {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .exam-search .main-button.is-loading {
            opacity: .75;
            cursor: default;
        }

        .exam-search .main-button.is-loading .search-label {
            visibility: hidden;
        }

        .exam-search .main-button.is-loading .search-busy {
            display: flex;
        }

        @media (max-width: 480px) {
            .exam-search {
                display: block;
            }

            .exam-search .main-button {
                margin-top: 10px;
                width: 100%;
            }
        }

        /* many categories: the list scrolls inside the widget, the filter above it
           stays where it is */
        .category-list {
            max-height: 320px;
            overflow-y: auto;
        }

        .search-results-title {
            color: #374050;
            margin-bottom: 20px;
        }

        .search-results-title span {
            color: #FF6700;
        }

        .exam-skill {
            color: #798696;
            font-size: 13px;
            margin: -6px 0 12px;
        }

        .search-empty {
            padding: 40px 15px;
            text-align: center;
            color: #798696;
        }
    </style>
@endsection

@section('main')
    @php
        // safe on its own, before the controller that fills them is applied
        $search = $search ?? '';
        $exams = $exams ?? $skill->exams;
    @endphp

    <!-- Hero-area -->
    <div class="hero-area section">

        <!-- Backgound Image -->
        <div class="bg-image bg-parallax overlay"
             style="background-image:url({{asset('web/img/page-background.jpg')}})"></div>
        <!-- /Backgound Image -->

        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1 text-center">
                    <ul class="hero-area-tree">
                        <li><a href="{{url('/')}}">{{__('web.home')}}</a></li>
                        <li><a href="{{url("categories/show/{$skill->cat->id}")}}">{{$skill->cat->name()}}</a></li>
                        <li>{{$skill->name()}}</li>
                    </ul>
                    <h1 class="white-text">{{$skill->name()}}</h1>

                </div>
            </div>
        </div>

    </div>
    <!-- /Hero-area -->

    <!-- Blog -->
    <div id="blog" class="section">

        <!-- container -->
        <div class="container">

            <!-- row -->
            <div class="row">

                <!-- main blog -->
                <div id="main" class="col-md-12">

                    <!-- back to the category this skill belongs to -->
                    <div class="row">
                        <div class="col-md-12 mb-5">
                            <a class="main-button" href="{{url("categories/show/{$skill->cat->id}")}}">{{__('web.backToCategory')}}</a>
                        </div>
                    </div>

                    <!-- search the exams of this skill by name -->
                    <div class="row">
                        <div class="col-md-12 mb-5">
                            <x-search :action="url('skills/show/'.$skill->id)" :value="$search"
                                      :placeholder="__('web.searchSkillPlaceholder')"
                                      form-id="exam-search-form" input-id="exam-search-input"
                                      button-id="exam-search-btn" />
                        </div>
                    </div>

                    <p id="exam-search-error" class="search-error" role="status" aria-live="polite"
                       data-msg-failed="{{ __('web.searchFailed') }}"></p>

                    <div id="exam-results" aria-live="polite"
                         data-search-ajax data-search-form="exam-search-form"
                         data-search-input="exam-search-input"
                         data-search-button="exam-search-btn"
                         data-search-notice="exam-search-error">
                    @if($search !== '')
                        <h3 class="search-results-title">{{__('web.searchResults')}}: <span>{{$search}}</span></h3>
                    @endif

                    <!-- row -->
                    <div class="row">
                    @forelse($exams as $exam)
                        <!-- single exam -->
                            <div class="col-md-3">
                                <div class="single-blog">
                                    <div class="blog-img">
                                        <a href="{{url("exams/show/{$exam->id}")}}">
                                            <img src="{{asset("uploads/$exam->img")}}" alt="">
                                        </a>
                                    </div>
                                    <h4><a href="{{url("exams/show/{$exam->id}")}}">{{$exam->name()}}</a></h4>
                                    <div class="blog-meta">
                                        <span>{{ \Carbon\Carbon::parse($exam->created_at)->locale(app()->getLocale())->translatedFormat('d M, Y')  }}</span>
                                        <div class="pull-right">
                                            <span class="blog-meta-comments"><a href="#"><i class="fa fa-users"></i> {{$exam->users()->count()}}</a></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- /single exam -->
                        @empty
                            @if($search !== '')
                                <div class="col-md-12">
                                    <p class="search-empty">{{__('web.noSearchResultsExams')}}</p>
                                </div>
                            @endif
                        @endforelse

                    </div>
                    <!-- /row -->
                    </div>
                    <!-- /exam-results -->


                </div>
                <!-- /main blog -->

            </div>
            <!-- row -->

        </div>
        <!-- container -->

    </div>
    <!-- /Blog -->
@endsection

@section('scripts')
    <script src="{{asset('web/js/search-ajax.js')}}"></script>
@endsection
