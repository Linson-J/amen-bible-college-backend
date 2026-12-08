@extends('admin.layout')
@section('title', 'Change password')
@section('content')
<form method="post" action="{{ route('admin.password.update') }}" class="card stack" style="max-width:26rem">
    @csrf @method('PUT')
    <h1 style="font-size:1.5rem">Change your password</h1>
    @if (auth()->user()->must_change_password)<p class="muted small" style="margin:0">You need to choose a new password before continuing.</p>@endif
    <x-password-input name="current_password" label="Current password" />
    <x-password-input name="password" label="New password" autocomplete="new-password" />
    <x-password-input name="password_confirmation" label="Confirm new password" autocomplete="new-password" />
    <button class="btn btn-primary">Save password</button>
</form>
@endsection
