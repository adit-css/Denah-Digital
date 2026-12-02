@extends('layouts.app')

@section('title', 'Editor Denah Digital - ' . $map->name)
@section('body-class', 'digital-editor-body')
@section('main-class', 'digital-editor-main')
@section('hide-footer', 'true')

@section('content')
<style>
        .digital-room-element {
            cursor: move;
            transition: filter .15s ease;
        }

        .digital-room-element:hover {
            filter: drop-shadow(0 2px 5px rgba(15, 23, 42, .16));
        }

        .digital-room-element.selected {
            filter: drop-shadow(0 0 6px rgba(37, 99, 235, .45));
        }

        .bulk-map-selected {
            filter: drop-shadow(0 0 6px rgba(245, 158, 11, .95)) !important;
            stroke: #f59e0b !important;
        }

        /* Door hanya disorot pada simbol garisnya, bukan sebagai blok/kotak. */
        .map-door-symbol.bulk-map-selected {
            fill: none !important;
            stroke: none !important;
            filter: drop-shadow(0 0 3px rgba(245, 158, 11, .85)) !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-gap {
            stroke: #f59e0b !important;
            stroke-width: 10 !important;
            fill: none !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-leaf,
        .map-door-symbol.bulk-map-selected .map-door-arc {
            stroke: #f59e0b !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-handle {
            fill: #f59e0b !important;
            stroke: #fff !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-hitarea {
            stroke: transparent !important;
            fill: none !important;
        }
        /* Area transparan yang lebar membuat klik pintu lebih mudah dan
           mencegah klik jatuh ke Room biru yang berada tepat di bawahnya. */
        .map-door-hitarea {
            stroke: transparent;
            stroke-width: 18;
            stroke-linecap: round;
            fill: none;
            pointer-events: stroke;
        }
        .bulk-map-toolbar {
            position: absolute; top: 0; left: 0; z-index: 30;
            transform: translate(-50%, -115%);
            display: flex; align-items: center; gap: 6px; padding: 5px;
            border: 1px solid #e2e8f0; border-radius: 11px;
            background: rgba(255,255,255,.97);
            box-shadow: 0 4px 14px rgba(15,23,42,.18);
        }
        .bulk-map-toolbar.hidden { display: none !important; }
        .bulk-map-toolbar button {
            display: inline-flex; align-items: center; justify-content: center;
            width: 34px; height: 34px; border: 1px solid #fecaca;
            border-radius: 8px; color: #dc2626; background: #fef2f2; cursor: pointer;
        }
        .bulk-map-toolbar button[data-bulk-action="clear"] {
            color: #475569; border-color: #cbd5e1; background: #f1f5f9;
        }
        .bulk-map-toolbar button[data-bulk-action="duplicate"] {
            color: #1d4ed8; border-color: #bfdbfe; background: #eff6ff;
        }
        .bulk-map-toolbar button[data-bulk-action="duplicate"][hidden] { display: none !important; }
        .bulk-map-toolbar button:disabled { opacity: .55; cursor: wait; }
        .saved-opening {
            fill: none; stroke: #159957; stroke-width: 5;
            stroke-linecap: round; vector-effect: non-scaling-stroke;
            cursor: pointer; pointer-events: stroke;
        }
        .map-door-symbol { cursor: pointer; pointer-events: visiblePainted; }
        #digital-map-container.digital-editor-mode .bulk-map-selectable:not(.map-door-symbol) { cursor: grab; }
        #digital-map-container.digital-editor-mode .bulk-map-selectable:active { cursor: grabbing; }
        #digital-map-container:not(.digital-editor-mode) .bulk-map-selectable { cursor: default !important; }
        .opening-editor-panel { border:1px solid #dbe4ef; border-radius:12px; background:#fff; padding:10px 12px; }
        .opening-editor-panel.is-active { border-color:#93c5fd; background:#f8fbff; box-shadow:0 0 0 2px rgba(59,130,246,.08); }
        .opening-editor-toggle { border:1px solid #cbd5e1; border-radius:9px; padding:7px 12px; background:#f8fafc; color:#334155; font-size:12px; font-weight:800; }
        .opening-editor-toggle.is-active { border-color:#1d4ed8; background:#1d4ed8; color:#fff; }
        .opening-editor-side-button { border:1px solid #cbd5e1; border-radius:8px; padding:5px 9px; background:#fff; color:#334155; font-size:11px; font-weight:750; }
        .opening-editor-side-button:hover { border-color:#2563eb; color:#1d4ed8; background:#eff6ff; }
        .map-door-symbol.opening-editor-selected { filter:drop-shadow(0 0 3px rgba(255,255,255,.95)) drop-shadow(0 0 4px rgba(15,23,42,.55)); }
        .map-door-symbol.opening-editor-selected .map-door-gap { stroke:#111827 !important; stroke-width:var(--door-selected-width, 8) !important; }
        .opening-editor-move-handle { display:none; fill:#fff; stroke:#111827; stroke-width:1.6; pointer-events:none; }
        .map-door-symbol.opening-editor-selected .opening-editor-move-handle { display:inline; }
        #digital-map-container.opening-edit-mode .map-door-symbol[data-bulk-type="opening"] { cursor:grab; }
        #digital-map-container.opening-edit-mode .map-door-symbol[data-bulk-type="opening"]:active { cursor:grabbing; }
        .map-door-gap { stroke: #fff; stroke-width: var(--door-gap-width, 5.5); stroke-linecap: butt; fill: none; pointer-events: stroke; }
        .map-door-leaf { stroke: #8b5a2b; stroke-width: var(--door-leaf-width, 2.5); stroke-linecap: square; fill: none; pointer-events: stroke; filter: drop-shadow(0 0 .45px rgba(60,35,12,.45)); }
        .map-door-symbol.is-opening .map-door-leaf,
        .map-door-symbol.is-opening .map-door-arc { stroke: #159957; }
        .map-door-symbol.is-opening .map-door-handle { fill: #159957; }
        .map-door-arc { fill: none; stroke: #b7793f; stroke-width: var(--door-arc-width, 1.45); stroke-dasharray: 2.5 2; opacity: .98; pointer-events: stroke; }
        .map-door-handle { fill: #a66a32; stroke: #fff7ed; stroke-width: .8; pointer-events: all; }
        .gate-rotate-handle { fill: #fff; stroke: #2563eb; stroke-width: 1.3; opacity: 0; pointer-events: none; cursor: grab; }
        #digital-map-container.digital-editor-mode .map-door-symbol[data-rotatable="1"]:hover .gate-rotate-handle,
        #digital-map-container.digital-editor-mode .map-door-symbol[data-rotatable="1"].bulk-map-selected .gate-rotate-handle { opacity: 1; pointer-events: all; }
        #digital-map-container:not(.digital-editor-mode) .gate-rotate-handle,
        #digital-map-container.is-tool-active .gate-rotate-handle { opacity: 0 !important; pointer-events: none !important; }
        .digital-zoom-controls {
            position: static; z-index: 2; margin: 10px 0 0 auto;
            display: flex; width: max-content; align-items: center; gap: 2px; padding: 4px;
            border: 1px solid #d8e2ef; border-radius: 13px;
            background: rgba(255,255,255,.98);
            box-shadow: 0 3px 10px rgba(24,45,78,.09);
            pointer-events: auto;
        }
        .digital-zoom-controls button {
            min-width: 36px; height: 34px; display: grid; place-items: center;
            padding: 0 9px; border: 0; border-radius: 8px;
            color: #3b4d66; background: transparent; font-size: 19px;
            font-weight: 750; cursor: pointer;
        }
        .digital-zoom-controls button:hover { color: #1d4ed8; background: #edf4ff; }
        .digital-zoom-controls span {
            min-width: 52px; padding: 0 7px; border-inline: 1px solid #e5eaf2;
            text-align: center; color: #43536b; font-size: 10px; font-weight: 850;
        }

        .resize-handle { cursor: nwse-resize; }
        .digital-shape-transform-handle { display:none; vector-effect:non-scaling-stroke; }
        .digital-shape-transform-connector { display:none; stroke:#0f766e; stroke-width:1.6; stroke-dasharray:3 2; pointer-events:none; }
        #digital-map-container.digital-editor-mode .saved-digital-corridor.bulk-map-selected .digital-shape-transform-handle,
        #digital-map-container.digital-editor-mode .saved-digital-stairs.bulk-map-selected .digital-shape-transform-handle { display:inline; pointer-events:all; }
        #digital-map-container.digital-editor-mode .saved-digital-corridor.bulk-map-selected .digital-shape-transform-connector,
        #digital-map-container.digital-editor-mode .saved-digital-stairs.bulk-map-selected .digital-shape-transform-connector { display:inline; }
        .digital-shape-resize-handle { cursor:nwse-resize; fill:#2563eb; stroke:#fff; stroke-width:2; }
        .digital-shape-rotate-handle { cursor:grab; fill:#fff; stroke:#0f766e; stroke-width:2; }
        .digital-shape-rotate-handle:active { cursor:grabbing; }
        .digital-designable-element { cursor: pointer; }
        .digital-designable-element.selected > .digital-room-base-rect,
        .digital-designable-element.selected > .design-outline { stroke: #f59e0b !important; stroke-width: 3 !important; }
        .bulk-map-toolbar { max-width: calc(100% - 24px); }
        .digital-map-label {
            fill: #10243b !important;
            font-family: Arial, sans-serif !important;
            font-weight: 600 !important;
            paint-order: stroke fill !important;
            stroke: rgba(255,255,255,.82) !important;
            stroke-width: .65px !important;
            stroke-linejoin: round !important;
            filter: none !important;
            pointer-events: none;
        }
        /* Multi-select harus tampak jelas pada seluruh geometri yang dipilih,
           termasuk Room lama yang kotak normalnya transparan. */
        .design-target-selected > rect,
        .design-target-selected > .digital-room-base-rect,
        .design-target-selected > .design-outline,
        .legacy-room-mirror-anchor,
        .legacy-room-mirror-anchor > * { pointer-events:none !important; }
        .legacy-room-mirror-anchor > rect { fill:transparent !important; fill-opacity:0 !important; stroke:transparent !important; stroke-width:0 !important; }
        .legacy-room.design-target-selected > rect,
        .saved-digital-room.design-target-selected > rect,
        .saved-digital-facility.design-target-selected > rect {
            stroke:#f97316 !important;
            stroke-width:5px !important;
            stroke-dasharray:6 2 !important;
            filter:drop-shadow(0 0 4px rgba(249,115,22,.55)) !important;
        }
        .design-selection-index { pointer-events:none !important; }
        .design-selection-index circle { fill:#f97316; stroke:#fff; stroke-width:2.2; filter:drop-shadow(0 1px 2px rgba(15,23,42,.4)); }
        .design-selection-index text { fill:#fff; font:800 10px Arial,sans-serif; text-anchor:middle; dominant-baseline:central; stroke:none; }
        .design-target-selected > .digital-room-design-art { opacity:1 !important; }
        .digital-design-option.hidden { display:none !important; }
        .digital-design-option.is-applied { border-color:#2563eb; background:#eff6ff; box-shadow:0 0 0 2px rgba(37,99,235,.12); }
        .saved-digital-room > text,
        .legacy-room > text,
        .saved-digital-facility > text {
            fill: #10243b !important;
            paint-order: stroke fill;
            stroke: rgba(255,255,255,.82);
            stroke-width: .65px;
            stroke-linejoin: round;
            filter: none;
        }
        .digital-room-design-art { opacity: 1 !important; filter: saturate(1.58) contrast(1.12) brightness(1.04); mix-blend-mode: normal; }
        .digital-design-option .digital-room-design-art { opacity: 1 !important; filter: saturate(1.4) contrast(1.08); }
        .digital-door-secondary-leaf, .digital-door-secondary-arc,
        .digital-door-extra, .digital-door-sliding-a, .digital-door-sliding-b { display: none; }
        .digital-door-wood-icon { display:none; pointer-events:none; }
        .digital-door-wood-icon .door-wood-body { fill:#b7793f; stroke:#70451f; stroke-width:1.35; }
        .digital-door-wood-icon .door-wood-inset { fill:#d39a5c; stroke:#8b572d; stroke-width:.7; }
        .digital-door-wood-icon .door-wood-knob { fill:#f8d58a; stroke:#70451f; stroke-width:.55; }
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .digital-door-wood-icon { display:inline; }
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-gap,
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-arc,
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-leaf,
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-handle { display:none; }
        .map-door-symbol[data-door-design="double"] .digital-door-secondary-leaf,
        .map-door-symbol[data-door-design="double"] .digital-door-secondary-arc,
        .map-door-symbol[data-door-design="gate"] .digital-door-secondary-leaf,
        .map-door-symbol[data-door-design="gate"] .digital-door-secondary-arc { display: inline; }
        .map-door-symbol[data-door-design="sliding"] .map-door-arc,
        .map-door-symbol[data-door-design="sliding"] .map-door-leaf,
        .map-door-symbol[data-door-design="sliding"] .map-door-handle { display: none; }
        .map-door-symbol[data-door-design="sliding"] .digital-door-sliding-a,
        .map-door-symbol[data-door-design="sliding"] .digital-door-sliding-b { display: inline; }
        .map-door-symbol[data-door-design="folding"] .map-door-arc,
        .map-door-symbol[data-door-design="folding"] .map-door-leaf,
        .map-door-symbol[data-door-design="folding"] .map-door-handle { display: none; }
        .map-door-symbol[data-door-design="folding"] .digital-door-extra { display: inline; }
        .map-door-symbol[data-door-design="glass"] .map-door-leaf { stroke: #0ea5e9; stroke-width: 2.6; }
        .map-door-symbol[data-door-design="glass"] .map-door-arc { stroke: #38bdf8; stroke-dasharray: 1 2; }
        .map-door-symbol[data-door-design="shutter"] .map-door-arc,
        .map-door-symbol[data-door-design="shutter"] .map-door-leaf,
        .map-door-symbol[data-door-design="shutter"] .map-door-handle { display: none; }
        .map-door-symbol[data-door-design="shutter"] .digital-door-extra { display: inline; stroke: #64748b; stroke-width: 2.2; stroke-dasharray: 2 1; }
        .map-door-custom-art { pointer-events: none; }
        .map-door-symbol.has-custom-door-art .map-door-gap,
        .map-door-symbol.has-custom-door-art .map-door-arc,
        .map-door-symbol.has-custom-door-art .map-door-leaf,
        .map-door-symbol.has-custom-door-art .map-door-handle,
        .map-door-symbol.has-custom-door-art .digital-door-secondary-leaf,
        .map-door-symbol.has-custom-door-art .digital-door-secondary-arc,
        .map-door-symbol.has-custom-door-art .digital-door-sliding-a,
        .map-door-symbol.has-custom-door-art .digital-door-sliding-b,
        .map-door-symbol.has-custom-door-art .digital-door-extra { display: none !important; }
        .map-door-symbol.has-custom-door-art .digital-door-wood-icon { display:none !important; }
        .map-door-symbol.has-custom-door-art .map-door-custom-art { display: inline; }
        .digital-design-option-door .preview { background: linear-gradient(135deg,#f8fbff,#e8f1fb); padding:3px; }
        .digital-design-option-door .digital-door-preview { overflow:visible; }
        .digital-design-modal { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 18px; background: rgba(15,23,42,.48); }
        .digital-design-modal.hidden { display: none !important; }
        .digital-design-dialog {
            display: flex; flex-direction: column; width: min(900px, 100%);
            max-height: min(88vh, 840px); overflow: hidden;
            border: 1px solid #e2e8f0; border-radius: 20px;
            background: #fff; box-shadow: 0 24px 70px rgba(15,23,42,.25);
        }
        .digital-design-header {
            position: sticky; top: 0; z-index: 8; flex: 0 0 auto;
            display: flex; align-items: flex-start; justify-content: space-between; gap: 14px;
            padding: 18px 20px 14px; border-bottom: 1px solid #e8eef5;
            background: rgba(255,255,255,.98);
        }
        .digital-design-close {
            position: sticky; top: 0; z-index: 9; flex: 0 0 38px;
            width: 38px; height: 38px; display: grid; place-items: center;
            border: 1px solid #dbe3ed; border-radius: 10px; background: #fff;
            color: #475569; font-size: 24px; line-height: 1; cursor: pointer;
            box-shadow: 0 2px 7px rgba(15,23,42,.08);
        }
        .digital-design-close:hover { background: #f1f5f9; color: #1e293b; }
        .digital-design-content { min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 16px 20px 20px; }
        .digital-design-clear-selection {
            border: 1px solid #bfdbfe; border-radius: 999px; padding: 4px 9px;
            background: #fff; color: #1d4ed8; font-size: 10px; font-weight: 700;
        }
        .digital-design-clear-selection:hover { background: #dbeafe; }
        .digital-design-selected-chip {
            display: inline-flex; align-items: center; gap: 6px; max-width: 100%;
            border: 1px solid #c7d2fe; border-radius: 999px; padding: 4px 6px 4px 9px;
            background: #fff; color: #1e3a8a; font-size: 11px; font-weight: 650;
        }
        .digital-design-selected-remove {
            display: grid; place-items: center; flex: 0 0 18px; width: 18px; height: 18px;
            border: 0; border-radius: 50%; background: #eff6ff; color: #1d4ed8;
            font-size: 14px; line-height: 1; cursor: pointer;
        }
        .digital-design-selected-remove:hover { background: #fee2e2; color: #b91c1c; }
        .digital-design-source-filters { display:flex; flex-wrap:wrap; gap:6px; }
        .digital-design-source-filter {
            border:1px solid #dbe4ef; border-radius:999px; padding:6px 10px;
            background:#fff; color:#52647c; font-size:11px; font-weight:650;
        }
        .digital-design-source-filter:hover { border-color:#93c5fd; background:#eff6ff; }
        .digital-design-source-filter.is-active { border-color:#93c5fd; background:#eff6ff; color:#1d4ed8; }

        .digital-design-options { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 10px; }
        .digital-design-option { display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 12px; text-align: left; background: #fff; color: #334155; }
        .digital-design-option:hover { border-color: #93c5fd; background: #f8fbff; }
        .digital-design-option .preview { width: 74px; height: 56px; flex: 0 0 auto; border: 1px solid rgba(15,23,42,.12); border-radius: 8px; box-shadow: inset 0 1px 2px rgba(255,255,255,.55); }
        .digital-design-option .digital-room-design-art { display:block; width:74px; height:56px; flex:0 0 74px; opacity:1; border:1px solid rgba(15,23,42,.12); border-radius:8px; background:#f8fafc; }
        .digital-design-default-preview { display:grid; place-items:center; color:#2563eb; font-weight:900; font-size:15px; background:linear-gradient(135deg,#eff6ff,#dbeafe); }
        .digital-design-option:focus-visible { outline:3px solid rgba(59,130,246,.25); outline-offset:2px; }
        .digital-design-card, .digital-design-builtin-card { position:relative; min-width:0; }
        .digital-design-builtin-card > .digital-design-option { width:100%; min-height:74px; padding-right:36px; }
        .digital-design-card > .digital-design-option { width:100%; min-height:74px; padding-right:36px; }
        .digital-design-edit { position:absolute; right:6px; top:6px; z-index:2; display:grid; place-items:center; width:26px; height:26px; border:1px solid #dbe4ef; border-radius:8px; background:#fff; color:#52647c; font-size:14px; cursor:pointer; box-shadow:0 1px 4px rgba(15,23,42,.08); }
        .digital-design-edit:hover { color:#1d4ed8; border-color:#93c5fd; background:#eff6ff; }
        .digital-design-card .digital-design-option.is-applied { border-color:#2563eb; background:#eff6ff; }
        .digital-design-edit-modal { position:fixed; inset:0; z-index:95; display:grid; place-items:center; padding:18px; background:rgba(15,23,42,.66); }
        .digital-design-edit-modal.hidden { display:none !important; }
        .digital-design-edit-dialog { display:flex; flex-direction:column; width:min(1120px,100%); max-height:min(94vh,940px); overflow:hidden; border:1px solid #dbe5f1; border-radius:20px; background:#fff; box-shadow:0 28px 90px rgba(15,23,42,.36); }
        .digital-design-editor-header { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:17px 22px; border-bottom:1px solid #e5edf6; background:#fff; }
        .digital-design-edit-close { flex:0 0 38px; width:38px; height:38px; display:grid; place-items:center; border:1px solid #dbe4ef; border-radius:10px; background:#fff; color:#475569; font-size:24px; line-height:1; cursor:pointer; }
        .digital-design-edit-close:hover { background:#f1f5f9; }
        .digital-design-editor-body { display:grid; grid-template-columns:minmax(0,1.45fr) minmax(280px,.8fr); gap:18px; min-height:0; overflow:auto; padding:18px 22px; }
        .digital-design-editor-workspace { min-width:0; }
        .digital-design-canvas-toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:9px; color:#51657f; font-size:11px; }
        .digital-design-canvas-toolbar strong { color:#1e293b; }
        #digital-design-edit-zoom-label { color:#1d4ed8; font-weight:800; font-variant-numeric:tabular-nums; }
        .digital-design-edit-canvas { position:relative; width:100%; aspect-ratio: 4 / 3; max-height: min(58vh,620px); margin-inline:auto; overflow:hidden; border:1px solid #cbd8e8; border-radius:15px; background-color:#f3f6fb; background-image:linear-gradient(45deg,#e8eef6 25%,transparent 25%),linear-gradient(-45deg,#e8eef6 25%,transparent 25%),linear-gradient(45deg,transparent 75%,#e8eef6 75%),linear-gradient(-45deg,transparent 75%,#e8eef6 75%); background-size:24px 24px; background-position:0 0,0 12px,12px -12px,-12px 0; cursor:grab; touch-action:none; }
        .digital-design-edit-canvas.is-dragging { cursor:grabbing; }
        .digital-design-edit-preview-svg { position:absolute; inset:0; display:block; width:100%; height:100%; overflow:hidden; pointer-events:none; }
        #digital-design-edit-preview-image { user-select:none; pointer-events:none; }
        .digital-design-edit-canvas::after { content:"Batas tampilan Room"; position:absolute; left:9px; bottom:8px; z-index:2; padding:4px 7px; border-radius:6px; background:rgba(15,23,42,.68); color:#fff; font-size:10px; pointer-events:none; }
        .digital-design-canvas-guide { position:absolute; inset:0; border:1px solid rgba(255,255,255,.75); background:linear-gradient(to right, transparent 33.1%, rgba(255,255,255,.42) 33.25%, transparent 33.4%, transparent 66.5%, rgba(255,255,255,.42) 66.65%, transparent 66.8%),linear-gradient(to bottom, transparent 33.1%, rgba(255,255,255,.42) 33.25%, transparent 33.4%, transparent 66.5%, rgba(255,255,255,.42) 66.65%, transparent 66.8%); box-shadow:inset 0 0 0 1px rgba(15,23,42,.08); pointer-events:none; }
        .digital-design-edit-settings { display:grid; align-content:start; gap:13px; min-width:0; padding:14px; border:1px solid #e1e9f3; border-radius:14px; background:#f8fbff; }
        .digital-design-edit-file { display:flex; align-items:center; gap:8px; padding:10px 12px; border:1px dashed #b9c9dc; border-radius:10px; background:#fff; color:#38516f; cursor:pointer; }
        .digital-design-edit-file:hover { border-color:#60a5fa; background:#eff6ff; }
        .digital-design-edit-control { display:grid; gap:6px; min-width:0; color:#405773; font-size:11px; font-weight:700; }
        .digital-design-edit-control > span { display:flex; justify-content:space-between; gap:8px; }
        .digital-design-edit-control output { color:#1d4ed8; font-variant-numeric:tabular-nums; }
        .digital-design-edit-control input[type=range] { width:100%; accent-color:#2563eb; }
        .digital-design-edit-settings select { font-weight:600; }
        .digital-design-edit-reset-row { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; padding-top:10px; border-top:1px solid #e1e9f3; }
        .digital-design-edit-reset { border:1px solid #cbd8e8; border-radius:8px; background:#fff; padding:7px 10px; color:#3b526f; font-size:11px; font-weight:750; cursor:pointer; }
        .digital-design-edit-reset:hover { background:#eff6ff; border-color:#93c5fd; }
        .digital-design-editor-footer { display:flex; justify-content:flex-end; gap:8px; padding:13px 22px; border-top:1px solid #e5edf6; background:#fff; }
        @media(max-width:760px) { .digital-design-editor-body { grid-template-columns:1fr; padding:14px; } .digital-design-edit-canvas { max-height:42vh; } .digital-design-editor-header,.digital-design-editor-footer { padding-left:14px; padding-right:14px; } }

        .digital-design-option { min-height: 78px; padding: 9px; align-items: center; }
        .digital-design-option strong { font-size: 12px; }
        .digital-design-option small { font-size: 10px; }
        .digital-design-option strong { color: #172b45; }
        .digital-design-option small { line-height: 1.25; }
        .digital-room-design-art { overflow: hidden; pointer-events: none; }
        .digital-label-backplate { display:none !important; }
        .label-hidden > text.digital-map-label { display:none !important; }
        .background-dropzone { position: relative; display: grid; gap: 6px; place-items: center; min-height: 112px; padding: 14px; border: 2px dashed #bfcee0; border-radius: 13px; color: #53647e; background: #fff; text-align: center; transition: .15s ease; cursor: pointer; }
        .background-dropzone.is-dragover { border-color: #2563eb; color: #1d4ed8; background: #eff6ff; }
        .background-dropzone input[type=file] { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .background-dropzone-preview { display: none; max-width: 100%; max-height: 86px; object-fit: contain; border-radius: 7px; }
        .background-dropzone.has-preview .background-dropzone-preview { display: block; }
        @media (max-width: 900px) { .digital-design-options { grid-template-columns: repeat(3,minmax(0,1fr)); } }
        @media (max-width: 640px) { .digital-design-options { grid-template-columns: repeat(2,minmax(0,1fr)); } .digital-design-option .preview, .digital-design-option .digital-room-design-art { width:58px; height:48px; flex-basis:58px; } }

        .digital-tool-icon { width: 18px; height: 18px; flex: 0 0 18px; display: inline-block; }
        #select-tool { display: inline-flex; align-items: center; gap: 10px; }
        .digital-tool { display: inline-flex; align-items: center; gap: 10px; }

        #digital-map {
            display: block;
            width: 100%;
            height: auto;
            min-width: 900px;
            touch-action: none;
            user-select: none;
            background: transparent;
        }

        #digital-map-container {
            position: relative;
            background: #e9eef5;
            border: 1px solid #dbe3ed;
            box-shadow: inset 0 1px 3px rgba(15, 23, 42, .05);
        }

        /* Area merupakan objek selectable. Jangan menonaktifkan hit-testing;
           tanpa ini polygon hanya terlihat tetapi tidak pernah menerima klik. */
        #digital-map .saved-digital-area { pointer-events: all !important; cursor: pointer; }

        .saved-digital-room[data-design="default"] > .digital-room-base-rect {
            /* Samakan warna Room digital dengan editor denah utama. */
            fill: #bfdbfe !important;
            stroke: #2563eb !important;
            stroke-width: 2 !important;
            stroke-linejoin: round;
            transition: fill .15s ease, stroke .15s ease;
        }

        .saved-digital-room[data-design="default"]:hover > .digital-room-base-rect { fill: #93c5fd !important; }
        .saved-digital-room.saved-digital-room-outdoor[data-design="default"] > .digital-room-base-rect { fill: #c9f6dc !important; stroke: #209b61 !important; }
        .saved-digital-room.saved-digital-room-outdoor[data-design="default"]:hover > .digital-room-base-rect { fill: #a7f3c5 !important; }
        .saved-digital-room.saved-digital-room-indoor[data-design="default"] > .digital-room-base-rect { fill: #bfdbfe !important; stroke: #2563eb !important; }
        .saved-digital-room.bulk-map-selected > .digital-room-base-rect { stroke: #f59e0b !important; }
        .saved-digital-room.bulk-map-selected > .digital-room-base-rect {
            stroke: #d97706 !important;
            stroke-width: 4 !important;
            fill: #fde68a !important;
            fill-opacity: .42 !important;
            filter: drop-shadow(0 0 2px rgba(217, 119, 6, .5));
        }
        .legacy-room.bulk-map-selected > rect {
            fill: #fde68a !important;
            fill-opacity: .46 !important;
            stroke: #d97706 !important;
            stroke-width: 3 !important;
            stroke-dasharray: none !important;
        }
        .room-bound-digital-element.bulk-map-selected > .digital-room-base-rect,
        .room-bound-digital-element.bulk-map-selected:not(.saved-digital-stairs):not(.saved-digital-corridor) > rect,
        .saved-digital-room.bulk-map-selected > .digital-room-base-rect,
        .legacy-room.bulk-map-selected > rect {
            stroke: #f97316 !important;
            stroke-width: 4.5px !important;
            stroke-dasharray: 7 3 !important;
            vector-effect: non-scaling-stroke;
        }
        .saved-digital-area.bulk-map-selected {
            stroke: #f97316 !important;
            stroke-width: 5px !important;
            fill: rgba(249,115,22,.22) !important;
            vector-effect: non-scaling-stroke;
        }
        .saved-digital-wall.bulk-map-selected {
            stroke: #f97316 !important;
            stroke-width: 6px !important;
            vector-effect: non-scaling-stroke;
        }

        /* Area luar seperti lapangan dan area parkir tetap terlihat, tetapi
           dibedakan dari Room dengan warna hijau yang lembut. */
        .saved-digital-area {
            fill: rgba(34, 197, 94, .16) !important;
            stroke: #159957 !important;
            stroke-width: 2 !important;
            stroke-dasharray: 7 4 !important;
        }
        .saved-digital-facility[data-design="default"] > .digital-room-base-rect { fill: #dbeafe; stroke: #6684b4; stroke-width: 1.8; }
        .saved-digital-facility-outdoor[data-design="default"] > .digital-room-base-rect { fill: #c9f6dc; stroke: #209b61; stroke-width: 2; }
        #digital-map-container .saved-digital-facility.saved-digital-facility-outdoor[data-design="default"] > .digital-room-base-rect {
            fill: #c9f6dc !important; fill-opacity: 1 !important; stroke: #209b61 !important; stroke-width: 2 !important;
        }
        #digital-map-container .saved-digital-facility.saved-digital-facility-indoor[data-design="default"] > .digital-room-base-rect {
            fill: #bfdbfe !important; fill-opacity: 1 !important; stroke: #2563eb !important; stroke-width: 1.8 !important;
        }
        /* Desain Polos menghapus artwork, tetapi mempertahankan kategori visual:
           area luar tetap hijau dan ruangan indoor tetap biru. Opacity 1 mencegah
           artwork fasilitas di bawahnya terlihat tembus melalui bidang induk. */
        #digital-map-container .saved-digital-room.saved-digital-room-outdoor[data-design="default"] > .digital-room-base-rect,
        #digital-map-container .saved-digital-facility.saved-digital-facility-outdoor[data-design="default"] > .digital-room-base-rect,
        #digital-map-container .legacy-room.legacy-area-room.has-digital-design[data-design="default"] > rect {
            fill: #c9f6dc !important;
            fill-opacity: 1 !important;
            stroke: #209b61 !important;
            stroke-width: 2 !important;
            stroke-dasharray: none !important;
        }
        #digital-map-container .saved-digital-room.saved-digital-room-indoor[data-design="default"] > .digital-room-base-rect,
        #digital-map-container .saved-digital-facility.saved-digital-facility-indoor[data-design="default"] > .digital-room-base-rect,
        #digital-map-container .legacy-room.legacy-indoor-room.has-digital-design[data-design="default"] > rect {
            fill: #bfdbfe !important;
            fill-opacity: 1 !important;
            stroke: #2563eb !important;
            stroke-width: 2 !important;
            stroke-dasharray: none !important;
        }
        /* Specificity guard: rules from earlier editor versions used
           #digital-map-container + data-design and otherwise overrode the
           outdoor fill with blue. Keep outdoor and indoor palettes distinct. */
        #digital-map-container .saved-digital-room.saved-digital-room-outdoor[data-design="default"] > .digital-room-base-rect,
        #digital-map-container .saved-digital-facility.saved-digital-facility-outdoor[data-design="default"] > .digital-room-base-rect {
            fill: #c9f6dc !important;
            fill-opacity: 1 !important;
            stroke: #209b61 !important;
        }
        #digital-map-container .saved-digital-room.saved-digital-room-indoor[data-design="default"] > .digital-room-base-rect,
        #digital-map-container .saved-digital-facility.saved-digital-facility-indoor[data-design="default"] > .digital-room-base-rect {
            fill: #bfdbfe !important;
            fill-opacity: 1 !important;
            stroke: #2563eb !important;
        }
        #digital-map-container .saved-digital-room.saved-digital-room-outdoor[data-design="default"] > .design-outline,
        #digital-map-container .saved-digital-facility.saved-digital-facility-outdoor[data-design="default"] > .design-outline {
            stroke: #209b61 !important;
        }
        #digital-map-container .saved-digital-room.saved-digital-room-indoor[data-design="default"] > .design-outline,
        #digital-map-container .saved-digital-facility.saved-digital-facility-indoor[data-design="default"] > .design-outline {
            stroke: #2563eb !important;
        }
        .saved-digital-corridor > .digital-corridor-hitbox,
        .saved-digital-stairs > .digital-stairs-hitbox { fill:transparent !important; fill-opacity:0 !important; stroke:none !important; pointer-events:all; }
        .saved-digital-corridor .digital-corridor-mark { fill:none; stroke:#374151; stroke-width:3.6; stroke-linecap:round; stroke-linejoin:round; opacity:.95; vector-effect:non-scaling-stroke; pointer-events:none; }
        .saved-digital-corridor.bulk-map-selected .digital-corridor-mark { stroke:#f97316 !important; }
        .saved-digital-stairs .digital-stairs-solid { fill:#374151; pointer-events:none; }
        .saved-digital-stairs .digital-stairs-arrows { fill:none; stroke:#374151; stroke-width:5; stroke-linecap:round; stroke-linejoin:round; pointer-events:none; }
        .saved-digital-stairs.bulk-map-selected .digital-stairs-solid { fill:#f97316 !important; }
        .saved-digital-stairs.bulk-map-selected .digital-stairs-arrows { stroke:#f97316 !important; }
        .digital-template-preview { cursor:grab; filter:drop-shadow(0 3px 7px rgba(30,55,90,.24)); }
        .digital-template-preview:active { cursor:grabbing; }
        .digital-template-preview.saved-digital-corridor, .digital-template-preview.saved-digital-stairs { filter:none; }
        .digital-template-preview > rect { stroke-width:2.2; }
        .digital-template-preview.saved-digital-stairs > .digital-stairs-hitbox { fill:transparent !important; stroke:none !important; }
        .digital-template-preview .digital-template-label { font:700 15px Arial,sans-serif; fill:#183653; text-anchor:middle; dominant-baseline:central; paint-order:stroke fill; stroke:rgba(255,255,255,.9); stroke-width:3px; pointer-events:none; }
        .saved-digital-label rect { fill: transparent; stroke: none; }
        .saved-digital-facility text,
        .saved-digital-label text { fill: #30425d; font-weight: 700; pointer-events: none; }

        .saved-digital-room text,
        .legacy-room text {
            font-family: Arial, sans-serif;
            text-anchor: middle;
            dominant-baseline: central;
            pointer-events: none;
        }

        .saved-digital-wall {
            stroke-linecap: round;
            stroke-linejoin: round;
            vector-effect: non-scaling-stroke;
            pointer-events: stroke;
            cursor: pointer;
        }
        #digital-map-container .saved-digital-wall { pointer-events: none !important; cursor: default !important; }
        .saved-digital-wall[data-room-id]:not([data-room-id=""]) {
            filter: drop-shadow(0 0 1px rgba(15, 23, 42, .18));
        }

        /* Room lama tampil kembali secara default. Hanya Room tanpa koordinat
           valid yang dilewati di Blade, jadi tidak muncul kotak placeholder. */
        #digital-map-container.hide-legacy-rooms .legacy-room { display: none; }

        /* Marker Room lama tetap memberi label, sedangkan kotak putus-putus
           hanya ditampilkan bila admin mengaktifkannya. */
        .legacy-room > rect {
            /* Area Room lama tetap menjadi hit-area walau batasnya disembunyikan. */
            pointer-events: all !important;
            fill: transparent !important; fill-opacity: 0 !important;
            stroke: transparent !important; stroke-width: 0 !important;
            stroke-dasharray: none !important; filter: none !important;
            cursor: grab;
            touch-action: none;
        }
        #digital-map-container .legacy-room.legacy-visual-fallback > rect {
            fill: #c9f6dc !important; fill-opacity: 1 !important;
            stroke: #209b61 !important; stroke-width: 2 !important;
            stroke-dasharray: none !important; filter: none !important;
        }
        #digital-map-container.digital-editor-mode .legacy-room > rect:active { cursor: grabbing; }
        .legacy-room > text { stroke-width: .45px !important; }
        #digital-map-container.show-legacy-rooms .legacy-indoor-room rect {
            fill: #dbeafe !important; fill-opacity: .38 !important;
            stroke: #60a5fa !important; stroke-width: 1.4 !important; stroke-dasharray: 4 3 !important;
        }
        #digital-map-container.show-legacy-rooms .legacy-area-room rect {
            fill: #bbf7d0 !important; fill-opacity: .34 !important;
            stroke: #16a34a !important; stroke-width: 1.4 !important; stroke-dasharray: 7 4 !important;
        }
        .legacy-room > text {
            fill: #334155 !important;
            paint-order: stroke fill; stroke: rgba(255,255,255,.72); stroke-width: .5px;
            stroke-linejoin: round; filter: none;
            /* Ukuran dan bobot font dikendalikan oleh fitRoomLabel(). */
        }

        .legacy-room text {
            fill: #1e293b;
            font-size: 11px;
            font-weight: 600;
        }

        .layer-hidden,
        .floor-hidden { display: none !important; }
        .search-highlight { filter: drop-shadow(0 0 8px rgba(245, 158, 11, .95)); }
        .validation-target-highlight { filter: drop-shadow(0 0 7px rgba(220, 38, 38, .95)); }
        .validation-target-highlight rect,
        .validation-target-highlight.saved-digital-wall,
        .validation-target-highlight.saved-opening { stroke: #dc2626 !important; stroke-width: 4 !important; }
        .search-highlight rect { stroke: #f59e0b !important; stroke-width: 4 !important; }
        #digital-map.is-panning { cursor: grabbing !important; }
        #digital-map-container.is-panning { cursor: grabbing; }
        #digital-map-container.pan-ready { cursor: grab; }

        .digital-tool,
        #select-tool, .digital-tool { transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
        #select-tool:focus:not(:focus-visible), .digital-tool:focus:not(:focus-visible) { outline: none; box-shadow: none; }
        #select-tool {
            appearance: none !important;
            display: flex !important;
            align-items: center;
            gap: 10px;
            width: 100%;
            min-height: 50px;
            padding: 0 15px !important;
            border: 2px solid #cbd5e1 !important;
            border-radius: 12px !important;
            background: #fff !important;
            color: #334155 !important;
            box-shadow: inset 0 0 0 1px rgba(148,163,184,.15), 0 2px 7px rgba(15,23,42,.08) !important;
            font-weight: 650;
            text-align: left;
        }
        #select-tool:not(.is-active) { border-color: #cbd5e1 !important; background:#fff !important; }
        #select-tool.is-active, .digital-tool.is-active {
            background: #eff6ff !important; color: #1d4ed8 !important;
            border: 2px solid #93c5fd !important;
            box-shadow: 0 0 0 3px rgba(59,130,246,.12), 0 2px 7px rgba(15,23,42,.08) !important;
            font-weight: 750;
        }
        #select-tool .select-tool-icon { display:grid; place-items:center; width:24px; height:24px; border-radius:7px; background:#eff6ff; color:#2563eb; }
        #digital-map-container { position: relative; }
        .digital-design-actions {
            position: absolute; z-index: 34; display: flex; align-items: center; gap: 4px;
            padding: 4px; border: 1px solid #dbe4ef; border-radius: 13px;
            background: rgba(255,255,255,.98); box-shadow: 0 5px 16px rgba(15,23,42,.2);
        }
        .digital-design-actions.hidden { display: none !important; }
        /* Katalog/aksi desain hanya tersedia saat Editor NONAKTIF.
           Editor ON memakai toolbar seleksi/penghapusan, bukan toolbar desain. */
        #digital-map-container.digital-editor-mode #digital-design-actions,
        #digital-map-container.digital-editor-mode #digital-design-modal {
            display: none !important;
            pointer-events: none !important;
        }
        #digital-map-container:not(.digital-editor-mode) #bulk-map-toolbar { display:none !important; }
        #digital-map-container.digital-editor-mode #bulk-map-toolbar:not(.hidden) { display:flex; }
        .digital-editor-floor-badge { pointer-events: none !important; }
        .digital-editor-floor-badge text { fill:#fff; stroke:none; font-family:Arial,sans-serif; }
        .bulk-selection-indicator { fill:rgba(245,158,11,.10); stroke:#d97706; stroke-width:3; stroke-dasharray:6 3; vector-effect:non-scaling-stroke; pointer-events:none; }
        .bulk-selection-indicator-badge circle { fill:#f97316; stroke:#fff; stroke-width:2; vector-effect:non-scaling-stroke; }
        .bulk-selection-indicator-badge text { fill:#fff; stroke:none; font:900 9px Arial,sans-serif; text-anchor:middle; dominant-baseline:central; pointer-events:none; }
        .bulk-map-toolbar #bulk-map-delete { display:inline-flex; align-items:center; justify-content:center; }
        .digital-design-trigger, .digital-design-action {
            position: static; display: grid; place-items: center; width: 34px; height: 34px;
            padding: 0; border: 1px solid #e2e8f0; border-radius: 9px;
            color: #1d4ed8; background: #fff; cursor: pointer; transform: none; box-shadow: none;
        }
        .digital-design-trigger { border-color: #c7d2fe; background: #eff6ff; }
        .digital-design-trigger:hover, .digital-design-action:hover { background: #dbeafe; border-color: #93c5fd; }
        /* Toolbar desain selalu tersedia, termasuk saat Editor OFF.
           Editor OFF tetap mengunci drag geometri, tetapi rotasi artwork/pintu,
           katalog desain, dan visibilitas label boleh dipakai. */
        .digital-design-trigger svg, .digital-design-action svg { width: 18px; height: 18px; }
        .digital-design-action:disabled { opacity: .45; cursor: wait; }

        .digital-tool:hover {
            border-color: #93c5fd;
            background: #eff6ff;
        }

        .digital-editor-page { background:linear-gradient(180deg,#f4f7fc 0%,#edf2f8 100%); }
        .digital-editor-header { border-color:#e0e8f3 !important; box-shadow:0 12px 30px rgba(25,48,80,.06) !important; background:linear-gradient(115deg,#fff 0%,#f8fbff 100%); }
        .digital-editor-sidebar, .digital-editor-canvas { border-color:#e0e8f3 !important; box-shadow:0 10px 28px rgba(25,48,80,.055) !important; }
        .digital-editor-sidebar { align-self:start; }
        .digital-editor-sidebar .digital-tool, .digital-editor-sidebar #select-tool { min-height:44px; border-radius:12px; transition:transform .15s ease,border-color .15s ease,background .15s ease,box-shadow .15s ease; }
        .digital-editor-sidebar .digital-tool:hover, .digital-editor-sidebar #select-tool:hover { transform:translateY(-1px); box-shadow:0 5px 13px rgba(37,99,235,.08); }
        .digital-editor-canvas { min-width:0; }
        #digital-map-container { border-color:#d7e2f0 !important; border-radius:16px !important; }
        .editor-foldout { overflow:hidden; border:1px solid #dbe5f1; border-radius:16px; background:linear-gradient(145deg,#fff,#f8fbff); box-shadow:0 8px 22px rgba(25,48,80,.045); }
        .editor-foldout > summary { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:13px 15px; color:#243a59; font-size:13px; font-weight:800; cursor:pointer; list-style:none; }
        .editor-foldout > summary::-webkit-details-marker { display:none; }
        .editor-foldout > summary::after { content:'+'; display:grid; place-items:center; width:25px; height:25px; flex:0 0 auto; border-radius:8px; color:#315fba; background:#edf4ff; font-size:18px; line-height:1; }
        .editor-foldout[open] > summary::after { content:'−'; }
        .editor-foldout-content { padding:0 14px 14px; }
        @media (max-width: 1023px) { .digital-editor-shell { grid-template-columns:minmax(0,1fr) !important; } .digital-editor-sidebar { display:block !important; grid-template-columns:minmax(0,1fr) !important; align-items:stretch; gap:12px; } .digital-editor-sidebar > h2, .digital-editor-sidebar > p, .digital-editor-sidebar > .editor-status-card { grid-column:auto; } }
        @media (max-width: 640px) { .digital-editor-page { padding:10px !important; } .digital-editor-header, .digital-editor-canvas { padding:14px !important; border-radius:16px !important; } .digital-editor-sidebar { display:block !important; grid-template-columns:minmax(0,1fr) !important; padding:14px !important; } .digital-editor-sidebar > * { min-width:0; } .digital-editor-canvas-header { align-items:flex-start !important; flex-direction:column !important; } #digital-map-container { min-height:380px !important; } .digital-editor-header h1 { font-size:21px !important; } }
    </style>
<style>
        body.digital-editor-body { background:radial-gradient(ellipse at 12% 0%,#e8f0ff 0,transparent 36rem),#f2f5fa; }
        .digital-editor-page { width:min(1640px,100%);padding:clamp(12px,2vw,28px) !important; }
        .digital-editor-header { border:1px solid #e0e8f3 !important;border-radius:20px !important;background:linear-gradient(115deg,#fff,#f6f9ff) !important;box-shadow:0 14px 38px rgba(22,42,76,.075) !important; }
        .digital-editor-shell { display:block !important;position:relative; }
        .digital-editor-sidebar { display:block !important;width:max-content;max-width:100%;margin:0 0 12px !important;padding:0 !important;border:0 !important;border-radius:0 !important;background:transparent !important;box-shadow:none !important; }
        .digital-tools-drawer { position:relative;width:max-content;max-width:100%; }
        .digital-tools-trigger { display:inline-flex;align-items:center;gap:11px;min-width:210px;min-height:58px;padding:9px 14px;border:1px solid #dce6f4;border-radius:15px;background:rgba(255,255,255,.97);color:#25436c;cursor:pointer;list-style:none;box-shadow:0 8px 22px rgba(24,48,84,.07); }
        .digital-tools-trigger::-webkit-details-marker { display:none; }
        .digital-tools-trigger:hover { border-color:#a8c2ee;transform:translateY(-1px);box-shadow:0 12px 26px rgba(36,91,215,.12); }
        .digital-tools-trigger-icon { display:grid;place-items:center;width:37px;height:37px;flex:0 0 auto;border-radius:12px;color:#2359c5;background:#edf4ff; }
        .digital-tools-trigger-icon svg { width:20px;height:20px; }
        .digital-tools-trigger-copy { display:flex;min-width:0;flex:1;flex-direction:column;align-items:flex-start;gap:2px; }
        .digital-tools-trigger-copy strong { color:#1d3659;font-size:13px;font-weight:850; }
        .digital-tools-trigger-copy small { color:#8695aa;font-size:10px;font-weight:600; }
        .digital-tools-trigger-caret { color:#7185a2;font-size:19px;transition:transform .18s ease; }
        .digital-tools-drawer[open] .digital-tools-trigger-caret { transform:rotate(180deg); }
        .digital-tools-popover { position:relative;top:auto;left:auto;z-index:20;width:min(760px,calc(100vw - 32px));max-height:min(70vh,680px);overflow:auto;margin-top:10px;padding:18px;border:1px solid #dce6f3;border-radius:18px;background:rgba(255,255,255,.99);box-shadow:0 22px 60px rgba(18,39,72,.19); }
        .digital-tools-popover > h2 { margin:0;color:#1d3659;font-size:15px !important;font-weight:850; }
        .digital-tools-popover > p { margin:3px 0 13px !important;color:#8291a7 !important;font-size:11px !important; }
        .digital-tools-quickbar { display:grid !important;grid-template-columns:minmax(105px,.7fr) minmax(0,1.3fr) !important;gap:12px !important;margin:0 0 14px !important;padding:12px !important;border:1px solid #e6edf6 !important;border-radius:14px !important;background:#f8faff !important; }
        .digital-tool-group { display:flex !important;min-width:0;flex-direction:column;align-items:stretch !important;gap:7px !important;margin:0 !important;padding:0 !important;border:0 !important; }
        .digital-tool-group > p { margin:0 !important;padding:0 !important;color:#8a99ad !important;font-size:9px !important;font-weight:850 !important;letter-spacing:.1em; }
        .digital-tool-buttons { display:grid !important;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px !important; }
        .digital-tool-buttons > .digital-tool,.digital-tool-group #select-tool { display:inline-flex !important;align-items:center;justify-content:flex-start;gap:8px;width:100% !important;min-width:0 !important;min-height:40px !important;padding:8px 10px !important;border:1px solid #dbe4f0 !important;border-radius:10px !important;background:#fff !important;color:#50617b !important;font-size:11px !important;font-weight:750 !important; }
        .digital-tool-buttons > .digital-tool.is-active,.digital-tool-group #select-tool.is-active { border-color:#8aafea !important;background:#eaf2ff !important;color:#1c51b6 !important; }
        .digital-tool-icon { width:17px;height:17px;flex:0 0 auto; }
        .digital-tool-buttons > details { grid-column:1 / -1;margin:3px 0 0 !important; }
        .digital-tool-buttons > details > summary { display:flex;align-items:center;justify-content:space-between;min-height:38px;padding:0 10px;border:1px solid #e1e9f4;border-radius:10px;background:#fff;color:#526580;font-size:11px;font-weight:800;cursor:pointer; }
        .digital-tool-buttons > details[open] .editor-foldout-content { position:static;min-width:0;margin-top:7px;padding:8px;border:1px solid #e3eaf4;border-radius:11px;background:#f9fbff;box-shadow:none; }
        .digital-tools-popover .editor-foldout { margin-top:10px !important;border:1px solid #e4ebf5 !important;border-radius:13px !important;background:#fff !important;box-shadow:none !important; }
        .digital-tools-popover .editor-foldout > summary { min-height:44px;padding:10px 12px;color:#405875;font-size:11px; }
        .digital-tools-popover .editor-foldout-content { padding:0 12px 12px; }
        .digital-tools-popover .editor-status-card { margin-top:12px !important;padding:10px 12px !important;border-radius:12px !important;background:#f7f9fd !important; }
        .digital-editor-canvas { min-width:0;width:100%;border:1px solid #e0e8f3 !important;border-radius:21px !important;background:#fff !important;box-shadow:0 14px 38px rgba(22,42,76,.075) !important; }
        #digital-map-container { overflow:auto;border:1px solid #dce6f2 !important;border-radius:16px !important; }
        @media(max-width:720px) { .digital-editor-page { padding:10px !important; } .digital-editor-header,.digital-editor-canvas { padding:14px !important;border-radius:16px !important; } .digital-tools-popover { width:100%;max-height:65vh; } .digital-tools-quickbar { grid-template-columns:1fr !important; } .digital-editor-canvas-header { align-items:flex-start !important;flex-direction:column !important; } #digital-map-container { min-height:360px !important; } }
    </style>

<style>
    .digital-history-controls { display:flex; align-items:center; gap:7px; padding:5px; border:1px solid #dce6f1; border-radius:14px; background:linear-gradient(180deg,#fff,#f7faff); box-shadow:0 4px 12px rgba(27,45,72,.055); }
    .room-manager-edit-panel { border:1px solid #e5e7eb; border-radius:14px; background:#fff; box-shadow:0 4px 14px rgba(15,23,42,.035); }
    .room-manager-edit-panel input:not([type=checkbox]), .room-manager-edit-panel select, .room-manager-edit-panel textarea { display:block; width:100%; min-height:40px; border:1px solid #d1d5db; border-radius:8px; background:#fff; padding:8px 12px; color:#1f2937; font-size:14px; outline:none; }
    .room-manager-edit-panel textarea { min-height:78px; resize:vertical; }
    .room-manager-edit-panel input:focus, .room-manager-edit-panel select:focus, .room-manager-edit-panel textarea:focus { border-color:#3b82f6; box-shadow:0 0 0 2px rgba(59,130,246,.12); }
    .room-manager-edit-panel label:not(.room-info-door-checkbox) { display:flex; flex-direction:column; gap:5px; color:#374151; font-size:14px; font-weight:500; }
    .room-manager-edit-panel .room-info-door-checkbox { display:flex; align-items:center; gap:9px; min-height:40px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; background:#fff; color:#374151; font-size:14px; font-weight:500; }
    .room-manager-edit-panel .room-facility-options label { display:inline-flex !important; flex-direction:row !important; align-items:center !important; gap:8px !important; min-height:32px; padding:6px 10px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; color:#374151; font-size:12px; font-weight:400; }
    .room-manager-edit-panel .room-facility-options label:hover { border-color:#93c5fd; background:#eff6ff; }
    .room-manager-edit-panel .room-info-field-wide { grid-column:1 / -1; }
.room-manager-edit-panel .room-facilities-value { position:absolute !important; width:1px !important; height:1px !important; padding:0 !important; margin:-1px !important; overflow:hidden !important; clip:rect(0,0,0,0) !important; white-space:nowrap !important; border:0 !important; }
    @media(max-width:640px) { .room-manager-edit-panel .room-info-grid { grid-template-columns:1fr !important; } }
    .digital-history-caption { padding:0 5px 0 7px; color:#8a97a9; font-size:9px; font-weight:850; letter-spacing:.08em; text-transform:uppercase; }
    .digital-history-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:36px; padding:7px 11px; border:1px solid #d8e4f2; border-radius:10px; background:linear-gradient(180deg,#fff,#f8fbff); color:#294b78; font-size:11px; font-weight:850; cursor:pointer; transition:background .15s ease,border-color .15s ease,box-shadow .15s ease,transform .15s ease; }
    .digital-history-button svg { width:15px; height:15px; flex:0 0 auto; }
    .digital-history-button kbd { padding:2px 5px; border:1px solid #e6ebf2; border-radius:5px; background:#f8fafc; color:#8a97a9; font:700 8px/1.3 ui-monospace,SFMono-Regular,Menlo,monospace; }
    .digital-history-button:not(:disabled):hover { border-color:#a9bfdf; background:#f1f6ff; color:#1d4ed8; box-shadow:0 3px 9px rgba(37,99,235,.09); transform:translateY(-1px); }
    .digital-history-button:not(:disabled):active { transform:translateY(0); }
    .digital-history-button:disabled { border-color:transparent; background:#f1f4f8; color:#b6c0ce; cursor:not-allowed; box-shadow:none; opacity:.78; }
    .digital-history-button:disabled kbd { border-color:#edf0f4; background:#f5f7fa; color:#bdc6d2; }
    .digital-room-manager-panel { margin-top:18px !important; border:1px solid #dce5f0 !important; border-radius:18px !important; background:#fff !important; box-shadow:0 12px 30px rgba(25,48,80,.06) !important; }
    .digital-room-manager-panel > div:first-child h2 { color:#183653; }
    .digital-marquee-selection { fill:rgba(37,99,235,.13); stroke:#2563eb; stroke-width:1.6; stroke-dasharray:7 4; vector-effect:non-scaling-stroke; pointer-events:none; }
    #digital-map-container.digital-editor-mode.digital-marquee-active { cursor:crosshair; }
    @media(max-width:640px) {
        .digital-history-controls { width:100%; justify-content:space-between; }
        .digital-history-caption { font-size:8px; }
        .digital-history-button { flex:1; min-width:0; }
        .digital-history-button kbd { display:none; }
        .digital-room-manager-panel { padding:14px !important; }
    }
</style>

<?php
    $digitalDesignsById = collect($digitalDesigns ?? [])->keyBy('id');
    $elements = collect($elements ?? []);
    // Satu sumber warna untuk render awal, preview realtime, dan penyimpanan desain.
    $digitalDesignOptions = [

                                ['default', 'Polos', '#dbeafe', 'Warna dasar ruangan'],
                                ['basketball', 'Lapangan basket', '#3f9876', 'Marka lapangan dan ring'],
                                ['field', 'Lapangan upacara', '#75b985', 'Lapangan dan garis tengah'],
                                ['wc', 'Toilet / WC', '#eaf1f3', 'Kloset dan wastafel'],
                                ['padmasana', 'Padmasana', '#e8e1d1', 'Pelataran dan pelinggih'],
                                ['tugu', 'Tugu', '#dcebdc', 'Monumen sekolah'],
                                ['parking', 'Parkir', '#747f8d', 'Petak dan kendaraan'],
                                ['garden', 'Taman', '#bfe8bd', 'Pepohonan dan jalur taman'],
                                ['canteen', 'Kantin', '#f4ead5', 'Meja dan kursi makan'],
                                ['classroom', 'Ruang kelas', '#e6eef8', 'Meja dan papan tulis'],
                                ['aula', 'Aula', '#e9e4d8', 'Panggung dan kursi'],
                                ['laboratory', 'Laboratorium', '#e2edf7', 'Meja praktikum'],
                                ['computer-lab', 'Lab komputer', '#dce8f5', 'Meja dan monitor'],
                                ['library', 'Perpustakaan', '#f1e8d8', 'Rak buku dan meja baca'],
                                ['office', 'Kantor', '#e7edf7', 'Meja kerja dan lemari'],
                                ['prayer-room', 'Ruang ibadah', '#e7f2e8', 'Karpet dan area ibadah'],
                                ['storage', 'Gudang', '#eee9df', 'Rak penyimpanan'],
                                ['clinic', 'UKS / Klinik', '#e8f4f4', 'Tempat tidur dan P3K'],
                                ['meeting-room', 'Ruang rapat', '#e9eef8', 'Meja rapat dan kursi'],
                                ['music-room', 'Ruang musik', '#eee8f7', 'Alat musik'],
                                ['badminton-court', 'Lapangan bulu tangkis', '#cfe9d7', 'Garis lapangan dan net'],
                                ['volleyball-court', 'Lapangan voli', '#d7ead1', 'Lapangan dan net'],
                                ['futsal-court', 'Lapangan futsal', '#c8e4d8', 'Gawang dan garis lapangan'],
                                ['science-lab', 'Lab IPA', '#e1edf2', 'Meja praktikum dan alat lab'],
                                ['language-lab', 'Lab bahasa', '#e8edf8', 'Meja audio dan headset'],
                                ['auditorium', 'Auditorium', '#eee6da', 'Panggung dan kursi bertingkat'],
                                ['security-post', 'Pos satpam', '#e4edf5', 'Meja petugas dan akses masuk'],
                                ['canteen-kitchen', 'Dapur kantin', '#f5ead9', 'Meja saji dan peralatan'],
                                ['bicycle-parking', 'Parkir sepeda', '#e5edf4', 'Rak dan sepeda'],
                                ['workshop', 'Ruang keterampilan', '#eee8df', 'Meja kerja dan perkakas'],
                                ['lobby', 'Lobi / resepsionis', '#e7eef6', 'Sofa dan meja penerima'],
                                ['cooperative', 'Koperasi', '#f3ead8', 'Rak barang dan kasir'],
                                ['toilet-public', 'Toilet umum', '#e7f1f4', 'Bilik toilet dan wastafel'],
                                ['classroom-exam', 'Ruang ujian', '#eaf0f7', 'Susunan meja ujian'],
                                ['canteen-counter', 'Area layanan kantin', '#f5ead8', 'Meja saji dan antrean'],
                                ['motorcycle-parking', 'Parkir motor', '#e4eaf0', 'Deretan petak motor'],
                                ['garden-courtyard', 'Taman halaman', '#dcefdc', 'Jalur taman dan pepohonan'],
                                ['reading-lounge', 'Area baca', '#f2eadb', 'Rak buku dan meja baca'],
                                ['science-practical', 'Lab praktikum', '#e5f0f5', 'Meja praktikum dan alat'],
                                ['school-gate', 'Gerbang sekolah', '#e4edf5', 'Pilar dan pagar gerbang'],
                                ['flag-field', 'Lapangan bendera', '#d7ebd4', 'Tiang bendera dan marka'],
                                ['staff-room', 'Ruang guru/staf', '#e9eef4', 'Meja kerja dan lemari'],
                                ['toilet-accessible', 'Toilet aksesibel', '#e5f0f4', 'Bilik luas dan simbol aksesibilitas'],
                                ['chemistry-lab', 'Lab kimia', '#e5eef4', 'Meja lab dan tabung reaksi'],
                                ['biology-lab', 'Lab biologi', '#e4f1e8', 'Meja praktikum dan mikroskop'],
                                ['classroom-u-shape', 'Kelas susunan U', '#e7eef8', 'Meja membentuk huruf U'],
                                ['canteen-kiosk', 'Kios kantin', '#f6ead8', 'Konter saji dan meja kecil'],
                                ['bus-parking', 'Parkir bus', '#e5ebf2', 'Petak dan kendaraan bus'],
                                ['tropical-garden', 'Taman tropis', '#dcefdc', 'Pepohonan dan tanaman tropis'],
                                ['school-entrance', 'Pintu masuk sekolah', '#e5edf4', 'Gerbang, pilar, dan jalur masuk'],
                                ['flag-ceremony', 'Area upacara', '#e1efdd', 'Tiang bendera dan marka lapangan'],
                                ['multipurpose-hall', 'Ruang serbaguna', '#e9e5f2', 'Area kegiatan dan susunan kursi'],
                                ['first-aid-room', 'Ruang P3K', '#e5f1f2', 'Tempat tidur dan perlengkapan medis'],
                                ['library-study', 'Ruang belajar', '#f1eadc', 'Meja belajar dan rak buku'],
                                ['art-room', 'Ruang seni', '#f3e9ef', 'Meja gambar dan perlengkapan seni'],
                                ['drama-room', 'Ruang drama', '#eee6f4', 'Panggung kecil dan area latihan'],
                                ['teacher-meeting', 'Ruang rapat guru', '#e8edf5', 'Meja rapat dan kursi'],
                                ['toilet-stall', 'Toilet bilik', '#e7f0f3', 'Bilik toilet dan area cuci tangan'],
                                ['garden-pond', 'Taman kolam', '#dff0e9', 'Kolam dan tanaman hias'],
                                ['bike-shelter', 'Shelter sepeda', '#e7edf3', 'Rak sepeda beratap'],
                                ['bus-stop', 'Area tunggu', '#eaf0f6', 'Bangku dan tempat berteduh'],
                                ['basketball-training', 'Area latihan basket', '#d8eadf', 'Ring dan area tembakan'],
                                ['ceremony-stage', 'Panggung upacara', '#eee7dc', 'Panggung dan tangga akses'],
                                ['prayer-wash', 'Tempat wudu', '#e3f0f3', 'Deretan keran dan area wudu'],
                                ['science-storage', 'Penyimpanan lab', '#e9edf1', 'Lemari alat dan bahan praktikum'],
    ];
    $digitalDesignColors = [];
    $digitalDesignStrokeColors = [];
    $digitalDesignDarken = static function ($hex): string {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) return '#475569';
        $channels = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        return sprintf('#%02x%02x%02x', ...array_map(static fn ($channel) => (int) round($channel * .72), $channels));
    };
    foreach ($digitalDesignOptions as [$designValue, $designLabel, $designColor, $designHint]) {
        $digitalDesignColors[$designValue] = $designColor;
        $digitalDesignStrokeColors[$designValue] = $designValue === 'default'
            ? '#6684b4'
            : $digitalDesignDarken($designColor);
    }


    // MapElement room/facility dapat menjadi dua record untuk satu objek fisik.
    // Identitas visual harus memakai room_id + nama ternormalisasi + geometri,
    // bukan room_id saja, karena satu Room dapat memiliki fasilitas anak yang
    // berbeda (contoh: TAMAN ANGGREK di dalam LAPANGAN UPACARA).
    $normalizeDigitalVisualName = static function ($value): string {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');
        return preg_replace('/[^a-z0-9]+/u', '', $value) ?: '';
    };

    // Render label lines in Blade as a safe first paint. JavaScript refines the
    // same layout after load/resize, but the map is readable even before JS runs.
    $digitalLabelCharCount = static function ($value): int {
        $count = preg_match_all('/./us', (string) $value);
        return $count === false ? strlen((string) $value) : $count;
    };
    $digitalLabelLayout = static function ($value, $boxWidth, $boxHeight) use ($digitalLabelCharCount): array {
        $label = trim(preg_replace('/\s+/u', ' ', (string) $value));
        $boxWidth = max(8.0, (float) $boxWidth);
        $boxHeight = max(8.0, (float) $boxHeight);
        if ($label === '') {
            return ['vertical' => false, 'fontSize' => 8.0, 'lines' => [], 'lineHeight' => 9.0, 'availableWidth' => $boxWidth * .78];
        }

        $vertical = $boxWidth < 110.0 && $boxHeight > ($boxWidth * 1.55) && $digitalLabelCharCount($label) >= 7;
        $axisWidth = $vertical ? $boxHeight : $boxWidth;
        $axisHeight = $vertical ? $boxWidth : $boxHeight;
        $availableWidth = max(6.0, $axisWidth * .78);
        $availableHeight = max(6.0, $axisHeight * .72);
        $words = preg_split('/\s+/u', $label, -1, PREG_SPLIT_NO_EMPTY) ?: [$label];
        $measure = static fn (string $text, float $fontSize): float => $digitalLabelCharCount($text) * $fontSize * .56;

        for ($fontSize = 8.4; $fontSize >= 5.0; $fontSize -= .2) {
            $lineHeight = $fontSize * 1.14;
            $maxLines = max(1, (int) floor($availableHeight / $lineHeight));
            $lines = [];
            $line = '';
            foreach ($words as $word) {
                $candidate = $line !== '' ? $line . ' ' . $word : $word;
                if ($line !== '' && $measure($candidate, $fontSize) > $availableWidth) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $candidate;
                }
            }
            if ($line !== '') $lines[] = $line;

            if (count($lines) <= $maxLines) {
                return [
                    'vertical' => $vertical,
                    'fontSize' => round($fontSize, 2),
                    'lines' => $lines,
                    'lineHeight' => $lineHeight,
                    'availableWidth' => $availableWidth,
                ];
            }
        }

        // Last-resort single short line; full label remains in the SVG title.
        $fontSize = 5.0;
        $line = '';
        foreach ($words as $word) {
            $candidate = $line !== '' ? $line . ' ' . $word : $word;
            if ($line !== '' && $measure($candidate, $fontSize) > $availableWidth) break;
            $line = $candidate;
        }
        if ($line === '') $line = $words[0] ?? $label;
        if ($line !== $label) $line = rtrim($line) . '…';
        return [
            'vertical' => $vertical,
            'fontSize' => $fontSize,
            'lines' => [$line],
            'lineHeight' => $fontSize * 1.14,
            'availableWidth' => $availableWidth,
        ];
    };
    $visualIdentityGroups = [];
    foreach ($elements as $element) {
        if (!in_array((string) ($element->type ?? ''), ['room', 'facility'], true)
            || empty($element->room_id)
            || !is_numeric($element->x) || !is_numeric($element->y)
            || !is_numeric($element->width) || !is_numeric($element->height)
            || (float) $element->width <= 0 || (float) $element->height <= 0) {
            continue;
        }

        $visualName = $normalizeDigitalVisualName($element->name ?: ($element->room?->name ?? ''));
        if ($visualName === '') continue;
        // Room rectangle dan facility artwork adalah dua layer berbeda yang
        // memang harus tetap ada walau namanya dan bingkainya sama. Hanya
        // duplikat dalam jenis elemen yang sama yang boleh dideduplikasi.
        $visualIdentity = implode('|', [
            (int) $element->room_id,
            (string) $element->type,
            $visualName,
            number_format((float) $element->x, 3, '.', ''),
            number_format((float) $element->y, 3, '.', ''),
            number_format((float) $element->width, 3, '.', ''),
            number_format((float) $element->height, 3, '.', ''),
        ]);
        $visualIdentityGroups[$visualIdentity][] = $element;
    }

    // Jika ada riwayat desain aktif, jadikan target terakhir yang benar-benar
    // dipakai pengguna sebagai representasi kanonis. Ini mempertahankan ID yang
    // dipakai Undo/Redo dan mencegah record lama menggambar artwork/label kedua.
    $activeDesignTargetRanks = [];
    $activeLegacyRoomTargetRanks = [];
    $historyEntries = data_get($digitalHistoryState ?? [], 'entries', []);
    $historyIndex = (int) data_get($digitalHistoryState ?? [], 'index', -1);
    if (is_array($historyEntries) && $historyIndex >= 0) {
        foreach (array_slice($historyEntries, 0, $historyIndex + 1) as $historyPosition => $historyEntry) {
            if (($historyEntry['kind'] ?? null) !== 'design-assignment-batch') continue;
            foreach (($historyEntry['rooms'] ?? []) as $historyRoom) {
                $target = $historyRoom['target'] ?? [];
                $targetId = (int) ($target['id'] ?? 0);
                if ($targetId <= 0) continue;
                if (($target['type'] ?? null) === 'map_element') {
                    $activeDesignTargetRanks[$targetId] = $historyPosition;
                } elseif (($target['type'] ?? null) === 'room') {
                    $activeLegacyRoomTargetRanks[$targetId] = $historyPosition;
                }
            }
        }
    }

    $digitalDuplicateVisualElementIds = [];
    foreach ($visualIdentityGroups as $visualGroup) {
        if (count($visualGroup) < 2) continue;
        usort($visualGroup, static function ($a, $b) use ($activeDesignTargetRanks): int {
            $idA = (int) $a->id;
            $idB = (int) $b->id;
            $historyRankA = $activeDesignTargetRanks[$idA] ?? -1;
            $historyRankB = $activeDesignTargetRanks[$idB] ?? -1;
            if ($historyRankA !== $historyRankB) return $historyRankB <=> $historyRankA;

            $updatedA = $a->updated_at ? strtotime((string) $a->updated_at) : 0;
            $updatedB = $b->updated_at ? strtotime((string) $b->updated_at) : 0;
            if ($updatedA !== $updatedB) return $updatedB <=> $updatedA;

            $zA = (int) ($a->z_index ?? 0);
            $zB = (int) ($b->z_index ?? 0);
            if ($zA !== $zB) return $zB <=> $zA;
            return $idB <=> $idA;
        });

        $canonicalId = (int) $visualGroup[0]->id;
        foreach ($visualGroup as $candidate) {
            $candidateId = (int) $candidate->id;
            if ($candidateId !== $canonicalId) $digitalDuplicateVisualElementIds[$candidateId] = true;
        }
    }

    // Beberapa fasilitas hasil AI menunjuk room_id induk yang berbeda, padahal
    // ada Room tersendiri dengan nama dan ukuran fisik yang sama. Contoh Map 3:
    // fasilitas TAMAN ANGGREK terikat ke LAPANGAN UPACARA, sedangkan Room
    // TAMAN ANGGREK sebenarnya berada di samping PARKIR. Cocokkan ke semua Room
    // (bukan hanya legacyRooms) agar aturan tetap berlaku setelah Room didigitalisasi.
    $roomsByNormalizedName = [];
    foreach (collect($rooms ?? []) as $roomRecord) {
        $roomName = $normalizeDigitalVisualName($roomRecord->name ?? '');
        if ($roomName !== '') $roomsByNormalizedName[$roomName][] = $roomRecord;
    }
    $digitalLegacyRoomIdsToSuppress = [];
    // When a misplaced AI facility is discarded, restore its matching Room row
    // as a visible base shape at the Room's real coordinates.
    $digitalLegacyVisualFallbackRoomIds = [];
    foreach ($elements as $element) {
        if (($element->type ?? null) !== 'facility'
            || empty($element->room_id)
            || !is_numeric($element->width) || !is_numeric($element->height)
            || (float) $element->width <= 0 || (float) $element->height <= 0) {
            continue;
        }

        $facilityName = $normalizeDigitalVisualName($element->name ?? '');
        $parentRoomName = $normalizeDigitalVisualName($element->room?->name ?? '');
        $facilityHasExactNamedParent = $facilityName !== ''
            && $parentRoomName === $facilityName
            && (int) $element->room_id > 0;
        foreach ($roomsByNormalizedName[$facilityName] ?? [] as $roomRecord) {
            $sameParentRoom = (int) $roomRecord->id === (int) $element->room_id;
            // Nama POS SATPAM dipakai dua Room. Jika MapElement sudah menunjuk
            // Room dengan nama yang sama, Room bernama sama yang lain bukan
            // kandidat duplikatnya. Tanpa guard ini, fasilitas barat dapat
            // terhapus saat loop membandingkannya dengan Pos Satpam timur.
            if (!$sameParentRoom && $facilityHasExactNamedParent) continue;
            if (!is_numeric($roomRecord->width) || !is_numeric($roomRecord->height)
                || (float) $roomRecord->width <= 0 || (float) $roomRecord->height <= 0) {
                continue;
            }

            $roomWidth = (float) $roomRecord->width * (1200 / 100);
            $roomHeight = (float) $roomRecord->height * (700 / 100);
            // Fasilitas yang namanya sama persis dengan Room induknya adalah
            // artwork Room tersebut, bukan kandidat duplikat Room bernama sama
            // di lokasi lain (contoh dua POS SATPAM). Bila koordinat fasilitas
            // pernah bergeser, pulihkan posisi render dari Room pemilik agar
            // desain tetap muncul dan tetap melekat pada geometri yang benar.
            if ($sameParentRoom && $facilityHasExactNamedParent) {
                if (is_numeric($roomRecord->x) && is_numeric($roomRecord->y)
                    && is_numeric($roomRecord->width) && is_numeric($roomRecord->height)) {
                    $element->setAttribute('x', (float) $roomRecord->x * (1200 / 100));
                    $element->setAttribute('y', (float) $roomRecord->y * (700 / 100));
                    $element->setAttribute('width', $roomWidth);
                    $element->setAttribute('height', $roomHeight);
                    if (!empty($roomRecord->floor)) $element->setAttribute('floor', $roomRecord->floor);
                }
                continue;
            }
            $widthDifference = abs((float) $element->width - $roomWidth) / max((float) $element->width, $roomWidth);
            $heightDifference = abs((float) $element->height - $roomHeight) / max((float) $element->height, $roomHeight);
            // For a different Room, similar dimensions are required. For the
            // exact same room_id, compare location too: same ID/name does not
            // prove that two SVG shapes are the same physical position.
            if (!$sameParentRoom && ($widthDifference > 0.15 || $heightDifference > 0.15)) continue;

            // If a facility carries the same name and almost identical size as a
            // distinct Room, but its center is far away, it is an AI duplicate
            // attached to the wrong parent Room. Keep the Room's real position;
            // do not let an old design-history entry resurrect the misplaced art.
            if (is_numeric($roomRecord->x) && is_numeric($roomRecord->y)
                && is_numeric($element->x) && is_numeric($element->y)) {
                $roomX = (float) $roomRecord->x * (1200 / 100);
                $roomY = (float) $roomRecord->y * (700 / 100);
                $facilityCenterX = (float) $element->x + ((float) $element->width / 2);
                $facilityCenterY = (float) $element->y + ((float) $element->height / 2);
                $roomCenterX = $roomX + ($roomWidth / 2);
                $roomCenterY = $roomY + ($roomHeight / 2);
                $centerDistance = hypot($facilityCenterX - $roomCenterX, $facilityCenterY - $roomCenterY);
                $misplacementThreshold = max(72.0, min(1200.0, 700.0) * .12);
                $parentRoomName = $normalizeDigitalVisualName($element->room?->name ?? '');
                $facilityOwnsSameNamedParent = $parentRoomName !== '' && $parentRoomName === $facilityName;
                // Same-ID geometry must remain at the Room row's real position;
                // if it is far away, treat it as misplaced even when names match.
                $isMisplacedSameRoom = $sameParentRoom && $centerDistance > $misplacementThreshold;
                $isMisplacedOtherRoom = !$sameParentRoom && !$facilityOwnsSameNamedParent && $centerDistance > $misplacementThreshold;
                if ($isMisplacedSameRoom || $isMisplacedOtherRoom) {
                    $digitalDuplicateVisualElementIds[(int) $element->id] = true;
                    $digitalLegacyVisualFallbackRoomIds[(int) $roomRecord->id] = true;
                    continue;
                }
            }

            // Same parent Room and near-identical placement is an actual mirror;
            // keep its facility representation and suppress the legacy drawing.
            if ($sameParentRoom) continue;

            $facilityRank = $activeDesignTargetRanks[(int) $element->id] ?? -1;
            $digitalRoomElementIdsForMatch = [];
            $roomRank = $activeLegacyRoomTargetRanks[(int) $roomRecord->id] ?? -1;
            foreach ($elements as $possibleRoomElement) {
                if (($possibleRoomElement->type ?? null) === 'room'
                    && (int) ($possibleRoomElement->room_id ?? 0) === (int) $roomRecord->id) {
                    $possibleId = (int) $possibleRoomElement->id;
                    $digitalRoomElementIdsForMatch[] = $possibleId;
                    $roomRank = max($roomRank, $activeDesignTargetRanks[$possibleId] ?? -1);
                }
            }

            if ($facilityRank >= 0 && $facilityRank > $roomRank) {
                // Pengguna memang terakhir mengedit fasilitas ini: pertahankan
                // fasilitas sebagai kanonis dan sembunyikan representasi Room.
                $digitalLegacyRoomIdsToSuppress[(int) $roomRecord->id] = true;
                foreach ($digitalRoomElementIdsForMatch as $duplicateRoomElementId) {
                    $digitalDuplicateVisualElementIds[$duplicateRoomElementId] = true;
                }
            } else {
                // Default aman: pertahankan Room dengan identitas/ukuran yang
                // sesuai dan buang fasilitas AI yang salah menempel ke Room induk.
                $digitalDuplicateVisualElementIds[(int) $element->id] = true;
            }
        }
    }

    // Susun elemen bertingkat: bidang/ruang induk digambar lebih dahulu,
    // kemudian fasilitas anak yang benar-benar berada di dalam batasnya.
    // Ini mencegah artwork anak tersapu oleh bidang induk yang dirender sesudahnya.
    $originalElementOrder = [];
    foreach ($elements->values() as $position => $element) $originalElementOrder[(int) $element->id] = $position;
    $elements = $elements
        ->reject(fn ($element) => isset($digitalDuplicateVisualElementIds[(int) $element->id]))
        ->sort(static function ($a, $b) use ($originalElementOrder): int {
            $zA = (int) ($a->z_index ?? 0);
            $zB = (int) ($b->z_index ?? 0);
            if ($zA !== $zB) return $zA <=> $zB;

            $roomA = (int) ($a->room_id ?? 0);
            $roomB = (int) ($b->room_id ?? 0);
            $visualTypes = ['room', 'facility'];
            if ($roomA > 0 && $roomA === $roomB
                && in_array((string) $a->type, $visualTypes, true)
                && in_array((string) $b->type, $visualTypes, true)
                && is_numeric($a->x) && is_numeric($a->y) && is_numeric($a->width) && is_numeric($a->height)
                && is_numeric($b->x) && is_numeric($b->y) && is_numeric($b->width) && is_numeric($b->height)) {
                $ax = (float) $a->x; $ay = (float) $a->y; $aw = (float) $a->width; $ah = (float) $a->height;
                $bx = (float) $b->x; $by = (float) $b->y; $bw = (float) $b->width; $bh = (float) $b->height;
                $aContainsB = $aw > $bw + .01 && $ah > $bh + .01
                    && $ax <= $bx + .01 && $ay <= $by + .01
                    && $ax + $aw >= $bx + $bw - .01 && $ay + $ah >= $by + $bh - .01;
                $bContainsA = $bw > $aw + .01 && $bh > $ah + .01
                    && $bx <= $ax + .01 && $by <= $ay + .01
                    && $bx + $bw >= $ax + $aw - .01 && $by + $bh >= $ay + $ah - .01;
                if ($aContainsB) return -1;
                if ($bContainsA) return 1;
            }

            return ($originalElementOrder[(int) $a->id] ?? 0) <=> ($originalElementOrder[(int) $b->id] ?? 0);
        })
        ->values();

    $roomsByIdForDigitalMirror = collect($rooms ?? [])->keyBy(fn ($roomRecord) => (int) $roomRecord->id);
    $digitalElementMatchesRoomGeometry = static function ($element, $roomRecord) use ($canvasWidth, $canvasHeight): bool {
        if (!$roomRecord
            || !is_numeric($roomRecord->x) || !is_numeric($roomRecord->y)
            || !is_numeric($roomRecord->width) || !is_numeric($roomRecord->height)
            || !is_numeric($element->x) || !is_numeric($element->y)
            || !is_numeric($element->width) || !is_numeric($element->height)) return false;
        $expectedX = (float) $roomRecord->x * (1200 / 100);
        $expectedY = (float) $roomRecord->y * (700 / 100);
        $expectedWidth = (float) $roomRecord->width * (1200 / 100);
        $expectedHeight = (float) $roomRecord->height * (700 / 100);
        if ($expectedWidth <= 0 || $expectedHeight <= 0 || (float) $element->width <= 0 || (float) $element->height <= 0) return false;
        $widthDifference = abs((float) $element->width - $expectedWidth) / max((float) $element->width, $expectedWidth);
        $heightDifference = abs((float) $element->height - $expectedHeight) / max((float) $element->height, $expectedHeight);
        $centerDistance = hypot(
            ((float) $element->x + ((float) $element->width / 2)) - ($expectedX + ($expectedWidth / 2)),
            ((float) $element->y + ((float) $element->height / 2)) - ($expectedY + ($expectedHeight / 2))
        );
        $positionTolerance = max(24.0, min(1200.0, 700.0) * .035);
        return $widthDifference <= .15 && $heightDifference <= .15 && $centerDistance <= $positionTolerance;
    };
    $digitalRoomElementIds = $elements
        ->filter(fn ($element) => ($element->type ?? null) === 'room' && !empty($element->room_id))
        ->filter(fn ($element) => $digitalElementMatchesRoomGeometry($element, $roomsByIdForDigitalMirror->get((int) $element->room_id)))
        ->map(fn ($element) => (int) $element->room_id)
        ->unique()
        ->flip();
    $digitalFacilityIdentityKeys = $elements
        ->filter(fn ($element) => ($element->type ?? null) === 'facility' && !empty($element->room_id))
        ->filter(function ($element) use ($roomsByIdForDigitalMirror, $normalizeDigitalVisualName, $digitalElementMatchesRoomGeometry) {
            $parentRoom = $roomsByIdForDigitalMirror->get((int) $element->room_id);
            if (!$parentRoom) return false;
            $facilityName = $normalizeDigitalVisualName($element->name ?? '');
            $parentName = $normalizeDigitalVisualName($parentRoom->name ?? '');
            return ($facilityName !== '' && $facilityName === $parentName)
                || $digitalElementMatchesRoomGeometry($element, $parentRoom);
        })
        ->mapWithKeys(function ($element) use ($normalizeDigitalVisualName) {
            $name = $normalizeDigitalVisualName($element->name ?? '');
            return $name !== '' ? [((int) $element->room_id) . '|' . $name => true] : [];
        });
?>

<div class="digital-editor-page max-w-[1600px] mx-auto p-6">

    {{-- Header --}}
    <div class="digital-editor-header bg-white rounded-2xl border shadow-sm p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.maps.index') }}"
                    class="px-3 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700"
                >
                    ←
                </a>

                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Editor Denah Digital
                    </h1>

                    <p class="text-sm text-gray-500 mt-1">
                        {{ $map->name }}

                        <?php if ($map->year): ?>
                            · {{ $map->year }}
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">

                <div class="px-4 py-2 bg-blue-50 text-blue-700 rounded-lg text-sm font-semibold">
                    {{ $rooms->count() }} Room
                </div>

                <div class="px-4 py-2 bg-green-50 text-green-700 rounded-lg text-sm font-semibold">
                    {{ $elements->count() }} Element
                </div>
            </div>
        </div>
    </div>


    {{-- Editor --}}
    <div class="digital-editor-shell grid grid-cols-1 gap-4">

        {{-- Canvas --}}
        <section id="digital-editor-canvas" class="digital-editor-canvas bg-white rounded-2xl border shadow-sm p-5">

            <div class="digital-editor-canvas-header flex items-center justify-between mb-4">
                <div class="digital-editor-heading-copy">
                    <h2 class="text-lg font-bold text-gray-800">Denah Sekolah</h2>
                    <p class="text-sm text-gray-500">Atur posisi ruangan dan elemen denah sekolah.</p>
                </div>
                <aside id="digital-editor-tools-sidebar" class="digital-editor-sidebar" aria-label="Alat editor denah">
<details id="digital-tools-drawer" class="digital-tools-drawer">
                <summary class="digital-tools-trigger">
                    <span class="digital-tools-trigger-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h10M4 17h16"/><circle cx="18" cy="12" r="2"/></svg></span>
                    <span class="digital-tools-trigger-copy"><strong>Alat editor</strong><small>Pilih alat untuk mengubah denah</small></span>
                    <span class="digital-tools-trigger-caret" aria-hidden="true">⌄</span>
                </summary>
                <div class="digital-tools-popover">


            <h2 class="text-lg font-bold text-gray-800">Alat</h2>
            <p class="text-sm text-gray-500 mt-1">Pilih alat untuk menambahkan atau mengatur elemen denah.</p>

            <div class="digital-tools-quickbar" aria-label="Alat utama denah">
                <div class="digital-tool-group">
                    <p class="text-xs font-bold text-gray-400 uppercase mb-2">Pemilihan</p>
                    <button type="button" id="select-tool" class="w-full text-left px-4 py-3 rounded-xl border border-slate-200 bg-white text-slate-700 font-semibold">
                        <svg class="digital-tool-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3.5 18.5 14l-6.1.8-2.7 5.7L5 3.5Z"/><path d="m12.4 14.8 3.2 5.1"/></svg><span>Pilih</span>
                    </button>
                </div>

                <div class="digital-tool-group">
                    <p class="text-xs font-bold text-gray-400 uppercase mb-2">Tambah elemen</p>
                    <div class="digital-tool-buttons">
                        <button type="button" class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50" data-tool="room">
                            <svg class="digital-tool-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="5" width="16" height="14" rx="1.5"/></svg><span>Tambah Ruangan</span>
                        </button>
                        <button type="button" class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50" data-tool="corridor">
                            <svg class="digital-tool-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18M3 19h18M6 12h12m-4-4 4 4-4 4"/></svg><span>Tambah Koridor</span>
                        </button>
                        <button type="button" class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50" data-tool="stairs">
                            <svg class="digital-tool-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19h4v-4h4v-4h4V7h4"/><path d="M4 19V5"/></svg><span>Tambah Tangga</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Room creation / mapping panel --}}
            <div id="room-tool-panel" class="hidden mt-6 p-4 rounded-xl border bg-blue-50">
                <p class="text-sm font-bold text-gray-800">Buat atau Hubungkan Ruangan</p>
                <p class="text-xs text-gray-500 mt-1">Gambar batas ruangan pada denah, lalu isi informasinya. Dinding pada keempat sisi dibuat otomatis; pintu awal dibuat bila diperlukan.</p>

                <label class="block mt-3 text-xs font-semibold text-gray-600" for="room-create-mode">Mode Ruangan</label>
                <select id="room-create-mode" class="mt-1 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                    <option value="new" selected>Buat Ruangan Baru</option>
                    <option value="existing">Hubungkan Ruangan yang Ada</option>
                </select>

                <div id="new-room-fields" class="mt-3 space-y-2">
                    <label class="block text-xs font-semibold text-gray-600" for="room-new-name">Nama Ruangan *</label>
                    <input id="room-new-name" type="text" maxlength="255" placeholder="Contoh: Laboratorium Komputer" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600" for="room-new-code">Kode Ruangan</label>
                            <input id="room-new-code" type="text" maxlength="50" placeholder="Lab. Komputer" class="mt-1 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                            <p class="mt-1 text-[10px] text-gray-500">Kode harus unik dalam denah ini.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600" for="room-new-floor">Lantai *</label>
                            <select id="room-new-floor" class="mt-1 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                                <option value="Lantai 1">Lantai 1</option>
                                <option value="Lantai 2">Lantai 2</option>
                            </select>
                        </div>
                    </div>
                    <label class="block text-xs font-semibold text-gray-600" for="room-new-function">Fungsi Ruangan</label>
                    <input id="room-new-function" type="text" maxlength="255" placeholder="Contoh: Kegiatan belajar mengajar" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                    <label class="block text-xs font-semibold text-gray-600" for="room-new-capacity">Kapasitas</label>
                    <input id="room-new-capacity" type="number" min="0" max="5000" placeholder="Jumlah orang" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                    <label class="block text-xs font-semibold text-gray-600" for="room-new-description">Deskripsi</label>
                    <textarea id="room-new-description" rows="2" maxlength="5000" placeholder="Informasi singkat ruangan" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm"></textarea>
                    <div class="mt-3">
                        @include('admin.rooms.partials.custom-fields-editor', ['customFields' => $sharedRoomIdentityFields ?? []])
                    </div>
                    <label class="block text-xs font-semibold text-gray-600" for="room-new-facilities">Fasilitas (pisahkan dengan koma atau baris baru)</label>
                    <textarea id="room-new-facilities" rows="2" maxlength="4000" placeholder="Meja, kursi, komputer" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm"></textarea>
                    <label class="flex items-start gap-2 text-xs text-gray-700"><input id="room-new-requires-door" type="checkbox" checked class="mt-0.5 rounded border-gray-300"><span>Buat satu pintu awal otomatis (bisa diubah posisinya nanti).</span></label>
                </div>

                <?php
                    // Controller telah menjalankan RoomGeometrySynchronizer sebelum
                    // render. Room mirror valid mencakup Room lama yang bounds-nya
                    // dipulihkan dari Wall, meskipun kolom normalized Room kosong.
                    $digitalRoomIds = \App\Support\DigitalMapRoomMirrorResolver::matchingRoomIds($rooms, $elements);
                ?>
                <div id="existing-room-fields" class="hidden mt-3">
                    <label class="block text-xs font-semibold text-gray-600" for="room-select">Pilih Ruangan yang sudah ada</label>
                    <select id="room-select" class="mt-1 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm">
                        <option value="">Pilih ruangan...</option>
                        <?php foreach ($rooms as $room): ?>
                            <?php if (!in_array($room->id, $digitalRoomIds)): ?>
                                <option value="{{ $room->id }}" data-floor="{{ $room->floor ?? 'Lantai 1' }}">#{{ $room->id }} — {{ $room->name }}</option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button id="create-room-button" type="button" class="hidden mt-3 w-full px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Buat Ruangan + Dinding + Pintu</button>
                <button id="save-room-button" type="button" class="hidden mt-3 w-full px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Hubungkan Room ke Denah</button>
            </div>

            {{-- Room info ditampilkan sebagai modal dari tombol Edit pada daftar Room, bukan di sidebar. --}}
            

            {{-- Wall panel --}}
            <div
                id="wall-tool-panel"
                class="hidden mt-6 p-4 rounded-xl border bg-gray-50"
            >
                <p class="text-sm font-bold text-gray-800">
                    Wall
                </p>

                <p class="text-xs text-gray-500 mt-1">
                    Wall hasil AI otomatis diikat ke Room saat kamu menekan Terapkan AI Wall. Pilihan Room di bawah ini hanya berlaku untuk Wall yang digambar manual.
                </p>

                <label class="block mt-3 text-xs font-semibold text-gray-600" for="wall-room-select">
                    Room untuk Wall manual (opsional)
                </label>
                <select id="wall-room-select" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="">Wall umum / tidak terikat Room</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" data-floor="{{ $room->floor ?? 'Lantai 1' }}">#{{ $room->id }} — {{ $room->name }} ({{ $room->floor ?? 'Lantai 1' }})</option>
                    @endforeach
                </select>

                <label class="block mt-3 text-xs font-semibold text-gray-600">
                    Ketebalan
                </label>

                <input
                    id="wall-width"
                    type="number"
                    value="3.5"
                    min="0.5"
                    max="3.5"
                    step="0.5"
                    class="mt-1 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm"
                >

                <button
                    id="save-wall-button"
                    type="button"
                    class="hidden mt-3 w-full px-4 py-2 bg-gray-800 text-white rounded-lg text-sm font-semibold hover:bg-gray-900"
                >
                    Simpan Wall
                </button>
            </div>

            <div id="door-tool-panel" class="hidden mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-bold text-slate-800">Tambahkan Door / Gerbang</p>
                <p class="mt-1 text-xs text-slate-600">Tarik garis pada posisi pintu. Setelah dilepas, simpan atau tekan Batal untuk membuang pratinjau.</p>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <label class="text-xs font-semibold text-slate-600">Jenis
                        <select id="digital-door-type" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="door">Pintu</option><option value="gate">Gerbang</option></select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Room (opsional)
                        <select id="digital-door-room" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Belum terhubung</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" data-floor="{{ $room->floor ?? 'Lantai 1' }}">#{{ $room->id }} — {{ $room->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <button id="digital-door-save" type="button" class="hidden mt-3 w-full rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800">Simpan Door</button>
            </div>

            <div id="digital-shape-tool-panel" class="hidden mt-4 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                <p id="digital-shape-tool-title" class="text-sm font-bold text-slate-800">Template elemen</p>
                <p id="digital-shape-tool-hint" class="mt-1 text-xs text-slate-600">Template dibuat otomatis di tengah kanvas. Geser ke lokasi yang tepat lalu simpan.</p>
                <label class="mt-3 block text-xs font-semibold text-slate-600" for="digital-shape-name">Nama</label>
                <input id="digital-shape-name" type="text" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" value="">
                <label class="mt-3 block text-xs font-semibold text-slate-600" for="digital-shape-floor">Lantai</label>
                <select id="digital-shape-floor" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="Lantai 1">Lantai 1</option><option value="Lantai 2">Lantai 2</option></select>
                <button id="digital-shape-save" type="button" class="mt-3 w-full rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800">Simpan Template</button>
            </div>
            <button id="digital-tool-cancel" type="button" class="hidden mt-3 w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>

            {{-- Pengaturan latar termasuk fitur lanjutan: tetap tersedia, tetapi tidak memenuhi sidebar. --}}
            <details class="editor-foldout mt-6">
                <summary><span>Latar & tampilan denah</span><span class="text-[10px] font-semibold text-slate-400">Pengaturan lanjutan</span></summary>
                <div class="editor-foldout-content">
                <p class="text-sm font-bold text-slate-800">Latar Denah</p>
                <p class="mt-1 text-xs text-slate-500">Pilih gaya untuk langsung mengubah tampilan kanvas. Unggah gambar latar sendiri bila diperlukan.</p>
                <form id="digital-background-form" action="{{ route('admin.maps.digital.background.update', $map) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    @method('PUT')
                    <label class="block text-xs font-semibold text-slate-600" for="digital-background-style">Gaya latar</label>
                    <select id="digital-background-style" name="digital_background_style" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="soft-grid" @selected(($map->digital_background_style ?? 'plain') === 'soft-grid')>Grid lembut</option>
                        <option value="plain" @selected(($map->digital_background_style ?? '') === 'plain')>Putih polos</option>
                        <option value="blueprint" @selected(($map->digital_background_style ?? '') === 'blueprint')>Blueprint biru</option>
                        <option value="paper" @selected(($map->digital_background_style ?? '') === 'paper')>Kertas hangat</option>
                        <option value="image" @selected(($map->digital_background_style ?? '') === 'image')>Gambar latar sendiri</option>
                    </select>
                    <p id="digital-background-save-status" class="min-h-4 text-[11px] text-slate-500" role="status" aria-live="polite"></p>
                    <label class="block text-xs font-semibold text-slate-600" for="digital-background-image">Unggah gambar latar (JPG, PNG, WEBP · maks. 8 MB)</label>
                    <div id="background-dropzone" class="background-dropzone">
                        <svg viewBox="0 0 24 24" width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                        <strong id="background-dropzone-title" class="text-xs">Seret gambar ke sini atau klik untuk memilih</strong>
                        <small id="background-dropzone-help" class="text-[10px] text-slate-400">Maksimal 8 MB · JPG, PNG, WEBP</small>
                        <img id="background-dropzone-preview" class="background-dropzone-preview" alt="Pratinjau gambar latar yang dipilih">
                        <input id="digital-background-image" type="file" name="background_image" accept="image/jpeg,image/png,image/webp" aria-label="Pilih gambar latar">
                    </div>
                    <?php if ($map->digital_background_image): ?>
                        <p class="text-[11px] text-emerald-700">Gambar latar tersimpan. Pilihan gaya akan diterapkan otomatis.</p>
                        <button id="remove-background-image" type="submit" name="remove_background_image" value="1" class="w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus Latar Unggahan</button>
                    <?php else: ?>
                        <p class="text-[11px] text-slate-400">Belum ada gambar latar yang diunggah.</p>
                    <?php endif; ?>
                </form>
                <?php if ($errors->has('background_image')): ?>
                    <p class="mt-2 text-xs text-red-600">{{ $errors->first('background_image') }}</p>
                <?php endif; ?>
                </div>
            </details>

            {{-- Status --}}
            <div class="editor-status-card mt-4 p-3 rounded-xl bg-gray-50 border">
                <p class="text-sm font-semibold text-gray-700">Status</p>
                <p id="editor-status" class="text-sm text-gray-500 mt-1">Pilih tool untuk mulai.</p>
            </div>



        
                </div>
            </details>

            </aside>
            </div>
            @if (($visitorActiveMap?->id ?? null) !== $map->id)
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                    <strong>Denah admin dan pengunjung berbeda.</strong>
                    Kamu sedang mengedit <strong>Denah #{{ $map->id }} — {{ $map->name }}</strong>,
                    sedangkan halaman pengunjung memakai
                    <strong>{{ $visitorActiveMap ? 'Denah #' . $visitorActiveMap->id . ' — ' . $visitorActiveMap->name : 'belum ada denah aktif' }}</strong>.
                    Aktifkan denah ini melalui <a href="{{ route('admin.maps.index') }}#map-{{ $map->id }}" class="font-bold underline">Kelola Denah</a>
                    agar tampilan pengunjung menggunakan data dan desain yang sama.
                </div>
            @endif

            {{-- Kontrol editor: pencarian, lantai, zoom, dan snap --}}
            <div class="mb-4 space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="flex min-w-[240px] flex-1 items-end gap-2">
                        <label class="min-w-0 flex-1">
                            <span class="mb-1 block text-xs font-semibold text-gray-500">Cari ruang atau fasilitas</span>
                            <input
                                id="digital-room-search"
                                type="search"
                                placeholder="Nama ruang, kode, atau fasilitas..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                            >
                        </label>
                        <button id="digital-room-search-button" type="button" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Cari</button>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <label>
                            <span class="mb-1 block text-xs font-semibold text-gray-500">Tampilan lantai</span>
                            <select id="digital-floor-filter" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                                <option value="all" selected>Semua lantai</option>
                                <?php foreach ($floors as $floor): ?>
                                    <option value="{{ $floor }}">{{ $floor }}</option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <div class="digital-history-controls" role="group" aria-label="Riwayat perubahan">
                            <span class="digital-history-caption">Riwayat</span>
                            <button id="digital-undo" type="button" title="Undo perubahan terakhir (Ctrl+Z)" aria-label="Undo perubahan terakhir" aria-keyshortcuts="Control+Z Meta+Z" disabled class="digital-history-button">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h9a7 7 0 0 1 0 14h-2"/></svg>
                                <span>Undo</span><kbd>Ctrl Z</kbd>
                            </button>
                            <button id="digital-redo" type="button" title="Redo perubahan terakhir (Ctrl+Y)" aria-label="Redo perubahan terakhir" aria-keyshortcuts="Control+Y Control+Shift+Z Meta+Shift+Z" disabled class="digital-history-button">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 14 5-5-5-5"/><path d="M20 9h-9a7 7 0 0 0 0 14h2"/></svg>
                                <span>Redo</span><kbd>Ctrl Y</kbd>
                            </button>
                        </div>
                    </div>
                </div>

                <details class="editor-foldout">
                    <summary><span>Layer & pengaturan kanvas</span><span class="text-[10px] font-semibold text-slate-400">Opsional</span></summary>
                    <div class="editor-foldout-content flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-gray-600">
                        <span class="font-bold uppercase tracking-wide text-gray-400">Layer</span>
                        <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="room" checked> Room</label>
                        <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="wall" checked> Wall</label>
                        <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="area" checked> Area</label>
                        <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="opening" checked> Opening</label>
                        <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="door" checked> Door</label>
                        <label class="inline-flex items-center gap-1.5"><input id="digital-snap-toggle" type="checkbox" checked> Snap grid 25</label>
                        <label class="inline-flex items-center gap-1.5"><input id="toggle-legacy-rooms" type="checkbox"> Tampilkan batas Room lama</label>
                    </div>
                </details>

                <section id="digital-opening-editor-panel" class="opening-editor-panel flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between" aria-label="Editor seluruh elemen Digital Map">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <strong class="text-sm text-slate-800">Editor Digital Map</strong>
                            <span id="digital-opening-editor-badge" class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">NONAKTIF</span>
                        </div>
                        <p id="digital-opening-editor-status" class="mt-0.5 text-xs text-slate-500">Mode editor mengatur pemilihan dan pengeditan seluruh objek: Room, Wall, Area, fasilitas, pintu, dan Opening.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button id="digital-opening-editor-toggle" type="button" class="opening-editor-toggle">Aktifkan Editor</button>
                        <div id="digital-opening-editor-side-actions" class="hidden flex flex-wrap items-center gap-1.5">
                            <span class="mr-1 text-[10px] font-bold uppercase tracking-wide text-slate-400">Pindah sisi</span>
                            <button type="button" class="opening-editor-side-button" data-opening-side="top">Atas</button>
                            <button type="button" class="opening-editor-side-button" data-opening-side="right">Kanan</button>
                            <button type="button" class="opening-editor-side-button" data-opening-side="bottom">Bawah</button>
                            <button type="button" class="opening-editor-side-button" data-opening-side="left">Kiri</button>
                        </div>
                    </div>
                </section>

                <p class="text-xs text-gray-400">Klik biasa untuk memilih satu Room. Tahan <strong>Ctrl</strong> lalu klik Room lain untuk menambah pilihan, atau tahan <strong>Ctrl</strong> sambil menarik kotak seleksi. Lepaskan Ctrl lalu seret salah satu Room untuk memindahkan seluruh pilihan.</p>
            </div>


            <?php
                $digitalBackgroundStyle = in_array($map->digital_background_style ?? 'plain', ['soft-grid', 'plain', 'blueprint', 'paper', 'image'], true)
                    ? ($map->digital_background_style ?? 'soft-grid') : 'soft-grid';
                $digitalBackgroundBase = match ($digitalBackgroundStyle) {
                    'plain' => '#ffffff',
                    'blueprint' => '#edf4ff',
                    'paper' => '#fbf7ef',
                    default => '#f6f4ed',
                };
                $digitalBackgroundMinor = match ($digitalBackgroundStyle) {
                    'blueprint' => '#d9e6f8',
                    'paper' => '#eee6d8',
                    default => '#e7e3d8',
                };
                $digitalBackgroundMajor = match ($digitalBackgroundStyle) {
                    'blueprint' => '#c6d8f0',
                    'paper' => '#e4dac9',
                    default => '#d1cbbb',
                };
            ?>
            <div
                id="digital-map-container"
                class="w-full rounded-xl border"
                data-background-style="{{ $digitalBackgroundStyle }}"
                style="--digital-canvas-base: {{ $digitalBackgroundBase }}; --digital-canvas-aspect: {{ max(1, (int) $canvasWidth) }} / {{ max(1, (int) $canvasHeight) }};"
            >
                <div
                    id="digital-map-workspace-plane"
                    class="{{ in_array($digitalBackgroundStyle, ['soft-grid', 'blueprint', 'paper'], true) ? 'has-workspace-grid' : 'no-workspace-grid' }}"
                    style="--digital-canvas-base: {{ $digitalBackgroundBase }}; --digital-grid-minor-color: {{ $digitalBackgroundMinor }}; --digital-grid-major-color: {{ $digitalBackgroundMajor }};"
                >
                <svg
                    id="digital-map"
                    data-map-id="{{ $map->id }}"
                    viewBox="0 0 {{ $canvasWidth }} {{ $canvasHeight }}"
                    width="{{ $canvasWidth }}"
                    height="{{ $canvasHeight }}"
                    xmlns="http://www.w3.org/2000/svg"
                    class="block" preserveAspectRatio="xMidYMid meet"
                >

                    {{-- Background bersama: style dan gambar latar juga dipakai Mode Pengunjung. --}}
                    <rect id="digital-canvas-background-base" x="0" y="0" width="{{ $canvasWidth }}" height="{{ $canvasHeight }}" fill="transparent" data-canvas-background="true" />
                    <?php if ($map->digital_background_image): ?>
                        <image id="digital-canvas-background-image" href="{{ asset('storage/' . $map->digital_background_image) }}" x="0" y="0" width="1200" height="700" preserveAspectRatio="xMidYMid slice" opacity="0.24" pointer-events="none" data-canvas-background="true" style="display:{{ $digitalBackgroundStyle === 'image' ? 'inline' : 'none' }}" />
                    <?php endif; ?>
                    <defs>
                        <pattern id="minor-grid" width="25" height="25" patternUnits="userSpaceOnUse">
                            <path id="digital-minor-grid-path" d="M 25 0 L 0 0 0 25" fill="none" stroke="{{ $digitalBackgroundMinor }}" stroke-width="0.75" />
                        </pattern>
                        <pattern id="major-grid" width="125" height="125" patternUnits="userSpaceOnUse">
                            <rect width="125" height="125" fill="url(#minor-grid)" />
                            <path id="digital-major-grid-path" d="M 125 0 L 0 0 0 125" fill="none" stroke="{{ $digitalBackgroundMajor }}" stroke-width="1" />
                        </pattern>
                    </defs>
                    <rect id="digital-canvas-background-grid" x="0" y="0" width="{{ $canvasWidth }}" height="{{ $canvasHeight }}" fill="url(#major-grid)" data-canvas-background="true" style="display:none" />

                    {{-- Legacy rooms --}}
                    <g id="rooms-layer">
                        <?php foreach ($legacyRooms as $room): ?>
                            <?php
                                $legacyRoomNameKey = ((int) $room->id) . '|' . $normalizeDigitalVisualName($room->name ?? '');
                                $hasSavedDigitalRoomMirror = $digitalRoomElementIds->has((int) $room->id);
                                $hasDigitalFacilityMirror = $digitalFacilityIdentityKeys->has($legacyRoomNameKey);
                                $hasDigitalVisualMirror = isset($digitalLegacyRoomIdsToSuppress[(int) $room->id])
                                    || $hasSavedDigitalRoomMirror
                                    || $hasDigitalFacilityMirror;
                                // Jika hanya ada Facility yang secara geometri mewakili Room,
                                // tetap render Room sebagai anchor transparan. Anchor ini
                                // menjadi identitas Room untuk marquee dan drag massal;
                                // artwork fasilitas tetap menjadi tampilan visualnya.
                                $useFacilityRoomAnchor = !$hasSavedDigitalRoomMirror && $hasDigitalFacilityMirror;
                            ?>
                            <?php if ((!$hasDigitalVisualMirror || $useFacilityRoomAnchor) && is_numeric($room->x) && is_numeric($room->y) && is_numeric($room->width) && is_numeric($room->height) && (float) $room->width > 0 && (float) $room->height > 0): ?>
                                <?php
                                    $x = ((float) $room->x / 100) * 1200;
                                    $y = ((float) $room->y / 100) * 700;
                                    $width = ((float) $room->width / 100) * 1200;
                                    $height = ((float) $room->height / 100) * 700;
                                    $roomSearchText = strtolower(($room->name ?? '') . ' ' . ($room->code ?? '') . ' ' . ($room->function ?? ''));
                                    $isOutdoorArea = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padma\s*sana|padmasana|sepeda|sampah/i', $roomSearchText) === 1;
                                    $showLegacyRoomLabel = !$useFacilityRoomAnchor && (($room->label_visible ?? true) || isset($digitalLegacyVisualFallbackRoomIds[(int) $room->id]));
                                ?>

                                <g
                                    class="legacy-room digital-designable-element bulk-map-selectable {{ $isOutdoorArea ? 'legacy-area-room' : 'legacy-indoor-room' }} {{ isset($digitalLegacyVisualFallbackRoomIds[(int) $room->id]) ? 'legacy-visual-fallback' : '' }} {{ $useFacilityRoomAnchor ? 'legacy-room-mirror-anchor' : '' }}"
                                    data-bulk-type="room"
                                    data-bulk-id="{{ $room->id }}"
                                    data-layer="room"
                                    data-floor="{{ $room->floor ?? 'Lantai 1' }}"
                                    data-room-id="{{ $room->id }}"
                                    data-room-name="{{ $room->name }}"
                                    data-element-type="room"
                                    data-element-name="{{ $room->name }}"
                                    data-label-visible="{{ ($room->label_visible ?? true) ? '1' : '0' }}"
                                    data-metadata="{}"
                                >
                                <rect
                                    x="{{ $x }}"
                                    y="{{ $y }}"
                                    width="{{ max($width, 20) }}"
                                    height="{{ max($height, 20) }}"
                                    rx="3"
                                    fill="{{ $useFacilityRoomAnchor ? 'transparent' : '#e2e8f0' }}"
                                    fill-opacity="{{ $useFacilityRoomAnchor ? '0' : '0.24' }}"
                                    stroke="{{ $useFacilityRoomAnchor ? 'transparent' : '#94a3b8' }}"
                                    stroke-width="{{ $useFacilityRoomAnchor ? '0' : '1.25' }}"
                                    stroke-dasharray="{{ $useFacilityRoomAnchor ? 'none' : '5 4' }}"
                                    pointer-events="{{ $useFacilityRoomAnchor ? 'none' : 'all' }}"
                                />

                                <?php if ($showLegacyRoomLabel): ?>
                                    <?php
                                        $legacyLabel = (string) ($room->name ?: ($room->code ?? 'Room'));
                                        $legacyLabelCenterX = $x + max($width, 20) / 2;
                                        $legacyLabelCenterY = $y + max($height, 20) / 2;
                                        $legacyLabelLayout = $digitalLabelLayout($legacyLabel, max($width, 20), max($height, 20));
                                        $legacyLabelFirstY = $legacyLabelCenterY - ((count($legacyLabelLayout['lines']) - 1) * $legacyLabelLayout['lineHeight']) / 2;
                                    ?>
                                    <text class="digital-map-label"
                                        data-full-label="{{ $legacyLabel }}"
                                        x="{{ $legacyLabelCenterX }}" y="{{ $legacyLabelCenterY }}"
                                        font-size="{{ $legacyLabelLayout['fontSize'] }}" font-family="Arial, sans-serif"
                                        font-weight="600" text-anchor="middle" dominant-baseline="central"
                                        fill="#64748b" pointer-events="none"
                                        @if($legacyLabelLayout['vertical']) transform="rotate(90 {{ $legacyLabelCenterX }} {{ $legacyLabelCenterY }})" @endif
                                    >
                                        @foreach ($legacyLabelLayout['lines'] as $lineIndex => $line)
                                            <tspan x="{{ $legacyLabelCenterX }}" y="{{ $legacyLabelFirstY + ($lineIndex * $legacyLabelLayout['lineHeight']) }}"
                                                @if($digitalLabelCharCount($line) * $legacyLabelLayout['fontSize'] * .56 > $legacyLabelLayout['availableWidth']) textLength="{{ $legacyLabelLayout['availableWidth'] }}" lengthAdjust="spacingAndGlyphs" @endif
                                            >{{ $line }}</tspan>
                                        @endforeach
                                        <title>{{ $legacyLabel }}</title>
                                    </text>
                                <?php endif; ?>
                                </g>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </g>


                    {{-- Saved digital elements --}}
                    <g id="elements-layer">
                        <?php foreach ($elements as $element): ?>

                            <?php if ($element->type === 'room'): ?>
                                <?php
                                    $roomDisplayName = (string) ($element->name ?: ($element->room?->name ?? 'Room'));
                                    $roomDesignSearchText = strtolower($roomDisplayName . ' ' . (string) ($element->room?->name ?? '') . ' ' . (string) ($element->room?->function ?? '') . ' ' . (string) data_get($element->metadata, 'description', ''));
                                    $isOutdoorDigitalRoom = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padma\s*sana|padmasana|sepeda|sampah/i', $roomDesignSearchText) === 1;
                                    $roomDefaultFill = $isOutdoorDigitalRoom ? '#c9f6dc' : '#bfdbfe';
                                    $roomDefaultStroke = $isOutdoorDigitalRoom ? '#209b61' : '#2563eb';
                                    $roomDesignValue = (string) data_get($element->metadata, 'design', 'default');
                                    $roomDesignAssetId = (int) data_get($element->metadata, 'design_asset_id', 0);
                                    $roomHasBuiltinDesign = $roomDesignAssetId < 1 && $roomDesignValue !== 'default' && isset($digitalDesignColors[$roomDesignValue]);
                                    $roomBaseFill = $roomHasBuiltinDesign ? $digitalDesignColors[$roomDesignValue] : $roomDefaultFill;
                                    $roomBaseStroke = $roomHasBuiltinDesign ? $digitalDesignStrokeColors[$roomDesignValue] : $roomDefaultStroke;
                                    $digitalRoomLabel = $roomDisplayName;
                                    $digitalRoomLabelVisible = data_get($element->metadata, 'show_label');
                                    if ($digitalRoomLabelVisible === null) $digitalRoomLabelVisible = $element->room?->label_visible ?? true;
                                    $digitalRoomLabelWidth = max(8.0, (float) ($element->width ?? 100));
                                    $digitalRoomLabelHeight = max(8.0, (float) ($element->height ?? 60));
                                    $digitalRoomLabelCenterX = (float) ($element->x ?? 0) + ($digitalRoomLabelWidth / 2);
                                    $digitalRoomLabelCenterY = (float) ($element->y ?? 0) + ($digitalRoomLabelHeight / 2);
                                    $digitalRoomLabelLayout = $digitalLabelLayout($digitalRoomLabel, $digitalRoomLabelWidth, $digitalRoomLabelHeight);
                                    $digitalRoomLabelFirstY = $digitalRoomLabelCenterY - ((count($digitalRoomLabelLayout['lines']) - 1) * $digitalRoomLabelLayout['lineHeight']) / 2;
                                ?>
                                <g
                                    class="saved-digital-room {{ $isOutdoorDigitalRoom ? 'saved-digital-room-outdoor' : 'saved-digital-room-indoor' }} digital-room-element digital-designable-element bulk-map-selectable"
                                    data-element-type="room"
                                    data-element-name="{{ $roomDisplayName }}"
                                    data-metadata="{{ json_encode($element->metadata ?? [], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                    data-bulk-type="map_element"
                                    data-bulk-id="{{ $element->id }}"
                                    data-element-id="{{ $element->id }}"
                                    data-room-id="{{ $element->room_id }}"
                                    data-design="{{ data_get($element->metadata, 'design', 'default') }}"
                                    data-design-asset-id="{{ data_get($element->metadata, 'design_asset_id', '') }}"
                                    data-room-name="{{ $roomDisplayName }}"
                                    data-label-visible="{{ $digitalRoomLabelVisible ? '1' : '0' }}"
                                    data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}"
                                    data-layer="room"
                                >
                                    <rect
                                        class="digital-room-base-rect"
                                        x="{{ $element->x ?? 0 }}"
                                        y="{{ $element->y ?? 0 }}"
                                        width="{{ $element->width ?? 100 }}"
                                        height="{{ $element->height ?? 60 }}"
                                        rx="4"
                                        fill="{{ $roomBaseFill }}"
                                        stroke="{{ $roomBaseStroke }}"
                                        stroke-width="2"
                                    />
                                    <?php $roomDesignAsset = $digitalDesignsById->get((int) data_get($element->metadata, 'design_asset_id')); ?>
                                    {{-- Semua artwork Room dibungkus agar bisa ditransformasikan bersama --}}
                                    {{-- saat drag/resize, bukan menunggu halaman dimuat ulang. --}}
                                    <g class="digital-room-art-layer" data-room-art-layer="1">
                                        <?php if ($roomDesignAsset): ?>
                                            @include('admin.digital-map.partials.custom-design-art', ['designAsset' => $roomDesignAsset, 'x' => $element->x ?? 0, 'y' => $element->y ?? 0, 'width' => $element->width ?? 100, 'height' => $element->height ?? 60, 'rotation' => data_get($element->metadata, 'design_rotation', 0), 'scale' => data_get($element->metadata, 'design_scale', 1), 'offsetX' => data_get($element->metadata, 'design_offset_x', 0), 'offsetY' => data_get($element->metadata, 'design_offset_y', 0), 'opacity' => data_get($element->metadata, 'design_opacity', 1), 'fit' => data_get($element->metadata, 'design_fit', 'cover'), 'elementId' => 'room-' . $element->id])
                                        <?php else: ?>
                                            @include('admin.digital-map.partials.design-art', [
                                                'design' => data_get($element->metadata, 'design', 'default'),
                                                'x' => $element->x ?? 0,
                                                'y' => $element->y ?? 0,
                                                'width' => $element->width ?? 100,
                                                'height' => $element->height ?? 60,
                                                'rotation' => data_get($element->metadata, 'design_rotation', 0),
                                                'scale' => data_get($element->metadata, 'design_scale', 1),
                                                'offsetX' => data_get($element->metadata, 'design_offset_x', 0),
                                                'offsetY' => data_get($element->metadata, 'design_offset_y', 0),
                                                'opacity' => data_get($element->metadata, 'design_opacity', 1),
                                                'fit' => data_get($element->metadata, 'design_fit', 'stretch'),
                                                'elementId' => $element->id,
                                            ])
                                        <?php endif; ?>
                                    </g>
                                    <rect class="design-outline" x="{{ $element->x ?? 0 }}" y="{{ $element->y ?? 0 }}" width="{{ $element->width ?? 100 }}" height="{{ $element->height ?? 60 }}" rx="4" fill="none" stroke="#2563eb" stroke-width="2" pointer-events="none" />

                                    <?php if ($digitalRoomLabelVisible): ?>
                                        <text class="digital-map-label"
                                            data-full-label="{{ $digitalRoomLabel }}"
                                            x="{{ $digitalRoomLabelCenterX }}" y="{{ $digitalRoomLabelCenterY }}"
                                            font-size="{{ $digitalRoomLabelLayout['fontSize'] }}" font-family="Arial, sans-serif"
                                            font-weight="600" fill="#334155" text-anchor="middle" dominant-baseline="central"
                                            pointer-events="none"
                                            @if($digitalRoomLabelLayout['vertical']) transform="rotate(90 {{ $digitalRoomLabelCenterX }} {{ $digitalRoomLabelCenterY }})" @endif
                                        >
                                            @foreach ($digitalRoomLabelLayout['lines'] as $lineIndex => $line)
                                                <tspan x="{{ $digitalRoomLabelCenterX }}" y="{{ $digitalRoomLabelFirstY + ($lineIndex * $digitalRoomLabelLayout['lineHeight']) }}"
                                                    @if($digitalLabelCharCount($line) * $digitalRoomLabelLayout['fontSize'] * .56 > $digitalRoomLabelLayout['availableWidth']) textLength="{{ $digitalRoomLabelLayout['availableWidth'] }}" lengthAdjust="spacingAndGlyphs" @endif
                                                >{{ $line }}</tspan>
                                            @endforeach
                                            <title>{{ $digitalRoomLabel }}</title>
                                        </text>
                                    <?php endif; ?>
                                </g>
                            <?php endif; ?>

                            <?php
                                $isSavedWall = $element->type === 'wall'
                                    && is_array($element->points)
                                    && count($element->points) >= 2;
                                $wallPoints = $isSavedWall
                                    ? collect($element->points)->map(fn ($point) => (float) ($point[0] ?? 0) . ',' . (float) ($point[1] ?? 0))->implode(' ')
                                    : '';
                                $digitalWallStrokeWidth = min((float) ($element->stroke_width ?? 3.5), 3.5);
                                if ($element->room && is_numeric($element->room->width) && is_numeric($element->room->height)) {
                                    $digitalRoomMinSidePx = min((float) $element->room->width * 12, (float) $element->room->height * 7);
                                    $digitalWallStrokeWidth = min($digitalWallStrokeWidth, $digitalRoomMinSidePx < 36 ? 1.15 : ($digitalRoomMinSidePx < 58 ? 1.55 : ($digitalRoomMinSidePx < 82 ? 2.1 : 3.5)));
                                }
                            ?>
                            <?php if ($isSavedWall): ?>
                                <?php if (count($element->points) >= 3): ?>
                                    <polygon
                                        class="saved-digital-wall bulk-map-selectable"
                                        data-layer="wall"
                                        data-element-type="wall"
                                        data-ai-wall-source="{{ data_get($element->metadata, 'ai_wall_source', '') }}"
                                        data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}"
                                        data-room-id="{{ $element->room_id ?? '' }}"
                                        data-points="{{ json_encode($element->points, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                        data-bulk-type="map_element"
                                        data-bulk-id="{{ $element->id }}"
                                        data-element-id="{{ $element->id }}"
                                        points="{{ $wallPoints }}"
                                        fill="{{ $element->fill ?? '#374151' }}"
                                        stroke="{{ $element->stroke ?? '#111827' }}"
                                        stroke-width="{{ $digitalWallStrokeWidth }}"
                                    />
                                <?php else: ?>
                                    <?php
                                        $p1 = $element->points[0];
                                        $p2 = $element->points[1];
                                    ?>
                                    <line
                                        class="saved-digital-wall bulk-map-selectable"
                                        data-layer="wall"
                                        data-element-type="wall"
                                        data-ai-wall-source="{{ data_get($element->metadata, 'ai_wall_source', '') }}"
                                        data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}"
                                        data-room-id="{{ $element->room_id ?? '' }}"
                                        data-points="{{ json_encode($element->points, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                        data-bulk-type="map_element"
                                        data-bulk-id="{{ $element->id }}"
                                        data-element-id="{{ $element->id }}"
                                        x1="{{ $p1[0] }}"
                                        y1="{{ $p1[1] }}"
                                        x2="{{ $p2[0] }}"
                                        y2="{{ $p2[1] }}"
                                        stroke="{{ $element->stroke ?? '#374151' }}"
                                        stroke-width="{{ $digitalWallStrokeWidth }}"
                                        stroke-linecap="round"
                                    />
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ($element->type === 'area' && is_array($element->points) && count($element->points) >= 3): ?>
                                <polygon
                                    class="saved-digital-area room-bound-digital-element bulk-map-selectable"
                                    data-bulk-type="map_element"
                                    data-bulk-id="{{ $element->id }}"
                                    data-layer="area"
                                    data-element-type="area"
                                    data-points="{{ json_encode($element->points, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                    data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}"
                                    data-room-id="{{ $element->room_id ?? '' }}"
                                    data-element-id="{{ $element->id }}"
                                    points="<?php foreach ($element->points as $point): ?>{{ $point[0] }},{{ $point[1] }} <?php endforeach; ?>"
                                    fill="{{ $element->fill ?? 'rgba(34, 197, 94, 0.16)' }}"
                                    stroke="{{ $element->stroke ?? '#159957' }}"
                                    stroke-width="{{ min((float) ($element->stroke_width ?? 2), 3.5) }}"
                                    stroke-dasharray="8 5"
                                />
                            <?php endif; ?>

                            <?php if (in_array($element->type, ['corridor', 'stairs', 'facility', 'label'], true) && $element->x !== null && $element->y !== null): ?>
                                <?php
                                    /* data-dsm-facility-label-fallback */
                                    $displayName = trim((string) ($element->name ?? ''));
                                    if ($displayName === '') $displayName = trim((string) data_get($element->metadata, 'label', ''));
                                    if ($displayName === '') $displayName = trim((string) data_get($element->metadata, 'name', ''));
                                    if ($displayName === '') $displayName = trim((string) ($element->room?->name ?? ''));
                                    $displayText = strtolower($displayName . ' ' . (string) ($element->room?->name ?? '') . ' ' . (string) ($element->room?->function ?? '') . ' ' . (string) data_get($element->metadata, 'description', ''));
                                    $isOutdoorFacility = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padma\s*sana|padmasana|sepeda|sampah/i', $displayText) === 1;
                                    $facilityDefaultFill = $isOutdoorFacility ? '#c9f6dc' : '#bfdbfe';
                                    $facilityDefaultStroke = $isOutdoorFacility ? '#209b61' : '#2563eb';
                                    $facilityDesignValue = (string) data_get($element->metadata, 'design', 'default');
                                    $facilityDesignAssetId = (int) data_get($element->metadata, 'design_asset_id', 0);
                                    $facilityHasBuiltinDesign = $facilityDesignAssetId < 1 && $facilityDesignValue !== 'default' && isset($digitalDesignColors[$facilityDesignValue]);
                                    $facilityBaseFill = $facilityHasBuiltinDesign ? $digitalDesignColors[$facilityDesignValue] : $facilityDefaultFill;
                                    $facilityBaseStroke = $facilityHasBuiltinDesign ? $digitalDesignStrokeColors[$facilityDesignValue] : $facilityDefaultStroke;
                                    $displayClass = match ($element->type) {
                                        'facility' => $isOutdoorFacility ? 'saved-digital-facility saved-digital-facility-outdoor' : 'saved-digital-facility saved-digital-facility-indoor',
                                        'corridor' => 'saved-digital-corridor',
                                        'stairs' => 'saved-digital-stairs',
                                        default => 'saved-digital-label',
                                    };
                                    $displayLabelVisible = data_get($element->metadata, 'show_label');
                                    // Label fasilitas adalah properti fasilitas itu sendiri; jangan
                                    // ikut hilang hanya karena label Room induknya disembunyikan.
                                    if ($displayLabelVisible === null) {
                                        $displayLabelVisible = $element->type === 'facility'
                                            ? true
                                            : ($element->room?->label_visible ?? true);
                                    }
                                    // Koridor dan tangga adalah simbol geometri, bukan ruang berlabel.
                                    if (in_array($element->type, ['corridor', 'stairs'], true)) $displayLabelVisible = false;
                                    $displayX = (float) $element->x;
                                    $displayY = (float) $element->y;
                                    $displayWidth = max(8.0, (float) ($element->width ?? 80));
                                    $displayHeight = max(8.0, (float) ($element->height ?? 40));
                                    // Tangga memakai satu footprint persegi yang sama pada editor dan halaman publik.
                                    // Pertahankan pusat objek dan gunakan sisi terpanjang agar ukuran tidak
                                    // berubah hanya karena data lama tersimpan dengan rasio width/height berbeda.
                                    if ($element->type === 'stairs') {
                                        $stairSize = max(16.0, max($displayWidth, $displayHeight));
                                        $displayX += ($displayWidth - $stairSize) / 2;
                                        $displayY += ($displayHeight - $stairSize) / 2;
                                        $displayWidth = $stairSize;
                                        $displayHeight = $stairSize;
                                    }
                                    $displayCenterX = $displayX + ($displayWidth / 2);
                                    $displayCenterY = $displayY + ($displayHeight / 2);
                                    $displayShapeRotation = (float) data_get($element->metadata, 'shape_rotation', 0);
                                    $displayShapeTransform = in_array($element->type, ['corridor', 'stairs'], true) && abs($displayShapeRotation) > 0.001
                                        ? 'rotate(' . $displayShapeRotation . ' ' . $displayCenterX . ' ' . $displayCenterY . ')'
                                        : null;
                                    $displayLabelLayout = $digitalLabelLayout($displayName, $displayWidth, $displayHeight);
                                    $displayLabelFirstY = $displayCenterY - ((count($displayLabelLayout['lines']) - 1) * $displayLabelLayout['lineHeight']) / 2;
                                ?>
                                <g class="{{ $displayClass }} room-bound-digital-element {{ $element->type === 'facility' ? 'digital-designable-element' : '' }} bulk-map-selectable"
                                   data-bulk-type="map_element" data-bulk-id="{{ $element->id }}"
                                   data-layer="{{ $element->type }}"
                                   data-element-type="{{ $element->type }}"
                                   data-element-id="{{ $element->id }}"
                                   data-room-id="{{ $element->room_id ?? '' }}"
                                   data-design="{{ data_get($element->metadata, 'design', 'default') }}"
                                   data-design-asset-id="{{ data_get($element->metadata, 'design_asset_id', '') }}"
                                   data-floor="{{ $element->room?->floor ?? data_get($element->metadata, 'floor', ($element->floor ?? 'Lantai 1')) }}"
                                   data-template="{{ data_get($element->metadata, 'template', $element->type) }}"
                                   data-geometry-x="{{ $displayX }}" data-geometry-y="{{ $displayY }}"
                                   data-geometry-width="{{ $displayWidth }}" data-geometry-height="{{ $displayHeight }}"
                                   data-label-visible="{{ (in_array($element->type, ['corridor', 'stairs'], true) ? false : (data_get($element->metadata, 'show_label') ?? $element->room?->label_visible ?? true)) ? '1' : '0' }}"
                                   data-element-name="{{ $displayName }}"
                                   data-metadata="{{ json_encode($element->metadata ?? [], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                                   data-shape-rotation="{{ $displayShapeRotation }}"
                                   @if($displayShapeTransform) transform="{{ $displayShapeTransform }}" @endif
                                >
                                    <?php if ($element->type !== 'label'): ?>
                                        <rect
                                            class="{{ $element->type === 'facility' ? 'digital-room-base-rect' : ($element->type === 'stairs' ? 'digital-stairs-hitbox' : ($element->type === 'corridor' ? 'digital-corridor-hitbox' : '')) }}"
                                            x="{{ $displayX }}" y="{{ $displayY }}"
                                            width="{{ $displayWidth }}" height="{{ $displayHeight }}"
                                            rx="0"
                                            @if($element->type === 'facility')
                                                fill="{{ $facilityBaseFill }}"
                                                fill-opacity="1"
                                                stroke="{{ $facilityBaseStroke }}"
                                                stroke-width="{{ $isOutdoorFacility ? '2' : '1.8' }}"
                                            @elseif(in_array($element->type, ['corridor', 'stairs'], true))
                                                fill="transparent" stroke="none" pointer-events="all"
                                            @endif
                                        />
                                    <?php endif; ?>
                                    <?php if ($element->type === 'corridor'): ?>
                                        <g class="digital-corridor-artwork" transform="translate({{ $displayX }} {{ $displayY }}) scale({{ $displayWidth / 190 }} {{ $displayHeight / 58 }})">
                                            <path class="digital-corridor-mark" d="M 8 13 H 182 M 8 45 H 182 M 32 29 H 158 M 144 18 L 158 29 L 144 40" />
                                        </g>
                                    <?php elseif ($element->type === 'stairs'): ?>
                                        <g class="digital-stairs-artwork" transform="translate({{ $displayX }} {{ $displayY }}) scale({{ $displayWidth / 170 }} {{ $displayHeight / 170 }})">
                                            <path class="digital-stairs-solid" d="M 30 146 H 51 V 125 H 72 V 104 H 93 V 83 H 114 V 62 H 135 V 41 H 164 V 68 L 57 166 H 30 Z" />
                                            <path class="digital-stairs-arrows" d="M 69 50 L 94 25 M 79 25 H 94 V 40 M 46 95 L 21 120 M 21 105 V 120 H 36" />
                                        </g>
                                    <?php endif; ?>
                                    <?php if ($element->type === 'facility'): ?>
                                        <?php $facilityDesignAsset = $digitalDesignsById->get((int) data_get($element->metadata, 'design_asset_id')); ?>
                                        <?php if ($facilityDesignAsset): ?>
                                            @include('admin.digital-map.partials.custom-design-art', ['designAsset' => $facilityDesignAsset, 'x' => $element->x, 'y' => $element->y, 'width' => $element->width ?? 80, 'height' => $element->height ?? 40, 'rotation' => data_get($element->metadata, 'design_rotation', 0), 'scale' => data_get($element->metadata, 'design_scale', 1), 'offsetX' => data_get($element->metadata, 'design_offset_x', 0), 'offsetY' => data_get($element->metadata, 'design_offset_y', 0), 'opacity' => data_get($element->metadata, 'design_opacity', 1), 'fit' => data_get($element->metadata, 'design_fit', 'cover'), 'elementId' => 'facility-' . $element->id])
                                        <?php else: ?>
                                            @include('admin.digital-map.partials.design-art', [
                                                'design' => data_get($element->metadata, 'design', 'default'),
                                                'x' => $element->x,
                                                'y' => $element->y,
                                                'width' => $element->width ?? 80,
                                                'height' => $element->height ?? 40,
                                                'rotation' => data_get($element->metadata, 'design_rotation', 0),
                                                'scale' => data_get($element->metadata, 'design_scale', 1),
                                                'offsetX' => data_get($element->metadata, 'design_offset_x', 0),
                                                'offsetY' => data_get($element->metadata, 'design_offset_y', 0),
                                                'opacity' => data_get($element->metadata, 'design_opacity', 1),
                                                'fit' => data_get($element->metadata, 'design_fit', 'stretch'),
                                                'elementId' => $element->id,
                                            ])
                                        <?php endif; ?>
                                        <rect class="design-outline" x="{{ $element->x }}" y="{{ $element->y }}" width="{{ $element->width ?? 80 }}" height="{{ $element->height ?? 40 }}" rx="4" fill="none" stroke="{{ $facilityBaseStroke }}" stroke-width="2" pointer-events="none" />
                                    <?php endif; ?>
                                    <?php if ($displayName !== '' && $displayLabelVisible): ?>
                                        <text class="digital-map-label"
                                            data-full-label="{{ $displayName }}"
                                            x="{{ $displayCenterX }}" y="{{ $displayCenterY }}"
                                            text-anchor="middle" dominant-baseline="central"
                                            font-size="{{ $displayLabelLayout['fontSize'] }}" font-family="Arial, sans-serif" font-weight="600"
                                            @if($displayLabelLayout['vertical']) transform="rotate(90 {{ $displayCenterX }} {{ $displayCenterY }})" @endif
                                        >
                                            @foreach ($displayLabelLayout['lines'] as $lineIndex => $line)
                                                <tspan x="{{ $displayCenterX }}" y="{{ $displayLabelFirstY + ($lineIndex * $displayLabelLayout['lineHeight']) }}"
                                                    @if($digitalLabelCharCount($line) * $displayLabelLayout['fontSize'] * .56 > $displayLabelLayout['availableWidth']) textLength="{{ $displayLabelLayout['availableWidth'] }}" lengthAdjust="spacingAndGlyphs" @endif
                                                >{{ $line }}</tspan>
                                            @endforeach
                                            <title>{{ $displayName }}</title>
                                        </text>
                                    <?php endif; ?>
                                </g>
                            <?php endif; ?>

                        <?php endforeach; ?>

                        {{-- Persisted openings: door/gate memakai simbol pintu yang sama dengan Mode Pengunjung. --}}
                        <?php foreach ($openings as $opening): ?>
                            <?php
                                $openingType = strtolower((string) ($opening->type ?? 'door'));
                                $openingDesignAsset = $digitalDesignsById->get((int) ($opening->design_asset_id ?? 0));
                                $isDoorSymbol = true; // Semua Opening memakai simbol pintu/bukaan, bukan garis hijau polos.
                                $hasOpeningEndpoints = is_numeric($opening->x1) && is_numeric($opening->y1) && is_numeric($opening->x2) && is_numeric($opening->y2);
                                $openingSide = strtolower((string) ($opening->side ?? 'top'));
                                if ($hasOpeningEndpoints) {
                                    $openingX1 = (float) $opening->x1 * 12;
                                    $openingY1 = (float) $opening->y1 * 7;
                                    $openingX2 = (float) $opening->x2 * 12;
                                    $openingY2 = (float) $opening->y2 * 7;
                                } elseif (is_numeric($opening->x) && is_numeric($opening->y)) {
                                    $openingCenterX = (float) $opening->x * 12;
                                    $openingCenterY = (float) $opening->y * 7;
                                    $openingSpanX = max(8, (float) ($opening->width ?? 2) * 12);
                                    $openingSpanY = max(8, (float) ($opening->height ?? 2) * 7);
                                    if (in_array($openingSide, ['left', 'right'], true)) {
                                        $openingX1 = $openingX2 = $openingCenterX;
                                        $openingY1 = $openingCenterY - ($openingSpanY / 2);
                                        $openingY2 = $openingCenterY + ($openingSpanY / 2);
                                    } else {
                                        $openingX1 = $openingCenterX - ($openingSpanX / 2);
                                        $openingX2 = $openingCenterX + ($openingSpanX / 2);
                                        $openingY1 = $openingY2 = $openingCenterY;
                                    }
                                } else {
                                    $openingX1 = $openingY1 = $openingX2 = $openingY2 = null;
                                }
                                if ($openingX1 !== null) {
                                    $doorDx = $openingX2 - $openingX1;
                                    $doorDy = $openingY2 - $openingY1;
                                    $doorLength = max(0.001, hypot($doorDx, $doorDy));
                                    $doorSymbolLength = 11.0;
                                    $doorPerpX = -$doorDy / $doorLength;
                                    $doorPerpY = $doorDx / $doorLength;
                                    if (abs($doorDx) >= abs($doorDy)) {
                                        $wantPositive = $openingSide === 'bottom';
                                        $normalSign = (($doorPerpY >= 0) === $wantPositive) ? 1 : -1;
                                    } else {
                                        $wantPositive = $openingSide === 'right';
                                        $normalSign = (($doorPerpX >= 0) === $wantPositive) ? 1 : -1;
                                    }
                                    $doorNormalX = $doorPerpX * $normalSign;
                                    $doorNormalY = $doorPerpY * $normalSign;
                                    if (strtolower((string) ($opening->swing ?? '')) === 'out') {
                                        $doorNormalX *= -1;
                                        $doorNormalY *= -1;
                                    }
                                    $doorTangentX = $doorDx / $doorLength;
                                    $doorTangentY = $doorDy / $doorLength;
                                    $doorArcStartX = $openingX1 + ($doorTangentX * $doorSymbolLength);
                                    $doorArcStartY = $openingY1 + ($doorTangentY * $doorSymbolLength);
                                    $openingRotateX = (($openingX1 + $openingX2) / 2) + ($doorNormalX * ($doorSymbolLength + 7));
                                    $openingRotateY = (($openingY1 + $openingY2) / 2) + ($doorNormalY * ($doorSymbolLength + 7));
                                    $doorLeafX = $openingX1 + ($doorNormalX * $doorSymbolLength);
                                    $doorLeafY = $openingY1 + ($doorNormalY * $doorSymbolLength);
                                    $doorCross = ($doorTangentX * ($doorLeafY - $openingY1)) - ($doorTangentY * ($doorLeafX - $openingX1));
                                    $doorSweep = $doorCross >= 0 ? 1 : 0;
                                    $doorArc = 'M ' . $doorArcStartX . ' ' . $doorArcStartY . ' A ' . $doorSymbolLength . ' ' . $doorSymbolLength . ' 0 0 ' . $doorSweep . ' ' . $doorLeafX . ' ' . $doorLeafY;
                                    $doorMidX = ($openingX1 + $openingX2) / 2;
                                    $doorMidY = ($openingY1 + $openingY2) / 2;
                                $openingDoorIconWidth = 20;
                                $openingDoorIconHeight = 10.5;
                                $openingRoomMinSidePx = ($opening->room && is_numeric($opening->room->width) && is_numeric($opening->room->height))
                                    ? min((float) $opening->room->width * 12, (float) $opening->room->height * 7) : null;
                                $openingDoorGapWidth = $openingRoomMinSidePx !== null && $openingRoomMinSidePx < 36 ? 2.8 : ($openingRoomMinSidePx !== null && $openingRoomMinSidePx < 58 ? 3.7 : ($openingRoomMinSidePx !== null && $openingRoomMinSidePx < 82 ? 4.5 : 5.5));
                                $openingDoorLeafWidth = max(1.1, $openingDoorGapWidth * 0.45);
                                $openingDoorArcWidth = max(0.7, $openingDoorGapWidth * 0.26);
                                    $openingDoorIconAngle = rad2deg(atan2($doorDy, $doorDx));
                                    $doorDoubleLeafX = $openingX2 - ($doorTangentX * $doorSymbolLength) + ($doorNormalX * $doorSymbolLength);
                                    $doorDoubleLeafY = $openingY2 - ($doorTangentY * $doorSymbolLength) + ($doorNormalY * $doorSymbolLength);
                                    $doorArcStartX2 = $openingX2 - ($doorTangentX * $doorSymbolLength);
                                    $doorArcStartY2 = $openingY2 - ($doorTangentY * $doorSymbolLength);
                                    $doorCross2 = ((-$doorTangentX) * ($doorDoubleLeafY - $openingY2)) - ((-$doorTangentY) * ($doorDoubleLeafX - $openingX2));
                                    $doorSweep2 = $doorCross2 >= 0 ? 1 : 0;
                                    $doorArc2 = 'M ' . $doorArcStartX2 . ' ' . $doorArcStartY2 . ' A ' . $doorSymbolLength . ' ' . $doorSymbolLength . ' 0 0 ' . $doorSweep2 . ' ' . $doorDoubleLeafX . ' ' . $doorDoubleLeafY;
                                    $doorOffset = 2.2;
                                    $doorSlideAX1 = $openingX1 + ($doorNormalX * $doorOffset);
                                    $doorSlideAY1 = $openingY1 + ($doorNormalY * $doorOffset);
                                    $doorSlideAX2 = $doorMidX + ($doorNormalX * $doorOffset);
                                    $doorSlideAY2 = $doorMidY + ($doorNormalY * $doorOffset);
                                    $doorSlideBX1 = $doorMidX - ($doorNormalX * $doorOffset);
                                    $doorSlideBY1 = $doorMidY - ($doorNormalY * $doorOffset);
                                    $doorSlideBX2 = $openingX2 - ($doorNormalX * $doorOffset);
                                    $doorSlideBY2 = $openingY2 - ($doorNormalY * $doorOffset);
                                    $doorFoldX = $doorMidX + ($doorNormalX * $doorSymbolLength);
                                    $doorFoldY = $doorMidY + ($doorNormalY * $doorSymbolLength);
                                    $doorFoldingPath = 'M ' . $openingX1 . ' ' . $openingY1 . ' L ' . $doorFoldX . ' ' . $doorFoldY . ' L ' . $openingX2 . ' ' . $openingY2;
                                }
                            ?>
                            <?php if ($openingX1 !== null): ?>
                                <?php if ($isDoorSymbol): ?>
                                    <g class="map-door-symbol {{ $openingType === 'opening' ? 'is-opening' : '' }} {{ $openingDesignAsset ? 'has-custom-door-art' : '' }} bulk-map-selectable"
                                       style="--door-gap-width: {{ $openingDoorGapWidth }}; --door-leaf-width: {{ $openingDoorLeafWidth }}; --door-arc-width: {{ $openingDoorArcWidth }}; --door-selected-width: {{ max(4, $openingDoorGapWidth * 1.45) }};"
                                       data-layer="door" data-floor="{{ $opening->room?->floor ?? 'Lantai 1' }}"
                                       data-bulk-type="opening" data-bulk-id="{{ $opening->id }}"
                                       data-map-id="{{ $map->id }}" data-record-id="{{ $opening->id }}"
                                       data-room-id="{{ $opening->room_id ?? '' }}" data-room-name="{{ $opening->room?->name ?? '' }}" data-wall-id="{{ $opening->wall_id ?? '' }}"
                                       data-type="{{ $openingType }}" data-side="{{ $openingSide }}" data-swing="{{ strtolower((string) ($opening->swing ?? 'in')) }}"
                                       data-door-design="{{ in_array($opening->design ?? 'standard', ['standard','sliding','double','folding','gate','glass','shutter'], true) ? ($opening->design ?? 'standard') : 'standard' }}"
                                       data-door-design-asset-id="{{ $opening->design_asset_id ?? '' }}"
                                       data-x1="{{ $opening->x1 ?? ($openingX1 / 12) }}" data-y1="{{ $opening->y1 ?? ($openingY1 / 7) }}"
                                       data-x2="{{ $opening->x2 ?? ($openingX2 / 12) }}" data-y2="{{ $opening->y2 ?? ($openingY2 / 7) }}"
                                       data-rotatable="1"
                                       data-update-url="{{ route('admin.maps.openings.update', [$map, $opening]) }}"
                                       data-design-update-url="{{ route('admin.maps.openings.update', [$map, $opening]) }}"
                                       aria-label="{{ $openingType === 'gate' ? 'Gerbang' : ($openingType === 'opening' ? 'Bukaan' : 'Pintu') }} #{{ $opening->id }}">
                                        <title>{{ $openingType === 'gate' ? 'Gerbang' : ($openingType === 'opening' ? 'Bukaan' : 'Pintu') }}{{ $opening->room?->name ? ' — ' . $opening->room->name : '' }}</title>
                                        <?php if ($openingDesignAsset): ?>
                                            <?php
                                                $openingMidX = ($openingX1 + $openingX2) / 2;
                                                $openingMidY = ($openingY1 + $openingY2) / 2;
                                                $openingImageWidth = max(16, min(42, hypot($openingX2 - $openingX1, $openingY2 - $openingY1) * 0.9));
                                                $openingImageHeight = 18;
                                                $openingImageAngle = rad2deg(atan2($openingY2 - $openingY1, $openingX2 - $openingX1));
                                $openingAssetSettings = is_array($openingDesignAsset->settings ?? null) ? $openingDesignAsset->settings : [];
                                $openingAssetScale = max(0.5, min(3, (float) ($openingAssetSettings['scale'] ?? 1)));
                                $openingAssetOffsetX = max(-40, min(40, (float) ($openingAssetSettings['offset_x'] ?? 0)));
                                $openingAssetOffsetY = max(-40, min(40, (float) ($openingAssetSettings['offset_y'] ?? 0)));
                                $openingAssetRotation = (float) ($openingAssetSettings['rotation'] ?? 0);
                                $openingAssetOpacity = max(0.15, min(1, (float) ($openingAssetSettings['opacity'] ?? 1)));
                                $openingAssetFit = in_array(($openingAssetSettings['fit'] ?? 'cover'), ['cover', 'contain', 'stretch'], true) ? ($openingAssetSettings['fit'] ?? 'cover') : 'cover';
                                $openingAssetPreserve = $openingAssetFit === 'contain' ? 'xMidYMid meet' : ($openingAssetFit === 'stretch' ? 'none' : 'xMidYMid slice');
                                $openingAssetTransform = 'translate(' . (($openingImageWidth * $openingAssetOffsetX) / 100) . ' ' . (($openingImageHeight * $openingAssetOffsetY) / 100) . ') translate(' . $openingMidX . ' ' . $openingMidY . ') rotate(' . ($openingImageAngle + $openingAssetRotation) . ') scale(' . $openingAssetScale . ') translate(-' . $openingMidX . ' -' . $openingMidY . ')';
                                            ?>
                                            <image class="map-door-custom-art" href="{{ asset('storage/' . $openingDesignAsset->path) }}"
                                                x="{{ $openingMidX - ($openingImageWidth / 2) }}" y="{{ $openingMidY - ($openingImageHeight / 2) }}"
                                                width="{{ $openingImageWidth }}" height="{{ $openingImageHeight }}" preserveAspectRatio="{{ $openingAssetPreserve }}"
                                                opacity="{{ $openingAssetOpacity }}" transform="{{ $openingAssetTransform }}" />
                                        <?php endif; ?>
                                        <g class="digital-door-wood-icon" transform="translate({{ $doorMidX }} {{ $doorMidY }}) rotate({{ $openingDoorIconAngle }})" aria-hidden="true">
                                            <rect class="door-wood-body" x="{{ -$openingDoorIconWidth / 2 }}" y="{{ -$openingDoorIconHeight / 2 }}" width="{{ $openingDoorIconWidth }}" height="{{ $openingDoorIconHeight }}" rx="1.8" />
                                            <rect class="door-wood-inset" x="{{ -$openingDoorIconWidth / 2 + 2 }}" y="{{ -$openingDoorIconHeight / 2 + 1.5 }}" width="{{ max(5, $openingDoorIconWidth - 4) }}" height="{{ max(4, $openingDoorIconHeight - 3) }}" rx="1" />
                                            <circle class="door-wood-knob" cx="{{ $openingDoorIconWidth / 2 - 3 }}" cy="0" r="1.15" />
                                        </g>
                                        <line class="map-door-gap" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}" />
                                        <path class="map-door-arc" d="{{ $doorArc }}" />
                                        <line class="map-door-leaf" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $doorLeafX }}" y2="{{ $doorLeafY }}" />
                                        <circle class="map-door-handle" cx="{{ $doorLeafX }}" cy="{{ $doorLeafY }}" r="1.5" />
                                        <line class="digital-door-secondary-leaf" x1="{{ $openingX2 }}" y1="{{ $openingY2 }}" x2="{{ $doorDoubleLeafX }}" y2="{{ $doorDoubleLeafY }}" />
                                        <path class="digital-door-secondary-arc" d="{{ $doorArc2 }}" />
                                        <line class="digital-door-sliding-a" x1="{{ $doorSlideAX1 }}" y1="{{ $doorSlideAY1 }}" x2="{{ $doorSlideAX2 }}" y2="{{ $doorSlideAY2 }}" />
                                        <line class="digital-door-sliding-b" x1="{{ $doorSlideBX1 }}" y1="{{ $doorSlideBY1 }}" x2="{{ $doorSlideBX2 }}" y2="{{ $doorSlideBY2 }}" />
                                        <path class="digital-door-extra" d="{{ $doorFoldingPath }}" />
                                        <line class="map-door-hitarea" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}" />
                                        <circle class="gate-rotate-handle" cx="{{ $openingRotateX }}" cy="{{ $openingRotateY }}" r="2.8">
                                            <title>Tarik titik ini untuk memutar bukaan</title>
                                        </circle>
                                        <circle class="opening-editor-move-handle" cx="{{ ($openingX1 + $openingX2) / 2 }}" cy="{{ ($openingY1 + $openingY2) / 2 }}" r="5.2">
                                            <title>Seret untuk memindahkan pintu ke sisi Room lain</title>
                                        </circle>
                                    </g>
                                <?php else: ?>
                                    <line class="saved-opening bulk-map-selectable"
                                          data-layer="opening" data-floor="{{ $opening->room?->floor ?? 'Lantai 1' }}"
                                          data-bulk-type="opening" data-bulk-id="{{ $opening->id }}"
                                          x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}"
                                          aria-label="Opening #{{ $opening->id }}" />
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        {{-- Data dari tabel doors lama memakai simbol pintu yang identik. --}}
                        <?php foreach ($doors as $door): ?>
                            <?php
                                $doorX1 = (float) $door->x1 * 12;
                                $doorY1 = (float) $door->y1 * 7;
                                $doorX2 = (float) $door->x2 * 12;
                                $doorY2 = (float) $door->y2 * 7;
                                $doorDx = $doorX2 - $doorX1;
                                $doorDy = $doorY2 - $doorY1;
                                $doorLength = max(0.001, hypot($doorDx, $doorDy));
                                $doorSymbolLength = 11.0;
                                $doorSide = strtolower((string) ($door->side ?? 'top'));
                                $doorPerpX = -$doorDy / $doorLength;
                                $doorPerpY = $doorDx / $doorLength;
                                if (abs($doorDx) >= abs($doorDy)) {
                                    $wantPositive = $doorSide === 'bottom';
                                    $normalSign = (($doorPerpY >= 0) === $wantPositive) ? 1 : -1;
                                } else {
                                    $wantPositive = $doorSide === 'right';
                                    $normalSign = (($doorPerpX >= 0) === $wantPositive) ? 1 : -1;
                                }
                                $doorNormalX = $doorPerpX * $normalSign;
                                $doorNormalY = $doorPerpY * $normalSign;
                                if (strtolower((string) ($door->swing ?? '')) === 'out') {
                                    $doorNormalX *= -1;
                                    $doorNormalY *= -1;
                                }
                                $doorTangentX = $doorDx / $doorLength;
                                $doorTangentY = $doorDy / $doorLength;
                                $doorArcStartX = $doorX1 + ($doorTangentX * $doorSymbolLength);
                                $doorArcStartY = $doorY1 + ($doorTangentY * $doorSymbolLength);
                                $doorRotateX = (($doorX1 + $doorX2) / 2) + ($doorNormalX * ($doorSymbolLength + 7));
                                $doorRotateY = (($doorY1 + $doorY2) / 2) + ($doorNormalY * ($doorSymbolLength + 7));
                                $doorLeafX = $doorX1 + ($doorNormalX * $doorSymbolLength);
                                $doorLeafY = $doorY1 + ($doorNormalY * $doorSymbolLength);
                                $doorCross = ($doorTangentX * ($doorLeafY - $doorY1)) - ($doorTangentY * ($doorLeafX - $doorX1));
                                $doorSweep = $doorCross >= 0 ? 1 : 0;
                                $doorArc = 'M ' . $doorArcStartX . ' ' . $doorArcStartY . ' A ' . $doorSymbolLength . ' ' . $doorSymbolLength . ' 0 0 ' . $doorSweep . ' ' . $doorLeafX . ' ' . $doorLeafY;
                                $doorMidX = ($doorX1 + $doorX2) / 2;
                                $doorMidY = ($doorY1 + $doorY2) / 2;
                                $doorIconWidth = 20;
                                $doorIconHeight = 10.5;
                                $doorRoomMinSidePx = ($door->room && is_numeric($door->room->width) && is_numeric($door->room->height))
                                    ? min((float) $door->room->width * 12, (float) $door->room->height * 7) : null;
                                $doorGapWidth = $doorRoomMinSidePx !== null && $doorRoomMinSidePx < 36 ? 2.8 : ($doorRoomMinSidePx !== null && $doorRoomMinSidePx < 58 ? 3.7 : ($doorRoomMinSidePx !== null && $doorRoomMinSidePx < 82 ? 4.5 : 5.5));
                                $doorLeafWidth = max(1.1, $doorGapWidth * 0.45);
                                $doorArcWidth = max(0.7, $doorGapWidth * 0.26);
                                $doorIconAngle = rad2deg(atan2($doorDy, $doorDx));
                                $doorDoubleLeafX = $doorX2 - ($doorTangentX * $doorSymbolLength) + ($doorNormalX * $doorSymbolLength);
                                $doorDoubleLeafY = $doorY2 - ($doorTangentY * $doorSymbolLength) + ($doorNormalY * $doorSymbolLength);
                                $doorArcStartX2 = $doorX2 - ($doorTangentX * $doorSymbolLength);
                                $doorArcStartY2 = $doorY2 - ($doorTangentY * $doorSymbolLength);
                                $doorCross2 = ((-$doorTangentX) * ($doorDoubleLeafY - $doorY2)) - ((-$doorTangentY) * ($doorDoubleLeafX - $doorX2));
                                $doorSweep2 = $doorCross2 >= 0 ? 1 : 0;
                                $doorArc2 = 'M ' . $doorArcStartX2 . ' ' . $doorArcStartY2 . ' A ' . $doorSymbolLength . ' ' . $doorSymbolLength . ' 0 0 ' . $doorSweep2 . ' ' . $doorDoubleLeafX . ' ' . $doorDoubleLeafY;
                                $doorOffset = 2.2;
                                $doorSlideAX1 = $doorX1 + ($doorNormalX * $doorOffset);
                                $doorSlideAY1 = $doorY1 + ($doorNormalY * $doorOffset);
                                $doorSlideAX2 = $doorMidX + ($doorNormalX * $doorOffset);
                                $doorSlideAY2 = $doorMidY + ($doorNormalY * $doorOffset);
                                $doorSlideBX1 = $doorMidX - ($doorNormalX * $doorOffset);
                                $doorSlideBY1 = $doorMidY - ($doorNormalY * $doorOffset);
                                $doorSlideBX2 = $doorX2 - ($doorNormalX * $doorOffset);
                                $doorSlideBY2 = $doorY2 - ($doorNormalY * $doorOffset);
                                $doorFoldX = $doorMidX + ($doorNormalX * $doorSymbolLength);
                                $doorFoldY = $doorMidY + ($doorNormalY * $doorSymbolLength);
                                $doorFoldingPath = 'M ' . $doorX1 . ' ' . $doorY1 . ' L ' . $doorFoldX . ' ' . $doorFoldY . ' L ' . $doorX2 . ' ' . $doorY2;
                                $doorDesignAsset = $digitalDesignsById->get((int) ($door->design_asset_id ?? 0));
                                $doorCustomImageWidth = 24;
                                $doorCustomImageHeight = 16;
                                $doorCustomImageAngle = rad2deg(atan2($doorDy, $doorDx));
                                $doorAssetSettings = is_array($doorDesignAsset->settings ?? null) ? $doorDesignAsset->settings : [];
                                $doorAssetScale = max(0.5, min(5, (float) ($doorAssetSettings['scale'] ?? 1)));
                                $doorAssetOffsetX = max(-100, min(100, (float) ($doorAssetSettings['offset_x'] ?? 0)));
                                $doorAssetOffsetY = max(-100, min(100, (float) ($doorAssetSettings['offset_y'] ?? 0)));
                                $doorAssetRotation = (float) ($doorAssetSettings['rotation'] ?? 0);
                                $doorAssetOpacity = max(0.15, min(1, (float) ($doorAssetSettings['opacity'] ?? 1)));
                                $doorAssetFit = in_array(($doorAssetSettings['fit'] ?? 'cover'), ['cover', 'contain', 'stretch'], true) ? ($doorAssetSettings['fit'] ?? 'cover') : 'cover';
                                $doorAssetPreserve = $doorAssetFit === 'contain' ? 'xMidYMid meet' : ($doorAssetFit === 'stretch' ? 'none' : 'xMidYMid slice');
                                $doorAssetTransform = 'translate(' . (($doorCustomImageWidth * $doorAssetOffsetX) / 100) . ' ' . (($doorCustomImageHeight * $doorAssetOffsetY) / 100) . ') translate(' . $doorMidX . ' ' . $doorMidY . ') rotate(' . ($doorCustomImageAngle + $doorAssetRotation) . ') scale(' . $doorAssetScale . ') translate(-' . $doorMidX . ' -' . $doorMidY . ')';
                            ?>
                            <g class="map-door-symbol bulk-map-selectable {{ $doorDesignAsset ? 'has-custom-door-art' : '' }}"
                               style="--door-gap-width: {{ $doorGapWidth }}; --door-leaf-width: {{ $doorLeafWidth }}; --door-arc-width: {{ $doorArcWidth }}; --door-selected-width: {{ max(4, $doorGapWidth * 1.45) }};"
                               data-layer="door" data-floor="{{ $door->room?->floor ?? 'Lantai 1' }}"
                               data-bulk-type="door" data-bulk-id="{{ $door->id }}"
                               data-map-id="{{ $map->id }}" data-record-id="{{ $door->id }}"
                               data-room-id="{{ $door->room_id ?? '' }}" data-room-name="{{ $door->room?->name ?? '' }}"
                               data-type="{{ strtolower((string) ($door->type ?? 'door')) }}" data-side="{{ $doorSide }}" data-swing="in"
                               data-door-design="{{ in_array($door->design ?? 'standard', ['standard','sliding','double','folding','gate','glass','shutter'], true) ? ($door->design ?? 'standard') : 'standard' }}"
                               data-door-design-asset-id="{{ $door->design_asset_id ?? '' }}"
                               data-x1="{{ $door->x1 }}" data-y1="{{ $door->y1 }}" data-x2="{{ $door->x2 }}" data-y2="{{ $door->y2 }}"
                               data-rotatable="1"
                               data-update-url="{{ route('admin.maps.doors.update', [$map, $door]) }}"
                               data-design-update-url="{{ route('admin.maps.doors.design.update', [$map, $door]) }}"
                               aria-label="{{ strtolower((string) ($door->type ?? 'door')) === 'gate' ? 'Gerbang' : 'Pintu' }} #{{ $door->id }}">
                                <title>Pintu{{ $door->room?->name ? ' — ' . $door->room->name : '' }}</title>
                                <?php if ($doorDesignAsset): ?>
                                    <image class="map-door-custom-art"
                                        href="{{ asset('storage/' . $doorDesignAsset->path) }}"
                                        x="{{ $doorMidX - ($doorCustomImageWidth / 2) }}"
                                        y="{{ $doorMidY - ($doorCustomImageHeight / 2) }}"
                                        width="{{ $doorCustomImageWidth }}"
                                        height="{{ $doorCustomImageHeight }}"
                                        preserveAspectRatio="{{ $doorAssetPreserve }}"
                                        opacity="{{ $doorAssetOpacity }}"
                                        transform="{{ $doorAssetTransform }}" />
                                <?php endif; ?>
                                <g class="digital-door-wood-icon" transform="translate({{ $doorMidX }} {{ $doorMidY }}) rotate({{ $doorIconAngle }})" aria-hidden="true">
                                    <rect class="door-wood-body" x="{{ -$doorIconWidth / 2 }}" y="{{ -$doorIconHeight / 2 }}" width="{{ $doorIconWidth }}" height="{{ $doorIconHeight }}" rx="1.8" />
                                    <rect class="door-wood-inset" x="{{ -$doorIconWidth / 2 + 2 }}" y="{{ -$doorIconHeight / 2 + 1.5 }}" width="{{ max(5, $doorIconWidth - 4) }}" height="{{ max(4, $doorIconHeight - 3) }}" rx="1" />
                                    <circle class="door-wood-knob" cx="{{ $doorIconWidth / 2 - 3 }}" cy="0" r="1.15" />
                                </g>
                                <line class="map-door-gap" x1="{{ $doorX1 }}" y1="{{ $doorY1 }}" x2="{{ $doorX2 }}" y2="{{ $doorY2 }}" />
                                <path class="map-door-arc" d="{{ $doorArc }}" />
                                <line class="map-door-leaf" x1="{{ $doorX1 }}" y1="{{ $doorY1 }}" x2="{{ $doorLeafX }}" y2="{{ $doorLeafY }}" />
                                <circle class="map-door-handle" cx="{{ $doorLeafX }}" cy="{{ $doorLeafY }}" r="1.5" />
                                <line class="digital-door-secondary-leaf" x1="{{ $doorX2 }}" y1="{{ $doorY2 }}" x2="{{ $doorDoubleLeafX }}" y2="{{ $doorDoubleLeafY }}" />
                                <path class="digital-door-secondary-arc" d="{{ $doorArc2 }}" />
                                <line class="digital-door-sliding-a" x1="{{ $doorSlideAX1 }}" y1="{{ $doorSlideAY1 }}" x2="{{ $doorSlideAX2 }}" y2="{{ $doorSlideAY2 }}" />
                                <line class="digital-door-sliding-b" x1="{{ $doorSlideBX1 }}" y1="{{ $doorSlideBY1 }}" x2="{{ $doorSlideBX2 }}" y2="{{ $doorSlideBY2 }}" />
                                <path class="digital-door-extra" d="{{ $doorFoldingPath }}" />
                                <line class="map-door-hitarea" x1="{{ $doorX1 }}" y1="{{ $doorY1 }}" x2="{{ $doorX2 }}" y2="{{ $doorY2 }}" />
                                <circle class="gate-rotate-handle" cx="{{ $doorRotateX }}" cy="{{ $doorRotateY }}" r="2.8">
                                    <title>Tarik titik ini untuk memutar pintu/gerbang</title>
                                </circle>
                            </g>
                        <?php endforeach; ?>
                    </g>

                    {{-- Temporary drawing --}}
                    <g id="drawing-layer"></g>

                </svg>
                </div>
                <div id="bulk-map-toolbar" class="hidden bulk-map-toolbar" role="toolbar" aria-label="Aksi item terpilih">
                    <button type="button" id="bulk-map-duplicate" data-bulk-action="duplicate" aria-label="Duplikat objek terpilih" title="Duplikat objek" hidden>
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg>
                    </button>
                    <button type="button" id="bulk-map-delete" aria-label="Hapus item terpilih" title="Hapus pilihan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                    </button>
                    <button type="button" id="bulk-map-clear" data-bulk-action="clear" aria-label="Batalkan semua pilihan" title="Batal pilih">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>
                <div id="digital-design-actions" class="digital-design-actions hidden" role="toolbar" aria-label="Desain dan rotasi objek terpilih">
                    <button id="digital-design-rotate-left" type="button" class="digital-design-action" title="Putar 90° ke kiri" aria-label="Putar 90 derajat ke kiri">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V3m0 5h5"/><path d="M5.5 8.5A8 8 0 1 1 5 15"/></svg>
                    </button>
                    <button id="digital-design-trigger" type="button" class="digital-design-trigger" title="Ganti desain objek terpilih" aria-label="Ganti desain objek terpilih">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9c0-1.2-.8-2-2-2h-1.5a1.5 1.5 0 0 1-1.2-2.4A5.8 5.8 0 0 0 12 3Z"/><circle cx="7.5" cy="10" r="1"/><circle cx="10.5" cy="6.5" r="1"/><circle cx="15" cy="7.5" r="1"/><path d="M9 16h.01M13 17h.01"/></svg>
                    </button>
                    <button id="digital-design-label-toggle" type="button" class="digital-design-action" title="Sembunyikan teks nama ruangan" aria-label="Sembunyikan atau tampilkan teks">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 18h16M7 6v12M17 6v12"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
                    </button>
                    <button id="digital-design-rotate-right" type="button" class="digital-design-action" title="Putar 90° ke kanan" aria-label="Putar 90 derajat ke kanan">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 8V3m0 5h-5"/><path d="M18.5 8.5A8 8 0 1 0 19 15"/></svg>
                    </button>
                </div>
            </div>
            <div class="flex items-center justify-end">
                <div class="digital-zoom-controls" role="group" aria-label="Kontrol zoom denah">
                    <button id="digital-zoom-out" type="button" title="Perkecil" aria-label="Perkecil">−</button>
                    <span id="digital-zoom-level">100%</span>
                    <button id="digital-zoom-in" type="button" title="Perbesar" aria-label="Perbesar">+</button>
                    <button id="digital-zoom-reset" type="button" title="Pas seluruh denah" aria-label="Pas seluruh denah">↺</button>
                    <span class="digital-zoom-divider" aria-hidden="true"></span>
                    <span class="digital-grid-caption">Grid kanvas</span>
                    <button id="digital-grid-zoom-out" type="button" title="Rapatkan grid" aria-label="Rapatkan grid">−</button>
                    <span id="digital-grid-zoom-level">100%</span>
                    <button id="digital-grid-zoom-in" type="button" title="Renggangkan grid" aria-label="Renggangkan grid">+</button>
                    <span class="digital-zoom-divider" aria-hidden="true"></span>
                    <span class="digital-grid-caption">Tambahan lebar</span>
                    <button id="digital-canvas-width-out" type="button" title="Kurangi lebar bidang denah" aria-label="Kurangi lebar bidang denah">−</button>
                    <span id="digital-canvas-width-level">{{ max(0, $canvasWidth - 1200) }} px</span>
                    <button id="digital-canvas-width-in" type="button" title="Tambah lebar bidang denah" aria-label="Tambah lebar bidang denah">+</button>
                    <span class="digital-zoom-divider" aria-hidden="true"></span>
                    <span class="digital-grid-caption">Tambahan tinggi</span>
                    <button id="digital-canvas-height-out" type="button" title="Kurangi tinggi bidang denah" aria-label="Kurangi tinggi bidang denah">−</button>
                    <span id="digital-canvas-height-level">{{ max(0, $canvasHeight - 700) }} px</span>
                    <button id="digital-canvas-height-in" type="button" title="Tambah tinggi bidang denah" aria-label="Tambah tinggi bidang denah">+</button>
                    <button id="digital-map-expand" type="button" title="Perluas kanvas" aria-label="Perluas kanvas" aria-pressed="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H3v5M16 3h5v5M3 16v5h5M21 16v5h-5"/><path d="M3 8l6-5M21 8l-6-5M3 16l6 5M21 16l-6 5"/></svg>
                        <span>Perluas kanvas</span>
                    </button>
                </div>
            </div>
            <p id="digital-canvas-help" class="digital-canvas-help">Ruang tambahan: {{ max(0, $canvasWidth - 1200) }} px ke samping dan {{ max(0, $canvasHeight - 700) }} px ke bawah. Nilai tambahan dapat dikurangi sampai 0 px. Area gambar utama 1200 × 700 px tetap dipertahankan; total canvas {{ $canvasWidth }} × {{ $canvasHeight }} px.</p>

            <div id="digital-design-modal" class="digital-design-modal hidden" role="dialog" aria-modal="true" aria-labelledby="digital-design-title" data-builtin-settings="{{ json_encode($map->digital_design_settings ?? [], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                <div class="digital-design-dialog">
                    <header class="digital-design-header">
                        <div class="min-w-0">
                            <h3 id="digital-design-title" class="text-lg font-extrabold text-slate-800">Pilih desain ruangan</h3>
                            <p id="digital-design-subtitle" class="mt-1 text-xs text-slate-500">Pilih ilustrasi yang sesuai dengan fungsi lokasi.</p>
                        </div>
                        <button type="button" id="digital-design-close" class="digital-design-close" aria-label="Tutup" title="Tutup katalog desain" onclick="document.getElementById('digital-design-modal')?.classList.add('hidden')">×</button>
                    </header>
                    <div class="digital-design-content">
                    <section id="digital-custom-design-section" class="mt-5 rounded-xl border border-dashed border-blue-200 bg-blue-50/50 p-3">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div><h4 class="text-sm font-bold text-slate-800">Desain unggahan saya</h4><p class="text-[11px] text-slate-500">Unggah beberapa desain sekaligus. File akan tersimpan di galeri denah ini.</p></div>
                        </div>
                        <label id="digital-design-dropzone" class="mb-3 flex min-h-[88px] cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-blue-200 bg-white px-4 py-3 text-center transition hover:border-blue-400 hover:bg-blue-50">
                            <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                            <span class="text-xs font-bold text-blue-700">Tarik desain ke sini atau klik untuk memilih</span>
                            <span class="text-[10px] text-slate-500">PNG, JPG, WEBP · maksimal 8 MB per file · bisa pilih banyak</span>
                            <input id="digital-design-upload" type="file" accept="image/png,image/jpeg,image/webp" multiple class="hidden">
                        </label>
                        <div id="digital-custom-design-options" class="digital-design-options">
                            <?php foreach (collect($digitalDesigns ?? [])->filter(fn ($asset) => ($asset->category ?? 'room') === 'room') as $uploadedDesign): ?>
                                <div class="digital-design-card" data-design-card-id="{{ $uploadedDesign->id }}">
                                    <button type="button" class="digital-design-option" data-custom-design-value="{{ $uploadedDesign->id }}" data-search-text="{{ strtolower($uploadedDesign->name) }}">
                                        <img class="preview object-cover" src="{{ asset('storage/' . $uploadedDesign->path) }}" alt="" loading="lazy">
                                        <span class="min-w-0"><strong class="block truncate text-xs" data-design-name>{{ $uploadedDesign->name }}</strong><small class="block text-[10px] text-slate-500">Desain unggahan</small></span>
                                    </button>
                                    <button type="button" class="digital-design-edit" data-edit-design-id="{{ $uploadedDesign->id }}" data-edit-design-category="room" data-edit-design-name="{{ $uploadedDesign->name }}" data-edit-design-settings="{{ json_encode($uploadedDesign->settings ?? [], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}" title="Edit gambar, crop, posisi, dan nama desain" aria-label="Edit desain {{ $uploadedDesign->name }}">✎</button>
                                </div>
                            <?php endforeach; ?>
                            <?php if (collect($digitalDesigns ?? [])->filter(fn ($asset) => ($asset->category ?? 'room') === 'room')->isEmpty()): ?>
                                <p id="digital-custom-design-empty" class="col-span-full py-3 text-center text-xs text-slate-400">Belum ada desain yang diunggah.</p>
                            <?php endif; ?>
                        </div>
                        <p id="digital-design-upload-status" class="mt-2 text-xs text-slate-500" aria-live="polite"></p>
                    </section>

                    <section id="digital-door-custom-design-section" class="hidden mt-3 rounded-xl border border-dashed border-indigo-200 bg-indigo-50/50 p-3">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Unggah desain pintu / gerbang</h4>
                                <p class="text-[11px] text-slate-500">Posisinya sama seperti upload Room: di bagian paling atas sebelum pencarian dan katalog.</p>
                            </div>
                        </div>
                        <label id="digital-door-design-dropzone" class="mb-2 flex min-h-[88px] cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-indigo-200 bg-white px-4 py-3 text-center transition hover:border-indigo-400 hover:bg-indigo-50">
                            <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                            <span class="text-xs font-bold text-indigo-700">Tarik desain pintu ke sini atau klik untuk memilih</span>
                            <span class="text-[10px] text-slate-500">PNG, JPG, WEBP · maksimal 8 MB per file · bisa pilih banyak</span>
                            <input id="digital-door-design-upload" type="file" accept="image/png,image/jpeg,image/webp" multiple class="hidden">
                        </label>
                        <p id="digital-door-design-upload-status" class="mb-2 text-xs text-slate-500" aria-live="polite"></p>
                        <div id="digital-door-custom-design-options" class="digital-design-options">
                            <?php foreach (collect($digitalDesigns ?? [])->filter(fn ($asset) => ($asset->category ?? 'room') === 'door') as $uploadedDoorDesign): ?>
                                <div class="digital-design-card" data-design-card-id="{{ $uploadedDoorDesign->id }}">
                                    <button type="button" class="digital-design-option digital-design-option-door" data-door-custom-design-value="{{ $uploadedDoorDesign->id }}" data-search-text="{{ strtolower($uploadedDoorDesign->name . ' pintu gerbang') }}">
                                        <img class="preview object-contain bg-white" src="{{ asset('storage/' . $uploadedDoorDesign->path) }}" alt="" loading="lazy">
                                        <span class="min-w-0"><strong class="block truncate text-xs" data-design-name>{{ $uploadedDoorDesign->name }}</strong><small class="block text-[10px] text-slate-500">Model pintu unggahan</small></span>
                                    </button>
                                    <button type="button" class="digital-design-edit" data-edit-design-id="{{ $uploadedDoorDesign->id }}" data-edit-design-category="door" data-edit-design-name="{{ $uploadedDoorDesign->name }}" data-edit-design-settings="{{ json_encode($uploadedDoorDesign->settings ?? [], JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP) }}" title="Edit gambar, crop, posisi, dan nama model pintu" aria-label="Edit model {{ $uploadedDoorDesign->name }}">✎</button>
                                </div>
                            <?php endforeach; ?>
                            <?php if (collect($digitalDesigns ?? [])->filter(fn ($asset) => ($asset->category ?? 'room') === 'door')->isEmpty()): ?>
                                <p id="digital-door-custom-design-empty" class="col-span-full py-3 text-center text-xs text-slate-400">Belum ada model pintu yang diunggah.</p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <div class="mb-4 grid gap-3">
                        <div class="rounded-xl border border-blue-100 bg-blue-50 px-3 py-3 text-xs text-blue-900">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <strong id="digital-design-selection-count">1 objek dipilih</strong>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span id="digital-design-selection-hint">Ctrl + klik (Windows) / ⌘ + klik (Mac) untuk memilih beberapa objek.</span>
                                    <button type="button" id="digital-design-clear-selection" class="digital-design-clear-selection">Batal pilih semua</button>
                                </div>
                            </div>
                            <div id="digital-design-selected-list" class="mt-2 flex max-h-24 flex-wrap gap-1.5 overflow-y-auto" aria-live="polite">
                                <span class="digital-design-selected-chip">Belum ada rincian pilihan.</span>
                            </div>
                        </div>
                        <input id="digital-design-search" type="search" placeholder="Cari desain: WC, lapangan, kelas, taman..." class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100" autocomplete="off">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div id="digital-design-source-filters" class="digital-design-source-filters" role="group" aria-label="Filter sumber desain">
                                <button type="button" class="digital-design-source-filter is-active" data-design-source-filter="all">Semua</button>
                                <button type="button" class="digital-design-source-filter" data-design-source-filter="builtin">Desain bawaan</button>
                                <button type="button" class="digital-design-source-filter" data-design-source-filter="uploaded">Unggahan saya</button>
                            </div>
                            <span id="digital-design-result-count" class="text-[11px] text-slate-500" aria-live="polite"></span>
                        </div>
                        <p id="digital-design-search-empty" class="hidden text-xs text-slate-500">Desain tidak ditemukan. Coba kata kunci lain atau unggah desain sendiri.</p>
                    </div>
                    <div id="digital-room-design-options" class="digital-design-options">
                        <?php foreach ($digitalDesignOptions as [$designValue, $designLabel, $designColor, $designHint]): ?>
                            <div class="digital-design-builtin-card" data-builtin-design-card="{{ $designValue }}">
                                <button type="button" class="digital-design-option" data-design-value="{{ $designValue }}" data-design-fill="{{ $designColor }}" data-design-stroke="{{ $digitalDesignStrokeColors[$designValue] ?? '#475569' }}" data-search-text="{{ strtolower($designLabel . ' ' . $designHint) }}">
                                    <?php if ($designValue === 'default'): ?>
                                        <span class="preview digital-design-default-preview">Aa</span>
                                    <?php else: ?>
                                        @include('admin.digital-map.partials.design-art', [
                                            'design' => $designValue,
                                            'x' => 0, 'y' => 0, 'width' => 74, 'height' => 56,
                                            'elementId' => 'palette-' . $designValue,
                                        ])
                                    <?php endif; ?>
                                    <span class="min-w-0"><strong class="block text-xs">{{ $designLabel }}</strong><small class="block text-[10px] text-slate-500">{{ $designHint }}</small></span>
                                </button>
                                <?php if ($designValue !== 'default'): ?>
                                    <button type="button" class="digital-design-edit" data-edit-builtin-design="{{ $designValue }}" data-edit-design-name="{{ $designLabel }}" title="Edit tampilan desain bawaan {{ $designLabel }}" aria-label="Edit tampilan {{ $designLabel }}">✎</button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="digital-door-design-options" class="digital-design-options hidden">
                        <?php foreach ([['standard','Pintu ayun','#eaf3ff','Daun pintu dan busur'],['sliding','Pintu geser','#eaf3ff','Dua panel bergeser'],['double','Pintu ganda','#eaf3ff','Dua daun pintu'],['folding','Pintu lipat','#eaf3ff','Panel lipat'],['gate','Gerbang ganda','#eaf3ff','Dua daun gerbang'],['glass','Pintu kaca','#eaf3ff','Panel kaca dengan bingkai'],['shutter','Pintu gulung','#eaf3ff','Panel lipat/gulung']] as [$doorDesignValue,$doorDesignLabel,$doorDesignColor,$doorDesignHint]): ?>
                            <button type="button" class="digital-design-option digital-design-option-door" data-door-design-value="{{ $doorDesignValue }}" data-search-text="{{ strtolower($doorDesignLabel . ' ' . $doorDesignHint) }}">
                                <svg class="preview digital-door-preview" viewBox="0 0 52 42" aria-hidden="true">
                                    <path d="M5 31H47" stroke="#334155" stroke-width="3" stroke-linecap="round" />
                                    <?php if ($doorDesignValue === 'sliding' || $doorDesignValue === 'glass'): ?>
                                        <path d="M12 29V12H27V29M25 29V12H40V29" fill="none" stroke="{{ $doorDesignValue === 'glass' ? '#0ea5e9' : '#2563eb' }}" stroke-width="2" />
                                        <path d="M19 8H32M28 5L32 8L28 11" fill="none" stroke="#0ea5e9" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    <?php elseif ($doorDesignValue === 'double' || $doorDesignValue === 'gate'): ?>
                                        <path d="M8 30V10L25 30M44 30V10L27 30" fill="none" stroke="#2563eb" stroke-width="2" />
                                        <path d="M8 10A20 20 0 0 1 25 30M44 10A20 20 0 0 0 27 30" fill="none" stroke="#60a5fa" stroke-width="1.2" stroke-dasharray="2 2" />
                                    <?php elseif ($doorDesignValue === 'folding'): ?>
                                        <path d="M8 30V12L18 24L27 12L37 24L44 12V30" fill="none" stroke="#2563eb" stroke-width="2" stroke-linejoin="round" />
                                    <?php elseif ($doorDesignValue === 'shutter'): ?>
                                        <?php foreach ([12,17,22,27] as $sy): ?><path d="M9 {{ $sy }}H43" stroke="#64748b" stroke-width="2" /><?php endforeach; ?>
                                    <?php else: ?>
                                        <rect x="13" y="9" width="26" height="24" rx="2" fill="#b7793f" stroke="#70451f" stroke-width="1.7" />
                                        <rect x="16" y="12" width="20" height="18" rx="1" fill="#d39a5c" stroke="#8b572d" stroke-width="1" />
                                        <circle cx="33" cy="21" r="1.5" fill="#f8d58a" stroke="#70451f" stroke-width=".6" />
                                    <?php endif; ?>
                                </svg>
                                <span class="min-w-0"><strong class="block text-xs">{{ $doorDesignLabel }}</strong><small class="block text-[10px] text-slate-500">{{ $doorDesignHint }}</small></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p id="digital-design-status" class="mt-4 text-xs text-slate-500" aria-live="polite"></p>
                    </div>
                </div>
            </div>

            <div id="digital-design-edit-modal" class="digital-design-edit-modal hidden" role="dialog" aria-modal="true" aria-labelledby="digital-design-edit-title">
                <form id="digital-design-edit-form" class="digital-design-edit-dialog" novalidate>
                    <header class="digital-design-editor-header">
                        <div class="min-w-0">
                            <span class="text-[10px] font-extrabold uppercase tracking-[.12em] text-blue-600">Editor gambar desain</span>
                            <h3 id="digital-design-edit-title" class="mt-1 text-lg font-extrabold text-slate-800">Edit desain unggahan</h3>
                            <p class="mt-1 text-xs text-slate-500">Geser gambar langsung pada kanvas, atur crop, lalu simpan. Pengaturan berlaku untuk semua Room yang memakai desain ini.</p>
                        </div>
                        <button type="button" id="digital-design-edit-close" class="digital-design-edit-close" aria-label="Tutup editor" title="Tutup">×</button>
                    </header>

                    <div class="digital-design-editor-body">
                        <div class="digital-design-editor-workspace">
                            <div class="digital-design-canvas-toolbar">
                                <span><strong>Area pratinjau</strong> · Tarik gambar untuk menggeser posisi</span>
                                <span id="digital-design-edit-zoom-label">100%</span>
                            </div>
                            <div id="digital-design-edit-canvas" class="digital-design-edit-canvas" aria-label="Area crop gambar">
                                <svg id="digital-design-edit-preview-svg" class="digital-design-edit-preview-svg" viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label="Pratinjau crop desain">
                                    <defs><clipPath id="digital-design-edit-preview-clip"><rect x="0" y="0" width="100" height="100" /></clipPath></defs>
                                    <g clip-path="url(#digital-design-edit-preview-clip)">
                                        <g id="digital-design-edit-preview-transform">
                                            <image id="digital-design-edit-preview-image" href="" x="0" y="0" width="100" height="100" preserveAspectRatio="xMidYMid slice" />
                                        </g>
                                    </g>
                                </svg>
                                <div class="digital-design-canvas-guide" aria-hidden="true"></div>
                            </div>
                            <p id="digital-design-edit-ratio-hint" class="mt-2 text-[11px] text-slate-500">Pratinjau mengikuti rasio Room pertama yang dipilih. Batas geometri ruangan tidak akan berubah.</p>
                        </div>

                        <aside class="digital-design-edit-settings">
                            <label class="grid gap-1.5 text-xs font-semibold text-slate-600" for="digital-design-edit-name">
                                Nama desain
                                <input id="digital-design-edit-name" type="text" maxlength="120" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100" placeholder="Contoh: Lapangan upacara">
                            </label>

                            <label class="digital-design-edit-file" for="digital-design-edit-file">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                                <span class="min-w-0 flex-1"><strong class="block text-xs">Ganti gambar (opsional)</strong><small id="digital-design-edit-file-name" class="block truncate text-[10px] font-normal text-slate-500">Gunakan gambar yang sekarang</small></span>
                                <input id="digital-design-edit-file" type="file" accept="image/png,image/jpeg,image/webp" class="hidden">
                            </label>

                            <div class="digital-design-edit-control">
                                <span>Zoom / crop <output id="digital-design-edit-scale-value">100%</output></span>
                                <input id="digital-design-edit-scale" type="range" min="50" max="500" step="5" value="100">
                            </div>
                            <div class="digital-design-edit-control">
                                <span>Geser horizontal <output id="digital-design-edit-x-value">0</output></span>
                                <input id="digital-design-edit-x" type="range" min="-100" max="100" step="1" value="0">
                            </div>
                            <div class="digital-design-edit-control">
                                <span>Geser vertikal <output id="digital-design-edit-y-value">0</output></span>
                                <input id="digital-design-edit-y" type="range" min="-100" max="100" step="1" value="0">
                            </div>
                            <div class="digital-design-edit-control">
                                <span>Rotasi <output id="digital-design-edit-rotation-value">0°</output></span>
                                <input id="digital-design-edit-rotation" type="range" min="0" max="360" step="5" value="0">
                            </div>
                            <div class="digital-design-edit-control">
                                <span>Transparansi <output id="digital-design-edit-opacity-value">100%</output></span>
                                <input id="digital-design-edit-opacity" type="range" min="15" max="100" step="5" value="100">
                            </div>
                            <label class="grid gap-1.5 text-xs font-semibold text-slate-600" for="digital-design-edit-fit">
                                Mode gambar
                                <select id="digital-design-edit-fit" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700">
                                    <option value="cover">Penuhi area (crop)</option>
                                    <option value="contain">Tampilkan seluruh gambar</option>
                                    <option value="stretch">Rentangkan gambar</option>
                                </select>
                            </label>

                            <div class="digital-design-edit-reset-row">
                                <button type="button" id="digital-design-edit-reset" class="digital-design-edit-reset">↺ Reset ke asli</button>
                                <span class="text-[10px] text-slate-500">Reset diterapkan setelah disimpan.</span>
                            </div>
                            <p id="digital-design-edit-status" class="min-h-8 text-[11px] text-slate-500" aria-live="polite">Perubahan belum disimpan.</p>
                        </aside>
                    </div>

                    <footer class="digital-design-editor-footer">
                        <button type="button" id="digital-design-edit-cancel" class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" id="digital-design-edit-save" class="rounded-lg bg-blue-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-700">Simpan hasil edit</button>
                    </footer>
                </form>
            </div>

            {{-- Legend --}}
            <div class="mt-3 flex flex-wrap gap-4 text-sm text-gray-600">
                <div class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-blue-600 bg-blue-200"></span> Room digital</div>
                <div class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-blue-400 border-dashed bg-blue-100"></span> Room belum digital</div>
                <div class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-green-600 bg-green-200"></span> Area luar</div>
                <div class="flex items-center gap-2"><span class="h-1 w-5 rounded bg-gray-700"></span> Wall</div>
                <div class="flex items-center gap-2"><svg viewBox="0 0 28 18" width="25" height="17" aria-hidden="true"><path d="M3 15 A12 12 0 0 1 15 3" fill="none" stroke="#159957" stroke-width="1.5" stroke-dasharray="2 2.5"/><path d="M3 15V3" stroke="#159957" stroke-width="2.2" stroke-linecap="round"/><path d="M3 15H15" stroke="#fff" stroke-width="4"/></svg> Bukaan</div>
                <div class="flex items-center gap-2"><svg viewBox="0 0 28 18" width="25" height="17" aria-hidden="true"><path d="M3 15 A12 12 0 0 1 15 3" fill="none" stroke="#b7793f" stroke-width="1.5" stroke-dasharray="2 2.5"/><path d="M3 15V3" stroke="#8b5a2b" stroke-width="2.5" stroke-linecap="round"/><path d="M3 15H15" stroke="#fff" stroke-width="4"/></svg> Door</div>
            </div>

        </section>
    </div>

    {{-- Daftar ruangan selalu tersedia setelah area kerja denah. --}}
    @include('admin.digital-map.partials.room-manager', ['rooms' => $rooms])

</div>


<script>
    const svg = document.getElementById('digital-map');
    // Both are read by setOpeningEditorMode() before later control setup.
    // Declaring them here avoids a const temporal-dead-zone that previously
    // aborted the entire editor bootstrap on page load.
    const designModal = document.getElementById('digital-design-modal');
    const designActions = document.getElementById('digital-design-actions');
    const status = document.getElementById('editor-status');
    let openingEditorWalls = @json($openingEditorWalls);
    const openingEditorPanel = document.getElementById('digital-opening-editor-panel');
    const openingEditorToggle = document.getElementById('digital-opening-editor-toggle');
    const openingEditorBadge = document.getElementById('digital-opening-editor-badge');
    const openingEditorStatus = document.getElementById('digital-opening-editor-status');
    const openingEditorSideActions = document.getElementById('digital-opening-editor-side-actions');
    let openingEditorEnabled = false;
    const editorPreferenceKey = 'dsm-digital-editor-enabled:' + String(Number(@json($map->id)));
    function getStoredEditorMode() {
        try {
            const stored = readEditorStorage('localStorage', editorPreferenceKey);
            if (stored === 'true') return true;
            if (stored === 'false') return false;
        } catch (_) {}
        return true; // Pertahankan default Editor ON untuk pengguna baru.
    }
    let openingEditorSelected = null;
    let openingDragInteraction = null;
    let mapElementDragInteraction = null;
    let mapElementShapeInteraction = null;

    // Browser storage can be unavailable in private/restricted contexts. It is
    // only a convenience layer; failure must never stop the editor bootstrap.
    function readEditorStorage(storageName, key) {
        try { return window[storageName]?.getItem(key) ?? null; }
        catch (_) { return null; }
    }
    function writeEditorStorage(storageName, key, value) {
        try { window[storageName]?.setItem(key, String(value)); return true; }
        catch (_) { return false; }
    }
    function removeEditorStorage(storageName, key) {
        try { window[storageName]?.removeItem(key); return true; }
        catch (_) { return false; }
    }

    // Pesan sync Room dipertahankan setelah refresh otomatis agar perubahan
    // desain/area hijau yang ikut Room langsung terlihat tanpa refresh manual.
    const roomSyncNotice = readEditorStorage('sessionStorage', 'digitalmap-room-sync-notice');
    if (roomSyncNotice && status) {
        status.textContent = roomSyncNotice;
        removeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice');
    }
    const roomSyncScroll = readEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll');
    if (roomSyncScroll !== null) {
        removeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll');
        requestAnimationFrame(() => requestAnimationFrame(() => {
            window.scrollTo(0, Number(roomSyncScroll) || 0);
        }));
    }
    const tools = document.querySelectorAll('.digital-tool');
    const digitalToolsDrawer = document.getElementById('digital-tools-drawer');
    document.addEventListener('pointerdown', event => {
        if (!digitalToolsDrawer?.open) return;
        if (event.target instanceof Node && digitalToolsDrawer.contains(event.target)) return;
        digitalToolsDrawer.open = false;
    }, true);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && digitalToolsDrawer?.open) digitalToolsDrawer.open = false;
    });


    const roomToolPanel = document.getElementById('room-tool-panel');
    const roomSelect = document.getElementById('room-select');
    const saveRoomButton = document.getElementById('save-room-button');
    const createRoomButton = document.getElementById('create-room-button');
    const roomCreateMode = document.getElementById('room-create-mode');
    const newRoomFields = document.getElementById('new-room-fields');
    const existingRoomFields = document.getElementById('existing-room-fields');
    const newRoomName = document.getElementById('room-new-name');
    const newRoomCode = document.getElementById('room-new-code');
    const newRoomFloor = document.getElementById('room-new-floor');
    const newRoomFunction = document.getElementById('room-new-function');
    const newRoomCapacity = document.getElementById('room-new-capacity');
    const newRoomDescription = document.getElementById('room-new-description');
    const newRoomFacilities = document.getElementById('room-new-facilities');
    const newRoomRequiresDoor = document.getElementById('room-new-requires-door');
    const roomInfoPanel = document.getElementById('room-info-panel');
    const roomInfoSubtitle = document.getElementById('room-info-subtitle');
    const roomInfoName = document.getElementById('room-info-name');
    const roomInfoCode = document.getElementById('room-info-code');
    const roomInfoFloor = document.getElementById('room-info-floor');
    const roomInfoFunction = document.getElementById('room-info-function');
    const roomInfoCapacity = document.getElementById('room-info-capacity');
    const roomInfoDescription = document.getElementById('room-info-description');
    const roomInfoCustomFields = roomInfoPanel?.querySelector('[data-room-custom-fields-editor]');
    const newRoomCustomFields = document.querySelector('#new-room-fields [data-room-custom-fields-editor]');
    const roomInfoFacilities = document.getElementById('room-info-facilities');
    const roomInfoRequiresDoor = document.getElementById('room-info-requires-door');
    const roomInfoSaveButton = document.getElementById('room-info-save-button');
    const roomInfoDeleteButton = document.getElementById('room-info-delete-button');
    const roomInfoCloseButton = document.getElementById('room-info-close-button');
    const roomInfoData = @json($roomInfo ?? []);

    const digitalRoomFacilityStorageKey = 'digital-school-map-room-facility-options-v1';
    const digitalRoomDefaultFacilities = [
        'AC', 'Kipas Angin', 'Wi-Fi', 'Komputer', 'Laptop', 'Printer', 'Proyektor', 'Layar Proyektor',
        'Papan Tulis', 'Whiteboard', 'Meja', 'Kursi', 'Meja Siswa', 'Kursi Siswa', 'Meja Guru', 'Kursi Guru',
        'Lemari', 'Rak Buku', 'Rak Barang', 'Etalase', 'Speaker', 'Mikrofon', 'TV/Monitor', 'Televisi',
        'Meja Praktikum', 'Peralatan Laboratorium', 'Mikroskop', 'Wastafel', 'Toilet', 'Tempat Tidur Periksa',
        'Lemari Obat', 'Kotak P3K', 'CCTV', 'Tempat Sampah', 'Bak sampah', 'Tutup sampah',
        'Peralatan Olahraga', 'Ring Basket', 'Tiang Bendera', 'Pengeras Suara', 'Marka Parkir', 'Rambu Parkir',
        'Jam Dinding', 'Stop Kontak', 'Dispenser', 'Lemari Es', 'Headset', 'Papan Pengumuman', 'Rak Sepatu',
        'Tempat Cuci Tangan', 'Panggung', 'Kloset', 'Bak air', 'Gayung', 'Pintu gerbang', 'Pos satpam',
        'Garis parkir', 'Meja rapat', 'Papan informasi', 'Lemari perlengkapan'
    ];
    const uniqueDigitalFacilities = values => {
        const seen = new Set();
        return (Array.isArray(values) ? values : [])
            .filter(value => typeof value === 'string' && value.trim() !== '')
            .map(value => value.trim().slice(0, 80))
            .filter(value => {
                const key = value.toLocaleLowerCase('id-ID');
                if (seen.has(key)) return false;
                seen.add(key);
                return true;
            });
    };
    let digitalRoomCustomFacilities = [];
    try {
        const storedDigitalFacilities = JSON.parse(localStorage.getItem(digitalRoomFacilityStorageKey) || '[]');
        if (Array.isArray(storedDigitalFacilities)) digitalRoomCustomFacilities = uniqueDigitalFacilities(storedDigitalFacilities);
    } catch (error) {
        console.warn('Daftar fasilitas tambahan tidak dapat dibaca:', error);
    }
    function digitalRoomFacilityOptions(selected = []) {
        const fromRooms = Object.values(roomInfoData || {}).flatMap(room =>
            String(room?.facilities_text || '').split(/[\r\n,;]+/)
        );
        return uniqueDigitalFacilities([
            ...digitalRoomDefaultFacilities,
            ...digitalRoomCustomFacilities,
            ...fromRooms,
            ...selected,
        ]);
    }

    function setupDigitalRoomFacilityPicker(prefix, selectedValues = []) {
        const picker = document.getElementById(`${prefix}-facility-picker`);
        const summary = document.getElementById(`${prefix}-facility-summary`);
        const optionWrap = document.getElementById(`${prefix}-facility-options`);
        const customInput = document.getElementById(`${prefix}-facility-custom`);
        const addButton = document.getElementById(`${prefix}-facility-add`);
        const valueField = document.getElementById(prefix === 'room-info' ? 'room-info-facilities' : 'room-bulk-facilities');
        if (!picker || !summary || !optionWrap || !customInput || !addButton || !valueField) return null;

        const getChecked = () => Array.from(optionWrap.querySelectorAll('input[type="checkbox"]:checked')).map(input => input.value);
        const syncValue = () => {
            const checked = uniqueDigitalFacilities(getChecked());
            valueField.value = checked.join('\n');
            summary.textContent = `Pilih fasilitas (${checked.length} dipilih)`;
        };
        const render = (values = []) => {
            const selected = uniqueDigitalFacilities(values);
            const selectedSet = new Set(selected.map(value => value.toLocaleLowerCase('id-ID')));
            optionWrap.replaceChildren();
            digitalRoomFacilityOptions(selected).forEach(option => {
                const label = document.createElement('label');
                label.className = 'inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 hover:border-blue-300 hover:bg-blue-50';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = 'facility_options[]';
                checkbox.value = option;
                checkbox.checked = selectedSet.has(option.toLocaleLowerCase('id-ID'));
                checkbox.className = 'rounded border-gray-300 text-blue-600 focus:ring-blue-500';
                checkbox.addEventListener('change', syncValue);
                const text = document.createElement('span');
                text.textContent = option;
                label.append(checkbox, text);
                optionWrap.append(label);
            });
            syncValue();
        };

        if (picker.dataset.initialized !== '1') {
            addButton.addEventListener('click', () => {
                const value = customInput.value.trim().slice(0, 80);
                if (!value) return;
                const canonical = digitalRoomFacilityOptions([]).find(item => item.toLocaleLowerCase('id-ID') === value.toLocaleLowerCase('id-ID')) || value;
                if (!digitalRoomFacilityOptions([]).some(item => item.toLocaleLowerCase('id-ID') === value.toLocaleLowerCase('id-ID'))) {
                    digitalRoomCustomFacilities = uniqueDigitalFacilities([...digitalRoomCustomFacilities, value]);
                    try { localStorage.setItem(digitalRoomFacilityStorageKey, JSON.stringify(digitalRoomCustomFacilities)); } catch (_) {}
                    window.dispatchEvent(new Event('digital-room-facility-options-updated'));
                }
                render([...getChecked(), canonical]);
                customInput.value = '';
                picker.open = true;
            });
            customInput.addEventListener('keydown', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    addButton.click();
                }
            });
            window.addEventListener('digital-room-facility-options-updated', () => render(getChecked()));
            picker.dataset.initialized = '1';
        }

        const initialValues = Array.isArray(selectedValues)
            ? selectedValues
            : String(selectedValues || '').split(/[\r\n,;]+/);
        render(initialValues);
        picker.hidden = false;
        return { render, getSelected: () => uniqueDigitalFacilities(getChecked()), valueField };
    }
    const digitalHistoryUrl = @json(route('admin.maps.digital.history.update', $map));
    const digitalRoomsUrl = @json(url('/admin/maps/' . $map->id . '/digital/rooms'));
    const digitalRoomsDuplicateUrl = digitalRoomsUrl;
    const digitalRoomsBulkUrl = @json(route('admin.maps.digital.rooms.bulk-update', $map));
    const digitalRoomIdentityFieldsUrl = @json(route('admin.maps.digital.rooms.identity-fields.sync', $map));
    const digitalRoomsGeometryBulkUrl = @json(route('admin.maps.digital.rooms.geometry-bulk', $map));
    const digitalRoomsFacilitiesBulkUrl = @json(route('admin.maps.rooms.bulk-facilities', $map));

    // Room Manager di bawah kanvas: pencarian, pagination, pilih di denah,
    // edit tunggal, dan pengelolaan fasilitas beberapa Room dalam satu request.
    const roomManager = document.getElementById('digital-room-manager');
    const roomManagerSearch = document.getElementById('digital-room-manager-search');
    const roomManagerItems = Array.from(document.querySelectorAll('.digital-room-manager-item'));
    const roomManagerItemsContainer = document.getElementById('digital-room-manager-items');
    const roomManagerPagination = document.getElementById('digital-room-manager-pagination');
    const roomManagerCount = document.getElementById('digital-room-manager-count');
    const roomManagerSelectionCount = document.getElementById('digital-room-manager-selection-count');
    const roomManagerSelectAll = document.getElementById('digital-room-manager-select-all');
    const roomManagerBulkEditButton = document.getElementById('digital-room-manager-bulk-edit');
    const roomManagerClearButton = document.getElementById('digital-room-manager-clear-selection');
    const roomBulkEditor = document.getElementById('digital-room-bulk-editor');
    const roomBulkRows = document.getElementById('digital-room-bulk-rows');
    const roomBulkSave = document.getElementById('digital-room-bulk-save');
    const roomBulkCancel = document.getElementById('digital-room-bulk-cancel');
    const roomBulkStatus = document.getElementById('digital-room-bulk-status');
    const roomIdentityToggle = document.getElementById('digital-room-manager-identities-toggle');
    const roomIdentityPanel = document.getElementById('digital-room-identity-manager');
    const roomIdentityNewLabel = document.getElementById('digital-room-identity-new-label');
    const roomIdentityAddButton = document.getElementById('digital-room-identity-add');
    const roomIdentityList = document.getElementById('digital-room-identity-list');
    const roomIdentityStatus = document.getElementById('digital-room-identity-status');
    let sharedRoomIdentityLabels = @json(array_keys($sharedRoomIdentityFields ?? []));
    const roomManagerSelectedIds = new Set();
    let roomManagerPage = 1;
    const roomManagerPageSize = 5;

    function getFilteredRoomManagerItems() {
        const connectedItems = roomManagerItems.filter(item => item.isConnected);
        const selectedItems = roomManagerSelectedIds.size
            ? connectedItems.filter(item => roomManagerSelectedIds.has(Number(item.dataset.roomId)))
            : connectedItems;
        const query = String(roomManagerSearch?.value || '').trim().toLocaleLowerCase('id');
        if (!query) return selectedItems;
        return selectedItems.filter(item => String(item.dataset.roomSearch || '').includes(query));
    }

    function setRoomManagerSelectedRooms(ids) {
        roomManagerSelectedIds.clear();
        (Array.isArray(ids) ? ids : []).map(Number).filter(id => Number.isInteger(id) && id > 0).forEach(id => roomManagerSelectedIds.add(id));
        roomManagerPage = 1;
        renderRoomManagerPage();
    }

    function syncRoomManagerSelectionFromCanvas(fallbackGroup = null) {
        const selectedIds = [];
        bulkMapSelection.forEach(item => {
            const element = item.element || null;
            const isLegacyRoom = element?.classList?.contains('legacy-room') || item.type === 'room';
            const isDigitalRoom = element?.classList?.contains('saved-digital-room')
                || (item.type === 'map_element' && String(item.elementType || element?.dataset?.elementType || '').toLowerCase() === 'room');
            if (!isLegacyRoom && !isDigitalRoom) return;
            const id = Number(element?.dataset?.roomId || (isLegacyRoom ? item.id : 0));
            if (Number.isInteger(id) && id > 0) selectedIds.push(id);
        });
        if (!selectedIds.length && fallbackGroup) {
            const fallbackId = Number(fallbackGroup.dataset.roomId || (fallbackGroup.classList.contains('legacy-room') ? fallbackGroup.dataset.bulkId : 0));
            if (Number.isInteger(fallbackId) && fallbackId > 0) selectedIds.push(fallbackId);
        }
        setRoomManagerSelectedRooms([...new Set(selectedIds)]);
    }

    function refreshRoomManagerSelection() {
        roomManagerItems.filter(item => item.isConnected).forEach(item => {
            const id = Number(item.dataset.roomId);
            const selected = roomManagerSelectedIds.has(id);
            const checkbox = item.querySelector('[data-room-manager-select]');
            if (checkbox) checkbox.checked = selected;
            item.classList.toggle('border-blue-300', selected);
            item.classList.toggle('bg-blue-50/40', selected);
        });
        const count = roomManagerSelectedIds.size;
        if (roomManagerSelectionCount) roomManagerSelectionCount.textContent = count
            ? `${count} Room dipilih.`
            : 'Belum ada Room dipilih.';
        if (roomManagerBulkEditButton) roomManagerBulkEditButton.disabled = count === 0;
        roomManagerClearButton?.classList.toggle('hidden', count === 0);

        const filtered = getFilteredRoomManagerItems();
        const selectedFiltered = filtered.filter(item => roomManagerSelectedIds.has(Number(item.dataset.roomId))).length;
        if (roomManagerSelectAll) {
            roomManagerSelectAll.checked = filtered.length > 0 && selectedFiltered === filtered.length;
            roomManagerSelectAll.indeterminate = selectedFiltered > 0 && selectedFiltered < filtered.length;
        }
    }

    function renderRoomManagerPage() {
        const filtered = getFilteredRoomManagerItems();
        const connectedCount = roomManagerItems.filter(item => item.isConnected).length;
        const totalPages = Math.max(1, Math.ceil(filtered.length / roomManagerPageSize));
        roomManagerPage = Math.max(1, Math.min(roomManagerPage, totalPages));
        const start = (roomManagerPage - 1) * roomManagerPageSize;
        const end = Math.min(start + roomManagerPageSize, filtered.length);
        const visible = new Set(filtered.slice(start, end));
        roomManagerItems.filter(item => item.isConnected).forEach(item => { item.hidden = !visible.has(item); });

        if (roomManagerCount) {
            roomManagerCount.textContent = filtered.length
                ? `Menampilkan ${start + 1}-${end} dari ${filtered.length} ruangan${filtered.length !== connectedCount ? ` (total ${connectedCount})` : ''}.`
                : 'Tidak ada ruangan yang cocok dengan pencarian.';
        }
        if (roomManagerPagination) {
            roomManagerPagination.replaceChildren();
            const addPageButton = (label, page, disabled = false, active = false) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.disabled = disabled;
                button.className = `min-w-9 rounded-lg border px-3 py-2 text-xs font-semibold ${active ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'} disabled:cursor-not-allowed disabled:opacity-40`;
                button.addEventListener('click', () => { roomManagerPage = page; renderRoomManagerPage(); });
                roomManagerPagination.appendChild(button);
            };
            addPageButton('‹', Math.max(1, roomManagerPage - 1), roomManagerPage === 1);
            for (let page = 1; page <= totalPages; page++) {
                if (totalPages > 9 && page !== 1 && page !== totalPages && Math.abs(page - roomManagerPage) > 2) {
                    if (page === 2 || page === totalPages - 1) {
                        const dots = document.createElement('span');
                        dots.className = 'px-1 text-xs text-gray-400';
                        dots.textContent = '…';
                        roomManagerPagination.appendChild(dots);
                    }
                    continue;
                }
                addPageButton(String(page), page, false, page === roomManagerPage);
            }
            addPageButton('›', Math.min(totalPages, roomManagerPage + 1), roomManagerPage === totalPages);
        }
        refreshRoomManagerSelection();
    }

    function roomManagerEscapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[character]);
    }

    function createRoomBulkField(field, value, type = 'text') {
        let control;
        if (field === 'custom_fields') {
            let fields = {};
            try { const decoded = JSON.parse(value || '{}'); if (decoded && typeof decoded === 'object' && !Array.isArray(decoded)) fields = decoded; } catch (_) {}
            control = window.createRoomCustomFieldsWidget(fields, { roomBulkField: 'custom_fields' });
        } else if (field === 'floor') {
            control = document.createElement('select');
            control.className = 'w-28 rounded-md border border-gray-300 px-2 py-2 text-xs';
            [['Lantai 1', 'Lantai 1'], ['Lantai 2', 'Lantai 2']].forEach(([label, optionValue]) => {
                const option = document.createElement('option');
                option.value = optionValue; option.textContent = label;
                control.appendChild(option);
            });
            control.value = value || 'Lantai 1';
        } else if (field === 'facilities_text' || field === 'description') {
            control = document.createElement('textarea');
            control.rows = 2;
            control.className = 'min-w-44 w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs';
            control.value = value || '';
        } else {
            control = document.createElement('input');
            control.type = type;
            control.className = 'w-full min-w-24 rounded-md border border-gray-300 px-2 py-2 text-xs';
            control.value = value ?? '';
            if (field === 'capacity') { control.min = '0'; control.max = '5000'; }
            if (field === 'name') control.required = true;
        }
        control.dataset.roomBulkField = field;
        return control;
    }

    function openRoomBulkEditor() {
        if (floorFilter && floorFilter.value !== 'all') {
            floorFilter.value = 'all';
            applyFloorAndLayerFilters();
        }
        const ids = Array.from(roomManagerSelectedIds);
        if (!ids.length || !roomBulkRows || !roomBulkEditor) return;
        roomBulkRows.replaceChildren();
        ids.forEach(id => {
            const room = roomInfoData?.[String(id)];
            if (!room) return;
            const row = document.createElement('tr');
            row.dataset.roomId = String(id);
            const addCell = control => { const cell = document.createElement('td'); cell.className = 'px-3 py-2 align-top'; cell.appendChild(control); row.appendChild(cell); };
            const roomLabel = document.createElement('div');
            roomLabel.className = 'min-w-40';
            const roomName = document.createElement('strong');
            roomName.className = 'block text-xs text-gray-800'; roomName.textContent = room.name || `Room #${id}`;
            const roomIdLabel = document.createElement('small');
            roomIdLabel.className = 'text-[10px] text-gray-400'; roomIdLabel.textContent = `ID #${id}`;
            roomLabel.append(roomName, roomIdLabel); addCell(roomLabel);
            addCell(createRoomBulkField('name', room.name || ''));
            addCell(createRoomBulkField('code', room.code || ''));
            addCell(createRoomBulkField('floor', room.floor || 'Lantai 1'));
            addCell(createRoomBulkField('function', room.function || ''));
            addCell(createRoomBulkField('capacity', room.capacity ?? '', 'number'));
            addCell(createRoomBulkField('facilities_text', room.facilities_text || ''));
            addCell(createRoomBulkField('description', room.description || ''));
            addCell(createRoomBulkField('custom_fields', JSON.stringify(room.custom_fields || {})));
            const doorCell = document.createElement('td'); doorCell.className = 'px-3 py-2 align-top';
            const doorLabel = document.createElement('label'); doorLabel.className = 'inline-flex items-center gap-1.5 whitespace-nowrap text-xs text-gray-700';
            const doorInput = document.createElement('input'); doorInput.type = 'checkbox'; doorInput.checked = room.requires_door !== false; doorInput.dataset.roomBulkField = 'requires_door'; doorInput.className = 'rounded border-gray-300 text-blue-600';
            doorLabel.append(doorInput, document.createTextNode('Perlu pintu')); doorCell.appendChild(doorLabel); row.appendChild(doorCell);
            roomBulkRows.appendChild(row);
        });
        if (!roomBulkRows.children.length) {
            status.textContent = 'Data Room yang dipilih tidak ditemukan.';
            return;
        }
        roomBulkStatus.textContent = `${roomBulkRows.children.length} Room siap diedit. Setiap baris menyimpan data masing-masing Room.`;
        roomBulkEditor.classList.remove('hidden');
        roomBulkEditor.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function selectRoomFromManager(roomId, editMode = false) {
        const id = Number(roomId);
        const savedGroup = svg?.querySelector(`.saved-digital-room[data-room-id="${id}"]`);
        const legacyGroup = svg?.querySelector(`.legacy-room[data-room-id="${id}"]`);
        const group = savedGroup || legacyGroup;
        if (group) {
            if (!openingEditorEnabled) setOpeningEditorMode(true);
            // Memilih/mengedit identitas Room tidak mengubah filter lantai.
            // Denah tetap menampilkan seluruh lantai kecuali admin sendiri memilih filter lain.
            if (legacyGroup && legacyGroup === group && legacyRoomsToggle && !legacyRoomsToggle.checked) {
                legacyRoomsToggle.checked = true;
                applyLegacyRoomBoundsVisibility();
            }
            selectBulkMapElement(group, false);
            selectDigitalRoom(group);
            group.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
            mapContainer?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            status.textContent = `Room #${id} belum memiliki bentuk yang tampil pada denah.`;
        }
        if (editMode) {
            showRoomInfoPanel(id);
            roomInfoName?.focus();
        } else {
            mapContainer?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function updateRoomManagerPosition(roomId, canvasBounds) {
        const card = roomManagerItems.find(item => item.isConnected && Number(item.dataset.roomId) === Number(roomId));
        if (!card || !canvasBounds) return;
        const normalized = {
            x: Number(canvasBounds.x) / 12,
            y: Number(canvasBounds.y) / 7,
            width: Number(canvasBounds.width) / 12,
            height: Number(canvasBounds.height) / 7,
        };
        if (!Object.values(normalized).every(Number.isFinite)) return;
        const position = card.querySelector('[data-room-manager-position]');
        if (position) {
            position.textContent = `Posisi: X ${normalized.x.toFixed(2)}% · Y ${normalized.y.toFixed(2)}% · W ${normalized.width.toFixed(2)}% · H ${normalized.height.toFixed(2)}%`;
        }
        const room = roomInfoData?.[String(roomId)];
        if (room) Object.assign(room, normalized);
    }

    function updateRoomManagerCard(room) {
        const card = roomManagerItems.find(item => item.isConnected && Number(item.dataset.roomId) === Number(room.id));
        if (!card) return;
        card.querySelector('.digital-room-manager-name').textContent = room.name || '';
        const code = card.querySelector('.digital-room-manager-code');
        code.textContent = room.code || '';
        code.classList.toggle('hidden', !room.code);
        card.querySelector('.digital-room-manager-floor').textContent = `🏢 ${room.floor || 'Lantai 1'}`;
        card.querySelector('.digital-room-manager-function').textContent = `📌 ${room.function || 'Fungsi belum diisi'}`;
        const capacityLabel = card.querySelector('.digital-room-manager-capacity');
        if (capacityLabel) {
            const hasCapacity = room.capacity !== null && room.capacity !== '';
            capacityLabel.textContent = hasCapacity ? `👥 ${room.capacity} orang` : '';
            capacityLabel.classList.toggle('hidden', !hasCapacity);
        }
        card.dataset.roomSearch = [room.id, room.name, room.code, room.floor, room.function, room.capacity, room.description, room.facilities_text, ...Object.entries(room.custom_fields || {}).flat()].join(' ').toLocaleLowerCase('id');
        const customFieldsDisplay = card.querySelector('[data-room-manager-custom-fields]');
        if (customFieldsDisplay) {
            customFieldsDisplay.replaceChildren();
            Object.entries(room.custom_fields || {}).forEach(([label, value]) => {
                const chip = document.createElement('span');
                chip.className = 'rounded-md bg-indigo-50 px-2 py-1';
                const strong = document.createElement('strong'); strong.textContent = `${label}: `;
                chip.append(strong, document.createTextNode(String(value ?? '').trim() || '—'));
                customFieldsDisplay.appendChild(chip);
            });
        }

        const groups = svg?.querySelectorAll(`.legacy-room[data-room-id="${Number(room.id)}"], .saved-digital-room[data-room-id="${Number(room.id)}"]`);
        groups?.forEach(group => {
            group.dataset.roomName = room.name || '';
            group.dataset.elementName = room.name || '';
            group.dataset.floor = room.floor || 'Lantai 1';
            const label = group.querySelector(':scope > text.digital-map-label') || group.querySelector(':scope > text');
            const rect = group.querySelector(':scope > .digital-room-base-rect') || group.querySelector(':scope > rect');
            if (label && rect) fitRoomLabel(label, rect, room.name || '');
            else if (label) label.textContent = room.name || '';
        });
        svg?.querySelectorAll(`[data-room-id="${Number(room.id)}"]`).forEach(node => {
            node.dataset.floor = room.floor || 'Lantai 1';
        });
        if (roomSelect) {
            const option = roomSelect.querySelector(`option[value="${Number(room.id)}"]`);
            if (option) option.textContent = `#${room.id} — ${room.name}`;
        }
    }

    function renderSharedRoomIdentityLabels() {
        if (!roomIdentityList) return;
        roomIdentityList.replaceChildren();
        if (!sharedRoomIdentityLabels.length) {
            const empty = document.createElement('span');
            empty.className = 'text-xs text-gray-500';
            empty.textContent = 'Belum ada identitas tambahan.';
            roomIdentityList.appendChild(empty);
            return;
        }
        sharedRoomIdentityLabels.forEach(label => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-2 rounded-lg border border-indigo-100 bg-white px-2.5 py-1.5 text-xs text-indigo-900';
            const text = document.createElement('strong'); text.textContent = label;
            const remove = document.createElement('button');
            remove.type = 'button'; remove.textContent = 'Hapus';
            remove.className = 'rounded px-1.5 py-0.5 font-semibold text-red-600 hover:bg-red-50';
            remove.addEventListener('click', () => syncRoomIdentityField('remove', label));
            chip.append(text, remove);
            roomIdentityList.appendChild(chip);
        });
    }

    async function syncRoomIdentityField(action, label) {
        const cleanLabel = String(label || '').trim();
        if (!cleanLabel) {
            if (roomIdentityStatus) roomIdentityStatus.textContent = 'Nama identitas tidak boleh kosong.';
            roomIdentityNewLabel?.focus();
            return;
        }
        if (roomBulkEditor && !roomBulkEditor.classList.contains('hidden')) {
            if (roomIdentityStatus) roomIdentityStatus.textContent = 'Simpan atau tutup Edit banyak terlebih dahulu agar perubahan identitas tidak menimpa edit yang belum disimpan.';
            return;
        }
        if (action === 'remove' && !window.confirm(`Hapus identitas "${cleanLabel}" dari semua Room? Nilainya juga akan dihapus dan tidak dapat dipulihkan.`)) return;
        const button = action === 'add' ? roomIdentityAddButton : null;
        if (button) { button.disabled = true; button.textContent = 'Menambahkan...'; }
        if (roomIdentityStatus) roomIdentityStatus.textContent = action === 'add'
            ? `Menambahkan identitas ${cleanLabel} ke semua Room...`
            : `Menghapus identitas ${cleanLabel} dari semua Room...`;
        try {
            const result = await sendJson(digitalRoomIdentityFieldsUrl, 'POST', { action, label: cleanLabel });
            sharedRoomIdentityLabels = Object.keys(result.fields || {});
            (result.rooms || []).forEach(item => {
                const room = roomInfoData?.[String(item.id)];
                if (!room) return;
                room.custom_fields = item.custom_fields || {};
                updateRoomManagerCard(room);
                if (Number(roomInfoPanel?.dataset?.roomId || 0) === Number(item.id)) {
                    window.setRoomCustomFieldsWidget?.(roomInfoCustomFields, room.custom_fields);
                }
            });
            renderSharedRoomIdentityLabels();
            if (roomIdentityStatus) roomIdentityStatus.textContent = result.message || 'Identitas semua Room berhasil diperbarui.';
            if (action === 'add' && roomIdentityNewLabel) roomIdentityNewLabel.value = '';
        } catch (error) {
            if (roomIdentityStatus) roomIdentityStatus.textContent = error.message || 'Gagal memperbarui identitas semua Room.';
        } finally {
            if (button) { button.disabled = false; button.textContent = '+ Tambahkan ke semua Room'; }
        }
    }

    roomIdentityToggle?.addEventListener('click', () => {
        roomIdentityPanel?.classList.toggle('hidden');
        if (!roomIdentityPanel?.classList.contains('hidden')) {
            renderSharedRoomIdentityLabels();
            roomIdentityNewLabel?.focus();
        }
    });
    roomIdentityAddButton?.addEventListener('click', () => syncRoomIdentityField('add', roomIdentityNewLabel?.value));
    roomIdentityNewLabel?.addEventListener('keydown', event => {
        if (event.key === 'Enter') { event.preventDefault(); syncRoomIdentityField('add', roomIdentityNewLabel.value); }
    });
    renderSharedRoomIdentityLabels();

    function uniqueCloneDomIds(rootNode, suffix) {
        if (!rootNode) return;
        const nodes = [rootNode, ...rootNode.querySelectorAll('[id]')];
        const idMap = new Map();
        nodes.forEach(node => {
            const oldId = node.getAttribute?.('id');
            if (!oldId) return;
            const nextId = `${oldId}-copy-${suffix}`;
            idMap.set(oldId, nextId);
            node.setAttribute('id', nextId);
        });
        rootNode.querySelectorAll('[href], [xlink\\:href]').forEach(node => {
            ['href', 'xlink:href'].forEach(attribute => {
                const value = node.getAttribute(attribute);
                if (value?.startsWith('#') && idMap.has(value.slice(1))) node.setAttribute(attribute, `#${idMap.get(value.slice(1))}`);
            });
        });
    }

    function updateDuplicatedRoomCard(sourceCard, room) {
        if (!sourceCard || !roomManagerItemsContainer) return null;
        const card = sourceCard.cloneNode(true);
        card.querySelector('#room-info-panel')?.remove();
        card.querySelectorAll('[data-room-info-panel]')?.forEach(panel => panel.remove());
        // cloneNode menyalin atribut penanda listener, bukan listener-nya.
        // Hapus penanda agar kartu hasil duplikasi mendapat handler baru.
        delete card.dataset.roomActionsBound;
        card.hidden = false;
        card.dataset.roomId = String(room.id);
        card.dataset.roomSearch = [room.id, room.name, room.code, room.floor, room.function, room.capacity, room.description,
            room.facilities_text, ...Object.entries(room.custom_fields || {}).flat()].join(' ').toLocaleLowerCase('id');
        card.querySelectorAll('[data-room-manager-select]').forEach(input => {
            input.checked = false;
            input.setAttribute('aria-label', `Pilih ${room.name || 'ruangan'}`);
        });
        card.querySelectorAll('span').forEach(span => {
            if (/^#\d+$/.test(span.textContent.trim())) span.textContent = `#${room.id}`;
        });
        roomManagerItemsContainer.appendChild(card);
        roomManagerItems.push(card);
        bindRoomManagerCard(card);
        updateRoomManagerCard(room);
        return card;
    }

    function addDuplicatedRoomGeometry(result, room) {
        const sourceId = Number(result.source_room_id || 0);
        const newId = Number(room.id || 0);
        const primary = result.primary_element || {};
        const newElementId = Number(primary.id || result.id_maps?.map_elements?.[Object.keys(result.id_maps?.map_elements || {})[0]] || 0);
        const offset = result.offset || { x_px: 0, y_px: 0, x_percent: 0, y_percent: 0 };
        if (!newId || !elementsLayer) return;
        const sourceRoom = svg.querySelector(`.saved-digital-room[data-room-id="${sourceId}"]`);
        const sourceRoomRect = sourceRoom ? getDigitalRoomBaseRect(sourceRoom) : null;
        const sourceArtNode = sourceRoom?.querySelector(':scope > .digital-room-art-layer');
        const sourceArtMatrix = sourceArtNode ? readSvgMatrix(sourceArtNode) : null;
        const sourceBounds = sourceRoomRect ? {
            x: Number(sourceRoomRect.getAttribute('x')), y: Number(sourceRoomRect.getAttribute('y')),
            width: Number(sourceRoomRect.getAttribute('width')), height: Number(sourceRoomRect.getAttribute('height')),
        } : null;
        let roomGroup = sourceRoom ? sourceRoom.cloneNode(true) : document.createElementNS('http://www.w3.org/2000/svg', 'g');
        uniqueCloneDomIds(roomGroup, newId);
        roomGroup.classList.remove('selected', 'bulk-map-selected', 'opening-editor-selected');
        roomGroup.classList.add('saved-digital-room', 'digital-room-element', 'digital-designable-element', 'bulk-map-selectable');
        roomGroup.dataset.elementType = 'room';
        roomGroup.dataset.elementId = String(newElementId || '');
        roomGroup.dataset.bulkType = 'map_element';
        roomGroup.dataset.bulkId = String(newElementId || '');
        delete roomGroup.dataset.bulkSelectionBound;
        roomGroup.dataset.roomId = String(newId);
        roomGroup.dataset.roomName = room.name || '';
        roomGroup.dataset.elementName = room.name || '';
        roomGroup.dataset.floor = room.floor || 'Lantai 1';
        roomGroup.dataset.layer = 'room';
        roomGroup.dataset.geometryX = String(Number(primary.x ?? ((Number(room.x) / 100) * digitalCanvasWorkspaceWidth)));
        roomGroup.dataset.geometryY = String(Number(primary.y ?? ((Number(room.y) / 100) * digitalCanvasWorkspaceHeight)));
        roomGroup.dataset.geometryWidth = String(Number(primary.width ?? ((Number(room.width) / 100) * digitalCanvasWorkspaceWidth)));
        roomGroup.dataset.geometryHeight = String(Number(primary.height ?? ((Number(room.height) / 100) * digitalCanvasWorkspaceHeight)));
        roomGroup.dataset.metadata = JSON.stringify(primary.metadata || {});
        roomGroup.dataset.labelVisible = String((primary.metadata || {}).show_label === false ? '0' : '1');
        const base = roomGroup.querySelector(':scope > .digital-room-base-rect') || roomGroup.querySelector(':scope > rect');
        if (!base) {
            const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            rect.classList.add('digital-room-base-rect');
            rect.setAttribute('rx', '4');
            roomGroup.appendChild(rect);
        }
        const finalRect = roomGroup.querySelector(':scope > .digital-room-base-rect') || roomGroup.querySelector(':scope > rect');
        finalRect.setAttribute('x', roomGroup.dataset.geometryX);
        finalRect.setAttribute('y', roomGroup.dataset.geometryY);
        finalRect.setAttribute('width', roomGroup.dataset.geometryWidth);
        finalRect.setAttribute('height', roomGroup.dataset.geometryHeight);
        const duplicateLabel = roomGroup.querySelector(':scope > text.digital-map-label') || roomGroup.querySelector(':scope > text');
        if (duplicateLabel) {
            duplicateLabel.dataset.fullLabel = room.name || '';
            duplicateLabel.textContent = room.name || '';
        }
        if (!sourceRoom) {
            finalRect.setAttribute('fill', '#bfdbfe');
            finalRect.setAttribute('stroke', '#2563eb');
            finalRect.setAttribute('stroke-width', '2');
            const label = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            label.classList.add('digital-map-label');
            label.dataset.fullLabel = room.name || '';
            label.setAttribute('fill', '#334155');
            label.setAttribute('font-family', 'Arial, sans-serif');
            label.setAttribute('text-anchor', 'middle');
            label.setAttribute('dominant-baseline', 'central');
            label.textContent = room.name || '';
            roomGroup.appendChild(label);
        }
        roomGroup.querySelectorAll('.resize-handle, .digital-shape-transform-handle, .digital-shape-transform-connector, .gate-rotate-handle').forEach(node => node.remove());
        roomGroup.querySelectorAll('[id]').forEach(node => {
            if (node.id.includes(`-${sourceId}`)) node.id = node.id.replaceAll(`-${sourceId}`, `-${newId}`);
        });
        elementsLayer.appendChild(roomGroup);
        const duplicateBounds = {
            x: Number(roomGroup.dataset.geometryX), y: Number(roomGroup.dataset.geometryY),
            width: Number(roomGroup.dataset.geometryWidth), height: Number(roomGroup.dataset.geometryHeight),
        };
        updateDigitalRoomVisual(roomGroup, duplicateBounds.x, duplicateBounds.y, duplicateBounds.width, duplicateBounds.height);
        const duplicateArtNode = roomGroup.querySelector(':scope > .digital-room-art-layer');
        const artDelta = elementBoundsDeltaMatrix(sourceBounds, duplicateBounds);
        if (duplicateArtNode && artDelta && sourceArtMatrix) {
            setSvgMatrix(duplicateArtNode, multiplySvgMatrices(artDelta, sourceArtMatrix));
        }
        bindDigitalRoom(roomGroup);
        bindBulkMapSelectable(roomGroup);
        applyElementVisibility(roomGroup);

        const idMap = result.id_maps?.map_elements || {};
        Object.entries(idMap).forEach(([oldId, copyId]) => {
            const source = svg.querySelector(`[data-bulk-type="map_element"][data-bulk-id="${Number(oldId)}"]`);
            if (!source || source === sourceRoom || source.classList.contains('saved-digital-room')) return;
            const clone = source.cloneNode(true);
            uniqueCloneDomIds(clone, `${newId}-${copyId}`);
            clone.classList.remove('selected', 'bulk-map-selected', 'opening-editor-selected');
            clone.dataset.elementId = String(copyId);
            clone.dataset.bulkType = 'map_element';
            clone.dataset.bulkId = String(copyId);
            // cloneNode tidak menyalin listener; jangan bawa penanda binding sumber.
            delete clone.dataset.bulkSelectionBound;
            clone.dataset.roomId = String(newId);
            clone.dataset.floor = room.floor || clone.dataset.floor || 'Lantai 1';
            const geometry = readMapElementGeometry(source);
            if (geometry?.points) {
                geometry.points = geometry.points.map(([x, y]) => [Number((x + Number(offset.x_px || 0)).toFixed(4)), Number((y + Number(offset.y_px || 0)).toFixed(4))]);
            } else if (geometry) {
                geometry.x = Number((geometry.x + Number(offset.x_px || 0)).toFixed(4));
                geometry.y = Number((geometry.y + Number(offset.y_px || 0)).toFixed(4));
            }
            elementsLayer.appendChild(clone);
            if (geometry) paintMapElementGeometry(clone, geometry);
            bindBulkMapSelectable(clone);
            applyElementVisibility(clone);
        });

        // Pintu dan Opening salinan digambar langsung menggunakan ID baru.
        [['door', result.id_maps?.doors || {}], ['opening', result.id_maps?.openings || {}]].forEach(([type, mappings]) => {
            Object.entries(mappings).forEach(([oldId, copyId]) => {
                const source = svg.querySelector(`.map-door-symbol[data-bulk-type="${type}"][data-bulk-id="${Number(oldId)}"]`);
                if (!source) return;
                const clone = source.cloneNode(true);
                uniqueCloneDomIds(clone, `${type}-${copyId}`);
                clone.classList.remove('selected', 'bulk-map-selected', 'opening-editor-selected');
                clone.dataset.bulkId = String(copyId);
                clone.dataset.recordId = String(copyId);
                delete clone.dataset.bulkSelectionBound;
                delete clone.dataset.rotationBound;
                clone.dataset.roomId = String(newId);
                clone.dataset.roomName = room.name || '';
                clone.dataset.floor = room.floor || 'Lantai 1';
                clone.dataset.mapId = String(digitalMapId);
                clone.dataset.updateUrl = `/admin/maps/${digitalMapId}/${type === 'door' ? 'doors' : 'openings'}/${copyId}`;
                if (type === 'door') clone.dataset.designUpdateUrl = `/admin/maps/${digitalMapId}/doors/${copyId}/design`;
                const wallMap = result.id_maps?.walls || {};
                if (clone.dataset.wallId && wallMap[clone.dataset.wallId]) clone.dataset.wallId = String(wallMap[clone.dataset.wallId]);
                const dx = Number(offset.x_percent || 0), dy = Number(offset.y_percent || 0);
                const x1 = Number(source.dataset.x1) + dx, y1 = Number(source.dataset.y1) + dy;
                const x2 = Number(source.dataset.x2) + dx, y2 = Number(source.dataset.y2) + dy;
                clone.dataset.x1 = String(x1); clone.dataset.y1 = String(y1);
                clone.dataset.x2 = String(x2); clone.dataset.y2 = String(y2);
                source.parentNode.appendChild(clone);
                paintDoorSymbol(clone, x1 * 12, y1 * 7, x2 * 12, y2 * 7, clone.dataset.side || 'top', clone.dataset.swing || 'in');
                bindBulkMapSelectable(clone);
                bindGateRotation(clone);
                applyElementVisibility(clone);
            });
        });

        bindBulkMapSelectable(roomGroup);
        roomGroup.dataset.floor = room.floor || 'Lantai 1';
        updateDigitalEditorFloorBadge(roomGroup);
        applyFloorAndLayerFilters();
        scheduleBulkSelectionIndicators();
    }

    function applyDuplicatedRoomResult(result) {
        const rawRoom = result?.room;
        if (!rawRoom?.id) throw new Error('Data ruangan salinan tidak dikembalikan server.');
        const room = {
            ...rawRoom,
            facilities: Array.isArray(rawRoom.facilities) ? rawRoom.facilities : [],
            facilities_text: Array.isArray(rawRoom.facilities) ? rawRoom.facilities.join('\n') : String(rawRoom.facilities_text || ''),
            custom_fields: rawRoom.custom_fields && typeof rawRoom.custom_fields === 'object' ? rawRoom.custom_fields : {},
        };
        roomInfoData[String(room.id)] = room;
        // Salinan harus langsung terlihat tanpa reload, termasuk ketika filter
        // sebelumnya sedang menampilkan satu lantai saja.
        if (floorFilter && floorFilter.value !== 'all') floorFilter.value = 'all';
        const sourceCard = roomManagerItems.find(item => Number(item.dataset.roomId) === Number(result.source_room_id));
        updateDuplicatedRoomCard(sourceCard, room);
        if (roomSelect && !roomSelect.querySelector(`option[value="${Number(room.id)}"]`)) {
            const option = document.createElement('option');
            option.value = String(room.id);
            option.dataset.floor = room.floor || 'Lantai 1';
            option.textContent = `#${room.id} — ${room.name}`;
            roomSelect.appendChild(option);
        }
        addDuplicatedRoomGeometry(result, room);
        roomManagerSearch && (roomManagerSearch.value = '');
        const duplicatedGroup = svg?.querySelector(`.saved-digital-room[data-room-id="${Number(room.id)}"]`);
        if (duplicatedGroup) {
            // Tampilkan salinan sebagai pilihan aktif. Ini sekaligus menyaring
            // Daftar Ruangan ke Room baru dan mencentang barisnya saat itu juga.
            selectBulkMapElement(duplicatedGroup, false);
            selectDigitalRoom(duplicatedGroup, true);
        } else {
            setRoomManagerSelectedRooms([room.id]);
        }
        status.textContent = result.message || `Room baru #${room.id} berhasil dibuat tanpa memuat ulang halaman.`;
        return room;
    }

    async function duplicateRoomFromManager(roomId, button) {
        const room = roomInfoData?.[String(roomId)];
        const roomName = room?.name || `Ruangan #${roomId}`;
        if (!window.confirm(`Duplikat ruangan "${roomName}"? Nama, identitas, desain, serta elemen terkait akan disalin. Kode baru dibuat otomatis dan tetap unik.`)) return;
        const originalText = button?.textContent || '⧉ Duplikat';
        if (button) { button.disabled = true; button.textContent = 'Menyalin...'; }
        try {
            const result = await sendJson(`${digitalRoomsDuplicateUrl}/${encodeURIComponent(roomId)}/duplicate`, 'POST', {});
            applyDuplicatedRoomResult(result);
        } catch (error) {
            status.textContent = error.message || 'Gagal menduplikat ruangan.';
        } finally {
            if (button) { button.disabled = false; button.textContent = originalText; }
        }
    }

    function bindRoomManagerCard(item) {
        if (!item || item.dataset.roomActionsBound === '1') return;
        item.dataset.roomActionsBound = '1';
        const checkbox = item.querySelector('[data-room-manager-select]');
        checkbox?.addEventListener('change', () => {
            const id = Number(item.dataset.roomId);
            if (checkbox.checked) roomManagerSelectedIds.add(id);
            else roomManagerSelectedIds.delete(id);
            roomManagerPage = 1;
            renderRoomManagerPage();
        });
        item.querySelectorAll('[data-room-manager-action]').forEach(button => {
            button.addEventListener('click', () => {
                const action = button.dataset.roomManagerAction;
                if (action === 'duplicate') {
                    duplicateRoomFromManager(item.dataset.roomId, button);
                    return;
                }
                selectRoomFromManager(item.dataset.roomId, action === 'edit');
            });
        });
    }

    roomManagerSearch?.addEventListener('input', () => { roomManagerPage = 1; renderRoomManagerPage(); });
    roomManagerItems.forEach(bindRoomManagerCard);
    roomManagerSelectAll?.addEventListener('change', () => {
        getFilteredRoomManagerItems().forEach(item => {
            const id = Number(item.dataset.roomId);
            if (roomManagerSelectAll.checked) roomManagerSelectedIds.add(id);
            else roomManagerSelectedIds.delete(id);
        });
        roomManagerPage = 1;
        renderRoomManagerPage();
    });
    roomManagerClearButton?.addEventListener('click', () => {
        clearAllDigitalSelections();
        roomManagerSelectedIds.clear();
        roomManagerPage = 1;
        renderRoomManagerPage();
        roomBulkEditor?.classList.add('hidden');
    });
    roomManagerBulkEditButton?.addEventListener('click', openRoomBulkEditor);
    roomBulkCancel?.addEventListener('click', () => roomBulkEditor?.classList.add('hidden'));
    roomBulkSave?.addEventListener('click', async () => {
        const rows = Array.from(roomBulkRows?.querySelectorAll('tr[data-room-id]') || []);
        if (!rows.length) return;
        const roomsToSave = rows.map(row => {
            const value = field => row.querySelector(`[data-room-bulk-field="${field}"]`);
            return {
                id: Number(row.dataset.roomId),
                name: String(value('name')?.value || '').trim(),
                code: value('code')?.value || null,
                floor: value('floor')?.value || 'Lantai 1',
                function: value('function')?.value || null,
                capacity: value('capacity')?.value === '' ? null : Number(value('capacity')?.value),
                facilities_text: value('facilities_text')?.value || '',
                description: value('description')?.value || null,
                custom_fields: window.serializeRoomCustomFieldsWidget?.(value('custom_fields')) || '{}',
                requires_door: Boolean(value('requires_door')?.checked),
            };
        });
        const invalid = roomsToSave.find(room => !room.name);
        if (invalid) {
            roomBulkStatus.textContent = `Nama Room #${invalid.id} wajib diisi.`;
            roomBulkRows.querySelector(`tr[data-room-id="${invalid.id}"] [data-room-bulk-field="name"]`)?.focus();
            return;
        }

        const doorRequirementChanged = roomsToSave.some(room => Boolean(roomInfoData?.[String(room.id)]?.requires_door) !== room.requires_door);
        roomBulkSave.disabled = true;
        roomBulkSave.textContent = 'Menyimpan...';
        roomBulkStatus.textContent = 'Menyimpan seluruh informasi Room dalam satu transaksi...';
        try {
            const result = await sendJson(digitalRoomsBulkUrl, 'PUT', { rooms: roomsToSave });
            (result.rooms || []).forEach(room => {
                roomInfoData[String(room.id)] = { ...roomInfoData[String(room.id)], ...room };
                updateRoomManagerCard(room);
                if (Number(roomInfoPanel?.dataset?.roomId || 0) === Number(room.id)) showRoomInfoPanel(room.id);
            });
            // Satu identitas baru dari baris mana pun menjadi kolom bersama
            // semua Room, termasuk Room yang tidak ikut dipilih untuk Edit banyak.
            if (result.identity_fields) sharedRoomIdentityLabels = Object.keys(result.identity_fields);
            (result.identity_rooms || []).forEach(item => {
                const room = roomInfoData?.[String(item.id)];
                if (!room) return;
                room.custom_fields = item.custom_fields || {};
                updateRoomManagerCard(room);
                if (Number(roomInfoPanel?.dataset?.roomId || 0) === Number(item.id)) {
                    window.setRoomCustomFieldsWidget?.(roomInfoCustomFields, room.custom_fields);
                }
            });
            renderSharedRoomIdentityLabels();
            applyFloorAndLayerFilters();
            if (doorRequirementChanged || result.door_artifacts_changed) {
                writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', 'Perubahan kebutuhan pintu disimpan. Tampilan Door diperbarui.');
                writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
                window.location.reload();
                return;
            }
            roomManagerSelectedIds.clear();
            refreshRoomManagerSelection();
            roomBulkEditor.classList.add('hidden');
            renderRoomManagerPage();
            status.textContent = result.message || 'Data Room berhasil diperbarui.';
        } catch (error) {
            if (roomBulkStatus) roomBulkStatus.textContent = error.message || 'Gagal menyimpan data Room.';
        } finally {
            roomBulkSave.disabled = false;
            roomBulkSave.textContent = '💾 Simpan semua perubahan';
        }
    });
    renderRoomManagerPage();

    const drawingLayer = document.getElementById('drawing-layer');
    const elementsLayer = document.getElementById('elements-layer');
    const mapContainer = document.getElementById('digital-map-container');
    const zoomOutButton = document.getElementById('digital-zoom-out');
    const zoomInButton = document.getElementById('digital-zoom-in');
    const zoomResetButton = document.getElementById('digital-zoom-reset');
    const digitalZoomLabel = document.getElementById('digital-zoom-level');
    const gridZoomOutButton = document.getElementById('digital-grid-zoom-out');
    const gridZoomInButton = document.getElementById('digital-grid-zoom-in');
    const gridZoomLabel = document.getElementById('digital-grid-zoom-level');
    const workspacePlane = document.getElementById('digital-map-workspace-plane');
    const canvasWidthOutButton = document.getElementById('digital-canvas-width-out');
    const canvasWidthInButton = document.getElementById('digital-canvas-width-in');
    const canvasWidthLabel = document.getElementById('digital-canvas-width-level');
    const canvasHeightOutButton = document.getElementById('digital-canvas-height-out');
    const canvasHeightInButton = document.getElementById('digital-canvas-height-in');
    const canvasHeightLabel = document.getElementById('digital-canvas-height-level');
    const editorCanvas = document.getElementById('digital-editor-canvas');
    const expandMapButton = document.getElementById('digital-map-expand');
    const SVG_BASE_WIDTH = 1200; // Legacy geometry conversion base; keep stable for existing records.
    const SVG_BASE_HEIGHT = 700;
    const CANVAS_DEFAULT_WIDTH = 1400;
    const CANVAS_DEFAULT_HEIGHT = 800;
    const CANVAS_WIDTH_MIN = SVG_BASE_WIDTH; // 0 px tambahan berarti batas utama 1200 px.
    const CANVAS_WIDTH_MAX = 4000;
    const CANVAS_HEIGHT_MIN = SVG_BASE_HEIGHT; // 0 px tambahan berarti batas utama 700 px.
    const CANVAS_HEIGHT_MAX = 3000;
    const CANVAS_WIDTH_STEP = 100;
    const CANVAS_HEIGHT_STEP = 100;
    const canvasUpdateUrl = @json(route('admin.maps.digital.canvas.update', $map));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let digitalCanvasZoom = 1;
    let digitalGridZoom = 1;
    let digitalCanvasWorkspaceWidth = Math.max(CANVAS_WIDTH_MIN, Math.min(CANVAS_WIDTH_MAX, Number(@json($canvasWidth)) || CANVAS_DEFAULT_WIDTH));
    let digitalCanvasWorkspaceHeight = Math.max(CANVAS_HEIGHT_MIN, Math.min(CANVAS_HEIGHT_MAX, Number(@json($canvasHeight)) || CANVAS_DEFAULT_HEIGHT));
    let digitalCanvasViewBox = { x: 0, y: 0, width: digitalCanvasWorkspaceWidth, height: digitalCanvasWorkspaceHeight };
    let canvasSaveQueue = Promise.resolve();

    function getDigitalMapFitScale() {
        if (!mapContainer) return 1;
        const rect = mapContainer.getBoundingClientRect();
        const availableWidth = Math.max(240, (mapContainer.clientWidth || rect.width || window.innerWidth - 40) - 16);
        const availableHeight = Math.max(180, (mapContainer.clientHeight || rect.height || window.innerHeight * 0.65) - 16);
        return Math.max(0.05, Math.min(
            3,
            availableWidth / Math.max(1, digitalCanvasWorkspaceWidth),
            availableHeight / Math.max(1, digitalCanvasWorkspaceHeight)
        ));
    }

    function setDigitalCanvasViewBox(viewBox) {
        if (!svg || !viewBox) return;
        digitalCanvasViewBox = {
            x: Number(viewBox.x) || 0,
            y: Number(viewBox.y) || 0,
            width: Math.max(1, Number(viewBox.width) || digitalCanvasWorkspaceWidth),
            height: Math.max(1, Number(viewBox.height) || digitalCanvasWorkspaceHeight),
        };
        if (digitalCanvasZoom > 1.001) {
            digitalCanvasViewBox.x = Math.max(0, Math.min(digitalCanvasWorkspaceWidth - digitalCanvasViewBox.width, digitalCanvasViewBox.x));
            digitalCanvasViewBox.y = Math.max(0, Math.min(digitalCanvasWorkspaceHeight - digitalCanvasViewBox.height, digitalCanvasViewBox.y));
        }
        svg.setAttribute('viewBox', `${digitalCanvasViewBox.x} ${digitalCanvasViewBox.y} ${digitalCanvasViewBox.width} ${digitalCanvasViewBox.height}`);
        if (digitalZoomLabel) digitalZoomLabel.textContent = `${Math.round(digitalCanvasZoom * 100)}%`;
        if (zoomOutButton) zoomOutButton.disabled = digitalCanvasZoom <= 0.5;
        if (zoomInButton) zoomInButton.disabled = digitalCanvasZoom >= 3.5;
        applyDigitalGridZoom(digitalGridZoom);
    }

    function updateSvgCanvasBounds() {
        if (!svg) return;
        svg.setAttribute('width', String(digitalCanvasWorkspaceWidth));
        svg.setAttribute('height', String(digitalCanvasWorkspaceHeight));
        digitalCanvasZoom = 1;
        digitalCanvasViewBox = { x: 0, y: 0, width: digitalCanvasWorkspaceWidth, height: digitalCanvasWorkspaceHeight };
        svg.setAttribute('viewBox', `0 0 ${digitalCanvasWorkspaceWidth} ${digitalCanvasWorkspaceHeight}`);

        const backgroundBase = document.getElementById('digital-canvas-background-base');
        const backgroundGrid = document.getElementById('digital-canvas-background-grid');
        [backgroundBase, backgroundGrid].forEach(rect => {
            if (!rect) return;
            rect.setAttribute('width', String(digitalCanvasWorkspaceWidth));
            rect.setAttribute('height', String(digitalCanvasWorkspaceHeight));
        });
    }

    function renderDigitalCanvasSurface() {
        if (!mapContainer || !workspacePlane || !svg) return;

        mapContainer.classList.toggle('digital-canvas-zoomed', digitalCanvasZoom > 1.001);

        // The surrounding frame has an 8px margin plus a 1px border on each
        // side. Include that frame in the ratio so the actual drawing area is
        // exactly digitalCanvasWorkspaceWidth : digitalCanvasWorkspaceHeight.
        const frameInset = 8;
        const frameBorder = 1;
        const frameTotal = (frameInset + frameBorder) * 2;
        const parent = mapContainer.parentElement;
        const parentStyle = parent ? getComputedStyle(parent) : null;
        const parentPadding = parentStyle
            ? (Number.parseFloat(parentStyle.paddingLeft || '0') + Number.parseFloat(parentStyle.paddingRight || '0'))
            : 0;
        const parentWidth = Math.max(1, (parent?.clientWidth || mapContainer.clientWidth || window.innerWidth) - parentPadding);
        const availableInnerHeight = Math.max(180, window.innerHeight * 0.72 - frameTotal);
        const logicalAspect = digitalCanvasWorkspaceWidth / Math.max(1, digitalCanvasWorkspaceHeight);
        const maxOuterWidthByHeight = availableInnerHeight * logicalAspect + frameTotal;
        const outerWidth = Math.max(frameTotal + 1, Math.min(parentWidth, maxOuterWidthByHeight));
        const innerWidth = Math.max(1, outerWidth - frameTotal);
        const innerHeight = innerWidth / logicalAspect;
        const outerHeight = innerHeight + frameTotal;

        mapContainer.style.setProperty('position', 'relative', 'important');
        mapContainer.style.setProperty('display', 'block', 'important');
        mapContainer.style.setProperty('box-sizing', 'border-box', 'important');
        mapContainer.style.setProperty('width', `${outerWidth}px`, 'important');
        mapContainer.style.setProperty('max-width', '100%', 'important');
        mapContainer.style.setProperty('height', `${outerHeight}px`, 'important');
        mapContainer.style.setProperty('min-height', '0', 'important');
        mapContainer.style.setProperty('max-height', 'none', 'important');
        mapContainer.style.setProperty('--digital-canvas-frame-aspect', `${outerWidth} / ${outerHeight}`);
        mapContainer.style.setProperty('aspect-ratio', 'auto', 'important');
        mapContainer.style.setProperty('margin-left', 'auto', 'important');
        mapContainer.style.setProperty('margin-right', 'auto', 'important');
        mapContainer.style.setProperty('padding', `${frameInset}px`, 'important');
        mapContainer.style.setProperty('overflow', 'hidden', 'important');
        mapContainer.style.setProperty('background', '#e3e7e3', 'important');
        mapContainer.style.setProperty('border', `${frameBorder}px solid #cbd3cc`, 'important');
        mapContainer.style.setProperty('overscroll-behavior', 'auto', 'important');

        // Keep the original flex-based SVG hit surface. Avoid absolute/intrinsic
        // sizing so pointer coordinates and Room hit areas share the same box.
        workspacePlane.style.setProperty('position', 'relative', 'important');
        workspacePlane.style.setProperty('inset', 'auto', 'important');
        workspacePlane.style.setProperty('display', 'flex', 'important');
        workspacePlane.style.setProperty('box-sizing', 'border-box', 'important');
        workspacePlane.style.setProperty('width', '100%', 'important');
        workspacePlane.style.setProperty('min-width', '0', 'important');
        workspacePlane.style.setProperty('height', '100%', 'important');
        workspacePlane.style.setProperty('min-height', '0', 'important');
        workspacePlane.style.setProperty('flex', '1 1 auto', 'important');
        workspacePlane.style.setProperty('justify-content', 'center', 'important');
        workspacePlane.style.setProperty('align-items', 'center', 'important');
        workspacePlane.style.setProperty('overflow', 'hidden', 'important');
        workspacePlane.style.setProperty('margin', '0', 'important');
        workspacePlane.style.setProperty('border-radius', '9px', 'important');
        workspacePlane.style.setProperty('background-color', 'var(--digital-canvas-base, #f5f2e7)', 'important');
        workspacePlane.style.setProperty('pointer-events', 'auto', 'important');

        svg.style.setProperty('display', 'block', 'important');
        svg.style.setProperty('box-sizing', 'border-box', 'important');
        svg.style.setProperty('width', '100%', 'important');
        svg.style.setProperty('height', '100%', 'important');
        svg.style.setProperty('min-width', '0', 'important');
        svg.style.setProperty('min-height', '0', 'important');
        svg.style.setProperty('max-width', '100%', 'important');
        svg.style.setProperty('max-height', '100%', 'important');
        svg.style.setProperty('flex', '1 1 auto', 'important');
        svg.style.setProperty('overflow', 'hidden', 'important');
        svg.style.setProperty('background', 'transparent', 'important');
        svg.style.setProperty('pointer-events', 'auto', 'important');
        svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        svg.setAttribute('viewBox', `${digitalCanvasViewBox.x} ${digitalCanvasViewBox.y} ${digitalCanvasViewBox.width} ${digitalCanvasViewBox.height}`);
        applyDigitalGridZoom(digitalGridZoom);
    }

    function refreshCanvasSizeControls() {
        const extraWidth = Math.max(0, digitalCanvasWorkspaceWidth - SVG_BASE_WIDTH);
        const extraHeight = Math.max(0, digitalCanvasWorkspaceHeight - SVG_BASE_HEIGHT);
        if (canvasWidthLabel) canvasWidthLabel.textContent = `${extraWidth} px`;
        if (canvasHeightLabel) canvasHeightLabel.textContent = `${extraHeight} px`;
        const canvasHelp = document.getElementById('digital-canvas-help');
        if (canvasHelp) {
            canvasHelp.textContent = `Ruang tambahan: ${extraWidth} px ke samping dan ${extraHeight} px ke bawah. Nilai tambahan dapat dikurangi sampai 0 px. Area gambar utama ${SVG_BASE_WIDTH} × ${SVG_BASE_HEIGHT} px tetap dipertahankan; total canvas ${digitalCanvasWorkspaceWidth} × ${digitalCanvasWorkspaceHeight} px.`;
        }
        if (canvasWidthOutButton) canvasWidthOutButton.disabled = digitalCanvasWorkspaceWidth <= CANVAS_WIDTH_MIN;
        if (canvasWidthInButton) canvasWidthInButton.disabled = digitalCanvasWorkspaceWidth >= CANVAS_WIDTH_MAX;
        if (canvasHeightOutButton) canvasHeightOutButton.disabled = digitalCanvasWorkspaceHeight <= CANVAS_HEIGHT_MIN;
        if (canvasHeightInButton) canvasHeightInButton.disabled = digitalCanvasWorkspaceHeight >= CANVAS_HEIGHT_MAX;
    }

    function persistDigitalCanvasSize(width, height) {
        const snapshot = { width, height };
        canvasSaveQueue = canvasSaveQueue.catch(() => true).then(async () => {
            const response = await fetch(canvasUpdateUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(snapshot),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || 'Ukuran bidang denah gagal disimpan.');
            if (snapshot.width === digitalCanvasWorkspaceWidth && snapshot.height === digitalCanvasWorkspaceHeight && status) {
                status.textContent = `Bidang denah tersimpan: ${snapshot.width} × ${snapshot.height} px. Ruang kerja otomatis bertambah untuk perpindahan Room.`;
            }
            return true;
        }).catch((error) => {
            if (status) status.textContent = error.message || 'Gagal menyimpan ukuran bidang denah.';
            return false;
        });
        return canvasSaveQueue;
    }

    function applyDigitalWorkspaceSize(nextWidth = digitalCanvasWorkspaceWidth, nextHeight = digitalCanvasWorkspaceHeight, persist = true) {
        if (!mapContainer || !workspacePlane || !svg) return;
        const width = Math.max(CANVAS_WIDTH_MIN, Math.min(CANVAS_WIDTH_MAX, Math.round(Number(nextWidth) / CANVAS_WIDTH_STEP) * CANVAS_WIDTH_STEP));
        const height = Math.max(CANVAS_HEIGHT_MIN, Math.min(CANVAS_HEIGHT_MAX, Math.round(Number(nextHeight) / CANVAS_HEIGHT_STEP) * CANVAS_HEIGHT_STEP));
        if (width === digitalCanvasWorkspaceWidth && height === digitalCanvasWorkspaceHeight) return;

        digitalCanvasWorkspaceWidth = width;
        digitalCanvasWorkspaceHeight = height;
        updateSvgCanvasBounds();
        renderDigitalCanvasSurface();
        refreshCanvasSizeControls();
        applyDigitalGridZoom(digitalGridZoom);
        if (persist) persistDigitalCanvasSize(width, height);
    }

    function growDigitalWorkspaceForGroupDrag(requiredWidth, requiredHeight) {
        const nextWidth = Math.min(CANVAS_WIDTH_MAX, Math.max(
            digitalCanvasWorkspaceWidth,
            Math.ceil(Math.max(SVG_BASE_WIDTH, requiredWidth) / CANVAS_WIDTH_STEP) * CANVAS_WIDTH_STEP
        ));
        const nextHeight = Math.min(CANVAS_HEIGHT_MAX, Math.max(
            digitalCanvasWorkspaceHeight,
            Math.ceil(Math.max(SVG_BASE_HEIGHT, requiredHeight) / CANVAS_HEIGHT_STEP) * CANVAS_HEIGHT_STEP
        ));
        if (nextWidth === digitalCanvasWorkspaceWidth && nextHeight === digitalCanvasWorkspaceHeight) return true;
        if (requiredWidth > CANVAS_WIDTH_MAX || requiredHeight > CANVAS_HEIGHT_MAX) return false;

        const previousView = { ...digitalCanvasViewBox };
        const zoom = Math.max(0.5, Number(digitalCanvasZoom) || 1);
        digitalCanvasWorkspaceWidth = nextWidth;
        digitalCanvasWorkspaceHeight = nextHeight;
        svg.setAttribute('width', String(nextWidth));
        svg.setAttribute('height', String(nextHeight));
        const backgroundBase = document.getElementById('digital-canvas-background-base');
        const backgroundGrid = document.getElementById('digital-canvas-background-grid');
        [backgroundBase, backgroundGrid].forEach(rect => {
            if (!rect) return;
            rect.setAttribute('width', String(nextWidth));
            rect.setAttribute('height', String(nextHeight));
        });

        const viewWidth = Math.min(nextWidth, nextWidth / zoom);
        const viewHeight = Math.min(nextHeight, nextHeight / zoom);
        const centerX = previousView.x + previousView.width / 2;
        const centerY = previousView.y + previousView.height / 2;
        digitalCanvasViewBox = {
            x: Math.max(0, Math.min(nextWidth - viewWidth, centerX - viewWidth / 2)),
            y: Math.max(0, Math.min(nextHeight - viewHeight, centerY - viewHeight / 2)),
            width: viewWidth,
            height: viewHeight,
        };
        setDigitalCanvasViewBox(digitalCanvasViewBox);
        renderDigitalCanvasSurface();
        refreshCanvasSizeControls();
        applyDigitalGridZoom(digitalGridZoom);
        return true;
    }

    canvasWidthOutButton?.addEventListener('click', () => applyDigitalWorkspaceSize(digitalCanvasWorkspaceWidth - CANVAS_WIDTH_STEP, digitalCanvasWorkspaceHeight));
    canvasWidthInButton?.addEventListener('click', () => applyDigitalWorkspaceSize(digitalCanvasWorkspaceWidth + CANVAS_WIDTH_STEP, digitalCanvasWorkspaceHeight));
    canvasHeightOutButton?.addEventListener('click', () => applyDigitalWorkspaceSize(digitalCanvasWorkspaceWidth, digitalCanvasWorkspaceHeight - CANVAS_HEIGHT_STEP));
    canvasHeightInButton?.addEventListener('click', () => applyDigitalWorkspaceSize(digitalCanvasWorkspaceWidth, digitalCanvasWorkspaceHeight + CANVAS_HEIGHT_STEP));

    function centerDigitalSvgInViewport() {
        digitalCanvasZoom = 1;
        setDigitalCanvasViewBox({ x: 0, y: 0, width: digitalCanvasWorkspaceWidth, height: digitalCanvasWorkspaceHeight });
        renderDigitalCanvasSurface();
    }

    function applyDigitalCanvasZoomAt(nextZoom, clientX, clientY) {
        if (!svg || !mapContainer) return;
        const next = Math.max(0.5, Math.min(3.5, Math.round(Number(nextZoom) * 100) / 100));
        if (Math.abs(next - digitalCanvasZoom) < 0.001) return;

        const previous = { ...digitalCanvasViewBox };
        const point = rawSvgPoint({ clientX, clientY }) || {
            x: previous.x + previous.width / 2,
            y: previous.y + previous.height / 2,
        };
        const nextWidth = digitalCanvasWorkspaceWidth / next;
        const nextHeight = digitalCanvasWorkspaceHeight / next;
        let nextX;
        let nextY;

        if (next <= 1.001) {
            nextX = (digitalCanvasWorkspaceWidth - nextWidth) / 2;
            nextY = (digitalCanvasWorkspaceHeight - nextHeight) / 2;
        } else {
            const relativeX = (point.x - previous.x) / previous.width;
            const relativeY = (point.y - previous.y) / previous.height;
            nextX = point.x - relativeX * nextWidth;
            nextY = point.y - relativeY * nextHeight;
            nextX = Math.max(0, Math.min(digitalCanvasWorkspaceWidth - nextWidth, nextX));
            nextY = Math.max(0, Math.min(digitalCanvasWorkspaceHeight - nextHeight, nextY));
        }

        digitalCanvasZoom = next;
        setDigitalCanvasViewBox({ x: nextX, y: nextY, width: nextWidth, height: nextHeight });
        mapContainer.classList.toggle('digital-canvas-zoomed', next > 1.001);
    }

    function applyDigitalCanvasZoom(nextZoom, preserveCenter = true) {
        if (!mapContainer) return;
        const rect = mapContainer.getBoundingClientRect();
        const centerX = rect.left + mapContainer.clientLeft + mapContainer.clientWidth / 2;
        const centerY = rect.top + mapContainer.clientTop + mapContainer.clientHeight / 2;
        applyDigitalCanvasZoomAt(nextZoom, centerX, centerY);
    }

    function applyDigitalGridZoom(nextZoom) {
        const next = Math.max(0.5, Math.min(2.5, Math.round(Number(nextZoom) * 100) / 100));
        const minorPattern = document.getElementById('minor-grid');
        const majorPattern = document.getElementById('major-grid');
        const minorPath = document.getElementById('digital-minor-grid-path');
        const majorPath = document.getElementById('digital-major-grid-path');
        const majorInnerRect = majorPattern?.querySelector('rect');
        if (!minorPattern || !majorPattern || !minorPath || !majorPath) return;

        digitalGridZoom = next;
        const minorSize = 25 * next;
        const majorSize = 125 * next;
        minorPattern.setAttribute('width', String(minorSize));
        minorPattern.setAttribute('height', String(minorSize));
        minorPath.setAttribute('d', `M ${minorSize} 0 L 0 0 0 ${minorSize}`);
        majorPattern.setAttribute('width', String(majorSize));
        majorPattern.setAttribute('height', String(majorSize));
        if (majorInnerRect) {
            majorInnerRect.setAttribute('width', String(majorSize));
            majorInnerRect.setAttribute('height', String(majorSize));
        }
        majorPath.setAttribute('d', `M ${majorSize} 0 L 0 0 0 ${majorSize}`);
        const svgRect = svg?.getBoundingClientRect();
        const logicalScale = svgRect
            ? Math.min(svgRect.width / Math.max(1, digitalCanvasViewBox.width), svgRect.height / Math.max(1, digitalCanvasViewBox.height))
            : getDigitalMapFitScale() * digitalCanvasZoom;
        const screenMinorSize = Math.max(4, 25 * logicalScale * next);
        const screenMajorSize = screenMinorSize * 5;
        workspacePlane?.style.setProperty('--digital-grid-minor-size', `${screenMinorSize}px`);
        workspacePlane?.style.setProperty('--digital-grid-major-size', `${screenMajorSize}px`);
        if (gridZoomLabel) gridZoomLabel.textContent = `${Math.round(next * 100)}%`;
        if (gridZoomOutButton) gridZoomOutButton.disabled = next <= 0.5;
        if (gridZoomInButton) gridZoomInButton.disabled = next >= 2.5;
    }

    zoomOutButton?.addEventListener('click', () => applyDigitalCanvasZoom(digitalCanvasZoom - 0.1));
    zoomInButton?.addEventListener('click', () => applyDigitalCanvasZoom(digitalCanvasZoom + 0.1));
    zoomResetButton?.addEventListener('click', () => applyDigitalCanvasZoom(1, false));
    gridZoomOutButton?.addEventListener('click', () => applyDigitalGridZoom(digitalGridZoom - 0.1));
    gridZoomInButton?.addEventListener('click', () => applyDigitalGridZoom(digitalGridZoom + 0.1));

    let canvasViewportFrame = 0;
    function scheduleDigitalCanvasRender() {
        if (canvasViewportFrame) cancelAnimationFrame(canvasViewportFrame);
        canvasViewportFrame = requestAnimationFrame(() => {
            canvasViewportFrame = 0;
            renderDigitalCanvasSurface();
            applyDigitalGridZoom(digitalGridZoom);
        });
    }

    if (mapContainer && typeof ResizeObserver !== 'undefined') {
        const mapViewportObserver = new ResizeObserver(scheduleDigitalCanvasRender);
        mapViewportObserver.observe(mapContainer);
    }
    window.addEventListener('resize', scheduleDigitalCanvasRender, { passive: true });

    updateSvgCanvasBounds();
    refreshCanvasSizeControls();
    scheduleDigitalCanvasRender();
    window.addEventListener('load', () => {
        scheduleDigitalCanvasRender();
        applyDigitalCanvasZoom(digitalCanvasZoom, false);
        applyDigitalGridZoom(digitalGridZoom);
    }, { once: true });
    applyDigitalCanvasZoom(1, false);
    applyDigitalGridZoom(1);

    function syncMapExpandButton() {
        const isExpanded = Boolean(editorCanvas && (document.fullscreenElement === editorCanvas || editorCanvas.classList.contains('is-expanded')));
        if (!expandMapButton) return;
        expandMapButton.setAttribute('aria-pressed', isExpanded ? 'true' : 'false');
        expandMapButton.title = isExpanded ? 'Kembalikan ukuran denah' : 'Perluas kanvas';
        const text = expandMapButton.querySelector('span');
        if (text) text.textContent = isExpanded ? 'Kembalikan' : 'Perluas kanvas';
    }

    async function toggleMapExpandedView() {
        if (!editorCanvas) return;
        const isNativeFullscreen = document.fullscreenElement === editorCanvas;
        const isFallbackExpanded = editorCanvas.classList.contains('is-expanded');
        if (isNativeFullscreen) {
            try { await document.exitFullscreen(); } catch (_) {}
        } else if (isFallbackExpanded) {
            editorCanvas.classList.remove('is-expanded');
            document.body.classList.remove('digital-map-expanded');
        } else if (editorCanvas.requestFullscreen) {
            try {
                await editorCanvas.requestFullscreen({ navigationUI: 'hide' });
            } catch (_) {
                editorCanvas.classList.add('is-expanded');
                document.body.classList.add('digital-map-expanded');
            }
        } else {
            editorCanvas.classList.add('is-expanded');
            document.body.classList.add('digital-map-expanded');
        }
        syncMapExpandButton();
        requestAnimationFrame(() => {
            if (mapContainer) mapContainer.scrollTo({ left: 0, top: 0 });
        });
    }

    expandMapButton?.addEventListener('click', toggleMapExpandedView);
    document.addEventListener('fullscreenchange', syncMapExpandButton);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && editorCanvas?.classList.contains('is-expanded')) {
            editorCanvas.classList.remove('is-expanded');
            document.body.classList.remove('digital-map-expanded');
            syncMapExpandButton();
        }
    });
    applyDigitalCanvasZoom(1, false);
    syncMapExpandButton();

    const digitalElementCollectionUrl = @json(url('/admin/maps/' . $map->id . '/digital/elements'));
    const legacyRoomsToggle = document.getElementById('toggle-legacy-rooms');
    function applyLegacyRoomBoundsVisibility() {
        mapContainer?.classList.toggle('show-legacy-rooms', Boolean(legacyRoomsToggle?.checked));
    }
    applyLegacyRoomBoundsVisibility();
    const floorFilter = document.getElementById('digital-floor-filter');
    const wallRoomSelect = document.getElementById('wall-room-select');
    let currentFloor = floorFilter?.value && floorFilter.value !== 'all'
        ? floorFilter.value
        : 'Lantai 1';

    function applyElementVisibility(element) {
        if (!element || !element.classList) return;

        const selectedFloor = floorFilter?.value || 'all';
        const elementFloor = String(element.dataset.floor || 'Lantai 1');
        const floorVisible = selectedFloor === 'all' || elementFloor === selectedFloor;
        element.classList.toggle('floor-hidden', !floorVisible);

        const layer = String(element.dataset.layer || '').toLowerCase();
        const toggleLayer = ['facility', 'corridor', 'stairs', 'area'].includes(layer) ? 'area' : layer;
        const toggle = toggleLayer
            ? document.querySelector(`.digital-layer-toggle[data-layer-toggle="${toggleLayer}"]`)
            : null;
        element.classList.toggle('layer-hidden', Boolean(toggle && !toggle.checked));
    }

    function applyFloorAndLayerFilters() {
        currentFloor = floorFilter?.value && floorFilter.value !== 'all'
            ? floorFilter.value
            : 'Lantai 1';
        document.querySelectorAll('#digital-map-container [data-floor]').forEach(applyElementVisibility);
    }

    floorFilter?.addEventListener('change', applyFloorAndLayerFilters);
    document.querySelectorAll('.digital-layer-toggle').forEach(toggle => {
        toggle.addEventListener('change', applyFloorAndLayerFilters);
    });
    wallRoomSelect?.addEventListener('change', () => {
        const option = wallRoomSelect.selectedOptions?.[0];
        const roomFloor = option?.dataset.floor;
        if (roomFloor && floorFilter) {
            floorFilter.value = roomFloor;
            applyFloorAndLayerFilters();
            status.textContent = `Wall baru akan mengikuti Room ini di ${roomFloor}.`;
        } else {
            status.textContent = 'Wall baru tidak terikat pada Room dan mengikuti lantai yang sedang dipilih.';
        }
    });
    const roomSearchInput = document.getElementById('digital-room-search');
    const roomSearchButton = document.getElementById('digital-room-search-button');
    const snapToggle = document.getElementById('digital-snap-toggle');

    // Preferensi Layer, Snap Grid, dan batas Room lama disimpan per-denah.
    // Status checkbox dipulihkan sebelum filter visual diterapkan.
    const digitalLayerSettingsStorageKey = 'digital-map-layer-settings-{{ $map->id }}';
    const digitalLayerToggleInputs = Array.from(document.querySelectorAll('.digital-layer-toggle'));
    function readDigitalLayerSettings() {
        try {
            const saved = JSON.parse(localStorage.getItem(digitalLayerSettingsStorageKey) || '{}');
            if (!saved || typeof saved !== 'object' || Array.isArray(saved)) return;
            digitalLayerToggleInputs.forEach(toggle => {
                const key = String(toggle.dataset.layerToggle || '');
                if (key && typeof saved.layers?.[key] === 'boolean') toggle.checked = saved.layers[key];
            });
            if (snapToggle && typeof saved.snapGrid === 'boolean') snapToggle.checked = saved.snapGrid;
            if (legacyRoomsToggle && typeof saved.legacyRoomBounds === 'boolean') legacyRoomsToggle.checked = saved.legacyRoomBounds;
        } catch (error) {
            console.warn('Preferensi Layer denah tidak dapat dibaca.', error);
        }
    }
    function saveDigitalLayerSettings() {
        const settings = {
            layers: Object.fromEntries(digitalLayerToggleInputs.map(toggle => [String(toggle.dataset.layerToggle || ''), Boolean(toggle.checked)])),
            snapGrid: Boolean(snapToggle?.checked),
            legacyRoomBounds: Boolean(legacyRoomsToggle?.checked),
        };
        try { localStorage.setItem(digitalLayerSettingsStorageKey, JSON.stringify(settings)); }
        catch (error) { console.warn('Preferensi Layer denah tidak dapat disimpan.', error); }
    }
    readDigitalLayerSettings();
    digitalLayerToggleInputs.forEach(toggle => toggle.addEventListener('change', saveDigitalLayerSettings));
    snapToggle?.addEventListener('change', saveDigitalLayerSettings);
    legacyRoomsToggle?.addEventListener('change', () => {
        applyLegacyRoomBoundsVisibility();
        saveDigitalLayerSettings();
    });
    applyLegacyRoomBoundsVisibility();
    applyFloorAndLayerFilters();

    const undoButton = document.getElementById('digital-undo');
    const redoButton = document.getElementById('digital-redo');
    const wallToolPanel = document.getElementById('wall-tool-panel');
    const wallWidthInput = document.getElementById('wall-width');
    const saveWallButton = document.getElementById('save-wall-button');
    const doorToolPanel = document.getElementById('door-tool-panel');
    const doorTypeInput = document.getElementById('digital-door-type');
    const doorRoomInput = document.getElementById('digital-door-room');
    const doorSaveButton = document.getElementById('digital-door-save');
    const shapeToolPanel = document.getElementById('digital-shape-tool-panel');
    const shapeToolTitle = document.getElementById('digital-shape-tool-title');
    const shapeToolHint = document.getElementById('digital-shape-tool-hint');
    const shapeNameInput = document.getElementById('digital-shape-name');
    const shapeFloorInput = document.getElementById('digital-shape-floor');
    const shapeSaveButton = document.getElementById('digital-shape-save');
    const toolCancelButton = document.getElementById('digital-tool-cancel');
    const manualDoorStoreUrl = @json(route('admin.maps.doors.store', $map));

    let pendingShapeTemplate = null;
    let shapeTemplateDrag = null;
    let isDrawingDoor = false;
    let doorDrawPointerId = null;
    let temporaryDoorLine = null;
    let pendingManualDoor = null;
    let activeTool = null;
    let isDrawing = false;
    let startPoint = null;
    let temporaryRect = null;
    let pendingRoom = null;
    let roomTemplateDrag = null;
    let roomDrawPointerId = null;
    let selectedDigitalRoom = null;
    let selectedDigitalDoor = null;
    let interaction = null;
    let multiRoomInteraction = null;

    const bulkMapSelection = new Map();
    const designTargetSelection = new Map();
    let bulkSelectionOverlay = null;
    let bulkSelectionRenderQueued = false;

    function ensureBulkSelectionOverlay() {
        if (!svg) return null;
        if (bulkSelectionOverlay?.isConnected) return bulkSelectionOverlay;
        bulkSelectionOverlay = svg.querySelector(':scope > #digital-bulk-selection-overlay');
        if (!bulkSelectionOverlay) {
            bulkSelectionOverlay = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            bulkSelectionOverlay.id = 'digital-bulk-selection-overlay';
            bulkSelectionOverlay.setAttribute('aria-hidden', 'true');
            bulkSelectionOverlay.setAttribute('pointer-events', 'none');
            svg.appendChild(bulkSelectionOverlay);
        }
        return bulkSelectionOverlay;
    }

    function getBulkSelectedRoomGroupsForIndicators() {
        const uniqueRooms = new Map();
        Array.from(bulkMapSelection.values()).forEach(item => {
            const isRoomEntry = item?.type === 'room'
                || (item?.type === 'map_element' && item?.elementType === 'room');
            if (!isRoomEntry) return;

            const group = resolveSelectedRoomGroup(item);
            if (!group || !isEditableRoomGroup(group) || !group.isConnected) return;
            const roomId = Number(group.dataset.roomId || 0);
            const key = roomId > 0 ? `room:${roomId}` : `${item.type}:${item.id}`;
            const current = uniqueRooms.get(key);
            // Jika Room lama dan mirror digital sama-sama terpilih, gunakan
            // satu representasi saja dan prioritaskan mirror digital.
            if (!current || group.classList.contains('saved-digital-room')) uniqueRooms.set(key, group);
        });
        return Array.from(uniqueRooms.values());
    }

    function renderBulkSelectionIndicators() {
        const overlay = ensureBulkSelectionOverlay();
        if (!overlay) return;
        overlay.replaceChildren();
        if (!openingEditorEnabled || !bulkMapSelection.size) return;
        const rootMatrix = svg.getScreenCTM?.();
        if (!rootMatrix) return;
        let inverseRoot;
        try { inverseRoot = rootMatrix.inverse(); } catch (_) { return; }
        // Penomoran hanya untuk Room yang dipilih. Wall, Door, Opening, dan
        // fasilitas anak tidak mendapat nomor seleksi sendiri karena mereka
        // bergerak mengikuti Room pemiliknya.
        const selected = getBulkSelectedRoomGroupsForIndicators();
        selected.forEach((element, index) => {
            const shape = getDigitalRoomBaseRect(element);
            if (!shape?.getBBox || !shape.getScreenCTM) return;
            let corners = null;
            try {
                const box = shape.getBBox();
                const screenMatrix = shape.getScreenCTM?.();
                if (screenMatrix && [box.x, box.y, box.width, box.height].every(Number.isFinite)) {
                    const matrix = inverseRoot.multiply(screenMatrix);
                    corners = [
                        [box.x, box.y], [box.x + box.width, box.y],
                        [box.x, box.y + box.height], [box.x + box.width, box.y + box.height],
                    ].map(([x, y]) => {
                        const point = svg.createSVGPoint(); point.x = x; point.y = y;
                        const transformed = point.matrixTransform(matrix);
                        return [transformed.x, transformed.y];
                    });
                }
            } catch (_) {}
            // Fallback ke kotak layar. Ini memastikan Room terpilih tetap
            // mendapat bingkai/nomor meskipun getScreenCTM() null pada elemen
            // SVG hasil transformasi atau layer yang baru ditampilkan.
            if (!corners || !corners.length) {
                try {
                    const rect = shape.getBoundingClientRect();
                    if (![rect.left, rect.top, rect.right, rect.bottom].every(Number.isFinite)) return;
                    corners = [
                        [rect.left, rect.top], [rect.right, rect.top],
                        [rect.left, rect.bottom], [rect.right, rect.bottom],
                    ].map(([clientX, clientY]) => {
                        const point = svg.createSVGPoint(); point.x = clientX; point.y = clientY;
                        const transformed = point.matrixTransform(inverseRoot);
                        return [transformed.x, transformed.y];
                    });
                } catch (_) { return; }
            }
            const xs = corners.map(point => point[0]);
            const ys = corners.map(point => point[1]);
            const x = Math.min(...xs), y = Math.min(...ys);
            const width = Math.max(4, Math.max(...xs) - x);
            const height = Math.max(4, Math.max(...ys) - y);
            if (![x, y, width, height].every(Number.isFinite)) return;
            const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            rect.setAttribute('class', 'bulk-selection-indicator');
            rect.setAttribute('x', String(x - 2)); rect.setAttribute('y', String(y - 2));
            rect.setAttribute('width', String(width + 4)); rect.setAttribute('height', String(height + 4));
            rect.setAttribute('rx', '4');
            overlay.appendChild(rect);
            const badge = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            badge.setAttribute('class', 'bulk-selection-indicator-badge');
            const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            circle.setAttribute('cx', String(x + Math.min(width - 8, 10)));
            circle.setAttribute('cy', String(y + Math.min(height - 8, 10)));
            circle.setAttribute('r', '9');
            const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            text.setAttribute('x', circle.getAttribute('cx'));
            text.setAttribute('y', circle.getAttribute('cy'));
            text.textContent = String(index + 1);
            badge.append(circle, text);
            overlay.appendChild(badge);
        });
    }

    function scheduleBulkSelectionIndicators() {
        if (bulkSelectionRenderQueued) return;
        bulkSelectionRenderQueued = true;
        requestAnimationFrame(() => {
            bulkSelectionRenderQueued = false;
            renderBulkSelectionIndicators();
        });
    }
    // Snapshot target yang dibekukan ketika katalog dibuka. Angka, daftar chip,
    // preview, dan payload server harus selalu berasal dari kumpulan objek yang sama.
    let designModalTargetSnapshot = null;
    let designLastAnchor = null;
    const bulkMapToolbar = document.getElementById('bulk-map-toolbar');
    const bulkMapDuplicate = document.getElementById('bulk-map-duplicate');
    const bulkMapDelete = document.getElementById('bulk-map-delete');
    const bulkMapClear = document.getElementById('bulk-map-clear');
    const selectToolButton = document.getElementById('select-tool');
    let gateRotationInteraction = null;

    function bulkMapKey(type, id) { return `${type}:${Number(id)}`; }

    function positionBulkMapToolbar(event = null, fallbackElement = null) {
        if (!bulkMapToolbar || !mapContainer) return;
        const containerRect = mapContainer.getBoundingClientRect();
        let clientX = Number.isFinite(event?.clientX) ? event.clientX : null;
        let clientY = Number.isFinite(event?.clientY) ? event.clientY : null;

        if ((clientX === null || clientY === null) && fallbackElement) {
            const rect = fallbackElement.getBoundingClientRect();
            clientX = rect.left + rect.width / 2;
            clientY = rect.top + rect.height / 2;
        }
        if (clientX === null || clientY === null) return;

        const width = bulkMapToolbar.offsetWidth || 84;
        const height = bulkMapToolbar.offsetHeight || 44;
        const multiOffset = bulkMapSelection.size > 1 ? 28 : 0;
        const margin = 16;
        const visibleLeft = mapContainer.scrollLeft + margin;
        const visibleRight = mapContainer.scrollLeft + mapContainer.clientWidth - margin;
        const visibleTop = mapContainer.scrollTop + margin;
        const visibleBottom = mapContainer.scrollTop + mapContainer.clientHeight - margin;
        const pointerX = clientX - containerRect.left + mapContainer.scrollLeft + multiOffset;
        const pointerY = clientY - containerRect.top + mapContainer.scrollTop;
        const minLeft = visibleLeft + width / 2;
        const maxLeft = Math.max(minLeft, visibleRight - width / 2);
        const left = Math.max(minLeft, Math.min(maxLeft, pointerX));
        // Beri jarak yang lebih lega dari objek terpilih agar ikon hapus/batal
        // tidak menutupi label atau titik kontrol Room.
        const toolbarGap = 22;
        let top = pointerY - height - toolbarGap;

        if (top < visibleTop) {
            top = Math.min(visibleBottom - height, pointerY + toolbarGap);
            bulkMapToolbar.style.transform = 'translate(-50%, 0)';
        } else {
            bulkMapToolbar.style.transform = 'translate(-50%, -100%)';
        }
        // Hindari kontrol zoom yang menetap di sudut kanan bawah kanvas.
        if (left > visibleRight - 190 && top > visibleBottom - height - 82) {
            top = Math.max(visibleTop + height, visibleBottom - height - 92);
        }

        bulkMapToolbar.style.left = `${left}px`;
        bulkMapToolbar.style.top = `${Math.max(visibleTop, Math.min(visibleBottom - height, top))}px`;
    }

    function getBulkDuplicateDescriptor() {
        if (!openingEditorEnabled || bulkMapSelection.size !== 1) return null;
        const item = Array.from(bulkMapSelection.values())[0];
        const element = item.element?.isConnected ? item.element : null;
        if (item.type === 'room') {
            return { type: 'room', id: Number(element?.dataset.roomId || item.id) };
        }
        if (item.type === 'map_element' && item.elementType === 'room') {
            const roomId = Number(element?.dataset.roomId || item.id);
            return roomId > 0 ? { type: 'room', id: roomId } : null;
        }
        if (item.type === 'door') return { type: 'door', id: Number(item.id) };
        if (item.type === 'opening' && ['door', 'gate'].includes(String(element?.dataset.type || '').toLowerCase())) {
            return { type: 'opening', id: Number(item.id) };
        }
        if (item.type === 'map_element' && item.elementType === 'wall') {
            return { type: 'wall', id: Number(item.id) };
        }
        if (item.type === 'wall') return { type: 'wall', id: Number(item.id) };
        return null;
    }

    function refreshBulkMapDuplicateButton() {
        if (!bulkMapDuplicate) return;
        bulkMapDuplicate.hidden = !getBulkDuplicateDescriptor();
    }

    function refreshBulkMapSelection(event = null, fallbackElement = null) {
        // Read-only selection remains available while Editor is OFF, but destructive
        // actions (delete/cancel toolbar) are only exposed while Editor is ON.
        if (!bulkMapSelection.size || !openingEditorEnabled) {
            bulkMapToolbar?.classList.add('hidden');
        } else {
            bulkMapToolbar?.classList.remove('hidden');
            refreshBulkMapDuplicateButton();
            positionBulkMapToolbar(event, fallbackElement);
        }
        if (!bulkMapSelection.size || !openingEditorEnabled) refreshBulkMapDuplicateButton();

        document.querySelectorAll('.bulk-map-selectable').forEach(element => {
            const key = bulkMapKey(element.dataset.bulkType, element.dataset.bulkId);
            element.classList.toggle('bulk-map-selected', bulkMapSelection.has(key));
            if (isTransformableDigitalShape(element)) renderDigitalShapeTransformHandles(element);
        });
        scheduleBulkSelectionIndicators();
    }

    function selectBulkMapElement(element, additive = false, event = null) {
        if (openingEditorEnabled && activeTool !== null) return;
        const type = element?.dataset.bulkType;
        const elementType = String(element?.dataset?.elementType || '').toLowerCase();
        const id = Number(element?.dataset.bulkId);
        if (type === 'wall' || elementType === 'wall' || element?.classList?.contains('saved-digital-wall')) return;
        if (!type || !Number.isInteger(id) || id < 1) return;

        clearDigitalSelection(!additive);
        const key = bulkMapKey(type, id);
        if (additive) {
            if (bulkMapSelection.has(key)) bulkMapSelection.delete(key);
            else bulkMapSelection.set(key, { type, id, elementType: element.dataset.elementType || '', element });
        } else {
            bulkMapSelection.clear();
            bulkMapSelection.set(key, { type, id, elementType: element.dataset.elementType || '', element });
        }
        // Posisikan toolbar Hapus/Batal terlebih dahulu agar toolbar desain
        // dapat menghindari lokasinya dan tidak menumpuk di sekitar objek.
        refreshBulkMapSelection(event, element);
        syncRoomManagerSelectionFromCanvas();
        if (openingEditorEnabled || designTargetKind(element)) setDesignTargetSelection(element, additive);
        const designCount = getDesignTargetEntries().length;
        if (designCount > 0) updateDesignSelectionStatus();
        if (openingEditorEnabled && isTransformableDigitalShape(element) && bulkMapSelection.size === 1) {
            status.textContent = `${element.dataset.elementName || 'Objek'} dipilih — tarik handle biru untuk memperbesar/memperkecil, atau handle hijau untuk memutar. Drag bagian objek untuk memindahkan.`;
        }
        if (openingEditorEnabled && element.dataset.rotatable === '1' && designCount === 1) {
            const label = element.dataset.type === 'gate' ? 'Gerbang' : (element.dataset.type === 'opening' ? 'Bukaan' : 'Pintu');
            status.textContent = `${label} dipilih. Tarik titik biru untuk memutar. Gunakan ikon palet untuk mengganti desain pintu.`;
            if (element.dataset.type !== 'opening' && bulkMapSelection.size === 1) {
                selectedDigitalDoor = element;
                positionDesignTrigger(element);
            }
        }
    }

    function clearAllDigitalSelections() {
        bulkMapSelection.clear();
        clearDigitalSelection();
        roomManagerSelectedIds.clear();
        roomManagerPage = 1;
        renderRoomManagerPage();
        refreshBulkMapSelection();
    }

    bulkMapClear?.addEventListener('click', () => {
        clearAllDigitalSelections();
        status.textContent = 'Pilihan dibatalkan.';
    });

    // Marquee selection ala desktop. Koordinat hit-test memakai viewport CSS
    // (getBoundingClientRect) agar tetap akurat saat SVG viewBox di-zoom.
    // Pan canvas seperti editor lama: Space + drag kiri atau tombol tengah.
    // Roda mouse tidak mengubah zoom; gunakan tombol + / − untuk zoom dan Space+drag untuk pan.
    let digitalSpacePanPressed = false;
    let digitalCanvasPanState = null;

    function stopDigitalCanvasPan(event = null) {
        if (!digitalCanvasPanState) return;
        const state = digitalCanvasPanState;
        digitalCanvasPanState = null;
        try { svg.releasePointerCapture(state.pointerId); } catch (_) {}
        mapContainer?.classList.remove('is-panning', 'pan-ready');
        svg.classList.remove('is-panning');
    }

    window.addEventListener('keydown', event => {
        const targetTag = event.target?.tagName?.toLowerCase();
        const isTyping = ['input', 'textarea', 'select'].includes(targetTag) || event.target?.isContentEditable;
        if (event.code !== 'Space' || isTyping) return;
        digitalSpacePanPressed = true;
        if (activeTool === null) mapContainer?.classList.add('pan-ready');
        event.preventDefault();
    });
    window.addEventListener('keyup', event => {
        if (event.code !== 'Space') return;
        digitalSpacePanPressed = false;
        mapContainer?.classList.remove('pan-ready');
    });
    window.addEventListener('blur', () => {
        digitalSpacePanPressed = false;
        stopDigitalCanvasPan();
    });

    svg.addEventListener('pointerdown', event => {
        const wantsPan = event.button === 1 || (digitalSpacePanPressed && event.button === 0);
        if (!wantsPan || digitalCanvasZoom <= 1.001) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const svgRect = svg.getBoundingClientRect();
        digitalCanvasPanState = {
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            startViewBox: { ...digitalCanvasViewBox },
            screenWidth: Math.max(1, svgRect.width),
            screenHeight: Math.max(1, svgRect.height),
        };
        try { svg.setPointerCapture(event.pointerId); } catch (_) {}
        mapContainer.classList.add('is-panning');
        svg.classList.add('is-panning');
    }, true);
    svg.addEventListener('pointermove', event => {
        const state = digitalCanvasPanState;
        if (!state || event.pointerId !== state.pointerId) return;
        const dx = (event.clientX - state.startX) * state.startViewBox.width / state.screenWidth;
        const dy = (event.clientY - state.startY) * state.startViewBox.height / state.screenHeight;
        setDigitalCanvasViewBox({
            x: state.startViewBox.x - dx,
            y: state.startViewBox.y - dy,
            width: state.startViewBox.width,
            height: state.startViewBox.height,
        });
        event.preventDefault();
    });
    svg.addEventListener('pointerup', event => {
        if (digitalCanvasPanState?.pointerId === event.pointerId) stopDigitalCanvasPan(event);
    });
    svg.addEventListener('pointercancel', event => {
        if (digitalCanvasPanState?.pointerId === event.pointerId) stopDigitalCanvasPan(event);
    });
    svg.addEventListener('lostpointercapture', event => {
        if (digitalCanvasPanState?.pointerId === event.pointerId) stopDigitalCanvasPan(event);
    });

    // Seleksi kotak desktop untuk Room.
    // Semua pengukuran hit-test memakai koordinat layar (clientX/clientY dan
    // getBoundingClientRect) agar akurat pada zoom, viewBox, dan scaling CSS.
    // Drag biasa dari ruang kosong = marquee; Ctrl+drag = marquee dari mana saja,
    // termasuk dimulai tepat di atas Room. Drag biasa di atas Room tetap memindahkan.
    let digitalMarqueeState = null;
    let suppressDigitalMarqueeClick = null;
    const digitalSvgNamespace = 'http://www.w3.org/2000/svg';

    function getMarqueeClientBounds(element) {
        if (!element?.isConnected) return null;
        const isRoom = element.classList.contains('legacy-room') || element.classList.contains('saved-digital-room');
        const shape = isRoom ? getDigitalRoomBaseRect(element) : element;
        if (!shape || typeof shape.getBoundingClientRect !== 'function') return null;
        try {
            const rect = shape.getBoundingClientRect();
            if (!Number.isFinite(rect.left) || !Number.isFinite(rect.top)
                || !Number.isFinite(rect.right) || !Number.isFinite(rect.bottom)) return null;
            const padding = isRoom ? 3 : 2;
            const centerX = (rect.left + rect.right) / 2;
            const centerY = (rect.top + rect.bottom) / 2;
            const width = Math.max(8, rect.width);
            const height = Math.max(8, rect.height);
            return {
                left: centerX - width / 2 - padding,
                top: centerY - height / 2 - padding,
                right: centerX + width / 2 + padding,
                bottom: centerY + height / 2 + padding,
            };
        } catch (_) {
            return null;
        }
    }

    function updateDigitalMarquee(event) {
        const state = digitalMarqueeState;
        if (!state || event.pointerId !== state.pointerId) return;

        state.lastClientX = event.clientX;
        state.lastClientY = event.clientY;
        const distance = Math.hypot(state.lastClientX - state.startClientX, state.lastClientY - state.startClientY);
        if (!state.started && distance < 4) return;

        if (!state.started) {
            state.started = true;
            const rectangle = document.createElementNS(digitalSvgNamespace, 'rect');
            rectangle.setAttribute('class', 'digital-marquee-selection');
            rectangle.setAttribute('pointer-events', 'none');
            rectangle.setAttribute('x', String(state.startSvg.x));
            rectangle.setAttribute('y', String(state.startSvg.y));
            rectangle.setAttribute('width', '0');
            rectangle.setAttribute('height', '0');
            svg.appendChild(rectangle);
            state.rectangle = rectangle;
            mapContainer?.classList.add('digital-marquee-active');
        }

        const point = rawSvgPoint(event);
        if (point) {
            state.currentSvg = point;
            state.rectangle?.setAttribute('x', String(Math.min(state.startSvg.x, point.x)));
            state.rectangle?.setAttribute('y', String(Math.min(state.startSvg.y, point.y)));
            state.rectangle?.setAttribute('width', String(Math.abs(point.x - state.startSvg.x)));
            state.rectangle?.setAttribute('height', String(Math.abs(point.y - state.startSvg.y)));
        }
        event.preventDefault();
    }

    function setDigitalMarqueeClickGuard(clientX, clientY) {
        suppressDigitalMarqueeClick = {
            until: performance.now() + 300,
            x: Number(clientX),
            y: Number(clientY),
        };
    }

    // Pointer capture dapat membuat click sintetis muncul dengan target SVG root.
    // Hentikan hanya click sintetis pada titik pelepasan marquee, bukan klik
    // sungguhan berikutnya di lokasi lain.
    window.addEventListener('click', event => {
        const guard = suppressDigitalMarqueeClick;
        if (!guard) return;
        if (performance.now() > guard.until) {
            suppressDigitalMarqueeClick = null;
            return;
        }
        const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
        if (!path.includes(svg)) return;
        const nearReleasePoint = Number.isFinite(event.clientX) && Number.isFinite(event.clientY)
            && Math.hypot(event.clientX - guard.x, event.clientY - guard.y) <= 6;
        if (!nearReleasePoint) return;
        suppressDigitalMarqueeClick = null;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);

    function finishDigitalMarquee(event, cancelled = false) {
        const state = digitalMarqueeState;
        if (!state) return;
        if (event && Number.isFinite(event.pointerId) && event.pointerId !== state.pointerId) return;

        if (event && Number.isFinite(event.clientX) && Number.isFinite(event.clientY)) {
            state.lastClientX = event.clientX;
            state.lastClientY = event.clientY;
            const finalPoint = rawSvgPoint(event);
            if (finalPoint) state.currentSvg = finalPoint;
        }

        digitalMarqueeState = null;
        try { state.rectangle?.remove(); } catch (_) {}
        svg.querySelectorAll('.digital-marquee-selection').forEach(node => node.remove());
        mapContainer?.classList.remove('digital-marquee-active');
        try {
            if (svg.hasPointerCapture?.(state.pointerId)) svg.releasePointerCapture(state.pointerId);
        } catch (_) {}

        if (cancelled) return;

        // Ctrl+klik pada Room tetap memakai pola Windows: toggle satu item.
        if (!state.started) {
            const targetIsRoom = state.targetSelectable && (
                state.targetSelectable.classList.contains('legacy-room')
                || state.targetSelectable.classList.contains('saved-digital-room')
            );
            // Klik biasa pada Door/Wall/Koridor juga memilih objeknya. Room tetap
            // memakai handler drag langsung; Ctrl/Shift melakukan toggle pilihan.
            if (state.targetSelectable && (state.additive || !targetIsRoom)) {
                selectBulkMapElement(state.targetSelectable, state.additive, event);
                setDigitalMarqueeClickGuard(state.lastClientX, state.lastClientY);
            }
            return;
        }

        setDigitalMarqueeClickGuard(state.lastClientX, state.lastClientY);
        const left = Math.min(state.startClientX, state.lastClientX);
        const top = Math.min(state.startClientY, state.lastClientY);
        const right = Math.max(state.startClientX, state.lastClientX);
        const bottom = Math.max(state.startClientY, state.lastClientY);

        const visible = element => {
            const type = String(element.dataset.bulkType || '').toLowerCase();
            const elementType = String(element.dataset.elementType || '').toLowerCase();
            const allowed = type === 'room'
                || type === 'door'
                || (type === 'opening' && ['door', 'gate'].includes(String(element.dataset.type || '').toLowerCase()))
                || (type === 'map_element' && ['room', 'corridor', 'stairs'].includes(elementType));
            return allowed
                && Number.isInteger(Number(element.dataset.bulkId))
                && !element.closest('.floor-hidden, .layer-hidden')
                && getComputedStyle(element).display !== 'none'
                && !element.parentElement?.closest('.bulk-map-selectable');
        };

        // Tentukan semua objek yang terkena kotak. Seleksi Room memakai rect dasar,
        // bukan artwork/label yang mungkin lebih besar dari batas ruangannya.
        // Sesuai kebutuhan denah: sentuhan/intersection berlaku ke semua arah drag.
        const matches = Array.from(svg.querySelectorAll('.bulk-map-selectable')).filter(element => {
            if (!visible(element)) return false;
            const bounds = getMarqueeClientBounds(element);
            if (!bounds) return false;
            return !(bounds.right < left || bounds.left > right || bounds.bottom < top || bounds.top > bottom);
        });

        // Satu Room kadang mempunyai dua representasi (legacy + digital).
        // Gabungkan hanya duplikat representasi Room; Door, Wall, dan Koridor
        // yang juga terkena kotak tetap menjadi anggota pilihan tersendiri.
        const roomMatches = matches.filter(element =>
            element.classList.contains('legacy-room') || element.classList.contains('saved-digital-room')
        );
        const nonRoomMatches = matches.filter(element =>
            !element.classList.contains('legacy-room') && !element.classList.contains('saved-digital-room')
        );
        const uniqueRooms = new Map();
        roomMatches.forEach(element => {
            const roomId = Number(element.dataset.roomId || element.dataset.bulkId || 0);
            const key = roomId > 0 ? `room:${roomId}` : `${element.dataset.bulkType}:${element.dataset.bulkId}`;
            const current = uniqueRooms.get(key);
            if (!current || element.classList.contains('saved-digital-room')) uniqueRooms.set(key, element);
        });
        const selectionMatches = [...uniqueRooms.values(), ...nonRoomMatches];

        if (!state.additive) {
            bulkMapSelection.clear();
            designTargetSelection.clear();
            clearDigitalSelection();
        }

        selectionMatches.forEach(element => {
            const type = String(element.dataset.bulkType || '');
            const id = Number(element.dataset.bulkId);
            if (!type || !Number.isInteger(id) || id < 1) return;
            const elementType = element.dataset.elementType || element.dataset.template
                || (element.classList.contains('saved-digital-stairs') ? 'stairs' : '')
                || (element.classList.contains('saved-digital-corridor') ? 'corridor' : '');
            bulkMapSelection.set(bulkMapKey(type, id), { type, id, elementType, element });
            const kind = designTargetKind(element);
            const designKey = kind ? designTargetKey(element) : null;
            if (kind && designKey) designTargetSelection.set(designKey, { element, kind });
        });

        const designEntries = Array.from(designTargetSelection.values()).filter(item => item?.element?.isConnected);
        designLastAnchor = designEntries.length ? designEntries[designEntries.length - 1].element : null;
        selectedDigitalRoom = null;
        selectedDigitalDoor = null;
        const lastSelected = selectionMatches[selectionMatches.length - 1] || null;
        refreshBulkMapSelection(event, lastSelected);
        refreshDesignTargetClasses();

        // Daftar Ruangan hanya menampilkan Room yang terkena kotak seleksi.
        // Jika tidak ada Room yang terpilih, helper mengembalikan daftar lengkap.
        syncRoomManagerSelectionFromCanvas();

        // Seleksi desain tetap dapat digunakan ketika Editor geometri NONAKTIF.
        // Setelah marquee selesai, tampilkan kembali toolbar desain (palet,
        // rotasi, dan label) untuk target yang benar-benar terkena kotak.
        if (designLastAnchor && designLastAnchor.isConnected && activeTool === null) {
            positionDesignTrigger(designLastAnchor);
            updateDesignSelectionStatus();
        } else {
            hideDesignTrigger();
        }

        if (selectionMatches.length) {
            const selectedTargets = getSelectedGroupMoveTargets();
            const corridorCount = selectedTargets.mapElements.filter(element => element.dataset.elementType === 'corridor').length;
            const stairsCount = selectedTargets.mapElements.filter(element => element.dataset.elementType === 'stairs').length;
            const moveableCount = selectedTargets.rooms.length + selectedTargets.mapElements.length;
            status.textContent = moveableCount > 1
                ? `${selectedTargets.rooms.length} Room, ${corridorCount} Koridor, dan ${stairsCount} Tangga terpilih. Geser salah satu Room/Koridor/Tangga untuk memindahkan semuanya.`
                : `${selectionMatches.length} objek dipilih.`;
        } else if (!state.additive) {
            status.textContent = 'Tidak ada objek yang terkena kotak seleksi.';
        }
    }

    function beginDigitalMarquee(event) {
        if (event.button !== 0 || event.isPrimary === false || event.pointerType === 'touch') return;
        const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
        const isInsideMap = path.includes(svg) || event.target?.closest?.('#digital-map') === svg;
        if (!isInsideMap) return;
        if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0 || digitalMarqueeState) return;

        const target = event.target instanceof Element ? event.target : null;
        if (target?.closest?.('.resize-handle, .gate-rotate-handle, .opening-editor-move-handle')) return;

        const targetSelectable = target?.closest?.('.bulk-map-selectable') || null;
        const additiveMarquee = Boolean(event.ctrlKey || event.metaKey || event.shiftKey);
        const targetIsRoom = targetSelectable && (
            targetSelectable.classList.contains('legacy-room')
            || targetSelectable.classList.contains('saved-digital-room')
        );
        const targetAlreadySelected = Boolean(targetSelectable?.classList.contains('bulk-map-selected'));
        // Room tetap bisa langsung digeser. Objek lain yang belum dipilih
        // (Door, Wall, Koridor) mengambil pointer agar klik memilih objek dan
        // drag membuat kotak seleksi; objek yang sudah dipilih tetap bisa digeser.
        if (!openingEditorEnabled && targetSelectable && !additiveMarquee) return;
        if (openingEditorEnabled && activeTool !== null && !additiveMarquee) return;
        if (targetSelectable && !additiveMarquee && (targetIsRoom || targetAlreadySelected)) return;

        const startSvg = rawSvgPoint(event);
        if (!startSvg) return;

        svg.querySelectorAll('.digital-marquee-selection').forEach(node => node.remove());
        digitalMarqueeState = {
            pointerId: event.pointerId,
            startSvg,
            currentSvg: startSvg,
            rectangle: null,
            started: false,
            additive: additiveMarquee,
            targetSelectable,
            startClientX: event.clientX,
            startClientY: event.clientY,
            lastClientX: event.clientX,
            lastClientY: event.clientY,
        };

        // Ctrl/Shift+drag dan drag yang dimulai dari objek non-Room belum
        // terpilih harus diambil alih sebelum handler Door/Wall menerima event.
        const takeOverPointer = additiveMarquee || Boolean(targetSelectable && !targetIsRoom && !targetAlreadySelected);
        if (takeOverPointer) {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
        }
        try { svg.setPointerCapture(event.pointerId); } catch (_) {}
    }

    window.addEventListener('pointerdown', beginDigitalMarquee, true);
    window.addEventListener('pointermove', updateDigitalMarquee, true);
    window.addEventListener('pointerup', event => finishDigitalMarquee(event, false), true);
    window.addEventListener('pointercancel', event => finishDigitalMarquee(event, true), true);
    window.addEventListener('lostpointercapture', event => finishDigitalMarquee(event, true), true);
    window.addEventListener('mouseup', event => {
        if (!digitalMarqueeState || event.button !== 0) return;
        finishDigitalMarquee({
            pointerId: digitalMarqueeState.pointerId,
            clientX: event.clientX,
            clientY: event.clientY,
        }, false);
    }, true);
    window.addEventListener('blur', () => finishDigitalMarquee(null, true));

    const deleteIconMarkup = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>';

    async function sendBulkDuplicateRequest(type, id) {
        const response = await fetch('{{ route('admin.maps.bulk-elements.duplicate', $map) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ type, id })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Duplikasi objek gagal.');
        return result;
    }

    bulkMapDuplicate?.addEventListener('click', async () => {
        const descriptor = getBulkDuplicateDescriptor();
        if (!descriptor) return;
        bulkMapDuplicate.disabled = true;
        try {
            let result;
            if (descriptor.type === 'room') {
                const response = await fetch(`${digitalRoomsUrl}/${descriptor.id}/duplicate`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json', 'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({})
                });
                result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Duplikasi Room gagal.');
            } else {
                result = await sendBulkDuplicateRequest(descriptor.type, descriptor.id);
            }
            if (descriptor.type === 'room') {
                applyDuplicatedRoomResult(result);
                bulkMapDuplicate.disabled = false;
                return;
            }
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', result.message || 'Objek berhasil diduplikat.');
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Duplikasi objek gagal.';
            bulkMapDuplicate.disabled = false;
        }
    });

    bulkMapDelete?.addEventListener('click', async () => {
        const items = Array.from(bulkMapSelection.values()).map(({ type, id }) => ({ type, id }));
        if (!items.length) return;
        const includesRoom = items.some(item => item.type === 'room'
            || (item.type === 'map_element' && [...document.querySelectorAll('.bulk-map-selectable[data-bulk-type="map_element"]')]
                .some(node => Number(node.dataset.bulkId) === Number(item.id) && node.dataset.elementType === 'room')));
        const confirmMessage = includesRoom
            ? `Hapus ${items.length} pilihan? Setiap Room yang terpilih akan ikut menghapus desain/fasilitas, MapElement, seluruh Wall, Door, dan Opening yang terikat. Undo dapat memulihkannya selama 30 menit.`
            : `Yakin ingin menghapus ${items.length} elemen terpilih?`;
        if (!window.confirm(confirmMessage)) return;
        bulkMapDelete.disabled = true;
        try {
            const nextHistory = buildRoomGeometryHistorySnapshot({
                kind: 'bulk-delete', items, undoToken: null, undone: false,
            });
            const result = await requestBulkMapDelete(items, nextHistory);
            if (!result.undo_token || result.editor_history_saved !== true || !result.editor_history) {
                throw new Error('Server belum mengonfirmasi penyimpanan penghapusan dan riwayat Undo/Redo secara bersamaan.');
            }
            result.editor_history.entries[result.editor_history.index].undoToken = result.undo_token;
            adoptRoomGeometryHistorySnapshot(result.editor_history);
            // Remove every record returned by the server, including all Room-owned
            // designs, MapElements, canonical Walls, Doors, and Openings. Removing
            // only the clicked Room rectangle left orphan visuals on the canvas.
            const deletedIds = result.deleted_ids && typeof result.deleted_ids === 'object'
                ? result.deleted_ids
                : {};
            Object.entries(deletedIds).forEach(([type, values]) => {
                const idSet = new Set((Array.isArray(values) ? values : []).map(Number));
                if (!idSet.size) return;
                document.querySelectorAll('#digital-map .bulk-map-selectable').forEach(node => {
                    const nodeType = String(node.dataset.bulkType || '').toLowerCase();
                    const nodeId = Number(node.dataset.bulkId);
                    if (nodeType === type && idSet.has(nodeId)) node.remove();
                });
            });

            // A Room may be rendered by both the legacy and digital layers, and
            // its attached children may not have their own bulk selector. Clear
            // all nodes carrying the deleted Room ID as a final ownership pass.
            const deletedRoomIds = Array.isArray(deletedIds.room) ? deletedIds.room.map(Number) : [];
            deletedRoomIds.forEach(roomId => {
                document.querySelectorAll(`#digital-map [data-room-id="${roomId}"]`).forEach(node => node.remove());
                document.querySelectorAll('.digital-room-manager-item').forEach(card => {
                    if (Number(card.dataset.roomId) === roomId) card.remove();
                });
                delete roomInfoData[String(roomId)];
                roomManagerSelectedIds.delete(roomId);
            });

            // Also remove an explicitly deleted MapElement/Wall/Door/Opening
            // from views that are not keyed through room_id.
            items.forEach(item => {
                document.querySelectorAll('.bulk-map-selectable').forEach(node => {
                    if (node.dataset.bulkType === item.type && Number(node.dataset.bulkId) === Number(item.id)) node.remove();
                });
            });

            clearAllDigitalSelections();
            refreshRoomManagerSelection();
            roomManagerPage = Math.min(roomManagerPage, Math.max(1, Math.ceil(getFilteredRoomManagerItems().length / roomManagerPageSize)));
            renderRoomManagerPage();
            if (selectedDigitalRoom && !selectedDigitalRoom.isConnected) selectedDigitalRoom = null;
            status.textContent = result.message || 'Objek beserta seluruh elemen terkait berhasil dihapus. Tekan Undo untuk memulihkan.';
        } catch (error) {
            alert(error.message || 'Gagal menghapus pilihan.');
        } finally {
            bulkMapDelete.disabled = false;
            bulkMapDelete.innerHTML = deleteIconMarkup;
        }
    });

    async function requestBulkMapDelete(items, editorHistory = null) {
        const response = await fetch('{{ route('admin.maps.bulk-elements.destroy', $map) }}', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(editorHistory ? { items, editor_history: editorHistory } : { items })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Penghapusan gagal.');
        return result;
    }

    async function requestBulkMapRestore(undoToken, editorHistory = null) {
        const response = await fetch('{{ route('admin.maps.bulk-elements.restore', $map) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(editorHistory
                ? { undo_token: undoToken, editor_history: editorHistory }
                : { undo_token: undoToken })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Pemulihan penghapusan gagal.');
        return result;
    }

    function parseMapElementPoints(element) {
        const rawData = String(element?.dataset.points || '').trim();
        if (rawData.startsWith('[')) {
            try {
                const parsed = JSON.parse(rawData);
                if (Array.isArray(parsed)) {
                    const points = parsed.map(point => Array.isArray(point) && point.length >= 2
                        ? [Number(point[0]), Number(point[1])] : null)
                        .filter(point => point && point.every(Number.isFinite));
                    if (points.length >= 2) return points;
                }
            } catch (_) {}
        }
        const raw = String(element?.getAttribute('points') || rawData).trim();
        if (raw) {
            const points = raw.split(/\s+/).map(token => {
                const pair = token.split(',').map(Number);
                return pair.length === 2 && pair.every(Number.isFinite) ? pair : null;
            }).filter(Boolean);
            if (points.length >= 2) return points;
        }
        if (element?.tagName?.toLowerCase() === 'line') {
            const values = ['x1', 'y1', 'x2', 'y2'].map(name => Number(element.getAttribute(name)));
            if (values.every(Number.isFinite)) return [[values[0], values[1]], [values[2], values[3]]];
        }
        return null;
    }

    function readMapElementGeometry(element) {
        const points = parseMapElementPoints(element);
        if (points) return { points: points.map(point => [...point]) };

        const rect = element.querySelector(':scope > rect') || element.querySelector('rect');
        const x = Number(element.dataset.geometryX ?? rect?.getAttribute('x'));
        const y = Number(element.dataset.geometryY ?? rect?.getAttribute('y'));
        const width = Number(element.dataset.geometryWidth ?? rect?.getAttribute('width'));
        const height = Number(element.dataset.geometryHeight ?? rect?.getAttribute('height'));
        if (![x, y].every(Number.isFinite)) return null;
        const geometry = {
            x, y,
            ...(Number.isFinite(width) ? { width } : {}),
            ...(Number.isFinite(height) ? { height } : {}),
        };
        if (['corridor', 'stairs'].includes(String(element?.dataset?.elementType || ''))) {
            geometry.rotation = getDigitalShapeRotation(element);
        }
        return geometry;
    }

    function mapElementBaseGeometry(element, geometry) {
        if (geometry.points) {
            if (!element.dataset.editorBasePoints) {
                element.dataset.editorBasePoints = JSON.stringify(geometry.points);
            }
            return JSON.parse(element.dataset.editorBasePoints);
        }
        if (element.dataset.editorBaseX === undefined) {
            element.dataset.editorBaseX = String(geometry.x);
            element.dataset.editorBaseY = String(geometry.y);
        }
        return {
            x: Number(element.dataset.editorBaseX),
            y: Number(element.dataset.editorBaseY),
        };
    }

    function isTransformableDigitalShape(element) {
        return ['corridor', 'stairs'].includes(String(element?.dataset?.elementType || ''));
    }

    function getDigitalShapeRotation(element) {
        let metadata = {};
        try { metadata = JSON.parse(element?.dataset?.metadata || '{}') || {}; } catch (_) {}
        const value = Number(element?.dataset?.shapeRotation ?? metadata.shape_rotation ?? 0);
        return Number.isFinite(value) ? ((value % 360) + 360) % 360 : 0;
    }

    function setDigitalShapeRotation(element, rotation) {
        const normalized = ((Number(rotation || 0) % 360) + 360) % 360;
        let metadata = {};
        try { metadata = JSON.parse(element.dataset.metadata || '{}') || {}; } catch (_) {}
        metadata.shape_rotation = Number(normalized.toFixed(2));
        element.dataset.metadata = JSON.stringify(metadata);
        element.dataset.shapeRotation = String(metadata.shape_rotation);
    }

    function updateDigitalShapeArtwork(element, geometry) {
        if (!isTransformableDigitalShape(element)) return;
        const rect = element.querySelector(':scope > rect');
        if (!rect) return;
        const x = Number(rect.getAttribute('x')) || 0;
        const y = Number(rect.getAttribute('y')) || 0;
        const isStairs = element.dataset.elementType === 'stairs';
        const width = Math.max(isStairs ? 16 : 40, Number(geometry.width ?? rect.getAttribute('width')) || 80);
        const height = Math.max(isStairs ? 16 : 28, Number(geometry.height ?? rect.getAttribute('height')) || 40);
        rect.setAttribute('width', String(width));
        rect.setAttribute('height', String(height));

        if (element.dataset.elementType === 'corridor') {
            const artwork = element.querySelector(':scope > g.digital-corridor-artwork');
            if (artwork) artwork.setAttribute('transform', `translate(${x} ${y}) scale(${width / 190} ${height / 58})`);
        } else if (isStairs) {
            const artwork = element.querySelector(':scope > g.digital-stairs-artwork');
            if (artwork) artwork.setAttribute('transform', `translate(${x} ${y}) scale(${width / 170} ${height / 170})`);
        }
        element.dataset.geometryWidth = String(width);
        element.dataset.geometryHeight = String(height);
    }

    function refreshDigitalShapeTransformHandles(element) {
        if (!isTransformableDigitalShape(element)) return;
        const rect = element.querySelector(':scope > rect');
        if (!rect) return;
        const x = Number(rect.getAttribute('x')) || 0;
        const y = Number(rect.getAttribute('y')) || 0;
        const width = Number(element.dataset.geometryWidth || rect.getAttribute('width')) || 80;
        const height = Number(element.dataset.geometryHeight || rect.getAttribute('height')) || 40;
        const resize = element.querySelector(':scope > .digital-shape-resize-handle');
        const rotate = element.querySelector(':scope > .digital-shape-rotate-handle');
        const connector = element.querySelector(':scope > .digital-shape-transform-connector');
        if (resize) {
            resize.setAttribute('cx', String(x + width));
            resize.setAttribute('cy', String(y + height));
        }
        if (rotate) {
            rotate.setAttribute('cx', String(x + width / 2));
            rotate.setAttribute('cy', String(y - 21));
        }
        if (connector) {
            connector.setAttribute('x1', String(x + width / 2));
            connector.setAttribute('y1', String(y - 14));
            connector.setAttribute('x2', String(x + width / 2));
            connector.setAttribute('y2', String(y + 2));
        }
    }

    function renderDigitalShapeTransformHandles(element) {
        if (!isTransformableDigitalShape(element)) return;
        element.querySelectorAll(':scope > .digital-shape-transform-handle, :scope > .digital-shape-transform-connector').forEach(node => node.remove());
        if (!openingEditorEnabled || bulkMapSelection.size !== 1 || !element.classList.contains('bulk-map-selected')) return;
        const ns = 'http://www.w3.org/2000/svg';
        const connector = document.createElementNS(ns, 'line');
        connector.setAttribute('class', 'digital-shape-transform-connector');
        connector.setAttribute('pointer-events', 'none');
        const rotate = document.createElementNS(ns, 'circle');
        rotate.setAttribute('class', 'digital-shape-transform-handle digital-shape-rotate-handle');
        rotate.setAttribute('r', '7');
        rotate.setAttribute('data-shape-action', 'rotate');
        rotate.setAttribute('aria-label', 'Putar objek');
        const resize = document.createElementNS(ns, 'circle');
        resize.setAttribute('class', 'digital-shape-transform-handle digital-shape-resize-handle');
        resize.setAttribute('r', '7');
        resize.setAttribute('data-shape-action', 'resize');
        resize.setAttribute('aria-label', 'Ubah ukuran objek');
        element.append(connector, rotate, resize);
        refreshDigitalShapeTransformHandles(element);
    }

    function paintMapElementGeometry(element, geometry) {
        const base = mapElementBaseGeometry(element, geometry);
        let dx = 0;
        let dy = 0;
        if (geometry.points && Array.isArray(base)) {
            dx = Number(geometry.points[0][0]) - Number(base[0][0]);
            dy = Number(geometry.points[0][1]) - Number(base[0][1]);
            element.dataset.points = JSON.stringify(geometry.points);
        } else {
            dx = Number(geometry.x) - base.x;
            dy = Number(geometry.y) - base.y;
            element.dataset.geometryX = String(geometry.x);
            element.dataset.geometryY = String(geometry.y);
            if (geometry.width !== undefined) element.dataset.geometryWidth = String(geometry.width);
            if (geometry.height !== undefined) element.dataset.geometryHeight = String(geometry.height);
            if (isTransformableDigitalShape(element)) {
                if (geometry.rotation !== undefined) setDigitalShapeRotation(element, geometry.rotation);
                updateDigitalShapeArtwork(element, geometry);
            }
        }
        if (isTransformableDigitalShape(element)) {
            const width = Number(geometry.width ?? element.dataset.geometryWidth ?? 80);
            const height = Number(geometry.height ?? element.dataset.geometryHeight ?? 40);
            const rotation = Number(geometry.rotation ?? getDigitalShapeRotation(element));
            const centerX = Number(base.x) + dx + width / 2;
            const centerY = Number(base.y) + dy + height / 2;
            const translate = Math.abs(dx) < 0.0001 && Math.abs(dy) < 0.0001
                ? '' : ` translate(${Number(dx.toFixed(4))} ${Number(dy.toFixed(4))})`;
            const transform = `${Math.abs(rotation) > 0.001 ? `rotate(${Number(rotation.toFixed(3))} ${centerX} ${centerY})` : ''}${translate}`.trim();
            if (transform) element.setAttribute('transform', transform);
            else element.removeAttribute('transform');
            refreshDigitalShapeTransformHandles(element);
            return;
        }
        const transform = Math.abs(dx) < 0.0001 && Math.abs(dy) < 0.0001
            ? ''
            : `translate(${Number(dx.toFixed(4))} ${Number(dy.toFixed(4))})`;
        if (transform) element.setAttribute('transform', transform);
        else element.removeAttribute('transform');
    }

    function clampMapElementDelta(geometry, dx, dy) {
        if (geometry.points) {
            const minX = Math.min(...geometry.points.map(point => point[0]));
            const maxX = Math.max(...geometry.points.map(point => point[0]));
            const minY = Math.min(...geometry.points.map(point => point[1]));
            const maxY = Math.max(...geometry.points.map(point => point[1]));
            return {
                x: Math.max(-minX, Math.min(digitalCanvasWorkspaceWidth - maxX, dx)),
                y: Math.max(-minY, Math.min(digitalCanvasWorkspaceHeight - maxY, dy)),
            };
        }
        return {
            x: Math.max(-geometry.x, Math.min(digitalCanvasWorkspaceWidth - (geometry.x + (geometry.width || 0)), dx)),
            y: Math.max(-geometry.y, Math.min(digitalCanvasWorkspaceHeight - (geometry.y + (geometry.height || 0)), dy)),
        };
    }

    function getMapElementUpdatePayload(element, geometry) {
        let metadata = {};
        try { metadata = JSON.parse(element.dataset.metadata || '{}') || {}; } catch (_) {}
        const floorText = String(element.dataset.floor || 'Lantai 1');
        const floor = /(?:lantai\s*2|lt\.?\s*2|floor\s*2)/i.test(floorText) ? 'Lantai 2' : 'Lantai 1';
        metadata.floor = floor;
        if (element.dataset.template) metadata.template = element.dataset.template;
        if (isTransformableDigitalShape(element)) {
            metadata.shape_rotation = Number(geometry.rotation ?? getDigitalShapeRotation(element));
            if (String(element.dataset.elementType || '') === 'stairs') metadata.stair_symbol_version = 3;
        }
        const payload = {
            type: String(element.dataset.elementType || ''),
            room_id: element.dataset.roomId ? Number(element.dataset.roomId) : null,
            floor,
            name: element.dataset.elementName || '',
            metadata,
        };
        if (geometry.points) payload.points = geometry.points.map(point => [Number(point[0]), Number(point[1])]);
        else {
            payload.x = Number(geometry.x);
            payload.y = Number(geometry.y);
            if (geometry.width !== undefined) payload.width = Number(geometry.width);
            if (geometry.height !== undefined) payload.height = Number(geometry.height);
        }
        return payload;
    }

    async function saveMapElementGeometry(element, geometry, editorHistory = null) {
        const elementId = Number(element.dataset.elementId || element.dataset.bulkId);
        if (!Number.isInteger(elementId) || elementId < 1) throw new Error('ID MapElement tidak valid.');
        const payload = getMapElementUpdatePayload(element, geometry);
        if (!payload.type) throw new Error('Jenis elemen Map belum diketahui.');
        const previous = readMapElementGeometry(element);
        const previousPoints = element.dataset.points || '';
        let geometrySavedOnServer = false;

        // Endpoint MapElement menyimpan geometri. Riwayat disimpan melalui
        // endpoint khusus agar tidak mengirim editor_history ke endpoint yang
        // hanya memvalidasi field MapElement.
        paintMapElementGeometry(element, geometry);
        if (geometry.points) element.dataset.points = JSON.stringify(geometry.points);
        try {
            await waitForEditorPreviewPaint();
            await sendJson(`${digitalElementCollectionUrl}/${elementId}`, 'PUT', payload);
            geometrySavedOnServer = true;
            if (editorHistory) await saveEditorHistorySnapshot(editorHistory);
            status.textContent = `${element.dataset.elementName || payload.type} berhasil dipindahkan dan disimpan.`;
            return true;
        } catch (error) {
            // Jika penyimpanan riwayat gagal setelah geometri berhasil, pulihkan
            // juga data di server, bukan hanya preview SVG.
            if (previous) paintMapElementGeometry(element, previous);
            if (previousPoints) element.dataset.points = previousPoints;
            if (geometrySavedOnServer && previous) {
                try {
                    const rollbackPayload = getMapElementUpdatePayload(element, previous);
                    await sendJson(`${digitalElementCollectionUrl}/${elementId}`, 'PUT', rollbackPayload);
                } catch (rollbackError) {
                    throw new Error(`${error.message || 'Penyimpanan elemen gagal.'} Posisi lama juga gagal dipulihkan ke server: ${rollbackError.message || 'kesalahan tidak diketahui'}.`);
                }
            }
            throw error;
        }
    }

    function beginMapElementDrag(event, element) {
        if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
            status.textContent = 'Tunggu penyimpanan perubahan sebelumnya selesai sebelum menggeser objek lain.';
            return false;
        }
        const startPointer = rawSvgPoint(event);
        const startGeometry = readMapElementGeometry(element);
        if (!startPointer || !startGeometry) {
            status.textContent = 'Geometri elemen ini belum mendukung pemindahan langsung.';
            return;
        }
        mapElementDragInteraction = {
            element,
            pointerId: event.pointerId,
            pointer: startPointer,
            start: JSON.parse(JSON.stringify(startGeometry)),
            current: null,
            moved: false,
        };
        roomGeometryMutationBusy = true;
        refreshRoomGeometryHistoryButtons();
        try { element.setPointerCapture(event.pointerId); } catch (_) {}
    }

    svg.addEventListener('pointermove', event => {
        if (!mapElementDragInteraction || event.pointerId !== mapElementDragInteraction.pointerId) return;
        const point = rawSvgPoint(event);
        if (!point) return;
        const state = mapElementDragInteraction;
        const delta = clampMapElementDelta(state.start, point.x - state.pointer.x, point.y - state.pointer.y);
        const geometry = state.start.points
            ? { points: state.start.points.map(([x, y]) => [Number((x + delta.x).toFixed(4)), Number((y + delta.y).toFixed(4))]) }
            : {
                ...state.start,
                x: Number((state.start.x + delta.x).toFixed(4)),
                y: Number((state.start.y + delta.y).toFixed(4)),
            };
        state.current = geometry;
        state.moved = Math.abs(delta.x) > 0.15 || Math.abs(delta.y) > 0.15;
        paintMapElementGeometry(state.element, geometry);
        if (state.moved) status.textContent = `Memindahkan ${state.element.dataset.elementName || state.element.dataset.elementType || 'elemen'}… lepaskan untuk menyimpan.`;
    }, true);

    svg.addEventListener('pointerup', async event => {
        if (!mapElementDragInteraction || event.pointerId !== mapElementDragInteraction.pointerId) return;
        const state = mapElementDragInteraction;
        mapElementDragInteraction = null;
        try { state.element.releasePointerCapture(event.pointerId); } catch (_) {}
        if (!state.moved || !state.current) {
            paintMapElementGeometry(state.element, state.start);
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }
        try {
            const historyEntry = {
                kind: 'map-element-geometry',
                elementId: Number(state.element.dataset.elementId || state.element.dataset.bulkId),
                elementType: String(state.element.dataset.elementType || ''),
                before: state.start,
                after: state.current,
            };
            const nextHistory = editorHistoryStorageAvailable ? buildRoomGeometryHistorySnapshot(historyEntry) : null;
            await saveMapElementGeometry(state.element, state.current, nextHistory);
            if (nextHistory) adoptRoomGeometryHistorySnapshot(nextHistory);
            else pushLocalRoomGeometryHistory(historyEntry);
        } catch (error) {
            paintMapElementGeometry(state.element, state.start);
            status.textContent = error.message || 'Gagal menyimpan posisi elemen.';
        } finally {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }, true);

    svg.addEventListener('pointercancel', event => {
        if (!mapElementDragInteraction || event.pointerId !== mapElementDragInteraction.pointerId) return;
        const state = mapElementDragInteraction;
        mapElementDragInteraction = null;
        paintMapElementGeometry(state.element, state.start);
        try { state.element.releasePointerCapture(event.pointerId); } catch (_) {}
        roomGeometryMutationBusy = false;
        refreshRoomGeometryHistoryButtons();
        status.textContent = 'Pemindahan elemen dibatalkan.';
    }, true);

    function beginDigitalShapeTransform(event, element, mode) {
        if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
            status.textContent = 'Tunggu penyimpanan perubahan sebelumnya selesai.';
            return false;
        }
        const point = rawSvgPoint(event);
        const start = readMapElementGeometry(element);
        if (!point || !start || !Number.isFinite(start.width) || !Number.isFinite(start.height)) return false;
        const center = { x: start.x + start.width / 2, y: start.y + start.height / 2 };
        mapElementShapeInteraction = {
            element,
            mode,
            pointerId: event.pointerId,
            pointer: point,
            start: JSON.parse(JSON.stringify(start)),
            current: JSON.parse(JSON.stringify(start)),
            center,
            startPointerAngle: Math.atan2(point.y - center.y, point.x - center.x) * 180 / Math.PI,
            moved: false,
        };
        roomGeometryMutationBusy = true;
        refreshRoomGeometryHistoryButtons();
        try { element.setPointerCapture(event.pointerId); } catch (_) {}
        status.textContent = mode === 'resize'
            ? 'Tarik handle biru untuk memperbesar atau memperkecil objek.'
            : 'Putar dengan menarik handle hijau di atas objek.';
        return true;
    }

    svg.addEventListener('pointermove', event => {
        const state = mapElementShapeInteraction;
        if (!state || event.pointerId !== state.pointerId) return;
        const point = rawSvgPoint(event);
        if (!point) return;
        let geometry = { ...state.start };
        if (state.mode === 'resize') {
            const dx = point.x - state.pointer.x;
            const dy = point.y - state.pointer.y;
            const radians = Number(state.start.rotation || 0) * Math.PI / 180;
            const localDx = dx * Math.cos(radians) + dy * Math.sin(radians);
            const localDy = -dx * Math.sin(radians) + dy * Math.cos(radians);
            if (String(state.element.dataset.elementType || '') === 'stairs') {
                const scaleX = (state.start.width + localDx) / state.start.width;
                const scaleY = (state.start.height + localDy) / state.start.height;
                const minScale = Math.max(16 / state.start.width, 16 / state.start.height);
                const maxScale = Math.min(
                    (digitalCanvasWorkspaceWidth - state.start.x) / state.start.width,
                    (digitalCanvasWorkspaceHeight - state.start.y) / state.start.height
                );
                const uniformScale = Math.max(minScale, Math.min(maxScale, (scaleX + scaleY) / 2));
                geometry.width = state.start.width * uniformScale;
                geometry.height = state.start.height * uniformScale;
            } else {
                geometry.width = Math.max(40, Math.min(digitalCanvasWorkspaceWidth - state.start.x, state.start.width + localDx));
                geometry.height = Math.max(28, Math.min(digitalCanvasWorkspaceHeight - state.start.y, state.start.height + localDy));
            }
            state.moved = Math.abs(geometry.width - state.start.width) > 0.2 || Math.abs(geometry.height - state.start.height) > 0.2;
        } else {
            const angle = Math.atan2(point.y - state.center.y, point.x - state.center.x) * 180 / Math.PI;
            let delta = angle - state.startPointerAngle;
            while (delta > 180) delta -= 360;
            while (delta < -180) delta += 360;
            geometry.rotation = ((Number(state.start.rotation || 0) + delta) % 360 + 360) % 360;
            state.moved = Math.abs(delta) > 0.4;
        }
        state.current = geometry;
        paintMapElementGeometry(state.element, geometry);
        if (state.moved) status.textContent = state.mode === 'resize'
            ? `Ukuran ${state.element.dataset.elementName || 'objek'} sedang disesuaikan… lepaskan untuk menyimpan.`
            : `Rotasi ${state.element.dataset.elementName || 'objek'}: ${Math.round(geometry.rotation)}°… lepaskan untuk menyimpan.`;
    }, true);

    svg.addEventListener('pointerup', async event => {
        const state = mapElementShapeInteraction;
        if (!state || event.pointerId !== state.pointerId) return;
        mapElementShapeInteraction = null;
        try { state.element.releasePointerCapture(event.pointerId); } catch (_) {}
        if (!state.moved) {
            paintMapElementGeometry(state.element, state.start);
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }
        try {
            const historyEntry = {
                kind: 'map-element-geometry',
                elementId: Number(state.element.dataset.elementId || state.element.dataset.bulkId),
                elementType: String(state.element.dataset.elementType || ''),
                before: state.start,
                after: state.current,
            };
            const nextHistory = editorHistoryStorageAvailable ? buildRoomGeometryHistorySnapshot(historyEntry) : null;
            await saveMapElementGeometry(state.element, state.current, nextHistory);
            if (nextHistory) adoptRoomGeometryHistorySnapshot(nextHistory);
            else pushLocalRoomGeometryHistory(historyEntry);
            status.textContent = state.mode === 'resize'
                ? `${state.element.dataset.elementName || 'Objek'} berhasil diubah ukurannya.`
                : `${state.element.dataset.elementName || 'Objek'} berhasil diputar.`;
        } catch (error) {
            paintMapElementGeometry(state.element, state.start);
            status.textContent = error.message || 'Gagal menyimpan perubahan ukuran/rotasi objek.';
        } finally {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }, true);

    svg.addEventListener('pointercancel', event => {
        const state = mapElementShapeInteraction;
        if (!state || event.pointerId !== state.pointerId) return;
        mapElementShapeInteraction = null;
        paintMapElementGeometry(state.element, state.start);
        try { state.element.releasePointerCapture(event.pointerId); } catch (_) {}
        roomGeometryMutationBusy = false;
        refreshRoomGeometryHistoryButtons();
        status.textContent = 'Perubahan ukuran/rotasi dibatalkan.';
    }, true);

    function bindBulkMapSelectable(element) {
        if (!element || element.dataset.bulkSelectionBound === '1') return;
        element.dataset.bulkSelectionBound = '1';
        if (element.dataset.bulkType === 'map_element' && !element.dataset.elementType) {
            element.dataset.elementType = element.classList.contains('saved-digital-wall') ? 'wall' : 'room';
        }
        // Wall hanya ditampilkan di Digital Map. Pemilihan dan pengeditan
        // geometri Wall tetap dilakukan dari halaman Kelola Ruangan.
        if (element.classList.contains('saved-digital-wall') || String(element.dataset.elementType || '').toLowerCase() === 'wall') {
            element.setAttribute('pointer-events', 'none');
            element.style.setProperty('pointer-events', 'none', 'important');
            element.style.setProperty('cursor', 'default');
            return;
        }
        // Room lama punya handler khusus di bawah. Hindari dua listener pointerdown
        // yang membuat Ctrl+klik menambah lalu langsung membatalkan seleksi.
        if (element.classList.contains('legacy-room') || element.classList.contains('saved-digital-room') || element.classList.contains('saved-digital-facility')) return;

        element.addEventListener('pointerdown', event => {
            if (!openingEditorEnabled || activeTool !== null || event.target.closest('.gate-rotate-handle')) return;
            if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
                event.preventDefault();
                event.stopPropagation();
                status.textContent = 'Penyimpanan perubahan sebelumnya masih berlangsung.';
                return;
            }
            if (['opening', 'door'].includes(String(element.dataset.bulkType || '').toLowerCase())) {
                event.preventDefault();
                event.stopPropagation();
                selectBulkMapElement(element, false, event);
                setOpeningEditorSelection(element);
                beginOpeningDrag(event, element);
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            const additive = event.ctrlKey || event.metaKey || event.shiftKey;
            const shapeHandle = event.target?.closest?.('[data-shape-action]');
            if (!additive && shapeHandle && isTransformableDigitalShape(element)) {
                selectBulkMapElement(element, false, event);
                beginDigitalShapeTransform(event, element, shapeHandle.dataset.shapeAction === 'rotate' ? 'rotate' : 'resize');
                return;
            }
            const selectionKey = bulkMapKey(element.dataset.bulkType, element.dataset.bulkId);
            const selectedTargets = getSelectedGroupMoveTargets();
            const movableElementType = String(element.dataset.elementType
                || (element.classList.contains('saved-digital-stairs') ? 'stairs' : '')
                || (element.classList.contains('saved-digital-corridor') ? 'corridor' : '')
                || element.dataset.template || '').toLowerCase();
            const isSelectedGroupAnchor = !additive
                && bulkMapSelection.has(selectionKey)
                && (selectedTargets.rooms.length + selectedTargets.mapElements.length) > 1
                && element.dataset.bulkType === 'map_element'
                && ['corridor', 'stairs'].includes(movableElementType);
            if (isSelectedGroupAnchor) {
                beginMultiRoomDrag(event, selectedTargets.rooms, selectedTargets.mapElements);
                return;
            }
            selectBulkMapElement(element, additive, event);
            if (!additive && element.dataset.bulkType === 'map_element') {
                beginMapElementDrag(event, element);
            }
        });
    }

    document.querySelectorAll('.bulk-map-selectable').forEach(bindBulkMapSelectable);
    document.querySelectorAll('.map-door-symbol[data-rotatable="1"]').forEach(bindGateRotation);

    function rawSvgPoint(event) {
        const point = svg.createSVGPoint();
        point.x = event.clientX;
        point.y = event.clientY;
        const matrix = svg.getScreenCTM();
        if (!matrix) return null;
        const transformed = point.matrixTransform(matrix.inverse());
        return { x: transformed.x, y: transformed.y };
    }

    function getDoorNormal(dx, dy, side = 'top', swing = 'in') {
        const length = Math.max(0.001, Math.hypot(dx, dy));
        let nx = -dy / length;
        let ny = dx / length;
        if (Math.abs(dx) >= Math.abs(dy)) {
            const wantsPositive = side === 'bottom';
            if ((ny >= 0) !== wantsPositive) { nx *= -1; ny *= -1; }
        } else {
            const wantsPositive = side === 'right';
            if ((nx >= 0) !== wantsPositive) { nx *= -1; ny *= -1; }
        }
        if (swing === 'out') { nx *= -1; ny *= -1; }
        return { x: nx, y: ny, length };
    }

    function paintDoorSymbol(group, x1, y1, x2, y2, side, swing) {
        const dx = x2 - x1;
        const dy = y2 - y1;
        const normal = getDoorNormal(dx, dy, side, swing);
        const isGate = (group.dataset.type || '').toLowerCase() === 'gate';
        const symbolLength = 11;
        const tangentX = dx / Math.max(.001, normal.length);
        const tangentY = dy / Math.max(.001, normal.length);
        const arcStartX = x1 + tangentX * symbolLength;
        const arcStartY = y1 + tangentY * symbolLength;
        const leafX = x1 + normal.x * symbolLength;
        const leafY = y1 + normal.y * symbolLength;
        const cross = (tangentX * (leafY - y1)) - (tangentY * (leafX - x1));
        const sweep = cross >= 0 ? 1 : 0;
        const arc = `M ${arcStartX} ${arcStartY} A ${symbolLength} ${symbolLength} 0 0 ${sweep} ${leafX} ${leafY}`;

        const setLine = (selector, ax, ay, bx, by) => {
            const node = group.querySelector(selector);
            if (!node) return;
            node.setAttribute('x1', ax); node.setAttribute('y1', ay);
            node.setAttribute('x2', bx); node.setAttribute('y2', by);
        };
        setLine('.map-door-gap', x1, y1, x2, y2);
        setLine('.map-door-leaf', x1, y1, leafX, leafY);
        setLine('.map-door-hitarea', x1, y1, x2, y2);
        group.querySelector('.map-door-arc')?.setAttribute('d', arc);
        const handle = group.querySelector('.map-door-handle');
        if (handle) { handle.setAttribute('cx', leafX); handle.setAttribute('cy', leafY); }
        const midX = (x1 + x2) / 2, midY = (y1 + y2) / 2;
        const woodIcon = group.querySelector('.digital-door-wood-icon');
        if (woodIcon) {
            const angle = Math.atan2(dy, dx) * 180 / Math.PI;
            woodIcon.setAttribute('transform', `translate(${midX} ${midY}) rotate(${angle})`);
        }
        const secondaryLeafX = x2 - tangentX * symbolLength + normal.x * symbolLength;
        const secondaryLeafY = y2 - tangentY * symbolLength + normal.y * symbolLength;
        setLine('.digital-door-secondary-leaf', x2, y2, secondaryLeafX, secondaryLeafY);
        const secondaryStartX = x2 - tangentX * symbolLength;
        const secondaryStartY = y2 - tangentY * symbolLength;
        const cross2 = (-tangentX * (secondaryLeafY - y2)) - (-tangentY * (secondaryLeafX - x2));
        const sweep2 = cross2 >= 0 ? 1 : 0;
        group.querySelector('.digital-door-secondary-arc')?.setAttribute('d', `M ${secondaryStartX} ${secondaryStartY} A ${symbolLength} ${symbolLength} 0 0 ${sweep2} ${secondaryLeafX} ${secondaryLeafY}`);
        const offset = 2.2;
        setLine('.digital-door-sliding-a', x1 + normal.x * offset, y1 + normal.y * offset, midX + normal.x * offset, midY + normal.y * offset);
        setLine('.digital-door-sliding-b', midX - normal.x * offset, midY - normal.y * offset, x2 - normal.x * offset, y2 - normal.y * offset);
        group.querySelector('.digital-door-extra')?.setAttribute('d', `M ${x1} ${y1} L ${midX + normal.x * symbolLength} ${midY + normal.y * symbolLength} L ${x2} ${y2}`);
        const rotateHandle = group.querySelector('.gate-rotate-handle');
        if (rotateHandle) {
            rotateHandle.setAttribute('cx', midX + normal.x * (symbolLength + 7));
            rotateHandle.setAttribute('cy', midY + normal.y * (symbolLength + 7));
        }
        const customImage = group.querySelector('.map-door-custom-art');
        if (customImage) {
            const imageWidth = Number(customImage.getAttribute('width')) || Math.max(16, Math.min(42, normal.length * .9));
            const imageHeight = Number(customImage.getAttribute('height')) || 18;
            const angle = Math.atan2(dy, dx) * 180 / Math.PI;
            customImage.setAttribute('x', midX - imageWidth / 2);
            customImage.setAttribute('y', midY - imageHeight / 2);
            customImage.setAttribute('transform', `rotate(${angle} ${midX} ${midY})`);
        }
        group.dataset.side = side;
        group.dataset.swing = swing || 'in';
        const moveHandle = group.querySelector('.opening-editor-move-handle');
        if (moveHandle) {
            moveHandle.setAttribute('cx', midX);
            moveHandle.setAttribute('cy', midY);
        }
    }

    function setOpeningEditorSelection(group) {
        document.querySelectorAll('.map-door-symbol.opening-editor-selected').forEach(node => {
            node.classList.remove('opening-editor-selected');
        });
        openingEditorSelected = group || null;
        if (openingEditorSelected) {
            openingEditorSelected.classList.add('opening-editor-selected');
            openingEditorSideActions?.classList.remove('hidden');
            const label = openingEditorSelected.getAttribute('aria-label') || 'Opening';
            const roomId = openingEditorSelected.dataset.roomId || 'tanpa Room';
            if (openingEditorStatus) openingEditorStatus.textContent = `${label} dipilih (Room #${roomId}). Seret ke sisi tujuan atau gunakan tombol arah.`;
        } else {
            openingEditorSideActions?.classList.add('hidden');
            if (openingEditorStatus) openingEditorStatus.textContent = openingEditorEnabled
                ? 'Editor aktif untuk seluruh objek. Pilih pintu untuk memindahkan atau mengubah sisinya.'
                : 'Editor nonaktif. Aktifkan untuk memilih dan mengedit objek pada denah.';
        }
    }

    function refreshDigitalMapInteractionSurface() {
        if (!svg || !mapContainer || !workspacePlane) return;

        // Re-apply the live canvas surface after changing Editor mode. This is
        // intentionally synchronous for pointer-events and then re-renders
        // once the browser has applied the mode/layout classes.
        mapContainer.style.setProperty('pointer-events', 'auto', 'important');
        workspacePlane.style.setProperty('pointer-events', 'auto', 'important');
        svg.style.setProperty('pointer-events', 'auto', 'important');
        svg.style.setProperty('display', 'block', 'important');

        // Hit-testing must cover every selectable SVG object, not only Room
        // and Facility groups. In particular, saved-digital-area polygons were
        // previously excluded by pointer-events:none and could never be clicked.
        svg.querySelectorAll('.bulk-map-selectable').forEach(group => {
            if (group.classList.contains('legacy-room-mirror-anchor')) {
                group.setAttribute('pointer-events', 'none');
                group.style.setProperty('pointer-events', 'none', 'important');
                return;
            }
            const isWall = group.classList.contains('saved-digital-wall')
                || String(group.dataset.elementType || '').toLowerCase() === 'wall'
                || String(group.dataset.layer || '').toLowerCase() === 'wall';
            const isDoor = group.classList.contains('map-door-symbol');
            // Wall tetap terlihat, tetapi tidak menerima klik, drag, atau seleksi
            // di editor Digital Map. Edit geometri Wall hanya di /rooms.
            if (isWall) {
                group.setAttribute('pointer-events', 'none');
                group.style.setProperty('pointer-events', 'none', 'important');
                group.style.setProperty('cursor', 'default');
                return;
            }
            const tagName = String(group.tagName || '').toLowerCase();
            const hitMode = isDoor ? 'visiblePainted' : 'all';
            group.setAttribute('pointer-events', hitMode);
            group.style.setProperty('pointer-events', hitMode, 'important');
            group.style.setProperty('touch-action', 'none');

            // SVG primitives (polygon/line) are their own hit-area. Groups use
            // their direct base rect; art/text are deliberately click-through.
            if (tagName === 'polygon' || tagName === 'line') {
                group.style.setProperty('cursor', 'pointer');
            }
            group.querySelectorAll(':scope > .digital-room-base-rect, :scope > rect').forEach(hitArea => {
                hitArea.setAttribute('pointer-events', 'all');
                hitArea.style.setProperty('pointer-events', 'all', 'important');
            });
            group.querySelectorAll(':scope > .digital-room-art-layer, :scope > .digital-room-design-art, :scope > .design-outline, :scope > .digital-map-label, :scope > text')
                .forEach(node => {
                    node.setAttribute('pointer-events', 'none');
                    node.style.setProperty('pointer-events', 'none', 'important');
                });
        });

        requestAnimationFrame(() => {
            renderDigitalCanvasSurface();
            applyDigitalGridZoom(digitalGridZoom);
        });
    }

    function syncDigitalSelectionAfterModeChange() {
        // Jangan meninggalkan state pointer/marquee lama ketika mode diganti.
        if (digitalMarqueeState) {
            finishDigitalMarquee({ pointerId: digitalMarqueeState.pointerId }, true);
        }
        interaction = null;
        multiRoomInteraction = null;
        gateRotationInteraction = null;
        openingDragInteraction = null;
        mapElementDragInteraction = null;

        // Bangun ulang pilihan geometri dari target desain yang masih valid.
        // Listener pointer sudah terpasang sekali di window; perubahan mode cukup
        // menyinkronkan state/CSS, tidak memerlukan refresh atau pasang ulang.
        bulkMapSelection.clear();
        if (openingEditorEnabled) {
            designTargetSelection.forEach(({ element }) => {
                if (!element?.isConnected) return;
                const type = String(element.dataset.bulkType || '');
                const id = Number(element.dataset.bulkId);
                if (!type || !Number.isInteger(id) || id < 1) return;
                bulkMapSelection.set(bulkMapKey(type, id), { type, id, elementType: element.dataset.elementType || '', element });
            });
        }
        refreshBulkMapSelection();
        refreshDesignTargetClasses();
        if (typeof refreshRoomManagerSelection === 'function') refreshRoomManagerSelection();
    }

    function setOpeningEditorMode(enabled) {
        openingEditorEnabled = Boolean(enabled);
        try {
            writeEditorStorage('localStorage', editorPreferenceKey, openingEditorEnabled ? 'true' : 'false');
        } catch (_) {}
        openingEditorPanel?.classList.toggle('is-active', openingEditorEnabled);
        mapContainer?.classList.toggle('opening-edit-mode', openingEditorEnabled);
        mapContainer?.classList.toggle('digital-editor-mode', openingEditorEnabled);
        refreshDigitalMapInteractionSurface();
        if (openingEditorToggle) {
            openingEditorToggle.classList.toggle('is-active', openingEditorEnabled);
            openingEditorToggle.textContent = openingEditorEnabled ? 'Nonaktifkan Editor' : 'Aktifkan Editor';
            openingEditorToggle.setAttribute('aria-pressed', openingEditorEnabled ? 'true' : 'false');
        }
        if (openingEditorBadge) {
            openingEditorBadge.textContent = openingEditorEnabled ? 'AKTIF' : 'NONAKTIF';
            openingEditorBadge.className = openingEditorEnabled
                ? 'rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-700'
                : 'rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600';
        }
        if (!openingEditorEnabled) {
            designActions?.removeAttribute('aria-hidden');
            designActions?.removeAttribute('inert');
            designModal?.removeAttribute('aria-hidden');
            designModal?.removeAttribute('inert');
            if (activeTool !== null) {
                activeTool = null;
                mapContainer?.classList.remove('is-tool-active');
                roomToolPanel?.classList.add('hidden');
                wallToolPanel?.classList.add('hidden');
                setActiveDigitalTool(selectToolButton);
            }
            if (interaction) {
                const current = interaction;
                updateDigitalRoomVisual(current.group, current.startX, current.startY, current.startWidth, current.startHeight);
                transformAttachedRoomWallSnapshots(current, { x: current.startX, y: current.startY, width: current.startWidth, height: current.startHeight });
                interaction = null;
            }
            if (multiRoomInteraction) {
                const current = multiRoomInteraction;
                current.rooms.forEach(room => {
                    updateDigitalRoomVisual(room.group, room.before.x, room.before.y, room.before.width, room.before.height);
                    transformAttachedRoomWallSnapshots(room.historyState, room.before);
                });
                (current.mapElements || []).forEach(item => paintMapElementGeometry(item.element, item.before));
                multiRoomInteraction = null;
            }
            if (gateRotationInteraction) {
                const rotation = gateRotationInteraction;
                paintDoorSymbol(rotation.group, rotation.start.x1, rotation.start.y1, rotation.start.x2, rotation.start.y2, rotation.start.side, rotation.swing);
                gateRotationInteraction = null;
            }
            if (openingDragInteraction) {
                previewOpeningGeometry(openingDragInteraction.group, openingDragInteraction.start);
                openingDragInteraction = null;
            }
            if (mapElementDragInteraction) {
                paintMapElementGeometry(mapElementDragInteraction.element, mapElementDragInteraction.start);
                mapElementDragInteraction = null;
            }
            if (mapElementShapeInteraction) {
                paintMapElementGeometry(mapElementShapeInteraction.element, mapElementShapeInteraction.start);
                mapElementShapeInteraction = null;
            }
            setOpeningEditorSelection(null);

            // Matikan pemilihan geometri saat Editor OFF; target desain tetap dapat dipakai.
            bulkMapSelection.clear();
            clearDigitalSelection(false);
            syncDigitalSelectionAfterModeChange();
            const designTargets = getDesignTargetEntries();
            designLastAnchor = designTargets.length ? designTargets[designTargets.length - 1].element : null;
            if (designLastAnchor?.isConnected && activeTool === null) {
                positionDesignTrigger(designLastAnchor);
            } else {
                hideDesignTrigger();
            }
        } else {
            // Fitur ganti desain hanya tersedia saat Editor NONAKTIF.
            // Kunci toolbar dan katalog pada mode aktif; tidak cukup hanya
            // mengandalkan posisi floating trigger yang mungkin tersimpan.
            hideDesignTrigger();
            designActions?.setAttribute('aria-hidden', 'true');
            designActions?.setAttribute('inert', '');
            designModal?.classList.add('hidden');
            designModal?.setAttribute('aria-hidden', 'true');
            designModal?.setAttribute('inert', '');
            designModalTargetSnapshot = null;
            // Selalu mulai Editor ON dalam Select. Tool gambar yang tertinggal
            // dari sesi sebelumnya tidak boleh memblokir drag Room.
            activeTool = null;
            mapContainer?.classList.remove('is-tool-active');
            roomToolPanel?.classList.add('hidden');
            wallToolPanel?.classList.add('hidden');
            setActiveDigitalTool(selectToolButton);
            syncDigitalSelectionAfterModeChange();
            hideDesignTrigger();
            designActions?.classList.add('hidden');
            designActions?.setAttribute('aria-hidden', 'true');
            designActions?.setAttribute('inert', '');
            designModal?.classList.add('hidden');
            designModal?.setAttribute('aria-hidden', 'true');
            designModal?.setAttribute('inert', '');
            if (openingEditorStatus) {
                openingEditorStatus.textContent = 'Editor aktif dalam mode Select. Klik Room untuk memilihnya; Ctrl + drag untuk memilih beberapa Room. Lepaskan mouse untuk menyimpan perpindahan.';
            }
        }
    }

    function projectPointToWall(point, wall) {
        const ax = Number(wall.x1) * 12;
        const ay = Number(wall.y1) * 7;
        const bx = Number(wall.x2) * 12;
        const by = Number(wall.y2) * 7;
        const dx = bx - ax;
        const dy = by - ay;
        const lengthSquared = dx * dx + dy * dy;
        if (!Number.isFinite(lengthSquared) || lengthSquared < 0.0001) return null;
        const rawT = ((point.x - ax) * dx + (point.y - ay) * dy) / lengthSquared;
        const length = Math.sqrt(lengthSquared);
        const clampedT = Math.max(0, Math.min(1, rawT));
        const projected = { x: ax + dx * clampedT, y: ay + dy * clampedT };
        return {
            x: projected.x,
            y: projected.y,
            distance: Math.hypot(point.x - projected.x, point.y - projected.y),
            length,
            dx,
            dy,
            ax,
            ay,
            bx,
            by,
            rawT,
        };
    }

    function getRoomEditorWalls(roomId) {
        return (Array.isArray(openingEditorWalls) ? openingEditorWalls : []).filter(wall =>
            Number(wall.room_id) === Number(roomId) && ['top', 'right', 'bottom', 'left'].includes(String(wall.side || '').toLowerCase())
        );
    }

    // Seluruh Wall canonical milik Room, termasuk sisi custom, dipakai untuk
    // menemukan Opening yang terikat melalui wall_id (meski room_id Opening null).
    function getRoomEditorWallIds(roomId) {
        return new Set((Array.isArray(openingEditorWalls) ? openingEditorWalls : [])
            .filter(wall => Number(wall.room_id) === Number(roomId))
            .map(wall => Number(wall.id))
            .filter(id => Number.isInteger(id) && id > 0));
    }

    function resolveOpeningRoomId(group) {
        const directRoomId = Number(group?.dataset?.roomId || 0);
        if (directRoomId > 0) return directRoomId;
        const wallId = Number(group?.dataset?.wallId || 0);
        if (wallId <= 0) return 0;
        const owningWall = (Array.isArray(openingEditorWalls) ? openingEditorWalls : [])
            .find(wall => Number(wall.id) === wallId);
        return Number(owningWall?.room_id || 0);
    }

    function applySyncedAiWallGeometry(walls) {
        if (!Array.isArray(walls) || !walls.length) return;
        const byId = new Map(walls
            .filter(wall => wall && Number.isInteger(Number(wall.id)))
            .map(wall => [Number(wall.id), wall]));

        openingEditorWalls = (Array.isArray(openingEditorWalls) ? openingEditorWalls : []).map(wall => {
            const synced = byId.get(Number(wall.id));
            return synced ? { ...wall, ...synced } : wall;
        });
        const knownIds = new Set(openingEditorWalls.map(wall => Number(wall.id)));
        walls.forEach(wall => {
            const id = Number(wall?.id || 0);
            if (id > 0 && !knownIds.has(id)) openingEditorWalls.push(wall);
        });
    }

    function findOpeningWall(roomId, side = null, point = null) {
        const roomWalls = getRoomEditorWalls(roomId);
        if (!roomWalls.length) return null;
        if (side) return roomWalls.find(wall => String(wall.side).toLowerCase() === side) || null;
        if (!point) return null;
        let best = null;
        roomWalls.forEach(wall => {
            const projection = projectPointToWall(point, wall);
            if (!projection) return;
            if (!best || projection.distance < best.projection.distance) best = { wall, projection };
        });
        return best;
    }

    function buildOpeningOnWall(group, wall, pointerPoint) {
        const projection = projectPointToWall(pointerPoint, wall);
        if (!projection) return null;
        const initialX1 = Number(group.dataset.x1) * 12;
        const initialY1 = Number(group.dataset.y1) * 7;
        const initialX2 = Number(group.dataset.x2) * 12;
        const initialY2 = Number(group.dataset.y2) * 7;
        const currentSpan = Math.hypot(initialX2 - initialX1, initialY2 - initialY1);
        const span = Math.max(9, Math.min(26, Number.isFinite(currentSpan) ? currentSpan : 16, projection.length));
        const half = span / 2;
        const tMargin = projection.length > 0 ? Math.min(0.49, half / projection.length) : 0;
        const t = Math.max(tMargin, Math.min(1 - tMargin, projection.rawT));
        const centerX = projection.ax + projection.dx * t;
        const centerY = projection.ay + projection.dy * t;
        const tangentX = projection.dx / projection.length;
        const tangentY = projection.dy / projection.length;
        const side = String(wall.side || 'custom').toLowerCase();
        return {
            x1: (centerX - tangentX * half) / 12,
            y1: (centerY - tangentY * half) / 7,
            x2: (centerX + tangentX * half) / 12,
            y2: (centerY + tangentY * half) / 7,
            side,
            wallId: Number(wall.id),
            roomId: Number(wall.room_id),
        };
    }

    function openingUpdateUrl(group) {
        const explicit = String(group.dataset.updateUrl || '').trim();
        if (explicit && !explicit.includes('/undefined')) return explicit;
        const mapId = Number(group.dataset.mapId || digitalMapId);
        const recordId = Number(group.dataset.recordId || group.dataset.bulkId);
        return `/admin/maps/${mapId}/openings/${recordId}`;
    }

    function previewOpeningGeometry(group, geometry) {
        paintDoorSymbol(group,
            geometry.x1 * 12, geometry.y1 * 7,
            geometry.x2 * 12, geometry.y2 * 7,
            geometry.side, group.dataset.swing || 'in'
        );
        group.dataset.x1 = Number(geometry.x1).toFixed(4);
        group.dataset.y1 = Number(geometry.y1).toFixed(4);
        group.dataset.x2 = Number(geometry.x2).toFixed(4);
        group.dataset.y2 = Number(geometry.y2).toFixed(4);
        group.dataset.side = geometry.side;
        group.dataset.wallId = String(geometry.wallId);
        group.dataset.roomId = String(geometry.roomId);
    }

    async function persistOpeningGeometry(group, geometry, editorHistory = null) {
        const previous = {
            x1: Number(group.dataset.x1), y1: Number(group.dataset.y1),
            x2: Number(group.dataset.x2), y2: Number(group.dataset.y2),
            side: group.dataset.side || 'top',
            wallId: Number(group.dataset.wallId || 0), roomId: Number(group.dataset.roomId || 0),
        };
        const payload = {
            x1: Number(geometry.x1.toFixed(4)),
            y1: Number(geometry.y1.toFixed(4)),
            x2: Number(geometry.x2.toFixed(4)),
            y2: Number(geometry.y2.toFixed(4)),
            wall_id: Number(geometry.wallId),
            room_id: Number(geometry.roomId),
            side: geometry.side,
            type: group.dataset.type || 'door',
            swing: group.dataset.swing || 'none',
        };
        if (editorHistory) payload.editor_history = editorHistory;
        previewOpeningGeometry(group, geometry);
        try {
            const result = await sendJson(openingUpdateUrl(group), 'PUT', payload);
            if (editorHistory && result.editor_history_saved !== true) {
                throw new Error('Perubahan pintu dibatalkan karena riwayat Undo/Redo gagal disimpan.');
            }
        } catch (error) {
            previewOpeningGeometry(group, previous);
            throw error;
        }
        const roomLabel = group.dataset.roomName || `Room #${geometry.roomId}`;
        const objectLabel = group.dataset.bulkType === 'door' ? 'Pintu' : 'Opening';
        if (openingEditorStatus) openingEditorStatus.textContent = `Tersimpan: ${group.getAttribute('aria-label') || objectLabel} dipindah ke sisi ${geometry.side} (${roomLabel}).`;
        status.textContent = `Posisi ${group.getAttribute('aria-label') || objectLabel} berhasil disimpan pada sisi Wall ${geometry.side}.`;
    }

    function beginOpeningDrag(event, group) {
        const roomId = resolveOpeningRoomId(group);
        if (!roomId) {
            if (openingEditorStatus) openingEditorStatus.textContent = 'Pintu ini belum terhubung ke Room. Hubungkan Room terlebih dahulu sebelum memindahkannya.';
            return;
        }
        if (!getRoomEditorWalls(roomId).length) {
            if (openingEditorStatus) openingEditorStatus.textContent = `Room #${roomId} belum memiliki Wall sisi top/right/bottom/left yang bisa dipakai untuk snap.`;
            return;
        }
        const point = rawSvgPoint(event);
        if (!point) return;
        openingDragInteraction = {
            group,
            pointerId: event.pointerId,
            start: {
                x1: Number(group.dataset.x1), y1: Number(group.dataset.y1),
                x2: Number(group.dataset.x2), y2: Number(group.dataset.y2),
                side: group.dataset.side || 'top',
                wallId: Number(group.dataset.wallId || 0),
                roomId,
            },
            current: null,
            moved: false,
        };
        roomGeometryMutationBusy = true;
        refreshRoomGeometryHistoryButtons();
        try { group.setPointerCapture(event.pointerId); } catch (_) {}
        const nearest = findOpeningWall(roomId, null, point);
        if (nearest) {
            const geometry = buildOpeningOnWall(group, nearest.wall, point);
            if (geometry) {
                openingDragInteraction.current = geometry;
                previewOpeningGeometry(group, geometry);
            }
        }
    }

    svg.addEventListener('pointermove', event => {
        if (!openingDragInteraction || event.pointerId !== openingDragInteraction.pointerId) return;
        const point = rawSvgPoint(event);
        if (!point) return;
        const state = openingDragInteraction;
        const nearest = findOpeningWall(state.start.roomId, null, point);
        if (!nearest) return;
        const geometry = buildOpeningOnWall(state.group, nearest.wall, point);
        if (!geometry) return;
        state.current = geometry;
        state.moved = true;
        previewOpeningGeometry(state.group, geometry);
        if (openingEditorStatus) openingEditorStatus.textContent = `Memindahkan ke sisi ${geometry.side}. Lepaskan untuk menyimpan.`;
    }, true);

    svg.addEventListener('pointerup', async event => {
        if (!openingDragInteraction || event.pointerId !== openingDragInteraction.pointerId) return;
        const state = openingDragInteraction;
        openingDragInteraction = null;
        try { state.group.releasePointerCapture(event.pointerId); } catch (_) {}
        if (!state.moved || !state.current) {
            previewOpeningGeometry(state.group, state.start);
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }
        try {
            const historyEntry = {
                kind: state.group.dataset.bulkType === 'door' ? 'door-geometry' : 'opening-geometry',
                bulkType: state.group.dataset.bulkType || 'opening',
                recordId: Number(state.group.dataset.bulkId || state.group.dataset.recordId),
                before: { ...state.start },
                after: { ...state.current },
                type: state.group.dataset.type || 'door',
                swing: state.group.dataset.swing || 'in',
            };
            const nextHistory = buildRoomGeometryHistorySnapshot(historyEntry);
            await persistOpeningGeometry(state.group, state.current, nextHistory);
            adoptRoomGeometryHistorySnapshot(nextHistory);
        } catch (error) {
            previewOpeningGeometry(state.group, state.start);
            if (openingEditorStatus) openingEditorStatus.textContent = error.message || 'Gagal menyimpan posisi pintu.';
            status.textContent = error.message || 'Gagal menyimpan posisi pintu.';
        } finally {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }, true);

    svg.addEventListener('pointercancel', event => {
        if (!openingDragInteraction || event.pointerId !== openingDragInteraction.pointerId) return;
        const state = openingDragInteraction;
        openingDragInteraction = null;
        previewOpeningGeometry(state.group, state.start);
        try { state.group.releasePointerCapture(event.pointerId); } catch (_) {}
        roomGeometryMutationBusy = false;
        refreshRoomGeometryHistoryButtons();
        if (openingEditorStatus) openingEditorStatus.textContent = 'Pemindahan dibatalkan.';
    }, true);

    async function moveSelectedOpeningToSide(side) {
        const group = openingEditorSelected;
        if (!openingEditorEnabled || !group?.isConnected) return;
        const roomId = resolveOpeningRoomId(group);
        const wall = findOpeningWall(roomId, side);
        if (!wall) {
            if (openingEditorStatus) openingEditorStatus.textContent = `Wall sisi ${side} tidak ditemukan untuk Room #${roomId}.`;
            return;
        }
        const center = {
            x: ((Number(group.dataset.x1) + Number(group.dataset.x2)) / 2) * 12,
            y: ((Number(group.dataset.y1) + Number(group.dataset.y2)) / 2) * 7,
        };
        const original = {
            x1: Number(group.dataset.x1), y1: Number(group.dataset.y1),
            x2: Number(group.dataset.x2), y2: Number(group.dataset.y2),
            side: group.dataset.side || 'top',
            wallId: Number(group.dataset.wallId || 0),
            roomId,
        };
        const geometry = buildOpeningOnWall(group, wall, center);
        if (!geometry) return;
        previewOpeningGeometry(group, geometry);
        try {
            const historyEntry = {
                kind: group.dataset.bulkType === 'door' ? 'door-geometry' : 'opening-geometry',
                bulkType: group.dataset.bulkType || 'opening',
                recordId: Number(group.dataset.bulkId || group.dataset.recordId),
                before: { ...original },
                after: { ...geometry },
                type: group.dataset.type || 'door',
                swing: group.dataset.swing || 'in',
            };
            const nextHistory = buildRoomGeometryHistorySnapshot(historyEntry);
            await persistOpeningGeometry(group, geometry, nextHistory);
            adoptRoomGeometryHistorySnapshot(nextHistory);
        } catch (error) {
            previewOpeningGeometry(group, original);
            if (openingEditorStatus) openingEditorStatus.textContent = error.message || 'Gagal memindahkan pintu.';
            status.textContent = error.message || 'Gagal memindahkan pintu.';
        }
    }

    openingEditorToggle?.addEventListener('click', () => {
        setOpeningEditorMode(!openingEditorEnabled);
    });
    openingEditorSideActions?.querySelectorAll('[data-opening-side]').forEach(button => {
        button.addEventListener('click', () => moveSelectedOpeningToSide(button.dataset.openingSide));
    });

    function bindGateRotation(group) {
        if (!group || group.dataset.rotatable !== '1' || group.dataset.rotationBound === '1') return;
        const handle = group.querySelector('.gate-rotate-handle');
        if (!handle) return;
        group.dataset.rotationBound = '1';
        handle.addEventListener('pointerdown', event => {
            if (!openingEditorEnabled || activeTool !== null) return;
            event.preventDefault();
            event.stopPropagation();
            const x1 = Number(group.dataset.x1) * 12;
            const y1 = Number(group.dataset.y1) * 7;
            const x2 = Number(group.dataset.x2) * 12;
            const y2 = Number(group.dataset.y2) * 7;
            if (![x1, y1, x2, y2].every(Number.isFinite)) return;
            gateRotationInteraction = {
                group, midX: (x1 + x2) / 2, midY: (y1 + y2) / 2,
                length: Math.max(10, Math.hypot(x2 - x1, y2 - y1)),
                start: { x1, y1, x2, y2, side: group.dataset.side || 'top' },
                swing: group.dataset.swing || 'in',
                pointerId: event.pointerId
            };
            roomGeometryMutationBusy = true;
            refreshRoomGeometryHistoryButtons();
            try { svg.setPointerCapture(event.pointerId); } catch (_) {}
            status.textContent = 'Putar gerbang dengan menggeser titik biru di sekitar gerbang.';
        });
    }

    svg.addEventListener('pointermove', event => {
        if (!gateRotationInteraction || event.pointerId !== gateRotationInteraction.pointerId) return;
        const point = rawSvgPoint(event);
        if (!point) return;
        const state = gateRotationInteraction;
        const vx = point.x - state.midX;
        const vy = point.y - state.midY;
        const distance = Math.hypot(vx, vy);
        if (distance < 3) return;
        let nx = vx / distance;
        let ny = vy / distance;
        if (state.swing === 'out') { nx *= -1; ny *= -1; }
        const tangentX = ny;
        const tangentY = -nx;
        const half = state.length / 2;
        const x1 = state.midX - tangentX * half;
        const y1 = state.midY - tangentY * half;
        const x2 = state.midX + tangentX * half;
        const y2 = state.midY + tangentY * half;
        const dx = x2 - x1, dy = y2 - y1;
        const side = Math.abs(dx) >= Math.abs(dy) ? (ny >= 0 ? 'bottom' : 'top') : (nx >= 0 ? 'right' : 'left');
        state.current = { x1, y1, x2, y2, side };
        paintDoorSymbol(state.group, x1, y1, x2, y2, side, state.swing);
    });

    svg.addEventListener('pointerup', async event => {
        if (!gateRotationInteraction || event.pointerId !== gateRotationInteraction.pointerId) return;
        const state = gateRotationInteraction;
        gateRotationInteraction = null;
        const final = state.current;
        if (!final) {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }
        const group = state.group;
        const endpointData = {
            x1: Number((final.x1 / 12).toFixed(4)), y1: Number((final.y1 / 7).toFixed(4)),
            x2: Number((final.x2 / 12).toFixed(4)), y2: Number((final.y2 / 7).toFixed(4)),
            side: final.side, swing: state.swing, type: group.dataset.type || 'gate'
        };
        const mapId = Number(group.dataset.mapId || digitalMapId);
        const recordId = Number(group.dataset.recordId || group.dataset.bulkId);
        const sourceType = String(group.dataset.bulkType || '').toLowerCase();
        const url = sourceType === 'opening'
            ? `/admin/maps/${mapId}/openings/${recordId}`
            : `/admin/maps/${mapId}/doors/${recordId}`;
        if (!Number.isInteger(mapId) || mapId < 1 || !Number.isInteger(recordId) || recordId < 1 || !['opening', 'door'].includes(sourceType)) {
            paintDoorSymbol(group, state.start.x1, state.start.y1, state.start.x2, state.start.y2, state.start.side, state.swing);
            status.textContent = 'ID atau jenis data pintu/gerbang tidak ditemukan; rotasi dibatalkan.';
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }
        try {
            const historyBefore = {
                x1: Number((state.start.x1 / 12).toFixed(4)), y1: Number((state.start.y1 / 7).toFixed(4)),
                x2: Number((state.start.x2 / 12).toFixed(4)), y2: Number((state.start.y2 / 7).toFixed(4)),
                side: state.start.side,
                wallId: Number(group.dataset.wallId || 0),
                roomId: Number(group.dataset.roomId || 0),
            };
            const historyAfter = {
                ...endpointData,
                wallId: Number(group.dataset.wallId || 0),
                roomId: Number(group.dataset.roomId || 0),
            };
            const nextHistory = buildRoomGeometryHistorySnapshot({
                kind: 'door-geometry', bulkType: sourceType, recordId,
                before: historyBefore, after: historyAfter,
                type: endpointData.type, swing: endpointData.swing,
            });
            const result = await sendJson(url, 'PUT', { ...endpointData, editor_history: nextHistory });
            if (result.editor_history_saved !== true) throw new Error('Rotasi pintu dibatalkan karena riwayat Undo/Redo gagal disimpan.');
            group.dataset.x1 = endpointData.x1; group.dataset.y1 = endpointData.y1;
            group.dataset.x2 = endpointData.x2; group.dataset.y2 = endpointData.y2;
            group.dataset.side = endpointData.side;
            group.dataset.swing = endpointData.swing;
            paintDoorSymbol(group, final.x1, final.y1, final.x2, final.y2, final.side, state.swing);
            adoptRoomGeometryHistorySnapshot(nextHistory);
            status.textContent = 'Posisi, arah, dan bukaan pintu berhasil disimpan.';
        } catch (error) {
            paintDoorSymbol(group, state.start.x1, state.start.y1, state.start.x2, state.start.y2, state.start.side, state.swing);
            status.textContent = error.message || 'Gagal menyimpan rotasi gerbang.';
        } finally {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    });

    svg.addEventListener('pointercancel', event => {
        if (!gateRotationInteraction || event.pointerId !== gateRotationInteraction.pointerId) return;
        const state = gateRotationInteraction;
        gateRotationInteraction = null;
        paintDoorSymbol(state.group, state.start.x1, state.start.y1, state.start.x2, state.start.y2, state.start.side, state.swing);
        try { svg.releasePointerCapture(event.pointerId); } catch (_) {}
        roomGeometryMutationBusy = false;
        refreshRoomGeometryHistoryButtons();
        status.textContent = 'Rotasi gerbang dibatalkan.';
    });

    let isDrawingWall = false;
    let wallStartPoint = null;
    let temporaryWall = null;
    let pendingWall = null;


    /*
    |--------------------------------------------------------------------------
    | Tool selection
    |--------------------------------------------------------------------------
    */

    function setActiveDigitalTool(activeButton) {
        [...tools, selectToolButton].filter(Boolean).forEach(button => {
            button.classList.remove('bg-blue-50', 'border-blue-300', 'text-blue-700', 'is-active');
            button.setAttribute('aria-pressed', button === activeButton ? 'true' : 'false');
            button.style.backgroundColor = '';
            button.style.color = '';
            button.style.borderColor = '';
        });
        if (activeButton) {
            activeButton.classList.add('is-active');
            activeButton.style.backgroundColor = '#eff6ff';
            activeButton.style.color = '#1d4ed8';
            activeButton.style.borderColor = '#bfdbfe';
            activeButton.blur();
        }
    }

    function showDigitalToolPanel(tool) {
        roomToolPanel?.classList.toggle('hidden', tool !== 'room');
        wallToolPanel?.classList.toggle('hidden', tool !== 'wall');
        doorToolPanel?.classList.toggle('hidden', tool !== 'door');
        shapeToolPanel?.classList.toggle('hidden', !['corridor', 'stairs'].includes(tool));
        toolCancelButton?.classList.toggle('hidden', !tool && !pendingShapeTemplate);
    }

    function clearTemporaryDoorDrawing() {
        if (doorDrawPointerId !== null) {
            try { svg.releasePointerCapture(doorDrawPointerId); } catch (_) {}
        }
        isDrawingDoor = false;
        doorDrawPointerId = null;
        temporaryDoorLine?.remove();
        temporaryDoorLine = null;
        pendingManualDoor = null;
        doorSaveButton?.classList.add('hidden');
        if (doorSaveButton) {
            doorSaveButton.disabled = false;
            doorSaveButton.textContent = 'Simpan Door';
        }
    }

    function cancelActiveDigitalTool(showStatus = true) {
        if (roomDrawPointerId !== null) {
            try { svg.releasePointerCapture(roomDrawPointerId); } catch (_) {}
        }
        if (isDrawing) {
            isDrawing = false;
            roomDrawPointerId = null;
        }
        if (roomTemplateDrag?.pointerId !== undefined) {
            try { svg.releasePointerCapture(roomTemplateDrag.pointerId); } catch (_) {}
        }
        roomTemplateDrag = null;
        pendingRoom?.previewGroup?.remove();
        temporaryRect?.remove();
        temporaryRect = null;
        pendingRoom = null;
        createRoomButton?.classList.add('hidden');
        saveRoomButton?.classList.add('hidden');

        isDrawingWall = false;
        temporaryWall?.remove();
        temporaryWall = null;
        wallStartPoint = null;
        pendingWall = null;
        saveWallButton?.classList.add('hidden');
        if (saveWallButton) {
            saveWallButton.disabled = false;
            saveWallButton.textContent = 'Simpan Wall';
        }

        clearTemporaryDoorDrawing();
        if (shapeTemplateDrag?.pointerId !== undefined) {
            try { svg.releasePointerCapture(shapeTemplateDrag.pointerId); } catch (_) {}
        }
        pendingShapeTemplate?.group?.remove();
        pendingShapeTemplate = null;
        shapeTemplateDrag = null;

        activeTool = null;
        mapContainer?.classList.remove('is-tool-active');
        showDigitalToolPanel(null);
        setActiveDigitalTool(selectToolButton);
        if (showStatus && status) status.textContent = 'Aksi Tool dibatalkan. Mode Select aktif.';
    }

    function getDigitalTemplateCenter() {
        const point = svg.createSVGPoint();
        const bounds = mapContainer?.getBoundingClientRect();
        point.x = bounds ? bounds.left + bounds.width / 2 : window.innerWidth / 2;
        point.y = bounds ? bounds.top + bounds.height / 2 : window.innerHeight / 2;
        const matrix = svg.getScreenCTM();
        if (!matrix) return { x: 600, y: 350 };
        const center = point.matrixTransform(matrix.inverse());
        return {
            x: Math.max(0, Math.min(1200, center.x)),
            y: Math.max(0, Math.min(700, center.y)),
        };
    }

    function createDigitalRoomTemplate() {
        const width = 160, height = 100;
        const center = getDigitalTemplateCenter();
        const x = Math.max(0, Math.min(1200 - width, center.x - width / 2));
        const y = Math.max(0, Math.min(700 - height, center.y - height / 2));
        const floor = floorFilter?.value && floorFilter.value !== 'all' ? floorFilter.value : (newRoomFloor?.value || 'Lantai 1');
        const ns = 'http://www.w3.org/2000/svg';
        const group = document.createElementNS(ns, 'g');
        group.classList.add('digital-template-preview', 'digital-room-template-preview');
        group.dataset.floor = floor;
        group.dataset.geometryX = String(x); group.dataset.geometryY = String(y);
        group.dataset.geometryWidth = String(width); group.dataset.geometryHeight = String(height);
        const rect = document.createElementNS(ns, 'rect');
        rect.setAttribute('x', String(x)); rect.setAttribute('y', String(y));
        rect.setAttribute('width', String(width)); rect.setAttribute('height', String(height));
        rect.setAttribute('rx', '5'); rect.setAttribute('fill', '#93c5fd');
        rect.setAttribute('fill-opacity', '.38'); rect.setAttribute('stroke', '#2563eb');
        rect.setAttribute('stroke-width', '2.5'); rect.setAttribute('stroke-dasharray', '7 4');
        group.appendChild(rect);
        const label = document.createElementNS(ns, 'text');
        label.setAttribute('x', String(x + width / 2)); label.setAttribute('y', String(y + height / 2 + 5));
        label.setAttribute('text-anchor', 'middle'); label.setAttribute('class', 'digital-template-label');
        label.setAttribute('fill', '#1d4ed8'); label.setAttribute('font-size', '18');
        label.setAttribute('font-weight', '700'); label.textContent = 'Room Baru';
        group.appendChild(label);
        group.addEventListener('pointerdown', event => {
            if (event.button !== 0 || pendingRoom?.previewGroup !== group) return;
            event.preventDefault(); event.stopPropagation();
            const point = rawSvgPoint(event); if (!point) return;
            roomTemplateDrag = { pointerId: event.pointerId, pointer: point, startX: pendingRoom.x,
                startY: pendingRoom.y, currentX: pendingRoom.x, currentY: pendingRoom.y };
            try { svg.setPointerCapture(event.pointerId); } catch (_) {}
            status.textContent = 'Geser template Room ke lokasi yang tepat, lalu klik Buat Ruangan + Dinding + Pintu.';
        });
        drawingLayer.appendChild(group);
        pendingRoom = { x, y, width, height, previewGroup: group };
        if (newRoomFloor) newRoomFloor.value = floor;
        if (roomSelect) roomSelect.value = '';
        if (roomCreateMode) roomCreateMode.value = 'new';
        updateRoomCreateMode();
        showDigitalToolPanel('room');
        toolCancelButton?.classList.remove('hidden');
        status.textContent = 'Template Room dibuat otomatis di tengah kanvas. Geser ke lokasi yang tepat, lengkapi data, lalu simpan.';
    }

    svg.addEventListener('pointermove', event => {
        if (!roomTemplateDrag || event.pointerId !== roomTemplateDrag.pointerId || !pendingRoom?.previewGroup) return;
        const point = rawSvgPoint(event); if (!point) return;
        const dx = point.x - roomTemplateDrag.pointer.x, dy = point.y - roomTemplateDrag.pointer.y;
        const nextX = Math.max(0, Math.min(1200 - pendingRoom.width, roomTemplateDrag.startX + dx));
        const nextY = Math.max(0, Math.min(700 - pendingRoom.height, roomTemplateDrag.startY + dy));
        roomTemplateDrag.currentX = nextX; roomTemplateDrag.currentY = nextY;
        pendingRoom.x = nextX; pendingRoom.y = nextY;
        pendingRoom.previewGroup.setAttribute('transform', `translate(${nextX - roomTemplateDrag.startX} ${nextY - roomTemplateDrag.startY})`);
        pendingRoom.previewGroup.dataset.geometryX = String(nextX);
        pendingRoom.previewGroup.dataset.geometryY = String(nextY);
    }, true);

    svg.addEventListener('pointerup', event => {
        if (!roomTemplateDrag || event.pointerId !== roomTemplateDrag.pointerId) return;
        const state = roomTemplateDrag; roomTemplateDrag = null;
        try { svg.releasePointerCapture(event.pointerId); } catch (_) {}
        if (pendingRoom) { pendingRoom.x = state.currentX; pendingRoom.y = state.currentY; }
        status.textContent = 'Posisi template Room diperbarui. Klik Buat Ruangan + Dinding + Pintu untuk menyimpan, atau Batal untuk membuang.';
    }, true);

    svg.addEventListener('pointercancel', event => {
        if (!roomTemplateDrag || event.pointerId !== roomTemplateDrag.pointerId) return;
        roomTemplateDrag = null;
        try { svg.releasePointerCapture(event.pointerId); } catch (_) {}
        status.textContent = 'Pemindahan template Room dibatalkan.';
    }, true);

    function createDigitalShapeTemplate(type) {
        const width = type === 'corridor' ? 190 : 110;
        const height = type === 'corridor' ? 58 : 110;
        const center = getDigitalTemplateCenter();
        const x = Math.max(0, Math.min(1200 - width, center.x - width / 2));
        const y = Math.max(0, Math.min(700 - height, center.y - height / 2));
        const floor = floorFilter?.value && floorFilter.value !== 'all' ? floorFilter.value : 'Lantai 1';
        const name = type === 'corridor' ? 'Koridor' : 'Tangga';
        const ns = 'http://www.w3.org/2000/svg';
        const group = document.createElementNS(ns, 'g');
        group.classList.add('digital-template-preview', type === 'corridor' ? 'saved-digital-corridor' : 'saved-digital-stairs');
        group.dataset.elementType = type;
        group.dataset.elementName = name;
        group.dataset.floor = floor;
        group.dataset.layer = type;
        group.dataset.template = type;
        group.dataset.geometryX = String(x);
        group.dataset.geometryY = String(y);
        group.dataset.geometryWidth = String(width);
        group.dataset.geometryHeight = String(height);
        group.dataset.editorBaseX = String(x);
        group.dataset.editorBaseY = String(y);
        group.dataset.metadata = JSON.stringify({ floor, template: type, show_label: false, ...(type === 'stairs' ? { stair_symbol_version: 4 } : {}) });

        const rect = document.createElementNS(ns, 'rect');
        rect.setAttribute('class', type === 'corridor' ? 'digital-corridor-hitbox' : 'digital-stairs-hitbox');
        rect.setAttribute('x', String(x));
        rect.setAttribute('y', String(y));
        rect.setAttribute('width', String(width));
        rect.setAttribute('height', String(height));
        rect.setAttribute('fill', 'transparent');
        rect.setAttribute('stroke', 'none');
        rect.setAttribute('pointer-events', 'all');
        group.appendChild(rect);

        const artwork = document.createElementNS(ns, 'g');
        if (type === 'corridor') {
            artwork.setAttribute('class', 'digital-corridor-artwork');
            artwork.setAttribute('transform', `translate(${x} ${y}) scale(${width / 190} ${height / 58})`);
            const mark = document.createElementNS(ns, 'path');
            mark.setAttribute('class', 'digital-corridor-mark');
            mark.setAttribute('d', 'M 8 13 H 182 M 8 45 H 182 M 32 29 H 158 M 144 18 L 158 29 L 144 40');
            artwork.appendChild(mark);
        } else {
            artwork.setAttribute('class', 'digital-stairs-artwork');
            artwork.setAttribute('transform', `translate(${x} ${y}) scale(${width / 170} ${height / 170})`);
            const stairShape = document.createElementNS(ns, 'path');
            stairShape.setAttribute('class', 'digital-stairs-solid');
            stairShape.setAttribute('d', 'M 30 146 H 51 V 125 H 72 V 104 H 93 V 83 H 114 V 62 H 135 V 41 H 164 V 68 L 57 166 H 30 Z');
            artwork.appendChild(stairShape);
            const stairArrows = document.createElementNS(ns, 'path');
            stairArrows.setAttribute('class', 'digital-stairs-arrows');
            stairArrows.setAttribute('d', 'M 69 50 L 94 25 M 79 25 H 94 V 40 M 46 95 L 21 120 M 21 105 V 120 H 36');
            artwork.appendChild(stairArrows);
        }
        group.appendChild(artwork);
        group.addEventListener('pointerdown', event => {
            if (event.button !== 0 || pendingShapeTemplate?.group !== group) return;
            event.preventDefault();
            event.stopPropagation();
            const point = rawSvgPoint(event);
            if (!point) return;
            shapeTemplateDrag = {
                pointerId: event.pointerId,
                pointer: point,
                startX: Number(pendingShapeTemplate.x),
                startY: Number(pendingShapeTemplate.y),
                currentX: Number(pendingShapeTemplate.x),
                currentY: Number(pendingShapeTemplate.y),
            };
            try { svg.setPointerCapture(event.pointerId); } catch (_) {}
            status.textContent = `Geser template ${name} ke lokasi yang tepat, lalu klik Simpan Template.`;
        });
        drawingLayer.appendChild(group);
        pendingShapeTemplate = { type, name, floor, x, y, width, height, group };
        shapeNameInput.value = name;
        shapeFloorInput.value = floor;
        shapeToolTitle.textContent = type === 'corridor' ? 'Template Koridor' : 'Template Tangga';
        shapeToolHint.textContent = type === 'stairs' ? 'Simbol tangga bertingkat dengan panah arah naik dan turun, tanpa kotak atau tulisan. Geser ke posisi yang benar, lalu simpan.' : 'Simbol koridor berupa dua garis sejajar tanpa kotak atau tulisan. Geser ke lokasi yang benar, lalu simpan.';
        showDigitalToolPanel(type);
        toolCancelButton?.classList.remove('hidden');
        status.textContent = `Template ${name} dibuat. Geser ke posisi yang tepat, lalu klik Simpan Template.`;
    }

    svg.addEventListener('pointermove', event => {
        if (!shapeTemplateDrag || event.pointerId !== shapeTemplateDrag.pointerId) return;
        const point = rawSvgPoint(event);
        if (!point || !pendingShapeTemplate) return;
        const dx = point.x - shapeTemplateDrag.pointer.x;
        const dy = point.y - shapeTemplateDrag.pointer.y;
        const nextX = Math.max(0, Math.min(1200 - pendingShapeTemplate.width, shapeTemplateDrag.startX + dx));
        const nextY = Math.max(0, Math.min(700 - pendingShapeTemplate.height, shapeTemplateDrag.startY + dy));
        shapeTemplateDrag.currentX = nextX;
        shapeTemplateDrag.currentY = nextY;
        pendingShapeTemplate.x = nextX;
        pendingShapeTemplate.y = nextY;
        const tx = nextX - shapeTemplateDrag.startX;
        const ty = nextY - shapeTemplateDrag.startY;
        pendingShapeTemplate.group.setAttribute('transform', `translate(${tx} ${ty})`);
        pendingShapeTemplate.group.dataset.geometryX = String(nextX);
        pendingShapeTemplate.group.dataset.geometryY = String(nextY);
    }, true);

    svg.addEventListener('pointerup', event => {
        if (!shapeTemplateDrag || event.pointerId !== shapeTemplateDrag.pointerId) return;
        const state = shapeTemplateDrag;
        shapeTemplateDrag = null;
        try { svg.releasePointerCapture(event.pointerId); } catch (_) {}
        if (pendingShapeTemplate) {
            pendingShapeTemplate.x = state.currentX;
            pendingShapeTemplate.y = state.currentY;
        }
        status.textContent = 'Posisi template diperbarui. Klik Simpan Template untuk menyimpan atau Batal untuk membuang.';
    }, true);

    svg.addEventListener('pointercancel', event => {
        if (!shapeTemplateDrag || event.pointerId !== shapeTemplateDrag.pointerId) return;
        shapeTemplateDrag = null;
        status.textContent = 'Pemindahan template dibatalkan.';
    }, true);

    shapeSaveButton?.addEventListener('click', async () => {
        if (!pendingShapeTemplate) return;
        const state = pendingShapeTemplate;
        const name = String(shapeNameInput?.value || state.name).trim() || state.name;
        const floor = shapeFloorInput?.value || state.floor;
        shapeSaveButton.disabled = true;
        shapeSaveButton.textContent = 'Menyimpan...';
        try {
            const result = await sendJson(digitalElementCollectionUrl, 'POST', {
                type: state.type,
                name,
                floor,
                x: Number(state.x.toFixed(4)),
                y: Number(state.y.toFixed(4)),
                width: state.width,
                height: state.height,
                fill: 'transparent',
                stroke: 'transparent',
                stroke_width: 0,
                z_index: 12,
                metadata: { floor, template: state.type, show_label: false, ...(state.type === 'stairs' ? { stair_symbol_version: 4 } : {}) },
            });
            const element = result.element || {};
            const group = state.group;
            group.classList.remove('digital-template-preview');
            group.classList.add('bulk-map-selectable');
            group.dataset.bulkType = 'map_element';
            group.dataset.bulkId = String(element.id);
            group.dataset.elementId = String(element.id);
            group.dataset.elementType = state.type;
            group.dataset.elementName = name;
            group.dataset.floor = floor;
            group.dataset.layer = state.type;
            group.dataset.template = state.type;
            group.dataset.geometryX = String(state.x);
            group.dataset.geometryY = String(state.y);
            group.dataset.geometryWidth = String(state.width);
            group.dataset.geometryHeight = String(state.height);
            group.dataset.editorBaseX = String(group.dataset.editorBaseX || state.x);
            group.dataset.editorBaseY = String(group.dataset.editorBaseY || state.y);
            group.dataset.metadata = JSON.stringify(element.metadata || { floor, template: state.type, show_label: false, ...(state.type === 'stairs' ? { stair_symbol_version: 4 } : {}) });
            group.remove();
            elementsLayer.appendChild(group);
            pendingShapeTemplate = null;
            activeTool = null;
            mapContainer?.classList.remove('is-tool-active');
            showDigitalToolPanel(null);
            setActiveDigitalTool(selectToolButton);
            bindBulkMapSelectable(group);
            applyElementVisibility(group);
            selectBulkMapElement(group, false, null);
            status.textContent = `${name} berhasil disimpan. Klik lalu geser kapan saja untuk memindahkannya.`;
        } catch (error) {
            status.textContent = error.message || 'Gagal menyimpan template elemen.';
        } finally {
            shapeSaveButton.disabled = false;
            shapeSaveButton.textContent = 'Simpan Template';
        }
    });

    toolCancelButton?.addEventListener('click', () => cancelActiveDigitalTool(true));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && (activeTool !== null || pendingShapeTemplate || isDrawingDoor || pendingManualDoor || pendingRoom || pendingWall)) {
            event.preventDefault();
            cancelActiveDigitalTool(true);
        }
    });

    function startDigitalDoorTool() {
        clearTemporaryDoorDrawing();
        doorRoomInput.value = '';
        showDigitalToolPanel('door');
        toolCancelButton?.classList.remove('hidden');
        status.textContent = 'Klik dan tarik garis di lokasi Door atau Gerbang.';
    }

    doorSaveButton?.addEventListener('click', async () => {
        if (!pendingManualDoor) {
            status.textContent = 'Gambar garis Door terlebih dahulu.';
            return;
        }
        const type = doorTypeInput?.value || 'door';
        const roomOption = doorRoomInput?.selectedOptions?.[0];
        const roomId = doorRoomInput?.value ? Number(doorRoomInput.value) : null;
        const dx = pendingManualDoor.x2 - pendingManualDoor.x1;
        const dy = pendingManualDoor.y2 - pendingManualDoor.y1;
        const side = Math.abs(dx) >= Math.abs(dy) ? 'bottom' : (dx >= 0 ? 'right' : 'left');
        doorSaveButton.disabled = true;
        doorSaveButton.textContent = 'Menyimpan...';
        try {
            const result = await sendJson(manualDoorStoreUrl, 'POST', {
                room_id: roomId,
                x1: Number((pendingManualDoor.x1 / 12).toFixed(4)),
                y1: Number((pendingManualDoor.y1 / 7).toFixed(4)),
                x2: Number((pendingManualDoor.x2 / 12).toFixed(4)),
                y2: Number((pendingManualDoor.y2 / 7).toFixed(4)),
                type,
                side,
                width: Number((Math.hypot(dx, dy) / 12).toFixed(4)),
                reason: 'Door dibuat manual melalui Tool Digital Map.',
            });
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', result.message || 'Door berhasil dibuat.');
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Gagal menyimpan Door.';
            doorSaveButton.disabled = false;
            doorSaveButton.textContent = 'Simpan Door';
        }
    });

    // Pulihkan status Editor terakhir untuk map ini. Pengguna yang mematikan
    // Editor tidak akan tiba-tiba mendapat mode aktif setelah ganti desain/reload.
    activeTool = null;
    setActiveDigitalTool(selectToolButton);
    setOpeningEditorMode(getStoredEditorMode());

    function updateRoomCreateMode() {
        const isNew = (roomCreateMode?.value || 'new') === 'new';
        newRoomFields?.classList.toggle('hidden', !isNew);
        existingRoomFields?.classList.toggle('hidden', isNew);
        createRoomButton?.classList.toggle('hidden', !pendingRoom || !isNew);
        saveRoomButton?.classList.toggle('hidden', !pendingRoom || isNew);
    }
    roomCreateMode?.addEventListener('change', updateRoomCreateMode);
    updateRoomCreateMode();

    // Ruang luar tidak diberi pintu starter secara default. Admin tetap dapat
    // mengubah checkbox secara manual, dan pilihan manual tidak ditimpa lagi.
    function syncNewRoomDoorDefault() {
        if (!newRoomRequiresDoor || newRoomRequiresDoor.dataset.userChanged === '1') return;
        const roomText = `${newRoomName?.value || ''} ${newRoomFunction?.value || ''}`;
        const isOutdoor = /lapangan|parkir|taman|halaman|area luar|gerbang|tugu|upacara|sepeda|padmasana|basket|futsal|voli/i.test(roomText);
        newRoomRequiresDoor.checked = !isOutdoor;
    }
    newRoomRequiresDoor?.addEventListener('change', () => {
        newRoomRequiresDoor.dataset.userChanged = '1';
    });
    newRoomName?.addEventListener('input', syncNewRoomDoorDefault);
    newRoomFunction?.addEventListener('input', syncNewRoomDoorDefault);
    syncNewRoomDoorDefault();

    roomSelect?.addEventListener('change', () => {
        const selectedFloor = roomSelect.selectedOptions?.[0]?.dataset?.floor;
        if (selectedFloor && floorFilter && selectedFloor !== currentFloor) {
            currentFloor = selectedFloor;
            if (floorFilter.value !== 'all') floorFilter.value = selectedFloor;
            applyFloorAndLayerFilters();
        }
    });

    tools.forEach(button => {
        button.addEventListener('click', () => {
            // Every tool starts from a clean, predictable state. The previous
            // undefined multi-select call caused a ReferenceError and prevented
            // all drawing tools from being activated.
            cancelActiveDigitalTool(false);
            if (!openingEditorEnabled) setOpeningEditorMode(true);
            clearAllDigitalSelections();
            clearDigitalSelection();
            hideDesignTrigger();
            setActiveDigitalTool(button);
            activeTool = button.dataset.tool;
            mapContainer?.classList.add('is-tool-active');
            showDigitalToolPanel(activeTool);
            toolCancelButton?.classList.remove('hidden');

            if (activeTool === 'room') {
                activeTool = null; // Template Room bisa langsung digeser, sama seperti Koridor/Tangga.
                mapContainer?.classList.remove('is-tool-active');
                createDigitalRoomTemplate();
            } else if (activeTool === 'wall') {
                status.textContent = 'Klik dan tarik pada denah untuk membuat Wall.';
            } else if (activeTool === 'door') {
                startDigitalDoorTool();
            } else if (activeTool === 'corridor' || activeTool === 'stairs') {
                const templateType = activeTool;
                activeTool = null; // The preview itself is draggable in Select mode.
                mapContainer?.classList.remove('is-tool-active');
                createDigitalShapeTemplate(templateType);
            }
        });
    });


    /*
    |--------------------------------------------------------------------------
    | Select tool
    |--------------------------------------------------------------------------
    */

    document.getElementById('select-tool').addEventListener('click', () => {
        cancelActiveDigitalTool(false);
        clearAllDigitalSelections();
        clearDigitalSelection();
        status.textContent = 'Mode Select aktif.';
    });


    /*
    |--------------------------------------------------------------------------
    | SVG coordinate
    |--------------------------------------------------------------------------
    */

    function snapCoordinate(value) {
        const coordinate = Number(value);
        if (!Number.isFinite(coordinate)) return 0;
        if (!snapToggle?.checked) return coordinate;
        const gridSize = 25;
        return Math.round(coordinate / gridSize) * gridSize;
    }

    function getSvgPoint(event) {
        const point = svg.createSVGPoint();
        point.x = event.clientX;
        point.y = event.clientY;

        const matrix = svg.getScreenCTM();
        if (!matrix) return { x: 0, y: 0 };
        const svgPoint = point.matrixTransform(matrix.inverse());

        return {
            x: snapCoordinate(svgPoint.x),
            y: snapCoordinate(svgPoint.y)
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Clear selection
    |--------------------------------------------------------------------------
    */

    function hideRoomInfoPanel() {
        roomInfoPanel?.classList.add('hidden');
        if (roomInfoPanel) delete roomInfoPanel.dataset.roomId;
        const ownerCard = roomInfoPanel?.closest('.digital-room-manager-item');
        if (ownerCard) ownerCard.classList.add('lg:flex-row', 'lg:items-center', 'lg:justify-between');
    }

    function showRoomInfoPanel(roomId) {
        const id = Number(roomId || 0);
        const room = id > 0 ? roomInfoData?.[String(id)] : null;
        if (floorFilter && floorFilter.value !== 'all') {
            floorFilter.value = 'all';
            applyFloorAndLayerFilters();
        }
        if (!room || !roomInfoPanel) {
            hideRoomInfoPanel();
            return false;
        }
        roomInfoPanel.dataset.roomId = String(id);
        roomInfoSubtitle.textContent = `ID #${id} · ${room.floor || 'Lantai 1'}`;
        roomInfoName.value = room.name || '';
        roomInfoCode.value = room.code || '';
        roomInfoFloor.value = room.floor || 'Lantai 1';
        roomInfoFunction.value = room.function || '';
        roomInfoCapacity.value = room.capacity ?? '';
        roomInfoDescription.value = room.description || '';
        window.setRoomCustomFieldsWidget?.(roomInfoCustomFields, room.custom_fields || {});
        roomInfoFacilities.value = room.facilities_text || '';
        setupDigitalRoomFacilityPicker('room-info', room.facilities_text || '');
        roomInfoRequiresDoor.checked = room.requires_door === null || room.requires_door === undefined
            ? true
            : Boolean(room.requires_door);
        const roomItem = roomManagerItems.find(item => Number(item.dataset.roomId) === id);
        const previousOwner = roomInfoPanel.closest('.digital-room-manager-item');
        if (previousOwner && previousOwner !== roomItem) {
            previousOwner.classList.add('lg:flex-row', 'lg:items-center', 'lg:justify-between');
        }
        if (roomItem) {
            roomItem.appendChild(roomInfoPanel);
            roomItem.classList.remove('lg:flex-row', 'lg:items-center', 'lg:justify-between');
        }
        // Membuka identitas Room bukan perintah mengganti lantai denah.
        // Semua lantai harus tetap terlihat selama panel identitas diedit.
        if (floorFilter && floorFilter.value !== 'all') {
            floorFilter.value = 'all';
            applyFloorAndLayerFilters();
        }
        const roomInfoTitle = roomInfoPanel.querySelector('#room-info-title');
        if (roomInfoTitle) roomInfoTitle.textContent = `✏️ Edit ${room.name || 'Ruangan'}`;
        roomInfoPanel.classList.remove('hidden');
        // Buka form tepat di bawah kartu Room terpilih, serupa pola edit pada
        // halaman /rooms; panel tidak melayang dan tidak menutupi denah.
        requestAnimationFrame(() => {
            roomInfoPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            roomInfoName?.focus({ preventScroll: true });
        });
        return true;
    }

    roomInfoCloseButton?.addEventListener('click', hideRoomInfoPanel);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !roomInfoPanel?.classList.contains('hidden')) hideRoomInfoPanel();
    });

    function clearDigitalSelection(clearDesignTargets = true) {
        hideRoomInfoPanel();
        document.querySelectorAll('.digital-designable-element.selected').forEach(element => {
            element.classList.remove('selected');
            element.querySelector('.resize-handle')?.remove();
        });
        document.querySelectorAll('.digital-shape-transform-handle, .digital-shape-transform-connector').forEach(handle => handle.remove());
        selectedDigitalRoom = null;
        selectedDigitalDoor = null;
        if (clearDesignTargets && typeof designTargetSelection !== 'undefined') {
            designTargetSelection.clear();
            designModalTargetSnapshot = null;
            refreshDesignTargetClasses();
        }
        hideDesignTrigger();
    }


    /*
    |--------------------------------------------------------------------------
    | Update room visual
    |--------------------------------------------------------------------------
    */

    /**
     * Menata label di dalam batas room. Jika nama terlalu panjang untuk
     * ukuran room, label dipotong secara visual (nama lengkap tetap tersedia
     * melalui tooltip) agar tidak menabrak label room di sebelahnya.
     */
    function fitRoomLabel(textElement, rectElement, label) {
        if (!textElement || !rectElement) return;

        const x = Number(rectElement.getAttribute('x') || 0);
        const y = Number(rectElement.getAttribute('y') || 0);
        const width = Math.max(0, Number(rectElement.getAttribute('width') || 0));
        const height = Math.max(0, Number(rectElement.getAttribute('height') || 0));
        const centerX = x + width / 2;
        const centerY = y + height / 2;
        const fullLabel = String(label || textElement.dataset.fullLabel || textElement.textContent || '')
            .trim().replace(/\s+/g, ' ');
        if (!fullLabel || width <= 0 || height <= 0) return;

        textElement.setAttribute('font-family', 'Arial, sans-serif');
        textElement.setAttribute('font-weight', '600');
        textElement.style.fontFamily = 'Arial, sans-serif';
        textElement.style.fontWeight = '600';
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        textElement.setAttribute('aria-label', fullLabel);
        textElement.dataset.fullLabel = fullLabel;

        // Ukur teks pada node sementara. Mengubah textElement.textContent saat
        // membangun setiap baris akan menghapus tspan yang sudah ditambahkan.
        const measureNode = textElement.cloneNode(false);
        measureNode.removeAttribute('id');
        measureNode.removeAttribute('transform');
        measureNode.removeAttribute('textLength');
        measureNode.removeAttribute('lengthAdjust');
        measureNode.setAttribute('visibility', 'hidden');
        measureNode.style.visibility = 'hidden';
        measureNode.style.opacity = '0';
        measureNode.style.pointerEvents = 'none';
        textElement.parentNode?.appendChild(measureNode);

        const measure = (value, fontSize) => {
            measureNode.setAttribute('font-size', String(fontSize));
            measureNode.style.fontSize = `${fontSize}px`;
            measureNode.textContent = value;
            try {
                const measured = measureNode.getComputedTextLength?.();
                if (Number.isFinite(measured) && measured > 0) return measured;
            } catch (_) {}
            return value.length * fontSize * 0.56;
        };

        const buildLines = (maxWidth, fontSize) => {
            const output = [];
            let line = '';
            for (const word of fullLabel.split(' ')) {
                const wordWidth = measure(word, fontSize);
                if (wordWidth > maxWidth + .5) return null;
                const candidate = line ? `${line} ${word}` : word;
                if (!line || measure(candidate, fontSize) <= maxWidth) line = candidate;
                else { output.push(line); line = word; }
            }
            if (line) output.push(line);
            return output;
        };

        const tryLayout = (vertical) => {
            const axisWidth = vertical ? height : width;
            const axisHeight = vertical ? width : height;
            // Leave clear margins so labels from adjacent rooms never touch.
            const availableWidth = Math.max(5, axisWidth * .78);
            const availableHeight = Math.max(5, axisHeight * .72);
            const maxFontSize = Math.min(9, availableWidth / 3.0, availableHeight / 1.25);

            for (let fontSize = maxFontSize; fontSize >= 4.2; fontSize -= .4) {
                const lineHeight = fontSize * 1.15;
                const maxLines = Math.max(1, Math.floor(availableHeight / lineHeight));
                const lines = buildLines(availableWidth, fontSize);
                if (lines && lines.length <= maxLines) {
                    return { vertical, fontSize, lines, lineHeight, availableWidth };
                }
            }
            return null;
        };

        const preferVertical = width < 110 && height > width * 1.55 && fullLabel.length >= 7;
        let layout = preferVertical
            ? (tryLayout(true) || tryLayout(false))
            : (tryLayout(false) || tryLayout(true));

        if (!layout) {
            const vertical = height > width;
            const axisWidth = vertical ? height : width;
            const availableWidth = Math.max(5, axisWidth * .72);
            const fontSize = 4.2;
            let shortened = '';
            for (const word of fullLabel.split(' ')) {
                const candidate = shortened ? `${shortened} ${word}` : word;
                if (measure(`${candidate}…`, fontSize) <= availableWidth) shortened = candidate;
                else break;
            }
            if (!shortened) shortened = fullLabel;
            layout = {
                vertical,
                fontSize,
                lines: [`${shortened}${shortened.length < fullLabel.length ? '…' : ''}`],
                lineHeight: fontSize * 1.15,
                availableWidth,
            };
        }

        measureNode.remove();
        textElement.replaceChildren();
        textElement.removeAttribute('textLength');
        textElement.removeAttribute('lengthAdjust');
        textElement.setAttribute('font-size', String(layout.fontSize));
        textElement.style.fontSize = `${layout.fontSize}px`;
        textElement.style.fontWeight = '600';
        textElement.setAttribute('x', String(centerX));
        textElement.setAttribute('y', String(centerY));
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        if (layout.vertical) textElement.setAttribute('transform', `rotate(90 ${centerX} ${centerY})`);
        else textElement.removeAttribute('transform');

        const firstY = centerY - ((layout.lines.length - 1) * layout.lineHeight) / 2;
        layout.lines.forEach((line, index) => {
            const tspan = document.createElementNS('http://www.w3.org/2000/svg', 'tspan');
            tspan.setAttribute('x', String(centerX));
            tspan.setAttribute('y', String(firstY + index * layout.lineHeight));
            const measured = measure(line, layout.fontSize);
            if (measured > layout.availableWidth + .25) {
                tspan.setAttribute('textLength', String(layout.availableWidth));
                tspan.setAttribute('lengthAdjust', 'spacingAndGlyphs');
            }
            tspan.textContent = line;
            textElement.appendChild(tspan);
        });

        const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
        title.textContent = fullLabel;
        textElement.appendChild(title);
    }

    function getDigitalRoomBaseRect(group) {
        return group?.querySelector(':scope > .digital-room-base-rect')
            || group?.querySelector(':scope > rect')
            || group?.querySelector('rect');
    }

    function isDigitalSecondFloor(value) {
        const compact = String(value || '').toLocaleLowerCase('id').normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]/g, '');
        return ['lantai2', 'lantai02', 'lt2', 'lt02', '2'].includes(compact);
    }

    function updateDigitalEditorFloorBadge(group) {
        if (!group?.isConnected) return;
        group.querySelector(':scope > .digital-editor-floor-badge')?.remove();
        const roomId = String(group.dataset.roomId || '');
        const floorName = String(roomInfoData?.[roomId]?.floor || group.dataset.floor || '').trim();
        if (!isDigitalSecondFloor(floorName)) return;
        const baseRect = getDigitalRoomBaseRect(group);
        if (!baseRect) return;
        let bounds;
        try {
            const box = baseRect.getBBox();
            bounds = { x: box.x, y: box.y, width: box.width, height: box.height };
        } catch (_) {
            bounds = {
                x: Number(baseRect.getAttribute('x')), y: Number(baseRect.getAttribute('y')),
                width: Number(baseRect.getAttribute('width')), height: Number(baseRect.getAttribute('height')),
            };
        }
        if (![bounds.x, bounds.y, bounds.width, bounds.height].every(Number.isFinite) || bounds.width <= 0 || bounds.height <= 0) return;
        const width = Math.min(34, Math.max(25, bounds.width * .48));
        const height = Math.min(18, Math.max(14, bounds.height * .31));
        const x = bounds.x + bounds.width - width - 3;
        const y = bounds.y + 3;
        const badge = document.createElementNS('http://www.w3.org/2000/svg', 'g');
        badge.classList.add('digital-editor-floor-badge');
        badge.setAttribute('aria-hidden', 'true');
        badge.setAttribute('pointer-events', 'none');
        const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        rect.setAttribute('x', String(x)); rect.setAttribute('y', String(y));
        rect.setAttribute('width', String(width)); rect.setAttribute('height', String(height));
        rect.setAttribute('rx', '3'); rect.setAttribute('fill', '#087f72');
        rect.setAttribute('stroke', '#fff'); rect.setAttribute('stroke-width', '1.25');
        const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
        text.setAttribute('x', String(x + width / 2)); text.setAttribute('y', String(y + height / 2));
        text.setAttribute('text-anchor', 'middle'); text.setAttribute('dominant-baseline', 'central');
        text.setAttribute('font-size', '13'); text.setAttribute('font-weight', '900'); text.textContent = 'L2';
        badge.append(rect, text);
        group.appendChild(badge);
    }

    function refreshDigitalRoomFloorBadges() {
        svg?.querySelectorAll('.saved-digital-room[data-room-id], .legacy-room[data-room-id]')
            .forEach(updateDigitalEditorFloorBadge);
    }

    function updateDigitalRoomVisual(group, x, y, width, height) {
        const rect = getDigitalRoomBaseRect(group);
        const text = group.querySelector(':scope > text.digital-map-label') || group.querySelector(':scope > text');
        const handle = group.querySelector('.resize-handle');
        const outline = group.querySelector(':scope > .design-outline');
        if (!rect) return;

        rect.setAttribute('x', x);
        rect.setAttribute('y', y);
        rect.setAttribute('width', width);
        rect.setAttribute('height', height);
        if (outline) {
            outline.setAttribute('x', x);
            outline.setAttribute('y', y);
            outline.setAttribute('width', width);
            outline.setAttribute('height', height);
        }

        if (text) {
            fitRoomLabel(text, rect, text.dataset.fullLabel || text.textContent);
            text.setAttribute('x', Number(x) + Number(width) / 2);
            text.setAttribute('y', Number(y) + Number(height) / 2);
        }

        if (handle) {
            handle.setAttribute('cx', Number(x) + Number(width));
            handle.setAttribute('cy', Number(y) + Number(height));
        }
        if (selectedDigitalRoom === group && !openingEditorEnabled) requestAnimationFrame(() => positionDesignTrigger(group));
        scheduleBulkSelectionIndicators();
        updateDigitalEditorFloorBadge(group);
    }

    // Room, Wall, area hijau, fasilitas, koridor, tangga, dan artwork desain
    // di-snapshot saat drag mulai. Seluruh preview dihitung dari snapshot awal
    // supaya transformasi tidak terakumulasi secara keliru pada setiap pointermove.
    function readWallNodePoints(node) {
        const tag = node?.tagName?.toLowerCase();
        if (tag === 'line') {
            const live = [[Number(node.getAttribute('x1')), Number(node.getAttribute('y1'))],
                [Number(node.getAttribute('x2')), Number(node.getAttribute('y2'))]];
            if (live.every(point => point.every(Number.isFinite))) return live;
        }
        if (tag === 'polygon') {
            const live = (node.getAttribute('points') || '').trim().split(/\s+/).map(pair =>
                pair.split(',').map(Number)
            ).filter(pair => pair.length === 2 && pair.every(Number.isFinite));
            if (live.length >= 2) return live;
        }

        try {
            const stored = JSON.parse(node?.dataset?.points || 'null');
            if (Array.isArray(stored) && stored.length >= 2
                && stored.every(point => Array.isArray(point) && point.length >= 2 && point.every(value => Number.isFinite(Number(value))))) {
                return stored.map(point => [Number(point[0]), Number(point[1])]);
            }
        } catch (_) {}
        return [];
    }

    function readSvgMatrix(node) {
        const identity = [1, 0, 0, 1, 0, 0];
        if (!node) return identity;
        try {
            const consolidated = node.transform?.baseVal?.consolidate?.();
            if (consolidated?.matrix) {
                const m = consolidated.matrix;
                return [m.a, m.b, m.c, m.d, m.e, m.f].map(Number);
            }
        } catch (_) {}
        const raw = node.getAttribute('transform') || '';
        const match = raw.match(/matrix\s*\(([^)]+)\)/i);
        if (!match) return identity;
        const values = match[1].split(/[\s,]+/).map(Number);
        return values.length === 6 && values.every(Number.isFinite) ? values : identity;
    }

    function multiplySvgMatrices(left, right) {
        const [a, b, c, d, e, f] = left;
        const [g, h, i, j, k, l] = right;
        return [
            a * g + c * h,
            b * g + d * h,
            a * i + c * j,
            b * i + d * j,
            a * k + c * l + e,
            b * k + d * l + f,
        ];
    }

    function setSvgMatrix(node, matrix) {
        if (!node || !Array.isArray(matrix) || matrix.length !== 6) return;
        node.setAttribute('transform', `matrix(${matrix.map(value => Number(value.toFixed(6))).join(' ')})`);
    }

    function roomBoundsDeltaMatrix(interactionState, targetBounds) {
        const old = {
            x: Number(interactionState.startX), y: Number(interactionState.startY),
            width: Number(interactionState.startWidth), height: Number(interactionState.startHeight)
        };
        const next = {
            x: Number(targetBounds.x), y: Number(targetBounds.y),
            width: Number(targetBounds.width), height: Number(targetBounds.height)
        };
        if (old.width <= 0 || old.height <= 0 || next.width <= 0 || next.height <= 0) return null;
        const scaleX = next.width / old.width;
        const scaleY = next.height / old.height;
        return [scaleX, 0, 0, scaleY, next.x - (old.x * scaleX), next.y - (old.y * scaleY)];
    }

    function transformRoomPoints(points, matrix) {
        const [a, b, c, d, e, f] = matrix;
        return points.map(([px, py]) => [
            Number((a * Number(px) + c * Number(py) + e).toFixed(4)),
            Number((b * Number(px) + d * Number(py) + f).toFixed(4))
        ]);
    }

    function captureAttachedRoomWallSnapshots(group) {
        const roomId = String(group?.dataset?.roomId || '');
        // Semua elemen dengan room_id yang sama menjadi satu set visual Room:
        // Wall, area polygon, facility, corridor, stairs, dan label. Jangan
        // hanya mengambil garis Wall karena artwork hijau juga MapElement.
        const nodes = roomId && svg
            ? Array.from(svg.querySelectorAll('.saved-digital-wall[data-room-id], .room-bound-digital-element[data-room-id]'))
                .filter(node => String(node.dataset.roomId || '') === roomId)
                .map(node => {
                    const tag = node.tagName.toLowerCase();
                    const elementId = Number(node.dataset.elementId || 0);
                    if (tag === 'line' || tag === 'polygon') {
                        const points = readWallNodePoints(node);
                        return points.length >= 2 && points.every(point => point.every(Number.isFinite))
                            ? { node, kind: 'points', elementId, type: node.dataset.elementType || 'wall', points }
                            : null;
                    }
                    if (tag === 'g') {
                        return {
                            node, kind: 'group', elementId,
                            type: node.dataset.elementType || 'facility',
                            matrix: readSvgMatrix(node),
                            bounds: {
                                x: Number(node.dataset.geometryX),
                                y: Number(node.dataset.geometryY),
                                width: Number(node.dataset.geometryWidth),
                                height: Number(node.dataset.geometryHeight),
                            },
                        };
                    }
                    return null;
                })
                .filter(Boolean)
            : [];

        const attachedWallIds = roomId ? getRoomEditorWallIds(roomId) : new Set();
        const doors = roomId && svg
            ? Array.from(svg.querySelectorAll('.map-door-symbol[data-room-id], .map-door-symbol[data-wall-id]'))
                .filter(node => {
                    const directRoomMatch = String(node.dataset.roomId || '') === roomId;
                    const wallId = Number(node.dataset.wallId || 0);
                    const wallRoomMatch = wallId > 0 && attachedWallIds.has(wallId);
                    return directRoomMatch || wallRoomMatch;
                })
                .map(node => ({
                    node,
                    x1: Number(node.dataset.x1),
                    y1: Number(node.dataset.y1),
                    x2: Number(node.dataset.x2),
                    y2: Number(node.dataset.y2),
                    side: node.dataset.side || 'top',
                    swing: node.dataset.swing || 'in',
                    wallId: node.dataset.wallId || '',
                    roomId: node.dataset.roomId || roomId,
                    relationship: node.dataset.bulkType === 'door' ? 'door' : 'opening',
                }))
                .filter(item => [item.x1, item.y1, item.x2, item.y2].every(Number.isFinite))
            : [];
        // Satu Room dapat tampil dari dua sumber sekaligus: legacy-room
        // (tabel rooms) dan saved-digital-room (MapElement type=room).
        // Simpan keduanya agar kotak, label, dan artwork tidak tertinggal.
        const roomGroups = roomId && svg
            ? Array.from(svg.querySelectorAll('.legacy-room[data-room-id], .saved-digital-room[data-room-id]'))
                .filter(node => String(node.dataset.roomId || '') === roomId)
                .map(node => {
                    const rect = node.querySelector(':scope > .digital-room-base-rect') || node.querySelector(':scope > rect');
                    if (!rect) return null;
                    const artNode = node.querySelector(':scope > .digital-room-art-layer');
                    return {
                        node,
                        bounds: {
                            x: Number(rect.getAttribute('x')),
                            y: Number(rect.getAttribute('y')),
                            width: Number(rect.getAttribute('width')),
                            height: Number(rect.getAttribute('height')),
                        },
                        artNode,
                        artMatrix: artNode ? readSvgMatrix(artNode) : null,
                    };
                })
                .filter(item => item && Object.values(item.bounds).every(Number.isFinite))
            : [];
        return { roomId, nodes, doors, roomGroups };
    }

    function attachedRoomVisualCount(snapshot) {
        return (snapshot?.nodes?.length || 0)
            + (snapshot?.doors?.length || 0)
            + (snapshot?.roomGroups?.filter(item => item.artNode).length || 0);
    }

    function attachedRoomVisualSummary(snapshot) {
        const counts = { wall: 0, area: 0, facility: 0, door: 0, opening: 0 };
        (snapshot?.nodes || []).forEach(item => {
            if (item.type === 'wall') counts.wall++;
            else if (item.type === 'area') counts.area++;
            else counts.facility++;
        });
        (snapshot?.doors || []).forEach(item => {
            if (item.relationship === 'door') counts.door++;
            else counts.opening++;
        });
        if (snapshot?.roomGroups?.some(item => item.artNode)) counts.facility++;
        return counts;
    }

    function syncRoomRepresentationGroups(roomId, bounds, floor = null, interactionState = null) {
        const id = Number(roomId || 0);
        if (!Number.isInteger(id) || id < 1 || !bounds
            || ![bounds.x, bounds.y, bounds.width, bounds.height].every(value => Number.isFinite(Number(value)))) {
            return;
        }

        const snapshotByNode = new Map((interactionState?.attachedWalls?.roomGroups || [])
            .map(item => [item.node, item]));
        const groups = svg.querySelectorAll(`.legacy-room[data-room-id="${id}"], .saved-digital-room[data-room-id="${id}"]`);
        groups.forEach(group => {
            const rect = group.querySelector(':scope > .digital-room-base-rect') || group.querySelector(':scope > rect');
            if (!rect) return;
            const artNode = group.querySelector(':scope > .digital-room-art-layer');
            const captured = snapshotByNode.get(group);
            const currentBounds = {
                x: Number(rect.getAttribute('x')),
                y: Number(rect.getAttribute('y')),
                width: Number(rect.getAttribute('width')),
                height: Number(rect.getAttribute('height')),
            };
            const sourceBounds = captured?.bounds || currentBounds;
            const transform = elementBoundsDeltaMatrix(sourceBounds, bounds);
            const sourceMatrix = captured?.artMatrix || (artNode ? readSvgMatrix(artNode) : null);

            updateDigitalRoomVisual(group, Number(bounds.x), Number(bounds.y), Number(bounds.width), Number(bounds.height));
            if (artNode && transform && sourceMatrix) {
                setSvgMatrix(artNode, multiplySvgMatrices(transform, sourceMatrix));
            }
            group.dataset.geometryX = String(bounds.x);
            group.dataset.geometryY = String(bounds.y);
            group.dataset.geometryWidth = String(bounds.width);
            group.dataset.geometryHeight = String(bounds.height);
            if (floor) group.dataset.floor = String(floor);
            applyElementVisibility(group);
            updateDigitalEditorFloorBadge(group);
        });
    }

    function elementBoundsDeltaMatrix(oldBounds, nextBounds) {
        if (!oldBounds || !nextBounds) return null;
        const oldX = Number(oldBounds.x), oldY = Number(oldBounds.y);
        const oldWidth = Number(oldBounds.width), oldHeight = Number(oldBounds.height);
        const nextX = Number(nextBounds.x), nextY = Number(nextBounds.y);
        const nextWidth = Number(nextBounds.width), nextHeight = Number(nextBounds.height);
        if (![oldX, oldY, oldWidth, oldHeight, nextX, nextY, nextWidth, nextHeight].every(Number.isFinite)
            || oldWidth <= 0 || oldHeight <= 0 || nextWidth <= 0 || nextHeight <= 0) return null;
        const sx = nextWidth / oldWidth;
        const sy = nextHeight / oldHeight;
        return [sx, 0, 0, sy, nextX - oldX * sx, nextY - oldY * sy];
    }

    function transformAttachedRoomWallSnapshots(interactionState, targetBounds) {
        const snapshot = interactionState?.attachedWalls;
        if (!snapshot) return;
        const delta = roomBoundsDeltaMatrix(interactionState, targetBounds);
        if (!delta) return;

        const roomFloor = String(interactionState.group?.dataset?.floor || 'Lantai 1');
        (snapshot.nodes || []).forEach(item => {
            const node = item.node;
            if (!node?.isConnected) return;
            if (item.kind === 'points') {
                writeWallNodeGeometry(node, transformRoomPoints(item.points, delta));
            } else if (item.kind === 'group') {
                setSvgMatrix(node, multiplySvgMatrices(delta, item.matrix));
            }
            node.dataset.floor = roomFloor;
            applyElementVisibility(node);
        });

        // Sinkronkan semua representasi Room pada preview. Ketika Room
        // memiliki geometry digital dan legacy sekaligus, keduanya bergerak
        // bersama, termasuk artwork custom di dalam saved-digital-room.
        (snapshot.roomGroups || []).forEach(item => {
            const node = item.node;
            if (!node?.isConnected) return;
            const mirrorDelta = elementBoundsDeltaMatrix(item.bounds, targetBounds);
            updateDigitalRoomVisual(node, targetBounds.x, targetBounds.y, targetBounds.width, targetBounds.height);
            if (item.artNode?.isConnected && mirrorDelta) {
                setSvgMatrix(item.artNode, multiplySvgMatrices(mirrorDelta, item.artMatrix || [1, 0, 0, 1, 0, 0]));
            }
            node.dataset.geometryX = String(targetBounds.x);
            node.dataset.geometryY = String(targetBounds.y);
            node.dataset.geometryWidth = String(targetBounds.width);
            node.dataset.geometryHeight = String(targetBounds.height);
        });

        // Pintu dan Opening yang terhubung ke Room ikut bergerak pada preview.
        // Koordinat tabel Door/Opening dinormalisasi 0-100, sementara matriks
        // editor memakai ruang SVG 1200x700.
        const [a, b, c, d, e, f] = delta;
        (snapshot.doors || []).forEach(item => {
            const node = item.node;
            if (!node?.isConnected) return;
            const transformPoint = (x, y) => ({
                x: a * (x * 12) + c * (y * 7) + e,
                y: b * (x * 12) + d * (y * 7) + f,
            });
            const first = transformPoint(item.x1, item.y1);
            const second = transformPoint(item.x2, item.y2);
            const next = {
                x1: Number((first.x / 12).toFixed(4)),
                y1: Number((first.y / 7).toFixed(4)),
                x2: Number((second.x / 12).toFixed(4)),
                y2: Number((second.y / 7).toFixed(4)),
                side: item.side,
                swing: item.swing,
                wallId: item.wallId,
                roomId: item.roomId,
            };
            node.dataset.x1 = String(next.x1);
            node.dataset.y1 = String(next.y1);
            node.dataset.x2 = String(next.x2);
            node.dataset.y2 = String(next.y2);
            paintDoorSymbol(node, first.x, first.y, second.x, second.y, item.side, item.swing);
        });
    }

    function writeWallNodeGeometry(node, points) {
        if (!node || !Array.isArray(points) || points.length < 2) return;
        if (node.tagName.toLowerCase() === 'line') {
            node.setAttribute('x1', points[0][0]);
            node.setAttribute('y1', points[0][1]);
            node.setAttribute('x2', points[1][0]);
            node.setAttribute('y2', points[1][1]);
        } else if (node.tagName.toLowerCase() === 'polygon') {
            node.setAttribute('points', points.map(point => `${point[0]},${point[1]}`).join(' '));
        }
        node.dataset.points = JSON.stringify(points);
    }


    /*
    |--------------------------------------------------------------------------
    | Select digital room
    |--------------------------------------------------------------------------
    */

    function selectDigitalRoom(group, preserveDesignSelection = false) {
        // Pilihan target desain sudah disiapkan oleh selectBulkMapElement.
        // Saat multi-select, pertahankan seluruh target terpilih agar drag group
        // tidak mengubah seleksi menjadi satu Room saja.
        clearDigitalSelection(false);
        if (!preserveDesignSelection) setDesignTargetSelection(group, false);
        selectedDigitalRoom = group;
        group.classList.add('selected');
        syncRoomManagerSelectionFromCanvas(group);
        const rect = getDigitalRoomBaseRect(group);
        const isRoom = group.classList.contains('saved-digital-room') || group.classList.contains('legacy-room');
        const canMoveResize = group.classList.contains('saved-digital-room') || group.classList.contains('legacy-room');

        if (rect && canMoveResize) {
            const handle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            handle.classList.add('resize-handle');
            handle.setAttribute('r', '7');
            handle.setAttribute('fill', '#2563eb');
            handle.setAttribute('stroke', '#ffffff');
            handle.setAttribute('stroke-width', '2');
            handle.setAttribute('cx', Number(rect.getAttribute('x')) + Number(rect.getAttribute('width')));
            handle.setAttribute('cy', Number(rect.getAttribute('y')) + Number(rect.getAttribute('height')));
            group.appendChild(handle);
        }

        if (group.dataset.elementId || group.classList.contains('legacy-room')) positionDesignTrigger(group);
        const label = group.dataset.elementName || group.dataset.roomName || 'Lokasi';
        status.textContent = group.classList.contains('saved-digital-room')
            ? `${label} dipilih — drag untuk memindahkan, handle biru untuk resize. Klik ikon palet untuk mengganti desain.`
            : (group.classList.contains('legacy-room')
                ? `${label} dipilih — drag untuk memindahkan, handle biru untuk resize. Posisi akan disimpan ke data Room.`
                : `${label} dipilih — klik ikon palet untuk mengganti desain.`);
    }


    /*
    |--------------------------------------------------------------------------
    | Undo / Redo untuk perpindahan dan perubahan ukuran Room digital
    |--------------------------------------------------------------------------
    */

    const storedDigitalHistory = @json($digitalHistoryState ?? ['entries' => [], 'index' => -1]);
    const editorHistoryStorageAvailable = @json($digitalHistoryAvailable ?? false);
    const roomGeometryHistory = Array.isArray(storedDigitalHistory?.entries)
        ? storedDigitalHistory.entries.filter(entry => entry && typeof entry === 'object')
        : [];
    let roomGeometryHistoryIndex = Number.isInteger(Number(storedDigitalHistory?.index))
        ? Math.max(-1, Math.min(Number(storedDigitalHistory.index), roomGeometryHistory.length - 1))
        : -1;
    let roomGeometryHistoryBusy = false;
    let roomGeometryMutationBusy = false;
    // Room drag uses the proven fast path: save geometry once on pointer-up,
    // then keep only its before/after pair in the current editor session.
    // Undo/Redo sends one geometry request for that Room, without a second
    // history-index request or a full-page reload.
    const localRoomGeometryHistory = [];
    let localRoomGeometryHistoryIndex = -1;
    let historyPersistBusy = 0;
    let historyPersistQueue = Promise.resolve(true);

    // Pastikan browser sempat menggambar preview SVG sebelum request jaringan
    // dimulai. Ini menghindari preview dan respons localhost tiba pada frame yang sama.
    function waitForEditorPreviewPaint() {
        return new Promise(resolve => requestAnimationFrame(() => setTimeout(resolve, 0)));
    }

    // Cegah browser memutus request posisi/riwayat ketika admin menekan
    // Refresh tepat setelah melepas Room atau saat Undo/Redo masih menyimpan.
    window.addEventListener('beforeunload', event => {
        if (!roomGeometryMutationBusy && !roomGeometryHistoryBusy && historyPersistBusy === 0) return;
        event.preventDefault();
        event.returnValue = '';
    });

    function clearLocalRoomGeometryHistory() {
        localRoomGeometryHistory.splice(0, localRoomGeometryHistory.length);
        localRoomGeometryHistoryIndex = -1;
    }

    function pushLocalRoomGeometryHistory(entry) {
        if (!entry || !['room-geometry', 'legacy-room-geometry', 'multi-room-geometry', 'map-element-geometry'].includes(String(entry.kind || ''))) return;
        localRoomGeometryHistory.splice(localRoomGeometryHistoryIndex + 1);
        localRoomGeometryHistory.push({ ...entry, localOnly: true });
        if (localRoomGeometryHistory.length > 50) localRoomGeometryHistory.shift();
        localRoomGeometryHistoryIndex = localRoomGeometryHistory.length - 1;
        refreshRoomGeometryHistoryButtons();
    }

    async function saveEditorHistorySnapshot(snapshot) {
        if (!snapshot || !editorHistoryStorageAvailable) return true;
        historyPersistBusy++;
        refreshRoomGeometryHistoryButtons();
        const task = historyPersistQueue
            .catch(() => true)
            .then(() => sendJson(digitalHistoryUrl, 'PUT', snapshot));
        historyPersistQueue = task.then(() => true, () => false);
        try {
            const saved = await task;
            if (saved?.success === false || saved?.saved === false) {
                throw new Error(saved.message || 'Riwayat Undo/Redo gagal disimpan.');
            }
            return true;
        } finally {
            historyPersistBusy = Math.max(0, historyPersistBusy - 1);
            refreshRoomGeometryHistoryButtons();
        }
    }

    function persistDigitalHistory() {
        clearLocalRoomGeometryHistory();
        const payload = {
            entries: JSON.parse(JSON.stringify(roomGeometryHistory)),
            index: roomGeometryHistoryIndex,
        };
        historyPersistBusy++;
        refreshRoomGeometryHistoryButtons();

        const task = historyPersistQueue
            .catch(() => false)
            .then(() => sendJson(digitalHistoryUrl, 'PUT', payload));
        historyPersistQueue = task.then(() => true, () => false);

        return task.then(() => true).catch(error => {
            status.textContent = error.message || 'Riwayat Undo/Redo gagal disimpan ke database.';
            return false;
        }).finally(() => {
            historyPersistBusy = Math.max(0, historyPersistBusy - 1);
            refreshRoomGeometryHistoryButtons();
        });
    }

    function hasActiveGeometryPointerInteraction() {
        return Boolean(interaction || multiRoomInteraction || mapElementDragInteraction || mapElementShapeInteraction
            || openingDragInteraction || gateRotationInteraction);
    }

    function refreshRoomGeometryHistoryButtons() {
        const busy = roomGeometryHistoryBusy || roomGeometryMutationBusy || historyPersistBusy > 0 || hasActiveGeometryPointerInteraction();
        const canUndo = localRoomGeometryHistoryIndex >= 0
            || (editorHistoryStorageAvailable && roomGeometryHistoryIndex >= 0);
        const canRedo = localRoomGeometryHistoryIndex < localRoomGeometryHistory.length - 1
            || (editorHistoryStorageAvailable && roomGeometryHistoryIndex < roomGeometryHistory.length - 1);
        if (undoButton) {
            undoButton.disabled = busy || !canUndo;
            undoButton.classList.toggle('text-gray-400', undoButton.disabled);
            undoButton.classList.toggle('text-gray-700', !undoButton.disabled);
            undoButton.title = 'Undo perubahan terakhir (Ctrl+Z)';
        }
        if (redoButton) {
            redoButton.disabled = busy || !canRedo;
            redoButton.classList.toggle('text-gray-400', redoButton.disabled);
            redoButton.classList.toggle('text-gray-700', !redoButton.disabled);
            redoButton.title = 'Redo perubahan terakhir (Ctrl+Y)';
        }
    }

    function buildRoomGeometryHistorySnapshot(entry = null, targetIndex = null) {
        const sourceEntries = entry
            ? roomGeometryHistory.slice(0, roomGeometryHistoryIndex + 1)
            : roomGeometryHistory;
        const entries = sourceEntries.map(item => JSON.parse(JSON.stringify(item)));
        if (entry) entries.push(JSON.parse(JSON.stringify(entry)));
        if (entries.length > 50) entries.splice(0, entries.length - 50);
        const index = targetIndex === null ? entries.length - 1 : Number(targetIndex);
        return { entries, index };
    }

    function adoptRoomGeometryHistorySnapshot(snapshot) {
        clearLocalRoomGeometryHistory();
        roomGeometryHistory.splice(0, roomGeometryHistory.length, ...snapshot.entries.map(item => JSON.parse(JSON.stringify(item))));
        roomGeometryHistoryIndex = snapshot.index;
        refreshRoomGeometryHistoryButtons();
    }

    function isRoomGeometryHistoryEntry(entry) {
        return ['room-geometry', 'legacy-room-geometry', 'multi-room-geometry'].includes(String(entry?.kind || ''));
    }

    async function pushRoomGeometryHistory(entry) {
        if (!entry.kind) entry.kind = 'room-geometry';
        const previousEntries = roomGeometryHistory.slice();
        const previousIndex = roomGeometryHistoryIndex;
        roomGeometryHistory.splice(roomGeometryHistoryIndex + 1);
        roomGeometryHistory.push(entry);
        if (roomGeometryHistory.length > 50) roomGeometryHistory.shift();
        roomGeometryHistoryIndex = roomGeometryHistory.length - 1;

        const saved = await persistDigitalHistory();
        if (!saved) {
            roomGeometryHistory.splice(0, roomGeometryHistory.length, ...previousEntries);
            roomGeometryHistoryIndex = previousIndex;
            refreshRoomGeometryHistoryButtons();
            return false;
        }
        refreshRoomGeometryHistoryButtons();
        return true;
    }

    async function applyRoomGeometryHistory(entry, geometry, editorHistory = null) {
        const group = document.querySelector(`.saved-digital-room[data-element-id="${entry.elementId}"]`);
        if (!group) {
            status.textContent = 'Room untuk riwayat perubahan tidak ditemukan.';
            return false;
        }

        const rect = getDigitalRoomBaseRect(group);
        if (!rect) return false;
        const previous = {
            x: Number(rect.getAttribute('x')),
            y: Number(rect.getAttribute('y')),
            width: Number(rect.getAttribute('width')),
            height: Number(rect.getAttribute('height'))
        };

        const historyInteraction = {
            group,
            startX: previous.x,
            startY: previous.y,
            startWidth: previous.width,
            startHeight: previous.height,
            attachedWalls: captureAttachedRoomWallSnapshots(group),
        };
        updateDigitalRoomVisual(group, geometry.x, geometry.y, geometry.width, geometry.height);
        transformAttachedRoomWallSnapshots(historyInteraction, geometry);
        const saved = await saveDigitalRoomGeometry(
            group, geometry.x, geometry.y, geometry.width, geometry.height, historyInteraction, editorHistory
        );
        if (!saved) {
            updateDigitalRoomVisual(group, previous.x, previous.y, previous.width, previous.height);
            transformAttachedRoomWallSnapshots(historyInteraction, previous);
            return false;
        }
        return true;
    }

    async function applyLegacyRoomGeometryHistory(entry, geometry, editorHistory = null) {
        const roomId = Number(entry.roomId);
        const group = svg.querySelector(`.legacy-room[data-room-id="${roomId}"]`);
        if (!group) {
            status.textContent = 'Room lama untuk riwayat perubahan tidak ditemukan.';
            return false;
        }

        const rect = group.querySelector(':scope > rect');
        if (!rect) return false;
        const previous = {
            x: Number(rect.getAttribute('x')),
            y: Number(rect.getAttribute('y')),
            width: Number(rect.getAttribute('width')),
            height: Number(rect.getAttribute('height')),
        };
        const historyInteraction = {
            group,
            startX: previous.x,
            startY: previous.y,
            startWidth: previous.width,
            startHeight: previous.height,
            attachedWalls: captureAttachedRoomWallSnapshots(group),
        };

        updateDigitalRoomVisual(group, geometry.x, geometry.y, geometry.width, geometry.height);
        transformAttachedRoomWallSnapshots(historyInteraction, geometry);
        const saved = await saveLegacyRoomGeometry(
            group, geometry.x, geometry.y, geometry.width, geometry.height, historyInteraction, editorHistory
        );
        if (!saved) {
            updateDigitalRoomVisual(group, previous.x, previous.y, previous.width, previous.height);
            transformAttachedRoomWallSnapshots(historyInteraction, previous);
            return false;
        }
        return true;
    }

    async function applyMultiRoomGeometryHistory(entry, direction = 'before', editorHistory = null) {
        const rooms = Array.isArray(entry.rooms) ? [...entry.rooms] : [];
        const elements = Array.isArray(entry.elements) ? [...entry.elements] : [];
        if (!rooms.length && !elements.length) return false;
        const roomPreviews = [];
        const elementPreviews = [];
        const savedElements = [];

        try {
            const payloadRooms = rooms.map(room => {
                const requestedRoomId = Number(room.roomId || 0);
                const group = requestedRoomId > 0
                    ? svg.querySelector(`.saved-digital-room[data-room-id="${requestedRoomId}"], .legacy-room[data-room-id="${requestedRoomId}"]`)
                    : svg.querySelector(`.saved-digital-room[data-element-id="${String(room.elementId || '')}"]`);
                const roomId = Number(group?.dataset?.roomId || requestedRoomId);
                if (!group || !Number.isInteger(roomId) || roomId < 1) {
                    throw new Error(`Room #${requestedRoomId || room.elementId || '?'} tidak ditemukan pada denah.`);
                }
                const rect = group.querySelector(':scope > .digital-room-base-rect') || group.querySelector(':scope > rect');
                if (!rect) throw new Error(`Batas Room #${roomId} tidak ditemukan.`);
                const before = {
                    x: Number(rect.getAttribute('x')), y: Number(rect.getAttribute('y')),
                    width: Number(rect.getAttribute('width')), height: Number(rect.getAttribute('height')),
                };
                const target = direction === 'before' ? room.before : room.after;
                const interactionState = {
                    group,
                    startX: before.x, startY: before.y,
                    startWidth: before.width, startHeight: before.height,
                    attachedWalls: captureAttachedRoomWallSnapshots(group),
                };
                roomPreviews.push({ roomId, group, before, target, interactionState });
                return { id: roomId, ...target };
            });

            // Elemen map yang berdiri sendiri (Koridor/Tangga) punya endpoint
            // penyimpanan berbeda dari Room. Siapkan preview dan simpan dengan
            // koordinat before/after yang sama seperti aksi drag awal.
            elements.forEach(item => {
                const elementId = Number(item.elementId || 0);
                const element = svg.querySelector(`.bulk-map-selectable[data-bulk-type="map_element"][data-bulk-id="${elementId}"]`);
                if (!element || !element.isConnected) throw new Error(`Koridor/Tangga #${elementId || '?'} tidak ditemukan pada denah.`);
                const before = readMapElementGeometry(element);
                const target = direction === 'before' ? item.before : item.after;
                if (!before || !target) throw new Error(`Geometri elemen #${elementId} tidak valid.`);
                elementPreviews.push({ element, elementId, before: JSON.parse(JSON.stringify(before)), target: JSON.parse(JSON.stringify(target)) });
                paintMapElementGeometry(element, target);
            });

            // Hindari satu Wall/fasilitas/door bergerak dua kali jika data Room
            // lama mempunyai relasi yang saling bertumpuk.
            const seenNodes = new Set();
            const seenDoors = new Set();
            roomPreviews.forEach(state => {
                const attached = state.interactionState.attachedWalls;
                attached.nodes = (attached.nodes || []).filter(item => {
                    if (seenNodes.has(item.node)) return false;
                    seenNodes.add(item.node);
                    return true;
                });
                attached.doors = (attached.doors || []).filter(item => {
                    if (seenDoors.has(item.node)) return false;
                    seenDoors.add(item.node);
                    return true;
                });
                updateDigitalRoomVisual(state.group, state.target.x, state.target.y, state.target.width, state.target.height);
                transformAttachedRoomWallSnapshots(state.interactionState, state.target);
            });

            await waitForEditorPreviewPaint();
            for (const state of elementPreviews) {
                await saveMapElementGeometry(state.element, state.target, null);
                savedElements.push(state);
            }

            if (roomPreviews.length) {
                const body = { rooms: payloadRooms, editor_fast_save: true };
                if (editorHistory) body.editor_history = editorHistory;
                const result = await sendJson(digitalRoomsGeometryBulkUrl, 'PUT', body);
                if (editorHistory && result.editor_history_saved !== true) {
                    throw new Error('Perpindahan grup dibatalkan karena riwayat Undo/Redo gagal disimpan.');
                }
                const finalById = new Map((result.rooms || []).map(room => [Number(room.id), room]));
                const authoritativeRooms = roomPreviews.map(state => {
                    const finalRoom = finalById.get(state.roomId);
                    if (!finalRoom) throw new Error(`Server tidak mengembalikan posisi final Room #${state.roomId}. Undo/Redo grup dibatalkan agar denah tidak setengah tersinkron.`);
                    const bounds = {
                        x: Number(finalRoom.x), y: Number(finalRoom.y),
                        width: Number(finalRoom.width), height: Number(finalRoom.height),
                    };
                    if (![bounds.x, bounds.y, bounds.width, bounds.height].every(Number.isFinite)
                        || bounds.width <= 0 || bounds.height <= 0) {
                        throw new Error(`Server mengembalikan geometri yang tidak valid untuk Room #${state.roomId}.`);
                    }
                    return { state, finalRoom, bounds };
                });

                authoritativeRooms.forEach(({ state, finalRoom, bounds }) => {
                    syncRoomRepresentationGroups(
                        state.roomId,
                        bounds,
                        finalRoom.floor || state.group.dataset.floor || 'Lantai 1',
                        state.interactionState
                    );
                    applySyncedRoomElements(finalRoom.synced_elements || [], state.interactionState, bounds);
                    applySyncedAiWallGeometry(finalRoom.synced_ai_walls || []);
                    updateRoomManagerPosition(state.roomId, bounds);
                    broadcastRoomGeometrySaved(finalRoom);
                });
            } else if (editorHistory) {
                // Jika aksi hanya berisi Koridor/Tangga, tidak ada endpoint bulk
                // Room yang dapat menyimpan indeks riwayat. Gunakan endpoint riwayat.
                const savedHistory = await sendJson(digitalHistoryUrl, 'PUT', editorHistory);
                if (savedHistory?.success === false || savedHistory?.saved === false) {
                    throw new Error(savedHistory.message || 'Riwayat Undo/Redo gagal disimpan.');
                }
            }
            return true;
        } catch (error) {
            // Request Room bulk bersifat transaksional; kembalikan preview Room.
            // MapElement yang sempat tersimpan juga dipulihkan ke server.
            for (const state of [...savedElements].reverse()) {
                try { await saveMapElementGeometry(state.element, state.before, null); } catch (_) {}
            }
            elementPreviews.forEach(state => paintMapElementGeometry(state.element, state.before));
            roomPreviews.forEach(state => {
                updateDigitalRoomVisual(state.group, state.before.x, state.before.y, state.before.width, state.before.height);
                transformAttachedRoomWallSnapshots(state.interactionState, state.before);
            });
            throw error;
        }
    }

    async function applyDesignRotationHistory(entry, direction = 'before', editorHistory = null) {
        const multiplier = direction === 'before' ? -1 : 1;
        const delta = Number(entry.degrees || 0) * multiplier;
        const roomGroups = [];
        const doorPreviews = [];
        const roomTargets = Array.isArray(entry.roomTargets) ? entry.roomTargets : [];
        const doors = Array.isArray(entry.doors) ? entry.doors : [];
        const payload = {};

        try {
            // Siapkan seluruh geometri sebelum request: satu aksi Undo/Redo massal
            // cukup mengirim satu request dan semua objek langsung terlihat berubah.
            roomTargets.forEach(target => {
                const group = target.type === 'room'
                    ? svg.querySelector(`.legacy-room[data-room-id="${Number(target.id)}"]`)
                    : svg.querySelector(`[data-element-id="${Number(target.id)}"].digital-designable-element`);
                if (!group) throw new Error(`Objek desain #${target.id} tidak ditemukan pada denah.`);
                roomGroups.push(group);
                applyRoomRotationPreview(group, delta);
            });

            const doorGeometries = doors.map(door => {
                const sourceType = String(door.bulkType || 'opening').toLowerCase();
                const recordId = Number(door.recordId);
                const group = svg.querySelector(`.map-door-symbol[data-bulk-type="${sourceType}"][data-bulk-id="${recordId}"]`);
                if (!group) throw new Error(`Pintu/Opening #${recordId} tidak ditemukan pada denah.`);
                const previous = {
                    x1: Number(group.dataset.x1), y1: Number(group.dataset.y1),
                    x2: Number(group.dataset.x2), y2: Number(group.dataset.y2),
                    side: group.dataset.side || 'top',
                    swing: group.dataset.swing || door.swing || 'in',
                    roomId: Number(group.dataset.roomId || 0),
                    wallId: Number(group.dataset.wallId || 0),
                };
                const target = direction === 'before' ? door.before : door.after;
                const preview = (geometry) => {
                    if (sourceType === 'opening') {
                        previewOpeningGeometry(group, {
                            ...geometry,
                            wallId: geometry.wallId ?? previous.wallId,
                            roomId: geometry.roomId ?? previous.roomId,
                        });
                    } else {
                        group.dataset.x1 = String(geometry.x1); group.dataset.y1 = String(geometry.y1);
                        group.dataset.x2 = String(geometry.x2); group.dataset.y2 = String(geometry.y2);
                        group.dataset.side = geometry.side || 'top';
                        group.dataset.swing = geometry.swing || previous.swing;
                        paintDoorSymbol(group, Number(geometry.x1) * 12, Number(geometry.y1) * 7,
                            Number(geometry.x2) * 12, Number(geometry.y2) * 7,
                            geometry.side || 'top', geometry.swing || previous.swing);
                    }
                };
                doorPreviews.push({ preview, previous });
                preview(target);
                const item = {
                    type: sourceType,
                    id: recordId,
                    x1: Number(target.x1), y1: Number(target.y1),
                    x2: Number(target.x2), y2: Number(target.y2),
                    side: target.side || 'top',
                    room_id: Number(target.roomId ?? previous.roomId) || null,
                };
                if (sourceType === 'opening') {
                    item.wall_id = Number(target.wallId ?? previous.wallId) || null;
                    item.swing = door.swing || previous.swing;
                } else if (door.type) {
                    item.door_type = door.type;
                }
                return item;
            });

            if (roomTargets.length) {
                payload.targets = roomTargets;
                payload.rotation_delta = delta;
            }
            if (doorGeometries.length) payload.door_geometries = doorGeometries;
            if (editorHistory) payload.editor_history = editorHistory;
            if (!roomTargets.length && !doorGeometries.length) {
                throw new Error('Tidak ada objek pada riwayat rotasi yang dapat dipulihkan.');
            }

            await waitForEditorPreviewPaint();
            const result = await sendJson(designBatchUrl, 'PUT', payload);
            if (editorHistory && result.editor_history_saved !== true) {
                throw new Error('Rotasi dibatalkan karena riwayat Undo/Redo gagal disimpan.');
            }
            return true;
        } catch (error) {
            roomGroups.forEach(group => applyRoomRotationPreview(group, -delta));
            doorPreviews.forEach(state => state.preview(state.previous));
            throw error;
        }
    }

    async function applyMapElementGeometryHistory(entry, geometry, editorHistory = null) {
        const elementId = Number(entry.elementId);
        const element = svg.querySelector(`.bulk-map-selectable[data-bulk-type="map_element"][data-bulk-id="${elementId}"]`);
        if (!element || !element.isConnected) {
            status.textContent = 'Elemen digital untuk riwayat perubahan tidak ditemukan.';
            return false;
        }
        await saveMapElementGeometry(element, geometry, editorHistory);
        return true;
    }

    async function applyDoorGeometryHistory(entry, geometry, editorHistory = null) {
        const sourceType = String(entry.bulkType || 'opening').toLowerCase();
        const recordId = Number(entry.recordId);
        const group = svg.querySelector(`.map-door-symbol[data-bulk-type="${sourceType}"][data-bulk-id="${recordId}"]`);
        if (!group || !group.isConnected) {
            status.textContent = 'Pintu/Opening untuk riwayat perubahan tidak ditemukan.';
            return false;
        }

        const previous = {
            x1: Number(group.dataset.x1), y1: Number(group.dataset.y1),
            x2: Number(group.dataset.x2), y2: Number(group.dataset.y2),
            side: group.dataset.side || 'top', swing: group.dataset.swing || 'in',
            wallId: Number(group.dataset.wallId || 0), roomId: Number(group.dataset.roomId || 0),
        };
        const payload = {
            x1: Number(geometry.x1), y1: Number(geometry.y1),
            x2: Number(geometry.x2), y2: Number(geometry.y2),
            side: geometry.side || 'top',
            type: entry.type || group.dataset.type || 'door',
            swing: entry.swing || group.dataset.swing || 'in',
        };
        if (sourceType === 'opening') {
            payload.wall_id = Number(geometry.wallId ?? group.dataset.wallId ?? 0) || null;
            payload.room_id = Number(geometry.roomId ?? group.dataset.roomId ?? 0) || null;
        } else if (geometry.roomId || group.dataset.roomId) {
            payload.room_id = Number(geometry.roomId || group.dataset.roomId);
        }
        if (editorHistory) payload.editor_history = editorHistory;

        const preview = (value) => {
            if (sourceType === 'opening') {
                previewOpeningGeometry(group, {
                    ...value,
                    wallId: value.wallId ?? value.wall_id ?? previous.wallId,
                    roomId: value.roomId ?? value.room_id ?? previous.roomId,
                });
            } else {
                group.dataset.x1 = String(value.x1); group.dataset.y1 = String(value.y1);
                group.dataset.x2 = String(value.x2); group.dataset.y2 = String(value.y2);
                group.dataset.side = value.side || 'top';
                group.dataset.swing = value.swing || previous.swing;
                paintDoorSymbol(group, Number(value.x1) * 12, Number(value.y1) * 7,
                    Number(value.x2) * 12, Number(value.y2) * 7,
                    value.side || 'top', value.swing || previous.swing);
            }
        };
        // Preview langsung; beri browser satu frame sebelum menyimpan.
        preview({ ...geometry, ...payload, wallId: payload.wall_id, roomId: payload.room_id });
        const mapId = Number(group.dataset.mapId || digitalMapId);
        const url = sourceType === 'opening'
            ? `/admin/maps/${mapId}/openings/${recordId}`
            : `/admin/maps/${mapId}/doors/${recordId}`;
        try {
            await waitForEditorPreviewPaint();
            const result = await sendJson(url, 'PUT', payload);
            if (editorHistory && result.editor_history_saved !== true) {
                throw new Error('Perubahan pintu dibatalkan karena riwayat Undo/Redo gagal disimpan.');
            }
            return true;
        } catch (error) {
            preview(previous);
            throw error;
        }
    }

    async function undoRoomGeometry() {
        if (roomGeometryHistoryBusy || roomGeometryMutationBusy || historyPersistBusy > 0 || hasActiveGeometryPointerInteraction()) return;
        if (localRoomGeometryHistoryIndex >= 0) {
            const localEntry = localRoomGeometryHistory[localRoomGeometryHistoryIndex];
            roomGeometryHistoryBusy = true;
            refreshRoomGeometryHistoryButtons();
            try {
                const success = localEntry.kind === 'legacy-room-geometry'
                    ? await applyLegacyRoomGeometryHistory(localEntry, localEntry.before, null)
                    : (localEntry.kind === 'multi-room-geometry'
                        ? await applyMultiRoomGeometryHistory(localEntry, 'before', null)
                        : (localEntry.kind === 'map-element-geometry'
                            ? await applyMapElementGeometryHistory(localEntry, localEntry.before, null)
                            : await applyRoomGeometryHistory(localEntry, localEntry.before, null)));
                if (success) {
                    localRoomGeometryHistoryIndex--;
                    status.textContent = `Undo: posisi ${localEntry.kind === 'legacy-room-geometry' ? 'Room' : 'Room'} dikembalikan.`;
                }
            } catch (error) {
                status.textContent = error.message || 'Undo Room gagal dilakukan.';
            } finally {
                roomGeometryHistoryBusy = false;
                refreshRoomGeometryHistoryButtons();
            }
            return;
        }
        if (roomGeometryHistoryIndex < 0 || !editorHistoryStorageAvailable) return;
        const entry = roomGeometryHistory[roomGeometryHistoryIndex];
        roomGeometryHistoryBusy = true;
        status.textContent = 'Undo diterapkan ke denah; menyimpan perubahan…';
        refreshRoomGeometryHistoryButtons();
        try {
            if (entry.kind === 'bulk-delete') {
                const nextHistory = buildRoomGeometryHistorySnapshot(null, roomGeometryHistoryIndex - 1);
                nextHistory.entries[roomGeometryHistoryIndex].undone = true;
                const result = await requestBulkMapRestore(entry.undoToken, nextHistory);
                if (result.editor_history_saved !== true || !result.editor_history) {
                    throw new Error('Pemulihan dibatalkan karena riwayat Undo/Redo tidak tersimpan.');
                }
                adoptRoomGeometryHistorySnapshot(result.editor_history);
                status.textContent = 'Penghapusan dibatalkan. Objek dikembalikan.';
                window.location.reload();
                return;
            }

            const nextIndex = roomGeometryHistoryIndex - 1;
            const nextHistory = buildRoomGeometryHistorySnapshot(null, nextIndex);
            let success = false;

            if (entry.kind === 'builtin-design-transform') {
                success = await applyBuiltinDesignHistory(entry, 'before', nextHistory);
            } else if (entry.kind === 'design-rotation-batch') {
                success = await applyDesignRotationHistory(entry, 'before', nextHistory);
            } else if (entry.kind === 'design-assignment-batch') {
                success = await applyDesignAssignmentHistory(entry, 'before', nextHistory);
            } else if (entry.kind === 'multi-room-geometry') {
                success = await applyMultiRoomGeometryHistory(entry, 'before', nextHistory);
            } else if (entry.kind === 'legacy-room-geometry') {
                success = await applyLegacyRoomGeometryHistory(entry, entry.before, nextHistory);
            } else if (entry.kind === 'map-element-geometry') {
                success = await applyMapElementGeometryHistory(entry, entry.before, nextHistory);
            } else if (['opening-geometry', 'door-geometry'].includes(entry.kind)) {
                success = await applyDoorGeometryHistory(entry, entry.before, nextHistory);
            } else {
                success = await applyRoomGeometryHistory(entry, entry.before, nextHistory);
            }

            if (success) {
                adoptRoomGeometryHistorySnapshot(nextHistory);
                status.textContent = entry.kind === 'design-assignment-batch'
                    ? 'Perubahan desain dikembalikan.'
                    : (entry.kind === 'builtin-design-transform'
                    ? 'Pengaturan desain bawaan dikembalikan.'
                    : (entry.kind === 'multi-room-geometry'
                    ? `${(entry.rooms?.length || 0) + (entry.elements?.length || 0)} objek dikembalikan ke posisi sebelumnya.`
                    : (entry.kind === 'opening-geometry'
                        ? 'Perubahan posisi Opening dibatalkan.'
                        : (entry.kind === 'door-geometry'
                            ? 'Perubahan posisi/rotasi pintu dibatalkan.'
                            : (entry.kind === 'map-element-geometry'
                                ? 'Perubahan posisi Wall/Area/fasilitas dibatalkan.'
                                : (entry.kind === 'design-rotation-batch'
                                    ? 'Rotasi desain/pintu dibatalkan.'
                                    : 'Perubahan posisi/ukuran Room dibatalkan.'))))));
            }
        } catch (error) {
            status.textContent = error.message || 'Undo gagal dilakukan.';
        } finally {
            roomGeometryHistoryBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }

    async function redoRoomGeometry() {
        if (roomGeometryHistoryBusy || roomGeometryMutationBusy || historyPersistBusy > 0 || hasActiveGeometryPointerInteraction()) return;
        if (localRoomGeometryHistoryIndex < localRoomGeometryHistory.length - 1) {
            const localEntry = localRoomGeometryHistory[localRoomGeometryHistoryIndex + 1];
            roomGeometryHistoryBusy = true;
            refreshRoomGeometryHistoryButtons();
            try {
                const success = localEntry.kind === 'legacy-room-geometry'
                    ? await applyLegacyRoomGeometryHistory(localEntry, localEntry.after, null)
                    : (localEntry.kind === 'multi-room-geometry'
                        ? await applyMultiRoomGeometryHistory(localEntry, 'after', null)
                        : (localEntry.kind === 'map-element-geometry'
                            ? await applyMapElementGeometryHistory(localEntry, localEntry.after, null)
                            : await applyRoomGeometryHistory(localEntry, localEntry.after, null)));
                if (success) {
                    localRoomGeometryHistoryIndex++;
                    status.textContent = 'Redo: posisi Room diterapkan kembali.';
                }
            } catch (error) {
                status.textContent = error.message || 'Redo Room gagal dilakukan.';
            } finally {
                roomGeometryHistoryBusy = false;
                refreshRoomGeometryHistoryButtons();
            }
            return;
        }
        if (!editorHistoryStorageAvailable || roomGeometryHistoryIndex >= roomGeometryHistory.length - 1) return;
        const entry = roomGeometryHistory[roomGeometryHistoryIndex + 1];
        roomGeometryHistoryBusy = true;
        status.textContent = 'Redo diterapkan ke denah; menyimpan perubahan…';
        refreshRoomGeometryHistoryButtons();
        try {
            if (entry.kind === 'bulk-delete') {
                const nextHistory = buildRoomGeometryHistorySnapshot(null, roomGeometryHistoryIndex + 1);
                nextHistory.entries[roomGeometryHistoryIndex + 1].undone = false;
                const result = await requestBulkMapDelete(entry.items, nextHistory);
                if (!result.undo_token || result.editor_history_saved !== true || !result.editor_history) {
                    throw new Error('Redo penghapusan dibatalkan karena server gagal menyimpan riwayat.');
                }
                result.editor_history.entries[result.editor_history.index].undoToken = result.undo_token;
                adoptRoomGeometryHistorySnapshot(result.editor_history);
                status.textContent = 'Penghapusan diterapkan kembali.';
                window.location.reload();
                return;
            }

            const nextIndex = roomGeometryHistoryIndex + 1;
            const nextHistory = buildRoomGeometryHistorySnapshot(null, nextIndex);
            let success = false;

            if (entry.kind === 'builtin-design-transform') {
                success = await applyBuiltinDesignHistory(entry, 'after', nextHistory);
            } else if (entry.kind === 'design-rotation-batch') {
                success = await applyDesignRotationHistory(entry, 'after', nextHistory);
            } else if (entry.kind === 'design-assignment-batch') {
                success = await applyDesignAssignmentHistory(entry, 'after', nextHistory);
            } else if (entry.kind === 'multi-room-geometry') {
                success = await applyMultiRoomGeometryHistory(entry, 'after', nextHistory);
            } else if (entry.kind === 'legacy-room-geometry') {
                success = await applyLegacyRoomGeometryHistory(entry, entry.after, nextHistory);
            } else if (entry.kind === 'map-element-geometry') {
                success = await applyMapElementGeometryHistory(entry, entry.after, nextHistory);
            } else if (['opening-geometry', 'door-geometry'].includes(entry.kind)) {
                success = await applyDoorGeometryHistory(entry, entry.after, nextHistory);
            } else {
                success = await applyRoomGeometryHistory(entry, entry.after, nextHistory);
            }

            if (success) {
                adoptRoomGeometryHistorySnapshot(nextHistory);
                status.textContent = entry.kind === 'design-assignment-batch'
                    ? 'Perubahan desain diterapkan kembali.'
                    : (entry.kind === 'builtin-design-transform'
                    ? 'Pengaturan desain bawaan diterapkan kembali.'
                    : (entry.kind === 'multi-room-geometry'
                    ? `${(entry.rooms?.length || 0) + (entry.elements?.length || 0)} objek dipindahkan kembali.`
                    : (entry.kind === 'opening-geometry'
                        ? 'Perubahan posisi Opening diterapkan kembali.'
                        : (entry.kind === 'door-geometry'
                            ? 'Perubahan posisi/rotasi pintu diterapkan kembali.'
                            : (entry.kind === 'map-element-geometry'
                                ? 'Perubahan posisi Wall/Area/fasilitas diterapkan kembali.'
                                : (entry.kind === 'design-rotation-batch'
                                    ? 'Rotasi desain/pintu diterapkan kembali.'
                                    : 'Perubahan posisi/ukuran Room diterapkan kembali.'))))));
            }
        } catch (error) {
            status.textContent = error.message || 'Redo gagal dilakukan.';
        } finally {
            roomGeometryHistoryBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }

    undoButton?.addEventListener('click', undoRoomGeometry);
    redoButton?.addEventListener('click', redoRoomGeometry);
    window.addEventListener('keydown', event => {
        const targetTag = event.target?.tagName?.toLowerCase();
        const isTyping = ['input', 'textarea', 'select'].includes(targetTag) || event.target?.isContentEditable;
        if (isTyping) return;

        const commandKey = event.ctrlKey || event.metaKey;
        const key = String(event.key || '').toLowerCase();

        if (commandKey && key === 'z' && !event.shiftKey) {
            event.preventDefault();
            undoRoomGeometry();
        } else if (commandKey && (key === 'y' || (key === 'z' && event.shiftKey))) {
            event.preventDefault();
            redoRoomGeometry();
        } else if (commandKey && key === 'a' && openingEditorEnabled) {
            event.preventDefault();
            const visibleObjects = Array.from(document.querySelectorAll('#digital-map .bulk-map-selectable'))
                .filter(element => !element.classList.contains('floor-hidden') && !element.classList.contains('layer-hidden'));
            bulkMapSelection.clear();
            visibleObjects.forEach((element, index) => selectBulkMapElement(element, index > 0, null));
            if (visibleObjects.length) {
                refreshBulkMapSelection(null, visibleObjects[visibleObjects.length - 1]);
                status.textContent = `${visibleObjects.length} objek pada lantai/layer yang terlihat dipilih.`;
            }
        } else if ((key === 'escape') && openingEditorEnabled) {
            clearMapFloatingActions();
        } else if ((key === 'delete' || key === 'backspace') && openingEditorEnabled && bulkMapSelection.size) {
            event.preventDefault();
            bulkMapDelete?.click();
        }
    });
    refreshRoomGeometryHistoryButtons();

    /*
    |--------------------------------------------------------------------------
    | Save geometry
    |--------------------------------------------------------------------------
    */

    function applySyncedRoomElements(elements, interactionState, targetBounds) {
        if (!Array.isArray(elements)) return { total: 0, walls: 0, areas: 0, facilities: 0 };
        const snapshotById = new Map((interactionState?.attachedWalls?.nodes || [])
            .filter(item => item.elementId > 0)
            .map(item => [Number(item.elementId), item]));
        const delta = interactionState && targetBounds
            ? roomBoundsDeltaMatrix(interactionState, targetBounds)
            : null;
        const counts = { total: 0, walls: 0, areas: 0, facilities: 0 };

        elements.forEach(item => {
            if (!item || !Number.isFinite(Number(item.id))) return;
            const nodes = Array.from(document.querySelectorAll('#elements-layer [data-element-id]'))
                .filter(node => Number(node.dataset.elementId) === Number(item.id));
            nodes.forEach(node => {
                const tag = node.tagName.toLowerCase();
                if (Array.isArray(item.points) && item.points.length >= 2
                    && ['line', 'polygon'].includes(tag)) {
                    // Server adalah sumber final untuk Wall/area polygon.
                    writeWallNodeGeometry(node, item.points);
                } else if (tag === 'g') {
                    const captured = snapshotById.get(Number(item.id));
                    const baseMatrix = captured?.kind === 'group'
                        ? captured.matrix
                        : readSvgMatrix(node);
                    let transform = delta;

                    // Lapangan Upacara/Basket menggambarkan seluruh bidang Room,
                    // bukan furnitur yang sekadar ikut bergeser. Jika posisi lamanya
                    // sudah terlanjur offset, gunakan bounds elemen lama -> bounds
                    // final dari server agar artwork kembali tepat menutup Room.
                    if (item.room_filling_artwork
                        && [item.x, item.y, item.width, item.height].every(value => value !== null && value !== undefined)) {
                        const datasetBounds = {
                            x: Number(node.dataset.geometryX), y: Number(node.dataset.geometryY),
                            width: Number(node.dataset.geometryWidth), height: Number(node.dataset.geometryHeight),
                        };
                        const datasetBoundsValid = [datasetBounds.x, datasetBounds.y, datasetBounds.width, datasetBounds.height]
                            .every(Number.isFinite) && datasetBounds.width > 0 && datasetBounds.height > 0;
                        const oldElementBounds = datasetBoundsValid ? datasetBounds : captured?.bounds;
                        transform = elementBoundsDeltaMatrix(oldElementBounds, item) || transform;
                    }

                    // Fallback untuk elemen yang baru diikat oleh binder saat
                    // Room disimpan, sehingga belum ada di snapshot pointerdown.
                    if (!transform && [item.x, item.y, item.width, item.height].every(value => value !== null && value !== undefined)) {
                        transform = elementBoundsDeltaMatrix({
                            x: node.dataset.geometryX, y: node.dataset.geometryY,
                            width: node.dataset.geometryWidth, height: node.dataset.geometryHeight,
                        }, item);
                    }

                    if (transform) setSvgMatrix(node, multiplySvgMatrices(transform, baseMatrix));
                    if (item.x !== null && item.x !== undefined) node.dataset.geometryX = String(item.x);
                    if (item.y !== null && item.y !== undefined) node.dataset.geometryY = String(item.y);
                    if (item.width !== null && item.width !== undefined) node.dataset.geometryWidth = String(item.width);
                    if (item.height !== null && item.height !== undefined) node.dataset.geometryHeight = String(item.height);
                }

                if (item.room_id !== undefined && item.room_id !== null) {
                    node.dataset.roomId = String(item.room_id);
                }
                if (item.floor) node.dataset.floor = String(item.floor);
                applyElementVisibility(node);
                counts.total++;
                if (item.type === 'wall') counts.walls++;
                else if (item.type === 'area') counts.areas++;
                else if (['facility', 'corridor', 'stairs', 'label'].includes(item.type)) counts.facilities++;
            });
        });
        scheduleBulkSelectionIndicators();
        return counts;
    }

    function applyExternalRoomGeometry(message) {
        const roomId = String(message?.roomId || message?.room?.id || '');
        const roomElement = message?.roomElement || null;
        const roomGeometry = message?.roomGeometry || message?.room || null;
        if (!roomId || (!roomElement && !roomGeometry)) return;

        const normalizedBounds = roomGeometry && [roomGeometry.x, roomGeometry.y, roomGeometry.width, roomGeometry.height]
            .every(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
            ? {
                x: Number(roomGeometry.x) * 12,
                y: Number(roomGeometry.y) * 7,
                width: Number(roomGeometry.width) * 12,
                height: Number(roomGeometry.height) * 7,
            }
            : null;
        const nextBounds = roomElement && [roomElement.x, roomElement.y, roomElement.width, roomElement.height]
            .every(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
            ? { x: Number(roomElement.x), y: Number(roomElement.y), width: Number(roomElement.width), height: Number(roomElement.height) }
            : normalizedBounds;
        if (!nextBounds) return;

        const floor = String(roomGeometry?.floor || roomElement?.floor || 'Lantai 1');
        applySyncedAiWallGeometry(message.syncedAiWalls || message.synced_ai_walls || []);
        const roomGroups = Array.from(svg.querySelectorAll('.saved-digital-room[data-room-id], .legacy-room[data-room-id]'))
            .filter(node => String(node.dataset.roomId || '') === roomId);

        roomGroups.forEach(group => {
            const baseRect = group.querySelector(':scope > .digital-room-base-rect') || group.querySelector(':scope > rect');
            if (!baseRect) return;

            const oldBounds = {
                x: group.dataset.geometryX ?? baseRect.getAttribute('x'),
                y: group.dataset.geometryY ?? baseRect.getAttribute('y'),
                width: group.dataset.geometryWidth ?? baseRect.getAttribute('width'),
                height: group.dataset.geometryHeight ?? baseRect.getAttribute('height'),
            };
            const delta = elementBoundsDeltaMatrix(oldBounds, nextBounds);

            group.querySelectorAll(':scope > rect').forEach(rect => {
                rect.setAttribute('x', nextBounds.x);
                rect.setAttribute('y', nextBounds.y);
                rect.setAttribute('width', nextBounds.width);
                rect.setAttribute('height', nextBounds.height);
            });

            const art = group.querySelector(':scope > .digital-room-art-layer');
            if (art && delta) setSvgMatrix(art, multiplySvgMatrices(delta, readSvgMatrix(art)));

            const label = group.querySelector(':scope > text.digital-map-label');
            if (label) {
                label.setAttribute('x', nextBounds.x + nextBounds.width / 2);
                label.setAttribute('y', nextBounds.y + nextBounds.height / 2);
            }

            group.dataset.geometryX = String(nextBounds.x);
            group.dataset.geometryY = String(nextBounds.y);
            group.dataset.geometryWidth = String(nextBounds.width);
            group.dataset.geometryHeight = String(nextBounds.height);
            group.dataset.floor = floor;
            applyElementVisibility(group);
            updateDigitalEditorFloorBadge(group);
        });

        // Ikuti koordinat final yang sudah dihitung server untuk semua Wall,
        // area hijau, fasilitas, koridor, dan label yang terikat ke Room.
        const syncedCounts = applySyncedRoomElements(
            Array.isArray(message.syncedElements) ? message.syncedElements : [],
            null,
            null
        );
        applyFloorAndLayerFilters();

        if (status) {
            status.textContent = `Room diperbarui dari halaman Rooms. ${syncedCounts.walls} Wall, ${syncedCounts.areas} area, dan ${syncedCounts.facilities} fasilitas diperbarui tanpa reload.`;
        }
    }

    async function saveRoomGeometryWithPersistentHistory(group, bounds, interactionState, editorHistory) {
        const roomId = Number(group?.dataset?.roomId || 0);
        if (!Number.isInteger(roomId) || roomId < 1) throw new Error('ID Room tidak valid untuk menyimpan Undo/Redo.');

        const result = await sendJson(digitalRoomsGeometryBulkUrl, 'PUT', {
            rooms: [{ id: roomId, ...bounds }],
            editor_fast_save: true,
            editor_history: editorHistory,
        });
        if (result.editor_history_saved !== true) {
            throw new Error('Geometri Room tidak diubah karena riwayat Undo/Redo gagal disimpan.');
        }

        const finalRoom = (result.rooms || []).find(room => Number(room.id) === roomId);
        if (!finalRoom) throw new Error(`Server tidak mengembalikan posisi Room #${roomId}.`);
        const finalBounds = {
            x: Number(finalRoom.x), y: Number(finalRoom.y),
            width: Number(finalRoom.width), height: Number(finalRoom.height),
        };
        if (![finalBounds.x, finalBounds.y, finalBounds.width, finalBounds.height].every(Number.isFinite)) {
            throw new Error(`Geometri Room #${roomId} dari server tidak valid.`);
        }
        syncRoomRepresentationGroups(roomId, finalBounds, finalRoom.floor || group.dataset.floor || 'Lantai 1', interactionState);
        applySyncedRoomElements(finalRoom.synced_elements || [], interactionState, finalBounds);
        applySyncedAiWallGeometry(finalRoom.synced_ai_walls || []);
        updateRoomManagerPosition(roomId, finalBounds);
        broadcastRoomGeometrySaved(finalRoom);
        return true;
    }

    async function saveDigitalRoomGeometry(group, x, y, width, height, interactionState = null, editorHistory = null) {
        const elementId = group.dataset.elementId;
        const targetBounds = { x, y, width, height };

        if (editorHistory) {
            try {
                return await saveRoomGeometryWithPersistentHistory(group, targetBounds, interactionState, editorHistory);
            } catch (error) {
                status.textContent = error.message || 'Gagal menyimpan geometri dan riwayat Room.';
                return false;
            }
        }

        try {
            const response = await fetch(
                "{{ url('/admin/maps/' . $map->id . '/digital/elements') }}/" + elementId,
                {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        type: 'room',
                        room_id: Number(group.dataset.roomId),
                        floor: group.dataset.floor || 'Lantai 1',
                        x, y, width, height,
                        editor_fast_save: true,
                        ...(editorHistory ? { editor_history: editorHistory } : {}),
                    })
                }
            );

            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Gagal menyimpan geometry.');
            if (editorHistory && data.editor_history_saved !== true) {
                throw new Error('Geometri tidak diubah karena riwayat Undo/Redo gagal disimpan.');
            }

            const savedRoomBounds = data.element
                && [data.element.x, data.element.y, data.element.width, data.element.height]
                    .every(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
                ? {
                    x: Number(data.element.x),
                    y: Number(data.element.y),
                    width: Number(data.element.width),
                    height: Number(data.element.height),
                }
                : targetBounds;
            syncRoomRepresentationGroups(
                Number(group.dataset.roomId),
                savedRoomBounds,
                data.element?.floor || group.dataset.floor || 'Lantai 1',
                interactionState
            );
            updateRoomManagerPosition(Number(group.dataset.roomId), savedRoomBounds);

            const syncedCounts = applySyncedRoomElements(data.synced_elements || [], interactionState, savedRoomBounds);
            applySyncedAiWallGeometry(data.synced_ai_walls || data.syncedAiWalls || []);
            const movedMapElementCount = Number(data.room_sync?.map_elements || 0);
            const movedWallCount = Number(data.room_sync?.map_walls || 0)
                + Number(data.room_sync?.ai_walls || 0);
            const movedDoorCount = Number(data.room_sync?.doors || 0);
            const movedOpeningCount = Number(data.room_sync?.openings || 0);
            const syncNotes = [];

            if (movedWallCount) syncNotes.push(`${movedWallCount} Wall tersimpan ikut bergerak`);
            if (syncedCounts.walls) syncNotes.push(`${syncedCounts.walls} garis Wall diperbarui langsung`);
            if (syncedCounts.areas) syncNotes.push(`${syncedCounts.areas} area hijau diperbarui langsung`);
            if (syncedCounts.facilities) syncNotes.push(`${syncedCounts.facilities} desain/fasilitas ikut menempel`);
            if (movedMapElementCount > syncedCounts.total) {
                syncNotes.push(`${movedMapElementCount - syncedCounts.total} elemen tersimpan belum tampil di layer editor`);
            }
            if (movedDoorCount) syncNotes.push(`${movedDoorCount} Door ikut bergerak`);
            if (movedOpeningCount) syncNotes.push(`${movedOpeningCount} Opening ikut bergerak`);

            if (data.editor_history_saved === false) {
                syncNotes.push('riwayat Undo/Redo permanen belum aktif — jalankan php artisan migrate');
            }
            status.textContent = syncNotes.length
                ? `Room berhasil disimpan. ${syncNotes.join(', ')}. Lantai: ${data.element?.floor || group.dataset.floor || 'Lantai 1'}.`
                : 'Perubahan Room berhasil disimpan.';

            // Beri tahu tab Welcome yang memakai Map aktif yang sama. Editor
            // sendiri tidak reload; tab pengunjung memperbarui data setelah save.
            try {
                if ('BroadcastChannel' in window) {
                    const syncChannel = new BroadcastChannel('dsm-map-room-sync');
                    syncChannel.postMessage({
                        type: 'room-geometry-saved',
                        sourceEditorId: roomSyncSourceId,
                        syncId: `${roomSyncSourceId}:${++roomSyncSequence}`,
                        mapId: Number(digitalMapId),
                        roomId: Number(group.dataset.roomId),
                        roomElement: data.element ? {
                            id: Number(data.element.id),
                            room_id: Number(data.element.room_id || group.dataset.roomId),
                            x: Number(data.element.x),
                            y: Number(data.element.y),
                            width: Number(data.element.width),
                            height: Number(data.element.height),
                            floor: String(data.element.floor || group.dataset.floor || 'Lantai 1'),
                        } : null,
                        syncedElements: data.synced_elements || [],
                        syncedAiWalls: data.synced_ai_walls || [],
                    });
                    syncChannel.close();
                }
            } catch (broadcastError) {
                console.warn('Pemberitahuan pembaruan ke tab pengunjung tidak tersedia.', broadcastError);
            }
            return true;
        } catch (error) {
            console.error(error);
            status.textContent = error.message || 'Gagal menyimpan perubahan Room.';
            return false;
        }
    }


    async function saveLegacyRoomGeometry(group, x, y, width, height, interactionState = null, editorHistory = null) {
        const roomId = Number(group?.dataset?.roomId || 0);
        if (!Number.isInteger(roomId) || roomId < 1) {
            status.textContent = 'ID Room lama tidak valid.';
            return false;
        }

        const targetBounds = { x, y, width, height };
        if (editorHistory) {
            try {
                return await saveRoomGeometryWithPersistentHistory(group, targetBounds, interactionState, editorHistory);
            } catch (error) {
                status.textContent = error.message || 'Gagal menyimpan geometri dan riwayat Room lama.';
                return false;
            }
        }

        const roomCollectionUrl = @json(url('/admin/maps/' . $map->id . '/rooms'));
        try {
            const data = await sendJson(`${roomCollectionUrl}/${roomId}`, 'PUT', {
                name: group.dataset.roomName || group.dataset.elementName || 'Room',
                x: Number((x / 12).toFixed(6)),
                y: Number((y / 7).toFixed(6)),
                width: Number((width / 12).toFixed(6)),
                height: Number((height / 7).toFixed(6)),
                editor_fast_save: true,
                ...(editorHistory ? { editor_history: editorHistory } : {}),
            });
            if (editorHistory && data.editor_history_saved !== true) {
                throw new Error('Geometri Room lama tidak diubah karena riwayat Undo/Redo gagal disimpan.');
            }

            const roomGeometry = data.roomGeometry || data.room || {};
            const finalBounds = [roomGeometry.x, roomGeometry.y, roomGeometry.width, roomGeometry.height]
                .every(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
                ? {
                    x: Number(roomGeometry.x) * 12,
                    y: Number(roomGeometry.y) * 7,
                    width: Number(roomGeometry.width) * 12,
                    height: Number(roomGeometry.height) * 7,
                }
                : targetBounds;

            syncRoomRepresentationGroups(
                roomId,
                finalBounds,
                data.room?.floor || group.dataset.floor || 'Lantai 1',
                interactionState
            );
            updateRoomManagerPosition(roomId, finalBounds);

            const syncedCounts = applySyncedRoomElements(data.syncedElements || [], interactionState, finalBounds);
            const roomSync = data.roomSync || data.room_sync || {};
            applySyncedAiWallGeometry(data.syncedAiWalls || data.synced_ai_walls || []);
            const syncNotes = [];
            const movedAiWalls = Number(roomSync.ai_walls || 0);
            const movedMapWalls = Number(roomSync.map_walls || 0);
            const movedDoors = Number(roomSync.doors || 0);
            const movedOpenings = Number(roomSync.openings || 0);
            if (movedAiWalls || movedMapWalls) syncNotes.push(`${movedAiWalls + movedMapWalls} Wall terikat`);
            if (movedDoors) syncNotes.push(`${movedDoors} pintu terikat`);
            if (movedOpenings) syncNotes.push(`${movedOpenings} pintu/Opening terikat lewat Wall`);
            if (syncedCounts.walls) syncNotes.push(`${syncedCounts.walls} garis Wall`);
            if (syncedCounts.areas) syncNotes.push(`${syncedCounts.areas} area`);
            if (syncedCounts.facilities) syncNotes.push(`${syncedCounts.facilities} fasilitas`);
            status.textContent = syncNotes.length
                ? `Posisi Room berhasil disimpan. ${syncNotes.join(', ')} ikut disesuaikan.`
                : 'Posisi Room berhasil disimpan.';

            try {
                if ('BroadcastChannel' in window) {
                    const syncChannel = new BroadcastChannel('dsm-map-room-sync');
                    syncChannel.postMessage({
                        type: 'room-geometry-saved',
                        sourceEditorId: roomSyncSourceId,
                        syncId: `${roomSyncSourceId}:${++roomSyncSequence}`,
                        mapId: Number(digitalMapId),
                        roomId,
                        room: data.room || null,
                        roomGeometry: data.roomGeometry || null,
                        roomElement: data.roomElement || null,
                        syncedElements: data.syncedElements || [],
                        syncedAiWalls: data.syncedAiWalls || [],
                    });
                    syncChannel.close();
                }
            } catch (broadcastError) {
                console.warn('Pemberitahuan perubahan Room ke tab lain tidak tersedia.', broadcastError);
            }
            return true;
        } catch (error) {
            console.error(error);
            status.textContent = error.message || 'Gagal menyimpan posisi Room.';
            return false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Draw new room
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('pointerdown', event => {
        if (activeTool !== 'room') {
            return;
        }

        if (
            event.target.closest('.saved-digital-room') ||
            event.target.closest('.legacy-room')
        ) {
            return;
        }

        const point = getSvgPoint(event);

        startPoint = point;
        isDrawing = true;
        pendingRoom = null;

        saveRoomButton.classList.add('hidden');
        createRoomButton?.classList.add('hidden');
        roomSelect.value = '';
        roomDrawPointerId = event.pointerId;
        if (newRoomFloor && currentFloor !== 'all') newRoomFloor.value = currentFloor;

        temporaryRect = document.createElementNS(
            'http://www.w3.org/2000/svg',
            'rect'
        );

        temporaryRect.setAttribute('fill', '#93c5fd');
        temporaryRect.setAttribute('fill-opacity', '0.35');
        temporaryRect.setAttribute('stroke', '#2563eb');
        temporaryRect.setAttribute('stroke-width', '2');
        temporaryRect.setAttribute('stroke-dasharray', '6 4');

        temporaryRect.setAttribute('x', point.x);
        temporaryRect.setAttribute('y', point.y);
        temporaryRect.setAttribute('width', 0);
        temporaryRect.setAttribute('height', 0);

        drawingLayer.appendChild(temporaryRect);

        svg.setPointerCapture(event.pointerId);
    });


    svg.addEventListener('pointermove', event => {
        if (!isDrawing || !temporaryRect || event.pointerId !== roomDrawPointerId) {
            return;
        }

        const point = getSvgPoint(event);

        const x = Math.min(startPoint.x, point.x);
        const y = Math.min(startPoint.y, point.y);
        const width = Math.abs(point.x - startPoint.x);
        const height = Math.abs(point.y - startPoint.y);

        temporaryRect.setAttribute('x', x);
        temporaryRect.setAttribute('y', y);
        temporaryRect.setAttribute('width', width);
        temporaryRect.setAttribute('height', height);
    });


    svg.addEventListener('pointerup', event => {
        if (!isDrawing || !temporaryRect || event.pointerId !== roomDrawPointerId) {
            return;
        }

        isDrawing = false;
        roomDrawPointerId = null;

        const x = parseFloat(temporaryRect.getAttribute('x'));
        const y = parseFloat(temporaryRect.getAttribute('y'));
        const width = parseFloat(temporaryRect.getAttribute('width'));
        const height = parseFloat(temporaryRect.getAttribute('height'));

        if (width < 10 || height < 10) {
            temporaryRect.remove();
            temporaryRect = null;

            status.textContent = 'Kotak terlalu kecil.';
            return;
        }

        pendingRoom = { x, y, width, height };

        if ((roomCreateMode?.value || 'new') === 'new') {
            createRoomButton?.classList.remove('hidden');
            status.textContent = 'Batas Room dibuat. Lengkapi informasi lalu klik Buat Ruangan + Dinding + Pintu.';
        } else {
            saveRoomButton.classList.remove('hidden');
            status.textContent = 'Batas Room dibuat. Pilih Ruangan yang sudah ada lalu klik Hubungkan Room ke Denah.';
        }
    });


    svg.addEventListener('pointercancel', event => {
        if (!isDrawing || event.pointerId !== roomDrawPointerId) return;
        isDrawing = false;
        roomDrawPointerId = null;
        temporaryRect?.remove();
        temporaryRect = null;
        pendingRoom = null;
        createRoomButton?.classList.add('hidden');
        saveRoomButton?.classList.add('hidden');
        status.textContent = 'Pembuatan Room dibatalkan.';
    });


    /*
    |--------------------------------------------------------------------------
    | Draw Wall
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('pointerdown', event => {
        if (activeTool !== 'wall') {
            return;
        }

        if (
            event.target.closest('.saved-digital-room') ||
            event.target.closest('.saved-digital-wall') ||
            event.target.closest('.legacy-room')
        ) {
            return;
        }

        wallStartPoint = getSvgPoint(event);
        isDrawingWall = true;
        pendingWall = null;

        saveWallButton.classList.add('hidden');

        temporaryWall = document.createElementNS(
            'http://www.w3.org/2000/svg',
            'line'
        );

        temporaryWall.setAttribute('x1', wallStartPoint.x);
        temporaryWall.setAttribute('y1', wallStartPoint.y);
        temporaryWall.setAttribute('x2', wallStartPoint.x);
        temporaryWall.setAttribute('y2', wallStartPoint.y);
        temporaryWall.setAttribute('stroke', '#374151');
        temporaryWall.setAttribute('stroke-width', wallWidthInput.value || 3.5);
        temporaryWall.setAttribute('stroke-linecap', 'round');
        temporaryWall.setAttribute('stroke-dasharray', '8 5');
        temporaryWall.setAttribute('opacity', '0.75');

        drawingLayer.appendChild(temporaryWall);

        svg.setPointerCapture(event.pointerId);
    });


    svg.addEventListener('pointermove', event => {
        if (!isDrawingWall || !temporaryWall) {
            return;
        }

        const point = getSvgPoint(event);

        temporaryWall.setAttribute('x2', point.x);
        temporaryWall.setAttribute('y2', point.y);
    });


    svg.addEventListener('pointerup', () => {
        if (!isDrawingWall || !temporaryWall) {
            return;
        }

        isDrawingWall = false;

        const x1 = Number(temporaryWall.getAttribute('x1'));
        const y1 = Number(temporaryWall.getAttribute('y1'));
        const x2 = Number(temporaryWall.getAttribute('x2'));
        const y2 = Number(temporaryWall.getAttribute('y2'));

        const distance = Math.sqrt(
            Math.pow(x2 - x1, 2) +
            Math.pow(y2 - y1, 2)
        );

        if (distance < 10) {
            temporaryWall.remove();
            temporaryWall = null;

            status.textContent =
                'Wall terlalu pendek. Coba drag lebih jauh.';

            return;
        }

        pendingWall = {
            points: [[x1, y1], [x2, y2]],
            stroke_width: Number(wallWidthInput.value || 3.5)
        };

        saveWallButton.classList.remove('hidden');

        status.textContent = 'Wall dibuat. Klik Simpan Wall.';
    });


    /* Manual Door/Gate drawing uses the same canvas coordinates as Room/Wall. */
    svg.addEventListener('pointerdown', event => {
        if (activeTool !== 'door' || event.button !== 0) return;
        // Door geometry must be drawable directly on top of a Room/Wall. Do not
        // reject selectable SVG targets here; that prevented placement on walls.
        const point = rawSvgPoint(event);
        if (!point) return;
        event.preventDefault();
        event.stopPropagation();
        isDrawingDoor = true;
        doorDrawPointerId = event.pointerId;
        pendingManualDoor = null;
        doorSaveButton?.classList.add('hidden');
        temporaryDoorLine?.remove();
        temporaryDoorLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        temporaryDoorLine.setAttribute('x1', point.x);
        temporaryDoorLine.setAttribute('y1', point.y);
        temporaryDoorLine.setAttribute('x2', point.x);
        temporaryDoorLine.setAttribute('y2', point.y);
        temporaryDoorLine.setAttribute('stroke', '#b7793f');
        temporaryDoorLine.setAttribute('stroke-width', '5');
        temporaryDoorLine.setAttribute('stroke-linecap', 'round');
        temporaryDoorLine.setAttribute('stroke-dasharray', '7 4');
        temporaryDoorLine.setAttribute('pointer-events', 'none');
        drawingLayer.appendChild(temporaryDoorLine);
        try { svg.setPointerCapture(event.pointerId); } catch (_) {}
    }, true);

    svg.addEventListener('pointermove', event => {
        if (!isDrawingDoor || event.pointerId !== doorDrawPointerId || !temporaryDoorLine) return;
        const point = rawSvgPoint(event);
        if (!point) return;
        temporaryDoorLine.setAttribute('x2', point.x);
        temporaryDoorLine.setAttribute('y2', point.y);
    }, true);

    svg.addEventListener('pointerup', event => {
        if (!isDrawingDoor || event.pointerId !== doorDrawPointerId || !temporaryDoorLine) return;
        isDrawingDoor = false;
        doorDrawPointerId = null;
        try { svg.releasePointerCapture(event.pointerId); } catch (_) {}
        const x1 = Number(temporaryDoorLine.getAttribute('x1'));
        const y1 = Number(temporaryDoorLine.getAttribute('y1'));
        const x2 = Number(temporaryDoorLine.getAttribute('x2'));
        const y2 = Number(temporaryDoorLine.getAttribute('y2'));
        if (Math.hypot(x2 - x1, y2 - y1) < 10) {
            temporaryDoorLine.remove();
            temporaryDoorLine = null;
            status.textContent = 'Garis Door terlalu pendek. Tarik ulang dengan jarak lebih panjang.';
            return;
        }
        pendingManualDoor = { x1, y1, x2, y2 };
        temporaryDoorLine.setAttribute('stroke-dasharray', 'none');
        doorSaveButton?.classList.remove('hidden');
        status.textContent = 'Pratinjau Door siap disimpan. Klik Simpan Door atau Batal.';
    }, true);

    svg.addEventListener('pointercancel', event => {
        if (!isDrawingDoor || event.pointerId !== doorDrawPointerId) return;
        clearTemporaryDoorDrawing();
        status.textContent = 'Gambar Door dibatalkan.';
    }, true);

    /*
    |--------------------------------------------------------------------------
    | Save Wall
    |--------------------------------------------------------------------------
    */

    saveWallButton.addEventListener('click', async () => {
        if (!pendingWall) {
            status.textContent = 'Buat Wall terlebih dahulu.';
            return;
        }

        saveWallButton.disabled = true;
        saveWallButton.textContent = 'Menyimpan...';

        try {
            const response = await fetch(
                "{{ route('admin.maps.digital.elements.store', $map) }}",
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    },

                    body: JSON.stringify({
                        type: 'wall',
                        room_id: wallRoomSelect?.value ? Number(wallRoomSelect.value) : null,
                        floor: currentFloor,
                        points: pendingWall.points,
                        stroke: '#374151',
                        stroke_width: pendingWall.stroke_width,
                        fill: 'none',
                        z_index: 5
                    })
                }
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Gagal menyimpan Wall.');
            }

            const element = data.element;
            const points = element.points;

            const line = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'line'
            );

            line.classList.add('saved-digital-wall', 'bulk-map-selectable');
            line.dataset.elementId = element.id;
            line.dataset.bulkType = 'map_element';
            line.dataset.bulkId = element.id;
            line.dataset.elementType = 'wall';
            line.dataset.roomId = element.room_id || '';
            line.dataset.floor = element.room?.floor || element.floor || currentFloor;
            line.dataset.points = JSON.stringify(points);
            line.dataset.layer = 'wall';
            bindBulkMapSelectable(line);

            line.setAttribute('x1', points[0][0]);
            line.setAttribute('y1', points[0][1]);
            line.setAttribute('x2', points[1][0]);
            line.setAttribute('y2', points[1][1]);
            line.setAttribute('stroke', element.stroke || '#374151');
            line.setAttribute('stroke-width', Math.min(Number(element.stroke_width || 3.5), 3.5));
            line.setAttribute('stroke-linecap', 'round');

            elementsLayer.appendChild(line);
            applyElementVisibility(line);

            if (temporaryWall) {
                temporaryWall.remove();
            }

            temporaryWall = null;
            pendingWall = null;

            saveWallButton.classList.add('hidden');
            saveWallButton.disabled = false;
            saveWallButton.textContent = 'Simpan Wall';

            status.textContent = element.room
                ? `Wall berhasil disimpan dan diikat ke ${element.room.name} (${element.room.floor || element.floor || currentFloor}).`
                : 'Wall berhasil disimpan sebagai Wall umum yang tidak terikat Room.';
            toolCancelButton?.classList.add('hidden');
        } catch (error) {
            console.error(error);

            status.textContent =
                error.message || 'Gagal menyimpan Wall.';

            saveWallButton.disabled = false;
            saveWallButton.textContent = 'Simpan Wall';
        }
    });


    /*
    |--------------------------------------------------------------------------
    | Save new room
    |--------------------------------------------------------------------------
    */

    createRoomButton?.addEventListener('click', async () => {
        if (!pendingRoom) {
            status.textContent = 'Gambar batas Room terlebih dahulu.';
            return;
        }
        const name = String(newRoomName?.value || '').trim();
        if (!name) {
            status.textContent = 'Nama Room wajib diisi.';
            newRoomName?.focus();
            return;
        }

        createRoomButton.disabled = true;
        createRoomButton.textContent = 'Menyimpan Room, Wall, dan pintu...';
        try {
            const result = await sendJson(digitalRoomsUrl, 'POST', {
                name,
                code: newRoomCode?.value || null,
                floor: newRoomFloor?.value || currentFloor || 'Lantai 1',
                function: newRoomFunction?.value || null,
                capacity: newRoomCapacity?.value || null,
                description: newRoomDescription?.value || null,
                custom_fields: window.serializeRoomCustomFieldsWidget?.(newRoomCustomFields) || '{}',
                facilities_text: newRoomFacilities?.value || '',
                requires_door: Boolean(newRoomRequiresDoor?.checked),
                x: pendingRoom.x,
                y: pendingRoom.y,
                width: pendingRoom.width,
                height: pendingRoom.height,
            });
            pendingRoom?.previewGroup?.remove();
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', result.message || `Room ${name} berhasil dibuat beserta Wall dan pintu otomatis.`);
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Gagal membuat Room baru.';
            createRoomButton.disabled = false;
            createRoomButton.textContent = 'Buat Ruangan + Dinding + Pintu';
        }
    });

    saveRoomButton.addEventListener('click', async () => {
        const roomId = Number(roomSelect?.value || 0);
        if (!roomId) {
            status.textContent = 'Pilih Ruangan yang sudah ada terlebih dahulu.';
            roomSelect?.focus();
            return;
        }
        if (!pendingRoom) {
            status.textContent = 'Gambar batas Room terlebih dahulu.';
            return;
        }

        saveRoomButton.disabled = true;
        saveRoomButton.textContent = 'Menyimpan...';
        try {
            const result = await sendJson(digitalElementCollectionUrl, 'POST', {
                type: 'room',
                room_id: roomId,
                floor: roomSelect.selectedOptions?.[0]?.dataset?.floor || currentFloor || 'Lantai 1',
                x: pendingRoom.x,
                y: pendingRoom.y,
                width: pendingRoom.width,
                height: pendingRoom.height,
                fill: '#bfdbfe',
                stroke: '#2563eb',
                stroke_width: 2,
                z_index: 10,
            });
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', result.message || 'Room berhasil dihubungkan ke denah. Wall dan pintu awal sudah diperiksa/dibuat otomatis.');
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Gagal menghubungkan Room ke denah.';
            saveRoomButton.disabled = false;
            saveRoomButton.textContent = 'Hubungkan Room ke Denah';
        }
    });

    roomInfoSaveButton?.addEventListener('click', async () => {
        const roomId = Number(roomInfoPanel?.dataset?.roomId || 0);
        if (!roomId) return;
        const name = String(roomInfoName?.value || '').trim();
        if (!name) {
            status.textContent = 'Nama Room wajib diisi.';
            roomInfoName?.focus();
            return;
        }
        roomInfoSaveButton.disabled = true;
        roomInfoSaveButton.textContent = 'Menyimpan...';
        try {
            const result = await sendJson(`${digitalRoomsUrl}/${roomId}`, 'PUT', {
                name,
                code: roomInfoCode?.value || null,
                floor: roomInfoFloor?.value || 'Lantai 1',
                function: roomInfoFunction?.value || null,
                capacity: roomInfoCapacity?.value || null,
                description: roomInfoDescription?.value || null,
                custom_fields: window.serializeRoomCustomFieldsWidget?.(roomInfoCustomFields) || '{}',
                facilities_text: roomInfoFacilities?.value || '',
                requires_door: Boolean(roomInfoRequiresDoor?.checked),
            });
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', result.message || `Informasi ${name} berhasil diperbarui.`);
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Gagal memperbarui informasi Room.';
            roomInfoSaveButton.disabled = false;
            roomInfoSaveButton.textContent = '💾 Simpan Perubahan';
        }
    });

    roomInfoDeleteButton?.addEventListener('click', async () => {
        const roomId = Number(roomInfoPanel?.dataset?.roomId || 0);
        if (!roomId) return;
        const roomName = String(roomInfoName?.value || 'Room ini').trim();
        if (!window.confirm(`Hapus ${roomName}? Wall, pintu, Opening, dan fasilitas/desain yang terikat pada Room ini juga akan dihapus.`)) return;
        roomInfoDeleteButton.disabled = true;
        roomInfoDeleteButton.textContent = 'Menghapus...';
        try {
            const result = await sendJson(`${digitalRoomsUrl}/${roomId}`, 'DELETE', {});
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-notice', result.message || `${roomName} berhasil dihapus.`);
            writeEditorStorage('sessionStorage', 'digitalmap-room-sync-scroll', String(window.scrollY));
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Gagal menghapus Room.';
            roomInfoDeleteButton.disabled = false;
            roomInfoDeleteButton.textContent = 'Hapus Room';
        }
    });



    /*
    |--------------------------------------------------------------------------
    | Multi-room selection and group movement
    |--------------------------------------------------------------------------
    */

    function isEditableRoomGroup(group) {
        return Boolean(group && (group.classList.contains('legacy-room') || group.classList.contains('saved-digital-room')));
    }

    function resolveSelectedRoomGroup(item) {
        if (!item) return null;
        const liveGroup = item.element;
        if (liveGroup?.isConnected && isEditableRoomGroup(liveGroup)) return liveGroup;
        const id = Number(item.id);
        if (!Number.isInteger(id) || id < 1) return null;
        if (item.type === 'room') {
            return svg.querySelector(`.legacy-room[data-bulk-id="${id}"]`);
        }
        if (item.type === 'map_element' && item.elementType === 'room') {
            return svg.querySelector(`.saved-digital-room[data-bulk-id="${id}"]`);
        }
        return null;
    }

    function getSelectedRoomGroups() {
        const entries = Array.from(bulkMapSelection.values())
            .filter(item => item.type === 'room' || (item.type === 'map_element' && item.elementType === 'room'));
        const groups = entries.map(resolveSelectedRoomGroup).filter(isEditableRoomGroup);
        const unique = new Map();
        groups.forEach(group => {
            const roomId = Number(group.dataset.roomId || (group.classList.contains('legacy-room') ? group.dataset.bulkId : 0));
            if (!Number.isInteger(roomId) || roomId < 1) return;
            const key = `room:${roomId}`;
            // Jika Room tampil dari dua sumber, prioritaskan elemen digital tersimpan.
            const current = unique.get(key);
            if (!current || group.classList.contains('saved-digital-room')) unique.set(key, group);
        });
        return Array.from(unique.values());
    }

    // Koridor dan Tangga adalah MapElement yang berdiri sendiri, bukan bagian
    // dari geometri Room. Keduanya harus ikut dalam satu drag bila ikut dipilih.
    function getSelectedMovableMapElementGroups() {
        const unique = new Map();
        Array.from(bulkMapSelection.values()).forEach(item => {
            const id = Number(item?.id);
            if (!Number.isInteger(id) || id < 1) return;

            let element = item.element?.isConnected ? item.element : null;
            if (!element) {
                element = svg.querySelector(`.bulk-map-selectable[data-bulk-type="map_element"][data-bulk-id="${id}"]`);
            }
            if (!element?.isConnected) return;

            // Baca jenis dari node hidup terlebih dahulu. Data pilihan yang
            // disimpan pada saat marquee bisa saja berasal dari elemen yang
            // belum memiliki dataset lengkap saat pertama kali dipilih.
            const elementType = String(
                element.dataset.elementType
                || item.elementType
                || element.dataset.template
                || (element.classList.contains('saved-digital-stairs') ? 'stairs' : '')
                || (element.classList.contains('saved-digital-corridor') ? 'corridor' : '')
            ).toLowerCase();
            if (!['corridor', 'stairs'].includes(elementType)) return;

            // Pastikan serializer geometri dan renderer mengenali tipe yang sama.
            element.dataset.elementType = elementType;
            unique.set(id, element);
        });
        return Array.from(unique.values());
    }

    function getSelectedGroupMoveTargets() {
        return { rooms: getSelectedRoomGroups(), mapElements: getSelectedMovableMapElementGroups() };
    }

    // Desain fasilitas yang mempunyai room_id adalah bagian dari Room, bukan
    // objek drag mandiri. Klik/seret artwork memulai interaksi Room pemiliknya
    // sehingga Wall, Door, Opening, dan semua fasilitas terikat ikut bergerak.
    function beginBoundFacilityRoomDrag(event, facilityGroup) {
        const roomId = String(facilityGroup?.dataset?.roomId || '');
        if (!roomId) return false;

        const owner = svg.querySelector(`.saved-digital-room[data-room-id="${roomId}"]`)
            || svg.querySelector(`.legacy-room[data-room-id="${roomId}"]`);
        if (!owner) {
            // Jangan pernah mengubah artwork terikat menjadi drag bebas.
            // Jika Room induk tidak ditemukan, hentikan gerakan dan beri alasan.
            event.preventDefault();
            event.stopPropagation();
            status.textContent = `Desain ini terikat ke Room #${roomId}, tetapi geometri Room pemilik belum tersedia. Desain tidak dipindahkan sendiri.`;
            return true;
        }

        if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
            event.preventDefault();
            event.stopPropagation();
            status.textContent = 'Tunggu penyimpanan Room sebelumnya selesai sebelum memulai perpindahan baru.';
            return true;
        }

        const additive = event.ctrlKey || event.metaKey || event.shiftKey;
        if (additive) {
            event.preventDefault();
            event.stopPropagation();
            selectBulkMapElement(owner, true, event);
            return true;
        }

        const selectionKey = bulkMapKey(owner.dataset.bulkType, owner.dataset.bulkId);
        const selectedTargets = getSelectedGroupMoveTargets();
        const isGroupSelection = bulkMapSelection.has(selectionKey)
            && (selectedTargets.rooms.length + selectedTargets.mapElements.length) > 1;
        if (isGroupSelection) {
            event.preventDefault();
            event.stopPropagation();
            selectDigitalRoom(owner, true);
            refreshBulkMapSelection(event, owner);
            beginMultiRoomDrag(event, selectedTargets.rooms, selectedTargets.mapElements);
            return true;
        }

        const rect = owner.querySelector(':scope > .digital-room-base-rect') || owner.querySelector(':scope > rect');
        const point = rawSvgPoint(event) || getSvgPoint(event);
        if (!rect || !point) {
            event.preventDefault();
            event.stopPropagation();
            status.textContent = 'Room pemilik desain tidak mempunyai geometri yang bisa dipindahkan.';
            return true;
        }

        selectBulkMapElement(owner, false, event);
        selectDigitalRoom(owner);
        const attachedWalls = captureAttachedRoomWallSnapshots(owner);
        const attachedSummary = attachedRoomVisualSummary(attachedWalls);
        interaction = {
            pointerId: event.pointerId,
            type: 'move',
            group: owner,
            startPointerX: point.x,
            startPointerY: point.y,
            startX: Number(rect.getAttribute('x')),
            startY: Number(rect.getAttribute('y')),
            startWidth: Number(rect.getAttribute('width')),
            startHeight: Number(rect.getAttribute('height')),
            attachedWalls,
        };

        roomGeometryMutationBusy = true;
        refreshRoomGeometryHistoryButtons();
        status.textContent = `${owner.dataset.roomName || owner.dataset.elementName || 'Room'} dipilih melalui desain — ${attachedSummary.wall} Wall, ${attachedSummary.area} area, ${attachedSummary.facility} desain/fasilitas, ${attachedSummary.door} pintu, dan ${attachedSummary.opening} Opening mengikuti saat digeser.`;
        try { owner.setPointerCapture(event.pointerId); } catch (_) {}
        event.preventDefault();
        event.stopPropagation();
        return true;
    }

    function roomGeometrySnapshot(group) {
        const rect = group?.querySelector(':scope > .digital-room-base-rect') || group?.querySelector(':scope > rect');
        if (!rect) return null;
        const before = {
            x: Number(rect.getAttribute('x')),
            y: Number(rect.getAttribute('y')),
            width: Number(rect.getAttribute('width')),
            height: Number(rect.getAttribute('height')),
        };
        if (!Object.values(before).every(Number.isFinite)) return null;
        const isLegacy = group.classList.contains('legacy-room');
        const attachedWalls = captureAttachedRoomWallSnapshots(group);
        return {
            group,
            isLegacy,
            roomId: Number(group.dataset.roomId || 0),
            elementId: Number(group.dataset.elementId || group.dataset.bulkId || 0),
            before,
            current: { ...before },
            attachedWalls,
            historyState: {
                group,
                startX: before.x,
                startY: before.y,
                startWidth: before.width,
                startHeight: before.height,
                attachedWalls,
            },
        };
    }

    function mapElementGeometrySnapshot(element) {
        const before = readMapElementGeometry(element);
        const elementId = Number(element?.dataset?.elementId || element?.dataset?.bulkId || 0);
        const elementType = String(element?.dataset?.elementType
            || (element?.classList?.contains('saved-digital-stairs') ? 'stairs' : '')
            || (element?.classList?.contains('saved-digital-corridor') ? 'corridor' : '')
            || element?.dataset?.template || '').toLowerCase();
        if (!before || !Number.isInteger(elementId) || elementId < 1 || !['corridor', 'stairs'].includes(elementType)) return null;
        element.dataset.elementType = elementType;
        return {
            element,
            elementId,
            elementType,
            before: JSON.parse(JSON.stringify(before)),
            current: JSON.parse(JSON.stringify(before)),
        };
    }

    function mapElementGeometryBounds(geometry) {
        if (Array.isArray(geometry?.points) && geometry.points.length) {
            const xs = geometry.points.map(point => Number(point[0])).filter(Number.isFinite);
            const ys = geometry.points.map(point => Number(point[1])).filter(Number.isFinite);
            if (!xs.length || !ys.length) return null;
            return { left: Math.min(...xs), top: Math.min(...ys), right: Math.max(...xs), bottom: Math.max(...ys) };
        }
        const x = Number(geometry?.x), y = Number(geometry?.y);
        const width = Math.max(0, Number(geometry?.width || 0));
        const height = Math.max(0, Number(geometry?.height || 0));
        if (![x, y, width, height].every(Number.isFinite)) return null;
        const angle = Number(geometry?.rotation || 0) * Math.PI / 180;
        const rotatedWidth = Math.abs(width * Math.cos(angle)) + Math.abs(height * Math.sin(angle));
        const rotatedHeight = Math.abs(width * Math.sin(angle)) + Math.abs(height * Math.cos(angle));
        const centerX = x + width / 2;
        const centerY = y + height / 2;
        return {
            left: centerX - rotatedWidth / 2,
            top: centerY - rotatedHeight / 2,
            right: centerX + rotatedWidth / 2,
            bottom: centerY + rotatedHeight / 2,
        };
    }

    function shiftMapElementGeometry(geometry, dx, dy) {
        if (Array.isArray(geometry?.points)) {
            return { ...geometry, points: geometry.points.map(([x, y]) => [Number((Number(x) + dx).toFixed(4)), Number((Number(y) + dy).toFixed(4))]) };
        }
        return {
            ...geometry,
            x: Number((Number(geometry.x) + dx).toFixed(4)),
            y: Number((Number(geometry.y) + dy).toFixed(4)),
        };
    }

    function beginMultiRoomDrag(event, groups, mapElementGroups = []) {
        const point = rawSvgPoint(event) || getSvgPoint(event);
        const rooms = (groups || []).map(roomGeometrySnapshot).filter(room => room && Number(room.roomId) > 0);
        const mapElements = (mapElementGroups || []).map(mapElementGeometrySnapshot).filter(Boolean);
        const totalTargets = rooms.length + mapElements.length;
        if (!point || totalTargets < 2) {
            status.textContent = `Perpindahan grup dibatalkan: hanya ${totalTargets} objek yang siap dipindahkan. Pilih sedikitnya dua Room, Koridor, atau Tangga.`;
            return false;
        }

        // Hindari satu Wall/fasilitas/door ikut ditransformasikan dua kali jika
        // data relasi lama mempunyai room_id yang sama pada lebih dari satu Room.
        const seenNodes = new Set();
        const seenDoors = new Set();
        rooms.forEach(room => {
            const snapshot = room.attachedWalls;
            snapshot.nodes = (snapshot.nodes || []).filter(item => {
                if (seenNodes.has(item.node)) return false;
                seenNodes.add(item.node);
                return true;
            });
            snapshot.doors = (snapshot.doors || []).filter(item => {
                if (seenDoors.has(item.node)) return false;
                seenDoors.add(item.node);
                return true;
            });
        });

        const movementBounds = [
            ...rooms.map(room => ({
                left: room.before.x,
                top: room.before.y,
                right: room.before.x + room.before.width,
                bottom: room.before.y + room.before.height,
            })),
            ...mapElements.map(item => mapElementGeometryBounds(item.before)).filter(Boolean),
        ];
        if (!movementBounds.length) return false;
        const captureTarget = svg;
        multiRoomInteraction = {
            pointerId: event.pointerId,
            captureTarget,
            startPointerX: point.x,
            startPointerY: point.y,
            rooms,
            mapElements,
            movementBounds,
            deltaX: 0,
            deltaY: 0,
            moved: false,
            workspaceExpanded: false,
            blockedByBounds: false,
        };
        roomGeometryMutationBusy = true;
        refreshRoomGeometryHistoryButtons();
        try { captureTarget.setPointerCapture(event.pointerId); } catch (_) {}
        status.textContent = `${totalTargets} objek terpilih (${rooms.length} Room, ${mapElements.length} Koridor/Tangga). Geser salah satunya untuk memindahkan semuanya.`;
        event.preventDefault();
        event.stopPropagation();
        return true;
    }

    function previewMultiRoomDrag(event, pointerId = null) {
        const state = multiRoomInteraction;
        if (!state || !event || (pointerId !== null && pointerId !== state.pointerId)) return;
        const point = rawSvgPoint(event) || getSvgPoint(event);
        if (!point) return;
        let dx = point.x - state.startPointerX;
        let dy = point.y - state.startPointerY;
        if (snapToggle?.checked) {
            dx = Math.round(dx / 25) * 25;
            dy = Math.round(dy / 25) * 25;
        }

        const minDx = Math.max(...state.movementBounds.map(bounds => -bounds.left));
        const minDy = Math.max(...state.movementBounds.map(bounds => -bounds.top));
        const maxRightAtOrigin = Math.max(...state.movementBounds.map(bounds => bounds.right));
        const maxBottomAtOrigin = Math.max(...state.movementBounds.map(bounds => bounds.bottom));
        const maxDx = Math.max(minDx, CANVAS_WIDTH_MAX - maxRightAtOrigin);
        const maxDy = Math.max(minDy, CANVAS_HEIGHT_MAX - maxBottomAtOrigin);
        const requestedDx = dx, requestedDy = dy;
        dx = Math.max(minDx, Math.min(maxDx, dx));
        dy = Math.max(minDy, Math.min(maxDy, dy));
        state.blockedByBounds = Math.abs(dx - requestedDx) > 1 || Math.abs(dy - requestedDy) > 1;

        const requiredWidth = Math.max(...state.movementBounds.map(bounds => bounds.right + dx));
        const requiredHeight = Math.max(...state.movementBounds.map(bounds => bounds.bottom + dy));
        if (requiredWidth > digitalCanvasWorkspaceWidth || requiredHeight > digitalCanvasWorkspaceHeight) {
            if (!growDigitalWorkspaceForGroupDrag(requiredWidth, requiredHeight)) {
                state.blockedByBounds = true;
                status.textContent = 'Pilihan menyentuh batas maksimum bidang denah (4000 × 3000 px). Kurangi jarak geser atau pilih sebagian objek.';
                return;
            }
            state.workspaceExpanded = true;
            // Perubahan aspect/ukuran SVG setelah canvas tumbuh mengubah CTM.
            // Geser titik awal ke posisi ekuivalen saat ini agar drag berikutnya
            // tetap halus dan tidak melompat ketika pointer bergerak lagi.
            const rebasedPoint = rawSvgPoint(event) || getSvgPoint(event);
            if (rebasedPoint) {
                state.startPointerX = rebasedPoint.x - dx;
                state.startPointerY = rebasedPoint.y - dy;
            }
        }
        state.deltaX = dx;
        state.deltaY = dy;
        state.moved = Math.abs(dx) > 0.15 || Math.abs(dy) > 0.15;

        state.rooms.forEach(room => {
            const next = {
                x: room.before.x + dx,
                y: room.before.y + dy,
                width: room.before.width,
                height: room.before.height,
            };
            room.current = next;
            updateDigitalRoomVisual(room.group, next.x, next.y, next.width, next.height);
            transformAttachedRoomWallSnapshots(room.historyState, next);
        });
        state.mapElements.forEach(item => {
            const next = shiftMapElementGeometry(item.before, dx, dy);
            item.current = next;
            paintMapElementGeometry(item.element, next);
        });
        scheduleBulkSelectionIndicators();
        if (state.moved) status.textContent = `Memindahkan ${state.rooms.length} Room dan ${state.mapElements.length} Koridor/Tangga sekaligus… lepaskan untuk menyimpan.`;
    }

    async function finishMultiRoomDrag(event) {
        const state = multiRoomInteraction;
        if (!state || event.pointerId !== state.pointerId) return;
        if (Number.isFinite(event.clientX) && Number.isFinite(event.clientY)) {
            setDigitalMarqueeClickGuard(event.clientX, event.clientY);
        }
        multiRoomInteraction = null;
        try { (state.captureTarget || svg).releasePointerCapture(event.pointerId); } catch (_) {}
        if (!state.moved) {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            if (state.blockedByBounds) status.textContent = 'Objek terpilih menyentuh batas kanvas. Geser menjauhi batas atau pilih sebagian objek.';
            return;
        }

        const historyRooms = state.rooms.map(room => ({
            kind: room.isLegacy ? 'legacy-room-geometry' : 'room-geometry',
            ...(room.isLegacy ? { roomId: room.roomId } : { elementId: String(room.elementId) }),
            before: room.before,
            after: { ...room.current },
        }));
        const historyElements = state.mapElements.map(item => ({
            elementId: item.elementId,
            elementType: item.elementType,
            before: item.before,
            after: item.current,
        }));
        const historyEntry = { kind: 'multi-room-geometry', rooms: historyRooms, elements: historyElements };
        const nextHistory = buildRoomGeometryHistorySnapshot(historyEntry);
        const persistHistory = editorHistoryStorageAvailable;
        const savedMapElements = [];
        const totalTargets = historyRooms.length + historyElements.length;
        status.textContent = `Menyimpan ${historyRooms.length} Room dan ${historyElements.length} Koridor/Tangga…`;
        try {
            if (state.workspaceExpanded) {
                const canvasSaved = await persistDigitalCanvasSize(digitalCanvasWorkspaceWidth, digitalCanvasWorkspaceHeight);
                if (canvasSaved !== true) throw new Error('Ruang kanvas tambahan gagal disimpan. Posisi objek tidak jadi dipindahkan.');
            }

            // MapElement Koridor/Tangga bukan geometri milik Room. Simpan
            // geometri masing-masing, lalu simpan satu snapshot riwayat bersama.
            for (const item of state.mapElements) {
                await saveMapElementGeometry(item.element, item.current, null);
                savedMapElements.push(item);
            }

            let result = null;
            if (state.rooms.length) {
                const payload = {
                    rooms: state.rooms.map(room => ({ id: room.roomId, ...room.current })),
                    editor_fast_save: true,
                    ...(persistHistory ? { editor_history: nextHistory } : {}),
                };
                result = await sendJson(digitalRoomsGeometryBulkUrl, 'PUT', payload);
                if (persistHistory && result.editor_history_saved !== true) {
                    throw new Error('Perpindahan grup dibatalkan karena riwayat Undo/Redo tidak berhasil disimpan.');
                }
                const finalById = new Map((result.rooms || []).map(room => [Number(room.id), room]));
                state.rooms.forEach(room => {
                    const finalRoom = finalById.get(Number(room.roomId));
                    const bounds = finalRoom
                        ? { x: Number(finalRoom.x), y: Number(finalRoom.y), width: Number(finalRoom.width), height: Number(finalRoom.height) }
                        : room.current;
                    syncRoomRepresentationGroups(
                        room.roomId,
                        bounds,
                        finalRoom?.floor || room.group.dataset.floor || 'Lantai 1',
                        room.historyState
                    );
                    if (finalRoom) {
                        applySyncedRoomElements(finalRoom.synced_elements || [], room.historyState, bounds);
                        applySyncedAiWallGeometry(finalRoom.synced_ai_walls || []);
                        broadcastRoomGeometrySaved(finalRoom);
                    }
                    updateRoomManagerPosition(room.roomId, bounds);
                });
            } else if (persistHistory) {
                const saved = await sendJson(digitalHistoryUrl, 'PUT', nextHistory);
                if (saved?.success === false || saved?.saved === false) throw new Error(saved.message || 'Riwayat Undo/Redo gagal disimpan.');
            }

            if (persistHistory) adoptRoomGeometryHistorySnapshot(nextHistory);
            else pushLocalRoomGeometryHistory(historyEntry);
            scheduleBulkSelectionIndicators();
            status.textContent = `${totalTargets} objek berhasil dipindahkan (${historyRooms.length} Room, ${historyElements.length} Koridor/Tangga). Undo/Redo ${persistHistory ? 'tersimpan' : 'tersedia selama tab ini terbuka'}.`;
        } catch (error) {
            // Bila sebagian MapElement sempat tersimpan sebelum Room/riwayat gagal,
            // pulihkan juga sisi servernya agar satu drag tidak meninggalkan objek terpisah.
            for (const item of [...savedMapElements].reverse()) {
                try { await saveMapElementGeometry(item.element, item.before, null); } catch (_) {}
            }
            state.rooms.forEach(room => {
                updateDigitalRoomVisual(room.group, room.before.x, room.before.y, room.before.width, room.before.height);
                transformAttachedRoomWallSnapshots(room.historyState, room.before);
            });
            state.mapElements.forEach(item => paintMapElementGeometry(item.element, item.before));
            scheduleBulkSelectionIndicators();
            status.textContent = error.message || 'Gagal menyimpan perpindahan beberapa objek.';
        } finally {
            scheduleBulkSelectionIndicators();
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Bind room interaction
    |--------------------------------------------------------------------------
    */

    function bindDigitalRoom(group) {
        group.style.pointerEvents = 'all';
        group.querySelectorAll(':scope > rect, :scope > .digital-room-base-rect').forEach(hitArea => {
            hitArea.style.pointerEvents = 'all';
            hitArea.setAttribute('pointer-events', 'all');
        });
        group.style.touchAction = 'none';
        group.style.cursor = 'move';
        group.addEventListener('pointerdown', event => {
            if (!openingEditorEnabled) return;
            // Selecting/dragging an existing Room must work even if the Room or
            // Wall creation tool was the last active tool. Drawing tools only
            // create new geometry on empty canvas, never over an existing Room.
            if (activeTool !== null) {
                activeTool = null;
                mapContainer?.classList.remove('is-tool-active');
                roomToolPanel?.classList.add('hidden');
                wallToolPanel?.classList.add('hidden');
                setActiveDigitalTool(selectToolButton);
            }
            if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
                event.preventDefault();
                event.stopPropagation();
                status.textContent = 'Tunggu penyimpanan Room sebelumnya selesai sebelum memulai perpindahan baru.';
                return;
            }
            const additive = event.ctrlKey || event.metaKey || event.shiftKey;
            if (additive) {
                event.preventDefault();
                event.stopPropagation();
                selectBulkMapElement(group, true, event);
                return;
            }

            const selectionKey = bulkMapKey(group.dataset.bulkType, group.dataset.bulkId);
            const selectedTargets = getSelectedGroupMoveTargets();
            const isGroupSelection = bulkMapSelection.has(selectionKey)
                && (selectedTargets.rooms.length + selectedTargets.mapElements.length) > 1;
            if (isGroupSelection && !event.target.closest('.resize-handle')) {
                event.preventDefault();
                event.stopPropagation();
                selectDigitalRoom(group, true);
                refreshBulkMapSelection(event, group);
                beginMultiRoomDrag(event, selectedTargets.rooms, selectedTargets.mapElements);
                return;
            }

            selectBulkMapElement(group, false, event);

            if (event.target?.closest?.('.resize-handle')) {
                const rect = group.querySelector(':scope > .digital-room-base-rect') || group.querySelector(':scope > rect');
                const point = rawSvgPoint(event) || getSvgPoint(event);
                if (!rect || !point) return;
                const attachedWalls = captureAttachedRoomWallSnapshots(group);
                const attachedCount = attachedRoomVisualCount(attachedWalls);
                const attachedSummary = attachedRoomVisualSummary(attachedWalls);

                interaction = {
                    pointerId: event.pointerId,
                    type: 'resize',
                    group: group,
                    startPointerX: point.x,
                    startPointerY: point.y,
                    startX: Number(rect.getAttribute('x')),
                    startY: Number(rect.getAttribute('y')),
                    startWidth: Number(rect.getAttribute('width')),
                    startHeight: Number(rect.getAttribute('height')),
                    attachedWalls
                };
                roomGeometryMutationBusy = true;
                refreshRoomGeometryHistoryButtons();
                status.textContent = attachedCount
                    ? `${group.dataset.roomName || group.dataset.elementName || 'Room'} — ${attachedSummary.wall} Wall, ${attachedSummary.area} area, ${attachedSummary.facility} desain/fasilitas, ${attachedSummary.door} pintu, dan ${attachedSummary.opening} Opening mengikuti ukuran secara langsung.`
                    : 'Belum ada elemen yang cocok dengan Room ini. Pengikatan geometri otomatis sudah diperiksa; elemen ambigu tidak dipaksa ikut.';

                try { svg.setPointerCapture(event.pointerId); } catch (_) {}
                event.preventDefault();
                event.stopPropagation();

                return;
            }

            selectDigitalRoom(group);

            const point = rawSvgPoint(event) || getSvgPoint(event);
            const rect = getDigitalRoomBaseRect(group);
            if (!point || !rect) return;
            const attachedWalls = captureAttachedRoomWallSnapshots(group);
            const attachedCount = attachedRoomVisualCount(attachedWalls);
            const attachedSummary = attachedRoomVisualSummary(attachedWalls);

            interaction = {
                pointerId: event.pointerId,
                type: 'move',
                group: group,
                startPointerX: point.x,
                startPointerY: point.y,
                startX: Number(rect.getAttribute('x')),
                startY: Number(rect.getAttribute('y')),
                startWidth: Number(rect.getAttribute('width')),
                startHeight: Number(rect.getAttribute('height')),
                attachedWalls
            };

            roomGeometryMutationBusy = true;
            refreshRoomGeometryHistoryButtons();
            status.textContent = attachedCount
                ? `${group.dataset.roomName || group.dataset.elementName || 'Room'} dipilih — ${attachedSummary.wall} Wall, ${attachedSummary.area} area, ${attachedSummary.facility} desain/fasilitas, ${attachedSummary.door} pintu, dan ${attachedSummary.opening} Opening akan mengikuti saat digeser.`
                : `${group.dataset.roomName || group.dataset.elementName || 'Room'} dipilih — belum ada elemen dengan pemilik unik. Wall/area yang ambigu sengaja tidak dipaksa ikut.`;
            try { svg.setPointerCapture(event.pointerId); } catch (_) {}
            event.preventDefault();
            event.stopPropagation();
        }, true);
    }


    /*
    |--------------------------------------------------------------------------
    | Move / resize
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pointermove', event => {
        if (multiRoomInteraction) {
            if (event.pointerId !== multiRoomInteraction.pointerId) return;
            previewMultiRoomDrag(event, event.pointerId);
            return;
        }
        if (!interaction || event.pointerId !== interaction.pointerId) {
            return;
        }

        const point = rawSvgPoint(event) || getSvgPoint(event);
        if (!point) return;
        const group = interaction.group;

        if (interaction.type === 'move') {
            let x = interaction.startX +
                (point.x - interaction.startPointerX);

            let y = interaction.startY +
                (point.y - interaction.startPointerY);

            if (snapToggle?.checked) {
                x = snapCoordinate(x);
                y = snapCoordinate(y);
            }
            x = Math.max(0, Math.min(x, digitalCanvasWorkspaceWidth - interaction.startWidth));
            y = Math.max(0, Math.min(y, digitalCanvasWorkspaceHeight - interaction.startHeight));

            updateDigitalRoomVisual(
                group,
                x,
                y,
                interaction.startWidth,
                interaction.startHeight
            );
            transformAttachedRoomWallSnapshots(interaction, {
                x, y, width: interaction.startWidth, height: interaction.startHeight
            });
        }

        if (interaction.type === 'resize') {
            let width = interaction.startWidth +
                (point.x - interaction.startPointerX);

            let height = interaction.startHeight +
                (point.y - interaction.startPointerY);

            width = Math.max(20, width);
            height = Math.max(20, height);

            width = Math.min(
                width,
                digitalCanvasWorkspaceWidth - interaction.startX
            );

            height = Math.min(
                height,
                digitalCanvasWorkspaceHeight - interaction.startY
            );

            updateDigitalRoomVisual(
                group,
                interaction.startX,
                interaction.startY,
                width,
                height
            );
            transformAttachedRoomWallSnapshots(interaction, {
                x: interaction.startX, y: interaction.startY, width, height
            });
        }
    }, true);


    /*
    |--------------------------------------------------------------------------
    | Finish move / resize
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pointerup', async event => {
        if (multiRoomInteraction) {
            await finishMultiRoomDrag(event);
            return;
        }
        if (!interaction || event.pointerId !== interaction.pointerId) {
            return;
        }

        const finishedInteraction = interaction;
        const group = finishedInteraction.group;
        // Klik pada Room memilihnya pada pointerdown. Karena Room memakai
        // pointer-capture di SVG, browser dapat meretarget event click ke SVG
        // root saat pointerup. Abaikan click sintetis ini agar pilihan tidak
        // langsung dibersihkan oleh handler background.
        if (Number.isFinite(event.clientX) && Number.isFinite(event.clientY)) {
            setDigitalMarqueeClickGuard(event.clientX, event.clientY);
        }
        const rect = getDigitalRoomBaseRect(group);
        if (!rect) {
            interaction = null;
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }

        const before = {
            x: finishedInteraction.startX,
            y: finishedInteraction.startY,
            width: finishedInteraction.startWidth,
            height: finishedInteraction.startHeight
        };
        const after = {
            x: Number(rect.getAttribute('x')),
            y: Number(rect.getAttribute('y')),
            width: Number(rect.getAttribute('width')),
            height: Number(rect.getAttribute('height'))
        };
        const changed = Object.keys(before).some(key => Math.abs(before[key] - after[key]) > 0.001);

        interaction = null;

        try {
            svg.releasePointerCapture(event.pointerId);
        } catch (error) {
            // Pointer capture mungkin sudah lepas.
        }

        try {
            if (changed) {
                const isLegacyRoom = group.classList.contains('legacy-room');
                const historyEntry = isLegacyRoom
                    ? { kind: 'legacy-room-geometry', roomId: Number(group.dataset.roomId), before, after }
                    : { kind: 'room-geometry', elementId: group.dataset.elementId, before, after };
                status.textContent = 'Menyimpan otomatis setelah Room dilepaskan...';
                const nextHistory = editorHistoryStorageAvailable ? buildRoomGeometryHistorySnapshot(historyEntry) : null;
                const saved = isLegacyRoom
                    ? await saveLegacyRoomGeometry(group, after.x, after.y, after.width, after.height, finishedInteraction, nextHistory)
                    : await saveDigitalRoomGeometry(group, after.x, after.y, after.width, after.height, finishedInteraction, nextHistory);
                if (saved) {
                    // Store the authoritative post-save geometry. This matters when
                    // the server normalizes Room bounds or syncs a legacy duplicate.
                    const savedRect = getDigitalRoomBaseRect(group);
                    if (savedRect) {
                        historyEntry.after = {
                            x: Number(savedRect.getAttribute('x')),
                            y: Number(savedRect.getAttribute('y')),
                            width: Number(savedRect.getAttribute('width')),
                            height: Number(savedRect.getAttribute('height')),
                        };
                    }
                    if (nextHistory) {
                        nextHistory.entries[nextHistory.index] = JSON.parse(JSON.stringify(historyEntry));
                        adoptRoomGeometryHistorySnapshot(nextHistory);
                    } else {
                        pushLocalRoomGeometryHistory(historyEntry);
                    }
                    status.textContent = `${group.dataset.roomName || group.dataset.elementName || 'Room'} tersimpan otomatis. Undo/Redo siap digunakan.`;
                } else {
                    updateDigitalRoomVisual(group, before.x, before.y, before.width, before.height);
                    transformAttachedRoomWallSnapshots(finishedInteraction, before);
                }
            }
        } finally {
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }, true);


    window.addEventListener('pointercancel', event => {
        if (multiRoomInteraction && event.pointerId === multiRoomInteraction.pointerId) {
            const state = multiRoomInteraction;
            multiRoomInteraction = null;
            state.rooms.forEach(room => {
                updateDigitalRoomVisual(room.group, room.before.x, room.before.y, room.before.width, room.before.height);
                transformAttachedRoomWallSnapshots(room.historyState, room.before);
            });
            (state.mapElements || []).forEach(item => paintMapElementGeometry(item.element, item.before));
            try { (state.captureTarget || svg).releasePointerCapture(event.pointerId); } catch (_) {}
            status.textContent = 'Pemindahan beberapa Room dibatalkan.';
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
            return;
        }
        if (interaction && event.pointerId === interaction.pointerId) {
            const state = interaction;
            interaction = null;
            updateDigitalRoomVisual(state.group, state.startX, state.startY, state.startWidth, state.startHeight);
            transformAttachedRoomWallSnapshots(state, {
                x: state.startX, y: state.startY, width: state.startWidth, height: state.startHeight,
            });
            try { svg.releasePointerCapture(event.pointerId); } catch (_) {}
            status.textContent = 'Pemindahan/resize Room dibatalkan.';
            roomGeometryMutationBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }, true);

    /*
    |--------------------------------------------------------------------------
    | Klik background
    |--------------------------------------------------------------------------
    */

    function clearMapFloatingActions() {
        clearAllDigitalSelections();
        clearDigitalSelection();
        setOpeningEditorSelection(null);
        status.textContent = 'Pilihan dibatalkan. Tidak ada objek yang dipilih.';
    }

    // Delegasi selection dipasang pada container yang stabil, bukan pada node
    // SVG. Dengan begitu klik tetap ditangani walau lapisan SVG digambar ulang,
    // dan status Editor OFF/ON tidak memerlukan reload untuk memasang listener.
    mapContainer?.addEventListener('pointerdown', event => {
        if (event.button !== 0) return;
        const currentSvg = mapContainer.querySelector('#digital-map');
        const selectable = event.target?.closest?.('#digital-map .bulk-map-selectable');
        if (!selectable || !currentSvg || !currentSvg.contains(selectable)) return;

        // Saat Editor ON, handler spesifik Room/Wall/Area mengurus drag dan
        // multi-select. Saat OFF, delegasi ini tetap memungkinkan klik/pilih
        // target desain tanpa bergantung pada listener per-elemen yang lama.
        if (openingEditorEnabled) return;
        const type = selectable.dataset.bulkType;
        const id = Number(selectable.dataset.bulkId);
        if (!type || !Number.isInteger(id) || id < 1) return;
        const additive = event.ctrlKey || event.metaKey || event.shiftKey;
        selectBulkMapElement(selectable, additive, event);
    }, true);

    svg.addEventListener('click', event => {
        if (activeTool !== null) return;
        // Selection is completed on pointerdown (delegated above); click only
        // clears state when the user clicked genuinely empty canvas space.
        const clickedObject = event.target.closest(
            '.bulk-map-selectable, .digital-designable-element, .legacy-room, .resize-handle, .gate-rotate-handle'
        );
        if (clickedObject) return;
        clearMapFloatingActions();
    });

    mapContainer?.addEventListener('click', event => {
        // Klik toolbar/zoom adalah aksi, bukan klik kosong pada denah.
        if (event.target.closest('.bulk-map-toolbar, #digital-design-actions, .digital-zoom-controls')) return;
        // Seluruh area lain yang bukan objek selectable dianggap kanvas kosong,
        // termasuk gambar latar, grid, pola, dan ruang kosong di sekitar SVG.
        const clickedObject = event.target.closest(
            '#digital-map .bulk-map-selectable, #digital-map .digital-designable-element, #digital-map .legacy-room, #digital-map .resize-handle, #digital-map .gate-rotate-handle'
        );
        if (!clickedObject) clearMapFloatingActions();
    });


    /*
    |--------------------------------------------------------------------------
    | Existing digital rooms
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.saved-digital-room').forEach(group => {
        const rect = getDigitalRoomBaseRect(group);
        // Use only the direct label, never text nested inside the room artwork.
        // Prefer data-full-label because textContent also includes the SVG title
        // and every tspan; passing textContent would duplicate the room name.
        const text = group.querySelector(':scope > text.digital-map-label') || group.querySelector(':scope > text');
        const fullLabel = text?.dataset.fullLabel || text?.querySelector(':scope > title')?.textContent || text?.textContent;
        fitRoomLabel(text, rect, fullLabel);
        bindDigitalRoom(group);
    });

    document.querySelectorAll('.legacy-room').forEach(group => {
        const rect = getDigitalRoomBaseRect(group);
        const text = group.querySelector(':scope > text.digital-map-label') || group.querySelector(':scope > text');
        const fullLabel = text?.dataset.fullLabel || text?.querySelector(':scope > title')?.textContent || text?.textContent;
        fitRoomLabel(text, rect, fullLabel);
        updateDigitalEditorFloorBadge(group);
    });

    document.querySelectorAll('.saved-digital-facility, .saved-digital-corridor, .saved-digital-stairs').forEach(group => {
        const rect = group.querySelector(':scope > rect, :scope > .digital-room-base-rect');
        // UP adalah simbol arah, bukan label nama yang harus di-fit ke bidang tangga.
        const text = group.classList.contains('saved-digital-stairs')
            ? null
            : group.querySelector(':scope > text.digital-map-label, :scope > text');
        if (rect && text) fitRoomLabel(text, rect, text.dataset.fullLabel || text.textContent);
    });

    // A final pass catches legacy and custom facility labels regardless of
    // their SVG nesting, keeping long names inside their own room rectangle.
    document.querySelectorAll('#digital-map .digital-map-label').forEach(text => {
        const group = text.closest('g');
        const rect = group?.querySelector(':scope > .digital-room-base-rect, :scope > rect');
        if (rect) fitRoomLabel(text, rect, text.dataset.fullLabel || text.textContent);
    });

    // Re-measure after the SVG has completed its first layout. This prevents
    // browser-dependent text metrics from leaving first-paint labels oversized.
    requestAnimationFrame(() => requestAnimationFrame(() => {
        document.querySelectorAll('#digital-map .digital-map-label').forEach(text => {
            const group = text.closest('g');
            const rect = group?.querySelector(':scope > .digital-room-base-rect, :scope > rect');
            if (rect) fitRoomLabel(text, rect, text.dataset.fullLabel || text.textContent);
        });
    }));

    applyFloorAndLayerFilters();
    refreshDigitalRoomFloorBadges();
    scheduleBulkSelectionIndicators();
    window.addEventListener('resize', scheduleBulkSelectionIndicators, { passive: true });
    scheduleBulkSelectionIndicators();

    document.querySelectorAll('.saved-digital-facility.digital-designable-element').forEach(group => {
        group.addEventListener('pointerdown', event => {
            if (!openingEditorEnabled || activeTool !== null) return;
            if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
                event.preventDefault();
                event.stopPropagation();
                status.textContent = 'Penyimpanan perubahan sebelumnya masih berlangsung.';
                return;
            }
            // Jika fasilitas terikat ke Room, artwork tidak boleh terlepas
            // atau bergerak sendiri saat Editor ON. Drag dari artwork dialihkan
            // ke Room induk; fasilitas lepas tetap bisa diedit mandiri.
            if (beginBoundFacilityRoomDrag(event, group)) return;

            event.preventDefault();
            event.stopPropagation();
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                selectBulkMapElement(group, true, event);
                return;
            }
            selectBulkMapElement(group, false, event);
            selectDigitalRoom(group);
            beginMapElementDrag(event, group);
        });
    });


    /*
    |--------------------------------------------------------------------------
    | Legacy rooms
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.legacy-room').forEach(room => {
        // Pastikan hit-area transparan tetap menerima pointer di semua browser SVG.
        const legacyHitArea = room.querySelector(':scope > rect');
        room.style.pointerEvents = 'all';
        if (legacyHitArea) {
            legacyHitArea.setAttribute('pointer-events', 'all');
            legacyHitArea.style.pointerEvents = 'all';
        }
        room.addEventListener('pointerdown', event => {
            if (!openingEditorEnabled) return;
            if (activeTool !== null) {
                activeTool = null;
                mapContainer?.classList.remove('is-tool-active');
                roomToolPanel?.classList.add('hidden');
                wallToolPanel?.classList.add('hidden');
                setActiveDigitalTool(selectToolButton);
            }
            if (roomGeometryMutationBusy || roomGeometryHistoryBusy || historyPersistBusy > 0) {
                event.preventDefault();
                event.stopPropagation();
                status.textContent = 'Tunggu penyimpanan Room sebelumnya selesai sebelum memulai perpindahan baru.';
                return;
            }
            const rect = room.querySelector(':scope > rect');
            if (!rect) return;
            event.preventDefault();
            event.stopPropagation();
            const additive = event.ctrlKey || event.metaKey || event.shiftKey;
            if (additive) {
                selectBulkMapElement(room, true, event);
                return;
            }

            const selectionKey = bulkMapKey(room.dataset.bulkType, room.dataset.bulkId);
            const selectedTargets = getSelectedGroupMoveTargets();
            const isGroupSelection = bulkMapSelection.has(selectionKey)
                && (selectedTargets.rooms.length + selectedTargets.mapElements.length) > 1;
            if (isGroupSelection && !event.target.closest('.resize-handle')) {
                selectDigitalRoom(room, true);
                refreshBulkMapSelection(event, room);
                beginMultiRoomDrag(event, selectedTargets.rooms, selectedTargets.mapElements);
                return;
            }

            selectBulkMapElement(room, false, event);
            selectDigitalRoom(room);
            const point = rawSvgPoint(event) || getSvgPoint(event);
            if (!point) return;
            const attachedWalls = captureAttachedRoomWallSnapshots(room);
            const attachedCount = attachedRoomVisualCount(attachedWalls);
            const attachedSummary = attachedRoomVisualSummary(attachedWalls);
            interaction = {
                pointerId: event.pointerId,
                type: event.target?.closest?.('.resize-handle') ? 'resize' : 'move',
                group: room,
                legacyRoom: true,
                startPointerX: point.x,
                startPointerY: point.y,
                startX: Number(rect.getAttribute('x')),
                startY: Number(rect.getAttribute('y')),
                startWidth: Number(rect.getAttribute('width')),
                startHeight: Number(rect.getAttribute('height')),
                attachedWalls,
            };
            roomGeometryMutationBusy = true;
            refreshRoomGeometryHistoryButtons();
            status.textContent = attachedCount
                ? `${room.dataset.roomName || 'Room'} dipilih — drag untuk memindahkan, handle biru untuk resize. ${attachedSummary.wall} Wall, ${attachedSummary.area} area, ${attachedSummary.facility} fasilitas, ${attachedSummary.door} pintu, dan ${attachedSummary.opening} Opening ikut disesuaikan.`
                : `${room.dataset.roomName || 'Room'} dipilih — drag untuk memindahkan atau gunakan handle biru untuk resize.`;
            try { svg.setPointerCapture(event.pointerId); } catch (_) {}
            event.stopPropagation();
        }, true);
    });


    // Desain manual ruangan/fasilitas disimpan pada metadata MapElement.
    // Satu ikon palet mengikuti objek terakhir yang dipilih; Ctrl + klik menambah target.
    const designTrigger = document.getElementById('digital-design-trigger');
    const quickRotateLeft = document.getElementById('digital-design-rotate-left');
    const quickRotateRight = document.getElementById('digital-design-rotate-right');
    const designLabelToggle = document.getElementById('digital-design-label-toggle');
    const designClose = document.getElementById('digital-design-close');
    const designStatus = document.getElementById('digital-design-status');
    const designSubtitle = document.getElementById('digital-design-subtitle');
    const designSearch = document.getElementById('digital-design-search');

    const designUploadInput = document.getElementById('digital-design-upload');
    const designUploadStatus = document.getElementById('digital-design-upload-status');
    const doorDesignUploadInput = document.getElementById('digital-door-design-upload');
    const doorDesignUploadStatus = document.getElementById('digital-door-design-upload-status');
    const designUploadUrl = @json(route('admin.maps.digital.designs.store', $map));
    const designBatchUrl = @json(route('admin.maps.digital.designs.apply', $map));
    const digitalMapId = Number(@json($map->id));
    // Setiap tab editor memiliki identitas sendiri. BroadcastChannel mengirim
    // pesan ke semua objek channel bernama sama, termasuk channel lain di tab
    // yang sama; pesan dari instance ini harus diabaikan agar tidak diproses
    // ulang sebagai perubahan eksternal.
    const roomSyncSourceId = window.crypto?.randomUUID?.()
        || `digital-map-${Date.now()}-${Math.random().toString(36).slice(2)}`;
    let roomSyncSequence = 0;
    const processedRoomSyncIds = new Set();
    function broadcastRoomGeometrySaved(room) {
        if (!room || !room.id) return;
        const message = {
            type: 'room-geometry-saved',
            sourceEditorId: roomSyncSourceId,
            syncId: `${roomSyncSourceId}:${++roomSyncSequence}`,
            mapId: digitalMapId,
            roomId: Number(room.id),
            room: room.room || null,
            roomElement: room.room_element || null,
            syncedElements: Array.isArray(room.synced_elements) ? room.synced_elements : [],
            syncedAiWalls: Array.isArray(room.synced_ai_walls) ? room.synced_ai_walls : [],
        };
        try {
            if ('BroadcastChannel' in window) {
                const channel = new BroadcastChannel('dsm-map-room-sync');
                channel.postMessage(message);
                channel.close();
            }
            writeEditorStorage('localStorage', 'dsm-map-room-sync-event', JSON.stringify(message));
            removeEditorStorage('localStorage', 'dsm-map-room-sync-event');
        } catch (error) {
            console.warn('Pemberitahuan perubahan Room ke tab lain tidak tersedia.', error);
        }
    }
    function receiveExternalRoomGeometry(message) {
        if (!message || message.type !== 'room-geometry-saved') return;
        if (message.sourceEditorId && message.sourceEditorId === roomSyncSourceId) return;
        if (Number(message.mapId) !== digitalMapId) {
            if (status) status.textContent = `Ada perubahan dari Map #${message.mapId}, tetapi editor ini membuka Map #${digitalMapId}. Buka Map yang sama agar Wall ikut diperbarui.`;
            return;
        }
        const syncId = String(message.syncId || '');
        if (syncId && processedRoomSyncIds.has(syncId)) return;
        if (syncId) {
            processedRoomSyncIds.add(syncId);
            if (processedRoomSyncIds.size > 40) processedRoomSyncIds.delete(processedRoomSyncIds.values().next().value);
        }
        applyExternalRoomGeometry(message);
    }
    if ('BroadcastChannel' in window) {
        const roomSyncChannel = new BroadcastChannel('dsm-map-room-sync');
        roomSyncChannel.addEventListener('message', event => receiveExternalRoomGeometry(event.data || {}));
    }
    window.addEventListener('storage', event => {
        if (event.key !== 'dsm-map-room-sync-event' || !event.newValue) return;
        try { receiveExternalRoomGeometry(JSON.parse(event.newValue)); }
        catch (error) { console.warn('Pesan sinkronisasi Room tidak valid.', error); }
    });
    const doorDesignUploadUrl = @json(route('admin.maps.digital.door-designs.store', $map));
    const designManagementUrl = @json(url('/admin/maps/' . $map->id . '/digital/designs'));
    const labelVisibilityUrl = @json(url('/admin/maps/' . $map->id . '/digital/labels'));

    function designTargetKind(element) {
        if (!element) return null;
        if (element.classList.contains('map-door-symbol')) {
            const sourceType = String(element.dataset.bulkType || '').toLowerCase();
            return ['door', 'opening'].includes(sourceType) ? 'door' : null;
        }
        if (element.classList.contains('legacy-room') ||
            element.classList.contains('saved-digital-room') ||
            element.classList.contains('saved-digital-facility') ||
            element.classList.contains('digital-designable-element')) return 'room';
        return null;
    }

    function designTargetKey(element) {
        if (element.classList.contains('map-door-symbol')) {
            const kind = element.dataset.bulkType || 'door';
            const id = Number(element.dataset.recordId || element.dataset.bulkId);
            return Number.isInteger(id) && id > 0 ? `${kind}:${id}` : null;
        }
        if (element.dataset.elementId) return `map_element:${element.dataset.elementId}`;
        if (element.dataset.roomId) return `legacy_room:${element.dataset.roomId}`;
        return null;
    }

    function getDesignTargetEntries(kind = null) {
        // Map adalah sumber kebenaran seleksi. Kelas CSS hanya indikator visual
        // dan tidak boleh menambahkan target sendiri: kelas lama pada SVG
        // representasi ganda/tersembunyi pernah membuat UI menunjukkan 5 objek
        // tetapi request mengirim puluhan target.
        const selected = [];
        const seen = new Set();
        designTargetSelection.forEach(item => {
            const element = item?.element;
            if (!element?.isConnected || (kind && item.kind !== kind)) return;
            const key = designTargetKey(element);
            if (!key || seen.has(key)) return;
            seen.add(key);
            selected.push({ element, kind: item.kind });
        });
        return selected;
    }

    function getDesignTargets(kind = null) {
        return getDesignTargetEntries(kind).map(item => item.element);
    }

    function getDesignModalTargetEntries(kind = null) {
        const source = Array.isArray(designModalTargetSnapshot)
            ? designModalTargetSnapshot
            : getDesignTargetEntries();
        const seen = new Set();
        return source.filter(item => {
            if (!item?.element?.isConnected || (kind && item.kind !== kind)) return false;
            const key = designTargetKey(item.element);
            if (!key || seen.has(key)) return false;
            seen.add(key);
            return true;
        });
    }

    function getDesignTargetName(element, kind = 'room', index = 0) {
        const title = element?.querySelector('title')?.textContent?.trim() || '';
        const explicit = element?.dataset.roomName || element?.dataset.elementName || '';
        const roomId = element?.dataset.roomId;
        const recordId = element?.dataset.recordId || element?.dataset.bulkId;
        if (explicit) return explicit;
        if (title) return title;
        if (roomId) return `Room #${roomId}`;
        if (recordId) return `${kind === 'door' ? 'Pintu' : 'Ruangan'} #${recordId}`;
        return `${kind === 'door' ? 'Pintu' : 'Ruangan'} ${index + 1}`;
    }

    function refreshDesignTargetClasses() {
        // Desain target cukup memakai outline/highlight. Penomoran tunggal
        // dikelola renderBulkSelectionIndicators() dan hanya ditempel pada Room,
        // sehingga tidak ada dua badge yang bertumpuk atau angka pada fasilitas.
        document.querySelectorAll('.design-target-selected').forEach(element => {
            element.classList.remove('design-target-selected');
            element.querySelectorAll(':scope > .design-selection-index').forEach(badge => badge.remove());
        });

        Array.from(designTargetSelection.values())
            .filter(item => item?.element?.isConnected)
            .forEach(({ element }) => element.classList.add('design-target-selected'));
    }

    function updateDesignSelectionStatus() {
        const entries = getDesignTargetEntries();
        const roomCount = entries.filter(item => item.kind === 'room').length;
        const doorCount = entries.filter(item => item.kind === 'door').length;
        const total = entries.length;
        if (!total) return;
        const names = entries.map((item, index) => `${index + 1}. ${getDesignTargetName(item.element, item.kind, index)}`);
        status.textContent = `${total} objek dipilih (${roomCount} ruangan/fasilitas, ${doorCount} pintu/gerbang): ${names.join(' · ')}. Outline oranye menandai objek terpilih; angka oranye hanya menomori Room pada seleksi kotak. Ctrl/Shift + klik untuk menambah atau membatalkan pilihan.`;
    }

    function setDesignTargetSelection(element, additive = false) {
        const kind = designTargetKind(element);
        if (!additive) designTargetSelection.clear();
        if (kind) {
            const key = designTargetKey(element);
            if (!key) {
                status.textContent = 'Objek ini tidak memiliki ID database, jadi tidak bisa dimasukkan ke pilihan desain.';
            } else if (additive && designTargetSelection.has(key)) {
                designTargetSelection.delete(key);
            } else {
                designTargetSelection.set(key, { element, kind });
            }
        }
        const remainingTargets = Array.from(designTargetSelection.values());
        designLastAnchor = remainingTargets.length
            ? remainingTargets[remainingTargets.length - 1].element
            : null;
        refreshDesignTargetClasses();
        const totalCount = getDesignTargetEntries().length;
        if (totalCount > 0) updateDesignSelectionStatus();
        else if (kind) status.textContent = 'Pilihan desain dibatalkan.';
        if (totalCount > 0 && activeTool === null) {
            positionDesignTrigger(designLastAnchor || element);
        } else {
            hideDesignTrigger();
        }
    }

    function positionDesignTrigger(group) {
        if (openingEditorEnabled) { hideDesignTrigger(); return; }
        if (!designActions || !group || activeTool !== null || !mapContainer) return;

        const containerRect = mapContainer.getBoundingClientRect();
        const targetRect = group.getBoundingClientRect();
        const toolbarWidth = designActions.offsetWidth || 166;
        const toolbarHeight = designActions.offsetHeight || 46;
        const margin = 12;
        const gap = 22;
        const scrollLeft = mapContainer.scrollLeft;
        const scrollTop = mapContainer.scrollTop;
        const minLeft = scrollLeft + margin;
        const maxLeft = scrollLeft + mapContainer.clientWidth - toolbarWidth - margin;
        const minTop = scrollTop + margin;
        const maxTop = scrollTop + mapContainer.clientHeight - toolbarHeight - margin;
        const targetLeft = targetRect.left - containerRect.left + scrollLeft;
        const targetRight = targetRect.right - containerRect.left + scrollLeft;
        const targetTop = targetRect.top - containerRect.top + scrollTop;
        const targetBottom = targetRect.bottom - containerRect.top + scrollTop;

        const candidates = [
            { left: targetRight + gap, top: targetTop - toolbarHeight - gap },
            { left: targetLeft - toolbarWidth - gap, top: targetTop - toolbarHeight - gap },
            { left: targetRight + gap, top: targetBottom + gap },
            { left: targetLeft - toolbarWidth - gap, top: targetBottom + gap },
            { left: targetRight + gap, top: targetTop + (targetRect.height - toolbarHeight) / 2 },
            { left: targetLeft - toolbarWidth - gap, top: targetTop + (targetRect.height - toolbarHeight) / 2 },
        ];

        const bulkVisible = bulkMapToolbar && !bulkMapToolbar.classList.contains('hidden');
        let bulkBounds = null;
        if (bulkVisible) {
            const rect = bulkMapToolbar.getBoundingClientRect();
            bulkBounds = {
                left: rect.left - containerRect.left + scrollLeft,
                right: rect.right - containerRect.left + scrollLeft,
                top: rect.top - containerRect.top + scrollTop,
                bottom: rect.bottom - containerRect.top + scrollTop,
            };
        }

        const fits = candidate => candidate.left >= minLeft && candidate.left <= maxLeft
            && candidate.top >= minTop && candidate.top <= maxTop;
        const overlapsBulk = candidate => {
            if (!bulkBounds) return false;
            const separation = 16;
            return candidate.left < bulkBounds.right + separation
                && candidate.left + toolbarWidth > bulkBounds.left - separation
                && candidate.top < bulkBounds.bottom + separation
                && candidate.top + toolbarHeight > bulkBounds.top - separation;
        };

        // Pilih posisi yang tidak menempel pada objek dan tidak bertabrakan
        // dengan toolbar Hapus/Batal. Urutan kandidat menjaga ikon tetap dekat,
        // tetapi memberi ruang kosong yang cukup untuk kanvas.
        let position = candidates.find(candidate => fits(candidate) && !overlapsBulk(candidate));
        if (!position) position = candidates.find(fits);
        if (!position) {
            const preferred = candidates[0];
            position = {
                left: Math.max(minLeft, Math.min(maxLeft, preferred.left)),
                top: Math.max(minTop, Math.min(maxTop, preferred.top)),
            };
        }

        designActions.style.left = `${position.left}px`;
        designActions.style.top = `${position.top}px`;
        designActions.classList.remove('hidden');
    }

    function hideDesignTrigger() {
        designActions?.classList.add('hidden');
    }

    function updateDesignModalSelectionSummary() {
        const entries = getDesignModalTargetEntries();
        const roomCount = entries.filter(item => item.kind === 'room').length;
        const doorCount = entries.filter(item => item.kind === 'door').length;
        const count = document.getElementById('digital-design-selection-count');
        if (count) count.textContent = `${entries.length} objek dipilih · ${roomCount} ruangan/fasilitas · ${doorCount} pintu/gerbang`;
        const clearButton = document.getElementById('digital-design-clear-selection');
        if (clearButton) clearButton.disabled = entries.length === 0;
        renderDesignSelectedList();
    }

    function removeDesignTargetFromSelection(key) {
        const item = designTargetSelection.get(key);
        if (!item) return;
        const { element } = item;
        designTargetSelection.delete(key);
        if (Array.isArray(designModalTargetSnapshot)) {
            designModalTargetSnapshot = designModalTargetSnapshot.filter(entry => designTargetKey(entry?.element) !== key);
        }
        if (element?.dataset.bulkType && element?.dataset.bulkId) {
            bulkMapSelection.delete(bulkMapKey(element.dataset.bulkType, element.dataset.bulkId));
        }
        element?.classList.remove('selected');
        element?.querySelector('.resize-handle')?.remove();
        if (selectedDigitalRoom === element) selectedDigitalRoom = null;
        if (selectedDigitalDoor === element) selectedDigitalDoor = null;

        const remaining = Array.from(designTargetSelection.values()).filter(entry => entry.element?.isConnected);
        designLastAnchor = remaining.length ? remaining[remaining.length - 1].element : null;
        refreshDesignTargetClasses();
        refreshBulkMapSelection(null, designLastAnchor);
        updateDesignSelectionStatus();
        updateDesignModalSelectionSummary();
        if (!remaining.length) {
            hideDesignTrigger();
            if (designStatus) designStatus.textContent = 'Semua pilihan desain sudah dibatalkan.';
        } else if (activeTool === null) {
            positionDesignTrigger(designLastAnchor);
        }
    }

    function renderDesignSelectedList() {
        const list = document.getElementById('digital-design-selected-list');
        if (!list) return;
        list.replaceChildren();
        const selected = getDesignModalTargetEntries();
        if (!selected.length) {
            const empty = document.createElement('span');
            empty.className = 'digital-design-selected-chip';
            empty.textContent = 'Belum ada objek terpilih.';
            list.appendChild(empty);
            return;
        }
        selected.forEach(({ element, kind }, index) => {
            const key = designTargetKey(element);
            const chip = document.createElement('span');
            chip.className = 'digital-design-selected-chip';
            const label = document.createElement('span');
            label.textContent = `${index + 1}. ${kind === 'door' ? 'Pintu' : 'Room'} · ${getDesignTargetName(element, kind, index)}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'digital-design-selected-remove';
            remove.textContent = '×';
            remove.title = 'Batalkan pilihan objek ini';
            remove.setAttribute('aria-label', `Batalkan pilihan ${getDesignTargetName(element, kind, index)}`);
            remove.addEventListener('click', event => {
                event.preventDefault();
                event.stopPropagation();
                removeDesignTargetFromSelection(key);
            });
            chip.append(label, remove);
            list.appendChild(chip);
        });
    }

    function openDesignModal() {
        if (openingEditorEnabled) {
            hideDesignTrigger();
            designActions?.classList.add('hidden');
            designModal?.classList.add('hidden');
            designModal?.setAttribute('aria-hidden', 'true');
            designModal?.setAttribute('inert', '');
            return;
        }
        if (!designModal) return;
        designModal.querySelectorAll('[data-design-value], [data-custom-design-value], [data-door-design-value], [data-door-custom-design-value]').forEach(button => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
        // Toolbar objek berada di kanvas; sembunyikan saat katalog terbuka
        // agar ikon aksi tidak tampak seperti tombol edit pada hasil pencarian.
        designActions?.classList.add('hidden');
        // Bekukan pilihan tepat saat katalog dibuka. Semua hitungan dan
        // permintaan simpan selanjutnya memakai snapshot ini, bukan state SVG
        // yang mungkin berubah akibat event klik/drag di belakang modal.
        designModalTargetSnapshot = getDesignTargetEntries()
            .filter(item => item?.element?.isConnected)
            .map(item => ({ element: item.element, kind: item.kind }));
        const roomTargets = getDesignModalTargetEntries('room').map(item => item.element);
        const doorTargets = getDesignModalTargetEntries('door').map(item => item.element);
        if (!roomTargets.length && !doorTargets.length) {
            designModalTargetSnapshot = null;
            return;
        }
        const roomOptions = document.getElementById('digital-room-design-options');
        const doorOptions = document.getElementById('digital-door-design-options');
        const customSection = document.getElementById('digital-custom-design-section');
        const doorCustomSection = document.getElementById('digital-door-custom-design-section');
        roomOptions?.classList.toggle('hidden', !roomTargets.length);
        doorOptions?.classList.toggle('hidden', !doorTargets.length);
        customSection?.classList.toggle('hidden', !roomTargets.length);
        doorCustomSection?.classList.toggle('hidden', !doorTargets.length);
        const total = roomTargets.length + doorTargets.length;
        if (designLabelToggle) {
            const hasVisibleLabel = roomTargets.some(group => group.dataset.labelVisible !== '0');
            designLabelToggle.title = hasVisibleLabel ? 'Sembunyikan teks objek terpilih' : 'Tampilkan teks objek terpilih';
            designLabelToggle.setAttribute('aria-label', designLabelToggle.title);
        }
        const count = document.getElementById('digital-design-selection-count');
        if (count) count.textContent = `${total} objek dipilih · ${roomTargets.length} ruangan/fasilitas · ${doorTargets.length} pintu/gerbang`;
        const hint = document.getElementById('digital-design-selection-hint');
        if (hint) hint.textContent = total > 1 ? 'Desain diterapkan sekaligus ke semua objek pada kategori yang sesuai.' : 'Pilih desain atau putar ilustrasi.';
        const title = document.getElementById('digital-design-title');
        if (title) title.textContent = roomTargets.length && doorTargets.length ? 'Pilih desain objek' : (roomTargets.length ? 'Pilih desain ruangan / fasilitas' : 'Pilih desain pintu / gerbang');
        if (designSubtitle) designSubtitle.textContent = total > 1 ? `Terapkan satu desain ke ${total} objek terpilih.` : 'Pilih ilustrasi yang sesuai dengan fungsi lokasi.';
        if (designStatus) designStatus.textContent = 'Perubahan desain akan disimpan pada denah ini.';
        updateDesignModalSelectionSummary();
        activeDesignSourceFilter = 'all';
        designModal?.querySelectorAll('[data-design-source-filter]').forEach(button => {
            const active = button.dataset.designSourceFilter === 'all';
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        if (designSearch) { designSearch.value = ''; filterDesignOptions(''); }
        designModal.classList.remove('hidden');
    }

    function closeDesignModal() {
        designModal?.classList.add('hidden');
        designModalTargetSnapshot = null;
        // Pilihan tetap aktif; kembalikan toolbar ke dekat objek terakhir.
        if (designLastAnchor && getDesignTargetEntries().length && activeTool === null) {
            requestAnimationFrame(() => positionDesignTrigger(designLastAnchor));
        }
    }
    designTrigger?.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); if (!openingEditorEnabled) openDesignModal(); });
    quickRotateLeft?.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); if (!openingEditorEnabled) rotateSelectedDesigns(-90); });
    quickRotateRight?.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); if (!openingEditorEnabled) rotateSelectedDesigns(90); });
    designLabelToggle?.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); if (!openingEditorEnabled) toggleSelectedRoomLabels(); });
    designClose?.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); closeDesignModal(); }, true);
    designModal?.addEventListener('click', event => { if (event.target === designModal) closeDesignModal(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') { if (designEditModal && !designEditModal.classList.contains('hidden')) closeDesignEditModal(); else closeDesignModal(); } });

    function getRoomDesignPayload(group, { design = null, assetId = null, rotateBy = null } = {}) {
        const rect = group.querySelector(':scope > rect.digital-room-base-rect') || group.querySelector(':scope > rect');
        if (!rect) throw new Error('Batas ruangan tidak ditemukan.');
        const isLegacyRoom = group.classList.contains('legacy-room');
        const elementId = group.dataset.elementId;
        if (!isLegacyRoom && !elementId) throw new Error('ID elemen digital tidak ditemukan.');
        const elementType = group.dataset.elementType || (group.classList.contains('saved-digital-room') || isLegacyRoom ? 'room' : 'facility');
        let metadata = {};
        try { metadata = JSON.parse(group.dataset.metadata || '{}') || {}; } catch (_) {}
        if (design !== null) {
            metadata.design = assetId ? 'default' : design;
            if (assetId) metadata.design_asset_id = Number(assetId);
            else delete metadata.design_asset_id;
        }
        if (rotateBy !== null) {
            const current = Number(metadata.design_rotation || 0);
            metadata.design_rotation = ((current + Number(rotateBy)) % 360 + 360) % 360;
        }
        return {
            url: isLegacyRoom ? digitalElementCollectionUrl : `${digitalElementCollectionUrl}/${elementId}`,
            method: isLegacyRoom ? 'POST' : 'PUT',
            metadata,
            payload: {
                type: elementType,
                room_id: group.dataset.roomId ? Number(group.dataset.roomId) : null,
                floor: /(?:lantai\s*2|lt\.?\s*2|floor\s*2)/i.test(String(group.dataset.floor || '')) ? 'Lantai 2' : 'Lantai 1',
                name: group.dataset.elementName || group.dataset.roomName || '',
                x: Number(rect.getAttribute('x')),
                y: Number(rect.getAttribute('y')),
                width: Number(rect.getAttribute('width')),
                height: Number(rect.getAttribute('height')),
                metadata,
            }
        };
    }

    async function sendJson(url, method, payload) {
        if (!url || /\/undefined(?:\?|$)/i.test(String(url))) {
            throw new Error('URL penyimpanan tidak valid. ID data Door/Opening tidak ditemukan.');
        }
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify(payload)
        });
        const raw = await response.text();
        let result = {};
        try { result = raw ? JSON.parse(raw) : {}; }
        catch (_) {
            const routeError = raw.match(/The route [^<\n]+ could not be found/i)?.[0];
            result.message = routeError || `Server mengembalikan respons non-JSON (${response.status}).`;
        }
        if (!response.ok || result.success === false) {
            const validationMessage = result.errors
                ? Object.values(result.errors).flat().filter(Boolean).join(' ')
                : '';
            throw new Error(validationMessage || result.message || `Permintaan gagal (${response.status}).`);
        }
        return result;
    }

    function buildRoomDesignBatchTargets(entries) {
        return entries.map(({ element }) => {
            if (element.classList.contains('legacy-room')) {
                const rect = element.querySelector(':scope > rect');
                if (!rect || !element.dataset.roomId) {
                    throw new Error('Salah satu Room lama tidak memiliki ID atau geometri yang valid.');
                }
                return {
                    type: 'room',
                    id: Number(element.dataset.roomId),
                    x: Number(rect.getAttribute('x')),
                    y: Number(rect.getAttribute('y')),
                    width: Number(rect.getAttribute('width')),
                    height: Number(rect.getAttribute('height')),
                };
            }
            const id = Number(element.dataset.elementId);
            if (!Number.isInteger(id) || id < 1) {
                throw new Error(`ID MapElement untuk ${getDesignTargetName(element, 'room')} tidak valid.`);
            }
            return { type: 'map_element', id };
        });
    }

    function readRoomDesignState(element) {
        let metadata = {};
        try {
            const raw = String(element?.dataset?.metadata || '{}');
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) metadata = parsed;
        } catch (_) {}
        const id = Number(metadata.design_asset_id || 0);
        return {
            design: String(metadata.design || 'default'),
            designAssetId: Number.isInteger(id) && id > 0 ? id : null,
        };
    }

    function normalizeDesignState(design, assetId = null) {
        const numericAssetId = Number(assetId || 0);
        return {
            design: numericAssetId > 0 ? 'default' : String(design || 'default'),
            designAssetId: numericAssetId > 0 ? numericAssetId : null,
        };
    }

    function findRoomDesignElements(target) {
        const id = Number(target?.id || 0);
        if (!Number.isInteger(id) || id < 1) return [];
        if (String(target.type) === 'room') {
            return Array.from(svg.querySelectorAll(`.legacy-room[data-room-id="${id}"]`));
        }
        return Array.from(svg.querySelectorAll(`.saved-digital-room[data-element-id="${id}"], .saved-digital-facility[data-element-id="${id}"]`));
    }

    function findRoomDesignElement(target) {
        return findRoomDesignElements(target)[0] || null;
    }

    function getRoomDesignPalette(group, design, assetId = 0) {
        const isOutdoor = group?.classList?.contains('saved-digital-room-outdoor')
            || group?.classList?.contains('saved-digital-facility-outdoor')
            || group?.classList?.contains('legacy-area-room');
        const defaultPalette = isOutdoor
            ? { fill: '#c9f6dc', stroke: '#209b61' }
            : { fill: '#bfdbfe', stroke: '#2563eb' };
        if (Number(assetId || 0) > 0 || String(design || 'default') === 'default') return defaultPalette;
        const option = Array.from(document.querySelectorAll('#digital-room-design-options [data-design-value]'))
            .find(button => String(button.dataset.designValue || '') === String(design || ''));
        return option?.dataset.designFill
            ? { fill: option.dataset.designFill, stroke: option.dataset.designStroke || '#475569' }
            : defaultPalette;
    }

    function updateRoomDesignPreviewSingle(group, state) {
        if (!group) return false;
        const rect = group.querySelector(':scope > .digital-room-base-rect') || group.querySelector(':scope > rect');
        let artLayer = group.querySelector(':scope > .digital-room-art-layer');
        if (!rect) return false;
        if (!artLayer) {
            artLayer = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            artLayer.setAttribute('class', 'digital-room-art-layer');
            artLayer.setAttribute('data-room-art-layer', '1');
            rect.parentNode.insertBefore(artLayer, rect.nextSibling);
        }
        const x = Number(rect.getAttribute('x') || 0);
        const y = Number(rect.getAttribute('y') || 0);
        const width = Math.max(1, Number(rect.getAttribute('width') || 1));
        const height = Math.max(1, Number(rect.getAttribute('height') || 1));
        let metadata = {};
        try { metadata = JSON.parse(group.dataset.metadata || '{}') || {}; } catch (_) {}
        const assetId = Number(state?.designAssetId || 0);
        const design = assetId > 0 ? 'default' : String(state?.design || 'default');
        const palette = getRoomDesignPalette(group, design, assetId);
        rect.style.removeProperty('fill');
        rect.style.removeProperty('stroke');
        rect.style.removeProperty('fill-opacity');
        rect.style.removeProperty('pointer-events');
        rect.setAttribute('fill', palette.fill);
        rect.setAttribute('stroke', palette.stroke);
        rect.setAttribute('fill-opacity', '1');
        rect.setAttribute('pointer-events', 'all');
        rect.style.pointerEvents = 'all';
        group.style.pointerEvents = 'all';
        group.style.touchAction = 'none';
        metadata.design = design;
        if (assetId > 0) metadata.design_asset_id = assetId;
        else delete metadata.design_asset_id;
        group.dataset.metadata = JSON.stringify(metadata);
        group.dataset.design = design;
        group.dataset.designAssetId = assetId > 0 ? String(assetId) : '';
        group.classList.add('has-digital-design');
        const outline = group.querySelector(':scope > .design-outline');
        if (outline) outline.setAttribute('stroke', palette.stroke);

        // Bersihkan artwork lama yang mungkin berasal dari renderer versi lama
        // (langsung di bawah group, bukan di dalam art-layer). Tanpa ini, aksi
        // menghapus desain bisa baru tampak bersih setelah halaman dimuat ulang.
        group.querySelectorAll(':scope > .digital-room-design-art').forEach(node => node.remove());
        group.classList.toggle('has-custom-room-design', assetId > 0);

        if (assetId > 0) {
            const card = document.querySelector(`.digital-design-card[data-design-card-id="${assetId}"]`);
            const imageNode = card?.querySelector('img.preview');
            if (!imageNode?.src) return false;
            let settings = {};
            try { settings = JSON.parse(card.querySelector('[data-edit-design-settings]')?.dataset.editDesignSettings || '{}') || {}; } catch (_) {}
            const safe = normalizeAssetSettings(settings);
            const viewHeight = Math.max(12.5, Math.min(400, 100 * (height / width)));
            const centerY = viewHeight / 2;
            const rotation = Number(safe.rotation || 0) + Number(metadata.design_rotation || 0);
            const transform = `translate(${safe.offset_x} ${(safe.offset_y * viewHeight) / 100}) rotate(${rotation} 50 ${centerY}) translate(50 ${centerY}) scale(${safe.scale}) translate(-50 -${centerY})`;
            const svgNode = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svgNode.setAttribute('class', 'digital-room-design-art digital-room-design-image');
            svgNode.setAttribute('data-base-rotation', String(safe.rotation || 0));
            svgNode.setAttribute('data-base-scale', String(safe.scale || 1));
            svgNode.setAttribute('data-base-offset-x', String(safe.offset_x || 0));
            svgNode.setAttribute('data-base-offset-y', String(safe.offset_y || 0));
            svgNode.setAttribute('x', String(x)); svgNode.setAttribute('y', String(y));
            svgNode.setAttribute('width', String(width)); svgNode.setAttribute('height', String(height));
            svgNode.setAttribute('viewBox', `0 0 100 ${viewHeight}`);
            svgNode.setAttribute('preserveAspectRatio', 'none');
            const defs = document.createElementNS('http://www.w3.org/2000/svg', 'defs');
            const clip = document.createElementNS('http://www.w3.org/2000/svg', 'clipPath');
            const clipId = `digital-custom-preview-${assetId}-${group.dataset.elementId || group.dataset.roomId || Math.random().toString(36).slice(2)}`;
            clip.setAttribute('id', clipId);
            const clipRect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
            clipRect.setAttribute('x','0'); clipRect.setAttribute('y','0'); clipRect.setAttribute('width','100'); clipRect.setAttribute('height',String(viewHeight)); clipRect.setAttribute('rx','3');
            clip.appendChild(clipRect); defs.appendChild(clip);
            const clipped = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            clipped.setAttribute('clip-path', `url(#${clipId})`);
            const transformed = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            transformed.setAttribute('class', 'digital-room-design-transform');
            transformed.setAttribute('transform', transform);
            transformed.setAttribute('opacity', String(safe.opacity || 1));
            const image = document.createElementNS('http://www.w3.org/2000/svg', 'image');
            image.setAttribute('href', imageNode.src); image.setAttribute('x','0'); image.setAttribute('y','0');
            image.setAttribute('width','100'); image.setAttribute('height',String(viewHeight));
            image.setAttribute('preserveAspectRatio', safe.fit === 'contain' ? 'xMidYMid meet' : (safe.fit === 'stretch' ? 'none' : 'xMidYMid slice'));
            transformed.appendChild(image); clipped.appendChild(transformed); svgNode.append(defs, clipped);
            svgNode.style.pointerEvents = 'none';
            svgNode.setAttribute('pointer-events', 'none');
            artLayer.style.pointerEvents = 'none';
            artLayer.setAttribute('pointer-events', 'none');
            artLayer.replaceChildren(svgNode);
            return true;
        }

        if (design === 'default') {
            // Hapus semua bentuk artwork, bukan hanya child terbaru dalam layer.
            // Base rect dan outline tetap dipertahankan; Room kembali ke kotak dasar.
            artLayer.replaceChildren();
            group.querySelectorAll(':scope > .digital-room-design-art, :scope > .digital-room-design-image').forEach(node => node.remove());
            group.classList.remove('has-custom-room-design');
            delete metadata.design_asset_id;
            group.dataset.metadata = JSON.stringify(metadata);
            group.dataset.design = 'default';
            group.dataset.designAssetId = '';
            return true;
        }
        const card = Array.from(document.querySelectorAll('.digital-design-builtin-card'))
            .find(node => String(node.dataset.builtinDesignCard || '') === design);
        const sourceArt = card?.querySelector('.digital-room-design-art');
        if (!sourceArt) return false;
        const clone = sourceArt.cloneNode(true);
        clone.setAttribute('x', String(x)); clone.setAttribute('y', String(y));
        clone.setAttribute('width', String(width)); clone.setAttribute('height', String(height));
        const idMap = new Map();
        clone.querySelectorAll('[id]').forEach(node => {
            const oldId = node.id;
            const nextId = `dsm-${design}-${group.dataset.elementId || group.dataset.roomId || 'room'}-${Math.random().toString(36).slice(2,8)}`;
            idMap.set(oldId, nextId); node.id = nextId;
        });
        clone.querySelectorAll('*').forEach(node => Array.from(node.attributes).forEach(attribute => {
            let value = attribute.value;
            idMap.forEach((nextId, oldId) => { value = value.replaceAll(`url(#${oldId})`, `url(#${nextId})`); });
            if (value !== attribute.value) node.setAttribute(attribute.name, value);
        }));
        clone.style.pointerEvents = 'none';
        clone.setAttribute('pointer-events', 'none');
        artLayer.style.pointerEvents = 'none';
        artLayer.setAttribute('pointer-events', 'none');
        artLayer.replaceChildren(clone);
        applyRoomRotationPreview(group, 0);
        return true;
    }

    function updateRoomDesignPreview(group, state) {
        // Setiap MapElement facility dapat mewakili objek fisik berbeda walaupun
        // memakai room_id induk yang sama. Desain hanya diterapkan pada target
        // yang benar-benar dipilih; jangan ikut mengubah fasilitas saudaranya.
        return updateRoomDesignPreviewSingle(group, state);
    }

    function findDoorDesignElement(type, id) {
        const safeType = String(type || '').toLowerCase();
        const safeId = Number(id || 0);
        return Array.from(svg.querySelectorAll('.map-door-symbol')).find(group =>
            String(group.dataset.bulkType || '').toLowerCase() === safeType
            && Number(group.dataset.recordId || group.dataset.bulkId || 0) === safeId
        ) || null;
    }

    function updateDoorDesignPreview(group, state) {
        if (!group) return false;
        const design = String(state?.design || 'standard');
        const assetId = Number(state?.designAssetId || 0);
        group.dataset.doorDesign = assetId > 0 ? 'standard' : design;
        group.dataset.doorDesignAssetId = assetId > 0 ? String(assetId) : '';
        group.querySelector('.map-door-custom-art')?.remove();
        group.classList.toggle('has-custom-door-art', assetId > 0);
        if (assetId <= 0) return true;
        const card = document.querySelector(`#digital-door-custom-design-section .digital-design-card[data-design-card-id="${assetId}"]`);
        const preview = card?.querySelector('img.preview');
        if (!preview?.src) return false;
        const x1 = Number(group.dataset.x1 || 0) * 12;
        const y1 = Number(group.dataset.y1 || 0) * 7;
        const x2 = Number(group.dataset.x2 || 0) * 12;
        const y2 = Number(group.dataset.y2 || 0) * 7;
        const width = Math.max(16, Math.min(42, Math.hypot(x2 - x1, y2 - y1) * .9));
        const height = 18;
        const midX = (x1 + x2) / 2, midY = (y1 + y2) / 2;
        const image = document.createElementNS('http://www.w3.org/2000/svg', 'image');
        image.setAttribute('class', 'map-door-custom-art'); image.setAttribute('href', preview.src);
        image.setAttribute('x', String(midX - width / 2)); image.setAttribute('y', String(midY - height / 2));
        image.setAttribute('width', String(width)); image.setAttribute('height', String(height));
        image.setAttribute('preserveAspectRatio', 'xMidYMid slice');
        image.setAttribute('transform', `rotate(${Math.atan2(y2-y1,x2-x1)*180/Math.PI} ${midX} ${midY})`);
        const woodIcon = group.querySelector('.digital-door-wood-icon');
        group.insertBefore(image, woodIcon || group.firstChild);
        return true;
    }

    async function applyDesignAssignmentHistory(entry, direction = 'before', editorHistory = null) {
        const roomEntries = Array.isArray(entry.rooms) ? entry.rooms : [];
        const doorEntries = Array.isArray(entry.doors) ? entry.doors : [];
        const payload = {};
        const previews = [];
        if (roomEntries.length) {
            payload.targets = roomEntries.map(item => item.target);
            payload.room_designs = roomEntries.map(item => {
                const state = item[direction] || {};
                const groups = findRoomDesignElements(item.target);
                groups.forEach(group => {
                    const before = readRoomDesignState(group);
                    previews.push({ kind: 'room', group, state: before });
                    updateRoomDesignPreview(group, state);
                });
                return { type: item.target.type, id: Number(item.target.id), design: String(state.design || 'default'), design_asset_id: state.designAssetId || null };
            });
        }
        if (doorEntries.length) {
            payload.door_designs = doorEntries.map(item => {
                const state = item[direction] || {};
                const group = findDoorDesignElement(item.type, item.id);
                if (group) {
                    const before = { design: String(group.dataset.doorDesign || 'standard'), designAssetId: Number(group.dataset.doorDesignAssetId || 0) || null };
                    previews.push({ kind: 'door', group, state: before });
                    updateDoorDesignPreview(group, state);
                }
                return { type: item.type, id: Number(item.id), design: String(state.design || 'standard'), design_asset_id: state.designAssetId || null };
            });
        }
        if (!roomEntries.length && !doorEntries.length) return false;
        if (editorHistory) payload.editor_history = editorHistory;
        const total = roomEntries.length + doorEntries.length;
        try {
            await waitForEditorPreviewPaint();
            const result = await sendJson(designBatchUrl, 'PUT', payload);
            if (Number(result.updated) !== total || Number(result.received) !== total) throw new Error(`Undo/Redo desain hanya dikonfirmasi untuk ${result.updated ?? 0} dari ${total} objek.`);
            if (editorHistory && result.editor_history_saved !== true) throw new Error('Undo/Redo desain dibatalkan karena riwayat gagal disimpan.');
            return true;
        } catch (error) {
            previews.forEach(preview => {
                if (preview.kind === 'room') updateRoomDesignPreview(preview.group, preview.state);
                else updateDoorDesignPreview(preview.group, preview.state);
            });
            throw error;
        }
    }

    async function saveSelectedDesign(design, assetId = null) {
        const entries = getDesignModalTargetEntries('room').filter(({ element }) => element?.isConnected);
        const targets = buildRoomDesignBatchTargets(entries);
        if (!targets.length) return;
        if (targets.length !== entries.length) throw new Error('Jumlah target desain tidak konsisten. Tutup katalog lalu pilih ulang objek.');
        const nextState = normalizeDesignState(design, assetId);
        const rooms = entries.map((item, index) => ({
            target: targets[index],
            before: readRoomDesignState(item.element),
            after: nextState,
        }));
        const historyEntry = { kind: 'design-assignment-batch', rooms, doors: [] };
        const nextHistory = buildRoomGeometryHistorySnapshot(historyEntry);
        const roomDesigns = rooms.map(item => ({
            type: item.target.type,
            id: Number(item.target.id),
            design: item.after.design,
            design_asset_id: item.after.designAssetId,
        }));
        const previews = [];
        targets.forEach((target, index) => {
            const representations = findRoomDesignElements(target);
            const nodes = representations.length ? representations : [entries[index].element];
            nodes.forEach(element => previews.push({ element, before: readRoomDesignState(element), after: nextState }));
        });
        previews.forEach(item => updateRoomDesignPreview(item.element, item.after));
        const buttons = Array.from(designModal?.querySelectorAll('[data-design-value], [data-custom-design-value]') || []);
        buttons.forEach(button => { button.disabled = true; button.setAttribute('aria-busy', 'true'); });
        if (designStatus) designStatus.textContent = `Menerapkan desain ke ${targets.length} Room/fasilitas dalam satu transaksi...`;
        try {
            await waitForEditorPreviewPaint();
            const result = await sendJson(designBatchUrl, 'PUT', {
                targets,
                room_designs: roomDesigns,
                editor_history: nextHistory,
            });
            if (Number(result.updated) !== targets.length || Number(result.received) !== targets.length
                || result.editor_history_saved !== true || !result.editor_history) {
                throw new Error(`Server belum mengonfirmasi semua desain dan riwayat secara bersamaan (${result.updated ?? 0}/${targets.length}).`);
            }
            adoptRoomGeometryHistorySnapshot(result.editor_history);
            // Pastikan seluruh representasi SVG dari Room yang sama mempunyai
            // preview terbaru setelah server mengonfirmasi penyimpanan.
            previews.forEach(item => updateRoomDesignPreview(item.element, item.after));
            refreshDesignTargetClasses();
            renderDesignSelectedList();
            const summary = `${result.updated}/${targets.length} desain berhasil diterapkan: ${(result.labels || []).join(', ')}.`;
            if (designStatus) designStatus.textContent = summary;
            status.textContent = summary;
            closeDesignModal();
        } catch (error) {
            previews.forEach(item => updateRoomDesignPreview(item.element, item.before));
            const message = error.message || 'Gagal menerapkan desain ke semua Room.';
            if (designStatus) designStatus.textContent = message;
            status.textContent = message;
            buttons.forEach(button => { button.disabled = false; });
        } finally {
            buttons.forEach(button => { button.disabled = false; button.removeAttribute('aria-busy'); });
        }
    }

    function resolveDoorDesignUpdateUrl(group) {
        const mapId = Number(group?.dataset.mapId || digitalMapId);
        const recordId = Number(group?.dataset.recordId || group?.dataset.bulkId);
        const sourceType = String(group?.dataset.bulkType || '').toLowerCase();
        if (!Number.isInteger(mapId) || mapId < 1 || !Number.isInteger(recordId) || recordId < 1) {
            throw new Error('ID denah atau ID data pintu/gerbang tidak terbaca. Pilih ulang objek pada kanvas.');
        }
        const explicitUrl = String(group?.dataset.designUpdateUrl || '').trim();
        if (explicitUrl && !explicitUrl.includes('/undefined')) return explicitUrl;
        if (sourceType === 'opening') return `/admin/maps/${mapId}/openings/${recordId}`;
        if (sourceType === 'door') return `/admin/maps/${mapId}/doors/${recordId}/design`;
        throw new Error(`Jenis data pintu tidak dikenali (${sourceType || 'kosong'}).`);
    }

    async function saveSelectedDoorDesign(design, assetId = null) {
        const targets = getDesignModalTargetEntries('door').map(item => item.element).filter(group => group?.isConnected);
        if (!targets.length) return;
        renderDesignSelectedList();
        const buttons = Array.from(designModal?.querySelectorAll('[data-door-design-value], [data-door-custom-design-value]') || []);
        const nextState = normalizeDesignState(design, assetId);
        const doors = targets.map(group => ({
            type: String(group.dataset.bulkType || '').toLowerCase(),
            id: Number(group.dataset.recordId || group.dataset.bulkId),
            before: {
                design: String(group.dataset.doorDesign || 'standard'),
                designAssetId: Number(group.dataset.doorDesignAssetId || 0) || null,
            },
            after: nextState,
        }));
        if (doors.some(item => !['door', 'opening'].includes(item.type) || !Number.isInteger(item.id) || item.id < 1)) {
            buttons.forEach(button => { button.disabled = false; });
            if (designStatus) designStatus.textContent = 'Salah satu ID Door/Opening tidak valid. Pilih ulang objek.';
            return;
        }
        const nextHistory = buildRoomGeometryHistorySnapshot({
            kind: 'design-assignment-batch', rooms: [], doors,
        });
        const doorDesigns = doors.map(item => ({
            type: item.type, id: item.id,
            design: item.after.design,
            design_asset_id: item.after.designAssetId,
        }));
        const previews = targets.map((group, index) => ({ group, before: doors[index].before, after: nextState }));
        previews.forEach(item => updateDoorDesignPreview(item.group, item.after));
        buttons.forEach(button => { button.disabled = true; button.setAttribute('aria-busy', 'true'); });
        if (designStatus) designStatus.textContent = `Menerapkan model ke ${doors.length} pintu dalam satu transaksi...`;
        try {
            await waitForEditorPreviewPaint();
            const result = await sendJson(designBatchUrl, 'PUT', {
                door_designs: doorDesigns,
                editor_history: nextHistory,
            });
            if (Number(result.updated) !== doors.length || Number(result.received) !== doors.length
                || result.editor_history_saved !== true || !result.editor_history) {
                throw new Error(`Server belum mengonfirmasi semua model dan riwayat secara bersamaan (${result.updated ?? 0}/${doors.length}).`);
            }
            adoptRoomGeometryHistorySnapshot(result.editor_history);
            const summary = `${result.updated}/${doors.length} model pintu berhasil diterapkan.`;
            if (designStatus) designStatus.textContent = summary;
            status.textContent = summary;
            closeDesignModal();
        } catch (error) {
            previews.forEach(item => updateDoorDesignPreview(item.group, item.before));
            const message = error.message || 'Gagal menerapkan model pintu.';
            if (designStatus) designStatus.textContent = message;
            status.textContent = message;
            buttons.forEach(button => { button.disabled = false; });
        } finally {
            buttons.forEach(button => { button.disabled = false; button.removeAttribute('aria-busy'); });
        }
    }

    function rotateCardinalSide(side, degrees) {
        const order = ['top', 'right', 'bottom', 'left'];
        const index = order.indexOf(String(side || 'top').toLowerCase());
        if (index < 0) return side || 'top';
        const steps = (Math.round(Number(degrees) / 90) % 4 + 4) % 4;
        return order[(index + steps) % 4];
    }

    function buildDoorRotationGeometry(group, degrees) {
        const nx1 = Number(group.dataset.x1), ny1 = Number(group.dataset.y1);
        const nx2 = Number(group.dataset.x2), ny2 = Number(group.dataset.y2);
        if (![nx1, ny1, nx2, ny2].every(Number.isFinite)) throw new Error('Koordinat pintu tidak valid.');
        const before = {
            x1: nx1, y1: ny1, x2: nx2, y2: ny2,
            side: group.dataset.side || 'top',
            wallId: Number(group.dataset.wallId || 0),
            roomId: Number(group.dataset.roomId || 0),
            swing: group.dataset.swing || 'in',
        };

        // Pintu berputar pada engsel (titik pertama), bukan pusat garis.
        const scaleX = 12, scaleY = 7;
        const hingeX = nx1 * scaleX, hingeY = ny1 * scaleY;
        const vectorX = (nx2 - nx1) * scaleX, vectorY = (ny2 - ny1) * scaleY;
        const requestedDegrees = Number(degrees);
        const rotateVector = angle => {
            const radians = angle * Math.PI / 180;
            return { x: vectorX * Math.cos(radians) - vectorY * Math.sin(radians), y: vectorX * Math.sin(radians) + vectorY * Math.cos(radians) };
        };
        const isInside = point => point.x >= 0 && point.x <= digitalCanvasWorkspaceWidth && point.y >= 0 && point.y <= digitalCanvasWorkspaceHeight;
        let appliedDegrees = requestedDegrees;
        let rotated = rotateVector(appliedDegrees);
        let endpoint = { x: hingeX + rotated.x, y: hingeY + rotated.y };
        if (!isInside(endpoint)) {
            appliedDegrees = -requestedDegrees;
            rotated = rotateVector(appliedDegrees);
            endpoint = { x: hingeX + rotated.x, y: hingeY + rotated.y };
        }
        if (!isInside(endpoint)) throw new Error('Pintu tidak punya ruang untuk berputar di sisi ini. Geser titik engsel sedikit ke dalam denah lalu coba lagi.');

        const side = rotateCardinalSide(group.dataset.side, appliedDegrees);
        const after = {
            x1: Number(nx1.toFixed(4)), y1: Number(ny1.toFixed(4)),
            x2: Number((endpoint.x / scaleX).toFixed(4)), y2: Number((endpoint.y / scaleY).toFixed(4)),
            side, wallId: before.wallId, roomId: before.roomId, swing: before.swing,
        };
        const sourceType = String(group.dataset.bulkType || '').toLowerCase();
        const recordId = Number(group.dataset.recordId || group.dataset.bulkId);
        if (!['door', 'opening'].includes(sourceType) || !Number.isInteger(recordId) || recordId < 1) {
            throw new Error('ID Door/Opening tidak valid. Pilih ulang objek pada denah.');
        }
        const requestItem = {
            type: sourceType, id: recordId,
            x1: after.x1, y1: after.y1, x2: after.x2, y2: after.y2,
            side: after.side, room_id: after.roomId || null,
        };
        if (sourceType === 'opening') {
            requestItem.wall_id = after.wallId || null;
            requestItem.swing = before.swing;
        } else {
            requestItem.door_type = group.dataset.type || 'door';
        }
        return { group, sourceType, recordId, appliedDegrees, before, after, requestItem, doorType: group.dataset.type || 'door', swing: before.swing };
    }

    function previewDoorRotationGeometry(rotation, geometry) {
        const { group, sourceType, swing } = rotation;
        if (sourceType === 'opening') {
            previewOpeningGeometry(group, {
                ...geometry,
                wallId: geometry.wallId ?? geometry.wall_id ?? rotation.before.wallId,
                roomId: geometry.roomId ?? geometry.room_id ?? rotation.before.roomId,
            });
            return;
        }
        group.dataset.x1 = String(geometry.x1);
        group.dataset.y1 = String(geometry.y1);
        group.dataset.x2 = String(geometry.x2);
        group.dataset.y2 = String(geometry.y2);
        group.dataset.side = geometry.side || 'top';
        group.dataset.swing = geometry.swing || swing;
        paintDoorSymbol(group, Number(geometry.x1) * 12, Number(geometry.y1) * 7,
            Number(geometry.x2) * 12, Number(geometry.y2) * 7,
            geometry.side || 'top', geometry.swing || swing);
    }

    function readRoomDesignTransform(group) {
        let metadata = {};
        try { metadata = JSON.parse(group?.dataset.metadata || '{}') || {}; } catch (_) {}
        const art = group?.querySelector('.digital-room-design-art');
        return {
            // Gunakan transform yang benar-benar dirender oleh partial: pengaturan
            // global/template atau asset lebih utama daripada fallback metadata lama.
            scale: Math.max(0.5, Math.min(5, Number(art?.dataset.baseScale ?? metadata.design_scale ?? 1))),
            offset_x: Math.max(-100, Math.min(100, Number(art?.dataset.baseOffsetX ?? metadata.design_offset_x ?? 0))),
            offset_y: Math.max(-100, Math.min(100, Number(art?.dataset.baseOffsetY ?? metadata.design_offset_y ?? 0))),
        };
    }

    function designArtTransformString(transform, rotation = 0, viewHeight = 100) {
        const safe = {
            scale: Math.max(0.5, Math.min(5, Number(transform.scale ?? 1))),
            offset_x: Math.max(-100, Math.min(100, Number(transform.offset_x ?? 0))),
            offset_y: Math.max(-100, Math.min(100, Number(transform.offset_y ?? 0))),
        };
        const safeViewHeight = Number.isFinite(Number(viewHeight)) && Number(viewHeight) > 0
            ? Number(viewHeight)
            : 100;
        const centerY = safeViewHeight / 2;
        const offsetY = (safe.offset_y * safeViewHeight) / 100;
        return `translate(${safe.offset_x} ${offsetY}) rotate(${Number(rotation) || 0} 50 ${centerY}) translate(50 ${centerY}) scale(${safe.scale}) translate(-50 -${centerY})`;
    }

    function applyRoomRotationPreview(group, delta) {
        if (!group?.isConnected) return;
        let metadata = {};
        try { metadata = JSON.parse(group.dataset.metadata || '{}') || {}; } catch (_) {}
        const currentRotation = Number(metadata.design_rotation || 0);
        const nextRotation = ((currentRotation + Number(delta)) % 360 + 360) % 360;
        metadata.design_rotation = nextRotation;
        group.dataset.metadata = JSON.stringify(metadata);

        // Rotasi hanya isi ilustrasi di dalam clipping area; kotak/geometri Room tidak berubah.
        const transform = readRoomDesignTransform(group);
        const art = group.querySelector('.digital-room-design-art');
        const artworkGroup = art?.querySelector('g[clip-path] > .digital-room-design-transform');
        const viewBox = String(art?.getAttribute('viewBox') || '0 0 100 100').trim().split(/[\s,]+/).map(Number);
        const viewHeight = Number.isFinite(viewBox[3]) && viewBox[3] > 0 ? viewBox[3] : 100;
        const baseRotation = Number(art?.dataset.baseRotation || 0);
        if (artworkGroup) artworkGroup.setAttribute('transform', designArtTransformString(transform, baseRotation + nextRotation, viewHeight));
    }

    async function rotateSelectedDesigns(degrees) {
        const roomEntries = getDesignTargetEntries('room').filter(({ element }) => element?.isConnected);
        const doorTargets = getDesignTargets('door').filter(element => element?.isConnected);
        const uniqueDoors = [...new Map(doorTargets.map(group => [designTargetKey(group), group])).values()];
        const total = roomEntries.length + uniqueDoors.length;
        if (!total) { status.textContent = 'Pilih ruangan atau pintu terlebih dahulu.'; return; }

        const rotateButtons = [quickRotateLeft, quickRotateRight].filter(Boolean);
        rotateButtons.forEach(button => { button.disabled = true; });
        const direction = Number(degrees) < 0 ? 'ke kiri' : 'ke kanan';
        const adjustedDoorDirections = [];
        const roomTargets = buildRoomDesignBatchTargets(roomEntries);
        const doorRotations = [];
        const errors = [];
        const successfulRoomTargets = roomTargets;

        try {
            uniqueDoors.forEach((group, index) => {
                try {
                    const rotation = buildDoorRotationGeometry(group, degrees);
                    doorRotations.push(rotation);
                    if (rotation.appliedDegrees !== Number(degrees)) {
                        adjustedDoorDirections.push(`${getDesignTargetName(group, 'door', index)}: arah disesuaikan agar tetap di dalam denah`);
                    }
                } catch (error) {
                    errors.push(`${getDesignTargetName(group, 'door', index)}: ${error.message || 'gagal diputar'}`);
                }
            });

            if (!successfulRoomTargets.length && !doorRotations.length) {
                throw new Error(errors.join(' | ') || 'Tidak ada objek yang bisa diputar.');
            }

            const rotationHistoryEntry = {
                kind: 'design-rotation-batch',
                degrees: Number(degrees),
                roomTargets: successfulRoomTargets,
                doors: doorRotations.map(rotation => ({
                    bulkType: rotation.sourceType,
                    recordId: rotation.recordId,
                    type: rotation.doorType,
                    swing: rotation.swing,
                    before: rotation.before,
                    after: rotation.after,
                })),
            };
            const nextHistory = buildRoomGeometryHistorySnapshot(rotationHistoryEntry);

            // Optimistic preview: pengguna melihat rotasi langsung, sementara satu
            // request menyimpan Room + seluruh Door/Opening + indeks riwayat.
            roomEntries.forEach(({ element }) => applyRoomRotationPreview(element, degrees));
            doorRotations.forEach(rotation => previewDoorRotationGeometry(rotation, rotation.after));
            status.textContent = `Menyimpan rotasi ${total} objek...`;
            if (designStatus) designStatus.textContent = status.textContent;

            const payload = { editor_history: nextHistory };
            if (roomTargets.length) {
                payload.targets = roomTargets;
                payload.rotation_delta = Number(degrees);
            }
            if (doorRotations.length) payload.door_geometries = doorRotations.map(rotation => rotation.requestItem);

            try {
                const result = await sendJson(designBatchUrl, 'PUT', payload);
                const expected = roomTargets.length + doorRotations.length;
                if (result.editor_history_saved !== true) throw new Error('Server belum mengonfirmasi penyimpanan riwayat Undo/Redo.');
                if (Number(result.received) !== expected || Number(result.updated) !== expected) {
                    throw new Error(`Server mengonfirmasi ${Number(result.updated || 0)} dari ${expected} objek. Perubahan dibatalkan.`);
                }
                adoptRoomGeometryHistorySnapshot(nextHistory);
            } catch (error) {
                roomEntries.forEach(({ element }) => applyRoomRotationPreview(element, -Number(degrees)));
                doorRotations.forEach(rotation => previewDoorRotationGeometry(rotation, rotation.before));
                throw error;
            }

            const succeeded = roomTargets.length + doorRotations.length;
            const adjustedNote = adjustedDoorDirections.length ? ` ${adjustedDoorDirections.join(' · ')}.` : '';
            const skippedNote = errors.length ? ` Tidak diputar: ${errors.join(' | ')}` : '';
            const summary = `${succeeded}/${total} objek berhasil diputar 90° ${direction}.`;
            status.textContent = `${summary}${adjustedNote}${skippedNote}`;
            if (designStatus) designStatus.textContent = status.textContent;
            refreshDesignTargetClasses();
            renderDesignSelectedList();
            updateDesignSelectionStatus();
            if (designLastAnchor?.isConnected && getDesignTargetEntries().length) positionDesignTrigger(designLastAnchor);
        } catch (error) {
            status.textContent = error.message || 'Gagal memutar objek terpilih.';
            if (designStatus) designStatus.textContent = status.textContent;
        } finally {
            rotateButtons.forEach(button => { button.disabled = false; });
            refreshRoomGeometryHistoryButtons();
        }
    }

    function updateRoomLabelVisibilityPreviewSingle(group, visible) {
        if (!group?.isConnected) return false;
        group.dataset.labelVisible = visible ? '1' : '0';
        let metadata = {};
        try { metadata = JSON.parse(group.dataset.metadata || '{}') || {}; } catch (_) {}
        metadata.show_label = Boolean(visible);
        group.dataset.metadata = JSON.stringify(metadata);

        const labels = Array.from(group.querySelectorAll(':scope > text.digital-map-label, :scope > text.room-label'));
        if (!visible) {
            labels.forEach(node => node.remove());
            return true;
        }
        let label = labels[0] || null;
        labels.slice(1).forEach(node => node.remove());
        const rect = getDigitalRoomBaseRect(group);
        if (!rect) return false;
        if (!label) {
            label = document.createElementNS(digitalSvgNamespace, 'text');
            label.setAttribute('class', 'digital-map-label');
            label.setAttribute('text-anchor', 'middle');
            label.setAttribute('dominant-baseline', 'middle');
            label.setAttribute('font-size', '11');
            label.setAttribute('font-weight', '600');
            label.setAttribute('fill', '#334155');
            label.setAttribute('pointer-events', 'none');
            const outline = group.querySelector(':scope > .design-outline');
            group.insertBefore(label, outline || null);
        }
        const x = Number(rect.getAttribute('x') || 0) + Number(rect.getAttribute('width') || 0) / 2;
        const y = Number(rect.getAttribute('y') || 0) + Number(rect.getAttribute('height') || 0) / 2;
        label.setAttribute('x', String(x));
        label.setAttribute('y', String(y));
        label.dataset.fullLabel = String(group.dataset.roomName || group.dataset.elementName || group.querySelector('title')?.textContent || 'Ruangan');
        label.textContent = label.dataset.fullLabel;
        fitRoomLabel(label, rect, label.textContent);
        return true;
    }

    function updateRoomLabelVisibilityPreview(group, visible) {
        if (!group?.isConnected) return false;
        const ok = updateRoomLabelVisibilityPreviewSingle(group, visible);
        const roomId = Number(group.dataset.roomId || 0);
        const isRoomRepresentation = group.classList.contains('legacy-room')
            || group.classList.contains('saved-digital-room')
            || group.classList.contains('saved-digital-facility');
        if (isRoomRepresentation && roomId > 0) {
            svg.querySelectorAll(`.legacy-room[data-room-id="${roomId}"], .saved-digital-room[data-room-id="${roomId}"], .saved-digital-facility[data-room-id="${roomId}"]`).forEach(node => {
                if (node !== group) updateRoomLabelVisibilityPreviewSingle(node, visible);
            });
        }
        return ok;
    }

    async function toggleSelectedRoomLabels() {
        const targets = [...new Map(getDesignTargets('room').map(group => [designTargetKey(group), group])).values()];
        if (!targets.length) { status.textContent = 'Pilih satu atau beberapa Room/fasilitas terlebih dahulu.'; return; }
        const anyVisible = targets.some(group => group.dataset.labelVisible !== '0');
        const visible = !anyVisible;
        const payloadTargets = targets.map(group => ({
            type: group.classList.contains('legacy-room') ? 'room' : 'map_element',
            id: Number(group.classList.contains('legacy-room') ? group.dataset.roomId : group.dataset.elementId),
        }));
        const invalid = payloadTargets.filter(target => !Number.isInteger(target.id) || target.id < 1);
        if (invalid.length) { status.textContent = 'Ada Room terpilih tanpa ID database yang valid.'; return; }
        if (designLabelToggle) designLabelToggle.disabled = true;
        const previous = targets.map(group => ({ group, visible: group.dataset.labelVisible !== '0' }));
        // Tampilkan perubahan segera, lalu rollback bila server menolak.
        targets.forEach(group => updateRoomLabelVisibilityPreview(group, visible));
        try {
            const result = await sendJson(labelVisibilityUrl, 'PUT', { visible, targets: payloadTargets });
            if (designLabelToggle) {
                designLabelToggle.title = visible ? 'Sembunyikan teks objek terpilih' : 'Tampilkan teks objek terpilih';
                designLabelToggle.setAttribute('aria-label', designLabelToggle.title);
            }
            status.textContent = result.message || `${targets.length} label berhasil ${visible ? 'ditampilkan' : 'disembunyikan'} tanpa memuat ulang halaman.`;
            if (designStatus) designStatus.textContent = status.textContent;
            refreshDesignTargetClasses();
            if (designLastAnchor?.isConnected && getDesignTargetEntries().length && !openingEditorEnabled) positionDesignTrigger(designLastAnchor);
        } catch (error) {
            previous.forEach(item => updateRoomLabelVisibilityPreview(item.group, item.visible));
            status.textContent = error.message || 'Gagal mengubah visibilitas teks.';
        } finally {
            if (designLabelToggle) designLabelToggle.disabled = false;
        }
    }

    let activeDesignSourceFilter = 'all';

    function filterDesignOptions(query) {
        const normalized = String(query || '').trim().toLocaleLowerCase('id');
        let visible = 0;
        designModal?.querySelectorAll('.digital-design-option').forEach(button => {
            const uploadedCard = button.closest('.digital-design-card');
            const builtinCard = button.closest('.digital-design-builtin-card');
            const builtinDoorList = button.closest('#digital-door-design-options');
            const card = uploadedCard || builtinCard;
            // Periksa parent kategori, bukan wrapper kartu yang akan difilter sendiri.
            let ancestor = card ? card.parentElement : button.parentElement;
            let hiddenByParent = false;
            while (ancestor && ancestor !== designModal) {
                if (ancestor.classList?.contains('hidden')) { hiddenByParent = true; break; }
                ancestor = ancestor.parentElement;
            }
            const categoryVisible = !hiddenByParent;
            const sourceMatches = activeDesignSourceFilter === 'all'
                || (activeDesignSourceFilter === 'uploaded' && Boolean(uploadedCard))
                || (activeDesignSourceFilter === 'builtin' && Boolean(builtinCard || builtinDoorList));
            const haystack = `${button.dataset.searchText || ''} ${button.textContent || ''}`.toLocaleLowerCase('id');
            const matches = !normalized || haystack.includes(normalized);
            const shouldShow = matches && categoryVisible && sourceMatches;
            if (card) card.classList.toggle('hidden', !shouldShow);
            button.classList.toggle('hidden', !shouldShow);
            if (shouldShow) visible++;
        });
        const empty = document.getElementById('digital-design-search-empty');
        if (empty) empty.classList.toggle('hidden', visible > 0);
        const resultCount = document.getElementById('digital-design-result-count');
        if (resultCount) resultCount.textContent = `${visible} desain ditampilkan`;
    }
    const refreshDesignSearchResults = () => filterDesignOptions(designSearch?.value || '');
    designSearch?.addEventListener('input', refreshDesignSearchResults);
    // Tombol X bawaan input type=search memicu event `search` pada browser;
    // pasang keduanya agar unggahan selalu dipulihkan saat kolom dikosongkan.
    designSearch?.addEventListener('search', refreshDesignSearchResults);
    designSearch?.addEventListener('change', refreshDesignSearchResults);
    designModal?.querySelectorAll('[data-design-source-filter]').forEach(button => {
        button.addEventListener('click', () => {
            activeDesignSourceFilter = button.dataset.designSourceFilter || 'all';
            designModal.querySelectorAll('[data-design-source-filter]').forEach(filterButton => {
                filterButton.classList.toggle('is-active', filterButton === button);
                filterButton.setAttribute('aria-pressed', filterButton === button ? 'true' : 'false');
            });
            filterDesignOptions(designSearch?.value || '');
        });
    });
    document.getElementById('digital-design-clear-selection')?.addEventListener('click', () => {
        clearAllDigitalSelections();
        updateDesignModalSelectionSummary();
        if (designStatus) designStatus.textContent = 'Semua pilihan dibatalkan. Katalog tetap terbuka.';
        status.textContent = 'Pilihan dibatalkan.';
    });

    designModal?.querySelectorAll('[data-design-value]').forEach(button => {
        button.addEventListener('click', () => saveSelectedDesign(button.dataset.designValue));
    });
    designModal?.querySelectorAll('[data-door-design-value]').forEach(button => {
        button.addEventListener('click', () => saveSelectedDoorDesign(button.dataset.doorDesignValue));
    });
    designModal?.querySelectorAll('[data-door-custom-design-value]').forEach(button => {
        button.addEventListener('click', () => saveSelectedDoorDesign('standard', Number(button.dataset.doorCustomDesignValue)));
    });
    const designEditModal = document.getElementById('digital-design-edit-modal');
    const designEditForm = document.getElementById('digital-design-edit-form');
    const designEditName = document.getElementById('digital-design-edit-name');
    const designEditFile = document.getElementById('digital-design-edit-file');
    const designEditPreview = document.getElementById('digital-design-edit-preview-image');
    const designEditCanvas = document.getElementById('digital-design-edit-canvas');
    const designEditStatus = document.getElementById('digital-design-edit-status');
    const designEditSave = document.getElementById('digital-design-edit-save');
    const designEditControls = {
        scale: document.getElementById('digital-design-edit-scale'),
        offset_x: document.getElementById('digital-design-edit-x'),
        offset_y: document.getElementById('digital-design-edit-y'),
        rotation: document.getElementById('digital-design-edit-rotation'),
        opacity: document.getElementById('digital-design-edit-opacity'),
        fit: document.getElementById('digital-design-edit-fit'),
    };
    const DEFAULT_ASSET_SETTINGS = { scale: 1, offset_x: 0, offset_y: 0, rotation: 0, opacity: 1, fit: 'cover' };
    const DEFAULT_BUILTIN_SETTINGS = { scale: 1, offset_x: 0, offset_y: 0, rotation: 0, opacity: 1, fit: 'stretch' };
    let activeDesignEdit = null;
    let designEditObjectUrl = null;
    let designEditDrag = null;

    function normalizeAssetSettings(settings = {}) {
        const fit = ['cover', 'contain', 'stretch'].includes(settings.fit) ? settings.fit : 'cover';
        return {
            scale: Math.max(0.5, Math.min(5, Number(settings.scale ?? 1))),
            offset_x: Math.max(-100, Math.min(100, Number(settings.offset_x ?? 0))),
            offset_y: Math.max(-100, Math.min(100, Number(settings.offset_y ?? 0))),
            rotation: ((Number(settings.rotation ?? 0) % 360) + 360) % 360,
            opacity: Math.max(0.15, Math.min(1, Number(settings.opacity ?? 1))),
            fit,
        };
    }

    function readDesignEditSettings() {
        return normalizeAssetSettings({
            scale: Number(designEditControls.scale?.value || 100) / 100,
            offset_x: Number(designEditControls.offset_x?.value || 0),
            offset_y: Number(designEditControls.offset_y?.value || 0),
            rotation: Number(designEditControls.rotation?.value || 0),
            opacity: Number(designEditControls.opacity?.value || 100) / 100,
            fit: designEditControls.fit?.value || 'cover',
        });
    }

    function setDesignEditSettings(settings) {
        const safe = normalizeAssetSettings(settings);
        if (designEditControls.scale) designEditControls.scale.value = String(Math.round(safe.scale * 100));
        if (designEditControls.offset_x) designEditControls.offset_x.value = String(Math.round(safe.offset_x));
        if (designEditControls.offset_y) designEditControls.offset_y.value = String(Math.round(safe.offset_y));
        if (designEditControls.rotation) designEditControls.rotation.value = String(Math.round(safe.rotation));
        if (designEditControls.opacity) designEditControls.opacity.value = String(Math.round(safe.opacity * 100));
        if (designEditControls.fit) designEditControls.fit.value = safe.fit;
        previewDesignEditSettings();
    }

    function previewDesignEditSettings() {
        if (!designEditPreview) return;
        const settings = readDesignEditSettings();
        const preserve = settings.fit === 'contain' ? 'xMidYMid meet' : (settings.fit === 'stretch' ? 'none' : 'xMidYMid slice');
        const builtin = activeDesignEdit?.kind === 'builtin';
        const previewSvg = document.getElementById('digital-design-edit-preview-svg');
        const previewTransform = document.getElementById('digital-design-edit-preview-transform');
        const viewHeight = builtin ? 100 : Math.max(12.5, Math.min(400, Number(activeDesignEdit?.viewHeight || 100)));
        // Preview memakai geometri viewBox dan transform yang sama dengan partial di peta.
        if (previewSvg) {
            previewSvg.setAttribute('viewBox', `0 0 100 ${viewHeight}`);
            previewSvg.setAttribute('preserveAspectRatio', builtin ? preserve : 'none');
        }
        designEditPreview.setAttribute('x', '0');
        designEditPreview.setAttribute('y', '0');
        designEditPreview.setAttribute('width', '100');
        designEditPreview.setAttribute('height', String(viewHeight));
        designEditPreview.setAttribute('preserveAspectRatio', builtin ? 'none' : preserve);
        if (previewTransform) {
            const centerY = viewHeight / 2;
            const offsetY = (settings.offset_y * viewHeight) / 100;
            const transform = `translate(${settings.offset_x} ${offsetY}) rotate(${settings.rotation} 50 ${centerY}) translate(50 ${centerY}) scale(${settings.scale}) translate(-50 -${centerY})`;
            previewTransform.setAttribute('transform', transform);
            previewTransform.setAttribute('opacity', String(settings.opacity));
        }
        const labels = {
            scale: document.getElementById('digital-design-edit-scale-value'),
            offset_x: document.getElementById('digital-design-edit-x-value'),
            offset_y: document.getElementById('digital-design-edit-y-value'),
            rotation: document.getElementById('digital-design-edit-rotation-value'),
            opacity: document.getElementById('digital-design-edit-opacity-value'),
        };
        if (labels.scale) labels.scale.textContent = `${Math.round(settings.scale * 100)}%`;
        if (labels.offset_x) labels.offset_x.textContent = String(Math.round(settings.offset_x));
        if (labels.offset_y) labels.offset_y.textContent = String(Math.round(settings.offset_y));
        if (labels.rotation) labels.rotation.textContent = `${Math.round(settings.rotation)}°`;
        if (labels.opacity) labels.opacity.textContent = `${Math.round(settings.opacity * 100)}%`;
        const zoomLabel = document.getElementById('digital-design-edit-zoom-label');
        if (zoomLabel) zoomLabel.textContent = `${Math.round(settings.scale * 100)}%`;
        if (designEditStatus) designEditStatus.textContent = 'Pratinjau belum disimpan. Tekan Simpan hasil edit untuk menerapkan perubahan.';
    }

    function closeDesignEditModal() {
        designEditModal?.classList.add('hidden');
        activeDesignEdit = null;
        designEditDrag = null;
        designEditCanvas?.classList.remove('is-dragging');
        if (designEditObjectUrl) URL.revokeObjectURL(designEditObjectUrl);
        designEditObjectUrl = null;
        if (designEditFile) designEditFile.value = '';
        if (designEditName) designEditName.disabled = false;
        designEditFile?.closest('.digital-design-edit-file')?.classList.remove('hidden');
    }

    function readBuiltinSettingsFromMap(designKey) {
        let allSettings = {};
        try { allSettings = JSON.parse(designModal?.dataset.builtinSettings || '{}') || {}; } catch (_) {}
        return normalizeAssetSettings(allSettings[String(designKey)] || DEFAULT_BUILTIN_SETTINGS);
    }

    function writeBuiltinSettingsCache(designKey, settings) {
        let allSettings = {};
        try { allSettings = JSON.parse(designModal?.dataset.builtinSettings || '{}') || {}; } catch (_) {}
        allSettings[String(designKey)] = normalizeAssetSettings(settings);
        if (designModal) designModal.dataset.builtinSettings = JSON.stringify(allSettings);
    }

    function applyBuiltinSettingsToElement(group, settings) {
        if (!group) return;
        const art = group.querySelector('.digital-room-design-art');
        const artGroup = art?.querySelector('.digital-room-design-transform');
        if (!art || !artGroup) return;
        const safe = normalizeAssetSettings(settings);
        const viewBoxParts = String(art.getAttribute('viewBox') || '0 0 100 100').trim().split(/\s+/).map(Number);
        const viewHeight = Number(viewBoxParts[3]) > 0 ? Number(viewBoxParts[3]) : 100;
        let localMetadata = {};
        try { localMetadata = JSON.parse(group?.dataset.metadata || '{}') || {}; } catch (_) {}
        const localRotation = Number(localMetadata.design_rotation || 0);
        const effectiveRotation = safe.rotation + localRotation;
        const centerY = viewHeight / 2;
        const offsetY = (safe.offset_y * viewHeight) / 100;
        const transform = `translate(${safe.offset_x} ${offsetY}) rotate(${effectiveRotation} 50 ${centerY}) translate(50 ${centerY}) scale(${safe.scale}) translate(-50 -${centerY})`;
        const preserve = safe.fit === 'contain' ? 'xMidYMid meet' : (safe.fit === 'stretch' ? 'none' : 'xMidYMid slice');
        art.dataset.baseRotation = String(safe.rotation);
        art.dataset.baseScale = String(safe.scale);
        art.dataset.baseOffsetX = String(safe.offset_x);
        art.dataset.baseOffsetY = String(safe.offset_y);
        artGroup.setAttribute('transform', transform);
        artGroup.setAttribute('opacity', String(safe.opacity));
        art.setAttribute('preserveAspectRatio', preserve);
    }

    function applyBuiltinSettingsToMap(designKey, settings) {
        const safeKey = String(designKey || '');
        const safeSettings = normalizeAssetSettings(settings);
        document.querySelectorAll('.saved-digital-room, .saved-digital-facility').forEach(group => {
            let metadata = {};
            try { metadata = JSON.parse(group.dataset.metadata || '{}') || {}; } catch (_) {}
            if (Number(metadata.design_asset_id || 0) > 0) return;
            if (String(metadata.design || 'default') !== safeKey) return;
            applyBuiltinSettingsToElement(group, safeSettings);
        });
        document.querySelectorAll('.digital-design-builtin-card').forEach(card => {
            if (String(card.dataset.builtinDesignCard || '') !== safeKey) return;
            const art = card.querySelector('.digital-room-design-art');
            if (!art) return;
            const wrapper = art.closest('.digital-design-option') || art.parentElement;
            if (wrapper) applyBuiltinSettingsToElement(wrapper, safeSettings);
        });
    }

    async function applyBuiltinDesignHistory(entry, direction = 'before', editorHistory = null) {
        const designKey = String(entry?.designKey || '');
        const settings = normalizeAssetSettings(entry?.[direction] || DEFAULT_BUILTIN_SETTINGS);
        if (!designKey) return false;
        const previous = readBuiltinSettingsFromMap(designKey);
        // Preview langsung supaya Undo/Redo tidak menunggu respons server untuk terlihat.
        writeBuiltinSettingsCache(designKey, settings);
        applyBuiltinSettingsToMap(designKey, settings);
        const payload = { builtin_design_key: designKey, design_transform: settings };
        if (editorHistory) payload.editor_history = editorHistory;
        try {
            await waitForEditorPreviewPaint();
            const result = await sendJson(designBatchUrl, 'PUT', payload);
            if (!result.success || result.design_key !== designKey) throw new Error('Server tidak mengonfirmasi perubahan desain bawaan.');
            if (editorHistory && result.editor_history_saved !== true) throw new Error('Perubahan desain dibatalkan karena riwayat Undo/Redo gagal disimpan.');
            const saved = normalizeAssetSettings(result.settings || settings);
            writeBuiltinSettingsCache(designKey, saved);
            applyBuiltinSettingsToMap(designKey, saved);
            return true;
        } catch (error) {
            writeBuiltinSettingsCache(designKey, previous);
            applyBuiltinSettingsToMap(designKey, previous);
            throw error;
        }
    }

    function createBuiltinDesignPreviewUrl(svgNode) {
        if (!svgNode) return null;
        const clone = svgNode.cloneNode(true);
        clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        clone.setAttribute('width', '1000');
        clone.setAttribute('height', '1000');
        clone.setAttribute('viewBox', '0 0 100 100');
        clone.setAttribute('preserveAspectRatio', 'none');
        clone.removeAttribute('x');
        clone.removeAttribute('y');
        clone.style.width = '1000px';
        clone.style.height = '1000px';
        clone.style.border = '0';
        clone.style.borderRadius = '0';
        clone.style.display = 'block';
        const sourceTransform = clone.querySelector('.digital-room-design-transform');
        if (sourceTransform) {
            sourceTransform.setAttribute('transform', 'translate(0 0) rotate(0 50 50) translate(50 50) scale(1) translate(-50 -50)');
            sourceTransform.setAttribute('opacity', '1');
        }
        const markup = new XMLSerializer().serializeToString(clone);
        return URL.createObjectURL(new Blob([markup], { type: 'image/svg+xml;charset=utf-8' }));
    }

    function getSelectedDoorDesignRatio() {
        const first = getDesignTargetEntries('door')[0]?.element;
        if (!first) return 2.4;
        const x1 = Number(first.dataset.x1), y1 = Number(first.dataset.y1);
        const x2 = Number(first.dataset.x2), y2 = Number(first.dataset.y2);
        if (![x1, y1, x2, y2].every(Number.isFinite)) return 2.4;
        const length = Math.hypot((x2 - x1) * 12, (y2 - y1) * 7);
        const imageWidth = Math.max(16, Math.min(42, length * 0.9));
        return imageWidth / 18;
    }

    function setDesignEditCanvasAspectRatio(targetEntries = [], preferredRatio = null) {
        if (!designEditCanvas) return;
        const first = targetEntries?.[0]?.element;
        const rect = first?.querySelector(':scope > rect.digital-room-base-rect') || first?.querySelector(':scope > rect');
        let width = Number(rect?.getAttribute('width') || 0);
        let height = Number(rect?.getAttribute('height') || 0);
        if (!(width > 0 && height > 0) && first?.getBBox) {
            try {
                const bounds = first.getBBox();
                width = Number(bounds.width || 0);
                height = Number(bounds.height || 0);
            } catch (_) {}
        }
        const detectedRatio = width > 0 && height > 0 ? width / height : (1200 / 700);
        const ratio = Math.max(0.25, Math.min(8, Number(preferredRatio) > 0 ? Number(preferredRatio) : detectedRatio));
        const workspace = designEditCanvas.parentElement;
        const availableWidth = Math.max(260, workspace?.clientWidth || 640);
        const maxHeight = Math.min(window.innerHeight * 0.62, 680);
        const canvasWidth = Math.min(availableWidth, maxHeight * ratio);
        designEditCanvas.style.width = `${Math.round(canvasWidth)}px`;
        designEditCanvas.style.maxWidth = '100%';
        designEditCanvas.style.aspectRatio = `${ratio}`;
        designEditCanvas.style.marginInline = 'auto';
        const hint = document.getElementById('digital-design-edit-ratio-hint');
        if (hint) {
            const shape = ratio < 0.82 ? 'tinggi/vertikal' : (ratio > 1.25 ? 'lebar/horizontal' : 'mendekati persegi');
            hint.textContent = `Pratinjau mengikuti rasio Room pertama yang dipilih (${shape}). Batas geometri ruangan tidak berubah.`;
        }
        return ratio;
    }

    function openDesignEditModal(editButton) {
        const builtinKey = editButton.dataset.editBuiltinDesign || '';
        const isBuiltin = Boolean(builtinKey);
        const id = isBuiltin ? null : Number(editButton.dataset.editDesignId);
        const category = isBuiltin ? 'builtin' : (editButton.dataset.editDesignCategory || 'room');
        const card = editButton.closest(isBuiltin ? '.digital-design-builtin-card' : '.digital-design-card');
        const currentName = editButton.dataset.editDesignName || card?.querySelector('[data-design-name]')?.textContent?.trim() || '';
        // Desain bawaan adalah template global per denah. Cukup pastikan ada
        // Room yang sedang dipilih untuk membuka editor; tidak harus sudah
        // memakai key desain yang sedang diedit.
        const targetEntries = isBuiltin
            ? getDesignTargetEntries('room').filter(({ element }) => element?.isConnected)
            : [];
        if (!card || (!isBuiltin && (!Number.isInteger(id) || id < 1))) return;
        if (isBuiltin && !targetEntries.length) {
            if (designStatus) designStatus.textContent = `Pilih minimal satu Room untuk membuka editor desain ${currentName}.`;
            status.textContent = `Pilih minimal satu Room untuk membuka editor desain ${currentName}.`;
            return;
        }

        let previewUrl = null;
        let savedSettings = {};
        if (isBuiltin) {
            const svg = card.querySelector('.digital-room-design-art');
            previewUrl = createBuiltinDesignPreviewUrl(svg);
            savedSettings = readBuiltinSettingsFromMap(builtinKey);
        } else {
            const imageNode = card.querySelector('img.preview');
            if (!imageNode?.src) return;
            previewUrl = imageNode.src;
            try { savedSettings = JSON.parse(editButton.dataset.editDesignSettings || '{}') || {}; } catch (_) {}
            savedSettings = normalizeAssetSettings(savedSettings);
        }

        if (!previewUrl) return;
        if (designEditObjectUrl) URL.revokeObjectURL(designEditObjectUrl);
        designEditObjectUrl = isBuiltin ? previewUrl : null;
        activeDesignEdit = {
            kind: isBuiltin ? 'builtin' : 'uploaded',
            id,
            designKey: builtinKey,
            category,
            card,
            editButton,
            currentName,
            targetEntries,
            settings: normalizeAssetSettings(savedSettings),
        };
        if (designEditName) {
            designEditName.value = currentName;
            designEditName.disabled = isBuiltin;
            designEditName.title = isBuiltin ? 'Nama desain bawaan mengikuti nama katalog.' : '';
        }
        const fileControl = designEditFile?.closest('.digital-design-edit-file');
        fileControl?.classList.toggle('hidden', isBuiltin);
        if (designEditPreview) {
            designEditPreview.setAttribute('href', previewUrl);
        }
        if (designEditFile) designEditFile.value = '';
        const fileName = document.getElementById('digital-design-edit-file-name');
        if (fileName) fileName.textContent = isBuiltin ? 'Ilustrasi vektor bawaan' : 'Gunakan gambar yang sekarang';
        const title = document.getElementById('digital-design-edit-title');
        if (title) title.textContent = isBuiltin ? `Edit desain bawaan: ${currentName}` : 'Edit desain unggahan';
        const help = designEditModal?.querySelector('.digital-design-editor-header p');
        if (help) help.textContent = isBuiltin
            ? 'Atur template ilustrasi vektor. Pengaturan disimpan untuk seluruh Room pada denah ini yang menggunakan desain tersebut.'
            : 'Geser gambar langsung pada kanvas, atur crop, lalu simpan. Pengaturan berlaku untuk semua Room yang memakai desain ini.';
        const editorRatio = setDesignEditCanvasAspectRatio(isBuiltin ? targetEntries : (category === 'door' ? [] : getDesignTargetEntries('room')), category === 'door' ? getSelectedDoorDesignRatio() : null);
        activeDesignEdit.roomRatio = editorRatio || (1200 / 700);
        activeDesignEdit.viewHeight = isBuiltin ? 100 : (100 / activeDesignEdit.roomRatio);
        setDesignEditSettings(activeDesignEdit.settings);
        if (designEditSave) designEditSave.disabled = false;
        if (designEditModal) designEditModal.classList.remove('hidden');
        requestAnimationFrame(() => designEditName?.focus());
    }

    designModal?.querySelectorAll('[data-edit-design-id], [data-edit-builtin-design]').forEach(button => {
        button.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            openDesignEditModal(button);
        });
    });

    document.getElementById('digital-design-edit-close')?.addEventListener('click', closeDesignEditModal);
    document.getElementById('digital-design-edit-cancel')?.addEventListener('click', closeDesignEditModal);
    designEditModal?.addEventListener('click', event => {
        if (event.target === designEditModal) closeDesignEditModal();
    });

    Object.values(designEditControls).forEach(control => {
        control?.addEventListener('input', previewDesignEditSettings);
        control?.addEventListener('change', previewDesignEditSettings);
    });

    document.getElementById('digital-design-edit-reset')?.addEventListener('click', () => {
        setDesignEditSettings(activeDesignEdit?.kind === 'builtin' ? DEFAULT_BUILTIN_SETTINGS : DEFAULT_ASSET_SETTINGS);
        if (designEditStatus) designEditStatus.textContent = 'Pengaturan crop dikembalikan ke asli. Tekan Simpan hasil edit untuk menyimpan reset ini.';
    });

    designEditCanvas?.addEventListener('pointerdown', event => {
        if (!activeDesignEdit || !designEditCanvas) return;
        if (event.button !== 0) return;
        const settings = readDesignEditSettings();
        designEditDrag = { pointerId: event.pointerId, startX: event.clientX, startY: event.clientY, offsetX: settings.offset_x, offsetY: settings.offset_y };
        designEditCanvas.setPointerCapture?.(event.pointerId);
        designEditCanvas.classList.add('is-dragging');
        event.preventDefault();
    });
    designEditCanvas?.addEventListener('pointermove', event => {
        if (!designEditDrag || designEditDrag.pointerId !== event.pointerId || !designEditCanvas) return;
        const rect = designEditCanvas.getBoundingClientRect();
        const nextX = Math.max(-100, Math.min(100, designEditDrag.offsetX + ((event.clientX - designEditDrag.startX) / Math.max(1, rect.width)) * 200));
        const nextY = Math.max(-100, Math.min(100, designEditDrag.offsetY + ((event.clientY - designEditDrag.startY) / Math.max(1, rect.height)) * 200));
        if (designEditControls.offset_x) designEditControls.offset_x.value = String(Math.round(nextX));
        if (designEditControls.offset_y) designEditControls.offset_y.value = String(Math.round(nextY));
        previewDesignEditSettings();
    });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(eventName => {
        designEditCanvas?.addEventListener(eventName, () => {
            designEditDrag = null;
            designEditCanvas.classList.remove('is-dragging');
        });
    });

    designEditFile?.addEventListener('change', () => {
        const file = designEditFile.files?.[0];
        if (!file) return;
        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
            if (designEditStatus) designEditStatus.textContent = 'Format gambar harus PNG, JPG, atau WEBP.';
            designEditFile.value = '';
            return;
        }
        if (file.size > 8 * 1024 * 1024) {
            if (designEditStatus) designEditStatus.textContent = 'Ukuran gambar maksimal 8 MB.';
            designEditFile.value = '';
            return;
        }
        if (designEditObjectUrl) URL.revokeObjectURL(designEditObjectUrl);
        designEditObjectUrl = URL.createObjectURL(file);
        if (designEditPreview) designEditPreview.setAttribute('href', designEditObjectUrl);
        const fileName = document.getElementById('digital-design-edit-file-name');
        if (fileName) fileName.textContent = file.name;
        previewDesignEditSettings();
    });

    function applyDesignAssetSettingsToMap(assetId, settings, imageUrl = null) {
        const safe = normalizeAssetSettings(settings);
        document.querySelectorAll('.saved-digital-room, .saved-digital-facility').forEach(group => {
            let metadata = {};
            try { metadata = JSON.parse(group.dataset.metadata || '{}') || {}; } catch (_) {}
            if (Number(metadata.design_asset_id || 0) !== Number(assetId)) return;
            const art = group.querySelector('.digital-room-design-art');
            const artGroup = art?.querySelector('g[clip-path] > .digital-room-design-transform');
            if (!artGroup) return;
            const rotation = (Number(metadata.design_rotation || 0) + safe.rotation) % 360;
            art.dataset.baseRotation = String(safe.rotation);
            art.dataset.baseScale = String(safe.scale);
            art.dataset.baseOffsetX = String(safe.offset_x);
            art.dataset.baseOffsetY = String(safe.offset_y);
            const viewBoxParts = String(art.getAttribute('viewBox') || '0 0 100 100').trim().split(/\s+/).map(Number);
            const viewHeight = Number(viewBoxParts[3]) > 0 ? Number(viewBoxParts[3]) : 100;
            const centerY = viewHeight / 2;
            const offsetY = (safe.offset_y * viewHeight) / 100;
            const transform = `translate(${safe.offset_x} ${offsetY}) rotate(${rotation} 50 ${centerY}) translate(50 ${centerY}) scale(${safe.scale}) translate(-50 -${centerY})`;
            artGroup.setAttribute('transform', transform);
            artGroup.setAttribute('opacity', String(safe.opacity));
            const image = artGroup.querySelector('image');
            if (image) {
                const preserve = safe.fit === 'contain' ? 'xMidYMid meet' : (safe.fit === 'stretch' ? 'none' : 'xMidYMid slice');
                image.setAttribute('preserveAspectRatio', preserve);
                if (imageUrl) {
                    const cacheBustedUrl = imageUrl + (imageUrl.includes('?') ? '&' : '?') + 'v=' + Date.now();
                    image.setAttribute('href', cacheBustedUrl);
                    image.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', cacheBustedUrl);
                }
            }
        });
    }

    function updateDesignCardPreview(card, settings, url = null) {
        const image = card?.querySelector('img.preview');
        if (!image) return;
        if (url) image.src = url + (url.includes('?') ? '&' : '?') + 'v=' + Date.now();
        const safe = normalizeAssetSettings(settings);
        image.style.objectFit = safe.fit === 'stretch' ? 'fill' : safe.fit;
        image.style.transform = `translate(${safe.offset_x / 2}px, ${safe.offset_y / 2}px) scale(${Math.min(1.4, safe.scale)}) rotate(${safe.rotation}deg)`;
        image.style.opacity = String(safe.opacity);
    }

    designEditForm?.addEventListener('submit', async event => {
        event.preventDefault();
        if (!activeDesignEdit) return;
        const nextName = String(designEditName?.value || '').trim();
        if (!nextName) {
            if (designEditStatus) designEditStatus.textContent = 'Nama desain tidak boleh kosong.';
            designEditName?.focus();
            return;
        }
        const { id, category, card, editButton } = activeDesignEdit;
        const settings = readDesignEditSettings();
        if (activeDesignEdit.kind === 'builtin') {
            if (designEditSave) designEditSave.disabled = true;
            if (designEditStatus) designEditStatus.textContent = 'Menyimpan pengaturan template desain untuk denah ini...';
            try {
                const historyEntry = {
                    kind: 'builtin-design-transform',
                    designKey: String(activeDesignEdit.designKey),
                    before: readBuiltinSettingsFromMap(activeDesignEdit.designKey),
                    after: settings,
                };
                const nextHistory = buildRoomGeometryHistorySnapshot(historyEntry);
                const result = await sendJson(designBatchUrl, 'PUT', {
                    builtin_design_key: activeDesignEdit.designKey,
                    design_transform: settings,
                    editor_history: nextHistory,
                });
                const saved = normalizeAssetSettings(result.settings || {});
                if (!result.success || result.design_key !== activeDesignEdit.designKey
                    || result.editor_history_saved !== true || !result.editor_history
                    || Math.abs(saved.scale - settings.scale) > 0.001
                    || Math.abs(saved.offset_x - settings.offset_x) > 0.5
                    || Math.abs(saved.offset_y - settings.offset_y) > 0.5
                    || Math.abs(saved.rotation - settings.rotation) > 0.5
                    || Math.abs(saved.opacity - settings.opacity) > 0.01
                    || saved.fit !== settings.fit) {
                    throw new Error('Server belum mengonfirmasi seluruh pengaturan desain bawaan. Tidak ada perubahan yang diterapkan ke tampilan.');
                }
                adoptRoomGeometryHistorySnapshot(result.editor_history);
                writeBuiltinSettingsCache(activeDesignEdit.designKey, saved);
                applyBuiltinSettingsToMap(activeDesignEdit.designKey, saved);
                if (designStatus) designStatus.textContent = `Template ${activeDesignEdit.currentName || activeDesignEdit.designKey} tersimpan. Katalog, pencarian, dan posisi scroll tetap dipertahankan.`;
                if (status) status.textContent = `Pengaturan desain ${activeDesignEdit.currentName || activeDesignEdit.designKey} berhasil disimpan.`;
                closeDesignEditModal();
                return;
            } catch (error) {
                if (designEditStatus) designEditStatus.textContent = error.message || 'Gagal menyimpan pengaturan desain bawaan.';
                if (designEditSave) designEditSave.disabled = false;
                return;
            }
        }
        const formData = new FormData();
        formData.append('name', nextName);
        formData.append('settings[scale]', String(settings.scale));
        formData.append('settings[offset_x]', String(settings.offset_x));
        formData.append('settings[offset_y]', String(settings.offset_y));
        formData.append('settings[rotation]', String(settings.rotation));
        formData.append('settings[opacity]', String(settings.opacity));
        formData.append('settings[fit]', settings.fit);
        if (designEditFile?.files?.[0]) formData.append('design_file', designEditFile.files[0]);
        formData.append('_method', 'PUT');
        if (designEditSave) designEditSave.disabled = true;
        if (designEditStatus) designEditStatus.textContent = 'Menyimpan nama, crop, dan pengaturan gambar...';
        try {
            const response = await fetch(`${designManagementUrl}/${id}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: formData,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.success || !result.design) {
                throw new Error(result.message || result.errors && Object.values(result.errors).flat().join(' ') || `Gagal menyimpan hasil edit (${response.status}).`);
            }
            const savedSettings = normalizeAssetSettings(result.design.settings || settings);
            if (Math.abs(savedSettings.scale - settings.scale) > 0.001
                || Math.abs(savedSettings.offset_x - settings.offset_x) > 0.5
                || Math.abs(savedSettings.offset_y - settings.offset_y) > 0.5
                || Math.abs(savedSettings.rotation - settings.rotation) > 0.5
                || Math.abs(savedSettings.opacity - settings.opacity) > 0.01
                || savedSettings.fit !== settings.fit) {
                throw new Error('Server belum menyimpan seluruh pengaturan crop. Pengaturan yang diterima berbeda dari preview; periksa migration settings dan coba lagi.');
            }
            const nameNode = card?.querySelector('[data-design-name]');
            if (nameNode) nameNode.textContent = result.design.name;
            const applyButton = card?.querySelector('[data-custom-design-value], [data-door-custom-design-value]');
            if (applyButton) applyButton.dataset.searchText = `${result.design.name} ${category === 'door' ? 'pintu gerbang' : 'ruangan fasilitas'}`.toLocaleLowerCase('id');
            if (editButton) {
                editButton.dataset.editDesignName = result.design.name;
                editButton.dataset.editDesignSettings = JSON.stringify(savedSettings);
                editButton.setAttribute('aria-label', `Edit desain ${result.design.name}`);
            }
            updateDesignCardPreview(card, savedSettings, result.design.url || null);
            applyDesignAssetSettingsToMap(id, savedSettings, result.design.url || null);
            if (designStatus) designStatus.textContent = `Desain "${result.design.name}" berhasil disimpan beserta pengaturan crop.`;
            if (designSearch) refreshDesignSearchResults();
            if (status) status.textContent = `Desain ${result.design.name} berhasil diperbarui tanpa menutup katalog.`;
            closeDesignEditModal();
        } catch (error) {
            if (designEditStatus) designEditStatus.textContent = error.message || 'Gagal menyimpan hasil edit.';
            if (designEditSave) designEditSave.disabled = false;
        }
    });

    designModal?.querySelectorAll('[data-custom-design-value]').forEach(button => {
        button.addEventListener('click', () => saveSelectedDesign('default', Number(button.dataset.customDesignValue)));
    });

    function addUploadedDesignCard(category, design, filename) {
        const isDoor = category === 'door';
        const gallery = document.getElementById(isDoor ? 'digital-door-custom-design-options' : 'digital-custom-design-options');
        const empty = document.getElementById(isDoor ? 'digital-door-custom-design-empty' : 'digital-custom-design-empty');
        empty?.remove();
        if (!gallery) return;
        const card = document.createElement('div');
        card.className = 'digital-design-card';
        card.dataset.designCardId = String(design.id);
        const apply = document.createElement('button');
        apply.type = 'button';
        apply.className = `digital-design-option${isDoor ? ' digital-design-option-door' : ''}`;
        if (isDoor) apply.dataset.doorCustomDesignValue = String(design.id);
        else apply.dataset.customDesignValue = String(design.id);
        apply.dataset.searchText = `${design.name || filename} ${isDoor ? 'pintu gerbang' : 'ruangan fasilitas'}`.toLocaleLowerCase('id');
        const image = document.createElement('img');
        image.className = 'preview object-contain bg-white'; image.src = design.url; image.alt = ''; image.loading = 'lazy';
        const copy = document.createElement('span'); copy.className = 'min-w-0';
        const title = document.createElement('strong'); title.className = 'block truncate text-xs'; title.dataset.designName = ''; title.textContent = design.name || filename;
        const sub = document.createElement('small'); sub.className = 'block text-[10px] text-slate-500'; sub.textContent = isDoor ? 'Model pintu unggahan' : 'Desain unggahan';
        copy.append(title, sub); apply.append(image, copy);
        apply.addEventListener('click', () => isDoor
            ? saveSelectedDoorDesign('standard', Number(design.id))
            : saveSelectedDesign('default', Number(design.id)));
        const edit = document.createElement('button');
        edit.type = 'button'; edit.className = 'digital-design-edit'; edit.textContent = '✎';
        edit.title = 'Edit nama atau gambar desain'; edit.dataset.editDesignId = String(design.id);
        edit.dataset.editDesignCategory = category; edit.dataset.editDesignName = design.name || filename;
        edit.dataset.editDesignSettings = JSON.stringify(design.settings || DEFAULT_ASSET_SETTINGS);
        edit.addEventListener('click', () => openDesignEditModal(edit));
        card.append(apply, edit); gallery.prepend(card);
    }

    async function uploadDesignFiles(input, category, endpoint, statusElement) {
        const files = Array.from(input?.files || []);
        if (!files.length) return;
        let uploaded = 0;
        const failures = [];

        for (const file of files) {
            if (file.size > 8 * 1024 * 1024) {
                failures.push(`${file.name}: ukuran lebih dari 8 MB`);
                continue;
            }
            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
                failures.push(`${file.name}: format harus PNG/JPG/WEBP`);
                continue;
            }
            const formData = new FormData();
            formData.append('design_file', file);
            formData.append('name', file.name.replace(/\.[^.]+$/, ''));
            if (statusElement) statusElement.textContent = `Mengunggah ${uploaded + 1}/${files.length}: ${file.name}`;
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: formData,
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success || !result.design?.id) {
                    throw new Error(result.message || `Gagal mengunggah ${file.name}.`);
                }
                addUploadedDesignCard(category, result.design, file.name);
                uploaded++;
            } catch (error) {
                failures.push(`${file.name}: ${error.message || 'gagal diunggah'}`);
            }
        }
        input.value = '';
        filterDesignOptions(designSearch?.value || '');
        if (statusElement) {
            const summary = `${uploaded} desain berhasil diunggah.`;
            statusElement.textContent = failures.length ? `${summary} ${failures.join(' · ')}` : summary;
        }
    }

    function bindDesignUpload(dropzoneId, inputId, category, endpoint, statusId) {
        const dropzone = document.getElementById(dropzoneId);
        const input = document.getElementById(inputId);
        const statusElement = document.getElementById(statusId);
        if (!dropzone || !input) return;

        ['dragenter', 'dragover'].forEach(eventName => dropzone.addEventListener(eventName, event => {
            event.preventDefault();
            event.stopPropagation();
            dropzone.classList.add('border-indigo-400', 'bg-indigo-50');
        }));
        ['dragleave', 'drop'].forEach(eventName => dropzone.addEventListener(eventName, event => {
            event.preventDefault();
            event.stopPropagation();
            dropzone.classList.remove('border-indigo-400', 'bg-indigo-50');
        }));
        dropzone.addEventListener('drop', event => {
            const dropped = Array.from(event.dataTransfer?.files || [])
                .filter(file => ['image/png', 'image/jpeg', 'image/webp'].includes(file.type));
            if (!dropped.length) {
                if (statusElement) statusElement.textContent = 'Gunakan gambar PNG, JPG, atau WEBP.';
                return;
            }
            const transfer = new DataTransfer();
            dropped.forEach(file => transfer.items.add(file));
            input.files = transfer.files;
            uploadDesignFiles(input, category, endpoint, statusElement);
        });
        input.addEventListener('change', () => uploadDesignFiles(input, category, endpoint, statusElement));
    }

    bindDesignUpload('digital-design-dropzone', 'digital-design-upload', 'room', designUploadUrl, 'digital-design-upload-status');
    bindDesignUpload('digital-door-design-dropzone', 'digital-door-design-upload', 'door', doorDesignUploadUrl, 'digital-door-design-upload-status');

    // Intentionally no wheel handler: the mouse wheel never zooms the SVG.
    // Use explicit + / − buttons; Space+drag or middle-button drag pans when zoomed.

    // Restore the palette shortcut next to the last selected object after viewport changes.
    mapContainer?.addEventListener('scroll', () => {
        if (designLastAnchor && !designActions?.classList.contains('hidden')) positionDesignTrigger(designLastAnchor);
    }, { passive: true });
    window.addEventListener('resize', () => {
        if (designLastAnchor && !designActions?.classList.contains('hidden')) positionDesignTrigger(designLastAnchor);
    });

    // Background image upload mendukung klik maupun drag-and-drop.
    const backgroundDropzone = document.getElementById('background-dropzone');
    const backgroundInput = document.getElementById('digital-background-image');
    const backgroundPreview = document.getElementById('background-dropzone-preview');
    const backgroundTitle = document.getElementById('background-dropzone-title');
    const backgroundHelp = document.getElementById('background-dropzone-help');
    let backgroundPreviewUrl = null;
    function acceptBackgroundFile(file) {
        if (!file) return false;
        const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            if (backgroundHelp) backgroundHelp.textContent = 'Format tidak didukung. Gunakan JPG, PNG, atau WEBP.';
            return false;
        }
        if (file.size > 8 * 1024 * 1024) {
            if (backgroundHelp) backgroundHelp.textContent = 'Ukuran file melebihi 8 MB.';
            return false;
        }
        if (backgroundPreviewUrl) URL.revokeObjectURL(backgroundPreviewUrl);
        backgroundPreviewUrl = URL.createObjectURL(file);
        if (backgroundPreview) backgroundPreview.src = backgroundPreviewUrl;
        backgroundDropzone?.classList.add('has-preview');
        if (backgroundTitle) backgroundTitle.textContent = file.name;
        if (backgroundHelp) backgroundHelp.textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB · siap diunggah`;
        return true;
    }
    const backgroundForm = document.getElementById('digital-background-form');
    const backgroundStyleSelect = document.getElementById('digital-background-style');
    const removeBackgroundButton = document.getElementById('remove-background-image');
    const backgroundBaseRect = document.getElementById('digital-canvas-background-base');
    const backgroundGridRect = document.getElementById('digital-canvas-background-grid');
    const backgroundImageLayer = document.getElementById('digital-canvas-background-image');
    const backgroundMinorPath = document.getElementById('digital-minor-grid-path');
    const backgroundMajorPath = document.getElementById('digital-major-grid-path');
    const backgroundThemes = {
        'soft-grid': { base: '#f6f4ed', minor: '#e7e3d8', major: '#d1cbbb', grid: true },
        'plain': { base: '#ffffff', minor: '#e7edf5', major: '#d9e2ee', grid: false },
        'blueprint': { base: '#edf4ff', minor: '#d9e6f8', major: '#c6d8f0', grid: true },
        'paper': { base: '#fbf7ef', minor: '#eee6d8', major: '#e4dac9', grid: true },
        'image': { base: '#f6f4ed', minor: '#e7e3d8', major: '#d1cbbb', grid: false },
    };
    function previewBackgroundStyle(style) {
        const theme = backgroundThemes[style] || backgroundThemes['soft-grid'];
        // Base/grid now live on the expandable workspace plane, not as a fixed 1200x700 SVG layer.
        if (backgroundBaseRect) backgroundBaseRect.setAttribute('fill', 'transparent');
        if (backgroundGridRect) backgroundGridRect.style.display = 'none';
        if (workspacePlane) {
            workspacePlane.style.setProperty('--digital-canvas-base', theme.base);
            workspacePlane.style.setProperty('--digital-grid-minor-color', theme.minor);
            workspacePlane.style.setProperty('--digital-grid-major-color', theme.major);
            workspacePlane.classList.toggle('has-workspace-grid', Boolean(theme.grid));
            workspacePlane.classList.toggle('no-workspace-grid', !theme.grid);
        }
        mapContainer?.style.setProperty('--digital-canvas-base', theme.base);
        if (backgroundImageLayer) backgroundImageLayer.style.display = style === 'image' ? '' : 'none';
        if (backgroundMinorPath) backgroundMinorPath.setAttribute('stroke', theme.minor);
        if (backgroundMajorPath) backgroundMajorPath.setAttribute('stroke', theme.major);
        mapContainer?.setAttribute('data-background-style', style);
    }
    const backgroundSaveStatus = document.getElementById('digital-background-save-status');
    backgroundForm?.addEventListener('submit', event => {
        event.preventDefault();
        queueBackgroundSave();
    });
    let lastSavedBackgroundStyle = backgroundStyleSelect?.value || 'soft-grid';
    let savedBackgroundImageHref = backgroundImageLayer?.getAttribute('href') || backgroundImageLayer?.getAttribute('xlink:href') || '';
    let backgroundSaveQueue = Promise.resolve();

    function setBackgroundImageHref(href) {
        if (!backgroundImageLayer) return;
        if (href) {
            backgroundImageLayer.setAttribute('href', href);
            backgroundImageLayer.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', href);
        } else {
            backgroundImageLayer.removeAttribute('href');
            backgroundImageLayer.removeAttribute('xlink:href');
        }
    }

    async function saveBackgroundSnapshot(formData, options = {}) {
        if (!backgroundForm) return;
        if (backgroundSaveStatus) backgroundSaveStatus.textContent = 'Menyimpan tampilan latar…';
        if (removeBackgroundButton) removeBackgroundButton.disabled = true;
        try {
            const response = await fetch(backgroundForm.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || result.success === false) {
                const validationMessage = result.errors ? Object.values(result.errors).flat()[0] : null;
                throw new Error(result.message || validationMessage || 'Gagal menyimpan tampilan latar.');
            }

            lastSavedBackgroundStyle = result.background?.style || backgroundStyleSelect?.value || lastSavedBackgroundStyle;
            if (options.removeImage) {
                savedBackgroundImageHref = '';
                setBackgroundImageHref('');
                if (removeBackgroundButton) removeBackgroundButton.hidden = true;
            } else if (result.background?.image_url) {
                savedBackgroundImageHref = result.background.image_url;
                setBackgroundImageHref(savedBackgroundImageHref);
            }
            if (backgroundInput?.files?.length) {
                backgroundInput.value = '';
                if (backgroundPreviewUrl) {
                    URL.revokeObjectURL(backgroundPreviewUrl);
                    backgroundPreviewUrl = null;
                }
                backgroundDropzone?.classList.remove('has-preview');
                if (backgroundTitle) backgroundTitle.textContent = 'Seret gambar ke sini atau klik untuk memilih';
                if (backgroundHelp) backgroundHelp.textContent = 'Maksimal 8 MB · JPG, PNG, WEBP';
            }
            if (backgroundSaveStatus) backgroundSaveStatus.textContent = result.message || 'Tampilan latar tersimpan.';
        } catch (error) {
            if (backgroundStyleSelect) backgroundStyleSelect.value = lastSavedBackgroundStyle;
            previewBackgroundStyle(lastSavedBackgroundStyle);
            setBackgroundImageHref(savedBackgroundImageHref);
            if (backgroundInput) backgroundInput.value = '';
            if (backgroundPreviewUrl) {
                URL.revokeObjectURL(backgroundPreviewUrl);
                backgroundPreviewUrl = null;
            }
            backgroundDropzone?.classList.remove('has-preview');
            if (backgroundTitle) backgroundTitle.textContent = 'Seret gambar ke sini atau klik untuk memilih';
            if (backgroundHelp) backgroundHelp.textContent = 'Maksimal 8 MB · JPG, PNG, WEBP';
            if (backgroundSaveStatus) backgroundSaveStatus.textContent = error.message || 'Gagal menyimpan tampilan latar.';
        } finally {
            if (removeBackgroundButton) removeBackgroundButton.disabled = false;
        }
    }

    function queueBackgroundSave(options = {}) {
        if (!backgroundForm) return Promise.resolve();
        const formData = new FormData(backgroundForm);
        if (options.removeImage) formData.set('remove_background_image', '1');
        const task = backgroundSaveQueue.catch(() => {}).then(() => saveBackgroundSnapshot(formData, options));
        backgroundSaveQueue = task.catch(() => {});
        return task;
    }

    backgroundStyleSelect?.addEventListener('change', () => {
        previewBackgroundStyle(backgroundStyleSelect.value);
        queueBackgroundSave();
    });
    previewBackgroundStyle(backgroundStyleSelect?.value || 'soft-grid');
    backgroundInput?.addEventListener('change', () => {
        const file = backgroundInput.files?.[0];
        if (!acceptBackgroundFile(file)) return;
        if (backgroundStyleSelect) backgroundStyleSelect.value = 'image';
        previewBackgroundStyle('image');
        if (backgroundPreviewUrl) setBackgroundImageHref(backgroundPreviewUrl);
        queueBackgroundSave();
    });
    removeBackgroundButton?.addEventListener('click', event => {
        event.preventDefault();
        if (!window.confirm('Hapus gambar latar yang diunggah? Gaya latar akan kembali ke grid lembut bila gambar sedang digunakan.')) return;
        if (backgroundStyleSelect?.value === 'image') {
            backgroundStyleSelect.value = 'soft-grid';
            previewBackgroundStyle('soft-grid');
        }
        queueBackgroundSave({ removeImage: true });
    });
    ['dragenter', 'dragover'].forEach(type => backgroundDropzone?.addEventListener(type, event => {
        event.preventDefault(); event.stopPropagation(); backgroundDropzone.classList.add('is-dragover');
    }));
    ['dragleave', 'dragend'].forEach(type => backgroundDropzone?.addEventListener(type, event => {
        event.preventDefault(); event.stopPropagation(); backgroundDropzone.classList.remove('is-dragover');
    }));
    backgroundDropzone?.addEventListener('drop', event => {
        event.preventDefault(); event.stopPropagation(); backgroundDropzone.classList.remove('is-dragover');
        const file = event.dataTransfer?.files?.[0];
        if (!file || !acceptBackgroundFile(file)) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        backgroundInput.files = transfer.files;
        backgroundInput.dispatchEvent(new Event('change', { bubbles: true }));
    });

</script>

@include('admin.rooms.partials.custom-fields-script')

@endsection
