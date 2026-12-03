<svg class="chart" viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" role="img"
     aria-label="{{ $selected->metric->short() }} trend against its limit of {{ $selected->metric->format($chart['threshold']) }}">
    @foreach ($chart['ticks'] as $tick)
        <line class="grid-line" x1="{{ $chart['plot']['left'] }}" x2="{{ $chart['plot']['right'] }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}"/>
        <text class="axis-label" x="{{ $chart['plot']['left'] - 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ $tick['label'] }}</text>
    @endforeach
    @foreach ($chart['x_labels'] as $label)
        <text class="axis-label" x="{{ $label['x'] }}" y="{{ $chart['height'] - 10 }}" text-anchor="middle">{{ $label['label'] }}</text>
    @endforeach
    <line class="limit" x1="{{ $chart['plot']['left'] }}" x2="{{ $chart['plot']['right'] }}" y1="{{ $chart['threshold_y'] }}" y2="{{ $chart['threshold_y'] }}"/>
    <text class="limit-label" x="{{ $chart['plot']['left'] + 6 }}" y="{{ $chart['threshold_y'] - 6 }}" text-anchor="start">limit {{ $selected->metric->format($chart['threshold']) }}</text>
    <path class="series" d="{{ $chart['path'] }}"/>
    @foreach ($chart['points'] as $point)
        <circle class="dot {{ $point['breached'] ? 'breached' : '' }}" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3.5"><title>{{ $point['label'] }}</title></circle>
    @endforeach
</svg>
<div class="legend">
    <span><i></i>{{ $selected->metric->short() }} ({{ strtolower($selected->window->label()) }})</span>
    <span><i class="dash"></i>Limit</span>
    <span>Red dots are days past the limit</span>
</div>
