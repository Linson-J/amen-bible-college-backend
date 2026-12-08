@extends('admin.layout')
@section('title', 'Students')
@section('content')
<div class="row between" style="margin-bottom:1.25rem">
    <h1>Students</h1>
    <a href="{{ route('admin.students.create') }}" class="btn btn-primary">Add student</a>
</div>
<form method="get" class="row" style="margin-bottom:1rem">
    <input class="input" style="max-width:15rem" name="q" value="{{ request('q') }}" placeholder="Search">
    <select class="input" style="max-width:10rem" name="status"><option value="">Any status</option>
        @foreach (['active', 'inactive'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
    <select class="input" style="max-width:15rem" name="course_uuid"><option value="">Any course</option>
        @foreach ($courses as $c)<option value="{{ $c->uuid }}" @selected(request('course_uuid') === $c->uuid)>{{ $c->title }}</option>@endforeach</select>
    <label class="row small muted"><input type="checkbox" name="has_pending_payment" value="1" @checked(request('has_pending_payment'))> Pending payment</label>
    <button class="btn">Filter</button>
</form>
<div class="card table-card">
<table class="tbl">
    <thead><tr><th>Name</th><th>Code</th><th>Phone</th><th>Courses</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($students as $s)
        <tr onclick="location='{{ route('admin.students.show', $s) }}'" style="cursor:pointer">
            <td><b>{{ $s->user->name }}</b></td>
            <td class="muted">{{ $s->student_code }}</td>
            <td class="muted">{{ $s->user->phone ?? '—' }}</td>
            <td>{{ $s->enrollments->map(fn ($e) => $e->course->title)->join(', ') ?: '—' }}</td>
            <td><span class="badge {{ $s->user->status->value === 'active' ? 'ok' : '' }}">{{ $s->user->status->value }}</span></td>
        </tr>
    @empty <tr><td colspan="5" class="muted">No students yet.</td></tr> @endforelse
    </tbody>
</table>
</div>
<div class="pager" style="margin-top:1rem">{{ $students->links() }}</div>
@endsection
