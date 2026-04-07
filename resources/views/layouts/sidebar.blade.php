<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="d-flex justify-content-between align-items-center">
                <div class="logo">
                    <a href="/">
                        <img src="{{ asset('mazer') }}/static/images/logo/logo.webp" alt="Logo">
                    </a>
                </div>
                <div class="sidebar-toggler x">
                    <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
                </div>
            </div>
        </div>
        <div class="sidebar-menu">
            <ul class="menu">
                @auth
                    <li class="sidebar-item{{ request()->is('/') || request()->is('dashboard') ? ' active' : '' }}">
                        <a class="sidebar-link" href="/">
                            <i class="bi bi-speedometer"></i>
                            <span> {{ __('Dashboard') }}</span>
                        </a>
                    </li>
                @endauth
                
                @foreach (config('generator.sidebars') as $sidebar)
                    @if (isset($sidebar['permissions']))
                        @canany($sidebar['permissions'])
                            <li class="sidebar-title">{{ $sidebar['header'] }}</li>

                            @foreach ($sidebar['menus'] as $menu)
                                @php
                                    $permissions = empty($menu['permission'])
                                        ? $menu['permissions']
                                        : [$menu['permission']];
                                @endphp

                                @canany($permissions)
                                    @if (empty($menu['submenus']))
                                        @can($menu['permission'])
                                            <li class="sidebar-item{{ is_active_menu($menu['route']) }}">
                                                <a href="{{ route(str($menu['route'])->remove('/')->singular()->plural() . '.index') }}"
                                                    class="sidebar-link">
                                                    {!! $menu['icon'] !!}
                                                    <span>{{ __($menu['title']) }}</span>
                                                </a>
                                            </li>
                                            @if($menu['title'] === 'Sitreps')
                                                <li class="sidebar-item{{ request()->routeIs('sitrep.dailyReport') ? ' active' : '' }}">
                                                    <a class="sidebar-link" href="{{ route('sitrep.dailyReport') }}">
                                                        <i class="bi bi-calendar3"></i>
                                                        <span> {{ __('Daily Sitrep') }}</span>
                                                    </a>
                                                </li>
                                                <!--<li class="sidebar-item{{ request()->routeIs('sitrep.summary') ? ' active' : '' }}">-->
                                                <!--   <a class="sidebar-link" href="{{ route('sitrep.summary') }}">-->
                                                <!--       <i class="bi bi-journal-text"></i>-->
                                                <!--       <span> {{ __('Summary') }}</span>-->
                                                <!--   </a>-->
                                                <!--</li>-->
                                                <li class="sidebar-item{{ request()->routeIs('sitrep.report') ? ' active' : '' }}">
                                                    <a class="sidebar-link" href="{{ route('sitrep.report') }}">
                                                        <i class="bi bi-calendar3"></i>
                                                        <span> {{ __('District Wise') }}</span>
                                                    </a>
                                                </li>
                                            @endif
                                        @endcan
                                    @else
                                        <li class="sidebar-item has-sub{{ is_active_menu($menu['permissions']) }}">
                                            <a href="#" class="sidebar-link">
                                                {!! $menu['icon'] !!}
                                                <span>{{ __($menu['title']) }}</span>
                                            </a>
                                            <ul class="submenu">
                                                @canany($menu['permissions'])
                                                    @foreach ($menu['submenus'] as $submenu)
                                                        @can($submenu['permission'])
                                                            <li class="submenu-item{{ is_active_menu($submenu['route']) }}">
                                                                <a
                                                                    href="{{ route(str($submenu['route'])->remove('/')->singular()->plural() . '.index') }}">
                                                                    {{ __($submenu['title']) }}
                                                                </a>
                                                            </li>
                                                        @endcan
                                                    @endforeach
                                                @endcanany
                                            </ul>
                                        </li>
                                    @endif
                                @endcanany
                            @endforeach
                        @endcanany
                    @endif
                @endforeach
               
                @if(Auth::user()->hasRole('admin'))
                    <li class="sidebar-item{{ request()->is('activity-logs') ? ' active' : '' }}">
                        <a class="sidebar-link" href="{{ route('activity-logs') }}">
                            <i class="bi bi-person-lines-fill"></i>
                            <span> {{ __('Activity Log') }}</span>
                        </a>
                    </li>
                    <li class="sidebar-item{{ request()->is('lock-monsoon') ? ' active' : '' }}">
                        <a class="sidebar-link" href="{{ route('lockMonsoon') }}">
                            <i class="bi bi-person-lines-fill"></i>
                            <span> {{ __('Lock Monsoon') }}</span>
                        </a>
                    </li>
                @endif
                @if (env('APP_ENV') === 'local')
                    <li class="sidebar-title">{{ __('Generators') }}</li>

                    <li class="sidebar-item{{ request()->is('generators/create') ? ' active' : '' }}">
                        <a class="sidebar-link" href="{{ route('generators.create') }}">
                            <i class="bi bi-fire"></i>
                            <span> {{ __('CRUD Generator') }}</span>
                        </a>
                    </li>

                    <li class="sidebar-item{{ request()->is('api-generators/create') ? ' active' : '' }}">
                        <a class="sidebar-link" href="/api-generators/create">
                            <i class="bi bi-rocket"></i>
                            <span> {{ __('API CRUD Generator') }}</span>
                        </a>
                    </li>

                    <li class="sidebar-item{{ request()->is('simple-generators/create') ? ' active' : '' }}">
                        <a class="sidebar-link" href="/simple-generators/create">
                            <i class="bi bi-droplet"></i>
                            <span> {{ __('Simple CRUD Generator') }}</span>
                        </a>
                    </li>
                @endif

                @auth
                    <li class="sidebar-title">Account</li>

                    <li class="sidebar-item{{ request()->is('profile') ? ' active' : '' }}">
                        <a class="sidebar-link" href="{{ route('profile') }}">
                            <i class="bi bi-person-badge-fill"></i>
                            <span> {{ __('Profile') }}</span>
                        </a>
                    </li>

                    <li class="sidebar-item">
                        <a class="sidebar-link" href="{{ route('logout') }}"
                            onclick="event.preventDefault();document.getElementById('logout-form').submit();">
                            <i class="bi bi-door-open-fill"></i>
                            <span> {{ __('Logout') }}</span>
                        </a>

                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </li>
                @endauth
            </ul>
        </div>
        <button class="sidebar-toggler btn x"><i data-feather="x"></i></button>
    </div>
</div>
