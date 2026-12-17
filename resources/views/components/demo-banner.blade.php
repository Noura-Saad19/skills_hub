{{-- The demo notice, on every page of an installation running with DEMO_MODE on.
     It says the site is a demo and links to the one login page, which offers a
     button per role, so a visitor reads one line instead of typing a password.

     It also says how long the samples have left. The number comes from the last
     real reset, so it is true to the cron the host runs rather than to a guess at
     its phase; with no reset recorded yet it is left out. The script only ticks
     the number down: nothing reloads on its own, because a visitor may be in the
     middle of an attempt. --}}
@if(config('demo.enabled'))
    @php($secondsLeft = \App\Services\DemoClock::secondsToNextReset())
    <div class="demo-banner" role="status">
        {{ __('web.demoBanner') }}
        <a href="{{ url('login') }}">{{ __('web.demoTryIt') }}</a>
        @if($secondsLeft !== null)
            <span class="demo-countdown" data-demo-countdown="{{ $secondsLeft }}"
                  data-msg-countdown="{{ __('web.demoResetCountdown', ['time' => ':time']) }}"
                  data-msg-due="{{ __('web.demoResetDue') }}">
                {{ __('web.demoResetCountdown', ['time' => $secondsLeft >= 60 ? intdiv($secondsLeft, 60).':'.str_pad((string) ($secondsLeft % 60), 2, '0', STR_PAD_LEFT) : '0:'.str_pad((string) $secondsLeft, 2, '0', STR_PAD_LEFT)]) }}
            </span>
        @endif
    </div>
@endif
