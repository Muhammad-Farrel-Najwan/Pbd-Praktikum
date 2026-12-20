<x-layouts.admin
    title="Data Pengadaan"
    breadcrumb="RedStock / <span>Data Pengadaan</span>"
    topbar-title="Panel Administrator"
>
    <x-ui.page-header
        eyebrow="Transaksi"
        title="Data Pengadaan"
        description="Kelola dan pantau seluruh transaksi pengadaan barang dari vendor."
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('admin.dashboard') }}" variant="secondary" icon="arrow-left">
                Dashboard
            </x-ui.button>

            <x-ui.button href="{{ route('admin.pengadaan.create') }}" icon="plus">
                Tambah Pengadaan
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.panel
        title="Daftar Pengadaan"
        description="Seluruh transaksi pengadaan yang tersimpan di database RedStock."
        :badge="count($pengadaan) . ' Pengadaan'"
        :flush="true"
    >
        @if (session('success'))
            <x-ui.alert variant="success">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert variant="error">
                {{ session('error') }}
            </x-ui.alert>
        @endif

        @if (count($pengadaan) > 0)
            <x-ui.table-search
                placeholder="Cari ID, vendor, atau petugas..."
                label="Cari data pengadaan"
                :total="count($pengadaan)"
            />
        @endif

        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Vendor</th>
                        <th scope="col">Petugas</th>
                        <th scope="col">Status</th>
                        <th scope="col">Penerimaan</th>
                        <th scope="col" class="is-right">Subtotal</th>
                        <th scope="col" class="is-right">Total</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($pengadaan as $item)
                        <tr data-table-row>
                            <td>
                                <span class="rs-mono">#{{ $item->idpengadaan }}</span>
                            </td>

                            <td>
                                <span class="rs-cell-muted">
                                    {{ $item->created_at
                                        ? \Illuminate\Support\Carbon::parse($item->created_at)->translatedFormat('d M Y, H:i')
                                        : '-' }}
                                </span>
                            </td>

                            <td>
                                <span class="rs-cell-primary">{{ $item->nama_vendor }}</span>
                            </td>

                            <td>
                                <span class="rs-cell-muted">{{ $item->username }}</span>
                            </td>

                            <td>
                                @if ($item->status === 'P')
                                    <x-ui.badge variant="warning" dot>Menunggu Approval</x-ui.badge>
                                @elseif ($item->status === 'S')
                                    <x-ui.badge variant="success" dot>Disetujui</x-ui.badge>
                                @else
                                    <x-ui.badge variant="muted">-</x-ui.badge>
                                @endif
                            </td>

                            <td>
                                @if ($item->status !== 'S')
                                    <x-ui.badge variant="muted">-</x-ui.badge>
                                @elseif ((int) $item->baris_belum_lengkap === 0 && (int) $item->total_terima > 0)
                                    <x-ui.badge variant="success" dot>Selesai</x-ui.badge>
                                    <span class="rs-cell-muted">{{ (int) $item->total_terima }}/{{ (int) $item->total_pesan }}</span>
                                @elseif ((int) $item->total_terima > 0)
                                    <x-ui.badge variant="info" dot>Sebagian</x-ui.badge>
                                    <span class="rs-cell-muted">{{ (int) $item->total_terima }}/{{ (int) $item->total_pesan }}</span>
                                @else
                                    <x-ui.badge variant="warning" dot>Belum Diterima</x-ui.badge>
                                    <span class="rs-cell-muted">0/{{ (int) $item->total_pesan }}</span>
                                @endif
                            </td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->subtotal_nilai, 0, ',', '.') }}
                                </span>
                            </td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->total_nilai, 0, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                <div class="rs-table-actions">
                                    <x-ui.button
                                        href="{{ route('admin.pengadaan.detail', $item->idpengadaan) }}"
                                        variant="secondary"
                                        size="sm"
                                        icon="eye"
                                    >
                                        Detail
                                    </x-ui.button>

                                    @if ($item->status === 'P')
                                        <form
                                            action="{{ route('admin.pengadaan.setujui', $item->idpengadaan) }}"
                                            method="POST"
                                            data-confirm="Pengadaan akan disetujui dan dapat diterima oleh petugas gudang."
                                            data-confirm-title="Setujui Pengadaan?"
                                            data-confirm-label="Ya, Setujui"
                                            data-confirm-variant="primary"
                                        >
                                            @csrf

                                            <x-ui.button type="submit" size="sm" icon="check">
                                                Setujui
                                            </x-ui.button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-ui.empty-state
                                    icon="package"
                                    title="Belum ada data pengadaan"
                                    description="Tambahkan transaksi pengadaan pertama melalui tombol Tambah Pengadaan."
                                />
                            </td>
                        </tr>
                    @endforelse

                    <tr data-table-search-empty hidden>
                        <td colspan="9">
                            <x-ui.empty-state
                                icon="search"
                                title="Pengadaan tidak ditemukan"
                                description="Coba kata kunci lain atau bersihkan pencarian."
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <x-slot:footer>
            <x-ui.table-summary :total="count($pengadaan)" label="pengadaan" />
        </x-slot:footer>
    </x-ui.panel>
</x-layouts.admin>