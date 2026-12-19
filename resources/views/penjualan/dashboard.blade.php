<x-layouts.penjualan
    title="Dashboard Penjualan"
    breadcrumb="RedStock / <span>Dashboard Penjualan</span>"
    topbar-title="Panel Staff Penjualan"
>
    <x-ui.page-header
        eyebrow="Sales Operations"
        title="Dashboard Penjualan"
        description="Kelola aktivitas penjualan dan pantau performa harian RedStock."
    >
        <x-slot:actions>
            <span class="rs-date-chip">
                <x-ui.icon name="calendar" :size="15" />
                {{ now()->translatedFormat('d F Y') }}
            </span>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.hero
        eyebrow="Panel Staff Penjualan"
        :title="'Selamat datang, ' . session('username', 'Staff') . '!'"
        description="Catat transaksi pelanggan dan pantau performa penjualan harian."
        :delay="60"
    >
        <x-slot:aside>
            <span class="rs-hero-icon" aria-hidden="true">
                <x-ui.icon name="tag" />
            </span>

            <div>
                <div class="rs-hero-value">Standby</div>
                <div class="rs-hero-label">Status panel penjualan</div>
            </div>
        </x-slot:aside>
    </x-ui.hero>

    <section aria-labelledby="summary-title">
        <div class="rs-section-head">
            <div>
                <h2 id="summary-title">Ringkasan Penjualan</h2>
                <p>Performa transaksi penjualan hari ini.</p>
            </div>
        </div>

        <div class="rs-stats">
            <x-ui.stat-card
                label="Omzet Hari Ini"
                :value="(int) $hariIni->total"
                note="Rp {{ number_format((float) $hariIni->total, 0, ',', '.') }} dari {{ (int) $hariIni->jumlah_transaksi }} transaksi"
                icon="receipt"
                tone="green"
                :delay="100"
            />

            <x-ui.stat-card
                label="Transaksi Saya"
                :value="(int) $milikSaya->total"
                note="Total transaksi yang Anda catat"
                icon="user"
                tone="blue"
                :delay="160"
            />

            <x-ui.stat-card
                label="Barang Siap Jual"
                :value="(int) $siapJual->total"
                note="Barang aktif dengan stok tersedia"
                icon="box"
                tone="amber"
                :delay="220"
            />
        </div>
    </section>

    <x-ui.panel
        title="Status Margin"
        description="Margin aktif menentukan harga jual barang."
    >
        @if ($marginAktif)
            <x-ui.alert variant="success">
                Margin penjualan aktif sebesar <strong>{{ (float) $marginAktif->persen }}%</strong>.
                Harga jual dihitung otomatis dari harga barang.
            </x-ui.alert>
        @else
            <x-ui.alert variant="error">
                Belum ada margin penjualan aktif. Hubungi admin sebelum membuat transaksi.
            </x-ui.alert>
        @endif
    </x-ui.panel>

    <x-ui.panel
        title="Transaksi Terbaru"
        description="Lima transaksi penjualan terakhir."
        :badge="count($transaksiTerbaru) . ' Transaksi'"
        :flush="true"
        class="rs-mt-panel"
    >
        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Kasir</th>
                        <th scope="col" class="is-right">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($transaksiTerbaru as $item)
                        <tr>
                            <td><span class="rs-mono">#{{ $item->idpenjualan }}</span></td>

                            <td>
                                <span class="rs-cell-muted">
                                    {{ $item->created_at
                                        ? \Illuminate\Support\Carbon::parse($item->created_at)->translatedFormat('d M Y, H:i')
                                        : '-' }}
                                </span>
                            </td>

                            <td><span class="rs-cell-primary">{{ $item->kasir }}</span></td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->total_nilai, 0, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                @if ($item->status === 'S')
                                    <x-ui.badge variant="success" dot>Selesai</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning" dot>Pending</x-ui.badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state
                                    icon="receipt"
                                    title="Belum ada transaksi"
                                    description="Transaksi yang Anda simpan akan muncul di sini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.panel>

    <div class="rs-form-actions rs-mt-panel">
        <x-ui.button href="{{ route('penjualan.penjualan.create') }}" icon="plus">
            Buat Penjualan Baru
        </x-ui.button>

        <x-ui.button href="{{ route('penjualan.penjualan.index') }}" variant="secondary" icon="receipt">
            Lihat Semua Penjualan
        </x-ui.button>
    </div>
</x-layouts.penjualan>
