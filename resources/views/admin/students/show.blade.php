@extends('admin.layout')
@section('title', $student->user->name)
@section('content')
@if (session('temporary_password'))
<div x-data="{ pw: @js(session('temporary_password')), done: false }" class="secret">
    <div class="serif" style="font-size:1.1rem">First password</div>
    <p class="muted small" style="margin:.2rem 0 .6rem">This is the student's date of birth (DDMMYYYY). Share it with them so they can log in.</p>
    <div class="row">
        <code style="font-size:1.05rem" x-text="pw"></code>
        <button type="button" class="btn" @click="navigator.clipboard.writeText(pw); done = true" x-text="done ? 'Copied' : 'Copy'"></button>
        @if ($student->user->phone)
            <a class="btn" target="_blank" rel="noopener"
               :href="'https://wa.me/{{ ltrim($student->user->phone, '+') }}?text=' + encodeURIComponent('Your Amen Bible College login: {{ $student->user->email ?? $student->user->phone }} / ' + pw)">Send via WhatsApp</a>
        @endif
    </div>
</div>
@endif

<div class="row between" style="margin-bottom:1.5rem; align-items:flex-start">
    <div>
        <h1>{{ $student->user->name }}</h1>
        <div class="muted" style="margin-top:.25rem">{{ $student->student_code }}
            <span class="badge {{ $student->user->status->value === 'active' ? 'ok' : '' }}" style="margin-left:.4rem">{{ $student->user->status->value }}</span></div>
    </div>
    <div class="row">
        @if ($student->user->phone)
            <a class="btn" href="tel:{{ $student->user->phone }}">Call</a>
            <a class="btn" target="_blank" rel="noopener" href="https://wa.me/{{ ltrim($student->user->phone, '+') }}">WhatsApp</a>
        @endif
        @if ($student->user->email)<a class="btn" href="mailto:{{ $student->user->email }}">Email</a>@endif
        <form method="post" action="{{ route('admin.students.reset', $student) }}" onsubmit="return confirm('Reset this student\'s password?')">@csrf<button class="btn">Reset password</button></form>
        <form method="post" action="{{ route('admin.students.status', $student) }}">@csrf @method('PATCH')
            <input type="hidden" name="status" value="{{ $student->user->status->value === 'active' ? 'inactive' : 'active' }}">
            <button class="btn btn-danger">{{ $student->user->status->value === 'active' ? 'Deactivate' : 'Activate' }}</button></form>
    </div>
</div>

<div class="stack">
<section class="card">
    <h2>Profile</h2>
    <div class="grid2 small">
        @foreach ([
            ['Email', $student->user->email], ['Phone', $student->user->phone], ['Date of birth', $student->date_of_birth?->toDateString()],
            ['Address', $student->address], ['Church', $student->church_name],
        ] as [$k, $v])
            <div><div class="muted">{{ $k }}</div><div>{{ $v ?: '—' }}</div></div>
        @endforeach
    </div>
</section>

<section class="card">
    <h2>Courses</h2>
    @forelse ($student->enrollments as $e)
        <div class="row between" style="padding:.55rem 0; border-top:1px solid var(--line)">
            <div><b>{{ $e->course->title }}</b>
                <div class="muted small">{{ $e->start_date->toDateString() }} → {{ $e->expected_end_date->toDateString() }}</div></div>
            <div class="row"><span class="badge {{ $e->status->value === 'active' ? 'ok' : '' }}">{{ $e->status->value }}</span>
                <a class="btn" href="{{ route('admin.enrollments.edit', $e) }}">Edit</a></div>
        </div>
    @empty <p class="muted" style="margin:0 0 .5rem">No courses assigned yet.</p> @endforelse
    <form method="post" action="{{ route('admin.students.assign', $student) }}" class="row" style="margin-top:1rem">
        @csrf
        <select class="input" style="max-width:16rem" name="course_uuid" required>@foreach ($courses as $c)<option value="{{ $c->uuid }}">{{ $c->title }}</option>@endforeach</select>
        <input class="input" style="max-width:10rem" type="date" name="start_date" required value="{{ now()->toDateString() }}">
        <input class="input" style="max-width:10rem" name="agreed_fee" placeholder="Student fee (blank = full course fee)" title="Leave blank to charge the full course fee. Fill it only for a different agreed amount.">
        <button class="btn btn-primary">Assign course</button>
    </form>
</section>

<section class="card table-card">
    <div style="padding:1.25rem 1.4rem .5rem"><h2 style="margin:0">Payments</h2>
        <div class="muted small">Approved {{ number_format($approvedTotal, 2) }} · pending {{ number_format($pendingTotal, 2) }}</div></div>
    <table class="tbl"><tbody>
    @forelse ($payments as $p)
        <tr onclick="location='{{ route('admin.payments.show', $p) }}'" style="cursor:pointer">
            <td>{{ $p->paid_on->toDateString() }}</td>
            <td><span class="badge {{ $p->routeTone() }}">{{ $p->routeLabel() }}</span></td>
            <td>{{ number_format($p->amount, 2) }} {{ $p->currency }}</td>
            <td><span class="badge {{ ['approved' => 'ok', 'rejected' => 'bad', 'received_by_pastor' => 'info'][$p->status->value] ?? 'warn' }}">{{ str_replace('_', ' ', $p->status->value) }}</span></td>
        </tr>
    @empty <tr><td class="muted">No payments yet.</td></tr> @endforelse
    </tbody></table>
</section>

<section class="card">
    <h2>Activity</h2>
    @forelse ($activity as $a)<div class="small" style="padding:.35rem 0; border-top:1px solid var(--line)"><span class="muted">{{ $a->created_at }}</span> &nbsp; {{ $a->action }}</div>
    @empty <p class="muted" style="margin:0">Nothing yet.</p> @endforelse
</section>
</div>
@endsection
