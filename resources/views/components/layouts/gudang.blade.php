@props([
    'title' => 'Panel Gudang',
    'breadcrumb' => null,
    'topbarTitle' => null,
])

@php
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'gudang.dashboard', 'active' => 'gudang.dashboard', 'icon' => 'grid'],
        ['section' => 'Inventori'],
        ['label' => 'Penerimaan Barang', 'route' => 'gudang.penerimaan.index', 'active' => 'gudang.penerimaan.*', 'icon' => 'truck'],
        ['label' => 'Kartu Stok', 'route' => 'gudang.stok.index', 'active' => 'gudang.stok.*', 'icon' => 'layers'],
        ['label' => 'Pengadaan Barang', 'route' => 'gudang.pengadaan.index', 'active' => 'gudang.pengadaan.*', 'icon' => 'package'],
    ];
@endphp

<x-layouts.base
    role="gudang"
    role-label="Petugas Gudang"
    home-route="gudang.dashboard"
    :title="$title"
    :breadcrumb="$breadcrumb"
    :topbar-title="$topbarTitle"
    :navigation="$navigation"
>
    {{ $slot }}
</x-layouts.base>
