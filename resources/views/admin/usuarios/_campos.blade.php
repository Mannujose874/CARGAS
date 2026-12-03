{{-- Campos compartidos por crear y editar usuario.
     Variables: $usuario (modelo o null), $editar (bool) --}}
@php
    $rolActual = old('role', $usuario->role ?? '');
    $roles = [
        'admin' => [
            'titulo' => 'Administrador',
            'desc' => 'Administra usuarios y permisos de gestores, ve procesos y logs, y consulta el CRM.',
        ],
        'sistemas' => [
            'titulo' => 'Sistemas',
            'desc' => 'Realiza las cargas de cartera, ve procesos y logs, administra permisos de gestores y consulta el CRM.',
        ],
        'gestor' => [
            'titulo' => 'Gestor',
            'desc' => 'Solo consulta el CRM, en las carteras y con los datos que se le autoricen.',
        ],
    ];
@endphp

<div class="us-campo">
    <label for="name">Nombre completo</label>
    <input class="us-input {{ $errors->has('name') ? 'us-con-error' : '' }}"
           type="text" id="name" name="name"
           value="{{ old('name', $usuario->name ?? '') }}"
           autocomplete="name" required>
    @error('name') <div class="us-error">⚠ {{ $message }}</div> @enderror
</div>

<div class="us-campo">
    <label for="email">Correo electrónico</label>
    <input class="us-input {{ $errors->has('email') ? 'us-con-error' : '' }}"
           type="email" id="email" name="email"
           value="{{ old('email', $usuario->email ?? '') }}"
           autocomplete="off" required>
    <div class="us-ayuda">Con este correo entra al sistema.</div>
    @error('email') <div class="us-error">⚠ {{ $message }}</div> @enderror
</div>

<div class="us-campo">
    <label for="password">{{ $editar ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</label>
    <div class="us-pass">
        <input class="us-input {{ $errors->has('password') ? 'us-con-error' : '' }}"
               type="password" id="password" name="password"
               autocomplete="new-password" {{ $editar ? '' : 'required' }}>
        <button type="button" class="us-eye" data-ver="password" aria-label="Mostrar u ocultar contraseña">Mostrar</button>
    </div>
    <div class="us-ayuda">
        {{ $editar ? 'Déjala vacía si no quieres cambiarla. ' : '' }}Mínimo 8 caracteres.
    </div>
    @error('password') <div class="us-error">⚠ {{ $message }}</div> @enderror
</div>

<div class="us-campo">
    <label for="password_confirmation">{{ $editar ? 'Confirmar nueva contraseña' : 'Confirmar contraseña' }}</label>
    <div class="us-pass">
        <input class="us-input" type="password" id="password_confirmation"
               name="password_confirmation" autocomplete="new-password" {{ $editar ? '' : 'required' }}>
        <button type="button" class="us-eye" data-ver="password_confirmation" aria-label="Mostrar u ocultar confirmación">Mostrar</button>
    </div>
</div>

<div class="us-campo">
    <label>Rol</label>
    <div class="us-roles">
        @foreach($roles as $valor => $info)
            <label class="us-rol {{ $rolActual === $valor ? 'marcado' : '' }}">
                <input type="radio" name="role" value="{{ $valor }}" {{ $rolActual === $valor ? 'checked' : '' }} required>
                <span>
                    <span class="us-rol-titulo">{{ $info['titulo'] }}</span>
                    <span class="us-rol-desc">{{ $info['desc'] }}</span>
                </span>
            </label>
        @endforeach
    </div>
    @error('role') <div class="us-error">⚠ {{ $message }}</div> @enderror
</div>

<script>
(function () {
    document.querySelectorAll('[data-ver]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var campo = document.getElementById(btn.dataset.ver);
            var oculto = campo.type === 'password';
            campo.type = oculto ? 'text' : 'password';
            btn.textContent = oculto ? 'Ocultar' : 'Mostrar';
        });
    });

    document.querySelectorAll('.us-rol input').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.us-rol').forEach(function (r) {
                r.classList.toggle('marcado', r.querySelector('input').checked);
            });
        });
    });
})();
</script>
