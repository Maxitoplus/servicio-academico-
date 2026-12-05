
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="theme-color" content="#123b50">

    <title>@yield('title', 'Sistema de Gestión Escolar')</title>

    {{-- Estilos y JavaScript administrados por Vite --}}
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

</head>

<body>

    {{-- Accesibilidad --}}
    <a class="skip" href="#contenido">
        Saltar al contenido
    </a>

    <div class="shell">

        {{-- Menú lateral --}}
        <x-sidebar />

        <div class="main">

            {{-- Barra superior --}}
            <header class="top">

                <div class="top-heading">
                    <strong>Servicio Académico</strong>
                    <small>Sistema de Gestión Escolar</small>
                </div>

                <div class="top-actions">
    <span class="top-username">{{ auth()->user()->name ?? 'Invitado' }}</span>
    <span class="role-badge">{{ auth()->user()->nombre_rol ?? 'Sin rol' }}</span>

    <form method="POST" action="{{ route('logout') }}" style="display:inline">
        @csrf
        <button type="submit" class="logout-link">Salir</button>
    </form>
</div>

            </header>

            {{-- Contenido de cada vista --}}
            <main id="contenido">
@if(session('exito'))
    <div class="card" style="border-left:4px solid var(--ok,#16a34a);padding:12px 16px;margin-bottom:14px">
        {{ session('exito') }}
        @if(session('ficha_url'))
            <a href="{{ session('ficha_url') }}" target="_blank"><strong>Abrir ficha de pago (PDF)</strong></a>
        @endif
    </div>
@endif
@if($errors->any())
    <div class="card" style="border-left:4px solid var(--bad,#dc2626);padding:12px 16px;margin-bottom:14px">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
                @yield('content')

            </main>

        </div>

    </div>

    {{-- Scripts adicionales de cada vista --}}
    @stack('scripts')

</body>
</html>
