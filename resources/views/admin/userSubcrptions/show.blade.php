@extends('layouts.admin')
@section('content')

@php
    $isPaused  = $userSubcrption->is_paused;
    $isActive  = $userSubcrption->status === 'active';
    $isPaid    = $userSubcrption->payment === 'paid';

    $pausedAt    = $userSubcrption->paused_at    ? \Carbon\Carbon::parse($userSubcrption->paused_at)    : null;
    $pausedUntil = $userSubcrption->paused_until ? \Carbon\Carbon::parse($userSubcrption->paused_until) : null;
    $isEarlyResume = $pausedUntil && \Carbon\Carbon::now()->lt($pausedUntil);
@endphp

<style>
/* ── Page chrome ── */

/* ── Top header bar ── */
.sv-header {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; flex-wrap: wrap;
    background: #fff; border: 1px solid #e5e7eb;
    border-radius: 14px; padding: 20px 24px; margin-bottom: 24px;
    box-shadow: 0 1px 4px rgba(0,0,0,.05);
}
.sv-header-left { display: flex; align-items: center; gap: 14px; }
.sv-id-badge {
    width: 52px; height: 52px; border-radius: 12px;
    background: linear-gradient(135deg,#3b82f6,#2563eb);
    color: #fff; font-size: 1rem; font-weight: 700;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.sv-header-title { font-size: 1.2rem; font-weight: 700; color: #111827; line-height: 1.2; }
.sv-header-sub   { font-size: .82rem; color: #6b7280; margin-top: 2px; }
.sv-header-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

/* ── Status chips ── */
.sv-chip {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: .75rem; font-weight: 600; padding: 4px 10px; border-radius: 20px;
}
.sv-chip-green  { background: #dcfce7; color: #15803d; }
.sv-chip-yellow { background: #fef3c7; color: #b45309; }
.sv-chip-blue   { background: #dbeafe; color: #1d4ed8; }
.sv-chip-gray   { background: #f3f4f6; color: #6b7280; }
.sv-chip-red    { background: #fee2e2; color: #dc2626; }
.sv-chip-orange { background: #ffedd5; color: #c2410c; }

/* ── Delivery calendar ── */
.sv-cal-summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 16px; }
@media(max-width:640px){ .sv-cal-summary { grid-template-columns: repeat(2, 1fr); } }
.sv-cal-stat { background: #f9fafb; border: 1px solid #f0f0f0; border-radius: 10px; padding: 10px 16px; }
.sv-cal-stat b { display: block; font-size: 1.05rem; color: #111827; }
.sv-cal-stat span { font-size: .72rem; color: #6b7280; }
.sv-plan-dates { display: grid; grid-template-columns: repeat(5, 1fr); border: 1px solid #e5e7eb; border-radius: 10px; margin-bottom: 12px; overflow: hidden; }
.sv-plan-dates > div { padding: 10px 14px; border-right: 1px solid #f0f0f0; background: #fff; }
.sv-plan-dates > div:last-child { border-right: 0; }
.sv-plan-dates span { display: block; font-size: .68rem; color: #6b7280; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 2px; }
.sv-plan-dates b { font-size: .86rem; color: #111827; }
@media(max-width:900px){ .sv-plan-dates { grid-template-columns: repeat(2, 1fr); } .sv-plan-dates > div { border-bottom: 1px solid #f0f0f0; } }
.sv-plan-note { font-size: .8rem; color: #111827; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 8px 14px; margin-bottom: 14px; }
.sv-cal-legend { display: flex; flex-wrap: wrap; gap: 12px; font-size: .74rem; color: #6b7280; margin-bottom: 14px; }
.sv-cal-legend i { display: inline-block; width: 11px; height: 11px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
.sv-cal-months { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; }
.sv-cal-month h6 { font-size: .82rem; font-weight: 700; color: #111827; margin: 0 0 8px; }
.sv-cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.sv-cal-head { font-size: .64rem; font-weight: 700; color: #9ca3af; text-align: center; padding-bottom: 2px; }
.sv-cal-cell {
    height: 44px; border-radius: 8px; display: flex; flex-direction: column;
    align-items: center; justify-content: center; font-size: .78rem; color: #d1d5db;
}
.sv-cal-cell small { font-size: .55rem; line-height: 1; margin-top: 1px; opacity: .85; }
.sv-cal-in        { color: #9ca3af; background: #fafafa; }
.cal-off          { background: #fee2e2; color: #dc2626; font-weight: 700; }
.cal-delivered    { background: #dcfce7; color: #15803d; font-weight: 700; }
.cal-today        { background: #2563eb; color: #fff; font-weight: 700; }
.cal-upcoming     { background: #dbeafe; color: #1d4ed8; font-weight: 700; }
.cal-pending      { background: #fef3c7; color: #b45309; font-weight: 700; }
.cal-not_recorded { background: #f3f4f6; color: #6b7280; font-weight: 700; border: 1px dashed #d1d5db; }
.cal-paused       { background: #ffedd5; color: #c2410c; font-weight: 700; }
.lg-delivered { background: #dcfce7; } .lg-today { background: #2563eb; } .lg-upcoming { background: #dbeafe; }
.lg-pending { background: #fef3c7; } .lg-not_recorded { background: #f3f4f6; border: 1px dashed #d1d5db; }
.lg-paused { background: #ffedd5; } .lg-off { background: #fee2e2; }

/* ── Weekly plan ── */
.sv-week-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.sv-week-tab {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 8px 14px;
    display: flex; flex-direction: column; align-items: flex-start; gap: 2px; cursor: pointer;
    font-size: .74rem; color: #6b7280; position: relative;
}
.sv-week-tab b { font-size: .84rem; color: #111827; }
.sv-week-tab.active { border-color: #3b82f6; box-shadow: 0 0 0 2px #dbeafe; }
.sv-week-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.sv-week-meta .sv-chip { display: inline-flex; align-items: center; gap: 5px; }
.sv-week-badge { font-style: normal; font-size: .62rem; font-weight: 700; padding: 2px 7px; border-radius: 20px; }
.sv-wb-custom { background: #dbeafe; color: #1d4ed8; }
.sv-wb-moved  { background: #ede9fe; color: #6d28d9; }
.sv-day-off { border-color: #fecaca; }
.sv-day-off .sv-day-header { background: #fef2f2; border-bottom-color: #fecaca; }

/* ── Subscription details (one full-width card) ── */
.sv-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 24px; }
.sv-detail span { display: block; font-size: .74rem; color: #6b7280; margin-bottom: 4px; }
.sv-detail b { font-size: .95rem; color: #111827; font-weight: 700; }
.sv-detail small { display: block; font-size: .72rem; color: #6b7280; margin-top: 2px; }

/* ── Section label ── */
.sv-section-title {
    font-size: .8rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .06em; color: #111827; margin-bottom: 12px;
}

/* ── Info grid ── */
.sv-info-grid {
    display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;
}
@media(max-width:640px){ .sv-info-grid { grid-template-columns: 1fr; } }

.sv-card {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 14px;
    padding: 20px 22px; box-shadow: 0 1px 4px rgba(0,0,0,.04);
}
.sv-card-title {
    font-size: .72rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: .08em; color: #9ca3af; margin-bottom: 14px;
    display: flex; align-items: center; gap: 7px;
}
.sv-card-title i { font-size: .8rem; }

.sv-kv { display: flex; flex-direction: column; gap: 10px; }
.sv-kv-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
.sv-kv-key { font-size: .8rem; color: #6b7280; white-space: nowrap; flex-shrink: 0; }
.sv-kv-val { font-size: .85rem; color: #111827; font-weight: 500; text-align: right; }

.sv-price { font-size: 1.1rem; font-weight: 700; color: #111827; }

/* ── Pause banner ── */
.sv-pause-banner {
    background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px;
    padding: 14px 18px; margin-bottom: 24px;
    display: flex; align-items: flex-start; gap: 12px;
}
.sv-pause-banner i { color: #d97706; font-size: 1rem; margin-top: 2px; flex-shrink: 0; }
.sv-pause-banner-body { font-size: .83rem; color: #92400e; }
.sv-pause-banner-body strong { display: block; margin-bottom: 4px; }

/* ── Pause a Day modal ── */
.pd-dialog { max-width: 560px; }
.pd-modal { border: none; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.18); overflow: hidden; }
.pd-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 22px 14px; border-bottom: 1px solid #f3f4f6; }
.pd-title { font-size: 1.1rem; font-weight: 700; color: #111827; }
.pd-sub { font-size: .78rem; color: #6b7280; margin-top: 3px; max-width: 420px; }
.pd-body { padding: 16px 22px; background: #f9fafb; }
.pd-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px; }
@media(max-width:480px){ .pd-grid { grid-template-columns: repeat(4, 1fr); } }
.pd-day { margin: 0; cursor: pointer; }
.pd-day input { position: absolute; opacity: 0; pointer-events: none; }
.pd-day-box {
    display: flex; flex-direction: column; align-items: center; gap: 1px; padding: 8px 4px;
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; transition: border-color .12s, background .12s;
}
.pd-day:hover .pd-day-box { border-color: #fdba74; }
.pd-day-name { font-size: .68rem; font-weight: 700; color: #6b7280; text-transform: uppercase; }
.pd-day-num { font-size: 1.15rem; font-weight: 700; color: #111827; line-height: 1.1; }
.pd-day-month { font-size: .66rem; color: #9ca3af; }
.pd-day input:checked + .pd-day-box { border-color: #ea580c; background: #fff7ed; box-shadow: 0 0 0 2px #fed7aa; }
.pd-day input:checked + .pd-day-box .pd-day-num,
.pd-day input:checked + .pd-day-box .pd-day-name { color: #c2410c; }
.pd-empty { font-size: .85rem; color: #111827; padding: 10px 0; }
.pd-footer { display: flex; align-items: center; gap: 10px; padding: 14px 22px; border-top: 1px solid #f3f4f6; }
.pd-chosen { margin-right: auto; font-size: .8rem; color: #111827; font-weight: 600; }
.pd-btn-pause {
    padding: 9px 20px; border-radius: 9px; border: none; cursor: pointer;
    font-size: .86rem; font-weight: 600; color: #fff; background: #ea580c;
}
.pd-btn-pause:disabled { background: #fdba74; cursor: not-allowed; }

/* ── Upcoming paused days ── */
.sv-paused-card { margin-bottom: 24px; }
.sv-paused-head { display: flex; align-items: baseline; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
.sv-paused-head b { font-size: .95rem; color: #111827; }
.sv-paused-head span { font-size: .76rem; color: #6b7280; }
.sv-paused-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px; }
.sv-paused-item {
    display: flex; align-items: center; gap: 14px;
    border: 1px solid #fed7aa; background: #fffaf5; border-radius: 12px; padding: 10px 12px;
}
.sv-paused-date {
    width: 52px; flex-shrink: 0; border-radius: 10px; overflow: hidden; text-align: center;
    background: #fff; border: 1px solid #fed7aa;
}
.sv-paused-date span { display: block; background: #ea580c; color: #fff; font-size: .62rem; font-weight: 700; letter-spacing: .06em; padding: 2px 0; }
.sv-paused-date b { display: block; font-size: 1.15rem; color: #111827; padding: 3px 0 4px; }
.sv-paused-info { flex: 1; min-width: 0; }
.sv-paused-info b { display: block; font-size: .88rem; color: #111827; }
.sv-paused-info span { font-size: .76rem; color: #6b7280; }
.sv-paused-resume {
    background: #fff; border: 1px solid #16a34a; color: #15803d; font-size: .76rem; font-weight: 600;
    padding: 6px 12px; border-radius: 8px; cursor: pointer; white-space: nowrap;
}
.sv-paused-resume:hover { background: #f0fdf4; }

/* ── Action buttons ── */
.sv-btn {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: .82rem; font-weight: 600; padding: 8px 16px;
    border-radius: 8px; border: none; cursor: pointer; text-decoration: none;
    transition: opacity .15s, transform .12s;
}
.sv-btn:hover { opacity: .87; transform: translateY(-1px); text-decoration: none; }
.sv-btn-back    { background: #f3f4f6; color: #374151; }
.sv-btn-edit    { background: #dbeafe; color: #1d4ed8; }
.sv-btn-pause   { background: #fef3c7; color: #b45309; }
.sv-btn-resume  { background: #dcfce7; color: #15803d; }
.sv-btn-logs    { background: #ede9fe; color: #5b21b6; }
.sv-btn-danger  { background: #fee2e2; color: #dc2626; }

/* ── Days grid ── */
.sv-days-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.sv-day-card {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 14px;
    overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.04);
}
.sv-day-header {
    display: flex; align-items: center; gap: 10px;
    padding: 12px 16px; background: #f8fafc; border-bottom: 1px solid #e5e7eb;
}
.sv-day-dot {
    width: 8px; height: 8px; border-radius: 50%; background: #3b82f6; flex-shrink: 0;
}
.sv-day-name { font-size: .88rem; font-weight: 700; color: #1e293b; text-transform: capitalize; }
.sv-day-count { margin-left: auto; font-size: .72rem; color: #6b7280; }

.sv-day-body { padding: 12px 16px; display: flex; flex-direction: column; gap: 10px; }

/* ── Meal row ── */
.sv-meal-row {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 12px; background: #f9fafb;
    border: 1px solid #f3f4f6; border-radius: 10px;
    transition: border-color .15s, box-shadow .15s;
}
.sv-meal-row:hover { border-color: #cbd5e1; box-shadow: 0 2px 6px rgba(0,0,0,.06); }

.sv-meal-thumb {
    width: 44px; height: 44px; border-radius: 8px; object-fit: cover; flex-shrink: 0;
    background: #e5e7eb;
}
.sv-meal-thumb-placeholder {
    width: 44px; height: 44px; border-radius: 8px; flex-shrink: 0;
    background: linear-gradient(135deg,#e0e7ff,#c7d2fe);
    display: flex; align-items: center; justify-content: center;
    color: #6366f1; font-size: .9rem;
}
.sv-meal-info { flex: 1; min-width: 0; }
.sv-meal-title { font-size: .84rem; font-weight: 600; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sv-meal-macros { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
.sv-macro {
    font-size: .68rem; color: #6b7280; background: #fff; border: 1px solid #e5e7eb;
    padding: 2px 7px; border-radius: 20px; display: inline-flex; align-items: center; gap: 3px;
}
.sv-macro i { font-size: .62rem; }
.sv-meal-extras { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 6px; }
.sv-extra-chip { font-size: .68rem; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4;
                 padding: 2px 8px; border-radius: 20px; display: inline-flex; align-items: center; gap: 4px; }
.sv-extra-chip i { font-size: .6rem; }
.sv-extra-chip strong { font-weight: 700; }
.sv-meal-type-chip {
    font-size: .68rem; font-weight: 700; padding: 3px 9px; border-radius: 20px; flex-shrink: 0;
}
.sv-type-meal  { background: #dbeafe; color: #1d4ed8; }
.sv-type-snack { background: #fef3c7; color: #b45309; }

/* ── Remove meal button ── */
.rm-meal-btn {
    width: 26px; height: 26px; border-radius: 6px; border: none; cursor: pointer;
    background: #fee2e2; color: #dc2626; font-size: .7rem;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s, transform .1s; flex-shrink: 0;
}
.rm-meal-btn:hover { background: #fecaca; transform: scale(1.1); }

/* ── Empty states ── */
.sv-empty {
    text-align: center; padding: 28px 16px; color: #9ca3af; font-size: .83rem;
}
.sv-empty i { font-size: 1.4rem; display: block; margin-bottom: 8px; }

/* ── Alert ── */
.sv-alert {
    border-radius: 10px; padding: 12px 16px; font-size: .83rem; margin-bottom: 16px;
    display: flex; align-items: flex-start; gap: 10px;
}
.sv-alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.sv-alert-error   { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }

/* ── Add Meal Modal ── */
.am-modal-backdrop {
    display: none; position: fixed; inset: 0;
    background: rgba(0,0,0,.45); z-index: 1060;
    align-items: center; justify-content: center;
}
.am-modal-backdrop.open { display: flex; }
.am-modal {
    background: #fff; border-radius: 16px; width: 100%; max-width: 460px;
    box-shadow: 0 20px 60px rgba(0,0,0,.2); overflow: hidden;
    animation: amSlideIn .2s ease;
}
@keyframes amSlideIn {
    from { transform: translateY(-20px); opacity: 0; }
    to   { transform: translateY(0);     opacity: 1; }
}
.am-modal-header {
    background: linear-gradient(135deg,#16a34a,#15803d);
    padding: 18px 22px; display: flex; align-items: center; gap: 12px;
}
.am-modal-header-icon {
    width: 40px; height: 40px; border-radius: 10px;
    background: rgba(255,255,255,.2); display: flex; align-items: center;
    justify-content: center; font-size: 1rem; color: #fff; flex-shrink: 0;
}
.am-modal-title { font-size: 1rem; font-weight: 700; color: #fff; margin: 0; }
.am-modal-sub   { font-size: .78rem; color: rgba(255,255,255,.8); margin-top: 2px; }
.am-modal-body  { padding: 22px; display: flex; flex-direction: column; gap: 16px; }
.am-group label { font-size: .78rem; font-weight: 600; color: #374151; display: block; margin-bottom: 5px; }
.am-group label .req { color: #ef4444; }
.am-plan-note {
    padding: 10px 14px; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px;
    font-size: .82rem; color: #075985; display: flex; align-items: center; gap: 8px;
}
.am-day-block {
    border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 14px;
    display: flex; flex-direction: column; gap: 10px; background: #fafafa;
}
.am-day-title {
    font-size: .9rem; font-weight: 800; color: #1e293b; text-transform: capitalize;
    display: flex; align-items: center; gap: 8px;
}
.am-day-dot { width: 8px; height: 8px; border-radius: 50%; background: #3b82f6; flex-shrink: 0; }
.am-slot-heading {
    font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em;
    color: #1d4ed8; display: flex; align-items: center; gap: 6px; margin: 0;
}
.am-select {
    width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 9px;
    font-size: .87rem; color: #111827; background: #fff;
    transition: border-color .15s, box-shadow .15s; outline: none;
}
.am-select:focus { border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.12); }
/* Select2 (meal search) theming */
.select2-container--default .select2-selection--single {
    height: auto; border: 1px solid #d1d5db; border-radius: 9px;
    padding: 9px 12px; transition: border-color .15s, box-shadow .15s;
}
.select2-container--default.select2-container--open .select2-selection--single,
.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.12);
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 1.3; font-size: .87rem; color: #111827; padding: 0 24px 0 2px;
}
.select2-container--default .select2-selection--single .select2-selection__placeholder { color: #9ca3af; }
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 100%; top: 0; right: 8px; }
.select2-dropdown {
    border: 1px solid #d1d5db; border-radius: 9px; overflow: hidden;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
}
.select2-container--default .select2-search--dropdown {
    padding: 10px; border-bottom: 1px solid #f3f4f6;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
    padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px;
    font-size: .85rem; outline: none;
}
.select2-container--default .select2-search--dropdown .select2-search__field:focus {
    border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.12);
}
.select2-container--default .select2-results__option {
    padding: 9px 16px; font-size: .85rem; color: #374151;
}
.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background: #16a34a; color: #fff;
}
.select2-container--default .select2-results__option[aria-selected=true] {
    background: #f0fdf4; color: #15803d;
}
.select2-results__group { padding: 8px 16px; }

.am-type-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.am-type-opt {
    display: flex; align-items: center; gap: 8px; padding: 10px 14px;
    border: 1px solid #e5e7eb; border-radius: 9px; cursor: pointer;
    font-size: .84rem; font-weight: 600; color: #374151;
    transition: border-color .15s, background .15s;
}
.am-type-opt:has(input:checked) { border-color: #16a34a; background: #f0fdf4; color: #15803d; }
.am-type-opt input { accent-color: #16a34a; }
.mm-modal { max-width: 1100px; width: 95vw; display: flex; flex-direction: column; max-height: 92vh; }
.mm-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 22px 12px; border-bottom: 1px solid #f3f4f6; }
.mm-title { font-size: 1.1rem; font-weight: 700; color: #111827; }
.mm-sub { font-size: .78rem; color: #6b7280; margin-top: 3px; }
.mm-close { border: none; background: #f3f4f6; color: #374151; width: 32px; height: 32px; border-radius: 8px; font-size: 1.2rem; line-height: 1; cursor: pointer; }
.mm-close:hover { background: #e5e7eb; }
.mm-tabs { display: flex; gap: 8px; flex-wrap: wrap; padding: 12px 22px; border-bottom: 1px solid #f3f4f6; }
.mm-tab { border: 1px solid #e5e7eb; background: #fff; border-radius: 10px; padding: 7px 14px; font-size: .82rem; font-weight: 700; color: #111827; cursor: pointer; display: flex; flex-direction: column; align-items: flex-start; }
.mm-tab span { font-size: .7rem; font-weight: 500; color: #6b7280; }
.mm-tab.active { border-color: #16a34a; background: #f0fdf4; box-shadow: 0 0 0 2px #dcfce7; }
.mm-body { padding: 18px 22px; overflow-y: auto; flex: 1; background: #f9fafb; }
.mm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
.mm-day { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; gap: 8px; }
.mm-day-head { display: flex; align-items: center; gap: 8px; }
.mm-day-head b { font-size: .9rem; color: #111827; }
.mm-day-head span { font-size: .76rem; color: #6b7280; }
.mm-tag { margin-left: auto; font-style: normal; font-size: .66rem; font-weight: 700; padding: 2px 8px; border-radius: 20px; background: #f3f4f6; color: #6b7280; }
.mm-tag-off { background: #fee2e2; color: #dc2626; }
.mm-day-off { border-color: #fecaca; background: #fffafa; }
.mm-day-past { background: #fafafa; }
.mm-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #1d4ed8; margin-top: 2px; }
.mm-label-snack { color: #b45309; }
.mm-note { font-size: .8rem; color: #111827; }
.mm-readonly { font-size: .82rem; color: #374151; display: flex; flex-direction: column; gap: 4px; }
.mm-readonly small { color: #9ca3af; }
.mm-footer { align-items: center; }
.mm-footer-note { margin-right: auto; font-size: .76rem; color: #6b7280; }
.am-modal-footer {
    padding: 16px 22px; border-top: 1px solid #f3f4f6;
    display: flex; gap: 10px; justify-content: flex-end;
}
.am-btn-submit {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 20px; border-radius: 9px; border: none; cursor: pointer;
    font-size: .86rem; font-weight: 600; color: #fff;
    background: linear-gradient(135deg,#16a34a,#15803d); transition: opacity .15s;
}
.am-btn-submit:hover { opacity: .88; }
.am-btn-cancel {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 16px; border-radius: 9px; border: 1px solid #e5e7eb; cursor: pointer;
    font-size: .86rem; font-weight: 600; color: #6b7280; background: #fff;
    transition: background .15s;
}
.am-btn-cancel:hover { background: #f9fafb; }
</style>

<div class="sv-page">

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="sv-alert sv-alert-success mb-4">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="sv-alert sv-alert-error mb-4">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
        </div>
    @endif

    {{-- ── Header ── --}}
    <div class="sv-header">
        <div class="sv-header-left">
            <div class="sv-id-badge">#{{ $userSubcrption->id }}</div>
            <div>
                <div class="sv-header-title">{{ $userSubcrption->user->name ?? 'Unknown User' }}</div>
                <div class="sv-header-sub">{{ $userSubcrption->subcrption_plans->title ?? 'No Plan' }}</div>
            </div>
        </div>
        <div class="sv-header-actions">
            @if($isPaused)
                <button type="button" class="sv-btn sv-btn-resume" data-toggle="modal" data-target="#resumeModal">
                    <i class="fas fa-play"></i> Resume
                </button>
            @elseif($isActive)
                @can('user_subcrption_edit')
                <button type="button" class="sv-btn sv-btn-pause" data-toggle="modal" data-target="#pauseModal">
                    <i class="fas fa-pause"></i> Pause
                </button>
                @endcan
            @endif
            @can('user_subcrption_edit')
                <button type="button" class="sv-btn" style="background:#dcfce7;color:#15803d;" id="addMealBtn">
                    <i class="fas fa-utensils"></i> Manage Meals
                </button>
            @endcan
            <a href="{{ route('admin.user-subcrptions.index') }}" class="sv-btn sv-btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    {{-- ── Pause banner ── --}}
    @if($isPaused)
    <div class="sv-pause-banner">
        <i class="fas fa-pause-circle"></i>
        <div class="sv-pause-banner-body">
            <strong>Subscription is currently paused</strong>
            Paused on {{ $pausedAt ? $pausedAt->format('d M Y') : 'N/A' }}
            @if($pausedUntil) · Scheduled to resume {{ $pausedUntil->format('d M Y') }} @endif
            · {{ $userSubcrption->total_paused_days ?? 0 }} total paused days
        </div>
    </div>
    @endif

    {{-- ── Upcoming paused days (admin-picked, per-day) ── --}}
    @if($upcomingPausedDays->isNotEmpty())
    <div class="sv-card sv-paused-card">
        <div class="sv-paused-head">
            <b>Paused Days</b>
            <span>{{ $upcomingPausedDays->count() }} {{ \Illuminate\Support\Str::plural('day', $upcomingPausedDays->count()) }} · no delivery on these days, the plan's end date moves later</span>
        </div>
        <div class="sv-paused-list">
            @foreach($upcomingPausedDays as $pr)
                @php $pd = \Carbon\Carbon::parse($pr->pause_start_date); @endphp
                <div class="sv-paused-item">
                    <div class="sv-paused-date">
                        <span>{{ strtoupper($pd->format('M')) }}</span>
                        <b>{{ $pd->format('d') }}</b>
                    </div>
                    <div class="sv-paused-info">
                        <b>{{ $pd->format('l') }}</b>
                        <span>{{ $pd->format('d M Y') }} · {{ $pd->isToday() ? 'today' : ($pd->isTomorrow() ? 'tomorrow' : 'in ' . today()->diffInDays($pd) . ' days') }}</span>
                    </div>
                    @can('user_subcrption_edit')
                    <form action="{{ route('admin.user-subcrptions.resume-pause-day', [$userSubcrption->id, $pr->id]) }}" method="POST">
                        @csrf
                        <button type="submit" class="sv-paused-resume">Resume delivery</button>
                    </form>
                    @endcan
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Subscription details (name, plan, days are in the header / calendar) ── --}}
    @php
        $statusKey = $isPaused ? 'paused' : ($userSubcrption->status ?? 'inactive');
        $statusLabel = [
            'active'   => 'Active',
            'paused'   => 'Paused',
            'queued'   => 'Queued',
            'inactive' => 'Ended',
        ][$statusKey] ?? ucfirst($statusKey);
        $statusDetail = match ($statusKey) {
            'paused' => $pausedUntil ? 'Resumes ' . $pausedUntil->format('d M Y') : 'Paused by admin',
            'queued' => 'Starts ' . ($userSubcrption->start_date ?? '—') . ' after the current plan',
            'active' => 'Deliveries running',
            default  => 'No more deliveries',
        };
        $gateway = $userSubcrption->payment_gateway;
        $paidVia = [
            'cash'               => 'Cash on delivery',
            'hesabe_knet'        => 'KNET',
            'hesabe_credit_card' => 'Credit card',
            'hesabe_debit_card'  => 'Debit card',
            'hesabe'             => 'Card',
        ][$gateway] ?? ($gateway ? ucwords(str_replace('_', ' ', $gateway)) : null);
        $paymentDetail = $isPaid
            ? ($paidVia ? 'Paid via ' . $paidVia : 'Payment received')
            : ($gateway === 'cash' ? 'To be collected on delivery' : 'Awaiting payment');
    @endphp
    <div class="sv-card sv-details">
        <div class="sv-detail">
            <span>Status</span>
            <b style="color:{{ ['active' => '#15803d', 'paused' => '#b45309', 'queued' => '#1d4ed8'][$statusKey] ?? '#6b7280' }};">{{ $statusLabel }}</b>
            <small>{{ $statusDetail }}</small>
        </div>
        <div class="sv-detail">
            <span>Payment</span>
            <b style="color:{{ $isPaid ? '#15803d' : '#c2410c' }};">{{ ucfirst($userSubcrption->payment ?? 'pending') }}</b>
            <small>{{ $paymentDetail }}</small>
        </div>
        <div class="sv-detail">
            <span>Start Date</span>
            <b>{{ $userSubcrption->start_date ?? '—' }}</b>
        </div>
        <div class="sv-detail">
            <span>End Date</span>
            <b>{{ $userSubcrption->end_date ?? '—' }}</b>
        </div>
        @if($userSubcrption->original_end_date)
        <div class="sv-detail">
            <span>Original End</span>
            <b>{{ \Carbon\Carbon::parse($userSubcrption->original_end_date)->format('Y-m-d') }}</b>
        </div>
        @endif
        <div class="sv-detail">
            <span>Price</span>
            <b>{{ number_format($userSubcrption->price ?? 0, 3) }} KWD</b>
        </div>
        <div class="sv-detail">
            <span>Personalized</span>
            <b>{{ $userSubcrption->is_personalized ? 'Yes' : 'No' }}</b>
        </div>
        @if($userSubcrption->is_personalized)
        <div class="sv-detail">
            <span>Protein Target</span>
            <b>{{ $userSubcrption->protein ?? '—' }}</b>
        </div>
        <div class="sv-detail">
            <span>Carbs Target</span>
            <b>{{ $userSubcrption->carbs ?? '—' }}</b>
        </div>
        @endif
    </div>

    {{-- ── Delivery Calendar ── --}}
    @php
        $calLabels = [
            'delivered'    => 'Delivered',
            'today'        => 'Today',
            'upcoming'     => 'Upcoming',
            'pending'      => 'Not marked delivered',
            'not_recorded' => 'No delivery order',
            'paused'       => 'Paused',
        ];
        $calStart = $schedule['start']->copy()->startOfMonth();
        $calEnd   = $schedule['end']->copy()->endOfMonth();
    @endphp
    <div class="sv-section-title">Delivery Calendar</div>
    <div class="sv-card" style="margin-bottom:24px;">
        <div class="sv-cal-summary">
            <div class="sv-cal-stat"><b>{{ $schedule['total'] ?? '—' }}</b><span>Deliveries in plan</span></div>
            <div class="sv-cal-stat"><b>{{ $schedule['delivered'] }}</b><span>Delivered</span></div>
            <div class="sv-cal-stat"><b>{{ $schedule['total'] !== null ? max(0, $schedule['total'] - $schedule['delivered']) : '—' }}</b><span>Remaining</span></div>
            <div class="sv-cal-stat"><b>{{ $schedule['last_delivery'] ? \Carbon\Carbon::parse($schedule['last_delivery'])->format('D, d M Y') : '—' }}</b><span>Last delivery</span></div>
        </div>

        {{-- Plan dates: original vs. extended by pauses --}}
        <div class="sv-plan-dates">
            <div><span>Start date</span><b>{{ $schedule['start']->format('D, d M Y') }}</b></div>
            <div><span>Original end date</span><b>{{ $schedule['original_end'] ? $schedule['original_end']->format('D, d M Y') : '—' }}</b></div>
            <div><span>Paused delivery days</span><b>{{ $schedule['paused_days'] }} {{ \Illuminate\Support\Str::plural('day', $schedule['paused_days']) }}</b></div>
            <div><span>{{ $schedule['paused_days'] ? 'Extended end date' : 'End date' }}</span><b>{{ $schedule['end']->format('D, d M Y') }}</b></div>
            <div><span>Off days (no delivery)</span><b>{{ $schedule['off_days'] ? collect($schedule['off_days'])->map(fn ($d) => ucfirst(substr($d, 0, 3)))->implode(', ') : 'None' }}</b></div>
        </div>
        @if($schedule['paused_days'])
            <div class="sv-plan-note">
                {{ $schedule['paused_days'] }} paused delivery {{ \Illuminate\Support\Str::plural('day', $schedule['paused_days']) }} moved to the end of the plan
                — off days are skipped, so the customer still gets all {{ $schedule['total'] }} deliveries.
            </div>
        @endif

        @if($schedule['total'] !== null && $schedule['planned'] < $schedule['total'])
            <div class="sv-alert" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:.82rem;">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Only {{ $schedule['planned'] }} of {{ $schedule['total'] }} deliveries fit before the end date
                ({{ $schedule['end']->format('d M Y') }})@if($schedule['expected_end'] && ! $schedule['expected_end']->isSameDay($schedule['end'])) — it should end on
                <b>{{ $schedule['expected_end']->format('D, d M Y') }}</b>.
                <form method="POST" action="{{ route('admin.user-subcrptions.sync-end-date', $userSubcrption->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" style="border:0;background:#c2410c;color:#fff;border-radius:6px;padding:3px 10px;font-size:.78rem;font-weight:600;margin-left:6px;">Fix end date</button>
                </form>
                @else — check the end date or paused days.@endif
            </div>
        @endif

        <div class="sv-cal-legend">
            @foreach($calLabels as $k => $label)
                <span><i class="lg-{{ $k }}"></i>{{ $label }}</span>
            @endforeach
            <span><i class="lg-off"></i>Off day</span>
        </div>

        @if(empty($schedule['weekdays']))
            <div class="sv-empty" style="padding:20px;">No delivery days selected for this subscription.</div>
        @else
        <div class="sv-cal-months">
            @for($m = $calStart->copy(); $m->lte($calEnd); $m->addMonth())
                <div class="sv-cal-month">
                    <h6>{{ $m->format('F Y') }}</h6>
                    <div class="sv-cal-grid">
                        @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $wd)
                            <div class="sv-cal-head">{{ $wd }}</div>
                        @endforeach
                        @for($i = 0; $i < $m->copy()->startOfMonth()->dayOfWeek; $i++)
                            <div></div>
                        @endfor
                        @for($d = $m->copy()->startOfMonth(); $d->lte($m->copy()->endOfMonth()); $d->addDay())
                            @php
                                $key    = $d->toDateString();
                                $info   = $schedule['dates'][$key] ?? null;
                                $inPlan = $d->between($schedule['start'], $schedule['end']);
                                if ($info && $info['type'] === 'paused') {
                                    $cls = 'cal-paused'; $tip = 'Paused';
                                } elseif ($info) {
                                    $cls = 'cal-' . $info['status'];
                                    $tip = 'Delivery #' . $info['number'] . ' — ' . $calLabels[$info['status']];
                                } elseif ($inPlan) {
                                    $cls = 'cal-off'; $tip = 'Off day';
                                } else {
                                    $cls = ''; $tip = '';
                                }
                            @endphp
                            <div class="sv-cal-cell {{ $cls }}" @if($tip) title="{{ $d->format('D, d M Y') }} — {{ $tip }}" @endif>
                                {{ $d->day }}
                                @if($info && $info['type'] === 'delivery')
                                    <small>#{{ $info['number'] }}</small>
                                @elseif($cls === 'cal-off')
                                    <small>Off</small>
                                @elseif($cls === 'cal-paused')
                                    <small>Paused</small>
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>
            @endfor
        </div>
        @endif
    </div>

    {{-- ── Weekly Plan (as the customer set it in the app) ── --}}
    @if($weeklyPlan->isNotEmpty())
    @php
        $templateDays = $subscriptionDays->pluck('day')->map(fn ($d) => strtolower($d))->all();
        $activeWeek   = optional($weeklyPlan->first(fn ($wp) => $wp['week']->end_date->gte(today())) ?? $weeklyPlan->last())['week']->week_number;
    @endphp
    <div class="sv-section-title">Weekly Plan <span style="text-transform:none;letter-spacing:0;">— moved days &amp; meal changes made by the customer</span></div>

    <div class="sv-week-tabs">
        @foreach($weeklyPlan as $wp)
            @php $w = $wp['week']; @endphp
            <button type="button" class="sv-week-tab {{ $w->week_number === $activeWeek ? 'active' : '' }}" data-week="{{ $w->week_number }}">
                <b>Week {{ $w->week_number }}</b>
                <span>{{ $w->start_date->format('d M') }} – {{ $w->end_date->format('d M') }}</span>
                @if($w->plan_mode === 'custom')
                    <em class="sv-week-badge sv-wb-custom">Customised</em>
                @endif
            </button>
        @endforeach
    </div>

    @foreach($weeklyPlan as $wp)
        @php $w = $wp['week']; @endphp
        <div class="sv-week-panel" data-week="{{ $w->week_number }}" @if($w->week_number !== $activeWeek) style="display:none;" @endif>
            <div class="sv-week-meta">
                @if($w->plan_mode === 'custom')
                    <span class="sv-chip sv-chip-blue"><i class="fas fa-pen"></i> Customised by customer</span>
                @elseif($w->week_number === 1)
                    <span class="sv-chip sv-chip-gray"><i class="fas fa-clipboard-list"></i> Original plan</span>
                @else
                    <span class="sv-chip sv-chip-gray"><i class="fas fa-redo"></i> Repeats week {{ $w->week_number - 1 }}</span>
                @endif
                @if($w->week_number > 1)
                    @if($w->is_confirmed)
                        <span class="sv-chip sv-chip-green"><i class="fas fa-check"></i> Confirmed {{ $w->confirmed_at?->format('d M, h:i A') }}</span>
                    @else
                        <span class="sv-chip sv-chip-yellow"><i class="fas fa-hourglass-half"></i> Customer hasn't answered</span>
                    @endif
                @endif
                @if($w->locked_at)
                    <span class="sv-chip sv-chip-gray"><i class="fas fa-lock"></i> Locked for kitchen</span>
                @endif
            </div>

            <div class="sv-days-grid">
                @foreach($wp['days'] as $d)
                    @php
                        $moved     = $d['is_delivery'] && ! in_array($d['day'], $templateDays, true);
                        $dayMeals  = $d['meals']->where('type', 'is meal');
                        $daySnacks = $d['meals']->where('type', 'is snack');
                    @endphp
                    <div class="sv-day-card {{ $d['is_delivery'] ? '' : 'sv-day-off' }}">
                        <div class="sv-day-header">
                            <div class="sv-day-dot" @unless($d['is_delivery']) style="background:#dc2626;" @endunless></div>
                            <span class="sv-day-name">{{ ucfirst($d['day']) }}</span>
                            <span style="font-size:.74rem;color:#6b7280;">{{ $d['date']->format('d M') }}</span>
                            @if($moved)
                                <span class="sv-week-badge sv-wb-moved" title="Not one of the original delivery days">Moved</span>
                            @endif
                            <span class="sv-day-count">
                                @if($d['is_delivery'])
                                    {{ $dayMeals->count() }} meal{{ $dayMeals->count() != 1 ? 's' : '' }} · {{ $daySnacks->count() }} snack{{ $daySnacks->count() != 1 ? 's' : '' }}
                                @else
                                    <span style="color:#dc2626;font-weight:700;">Off day</span>
                                @endif
                            </span>
                        </div>
                        <div class="sv-day-body">
                            @if(! $d['is_delivery'])
                                <div style="font-size:.8rem;color:#111827;padding:4px 0;">The customer has no delivery on this day.</div>
                            @else
                                @forelse($d['meals'] as $sm)
                                    <div class="sv-meal-row">
                                        @if($sm->meal && $sm->meal->getFirstMedia('image'))
                                            <img src="{{ $sm->meal->getFirstMediaUrl('image', 'thumb') }}" alt="" class="sv-meal-thumb">
                                        @else
                                            <div class="sv-meal-thumb-placeholder"><i class="fas fa-utensils"></i></div>
                                        @endif
                                        <div class="sv-meal-info">
                                            <div class="sv-meal-title">{{ $sm->meal->title ?? 'Unknown Meal' }}</div>
                                            <div class="sv-meal-macros">
                                                @if($sm->meal?->calories)
                                                    <span class="sv-macro"><i class="fas fa-fire"></i> {{ $sm->meal->calories }} cal</span>
                                                @endif
                                                @if($sm->meal?->protein_g)
                                                    <span class="sv-macro"><i class="fas fa-dumbbell"></i> {{ $sm->meal->protein_g }}g</span>
                                                @endif
                                                @if($sm->meal?->carbs_g)
                                                    <span class="sv-macro"><i class="fas fa-bread-slice"></i> {{ $sm->meal->carbs_g }}g</span>
                                                @endif
                                                @if($sm->meal?->fat_g)
                                                    <span class="sv-macro"><i class="fas fa-tint"></i> {{ $sm->meal->fat_g }}g</span>
                                                @endif
                                            </div>
                                            @if($sm->selectedIngredients->isNotEmpty())
                                                <div class="sv-meal-extras">
                                                    @foreach($sm->selectedIngredients->groupBy('meal_extra_id') as $extraIngredients)
                                                        <span class="sv-extra-chip">
                                                            <i class="fas fa-plus-circle"></i>
                                                            <strong>{{ $extraIngredients->first()->mealExtra?->name ?? 'Extra' }}:</strong>
                                                            {{ $extraIngredients->pluck('name')->implode(', ') }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                        <span class="sv-meal-type-chip {{ $sm->type === 'is meal' ? 'sv-type-meal' : 'sv-type-snack' }}">
                                            {{ $sm->type === 'is meal' ? 'Meal' : 'Snack' }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="sv-empty">
                                        <i class="fas fa-utensils"></i>
                                        No meals assigned
                                    </div>
                                @endforelse
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <script>
        document.querySelectorAll('.sv-week-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                var week = tab.getAttribute('data-week');
                document.querySelectorAll('.sv-week-tab').forEach(function (t) { t.classList.toggle('active', t === tab); });
                document.querySelectorAll('.sv-week-panel').forEach(function (p) {
                    p.style.display = p.getAttribute('data-week') === week ? '' : 'none';
                });
            });
        });
    </script>
    @endif

</div>

{{-- ── Pause Modal ── --}}
@can('user_subcrption_edit')
@if($isActive)
<div class="modal fade" id="pauseModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered pd-dialog" role="document">
        <div class="modal-content pd-modal">
            <div class="pd-header">
                <div>
                    <div class="pd-title">Pause a Day</div>
                    <div class="pd-sub">Upcoming delivery days of this plan. Pick one — there's no delivery that day and the plan's end date moves one delivery later.</div>
                </div>
                <button type="button" class="mm-close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <form action="{{ route('admin.user-subcrptions.pause', $userSubcrption->id) }}" method="POST" id="pdForm">
                @csrf
                <div class="pd-body">
                    @if(count($availableDaysToPause))
                        <div class="pd-grid">
                            @foreach($availableDaysToPause as $d)
                                @php $dt = \Carbon\Carbon::parse($d['date']); @endphp
                                <label class="pd-day">
                                    <input type="radio" name="pause_date" value="{{ $d['date'] }}" required>
                                    <span class="pd-day-box">
                                        <span class="pd-day-name">{{ $dt->format('D') }}</span>
                                        <span class="pd-day-num">{{ $dt->format('d') }}</span>
                                        <span class="pd-day-month">{{ $dt->format('M') }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="pd-empty">No upcoming delivery days available to pause.</div>
                    @endif
                </div>
                <div class="pd-footer">
                    <span class="pd-chosen" id="pdChosen">No day selected</span>
                    <button type="button" class="am-btn-cancel" data-dismiss="modal">Cancel</button>
                    @if(count($availableDaysToPause))
                        <button type="submit" class="pd-btn-pause" id="pdSubmit" disabled>Pause day</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.querySelectorAll('#pdForm input[name="pause_date"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var d = new Date(radio.value + 'T00:00:00');
            document.getElementById('pdChosen').textContent = 'Selected: ' + d.toLocaleDateString('en-GB', { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric' });
            document.getElementById('pdSubmit').disabled = false;
        });
    });
</script>
@endif
@endcan

{{-- ── Resume Modal ── --}}
@if($isPaused)
<div class="modal fade" id="resumeModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius:14px; border:none; box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header" style="border-bottom:1px solid #f3f4f6; padding:18px 22px;">
                <h5 class="modal-title" style="font-weight:700; color:#111827;">
                    <i class="fas fa-play-circle text-success mr-2"></i> Resume Subscription
                </h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form action="{{ route('admin.user-subcrptions.resume', $userSubcrption->id) }}" method="POST">
                @csrf
                <div class="modal-body" style="padding:20px 22px;">
                    <div class="sv-pause-banner" style="margin-bottom:14px;">
                        <i class="fas fa-info-circle"></i>
                        <div class="sv-pause-banner-body">
                            <strong>Current pause details</strong>
                            Paused: {{ $pausedAt ? $pausedAt->format('d M Y') : 'N/A' }} ·
                            Until: {{ $pausedUntil ? $pausedUntil->format('d M Y') : 'N/A' }} ·
                            {{ $userSubcrption->total_paused_days ?? 0 }} days total
                        </div>
                    </div>
                    @if($isEarlyResume)
                        <div class="sv-alert" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;border-radius:10px;padding:10px 14px;margin-bottom:12px;font-size:.82rem;">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <strong>Early resume:</strong> End date will be adjusted for the actual days paused.
                        </div>
                    @endif
                    <div class="form-group mb-0">
                        <label style="font-size:.82rem; font-weight:600; color:#374151;">Notes (optional)</label>
                        <textarea class="form-control" name="notes" rows="2" maxlength="1000" placeholder="Reason for resuming early, etc."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #f3f4f6; padding:14px 22px;">
                    <button type="button" class="sv-btn sv-btn-back" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="sv-btn sv-btn-resume"><i class="fas fa-play"></i> Resume Subscription</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- ── Manage Meals Modal (week by week) ── --}}
@php
    $mealSlots  = $mealLimit  ?: 1;
    $snackSlots = $snackLimit ?: 0;
    $incParts = [];
    if ($mealLimit)  { $incParts[] = $mealLimit  . ' meal'  . ($mealLimit  > 1 ? 's' : ''); }
    if ($snackLimit) { $incParts[] = $snackLimit . ' snack' . ($snackLimit > 1 ? 's' : ''); }
    $includesText = count($incParts) ? implode(' + ', $incParts) . ' per delivery day' : 'meals and snacks';
    $mmActiveWeek = optional($weeklyPlan->first(fn ($wp) => $wp['week']->end_date->gte(today())) ?? $weeklyPlan->last())['week']?->week_number;
@endphp
<div class="am-modal-backdrop" id="addMealBackdrop">
    <div class="am-modal mm-modal">
        <div class="mm-header">
            <div>
                <div class="mm-title">Manage Meals</div>
                <div class="mm-sub">{{ $includesText }} · past days and off days can't be changed</div>
            </div>
            <button type="button" class="mm-close" id="amCloseBtn" aria-label="Close">&times;</button>
        </div>

        <div class="mm-tabs">
            @foreach($weeklyPlan as $wp)
                @php $w = $wp['week']; @endphp
                <button type="button" class="mm-tab {{ $w->week_number === $mmActiveWeek ? 'active' : '' }}" data-week="{{ $w->week_number }}">
                    Week {{ $w->week_number }}
                    <span>{{ $w->start_date->format('d M') }} – {{ $w->end_date->format('d M') }}</span>
                </button>
            @endforeach
        </div>

        <div class="mm-body">
            @foreach($weeklyPlan as $wp)
                @php $w = $wp['week']; @endphp
                <form method="POST" action="{{ route('admin.user-subcrptions.week-meals', [$userSubcrption->id, $w->week_number]) }}"
                      class="mm-week" data-week="{{ $w->week_number }}" @if($w->week_number !== $mmActiveWeek) style="display:none;" @endif>
                    @csrf
                    <div class="mm-grid">
                        @foreach($wp['days'] as $d)
                            @php
                                $dateKey   = $d['date']->toDateString();
                                $isPast    = $d['date']->lt(today());
                                $dayMeals  = $d['meals']->where('type', 'is meal')->pluck('meal_id')->values()->all();
                                $daySnacks = $d['meals']->where('type', 'is snack')->pluck('meal_id')->values()->all();
                            @endphp
                            <div class="mm-day {{ ! $d['is_delivery'] ? 'mm-day-off' : ($isPast ? 'mm-day-past' : '') }}">
                                <div class="mm-day-head">
                                    <b>{{ ucfirst($d['day']) }}</b>
                                    <span>{{ $d['date']->format('d M') }}</span>
                                    @if(! $d['is_delivery'])
                                        <em class="mm-tag mm-tag-off">Off day</em>
                                    @elseif($isPast)
                                        <em class="mm-tag">Delivered</em>
                                    @endif
                                </div>

                                @if(! $d['is_delivery'])
                                    <div class="mm-note">No delivery on this day.</div>
                                @elseif($isPast)
                                    <div class="mm-readonly">
                                        @forelse($d['meals'] as $sm)
                                            <div>{{ $sm->meal->title ?? 'Unknown' }} <small>{{ $sm->type === 'is snack' ? 'Snack' : 'Meal' }}</small></div>
                                        @empty
                                            <div class="mm-note">No meals.</div>
                                        @endforelse
                                    </div>
                                @else
                                    <div class="mm-label">Meals</div>
                                    @for($i = 0; $i < max($mealSlots, count($dayMeals)); $i++)
                                        <select name="meals[{{ $dateKey }}][]" class="am-select select2-meal">
                                            <option value="">— Meal {{ $i + 1 }} —</option>
                                            @foreach($mainMeals as $id => $title)
                                                <option value="{{ $id }}" {{ ($dayMeals[$i] ?? null) == $id ? 'selected' : '' }}>{{ $title }}</option>
                                            @endforeach
                                        </select>
                                    @endfor
                                    @if(max($snackSlots, count($daySnacks)) > 0)
                                        <div class="mm-label mm-label-snack">Snacks</div>
                                        @for($i = 0; $i < max($snackSlots, count($daySnacks)); $i++)
                                            <select name="snacks[{{ $dateKey }}][]" class="am-select select2-meal">
                                                <option value="">— Snack {{ $i + 1 }} —</option>
                                                @foreach($snackMeals as $id => $title)
                                                    <option value="{{ $id }}" {{ ($daySnacks[$i] ?? null) == $id ? 'selected' : '' }}>{{ $title }}</option>
                                                @endforeach
                                            </select>
                                        @endfor
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                </form>
            @endforeach
        </div>

        <div class="am-modal-footer mm-footer">
            <span class="mm-footer-note">Weeks after this one that repeat will follow these changes.</span>
            <button type="button" class="am-btn-cancel" id="amCancelBtn">Cancel</button>
            <button type="button" class="am-btn-submit" id="mmSaveBtn">Save Week <span id="mmSaveWeek">{{ $mmActiveWeek }}</span></button>
        </div>
    </div>
</div>

@section('scripts')
<script>
// Remove meal confirmation
document.querySelectorAll('.swal-rm-meal').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var name = this.dataset.name || 'this meal';
        var form = this.closest('.rm-meal-form');
        Swal.fire({
            title: 'Remove meal?',
            html: 'Remove <strong>' + name + '</strong> from this day?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, remove it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
        }).then(function (result) {
            if (result.isConfirmed) form.submit();
        });
    });
});

var backdrop = document.getElementById('addMealBackdrop');

document.getElementById('addMealBtn').addEventListener('click', function () {
    backdrop.classList.add('open');
});

// Opened from the list's "Manage meals" action
if (new URLSearchParams(window.location.search).get('manage') === 'meals') {
    backdrop.classList.add('open');
}

document.getElementById('amCancelBtn').addEventListener('click', function () {
    backdrop.classList.remove('open');
});
document.getElementById('amCloseBtn').addEventListener('click', function () {
    backdrop.classList.remove('open');
});

// Week tabs inside Manage Meals
document.querySelectorAll('.mm-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
        var week = tab.getAttribute('data-week');
        document.querySelectorAll('.mm-tab').forEach(function (t) { t.classList.toggle('active', t === tab); });
        document.querySelectorAll('.mm-week').forEach(function (f) {
            f.style.display = f.getAttribute('data-week') === week ? '' : 'none';
        });
        document.getElementById('mmSaveWeek').textContent = week;
    });
});
document.getElementById('mmSaveBtn').addEventListener('click', function () {
    var week = document.getElementById('mmSaveWeek').textContent.trim();
    var form = document.querySelector('.mm-week[data-week="' + week + '"]');
    if (form) form.submit();
});

backdrop.addEventListener('click', function (e) {
    if (e.target === backdrop) backdrop.classList.remove('open');
});

$(document).ready(function () {
    $('.select2-meal').select2({
        dropdownParent: $('#addMealBackdrop'),
        placeholder: 'Search meal...',
        allowClear: true,
        width: '100%',
    });
});
</script>
@endsection

@endsection
