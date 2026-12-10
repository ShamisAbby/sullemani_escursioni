<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') – Sullemani Escursioni Zanzibar</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f5f9f8; color: #1f2b2b; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; }
        main { max-width: 34rem; }
        img { height: 72px; }
        h1 { font-family: Georgia, serif; font-weight: 400; color: #1c4f55; font-size: 2rem; margin: 24px 0 12px; }
        p { color: #5d6b6a; line-height: 1.6; font-size: 1.05rem; }
        a { display: inline-block; margin-top: 16px; background: #ae6433; color: #fff; padding: 12px 22px; border-radius: 999px; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
<main>
    <img src="/images/logo-mark.png" alt="Sullemani Escursioni Zanzibar">
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <a href="/">Torna alla home</a>
</main>
</body>
</html>
