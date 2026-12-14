<?php
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Klinik Pratama Sehati</title>
<link rel="icon" type="image/png" href="<?php echo ASSET_URL; ?>images/logo.png">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root{
    --brand-1:#0b3fa8; --brand-2:#155eef; --brand-3:#0ea5a5; --brand-4:#6d28d9;
    --ink:#12162b; --muted:#7d859a;
  }
  *{ box-sizing:border-box; }
  html, body{ height:100%; margin:0; }
  body{
    min-height:100vh;
    display:flex; align-items:center; justify-content:center;
    font-family:"Plus Jakarta Sans","Segoe UI",Roboto,-apple-system,sans-serif;
    background:#0a1e42;
    overflow:hidden;
    position:relative;
  }

  /* ===== Animated aurora background ===== */
  .aurora{ position:fixed; inset:0; overflow:hidden; z-index:0; }
  .aurora span{
    position:absolute; border-radius:50%; filter:blur(90px); opacity:.55;
    animation: drift 18s ease-in-out infinite;
  }
  .aurora span:nth-child(1){ width:620px; height:620px; background:#155eef; top:-220px; left:-160px; animation-duration:20s; }
  .aurora span:nth-child(2){ width:520px; height:520px; background:#0ea5a5; bottom:-200px; right:-140px; animation-duration:24s; animation-delay:-4s; }
  .aurora span:nth-child(3){ width:420px; height:420px; background:#6d28d9; top:30%; right:8%; animation-duration:22s; animation-delay:-9s; }
  .aurora span:nth-child(4){ width:340px; height:340px; background:#0b3fa8; bottom:10%; left:12%; animation-duration:26s; animation-delay:-13s; }

  @keyframes drift{
    0%,100%{ transform: translate(0,0) scale(1); }
    33%{ transform: translate(40px,-30px) scale(1.08); }
    66%{ transform: translate(-30px,25px) scale(.96); }
  }

  .noise{
    position:fixed; inset:0; z-index:1; pointer-events:none; opacity:.05;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='90' height='90'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
  }

  /* Floating medical glyphs scattered around */
  .glyph{
    position:fixed; z-index:1; color:rgba(255,255,255,.10); pointer-events:none;
    animation: bob 7s ease-in-out infinite;
  }
  .glyph.g1{ top:12%; left:9%; font-size:2.6rem; animation-delay:0s; }
  .glyph.g2{ bottom:16%; left:16%; font-size:2rem; animation-delay:-2s; }
  .glyph.g3{ top:18%; right:12%; font-size:2.2rem; animation-delay:-4s; }
  .glyph.g4{ bottom:10%; right:9%; font-size:3rem; animation-delay:-1.5s; }
  @keyframes bob{ 0%,100%{ transform:translateY(0) rotate(0deg);} 50%{ transform:translateY(-18px) rotate(6deg);} }

  /* ===== Glass card ===== */
  .stage{ position:relative; z-index:2; width:100%; max-width:420px; padding:1.5rem; animation: cardIn .7s cubic-bezier(.2,.8,.2,1) both; }
  @keyframes cardIn{ from{ opacity:0; transform:translateY(24px) scale(.97);} to{ opacity:1; transform:translateY(0) scale(1);} }

  .glass{
    position:relative;
    background: rgba(255,255,255,.92);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1px solid rgba(255,255,255,.5);
    border-radius: 1.6rem;
    padding: 2.3rem 2.1rem 2rem;
    box-shadow: 0 30px 60px rgba(3,14,40,.45), 0 0 0 1px rgba(255,255,255,.05) inset;
  }

  .brand-row{ display:flex; flex-direction:column; align-items:center; text-align:center; margin-bottom:1.6rem; }
  .logo-ring{
    width:72px; height:72px; border-radius:50%; padding:3px;
    background: conic-gradient(from 0deg, var(--brand-2), var(--brand-4), var(--brand-3), var(--brand-2));
    margin-bottom: .9rem; animation: spin 6s linear infinite;
  }
  @keyframes spin{ to{ transform:rotate(360deg); } }
  .logo-ring .logo-inner{
    width:100%; height:100%; border-radius:50%; background:#fff;
    display:flex; align-items:center; justify-content:center; overflow:hidden;
    animation: spin-rev 6s linear infinite;
  }
  @keyframes spin-rev{ to{ transform:rotate(-360deg); } }
  .logo-inner img{ width:82%; height:82%; object-fit:contain; }

  .brand-row h1{
    font-size:1.3rem; font-weight:800; margin:0 0 .25rem; letter-spacing:-.01em;
    background: linear-gradient(90deg, var(--brand-1), var(--brand-2) 45%, var(--brand-4));
    -webkit-background-clip:text; background-clip:text; color:transparent;
  }
  .brand-row p{ margin:0; font-size:.82rem; color:var(--muted); }

  .chip-row{ display:flex; gap:.5rem; justify-content:center; margin:1.1rem 0 .3rem; flex-wrap:wrap; }
  .chip{
    display:flex; align-items:center; gap:.35rem;
    font-size:.68rem; font-weight:600; color:var(--brand-1);
    background: linear-gradient(135deg,#eaf3ff,#eafbf8);
    border:1px solid #dbeafd; padding:.32rem .6rem; border-radius:2rem;
  }
  .chip i{ font-size:.78rem; }

  hr.sep{ border:none; border-top:1px solid #e9edf5; margin:1.3rem 0 1.4rem; }

  .alert-modern{
    display:flex; align-items:flex-start; gap:.55rem;
    background:#fdecec; border:1px solid #f6c6c6; color:#9c2b2b;
    border-radius:.75rem; padding:.65rem .85rem; font-size:.83rem; margin-bottom:1.2rem;
  }

  /* Floating label fields */
  .f-field{ position:relative; margin-bottom:1.3rem; }
  .f-field input{
    width:100%; border:1.5px solid #e2e7f0; border-radius:.9rem;
    background:#fbfcfe; padding:1.15rem .95rem .5rem 2.7rem;
    font-size:.95rem; color:var(--ink); outline:none;
    transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
  }
  .f-field input:focus{
    border-color: var(--brand-2); background:#fff;
    box-shadow: 0 0 0 4px rgba(21,101,192,.12);
  }
  .f-field label{
    position:absolute; left:2.7rem; top:.95rem; font-size:.9rem; color:#9aa4b5;
    pointer-events:none; transition: all .16s ease; background:transparent;
  }
  .f-field input:focus + label,
  .f-field input:not(:placeholder-shown) + label{
    top:.4rem; left:2.7rem; font-size:.66rem; font-weight:700; color: var(--brand-2);
    letter-spacing:.02em; text-transform:uppercase;
  }
  .f-field .f-icon{
    position:absolute; left:.95rem; top:0; bottom:0; display:flex; align-items:center;
    color:#9aa4b5; font-size:1rem; transition: color .16s ease;
  }
  /* Placeholder asli hanya tampil saat fokus (saat label sudah naik) agar tidak menimpa label */
  .f-field input::placeholder{ color:transparent; }
  .f-field input:focus::placeholder{ color:#b4bccb; }
  .f-field input:focus ~ .f-icon{ color: var(--brand-2); }
  .f-field .toggle-eye{
    position:absolute; right:.5rem; top:0; bottom:0; display:flex; align-items:center;
    border:none; background:transparent; color:#9aa4b5; cursor:pointer; padding:0 .6rem;
  }
  .f-field .toggle-eye:hover{ color: var(--brand-2); }

  .btn-login{
    width:100%; border:none; color:#fff; font-weight:700; font-size:.95rem;
    padding:.85rem 1rem; border-radius:.9rem; letter-spacing:.01em;
    background: linear-gradient(120deg, var(--brand-2), var(--brand-4) 55%, var(--brand-3));
    background-size:200% 100%; background-position:0% 0;
    box-shadow: 0 12px 26px rgba(21,101,192,.32);
    transition: background-position .5s ease, transform .15s ease, box-shadow .15s ease;
    cursor:pointer;
  }
  .btn-login:hover{ background-position:100% 0; transform:translateY(-2px); box-shadow:0 16px 32px rgba(21,101,192,.4); }
  .btn-login:active{ transform:translateY(0); }

  .demo-hint{
    display:flex; align-items:flex-start; gap:.5rem; margin-top:1.3rem;
    background: linear-gradient(135deg,#f2f8ff,#f5f0fd);
    border:1px dashed #d7d2f5; border-radius:.8rem; padding:.65rem .85rem;
    font-size:.76rem; color:#5b6172;
  }
  .demo-hint i{ color:var(--brand-4); margin-top:1px; }

  .foot-copy{ text-align:center; font-size:.76rem; color:rgba(255,255,255,.65); margin-top:1.3rem; }

  @media (max-width:420px){
    .glass{ padding:1.9rem 1.4rem 1.7rem; border-radius:1.3rem; }
    .glyph{ display:none; }
  }
</style>
</head>
<body>

<div class="aurora"><span></span><span></span><span></span><span></span></div>
<div class="noise"></div>
<i class="bi bi-heart-pulse glyph g1"></i>
<i class="bi bi-capsule glyph g2"></i>
<i class="bi bi-clipboard2-pulse glyph g3"></i>
<i class="bi bi-shield-check glyph g4"></i>

<div class="stage">
  <div class="glass">
    <div class="brand-row">
      <div class="logo-ring"><div class="logo-inner"><img src="<?php echo ASSET_URL; ?>images/logo.png" alt="<?php echo e(APP_NAME); ?>"></div></div>
      <h1>Klinik Pratama Sehati</h1>
      <p>Sistem Informasi &middot; Masuk untuk melanjutkan</p>
      <div class="chip-row">
        <span class="chip"><i class="bi bi-lightning-charge-fill"></i> Real-time</span>
        <span class="chip"><i class="bi bi-shield-lock-fill"></i> Aman</span>
        <span class="chip"><i class="bi bi-graph-up-arrow"></i> Terintegrasi</span>
      </div>
    </div>

    <hr class="sep">

    <?php if ($error): ?>
      <div class="alert-modern">
        <i class="bi bi-exclamation-triangle-fill"></i> <span><?php echo e($error); ?></span>
      </div>
    <?php endif; ?>

    <form action="proses_login.php" method="POST" autocomplete="off">
      <?php echo csrfField(); ?>

      <div class="f-field">
        <i class="bi bi-person f-icon"></i>
        <input type="text" name="username" id="loginUsername" placeholder="Masukkan username" autocomplete="username" required autofocus>
        <label for="loginUsername">Username</label>
      </div>

      <div class="f-field">
        <i class="bi bi-lock f-icon"></i>
        <input type="password" name="password" id="loginPassword" placeholder="Masukkan password" autocomplete="current-password" required style="padding-right:2.6rem;">
        <label for="loginPassword">Password</label>
        <button class="toggle-eye" type="button" onclick="
          var i=document.getElementById('loginPassword');
          var open = i.type==='password';
          i.type = open ? 'text' : 'password';
          this.querySelector('i').className = open ? 'bi bi-eye-slash' : 'bi bi-eye';
        "><i class="bi bi-eye"></i></button>
      </div>

      <button type="submit" class="btn-login">
        <i class="bi bi-box-arrow-in-right"></i> Masuk
      </button>
    </form>

    <div class="demo-hint">
      <i class="bi bi-info-circle"></i> <span>Segera ganti password default setelah login pertama kali melalui menu Pengguna.</span>
    </div>
  </div>

  <p class="foot-copy">&copy; <?php echo date('Y'); ?> Klinik Pratama Sehati — Seluruh hak cipta dilindungi.</p>
</div>

</body>
</html>
