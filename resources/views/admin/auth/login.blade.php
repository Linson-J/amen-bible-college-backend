@extends('admin.layout')
@section('title', 'Log in')
@section('content')
<form method="post" action="{{ url('admin/login') }}" class="card stack">
    @csrf
    <h1 style="font-size:1.5rem">Welcome back</h1>
    <p class="muted small" style="margin:0">Sign in to the admin panel.</p>
    @if ($errors->any())<div class="flash bad" style="margin:0">{{ $errors->first() }}</div>@endif
    <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <x-password-input name="password" label="Password" />
    <button class="btn btn-primary" style="width:100%; justify-content:center">Continue</button>
</form>
@endsection
