@extends('admin.layout')
@section('title', 'Courses')
@section('content')
<div class="row between" style="margin-bottom:1.25rem"><h1>Courses</h1>
    <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">Add course</a></div>
<div class="card table-card"><table class="tbl">
    <thead><tr><th>Title</th><th>Duration</th><th>Fee</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($courses as $c)
        <tr><td><b>{{ $c->title }}</b></td><td>{{ $c->durationLabel() }}</td>
            <td>{{ $c->fee_amount !== null ? number_format($c->fee_amount, 2).' '.$c->fee_currency : '—' }}</td>
            <td><span class="badge {{ ['published' => 'ok', 'archived' => ''][$c->status->value] ?? 'warn' }}">{{ $c->status->value }}</span></td>
            <td style="text-align:right"><a class="btn-link" href="{{ route('admin.courses.edit', $c) }}">Edit</a></td></tr>
    @endforeach
    </tbody>
</table></div>
@endsection
