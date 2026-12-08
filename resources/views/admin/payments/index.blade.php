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
    <thead><tr><th>Paid on</th><th>Student</th><th>Route</th><th>Amount</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr onclick="location='{{ route('admin.payments.show', $p) }}'" style="cursor:pointer">
            <td>{{ $p->paid_on->toDateString() }}</td>
            <td><b>{{ $p->student->user->name }}</b></td>
            <td><span class="badge {{ $p->routeTone() }}">{{ $p->routeLabel() }}</span></td>
            <td>{{ number_format($p->amount, 2) }} {{ $p->currency }}</td>
            <td><span class="badge {{ ['approved' => 'ok', 'rejected' => 'bad', 'received_by_pastor' => 'info'][$p->status->value] ?? 'warn' }}">{{ str_replace('_', ' ', $p->status->value) }}</span></td>
        </tr>
    @empty <tr><td colspan="5" class="muted">No payments here.</td></tr> @endforelse
    </tbody>
</table></div>
<div class="pager" style="margin-top:1rem">{{ $payments->links() }}</div>
@endsection
