@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<div class="row between" style="margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem">
    <div>
        <h1 style="margin-bottom:.25rem">Good to see you, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        <p class="muted" style="margin:0">Here is where things stand{{ $course ? ' for '.$course->title : ' today' }}.</p>
    </div>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="row" style="gap:.5rem">
        <label class="muted small" for="course">Course</label>
        <select class="input" id="course" name="course" style="min-width:14rem" onchange="this.form.submit()">
            <option value="">All courses</option>
            @foreach ($courses as $c)
                <option value="{{ $c->uuid }}" @selected($course?->id === $c->id)>{{ $c->title }}</option>
            @endforeach
        </select>
        <noscript><button class="btn">Show</button></noscript>
    </form>
</div>

<div class="grid2" style="grid-template-columns:repeat(auto-fit,minmax(11rem,1fr)); margin-bottom:2rem">
    @foreach ([
        ['Active students', $stats['students']['active'], null],
        ['Active enrollments', $stats['active_enrollments'], null],
        ['Submitted', $stats['payments']['submitted'], ['status' => 'submitted']],
        ['Received by pastor', $stats['payments']['received_by_pastor'], ['status' => 'received_by_pastor']],
        ['Approved this month', $stats['approved_this_month'], ['status' => 'approved']],
        ['Rejected', $stats['payments']['rejected'], ['status' => 'rejected']],
    ] as [$label, $value, $filter])
        @if ($filter)
            <a class="stat" style="text-decoration:none; color:inherit" href="{{ route('admin.payments.index', array_filter($filter + ['course_uuid' => $course?->uuid])) }}">
        @else
            <div class="stat">
        @endif
            <div class="muted small">{{ $label }}</div><div class="n">{{ $value }}</div>
        @if ($filter) </a> @else </div> @endif
    @endforeach
</div>

<h2>Pending payments by course</h2>
<div class="card table-card" style="margin-bottom:2rem">
    <table class="tbl">
        <thead><tr><th>Course</th><th>Pending</th><th>Amount waiting</th><th></th></tr></thead>
        <tbody>
        @forelse ($pendingByCourse as $courseUuid => $rows)
            <tr onclick="location='{{ route('admin.payments.index', array_filter(['pending' => 1, 'course_uuid' => $courseUuid])) }}'" style="cursor:pointer">
                <td><b>{{ $rows->first()['course'] ?? 'Not linked to a course' }}</b></td>
                <td><span class="badge warn">{{ $rows->sum('count') }}</span></td>
                <td>@foreach ($rows as $r){{ number_format((float) $r['total'], 2) }} {{ $r['currency'] }}@if (! $loop->last) · @endif @endforeach</td>
                <td class="muted small" style="text-align:right">View →</td>
            </tr>
        @empty
            <tr><td class="muted">No payments are waiting{{ $course ? ' in this course' : '' }}.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2>Payments needing action</h2>
<div class="card table-card">
    <table class="tbl">
        <tbody>
        @forelse ($needsAction as $p)
            <tr onclick="location='{{ route('admin.payments.show', $p) }}'" style="cursor:pointer">
                <td><b>{{ $p->student->user->name }}</b> <span class="muted small">{{ $p->student->student_code }}</span></td>
                <td>{{ $p->enrollment?->course?->title ?? '—' }}</td>
                <td><span class="badge {{ $p->routeTone() }}">{{ $p->routeLabel() }}</span></td>
                <td>{{ number_format($p->amount, 2) }} {{ $p->currency }}</td>
                <td><span class="badge {{ $p->status->value === 'received_by_pastor' ? 'info' : 'warn' }}">{{ str_replace('_', ' ', $p->status->value) }}</span></td>
            </tr>
        @empty
            <tr><td class="muted">Nothing is waiting. Nice.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
