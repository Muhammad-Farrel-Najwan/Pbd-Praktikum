<x-layouts.gudang
    title="Dashboard Gudang"
    breadcrumb="RedStock / <span>Dashboard Gudang</span>"
    topbar-title="Panel Petugas Gudang"
>
    <x-ui.page-header
        eyebrow="Inventory Control"
        title="Dashboard Gudang"
        description="Pantau pergerakan stok dan kesiapan operasional gudang RedStock."
    >
        <x-slot:actions>
            <span class="rs-date-chip">
                <x-ui.icon name="calendar" :size="15" />
                {{ now()->translatedFormat('d F Y') }}
            </span>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.hero
        eyebrow="Panel Petugas Gudang"
        :title="'Selamat datang, ' . session('username', 'Petugas') . '!'"
        description="Jaga akurasi stok dan kelancaran arus barang. Mulai dari penerimaan, kartu stok, sampai pengadaan."
        :delay="60"
    >
        <x-slot:aside>
            <span class="rs-hero-icon" aria-hidden="true">
                <x-ui.icon name="warehouse" />
            </span>

            <div>
                <div class="rs-hero-value">Standby</div>
                <div class="rs-hero-label">Status gudang</div>
            </div>
        </x-slot:aside>
    </x-ui.hero>

    <section aria-labelledby="summary-title">
        <div class="rs-section-head">
            <div>
                <h2 id="summary-title">Ringkasan Inventori</h2>
                <p>Kondisi persediaan dan antrean pekerjaan gudang.</p>
            </div>
        </div>

        <div class="rs-stats">
            <x-ui.stat-card
                label="Pengadaan Menunggu"
                :value="(int) $pengadaanPending->total"
                note="Belum disetujui manager"
                icon="package"
                tone="amber"
                :delay="100"
            />

            <x-ui.stat-card
                label="Penerimaan Proses"
                :value="(int) $penerimaanPending->total"
                note="Transaksi penerimaan belum selesai"
                icon="truck"
                tone="blue"
                :delay="160"
            />

            <x-ui.stat-card
                label="Stok Habis"
                :value="(int) $stokHabis->total"
                note="Barang aktif dengan stok nol"
                icon="alert"
                tone="red"
                :delay="220"
            />
        </div>
    </section>

    <section aria-labelledby="modules-title">
        <div class="rs-section-head">
            <div>
                <h2 id="modules-title">Modul Gudang</h2>
                <p>Akses cepat ke pekerjaan inventori harian.</p>
            </div>
        </div>

        <div class="rs-modules">
            <x-ui.module-card
                title="Penerimaan Barang"
                description="Catat barang masuk dari vendor beserta jumlah yang diterima."
                icon="truck"
                status="available"
                :href="route('gudang.penerimaan.index')"
                :delay="100"
            />

            <x-ui.module-card
                title="Kartu Stok"
                description="Pantau mutasi stok masuk dan keluar untuk setiap barang."
                icon="layers"
                status="available"
                :href="route('gudang.stok.index')"
                :delay="160"
            />

            <x-ui.module-card
                title="Pengadaan Barang"
                description="Ajukan permintaan pengadaan saat persediaan menipis."
                icon="package"
                status="available"
                :href="route('gudang.pengadaan.index')"
                :delay="220"
            />
        </div>
    </section>

    <x-ui.panel
        title="Penerimaan Terbaru"
        description="Lima transaksi penerimaan terakhir."
        :badge="count($penerimaanTerbaru) . ' Transaksi'"
        :flush="true"
        class="rs-mt-panel"
    >
        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Vendor</th>
                        <th scope="col" class="is-right">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($penerimaanTerbaru as $item)
                        <tr>
                            <td><span class="rs-mono">#{{ $item->idpenerimaan }}</span></td>

                            <td>
                                <span class="rs-cell-muted">
                                    {{ $item->created_at
                                        ? \Illuminate\Support\Carbon::parse($item->created_at)->translatedFormat('d M Y, H:i')
                                        : '-' }}
                                </span>
                            </td>

                            <td><span class="rs-cell-primary">{{ $item->nama_vendor }}</span></td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->total_nilai, 0, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                @if ($item->status === 'S')
                                    <x-ui.badge variant="success" dot>Selesai</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning" dot>Proses</x-ui.badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state
                                    icon="truck"
                                    title="Belum ada penerimaan"
                                    description="Transaksi penerimaan akan muncul di sini setelah dicatat."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.panel>
</x-layouts.gudang>
