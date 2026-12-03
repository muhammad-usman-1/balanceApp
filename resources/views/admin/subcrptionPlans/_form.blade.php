{{--
    Add / Edit Subscription Plan form.
    Expects: $plan (SubcrptionPlan|null), $action (url), $method ('POST'|'PUT'),
             $heading, $icon, $iconColor, $submitLabel
--}}
@php
    $v = fn ($field, $default = null) => old($field, $plan->{$field} ?? $default);
    $durType = $v('duration_type', 'weeks');
    $isActive = (int) $v('is_active', 1) === 1;
@endphp

@include('partials.idx-styles')
<style>
    .content-wrapper { background: #f5f6f8 !important; }

    .pf-head {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        margin-bottom: 16px; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 22px;
    }
    .pf-title { font-size: 1.35rem; font-weight: 700; color: #111827; margin: 0; }
    .pf-sub { font-size: .82rem; color: #6b7280; margin-top: 2px; }
    .pf-back { height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid #e5e7eb; background: #fff; color: #374151 !important; font-size: .8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important; }

    .pf-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
    @media (max-width: 1100px) { .pf-layout { grid-template-columns: 1fr; } }

    .pf-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 20px 22px; margin-bottom: 16px; }
    .pf-card-head { margin-bottom: 16px; }
    .pf-card-head b { display: block; font-size: .95rem; color: #111827; }
    .pf-card-head span { font-size: .78rem; color: #6b7280; }
    .pf-step { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #dcfce7; color: #15803d; font-size: .72rem; font-weight: 700; margin-right: 8px; vertical-align: 1px; }

    .pf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 640px) { .pf-grid { grid-template-columns: 1fr; } }
    .pf-field { margin-bottom: 14px; }
    .pf-field:last-child { margin-bottom: 0; }
    .pf-label { display: block; font-size: .78rem; font-weight: 700; color: #111827; margin-bottom: 6px; }
    .pf-label small { font-weight: 500; color: #9ca3af; }
    .pf-input {
        width: 100%; height: 40px; padding: 0 12px; font-size: .86rem; color: #111827;
        border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; outline: none; box-sizing: border-box;
        transition: border-color .15s, box-shadow .15s;
    }
    textarea.pf-input { height: auto; padding: 10px 12px; resize: vertical; }
    .pf-input:focus { border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.12); }
    .pf-input.is-err { border-color: #ef4444; }
    .pf-err { font-size: .75rem; color: #dc2626; margin-top: 4px; }
    .pf-hint { font-size: .74rem; color: #6b7280; margin-top: 5px; }
    .pf-suffix { position: relative; }
    .pf-suffix .pf-input { padding-right: 60px; }
    .pf-suffix span { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: .76rem; font-weight: 600; color: #9ca3af; }

    /* Duration choice */
    .pf-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
    .pf-choice label { margin: 0; cursor: pointer; }
    .pf-choice input { display: none; }
    .pf-choice-box { display: block; border: 1.5px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; transition: border-color .15s, background .15s; }
    .pf-choice-box b { display: block; font-size: .86rem; color: #111827; }
    .pf-choice-box span { font-size: .74rem; color: #6b7280; }
    .pf-choice input:checked + .pf-choice-box { border-color: #16a34a; background: #f0fdf4; }

    /* Days per week range */
    .pf-range { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: .84rem; color: #374151; }
    .pf-range .pf-input { width: 80px; text-align: center; }

    /* Visibility switch */
    .pf-switch { display: flex; align-items: center; gap: 12px; }
    .pf-toggle { position: relative; width: 44px; height: 24px; flex-shrink: 0; margin: 0; }
    .pf-toggle input { opacity: 0; width: 0; height: 0; }
    .pf-toggle span { position: absolute; inset: 0; background: #e5e7eb; border-radius: 24px; cursor: pointer; transition: background .2s; }
    .pf-toggle span:before { content: ''; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: transform .2s; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
    .pf-toggle input:checked + span { background: #16a34a; }
    .pf-toggle input:checked + span:before { transform: translateX(20px); }
    .pf-switch b { display: block; font-size: .86rem; color: #111827; }
    .pf-switch small { font-size: .76rem; color: #6b7280; }

    /* Live preview */
    .pf-preview { position: sticky; top: 16px; }
    .pv-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; overflow: hidden; }
    .pv-top { padding: 18px 20px; background: linear-gradient(135deg, #f0fdf4, #ecfeff); border-bottom: 1px solid #e5e7eb; }
    .pv-label { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; }
    .pv-name { font-size: 1.1rem; font-weight: 700; color: #111827; margin-top: 4px; word-break: break-word; }
    .pv-ar { font-size: .84rem; color: #6b7280; direction: rtl; margin-top: 2px; }
    .pv-price { font-size: 1.5rem; font-weight: 800; color: #111827; margin-top: 10px; }
    .pv-price small { font-size: .8rem; font-weight: 600; color: #6b7280; }
    .pv-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .pv-tag { font-size: .7rem; font-weight: 700; padding: 3px 9px; border-radius: 20px; }
    .pv-tag-dur { background: #e0e7ff; color: #3730a3; }
    .pv-tag-once { background: #fef3c7; color: #b45309; }
    .pv-tag-on { background: #dcfce7; color: #15803d; }
    .pv-tag-off { background: #f3f4f6; color: #6b7280; }
    .pv-rows { padding: 14px 20px; }
    .pv-row { display: flex; justify-content: space-between; gap: 10px; padding: 7px 0; border-bottom: 1px dashed #f0f0f0; font-size: .82rem; }
    .pv-row:last-child { border-bottom: none; }
    .pv-row span { color: #6b7280; }
    .pv-row b { color: #111827; text-align: right; }
    .pv-note { margin: 0 20px 18px; padding: 10px 12px; background: #f9fafb; border-radius: 10px; font-size: .76rem; color: #374151; line-height: 1.45; }

    /* Save bar */
    .pf-bar { position: sticky; bottom: 0; z-index: 5; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 12px 18px; display: flex; align-items: center; gap: 10px; box-shadow: 0 -4px 16px rgba(0,0,0,.04); }
    .pf-bar-note { margin-right: auto; font-size: .78rem; color: #6b7280; }
    .pf-save { height: 40px; padding: 0 22px; border-radius: 10px; border: none; background: #16a34a; color: #fff; font-size: .86rem; font-weight: 700; cursor: pointer; }
    .pf-save:hover { background: #15803d; }
    .pf-cancel { height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid #e5e7eb; background: #fff; color: #374151 !important; font-size: .86rem; font-weight: 600; display: inline-flex; align-items: center; text-decoration: none !important; }
</style>

<div class="pf-head">
    <div>
        <h1 class="pf-title"><i class="fas {{ $icon }} mr-2" style="color:{{ $iconColor }};"></i>{{ $heading }}</h1>
        <div class="pf-sub">Set what the customer pays, how long the plan lasts, and what they get each delivery day.</div>
    </div>
    <a href="{{ route('admin.subcrption-plans.index') }}" class="pf-back"><i class="fas fa-arrow-left"></i> All plans</a>
</div>

@if($errors->any())
    <div class="idx-flash idx-flash-error" style="margin:0 0 14px;">Please fix the highlighted fields before saving.</div>
@endif

<form method="POST" action="{{ $action }}" id="planForm">
    @csrf
    @if($method === 'PUT') @method('PUT') @endif

    <div class="pf-layout">
        <div>
            {{-- 1. Name & description --}}
            <div class="pf-card">
                <div class="pf-card-head">
                    <b><span class="pf-step">1</span>Plan name &amp; description</b>
                    <span>Shown to customers in the app, in English and Arabic.</span>
                </div>
                <div class="pf-grid">
                    <div class="pf-field">
                        <label class="pf-label" for="title">Plan name</label>
                        <input class="pf-input {{ $errors->has('title') ? 'is-err' : '' }}" type="text" name="title" id="title"
                               value="{{ $v('title') }}" placeholder="e.g. Standard Plan" data-pv="name">
                        @error('title')<div class="pf-err">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label class="pf-label" for="title_ar">Plan name <small>(Arabic)</small></label>
                        <input class="pf-input {{ $errors->has('title_ar') ? 'is-err' : '' }}" type="text" name="title_ar" id="title_ar" dir="rtl"
                               value="{{ $v('title_ar') }}" placeholder="مثال: الخطة القياسية" data-pv="name_ar">
                        @error('title_ar')<div class="pf-err">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label class="pf-label" for="description">Description</label>
                        <textarea class="pf-input {{ $errors->has('description') ? 'is-err' : '' }}" name="description" id="description" rows="3"
                                  placeholder="Briefly describe what this plan includes…">{{ $v('description') }}</textarea>
                        @error('description')<div class="pf-err">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label class="pf-label" for="description_ar">Description <small>(Arabic)</small></label>
                        <textarea class="pf-input {{ $errors->has('description_ar') ? 'is-err' : '' }}" name="description_ar" id="description_ar" dir="rtl" rows="3"
                                  placeholder="وصف مختصر لما تتضمنه هذه الخطة…">{{ $v('description_ar') }}</textarea>
                        @error('description_ar')<div class="pf-err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- 2. Price & duration --}}
            <div class="pf-card">
                <div class="pf-card-head">
                    <b><span class="pf-step">2</span>Price &amp; duration</b>
                    <span>A weekly plan, or a day plan such as a 1-day trial.</span>
                </div>
                <div class="pf-field" style="max-width:320px;">
                    <label class="pf-label" for="price">Price</label>
                    <div class="pf-suffix">
                        <input class="pf-input {{ $errors->has('price') ? 'is-err' : '' }}" type="number" name="price" id="price"
                               value="{{ $v('price') }}" step="0.001" min="0" placeholder="0.000">
                        <span>KWD</span>
                    </div>
                    @error('price')<div class="pf-err">{{ $message }}</div>@enderror
                </div>

                <label class="pf-label">Plan length</label>
                <div class="pf-choice">
                    <label>
                        <input type="radio" name="duration_type" value="weeks" {{ $durType !== 'days' ? 'checked' : '' }}>
                        <span class="pf-choice-box"><b>By weeks</b><span>e.g. 4 weeks — customer's days repeat every week</span></span>
                    </label>
                    <label>
                        <input type="radio" name="duration_type" value="days" {{ $durType === 'days' ? 'checked' : '' }}>
                        <span class="pf-choice-box"><b>By days</b><span>e.g. 1 or 2 days — each customer can buy it only once</span></span>
                    </label>
                </div>
                @error('duration_type')<div class="pf-err">{{ $message }}</div>@enderror

                <div class="pf-field" id="durWeeks" style="max-width:320px;{{ $durType === 'days' ? 'display:none;' : '' }}">
                    <label class="pf-label" for="no_of_weeks">Number of weeks</label>
                    <div class="pf-suffix">
                        <input class="pf-input {{ $errors->has('no_of_weeks') ? 'is-err' : '' }}" type="number" name="no_of_weeks" id="no_of_weeks"
                               value="{{ $v('no_of_weeks') }}" min="1" step="1" placeholder="e.g. 4">
                        <span>weeks</span>
                    </div>
                    @error('no_of_weeks')<div class="pf-err">{{ $message }}</div>@enderror
                </div>
                <div class="pf-field" id="durDays" style="max-width:320px;{{ $durType === 'days' ? '' : 'display:none;' }}">
                    <label class="pf-label" for="no_of_days">Number of delivery days</label>
                    <div class="pf-suffix">
                        <input class="pf-input {{ $errors->has('no_of_days') ? 'is-err' : '' }}" type="number" name="no_of_days" id="no_of_days"
                               value="{{ $v('no_of_days') }}" min="1" max="60" step="1" placeholder="e.g. 1">
                        <span>days</span>
                    </div>
                    @error('no_of_days')<div class="pf-err">{{ $message }}</div>@enderror
                </div>
            </div>

            {{-- 3. What the customer gets --}}
            <div class="pf-card">
                <div class="pf-card-head">
                    <b><span class="pf-step">3</span>What the customer gets</b>
                    <span id="getsHint">{{ $durType === 'days' ? 'Per delivery day.' : 'Per delivery day, and how many days a week they can choose.' }}</span>
                </div>
                <div class="pf-grid">
                    <div class="pf-field">
                        <label class="pf-label" for="meal_count">Meals per day</label>
                        <input class="pf-input {{ $errors->has('meal_count') ? 'is-err' : '' }}" type="number" name="meal_count" id="meal_count"
                               value="{{ $v('meal_count') }}" step="1" min="0" placeholder="e.g. 2">
                        @error('meal_count')<div class="pf-err">{{ $message }}</div>@enderror
                    </div>
                    <div class="pf-field">
                        <label class="pf-label" for="snack_count">Snacks per day</label>
                        <input class="pf-input {{ $errors->has('snack_count') ? 'is-err' : '' }}" type="number" name="snack_count" id="snack_count"
                               value="{{ $v('snack_count') }}" step="1" min="0" placeholder="e.g. 1">
                        @error('snack_count')<div class="pf-err">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="pf-field" id="daysPerWeek" style="margin-top:6px;{{ $durType === 'days' ? 'display:none;' : '' }}">
                    <label class="pf-label">Delivery days per week</label>
                    <div class="pf-range">
                        Customer picks between
                        <input class="pf-input {{ $errors->has('min_days') ? 'is-err' : '' }}" type="number" name="min_days" id="min_days"
                               value="{{ $v('min_days') }}" min="1" max="6" step="1" placeholder="min">
                        and
                        <input class="pf-input {{ $errors->has('max_days') ? 'is-err' : '' }}" type="number" name="max_days" id="max_days"
                               value="{{ $v('max_days') }}" min="1" max="7" step="1" placeholder="max">
                        days a week
                    </div>
                    @error('min_days')<div class="pf-err">{{ $message }}</div>@enderror
                    @error('max_days')<div class="pf-err">{{ $message }}</div>@enderror
                    <div class="pf-hint">Minimum 1–6, maximum 1–7. Leave empty for no limit.</div>
                </div>
            </div>

            {{-- 4. Visibility --}}
            <div class="pf-card">
                <div class="pf-card-head">
                    <b><span class="pf-step">4</span>Visibility</b>
                    <span>Inactive plans are hidden from the app; customers already on them keep their deliveries.</span>
                </div>
                <input type="hidden" name="is_active" value="0">
                <div class="pf-switch">
                    <label class="pf-toggle">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ $isActive ? 'checked' : '' }}>
                        <span></span>
                    </label>
                    <div>
                        <b id="activeText">{{ $isActive ? 'Active' : 'Inactive' }}</b>
                        <small id="activeHint">{{ $isActive ? 'Customers can buy this plan in the app.' : 'Hidden from the app.' }}</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- Live preview --}}
        <div class="pf-preview">
            <div class="pv-card">
                <div class="pv-top">
                    <div class="pv-label">Preview</div>
                    <div class="pv-name" id="pvName">Plan name</div>
                    <div class="pv-ar" id="pvNameAr"></div>
                    <div class="pv-price"><span id="pvPrice">0.000</span> <small>KWD</small></div>
                    <div class="pv-tags">
                        <span class="pv-tag pv-tag-dur" id="pvDur">—</span>
                        <span class="pv-tag pv-tag-once" id="pvOnce" style="display:none;">One time per customer</span>
                        <span class="pv-tag" id="pvActive"></span>
                    </div>
                </div>
                <div class="pv-rows">
                    <div class="pv-row"><span>Meals per day</span><b id="pvMeals">—</b></div>
                    <div class="pv-row"><span>Snacks per day</span><b id="pvSnacks">—</b></div>
                    <div class="pv-row" id="pvDaysRow"><span>Days per week</span><b id="pvDays">Any</b></div>
                    <div class="pv-row"><span>Total deliveries</span><b id="pvTotal">—</b></div>
                </div>
                <div class="pv-note" id="pvNote"></div>
            </div>
        </div>
    </div>

    <div class="pf-bar">
        <span class="pf-bar-note">Changes apply to new orders. Customers already on this plan keep their current dates.</span>
        <a href="{{ route('admin.subcrption-plans.index') }}" class="pf-cancel">Cancel</a>
        <button type="submit" class="pf-save">{{ $submitLabel }}</button>
    </div>
</form>

@section('scripts')
@parent
<script>
(function () {
    var f = document.getElementById('planForm');
    var $ = function (id) { return document.getElementById(id); };
    var num = function (id) { var x = parseInt($(id).value, 10); return isNaN(x) ? null : x; };
    var plural = function (n, w) { return n + ' ' + (n === 1 ? w : (w === 'delivery' ? 'deliveries' : w + 's')); };

    function update() {
        var isDays = f.querySelector('input[name="duration_type"]:checked').value === 'days';
        $('durWeeks').style.display = isDays ? 'none' : '';
        $('durDays').style.display  = isDays ? '' : 'none';
        // Day plans have no "days per week" — they're a fixed number of delivery days
        $('daysPerWeek').style.display = isDays ? 'none' : '';
        $('pvDaysRow').style.display   = isDays ? 'none' : '';
        $('getsHint').textContent = isDays ? 'Per delivery day.' : 'Per delivery day, and how many days a week they can choose.';

        $('pvName').textContent   = $('title').value.trim() || 'Plan name';
        $('pvNameAr').textContent = $('title_ar').value.trim();
        var price = parseFloat($('price').value);
        $('pvPrice').textContent  = isNaN(price) ? '0.000' : price.toFixed(3);

        var weeks = num('no_of_weeks'), days = num('no_of_days');
        var len = isDays ? (days ? plural(days, 'day') : '—') : (weeks ? plural(weeks, 'week') : '—');
        $('pvDur').textContent = len;
        $('pvOnce').style.display = isDays ? '' : 'none';

        var on = $('is_active').checked;
        $('pvActive').textContent = on ? 'Active' : 'Inactive';
        $('pvActive').className = 'pv-tag ' + (on ? 'pv-tag-on' : 'pv-tag-off');
        $('activeText').textContent = on ? 'Active' : 'Inactive';
        $('activeHint').textContent = on ? 'Customers can buy this plan in the app.' : 'Hidden from the app.';

        var meals = num('meal_count'), snacks = num('snack_count');
        $('pvMeals').textContent  = meals !== null ? meals : '—';
        $('pvSnacks').textContent = snacks !== null ? snacks : '—';

        var min = num('min_days'), max = num('max_days');
        $('pvDays').textContent = (min && max && min !== max) ? (min + '–' + max) : (max || min || 'Any');

        var total = '—', note = '';
        if (isDays) {
            total = days ? plural(days, 'delivery') : '—';
            note = 'Delivered on the customer’s chosen days until ' + (days ? plural(days, 'delivery') : 'the set number of deliveries') + ' are done. A customer can buy this plan only once.';
        } else if (weeks) {
            var lo = min || max, hi = max || min;
            total = lo ? (lo === hi ? (lo * weeks) : (lo * weeks) + '–' + (hi * weeks)) + ' deliveries' : '—';
            note = 'The customer’s chosen weekdays repeat every week for ' + plural(weeks, 'week') + '.';
        }
        $('pvTotal').textContent = total;
        $('pvNote').textContent  = note || 'Fill in the plan length to see the summary.';
    }

    f.addEventListener('input', update);
    f.addEventListener('change', update);
    update();
})();
</script>
@endsection
