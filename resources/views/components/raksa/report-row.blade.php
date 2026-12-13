@props(['report', 'dated' => false])
<li class="report-row" @if ($dated) data-dated @endif>
    <time datetime="{{ $report['published_at'] }}" class="report-time">{{ $dated ? $report['published_wib'] : \Illuminate\Support\Str::after($report['published_wib'], ', ') }}</time>
    <i class="raksa-mark" data-type="{{ $report['type'] }}" aria-hidden="true"></i>
    <div class="report-body">
        <a href="{{ $report['url'] }}" class="report-link">{{ $report['headline'] }}</a>
        @if (! $dated && $report['place'])<p class="report-place">{{ $report['place'] }}</p>@endif
    </div>
    <p class="report-facts">{{ implode('. ', $report['facts']) }}</p>
</li>
