<x-layouts.manager
    title="Approval Pengadaan"
    breadcrumb="RedStock / <span>Approval Pengadaan</span>"
    topbar-title="Panel Manager"
>
    <x-ui.page-header
        eyebrow="Analitik"
        title="Approval Pengadaan"
        description="Tinjau dan setujui permintaan pengadaan dari petugas gudang."
    >
        <x-slot:actions>
            <x-ui.button href="{{ route('manager.dashboard') }}" variant="secondary" icon="arrow-left">
                Dashboard
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.panel
        title="Daftar Pengadaan"
        description="Pengadaan berstatus menunggu (P) dapat disetujui di sini."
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
                        <th scope="col" class="is-right">Total</th>
                        <th scope="col">Penerimaan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($pengadaan as $item)
                        <tr data-table-row>
                            <td><span class="rs-mono">#{{ $item->idpengadaan }}</span></td>

                            <td>
                                <span class="rs-cell-muted">
                                    {{ $item->created_at
                                        ? \Illuminate\Support\Carbon::parse($item->created_at)->translatedFormat('d M Y, H:i')
                                        : '-' }}
                                </span>
                            </td>

                            <td><span class="rs-cell-primary">{{ $item->nama_vendor }}</span></td>
                            <td><span class="rs-cell-muted">{{ $item->username }}</span></td>

                            <td class="is-right">
                                <span class="rs-price">
                                    Rp {{ number_format((float) $item->total_nilai, 0, ',', '.') }}
                                </span>
                            </td>

                            <td>
                                @if ((int) $item->jumlah_penerimaan > 0)
                                    <x-ui.badge variant="success" dot>Sudah diterima</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning" dot>Belum diterima</x-ui.badge>
                                @endif
                            </td>

                            <td>
                                @if ($item->status === 'S')
                                    <x-ui.badge variant="success" dot>Disetujui</x-ui.badge>
                                @elseif ($item->status === 'P')
                                    <x-ui.badge variant="warning" dot>Menunggu</x-ui.badge>
                                @else
                                    <x-ui.badge variant="muted">-</x-ui.badge>
                                @endif
                            </td>

                            <td>
                                <div class="rs-table-actions">
                                    @if ($item->status === 'P')
                                        <form method="POST" action="{{ route('manager.pengadaan.setujui', $item->idpengadaan) }}">
                                            @csrf
                                            <x-ui.button type="submit" variant="primary" size="sm" icon="check">
                                                Setujui
                                            </x-ui.button>
                                        </form>
                                    @else
                                        <span class="rs-cell-muted">-</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-ui.empty-state
                                    icon="check"
                                    title="Belum ada pengadaan"
                                    description="Permintaan pengadaan dari petugas gudang akan muncul di sini."
                                />
                            </td>
                        </tr>
                    @endforelse

                    <tr data-table-search-empty hidden>
                        <td colspan="8">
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
    </x-ui.panel>
</x-layouts.manager>
