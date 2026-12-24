<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Christmas Greeting Inbox</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, sans-serif; color: #342c29; background: #f8f1e7; }
        body { max-width: 960px; margin: 0 auto; padding: 2rem 1rem; }
        h1 { margin-bottom: 0.25rem; }
        .count { color: #766a63; margin-bottom: 2rem; }
        .greeting { border: 1px solid #dacfc1; border-radius: 12px; background: white; padding: 1rem 1.25rem; margin-bottom: 1rem; }
        .greeting__meta { color: #766a63; font-size: 0.875rem; margin-bottom: 0.5rem; }
        .greeting__message { white-space: pre-wrap; margin: 0; }
        nav { margin-top: 2rem; }
    </style>
</head>
<body>
    <h1>Christmas Greeting Inbox</h1>
    <p class="count">{{ $greetings->total() }} greeting{{ $greetings->total() === 1 ? '' : 's' }}</p>

    @forelse ($greetings as $greeting)
        <article class="greeting">
            <div class="greeting__meta">
                {{ $greeting->visitor_name ?: 'Anonymous' }}
                · {{ $greeting->created_at->timezone(config('app.timezone'))->toDayDateTimeString() }}
            </div>
            <p class="greeting__message">{{ $greeting->message }}</p>
        </article>
    @empty
        <p>No greetings yet.</p>
    @endforelse

    {{ $greetings->links() }}
</body>
</html>
