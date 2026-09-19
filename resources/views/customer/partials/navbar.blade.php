{{-- ============================================================ --}}
{{-- NAVBAR CUSTOMER --}}
{{-- ============================================================ --}}
<div x-data="{ mobileOpen: false, lastScroll: 0, hidden: false }"
     @scroll.window="if (!mobileOpen) { let y = window.scrollY; if (y > lastScroll && y > 80) { hidden = true } else if (y < lastScroll) { hidden = false }; lastScroll = y }"
     @resize.window="if (window.innerWidth >= 768) mobileOpen = false">
<nav :class="hidden ? '-translate-y-full' : 'translate-y-0'"
     class="fixed top-0 left-1/2 -translate-x-1/2 w-full h-16 bg-white shadow-[0_1px_4px_rgba(0,0,0,0.06)] z-50 transition-transform duration-300">
    <div class="max-w-[1200px] mx-auto px-6 h-full flex items-center justify-between">
        {{-- Mobile hamburger --}}
        <button @click="mobileOpen = !mobileOpen" class="md:hidden p-2 text-[#616161] hover:text-[#1a237e]">
            <svg :class="{'hidden': mobileOpen, 'inline-flex': ! mobileOpen}" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg :class="{'hidden': ! mobileOpen, 'inline-flex': mobileOpen}" class="hidden w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
        {{-- Center: Logo --}}
        <a href="{{ route('beranda') }}" class="flex items-center gap-0.5">
            <img src="{{ asset('images/logo.png') }}" alt="Novos Logo" class="w-11 h-11 object-contain">
            <span class="text-[#1a237e] text-2xl font-extrabold tracking-tight">NOVOS</span>
        </a>

        {{-- Center: Nav links --}}
        <div class="hidden md:flex items-center gap-8">
            <a href="{{ route('beranda') }}"
               class="nav-link text-sm font-medium transition-colors {{ request()->routeIs('beranda') ? 'font-semibold text-[#1a237e] nav-link-active' : 'text-[#616161] hover:text-[#1a237e]' }}">Beranda</a>

            <a href="{{ route('tentang') }}"
               class="nav-link text-sm font-medium transition-colors {{ request()->routeIs('tentang') ? 'font-semibold text-[#1a237e] nav-link-active' : 'text-[#616161] hover:text-[#1a237e]' }}">Tentang Kami</a>

            <div x-data="{ katalogOpen: false, hoverTimer: null }" @mouseenter="clearTimeout(hoverTimer); katalogOpen = true" @mouseleave="hoverTimer = setTimeout(() => katalogOpen = false, 30)" class="relative flex items-center">
                <a href="{{ route('katalog') }}"
                   class="nav-link text-sm font-medium transition-colors {{ request()->routeIs('katalog') ? 'font-semibold text-[#1a237e] nav-link-active' : 'text-[#616161] hover:text-[#1a237e]' }}">Katalog</a>
                <div x-show="katalogOpen" x-cloak @mouseenter="clearTimeout(hoverTimer); katalogOpen = true" @mouseleave="hoverTimer = setTimeout(() => katalogOpen = false, 30)"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-2"
                     class="absolute top-full left-1/2 -translate-x-1/2 pt-2 z-50" style="width: 540px; min-width: 540px;">
                     <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5 grid grid-cols-3 gap-6">
                        @foreach($navbarCategories as $parentCat)
                            <div>
                                <span class="block text-xs font-bold text-[#1a237e] uppercase tracking-wider mb-2 border-l-2 border-[#1a237e] pl-1.5">{{ $parentCat->name }}</span>
                                <div class="space-y-1">
                                    @foreach($parentCat->children as $childCat)
                                        <a href="{{ route('katalog', ['kategori' => \Illuminate\Support\Str::slug($childCat->name)]) }}"
                                           class="block text-xs text-[#616161] hover:text-[#1a237e] hover:underline transition-colors py-0.5">{{ $childCat->name }}</a>
                                    @endforeach
                                    @if($parentCat->children->isEmpty())
                                        <a href="{{ route('katalog', ['kategori' => \Illuminate\Support\Str::slug($parentCat->name)]) }}"
                                           class="block text-xs text-gray-400 hover:text-[#1a237e] hover:underline transition-colors py-0.5 italic">Lihat Semua</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                     </div>
                </div>
            </div>

            <a href="{{ route('pemesanan') }}"
               class="nav-link text-sm font-medium transition-colors {{ request()->routeIs('pemesanan') ? 'font-semibold text-[#1a237e] nav-link-active' : 'text-[#616161] hover:text-[#1a237e]' }}">Buat Pesanan</a>
        </div>

        {{-- Right: Auth --}}
        <div class="flex items-center gap-3" x-data="authSidebar()">
            @auth
                {{-- Wrap with password sidebar state --}}
                <div x-data="{ passwordOpen: false, profileOpen: false }" class="flex items-center gap-1.5">

                {{-- Notification icon --}}
                {{-- Mobile: direct link --}}
                <a href="{{ route('notifikasi') }}" class="md:hidden p-1.5 rounded-lg hover:bg-gray-100 transition-colors relative" title="Notifikasi">
                    <svg class="w-6 h-6 text-[#616161] hover:text-[#1a237e] transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <span x-show="$store.summary.notifUnread > 0" class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center" x-text="$store.summary.notifUnread"></span>
                </a>
                {{-- Desktop: dropdown --}}
                <div class="hidden md:relative md:block" x-data="notificationDropdown()" 
                     @mouseenter="clearTimeout(hoverTimer); notifOpen = true; fetchNotifications()" 
                     @mouseleave="hoverTimer = setTimeout(() => { notifOpen = false }, 30)"
                     @click.away="notifOpen = false">
                    <button @click="clearTimeout(hoverTimer); notifOpen = !notifOpen; if(notifOpen) { fetchNotifications() }" class="p-1.5 rounded-lg hover:bg-gray-100 transition-colors relative" title="Notifikasi">
                        <svg class="w-6 h-6 text-[#616161] hover:text-[#1a237e] transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        <span x-show="$store.summary.notifUnread > 0" class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center" x-text="$store.summary.notifUnread"></span>
                    </button>

                      <div x-show="notifOpen" x-cloak
                           x-transition:enter="transition ease-out duration-150"
                           x-transition:enter-start="opacity-0 translate-y-1"
                           x-transition:enter-end="opacity-100 translate-y-0"
                           x-transition:leave="transition ease-in duration-100"
                           x-transition:leave-start="opacity-100 translate-y-0"
                           x-transition:leave-end="opacity-0 translate-y-1"
                            class="absolute left-1/2 -translate-x-1/2 top-full z-[70] w-[calc(100vw-2rem)] sm:w-96">
                        <div class="h-2 hidden md:block"></div>
                        <div class="bg-white border border-gray-100 rounded-xl shadow-lg py-2 mt-2 md:mt-0">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="font-semibold text-gray-900 text-sm">Notifikasi</h3>
                            <button @click="markAllRead" class="text-xs text-blue-600 hover:underline">Tandai semua dibaca</button>
                        </div>
                        <div class="max-h-96 overflow-y-auto overscroll-contain">
                            <template x-if="loadingNotif && notifications.length === 0">
                                <div class="px-4 py-8 text-center">
                                    <svg class="w-6 h-6 mx-auto text-gray-300 mb-2 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                                    </svg>
                                    <p class="text-xs text-gray-400">Memuat notifikasi...</p>
                                </div>
                            </template>
                            <template x-if="!loadingNotif && notifications.length === 0">
                                <div class="px-4 py-8 text-center text-gray-400 text-sm">Belum ada notifikasi</div>
                            </template>
                            <template x-for="notif in notifications" :key="notif.id">
                                <a :href="notif.data && notif.data.order_number ? '/tracking?q=' + notif.data.order_number : '#'" 
                                   class="flex items-start gap-3 p-4 hover:bg-gray-50 transition-colors border-b border-gray-50 last:border-0"
                                   @click="markRead(notif.id)">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0018 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900" x-text="notif.title"></p>
                                        <p class="text-xs text-gray-500 mt-0.5" x-html="notif.message"></p>
                                        <p class="text-[11px] text-gray-400 mt-1" x-text="formatDate(notif.created_at)"></p>
                                    </div>
                                    <template x-if="!notif.is_read">
                                        <div class="w-2 h-2 rounded-full bg-blue-600 shrink-0 mt-2"></div>
                                    </template>
                                </a>
                            </template>
                        </div>
                        <div class="px-4 py-2 border-t border-gray-100 text-center">
                            <a href="{{ route('notifikasi') }}" class="text-sm text-blue-600 hover:underline">Lihat semua notifikasi</a>
                        </div>
                        </div>
                    </div>
                </div>

                {{-- Cart icon --}}
                {{-- Mobile: direct link --}}
                <a href="{{ route('profile.edit') }}?tab=keranjang" class="md:hidden cart-icon-btn p-1.5 rounded-lg hover:bg-gray-100 transition-colors relative" title="Keranjang">
                    <svg class="w-6 h-6 text-[#616161] hover:text-[#1a237e] transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    <span x-show="$store.summary.cartCount > 0" class="cart-badge absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center" x-text="$store.summary.cartCount"></span>
                </a>
                {{-- Desktop: dropdown --}}
                <div class="hidden md:relative md:block" x-data="cartDropdown()" 
                     @mouseenter="clearTimeout(hoverTimer); cartOpen = true; fetchCart()" 
                     @mouseleave="hoverTimer = setTimeout(() => { cartOpen = false }, 30)"
                     @click.away="cartOpen = false">
                    <button @click="clearTimeout(hoverTimer); cartOpen = !cartOpen; if(cartOpen) { fetchCart() }" class="cart-icon-btn p-1.5 rounded-lg hover:bg-gray-100 transition-colors relative" title="Keranjang">
                        <svg class="w-6 h-6 text-[#616161] hover:text-[#1a237e] transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                        </svg>
                        <span x-show="$store.summary.cartCount > 0" class="cart-badge absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center" x-text="$store.summary.cartCount"></span>
                    </button>

                     <div x-show="cartOpen" x-cloak
                           x-transition:enter="transition ease-out duration-150"
                           x-transition:enter-start="opacity-0 translate-y-1"
                           x-transition:enter-end="opacity-100 translate-y-0"
                           x-transition:leave="transition ease-in duration-100"
                           x-transition:leave-start="opacity-100 translate-y-0"
                           x-transition:leave-end="opacity-0 translate-y-1"
                            class="absolute left-1/2 -translate-x-1/2 top-full z-[70] w-[calc(100vw-2rem)] sm:w-[480px]">
                        <div class="h-2 hidden md:block"></div>
                        <div class="bg-white border border-gray-100 rounded-xl shadow-lg mt-2 md:mt-0">
                        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="font-semibold text-gray-900 text-sm">Keranjang Belanja</h3>
                            <span class="text-xs text-gray-400" x-text="cartItems.length + ' item'"></span>
                        </div>
                        <div class="max-h-80 overflow-y-auto overscroll-contain">
                            <template x-if="loadingCart && cartItems.length === 0">
                                <div class="px-4 py-10 text-center">
                                    <svg class="w-8 h-8 mx-auto text-gray-300 mb-3 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
                                    </svg>
                                    <p class="text-sm text-gray-400">Memuat keranjang...</p>
                                </div>
                            </template>
                            <template x-if="!loadingCart && cartItems.length === 0">
                                <div class="px-4 py-10 text-center">
                                    <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                                    </svg>
                                    <p class="text-sm text-gray-400">Keranjang masih kosong</p>
                                </div>
                            </template>
                            <template x-for="item in cartItems" :key="item.id">
                                <div class="flex items-start gap-3 p-4 hover:bg-gray-50 transition-colors border-b border-gray-50 last:border-0">
                                    <div class="w-14 h-14 rounded-lg bg-gray-100 shrink-0 overflow-hidden">
                                        <template x-if="item.design_data">
                                            <div class="w-full h-full bg-gradient-to-br from-[#1a237e] to-blue-400 flex items-center justify-center text-white text-xs font-bold">Custom</div>
                                        </template>
                                        <template x-if="!item.design_data">
                                            <img :src="item.product?.image ? '/storage/' + item.product.image : '/images/placeholder.png'" 
                                                 :alt="item.product?.name" class="w-full h-full object-cover">
                                        </template>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <template x-if="item.design_data">
                                            <div>
                                                <p class="text-sm font-medium text-gray-900 truncate" x-text="'Custom: ' + (item.design_data.team_name || 'Pesanan')"></p>
                                                <p class="text-xs text-gray-500" x-text="item.design_data.bahan + ' | ' + item.design_data.kerah"></p>
                                                <p class="text-xs font-semibold text-[#1a237e] mt-0.5" x-text="'Rp ' + parseInt(item.design_data.estimasi_total || 0).toLocaleString('id-ID')"></p>
                                            </div>
                                        </template>
                                        <template x-if="!item.design_data">
                                            <div>
                                                <p class="text-sm font-medium text-gray-900 truncate" x-text="item.product?.name"></p>
                                                <p class="text-xs text-gray-500" x-text="'Ukuran: ' + item.size"></p>
                                                <p class="text-xs font-semibold text-[#1a237e] mt-0.5" x-text="'Rp ' + parseInt(item.product?.price || 0).toLocaleString('id-ID')"></p>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="flex flex-col items-end justify-between shrink-0 self-stretch py-0.5">
                                        <span class="text-xs text-gray-500" x-text="item.qty + ' pcs'"></span>
                                        <a href="{{ route('profile.edit') }}?tab=keranjang" class="underline p-0 text-gray-600 rounded-lg text-xs font-bold hover:text-gray-900 transition-colors">
                                            Lihat Selengkapnya
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="px-4 py-3 border-t border-gray-100">
                            <a href="{{ route('profile.edit') }}?tab=keranjang" 
                               class="w-full py-2.5 bg-[#1a237e] text-white text-sm font-semibold rounded-lg hover:bg-[#283593] transition-colors flex items-center justify-center gap-2">
                                Lihat Keranjang Lengkap
                            </a>
                        </div>
                        </div>
                    </div>
                </div>

                {{-- User dropdown --}}
                <div class="relative ml-2" x-data="{ userOpen: false }"
                     @mouseenter="userOpen = true"
                     @mouseleave="userOpen = false"
                     @click.away="userOpen = false">
                    <button @click="userOpen = !userOpen"
                        class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer">
                        @if(Auth::user()->avatar)
                            <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Avatar" class="w-7 h-7 rounded-full object-cover shrink-0">
                        @else
                            <div class="w-7 h-7 rounded-full bg-[#1a237e] flex items-center justify-center text-white text-xs font-bold shrink-0">{{ strtoupper(\Illuminate\Support\Str::of(Auth::user()->fullname ?? Auth::user()->name)->explode(' ')->take(2)->map(fn($w) => $w[0])->implode('') ?: substr(Auth::user()->name, 0, 2)) }}</div>
                        @endif
                        <span class="text-sm font-medium text-[#1a237e] hidden sm:block">{{ Auth::user()->name }}</span>
                        <svg class="w-3.5 h-3.5 text-gray-400 hidden sm:block transition-transform" :class="userOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>

                    <div x-show="userOpen" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="absolute right-0 top-full z-[70]">
                        <div class="h-2"></div>
                        <div class="w-56 bg-white border border-gray-100 rounded-xl shadow-lg py-2">
                        {{-- User info --}}
                        <div class="px-4 py-3 border-b border-gray-100">
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ Auth::user()->email }}</p>
                        </div>

                        {{-- Menu items --}}
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Profil Saya
                        </a>
                        <a href="{{ route('profile.edit') }}?tab=keranjang"
                           class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                            Keranjang
                        </a>

                        {{-- Dashboard (khusus internal) --}}
                        @if(Auth::user()->role?->name !== 'Customer')
                        <div class="border-t border-gray-100 my-1"></div>
                        <a href="{{ route('staf.dashboard') }}"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                            Dashboard
                        </a>
                        @endif

                        <a href="{{ route('profile.edit') }}?tab=pembelian"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                            Riwayat Pemesanan
                        </a>
                        <a href="{{ route('profile.edit') }}?tab=alamat"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            Alamat Pengiriman
                        </a>
                        <a href="{{ route('profile.edit') }}?tab=bantuan"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                            Pusat Bantuan
                        </a>
                        <a href="{{ route('profile.edit') }}?tab=keamanan"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            Keamanan Akun
                        </a>
                        {{-- Logout --}}
                        <div class="border-t border-gray-100 mt-1 pt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                </div>
            @else
                <div class="relative" x-data="{ open: false }" @click.away="open = false">
                    <svg @click="open = !open" class="w-8 h-8 text-[#9e9e9e] hover:text-[#1a237e] transition-colors cursor-pointer" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <div x-show="open" x-cloak @mouseenter="open = true"
                        class="absolute right-0 top-full mt-2 w-44 bg-white border border-gray-100 rounded-xl shadow-lg py-2 z-[70]">
                        <a href="#" @click.prevent="open = false; openSidebar('login')"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                            Masuk
                        </a>
                        <a href="#" @click.prevent="open = false; openSidebar('register')"
                           class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#1a237e] transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                            Daftar
                        </a>
                    </div>
                </div>
            @endauth

            {{-- ===== OFF-CANVAS AUTH SIDEBAR ===== --}}
            <template x-teleport="body">
                <div x-show="sidebarOpen" x-cloak
                    class="fixed inset-0 z-[60]"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0">
                    {{-- Backdrop --}}
                    <div class="absolute inset-0 bg-black/40" @click="sidebarOpen = false"></div>

                    {{-- Panel --}}
                    <div class="absolute right-0 top-0 h-full w-full max-w-md bg-white shadow-2xl overflow-y-auto overscroll-contain"
                        @click.outside="sidebarOpen = false">
                        {{-- Header --}}
                        <div class="sticky top-0 bg-white border-b border-gray-100 px-6 py-4 flex items-center justify-between z-10">
                            <h2 class="text-lg font-bold text-gray-900" x-text="tab === 'login' ? 'Masuk' : 'Daftar Akun'"></h2>
                            <button @click="sidebarOpen = false" class="p-1.5 rounded-lg hover:bg-gray-100 transition-colors text-gray-400 hover:text-gray-600">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>

                        {{-- Tab switcher --}}
                        <div class="flex border-b border-gray-100 px-6">
                            <button type="button" @click="tab = 'login'" :class="tab === 'login' ? 'text-[#1a237e] border-b-2 border-[#1a237e] font-semibold' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-4 text-sm transition-colors">Masuk</button>
                            <button type="button" @click="tab = 'register'" :class="tab === 'register' ? 'text-[#1a237e] border-b-2 border-[#1a237e] font-semibold' : 'text-gray-500 hover:text-gray-700'" class="py-3 px-4 text-sm transition-colors">Daftar</button>
                        </div>

                        {{-- Form --}}
                        <div class="p-6">
                            {{-- Login --}}
                            <form x-show="tab === 'login'" x-cloak method="POST" action="{{ route('login') }}">
                                @csrf
                                <div class="space-y-4">
                                    @if($errors->any())
                                    <div class="p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-600 font-medium">
                                        Username atau password salah.
                                    </div>
                                    @endif
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Username</label>
                                        <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="username"
                                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                                        <div class="relative" x-data="{ show: false }">
                                            <input :type="show ? 'text' : 'password'" name="password" required autocomplete="current-password"
                                                class="w-full pl-4 pr-11 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                            <button type="button" 
                                                @click="show = !show"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-gray-400 hover:text-[#1a237e] hover:bg-gray-100 rounded-md transition-all duration-150 active:scale-90 focus:outline-none cursor-pointer"
                                                :title="show ? 'Sembunyikan password' : 'Lihat password'"
                                                aria-label="Toggle password visibility">
                                                <svg x-show="!show" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                <svg x-show="show" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                                    <line x1="2" y1="2" x2="22" y2="22"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-400 -mt-1">
                                        Belum punya akun?
                                        <button type="button" @click="tab = 'register'" class="text-[#1a237e] font-medium hover:underline">Daftar</button>
                                    </p>
                                    <div class="flex items-center justify-between">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-[#1a237e] accent-[#1a237e]" checked>
                                            <span class="text-sm text-gray-600">Ingat saya</span>
                                        </label>
                                        @if (Route::has('password.request'))
                                            <a href="{{ route('password.request') }}" class="text-sm text-[#1a237e] hover:underline">Lupa password?</a>
                                        @endif
                                    </div>
                                </div>

                                <button type="submit"
                                    class="w-full mt-6 py-2.5 bg-[#1a237e] text-white text-sm font-semibold rounded-lg hover:bg-[#283593] transition-colors flex items-center justify-center gap-2">
                                    Masuk
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                                </button>
                            </form>

                            {{-- Register --}}
                            <form x-show="tab === 'register'" x-cloak method="POST" action="{{ route('register') }}" @submit.prevent="submitForm($event.target)">
                                @csrf
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Username</label>
                                        <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="username"
                                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap</label>
                                        <input type="text" name="fullname" value="{{ old('fullname') }}"
                                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Nomor WhatsApp</label>
                                        <input type="text" name="phone" value="{{ old('phone') }}"
                                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Email</label>
                                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Password</label>
                                        <div class="relative" x-data="{ show: false }">
                                            <input :type="show ? 'text' : 'password'" name="password" required autocomplete="new-password"
                                                class="w-full pl-4 pr-11 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                            <button type="button" 
                                                @click="show = !show"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-gray-400 hover:text-[#1a237e] hover:bg-gray-100 rounded-md transition-all duration-150 active:scale-90 focus:outline-none cursor-pointer"
                                                :title="show ? 'Sembunyikan password' : 'Lihat password'"
                                                aria-label="Toggle password visibility">
                                                <svg x-show="!show" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                <svg x-show="show" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                                    <line x1="2" y1="2" x2="22" y2="22"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Konfirmasi Password</label>
                                        <div class="relative" x-data="{ show: false }">
                                            <input :type="show ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password"
                                                class="w-full pl-4 pr-11 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1a237e]/20 focus:border-[#1a237e] outline-none transition-shadow text-sm">
                                            <button type="button" 
                                                @click="show = !show"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-gray-400 hover:text-[#1a237e] hover:bg-gray-100 rounded-md transition-all duration-150 active:scale-90 focus:outline-none cursor-pointer"
                                                :title="show ? 'Sembunyikan password' : 'Lihat password'"
                                                aria-label="Toggle password visibility">
                                                <svg x-show="!show" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                <svg x-show="show" x-cloak class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                                    <line x1="2" y1="2" x2="22" y2="22"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Checklists --}}
                                <div class="mt-6 space-y-3 border-t border-gray-100 pt-5"
                                     :class="showWarning ? 'animate-shake' : ''">
                                    {{-- Warning banner --}}
                                    <div x-show="showWarning" x-cloak
                                         @click="dismissWarn"
                                         class="flex items-center gap-3 bg-red-50 border border-red-200 rounded-xl px-4 py-3 cursor-pointer transition-all duration-300"
                                         x-transition:enter="animate-bounceIn"
                                         x-transition:leave="animate-fadeOut">
                                        <span class="text-2xl shrink-0">🥹</span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-red-700">Waduh, jangan lupa!</p>
                                            <p class="text-xs text-red-600">Centang dulu persyaratan yang wajib (*) ya 😅</p>
                                        </div>
                                        <button type="button" @click.stop="dismissWarn" class="ml-auto shrink-0 text-red-400 hover:text-red-600 transition-colors">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        </button>
                                    </div>

                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Persyaratan</p>
                                    <label class="flex items-start gap-3 cursor-pointer group">
                                        <input type="checkbox" x-model="agreeTerms" @change="showWarning = false" class="w-4 h-4 mt-0.5 rounded border-gray-300 text-[#1a237e] accent-[#1a237e]">
                                        <span class="text-sm text-gray-600 group-hover:text-gray-800 leading-relaxed">Saya telah membaca dan menyetujui <a href="#" class="text-[#1a237e] font-medium hover:underline">Syarat & Ketentuan</a> yang berlaku. <span class="text-red-500">*</span></span>
                                    </label>
                                    <label class="flex items-start gap-3 cursor-pointer group">
                                        <input type="checkbox" x-model="agreePrivacy" @change="showWarning = false" class="w-4 h-4 mt-0.5 rounded border-gray-300 text-[#1a237e] accent-[#1a237e]">
                                        <span class="text-sm text-gray-600 group-hover:text-gray-800 leading-relaxed">Saya telah membaca dan memahami <a href="#" class="text-[#1a237e] font-medium hover:underline">Kebijakan Privasi</a> terkait pengelolaan data pribadi saya. <span class="text-red-500">*</span></span>
                                    </label>
                                    <label class="flex items-start gap-3 cursor-pointer group">
                                        <input type="checkbox" x-model="agreeMarketing" @change="showWarning = false" class="w-4 h-4 mt-0.5 rounded border-gray-300 text-[#1a237e] accent-[#1a237e]">
                                        <span class="text-sm text-gray-500 leading-relaxed">Saya bersedia menerima informasi, promo, dan pembaruan layanan melalui email atau media komunikasi lainnya. <span class="text-gray-400">(Opsional)</span></span>
                                    </label>
                                </div>

                                <button type="submit"
                                    class="w-full mt-6 py-2.5 bg-[#1a237e] text-white text-sm font-semibold rounded-lg hover:bg-[#283593] transition-colors flex items-center justify-center gap-2">
                                    Daftar
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                                </button>

                                {{-- Switch to login --}}
                                <p class="text-center text-sm text-gray-500 mt-4">
                                    Sudah punya akun?
                                    <button type="button" @click="tab = 'login'" class="text-[#1a237e] font-medium hover:underline">Masuk</button>
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        </div>

    </div>
</nav>



{{-- Mobile menu backdrop --}}
<div x-show="mobileOpen" x-cloak
     @click="mobileOpen = false"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-black/40 z-30 md:hidden">
</div>

{{-- Mobile menu dropdown --}}
<div x-show="mobileOpen" x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 -translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 -translate-y-2"
     class="fixed top-16 left-1/2 -translate-x-1/2 w-full bg-white border-t border-[#f0f0f0] z-40 overflow-y-auto overscroll-contain max-h-[calc(100vh-4rem)] md:hidden">
    <div class="max-w-[1200px] mx-auto px-6 py-4 space-y-3">
        <a href="{{ route('beranda') }}" class="block text-sm font-medium {{ request()->routeIs('beranda') ? 'text-[#1a237e] font-semibold' : 'text-[#616161]' }}">Beranda</a>
        <a href="{{ route('tentang') }}" class="block text-sm font-medium {{ request()->routeIs('tentang') ? 'text-[#1a237e] font-semibold' : 'text-[#616161]' }}">Tentang Kami</a>

        {{-- Mobile Katalog with sub menu --}}
        <div x-data="{ katalogOpen: false }">
            <button @click="katalogOpen = !katalogOpen"
                class="flex items-center justify-between w-full text-sm font-medium {{ request()->routeIs('katalog') ? 'text-[#1a237e] font-semibold' : 'text-[#616161]' }}">
                Katalog
                <svg class="w-4 h-4 transition-transform" :class="katalogOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
             <div x-show="katalogOpen" x-cloak class="mt-2 ml-4 space-y-3">
                 @foreach($navbarCategories as $parentCat)
                 <div>
                     <span class="block text-xs font-bold text-[#1a237e] uppercase tracking-wider mb-1">{{ $parentCat->name }}</span>
                     <div class="ml-3 space-y-1">
                         @foreach($parentCat->children as $childCat)
                         <a href="{{ route('katalog', ['kategori' => \Illuminate\Support\Str::slug($childCat->name)]) }}" class="block text-xs text-gray-500 hover:text-[#1a237e]">{{ $childCat->name }}</a>
                         @endforeach
                         @if($parentCat->children->isEmpty())
                         <a href="{{ route('katalog', ['kategori' => \Illuminate\Support\Str::slug($parentCat->name)]) }}" class="block text-xs text-gray-400 hover:text-[#1a237e] italic">Lihat Semua</a>
                         @endif
                     </div>
                 </div>
                 @endforeach
             </div>
        </div>

        <a href="{{ route('pemesanan') }}" class="block text-sm font-medium {{ request()->routeIs('pemesanan') ? 'text-[#1a237e] font-semibold' : 'text-[#616161]' }}">Buat Pesanan</a>
    </div>
</div>
</div>

@auth
{{-- Mobile floating WA button removed as it is now a global layout component --}}
@endauth

<style>
    .nav-link {
        position: relative;
        padding-bottom: 4px;
    }
    .nav-link::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background: #00e5ff;
        border-radius: 999px;
        transition: width 0.25s ease;
    }
    .nav-link:hover::after {
        width: 100%;
    }
    .nav-link-active::after {
        width: 100% !important;
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 50%, 90% { transform: translateX(-6px); }
        30%, 70% { transform: translateX(6px); }
    }
    .animate-shake {
        animation: shake 0.5s ease-in-out;
    }
    @keyframes bounceIn {
        0% { transform: scale(0.5); opacity: 0; }
        60% { transform: scale(1.08); }
        80% { transform: scale(0.95); }
        100% { transform: scale(1); opacity: 1; }
    }
    .animate-bounceIn {
        animation: bounceIn 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    }
    @keyframes fadeOut {
        0% { opacity: 1; transform: translateY(0); }
        100% { opacity: 0; transform: translateY(-10px); }
    }
    .animate-fadeOut {
        animation: fadeOut 0.3s ease-out forwards;
    }
    @keyframes badge-pop {
        0% { transform: scale(1); }
        50% { transform: scale(1.6); }
        100% { transform: scale(1); }
    }
    .animate-badge-pop {
        animation: badge-pop 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    }
</style>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('summary', {
            notifUnread: 0,
            cartCount: 0,
            _timer: null,
            async fetch() {
                try {
                    const res = await fetch('{{ route("api.user-summary") }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    this.notifUnread = data.notifikasi?.unread ?? 0;
                    this.cartCount = data.cart?.count ?? 0;
                } catch (e) {}
            }
        });
        Alpine.nextTick(() => {
            Alpine.store('summary').fetch();
            Alpine.store('summary')._timer = setInterval(() => Alpine.store('summary').fetch(), 60000);
        });
    });

    function authSidebar() {
        return {
            sidebarOpen: false,
            tab: 'login',
            agreeTerms: false,
            agreePrivacy: false,
            agreeMarketing: false,
            showWarning: false,
            warnTimer: null,

            init() {
                @guest
                var params = new URLSearchParams(window.location.search);
                var auth = params.get('auth');
                if (auth === 'login' || auth === 'register') {
                    this.openSidebar(auth);
                    if (history.replaceState) {
                        var url = window.location.protocol + '//' + window.location.host + window.location.pathname + window.location.hash;
                        history.replaceState(null, '', url);
                    }
                }
                @if($errors->any())
                this.openSidebar('login');
                @endif
                @endguest
            },

            submitForm(formEl) {
                if (!this.agreeTerms || !this.agreePrivacy) {
                    this.showWarning = true;
                    clearTimeout(this.warnTimer);
                    this.warnTimer = setTimeout(() => { this.showWarning = false; }, 4000);
                    return;
                }
                formEl.submit();
            },

            dismissWarn() {
                this.showWarning = false;
                clearTimeout(this.warnTimer);
            },

            openSidebar(tab) {
                this.agreeTerms = false;
                this.agreePrivacy = false;
                this.agreeMarketing = false;
                this.showWarning = false;
                this.tab = tab;
                this.sidebarOpen = true;
            }
        }
    }

    function cartDropdown() {
        return {
            cartOpen: false,
            cartItems: [],
            hoverTimer: null,
            loadingCart: false,

            async fetchCart() {
                this.loadingCart = true;
                try {
                    const res = await fetch('{{ route("cart.index") }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    this.cartItems = data.items || [];
                } catch (e) {
                } finally {
                    this.loadingCart = false;
                }
            },

            async removeItem(item) {
                try {
                    const res = await fetch('/cart/' + item.id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.cartItems = this.cartItems.filter(i => i.id !== item.id);
                    }
                } catch (e) {}
            }
        }
    }

    function notificationDropdown() {
        return {
            notifOpen: false,
            notifications: [],
            hoverTimer: null,
            loadingNotif: false,

            async fetchNotifications() {
                this.loadingNotif = true;
                try {
                    const res = await fetch('{{ route("notifikasi.recent") }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    this.notifications = await res.json();
                } catch (e) {
                } finally {
                    this.loadingNotif = false;
                }
            },

            async markRead(notificationId) {
                try {
                    await fetch('/notifikasi/' + notificationId + '/read', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        }
                    });
                    const summary = Alpine.store('summary');
                    if (summary.notifUnread > 0) summary.notifUnread--;
                } catch (e) {}
            },

            async markAllRead() {
                try {
                    await fetch('{{ route("notifikasi.read-all") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        }
                    });
                    Alpine.store('summary').notifUnread = 0;
                    this.notifOpen = false;
                } catch (e) {}
            },

            formatDate(dateString) {
                const date = new Date(dateString);
                return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            }
        }
    }
</script>
