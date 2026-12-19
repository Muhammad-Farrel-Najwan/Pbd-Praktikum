<x-layouts.manager
    title="Laporan Penjualan"
    breadcrumb="RedStock / <span>Laporan Penjualan</span>"
    topbar-title="Panel Manager"
>
    <x-ui.page-header
        eyebrow="Analitik"
        title="Laporan Penjualan"
        description="Rekap omzet dan performa penjualan RedStock."
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('manager.dashboard') }}" variant="secondary" icon="arrow-left">
                Dashboard
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.panel
        title="Filter Periode"
        description="Kosongkan tanggal untuk menampilkan seluruh transaksi."
    >
        <form method="GET" action="{{ route('manager.penjualan') }}" class="rs-form-grid">
            <x-ui.field label="Dari Tanggal" name="dari">
                <input
                    type="date"
                    class="rs-input"
                    id="dari"
                    name="dari"
                    value="{{ $dari }}"
                >
            </x-ui.field>

            <x-ui.field label="Sampai Tanggal" name="sampai">
                <input
                    type="date"
                    class="rs-input"
                    id="sampai"
                    name="sampai"
                    value="{{ $sampai }}"
                >
            </x-ui.field>

            <div class="rs-field rs-field-full">
                <div class="rs-form-actions">
                    <x-ui.button type="submit" icon="search">
                        Terapkan Filter
                    </x-ui.button>

                    @if ($dari || $sampai)
                        <x-ui.button href="{{ route('manager.penjualan') }}" variant="secondary">
                            Reset
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </form>
    </x-ui.panel>

    <section aria-labelledby="ringkasan-title">
        <div class="rs-section-head">
            <div>
                <h2 id="ringkasan-title">Ringkasan Periode</h2>
                <p>Total transaksi pada rentang yang dipilih.</p>
            </div>
        </div>

        <div class="rs-stats">
            <x-ui.stat-card
                label="Jumlah Transaksi"
                :value="(int) $ringkasan->jumlah_transaksi"
                note="Transaksi tercatat"
                icon="receipt"
                tone="blue"
                :delay="100"
            />

            <x-ui.stat-card
                label="Subtotal"
                :value="(int) $ringkasan->subtotal"
                note="Rp {{ number_format((float) $ringkasan->subtotal, 0, ',', '.') }}"
                icon="tag"
                tone="green"
                :delay="160"
            />

            <x-ui.stat-card
                label="Total"
                :value="(int) $ringkasan->total"
                note="Termasuk PPN Rp {{ number_format((float) $ringkasan->ppn, 0, ',', '.') }}"
                icon="chart"
                tone="amber"
                :delay="220"
            />
        </div>
    </section>

    <x-ui.panel
        title="Barang Terlaris"
        description="Sepuluh barang dengan jumlah terjual terbanyak."
        :badge="count($terlaris) . ' Barang'"
        :flush="true"
        class="rs-mt-panel"
    >
        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama Barang</th>
                        <th scope="col" class="is-right">Jumlah Terjual</th>
                        <th scope="col" class="is-right">Total Nilai</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($terlaris as $item)
                        <tr>
                            <td><span class="rs-mono">{{ $loop->iteration }}</span></td>
                            <td><span class="rs-cell-primary">{{ $item->nama }}</span></td>
                            <td class="is-right"><span class="rs-chip">{{ (int) $item->total_jumlah }}</span></td>
                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->total_nilai, 0, ',', '.') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <x-ui.empty-state
                                    icon="chart"
                                    title="Belum ada data penjualan"
                                    description="Data barang terlaris akan muncul setelah ada transaksi."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.panel>

    <x-ui.panel
        title="Daftar Transaksi"
        description="Rincian transaksi penjualan pada periode terpilih."
        :badge="count($penjualan) . ' Transaksi'"
        :flush="true"
        class="rs-mt-panel"
    >
        @if (count($penjualan) > 0)
            <x-ui.table-search
                placeholder="Cari ID, kasir, atau status..."
                label="Cari data penjualan"
                :total="count($penjualan)"
            />
        @endif

        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Kasir</th>
                        <th scope="col" class="is-right">Subtotal</th>
                        <th scope="col" class="is-right">PPN</th>
                        <th scope="col" class="is-right">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($penjualan as $item)
                        <tr data-table-row>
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
                                    Rp {{ number_format((float) $item->subtotal_nilai, 0, ',', '.') }}
                                </span>
                            </td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->ppn, 0, ',', '.') }}
                                </span>
                            </td>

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
                            <td colspan="7">
                                <x-ui.empty-state
                                    icon="receipt"
                                    title="Tidak ada transaksi"
                                    description="Tidak ada transaksi penjualan pada periode ini."
                                />
                            </td>
                        </tr>
                    @endforelse

                    <tr data-table-search-empty hidden>
                        <td colspan="7">
                            <x-ui.empty-state
                                icon="search"
                                title="Transaksi tidak ditemukan"
                                description="Coba kata kunci lain atau bersihkan pencarian."
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-ui.panel>
</x-layouts.manager>
