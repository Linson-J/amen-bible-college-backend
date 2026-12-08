@extends('admin.layout')
@section('title', $course->exists ? 'Edit course' : 'Add course')
@section('content')
<h1 style="margin-bottom:1.25rem">{{ $course->exists ? 'Edit course' : 'Add a course' }}</h1>
<form method="post" action="{{ $course->exists ? route('admin.courses.update', $course) : route('admin.courses.store') }}" class="card stack" style="max-width:46rem">
    @csrf @if ($course->exists) @method('PUT') @endif
    <label class="field"><span>Title *</span><input class="input" name="title" required value="{{ old('title', $course->title) }}"></label>
    <label class="field"><span>Short description</span><input class="input" name="short_description" value="{{ old('short_description', $course->short_description) }}"></label>
    <label class="field"><span>Description</span><textarea class="input" name="description" rows="4">{{ old('description', $course->description) }}</textarea></label>
    <div class="grid2">
        <label class="field"><span>Duration *</span><input class="input" type="number" min="1" name="duration_value" required value="{{ old('duration_value', $course->duration_value) }}"></label>
        <label class="field"><span>Unit *</span><select class="input" name="duration_unit">
            @foreach (\App\Enums\DurationUnit::cases() as $u)<option value="{{ $u->value }}" @selected(old('duration_unit', $course->duration_unit?->value ?? $course->duration_unit) === $u->value)>{{ ucfirst($u->value) }}</option>@endforeach</select></label>
        <label class="field"><span>Fee</span><input class="input" name="fee_amount" value="{{ old('fee_amount', $course->fee_amount) }}"></label>
        <label class="field"><span>Currency</span><input class="input" name="fee_currency" maxlength="3" value="{{ old('fee_currency', $course->fee_currency) }}"></label>
    </div>
    <label class="field"><span>Eligibility</span><textarea class="input" name="eligibility" rows="2">{{ old('eligibility', $course->eligibility) }}</textarea></label>
    <label class="field"><span>Modules (one per line, in order)</span><textarea class="input" name="modules_text" rows="5">{{ old('modules_text', $course->exists ? $course->modules->pluck('title')->join("\n") : '') }}</textarea></label>
    <label class="field" style="max-width:14rem"><span>Status</span><select class="input" name="status">
        @foreach (\App\Enums\CourseStatus::cases() as $s)<option value="{{ $s->value }}" @selected(old('status', $course->status?->value ?? $course->status) === $s->value)>{{ ucfirst($s->value) }}</option>@endforeach</select></label>
    <div><button class="btn btn-primary">Save course</button></div>
</form>
@endsection
