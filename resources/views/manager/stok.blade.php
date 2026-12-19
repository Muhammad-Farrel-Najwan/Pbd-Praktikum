<x-layouts.manager
    title="Laporan Stok"
    breadcrumb="RedStock / <span>Laporan Stok</span>"
    topbar-title="Panel Manager"
>
    <x-ui.page-header
        eyebrow="Analitik"
        title="Laporan Stok"
        description="Nilai persediaan dan sisa stok seluruh barang."
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('manager.dashboard') }}" variant="secondary" icon="arrow-left">
                Dashboard
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section aria-labelledby="ringkasan-title">
        <div class="rs-section-head">
            <div>
                <h2 id="ringkasan-title">Ringkasan Persediaan</h2>
                <p>Kondisi stok barang aktif saat ini.</p>
            </div>
        </div>

        <div class="rs-stats">
            <x-ui.stat-card
                label="Barang Aktif"
                :value="(int) $ringkasan->jumlah_barang"
                note="Barang dengan status aktif"
                icon="box"
                tone="blue"
                :delay="100"
            />

            <x-ui.stat-card
                label="Nilai Persediaan"
                :value="(int) $ringkasan->total_nilai"
                note="Rp {{ number_format((float) $ringkasan->total_nilai, 0, ',', '.') }}"
                icon="database"
                tone="green"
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

    <x-ui.panel
        title="Daftar Stok"
        description="Diurutkan dari stok paling sedikit."
        :badge="count($stok) . ' Barang'"
        :flush="true"
        class="rs-mt-panel"
    >
        @if (count($stok) > 0)
            <x-ui.table-search
                placeholder="Cari nama barang atau satuan..."
                label="Cari data stok"
                :total="count($stok)"
            />
        @endif

        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Nama Barang</th>
                        <th scope="col">Satuan</th>
                        <th scope="col" class="is-right">Harga</th>
                        <th scope="col" class="is-right">Stok</th>
                        <th scope="col" class="is-right">Nilai Stok</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($stok as $item)
                        <tr data-table-row>
                            <td><span class="rs-mono">#{{ $item->idbarang }}</span></td>
                            <td><span class="rs-cell-primary">{{ $item->nama }}</span></td>
                            <td><span class="rs-cell-muted">{{ $item->nama_satuan ?? '-' }}</span></td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                                </span>
                            </td>

                            <td class="is-right">
                                @if ((int) $item->stok > 0)
                                    <span class="rs-chip">{{ (int) $item->stok }}</span>
                                @else
                                    <x-ui.badge variant="red" dot>Habis</x-ui.badge>
                                @endif
                            </td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->harga * (int) $item->stok, 0, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                @if ((int) $item->status === 1)
                                    <x-ui.badge variant="success" dot>Aktif</x-ui.badge>
                                @else
                                    <x-ui.badge variant="muted" dot>Tidak Aktif</x-ui.badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state
                                    icon="database"
                                    title="Belum ada data barang"
                                    description="Data stok akan muncul setelah barang ditambahkan."
                                />
                            </td>
                        </tr>
                    @endforelse

                    <tr data-table-search-empty hidden>
                        <td colspan="7">
                            <x-ui.empty-state
                                icon="search"
                                title="Barang tidak ditemukan"
                                description="Coba kata kunci lain atau bersihkan pencarian."
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-ui.panel>
</x-layouts.manager>
