<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->title }}</title>
    @php
        $theme = $page->theme;
        $colors = [
            'primary' => $page->color_overrides['primary_color'] ?? $theme->primary_color ?? '#000000',
            'secondary' => $page->color_overrides['secondary_color'] ?? $theme->secondary_color ?? '#666666',
            'bg' => $page->color_overrides['background_color'] ?? $theme->background_color ?? '#ffffff',
            'text' => $page->color_overrides['text_color'] ?? $theme->text_color ?? '#111111',
        ];
        $content = $page->content_json ?? [];
    @endphp
    <style>
        :root {
            --color-primary: {{ $colors['primary'] }};
            --color-secondary: {{ $colors['secondary'] }};
            --color-bg: {{ $colors['bg'] }};
            --color-text: {{ $colors['text'] }};
        }
        body { background: var(--color-bg); color: var(--color-text); font-family: system-ui, sans-serif; margin: 0; }
        header { padding: 20px; background: var(--color-primary); color: #fff; display:flex; align-items:center; gap:12px; }
        header img { height:48px; }
        header img { height: 40px; }
        main { padding: 24px; max-width: 960px; margin: 0 auto; }
        .btn { background: var(--color-secondary); color: #fff; padding: 10px 16px; border-radius: 6px; text-decoration: none; }
        .hero { padding: 40px 0; }
        .hero h1 { margin: 0 0 8px; }
        .section { padding: 24px 0; border-top: 1px solid #e5e7eb; }
    </style>
</head>
<body>
@if (!empty($preview))
    <div style="background:#fef08a;color:#92400e;padding:8px 16px;text-align:center;">Preview mode — draft page not yet published.</div>
@endif
<header>
    @if ($page->logo_path)
        <img src="{{ asset('storage/'.$page->logo_path) }}" alt="logo">
    @endif
    <div>{{ $page->title }}</div>
    <div style="margin-left:auto;"><a class="btn" href="#">Contact</a></div>
</header>
<main>
    <section class="hero" @if($page->background_image_path) style="background:url('{{ asset('storage/'.$page->background_image_path) }}') center/cover;" @endif>
        <h1>{{ $content['hero_title'] ?? 'Welcome' }}</h1>
        <p>{{ $content['hero_subtitle'] ?? 'Your customizable page.' }}</p>
    </section>

    <section class="section">
        <h2>{{ $content['section_title'] ?? 'About' }}</h2>
        <p>{{ $content['section_body'] ?? 'Edit this content from your dashboard.' }}</p>
    </section>
</main>
</body>
</html>


