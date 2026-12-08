@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<h1 style="margin-bottom:.25rem">Good to see you, {{ explode(' ', auth()->user()->name)[0] }}</h1>
<p class="muted" style="margin:0 0 1.75rem">Here is where things stand today.</p>

<div class="grid2" style="grid-template-columns:repeat(auto-fit,minmax(11rem,1fr)); margin-bottom:2rem">
    @foreach ([
        ['Active students', $stats['students']['active']],
        ['Active enrollments', $stats['active_enrollments']],
        ['Submitted', $stats['payments']['submitted']],
        ['Received by pastor', $stats['payments']['received_by_pastor']],
        ['Approved this month', $stats['approved_this_month']],
        ['Rejected', $stats['payments']['rejected']],
    ] as [$label, $value])
        <div class="stat"><div class="muted small">{{ $label }}</div><div class="n">{{ $value }}</div></div>
    @endforeach
</div>

<h2>Payments needing action</h2>
<div class="card table-card">
    <table class="tbl">
        <tbody>
        @forelse ($needsAction as $p)
            <tr onclick="location='{{ route('admin.payments.show', $p) }}'" style="cursor:pointer">
                <td><b>{{ $p->student->user->name }}</b> <span class="muted small">{{ $p->student->student_code }}</span></td>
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
