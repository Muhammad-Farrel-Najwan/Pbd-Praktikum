@props([
    'title' => 'Panel Manager',
    'breadcrumb' => null,
    'topbarTitle' => null,
])

@php
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'manager.dashboard', 'active' => 'manager.dashboard', 'icon' => 'grid'],
        ['section' => 'Analitik'],
        ['label' => 'Laporan Penjualan', 'route' => 'manager.penjualan', 'active' => 'manager.penjualan', 'icon' => 'chart'],
        ['label' => 'Laporan Stok', 'route' => 'manager.stok', 'active' => 'manager.stok', 'icon' => 'database'],
        ['label' => 'Approval Pengadaan', 'route' => 'manager.pengadaan', 'active' => 'manager.pengadaan*', 'icon' => 'check'],
    ];
@endphp

<x-layouts.base
    role="manager"
    role-label="Manager"
    home-route="manager.dashboard"
    :title="$title"
    :breadcrumb="$breadcrumb"
    :topbar-title="$topbarTitle"
    :navigation="$navigation"
>
    {{ $slot }}
</x-layouts.base>
