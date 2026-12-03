@if(session('cambiar_password'))
    <div role="alert" style="background:#fef3c7;border:2px solid #f59e0b;color:#78350f;border-radius:10px;padding:14px 18px;margin:0 0 18px;font-size:17px;font-weight:700;line-height:1.5">
        ⚠ Estás usando una contraseña inicial del sistema. Cámbiala cuanto antes
        @if(auth()->check() && in_array(auth()->user()->role, ['admin','sistemas']) && \Illuminate\Support\Facades\Route::has('admin.usuarios.index'))
            desde <a href="{{ route('admin.usuarios.index') }}" style="color:#92400e;text-decoration:underline">Usuarios</a>.
        @else
            (pide a sistemas que lo haga).
        @endif
    </div>
@endif
