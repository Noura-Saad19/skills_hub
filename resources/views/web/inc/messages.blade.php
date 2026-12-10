{{-- one banner for both flash keys: 'success' is set by the app, 'status' by Fortify --}}
@if(session('success') || session('status'))
    <div class="alert alert-success">
        {{ session('success') ?? session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <p>{{$error}}</p>
        @endforeach
    </div>
@endif



