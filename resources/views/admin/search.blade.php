@extends('admin.layout')
@section('title', 'Search')
@section('content')
<h1 style="margin-bottom:1.25rem">Results for “{{ $q }}”</h1>
<h2>Students</h2>
<div class="card table-card" style="margin-bottom:1.75rem"><table class="tbl"><tbody>
    @forelse ($results['students'] as $s)
        <tr onclick="location='{{ route('admin.students.show', $s['uuid']) }}'" style="cursor:pointer">
            <td><b>{{ $s['name'] }}</b></td><td class="muted">{{ $s['student_code'] }}</td><td class="muted">{{ $s['phone'] }}</td></tr>
    @empty <tr><td class="muted">No students found.</td></tr> @endforelse
</tbody></table></div>
<h2>Payments by reference</h2>
<div class="card table-card"><table class="tbl"><tbody>
    @forelse ($results['payments'] as $p)
        <tr onclick="location='{{ route('admin.payments.show', $p['uuid']) }}'" style="cursor:pointer">
            <td>{{ $p['reference'] }}</td><td>{{ $p['amount'] }}</td><td class="muted">{{ $p['student']['name'] }}</td></tr>
    @empty <tr><td class="muted">No payments found.</td></tr> @endforelse
</tbody></table></div>
@endsection
