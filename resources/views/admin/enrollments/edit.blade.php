@extends('admin.layout')
@section('title', 'Edit course')
@section('content')
<p class="small" style="margin:0 0 .4rem"><a class="btn-link" href="{{ route('admin.students.show', $enrollment->student) }}">← {{ $enrollment->student->user->name }}</a></p>
<h1 style="margin-bottom:.25rem">Edit assigned course</h1>
<p class="muted" style="margin:0 0 1.5rem">Changing the course recalculates the end date from its duration unless you set one yourself.</p>

<form method="post" action="{{ route('admin.enrollments.update', $enrollment) }}" class="card stack" style="max-width:40rem">
    @csrf @method('PUT')
    <label class="field"><span>Course</span>
        <select class="input" name="course_uuid" required>
            @foreach ($courses as $c)
                <option value="{{ $c->uuid }}" @selected(old('course_uuid', $enrollment->course->uuid) === $c->uuid)>{{ $c->title }} ({{ $c->durationLabel() }})</option>
            @endforeach
        </select></label>
    <div class="grid2">
        <label class="field"><span>Status</span>
            <select class="input" name="status">
                @foreach (\App\Enums\EnrollmentStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(old('status', $enrollment->status->value) === $s->value)>{{ ucfirst($s->value) }}</option>
                @endforeach
            </select></label>
        <label class="field"><span>Student fee, optional ({{ $enrollment->currency }})</span>
            <input class="input" name="agreed_fee" value="{{ old('agreed_fee', $enrollment->agreed_fee) }}"></label>
        <label class="field"><span>Start date</span>
            <input class="input" type="date" name="start_date" required value="{{ old('start_date', $enrollment->start_date->toDateString()) }}"></label>
        <label class="field"><span>Expected end date</span>
            <input class="input" type="date" name="expected_end_date" value="{{ old('expected_end_date', $enrollment->expected_end_date->toDateString()) }}"></label>
    </div>
    <label class="field"><span>Notes (admin only)</span><textarea class="input" name="notes" rows="2">{{ old('notes', $enrollment->notes) }}</textarea></label>
    <p class="muted small" style="margin:0">The fee is only used for the student's balance in the app. It is not displayed in the admin.</p>
    <div class="row"><button class="btn btn-primary">Save changes</button>
        <a class="btn" href="{{ route('admin.students.show', $enrollment->student) }}">Cancel</a></div>
</form>
@endsection
