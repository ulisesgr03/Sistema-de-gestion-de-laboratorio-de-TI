{{--
    Cuadrícula interactiva de estaciones de cómputo (PC-01 a PC-20) · Sistema de Gestión de Laboratorio de TI.
    Parámetros:
      $lab      Laboratorio del catálogo (App\Support\CatalogoLaboratorios)
      $variant  'full' (tarjetas de estación con monitor + teclado + gabinete) | 'mini' (estaciones compactas con icono visual)
      $picker   true para usar la cuadrícula como selector interactivo
--}}
@php
    $variant = $variant ?? 'full';
    $picker = $picker ?? false;
    $labData = $lab ?? ['id' => '0', 'codigo' => 'LAB', 'pcs' => $pcs ?? []];
    $pcsList = $labData['pcs'] ?? $pcs ?? [];
@endphp
<div class="pc-grid pc-grid--{{ $variant }}"
     data-lab-grid="{{ $labData['id'] ?? '0' }}"
     @if($picker) data-pc-picker="1" @endif>
    @foreach($pcsList as $pc)
        @php
            $svgAsset = match($pc['estado']) {
                'disponible' => asset('images/equipos/pc-libre.svg'),
                'mantenimiento' => asset('images/equipos/pc-no-disponible.svg'),
                default => asset('images/equipos/pc-ocupada.svg'),
            };
            $estadoLabelUi = match($pc['estado']) {
                'disponible' => 'Disponible',
                'mantenimiento' => 'No disponible',
                default => 'Ocupado',
            };
        @endphp
        @php
            $tipDetalle = $pc['detalle'] ?? ('IP: ' . ($pc['ip'] ?? '192.168.10.101'));
            $tipText = ($labData['codigo'] ?? 'LAB') . ' · ' . $pc['codigo'] . ' — ' . $estadoLabelUi . ' (' . $tipDetalle . ')';
        @endphp
        <button type="button"
                class="pc-tile pc-tile--{{ $variant }} hover:-translate-y-0.5 active:scale-95 transition-all duration-150"
                data-pc-id="{{ $pc['id'] }}"
                data-estado="{{ $pc['estado'] }}"
                data-tip="{{ $tipText }}"
                aria-label="{{ $pc['codigo'] }} · {{ $estadoLabelUi }} · {{ $labData['codigo'] ?? 'LAB' }}">
            @if($variant === 'mini')
                @if($pc['estado'] === 'mantenimiento')
                    <span class="font-mono text-[10px] font-black leading-tight text-[#BE123C] pointer-events-none">PC-</span>
                    <span class="pc-tile__num text-[#BE123C]">{{ $pc['numero'] }}</span>
                @else
                    <img src="{{ $svgAsset }}"
                         alt="{{ $pc['codigo'] }}"
                         loading="lazy"
                         decoding="async"
                         class="w-5 h-4 object-contain pointer-events-none select-none pc-tile__img">
                    <span class="pc-tile__num">{{ $pc['numero'] }}</span>
                @endif
            @else
                <span class="pc-tile__top">
                    <span class="pc-tile__code">{{ $pc['codigo'] }}</span>
                    <span class="pc-tile__led"></span>
                </span>
                <img src="{{ $svgAsset }}"
                     alt="{{ $pc['codigo'] }}"
                     loading="lazy"
                     decoding="async"
                     class="w-14 h-11 object-contain pointer-events-none select-none pc-tile__img">
                <span class="pc-tile__status">{{ $estadoLabelUi }}</span>
            @endif
        </button>
    @endforeach
</div>
