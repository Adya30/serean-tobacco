@extends('layouts.dashboard')

@section('title', 'Transaksi & Distribusi Armada — Serean Tobacco')
@section('page_title', 'Transaksi & Distribusi Armada')

@section('content')

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-5 rounded-2xl bg-white border border-brand-border shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-brand-muted block font-medium">Total Tonase Terjual</span>
                <span class="font-serif font-extrabold text-lg sm:text-xl text-brand-espresso mt-1 block">{{ number_format($totalTonaseKg) }} Kg</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-brand-gold flex items-center justify-center text-base">
                <i class="fa-solid fa-weight-scale"></i>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-brand-border shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-brand-muted block font-medium">Armada Pick Up (&lt;300 Kg)</span>
                <span class="font-serif font-extrabold text-lg sm:text-xl text-amber-700 mt-1 block">{{ $pickUpCount }} Pengantaran</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base">
                <i class="fa-solid fa-truck-pickup"></i>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-brand-border shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs text-brand-muted block font-medium">Tambahan Armada (&ge;300 Kg)</span>
                <span class="font-serif font-extrabold text-lg sm:text-xl text-emerald-700 mt-1 block">{{ $tambahanArmadaCount }} Pengantaran</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-base">
                <i class="fa-solid fa-truck-moving"></i>
            </div>
        </div>
    </div>

    <div class="p-4 rounded-2xl bg-amber-50/80 border border-brand-gold/30 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-info text-brand-gold text-base shrink-0"></i>
            <span class="text-brand-espresso font-semibold">
                Aturan Distribusi Logistik Sentra: Pesanan dengan tonase &lt; 300 Kg otomatis dialokasikan menggunakan <strong>Mobil Pick Up</strong>. Untuk pesanan &ge; 300 Kg, sistem menginstruksikan <strong>Tambahan Armada Truk Kargo</strong>.
            </span>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-brand-border shadow-sm p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-brand-border pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 border border-brand-gold/25 text-brand-gold flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-base text-brand-espresso">Rekening Pembayaran Transfer</h3>
                    <p class="text-xs text-brand-muted">Kelola jenis bank dan nomor rekening tujuan transfer untuk ditampilkan ke pembeli saat checkout.</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('modalTambahBank').classList.remove('hidden')" class="px-4 py-2 rounded-full bg-brand-espresso hover:bg-brand-dark text-white text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer shadow-sm shrink-0">
                <i class="fa-solid fa-plus text-[11px] text-brand-gold"></i>
                <span>Tambah Rekening Bank</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
            @forelse ($bankAccounts as $bank)
                <div class="p-4 rounded-2xl bg-brand-surface border border-brand-border flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-sm text-brand-espresso">{{ $bank->bank_name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $bank->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-stone-100 text-stone-500 border border-stone-200' }}">
                                {{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <span class="font-mono font-bold text-sm text-brand-gold block mt-1">{{ $bank->account_number }}</span>
                        <span class="text-[11px] text-brand-muted block mt-0.5">a.n. {{ $bank->account_holder }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="openEditBankModal({{ json_encode($bank) }})" class="w-8 h-8 rounded-full border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-600 transition-colors inline-flex items-center justify-center cursor-pointer" title="Ubah Rekening">
                            <i class="fa-regular fa-pen-to-square text-xs"></i>
                        </button>
                        <form action="{{ route('dashboard.transaksi.bank.delete', $bank->id) }}" method="POST" onsubmit="return confirm('Hapus rekening bank ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-full border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 transition-colors inline-flex items-center justify-center cursor-pointer" title="Hapus Rekening">
                                <i class="fa-regular fa-trash-can text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 py-6 text-center text-brand-muted text-xs">
                    Belum ada rekening bank terdaftar. Klik "Tambah Rekening Bank" untuk menambahkan.
                </div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-brand-border shadow-sm overflow-hidden">
        <div class="block sm:hidden divide-y divide-brand-border">
            @forelse ($transactions as $trx)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-xs text-brand-gold block">{{ $trx->invoice_code }}</span>
                            <span class="font-bold text-brand-espresso text-sm block mt-0.5">{{ $trx->customer_name }}</span>
                            <span class="text-[11px] text-brand-muted block">{{ $trx->customer_phone }}</span>
                            <span class="text-[10px] text-stone-500 block mt-0.5">
                                {{ $trx->desa ? $trx->desa . ', ' . $trx->kecamatan . ', ' . $trx->kabupaten : $trx->customer_address }}
                            </span>
                        </div>
                        @php
                            $badgeClass = match($trx->shipping_status) {
                                'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'dalam_pengiriman' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'diproses' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                                default => 'bg-stone-100 text-stone-700 border-stone-200'
                            };
                            $statusLabel = match($trx->shipping_status) {
                                'terkirim' => 'Terkirim',
                                'dalam_pengiriman' => 'Dalam Pengiriman',
                                'diproses' => 'Diproses Gudang',
                                'dibatalkan' => 'Dibatalkan',
                                default => 'Menunggu Konfirmasi'
                            };
                        @endphp
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $badgeClass }} shrink-0">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-brand-surface border border-brand-border/60 text-xs space-y-1">
                        @foreach ($trx->items as $item)
                            <div class="flex justify-between text-[11px]">
                                <span class="text-brand-espresso font-semibold">{{ $item->product_name }}</span>
                                <span class="text-brand-muted">{{ $item->quantity_kg }} Kg</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs pt-1 border-t border-brand-border/60">
                        <div>
                            <span class="text-[10px] text-brand-muted block">Alokasi Armada</span>
                            @if ($trx->fleet_type === 'tambahan_armada')
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700">
                                    <i class="fa-solid fa-truck-moving text-[10px]"></i> Truk Kargo (&ge;300 Kg)
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-800">
                                    <i class="fa-solid fa-truck-pickup text-[10px]"></i> Pick Up (&lt;300 Kg)
                                </span>
                            @endif
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-brand-muted block">Total Tagihan</span>
                            <span class="font-serif font-bold text-sm text-brand-espresso block">
                                Rp {{ number_format($trx->total_price, 0, ',', '.') }}
                            </span>
                            @if ($trx->fleet_type === 'pick_up' && $trx->shipping_cost > 0)
                                <span class="text-[9px] text-amber-800 block">Ongkir 10%: Rp {{ number_format($trx->shipping_cost) }}</span>
                            @endif
                        </div>
                    </div>

                    @if (Auth::user()->isAdmin())
                        <div class="pt-2 border-t border-brand-border/60 flex items-center justify-end gap-2">
                            @if ($trx->shipping_status === 'dalam_pengiriman')
                                <button type="button" onclick="openTrackDriverModal('{{ $trx->id }}', '{{ $trx->invoice_code }}')" class="px-3.5 py-1.5 rounded-full border border-blue-200 bg-blue-50 text-blue-700 text-xs font-bold inline-flex items-center gap-1 cursor-pointer">
                                    <i class="fa-solid fa-location-dot text-xs"></i>
                                    <span>Lacak Driver</span>
                                </button>
                            @endif
                            <button type="button" onclick="openEditTransaksiModal({{ json_encode($trx) }})" class="px-4 py-1.5 rounded-full border border-brand-border hover:border-brand-gold bg-brand-surface text-brand-espresso text-xs font-bold transition-all inline-flex items-center gap-1 cursor-pointer">
                                <i class="fa-regular fa-pen-to-square text-xs text-amber-500"></i>
                                <span>Kelola Status &amp; Armada</span>
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-brand-muted text-xs">
                    Belum ada transaksi penjualan tercatat.
                </div>
            @endforelse
        </div>

        <div class="hidden sm:block overflow-x-auto no-scrollbar">
            <table class="w-full text-left text-xs">
                <thead class="bg-brand-surface border-b border-brand-border text-brand-muted font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-3 sm:px-4">Invoice &amp; Pembeli</th>
                        <th class="py-3 px-3 sm:px-4">Detail Item Pesanan</th>
                        <th class="py-3 px-3 sm:px-4 text-center">Tonase (Kg)</th>
                        <th class="py-3 px-3 sm:px-4">Rekomendasi Armada</th>
                        <th class="py-3 px-3 sm:px-4 text-right">Total Biaya</th>
                        <th class="py-3 px-3 sm:px-4 text-center">Status Kirim</th>
                        @if (Auth::user()->isAdmin())
                            <th class="py-3 px-3 sm:px-4 text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border">
                    @forelse ($transactions as $trx)
                        <tr class="hover:bg-brand-surface/60 transition-colors">
                            <td class="py-3.5 px-3 sm:px-4">
                                <div>
                                    <span class="font-mono font-bold text-xs text-brand-gold block">{{ $trx->invoice_code }}</span>
                                    <span class="font-bold text-brand-espresso text-xs block mt-0.5">{{ $trx->customer_name }}</span>
                                    <span class="text-[11px] text-brand-muted block">{{ $trx->customer_phone }}</span>
                                    <span class="text-[10px] text-stone-500 block mt-0.5">
                                        {{ $trx->desa ? 'Desa ' . $trx->desa . ', Kec. ' . $trx->kecamatan . ', ' . $trx->kabupaten : $trx->customer_address }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 sm:px-4">
                                <div class="space-y-1">
                                    @foreach ($trx->items as $item)
                                        <div class="text-[11px]">
                                            <strong class="text-brand-espresso">{{ $item->product_name }}</strong>
                                            <span class="text-brand-muted">({{ $item->quantity_kg }} Kg @ Rp {{ number_format($item->price_per_kg) }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-3 sm:px-4 text-center font-serif font-bold text-sm text-brand-espresso">
                                {{ number_format($trx->total_weight_kg) }} Kg
                            </td>
                            <td class="py-3.5 px-3 sm:px-4">
                                @if ($trx->fleet_type === 'tambahan_armada')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                        <i class="fa-solid fa-truck-moving text-emerald-600"></i>
                                        <span>Tambahan Armada (&ge;300 Kg)</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        <i class="fa-solid fa-truck-pickup text-amber-600"></i>
                                        <span>Pick Up (&lt;300 Kg)</span>
                                    </span>
                                @endif
                                <span class="block text-[10px] text-stone-500 mt-0.5">Resi: {{ $trx->tracking_number ?? 'Menunggu Alokasi' }}</span>
                            </td>
                            <td class="py-3.5 px-3 sm:px-4 text-right font-serif font-bold text-brand-espresso">
                                Rp {{ number_format($trx->total_price, 0, ',', '.') }}
                                @if ($trx->fleet_type === 'pick_up' && $trx->shipping_cost > 0)
                                    <span class="block text-[10px] text-amber-800 font-sans">
                                        Ongkir: Rp {{ number_format($trx->shipping_cost) }}
                                    </span>
                                @elseif ($trx->fleet_type === 'tambahan_armada')
                                    <span class="block text-[10px] text-emerald-700 font-sans">
                                        Bebas Ongkir Kargo
                                    </span>
                                @endif
                                <span class="block text-[10px] font-normal uppercase {{ $trx->payment_status === 'lunas' ? 'text-emerald-700 font-bold' : 'text-amber-600' }}">
                                    {{ $trx->payment_status === 'lunas' ? 'Lunas' : 'Belum Lunas' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 sm:px-4 text-center">
                                @php
                                    $badgeClass = match($trx->shipping_status) {
                                        'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'dalam_pengiriman' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'diproses' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                                        default => 'bg-stone-100 text-stone-700 border-stone-200'
                                    };
                                    $statusLabel = match($trx->shipping_status) {
                                        'terkirim' => 'Terkirim',
                                        'dalam_pengiriman' => 'Dalam Pengiriman',
                                        'diproses' => 'Diproses Gudang',
                                        'dibatalkan' => 'Dibatalkan',
                                        default => 'Menunggu Konfirmasi'
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $badgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                                @if ($trx->driver)
                                    <span class="block text-[10px] text-brand-muted mt-1">
                                        <i class="fa-solid fa-user-tie text-[9px] text-brand-gold mr-0.5"></i> {{ $trx->driver->name }}
                                    </span>
                                @endif
                            </td>
                            @if (Auth::user()->isAdmin())
                                <td class="py-3.5 px-3 sm:px-4 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($trx->shipping_status === 'dalam_pengiriman')
                                            <button type="button" onclick="openTrackDriverModal('{{ $trx->id }}', '{{ $trx->invoice_code }}')" class="px-3 py-1.5 rounded-full border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold transition-all inline-flex items-center gap-1 cursor-pointer" title="Lacak Lokasi Driver">
                                                <i class="fa-solid fa-location-dot text-xs"></i>
                                                <span>Lacak</span>
                                            </button>
                                        @endif
                                        <button type="button" onclick="openEditTransaksiModal({{ json_encode($trx) }})" class="px-3 py-1.5 rounded-full border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-600 text-xs font-bold transition-all inline-flex items-center gap-1 cursor-pointer">
                                            <i class="fa-regular fa-pen-to-square text-xs"></i>
                                            <span>Update</span>
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ Auth::user()->isAdmin() ? 7 : 6 }}" class="py-12 text-center text-brand-muted text-xs">
                                Belum ada transaksi penjualan tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@push('modals')
    @if (Auth::user()->isAdmin())
        <div id="modalEditTransaksi" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden no-scrollbar overflow-y-auto">
            <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-brand-border relative max-h-[90vh] overflow-y-auto no-scrollbar">
                <div class="flex items-center justify-between pb-4 border-b border-brand-border">
                    <div>
                        <h3 class="font-serif font-extrabold text-xl text-[#1a0f07] tracking-tight">Perbarui Status Transaksi &amp; Distribusi</h3>
                        <p class="text-xs text-brand-muted mt-0.5">Ubah status logistik pengantaran dan pembayaran pembeli.</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modalEditTransaksi').classList.add('hidden')" class="w-8 h-8 rounded-full border border-brand-border text-stone-400 hover:text-brand-dark hover:bg-brand-surface flex items-center justify-center transition-colors cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form id="formEditTransaksi" method="POST" class="space-y-4 pt-5 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="p-3 rounded-xl bg-brand-surface border border-brand-border">
                        <span class="text-[11px] text-brand-muted block">Kode Invoice:</span>
                        <span id="trx_invoice" class="font-mono font-bold text-sm text-brand-gold block"></span>
                        <span id="trx_customer" class="text-xs font-bold text-brand-espresso block mt-0.5"></span>
                        <span id="trx_fleet_recommendation" class="inline-block mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-brand-espresso"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-brand-espresso mb-1">Status Pengiriman <span class="text-red-500">*</span></label>
                            <select id="trx_shipping_status" name="shipping_status" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-xs transition-colors">
                                <option value="menunggu_konfirmasi">Menunggu Konfirmasi</option>
                                <option value="diproses">Diproses Gudang</option>
                                <option value="dalam_pengiriman">Dalam Pengiriman</option>
                                <option value="terkirim">Terkirim</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-brand-espresso mb-1">Status Pembayaran <span class="text-red-500">*</span></label>
                            <select id="trx_payment_status" name="payment_status" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-xs transition-colors">
                                <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                                <option value="lunas">Lunas</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Driver / Kurir Pengiriman</label>
                        <select id="trx_driver_id" name="driver_id" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-xs transition-colors">
                            <option value="">-- Belum Ditugaskan (Driver dapat mengambil mandiri) --</option>
                            @foreach ($drivers as $drv)
                                <option value="{{ $drv->id }}">{{ $drv->name }}{{ $drv->phone ? ' (' . $drv->phone . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Nomor Resi / Pelacakan Kargo</label>
                        <input type="text" id="trx_tracking_number" name="tracking_number" placeholder="Contoh: SRN-TRK-7841" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm transition-colors">
                    </div>

                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Estimasi Tiba</label>
                        <input type="text" id="trx_estimated_delivery" name="estimated_delivery" placeholder="Contoh: 28 Nov 2026" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm transition-colors">
                    </div>

                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Catatan Distribusi Pelacakan</label>
                        <textarea id="trx_tracking_notes" name="tracking_notes" rows="3" placeholder="Informasi muatan, unit armada yang membawa, atau status transit..." class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm transition-colors"></textarea>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2.5">
                        <button type="button" onclick="document.getElementById('modalEditTransaksi').classList.add('hidden')" class="px-5 py-2.5 rounded-full border border-brand-border text-brand-muted hover:bg-stone-50 font-semibold cursor-pointer transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-brand-espresso text-white hover:bg-brand-dark font-semibold shadow-sm cursor-pointer transition-colors">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openEditTransaksiModal(trx) {
                const form = document.getElementById('formEditTransaksi');
                form.action = '/dashboard/transaksi/' + trx.id;
                document.getElementById('trx_invoice').textContent = trx.invoice_code;
                document.getElementById('trx_customer').textContent = trx.customer_name + ' • Total ' + trx.total_weight_kg + ' Kg';
                document.getElementById('trx_fleet_recommendation').textContent = trx.fleet_name;
                document.getElementById('trx_shipping_status').value = trx.shipping_status;
                document.getElementById('trx_payment_status').value = trx.payment_status;
                document.getElementById('trx_driver_id').value = trx.driver_id || '';
                document.getElementById('trx_tracking_number').value = trx.tracking_number || '';
                document.getElementById('trx_estimated_delivery').value = trx.estimated_delivery || '';
                document.getElementById('trx_tracking_notes').value = trx.tracking_notes || '';
                document.getElementById('modalEditTransaksi').classList.remove('hidden');
            }

            function openEditBankModal(bank) {
                const form = document.getElementById('formEditBank');
                form.action = '/dashboard/transaksi/bank/' + bank.id;
                document.getElementById('edit_bank_name').value = bank.bank_name;
                document.getElementById('edit_account_number').value = bank.account_number;
                document.getElementById('edit_account_holder').value = bank.account_holder;
                document.getElementById('edit_bank_active').checked = !!bank.is_active;
                document.getElementById('modalEditBank').classList.remove('hidden');
            }
        </script>

        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

        <div id="modalTrackDriver" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
            <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-brand-border space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                    <div>
                        <h3 class="font-serif font-bold text-lg text-[#1a0f07]">Pelacakan Live Lokasi Driver</h3>
                        <p class="text-xs text-brand-muted" id="trackModalSubtitle">Memuat lokasi...</p>
                    </div>
                    <button type="button" onclick="closeTrackDriverModal()" class="w-8 h-8 rounded-full border border-brand-border text-stone-400 hover:text-brand-dark flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-brand-espresso" id="trackDriverName">Driver: -</span>
                    <span id="trackLiveBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-600 border border-stone-200">Menunggu GPS</span>
                </div>

                <div id="adminTrackMap" class="w-full h-72 rounded-2xl border border-brand-border bg-stone-100 z-10"></div>

                <div class="flex items-center justify-between text-[11px] text-brand-muted">
                    <span id="trackUpdatedText">Pembaruan: -</span>
                    <a id="adminGmapsLink" href="#" target="_blank" rel="noopener noreferrer" class="text-brand-gold font-bold hover:underline">Buka di Google Maps</a>
                </div>
            </div>
        </div>

        <script>
            let adminTrackMap = null;
            let adminTrackMarker = null;
            let adminTrackTimer = null;

            function openTrackDriverModal(trxId, invoiceCode) {
                document.getElementById('trackModalSubtitle').textContent = 'Invoice ' + invoiceCode;
                document.getElementById('modalTrackDriver').classList.remove('hidden');

                if (!adminTrackMap) {
                    adminTrackMap = L.map('adminTrackMap').setView([-7.7325, 113.6885], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(adminTrackMap);
                    adminTrackMarker = L.marker([-7.7325, 113.6885]).addTo(adminTrackMap);
                }

                setTimeout(() => adminTrackMap.invalidateSize(), 150);

                function fetchTrack() {
                    fetch('/transaksi/' + trxId + '/lokasi', { headers: { 'Accept': 'application/json' } })
                        .then(res => res.ok ? res.json() : null)
                        .then(data => {
                            if (!data) return;
                            document.getElementById('trackDriverName').textContent = 'Driver: ' + (data.driver_name || 'Belum ditugaskan');
                            const badge = document.getElementById('trackLiveBadge');
                            if (data.is_live_sharing) {
                                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                                badge.textContent = 'Live GPS Aktif';
                            } else {
                                badge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-600 border border-stone-200';
                                badge.textContent = 'Menunggu GPS';
                            }
                            document.getElementById('trackUpdatedText').textContent = 'Pembaruan: ' + (data.updated_at || 'Belum ada');
                            if (data.latitude !== null && data.longitude !== null) {
                                adminTrackMarker.setLatLng([data.latitude, data.longitude]);
                                adminTrackMap.panTo([data.latitude, data.longitude]);
                                document.getElementById('adminGmapsLink').href = 'https://www.google.com/maps?q=' + data.latitude + ',' + data.longitude;
                            }
                        })
                        .catch(() => {});
                }

                fetchTrack();
                if (adminTrackTimer) clearInterval(adminTrackTimer);
                adminTrackTimer = setInterval(fetchTrack, 5000);
            }

            function closeTrackDriverModal() {
                document.getElementById('modalTrackDriver').classList.add('hidden');
                if (adminTrackTimer) {
                    clearInterval(adminTrackTimer);
                    adminTrackTimer = null;
                }
            }
        </script>

        <div id="modalTambahBank" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-brand-border relative">
                <div class="flex items-center justify-between pb-4 border-b border-brand-border">
                    <h3 class="font-serif font-bold text-lg text-[#1a0f07]">Tambah Rekening Bank</h3>
                    <button type="button" onclick="document.getElementById('modalTambahBank').classList.add('hidden')" class="w-8 h-8 rounded-full border border-brand-border text-stone-400 hover:text-brand-dark flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form action="{{ route('dashboard.transaksi.bank.store') }}" method="POST" class="space-y-4 pt-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Jenis / Nama Bank <span class="text-red-500">*</span></label>
                        <input type="text" name="bank_name" required placeholder="Contoh: BCA, BRI, Mandiri" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Nomor Rekening <span class="text-red-500">*</span></label>
                        <input type="text" name="account_number" required placeholder="Contoh: 1234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Atas Nama Pemilik <span class="text-red-500">*</span></label>
                        <input type="text" name="account_holder" required placeholder="Contoh: Serean Tobacco" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded text-brand-espresso focus:ring-brand-gold">
                        <span class="font-semibold text-brand-espresso">Tampilkan rekening ini ke pembeli</span>
                    </label>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahBank').classList.add('hidden')" class="px-4 py-2 rounded-full border border-brand-border text-brand-muted hover:bg-stone-50 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-brand-espresso text-white hover:bg-brand-dark font-semibold cursor-pointer">Simpan Rekening</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="modalEditBank" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-brand-border relative">
                <div class="flex items-center justify-between pb-4 border-b border-brand-border">
                    <h3 class="font-serif font-bold text-lg text-[#1a0f07]">Ubah Rekening Bank</h3>
                    <button type="button" onclick="document.getElementById('modalEditBank').classList.add('hidden')" class="w-8 h-8 rounded-full border border-brand-border text-stone-400 hover:text-brand-dark flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <form id="formEditBank" method="POST" class="space-y-4 pt-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Jenis / Nama Bank <span class="text-red-500">*</span></label>
                        <input type="text" id="edit_bank_name" name="bank_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Nomor Rekening <span class="text-red-500">*</span></label>
                        <input type="text" id="edit_account_number" name="account_number" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Atas Nama Pemilik <span class="text-red-500">*</span></label>
                        <input type="text" id="edit_account_holder" name="account_holder" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="edit_bank_active" name="is_active" value="1" class="rounded text-brand-espresso focus:ring-brand-gold">
                        <span class="font-semibold text-brand-espresso">Tampilkan rekening ini ke pembeli</span>
                    </label>
                    <div class="pt-2 flex items-center justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditBank').classList.add('hidden')" class="px-4 py-2 rounded-full border border-brand-border text-brand-muted hover:bg-stone-50 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-brand-espresso text-white hover:bg-brand-dark font-semibold cursor-pointer">Perbarui Rekening</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
