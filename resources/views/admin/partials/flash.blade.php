@if (session('success'))
    <div role="status" class="mb-6 rounded-2xl bg-ink px-5 py-4 text-sm text-paper dark:bg-paper dark:text-ink">{{ session('success') }}</div>
@endif

@if ($errors->has('account'))
    <div role="alert" class="mb-6 rounded-2xl bg-signal/10 px-5 py-4 text-sm text-signal-600">{{ $errors->first('account') }}</div>
@endif
