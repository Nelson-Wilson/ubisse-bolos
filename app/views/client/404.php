<!DOCTYPE html>
<!-- views/client/404.php -->
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Página não encontrada — Ubisse Bolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@800&family=Plus+Jakarta+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Plus Jakarta Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#1a0033,#2d0057,#8b0050);color:#fff;text-align:center;padding:24px}
        .box{max-width:480px}
        .icon{font-size:80px;margin-bottom:24px}
        h1{font-family:'Playfair Display',serif;font-size:80px;font-weight:800;color:#E91E8C;line-height:1}
        h2{font-size:22px;font-weight:700;margin:12px 0 8px}
        p{color:rgba(255,255,255,.7);margin-bottom:28px;font-size:16px;line-height:1.6}
        .btn{display:inline-flex;align-items:center;padding:12px 24px;border-radius:10px;background:#E91E8C;color:#fff;text-decoration:none;font-weight:700;font-size:15px;margin:0 6px;border:2px solid #E91E8C;transition:all 200ms}
        .btn:hover{background:transparent;color:#E91E8C}
        .btn-out{background:transparent;border-color:rgba(255,255,255,.4);color:rgba(255,255,255,.8)}
        .btn-out:hover{background:rgba(255,255,255,.1);border-color:#fff;color:#fff}
    </style>
</head>
<body>
<div class="box">
    <div class="icon"><img src="/img/logo-icon.png" style="width:80px;height:80px;object-fit:contain" alt=""></div>
    <h1>404</h1>
    <h2>Página não encontrada</h2>
    <p>Ops! Parece que esta página foi devorada antes de chegar. Não se preocupe, temos muitos outros sabores esperando por si!</p>
    <a href="/" class="btn"><img src="<?= APP_URL ?>/img/icons/arrow-right.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Voltar ao Início</a>
    <a href="/catalogo" class="btn btn-out"><img src="<?= APP_URL ?>/img/icons/cake.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Ver Catálogo</a>
</div>
</body>
</html>
