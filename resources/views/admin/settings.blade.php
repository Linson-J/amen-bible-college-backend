@extends('admin.layout')
@section('title', 'Settings')
@section('content')
<h1 style="margin-bottom:1.25rem">Settings</h1>
<form method="post" action="{{ route('admin.settings.update') }}" class="stack" style="max-width:46rem">
    @csrf @method('PUT')
    <section class="card stack">
        <div><h2 style="margin-bottom:.2rem">Contact</h2>
            <p class="muted small" style="margin:0">Shown to students when they tap “Email” or “WhatsApp” to ask for an account or a course.</p></div>
        <label class="field"><span>Contact email</span><input class="input" type="email" name="contact_email" value="{{ old('contact_email', $values['contact_email']) }}"></label>
        <label class="field"><span>WhatsApp number (+41…)</span><input class="input" name="contact_whatsapp" value="{{ old('contact_whatsapp', $values['contact_whatsapp']) }}"></label>
        <label class="field"><span>Prefilled WhatsApp message</span><textarea class="input" name="contact_whatsapp_message" rows="2">{{ old('contact_whatsapp_message', $values['contact_whatsapp_message']) }}</textarea></label>
        <label class="field"><span>Office hours</span><input class="input" name="office_hours" value="{{ old('office_hours', $values['office_hours']) }}"></label>
    </section>
    <div><button class="btn btn-primary">Save settings</button></div>
</form>
@endsection
