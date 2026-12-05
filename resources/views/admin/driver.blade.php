@extends('layouts.dashboard')

@section('title', 'Manajemen Driver Pengiriman — Serean Tobacco')
@section('page_title', 'Kelola Akun Driver')

@section('content')

    @if (Auth::user()->isAdmin())
        <div class="flex justify-end">
            <button onclick="document.getElementById('modalTambahDriver').classList.remove('hidden')" class="px-5 py-2.5 rounded-full bg-brand-espresso text-white text-xs font-semibold hover:bg-brand-dark transition-all inline-flex items-center gap-2 shadow-sm shrink-0 cursor-pointer">
                <i class="fa-solid fa-user-plus text-brand-gold text-xs"></i>
                <span>Daftarkan Driver Baru</span>
            </button>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-brand-border shadow-sm overflow-hidden">
        <div class="hidden sm:block overflow-x-auto no-scrollbar">
            <table class="w-full text-left text-xs">
                <thead class="bg-brand-surface border-b border-brand-border text-brand-muted font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">Nama Driver</th>
                        <th class="py-3 px-4">Email Login</th>
                        <th class="py-3 px-4">Alamat / Domisili</th>
                        <th class="py-3 px-4">Kontak WhatsApp</th>
                        <th class="py-3 px-4 text-center">Pengiriman Aktif</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border">
                    @forelse ($drivers as $driver)
                        <tr class="hover:bg-brand-surface/60 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-amber-50 border border-brand-gold/30 text-brand-gold font-bold flex items-center justify-center font-serif text-xs shrink-0 shadow-sm">
                                        {{ strtoupper(substr($driver->name, 0, 2)) }}
                                    </div>
                                    <span class="font-serif font-bold text-sm text-brand-espresso">{{ $driver->name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-brand-muted font-mono text-[11px]">{{ $driver->email }}</td>
                            <td class="py-3.5 px-4 text-brand-muted text-xs">{{ $driver->address ?? 'Besuki, Situbondo' }}</td>
                            <td class="py-3.5 px-4">
                                @if ($driver->phone)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $driver->phone) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline inline-flex items-center gap-1.5">
                                        <i class="fa-brands fa-whatsapp text-emerald-600 text-sm"></i>
                                        <span>{{ $driver->phone }}</span>
                                    </a>
                                @else
                                    <span class="text-stone-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ $driver->active_deliveries_count }} Tugas
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button type="button" onclick="openEditDriverModal({{ json_encode($driver) }})" class="w-8 h-8 rounded-full border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-600 transition-colors inline-flex items-center justify-center cursor-pointer" title="Ubah Data Driver">
                                        <i class="fa-regular fa-pen-to-square text-xs"></i>
                                    </button>
                                    <form action="{{ route('dashboard.driver.delete', $driver->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun driver ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 rounded-full border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 transition-colors inline-flex items-center justify-center cursor-pointer" title="Hapus Driver">
                                            <i class="fa-regular fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-brand-muted text-xs">
                                Belum ada akun driver terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="block sm:hidden divide-y divide-brand-border">
            @forelse ($drivers as $driver)
                <div class="p-4 space-y-2.5 text-xs">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="font-serif font-bold text-sm text-brand-espresso block">{{ $driver->name }}</span>
                            <span class="text-[11px] text-brand-muted font-mono block">{{ $driver->email }}</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            {{ $driver->active_deliveries_count }} Tugas
                        </span>
                    </div>
                    <p class="text-stone-600">{{ $driver->address ?? 'Besuki, Situbondo' }}</p>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-brand-border/60">
                        <button type="button" onclick="openEditDriverModal({{ json_encode($driver) }})" class="px-3 py-1.5 rounded-full border border-brand-border bg-brand-surface text-brand-espresso text-xs font-semibold cursor-pointer">Ubah</button>
                        <form action="{{ route('dashboard.driver.delete', $driver->id) }}" method="POST" onsubmit="return confirm('Hapus driver ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-full border border-red-200 text-red-600 text-xs font-semibold cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-brand-muted text-xs">Belum ada akun driver terdaftar.</div>
            @endforelse
        </div>
    </div>

@endsection

@push('modals')
    <div id="modalTambahDriver" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-brand-border">
            <div class="flex items-center justify-between pb-4 border-b border-brand-border">
                <div>
                    <h3 class="font-serif font-extrabold text-xl text-[#1a0f07]">Daftarkan Akun Driver</h3>
                    <p class="text-xs text-brand-muted mt-0.5">Driver dapat langsung login untuk mengantar pesanan dan live share lokasi.</p>
                </div>
                <button type="button" onclick="document.getElementById('modalTambahDriver').classList.add('hidden')" class="w-8 h-8 rounded-full border border-brand-border text-stone-400 hover:text-brand-dark flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form action="{{ route('dashboard.driver.store') }}" method="POST" class="space-y-4 pt-5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-brand-espresso mb-1">Nama Lengkap Driver <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Pak Joko" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Email Login <span class="text-red-500">*</span></label>
                        <input type="email" name="email" required placeholder="driver@sereantobacco.com" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Kata Sandi <span class="text-red-500">*</span></label>
                        <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-brand-espresso mb-1">Nomor WhatsApp</label>
                    <input type="tel" name="phone" placeholder="0813..." class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-brand-espresso mb-1">Alamat / Basecamp</label>
                    <textarea name="address" rows="2" placeholder="Sentra Besuki, Situbondo" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm"></textarea>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="document.getElementById('modalTambahDriver').classList.add('hidden')" class="px-5 py-2.5 rounded-full border border-brand-border text-brand-muted hover:bg-stone-50 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-brand-espresso text-white hover:bg-brand-dark font-semibold shadow-sm cursor-pointer">Daftarkan Driver</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalEditDriver" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-brand-border">
            <div class="flex items-center justify-between pb-4 border-b border-brand-border">
                <h3 class="font-serif font-extrabold text-xl text-[#1a0f07]">Ubah Data Driver</h3>
                <button type="button" onclick="document.getElementById('modalEditDriver').classList.add('hidden')" class="w-8 h-8 rounded-full border border-brand-border text-stone-400 hover:text-brand-dark flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <form id="formEditDriver" method="POST" class="space-y-4 pt-5 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-brand-espresso mb-1">Nama Lengkap Driver <span class="text-red-500">*</span></label>
                    <input type="text" id="edit_driver_name" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Email Login <span class="text-red-500">*</span></label>
                        <input type="email" id="edit_driver_email" name="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-brand-espresso mb-1">Kata Sandi Baru (Opsional)</label>
                        <input type="password" name="password" placeholder="Kosongkan jika tetap" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-brand-espresso mb-1">Nomor WhatsApp</label>
                    <input type="tel" id="edit_driver_phone" name="phone" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-brand-espresso mb-1">Alamat / Basecamp</label>
                    <textarea id="edit_driver_address" name="address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-brand-border bg-brand-surface focus:bg-white focus:outline-none focus:border-brand-gold text-sm"></textarea>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="document.getElementById('modalEditDriver').classList.add('hidden')" class="px-5 py-2.5 rounded-full border border-brand-border text-brand-muted hover:bg-stone-50 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-brand-espresso text-white hover:bg-brand-dark font-semibold shadow-sm cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditDriverModal(driver) {
            document.getElementById('formEditDriver').action = '/dashboard/driver/' + driver.id;
            document.getElementById('edit_driver_name').value = driver.name || '';
            document.getElementById('edit_driver_email').value = driver.email || '';
            document.getElementById('edit_driver_phone').value = driver.phone || '';
            document.getElementById('edit_driver_address').value = driver.address || '';
            document.getElementById('modalEditDriver').classList.remove('hidden');
        }
    </script>
@endpush
