{{-- The demo notice, on every page of an installation running with DEMO_MODE on.
     The credentials are the accounts the seeder creates, read from config/demo.php
     so the two cannot drift apart. --}}
@if(config('demo.enabled'))
    <div class="demo-banner" role="status">
        {{ __('web.demoBanner') }}
        <span class="demo-banner__login">{{ __('web.demoLogin', [
            'student_email' => config('demo.accounts.student.email'),
            'student_password' => config('demo.accounts.student.password'),
            'admin_email' => config('demo.accounts.admin.email'),
            'admin_password' => config('demo.accounts.admin.password'),
        ]) }}</span>
    </div>
@endif
