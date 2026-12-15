@extends('layout')
@section('content')
<div class="loginwrap">
    <form method="post" action="{{ route('login') }}" class="login">
        @csrf
        <div class="logo">🥗</div>
        <h2>Salade Gourmet</h2>
        <p class="sub">Panel de pedidos</p>
        <label for="password">Clave</label>
        <input type="password" id="password" name="password" autofocus placeholder="Ingresá la clave del panel" autocomplete="current-password">
        @error('password') <p class="err">{{ $message }}</p> @enderror
        <button class="btn">Entrar</button>
    </form>
</div>
@endsection
