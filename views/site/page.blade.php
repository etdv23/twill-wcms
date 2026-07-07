<!doctype html>
<html lang="en">
<head>
    <title>{{ $item->title }}</title>
</head>
<body>
    <div class="wcms-preview preview-page">
        <main>
            {!! $item->renderBlocks() !!}
        </main>
    </div>
</body>
</html>