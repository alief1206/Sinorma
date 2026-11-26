@php
    $columns = $columns ?? count($cards);
    $isFiveGrid = (int) $columns === 5;
@endphp

<div class="{{ $isFiveGrid ? 'hero-metric-grid-5' : 'row' }} mb-4" @if(!empty($containerId)) id="{{ $containerId }}" @endif>
    @foreach ($cards as $card)
        <div class="{{ $isFiveGrid ? 'hero-metric-grid-item' : ($card['colClass'] ?? 'col-12 col-sm-6 col-lg-3 mb-3 mb-lg-0') }}">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center h-100">
                    <div class="hero-metric-icon mr-3" style="background: {{ $card['bg'] ?? '#ecfdf5' }}; color: {{ $card['color'] ?? '#059669' }};">
                        @if(!empty($card['materialIcon']))
                            <i class="material-icons">{{ $card['materialIcon'] }}</i>
                        @else
                            <i class="{{ $card['icon'] ?? 'fas fa-chart-bar' }}"></i>
                        @endif
                    </div>
                    <div style="min-width: 0;">
                        <div class="hero-metric-title">{{ $card['title'] }}</div>
                        <div class="hero-metric-value">
                            <span @if(!empty($card['valueId'])) id="{{ $card['valueId'] }}" @endif>{{ $card['value'] }}</span>
                            @if(!empty($card['unit']))
                                <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">{{ $card['unit'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
