@php
    $reviews = $performance['reviews'];
    $settings = $performance['settings'];
    $colors = ['#28c79b','#61b4fa','#a99aff','#ffbd62','#fb8893','#65dce1'];
    $icons = ['check','clock','truck','box','return','message'];
    $stops = [];
    $offset = 0;
    foreach (array_values($performance['metrics']) as $i => $metric) {
        $end = $offset + $metric['weight'];
        if ($end > $offset) $stops[] = "$colors[$i] $offset% ".($end - .35)."%, transparent ".($end - .35)."% $end%";
        $offset = $end;
    }
    $zone = config('procurement.timezone');
    $fields = ['accepted_at','ready_at','accepted','fulfilled','received','correct','rejected','issues','resolved'];
@endphp
<section id="vendor-performance" class="vp">
    <div class="vp-tools">
        <h2>{{ __('performance.title') }}</h2>
        <nav>
            @foreach([0,30,90] as $days)
                <a href="{{ route('admin.vendors.show', [$vendor,'days'=>$days]) }}#vendor-performance" aria-current="{{ $performance['days']===$days ? 'page':'false' }}">{{ $days ? __('performance.days',['n'=>$days]) : __('performance.all') }}</a>
            @endforeach
        </nav>
        <button type="button" data-open="settings"><x-icon name="adjustments" size="16"/>{{ __('performance.settings') }}</button>
        @if($reviews->isNotEmpty())
            <button type="button" class="vp-primary" data-open="review"><x-icon name="pencil" size="16"/>{{ __('performance.review') }}</button>
        @endif
    </div>
    <div class="vp-grid">
        <div class="vp-score">
            <div class="vp-score-heading"><span>{{ __('performance.overall') }}</span><span class="vp-score-mark"><x-icon name="chart" size="18"/></span></div>
            @if($performance['score'] !== null)
                <div class="vp-ring" style="background:conic-gradient({{ implode(',', $stops) }})">
                    <div><b>{{ $performance['score'] }}</b><span dir="ltr">/ 100</span></div>
                </div>
                <strong class="vp-status">{{ __('performance.complete_score') }}</strong>
            @else
                <div class="vp-incomplete"><b>{{ $performance['coverage'] }}<small>%</small></b><span>{{ __('performance.incomplete') }}</span></div>
                <div class="vp-pending">{{ __('performance.pending') }}</div>
            @endif
            <div class="vp-coverage"><div><span>{{ __('performance.coverage') }}</span><bdi>{{ $performance['coverage'] }}%</bdi></div><span class="vp-track"><i style="width:{{ $performance['coverage'] }}%"></i></span></div>
            <div class="vp-count"><span>{{ __('performance.orders') }}</span><bdi>{{ $performance['count'] }}</bdi></div>
        </div>
        <div>
            <div class="vp-row vp-label">
                @foreach(['kpi','weight','rate','points'] as $label)<span>{{ __('performance.'.$label) }}</span>@endforeach
            </div>
            @foreach($performance['metrics'] as $key=>$metric)
                <div class="vp-row" style="--accent:{{ $colors[$loop->index] }}">
                    <div class="vp-title">
                        <i><x-icon :name="$icons[$loop->index]" size="18"/></i>
                        <div>{{ __('performance.'.$key) }}
                            <small>{{ __('performance.'.$key.'_hint',['response'=>$settings['response_hours'],'prep'=>$settings['preparation_hours']]) }}</small>
                        </div>
                    </div>
                    <span class="vp-weight">{{ $metric['weight'] }}%</span>
                    @if($metric['rate'] !== null)
                        <span dir="ltr">{{ $key==='damage' ? round(100-$metric['rate'],1) : $metric['rate'] }}%
                            <small>{{ $key==='damage' ? $metric['total']-$metric['passed'] : $metric['passed'] }} / {{ $metric['total'] }}</small>
                        </span>
                    @else
                        <small>{{ __('performance.empty') }}</small>
                    @endif
                    <span dir="ltr">{{ $metric['points'] ?? '—' }} / {{ $metric['weight'] }}</span>
                </div>
            @endforeach
            <div class="vp-row vp-total"><span>{{ __('performance.total') }}</span><span>100%</span><span></span><span dir="ltr">{{ $performance['score'] ?? '—' }} / 100</span></div>
        </div>
    </div>
    @foreach(['settings','review'] as $panel)
        <dialog id="vp-{{ $panel }}" aria-labelledby="vp-title-{{ $panel }}">
            <form method="post" action="{{ route('admin.vendors.performance'.($panel==='review'?'.review':''),$vendor) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_panel" value="{{ $panel }}">
                <div class="vp-tools">
                    <h2 id="vp-title-{{ $panel }}">{{ __('performance.'.$panel) }}</h2>
                    <button type="button" aria-label="{{ __('performance.close') }}" onclick="this.closest('dialog').close()">×</button>
                </div>
                @if(old('_panel')===$panel && $errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
                @if($panel==='settings')
                    <div class="vp-fields">
                        @foreach($performance['metrics'] as $key=>$metric)
                            <label>{{ __('performance.'.$key) }} (%)<input data-weight name="weights[{{ $key }}]" type="number" min="0" max="100" required value="{{ old('weights.'.$key,$metric['weight']) }}"></label>
                        @endforeach
                    </div>
                    <output aria-live="polite"></output>
                    <div class="vp-fields">
                        @foreach(['response_hours','preparation_hours'] as $key)
                            <label>{{ __('performance.'.$key) }}<input type="number" min="1" max="8760" required name="{{ $key }}" value="{{ old($key,$settings[$key]) }}"></label>
                        @endforeach
                    </div>
                @else
                    <small>{{ __('performance.hint',['zone'=>$zone]) }}</small>
                    <label>{{ __('performance.order') }}
                        <select name="procurement_id" required>
                            @foreach($reviews as $task)
                                @php
                                    $values = $task->performance_review ?? [];
                                    $automatic = in_array($task->fulfillment_status, ['ready_for_pickup', 'delivered', 'received'], true) && $task->pickups_max_created_at;
                                    if ($automatic) $values['ready_at'] = $task->pickups_max_created_at;
                                    foreach (['accepted_at','ready_at'] as $field) {
                                        if (isset($values[$field])) $values[$field] = \Carbon\Carbon::parse($values[$field])->timezone($zone)->format('Y-m-d\TH:i');
                                    }
                                @endphp
                                <option value="{{ $task->id }}" @selected(old('procurement_id')==$task->id) data-values="{{ json_encode($values) }}" data-auto="{{ (int)$automatic }}">{{ $task->order->number }} · #{{ $task->id }} · {{ $task->created_at->timezone($zone)->format('Y-m-d H:i') }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="vp-fields">
                        @foreach($fields as $field)
                            <label>{{ __('performance.'.$field) }}<input name="{{ $field }}" @if(str_ends_with($field,'_at')) type="datetime-local" @else type="number" min="0" @endif value="{{ old($field) }}"></label>
                        @endforeach
                    </div>
                @endif
                <button type="submit" class="vp-primary">{{ __('performance.save') }}</button>
            </form>
        </dialog>
    @endforeach
</section>
<script>
(() => {
    const root = document.querySelector('#vendor-performance');
    root.querySelectorAll('[data-open]').forEach(button => button.onclick = () => root.querySelector('#vp-'+button.dataset.open).showModal());
    const settings = root.querySelector('#vp-settings form');
    function updateTotal() {
        const total = Array.from(settings.querySelectorAll('[data-weight]')).reduce((sum, input) => sum + Number(input.value), 0);
        settings.querySelector('output').textContent = @json(__('performance.total')) + ' · ' + total + '% / 100%';
        settings.querySelector('[type=submit]').disabled = total !== 100;
    }
    settings.oninput = updateTotal;
    updateTotal();
    const review = root.querySelector('#vp-review form');
    const select = review.querySelector('select');
    function loadReview(preserve) {
        const option = select.selectedOptions[0];
        if (!option) return;
        const values = JSON.parse(option.dataset.values);
        if (!preserve) review.querySelectorAll('.vp-fields input').forEach(input => input.value = values[input.name] ?? '');
        review.elements.ready_at.disabled = option.dataset.auto === '1';
        if (review.elements.ready_at.disabled) review.elements.ready_at.value = values.ready_at;
    }
    select.onchange = () => loadReview(false);
    loadReview(@json(old('_panel')==='review'));
    @if($errors->any() && in_array(old('_panel'), ['review','settings'],true))
        root.querySelector('#vp-{{ old('_panel') }}').showModal();
    @endif
})();
</script>
