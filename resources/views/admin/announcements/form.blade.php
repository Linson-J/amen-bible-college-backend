@extends('admin.layout')
@section('title', $announcement->exists ? 'Edit announcement' : 'New announcement')
@section('content')
<h1 style="margin-bottom:1.25rem">{{ $announcement->exists ? 'Edit announcement' : 'New announcement' }}</h1>
<form method="post" action="{{ $announcement->exists ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" class="card stack" style="max-width:46rem">
    @csrf @if ($announcement->exists) @method('PUT') @endif
    <label class="field"><span>Title *</span><input class="input" name="title" required value="{{ old('title', $announcement->title) }}"></label>
    <label class="field"><span>Message *</span><textarea class="input" name="body" rows="6" required>{{ old('body', $announcement->body) }}</textarea></label>
    <div class="grid2">
        <label class="field"><span>Audience</span><select class="input" name="audience">
            <option value="all" @selected(old('audience', $announcement->audience) === 'all')>Everyone</option>
            <option value="course" @selected(old('audience', $announcement->audience) === 'course')>Students of a course</option></select></label>
        <label class="field"><span>Course (when audience is a course)</span><select class="input" name="course_uuid"><option value="">—</option>
            @foreach ($courses as $c)<option value="{{ $c->uuid }}" @selected(old('course_uuid', $announcement->course?->uuid) === $c->uuid)>{{ $c->title }}</option>@endforeach</select></label>
        <label class="field"><span>Publish at</span><input class="input" type="datetime-local" name="publish_at" value="{{ old('publish_at', $announcement->publish_at?->format('Y-m-d\TH:i')) }}"></label>
    </div>
    <label class="row small"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $announcement->is_published))> Published</label>
    <div><button class="btn btn-primary">Save</button></div>
</form>
@endsection
