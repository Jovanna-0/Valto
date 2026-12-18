{{--
    Status filter shared by "My Requests" and "Incoming Requests".
    A GET form: the chosen status goes into the URL (?status=pending), and the controller reads it.
    Needs: $statuses (BorrowStatus::cases()) and $action (the route to submit to).
--}}
<form method="GET" action="{{ $action }}" class="flex flex-wrap items-center gap-3">
    <select name="status"
            class="rounded-md border-neutral-700 bg-neutral-800 text-sm text-neutral-100 shadow-sm focus:border-white focus:ring-white">
        <option value="">All statuses</option>
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </select>

    <button class="rounded-md bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-neutral-900 transition hover:bg-neutral-200">Filter</button>
    <a href="{{ $action }}" class="text-xs font-semibold uppercase tracking-widest text-neutral-400 hover:text-white">Reset</a>
</form>
