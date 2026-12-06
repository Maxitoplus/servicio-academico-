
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

    @include('components.identidad-visual')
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
                    <strong>{{ app(\App\Services\ConfiguracionEscolar::class)->datos()->nombre }}</strong>
                    <small>Sistema de Gestión Escolar</small>
                </div>

                <div class="top-actions">

                    <span class="top-username">
                        {{ (auth()->user()?->name ?? 'Invitado') }}
                    </span>

                    <span class="role-badge">
                        {{ (auth()->user()?->nombre_rol ?? 'Sin rol') }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout-link">Salir</button>
                    </form>

                </div>

            </header>

            {{-- Contenido de cada vista --}}
            <main id="contenido">

                @yield('content')

            </main>

        </div>

    </div>

    {{-- Scripts adicionales de cada vista --}}
    @include('components.confirmacion-modal')
    @stack('scripts')

</body>
</html>
