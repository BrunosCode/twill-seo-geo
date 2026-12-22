@extends('twill::layouts.free')

@php
    /** @var \BrunosCode\TwillSeoGeo\Core\Status\StatusReport $report */
    $badge = 'display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600;';
    $styles = [
        'ok' => $badge.' background: #c6f6d5; color: #22543d;',
        'partial' => $badge.' background: #feebc8; color: #7b341e;',
        'ko' => $badge.' background: #fed7d7; color: #742a2a;',
        'off' => $badge.' background: #edf2f7; color: #4a5568;',
    ];
    $coverageStyle = [
        'implemented' => $styles['ok'],
        'partial' => $styles['partial'],
        'missing' => $styles['ko'],
    ];
    $modelFeatures = $report->modelFeatures();
    $models = $report->models();
@endphp

@section('customPageContent')
    <div style="background: #fff; border-radius: 8px; padding: 24px;">
        <h3 style="font-size: 15px; font-weight: 600; margin-bottom: 16px;">Features</h3>

        <table style="width: 100%; border-collapse: collapse; font-size: 13px;" data-seo-geo="features">
            @foreach($report->features() as $key => $feature)
                @php($checks = $report->checks($feature))
                <tr style="border-top: 1px solid #e2e8f0; vertical-align: top;" data-feature="{{ $key }}">
                    <td style="padding: 12px 16px 12px 0; width: 200px;">
                        <strong>{{ $feature->label() }}</strong>
                        @if($feature->isEnabled())
                            @foreach($feature->links() as $label => $url)
                                <div style="font-size: 12px; margin-top: 4px;">
                                    <a href="{{ $url }}" target="_blank" rel="noopener" data-link="{{ $label }}">{{ $label }} ↗</a>
                                </div>
                            @endforeach
                        @endif
                    </td>
                    <td style="padding: 12px 16px 12px 0; width: 100px;">
                        @if(! $feature->isEnabled())
                            <span style="{{ $styles['off'] }}">Disabled</span>
                        @elseif(collect($checks)->every->passed)
                            <span style="{{ $styles['ok'] }}">OK</span>
                        @else
                            <span style="{{ $styles['ko'] }}">To fix</span>
                        @endif
                    </td>
                    <td style="padding: 12px 0;">
                        @if(! $feature->isEnabled())
                            <span style="color: #718096;">Enable it in seo-geo.features.{{ $key }}.enabled.</span>
                        @endif
                        @foreach($checks as $check)
                            <div style="margin-bottom: 4px;">
                                <span style="color: {{ $check->passed ? '#2f855a' : '#c53030' }};">{{ $check->passed ? '✓' : '✗' }}</span>
                                {{ $check->label }}
                                @if($check->detail)
                                    <div style="color: #718096; font-size: 12px; margin-left: 18px;">{{ $check->detail }}</div>
                                @endif
                            </div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </table>

        <h3 style="font-size: 15px; font-weight: 600; margin: 32px 0 16px;">Models</h3>

        @if($models === [])
            <p style="font-size: 13px; color: #718096;">No models to check: list them in seo-geo.models.</p>
        @elseif($modelFeatures === [])
            <p style="font-size: 13px; color: #718096;">No enabled feature is implemented per model.</p>
        @else
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;" data-seo-geo="models">
                <tr>
                    <th style="text-align: left; padding: 8px 16px 8px 0;">Model</th>
                    @foreach($modelFeatures as $feature)
                        <th style="text-align: left; padding: 8px 16px 8px 0;">{{ $feature->label() }}</th>
                    @endforeach
                </tr>
                @foreach($models as $model)
                    <tr style="border-top: 1px solid #e2e8f0; vertical-align: top;" data-model="{{ $model }}">
                        <td style="padding: 12px 16px 12px 0;">
                            <strong>{{ class_basename($model) }}</strong>
                            <div style="color: #718096; font-size: 12px;">{{ $model }}</div>
                        </td>
                        @if(! $report->modelExists($model))
                            <td colspan="{{ count($modelFeatures) }}" style="padding: 12px 0;">
                                <span style="{{ $styles['ko'] }}">Class not found</span>
                            </td>
                        @else
                            @foreach($modelFeatures as $key => $feature)
                                @php($coverage = $report->coverage($feature, $model))
                                <td style="padding: 12px 16px 12px 0;" data-feature="{{ $key }}">
                                    <span style="{{ $coverageStyle[$coverage->value] }}">{{ ucfirst($coverage->value) }}</span>
                                    @if($summary = $report->summary($feature, $model))
                                        <div style="font-size: 12px; margin-top: 4px;" data-summary>{{ $summary }}</div>
                                    @endif
                                    @foreach($report->modelChecks($feature, $model) as $check)
                                        @unless($check->passed)
                                            <div style="color: #718096; font-size: 12px; margin-top: 4px;">✗ {{ $check->label }}</div>
                                        @endunless
                                    @endforeach
                                </td>
                            @endforeach
                        @endif
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
