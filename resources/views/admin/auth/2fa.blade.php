@extends('admin.layout')
@section('title', 'Two-factor code')
@section('content')
<form method="post" action="{{ route('admin.2fa.verify') }}" class="card stack">
    @csrf
    <h1 style="font-size:1.5rem">Two-factor code</h1>
    <p class="muted small" style="margin:0">Enter the 6-digit code from your authenticator app.</p>
    @if ($errors->any())<div class="flash bad" style="margin:0">{{ $errors->first() }}</div>@endif
    <input class="input" name="code" inputmode="numeric" maxlength="6" placeholder="123456" required autofocus>
    <button class="btn btn-primary">Verify</button>
</form>
@endsection
