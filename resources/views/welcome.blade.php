<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#123b8a">
    <title>{{ $map->name }} — Digital School Map</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            color-scheme: light;
            --ink: #15243b;
            --muted: #6b7c95;
            --blue: #2459d3;
            --blue-dark: #123b8a;
            --line: #dfe7f2;
            --surface: #ffffff;
            --canvas: #f5f8fc;
            --green: #159957;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: #edf2f8; color: var(--ink); font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        button, input, select { font: inherit; }
        [hidden] { display: none !important; }
        .visitor-shell { min-height: 100vh; display: flex; flex-direction: column; }
        .visitor-header {
            position: relative; z-index: 20; display: flex; justify-content: space-between; align-items: center; gap: 18px;
            padding: 15px clamp(16px, 3vw, 42px); color: #fff;
            background: linear-gradient(112deg, #123b8a 0%, #1d4ed8 58%, #3975ed 100%);
            box-shadow: 0 8px 26px rgba(17, 54, 125, .2);
        }
        .visitor-brand { display: flex; align-items: center; gap: 13px; min-width: 0; }
        .visitor-brand-mark { width: 46px; height: 46px; border-radius: 15px; display: grid; place-items: center; flex: 0 0 auto; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.24); font-size: 24px; }
        .visitor-brand h1 { margin: 0; font-size: clamp(17px, 2vw, 21px); line-height: 1.2; font-weight: 800; letter-spacing: -.025em; }
        .visitor-brand p { margin: 4px 0 0; color: #dbeafe; font-size: 12px; }
        .visitor-header-actions { display: flex; align-items: center; gap: 9px; flex: 0 0 auto; }
        .header-pill { display: inline-flex; align-items: center; gap: 7px; padding: 8px 11px; border-radius: 999px; color: #eaf2ff; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18); font-size: 11px; font-weight: 700; }
        .header-pill i { width: 7px; height: 7px; border-radius: 50%; background: #86efac; box-shadow: 0 0 0 3px rgba(134,239,172,.17); }
        .visitor-header-button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 40px; padding: 9px 14px; border: 1px solid rgba(255,255,255,.45); border-radius: 11px; color: #1746a4; background: #fff; font-size: 12px; font-weight: 800; cursor: pointer; transition: .18s ease; }
        .visitor-header-button:hover { transform: translateY(-1px); background: #eff6ff; box-shadow: 0 6px 18px rgba(9,30,66,.15); }
        .visitor-main { width: min(1720px, 100%); margin: 0 auto; padding: clamp(12px, 2vw, 24px); display: grid; grid-template-columns: 350px minmax(0,1fr); gap: 18px; flex: 1; min-height: 0; }
        .visitor-panel, .visitor-map-card { min-width: 0; background: var(--surface); border: 1px solid #dce5f0; border-radius: 20px; box-shadow: 0 10px 30px rgba(30, 55, 90, .055); }
        .visitor-panel { align-self: start; display: flex; flex-direction: column; padding: 19px; max-height: calc(100vh - 105px); min-height: 600px; }
        .panel-eyebrow { display: inline-flex; align-items: center; gap: 7px; color: #3565c9; font-size: 10px; letter-spacing: .1em; font-weight: 850; text-transform: uppercase; }
        .panel-eyebrow span { display: inline-block; width: 19px; height: 2px; border-radius: 2px; background: #5d8cf2; }
        .panel-title { margin: 8px 0 4px; font-size: 21px; line-height: 1.18; letter-spacing: -.035em; font-weight: 850; color: #13233c; }
        .panel-subtitle { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.55; }
        .visitor-search-wrap { position: relative; z-index: 30; margin-top: 17px; }
        .visitor-search { display: flex; gap: 7px; }
        .visitor-search-field { position: relative; flex: 1; min-width: 0; }
        .visitor-search-field svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 17px; height: 17px; color: #8292aa; pointer-events: none; }
        .visitor-search input { display: block; width: 100%; min-height: 43px; padding: 10px 34px 10px 37px; border: 1px solid #d8e1ee; border-radius: 12px; background: #fbfdff; color: #172b49; outline: none; font-size: 12px; transition: .15s ease; }
        .visitor-search input::placeholder { color: #9aa8ba; }
        .visitor-search input:focus, .visitor-select:focus { border-color: #6b94ed; box-shadow: 0 0 0 3px rgba(37,99,235,.11); background: #fff; }
        .visitor-search-clear { position: absolute; top: 50%; right: 8px; transform: translateY(-50%); width: 24px; height: 24px; display: grid; place-items: center; padding: 0; border: 0; border-radius: 7px; background: transparent; color: #8493a8; cursor: pointer; }
        .visitor-search-clear:hover { background: #eef3fb; color: #234a94; }
        .visitor-search-submit { min-width: 60px; padding: 0 14px; border: 0; border-radius: 12px; color: #fff; background: linear-gradient(135deg,#316be8,#1f53c8); font-size: 12px; font-weight: 800; cursor: pointer; box-shadow: 0 5px 12px rgba(37,99,235,.17); }
        .visitor-search-submit:hover { filter: brightness(.96); }
        .visitor-search-results { position: absolute; z-index: 50; top: calc(100% + 8px); left: 0; right: 0; display: none; max-height: 300px; overflow-y: auto; padding: 6px; border: 1px solid #dce5f0; border-radius: 14px; background: #fff; box-shadow: 0 16px 36px rgba(24,45,78,.17); }
        .visitor-search-results.open { display: block; }
        .visitor-search-result { display: flex; align-items: center; justify-content: space-between; width: 100%; gap: 10px; padding: 10px; border: 0; border-radius: 10px; background: #fff; color: #1e2d45; text-align: left; cursor: pointer; }
        .visitor-search-result:hover, .visitor-search-result[aria-selected="true"] { background: #f0f5ff; }
        .visitor-search-result strong { display: block; font-size: 12px; font-weight: 800; }
        .visitor-search-result small { display: block; margin-top: 3px; color: #7b8ba2; font-size: 10px; }
        .search-result-icon { width: 31px; height: 31px; display: grid; place-items: center; border-radius: 9px; background: #edf4ff; color: #3265cf; flex: 0 0 auto; }
        .visitor-search-empty { padding: 13px 11px; color: #8290a4; font-size: 11px; line-height: 1.5; }
        .filter-heading { display: flex; align-items: center; justify-content: space-between; margin: 18px 0 8px; color: #64748b; font-size: 10px; font-weight: 850; letter-spacing: .075em; text-transform: uppercase; }
        .visitor-select { width: 100%; min-height: 40px; padding: 9px 11px; border: 1px solid #dce4ef; border-radius: 11px; color: #263b58; background: #fff; outline: none; font-size: 12px; }
        .category-filters { display: flex; flex-wrap: wrap; gap: 6px; }
        .category-chip { display: inline-flex; align-items: center; gap: 5px; min-height: 30px; padding: 6px 9px; border: 1px solid #e0e7f1; border-radius: 999px; background: #fff; color: #62728a; font-size: 10px; font-weight: 750; cursor: pointer; transition: .15s ease; }
        .category-chip:hover { border-color: #b8c9eb; color: #2856b4; background: #f7faff; }
        .category-chip.active { border-color: #bfd2ff; color: #1d4ed8; background: #edf4ff; box-shadow: inset 0 0 0 1px rgba(37,99,235,.035); }
        .visitor-stats { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 7px; margin-top: 14px; }
        .visitor-stat { min-width: 0; padding: 10px 9px; border: 1px solid #e7edf5; border-radius: 12px; background: linear-gradient(145deg,#fbfdff,#f6f9fd); }
        .visitor-stat strong { display: block; color: #1e3e79; font-size: 17px; line-height: 1.15; font-weight: 850; }
        .visitor-stat span { display: block; margin-top: 3px; color: #8492a7; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: .035em; }
        .room-list-heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 19px 0 8px; }
        .room-list-heading h3 { margin: 0; color: #53647c; font-size: 10px; font-weight: 850; letter-spacing: .08em; }
        .room-count { padding: 4px 8px; border-radius: 999px; color: #4d6fae; background: #f0f5ff; font-size: 10px; font-weight: 800; }
        .visitor-room-list { display: flex; flex: 1; flex-direction: column; gap: 5px; min-height: 100px; overflow-y: auto; padding: 2px 4px 2px 0; scrollbar-width: thin; scrollbar-color: #cbd6e5 transparent; }
        .visitor-room-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 9px 9px; border: 1px solid transparent; border-radius: 12px; background: #fff; color: #2b3c55; text-align: left; cursor: pointer; transition: .15s ease; }
        .visitor-room-item:hover { border-color: #e1eaf8; background: #f7faff; transform: translateX(1px); }
        .visitor-room-item.active { border-color: #c8d9ff; background: #edf4ff; color: #1f4aab; }
        .room-item-icon { display: grid; place-items: center; width: 33px; height: 33px; flex: 0 0 auto; border-radius: 10px; background: #f0f5ff; color: #4771c5; }
        .visitor-room-item[data-room-category="lab"] .room-item-icon { background: #eff6ff; color: #1476a8; }
        .visitor-room-item[data-room-category="facility"] .room-item-icon { background: #ecfdf3; color: #16834c; }
        .visitor-room-item[data-room-category="office"] .room-item-icon { background: #f4f0ff; color: #7652b8; }
        .room-item-copy { min-width: 0; flex: 1; }
        .room-item-copy strong { display: block; overflow: hidden; color: inherit; font-size: 11px; font-weight: 800; text-overflow: ellipsis; white-space: nowrap; }
        .room-item-copy small { display: block; margin-top: 3px; overflow: hidden; color: #8a98ac; font-size: 9px; text-overflow: ellipsis; white-space: nowrap; }
        .room-item-arrow { color: #9aabc3; font-size: 17px; line-height: 1; }
        .visitor-empty { padding: 22px 12px; border: 1px dashed #dce5f0; border-radius: 12px; color: #8391a4; font-size: 11px; text-align: center; }
        .visitor-detail { margin: 0 0 12px; padding: 12px 14px; border: 1px solid #cbdcff; border-radius: 15px; background: linear-gradient(105deg,#f5f8ff,#edf4ff); box-shadow: 0 6px 18px rgba(37,99,235,.06); }
        .visitor-detail-docked { display: grid; grid-template-columns: minmax(145px,.78fr) minmax(300px,2.1fr) minmax(145px,.72fr); align-items: center; gap: 12px; }
        .visitor-detail-docked .detail-topline { grid-column: 1; align-self: start; }
        .visitor-detail-docked .detail-grid { grid-column: 2; grid-row: 1; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 7px; margin-top: 0; }
        .visitor-detail-docked .detail-actions { grid-column: 3; grid-row: 1; display: flex; flex-direction: column; margin-top: 0; }
        .visitor-detail-docked .detail-description { grid-column: 1 / 3; margin: -2px 0 0; }
        .visitor-detail-docked .detail-copy-status { grid-column: 1 / -1; min-height: 0; margin: 0; }
        .detail-topline { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .detail-eyebrow { color: #3566c3; font-size: 9px; font-weight: 900; letter-spacing: .09em; text-transform: uppercase; }
        .detail-title { margin: 5px 0 0; color: #142d59; font-size: 17px; font-weight: 900; letter-spacing: -.025em; line-height: 1.25; }
        .detail-close { width: 27px; height: 27px; display: grid; place-items: center; flex: 0 0 auto; padding: 0; border: 1px solid #d5e2fa; border-radius: 8px; color: #5576b6; background: #fff; cursor: pointer; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 13px; }
        .detail-cell { padding: 8px 9px; border: 1px solid rgba(207,220,245,.8); border-radius: 10px; background: rgba(255,255,255,.72); }
        .detail-cell small { display: block; margin-bottom: 3px; color: #8090a8; font-size: 9px; }
        .detail-cell strong { display: block; overflow-wrap: anywhere; color: #293e61; font-size: 11px; font-weight: 800; }
        .detail-description { margin: 10px 1px 0; color: #62738f; font-size: 10px; line-height: 1.55; }
        .detail-heading-content { display:flex; align-items:flex-start; gap:10px; min-width:0; }
        .detail-photo { width:78px; height:64px; flex:0 0 auto; border-radius:10px; border:1px solid #d5e2f7; object-fit:cover; background:#fff; }
        .room-item-photo { width:34px; height:34px; flex:0 0 auto; border-radius:10px; border:1px solid #e1e8f2; object-fit:cover; background:#fff; }
        .detail-facilities { display:flex; flex-wrap:wrap; gap:5px; margin:8px 1px 0; }
        .detail-facility-chip { display:inline-flex; align-items:center; padding:4px 8px; border:1px solid #d5e6dc; border-radius:999px; color:#24704a; background:#f0faf4; font-size:9px; font-weight:750; }
        .visitor-detail-docked .detail-facilities { grid-column:1 / -1; }
        .detail-actions { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 12px; }
        .detail-action { display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex: 1; min-height: 34px; padding: 8px 10px; border: 1px solid #d4e1fa; border-radius: 9px; color: #2858b3; background: #fff; font-size: 10px; font-weight: 850; cursor: pointer; }
        .detail-action.primary { border-color: #285cd2; color: #fff; background: #285cd2; }
        .detail-action:hover { filter: brightness(.97); }
        .detail-copy-status { min-height: 13px; margin: 6px 1px 0; color: #16834c; font-size: 9px; }
        .visitor-panel-tip { margin: 12px 1px 0; color: #94a1b4; font-size: 9px; line-height: 1.5; }

        .visitor-map-card { display: flex; flex-direction: column; padding: 17px; }
        .map-card-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 2px 2px 13px; }
        .map-heading { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .map-heading-mark { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 13px; flex: 0 0 auto; color: #2459d3; background: #edf4ff; }
        .map-heading h2 { margin: 0; color: #1b2b43; font-size: 17px; font-weight: 900; letter-spacing: -.025em; }
        .map-heading p { margin: 4px 0 0; color: #8795a9; font-size: 10px; }
        .map-card-actions { display: flex; align-items: center; flex-wrap: wrap; justify-content: flex-end; gap: 6px; }
        .map-tool-button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 33px; padding: 7px 9px; border: 1px solid #e0e7f1; border-radius: 9px; color: #53647e; background: #fff; font-size: 10px; font-weight: 800; cursor: pointer; }
        .map-tool-button:hover, .map-tool-button.active { border-color: #c7d8fb; color: #2459c5; background: #f2f6ff; }
        .map-tool-button svg { width: 14px; height: 14px; }
        .visitor-map-viewport { position: relative; flex: 1; min-height: 590px; overflow: hidden; border: 1px solid #d9e3ef; border-radius: 16px; background: #f7faff; box-shadow: inset 0 1px 5px rgba(22,42,72,.035); }
        #visitor-map { display: block; width: 100%; height: 100%; min-height: 590px; touch-action: pan-y; user-select: none; cursor: grab; }
        #visitor-map.panning { cursor: grabbing; }
        .map-canvas-caption { position: absolute; top: 12px; left: 13px; display: inline-flex; align-items: center; gap: 7px; max-width: calc(100% - 26px); padding: 7px 10px; border: 1px solid rgba(220,230,243,.9); border-radius: 9px; color: #63758f; background: rgba(255,255,255,.88); box-shadow: 0 3px 10px rgba(20,40,75,.045); backdrop-filter: blur(8px); font-size: 9px; font-weight: 750; pointer-events: none; }
        .map-canvas-caption i { width: 6px; height: 6px; border-radius: 50%; background: #22a06b; }
        .map-mobile-hint { display:none; color:#8292a9; font-weight:650; }
        @media(max-width:820px) { .map-mobile-hint { display:inline; } }
        .visitor-zoom { position: absolute; right: 13px; bottom: 13px; display: flex; align-items: center; gap: 2px; padding: 4px; border: 1px solid #d8e2ef; border-radius: 13px; background: rgba(255,255,255,.96); box-shadow: 0 8px 24px rgba(24,45,78,.15); backdrop-filter: blur(10px); }
        .visitor-zoom button { width: 35px; height: 34px; display: grid; place-items: center; padding: 0; border: 0; border-radius: 8px; color: #3b4d66; background: transparent; font-size: 19px; font-weight: 700; cursor: pointer; }
        .visitor-zoom button:hover { color: #1d4ed8; background: #edf4ff; }
        .visitor-zoom span { min-width: 49px; text-align: center; color: #43536b; font-size: 10px; font-weight: 850; }
        .visitor-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 17px; padding: 12px 3px 0; color: #697991; font-size: 10px; }
        .visitor-legend-item { display: inline-flex; align-items: center; gap: 7px; }
        .legend-swatch { display: inline-block; width: 14px; height: 14px; border-radius: 4px; border: 1.5px solid; }
        .legend-line { display: inline-block; width: 20px; height: 3px; border-radius: 99px; }

        .visitor-room-shape, .visitor-legacy-room { cursor: pointer; outline: none; }
        .visitor-room-shape > .digital-room-base-rect { fill: #bfdbfe; fill-opacity: .86; stroke: #2563eb; stroke-width: 2; transition: fill .15s, stroke .15s; }
        .visitor-room-shape:hover > .digital-room-base-rect { fill: #c5dcff; stroke: #1d4ed8; }
        .visitor-room-shape.is-active > .digital-room-base-rect, .visitor-legacy-room.is-active > rect { fill: #ffefbf !important; stroke: #e49a16 !important; stroke-width: 4 !important; }
        .visitor-room-shape text, .visitor-legacy-room text, .visitor-facility text,
        .visitor-label text {
            fill: #10243b !important; font-size: 11px; font-weight: 750 !important;
            text-anchor: middle; dominant-baseline: central; pointer-events: none;
            paint-order: stroke fill; stroke: rgba(255,255,255,.82); stroke-width: .65px;
            stroke-linejoin: round; filter: none;
        }
        .digital-room-design-art { opacity: 1 !important; filter: saturate(1.58) contrast(1.12) brightness(1.04); mix-blend-mode: normal; }
        .visitor-room-shape .digital-label-backplate, .visitor-facility .digital-label-backplate { display:none !important; }
        .visitor-legacy-room rect { fill: transparent !important; fill-opacity: 0 !important; stroke: transparent !important; stroke-width: 0 !important; }
        .visitor-legacy-room text { fill:#334155; font-weight:750; paint-order:stroke fill; stroke:rgba(255,255,255,.78); stroke-width:.55px; stroke-linejoin:round; }
        .visitor-wall {
            stroke: var(--map-wall-stroke, #374151);
            stroke-width: var(--map-wall-width, 3.5);
            stroke-linecap: round;
            stroke-linejoin: round;
            vector-effect: non-scaling-stroke;
            fill: var(--map-wall-fill, #374151);
        }
        .visitor-wall[data-room-id]:not([data-room-id=""]) {
            filter: drop-shadow(0 0 1px rgba(15, 23, 42, .16));
        }
        .visitor-area { fill: rgba(34,197,94,.16); stroke: #159957; stroke-width: 2; stroke-dasharray: 8 5; pointer-events: none; }
        .visitor-facility.outdoor > .digital-room-base-rect { fill: #c9f6dc !important; fill-opacity: .9; stroke: #209b61 !important; stroke-width: 2; }
        .visitor-facility.indoor > .digital-room-base-rect { fill: #dbeafe !important; fill-opacity: .96; stroke: #6684b4 !important; stroke-width: 1.8; }
        .visitor-corridor > .digital-corridor-hitbox,
        .visitor-stairs > .digital-stairs-hitbox { fill:transparent !important; fill-opacity:0 !important; stroke:none !important; pointer-events:all; }
        .visitor-corridor .digital-corridor-mark { fill:none; stroke:#374151; stroke-width:3.6; stroke-linecap:round; stroke-linejoin:round; opacity:.95; vector-effect:non-scaling-stroke; pointer-events:none; }
        .visitor-stairs .digital-stairs-solid { fill:#374151; pointer-events:none; }
        .visitor-stairs .digital-stairs-arrows { fill:none; stroke:#374151; stroke-width:5; stroke-linecap:round; stroke-linejoin:round; pointer-events:none; }

        .visitor-label rect { fill: transparent !important; stroke: none !important; }
        .visitor-label text { fill: #3c4d66; }
        .visitor-facility text { fill: #30425d; font-weight: 700; }
        .visitor-opening { stroke: #159957; stroke-width: 5; stroke-linecap: round; }
        .map-door-symbol { cursor: default; pointer-events: visiblePainted; }
        .digital-door-wood-icon { display:none; pointer-events:none; }
        .digital-door-wood-icon .door-wood-body { fill:#b7793f; stroke:#70451f; stroke-width:1.35; }
        .digital-door-wood-icon .door-wood-inset { fill:#d39a5c; stroke:#8b572d; stroke-width:.7; }
        .digital-door-wood-icon .door-wood-knob { fill:#f8d58a; stroke:#70451f; stroke-width:.55; }
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .digital-door-wood-icon { display:inline; }
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-gap,
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-arc,
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-leaf,
        .map-door-symbol:not(.is-opening)[data-door-design="standard"] .map-door-handle { display:none; }
        .map-door-symbol.has-custom-door-art .digital-door-wood-icon { display:none !important; }
        .map-door-custom-art { pointer-events:none; }
        .map-door-symbol.has-custom-door-art .map-door-gap,
        .map-door-symbol.has-custom-door-art .map-door-arc,
        .map-door-symbol.has-custom-door-art .map-door-leaf,
        .map-door-symbol.has-custom-door-art .map-door-handle,
        .map-door-symbol.has-custom-door-art .digital-door-secondary-leaf,
        .map-door-symbol.has-custom-door-art .digital-door-secondary-arc,
        .map-door-symbol.has-custom-door-art .digital-door-sliding-a,
        .map-door-symbol.has-custom-door-art .digital-door-sliding-b,
        .map-door-symbol.has-custom-door-art .digital-door-extra { display:none !important; }
        .map-door-symbol.has-custom-door-art .map-door-custom-art { display:inline; }
        .map-door-gap { stroke: #fff; stroke-width: var(--door-gap-width, 5.5); stroke-linecap: butt; fill: none; pointer-events: stroke; }
        .map-door-leaf { stroke: #8b5a2b; stroke-width: var(--door-leaf-width, 2.5); stroke-linecap: square; fill: none; pointer-events: stroke; filter: drop-shadow(0 0 .45px rgba(60,35,12,.45)); }
        .map-door-symbol.is-opening .map-door-leaf,
        .map-door-symbol.is-opening .map-door-arc { stroke: #159957; }
        .map-door-symbol.is-opening .map-door-handle { fill: #159957; }
        .map-door-arc { fill: none; stroke: #b7793f; stroke-width: var(--door-arc-width, 1.45); stroke-dasharray: 2.5 2; opacity: .98; pointer-events: stroke; }
        .map-door-handle { fill: #a66a32; stroke: #fff7ed; stroke-width: .8; pointer-events: all; }
        .digital-door-secondary-leaf, .digital-door-secondary-arc,
        .digital-door-extra, .digital-door-sliding-a, .digital-door-sliding-b { display: none; }
        .map-door-symbol[data-door-design="double"] .digital-door-secondary-leaf,
        .map-door-symbol[data-door-design="double"] .digital-door-secondary-arc,
        .map-door-symbol[data-door-design="gate"] .digital-door-secondary-leaf,
        .map-door-symbol[data-door-design="gate"] .digital-door-secondary-arc { display: inline; }
        .map-door-symbol[data-door-design="sliding"] .map-door-arc,
        .map-door-symbol[data-door-design="sliding"] .map-door-leaf,
        .map-door-symbol[data-door-design="sliding"] .map-door-handle,
        .map-door-symbol[data-door-design="folding"] .map-door-arc,
        .map-door-symbol[data-door-design="folding"] .map-door-leaf,
        .map-door-symbol[data-door-design="folding"] .map-door-handle { display: none; }
        .map-door-symbol[data-door-design="sliding"] .digital-door-sliding-a,
        .map-door-symbol[data-door-design="sliding"] .digital-door-sliding-b,
        .map-door-symbol[data-door-design="folding"] .digital-door-extra { display: inline; }
        .map-door-symbol[data-door-design="glass"] .map-door-leaf { stroke: #0ea5e9; stroke-width: 2.6; }
        .map-door-symbol[data-door-design="glass"] .map-door-arc { stroke: #38bdf8; stroke-dasharray: 1 2; }
        .map-door-symbol[data-door-design="shutter"] .map-door-arc,
        .map-door-symbol[data-door-design="shutter"] .map-door-leaf,
        .map-door-symbol[data-door-design="shutter"] .map-door-handle { display: none; }
        .map-door-symbol[data-door-design="shutter"] .digital-door-extra { display: inline; stroke: #64748b; stroke-width: 2.2; stroke-dasharray: 2 1; }
        .labels-hidden .visitor-room-shape text, .labels-hidden .visitor-legacy-room text,
        .labels-hidden .visitor-facility text, .labels-hidden .visitor-corridor text,
        .labels-hidden .visitor-label text { display: none; }
        .high-contrast .visitor-room-shape > rect { fill: #bfdbfe; stroke: #102b56; stroke-width: 3; }
        .high-contrast .visitor-wall { stroke: #102039; stroke-width: 5; }
        .high-contrast .visitor-area { fill: rgba(22,163,74,.25); stroke-width: 3; }
        .high-contrast .visitor-room-shape text, .high-contrast .visitor-legacy-room text { fill: #071b36; font-weight: 900; }
        .map-fullscreen:fullscreen { padding: 14px; background: #f7faff; }
        .map-fullscreen:fullscreen .visitor-map-viewport { min-height: calc(100vh - 95px); }
        .map-fullscreen:fullscreen #visitor-map { min-height: calc(100vh - 95px); }
        .visitor-footer { padding: 3px 22px 17px; color: #97a4b6; text-align: center; font-size: 9px; }
        .visitor-panel, .visitor-map-card { transition: box-shadow .18s ease, border-color .18s ease; }
        .visitor-panel:hover, .visitor-map-card:hover { border-color:#cfdbed; box-shadow:0 14px 34px rgba(30,55,90,.075); }
        .visitor-room-item:focus-visible, .map-tool-button:focus-visible, .visitor-header-button:focus-visible { outline:3px solid rgba(59,130,246,.3); outline-offset:2px; }
        .visitor-room-list::-webkit-scrollbar, .visitor-search-results::-webkit-scrollbar { width:7px; }
        .visitor-room-list::-webkit-scrollbar-thumb, .visitor-search-results::-webkit-scrollbar-thumb { border-radius:99px; background:#d7e1ef; }
        @media (max-width: 1080px) {
            .visitor-main { grid-template-columns: 310px minmax(0,1fr); }
            .visitor-panel { padding: 15px; }
            .map-card-actions .map-tool-label { display: none; }
            .visitor-detail-docked { grid-template-columns: minmax(0,1fr) minmax(180px,.9fr); }
            .visitor-detail-docked .detail-topline { grid-column: 1; grid-row: 1; }
            .visitor-detail-docked .detail-grid { grid-column: 1 / -1; grid-row: 2; grid-template-columns: repeat(4,minmax(0,1fr)); }
            .visitor-detail-docked .detail-actions { grid-column: 2; grid-row: 1; flex-direction: row; }
            .visitor-detail-docked .detail-description { grid-column: 1 / -1; }
        }
        @media (max-width: 820px) {
            .visitor-main { grid-template-columns: 1fr; padding: 12px; }
            .visitor-panel { min-height: 0; max-height: none; }
            .visitor-room-list { max-height: 245px; }
            .visitor-detail-docked { grid-template-columns: minmax(0,1fr); }
            .visitor-detail-docked .detail-topline,
            .visitor-detail-docked .detail-grid,
            .visitor-detail-docked .detail-actions,
            .visitor-detail-docked .detail-description,
            .visitor-detail-docked .detail-copy-status { grid-column: 1 / -1; grid-row: auto; }
            .visitor-detail-docked .detail-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
            .visitor-detail-docked .detail-actions { flex-direction: row; }
            .visitor-map-viewport, #visitor-map { min-height: 520px; }
            .visitor-footer { padding-bottom: 12px; }
        }
        @media (max-width: 540px) {
            .visitor-header { align-items: flex-start; padding: 12px 14px; }
            .visitor-brand-mark { width: 39px; height: 39px; border-radius: 12px; }
            .visitor-brand p, .header-pill { display: none; }
            .visitor-header-button { min-height: 36px; padding: 7px 9px; font-size: 10px; }
            .visitor-main { gap: 11px; padding: 10px; }
            .visitor-panel, .visitor-map-card { padding: 13px; border-radius: 15px; }
            .panel-title { font-size: 19px; }
            .visitor-search-submit { min-width: 54px; }
            .map-card-top { align-items: center; }
            .map-heading-mark { width: 34px; height: 34px; border-radius: 10px; }
            .map-heading h2 { font-size: 14px; }
            .map-heading p { font-size: 9px; }
            .map-tool-button { width: 31px; min-width: 31px; height: 31px; padding: 0; }
            .map-card-actions { gap: 4px; }
            .visitor-map-viewport, #visitor-map { min-height: 390px; }
            .visitor-map-card { padding:11px; }
            .visitor-panel { max-height:none; }
            .visitor-room-list { max-height:210px; }
            .visitor-zoom { right: 8px; bottom: 8px; }
            .visitor-zoom button { width: 31px; height: 31px; }
            .visitor-legend { gap: 9px 12px; font-size: 9px; }
        }
        @media print {
            body { background: #fff; }
            .visitor-header, .visitor-panel, .map-card-actions, .visitor-zoom, .map-canvas-caption, .visitor-footer { display: none !important; }
            .visitor-main { display: block; width: 100%; padding: 0; }
            .visitor-map-card { border: 0; border-radius: 0; box-shadow: none; padding: 0; }
            .map-card-top { padding: 0 0 8px; }
            .visitor-map-viewport { min-height: 0; height: auto; overflow: visible; border: 0; }
            #visitor-map { min-height: 0; height: auto; }
        }
    </style>
    <style>
        body.visitor-page-body { background: radial-gradient(ellipse at 12% 0%,#e7efff 0,transparent 32rem),#f1f5fb; color:#152844; }
        .visitor-shell { min-height:100vh; background:transparent; }
        .visitor-header { padding:15px clamp(16px,3vw,42px); background:linear-gradient(112deg,#102f66 0%,#174aab 52%,#3474e8 100%); box-shadow:0 10px 30px rgba(20,54,115,.19); }
        .visitor-brand-mark { width:48px;height:48px;border-radius:16px;background:rgba(255,255,255,.17);box-shadow:inset 0 1px 0 rgba(255,255,255,.16); }
        .visitor-brand h1 { letter-spacing:-.035em;font-size:clamp(18px,2vw,22px); }
        .visitor-main { width:min(1680px,100%);grid-template-columns:clamp(290px,23vw,360px) minmax(0,1fr);gap:18px;padding:clamp(14px,2vw,26px); }
        .visitor-panel,.visitor-map-card { border:1px solid #dfe7f2;border-radius:22px;background:rgba(255,255,255,.97);box-shadow:0 14px 38px rgba(24,48,84,.075); }
        .visitor-panel { padding:20px;max-height:calc(100vh - 112px); }
        .panel-title { font-size:22px;letter-spacing:-.04em;color:#142b4e; }
        .panel-subtitle { color:#71829a;font-size:12px; }
        .visitor-search input,.visitor-select { border-radius:12px;background:#f9fbff;border-color:#dfe7f2; }
        .visitor-search-submit { border-radius:12px;background:linear-gradient(135deg,#3275ed,#2055c7);box-shadow:0 7px 16px rgba(36,91,215,.18); }
        .category-chip { border-radius:999px;transition:all .16s ease; }
        .category-chip:hover,.visitor-room-item:hover { transform:translateY(-1px); }
        .visitor-stat { border:1px solid #e4ebf5;border-radius:14px;background:linear-gradient(145deg,#f9fbff,#eef4ff); }
        .visitor-room-list { scrollbar-color:#cad7ea transparent; }
        .visitor-room-item { border:1px solid transparent;border-radius:13px;transition:all .16s ease; }
        .visitor-room-item.active { border-color:#b7cdf4;background:#edf4ff;box-shadow:0 5px 14px rgba(41,91,175,.08); }
        .visitor-map-card { padding:18px; }
        .map-card-top { margin-bottom:13px; }
        .map-card-actions { align-items:center; gap:7px; }
        .visitor-map-viewport { overflow:hidden; background:linear-gradient(145deg,#f5f8ff,#edf3fc); }
        .visitor-map-utility-row { align-items:center; gap:10px; }
        .map-heading-mark { border-radius:13px;box-shadow:0 5px 13px rgba(37,99,235,.12); }
        .visitor-map-viewport { border:1px solid #dfe7f2;border-radius:17px;background:#f8fbff;box-shadow:inset 0 1px 3px rgba(21,43,76,.04); }
        .map-canvas-caption { border-radius:10px;box-shadow:0 5px 14px rgba(22,45,80,.08); }
        .visitor-zoom { border:1px solid #dce5f2;border-radius:13px;background:rgba(255,255,255,.97);box-shadow:0 8px 20px rgba(21,43,76,.12) !important; }
        .visitor-zoom button { border-radius:9px; }
        .visitor-legend { padding-top:12px;color:#72839a; }
        .visitor-footer { padding:10px 20px 18px;color:#95a3b7;font-size:10px; }
        @media(max-width:1080px) { .visitor-main { grid-template-columns:300px minmax(0,1fr); } }
        @media(max-width:820px) { .visitor-main { grid-template-columns:1fr;padding:12px;gap:12px; } .visitor-panel { min-height:0;max-height:none; } .visitor-map-card { padding:14px; } }
        @media(max-width:540px) { .visitor-header { gap:10px;padding:11px 12px; } .visitor-brand-mark { width:39px;height:39px;border-radius:12px;font-size:20px; } .visitor-header-actions { gap:5px; } .visitor-header-button { min-height:34px;padding:7px 9px;font-size:10px; } .visitor-main { padding:9px; } .visitor-panel,.visitor-map-card { border-radius:16px;padding:13px; } .visitor-map-viewport,#visitor-map { min-height:370px; } }
        /* Mobile map: remove the tall letterbox and render a closer, pannable view. */
        .visitor-map-utility-row { position:static; z-index:12; display:flex; width:100%; justify-content:flex-end; margin:8px 0 0; pointer-events:auto; }
        .visitor-map-utility-row .visitor-zoom { position:static; width:auto; min-width:0; justify-content:center; gap:3px; padding:4px; pointer-events:auto; }
        .visitor-map-utility-row .visitor-zoom button { width:38px; height:36px; font-size:21px; }
        .visitor-map-utility-row .visitor-zoom span { min-width:48px; }
        @media(max-width:820px) {
            .visitor-map-card { min-width:0; overflow:hidden; }
            .visitor-map-viewport { flex:0 0 auto; width:100%; height:auto !important; min-height:0 !important; aspect-ratio:var(--visitor-map-aspect,7 / 4); overflow:hidden; }
            #visitor-map { display:block; width:100% !important; height:100% !important; min-height:0 !important; max-height:none; touch-action:pan-y !important; }
            .map-canvas-caption { top:7px; left:8px; max-width:calc(100% - 16px); padding:6px 8px; font-size:8px; }
            .visitor-map-utility-row { position:static; right:auto; bottom:auto; margin-top:8px; }
            .visitor-map-utility-row .visitor-zoom { width:auto; min-width:0; padding:4px; border-radius:12px; }
            .visitor-map-utility-row .visitor-zoom button { width:38px; height:36px; font-size:21px; }
            .visitor-map-utility-row .visitor-zoom span { min-width:44px; font-size:10px; }
            .visitor-legend { gap:8px 12px; padding-top:11px; font-size:10px; }
        }
        @media(max-width:540px) {
            .visitor-map-card { padding:12px !important; }
            .map-card-top { gap:8px; align-items:flex-start; }
            .map-heading p { font-size:9px; line-height:1.35; }
            .map-card-actions { flex:0 0 auto; }
            .map-tool-button { min-width:34px; width:34px; height:34px; }
            .visitor-map-viewport { border-radius:13px; }
            .visitor-map-utility-row .visitor-zoom { border-radius:12px; }
        }
    </style>
</head>
<body class="visitor-page-body">
@php
    $digitalDesignsById = collect($digitalDesigns ?? [])->keyBy('id');
@endphp
<div class="visitor-shell">
    <header class="visitor-header">
        <div class="visitor-brand">
            <div class="visitor-brand-mark" aria-hidden="true">🏫</div>
            <div class="min-w-0">
                <h1>Digital School Map</h1>
                <p>{{ $map->name }}</p>
            </div>
        </div>
        <div class="visitor-header-actions">
            <span class="header-pill"><i></i> Denah interaktif</span>
            <button type="button" id="header-share" class="visitor-header-button" title="Bagikan denah">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/></svg>
                <span class="hidden sm:inline">Bagikan</span>
            </button>
            <button type="button" onclick="window.print()" class="visitor-header-button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z"/></svg>
                <span>Cetak Denah</span>
            </button>
        </div>
    </header>

    <main class="visitor-main">
        <aside class="visitor-panel">
            <div>
                <div class="panel-eyebrow"><span></span> Jelajahi sekolah</div>
                <h2 class="panel-title">Mau ke mana hari ini?</h2>
                <p class="panel-subtitle">Cari ruangan, lihat fasilitas, dan temukan lokasinya pada denah sekolah.</p>
            </div>

            <div class="visitor-search-wrap">
                <form id="visitor-search-form" class="visitor-search" role="search">
                    <div class="visitor-search-field">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                        <input id="visitor-search" type="search" placeholder="Cari aula, lab, perpustakaan..." autocomplete="off" aria-label="Cari ruangan" aria-autocomplete="list" aria-controls="visitor-search-results" aria-expanded="false">
                        <button type="button" id="visitor-search-clear" class="visitor-search-clear" aria-label="Hapus pencarian" title="Hapus pencarian">×</button>
                    </div>
                    <button class="visitor-search-submit" type="submit">Cari</button>
                </form>
                <div id="visitor-search-results" class="visitor-search-results" role="listbox" aria-label="Hasil pencarian ruangan"></div>
            </div>

            <div class="filter-heading"><label for="visitor-floor">Pilih lantai</label><span>FILTER</span></div>
            <select id="visitor-floor" class="visitor-select">
                <option value="all" selected>Semua lantai</option>
                @foreach ($floors as $floor)
                    <option value="{{ $floor }}">{{ $floor }}</option>
                @endforeach
            </select>

            <div class="filter-heading"><span>Jenis lokasi</span><span id="category-hint">PILIH KATEGORI</span></div>
            <div class="category-filters" role="group" aria-label="Filter jenis ruangan">
                <button type="button" class="category-chip active" data-category-filter="all" aria-pressed="true">Semua</button>
                <button type="button" class="category-chip" data-category-filter="class" aria-pressed="false">Kelas</button>
                <button type="button" class="category-chip" data-category-filter="lab" aria-pressed="false">Laboratorium</button>
                <button type="button" class="category-chip" data-category-filter="office" aria-pressed="false">Kantor & layanan</button>
                <button type="button" class="category-chip" data-category-filter="facility" aria-pressed="false">Fasilitas</button>
                <button type="button" class="category-chip" data-category-filter="other" aria-pressed="false">Lainnya</button>
            </div>

            <div class="visitor-stats" aria-label="Ringkasan denah">
                <div class="visitor-stat"><strong>{{ $rooms->count() }}</strong><span>Ruangan</span></div>
                <div class="visitor-stat"><strong>{{ $floors->count() }}</strong><span>Lantai</span></div>
                <div class="visitor-stat"><strong>{{ $elements->where('type', 'area')->count() }}</strong><span>Area</span></div>
            </div>

            <div class="room-list-heading">
                <h3>DAFTAR LOKASI</h3>
                <span id="visitor-room-count" class="room-count">{{ $rooms->count() }} lokasi</span>
            </div>
            <div id="visitor-room-list" class="visitor-room-list">
                <?php if ($rooms->isEmpty()): ?>
                    <div class="visitor-empty">Belum ada data ruangan.</div>
                <?php else: ?>
                    <?php foreach ($rooms as $room): ?>
                    @php
                        $roomSearchText = mb_strtolower(($room->name ?? '') . ' ' . ($room->function ?? '') . ' ' . ($room->code ?? ''), 'UTF-8');
                        $roomCategory = preg_match('/laboratorium|\blab\b/i', $roomSearchText) ? 'lab'
                            : (preg_match('/kelas|\br\.?\s*\d+|ruang belajar/i', $roomSearchText) ? 'class'
                            : (preg_match('/aula|lapangan|parkir|taman|gerbang|tugu|basket|upacara|pos\s*satpam|padmasana|sepeda|gudang|kantin|perpustakaan|koperasi|uks|pramuka/i', $roomSearchText) ? 'facility'
                            : (preg_match('/guru|kepsek|kepala sekolah|tata usaha|\btu\b|administrasi/i', $roomSearchText) ? 'office' : 'other')));
                        $roomIcon = match ($roomCategory) { 'lab' => '🧪', 'class' => '📚', 'office' => '🗂️', 'facility' => '🏫', default => '📍' };
                    @endphp
                    <button
                        type="button"
                        class="visitor-room-item"
                        data-room-item
                        data-room-id="{{ $room->id }}"
                        data-room-name="{{ $room->name }}"
                        data-room-code="{{ $room->code ?? '' }}"
                        data-room-floor="{{ $room->floor ?? 'Lantai 1' }}"
                        data-room-function="{{ $room->function ?? '' }}"
                        data-room-capacity="{{ $room->capacity ?? '' }}"
                        data-room-description="{{ $room->description ?? '' }}"
                        data-room-photo="{{ $room->photo_path ? asset('storage/' . $room->photo_path) : '' }}"
                        data-room-facilities="{{ implode('||', $room->facilities ?? []) }}"
                        data-room-category="{{ $roomCategory }}"
                    >
                        @if ($room->photo_path)
                            <img class="room-item-photo" src="{{ asset('storage/' . $room->photo_path) }}" alt="" loading="lazy">
                        @else
                            <span class="room-item-icon" aria-hidden="true">{{ $roomIcon }}</span>
                        @endif
                        <span class="room-item-copy">
                            <strong>{{ $room->name }}</strong>
                            <small>{{ $room->function ?: 'Lokasi sekolah' }} · {{ $room->floor ?: 'Lantai 1' }}</small>
                        </span>
                        <span class="room-item-arrow" aria-hidden="true">›</span>
                    </button>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <p class="visitor-panel-tip">Pilih lokasi dari daftar atau denah. Gunakan tombol + / − untuk memperbesar dan memperkecil.</p>
        </aside>

        <section class="visitor-map-card" id="visitor-map-card">
            <div class="map-card-top">
                <div class="map-heading">
                    <div class="map-heading-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="20" height="20"><path d="M3 20h18M5 20V8l7-5 7 5v12M9 20v-6h6v6M9 9h.01M15 9h.01"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h2>Denah Sekolah</h2>
                        <p id="map-subtitle">Peta interaktif {{ $map->name }}</p>
                    </div>
                </div>
                <div class="visitor-floor-indicator" role="status" aria-live="polite" aria-atomic="true">
                    <span class="visitor-floor-indicator-icon" aria-hidden="true">⌂</span>
                    <span class="visitor-floor-indicator-copy">
                        <small>DENAH YANG SEDANG DITAMPILKAN</small>
                        <strong id="visitor-active-floor-label">Semua Lantai</strong>
                    </span>
                </div>
                <div class="map-card-actions">
                    <button type="button" id="toggle-labels" class="map-tool-button" aria-pressed="true" title="Tampilkan/sembunyikan label">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h10M4 18h16"/></svg><span class="map-tool-label">Label</span>
                    </button>
                    <button type="button" id="toggle-contrast" class="map-tool-button" aria-pressed="false" title="Mode kontras tinggi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18z"/></svg><span class="map-tool-label">Kontras</span>
                    </button>
                    <button type="button" id="map-fullscreen" class="map-tool-button map-landscape-button" title="Buka denah dalam tampilan landscape">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M3 16v3a2 2 0 0 0 2 2h3"/></svg><span class="map-tool-label">Landscape</span>
                    </button>
                    <button type="button" id="visitor-landscape-exit" class="visitor-landscape-exit" aria-label="Kembalikan tampilan denah ke portrait" hidden>↩ Tampilan biasa</button>
                </div>
            </div>

            <div class="visitor-floor-key" aria-label="Penanda ruangan lantai dua">
                <span class="visitor-floor-key-item"><b>L2</b><span>Ruangan di lantai 2</span></span>
                <small>Ruangan tanpa tanda berada di lantai 1.</small>
            </div>

            <section id="visitor-room-detail" class="visitor-detail visitor-detail-docked" hidden aria-live="polite">
                <div class="detail-topline">
                    <div class="detail-heading-content">
                        <img id="detail-photo" class="detail-photo" src="" alt="" hidden>
                        <div class="min-w-0">
                            <p class="detail-eyebrow">Lokasi yang dipilih</p>
                            <h3 id="detail-name" class="detail-title">-</h3>
                        </div>
                    </div>
                    <button id="detail-close" type="button" class="detail-close" aria-label="Tutup detail">×</button>
                </div>
                <div class="detail-grid">
                    <div class="detail-cell detail-floor-cell"><small>LANTAI LOKASI</small><strong id="detail-floor">—</strong><span class="detail-floor-context">Lantai ruangan yang dipilih</span></div>
                    <div class="detail-cell"><small>Fungsi</small><strong id="detail-function">—</strong></div>
                    <div class="detail-cell"><small>Kapasitas</small><strong id="detail-capacity">—</strong></div>
                </div>
                <p id="detail-description" class="detail-description" hidden></p>
                <div id="detail-facilities" class="detail-facilities" hidden aria-label="Fasilitas ruangan"></div>
                <div class="detail-actions">
                    <button id="detail-share" type="button" class="detail-action primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/></svg>
                        Bagikan lokasi
                    </button>
                    <button id="detail-reset" type="button" class="detail-action">Lihat semua</button>
                </div>
                <p id="detail-copy-status" class="detail-copy-status" aria-live="polite"></p>
            </section>

            <div class="visitor-map-viewport" id="visitor-map-viewport" style="--visitor-map-aspect: {{ max(1, (int) $canvasWidth) }} / {{ max(1, (int) $canvasHeight) }}; --visitor-map-ratio: {{ number_format(max(1, (int) $canvasWidth) / max(1, (int) $canvasHeight), 6, '.', '') }};">
                <div class="map-canvas-caption" hidden aria-hidden="true"><i></i><span id="canvas-caption-text">Pilih ruangan untuk melihat lokasinya</span><small class="map-mobile-hint">· Cubit untuk zoom</small></div>
                <svg id="visitor-map" viewBox="0 0 {{ $canvasWidth }} {{ $canvasHeight }}" role="img" aria-label="Denah digital sekolah">
                    @php
                        $visitorBackgroundStyle = in_array($map->digital_background_style ?? 'plain', ['soft-grid', 'plain', 'blueprint', 'paper', 'image'], true)
                            ? ($map->digital_background_style ?? 'plain') : 'soft-grid';
                        $visitorBackgroundBase = match ($visitorBackgroundStyle) {
                            'plain' => '#ffffff',
                            'blueprint' => '#edf4ff',
                            'paper' => '#fbf7ef',
                            default => '#f8fafc',
                        };
                        $visitorBackgroundMinor = match ($visitorBackgroundStyle) {
                            'blueprint' => '#d9e6f8',
                            'paper' => '#eee6d8',
                            default => '#e7edf5',
                        };
                        $visitorBackgroundMajor = match ($visitorBackgroundStyle) {
                            'blueprint' => '#c6d8f0',
                            'paper' => '#e4dac9',
                            default => '#d9e2ee',
                        };
                    @endphp
                    <rect x="0" y="0" width="{{ $canvasWidth }}" height="{{ $canvasHeight }}" fill="{{ $visitorBackgroundBase }}" />
                    @if ($visitorBackgroundStyle === 'image' && $map->digital_background_image)
                        <image href="{{ asset('storage/' . $map->digital_background_image) }}" x="0" y="0" width="1200" height="700" preserveAspectRatio="xMidYMid slice" opacity="0.24" pointer-events="none" />
                    @endif
                    @if (in_array($visitorBackgroundStyle, ['soft-grid', 'blueprint', 'paper'], true))
                        <defs>
                            <pattern id="visitor-minor-grid" width="25" height="25" patternUnits="userSpaceOnUse">
                                <path d="M 25 0 L 0 0 0 25" fill="none" stroke="{{ $visitorBackgroundMinor }}" stroke-width=".8" />
                            </pattern>
                            <pattern id="visitor-major-grid" width="125" height="125" patternUnits="userSpaceOnUse">
                                <rect width="125" height="125" fill="url(#visitor-minor-grid)" />
                                <path d="M 125 0 L 0 0 0 125" fill="none" stroke="{{ $visitorBackgroundMajor }}" stroke-width="1.1" />
                            </pattern>
                        </defs>
                        <rect x="0" y="0" width="{{ $canvasWidth }}" height="{{ $canvasHeight }}" fill="url(#visitor-major-grid)" />
                    @endif

                    {{-- Room lama yang belum memiliki geometri digital --}}
                    @foreach ($legacyRooms as $room)
                        @if (is_numeric($room->x) && is_numeric($room->y) && is_numeric($room->width) && is_numeric($room->height) && (float) $room->width > 0 && (float) $room->height > 0)
                            @php
                                $legacyX = ((float) $room->x / 100) * 1200;
                                $legacyY = ((float) $room->y / 100) * 700;
                                $legacyWidth = max(((float) $room->width / 100) * 1200, 20);
                                $legacyHeight = max(((float) $room->height / 100) * 700, 20);
                                $legacyText = strtolower(($room->name ?? '') . ' ' . ($room->code ?? '') . ' ' . ($room->function ?? ''));
                                $isOutdoor = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padmasana|sepeda/i', $legacyText) === 1;
                            @endphp
                            <g class="visitor-legacy-room {{ $isOutdoor ? 'outdoor' : '' }}" data-room-shape data-room-id="{{ $room->id }}" data-floor="{{ $room->floor ?? 'Lantai 1' }}" tabindex="0" role="button" aria-label="{{ $room->name }}">
                                <rect x="{{ $legacyX }}" y="{{ $legacyY }}" width="{{ $legacyWidth }}" height="{{ $legacyHeight }}" rx="4" />
                                @if ($room->label_visible ?? true)
                                    <text class="digital-map-label" x="{{ $legacyX + ($legacyWidth / 2) }}" y="{{ $legacyY + ($legacyHeight / 2) }}">{{ $room->name }}</text>
                                @endif
                            </g>
                        @endif
                    @endforeach

                    @foreach ($elements as $element)
                        @if ($element->type === 'area' && is_array($element->points) && count($element->points) >= 3)
                            <polygon class="visitor-area" data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}" data-room-id="{{ $element->room_id ?? '' }}" data-element-id="{{ $element->id }}" points="@foreach ($element->points as $point){{ $point[0] }},{{ $point[1] }} @endforeach" fill="{{ $element->fill ?? 'rgba(34, 197, 94, 0.16)' }}" stroke="{{ $element->stroke ?? '#159957' }}" stroke-width="{{ min((float) ($element->stroke_width ?? 2), 3.5) }}" />
                        @elseif ($element->type === 'room' && $element->room)
                            <g class="visitor-room-shape" data-room-shape data-room-id="{{ $element->room_id }}" data-element-id="{{ $element->id }}" data-geometry-x="{{ $element->x ?? 0 }}" data-geometry-y="{{ $element->y ?? 0 }}" data-geometry-width="{{ $element->width ?? 100 }}" data-geometry-height="{{ $element->height ?? 60 }}" data-floor="{{ $element->room->floor ?? ($element->floor ?? 'Lantai 1') }}" tabindex="0" role="button" aria-label="{{ $element->room->name }}">
                                <rect class="digital-room-base-rect" x="{{ $element->x ?? 0 }}" y="{{ $element->y ?? 0 }}" width="{{ $element->width ?? 100 }}" height="{{ $element->height ?? 60 }}" rx="4" style="fill:#bfdbfe;fill-opacity:.86;stroke:#2563eb;stroke-width:2" />
                                <g class="visitor-room-art-layer" data-room-art-layer="1">
                                    @php
                                        $visitorRoomDesignAsset = $digitalDesignsById->get((int) data_get($element->metadata, 'design_asset_id'));
                                    @endphp
                                    @if ($visitorRoomDesignAsset)
                                        @include('admin.digital-map.partials.custom-design-art', ['designAsset' => $visitorRoomDesignAsset, 'x' => $element->x ?? 0, 'y' => $element->y ?? 0, 'width' => $element->width ?? 100, 'height' => $element->height ?? 60, 'rotation' => data_get($element->metadata, 'design_rotation', 0), 'scale' => data_get($element->metadata, 'design_scale', 1), 'offsetX' => data_get($element->metadata, 'design_offset_x', 0), 'offsetY' => data_get($element->metadata, 'design_offset_y', 0), 'opacity' => data_get($element->metadata, 'design_opacity', 1), 'fit' => data_get($element->metadata, 'design_fit', 'cover'), 'elementId' => 'visitor-room-' . $element->id])
                                    @else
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
                                            'elementId' => 'visitor-room-' . $element->id,
                                        ])
                                    @endif
                                </g>
                                <rect class="design-outline" x="{{ $element->x ?? 0 }}" y="{{ $element->y ?? 0 }}" width="{{ $element->width ?? 100 }}" height="{{ $element->height ?? 60 }}" rx="4" fill="none" stroke="#2563eb" stroke-width="2" pointer-events="none" />
                                @if ($element->room?->label_visible ?? data_get($element->metadata, 'show_label', true))
                                    <text class="digital-map-label" x="{{ ($element->x ?? 0) + (($element->width ?? 100) / 2) }}" y="{{ ($element->y ?? 0) + (($element->height ?? 60) / 2) }}">{{ $element->room->name }}</text>
                                @endif
                            </g>
                        @elseif ($element->type === 'wall' && is_array($element->points) && count($element->points) >= 2)
                            @php
                                $visitorWallWidth = min((float) ($element->stroke_width ?? 3.5), 3.5);
                                if ($element->room && is_numeric($element->room->width) && is_numeric($element->room->height)) {
                                    $visitorRoomMinSidePx = min((float) $element->room->width * 12, (float) $element->room->height * 7);
                                    $visitorWallWidth = min($visitorWallWidth, $visitorRoomMinSidePx < 36 ? 1.15 : ($visitorRoomMinSidePx < 58 ? 1.55 : ($visitorRoomMinSidePx < 82 ? 2.1 : 3.5)));
                                }
                            @endphp
                            @if (count($element->points) >= 3)
                                <polygon class="visitor-wall" data-element-id="{{ $element->id }}" data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}" data-room-id="{{ $element->room_id ?? '' }}" points="@foreach ($element->points as $point){{ $point[0] }},{{ $point[1] }} @endforeach" style="--map-wall-fill:{{ $element->fill ?? '#374151' }};--map-wall-stroke:{{ $element->stroke ?? '#111827' }};--map-wall-width:{{ $visitorWallWidth }}" />
                            @else
                                <line class="visitor-wall" data-element-id="{{ $element->id }}" data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}" data-room-id="{{ $element->room_id ?? '' }}" x1="{{ $element->points[0][0] }}" y1="{{ $element->points[0][1] }}" x2="{{ $element->points[1][0] }}" y2="{{ $element->points[1][1] }}" style="--map-wall-stroke:{{ $element->stroke ?? '#374151' }};--map-wall-width:{{ $visitorWallWidth }}" />
                            @endif
                        @elseif (in_array($element->type, ['corridor', 'stairs', 'facility', 'label'], true) && $element->x !== null && $element->y !== null)
                            @php
                                /* data-dsm-facility-label-fallback */
                                $visitorElementName = trim((string) ($element->name ?? ''));
                                if ($visitorElementName === '') $visitorElementName = trim((string) data_get($element->metadata, 'label', ''));
                                if ($visitorElementName === '') $visitorElementName = trim((string) data_get($element->metadata, 'name', ''));
                                if ($visitorElementName === '') $visitorElementName = trim((string) ($element->room?->name ?? ''));
                                $visitorElementText = strtolower($visitorElementName . ' ' . (string) data_get($element->metadata, 'description', ''));
                                $visitorOutdoor = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padmasana|sepeda/i', $visitorElementText) === 1;
                                $visitorElementClass = match ($element->type) {
                                    'facility' => $visitorOutdoor ? 'visitor-facility outdoor' : 'visitor-facility indoor',
                                    'corridor' => 'visitor-corridor',
                                    'stairs' => 'visitor-stairs',
                                    default => 'visitor-label',
                                };
                                $visitorX = (float) $element->x;
                                $visitorY = (float) $element->y;
                                $visitorWidth = max(8.0, (float) ($element->width ?? 80));
                                $visitorHeight = max(8.0, (float) ($element->height ?? 40));
                                // Gunakan footprint tangga persegi yang sama dengan editor digital.
                                // Pusat dipertahankan dan sisi terpanjang menjadi ukuran visual bersama.
                                if ($element->type === 'stairs') {
                                    $stairSize = max(16.0, max($visitorWidth, $visitorHeight));
                                    $visitorX += ($visitorWidth - $stairSize) / 2;
                                    $visitorY += ($visitorHeight - $stairSize) / 2;
                                    $visitorWidth = $stairSize;
                                    $visitorHeight = $stairSize;
                                }
                                $visitorCenterX = $visitorX + ($visitorWidth / 2);
                                $visitorCenterY = $visitorY + ($visitorHeight / 2);
                                $visitorRotation = (float) data_get($element->metadata, 'shape_rotation', 0);
                                $visitorShapeTransform = in_array($element->type, ['corridor', 'stairs'], true) && abs($visitorRotation) > .001
                                    ? 'rotate(' . $visitorRotation . ' ' . $visitorCenterX . ' ' . $visitorCenterY . ')'
                                    : null;
                            @endphp
                            <g class="{{ $visitorElementClass }}" data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}" data-room-id="{{ $element->room_id ?? '' }}" data-element-id="{{ $element->id }}" data-geometry-x="{{ $visitorX }}" data-geometry-y="{{ $visitorY }}" data-geometry-width="{{ $visitorWidth }}" data-geometry-height="{{ $visitorHeight }}" @if($visitorShapeTransform) transform="{{ $visitorShapeTransform }}" @endif>
                                @if ($element->type !== 'label')
                                    <rect class="{{ $element->type === 'facility' ? 'digital-room-base-rect' : ($element->type === 'stairs' ? 'digital-stairs-hitbox' : ($element->type === 'corridor' ? 'digital-corridor-hitbox' : '')) }}" x="{{ $visitorX }}" y="{{ $visitorY }}" width="{{ $visitorWidth }}" height="{{ $visitorHeight }}" rx="0" @if(in_array($element->type, ['corridor', 'stairs'], true)) fill="transparent" stroke="none" pointer-events="all" @endif />
                                @endif
                                @if ($element->type === 'corridor')
                                    <g class="digital-corridor-artwork" transform="translate({{ $visitorX }} {{ $visitorY }}) scale({{ $visitorWidth / 190 }} {{ $visitorHeight / 58 }})">
                                        <path class="digital-corridor-mark" d="M 8 13 H 182 M 8 45 H 182 M 32 29 H 158 M 144 18 L 158 29 L 144 40" />
                                    </g>
                                @elseif ($element->type === 'stairs')
                                    <g class="digital-stairs-artwork" transform="translate({{ $visitorX }} {{ $visitorY }}) scale({{ $visitorWidth / 170 }} {{ $visitorHeight / 170 }})">
                                        <path class="digital-stairs-solid" d="M 30 146 H 51 V 125 H 72 V 104 H 93 V 83 H 114 V 62 H 135 V 41 H 164 V 68 L 57 166 H 30 Z" />
                                        <path class="digital-stairs-arrows" d="M 69 50 L 94 25 M 79 25 H 94 V 40 M 46 95 L 21 120 M 21 105 V 120 H 36" />
                                    </g>
                                @endif
                                @if ($element->type === 'facility')
                                    @php
                                        $visitorFacilityDesignAsset = $digitalDesignsById->get((int) data_get($element->metadata, 'design_asset_id'));
                                    @endphp
                                    @if ($visitorFacilityDesignAsset)
                                        @include('admin.digital-map.partials.custom-design-art', ['designAsset' => $visitorFacilityDesignAsset, 'x' => $element->x, 'y' => $element->y, 'width' => $element->width ?? 80, 'height' => $element->height ?? 40, 'rotation' => data_get($element->metadata, 'design_rotation', 0), 'scale' => data_get($element->metadata, 'design_scale', 1), 'offsetX' => data_get($element->metadata, 'design_offset_x', 0), 'offsetY' => data_get($element->metadata, 'design_offset_y', 0), 'opacity' => data_get($element->metadata, 'design_opacity', 1), 'fit' => data_get($element->metadata, 'design_fit', 'cover'), 'elementId' => 'visitor-facility-' . $element->id])
                                    @else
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
                                            'elementId' => 'visitor-facility-' . $element->id,
                                        ])
                                    @endif
                                    <rect x="{{ $element->x }}" y="{{ $element->y }}" width="{{ $element->width ?? 80 }}" height="{{ $element->height ?? 40 }}" rx="4" fill="none" stroke="{{ $visitorOutdoor ? '#209b61' : '#6684b4' }}" stroke-width="1.8" pointer-events="none" />
                                @endif
                                @php
                                    /* data-dsm-facility-label-visibility */
                                    $visitorElementLabelVisible = data_get($element->metadata, 'show_label');
                                    if ($visitorElementLabelVisible === null) {
                                        $visitorElementLabelVisible = $element->type === 'facility'
                                            ? true
                                            : ($element->room?->label_visible ?? true);
                                    }
                                    if (in_array($element->type, ['corridor', 'stairs'], true)) $visitorElementLabelVisible = false;
                                @endphp
                                @if ($visitorElementName !== '' && $visitorElementLabelVisible)
                                    <text class="digital-map-label" x="{{ $visitorCenterX }}" y="{{ $visitorCenterY }}" text-anchor="middle" dominant-baseline="central" font-size="11">{{ $visitorElementName }}</text>
                                @endif
                            </g>
                        @endif
                    @endforeach

                    {{-- Pintu dan bukaan memakai simbol daun pintu + busur; bukaan diberi aksen hijau. --}}
                    @foreach ($openings as $opening)
                        @php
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
                                $openingMidX = ($openingX1 + $openingX2) / 2;
                                $openingMidY = ($openingY1 + $openingY2) / 2;
                                $openingImageWidth = max(16, min(42, $doorLength * .9));
                                $openingImageHeight = 18;
                                $openingImageAngle = rad2deg(atan2($doorDy, $doorDx));
                                $openingAssetSettings = is_array($openingDesignAsset->settings ?? null) ? $openingDesignAsset->settings : [];
                                $openingAssetScale = max(0.5, min(3, (float) ($openingAssetSettings['scale'] ?? 1)));
                                $openingAssetOffsetX = max(-40, min(40, (float) ($openingAssetSettings['offset_x'] ?? 0)));
                                $openingAssetOffsetY = max(-40, min(40, (float) ($openingAssetSettings['offset_y'] ?? 0)));
                                $openingAssetRotation = (float) ($openingAssetSettings['rotation'] ?? 0);
                                $openingAssetOpacity = max(0.15, min(1, (float) ($openingAssetSettings['opacity'] ?? 1)));
                                $openingAssetFit = in_array(($openingAssetSettings['fit'] ?? 'cover'), ['cover', 'contain', 'stretch'], true) ? ($openingAssetSettings['fit'] ?? 'cover') : 'cover';
                                $openingAssetPreserve = $openingAssetFit === 'contain' ? 'xMidYMid meet' : ($openingAssetFit === 'stretch' ? 'none' : 'xMidYMid slice');
                                $openingAssetTransform = 'translate(' . (($openingImageWidth * $openingAssetOffsetX) / 100) . ' ' . (($openingImageHeight * $openingAssetOffsetY) / 100) . ') translate(' . $openingMidX . ' ' . $openingMidY . ') rotate(' . ($openingImageAngle + $openingAssetRotation) . ') scale(' . $openingAssetScale . ') translate(-' . $openingMidX . ' -' . $openingMidY . ')';
                            }
                        @endphp
                        @if ($openingX1 !== null)
                            @if ($isDoorSymbol)
                                    <g class="map-door-symbol {{ $openingType === 'opening' ? 'is-opening' : '' }} {{ $openingDesignAsset ? 'has-custom-door-art' : '' }}" style="--door-gap-width: {{ $openingDoorGapWidth }}; --door-leaf-width: {{ $openingDoorLeafWidth }}; --door-arc-width: {{ $openingDoorArcWidth }};" data-door-design="{{ in_array($opening->design ?? 'standard', ['standard','sliding','double','folding','gate','glass','shutter'], true) ? ($opening->design ?? 'standard') : 'standard' }}" data-floor="{{ $opening->room?->floor ?? 'Lantai 1' }}" aria-label="{{ $openingType === 'gate' ? 'Gerbang' : ($openingType === 'opening' ? 'Bukaan' : 'Pintu') }} {{ $opening->room?->name ?? '' }}">
                                    <title>{{ $openingType === 'gate' ? 'Gerbang' : ($openingType === 'opening' ? 'Bukaan' : 'Pintu') }}{{ $opening->room?->name ? ' — ' . $opening->room->name : '' }}</title>
                                    @if ($openingDesignAsset)
                                        <image class="map-door-custom-art" href="{{ asset('storage/' . $openingDesignAsset->path) }}" x="{{ $openingMidX - ($openingImageWidth / 2) }}" y="{{ $openingMidY - ($openingImageHeight / 2) }}" width="{{ $openingImageWidth }}" height="{{ $openingImageHeight }}" preserveAspectRatio="{{ $openingAssetPreserve }}" opacity="{{ $openingAssetOpacity }}" transform="{{ $openingAssetTransform }}" />
                                    @endif
                                    {{-- Keep the visitor marker identical to the default door icon in the admin SVG. --}}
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
                                </g>
                            @else
                                <line class="visitor-opening" data-floor="{{ $opening->room?->floor ?? 'Lantai 1' }}" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}" />
                            @endif
                        @endif
                    @endforeach

                    {{-- Data dari tabel doors lama juga menggunakan simbol pintu. --}}
                    @foreach ($doors as $door)
                        @php
                            $doorX1 = (float) $door->x1 * 12;
                            $doorY1 = (float) $door->y1 * 7;
                            $doorX2 = (float) $door->x2 * 12;
                            $doorY2 = (float) $door->y2 * 7;
                            $doorDx = $doorX2 - $doorX1;
                            $doorDy = $doorY2 - $doorY1;
                            $doorLength = max(0.001, hypot($doorDx, $doorDy));
                            $doorSymbolLength = 11.0;
                            $doorSide = strtolower((string) ($door->side ?? 'top'));
                            // Keep the visitor renderer geometrically identical to the admin editor:
                            // calculate a true perpendicular normal, then orient it by the saved side.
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
                            $doorSlideAX1 = $doorX1 + ($doorNormalX * $doorOffset); $doorSlideAY1 = $doorY1 + ($doorNormalY * $doorOffset);
                            $doorSlideAX2 = $doorMidX + ($doorNormalX * $doorOffset); $doorSlideAY2 = $doorMidY + ($doorNormalY * $doorOffset);
                            $doorSlideBX1 = $doorMidX - ($doorNormalX * $doorOffset); $doorSlideBY1 = $doorMidY - ($doorNormalY * $doorOffset);
                            $doorSlideBX2 = $doorX2 - ($doorNormalX * $doorOffset); $doorSlideBY2 = $doorY2 - ($doorNormalY * $doorOffset);
                            $doorFoldingPath = 'M ' . $doorX1 . ' ' . $doorY1 . ' L ' . ($doorMidX + $doorNormalX * $doorSymbolLength) . ' ' . ($doorMidY + $doorNormalY * $doorSymbolLength) . ' L ' . $doorX2 . ' ' . $doorY2;
                            $doorDesignAsset = $digitalDesignsById->get((int) ($door->design_asset_id ?? 0));
                            $doorImageWidth = 24;
                            $doorImageHeight = 16;
                            $doorImageAngle = rad2deg(atan2($doorDy, $doorDx));
                            $doorAssetSettings = is_array($doorDesignAsset->settings ?? null) ? $doorDesignAsset->settings : [];
                            $doorAssetScale = max(0.5, min(5, (float) ($doorAssetSettings['scale'] ?? 1)));
                            $doorAssetOffsetX = max(-100, min(100, (float) ($doorAssetSettings['offset_x'] ?? 0)));
                            $doorAssetOffsetY = max(-100, min(100, (float) ($doorAssetSettings['offset_y'] ?? 0)));
                            $doorAssetRotation = (float) ($doorAssetSettings['rotation'] ?? 0);
                            $doorAssetOpacity = max(0.15, min(1, (float) ($doorAssetSettings['opacity'] ?? 1)));
                            $doorAssetFit = in_array(($doorAssetSettings['fit'] ?? 'cover'), ['cover', 'contain', 'stretch'], true) ? ($doorAssetSettings['fit'] ?? 'cover') : 'cover';
                            $doorAssetPreserve = $doorAssetFit === 'contain' ? 'xMidYMid meet' : ($doorAssetFit === 'stretch' ? 'none' : 'xMidYMid slice');
                            $doorAssetTransform = 'translate(' . (($doorImageWidth * $doorAssetOffsetX) / 100) . ' ' . (($doorImageHeight * $doorAssetOffsetY) / 100) . ') translate(' . $doorMidX . ' ' . $doorMidY . ') rotate(' . ($doorImageAngle + $doorAssetRotation) . ') scale(' . $doorAssetScale . ') translate(-' . $doorMidX . ' -' . $doorMidY . ')';
                        @endphp
                        <g class="map-door-symbol {{ $doorDesignAsset ? 'has-custom-door-art' : '' }}" style="--door-gap-width: {{ $doorGapWidth }}; --door-leaf-width: {{ $doorLeafWidth }}; --door-arc-width: {{ $doorArcWidth }};" data-door-design="{{ $door->design ?? 'standard' }}" data-floor="{{ $door->room?->floor ?? 'Lantai 1' }}" aria-label="Pintu {{ $door->room?->name ?? '' }}">
                            <title>Pintu{{ $door->room?->name ? ' — ' . $door->room->name : '' }}</title>
                            @if ($doorDesignAsset)
                                <image class="map-door-custom-art" href="{{ asset('storage/' . $doorDesignAsset->path) }}" x="{{ $doorMidX - ($doorImageWidth / 2) }}" y="{{ $doorMidY - ($doorImageHeight / 2) }}" width="{{ $doorImageWidth }}" height="{{ $doorImageHeight }}" preserveAspectRatio="{{ $doorAssetPreserve }}" opacity="{{ $doorAssetOpacity }}" transform="{{ $doorAssetTransform }}" />
                            @endif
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
                        </g>
                    @endforeach
                </svg>
            </div>
            <div class="visitor-map-utility-row">
                <div class="visitor-zoom" role="group" aria-label="Kontrol pembesaran denah">
                    <button type="button" id="visitor-zoom-out" aria-label="Perkecil denah" title="Perkecil">−</button>
                    <span id="visitor-zoom-level" aria-live="polite">100%</span>
                    <button type="button" id="visitor-zoom-in" aria-label="Perbesar denah" title="Perbesar">+</button>
                    <button type="button" id="visitor-zoom-reset" aria-label="Atur ulang tampilan denah" title="Atur ulang tampilan">↺</button>
                </div>
            </div>

            <div class="visitor-legend" aria-label="Keterangan denah">
                <span class="visitor-legend-item"><i class="legend-swatch" style="background:#dceafe;border-color:#2f5fab"></i> Ruangan</span>
                <span class="visitor-legend-item"><i class="legend-swatch" style="background:#c9f6dc;border-color:#209b61;border-style:dashed"></i> Area luar</span>
                <span class="visitor-legend-item"><i class="legend-line" style="background:#34435a;height:5px"></i> Dinding</span>
                <span class="visitor-legend-item"><svg viewBox="0 0 28 18" width="25" height="17" aria-hidden="true"><path d="M3 15 A12 12 0 0 1 15 3" fill="none" stroke="#159957" stroke-width="1.5" stroke-dasharray="2 2.5"/><path d="M3 15V3" stroke="#159957" stroke-width="2.2" stroke-linecap="round"/><path d="M3 15H15" stroke="#fff" stroke-width="4"/></svg> Bukaan</span>
                <span class="visitor-legend-item">
                    <svg viewBox="0 0 28 18" width="25" height="17" aria-hidden="true"><path d="M3 15 A12 12 0 0 1 15 3" fill="none" stroke="#1682c4" stroke-width="1.5" stroke-dasharray="2 2"/><path d="M3 15V3" stroke="#1682c4" stroke-width="2.5" stroke-linecap="round"/><path d="M3 15H15" stroke="#fff" stroke-width="4"/></svg> Pintu
                </span>
            </div>
        </section>
    </main>
    <footer class="visitor-footer">Digital School Map · SMP Negeri 2 Denpasar</footer>

    <div id="visitor-share-modal" class="visitor-share-modal" hidden role="dialog" aria-modal="true" aria-labelledby="visitor-share-title">
        <button type="button" class="visitor-share-backdrop" data-close-visitor-share aria-label="Tutup dialog berbagi"></button>
        <section class="visitor-share-dialog">
            <header class="visitor-share-dialog-header">
                <div>
                    <span class="visitor-share-kicker">BAGIKAN DENAH SEKOLAH</span>
                    <h2 id="visitor-share-title">Pindai untuk membuka denah</h2>
                    <p id="visitor-share-description">QR ini membuka denah sekolah yang sedang aktif.</p>
                </div>
                <button type="button" id="visitor-share-close" class="visitor-share-close" aria-label="Tutup">×</button>
            </header>
            <div class="visitor-share-qr-frame">
                <div id="visitor-share-qr" class="visitor-share-qr" aria-live="polite">
                    <span class="visitor-share-qr-placeholder">Menyiapkan QR Code…</span>
                </div>
            </div>
            <p id="visitor-share-status" class="visitor-share-status" role="status">Menyiapkan QR Code…</p>
            <label class="visitor-share-link-label" for="visitor-share-url">Tautan pengunjung</label>
            <input id="visitor-share-url" class="visitor-share-url" type="url" readonly spellcheck="false">
            <p id="visitor-share-warning" class="visitor-share-warning" hidden>Alamat ini masih untuk pengujian. Setelah website dipasang pada domain hosting, buat QR baru untuk dibagikan secara permanen.</p>
            <div class="visitor-share-actions">
                <button type="button" id="visitor-share-copy" class="visitor-share-button visitor-share-button-secondary">Salin tautan</button>
                <button type="button" id="visitor-share-native" class="visitor-share-button visitor-share-button-secondary">Bagikan</button>
                <button type="button" id="visitor-share-download" class="visitor-share-button visitor-share-button-primary">Unduh QR PNG</button>
            </div>
        </section>
    </div>
</div>

<script>
(() => {
    'use strict';

    const svg = document.getElementById('visitor-map');
    const searchInput = document.getElementById('visitor-search');
    const searchForm = document.getElementById('visitor-search-form');
    const searchResults = document.getElementById('visitor-search-results');
    const floorSelect = document.getElementById('visitor-floor');
    const roomItems = [...document.querySelectorAll('[data-room-item]')];
    const roomShapes = [...document.querySelectorAll('[data-room-shape]')];
    const detailPanel = document.getElementById('visitor-room-detail');

    // Rotate only the map viewport on a portrait phone. The page header,
    // room list, footer and normal page scrolling remain in portrait layout.
    const visitorPortraitMobile = window.matchMedia('(max-width: 820px) and (orientation: portrait)');
    const visitorMapViewport = document.getElementById('visitor-map-viewport');
    const visitorLandscapeExit = document.getElementById('visitor-landscape-exit');
    let visitorLandscapeDismissed = false;
    function updateVisitorMapLandscapeSize() {
        if (!visitorMapViewport) return;
        const width = Math.max(1, visitorMapViewport.clientWidth);
        visitorMapViewport.style.setProperty('--visitor-map-inner-width', `${width}px`);
    }
    function syncVisitorAutoLandscape() {
        const active = visitorPortraitMobile.matches && !visitorLandscapeDismissed;
        visitorMapViewport?.classList.toggle('visitor-map-auto-landscape', active);
        if (visitorLandscapeExit) visitorLandscapeExit.hidden = !active;
        if (active) requestAnimationFrame(updateVisitorMapLandscapeSize);
        const landscapeButton = document.getElementById('map-fullscreen');
        landscapeButton?.classList.toggle('active', active);
        landscapeButton?.setAttribute('aria-pressed', active ? 'true' : 'false');
    }
    if (visitorMapViewport && typeof ResizeObserver !== 'undefined') {
        const visitorMapLandscapeObserver = new ResizeObserver(updateVisitorMapLandscapeSize);
        visitorMapLandscapeObserver.observe(visitorMapViewport);
    } else {
        window.addEventListener('resize', updateVisitorMapLandscapeSize, { passive: true });
    }
    visitorLandscapeExit?.addEventListener('click', () => {
        visitorLandscapeDismissed = true;
        syncVisitorAutoLandscape();
    });
    visitorPortraitMobile.addEventListener?.('change', () => {
        visitorLandscapeDismissed = false;
        syncVisitorAutoLandscape();
    });
    syncVisitorAutoLandscape();

    // L2 markers use the real Room floor from the side list as a fallback.
    // In Map 3 the legacy Room list is the source of truth (19 Lantai 2 Rooms).
    const visitorRoomFloorById = new Map(
        roomItems.map(item => [String(item.dataset.roomId), String(item.dataset.roomFloor || '').trim()])
    );
    const visitorSvgNamespace = 'http://www.w3.org/2000/svg';

    function isVisitorSecondFloor(value) {
        const floor = String(value || '').toLocaleLowerCase('id').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const compact = floor.replace(/[^a-z0-9]/g, '');
        return compact === 'lantai2' || compact === 'lantai02' || compact === 'lt2' || compact === 'lt02' || compact === '2';
    }

    function refreshVisitorRoomFloorBadge(roomShape) {
        if (!roomShape?.isConnected) return;
        roomShape.querySelector(':scope > .visitor-floor-badge')?.remove();

        const roomId = String(roomShape.dataset.roomId || '');
        const floorName = visitorRoomFloorById.get(roomId) || String(roomShape.dataset.floor || '').trim();
        if (!isVisitorSecondFloor(floorName)) return; // Lantai 1 stays unmarked.

        // Use only the Room's own base rectangle. getBBox() on the whole group
        // can include a long label/artwork and place the marker outside the Room.
        const baseRect = roomShape.querySelector(':scope > .digital-room-base-rect')
            || roomShape.querySelector(':scope > rect:not(.design-outline)')
            || roomShape.querySelector(':scope > rect');
        if (!baseRect) return;

        let bounds;
        try {
            const box = baseRect.getBBox();
            bounds = { x: box.x, y: box.y, width: box.width, height: box.height };
        } catch (_) {
            const x = Number(baseRect.getAttribute('x'));
            const y = Number(baseRect.getAttribute('y'));
            const width = Number(baseRect.getAttribute('width'));
            const height = Number(baseRect.getAttribute('height'));
            bounds = { x, y, width, height };
        }
        if (!bounds || !Number.isFinite(bounds.x) || !Number.isFinite(bounds.y) || bounds.width <= 0 || bounds.height <= 0) return;

        // A compact corner marker identifies the floor without hiding the
        // room label or artwork, including on the smallest rooms.
        const width = Math.min(34, Math.max(25, bounds.width * 0.48));
        const height = Math.min(18, Math.max(14, bounds.height * 0.31));
        const x = bounds.x + bounds.width - width - 3;
        const y = bounds.y + 3;

        const badge = document.createElementNS(visitorSvgNamespace, 'g');
        badge.classList.add('visitor-floor-badge');
        badge.setAttribute('aria-hidden', 'true');
        badge.setAttribute('pointer-events', 'none');
        badge.dataset.floorCode = 'L2';

        const rect = document.createElementNS(visitorSvgNamespace, 'rect');
        rect.setAttribute('x', String(x));
        rect.setAttribute('y', String(y));
        rect.setAttribute('width', String(width));
        rect.setAttribute('height', String(height));
        rect.setAttribute('rx', '3');
        rect.setAttribute('fill', '#087f72');
        rect.setAttribute('stroke', '#ffffff');
        rect.setAttribute('stroke-width', '1.25');
        badge.appendChild(rect);

        const text = document.createElementNS(visitorSvgNamespace, 'text');
        text.setAttribute('x', String(x + width / 2));
        text.setAttribute('y', String(y + height / 2));
        text.setAttribute('text-anchor', 'middle');
        text.setAttribute('dominant-baseline', 'central');
        text.setAttribute('font-size', '13');
        text.setAttribute('font-weight', '900');
        text.textContent = 'L2';
        badge.appendChild(text);

        const title = document.createElementNS(visitorSvgNamespace, 'title');
        title.textContent = `${floorName} · ${roomShape.getAttribute('aria-label') || roomShape.dataset.roomName || 'Ruangan'}`;
        badge.appendChild(title);
        roomShape.appendChild(badge);
    }

    roomShapes.forEach(refreshVisitorRoomFloorBadge);
    const canvasWidth = Number(@json($canvasWidth)) || 1400;
    const canvasHeight = Number(@json($canvasHeight)) || 800;
    const canvasAspect = canvasWidth / canvasHeight;
    const initialViewBox = { x: 0, y: 0, width: canvasWidth, height: canvasHeight };
    const isCompactVisitorMap = window.matchMedia('(max-width: 820px)').matches;
    const mobileOverviewZoom = 1.0;
    const mobileViewWidth = Math.min(canvasWidth, canvasWidth / mobileOverviewZoom);
    const mobileViewHeight = mobileViewWidth / canvasAspect;
    const viewBox = isCompactVisitorMap
        ? { x: (canvasWidth - mobileViewWidth) / 2, y: (canvasHeight - mobileViewHeight) / 2, width: mobileViewWidth, height: mobileViewHeight }
        : { ...initialViewBox };
    const zoomLabel = document.getElementById('visitor-zoom-level');
    const captionText = document.getElementById('canvas-caption-text');
    const categoryButtons = [...document.querySelectorAll('[data-category-filter]')];
    const visitorMapId = Number(@json($map->id));
    // A fresh homepage visit always starts with the complete school map.
    // Old saved visitor state must not silently hide rooms or change the floor filter.
    let activeRoomId = null;
    let activeCategory = 'all';
    let spacePressed = false;
    let panState = null;

    // Halaman pengunjung menerima geometri Room dari tab admin tanpa reload.
    // Storage-event menjadi fallback jika BroadcastChannel tidak tersedia.
    const processedVisitorRoomSyncIds = new Set();
    function receiveVisitorRoomGeometry(message) {
        if (!message || message.type !== 'room-geometry-saved') return;
        if (Number(message.mapId) !== visitorMapId) return;
        const syncId = String(message.syncId || '');
        if (syncId && processedVisitorRoomSyncIds.has(syncId)) return;
        if (syncId) {
            processedVisitorRoomSyncIds.add(syncId);
            if (processedVisitorRoomSyncIds.size > 40) processedVisitorRoomSyncIds.delete(processedVisitorRoomSyncIds.values().next().value);
        }
        applyVisitorRoomSync(message);
    }
    if ('BroadcastChannel' in window) {
        const visitorSyncChannel = new BroadcastChannel('dsm-map-room-sync');
        visitorSyncChannel.addEventListener('message', event => receiveVisitorRoomGeometry(event.data || {}));
    }
    window.addEventListener('storage', event => {
        if (event.key !== 'dsm-map-room-sync-event' || !event.newValue) return;
        try { receiveVisitorRoomGeometry(JSON.parse(event.newValue)); }
        catch (error) { console.warn('Pesan sinkronisasi Room pengunjung tidak valid.', error); }
    });

    const byId = (id) => roomItems.find((item) => String(item.dataset.roomId) === String(id));
    const roomShapesById = (id) => roomShapes.filter((shape) => String(shape.dataset.roomId) === String(id));
    const normalise = (value) => String(value || '').toLocaleLowerCase('id').normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    function fitVisitorLabel(textElement, rectElement, label) {
        if (!textElement || !rectElement) return;

        const x = Number(rectElement.getAttribute('x') || 0);
        const y = Number(rectElement.getAttribute('y') || 0);
        const width = Math.max(0, Number(rectElement.getAttribute('width') || 0));
        const height = Math.max(0, Number(rectElement.getAttribute('height') || 0));
        const centerX = x + width / 2;
        const centerY = y + height / 2;
        const fullLabel = String(label || textElement.textContent || '').trim().replace(/\s+/g, ' ');
        if (!fullLabel || width <= 0 || height <= 0) return;

        textElement.setAttribute('font-family', 'Arial, sans-serif');
        textElement.setAttribute('font-weight', '650');
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        textElement.setAttribute('aria-label', fullLabel);
        textElement.dataset.fullLabel = fullLabel;

        const measure = (value, fontSize) => {
            textElement.setAttribute('font-size', String(fontSize));
            textElement.style.fontSize = `${fontSize}px`;
            textElement.textContent = value;
            return textElement.getComputedTextLength
                ? textElement.getComputedTextLength()
                : value.length * fontSize * 0.56;
        };

        const buildLines = (maxWidth, fontSize) => {
            const output = [];
            let line = '';
            const words = fullLabel.split(' ');

            for (const word of words) {
                // Pecah kata yang panjang agar tidak memaksa keluar dari kotak.
                if (measure(word, fontSize) > maxWidth) {
                    if (line) {
                        output.push(line);
                        line = '';
                    }
                    let chunk = '';
                    for (const character of word) {
                        const next = chunk + character;
                        if (chunk && measure(next, fontSize) > maxWidth) {
                            output.push(chunk);
                            chunk = character;
                        } else {
                            chunk = next;
                        }
                    }
                    line = chunk;
                    continue;
                }

                const candidate = line ? `${line} ${word}` : word;
                if (!line || measure(candidate, fontSize) <= maxWidth) {
                    line = candidate;
                } else {
                    output.push(line);
                    line = word;
                }
            }
            if (line) output.push(line);
            return output;
        };

        const tryLayout = (vertical, minFontSize = 5.5) => {
            const availableWidth = Math.max(5, (vertical ? height : width) - 9);
            const availableHeight = Math.max(5, (vertical ? width : height) - 7);

            for (let fontSize = Math.min(10, availableWidth / 2.5, availableHeight / 1.2); fontSize >= minFontSize; fontSize -= 0.5) {
                const lineHeight = fontSize * 1.12;
                const maxLines = Math.max(1, Math.floor(availableHeight / lineHeight));
                const lines = buildLines(availableWidth, fontSize);
                if (lines.length <= maxLines && lines.every(line => measure(line, fontSize) <= availableWidth + 0.5)) {
                    return { vertical, fontSize, lines, lineHeight };
                }
            }
            return null;
        };

        // Utamakan horizontal. Bila tidak muat pada ukuran yang masih nyaman,
        // putar label 90 derajat; jika ruang tetap sempit, kecilkan font lagi.
        let layout = tryLayout(false, 5.5)
            || tryLayout(true, 5.5)
            || tryLayout(false, 4)
            || tryLayout(true, 4);

        if (!layout) {
            const vertical = height > width;
            const availableWidth = Math.max(5, (vertical ? height : width) - 9);
            const fontSize = 4;
            let shortened = fullLabel;
            while (shortened.length > 1 && measure(`${shortened}…`, fontSize) > availableWidth) {
                shortened = shortened.slice(0, -1).trimEnd();
            }
            layout = {
                vertical,
                fontSize,
                lines: [`${shortened}${shortened.length < fullLabel.length ? '…' : ''}`],
                lineHeight: fontSize * 1.12
            };
        }

        textElement.replaceChildren();
        textElement.setAttribute('font-size', String(layout.fontSize));
        textElement.style.fontSize = `${layout.fontSize}px`;
        textElement.style.fontWeight = '650';
        textElement.setAttribute('x', String(centerX));
        textElement.setAttribute('y', String(centerY));
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        if (layout.vertical) {
            textElement.setAttribute('transform', `rotate(90 ${centerX} ${centerY})`);
        } else {
            textElement.removeAttribute('transform');
        }

        const firstY = centerY - ((layout.lines.length - 1) * layout.lineHeight) / 2;
        layout.lines.forEach((line, index) => {
            const tspan = document.createElementNS('http://www.w3.org/2000/svg', 'tspan');
            tspan.setAttribute('x', String(centerX));
            tspan.setAttribute('y', String(firstY + index * layout.lineHeight));
            tspan.textContent = line;
            textElement.appendChild(tspan);
        });

        const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
        title.textContent = fullLabel;
        textElement.appendChild(title);

        // Label ditampilkan tanpa kotak/pill putih; outline tipis menjaga kontras di atas desain.
    }

    // Gunakan aturan label yang sama untuk Room dan fasilitas di halaman publik:
    // horizontal bila muat, vertikal bila bentuknya sempit/tinggi, lalu kecilkan font.
    svg.querySelectorAll('.visitor-room-shape, .visitor-legacy-room, .visitor-facility, .visitor-corridor, .visitor-stairs').forEach(group => {
        const rect = group.querySelector('rect');
        const text = group.querySelector('text');
        if (rect && text) fitVisitorLabel(text, rect, text.textContent);
    });

    function readVisitorSvgMatrix(node) {
        const identity = [1, 0, 0, 1, 0, 0];
        try {
            const consolidated = node?.transform?.baseVal?.consolidate?.();
            if (consolidated?.matrix) {
                const matrix = consolidated.matrix;
                return [matrix.a, matrix.b, matrix.c, matrix.d, matrix.e, matrix.f].map(Number);
            }
        } catch (_) {}
        const match = (node?.getAttribute('transform') || '').match(/matrix\s*\(([^)]+)\)/i);
        if (!match) return identity;
        const values = match[1].split(/[\s,]+/).map(Number);
        return values.length === 6 && values.every(Number.isFinite) ? values : identity;
    }

    function multiplyVisitorMatrices(left, right) {
        const [a, b, c, d, e, f] = left;
        const [g, h, i, j, k, l] = right;
        return [a * g + c * h, b * g + d * h, a * i + c * j, b * i + d * j, a * k + c * l + e, b * k + d * l + f];
    }

    function setVisitorSvgMatrix(node, matrix) {
        if (!node || !Array.isArray(matrix) || matrix.length !== 6) return;
        node.setAttribute('transform', `matrix(${matrix.map(value => Number(value.toFixed(6))).join(' ')})`);
    }

    function visitorBoundsMatrix(oldBounds, newBounds) {
        const values = [oldBounds?.x, oldBounds?.y, oldBounds?.width, oldBounds?.height, newBounds?.x, newBounds?.y, newBounds?.width, newBounds?.height].map(Number);
        if (!values.every(Number.isFinite) || values[2] <= 0 || values[3] <= 0 || values[6] <= 0 || values[7] <= 0) return null;
        const sx = values[6] / values[2];
        const sy = values[7] / values[3];
        return [sx, 0, 0, sy, values[4] - values[0] * sx, values[5] - values[1] * sy];
    }

    function writeVisitorPoints(node, points) {
        if (!node || !Array.isArray(points) || points.length < 2) return;
        if (node.tagName.toLowerCase() === 'line') {
            node.setAttribute('x1', points[0][0]);
            node.setAttribute('y1', points[0][1]);
            node.setAttribute('x2', points[1][0]);
            node.setAttribute('y2', points[1][1]);
        } else if (node.tagName.toLowerCase() === 'polygon') {
            node.setAttribute('points', points.map(point => `${point[0]},${point[1]}`).join(' '));
        }
    }

    function applyVisitorRoomSync(message) {
        const roomElement = message?.roomElement || null;
        const roomGeometry = message?.roomGeometry || message?.room || null;
        const roomId = String(message?.roomId || roomGeometry?.id || roomElement?.room_id || '');
        if (!roomId || (!roomElement && !roomGeometry)) return;

        const normalizedBounds = roomGeometry && [roomGeometry.x, roomGeometry.y, roomGeometry.width, roomGeometry.height]
            .every(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
            ? {
                x: Number(roomGeometry.x) * 12,
                y: Number(roomGeometry.y) * 7,
                width: Math.max(Number(roomGeometry.width) * 12, 20),
                height: Math.max(Number(roomGeometry.height) * 7, 20),
            }
            : null;
        const nextBounds = roomElement && [roomElement.x, roomElement.y, roomElement.width, roomElement.height]
            .every(value => value !== null && value !== undefined && Number.isFinite(Number(value)))
            ? { x: Number(roomElement.x), y: Number(roomElement.y), width: Number(roomElement.width), height: Number(roomElement.height) }
            : normalizedBounds;
        if (!nextBounds) return;

        const roomFloor = String(roomGeometry?.floor || roomElement?.floor || 'Lantai 1');
        visitorRoomFloorById.set(roomId, roomFloor);
        let oldFloor = 'Lantai 1';
        const shapes = roomShapesById(roomId);

        shapes.forEach(roomShape => {
            oldFloor = roomShape.dataset.floor || oldFloor;
            const baseRect = roomShape.querySelector(':scope > .digital-room-base-rect') || roomShape.querySelector(':scope > rect');
            if (!baseRect) return;

            const oldBounds = {
                x: roomShape.dataset.geometryX ?? baseRect.getAttribute('x'),
                y: roomShape.dataset.geometryY ?? baseRect.getAttribute('y'),
                width: roomShape.dataset.geometryWidth ?? baseRect.getAttribute('width'),
                height: roomShape.dataset.geometryHeight ?? baseRect.getAttribute('height'),
            };
            const delta = visitorBoundsMatrix(oldBounds, nextBounds);

            // Rect dasar dan outline diberi koordinat final. Artwork di dalam
            // grup memakai matriks yang sama agar desain tidak tertinggal.
            roomShape.querySelectorAll(':scope > rect').forEach(rect => {
                rect.setAttribute('x', nextBounds.x);
                rect.setAttribute('y', nextBounds.y);
                rect.setAttribute('width', nextBounds.width);
                rect.setAttribute('height', nextBounds.height);
            });

            const art = roomShape.querySelector(':scope > .visitor-room-art-layer');
            if (art && delta) setVisitorSvgMatrix(art, multiplyVisitorMatrices(delta, readVisitorSvgMatrix(art)));

            const label = roomShape.querySelector(':scope > text.digital-map-label');
            if (label) {
                label.setAttribute('x', nextBounds.x + nextBounds.width / 2);
                label.setAttribute('y', nextBounds.y + nextBounds.height / 2);
                if (baseRect) fitVisitorLabel(label, baseRect, label.dataset.fullLabel || label.textContent);
            }

            roomShape.dataset.geometryX = String(nextBounds.x);
            roomShape.dataset.geometryY = String(nextBounds.y);
            roomShape.dataset.geometryWidth = String(nextBounds.width);
            roomShape.dataset.geometryHeight = String(nextBounds.height);
            roomShape.dataset.floor = roomFloor;
            refreshVisitorRoomFloorBadge(roomShape);
        });

        // Terapkan koordinat final server ke seluruh MapElement milik Room.
        // Untuk elemen grup, hitung matriks dari bounds lama masing-masing agar
        // fasilitas/koridor yang punya offset tetap menempel pada tempatnya.
        const syncedElements = Array.isArray(message.syncedElements) ? message.syncedElements : [];
        syncedElements.forEach(item => {
            const nodes = Array.from(svg.querySelectorAll('[data-element-id]'))
                .filter(node => Number(node.dataset.elementId) === Number(item.id));
            nodes.forEach(node => {
                const tag = node.tagName.toLowerCase();
                if (Array.isArray(item.points) && item.points.length >= 2 && ['line', 'polygon'].includes(tag)) {
                    writeVisitorPoints(node, item.points);
                } else if (tag === 'g'
                    && [item.x, item.y, item.width, item.height].every(value => value !== null && value !== undefined)) {
                    const elementDelta = visitorBoundsMatrix({
                        x: node.dataset.geometryX,
                        y: node.dataset.geometryY,
                        width: node.dataset.geometryWidth,
                        height: node.dataset.geometryHeight,
                    }, item) || (shapes.length ? visitorBoundsMatrix(
                        {
                            x: shapes[0].dataset.geometryX,
                            y: shapes[0].dataset.geometryY,
                            width: shapes[0].dataset.geometryWidth,
                            height: shapes[0].dataset.geometryHeight,
                        }, nextBounds
                    ) : null);
                    if (elementDelta) setVisitorSvgMatrix(node, multiplyVisitorMatrices(elementDelta, readVisitorSvgMatrix(node)));
                    node.dataset.geometryX = String(item.x);
                    node.dataset.geometryY = String(item.y);
                    node.dataset.geometryWidth = String(item.width);
                    node.dataset.geometryHeight = String(item.height);
                }
                if (item.room_id !== undefined && item.room_id !== null) node.dataset.roomId = String(item.room_id);
                if (item.floor) node.dataset.floor = String(item.floor);
            });
        });

        const listItem = byId(roomId);
        if (listItem) {
            listItem.dataset.roomFloor = roomFloor;
            const small = listItem.querySelector('.room-item-copy small');
            if (small) {
                const label = listItem.dataset.roomFunction || 'Lokasi sekolah';
                small.textContent = `${label} · ${roomFloor}`;
            }
        }

        if (activeRoomId === roomId && floorSelect.value !== 'all' && floorSelect.value === oldFloor) {
            floorSelect.value = roomFloor;
        }
        applyFilters();
        if (activeRoomId === roomId && listItem) setDetail(listItem);
        captionText.textContent = `Denah diperbarui: ${listItem?.dataset.roomName || 'Room'}`;
    }

    function renderViewBox() {
        svg.setAttribute('viewBox', `${viewBox.x} ${viewBox.y} ${viewBox.width} ${viewBox.height}`);
        zoomLabel.textContent = `${Math.round((canvasWidth / viewBox.width) * 100)}%`;
    }

    function fitVisibleFloor() {
        if (floorSelect.value === 'all') {
            resetView();
            return;
        }

        const nodes = Array.from(svg.querySelectorAll('[data-floor]'));
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        nodes.forEach((element) => {
            if (element.style.display === 'none' || getComputedStyle(element).display === 'none') return;
            try {
                const bounds = element.getBBox();
                if (!bounds.width && !bounds.height) return;
                minX = Math.min(minX, bounds.x);
                minY = Math.min(minY, bounds.y);
                maxX = Math.max(maxX, bounds.x + bounds.width);
                maxY = Math.max(maxY, bounds.y + bounds.height);
            } catch (_) {}
        });

        if (!Number.isFinite(minX) || !Number.isFinite(minY)) {
            resetView();
            return;
        }

        const padding = 42;
        const width = Math.min(canvasWidth, Math.max(260, maxX - minX + padding * 2, (maxY - minY + padding * 2) * canvasAspect));
        const height = width / canvasAspect;
        const centerX = (minX + maxX) / 2;
        const centerY = (minY + maxY) / 2;
        viewBox.width = width;
        viewBox.height = height;
        viewBox.x = Math.max(0, Math.min(canvasWidth - width, centerX - width / 2));
        viewBox.y = Math.max(0, Math.min(canvasHeight - height, centerY - height / 2));
        renderViewBox();
    }

    function zoom(factor) {
        const nextWidth = Math.min(canvasWidth, Math.max(180, viewBox.width * factor));
        const nextHeight = nextWidth / canvasAspect;
        const centerX = viewBox.x + viewBox.width / 2;
        const centerY = viewBox.y + viewBox.height / 2;
        viewBox.width = nextWidth;
        viewBox.height = nextHeight;
        viewBox.x = Math.max(0, Math.min(canvasWidth - nextWidth, centerX - nextWidth / 2));
        viewBox.y = Math.max(0, Math.min(canvasHeight - nextHeight, centerY - nextHeight / 2));
        renderViewBox();
    }

    function resetView() {
        Object.assign(viewBox, initialViewBox);
        renderViewBox();
        captionText.textContent = 'Pilih salah satu ruangan untuk melihat lokasinya';
    }

    function focusShape(shape) {
        try {
            const bounds = shape.getBBox();
            // 200% berarti viewBox memakai setengah lebar kanvas penuh.
            const width = Math.min(canvasWidth, Math.max(180, canvasWidth / 2));
            const height = width / canvasAspect;
            const centerX = bounds.x + bounds.width / 2;
            const centerY = bounds.y + bounds.height / 2;
            viewBox.width = width;
            viewBox.height = height;
            viewBox.x = Math.max(0, Math.min(canvasWidth - width, centerX - width / 2));
            viewBox.y = Math.max(0, Math.min(canvasHeight - height, centerY - height / 2));
            renderViewBox();
        } catch (error) {
            // Detail ruangan tetap dapat dibuka walaupun getBBox tidak tersedia.
        }
    }

    function setDetail(item) {
        document.getElementById('detail-name').textContent = item.dataset.roomName || 'Ruangan';
        const floorValue = item.dataset.roomFloor || '—';
        const floorNode = document.getElementById('detail-floor');
        floorNode.textContent = floorValue;
        const floorCell = floorNode.closest('.detail-floor-cell');
        floorCell?.classList.add('is-active-floor');
        const floorContext = floorCell?.querySelector('.detail-floor-context');
        if (floorContext) floorContext.textContent = `Ruangan ini berada di ${floorValue}.`;
        document.getElementById('detail-function').textContent = item.dataset.roomFunction || '—';
        document.getElementById('detail-capacity').textContent = item.dataset.roomCapacity ? `${item.dataset.roomCapacity} orang` : '—';
        const description = item.dataset.roomDescription || '';
        const descriptionNode = document.getElementById('detail-description');
        descriptionNode.textContent = description;
        descriptionNode.hidden = !description;

        const photo = document.getElementById('detail-photo');
        const photoUrl = item.dataset.roomPhoto || '';
        photo.src = photoUrl;
        photo.alt = photoUrl ? `Foto ${item.dataset.roomName || 'ruangan'}` : '';
        photo.hidden = !photoUrl;

        const facilities = (item.dataset.roomFacilities || '').split('||').map(value => value.trim()).filter(Boolean);
        const facilitiesNode = document.getElementById('detail-facilities');
        facilitiesNode.replaceChildren();
        facilities.forEach(facility => {
            const chip = document.createElement('span');
            chip.className = 'detail-facility-chip';
            chip.textContent = facility;
            facilitiesNode.append(chip);
        });
        facilitiesNode.hidden = facilities.length === 0;

        document.getElementById('detail-copy-status').textContent = '';
        detailPanel.hidden = false;
        captionText.textContent = `Lokasi terpilih: ${item.dataset.roomName || 'Ruangan'} · ${floorValue}`;
    }

    const activeFloorLabel = document.getElementById('visitor-active-floor-label');
    function updateActiveFloorIndicator() {
        if (!activeFloorLabel || !floorSelect) return;
        activeFloorLabel.textContent = floorSelect.value === 'all' ? 'Semua Lantai' : floorSelect.value;
    }

    function selectRoom(id, shouldFocus = true) {
        const item = byId(id);
        if (!item) return;
        activeRoomId = String(id);
        roomItems.forEach((button) => button.classList.toggle('active', button === item));
        roomShapes.forEach((shape) => shape.classList.toggle('is-active', String(shape.dataset.roomId) === activeRoomId));
        setDetail(item);
        const itemFloor = item.dataset.roomFloor || 'Lantai 1';
        // Dalam mode Semua Lantai, jangan ubah filter. Detail terpilih tetap
        // menampilkan lantainya secara eksplisit agar konteks seluruh denah terjaga.
        if (floorSelect.value !== 'all' && floorSelect.value !== itemFloor) {
            floorSelect.value = itemFloor;
            applyFilters();
        }
        updateActiveFloorIndicator();
        if (shouldFocus) {
            const mapCard = document.getElementById('visitor-map-card');
            mapCard?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const shape = roomShapesById(id)[0];
            if (shape) focusShape(shape);
        }
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.set('room', id);
        window.history.replaceState({}, '', cleanUrl);
    }

    function roomHaystack(item) {
        return normalise(`${item.dataset.roomName || ''} ${item.dataset.roomCode || ''} ${item.dataset.roomFunction || ''} ${item.dataset.roomDescription || ''} ${(item.dataset.roomFacilities || '').replaceAll('||', ' ')}`);
    }

    function currentRoomMatches(item, query = normalise(searchInput.value.trim())) {
        const matchesQuery = !query || roomHaystack(item).includes(query);
        const matchesFloor = floorSelect.value === 'all' || (item.dataset.roomFloor || 'Lantai 1') === floorSelect.value;
        const matchesCategory = activeCategory === 'all' || item.dataset.roomCategory === activeCategory;
        return matchesQuery && matchesFloor && matchesCategory;
    }

    function allMatches() {
        const query = normalise(searchInput.value.trim());
        return roomItems.filter((item) => currentRoomMatches(item, query));
    }

    function renderSearchResults() {
        const query = searchInput.value.trim();
        searchResults.replaceChildren();
        if (!query) {
            searchResults.classList.remove('open');
            searchInput.setAttribute('aria-expanded', 'false');
            return [];
        }

        const matches = allMatches();
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'visitor-search-empty';
            empty.textContent = 'Belum ada lokasi yang cocok. Coba nama, kode, atau fungsi ruangan.';
            searchResults.appendChild(empty);
        } else {
            matches.slice(0, 12).forEach((item) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'visitor-search-result';
                button.setAttribute('role', 'option');
                button.setAttribute('aria-selected', 'false');

                const icon = document.createElement('span');
                icon.className = 'search-result-icon';
                icon.textContent = item.dataset.roomCategory === 'lab' ? '🧪' : item.dataset.roomCategory === 'class' ? '📚' : item.dataset.roomCategory === 'office' ? '🗂️' : item.dataset.roomCategory === 'facility' ? '🏫' : '📍';

                const label = document.createElement('span');
                label.className = 'min-w-0 flex-1';
                const name = document.createElement('strong');
                name.textContent = item.dataset.roomName || 'Ruangan';
                const meta = document.createElement('small');
                meta.textContent = [item.dataset.roomFunction, item.dataset.roomFloor].filter(Boolean).join(' · ') || 'Lokasi sekolah';
                label.append(name, meta);

                const arrow = document.createElement('span');
                arrow.className = 'room-item-arrow';
                arrow.textContent = '›';
                button.append(icon, label, arrow);
                button.addEventListener('click', () => {
                    searchInput.value = item.dataset.roomName || '';
                    renderRoomList();
                    searchResults.classList.remove('open');
                    searchInput.setAttribute('aria-expanded', 'false');
                    selectRoom(item.dataset.roomId);
                    item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                });
                searchResults.appendChild(button);
            });
            if (matches.length > 12) {
                const more = document.createElement('div');
                more.className = 'visitor-search-empty';
                more.textContent = `Menampilkan 12 dari ${matches.length} hasil. Tambahkan kata kunci agar lebih spesifik.`;
                searchResults.appendChild(more);
            }
        }
        searchResults.classList.add('open');
        searchInput.setAttribute('aria-expanded', 'true');
        return matches;
    }

    function renderRoomList() {
        const matches = allMatches();
        roomItems.forEach((item) => { item.hidden = !matches.includes(item); });
        document.getElementById('visitor-room-count').textContent = searchInput.value.trim() || activeCategory !== 'all' || floorSelect.value !== 'all'
            ? `${matches.length} cocok` : `${matches.length} lokasi`;

        let empty = document.getElementById('visitor-room-list-empty');
        if (!matches.length) {
            if (!empty) {
                empty = document.createElement('div');
                empty.id = 'visitor-room-list-empty';
                empty.className = 'visitor-empty';
                empty.textContent = 'Tidak ada lokasi pada filter ini.';
                document.getElementById('visitor-room-list').appendChild(empty);
            }
        } else if (empty) empty.remove();

        if (activeRoomId) {
            const current = byId(activeRoomId);
            if (current && current.hidden) {
                activeRoomId = null;
                roomItems.forEach((button) => button.classList.remove('active'));
                roomShapes.forEach((shape) => shape.classList.remove('is-active'));
                detailPanel.hidden = true;
            }
        }
    }

    function applyFilters() {
        const selectedFloor = floorSelect.value;
        updateActiveFloorIndicator();
        svg.querySelectorAll('[data-floor]').forEach((element) => {
            const matches = selectedFloor === 'all' || (element.dataset.floor || 'Lantai 1') === selectedFloor;
            element.style.display = matches ? '' : 'none';
        });
        renderRoomList();
        renderSearchResults();
    }

    function searchRoom() {
        const matches = renderSearchResults();
        renderRoomList();
        if (matches.length === 1) {
            selectRoom(matches[0].dataset.roomId);
            matches[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            searchResults.classList.remove('open');
            searchInput.setAttribute('aria-expanded', 'false');
        } else if (matches.length > 1) {
            searchResults.classList.add('open');
            searchInput.setAttribute('aria-expanded', 'true');
        }
    }

    function clearSelection(resetFilters = false) {
        activeRoomId = null;
        roomItems.forEach((button) => button.classList.remove('active'));
        roomShapes.forEach((shape) => shape.classList.remove('is-active'));
        detailPanel.hidden = true;
        document.getElementById('detail-copy-status').textContent = '';
        if (resetFilters) {
            floorSelect.value = 'all';
            searchInput.value = '';
            activeCategory = 'all';
            categoryButtons.forEach((button) => {
                const active = button.dataset.categoryFilter === 'all';
                button.classList.toggle('active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            searchResults.classList.remove('open');
            searchInput.setAttribute('aria-expanded', 'false');
        }
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('room');
        window.history.replaceState({}, '', cleanUrl);
        applyFilters();
        resetView();
    }

    async function copyText(value, statusNode) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(value);
            } else {
                const temp = document.createElement('textarea');
                temp.value = value;
                temp.style.position = 'fixed';
                temp.style.opacity = '0';
                document.body.appendChild(temp);
                temp.select();
                const copied = document.execCommand('copy');
                temp.remove();
                if (!copied) throw new Error('Clipboard tidak tersedia');
            }
            if (statusNode) statusNode.textContent = 'Tautan berhasil disalin.';
        } catch (error) {
            window.prompt('Salin tautan berikut:', value);
            if (statusNode) statusNode.textContent = 'Salin tautan dari kotak yang muncul.';
        }
    }

    const visitorShareModal = document.getElementById('visitor-share-modal');
    const visitorShareUrl = document.getElementById('visitor-share-url');
    const visitorShareQr = document.getElementById('visitor-share-qr');
    const visitorShareStatus = document.getElementById('visitor-share-status');
    const visitorShareWarning = document.getElementById('visitor-share-warning');
    let visitorQrLibraryPromise = null;

    function isTemporaryPublicUrl(value) {
        try {
            const host = new URL(value).hostname.toLowerCase();
            return host === 'localhost' || host === '127.0.0.1' || host === '::1'
                || host.endsWith('.test') || host.endsWith('.trycloudflare.com');
        } catch (_) { return true; }
    }

    function loadVisitorQrLibrary() {
        if (window.QRCode) return Promise.resolve();
        if (visitorQrLibraryPromise) return visitorQrLibraryPromise;
        visitorQrLibraryPromise = (async () => {
            const sources = [
                'https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js',
                'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'
            ];
            let lastError = null;
            for (const source of sources) {
                try {
                    await new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = source;
                        script.async = true;
                        script.onload = () => window.QRCode ? resolve() : reject(new Error('Library QR tidak tersedia.'));
                        script.onerror = () => reject(new Error('Gagal memuat library QR.'));
                        document.head.appendChild(script);
                    });
                    return;
                } catch (error) { lastError = error; }
            }
            throw lastError || new Error('Library QR tidak dapat dimuat.');
        })();
        return visitorQrLibraryPromise;
    }

    function makeVisitorShareUrl(roomId = null) {
        const url = new URL('/', window.location.href);
        if (roomId) url.searchParams.set('room', String(roomId));
        return url.toString();
    }

    async function renderVisitorShareQr(target) {
        if (!visitorShareQr || !visitorShareStatus) return;
        visitorShareQr.replaceChildren();
        visitorShareStatus.textContent = 'Membuat QR Code…';
        try {
            await loadVisitorQrLibrary();
            visitorShareQr.replaceChildren();
            new window.QRCode(visitorShareQr, {
                text: target,
                width: 240,
                height: 240,
                colorDark: '#123b35',
                colorLight: '#ffffff',
                correctLevel: window.QRCode.CorrectLevel.H
            });
            visitorShareStatus.textContent = 'QR siap dipindai. Coba pindai dengan kamera HP.';
        } catch (error) {
            const message = document.createElement('p');
            message.className = 'visitor-share-qr-placeholder';
            message.textContent = 'QR belum dapat dibuat. Periksa koneksi internet, lalu coba lagi.';
            visitorShareQr.replaceChildren(message);
            visitorShareStatus.textContent = error.message || 'Gagal membuat QR Code.';
        }
    }

    function openVisitorShareDialog(roomId = null) {
        if (!visitorShareModal || !visitorShareUrl) return;
        const selectedRoom = roomId ? byId(roomId) : null;
        const target = makeVisitorShareUrl(roomId);
        visitorShareUrl.value = target;
        document.getElementById('visitor-share-description').textContent = selectedRoom
            ? `Pindai untuk langsung membuka lokasi ${selectedRoom.dataset.roomName || 'ruangan'} pada denah.`
            : 'QR ini membuka denah sekolah yang sedang aktif.';
        if (visitorShareWarning) visitorShareWarning.hidden = !isTemporaryPublicUrl(target);
        visitorShareModal.hidden = false;
        document.body.classList.add('visitor-share-open');
        renderVisitorShareQr(target);
        document.getElementById('visitor-share-close')?.focus();
    }

    function closeVisitorShareDialog() {
        if (!visitorShareModal) return;
        visitorShareModal.hidden = true;
        document.body.classList.remove('visitor-share-open');
    }

    document.getElementById('visitor-share-close')?.addEventListener('click', closeVisitorShareDialog);
    visitorShareModal?.querySelector('[data-close-visitor-share]')?.addEventListener('click', closeVisitorShareDialog);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && visitorShareModal && !visitorShareModal.hidden) closeVisitorShareDialog();
    });
    document.getElementById('visitor-share-copy')?.addEventListener('click', async () => {
        if (!visitorShareUrl) return;
        await copyText(visitorShareUrl.value, visitorShareStatus);
    });
    document.getElementById('visitor-share-native')?.addEventListener('click', async () => {
        const target = visitorShareUrl?.value || makeVisitorShareUrl(activeRoomId);
        try {
            if (navigator.share) {
                await navigator.share({ title: 'Denah Digital SMP Negeri 2 Denpasar', text: 'Buka denah sekolah dan temukan lokasi ruangan.', url: target });
                visitorShareStatus.textContent = 'Tautan berhasil dibagikan.';
            } else {
                await copyText(target, visitorShareStatus);
            }
        } catch (error) {
            if (error?.name !== 'AbortError') visitorShareStatus.textContent = 'Berbagi tidak tersedia di browser ini.';
        }
    });
    document.getElementById('visitor-share-download')?.addEventListener('click', () => {
        const canvas = visitorShareQr?.querySelector('canvas');
        const image = visitorShareQr?.querySelector('img');
        const dataUrl = canvas?.toDataURL('image/png') || image?.src || '';
        if (!dataUrl.startsWith('data:image/')) {
            if (visitorShareStatus) visitorShareStatus.textContent = 'QR belum siap diunduh.';
            return;
        }
        const anchor = document.createElement('a');
        anchor.href = dataUrl;
        anchor.download = 'qr-denah-smp-negeri-2-denpasar.png';
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
    });

    roomItems.forEach((item) => item.addEventListener('click', () => selectRoom(item.dataset.roomId)));
    roomShapes.forEach((shape) => {
        shape.addEventListener('click', () => selectRoom(shape.dataset.roomId, true));
        shape.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectRoom(shape.dataset.roomId, true);
            }
        });
    });

    searchInput.addEventListener('input', () => { renderRoomList(); renderSearchResults(); });
    searchInput.addEventListener('keydown', (event) => {
        const options = [...searchResults.querySelectorAll('[role="option"]')];
        const selected = options.findIndex((option) => option.getAttribute('aria-selected') === 'true');
        if (event.key === 'ArrowDown' && options.length) {
            event.preventDefault();
            const next = Math.min(options.length - 1, selected + 1);
            options.forEach((option, index) => option.setAttribute('aria-selected', index === next ? 'true' : 'false'));
            options[next].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'ArrowUp' && options.length) {
            event.preventDefault();
            const next = Math.max(0, selected < 0 ? 0 : selected - 1);
            options.forEach((option, index) => option.setAttribute('aria-selected', index === next ? 'true' : 'false'));
            options[next].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && selected >= 0 && options[selected]) {
            event.preventDefault();
            options[selected].click();
        } else if (event.key === 'Escape') {
            searchResults.classList.remove('open');
            searchInput.setAttribute('aria-expanded', 'false');
        }
    });
    document.getElementById('visitor-search-clear').addEventListener('click', () => {
        searchInput.value = '';
        searchResults.classList.remove('open');
        searchInput.setAttribute('aria-expanded', 'false');
        clearSelection(false); // Mengembalikan viewBox ke denah penuh setelah pencarian dibersihkan.
        renderRoomList();
        renderSearchResults();
        searchInput.focus();
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.visitor-search-wrap')) {
            searchResults.classList.remove('open');
            searchInput.setAttribute('aria-expanded', 'false');
        }
    });
    searchForm.addEventListener('submit', (event) => { event.preventDefault(); searchRoom(); });
    floorSelect.addEventListener('change', () => { applyFilters(); fitVisibleFloor(); });
    updateActiveFloorIndicator();

    categoryButtons.forEach((button) => button.addEventListener('click', () => {
        activeCategory = button.dataset.categoryFilter || 'all';
        categoryButtons.forEach((candidate) => {
            const active = candidate === button;
            candidate.classList.toggle('active', active);
            candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        applyFilters();
    }));

    document.getElementById('detail-close').addEventListener('click', () => {
        // Menutup detail Room mengembalikan denah ke skala awal juga,
        // sama seperti tombol X pada kolom pencarian.
        clearSelection(false);
    });
    document.getElementById('detail-share').addEventListener('click', () => {
        if (!activeRoomId) return;
        openVisitorShareDialog(activeRoomId);
    });
    document.getElementById('header-share').addEventListener('click', () => {
        openVisitorShareDialog(activeRoomId);
    });
    document.getElementById('detail-reset').addEventListener('click', () => clearSelection(true));

    document.getElementById('visitor-zoom-in').addEventListener('click', () => zoom(.8));
    document.getElementById('visitor-zoom-out').addEventListener('click', () => zoom(1.25));
    document.getElementById('visitor-zoom-reset').addEventListener('click', resetView);
    document.getElementById('toggle-labels').addEventListener('click', (event) => {
        const button = event.currentTarget;
        const show = button.getAttribute('aria-pressed') !== 'true';
        svg.classList.toggle('labels-hidden', !show);
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.classList.toggle('active', !show);
    });
    document.getElementById('toggle-contrast').addEventListener('click', (event) => {
        const button = event.currentTarget;
        const enabled = button.getAttribute('aria-pressed') !== 'true';
        svg.classList.toggle('high-contrast', enabled);
        button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        button.classList.toggle('active', enabled);
    });
    document.getElementById('map-fullscreen').addEventListener('click', async () => {
        const card = document.getElementById('visitor-map-card');
        const button = document.getElementById('map-fullscreen');
        const isMobile = window.matchMedia('(max-width: 820px), (pointer: coarse)').matches;
        if (isMobile) {
            visitorLandscapeDismissed = visitorMapViewport?.classList.contains('visitor-map-auto-landscape') || false;
            visitorLandscapeDismissed = !visitorLandscapeDismissed;
            syncVisitorAutoLandscape();
            return;
        }
        try {
            if (!document.fullscreenElement) {
                await card.requestFullscreen();
            } else if (document.fullscreenElement === card) {
                await document.exitFullscreen();
            }
        } catch (_) {
            // Fullscreen is optional; the normal interactive map remains usable.
        }
        button.setAttribute('aria-pressed', document.fullscreenElement === card ? 'true' : 'false');
    });
    document.addEventListener('fullscreenchange', () => {
        const button = document.getElementById('map-fullscreen');
        const active = document.fullscreenElement === document.getElementById('visitor-map-card');
        const mapRotated = visitorMapViewport?.classList.contains('visitor-map-auto-landscape') || false;
        button.classList.toggle('active', active || mapRotated);
        button.setAttribute('aria-pressed', active || mapRotated ? 'true' : 'false');
    });

    document.addEventListener('keydown', (event) => {
        if (event.code === 'Space' && !/INPUT|TEXTAREA|SELECT|BUTTON/.test(event.target.tagName)) {
            spacePressed = true;
            event.preventDefault();
        }
        if ((event.key === '/' || (event.ctrlKey && event.key.toLowerCase() === 'k')) && !/INPUT|TEXTAREA|SELECT/.test(event.target.tagName)) {
            event.preventDefault();
            searchInput.focus();
        }
    });
    document.addEventListener('keyup', (event) => { if (event.code === 'Space') spacePressed = false; });
    window.addEventListener('blur', () => { spacePressed = false; });

    // Gestur denah pada ponsel:
    // - Cubit dua jari: zoom terkunci pada titik tengah jari.
    // - Satu jari: geser denah ke semua arah.
    // - Scroll halaman baru diteruskan ketika gerakan vertikal sudah mentok
    //   di batas atas/bawah denah.
    let mobileTouchState = null;
    let mobilePinchState = null;
    const clampMobileView = () => {
        viewBox.width = Math.min(canvasWidth, Math.max(110, viewBox.width));
        viewBox.height = viewBox.width / canvasAspect;
        viewBox.x = Math.max(0, Math.min(canvasWidth - viewBox.width, viewBox.x));
        viewBox.y = Math.max(0, Math.min(canvasHeight - viewBox.height, viewBox.y));
    };
    const touchDistance = (a, b) => Math.max(1, Math.hypot(b.clientX - a.clientX, b.clientY - a.clientY));
    const touchCenter = (a, b) => ({ x: (a.clientX + b.clientX) / 2, y: (a.clientY + b.clientY) / 2 });
    function clientPointToVisitorSvg(clientX, clientY) {
        try {
            const matrix = svg.getScreenCTM();
            if (!matrix) return null;
            const point = svg.createSVGPoint();
            point.x = clientX;
            point.y = clientY;
            const transformed = point.matrixTransform(matrix.inverse());
            return { x: transformed.x, y: transformed.y, matrix };
        } catch (_) {
            return null;
        }
    }
    let visitorPageScrollPending = 0;
    let visitorPageScrollFrame = 0;
    let visitorPageScrollMomentumFrame = 0;
    let visitorPageScrollRoot = null;
    let visitorPageScrollBehavior = null;
    let visitorPageScrollVelocity = 0;

    function beginVisitorPageScrollGesture() {
        const rootNode = document.documentElement;
        const isNewGesture = !visitorPageScrollRoot || Boolean(visitorPageScrollMomentumFrame);
        if (!visitorPageScrollRoot && rootNode) {
            visitorPageScrollRoot = rootNode;
            visitorPageScrollBehavior = rootNode.style.scrollBehavior;
            rootNode.style.scrollBehavior = 'auto';
        }
        if (visitorPageScrollMomentumFrame) {
            cancelAnimationFrame(visitorPageScrollMomentumFrame);
            visitorPageScrollMomentumFrame = 0;
        }
        if (isNewGesture) visitorPageScrollVelocity = 0;
    }

    function queueVisitorPageScroll(delta) {
        if (!Number.isFinite(delta) || Math.abs(delta) < 0.1) return;
        beginVisitorPageScrollGesture();
        const boundedDelta = Math.max(-48, Math.min(48, delta * 1.12));
        visitorPageScrollPending += boundedDelta;
        visitorPageScrollVelocity = visitorPageScrollVelocity * 0.38 + boundedDelta * 0.62;
        if (visitorPageScrollFrame) return;
        visitorPageScrollFrame = requestAnimationFrame(() => {
            visitorPageScrollFrame = 0;
            const scroller = document.scrollingElement || document.documentElement || document.body;
            const amount = visitorPageScrollPending;
            visitorPageScrollPending = 0;
            if (scroller && amount) scroller.scrollTop += amount;
            if (!amount) restoreVisitorPageScrollBehavior();
        });
    }

    function restoreVisitorPageScrollBehavior() {
        if (visitorPageScrollFrame || visitorPageScrollMomentumFrame || Math.abs(visitorPageScrollPending) > 0.01) return;
        if (visitorPageScrollRoot) visitorPageScrollRoot.style.scrollBehavior = visitorPageScrollBehavior || '';
        visitorPageScrollRoot = null;
        visitorPageScrollBehavior = null;
        visitorPageScrollVelocity = 0;
    }

    function finishVisitorPageScrollGesture() {
        const startMomentum = () => {
            visitorPageScrollFrame = 0;
            const scroller = document.scrollingElement || document.documentElement || document.body;
            if (!scroller) { restoreVisitorPageScrollBehavior(); return; }
            let velocity = Math.max(-26, Math.min(26, visitorPageScrollVelocity * 1.2));
            if (Math.abs(velocity) < 1.15) { restoreVisitorPageScrollBehavior(); return; }
            const step = () => {
                const before = scroller.scrollTop;
                scroller.scrollTop = before + velocity;
                const moved = Math.abs(scroller.scrollTop - before) > 0.1;
                velocity *= 0.89;
                if (!moved || Math.abs(velocity) < 0.35) {
                    visitorPageScrollMomentumFrame = 0;
                    restoreVisitorPageScrollBehavior();
                    return;
                }
                visitorPageScrollMomentumFrame = requestAnimationFrame(step);
            };
            visitorPageScrollMomentumFrame = requestAnimationFrame(step);
        };

        if (visitorPageScrollFrame || Math.abs(visitorPageScrollPending) > 0.01) {
            requestAnimationFrame(() => {
                if (visitorPageScrollFrame || Math.abs(visitorPageScrollPending) > 0.01) {
                    requestAnimationFrame(finishVisitorPageScrollGesture);
                    return;
                }
                startMomentum();
            });
        } else {
            startMomentum();
        }
    }

    function startSingleTouchPan(touch) {
        let transform = null;
        try {
            const screenMatrix = svg.getScreenCTM();
            const inverse = screenMatrix?.inverse();
            if (screenMatrix && inverse) {
                transform = {
                    inverseA: inverse.a, inverseB: inverse.b,
                    inverseC: inverse.c, inverseD: inverse.d,
                };
            }
        } catch (_) {}
        mobileTouchState = {
            startX: touch.clientX,
            startY: touch.clientY,
            lastX: touch.clientX,
            lastY: touch.clientY,
            transform,
            moved: false,
        };
    }

    svg.addEventListener('touchstart', event => {
        if (event.touches.length === 1) {
            startSingleTouchPan(event.touches[0]);
            mobilePinchState = null;
            return;
        }
        if (event.touches.length >= 2) {
            const a = event.touches[0], b = event.touches[1];
            const center = touchCenter(a, b);
            const anchor = clientPointToVisitorSvg(center.x, center.y);
            if (!anchor) return;
            mobilePinchState = {
                startDistance: touchDistance(a, b),
                startViewBox: { ...viewBox },
            };
            mobileTouchState = null;
            suppressRoomTapUntil = performance.now() + 500;
            if (event.cancelable) event.preventDefault();
        }
    }, { passive: false });

    svg.addEventListener('touchmove', event => {
        if (event.touches.length >= 2 && mobilePinchState) {
            const a = event.touches[0], b = event.touches[1];
            const center = touchCenter(a, b);
            // Gunakan matriks layar aktual (termasuk auto-landscape/rotasi CSS),
            // bukan rasio kotak pembatas yang meleset pada ponsel.
            const currentCenter = clientPointToVisitorSvg(center.x, center.y);
            if (!currentCenter) return;
            const ratioX = Math.max(0, Math.min(1, (currentCenter.x - viewBox.x) / Math.max(1, viewBox.width)));
            const ratioY = Math.max(0, Math.min(1, (currentCenter.y - viewBox.y) / Math.max(1, viewBox.height)));
            const nextWidth = Math.max(110, Math.min(canvasWidth,
                mobilePinchState.startViewBox.width * mobilePinchState.startDistance / touchDistance(a, b)));
            const nextHeight = nextWidth / canvasAspect;
            viewBox.width = nextWidth;
            viewBox.height = nextHeight;
            // Pertahankan titik yang sekarang tepat berada di bawah titik tengah
            // kedua jari. Memakai anchor awal membuat zoom terasa tertinggal saat
            // jari ikut bergeser; currentCenter mengikuti perpindahan midpoint.
            viewBox.x = currentCenter.x - ratioX * nextWidth;
            viewBox.y = currentCenter.y - ratioY * nextHeight;
            clampMobileView();
            renderViewBox();
            if (event.cancelable) event.preventDefault();
            return;
        }

        if (event.touches.length !== 1 || !mobileTouchState) return;
        const touch = event.touches[0];
        const totalX = touch.clientX - mobileTouchState.startX;
        const totalY = touch.clientY - mobileTouchState.startY;
        if (!mobileTouchState.moved && Math.hypot(totalX, totalY) < 5) return;
        if (!mobileTouchState.moved) {
            mobileTouchState.moved = true;
            suppressRoomTapUntil = performance.now() + 500;
        }

        // Matriks layar disimpan saat jari menyentuh denah. Komponen linear
        // tidak berubah selama satu gesture, jadi getScreenCTM/inverse tidak
        // perlu dihitung ulang pada setiap frame sentuhan.
        let transform = mobileTouchState.transform;
        if (!transform) {
            try {
                const screenMatrix = svg.getScreenCTM();
                const inverse = screenMatrix?.inverse();
                if (!screenMatrix || !inverse) return;
                transform = mobileTouchState.transform = {
                    inverseA: inverse.a, inverseB: inverse.b,
                    inverseC: inverse.c, inverseD: inverse.d,
                };
            } catch (_) { return; }
        }
        const deltaScreenX = touch.clientX - mobileTouchState.lastX;
        const deltaScreenY = touch.clientY - mobileTouchState.lastY;
        const deltaMapX = (transform.inverseA * deltaScreenX) + (transform.inverseC * deltaScreenY);
        const deltaMapY = (transform.inverseB * deltaScreenX) + (transform.inverseD * deltaScreenY);
        const previousViewX = viewBox.x;
        const previousViewY = viewBox.y;
        const requestedX = previousViewX - deltaMapX;
        const requestedY = previousViewY - deltaMapY;
        viewBox.x = requestedX;
        viewBox.y = requestedY;
        clampMobileView();

        const blockedMapX = requestedX - viewBox.x;
        const blockedMapY = requestedY - viewBox.y;
        const verticalScreenGesture = Math.abs(deltaScreenY) >= Math.abs(deltaScreenX) * 0.72;
        const mapActuallyMoved = Math.abs(viewBox.x - previousViewX) > 0.0001
            || Math.abs(viewBox.y - previousViewY) > 0.0001;

        mobileTouchState.lastX = touch.clientX;
        mobileTouchState.lastY = touch.clientY;
        // Di batas denah, jangan render ulang viewBox yang sudah mentok. Ini
        // menghindari pekerjaan SVG yang tidak perlu saat halaman mengambil scroll.
        if (mapActuallyMoved) renderViewBox();

        // Di tepi denah, serahkan gerakan vertikal ke halaman melalui satu
        // penulisan scrollTop per frame. Jangan hitung scrollHeight/clientHeight
        // pada setiap touchmove karena itu memicu layout read berulang di HP.
        if (verticalScreenGesture) {
            const axisBlocked = Math.abs(blockedMapX) > 0.001 || Math.abs(blockedMapY) > 0.001;
            if (axisBlocked) {
                // Saat salah satu tepi denah menahan gerakan vertikal layar,
                // oper seluruh gerakan jari ke halaman. Jangan hanya meneruskan
                // sisa proyeksi koordinat SVG: pada auto-landscape sisa itu bisa
                // hampir nol meskipun denah sudah mentok di sumbu horizontal.
                // Jari ke bawah = scroll halaman ke atas; jari ke atas = ke bawah.
                queueVisitorPageScroll(-deltaScreenY * 1.22);
            }
        }
        if (event.cancelable) event.preventDefault();
    }, { passive: false });

    function finishMobileTouch(event) {
        if (event.touches && event.touches.length === 1) {
            // Setelah pinch dilepas menjadi satu jari, lanjutkan pan dari posisi
            // jari yang tersisa tanpa loncatan koordinat.
            startSingleTouchPan(event.touches[0]);
            mobilePinchState = null;
            return;
        }
        if (!event.touches || event.touches.length < 2) mobilePinchState = null;
        if (!event.touches || event.touches.length === 0) {
            mobileTouchState = null;
            finishVisitorPageScrollGesture();
        }
    }
    svg.addEventListener('touchend', finishMobileTouch, { passive: true });
    svg.addEventListener('touchcancel', finishMobileTouch, { passive: true });

    // Mouse/trackpad panning pada desktop tetap tersedia dengan Space atau klik tengah.
    svg.addEventListener('pointerdown', event => {
        if (event.pointerType === 'touch') return;
        if (!(spacePressed || event.button === 1)) return;
        event.preventDefault();
        const rect = svg.getBoundingClientRect();
        panState = { pointerId: event.pointerId, x: event.clientX, y: event.clientY, rectWidth: rect.width, rectHeight: rect.height };
        try { svg.setPointerCapture(event.pointerId); } catch (_) {}
        svg.classList.add('panning');
    });
    svg.addEventListener('pointermove', event => {
        if (event.pointerType === 'touch' || !panState || panState.pointerId !== event.pointerId) return;
        const dx = (event.clientX - panState.x) * (viewBox.width / panState.rectWidth);
        const dy = (event.clientY - panState.y) * (viewBox.height / panState.rectHeight);
        viewBox.x = Math.max(0, Math.min(canvasWidth - viewBox.width, viewBox.x - dx));
        viewBox.y = Math.max(0, Math.min(canvasHeight - viewBox.height, viewBox.y - dy));
        panState.x = event.clientX;
        panState.y = event.clientY;
        renderViewBox();
    });
    function stopPan(event) {
        if (!panState || (event && panState.pointerId !== event.pointerId)) return;
        try { svg.releasePointerCapture(panState.pointerId); } catch (_) {}
        panState = null;
        svg.classList.remove('panning');
    }
    svg.addEventListener('pointerup', stopPan);
    svg.addEventListener('pointercancel', stopPan);
    svg.addEventListener('contextmenu', (event) => { if (spacePressed) event.preventDefault(); });

    // Always show the complete map immediately: All Floors, all categories,
    // no stale search term, no restored single-room zoom, and no saved scroll offset.
    if (floorSelect) floorSelect.value = 'all';
    if (searchInput) searchInput.value = '';
    categoryButtons.forEach(button => {
        const active = (button.dataset.categoryFilter || 'all') === 'all';
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    applyFilters();
    fitVisibleFloor();

    // Shared links may still intentionally open one specific room.
    const sharedRoomId = new URLSearchParams(window.location.search).get('room');
    if (sharedRoomId && byId(sharedRoomId)) selectRoom(sharedRoomId, true);
})();
</script>
<link rel="stylesheet" href="{{ asset('css/site-refresh.css') }}?v=20261126-03">
<link rel="stylesheet" href="{{ asset('css/school-atlas-polish.css') }}?v=20261202-mobile-map-scroll-zoom-fix">
<style id="visitor-mobile-map-interaction-fix">
    /* Gestur peta ditangani JS agar dapat berpindah ke scroll halaman hanya
       setelah viewBox menyentuh batas vertikal. Kontrol zoom berada di luar peta. */
    @media (max-width: 820px) {
        body.visitor-page-body .visitor-map-card { overflow: visible !important; }
        body.visitor-page-body .visitor-map-viewport {
            position: relative !important;
            overflow: hidden !important;
            overscroll-behavior: contain !important;
        }
        body.visitor-page-body #visitor-map {
            touch-action: none !important;
            overscroll-behavior: contain !important;
            -webkit-user-select: none !important;
            user-select: none !important;
        }
        body.visitor-page-body .visitor-map-utility-row {
            position: static !important;
            z-index: 2 !important;
            display: flex !important;
            width: 100% !important;
            margin: 8px 0 0 !important;
            padding: 0 !important;
            justify-content: flex-end !important;
            pointer-events: auto !important;
        }
        body.visitor-page-body .visitor-map-utility-row .visitor-zoom {
            display: flex !important;
            position: static !important;
            width: auto !important;
            min-width: 0 !important;
            margin: 0 !important;
            padding: 3px !important;
            gap: 3px !important;
            justify-content: center !important;
            align-items: center !important;
            border: 1px solid rgba(188, 202, 222, .95) !important;
            border-radius: 11px !important;
            background: rgba(255, 255, 255, .98) !important;
            box-shadow: 0 3px 10px rgba(24, 48, 84, .10) !important;
            pointer-events: auto !important;
        }
        body.visitor-page-body .visitor-map-utility-row .visitor-zoom button {
            display: grid !important;
            width: 34px !important;
            height: 32px !important;
            min-width: 34px !important;
            padding: 0 !important;
            place-items: center !important;
            border: 0 !important;
            border-radius: 8px !important;
            background: #edf3fc !important;
            color: #1e4d91 !important;
            font-size: 19px !important;
            font-weight: 800 !important;
            line-height: 1 !important;
            touch-action: manipulation !important;
        }
        body.visitor-page-body .visitor-map-utility-row .visitor-zoom span {
            min-width: 42px !important;
            padding: 0 2px !important;
            color: #536780 !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            text-align: center !important;
            font-variant-numeric: tabular-nums;
        }
    }
    @media (max-width: 420px) {
        body.visitor-page-body .visitor-map-utility-row .visitor-zoom button {
            width: 32px !important; height: 30px !important; min-width: 32px !important;
        }
    }
</style>
</body>
</html>
