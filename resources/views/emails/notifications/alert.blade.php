<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $alert->title }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #F5F5F4; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 40px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 16px; overflow: hidden; border: 1px solid #E5E5E4; }
        .body { padding: 32px 36px; }
        h1 { color: #1C1917; font-size: 18px; font-weight: 600; margin: 0 0 16px; }
        p { font-size: 14px; color: #57534E; line-height: 1.6; margin: 0 0 16px; }
        ul { margin: 0 0 20px; padding: 16px 20px 16px 36px; background: #FAFAF9; border: 1px solid #E5E5E4; border-radius: 12px; }
        li { font-size: 14px; color: #1C1917; line-height: 1.6; }
        .btn { display: inline-block; padding: 12px 24px; border-radius: 10px; font-size: 14px; font-weight: 600; text-decoration: none; background: #D97706; color: #fff; }
        .footer { padding: 18px 36px; border-top: 1px solid #F5F5F4; }
        .footer p { font-size: 12px; color: #A8A29E; margin: 0; }
        .footer a { color: #78716C; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="body">
                <h1>{{ $alert->title }}</h1>
                <p>Dear {{ $recipientName }},</p>
                <p>{{ $alert->body }}</p>
                @if($alert->items)
                    <ul>
                        @foreach($alert->items as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ $alert->url }}" class="btn">{{ $alert->actionLabel }}</a>
            </div>
            <div class="footer">
                <p>ResearchFlow. <a href="{{ route('settings.notifications') }}">Choose which emails you receive</a>.</p>
            </div>
        </div>
    </div>
</body>
</html>
