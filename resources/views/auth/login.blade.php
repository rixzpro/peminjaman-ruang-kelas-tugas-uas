@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-wrap">
        <div class="auth">
            <div style="display:flex;justify-content:center;margin-bottom:14px">
                <img src="{{ asset('icon.svg') }}" alt="" width="44" height="44" style="border-radius:11px">
            </div>

            <form method="post" action="{{ url('/masuk') }}" class="card pad">
                @csrf
                <h1 style="font-size:18px;margin-bottom:16px">Masuk</h1>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" required autofocus>
                    @error('email') <div class="err-msg">{{ $message }}</div> @enderror
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    @error('password') <div class="err-msg">{{ $message }}</div> @enderror
                </div>

                <label for="remember" style="display:flex;gap:9px;align-items:center;margin:0 0 16px;font-weight:400;font-size:13.5px;min-height:44px;cursor:pointer">
                    <input type="checkbox" id="remember" name="remember" style="width:17px;height:17px;min-height:0;margin:0">
                    Ingat saya
                </label>

                <button class="btn" type="submit" style="width:100%">Masuk</button>
            </form>
        </div>
    </div>
@endsection