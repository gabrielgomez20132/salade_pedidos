@extends('layout')
@section('content')
<div class="loginwrap">
    <form method="post" action="{{ route('login') }}" class="login">
        @csrf
        <div class="logo">🥗</div>
        <h2>Salade Gourmet</h2>
        <p class="sub">Panel de pedidos</p>
        <label for="password">Clave</label>
        <div style="position:relative">
            <input type="password" id="password" name="password" autofocus placeholder="Ingresá la clave del panel" autocomplete="current-password" style="padding-right:48px">
            <button type="button" id="eye" aria-label="Mostrar la clave" title="Mostrar la clave" style="position:absolute;right:6px;top:50%;transform:translateY(-50%);width:38px;height:38px;border:0;background:none;cursor:pointer;color:#5d6b61;display:grid;place-items:center;padding:0">
                <svg id="eyeOn" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg id="eyeOff" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="M17.9 17.9A10.6 10.6 0 0 1 12 19c-6.4 0-10-7-10-7a18 18 0 0 1 4.1-5M9.9 5.2A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.2 3.2M1 1l22 22M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
        </div>
        @error('password') <p class="err">{{ $message }}</p> @enderror
        <button class="btn">Entrar</button>
    </form>
</div>
<script>
(function () {
    const i = document.getElementById('password'), b = document.getElementById('eye');
    b.addEventListener('click', () => {
        const show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        document.getElementById('eyeOn').style.display = show ? 'none' : '';
        document.getElementById('eyeOff').style.display = show ? '' : 'none';
        b.setAttribute('aria-label', show ? 'Ocultar la clave' : 'Mostrar la clave');
        b.title = show ? 'Ocultar la clave' : 'Mostrar la clave';
        i.focus();
    });
})();
</script>
@endsection
