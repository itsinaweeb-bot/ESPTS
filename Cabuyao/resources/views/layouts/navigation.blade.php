<nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">
            {{ config('app.name', 'Laravel') }}
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('trainings.index') ? 'active' : '' }}" href="{{ route('trainings.index') }}">Trainings</a>
                    </li>
                    @if(auth()->user()->isEmployee())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('trainings.my-trainings') ? 'active' : '' }}" href="{{ route('trainings.my-trainings') }}">My Trainings</a>
                        </li>
                    @endif
                    @if(auth()->user()->isHrAdmin())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}" href="{{ route('departments.index') }}">Departments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('departments.pending') ? 'active' : '' }}" href="{{ route('departments.pending') }}">Pending Departments</a>
                        </li>
                    @endif
                    @if(auth()->user()->isHrCoordinator())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('departments.my') ? 'active' : '' }}" href="{{ route('departments.my') }}">Departments</a>
                        </li>
                    @endif
                    @if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Users</a>
                        </li>
                        <li class="nav-item">
                            <x-nav-link :href="route('trainings.index')" :active="request()->routeIs('trainings.index')">
                                {{ __('All Trainings') }}
                            </x-nav-link>
                        </li>
                        @if(auth()->user()->isHrAdmin() || auth()->user()->isHrHead())
                            <li class="nav-item">
                                <x-nav-link :href="route('trainings.create')" :active="request()->routeIs('trainings.create')">
                                    {{ __('Create Training') }}
                                </x-nav-link>
                            </li>
                        @endif
                    @else
                        <li class="nav-item">
                            <x-nav-link :href="route('trainings.my-trainings')" :active="request()->routeIs('trainings.my-trainings')">
                                {{ __('My Trainings') }}
                            </x-nav-link>
                        </li>
                    @endif
                @endauth
            </ul>

            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ms-auto">
                <!-- Authentication Links -->
                @guest
                    @if (Route::has('login'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                        </li>
                    @endif

                    @if (Route::has('register'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                        </li>
                    @endif
                @else
                    <li class="nav-item dropdown">
                        <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            {{ Auth::user()->name }}
                        </a>

                        <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                            <a class="dropdown-item" href="{{ route('profile.show') }}">
                                {{ __('Profile') }}
                            </a>

                            <a class="dropdown-item" href="{{ route('logout') }}"
                               onclick="event.preventDefault();
                                             document.getElementById('logout-form').submit();">
                                {{ __('Logout') }}
                            </a>

                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </div>
                    </li>
                @endguest
            </ul>
        </div>
    </div>
</nav> 