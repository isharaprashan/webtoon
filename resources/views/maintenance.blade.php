<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Under maintenance — {{ $site->site_name }}</title>
    <link rel="icon" href="{{ $site->favicon_url }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; font-family: 'Plus Jakarta Sans', sans-serif; background: #fff7f4; color: #1f2937; text-align: center; }
        .box { max-width: 30rem; }
        .icon { width: 72px; height: 72px; border-radius: 20px; display: inline-grid; place-items: center; font-size: 2rem; color: #fff; background: linear-gradient(135deg, #ff7a45, #ff3d2e); margin-bottom: 1.25rem; }
        h1 { font-size: 1.6rem; font-weight: 800; margin: 0 0 .5rem; }
        p { color: #6b7280; line-height: 1.7; margin: 0 0 .5rem; }
        a { color: #ff5a36; font-weight: 600; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon"><i class="bi bi-tools"></i></div>
        <h1>{{ $site->site_name }} is getting an update</h1>
        <p>We're doing some maintenance and will be back shortly. Thanks for your patience!</p>
        <p lang="si">අපි නඩත්තු කටයුතු සිදු කරමින් සිටිමු. ඉක්මනින් නැවත හමුවෙමු!</p>
        @if($site->contact_email)<p>Questions? <a href="mailto:{{ $site->contact_email }}">{{ $site->contact_email }}</a></p>@endif
    </div>
</body>
</html>
