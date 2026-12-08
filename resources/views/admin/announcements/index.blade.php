@extends('admin.layout')
@section('title', 'Announcements')
@section('content')
<div class="row between" style="margin-bottom:1.25rem"><h1>Announcements</h1>
    <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">New announcement</a></div>
<div class="card table-card"><table class="tbl">
    <thead><tr><th>Title</th><th>Audience</th><th>Publish at</th><th>State</th><th></th></tr></thead>
    <tbody>
    @forelse ($announcements as $a)
        <tr><td><b>{{ $a->title }}</b></td><td>{{ $a->audience === 'course' ? $a->course?->title : 'Everyone' }}</td>
            <td class="muted">{{ $a->publish_at?->format('Y-m-d H:i') ?? 'Immediately' }}</td>
            <td><span class="badge {{ $a->is_published ? 'ok' : '' }}">{{ $a->is_published ? 'Published' : 'Draft' }}</span></td>
            <td class="row" style="justify-content:flex-end"><a class="btn-link" href="{{ route('admin.announcements.edit', $a) }}">Edit</a>
                <form method="post" action="{{ route('admin.announcements.destroy', $a) }}" onsubmit="return confirm('Delete this announcement?')">@csrf @method('DELETE')<button class="btn-link" style="color:var(--bad)">Delete</button></form></td></tr>
    @empty <tr><td colspan="5" class="muted">No announcements yet.</td></tr> @endforelse
    </tbody>
</table></div>
<div class="pager" style="margin-top:1rem">{{ $announcements->links() }}</div>
@endsection
