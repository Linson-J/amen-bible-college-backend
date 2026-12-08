@props(['name' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password', 'autofocus' => false])

<label class="field" x-data="{ show: false }">
    <span>{{ $label }}</span>
    <div style="position:relative">
        <input class="input" style="padding-right:2.8rem" name="{{ $name }}" required autocomplete="{{ $autocomplete }}" @if ($autofocus) autofocus @endif
               :type="show ? 'text' : 'password'" type="password">
        <button type="button" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show"
                style="position:absolute; right:.35rem; top:50%; transform:translateY(-50%); background:none; border:0; cursor:pointer; color:var(--muted); padding:.4rem; display:grid; place-items:center">
            <svg x-show="!show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg x-show="show" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.5 10.5 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.8 9.8 0 0 1 12 4c6.4 0 10 8 10 8a18.6 18.6 0 0 1-2.16 3.19M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
        </button>
    </div>
</label>
