<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
    :root { --navy:#16294f; --navy2:#0f1d3a; --red:#c4262d; --bg:#f1f4f9; --ink:#1d2b4f; --muted:#6b7694; }
    body { background:var(--bg); color:var(--ink); font-family:"Segoe UI",system-ui,-apple-system,Roboto,Arial,sans-serif; }

    /* Sidebar */
    .sidebar { position:fixed; inset:0 auto 0 0; width:260px; background:linear-gradient(180deg,var(--navy),var(--navy2)); color:#fff; display:flex; flex-direction:column; z-index:1040; transition:transform .2s; }
    .brand { padding:22px 0 14px; margin:0 16px; text-align:center; border-bottom:1px solid rgba(255,255,255,.18); }
    .brand-logo { width:60px; height:60px; border-radius:50%; background:var(--red); display:inline-flex; align-items:center; justify-content:center; font-size:28px; color:#fff; }
    .brand h6 { margin:10px 0 0; font-weight:800; letter-spacing:.5px; }
    .brand small { letter-spacing:4px; opacity:.8; }
    .menu { list-style:none; margin:14px 8px; padding:0; flex:1; overflow-y:auto; }
    .menu a, .menu button { display:flex; align-items:center; gap:12px; width:100%; padding:11px 14px; margin-bottom:4px; border:0; background:transparent; border-radius:8px; color:#e8ecf7; text-decoration:none; font-size:.95rem; text-align:left; }
    .menu a:hover, .menu button:hover { background:rgba(255,255,255,.09); color:#fff; }
    .menu a.active { background:var(--red); color:#fff; font-weight:600; }
    .menu a.disabled { opacity:.4; pointer-events:none; }
    .menu i { font-size:1.15rem; width:22px; text-align:center; }
    .menu-bottom { margin:0 16px; padding:12px 0 18px; border-top:1px solid rgba(255,255,255,.18); }
    .menu-bottom button { color:#ff8b90; }

    /* Konten */
    .main { margin-left:260px; min-height:100vh; display:flex; flex-direction:column; }
    .topbar { background:#fff; padding:12px 24px; display:flex; align-items:center; gap:14px; box-shadow:0 1px 4px rgba(20,40,80,.08); }
    .topbar .judul { line-height:1.2; }
    .topbar .judul small { color:var(--muted); }
    .avatar { width:34px; height:34px; border-radius:50%; background:var(--navy); color:#fff; display:inline-flex; align-items:center; justify-content:center; font-weight:700; }
    .content { padding:28px; flex:1; }
    .page-title { font-weight:800; color:var(--navy); }
    .accent { width:44px; height:3px; background:var(--red); border-radius:2px; margin:6px 0 14px; }
    .card-soft { background:#fff; border:0; border-radius:12px; box-shadow:0 2px 10px rgba(20,40,80,.07); }
    .stat { border-left:5px solid var(--c); padding:18px; display:flex; align-items:center; gap:14px; }
    .stat .ikon { width:52px; height:52px; border-radius:50%; background:var(--c); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
    .stat .angka { font-size:1.8rem; font-weight:800; line-height:1.1; }
    .btn-dojo { background:var(--red); border-color:var(--red); color:#fff; }
    .btn-dojo:hover { background:#a81f25; border-color:#a81f25; color:#fff; }
    .table thead th { color:var(--muted); font-size:.85rem; font-weight:600; border-bottom-width:1px; }
    .footer { padding:14px 28px; color:var(--muted); font-size:.85rem; border-top:1px solid #e1e6f0; display:flex; justify-content:space-between; }
    @media (max-width: 991px) {
        .sidebar { transform:translateX(-100%); }
        .sidebar.open { transform:none; }
        .main { margin-left:0; }
        .content { padding:18px; }
    }

    /* Login */
    .login-wrap { min-height:100vh; display:grid; grid-template-columns:1fr 1fr; }
    .login-brand { background:linear-gradient(135deg,var(--navy),var(--navy2)); color:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:40px; position:relative; overflow:hidden; }
    .login-brand::after { content:""; position:absolute; right:-70px; top:-10%; height:120%; width:90px; background:var(--red); transform:skewX(-14deg); opacity:.9; }
    .login-brand .brand-logo { width:96px; height:96px; font-size:46px; }
    .login-brand h1 { font-weight:800; margin:16px 0 0; letter-spacing:1px; }
    .login-brand .kediri { letter-spacing:8px; opacity:.85; }
    .login-brand .motto { font-style:italic; margin:22px 0 14px; }
    .login-brand .sys { border-top:1px solid rgba(255,255,255,.3); border-bottom:1px solid rgba(255,255,255,.3); padding:12px 0; font-size:.9rem; max-width:340px; }
    .login-panel { display:flex; align-items:center; justify-content:center; padding:30px; }
    .login-card { width:100%; max-width:430px; background:#fff; border-radius:16px; padding:34px; box-shadow:0 10px 40px rgba(20,40,80,.12); }
    @media (max-width: 767px) { .login-wrap { grid-template-columns:1fr; } .login-brand { padding:28px; } .login-brand::after { display:none; } }
</style>