<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('images/cat.svg') }}" type="image/svg+xml">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Assistant - Marche-en-Famenne</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet"/>

    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/chat.tsx'])
</head>
<body class="bg-white font-sans text-neutral-900 antialiased dark:bg-neutral-950 dark:text-neutral-100">
    <div
        id="chat"
        data-props="{{ json_encode([
            'chat' => $chat,
            'newChatUrl' => route('chat.new'),
            'csrfToken' => csrf_token(),
        ]) }}"
    ></div>
</body>
</html>
