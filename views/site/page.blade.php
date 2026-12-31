<!doctype html>
<html lang="{{app()->currentLocale()}}">
<head>
    <title>{{ $item->title }}</title>
    {!! $vite(['resources/css/tw.css']) !!}
</head>
<body>
    <div class="wcms-preview preview-page">
        <main>
            <div @class(['mx-auto max-w-7xl px-4' => $item->contentTemplate()->contained])>
                {!! $item->renderBlocks() !!}
            </div>
        </main>
    </div>
    {!! $vite(['resources/assets/js/wcms-preview.js']) !!}
</body>
</html>
