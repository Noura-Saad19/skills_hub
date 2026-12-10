@extends('web.layout')

@section('title')
    {{__('web.skill')}} - {{ $skill->name() }}
@endsection

@section('styles')
    <style>
        /* the exam search: one line on desktop, stacked on a phone */
        .exam-search {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* the magnifier sits inside the box, on the side the text starts from */
        .exam-search .search-box {
            position: relative;
            flex: 1 1 auto;
        }

        .exam-search .search-box .input {
            width: 100%;
        }

        .exam-search .search-box .fa {
            position: absolute;
            top: 50%;
            margin-top: -8px;
            font-size: 16px;
            color: #798696;
            pointer-events: none;
        }

        [dir="rtl"] .exam-search .search-box .input {
            padding-right: 42px;
        }

        [dir="rtl"] .exam-search .search-box .fa {
            right: 16px;
        }

        [dir="ltr"] .exam-search .search-box .input {
            padding-left: 42px;
        }

        [dir="ltr"] .exam-search .search-box .fa {
            left: 16px;
        }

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
                            <form class="exam-search" id="exam-search-form" role="search" method="get"
                                  action="{{url("skills/show/{$skill->id}")}}">
                                <div class="search-box">
                                    <i class="fa fa-search" aria-hidden="true"></i>
                                    <input class="input" type="text" name="q" id="exam-search-input"
                                           value="{{$search}}" autocomplete="off"
                                           placeholder="{{__('web.searchSkillPlaceholder')}}">
                                </div>
                                <button type="submit" class="main-button" id="exam-search-btn">
                                    <span class="search-label">{{__('web.searchBtn')}}</span>
                                    <span class="search-busy"><i class="fa fa-spinner fa-spin"
                                                                 aria-hidden="true"></i> {{__('web.searching')}}</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div id="exam-results" aria-live="polite">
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
                                    <p class="search-empty">{{__('web.noSearchResults')}}</p>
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
    <script>
        /* Search as you type: the page is fetched again with ?q= and only the
           results block is swapped in, so the cards come from the same Blade
           markup the server renders. The address bar keeps up, so a result can
           be shared or reloaded. Enter and the button run the same path, and the
           button waits, disabled, until the newest request lands. Without fetch
           the form still submits the old way. */
        (function () {
            var form = document.getElementById('exam-search-form');
            var input = document.getElementById('exam-search-input');
            var results = document.getElementById('exam-results');
            var button = document.getElementById('exam-search-btn');

            if (!form || !input || !results || !window.fetch || !window.DOMParser) {
                return;
            }

            var action = form.getAttribute('action');
            var timer = null;
            var controller = null;
            var seq = 0;                     // numbers the requests, so only the newest ends the wait
            var shown = input.value.trim();  // the query whose results are on screen
            var pending = null;              // the query on its way, if any

            function busy(on) {
                if (!button) {
                    return;
                }

                button.disabled = on;
                if (on) {
                    button.classList.add('is-loading');
                } else {
                    button.classList.remove('is-loading');
                }
            }

            function urlFor(query) {
                return query === '' ? action : action + '?q=' + encodeURIComponent(query);
            }

            function load(query) {
                if (query === shown || query === pending) {
                    return;
                }

                // drop the request that is still on its way, so a slow answer for an
                // old query cannot land on top of a newer one
                if (controller) {
                    controller.abort();
                }

                controller = window.AbortController ? new AbortController() : null;

                var mine = ++seq;
                pending = query;
                busy(true);

                var url = urlFor(query);
                var options = {
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                };

                if (controller) {
                    options.signal = controller.signal;
                }

                fetch(url, options)
                    .then(function (response) {
                        return response.text();
                    })
                    .then(function (html) {
                        var fresh = new DOMParser().parseFromString(html, 'text/html')
                            .getElementById('exam-results');

                        if (!fresh) {
                            return;
                        }

                        results.innerHTML = fresh.innerHTML;
                        shown = query;

                        if (window.history && window.history.replaceState) {
                            window.history.replaceState(null, '', url);
                        }
                    })
                    .catch(function () {
                        // cancelled or offline: leave what is on screen alone
                    })
                    .then(function () {
                        // an older request finishing late must not free the button
                        if (mine === seq) {
                            pending = null;
                            busy(false);
                        }
                    });
            }

            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    load(input.value.trim());
                }, 300);
            });

            // Enter and the button: one request, and the waiting timer is dropped so
            // the two cannot both fire
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                clearTimeout(timer);
                load(input.value.trim());
            });
        })();
    </script>
@endsection
