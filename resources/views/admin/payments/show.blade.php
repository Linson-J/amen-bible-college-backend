@extends('admin.layout')
@section('title', 'Payment')
@section('content')
@php($badge = ['approved' => 'ok', 'rejected' => 'bad', 'received_by_pastor' => 'info'][$payment->status->value] ?? 'warn')
<div style="margin-bottom:1.5rem">
    <h1>{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</h1>
    @if ($payment->isCourseFee())
        <p class="small" style="margin:.5rem 0 0"><span class="badge info">Course fee</span>
            <span class="muted">Created automatically when this course was assigned. Approve it once the fee has been received.</span></p>
    @endif
    <div class="muted" style="margin-top:.3rem">
        <a class="btn-link" href="{{ route('admin.students.show', $payment->student) }}">{{ $payment->student->user->name }}</a>
        · {{ $payment->student->student_code }}
        <span class="badge {{ $badge }}" style="margin-left:.4rem">{{ str_replace('_', ' ', $payment->status->value) }}</span>
        <span class="small">(student sees “{{ $payment->status->forStudent() }}”)</span>
    </div>
</div>

<div class="grid2" style="align-items:start">
    <section class="card">
        <h2>Details</h2>
        <div class="stack small" style="--gap:.6rem">
            @foreach ([
                ['Route', $payment->routeLabel()],
                ['Method', $payment->method ? str_replace('_', ' ', $payment->method->value) : null],
                ['Reference', $payment->reference],
                ['Paid on', $payment->paid_on->toDateString()],
                ['Course', $payment->enrollment?->course->title],
                ['Student note', $payment->student_note],
                ['Rejection reason', $payment->rejection_reason],
                ['Admin note', $payment->admin_note],
            ] as [$k, $v])
                <div><div class="muted">{{ $k }}</div><div>{{ $v ?: '—' }}</div></div>
            @endforeach
            @if ($payment->enrollment?->agreed_fee)
                <div><div class="muted">Fee progress</div><div>{{ number_format($approvedSoFar, 2) }} approved of {{ number_format($payment->enrollment->agreed_fee, 2) }}</div></div>
            @endif
            <div><div class="muted">Proofs</div>
                @forelse ($payment->proofs as $proof)
                    <div><a class="btn-link" target="_blank" rel="noopener" href="{{ route('admin.payments.proof', [$payment, $proof->uuid]) }}">Proof {{ $loop->iteration }} · {{ $proof->mime }}</a></div>
                @empty <div>None</div> @endforelse
            </div>
        </div>
    </section>

    <div class="stack">
        <section class="card">
            <h2>Change status</h2>
            @if ($actions->isEmpty())
                <p class="muted small" style="margin:0">No further actions are available to you.</p>
            @else
            <form method="post" action="{{ route('admin.payments.status', $payment) }}" class="stack">
                @csrf @method('PATCH')
                <select class="input" name="status">
                    @foreach ($actions as $a)<option value="{{ $a->value }}">{{ ucfirst(str_replace('_', ' ', $a->value)) }}</option>@endforeach
                </select>
                <input class="input" name="reason" placeholder="Reason (required to reject or correct)">
                <textarea class="input" name="admin_note" rows="2" placeholder="Internal note — never shown to the student"></textarea>
                <div><button class="btn btn-primary">Apply</button></div>
            </form>
            @endif
        </section>

        <section class="card">
            <h2>History</h2>
            @foreach ($payment->histories as $h)
                <div class="small" style="padding:.4rem 0; border-top:1px solid var(--line)">
                    <span class="muted">{{ $h->created_at }}</span><br>
                    {{ $h->from_status ? str_replace('_', ' ', $h->from_status->value) : 'new' }} → <b>{{ str_replace('_', ' ', $h->to_status->value) }}</b>
                    · {{ $h->changedBy?->name }}@if ($h->reason) · “{{ $h->reason }}”@endif
                </div>
            @endforeach
        </section>
    </div>
</div>
@endsection
