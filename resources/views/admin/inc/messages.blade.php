@if(session('msg') || session('success'))
    <div class="alert alert-success">
        {{ session('msg') ?? session('success') }}
    </div>

@endif



