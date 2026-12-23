<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') | وكالة بريق للتسويق الإلكتروني</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:radial-gradient(circle at 20% 10%,#2a1260 0,#12082e 55%,#0a0520 100%);font-family:'Tajawal','Segoe UI',Tahoma,sans-serif;color:#fff}
        .card{width:100%;max-width:520px;text-align:center;background:rgba(255,255,255,.04);border:1px solid rgba(255,159,28,.25);border-radius:24px;padding:40px 28px;box-shadow:0 20px 60px rgba(0,0,0,.45)}
        .code{font-size:72px;font-weight:900;line-height:1;background:linear-gradient(135deg,#ffb000,#ff7a00);-webkit-background-clip:text;background-clip:text;color:transparent;margin:0 0 8px}
        h1{font-size:22px;margin:0 0 10px}
        p{color:#c9c3de;line-height:1.9;margin:0 0 22px;font-size:15px}
        .actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
        a,button{font:inherit;cursor:pointer;text-decoration:none;border-radius:14px;padding:11px 22px;font-weight:800;font-size:14px;border:1px solid rgba(255,159,28,.5);transition:.2s}
        .primary{background:linear-gradient(135deg,#ffb000,#ff7a00);color:#1a0b3d;border:0}
        .ghost{background:transparent;color:#ffb000}
        a:hover,button:hover{filter:brightness(1.1);transform:translateY(-1px)}
        details{margin-top:22px;text-align:left;direction:ltr;background:rgba(0,0,0,.35);border-radius:12px;padding:12px 14px;font-size:12px;color:#d8d2ee;word-break:break-word}
        summary{cursor:pointer;color:#ffb000;font-weight:700;direction:rtl;text-align:right}
    </style>
</head>
<body>
    <main class="card">
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a class="primary" href="{{ url('/dashboard') }}">العودة للوحة التحكم</a>
            <a class="ghost" href="{{ url('/') }}">الصفحة الرئيسية</a>
            <button class="ghost" type="button" onclick="history.length>1?history.back():location.href='/'">رجوع</button>
        </div>
        @yield('details')
    </main>
</body>
</html>
