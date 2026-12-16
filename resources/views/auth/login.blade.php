@php
    $failed = $errors->has('auth');
    $bad = fn ($n) => $failed || $errors->has($n);
    $field = 'lg-field relative flex items-center rounded-control border bg-white transition-colors focus-within:border-royal focus-within:ring-1 focus-within:ring-royal';
    $input = 'h-12 w-full border-0 bg-transparent px-3 text-body text-ink placeholder:text-muted focus:ring-0 focus:outline-none';
    $pixels = ['bg-jingga', 'bg-white/25', 'bg-white/15', 'bg-white/10', 'bg-white/25', 'bg-jingga/80', 'bg-white/20', 'bg-white/10', 'bg-white/15', 'bg-white/20', 'bg-jingga', 'bg-white/25', 'bg-white/10', 'bg-white/10', 'bg-white/25', 'bg-white/40'];
@endphp
<x-layouts.base title="Masuk">
    @vite(['resources/css/login.css', 'resources/js/login.js'])
    <main class="flex min-h-screen items-stretch justify-center bg-canvas lg:items-center lg:p-8">
        <section aria-label="Halaman Masuk Portal Edukom" data-shake
                 class="lg-card grid w-full max-w-[1120px] grid-cols-1 overflow-hidden bg-white lg:min-h-[660px] lg:grid-cols-2 lg:rounded-[24px] lg:border lg:border-line">
            {{-- Panel biru: foto dokumentasi, slogan --}}
            <div class="relative flex min-h-[216px] flex-col justify-between overflow-hidden bg-royal p-6 pb-12 lg:min-h-[660px] lg:p-10">
                <img src="{{ asset('images/landing/dokumentasi-2.jpg') }}" alt="" aria-hidden="true" class="absolute inset-0 size-full object-cover">
                <div class="absolute inset-0 bg-royal/85" aria-hidden="true"></div>

                <div class="relative z-10 flex items-center justify-between gap-3">
                    <a href="{{ url('/') }}" aria-label="Edukom Jaya Abadi" class="lg:hidden">
                        <img src="{{ asset('images/landing/logo-putih.svg') }}" alt="Edukom Jaya Abadi" class="h-7 w-auto">
                    </a>
                    <div class="grid shrink-0 grid-cols-4 gap-1 lg:gap-1.5" aria-hidden="true">
                        @foreach ($pixels as $i => $c)
                            <span class="size-1.5 rounded-[2px] lg:size-2 {{ $c }} {{ $i > 11 ? 'max-lg:hidden' : '' }}"></span>
                        @endforeach
                    </div>
                </div>

                <div class="relative z-10 flex max-w-[360px] flex-col gap-2">
                    <span class="font-mono text-[11px] leading-4 font-medium tracking-[0.08em] text-white/80 uppercase">
                        <span class="max-lg:hidden">CV. Edukom Jaya Abadi · </span>Portal Operasional
                    </span>
                    <p class="text-[24px] leading-8 font-extrabold tracking-tight text-balance text-white lg:text-[32px] lg:leading-10">Cerdas Digital Sejak Dini</p>
                    <p class="text-body text-pretty text-white/80 max-lg:hidden">Sistem terpadu pengelolaan jadwal mengajar, presensi tentor, dan administrasi sekolah mitra di Yogyakarta.</p>
                </div>
            </div>

            {{-- Panel formulir --}}
            <div class="flex flex-col justify-between gap-8 px-6 pt-6 pb-8 lg:p-10">
                <div class="hidden items-center justify-end lg:flex">
                    <a href="{{ url('/') }}" aria-label="Edukom Jaya Abadi"><img src="{{ asset('images/landing/logo.svg') }}" alt="Edukom Jaya Abadi" class="h-9 w-auto"></a>
                </div>

                <div class="mx-auto my-auto flex w-full max-w-[380px] flex-col gap-8">
                    <div class="flex flex-col gap-2">
                        <h1 class="text-[32px] leading-10 font-extrabold tracking-tight text-balance text-ink lg:text-[36px] lg:leading-[44px]">
                            <span class="relative inline-block whitespace-nowrap">
                                <span class="invisible" aria-hidden="true">Selamat Datang</span>
                                <span class="absolute top-0 left-0" aria-hidden="true"><span data-typed="Selamat Datang">Selamat Datang</span><span class="lg-caret"></span></span>
                                <span class="sr-only">Selamat Datang</span>
                            </span>
                        </h1>
                        <p class="text-body text-pretty text-muted">Masuk dengan email dan kata sandi akun Edukom Anda.</p>
                    </div>

                    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" novalidate
                          data-login-form data-failed="{{ $failed ? '1' : '0' }}">
                        @csrf

                        @if (session('status'))
                            <x-alert type="success">{{ session('status') }}</x-alert>
                        @endif

                        @if ($failed)
                            <div data-error class="lg-alert-in">
                                <x-alert>{{ $errors->first('auth') }}</x-alert>
                            </div>
                        @endif

                        <div class="flex flex-col gap-1.5">
                            <label for="email" class="text-caption font-semibold text-ink">Email</label>
                            <div data-field class="{{ $field }} {{ $bad('email') ? 'border-danger' : 'border-line hover:border-muted/40' }}">
                                <x-icon name="mail" class="ml-3.5 size-5 shrink-0 text-muted" />
                                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@edukom.id"
                                       autocomplete="username" autofocus required class="{{ $input }}"
                                       @if ($failed) aria-invalid="true" @endif>
                            </div>
                            @error('email')<p class="lg-alert-in text-caption font-medium text-danger">{{ $message }}</p>@enderror
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="password" class="text-caption font-semibold text-ink">Kata sandi</label>
                            <div data-field class="{{ $field }} {{ $bad('password') ? 'border-danger' : 'border-line hover:border-muted/40' }}">
                                <x-icon name="lock" class="ml-3.5 size-5 shrink-0 text-muted" />
                                <input id="password" name="password" type="password" placeholder="Masukkan kata sandi"
                                       autocomplete="current-password" required class="{{ $input }}"
                                       @if ($failed) aria-invalid="true" @endif>
                                <button type="button" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false"
                                        class="mr-1.5 flex size-9 shrink-0 items-center justify-center rounded-[10px] text-muted transition-colors hover:bg-quiet hover:text-royal">
                                    <span data-icon-show><x-icon name="visibility" /></span>
                                    <span data-icon-hide hidden><x-icon name="visibility_off" /></span>
                                </button>
                            </div>
                            @error('password')<p class="lg-alert-in text-caption font-medium text-danger">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" data-pending-label="Memproses…"
                                class="lg-btn inline-flex h-12 w-full items-center justify-center gap-2 rounded-full bg-jingga px-6 text-[16px] leading-6 font-semibold text-ink">
                            <span data-label>Masuk</span>
                            <x-icon name="arrow_forward" class="lg-arrow size-5" />
                        </button>
                    </form>
                </div>

                <p class="text-center text-caption text-pretty text-muted">Akses khusus Tentor, Admin, dan Owner Edukom.</p>
            </div>
        </section>
    </main>
</x-layouts.base>
