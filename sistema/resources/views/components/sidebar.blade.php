
<aside class="side">

    <div class="side-brand">
        <div class="brand-symbol">SA</div>

        <div class="brand-details">
            <strong>Servicio Académico</strong>
            <small>Gestión Escolar</small>
        </div>
    </div>

    <div class="side-menu">
        <p class="menu-heading">MENÚ PRINCIPAL</p>

        @if(auth()->user()?->tieneRol('administrador'))
            <a href="{{ route('ciclos') }}" class="btn s">Ciclos escolares</a>
            <a href="{{ route('calificaciones') }}" class="btn s">
                Calificaciones
            </a>
        @endif

        @if(auth()->user()?->tieneRol('administrador'))

            <a href="{{ route('home') }}"
               class="side-link {{ request()->routeIs('home') ? 'active' : '' }}"
               @if(request()->routeIs('home')) aria-current="page" @endif>
                <span class="side-icon">⌂</span>
                <span>Inicio</span>
            </a>

            <a href="{{ route('alumnos') }}"
               class="side-link {{ request()->routeIs('alumnos') ? 'active' : '' }}"
               @if(request()->routeIs('alumnos')) aria-current="page" @endif>
                <span class="side-icon">♙</span>
                <span>Alumnos</span>
            </a>

            <a href="{{ route('docentes') }}"
               class="side-link {{ request()->routeIs('docentes') ? 'active' : '' }}"
               @if(request()->routeIs('docentes')) aria-current="page" @endif>
                <span class="side-icon">♧</span>
                <span>Docentes</span>
            </a>

            <a href="{{ route('grupos') }}"
               class="side-link {{ request()->routeIs('grupos') ? 'active' : '' }}"
               @if(request()->routeIs('grupos')) aria-current="page" @endif>
                <span class="side-icon">▦</span>
                <span>Grupos</span>
            </a>

            <a href="{{ route('materias') }}"
               class="side-link {{ request()->routeIs('materias') ? 'active' : '' }}"
               @if(request()->routeIs('materias')) aria-current="page" @endif>
                <span class="side-icon">▤</span>
                <span>Materias</span>
            </a>

        @endif

        <p class="menu-heading menu-heading-space">
            ADMINISTRACIÓN
        </p>

        <a href="{{ route('pagos') }}"
           class="side-link {{ request()->routeIs('pagos', 'ficha') ? 'active' : '' }}"
           @if(request()->routeIs('pagos', 'ficha')) aria-current="page" @endif>
            <span class="side-icon">$</span>
            <span>Pagos</span>
        </a>

    </div>

    <div class="side-footer">
        <div class="user-avatar">
            {{ mb_strtoupper(mb_substr((auth()->user()?->name ?? 'Invitado'), 0, 1)) }}
        </div>

        <div class="side-user">
            <strong>{{ (auth()->user()?->name ?? 'Invitado') }}</strong>
            <small>{{ (auth()->user()?->nombre_rol ?? 'Sin rol') }}</small>
        </div>
    </div>

</aside>
