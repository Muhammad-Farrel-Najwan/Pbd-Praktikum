@props([
    'title' => 'Panel Penjualan',
    'breadcrumb' => null,
    'topbarTitle' => null,
])

@php
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'penjualan.dashboard', 'active' => 'penjualan.dashboard', 'icon' => 'grid'],
        ['section' => 'Penjualan'],
        ['label' => 'Penjualan', 'route' => 'penjualan.penjualan.index', 'active' => 'penjualan.penjualan.*', 'icon' => 'receipt'],
    ];
@endphp

<x-layouts.base
    role="penjualan"
    role-label="Staff Penjualan"
    home-route="penjualan.dashboard"
    :title="$title"
    :breadcrumb="$breadcrumb"
    :topbar-title="$topbarTitle"
    :navigation="$navigation"
>
    {{ $slot }}
</x-layouts.base>
