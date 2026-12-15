@extends('admin.layout')
@section('title', 'Payments')
@section('content')
<h1 style="margin-bottom:1.25rem">Payments</h1>
<div class="pill-tabs" style="margin-bottom:1rem">
    @foreach ([null => 'All', 'submitted' => 'Submitted', 'received_by_pastor' => 'Received by pastor', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('admin.payments.index', array_filter(['status' => $key] + request()->except('status', 'page'))) }}"
           class="{{ ($active ?? null) == $key ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</div>
<form method="GET" action="{{ route('admin.payments.index') }}" class="row" style="margin-bottom:1rem; gap:.5rem">
    @foreach (request()->except('course_uuid', 'page') as $k => $v)
        @if (is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
    @endforeach
    <label class="muted small" for="course_uuid">Course</label>
    <select class="input" id="course_uuid" name="course_uuid" style="min-width:14rem" onchange="this.form.submit()">
        <option value="">All courses</option>
        @foreach ($courses as $c)
            <option value="{{ $c->uuid }}" @selected(request('course_uuid') === $c->uuid)>{{ $c->title }}</option>
        @endforeach
    </select>
    @if (request('pending'))
        <a class="badge warn" href="{{ route('admin.payments.index', request()->except('pending', 'page')) }}" title="Clear">Pending only ✕</a>
    @endif
    <noscript><button class="btn">Show</button></noscript>
</form>
<div class="row" style="margin-bottom:1rem">
    <span class="muted small">Paid via</span>
    <div class="pill-tabs">
        <a href="{{ route('admin.payments.index', request()->except('route', 'page')) }}" class="{{ ! ($activeRoute ?? null) ? 'on' : '' }}">All routes</a>
        @foreach (\App\Enums\PaymentRoute::cases() as $r)
            <a href="{{ route('admin.payments.index', ['route' => $r->value] + request()->except('route', 'page')) }}"
               class="{{ ($activeRoute ?? null) === $r->value ? 'on' : '' }}">{{ $r->label() }} · {{ $routeCounts[$r->value] ?? 0 }}</a>
        @endforeach
    </div>
</div>
<div class="card table-card"><table class="tbl">
    <thead><tr><th>Paid on</th><th>Student</th><th>Course</th><th>Route</th><th>Amount</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr onclick="location='{{ route('admin.payments.show', $p) }}'" style="cursor:pointer">
            <td>{{ $p->paid_on->toDateString() }}</td>
            <td><b>{{ $p->student->user->name }}</b></td>
            <td>{{ $p->enrollment?->course?->title ?? '—' }}</td>
            <td><span class="badge {{ $p->routeTone() }}">{{ $p->routeLabel() }}</span></td>
            <td>{{ number_format($p->amount, 2) }} {{ $p->currency }}</td>
            <td><span class="badge {{ ['approved' => 'ok', 'rejected' => 'bad', 'received_by_pastor' => 'info'][$p->status->value] ?? 'warn' }}">{{ str_replace('_', ' ', $p->status->value) }}</span></td>
        </tr>
    @empty <tr><td colspan="6" class="muted">No payments here.</td></tr> @endforelse
    </tbody>
</table></div>
<div class="pager" style="margin-top:1rem">{{ $payments->links() }}</div>
@endsection
