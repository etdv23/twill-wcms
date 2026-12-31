<!doctype html>
<html lang="{{app()->currentLocale()}}">
<head>
    <title>{{ $item->title }}</title>
    {!! $vite(['resources/css/tw.css']) !!}
</head>
<body>
    <div class="wcms-preview preview-page">
        <main>
            <article @class(['prose px-4 py-8', 'mx-auto' => $item->contentTemplate()->contained, 'max-w-none' => ! $item->contentTemplate()->contained])>
                <h1>{{ $item->title }}</h1>
                {!! $item->content !!}
            </article>
            {!! \A17\Twill\Helpers\BlockRenderer::fromEditor($item, 'after_content')->render() !!}
        </main>
    </div>
    {!! $vite(['resources/assets/js/wcms-preview.js']) !!}
</body>
</html>
