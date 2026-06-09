@extends('layouts.app')
@section('title', 'Laporan Live')

@section('content')
    <?php $header = 'Laporan Live'; ?>
    <?php $subheader = 'Rekap penjualan per Host Live berdasarkan periode.'; ?>

    @php
        $fmt = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
        $cls = fn ($v) => $v >= 0 ? 'text-green-600' : 'text-red-600 font-semibold';
    @endphp

    <div class="card">
        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
            <form method="GET" class="flex gap-2 flex-wrap">
                <select name="month" class="input w-36">
                    @for ($mo = 1; $mo <= 12; $mo++)
                        <option value="{{ $mo }}" {{ $month == $mo ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($mo)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
                <select name="year" class="input w-24">
                    @for ($y = now()->year; $y >= now()->year - 2; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <select name="host" class="input w-48">
                    <option value="">— Semua Host —</option>
                    @foreach ($hosts as $h)
                        <option value="{{ $h }}" {{ $host === $h ? 'selected' : '' }}>{{ $h }}</option>
                    @endforeach
                </select>
                <button class="btn-primary" type="submit">Filter</button>
                <a href="{{ route('reports.live') }}" class="btn-secondary">Reset</a>
            </form>
            <a href="{{ route('reports.live.export', ['month' => $month, 'year' => $year, 'host' => $host]) }}" class="btn-primary">
                ⬇ Export Excel (CSV)
            </a>
        </div>

        {{-- Summary --}}
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
            <div class="bg-indigo-50 rounded-lg p-3 text-center">
                <div class="text-xs text-indigo-600 font-medium">Jumlah Host</div>
                <div class="text-lg font-bold text-indigo-800">{{ $totals['hosts'] }}</div>
            </div>
            <div class="bg-blue-50 rounded-lg p-3 text-center">
                <div class="text-xs text-blue-600 font-medium">Total Pesanan</div>
                <div class="text-lg font-bold text-blue-800">{{ $totals['orders'] }}</div>
            </div>
            <div class="bg-green-50 rounded-lg p-3 text-center">
                <div class="text-xs text-green-600 font-medium">Total Jual</div>
                <div class="text-lg font-bold text-green-800">{{ $fmt($totals['total_jual']) }}</div>
            </div>
            <div class="bg-sky-50 rounded-lg p-3 text-center">
                <div class="text-xs text-sky-600 font-medium">Total Bersih Margin Live</div>
                <div class="text-lg font-bold {{ $cls($totals['bersih_margin_live']) }}">{{ $fmt($totals['bersih_margin_live']) }}</div>
            </div>
            <div class="bg-amber-50 rounded-lg p-3 text-center">
                <div class="text-xs text-amber-600 font-medium">Total Margin Bisnis</div>
                <div class="text-lg font-bold {{ $cls($totals['margin_bisnis']) }}">{{ $fmt($totals['margin_bisnis']) }}</div>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="text-xs whitespace-nowrap border-collapse w-full">
                <thead class="text-left uppercase text-gray-500 border-b bg-gray-50">
                    <tr>
                        <th class="px-2 py-2">No</th>
                        <th class="px-2 py-2">Host Live</th>
                        <th class="px-2 py-2">Platform</th>
                        <th class="px-2 py-2">Resi</th>
                        <th class="px-2 py-2">Nama Barang</th>
                        <th class="px-2 py-2 text-right">Total Jual</th>
                        <th class="px-2 py-2 text-right">Total Modal</th>
                        <th class="px-2 py-2 text-right">Profit Kotor</th>
                        <th class="px-2 py-2 text-right">Margin Live</th>
                        <th class="px-2 py-2 text-right">Bersih Margin Live</th>
                        <th class="px-2 py-2 text-right">Margin Bisnis</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($orders as $i => $order)
                        @php
                            $m = $metrics[$order->id];
                            $names = $order->items
                                ->map(function ($it) {
                                    $name = $it->variant?->product?->name ?? $it->product_name;
                                    if ($it->variant?->name) {
                                        $name = trim(($name ?? '—') . ' — ' . $it->variant->name);
                                    }
                                    return $name;
                                })
                                ->filter()->unique()->implode(', ');
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-2 py-2">{{ $i + 1 }}</td>
                            <td class="px-2 py-2 font-medium">{{ $order->host_live }}</td>
                            <td class="px-2 py-2">{{ $order->platformDeduction?->platform_name ?? '—' }}</td>
                            <td class="px-2 py-2 font-mono">{{ $order->resi_number }}</td>
                            <td class="px-2 py-2 max-w-xs truncate" title="{{ $names }}">{{ $names ?: '—' }}</td>
                            <td class="px-2 py-2 text-right font-mono">{{ $fmt($m['total_jual']) }}</td>
                            <td class="px-2 py-2 text-right font-mono">{{ $fmt($m['total_modal']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($m['profit_kotor']) }}">{{ $fmt($m['profit_kotor']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($m['margin_live']) }}">{{ $fmt($m['margin_live']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($m['bersih_margin_live']) }}">{{ $fmt($m['bersih_margin_live']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($m['margin_bisnis']) }}">{{ $fmt($m['margin_bisnis']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-6 text-center text-gray-500">Tidak ada pesanan dengan Host Live di periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($orders->count() > 0)
                    <tfoot class="border-t-2 bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-2 py-2" colspan="5">TOTAL</td>
                            <td class="px-2 py-2 text-right font-mono">{{ $fmt($totals['total_jual']) }}</td>
                            <td class="px-2 py-2 text-right font-mono">{{ $fmt($totals['total_modal']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($totals['profit_kotor']) }}">{{ $fmt($totals['profit_kotor']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($totals['margin_live']) }}">{{ $fmt($totals['margin_live']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($totals['bersih_margin_live']) }}">{{ $fmt($totals['bersih_margin_live']) }}</td>
                            <td class="px-2 py-2 text-right font-mono {{ $cls($totals['margin_bisnis']) }}">{{ $fmt($totals['margin_bisnis']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
