@extends('layout')
@section('content')
<form method="post" action="{{ route('login') }}" class="login">
    @csrf
    <h2 style="margin-top:0">🥗 Salade Gourmet</h2>
    <p>Ingresá la clave del panel</p>
    <input type="password" name="password" autofocus placeholder="Clave">
    @error('password') <p class="err">{{ $message }}</p> @enderror
    <p><button class="btn" style="width:100%">Entrar</button></p>
</form>
@endsection
