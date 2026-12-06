<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="theme-color" content="#24324A">

    <title>@yield('title', 'Sistema de Gestión Escolar')</title>

    {{-- Estilos y JavaScript administrados por Vite --}}
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    @include('components.identidad-visual')
    @include('components.pulido-visual')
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

                <button type="button" id="sa-menu-toggle" class="btn s sa-menu-toggle" aria-controls="sa-menu-lateral" aria-expanded="false">Menú</button>
                <div class="top-heading">
                    <strong>{{ app(\App\Services\ConfiguracionEscolar::class)->datos()->nombre }}</strong>
                    <small>Sistema de Gestión Escolar</small>
                </div>

                <div class="top-actions">

                    <details class="sa-preferencias">
                        <summary>Texto</summary>
                        <div class="sa-preferencias-panel">
                            <label for="sa-texto">Tamaño de texto</label>
                            <select id="sa-texto">
                                <option value="normal">Normal</option>
                                <option value="grande">Grande</option>
                                <option value="extra">Extra grande</option>
                            </select>
                        </div>
                    </details>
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
    @include('components.acciones-seguras')
    @include('components.confirmacion-modal')
    @include('components.pulido-script')
    @stack('scripts')
    @include('components.seleccion-escolar')

</body>
</html>
