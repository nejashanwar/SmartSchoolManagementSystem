<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Change your temporary password') }}</title>
    <style>
        :root{font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#172b4d;background:#f1f5f9}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:1rem}
        main{width:min(100%,32rem);background:#fff;border:1px solid #dbe3ec;border-radius:1rem;padding:2rem;box-shadow:0 18px 50px #172b4d12}
        h1{margin:0 0 .5rem;font-size:1.5rem}p{color:#526174;line-height:1.6}.field{display:grid;gap:.4rem;margin:1rem 0}
        input{width:100%;padding:.75rem;border:1px solid #cbd5e1;border-radius:.6rem;font:inherit}button{width:100%;border:0;border-radius:.6rem;background:#172b4d;color:#fff;padding:.8rem;font:inherit;font-weight:700;cursor:pointer}
        .error{color:#b91c1c;font-size:.85rem}.status{background:#ecfdf5;color:#166534;padding:.75rem;border-radius:.6rem}
    </style>
</head>
<body>
    <main>
        <h1>{{ __('Change your temporary password') }}</h1>
        <p>{{ __('For account security, choose a new password before continuing to the teacher portal.') }}</p>
        @if (session('status'))<div class="status">{{ session('status') }}</div>@endif
        <form method="post" action="{{ route('teacher.profile.password.update') }}">
            @csrf
            @method('PUT')
            <label class="field"><span>{{ __('Temporary password') }}</span><input type="password" name="current_password" autocomplete="current-password" required>@error('current_password')<span class="error">{{ $message }}</span>@enderror</label>
            <label class="field"><span>{{ __('New password') }}</span><input type="password" name="password" minlength="12" autocomplete="new-password" required>@error('password')<span class="error">{{ $message }}</span>@enderror</label>
            <label class="field"><span>{{ __('Confirm new password') }}</span><input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label>
            <button type="submit">{{ __('Save new password') }}</button>
        </form>
    </main>
</body>
</html>
