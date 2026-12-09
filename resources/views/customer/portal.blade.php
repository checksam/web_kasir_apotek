<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal Pelanggan | PharmaPOS</title>
    <meta name="description" content="Cari produk apotek dan buat pesanan untuk diambil langsung di apotek.">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body { font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
@php
    $currentUser = auth()->user();
    $phone = $customer->phone ?: 'Nomor telepon belum ditambahkan';
    $estimatedPointValue = number_format($customer->reward_points * 20, 0, ',', '.');
    $categoryStyles = [
        'otc-flu' => 'bg-emerald-100 text-emerald-800',
        'vitamins' => 'bg-amber-100 text-amber-800',
        'digestive' => 'bg-sky-100 text-sky-800',
        'prescription' => 'bg-indigo-100 text-indigo-800',
        'mother-child' => 'bg-rose-100 text-rose-800',
        'care' => 'bg-cyan-100 text-cyan-800',
    ];
@endphp

<div class="min-h-screen lg:pl-60">
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col bg-[#2d3235] text-slate-300 lg:flex">
        <a href="{{ route('pelanggan.dashboard') }}" class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-teal-700 text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 3h4v7h7v4h-7v7h-4v-7H3v-4h7V3Z" fill="currentColor"/></svg>
            </span>
            <span><span class="block text-lg font-bold leading-tight text-white">PharmaPOS</span><span class="text-[11px] text-slate-400">Portal Pelanggan</span></span>
        </a>
        <div class="p-4">
            <div class="flex items-center gap-3 rounded-xl border border-white/5 bg-white/5 p-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-600 text-white">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                <span class="min-w-0"><span class="block truncate text-sm font-semibold text-white">{{ $customer->name }}</span><span class="text-xs text-slate-400">Pelanggan</span></span>
            </div>
        </div>
        <nav class="mt-2 flex-1 px-3" aria-label="Navigasi pelanggan">
            <a href="#katalog" class="flex items-center gap-3 rounded-lg bg-teal-700 px-3.5 py-3 text-sm font-semibold text-white" aria-current="page">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5 5m2 8-2 2c-.6.7-.2 1.7.7 1.7H17m-9 2a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm9 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z"/></svg>
                Katalog &amp; Pesanan
            </a>
            <a href="#keranjang" class="mt-1 flex items-center gap-3 rounded-lg px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 7h12l1 14H5L6 7Zm3 0a3 3 0 0 1 6 0"/></svg>
                Keranjang
                <span id="sidebar-cart-count" class="ml-auto rounded-full bg-white/10 px-2 py-0.5 text-xs">{{ $cart['count'] }}</span>
            </a>
        </nav>
        <div class="border-t border-white/10 p-4">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm text-slate-300 hover:bg-white/5 hover:text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-14 max-w-[1600px] items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-700 text-sm font-bold text-white lg:hidden">P</span>
                <p class="hidden text-xs text-slate-500 sm:block">Home <span class="px-1 text-slate-300">›</span> Portal Pelanggan</p>
                <p class="text-sm font-semibold text-slate-700 sm:hidden">Portal Pelanggan</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="#keranjang" class="relative rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Lihat keranjang">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13 5 5m2 8-2 2c-.6.7-.2 1.7.7 1.7H17m-9 2a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm9 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z"/></svg>
                    <span id="header-cart-count" class="absolute -right-0.5 -top-0.5 min-w-4 rounded-full bg-teal-700 px-1 text-center text-[10px] font-bold text-white">{{ $cart['count'] }}</span>
                </a>
                <span class="hidden text-sm font-medium text-slate-600 sm:inline">{{ $customer->name }}</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-teal-50 text-sm font-bold text-teal-800">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1600px] px-4 py-5 sm:px-6 lg:px-8">
        @if (session('order_status'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('order_status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Tidak dapat memproses permintaan:</p>
                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="mb-5">
            <p class="text-xs font-medium text-slate-500">Home <span class="px-1 text-slate-300">›</span> Transaksi <span class="px-1 text-slate-300">›</span> <span class="text-teal-700">Portal Pemesanan Pelanggan</span></p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Katalog &amp; Pemesanan Mandiri Pelanggan</h1>
            <p class="mt-1 text-sm text-slate-600">Pilih produk yang tersedia dan pesan untuk diambil langsung di apotek.</p>
            <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-teal-50 px-3 py-1.5 text-xs font-medium text-teal-800">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Layanan apotek tersedia <span class="text-teal-300">•</span> Pesanan menunggu konfirmasi dan pembayaran di apotek
            </p>
        </div>

        <div class="mb-5 grid gap-4 xl:grid-cols-[minmax(0,1.55fr)_minmax(280px,1fr)]">
            <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[1.4fr_1fr] sm:p-5" aria-label="Informasi pelanggan">
                <div class="flex items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-teal-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21a8 8 0 0 1 16 0"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="truncate text-base font-bold text-slate-900">{{ $customer->name }}</h2>
                        <p class="mt-1 text-xs text-slate-500">ID: #{{ $customer->member_code }} <span class="px-1">•</span> {{ $phone }}</p>
                    </div>
                    <span class="hidden rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600 sm:inline-flex">{{ $customer->membership_tier ?: 'Regular Member' }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-4 sm:border-l sm:border-t-0 sm:pl-5 sm:pt-0">
                    <div>
                        <p class="text-xs font-medium text-slate-500">Reward Poin</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">✹ {{ number_format($customer->reward_points, 0, ',', '.') }} <span class="text-xs font-medium text-slate-500">Poin</span></p>
                    </div>
                    <div class="rounded-xl bg-teal-50 px-3 py-2 text-right">
                        <p class="text-[10px] font-medium text-slate-500">Estimasi nilai tukar</p>
                        <p class="mt-0.5 text-sm font-bold text-teal-800">Rp {{ $estimatedPointValue }}</p>
                    </div>
                </div>
            </section>

            <section class="flex items-center justify-between gap-4 overflow-hidden rounded-2xl bg-gradient-to-br from-teal-700 to-cyan-800 p-5 text-white shadow-sm" aria-label="Pengambilan pesanan">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-semibold text-teal-50"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Pilihan pengambilan</span>
                    <h2 class="mt-3 text-lg font-bold">Ambil di Apotek</h2>
                    <p class="mt-1 max-w-xs text-xs leading-5 text-teal-50/90">Pesanan disiapkan untuk diambil di apotek setelah dikonfirmasi.</p>
                </div>
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/15">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M5 10l1-5h12l1 5M5 10v10h14V10M9 20v-6h6v6"/></svg>
                </span>
            </section>
        </div>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px] 2xl:grid-cols-[minmax(0,1fr)_380px]">
            <section id="katalog" class="min-w-0">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <form id="catalog-filter" method="GET" action="{{ route('pelanggan.dashboard') }}">
                        <div class="flex flex-col gap-3 md:flex-row">
                            <label class="relative min-w-0 flex-1">
                                <span class="sr-only">Cari obat atau keluhan</span>
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/></svg>
                                <input id="catalog-search" type="search" name="search" value="{{ $search }}" placeholder="Cari nama obat, merek, kandungan generik, atau keluhan..." class="w-full rounded-xl border border-slate-300 bg-slate-50 py-3 pl-10 pr-3 text-sm outline-none transition focus:border-teal-500 focus:bg-white focus:ring-2 focus:ring-teal-100">
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-500">
                                <span class="hidden shrink-0 md:inline">Urutkan:</span>
                                <select id="catalog-sort" name="sort" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm text-slate-700 md:w-auto">
                                    <option value="relevant" @selected($sort === 'relevant')>Paling Relevan</option>
                                    <option value="price_asc" @selected($sort === 'price_asc')>Harga Terendah</option>
                                    <option value="price_desc" @selected($sort === 'price_desc')>Harga Tertinggi</option>
                                    <option value="name" @selected($sort === 'name')>Nama A–Z</option>
                                </select>
                            </label>
                        </div>
                        <input id="catalog-category" type="hidden" name="category" value="{{ $category }}">
                    </form>
                    <div class="mt-4 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Filter kategori produk">
                        @foreach ($categories as $key => $label)
                            <button type="button" data-category="{{ $key }}" aria-pressed="{{ $category === $key ? 'true' : 'false' }}" class="shrink-0 rounded-full border px-3.5 py-2 text-xs font-semibold transition {{ $category === $key ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-teal-200 hover:text-teal-800' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="mb-3 mt-5 flex items-center justify-between gap-3">
                    <div><h2 class="text-lg font-bold text-slate-900">Produk untuk Anda</h2><p class="mt-0.5 text-xs text-slate-500">{{ number_format($products->total(), 0, ',', '.') }} produk tersedia</p></div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Stok diperbarui langsung</span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
                    @forelse ($products as $product)
                        @php
                            $productPrice = $product->promo_price && $product->promo_price < $product->selling_price ? $product->promo_price : $product->selling_price;
                            $isPromo = $product->promo_price && $product->promo_price < $product->selling_price;
                            $badgeStyle = $categoryStyles[$category] ?? ($product->is_controlled ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800');
                            $productName = mb_strtolower($product->name);
                            $productImage = match (true) {
                                str_contains($productName, 'amoxicillin') => 'images/products/amoxicillin-250mg.jpg',
                                str_contains($productName, 'obh combi') => 'images/products/obh-combi-100ml.jpg',
                                str_contains($productName, 'paracetamol') => 'images/products/paracetamol-500mg.jpg',
                                str_contains($productName, 'vitamin c') => 'images/products/vitamin-c-1000mg.jpg',
                                default => null,
                            };
                            $hasProductImage = $productImage && file_exists(public_path($productImage));
                        @endphp
                        <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                            <div class="relative flex h-40 items-center justify-center overflow-hidden bg-gradient-to-br from-slate-100 via-white to-teal-50">
                                <span class="absolute left-3 top-3 rounded-full px-2.5 py-1 text-[10px] font-bold {{ $product->is_controlled ? 'bg-indigo-100 text-indigo-800' : $badgeStyle }}">{{ $product->is_controlled ? 'Obat Resep/Keras' : $product->category }}</span>
                                @if ($isPromo)<span class="absolute right-3 top-3 rounded-full bg-rose-600 px-2.5 py-1 text-[10px] font-bold text-white">Promo</span>@endif
                                <div class="relative flex h-32 w-32 items-center justify-center overflow-hidden rounded-2xl border border-white bg-white/80 shadow-lg shadow-slate-900/5">
                                    @if ($hasProductImage)
                                        <img src="{{ asset($productImage) }}" alt="Kemasan {{ $product->name }}" loading="lazy" class="h-full w-full object-contain p-1" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden')">
                                    @endif
                                    <div data-product-image-fallback @class(['flex h-full w-full items-center justify-center', 'hidden' => $hasProductImage])>
                                    @if (str_contains(mb_strtolower($product->category), 'sirup'))
                                        <svg class="h-16 w-16 text-amber-700" viewBox="0 0 64 64" fill="none" aria-hidden="true"><path d="M24 7h16v8l5 5v34a4 4 0 0 1-4 4H23a4 4 0 0 1-4-4V20l5-5V7Z" fill="#FDE68A" stroke="currentColor" stroke-width="2"/><path d="M24 7h16v8H24zM20 31h24v13H20z" fill="#FEF3C7" stroke="currentColor" stroke-width="2"/><path d="M25 36h14M25 40h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                    @elseif (str_contains(mb_strtolower($product->category), 'alat'))
                                        <svg class="h-16 w-16 text-sky-700" viewBox="0 0 64 64" fill="none" aria-hidden="true"><rect x="11" y="13" width="42" height="38" rx="7" fill="#E0F2FE" stroke="currentColor" stroke-width="2"/><path d="M32 21v22M21 32h22" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><circle cx="47" cy="19" r="3" fill="#14B8A6"/></svg>
                                    @else
                                        <svg class="h-16 w-16 text-teal-700" viewBox="0 0 64 64" fill="none" aria-hidden="true"><rect x="8" y="18" width="48" height="30" rx="8" transform="rotate(-12 8 18)" fill="#F1F5F9" stroke="currentColor" stroke-width="2"/><path d="m15 25 36-8" stroke="#0F766E" stroke-width="5" stroke-linecap="round"/><path d="m22 37 15-3" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round"/><circle cx="27" cy="27" r="3" fill="#14B8A6"/><circle cx="39" cy="24" r="3" fill="#F59E0B"/><circle cx="30" cy="39" r="3" fill="#F43F5E"/></svg>
                                    @endif
                                    </div>
                                </div>
                                <span class="absolute bottom-2 right-3 rounded-md bg-white/90 px-2 py-1 text-[10px] font-medium text-slate-500">{{ $product->package_size ?: ($product->unit ?: 'Satuan') }}</span>
                            </div>
                            <div class="flex flex-1 flex-col p-4">
                                <p class="text-[11px] font-medium text-slate-500">{{ $product->manufacturer ?: 'Produk PharmaPOS' }} <span class="px-1">•</span> {{ $product->package_size ?: ($product->unit ?: 'Satuan') }}</p>
                                <h3 class="mt-1 line-clamp-1 text-base font-bold text-slate-900">{{ $product->name }}</h3>
                                <p class="mt-1.5 line-clamp-2 min-h-9 text-xs leading-5 text-slate-600">{{ $product->description ?: 'Produk kesehatan untuk mendukung kebutuhan Anda. Gunakan sesuai petunjuk pada kemasan.' }}</p>
                                @if ($product->is_controlled)
                                    <p class="mt-2 rounded-lg bg-indigo-50 px-2.5 py-2 text-[11px] leading-4 text-indigo-800">Memerlukan resep. Pemesanan obat resep belum tersedia melalui portal ini.</p>
                                @endif
                                <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                                    <span class="text-xs text-slate-500">Stok: <strong class="{{ (int) $product->sellable_stock < 10 ? 'text-amber-700' : 'text-slate-700' }}">{{ number_format((int) $product->sellable_stock, 0, ',', '.') }} {{ $product->unit ?: 'pcs' }}</strong></span>
                                    <span class="text-[10px] font-medium text-slate-400">Tersedia</span>
                                </div>
                                <div class="mt-3 flex items-end justify-between gap-2">
                                    <div class="min-w-0">
                                        @if ($isPromo)<p class="text-[10px] text-slate-400 line-through">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</p>@endif
                                        <p class="text-[10px] font-medium text-slate-500">Harga / {{ $product->unit ?: 'pcs' }}</p>
                                        <p class="text-lg font-bold leading-tight text-teal-800">Rp {{ number_format($productPrice, 0, ',', '.') }}</p>
                                    </div>
                                    @if ($product->is_controlled)
                                        <button type="button" disabled class="cursor-not-allowed rounded-lg bg-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-500">Tidak tersedia</button>
                                    @else
                                        <form method="POST" action="{{ route('pelanggan.cart.add') }}" class="js-add-to-cart">
                                            @csrf
                                            <input type="hidden" name="item_id" value="{{ $product->id }}">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-700 px-3 py-2.5 text-xs font-semibold text-white transition hover:bg-teal-800">
                                                <span aria-hidden="true">+</span> Keranjang
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 2xl:col-span-3">
                            <p class="font-semibold text-slate-800">Produk tidak ditemukan</p>
                            <p class="mt-1 text-sm text-slate-500">Ubah kata pencarian atau pilih kategori lain.</p>
                        </div>
                    @endforelse
                </div>
                @if ($products->hasPages())
                    <div class="mt-5 rounded-xl border border-slate-200 bg-white px-4 py-3">{{ $products->links() }}</div>
                @endif
            </section>

            <aside id="keranjang" class="scroll-mt-20 xl:sticky xl:top-[4.5rem]">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 7h12l1 14H5L6 7Zm3 0a3 3 0 0 1 6 0"/></svg>
                            </span>
                            <div><h2 class="font-bold text-slate-900">Ringkasan Keranjang</h2><p class="text-[11px] text-slate-500"><span id="cart-count">{{ $cart['count'] }}</span> produk dipilih</p></div>
                        </div>
                        <button id="clear-cart" type="button" @disabled($cart['items'] === []) class="text-xs font-semibold text-rose-600 hover:text-rose-800 disabled:cursor-not-allowed disabled:opacity-40">Kosongkan</button>
                    </div>

                    <div id="cart-error" class="hidden mx-4 mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" role="alert"></div>
                    <div id="cart-items" class="max-h-[320px] space-y-2 overflow-y-auto p-4">
                        @forelse ($cart['items'] as $line)
                            <div class="rounded-xl bg-slate-50 p-3" data-cart-item="{{ $line['id'] }}">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="line-clamp-1 text-xs font-semibold text-slate-800">{{ $line['name'] }}</p>
                                    <button type="button" data-remove-item="{{ $line['id'] }}" aria-label="Hapus {{ $line['name'] }}" class="text-slate-400 hover:text-rose-600">×</button>
                                </div>
                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <span class="text-[10px] text-slate-500">Rp {{ number_format($line['price'], 0, ',', '.') }} / {{ $line['unit'] }}</span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" data-quantity-delta="-1" data-item-id="{{ $line['id'] }}" class="flex h-6 w-6 items-center justify-center rounded border border-slate-200 bg-white text-sm hover:border-teal-400" aria-label="Kurangi jumlah">−</button>
                                        <span class="min-w-4 text-center text-xs font-semibold">{{ $line['quantity'] }}</span>
                                        <button type="button" data-quantity-delta="1" data-item-id="{{ $line['id'] }}" class="flex h-6 w-6 items-center justify-center rounded border border-slate-200 bg-white text-sm hover:border-teal-400" aria-label="Tambah jumlah">+</button>
                                    </div>
                                    <span class="text-xs font-bold text-slate-800">Rp {{ number_format($line['line_total'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @empty
                            <div id="empty-cart" class="rounded-xl border border-dashed border-slate-200 px-3 py-7 text-center">
                                <p class="text-sm font-medium text-slate-600">Keranjang masih kosong</p>
                                <p class="mt-1 text-xs text-slate-400">Pilih produk untuk mulai memesan.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="border-t border-slate-100 px-4 pb-4">
                        <div class="flex items-center justify-between py-3">
                            <div><p class="text-xs font-semibold text-slate-700">Metode pengambilan</p><p class="mt-0.5 text-[10px] text-slate-500">Pesanan diambil langsung di apotek</p></div>
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-2 text-xs font-semibold text-teal-800">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M5 10l1-5h12l1 5M5 10v10h14V10"/></svg>
                                Ambil di Apotek
                            </span>
                        </div>

                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <div><p class="text-xs font-semibold text-slate-800">✹ Tukar Poin Member</p><p class="mt-0.5 text-[10px] text-slate-500">Saldo: {{ number_format($customer->reward_points, 0, ',', '.') }} poin</p></div>
                                @if ($cart['points_redeemed'] > 0)
                                    <span class="text-[10px] font-semibold text-emerald-700">{{ number_format($cart['points_redeemed'], 0, ',', '.') }} poin aktif</span>
                                @else
                                    <span class="text-[10px] text-slate-500">50 poin = Rp 1.000</span>
                                @endif
                            </div>
                            <form id="redeem-form" class="mt-2 flex gap-2">
                                <label for="points-input" class="sr-only">Jumlah poin yang ditukar</label>
                                <input id="points-input" type="text" inputmode="numeric" autocomplete="off" placeholder="Kelipatan 50 poin" value="{{ $cart['points_redeemed'] ?: '' }}" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                                <button type="submit" class="rounded-lg bg-white px-3 py-2 text-xs font-semibold text-teal-800 ring-1 ring-teal-200 hover:bg-teal-50">Tukar</button>
                                <button id="cancel-points" type="button" class="rounded-lg px-2 py-2 text-xs font-medium text-slate-500 hover:bg-white">Batal</button>
                            </form>
                            <p id="points-note" class="mt-2 text-[10px] text-emerald-700">{{ $cart['points_redeemed'] > 0 ? 'Potongan Rp '.number_format($cart['loyalty_discount'], 0, ',', '.').' telah diterapkan.' : 'Poin ditukar dalam kelipatan 50.' }}</p>
                        </div>

                        <dl class="mt-4 space-y-2 border-b border-slate-100 pb-4 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Subtotal Pesanan</dt><dd id="cart-subtotal" class="font-medium text-slate-700">Rp {{ number_format($cart['subtotal'], 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-emerald-700">Diskon Poin Loyalty</dt><dd id="cart-discount" class="font-semibold text-emerald-700">− Rp {{ number_format($cart['loyalty_discount'], 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Biaya Kemas</dt><dd id="cart-packaging" class="font-medium text-slate-700">{{ $packagingFee > 0 && $cart['items'] !== [] ? 'Rp '.number_format($packagingFee, 0, ',', '.') : 'Gratis (Ambil Sendiri)' }}</dd></div>
                        </dl>
                        <div class="flex items-center justify-between py-3">
                            <span class="text-sm font-bold text-slate-900">Total Tagihan</span>
                            <span id="cart-total" class="text-lg font-bold text-teal-800">Rp {{ number_format($cart['total'], 0, ',', '.') }}</span>
                        </div>
                        <form method="POST" action="{{ route('pelanggan.checkout') }}" id="checkout-form">
                            @csrf
                            <button id="checkout-button" type="submit" @disabled($cart['items'] === []) class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-teal-800 disabled:cursor-not-allowed disabled:bg-slate-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>
                                Lanjut ke Pembayaran &amp; Checkout
                            </button>
                        </form>
                        <p class="mt-3 text-center text-[10px] leading-4 text-slate-400">Pembayaran dilakukan saat pengambilan di apotek. Ketersediaan stok akan diverifikasi kembali ketika pesanan dikonfirmasi.</p>
                    </div>
                </section>
            </aside>
        </div>
    </main>
</div>

<script>
(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const cartItemsElement = document.getElementById('cart-items');
    const errorElement = document.getElementById('cart-error');
    const cartCountElement = document.getElementById('cart-count');
    const sidebarCountElement = document.getElementById('sidebar-cart-count');
    const headerCountElement = document.getElementById('header-cart-count');
    const subtotalElement = document.getElementById('cart-subtotal');
    const discountElement = document.getElementById('cart-discount');
    const packagingElement = document.getElementById('cart-packaging');
    const totalElement = document.getElementById('cart-total');
    const checkoutButton = document.getElementById('checkout-button');
    const clearButton = document.getElementById('clear-cart');
    const pointsInput = document.getElementById('points-input');
    const pointsNote = document.getElementById('points-note');
    const currency = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const defaultCart = @js($cart);
    const packagingFee = @js($packagingFee);
    const endpoints = {
        add: @js(route('pelanggan.cart.add')),
        updateBase: @js(url('/pelanggan/cart/items')),
        clear: @js(route('pelanggan.cart.clear')),
        redeem: @js(route('pelanggan.cart.redeem')),
    };
    let cartState = defaultCart;
    let busy = false;

    const rupiah = (value) => `Rp ${currency.format(Number(value) || 0)}`;
    const showError = (message) => {
        errorElement.textContent = message;
        errorElement.classList.remove('hidden');
    };
    const hideError = () => {
        errorElement.textContent = '';
        errorElement.classList.add('hidden');
    };
    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    function renderCart() {
        cartItemsElement.replaceChildren();
        if (!cartState.items.length) {
            const empty = element('div', 'rounded-xl border border-dashed border-slate-200 px-3 py-7 text-center');
            empty.append(element('p', 'text-sm font-medium text-slate-600', 'Keranjang masih kosong'));
            empty.append(element('p', 'mt-1 text-xs text-slate-400', 'Pilih produk untuk mulai memesan.'));
            cartItemsElement.append(empty);
        } else {
            cartState.items.forEach((item) => {
                const card = element('div', 'rounded-xl bg-slate-50 p-3');
                card.dataset.cartItem = item.id;
                const header = element('div', 'flex items-start justify-between gap-2');
                header.append(element('p', 'line-clamp-1 text-xs font-semibold text-slate-800', item.name));
                const remove = element('button', 'text-slate-400 hover:text-rose-600', '×');
                remove.type = 'button';
                remove.dataset.removeItem = item.id;
                remove.setAttribute('aria-label', `Hapus ${item.name}`);
                header.append(remove);
                card.append(header);

                const controls = element('div', 'mt-2 flex items-center justify-between gap-2');
                controls.append(element('span', 'text-[10px] text-slate-500', `${rupiah(item.price)} / ${item.unit}`));
                const quantityControl = element('div', 'flex items-center gap-2');
                const minus = element('button', 'flex h-6 w-6 items-center justify-center rounded border border-slate-200 bg-white text-sm hover:border-teal-400', '−');
                minus.type = 'button';
                minus.dataset.quantityDelta = '-1';
                minus.dataset.itemId = item.id;
                minus.setAttribute('aria-label', 'Kurangi jumlah');
                const quantity = element('span', 'min-w-4 text-center text-xs font-semibold', item.quantity);
                const plus = element('button', 'flex h-6 w-6 items-center justify-center rounded border border-slate-200 bg-white text-sm hover:border-teal-400', '+');
                plus.type = 'button';
                plus.dataset.quantityDelta = '1';
                plus.dataset.itemId = item.id;
                plus.setAttribute('aria-label', 'Tambah jumlah');
                quantityControl.append(minus, quantity, plus);
                controls.append(quantityControl, element('span', 'text-xs font-bold text-slate-800', rupiah(item.line_total)));
                card.append(controls);
                cartItemsElement.append(card);
            });
        }

        const count = cartState.count;
        cartCountElement.textContent = count;
        sidebarCountElement.textContent = count;
        headerCountElement.textContent = count;
        subtotalElement.textContent = rupiah(cartState.subtotal);
        discountElement.textContent = `− ${rupiah(cartState.loyalty_discount)}`;
        packagingElement.textContent = Number(cartState.packaging_fee) > 0
            ? rupiah(cartState.packaging_fee)
            : 'Gratis (Ambil Sendiri)';
        totalElement.textContent = rupiah(cartState.total);
        checkoutButton.disabled = cartState.items.length === 0;
        clearButton.disabled = cartState.items.length === 0;
        if (cartState.points_redeemed > 0) {
            pointsInput.value = cartState.points_redeemed;
            pointsNote.textContent = `Potongan ${rupiah(cartState.loyalty_discount)} telah diterapkan.`;
        } else {
            pointsInput.value = '';
            pointsNote.textContent = 'Poin ditukar dalam kelipatan 50.';
        }
    }

    async function requestCart(url, method, data) {
        if (busy) return;
        busy = true;
        hideError();
        document.querySelectorAll('#keranjang button, .js-add-to-cart button').forEach((button) => { button.disabled = true; });
        try {
            const response = await fetch(url, {
                method,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: data ? JSON.stringify(data) : undefined,
            });
            const payload = await response.json();
            if (!response.ok) {
                const errors = payload.errors ? Object.values(payload.errors).flat() : [];
                throw new Error(errors[0] || payload.message || 'Permintaan tidak dapat diproses.');
            }
            cartState = payload.cart;
            renderCart();
            if (payload.message) pointsNote.textContent = payload.message;
        } catch (error) {
            showError(error.message || 'Terjadi kesalahan. Silakan coba kembali.');
        } finally {
            busy = false;
            document.querySelectorAll('#keranjang button, .js-add-to-cart button').forEach((button) => { button.disabled = false; });
            clearButton.disabled = cartState.items.length === 0;
            checkoutButton.disabled = cartState.items.length === 0;
        }
    }

    document.querySelectorAll('.js-add-to-cart').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            requestCart(endpoints.add, 'POST', {
                item_id: Number(form.querySelector('[name="item_id"]').value),
                quantity: 1,
            });
        });
    });

    cartItemsElement.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-item]');
        if (removeButton) {
            requestCart(`${endpoints.updateBase}/${removeButton.dataset.removeItem}`, 'DELETE');
            return;
        }
        const quantityButton = event.target.closest('[data-quantity-delta]');
        if (!quantityButton) return;
        const item = cartState.items.find((line) => String(line.id) === quantityButton.dataset.itemId);
        if (!item) return;
        const nextQuantity = item.quantity + Number(quantityButton.dataset.quantityDelta);
        requestCart(`${endpoints.updateBase}/${item.id}`, 'PATCH', { quantity: Math.max(nextQuantity, 0) });
    });

    clearButton.addEventListener('click', () => {
        requestCart(endpoints.clear, 'DELETE');
    });

    document.getElementById('redeem-form').addEventListener('submit', (event) => {
        event.preventDefault();
        const points = pointsInput.value.replace(/\D/g, '');
        requestCart(endpoints.redeem, 'POST', { points: points || 0 });
    });
    document.getElementById('cancel-points').addEventListener('click', () => {
        requestCart(endpoints.redeem, 'POST', { points: 0 });
    });

    document.getElementById('catalog-sort').addEventListener('change', () => {
        document.getElementById('catalog-filter').requestSubmit();
    });
    document.querySelectorAll('[data-category]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('catalog-category').value = button.dataset.category;
            document.getElementById('catalog-filter').requestSubmit();
        });
    });

    document.getElementById('checkout-form').addEventListener('submit', (event) => {
        if (cartState.items.length === 0) {
            event.preventDefault();
            showError('Tambahkan produk ke keranjang terlebih dahulu.');
            return;
        }
        checkoutButton.disabled = true;
        checkoutButton.textContent = 'Memproses pesanan...';
    });

    renderCart();
})();
</script>
</body>
</html>
