<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login &middot; {{ config('app.name') }}</title>
    {{-- Desain disamakan dengan halaman login Data Center (datacenter-msja) --}}
    <style>
        @foreach ([400, 500, 600, 700] as $tebal)
        @font-face { font-family: 'Plus Jakarta Sans'; font-weight: {{ $tebal }}; font-display: swap; src: url('{{ asset("fonts/plus-jakarta-sans-{$tebal}.woff2") }}') format('woff2'); }
        @endforeach

        *, *::before, *::after { box-sizing: border-box; }
        h1, h2, p { margin: 0; }
        body { margin: 0; background: #f8fafc; color: #1e293b; font: 400 16px/1.5 'Plus Jakarta Sans', Inter, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        button, input { font: inherit; color: inherit; }
        :focus-visible { outline: 2px solid #14b8a6; outline-offset: 2px; }

        .halaman { min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1fr); }

        /* Kiri: hero */
        .hero {
            position: relative; overflow: hidden; min-height: 440px; padding: 48px; color: #fff;
            display: flex; flex-direction: column; justify-content: space-between; gap: 24px;
            background:
                radial-gradient(circle at 20% 20%, rgba(20,184,166,.30), transparent 50%),
                radial-gradient(circle at 80% 30%, rgba(16,185,129,.20), transparent 55%),
                radial-gradient(circle at 60% 100%, rgba(56,189,248,.14), transparent 60%),
                linear-gradient(135deg, #0f172a 0%, #062275 68%, #0d1e94 100%);
        }
        .hero::before, .hero::after { content: ''; position: absolute; width: 384px; height: 384px; border-radius: 50%; background: rgba(255,255,255,.05); filter: blur(64px); }
        .hero::before { top: -96px; right: -96px; }
        .hero::after { bottom: -128px; left: -48px; }
        .hero > * { position: relative; z-index: 1; }
        .logo { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; background: rgba(255,255,255,.95); color: #062275; box-shadow: 0 4px 24px -8px rgba(13,148,136,.12); }
        .sambutan { max-width: 576px; }
        .sambutan h1 { font-size: 36px; line-height: 1.25; font-weight: 700; }
        .sambutan p { margin-top: 16px; font-size: 18px; line-height: 1.625; color: rgba(255,255,255,.85); }
        .hak-cipta { font-size: 12px; line-height: 16px; color: rgba(255,255,255,.7); }

        /* Kanan: form */
        .panel { display: flex; align-items: center; justify-content: center; padding: 24px; }
        .isi { width: 100%; max-width: 448px; }
        .isi h2 { font-size: 30px; line-height: 36px; font-weight: 700; color: #0f172a; }
        .keterangan { margin-top: 6px; font-size: 14px; line-height: 20px; color: #64748b; }
        .galat { margin-top: 16px; padding: 12px; border: 1px solid #fde68a; border-radius: 8px; background: #fffbeb; color: #92400e; font-size: 14px; line-height: 20px; }
        form { margin-top: 32px; display: grid; gap: 20px; font-size: 14px; line-height: 20px; }
        .label { display: block; margin-bottom: 6px; font-weight: 500; color: #334155; }
        .input { display: block; width: 100%; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.05); transition: border-color .15s, box-shadow .15s; }
        .input::placeholder { color: #64748b; opacity: 1; }
        .input:focus { outline: 0; border-color: #14b8a6; box-shadow: 0 0 0 2px #ccfbf1; }
        .sandi { position: relative; }
        .sandi .input { padding-right: 40px; }
        .sandi .input::-ms-reveal { display: none; }
        .lihat { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: grid; padding: 4px; border: 0; border-radius: 6px; background: none; color: #64748b; cursor: pointer; }
        .lihat:hover, .lihat[aria-pressed="true"] { color: #0f766e; }
        .ingat { display: flex; align-items: center; gap: 8px; color: #475569; }
        .ingat input { width: 16px; height: 16px; margin: 0; accent-color: #8b55f9; }
        .tombol {
            width: 100%; padding: 12px 16px; border: 0; border-radius: 12px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            font-size: 16px; line-height: 24px; font-weight: 600; color: #fff;
            background: linear-gradient(135deg, #14b8a6 0%, #059669 100%) 0 0 / 200% 200%;
            box-shadow: 0 4px 24px -8px rgba(13,148,136,.12);
            transition: background-position .35s, transform .15s, box-shadow .25s;
        }
        .tombol:hover { background-position: 100% 0; transform: translateY(-1px); box-shadow: 0 8px 30px -6px rgba(13,148,136,.35); }
        .tombol span { transition: transform .15s; }
        .tombol:hover span { transform: translateX(4px); }
        .bantuan { margin-top: 32px; text-align: center; font-size: 12px; line-height: 16px; color: #64748b; }

        @media (min-width: 640px) { .panel { padding: 48px; } }
        @media (min-width: 1024px) { .halaman { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); } }
        @media (min-width: 1280px) { .sambutan h1 { font-size: 48px; line-height: 1; } }
    </style>
</head>
<body>
<div class="halaman">
    <div class="hero">
        <div class="logo">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M2 21h20M8 7h4M8 11h4M8 15h4"/></svg>
        </div>

        <div class="sambutan">
            <h1>Selamat datang di {{ config('app.name') }}.</h1>
            <p>Kelola inventaris, peminjaman, pemeliharaan, dan pengadaan dalam satu sistem terpadu.</p>
        </div>

        <div class="hak-cipta">© {{ date('Y') }} {{ config('app.name') }}</div>
    </div>

    <div class="panel">
        <div class="isi">
            <h2>Login SARPRAS</h2>
            <p class="keterangan">Sistem Informasi Sarana &amp; Prasarana.</p>

            @if ($errors->any())
                <div class="galat" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Masukkan email Anda" autocomplete="username" required autofocus>
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <div class="sandi">
                        <input class="input" type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                        <button class="lihat" type="button" id="lihat" aria-label="Tampilkan password" aria-pressed="false">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <label class="ingat"><input type="checkbox" name="remember"> Ingat saya di perangkat ini</label>
                <button class="tombol" type="submit">Login <span aria-hidden="true">→</span></button>
            </form>

            <p class="bantuan">Lupa password? Hubungi administrator sistem.</p>
        </div>
    </div>
</div>

<script>
    document.getElementById('lihat').addEventListener('click', function () {
        const sandi = document.getElementById('password');
        const tampil = sandi.type === 'password';
        sandi.type = tampil ? 'text' : 'password';
        this.setAttribute('aria-pressed', tampil);
    });
</script>
</body>
</html>
