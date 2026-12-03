<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BUJIC Cobranza · Iniciar sesión</title>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body { min-height: 100%; }

        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 18px;
            color: #0f172a;
            background: #f1f5f9;
        }

        .login {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* ===== Panel de marca ===== */
        .marca {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 28px;
            padding: 60px 56px;
            color: #fff;
            background: linear-gradient(200deg, #0a3a8f 0%, #001c63 70%);
            overflow: hidden;
        }
        .marca::before {
            content: '';
            position: absolute;
            width: 520px; height: 520px;
            right: -180px; bottom: -180px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(36, 207, 197, 0.35), rgba(36, 207, 197, 0) 70%);
        }
        .marca > * { position: relative; }

        .escudo {
            width: 84px; height: 84px;
            padding: 16px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.12);
            border: 2px solid rgba(255, 255, 255, 0.35);
        }

        .marca-nombre { font-size: 56px; font-weight: 800; letter-spacing: -1px; line-height: 1; }
        .marca-nombre span { font-weight: 300; color: #7ff0e8; }
        .marca-razon { font-size: 22px; font-weight: 600; line-height: 1.35; max-width: 460px; color: #e0f2fe; }
        .marca-linea { width: 72px; height: 5px; border-radius: 3px; background: #24cfc5; }
        .marca-texto { font-size: 19px; line-height: 1.6; max-width: 460px; color: #cbd5e1; }

        /* ===== Formulario ===== */
        .acceso {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 28px;
        }
        .tarjeta {
            width: 100%;
            max-width: 480px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 12px 36px rgba(15, 23, 42, 0.10);
        }
        .tarjeta h1 { font-size: 32px; font-weight: 800; margin-bottom: 8px; }
        .tarjeta .sub { font-size: 19px; color: #475569; margin-bottom: 28px; line-height: 1.5; }

        .aviso-error {
            display: flex;
            gap: 10px;
            background: #fee2e2;
            border: 2px solid #fca5a5;
            color: #991b1b;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 22px;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.4;
        }
        .aviso-error ul { list-style: none; }

        .campo { margin-bottom: 22px; }
        .campo label {
            display: block;
            margin-bottom: 8px;
            font-size: 19px;
            font-weight: 700;
            color: #0f172a;
        }
        .campo input[type="email"],
        .campo input[type="password"],
        .campo input[type="text"] {
            width: 100%;
            min-height: 56px;
            padding: 12px 16px;
            border: 2px solid #64748b;
            border-radius: 10px;
            font-size: 20px;
            font-family: inherit;
            color: #0f172a;
            background: #fff;
        }
        .campo input:focus { outline: 3px solid #93c5fd; border-color: #1d4ed8; }

        .con-ojo { position: relative; }
        .con-ojo input { padding-right: 120px !important; }
        .ojo {
            position: absolute;
            top: 7px; right: 7px;
            min-height: 42px;
            padding: 0 14px;
            border: 2px solid #94a3b8;
            border-radius: 8px;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
        .ojo:hover { background: #e2e8f0; }

        .recordar {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 26px;
            cursor: pointer;
            font-size: 19px;
            font-weight: 600;
        }
        .recordar input { width: 28px; height: 28px; accent-color: #1d4ed8; cursor: pointer; }

        .btn-entrar {
            width: 100%;
            min-height: 60px;
            border: none;
            border-radius: 12px;
            background: #1d4ed8;
            color: #fff;
            font-size: 21px;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
        }
        .btn-entrar:hover { background: #1e40af; }
        .btn-entrar:focus-visible, .ojo:focus-visible { outline: 4px solid #93c5fd; outline-offset: 3px; }

        .ayuda { margin-top: 24px; font-size: 16px; color: #475569; text-align: center; line-height: 1.5; }

        /* ===== Pantallas chicas ===== */
        @media (max-width: 900px) {
            .login { grid-template-columns: 1fr; }
            .marca { padding: 36px 28px; gap: 18px; }
            .escudo { width: 64px; height: 64px; padding: 12px; border-radius: 16px; }
            .marca-nombre { font-size: 40px; }
            .marca-razon { font-size: 19px; }
            .marca-texto, .marca-linea { display: none; }
            .tarjeta { padding: 28px 22px; }
        }
    </style>
</head>

<body>

<main class="login">

    {{-- ===== MARCA ===== --}}
    <section class="marca" aria-label="BUJIC Cobranza">

        <svg class="escudo" viewBox="0 0 64 64" fill="none" stroke="#fff" stroke-width="3.5"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M32 6 L54 14 V30 C54 44 44 54 32 58 C20 54 10 44 10 30 V14 Z"/>
            <path d="M32 18 V44"/>
            <path d="M22 24 H42"/>
            <path d="M22 24 L17 34 H27 Z"/>
            <path d="M42 24 L37 34 H47 Z"/>
            <path d="M26 44 H38"/>
        </svg>

        <div class="marca-nombre">BUJIC <span>Cobranza</span></div>
        <div class="marca-razon">Buró Jurídico Integral de Cobranza</div>
        <div class="marca-linea"></div>
        <p class="marca-texto">
            Consulta de carteras, información del deudor y seguimiento de tu gestión, en un solo lugar.
        </p>

    </section>

    {{-- ===== FORMULARIO ===== --}}
    <section class="acceso">

        <div class="tarjeta">

            <h1>Bienvenido</h1>
            <p class="sub">Ingresa con tu correo y tu contraseña.</p>

            @if (request()->query('expirada'))
                <div class="aviso-error" role="alert">
                    <span aria-hidden="true">⚠</span>
                    <ul><li>Tu sesión expiró por inactividad. Vuelve a iniciar sesión.</li></ul>
                </div>
            @endif

            @if ($errors->any())
                <div class="aviso-error" role="alert">
                    <span aria-hidden="true">⚠</span>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.process') }}">

                @csrf

                <div class="campo">
                    <label for="email">Correo electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="correo@ejemplo.com"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <div class="con-ojo">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="ojo" id="btnOjo" aria-label="Mostrar u ocultar contraseña">Mostrar</button>
                    </div>
                </div>

                

                <button type="submit" class="btn-entrar">Entrar</button>

            </form>

            <p class="ayuda">
                ¿No puedes entrar? Avisa al área de sistemas.
            </p>

        </div>

    </section>

</main>

<script>
    (function () {
        var campo = document.getElementById('password');
        var boton = document.getElementById('btnOjo');

        boton.addEventListener('click', function () {
            var oculto = campo.type === 'password';
            campo.type = oculto ? 'text' : 'password';
            boton.textContent = oculto ? 'Ocultar' : 'Mostrar';
        });
    })();
</script>

</body>
</html>
