@extends('layouts.dashboard')

@section('title', 'Pengiriman Pesanan & Live Share — Serean Tobacco')
@section('page_title', 'Pengiriman Pesanan & Live Lokasi')

@section('content')

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    @if (session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-circle-exclamation text-red-600 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-5 rounded-2xl bg-white border border-brand-border shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-brand-muted block font-medium">Sedang Dalam Pengiriman</span>
                <span class="font-serif font-extrabold text-lg sm:text-xl text-blue-700 mt-1 block">{{ $activeCount }} Pesanan</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-brand-border shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-brand-muted block font-medium">Siap Diantar (Tugas Saya)</span>
                <span class="font-serif font-extrabold text-lg sm:text-xl text-amber-700 mt-1 block">{{ $queuedCount }} Pesanan</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-boxes-packing"></i>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-brand-border shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-brand-muted block font-medium">Selesai Terkirim</span>
                <span class="font-serif font-extrabold text-lg sm:text-xl text-emerald-700 mt-1 block">{{ $completedCount }} Pesanan</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-base">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-brand-border shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-brand-border pb-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-brand-gold/30 text-brand-gold flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-location-crosshairs"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="font-serif font-bold text-base text-brand-espresso">Live Share Lokasi Driver</h3>
                        <span id="liveStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $isLiveSharing ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-stone-100 text-stone-600 border-stone-200' }}">
                            <span id="liveStatusDot" class="w-2 h-2 rounded-full {{ $isLiveSharing ? 'bg-emerald-500 animate-pulse' : 'bg-stone-400' }}"></span>
                            <span id="liveStatusText">{{ $isLiveSharing ? 'Live Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>
                    <p class="text-xs text-brand-muted mt-0.5">
                        Bagikan posisi GPS secara real-time ke pembeli dan admin untuk semua pesanan yang sedang Anda antar.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnToggleLive" onclick="toggleLiveShare()" class="px-4 py-2.5 rounded-full {{ $isLiveSharing ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700' }} text-white text-xs font-bold transition-all inline-flex items-center gap-2 shadow-sm cursor-pointer">
                    <i class="fa-solid {{ $isLiveSharing ? 'fa-stop' : 'fa-tower-broadcast' }}"></i>
                    <span id="btnToggleLiveText">{{ $isLiveSharing ? 'Hentikan Live Share' : 'Aktifkan Live Share GPS' }}</span>
                </button>

                <button type="button" onclick="simulateBesukiPoint()" class="px-4 py-2.5 rounded-full border border-brand-border hover:border-brand-gold bg-brand-surface text-brand-espresso text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer" title="Kirim koordinat uji coba di area Besuki Situbondo jika perangkat tidak memiliki GPS">
                    <i class="fa-solid fa-map-pin text-brand-gold"></i>
                    <span>Kirim Titik Uji (Besuki)</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            <div class="lg:col-span-8">
                <div id="driverMap" class="w-full h-64 sm:h-72 rounded-2xl border border-brand-border bg-stone-100 z-10"></div>
                <p class="text-[11px] text-brand-muted mt-2">
                    <i class="fa-solid fa-circle-info text-brand-gold mr-1"></i>
                    Anda juga dapat mengklik langsung titik di peta untuk memperbarui koordinat lokasi pengiriman saat ini.
                </p>
            </div>
            <div class="lg:col-span-4 space-y-3 text-xs">
                <div class="p-4 rounded-2xl bg-brand-surface border border-brand-border space-y-2">
                    <span class="text-[10px] uppercase font-bold text-brand-muted block">Koordinat Terkini</span>
                    <div class="font-mono font-bold text-sm text-brand-espresso" id="coordDisplay">
                        @if ($latestTracked)
                            {{ number_format($latestTracked->driver_latitude, 5) }}, {{ number_format($latestTracked->driver_longitude, 5) }}
                        @else
                            -7.73250, 113.68850 (Besuki)
                        @endif
                    </div>
                    <span class="text-[11px] text-brand-muted block" id="lastUpdatedText">
                        Terakhir diperbarui: {{ $latestTracked?->driver_location_updated_at?->diffForHumans() ?? 'Belum ada pembaruan' }}
                    </span>
                </div>

                <div class="p-4 rounded-2xl bg-amber-50/80 border border-brand-gold/30 text-[11px] text-amber-900 leading-relaxed">
                    <strong>Catatan Kurir:</strong><br>
                    Pastikan ada minimal 1 pesanan berstatus <strong>Dalam Pengiriman</strong> agar lokasi live Anda tampil di halaman pelacakan pembeli.
                </div>
            </div>
        </div>
    </div>

    @if ($availableOrders->isNotEmpty())
        <div class="bg-white rounded-3xl border border-brand-border shadow-sm p-5 sm:p-6 space-y-4">
            <div class="border-b border-brand-border pb-3">
                <h3 class="font-serif font-bold text-base text-brand-espresso">Pesanan Penjualan Siap Kirim (Belum Ada Driver)</h3>
                <p class="text-xs text-brand-muted mt-0.5">Pesanan yang sudah diproses gudang dan siap Anda antarkan ke pembeli.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($availableOrders as $order)
                    <div class="p-4 rounded-2xl bg-brand-surface border border-brand-border space-y-3 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono font-bold text-brand-gold block">{{ $order->invoice_code }}</span>
                                <h4 class="font-bold text-sm text-brand-espresso mt-0.5">{{ $order->customer_name }}</h4>
                                <span class="text-[11px] text-brand-muted block">{{ $order->customer_phone }}</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 shrink-0">
                                {{ number_format($order->total_weight_kg) }} Kg • {{ $order->fleet_type === 'tambahan_armada' ? 'Truk Kargo' : 'Pick Up' }}
                            </span>
                        </div>

                        <p class="text-[11px] text-stone-600 leading-relaxed">
                            <i class="fa-solid fa-location-dot text-brand-gold mr-1"></i>
                            {{ $order->full_address }}
                        </p>

                        <form action="{{ route('driver.pengiriman.start', $order->id) }}" method="POST" class="pt-2 border-t border-brand-border/60 flex justify-end">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-brand-espresso hover:bg-brand-dark text-white text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
                                <i class="fa-solid fa-truck-fast text-brand-gold"></i>
                                <span>Ambil &amp; Mulai Antar</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-brand-border shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-brand-border">
            <h3 class="font-serif font-bold text-base text-brand-espresso">Daftar Tugas Pengiriman Saya</h3>
            <p class="text-xs text-brand-muted mt-0.5">Kelola pengantaran pesanan penjualan yang ditugaskan kepada Anda.</p>
        </div>

        <div class="divide-y divide-brand-border">
            @forelse ($myDeliveries as $trx)
                @php
                    $badgeClass = match($trx->shipping_status) {
                        'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'dalam_pengiriman' => 'bg-blue-50 text-blue-700 border-blue-200',
                        default => 'bg-amber-50 text-amber-700 border-amber-200',
                    };
                    $statusLabel = match($trx->shipping_status) {
                        'terkirim' => 'Terkirim',
                        'dalam_pengiriman' => 'Dalam Pengiriman',
                        default => 'Siap Diantar (Diproses)',
                    };
                @endphp
                <div class="p-5 sm:p-6 space-y-4 text-xs hover:bg-brand-surface/40 transition-colors">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono font-bold text-sm text-brand-gold">{{ $trx->invoice_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                                @if ($trx->is_live_sharing && $trx->shipping_status === 'dalam_pengiriman')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Live Share
                                    </span>
                                @endif
                            </div>
                            <h4 class="font-bold text-sm text-brand-espresso mt-1">{{ $trx->customer_name }}</h4>
                            <p class="text-[11px] text-brand-muted mt-0.5">
                                <i class="fa-solid fa-location-dot text-brand-gold mr-1"></i>
                                {{ $trx->full_address }}
                            </p>
                            @if ($trx->customer_phone)
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $trx->customer_phone) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:underline mt-1">
                                    <i class="fa-brands fa-whatsapp"></i>
                                    <span>{{ $trx->customer_phone }}</span>
                                </a>
                            @endif
                        </div>

                        <div class="sm:text-right shrink-0">
                            <span class="text-[11px] text-brand-muted block">Muatan &amp; Armada</span>
                            <strong class="font-serif text-sm text-brand-espresso block">
                                {{ number_format($trx->total_weight_kg) }} Kg • {{ $trx->fleet_type === 'tambahan_armada' ? 'Truk Kargo' : 'Pick Up' }}
                            </strong>
                            <span class="text-[10px] font-mono text-stone-500">Resi: {{ $trx->tracking_number ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-brand-surface border border-brand-border/70 flex flex-wrap gap-3">
                        @foreach ($trx->items as $item)
                            <span class="text-[11px] text-brand-espresso font-medium bg-white px-2.5 py-1 rounded-lg border border-brand-border">
                                {{ $item->product_name }} ({{ $item->quantity_kg }} Kg)
                            </span>
                        @endforeach
                    </div>

                    @if ($trx->shipping_status === 'diproses')
                        <div class="flex justify-end">
                            <form action="{{ route('driver.pengiriman.start', $trx->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-5 py-2 rounded-full bg-brand-espresso hover:bg-brand-dark text-white text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer shadow-sm">
                                    <i class="fa-solid fa-play text-brand-gold text-[10px]"></i>
                                    <span>Mulai Pengiriman</span>
                                </button>
                            </form>
                        </div>
                    @elseif ($trx->shipping_status === 'dalam_pengiriman')
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-brand-border/60">
                            <form action="{{ route('driver.pengiriman.notes', $trx->id) }}" method="POST" class="flex-1 flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="tracking_notes" value="{{ $trx->tracking_notes }}" required placeholder="Update posisi / catatan perjalanan..." class="flex-1 px-3 py-2 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-xs">
                                <button type="submit" class="px-3.5 py-2 rounded-xl border border-brand-border bg-white hover:border-brand-gold text-brand-espresso font-bold text-xs cursor-pointer shrink-0">
                                    Simpan Catatan
                                </button>
                            </form>

                            <form action="{{ route('driver.pengiriman.complete', $trx->id) }}" method="POST" onsubmit="return confirm('Konfirmasi bahwa pesanan {{ $trx->invoice_code }} sudah sampai ke pembeli?')">
                                @csrf
                                <button type="submit" class="w-full sm:w-auto px-5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-sm">
                                    <i class="fa-solid fa-check-double"></i>
                                    <span>Selesai (Terkirim)</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="text-[11px] text-emerald-700 font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>{{ $trx->tracking_notes ?? 'Pengiriman telah selesai.' }}</span>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-10 text-center text-brand-muted text-xs">
                    Belum ada tugas pengiriman yang ditugaskan kepada Anda.
                </div>
            @endforelse
        </div>
    </div>

    <script>
        const defaultLat = {{ $latestTracked?->driver_latitude ?? -7.7325 }};
        const defaultLng = {{ $latestTracked?->driver_longitude ?? 113.6885 }};
        let isLiveActive = {{ $isLiveSharing ? 'true' : 'false' }};
        let watchId = null;
        let lastSentAt = 0;

        const driverMap = L.map('driverMap').setView([defaultLat, defaultLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(driverMap);

        let driverMarker = L.marker([defaultLat, defaultLng]).addTo(driverMap)
            .bindPopup('<strong>Posisi Driver</strong><br>{{ addslashes($user->name) }}')
            .openPopup();

        driverMap.on('click', function (e) {
            sendLocationUpdate(e.latlng.lat, e.latlng.lng, true);
        });

        function updateLiveUI(active, lat, lng, updatedAtText) {
            isLiveActive = active;
            const badge = document.getElementById('liveStatusBadge');
            const dot = document.getElementById('liveStatusDot');
            const statusText = document.getElementById('liveStatusText');
            const btn = document.getElementById('btnToggleLive');
            const btnText = document.getElementById('btnToggleLiveText');

            if (active) {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
                dot.className = 'w-2 h-2 rounded-full bg-emerald-500 animate-pulse';
                statusText.textContent = 'Live Aktif';
                btn.className = 'px-4 py-2.5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-all inline-flex items-center gap-2 shadow-sm cursor-pointer';
                btnText.textContent = 'Hentikan Live Share';
            } else {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-stone-100 text-stone-600 border-stone-200';
                dot.className = 'w-2 h-2 rounded-full bg-stone-400';
                statusText.textContent = 'Nonaktif';
                btn.className = 'px-4 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all inline-flex items-center gap-2 shadow-sm cursor-pointer';
                btnText.textContent = 'Aktifkan Live Share GPS';
            }

            if (typeof lat === 'number' && typeof lng === 'number') {
                driverMarker.setLatLng([lat, lng]);
                driverMap.panTo([lat, lng]);
                document.getElementById('coordDisplay').textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
            }

            if (updatedAtText) {
                document.getElementById('lastUpdatedText').textContent = 'Terakhir diperbarui: ' + updatedAtText;
            }
        }

        function sendLocationUpdate(lat, lng, liveState) {
            fetch('{{ route('driver.pengiriman.location') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    latitude: lat,
                    longitude: lng,
                    is_live_sharing: liveState
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'ok') {
                    updateLiveUI(data.is_live_sharing, data.latitude, data.longitude, data.updated_at);
                }
            })
            .catch(() => {});
        }

        function toggleLiveShare() {
            if (isLiveActive) {
                if (watchId !== null && navigator.geolocation) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
                const pos = driverMarker.getLatLng();
                sendLocationUpdate(pos.lat, pos.lng, false);
                return;
            }

            if (!navigator.geolocation) {
                alert('Browser tidak mendukung GPS. Gunakan klik peta atau tombol Titik Uji Besuki.');
                return;
            }

            watchId = navigator.geolocation.watchPosition(
                function (position) {
                    const now = Date.now();
                    if (now - lastSentAt < 4000) return;
                    lastSentAt = now;
                    sendLocationUpdate(position.coords.latitude, position.coords.longitude, true);
                },
                function () {
                    alert('Izin lokasi GPS ditolak atau tidak tersedia. Anda dapat klik peta atau gunakan tombol Kirim Titik Uji (Besuki).');
                },
                { enableHighAccuracy: true, maximumAge: 5000, timeout: 10000 }
            );
        }

        function simulateBesukiPoint() {
            const pos = driverMarker.getLatLng();
            const nextLat = pos.lat + (Math.random() * 0.004 - 0.0015);
            const nextLng = pos.lng + (Math.random() * 0.005 - 0.0015);
            sendLocationUpdate(nextLat, nextLng, true);
        }
    </script>

@endsection
