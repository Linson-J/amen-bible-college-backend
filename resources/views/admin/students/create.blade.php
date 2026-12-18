@extends('admin.layout')
@section('title', 'Add student')
@section('content')
<h1 style="margin-bottom:.25rem">Add a student</h1>
<p class="muted" style="margin:0 0 1.5rem">The student's first password is their date of birth written as <b>DDMMYYYY</b> (for example 9 January 2000 → <code>09012000</code>).</p>
<form method="post" action="{{ route('admin.students.store') }}" class="card stack" style="max-width:46rem"
      x-data="{ iso: '{{ old('country_iso', 'CH') }}', dob: '{{ old('date_of_birth') }}',
                get pw() { if (!this.dob) return ''; const [y, m, d] = this.dob.split('-'); return d + m + y; } }">
    @csrf
    <div class="grid2">
        <label class="field"><span>Name *</span><input class="input" name="name" value="{{ old('name') }}" required></label>
        <label class="field"><span>Email</span><input class="input" type="email" name="email" value="{{ old('email') }}"></label>
    </div>

    <div class="grid2">
        <label class="field"><span>Country / dial code</span>
            <select class="input" name="country_iso" x-model="iso">
                @foreach (config('countries') as $iso => [$name, $dial])
                    <option value="{{ $iso }}">{{ $name }} ({{ $dial }})</option>
                @endforeach
            </select></label>
        <label class="field"><span>Phone number</span>
            <div class="row" style="flex-wrap:nowrap; gap:.4rem">
                <code style="padding:.55rem .6rem; white-space:nowrap" x-text="({{ \Illuminate\Support\Js::from(collect(config('countries'))->map(fn ($c) => $c[1])) }})[iso]"></code>
                <input class="input" name="phone" value="{{ old('phone') }}" placeholder="79 123 45 67" inputmode="tel">
            </div></label>
    </div>

    <div class="grid2">
        <label class="field"><span>Date of birth * (becomes the password)</span>
            <input class="input" type="date" name="date_of_birth" x-model="dob" required max="{{ now()->subDay()->toDateString() }}"></label>
        <div class="field"><span>First password will be</span>
            <div class="input" style="background:var(--sunken)"><code x-text="pw || 'DDMMYYYY'"></code></div></div>
    </div>

    <label class="field"><span>Address</span><input class="input" name="address" value="{{ old('address') }}"></label>
    <label class="field"><span>Church</span><input class="input" name="church_name" value="{{ old('church_name') }}"></label>
    <div class="grid2">
        <label class="field"><span>Assign a course (optional)</span>
            <select class="input" name="course_uuid"><option value="">—</option>
                @foreach ($courses as $c)<option value="{{ $c->uuid }}">{{ $c->title }} ({{ $c->durationLabel() }})</option>@endforeach</select></label>
        <label class="field"><span>Start date</span><input class="input" type="date" name="start_date" value="{{ old('start_date') }}"></label>
        <label class="field"><span>Student fee (leave blank to charge the full course fee)</span><input class="input" name="agreed_fee" value="{{ old('agreed_fee') }}" inputmode="decimal"></label>
    </div>
    <div><button class="btn btn-primary">Create student</button></div>
</form>
@endsection
