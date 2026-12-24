<?php
require_once '../includes/db.php';

$page_title = 'Reserve a Table — La Maison';
$page_desc = 'Book your perfect table at La Maison. Interactive floor plan with real-time slot availability.';

$tables = $pdo->query("SELECT id, name, zone, capacity, status, x, y FROM `tables` ORDER BY zone, id")->fetchAll();
$main_tables = array_values(array_filter($tables, fn($t) => $t['zone'] === 'Main'));
$patio_tables = array_values(array_filter($tables, fn($t) => $t['zone'] === 'Patio'));
$free_count = count(array_filter($tables, fn($t) => $t['status'] === 'FREE'));
$reserved_count = count($tables) - $free_count;

$current_page = 'reservations.php';
require_once '../includes/header.php';
?>

<style>
    /* reservations layout */
    .res-hero {
        padding: calc(var(--nav-height) + 44px) 24px 28px;
        text-align: center;
        margin: 0 auto 24px;
        background:
            linear-gradient(180deg, rgba(246, 234, 212, 0.88) 0%, rgba(250, 243, 230, 0.95) 100%),
            url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1600&q=80') center/cover no-repeat;
        border-bottom: 1px solid var(--card-border);
    }

    .res-hero-kicker {
        display: inline-block;
        font-family: var(--font-hand);
        font-size: 1.05rem;
        color: var(--caramel-dark);
        background: var(--surface);
        border: 1px solid var(--card-border);
        padding: 5px 16px;
        border-radius: 999px;
        margin-bottom: 12px;
        box-shadow: var(--shadow-sm);
    }

    .res-hero h1 {
        font-size: clamp(2.1rem, 4.2vw, 3.1rem);
        color: var(--surface);
        margin-bottom: 8px;
    }

    .res-hero p {
        color: var(--bg);
        font-size: 0.98rem;
        margin-bottom: 18px;
    }

    /* stats bar */
    .res-stats-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        gap: 14px;
    }

    .res-legend-dot {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        color: var(--text-soft);
        background: var(--surface);
        border: 1px solid var(--card-border);
        padding: 6px 14px;
        border-radius: 999px;
    }

    .dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
    }

    .dot-free {
        background: var(--olive);
    }

    .dot-reserved {
        background: var(--muted);
        opacity: 0.55;
    }

    .dot-selected {
        background: var(--caramel);
    }

    .btn-cancel-trigger {
        min-height: 38px;
        padding: 6px 14px;
        border-radius: 999px;
        border: 1px solid rgba(255, 253, 248, 0.45);
        background: var(--surface);
        color: var(--error);
        font-family: var(--font-body);
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        transition: all var(--transition);
    }

    .btn-cancel-trigger:hover {
        background: var(--error);
        color: var(--surface);
    }

    /* slot bar */
    .slot-bar-wrap {
        max-width: 1240px;
        margin: 0 auto 24px;
        padding: 0 20px;
    }

    .slot-bar {
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        padding: 14px 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        box-shadow: var(--shadow-sm);
    }

    .slot-title {
        font-family: var(--font-hand);
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--caramel-dark);
    }

    .slot-inputs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        flex: 1;
        justify-content: flex-end;
    }

    .slot-field {
        display: flex;
        align-items: center;
        gap: 8px;
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        padding: 6px 12px;
    }

    .slot-field label {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--muted);
    }

    .slot-field input,
    .slot-field select {
        background: transparent;
        border: none;
        color: var(--text);
        font-family: var(--font-body);
        font-size: 0.88rem;
        font-weight: 600;
        outline: none;
        cursor: pointer;
    }

    .slot-window-badge {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--olive-dark);
        background: var(--olive-soft);
        padding: 6px 12px;
        border-radius: 999px;
    }

    /* main layout */
    .res-outer {
        max-width: 1340px;
        margin: 0 auto;
        padding: 0 24px 80px;
        display: grid;
        grid-template-columns: 1fr 360px;
        gap: 28px;
        align-items: start;
    }

    @media (max-width: 1080px) {
        .res-outer {
            grid-template-columns: 1fr;
        }
    }

    /* floor plan */
    .floor-rooms {
        position: relative;
        display: flex;
        background: var(--surface);
        background-image: radial-gradient(var(--card-border) 1px, transparent 1px);
        background-size: 18px 18px;
        border: 2px solid var(--card-border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }

    /* architectural layout matching reference */
    .room-main {
        position: relative;
        flex: 1;
        padding: 28px 34px 32px;
        border-right: 2px solid rgba(74, 51, 39, 0.22);
        background: rgba(255, 253, 248, 0.85);
        display: flex;
        flex-direction: column;
    }

    .room-patio {
        position: relative;
        width: 300px;
        flex-shrink: 0;
        padding: 28px 24px 32px;
        background: rgba(250, 243, 230, 0.88);
        display: flex;
        flex-direction: column;
    }

    .main-arch-body {
        display: grid;
        grid-template-columns: 44px 1fr;
        grid-template-rows: auto 1fr auto;
        gap: 14px 16px;
        flex: 1;
    }

    .arch-bar-top {
        grid-column: 2;
        grid-row: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-self: start;
        margin-left: 18px;
        gap: 6px;
        z-index: 1;
    }

    .arch-bar-top .bar-rect {
        width: 190px;
        height: 22px;
        border-radius: 4px;
        background: var(--surface-2);
        border: 1.5px solid rgba(74, 51, 39, 0.25);
        box-shadow: inset 0 -6px 0 rgba(74, 51, 39, 0.08);
    }

    .arch-bar-top .arch-stools {
        display: flex;
        gap: 14px;
    }

    .arch-bar-left {
        grid-column: 1;
        grid-row: 1 / 3;
        display: flex;
        align-items: center;
        gap: 6px;
        padding-top: 12px;
    }

    .arch-bar-left .bar-rect-v {
        width: 22px;
        height: 170px;
        border-radius: 4px;
        background: var(--surface-2);
        border: 1.5px solid rgba(74, 51, 39, 0.25);
        box-shadow: inset -6px 0 0 rgba(74, 51, 39, 0.08);
    }

    .arch-stools-v {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .arch-stools span,
    .arch-stools-v span {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        border: 1.5px solid rgba(74, 51, 39, 0.3);
        background: var(--surface);
        display: block;
    }

    .main-table-grid {
        grid-column: 2;
        grid-row: 1 / 3;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        grid-template-rows: auto auto auto;
        gap: 32px 24px;
        align-items: center;
        justify-items: center;
        padding: 12px 8px;
    }

    .main-table-grid .res-table:nth-child(1) { grid-column: 1; grid-row: 2; }
    .main-table-grid .res-table:nth-child(2) { grid-column: 2; grid-row: 2; }
    .main-table-grid .res-table:nth-child(3) { grid-column: 3; grid-row: 1 / 3; justify-self: end; align-self: start; }
    .main-table-grid .res-table:nth-child(4) { grid-column: 1; grid-row: 3; }
    .main-table-grid .res-table:nth-child(5) { grid-column: 2; grid-row: 3; }
    .main-table-grid .res-table:nth-child(6) { grid-column: 3; grid-row: 3; justify-self: end; }

    .arch-window-r {
        position: absolute;
        right: -2px;
        top: 76px;
        bottom: 24px;
        width: 8px;
        background: repeating-linear-gradient(
            to bottom,
            rgba(198, 139, 89, 0.35) 0 42px,
            rgba(255, 253, 248, 0.9) 42px 52px
        );
        border-left: 1.5px solid var(--caramel);
        border-right: 1.5px solid var(--caramel);
        pointer-events: none;
    }

    .main-bottom-row {
        grid-column: 1 / 3;
        grid-row: 3;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
        padding-top: 8px;
    }

    .arch-entrance-doors {
        position: relative;
        width: 48px;
        height: 26px;
        border-bottom: 2px solid var(--caramel-dark);
        flex-shrink: 0;
    }

    .arch-entrance-doors::before,
    .arch-entrance-doors::after {
        content: '';
        position: absolute;
        bottom: 0;
        width: 22px;
        height: 22px;
        border: 1.5px solid var(--caramel-dark);
        border-bottom: none;
    }

    .arch-entrance-doors::before {
        left: 0;
        border-left: none;
        border-radius: 0 22px 0 0;
    }

    .arch-entrance-doors::after {
        right: 0;
        border-right: none;
        border-radius: 22px 0 0 0;
    }

    .arch-booths {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        flex: 1;
    }

    .arch-booth {
        width: 58px;
        height: 44px;
        border: 4px solid var(--surface-2);
        border-top: none;
        border-radius: 0 0 10px 10px;
        box-shadow: inset 0 0 0 1.5px rgba(74, 51, 39, 0.22), 0 0 0 1.5px rgba(74, 51, 39, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        padding-bottom: 4px;
    }

    .arch-booth-tbl {
        width: 26px;
        height: 24px;
        border-radius: 6px;
        background: var(--bg-soft);
        border: 1.5px solid rgba(74, 51, 39, 0.22);
    }

    .arch-door {
        position: absolute;
        right: -3px;
        top: 50%;
        transform: translateY(-50%);
        width: 12px;
        height: 56px;
        background: var(--bg-soft);
        border-top: 2px solid var(--caramel);
        border-bottom: 2px solid var(--caramel);
    }

    .arch-door::before,
    .arch-door::after {
        content: '';
        position: absolute;
        left: -18px;
        width: 20px;
        height: 20px;
        border: 1.5px solid var(--caramel);
        border-right: none;
        border-bottom: none;
        border-radius: 20px 0 0 0;
    }

    .arch-door::before {
        top: 2px;
    }

    .arch-door::after {
        bottom: 2px;
        transform: scaleY(-1);
    }

    .room-label {
        font-family: var(--font-script);
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 16px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--card-border);
    }

    .patio-top-accents {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: -52px;
        pointer-events: none;
    }

    .arch-sofa-v {
        width: 26px;
        height: 62px;
        border-radius: 6px;
        background: var(--surface);
        border: 1.5px solid rgba(74, 51, 39, 0.24);
        box-shadow: inset -6px 0 0 var(--surface-2);
    }

    .arch-plant {
        position: relative;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--olive-soft);
        border: 1.5px dashed rgba(107, 122, 75, 0.6);
        pointer-events: none;
    }

    .arch-plant::after {
        content: '';
        position: absolute;
        inset: 5px;
        border-radius: 50%;
        background: rgba(107, 122, 75, 0.5);
    }

    .patio-table-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 28px 18px;
        align-items: center;
        justify-items: center;
    }

    .patio-table-col .res-table:first-child,
    .patio-table-col .res-table:last-child {
        grid-column: 1 / -1;
    }

    .arch-lounge {
        margin-top: auto;
        padding-top: 14px;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
    }

    .arch-armchair {
        width: 34px;
        height: 26px;
        border-radius: 12px 12px 6px 6px;
        background: var(--surface);
        border: 1.5px solid rgba(74, 51, 39, 0.24);
        box-shadow: inset 0 -5px 0 var(--surface-2);
    }

    /* top-down table illustration */
    .res-table {
        position: relative;
        padding: 2px;
        cursor: pointer;
        user-select: none;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        transition: transform var(--transition);
    }

    .res-table:hover {
        transform: translateY(-3px);
    }

    .table-fig {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
    }

    .chairs-row {
        display: flex;
        gap: 12px;
        justify-content: center;
    }

    .table-mid {
        display: flex;
        align-items: center;
        gap: 2px;
    }

    .chair {
        width: 22px;
        height: 10px;
        border-radius: 6px 6px 3px 3px;
        background: var(--surface-2);
        border: 1.5px solid var(--card-border);
        transition: background var(--transition), border-color var(--transition);
    }

    .chairs-row.bottom .chair {
        border-radius: 3px 3px 6px 6px;
    }

    .chair-side {
        width: 10px;
        height: 22px;
        border-radius: 6px 3px 3px 6px;
    }

    .chair-side.right {
        border-radius: 3px 6px 6px 3px;
    }

    /* diagonal chairs for 4-top round tables */
    .table-fig.cap-4 {
        position: relative;
        width: 108px;
        height: 108px;
        justify-content: center;
    }

    .chair-diag {
        position: absolute;
        width: 22px;
        height: 11px;
        border-radius: 7px 7px 3px 3px;
    }

    .chair-diag.tl {
        top: 13px;
        left: 13px;
        transform: rotate(-45deg);
    }

    .chair-diag.tr {
        top: 13px;
        right: 13px;
        transform: rotate(45deg);
    }

    .chair-diag.bl {
        bottom: 13px;
        left: 13px;
        transform: rotate(-135deg);
    }

    .chair-diag.br {
        bottom: 13px;
        right: 13px;
        transform: rotate(135deg);
    }

    .table-surface {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 78px;
        height: 58px;
        border-radius: 12px;
        background: var(--olive-soft);
        border: 2px solid var(--olive);
        box-shadow: var(--shadow-sm);
        transition: background var(--transition), border-color var(--transition), box-shadow var(--transition);
    }

    .table-fig.cap-2 .table-surface {
        width: 66px;
        height: 66px;
        border-radius: 50%;
    }

    .table-fig.cap-4 .table-surface {
        width: 74px;
        height: 74px;
        border-radius: 50%;
    }

    .table-fig.cap-6 .table-surface {
        width: 112px;
        height: 62px;
        border-radius: 14px;
    }

    .table-fig.cap-6-v .table-surface {
        width: 66px;
        height: 112px;
        border-radius: 14px;
    }

    .chairs-col {
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    /* free state */
    .res-table.free .table-surface {
        background: var(--olive);
        border-color: var(--olive-dark);
    }

    .res-table.free .chair {
        background: var(--olive-soft);
        border-color: rgba(107, 122, 75, 0.55);
    }

    .res-table.free:hover .table-surface {
        background: var(--olive-dark);
        box-shadow: 0 6px 18px rgba(107, 122, 75, 0.3);
    }

    /* reserved state */
    .res-table.reserved .table-surface {
        background: var(--surface-2);
        border-color: var(--card-border);
        opacity: 0.72;
    }

    .res-table.reserved .chair {
        background: var(--bg-soft);
        border-color: var(--card-border);
        opacity: 0.6;
    }

    .res-table.reserved .table-num,
    .res-table.reserved .table-cap {
        color: var(--muted);
    }

    /* selected state */
    .res-table.selected .table-surface {
        background: var(--caramel);
        border-color: var(--caramel-dark);
        box-shadow: 0 0 0 4px var(--caramel-glow);
    }

    .res-table.selected .chair {
        background: rgba(198, 139, 89, 0.3);
        border-color: var(--caramel-dark);
    }

    .lock-icon {
        display: none;
    }

    .table-num {
        font-family: var(--font-script);
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--surface);
        line-height: 1.1;
    }

    .table-cap {
        font-size: 0.68rem;
        font-weight: 600;
        color: var(--bg);
        margin-top: 2px;
    }

    /* legend bar */
    .floor-legend {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: 14px;
        padding: 12px 16px;
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-md);
        font-size: 0.82rem;
        color: var(--muted);
    }

    .legend-items {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
    }

    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .leg-box {
        width: 14px;
        height: 12px;
        border-radius: 4px;
        border: 1.5px solid transparent;
    }

    .leg-box.free {
        background: var(--olive-soft);
        border-color: var(--olive);
    }

    .leg-box.reserved {
        background: var(--surface-2);
        border-color: var(--card-border);
    }

    .leg-box.selected {
        background: rgba(198, 139, 89, 0.25);
        border-color: var(--caramel);
    }

    /* live bookings */
    .live-bookings {
        margin-top: 20px;
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }

    .live-bookings-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 18px;
        border-bottom: 1px solid var(--card-border);
        background: var(--bg-soft);
    }

    .live-hdr-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--olive);
    }

    .live-hdr-title {
        font-size: 0.85rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text);
    }

    .live-refresh-badge {
        font-size: 0.78rem;
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .live-bookings-body {
        padding: 14px 18px;
        overflow-x: auto;
        max-height: 260px;
        overflow-y: auto;
    }

    .live-bookings-body table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }

    .live-bookings-body th {
        text-align: left;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--muted);
        padding: 8px 12px;
        border-bottom: 1px solid var(--card-border);
        background: var(--bg-soft);
    }

    .live-bookings-body td {
        padding: 9px 12px;
        border-bottom: 1px solid var(--card-border);
        color: var(--text);
    }

    .live-empty {
        padding: 20px;
        text-align: center;
        font-size: 0.88rem;
        color: var(--muted);
    }

    .live-empty span {
        margin-right: 6px;
    }

    .live-countdown {
        height: 4px;
        background: var(--surface-2);
        width: 100%;
    }

    #live-timer-bar {
        height: 100%;
        background: var(--caramel);
        transition: width 1s linear;
    }

    /* sidebar */
    .res-sidebar {
        position: sticky;
        top: calc(var(--nav-height) + 16px);
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-md);
    }

    .res-sidebar-hdr {
        padding: 18px 20px;
        background: var(--surface-2);
        border-bottom: 1px solid var(--card-border);
    }

    .res-sidebar-hdr h2 {
        font-size: 1.35rem;
        margin-bottom: 2px;
    }

    .res-sidebar-hdr p {
        font-size: 0.84rem;
        color: var(--muted);
    }

    .res-sidebar-empty {
        text-align: center;
        padding: 32px 20px;
        color: var(--muted);
    }

    .empty-ico {
        font-size: 2.2rem;
        display: block;
        margin-bottom: 10px;
    }

    .res-detail {
        display: none;
        padding: 20px;
    }

    .res-detail.visible {
        display: block;
    }

    .detail-zone-badge {
        display: inline-block;
        font-family: var(--font-hand);
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--caramel-dark);
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        padding: 2px 10px;
        border-radius: 999px;
        margin-bottom: 6px;
    }

    .detail-table-name {
        font-family: var(--font-script);
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 4px;
    }

    .detail-cap-row {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.85rem;
        color: var(--muted);
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--card-border);
    }

    .res-form {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .res-row2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .res-fgroup label {
        display: block;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 4px;
    }

    .res-fgroup input,
    .res-fgroup select {
        width: 100%;
        padding: 10px 12px;
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        color: var(--text);
        font-family: var(--font-body);
        font-size: 0.9rem;
        outline: none;
    }

    .res-fgroup input:focus,
    .res-fgroup select:focus {
        border-color: var(--caramel);
        box-shadow: 0 0 0 3px var(--caramel-glow);
    }

    .res-cta {
        width: 100%;
        min-height: 46px;
        border: none;
        border-radius: var(--radius-sm);
        background: var(--caramel);
        color: var(--surface);
        font-family: var(--font-body);
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 6px 16px var(--caramel-glow);
        transition: all var(--transition);
    }

    .res-cta:hover:not(:disabled) {
        background: var(--caramel-dark);
        transform: translateY(-2px);
    }

    .res-cta:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    /* modals */
    .modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 3000;
        background: rgba(59, 40, 30, 0.55);
        backdrop-filter: blur(6px);
        align-items: center;
        justify-content: center;
        padding: 16px;
        overflow-y: auto;
    }

    .modal-backdrop.open {
        display: flex;
    }

    .modal-box {
        background: var(--surface);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-lg);
        width: 100%;
        max-width: 500px;
        padding: 28px;
        position: relative;
        box-shadow: var(--shadow-md);
        margin: auto;
    }

    .modal-close {
        position: absolute;
        top: 14px;
        right: 16px;
        background: none;
        border: none;
        color: var(--muted);
        font-size: 1.5rem;
        cursor: pointer;
    }

    .modal-icon {
        display: block;
        text-align: center;
        font-size: 2.2rem;
        margin-bottom: 6px;
    }

    .modal-title {
        font-size: 1.45rem;
        color: var(--text);
        margin-bottom: 4px;
        text-align: center;
    }

    .modal-sub {
        font-size: 0.88rem;
        color: var(--muted);
        margin-bottom: 16px;
    }

    .confirm-rows {
        margin: 12px 0;
    }

    .confirm-row,
    .cf-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed var(--card-border);
        font-size: 0.9rem;
    }

    .cf-lbl {
        color: var(--muted);
    }

    .cf-val {
        font-weight: 600;
        color: var(--text);
        text-align: right;
    }

    .policy-badge {
        background: rgba(198, 139, 89, 0.14);
        border-left: 3px solid var(--caramel);
        padding: 10px 14px;
        border-radius: 6px;
        font-size: 0.82rem;
        color: var(--text-soft);
        margin: 14px 0;
    }

    .token-card {
        background: var(--bg-soft);
        border: 1px dashed var(--caramel);
        border-radius: var(--radius-md);
        padding: 14px;
        text-align: center;
        margin-bottom: 16px;
    }

    .token-lbl {
        font-size: 0.72rem;
        text-transform: uppercase;
        color: var(--caramel-dark);
        font-weight: 700;
        margin-bottom: 4px;
    }

    .token-val {
        font-family: monospace;
        font-size: 0.92rem;
        color: var(--olive-dark);
        font-weight: 700;
        word-break: break-all;
    }

    .btn-copy {
        margin-top: 8px;
        background: var(--surface);
        border: 1px solid var(--card-border);
        color: var(--caramel-dark);
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 999px;
        cursor: pointer;
    }

    .cancel-form {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .cf-input {
        background: var(--bg-soft);
        border: 1px solid var(--card-border);
        border-radius: var(--radius-sm);
        color: var(--text);
        font-family: var(--font-body);
        font-size: 0.9rem;
        padding: 10px 12px;
        outline: none;
        width: 100%;
    }

    .cf-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 4px;
        display: block;
    }

    .btn-cancel-confirm {
        width: 100%;
        min-height: 44px;
        background: var(--error);
        color: var(--surface);
        border: none;
        border-radius: var(--radius-sm);
        font-family: var(--font-body);
        font-size: 0.92rem;
        font-weight: 600;
        cursor: pointer;
    }

    /* toast */
    .res-toast {
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%) translateY(100px);
        background: var(--text);
        color: var(--surface);
        border-left: 4px solid var(--olive);
        border-radius: var(--radius-sm);
        padding: 12px 22px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.9rem;
        font-weight: 500;
        z-index: 9999;
        box-shadow: var(--shadow-md);
        transition: transform 0.35s ease, opacity 0.3s ease;
        opacity: 0;
        pointer-events: none;
    }

    .res-toast.visible {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
    }

    .floor-plan {
        min-width: 0;
    }

    .floor-plan-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: var(--radius-lg);
    }

    @media (max-width: 768px) {
        .res-outer {
            padding: 0 14px 60px;
            gap: 18px;
        }

        .slot-bar-wrap {
            padding: 0 14px;
        }

        .slot-bar {
            flex-direction: column;
            align-items: stretch;
            padding: 14px;
        }

        .slot-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .slot-field:last-child {
            grid-column: 1 / -1;
        }

        .floor-rooms {
            width: max-content;
            min-width: 100%;
        }

        .res-sidebar {
            position: static;
        }
    }
</style>

<!-- hero -->
<div class="res-hero">
    <div class="hero-content">
        <span class="hero-tag">Table Reservations</span>
        <h1>Reserve Your Table</h1>
        <p>Browse our floor plan below. Green tables are available for the selected time window.</p>
        <div class="res-stats-bar">
            <div class="res-legend-dot"><span class="dot dot-free"></span><strong
                    id="stat-free"><?= $free_count ?></strong>Available</div>
            <div class="res-legend-dot"><span class="dot dot-reserved"></span><strong
                    id="stat-reserved"><?= $reserved_count ?></strong>Reserved</div>
            <div class="res-legend-dot"><span class="dot dot-selected"></span>Selected</div>
            <button class="btn-cancel-trigger" onclick="openModal('modal-cancel')">Manage / Cancel</button>
        </div>
    </div>
</div>

<!-- slot selector -->
<div class="slot-bar-wrap">
    <div class="slot-bar">
        <div class="slot-title">Booking Window</div>
        <div class="slot-inputs">
            <div class="slot-field">
                <label for="slot-date">Date</label>
                <input type="date" id="slot-date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="slot-field">
                <label for="slot-time">Arrival</label>
                <input type="time" id="slot-time" value="19:00" min="10:00" max="23:00" step="900"
                    style="background:transparent;border:none;color:var(--text);font-family:var(--font-body);font-size:0.85rem;outline:none;cursor:pointer;">
            </div>
            <div class="slot-field">
                <label for="slot-dur">Duration</label>
                <select id="slot-dur">
                    <option value="1">1 Hour</option>
                    <option value="1.5">1.5 Hours</option>
                    <option value="2" selected>2 Hours</option>
                    <option value="2.5">2.5 Hours</option>
                    <option value="3">3 Hours</option>
                    <option value="4">4 Hours</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- main content -->
<div class="res-outer">

    <!-- Floor plan column -->
    <div class="floor-plan">

        <!-- Room outline -->
        <div class="floor-plan-scroll">
        <div class="floor-rooms">

            <!-- Main Dining Room -->
            <div class="room-main">
                <div class="room-label">Main Dining</div>
                <div class="arch-window-r" aria-hidden="true" title="Window"></div>
                <div class="main-arch-body">
                    <div class="arch-bar-left" aria-hidden="true">
                        <div class="bar-rect-v"></div>
                        <div class="arch-stools-v">
                            <span></span><span></span><span></span><span></span><span></span><span></span>
                        </div>
                    </div>
                    <div class="arch-bar-top" aria-hidden="true">
                        <div class="bar-rect"></div>
                        <div class="arch-stools">
                            <span></span><span></span><span></span><span></span><span></span><span></span>
                        </div>
                    </div>
                    <div class="main-table-grid" id="zone-main">
                        <?php foreach ($main_tables as $t): ?>
                            <?php
                            $cls = strtolower($t['status']);
                            $tid = (int) $t['id'];
                            $cap = (int) $t['capacity'];
                            ?>
                            <div class="res-table <?= $cls ?>" id="table-<?= $tid ?>" data-id="<?= $tid ?>"
                                data-name="<?= htmlspecialchars($t['name']) ?>" data-zone="Main" data-capacity="<?= $cap ?>"
                                data-status="<?= $cls ?>" <?= $cls === 'reserved' ? 'aria-disabled="true"' : 'tabindex="0" role="button"' ?>>
                                <?php if ($cap === 4): ?>
                                    <div class="table-fig cap-4">
                                        <span class="chair chair-diag tl"></span>
                                        <span class="chair chair-diag tr"></span>
                                        <div class="table-surface">
                                            <span class="table-num"><?= htmlspecialchars($t['name']) ?></span>
                                            <span class="table-cap"><?= $cap ?> seats</span>
                                        </div>
                                        <span class="chair chair-diag bl"></span>
                                        <span class="chair chair-diag br"></span>
                                    </div>
                                <?php elseif ($cap >= 6): ?>
                                    <div class="table-fig cap-6-v">
                                        <div class="chairs-row">
                                            <span class="chair"></span>
                                        </div>
                                        <div class="table-mid">
                                            <div class="chairs-col">
                                                <span class="chair chair-side"></span>
                                                <span class="chair chair-side"></span>
                                            </div>
                                            <div class="table-surface">
                                                <span class="table-num"><?= htmlspecialchars($t['name']) ?></span>
                                                <span class="table-cap"><?= $cap ?> seats</span>
                                            </div>
                                            <div class="chairs-col">
                                                <span class="chair chair-side right"></span>
                                                <span class="chair chair-side right"></span>
                                            </div>
                                        </div>
                                        <div class="chairs-row bottom">
                                            <span class="chair"></span>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="table-fig cap-2">
                                        <div class="chairs-row">
                                            <span class="chair"></span>
                                        </div>
                                        <div class="table-mid">
                                            <div class="table-surface">
                                                <span class="table-num"><?= htmlspecialchars($t['name']) ?></span>
                                                <span class="table-cap"><?= $cap ?> seats</span>
                                            </div>
                                        </div>
                                        <div class="chairs-row bottom">
                                            <span class="chair"></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- patio room -->
            <div class="room-patio">
                <div class="room-label">Patio</div>
                <div class="patio-top-accents" aria-hidden="true">
                    <div class="arch-sofa-v"></div>
                    <div class="arch-plant"></div>
                </div>
                <div class="patio-table-col" id="zone-patio">
                    <?php foreach ($patio_tables as $t): ?>
                        <?php
                        $cls = strtolower($t['status']);
                        $tid = (int) $t['id'];
                        $cap = (int) $t['capacity'];
                        ?>
                        <div class="res-table <?= $cls ?>" id="table-<?= $tid ?>" data-id="<?= $tid ?>"
                            data-name="<?= htmlspecialchars($t['name']) ?>" data-zone="Patio" data-capacity="<?= $cap ?>"
                            data-status="<?= $cls ?>" <?= $cls === 'reserved' ? 'aria-disabled="true"' : 'tabindex="0" role="button"' ?>>
                            <?php if ($cap === 4): ?>
                                <div class="table-fig cap-4">
                                    <span class="chair chair-diag tl"></span>
                                    <span class="chair chair-diag tr"></span>
                                    <div class="table-surface">
                                        <span class="table-num"><?= htmlspecialchars($t['name']) ?></span>
                                        <span class="table-cap"><?= $cap ?> seats</span>
                                    </div>
                                    <span class="chair chair-diag bl"></span>
                                    <span class="chair chair-diag br"></span>
                                </div>
                            <?php else:
                                $topN = $cap >= 6 ? 2 : 1;
                                $hasSides = $cap >= 6;
                                ?>
                                <div class="table-fig cap-<?= $cap >= 6 ? '6' : '2' ?>">
                                    <div class="chairs-row">
                                        <?php for ($i = 0; $i < $topN; $i++): ?><span class="chair"></span><?php endfor; ?>
                                    </div>
                                    <div class="table-mid">
                                        <?php if ($hasSides): ?><span class="chair chair-side"></span><?php endif; ?>
                                        <div class="table-surface">
                                            <span class="table-num"><?= htmlspecialchars($t['name']) ?></span>
                                            <span class="table-cap"><?= $cap ?> seats</span>
                                        </div>
                                        <?php if ($hasSides): ?><span class="chair chair-side right"></span><?php endif; ?>
                                    </div>
                                    <div class="chairs-row bottom">
                                        <?php for ($i = 0; $i < $topN; $i++): ?><span class="chair"></span><?php endfor; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="arch-lounge" aria-hidden="true" title="Garden Lounge">
                    <span class="arch-armchair"></span>
                    <span class="arch-armchair"></span>
                    <span class="arch-plant"></span>
                </div>
            </div>

        </div><!-- /floor-rooms -->
        </div><!-- /floor-plan-scroll -->

        <!-- Legend -->
        <div class="floor-legend">
            <div class="legend-item"><span class="leg-box free"></span>Available</div>
            <div class="legend-item"><span class="leg-box reserved"></span>Reserved</div>
            <div class="legend-item"><span class="leg-box selected"></span>Selected</div>
        </div>

        <!-- live bookings -->
        <div class="live-bookings" id="live-bookings-panel">
            <div class="live-bookings-hdr">
                <div class="live-hdr-left">
                    <span class="live-dot"></span>
                    <span class="live-hdr-title">Today's Live Bookings</span>
                </div>
                <div class="live-refresh-badge">
                    <span class="refresh-spin" id="refresh-spin">⟳</span>
                    Refreshes every 30s
                </div>
            </div>
            <div class="live-bookings-body" id="live-body">
                <!-- populated by JS -->
                <div class="live-empty"><span></span>Loading bookings…</div>
            </div>
            <div class="live-countdown" id="live-countdown">
                <div id="live-timer-bar" style="width:100%;"></div>
            </div>
        </div>

    </div><!-- /floor-plan -->

    <!-- sidebar -->
    <aside class="res-sidebar" id="res-sidebar">
        <div class="res-sidebar-hdr">
            <h2>Reservation Details</h2>
            <p>Click any table to view schedule & book</p>
        </div>
        <div class="res-sidebar-empty" id="sidebar-empty">
            <span class="empty-ico"></span>
            <p>No table selected.<br>Click any table on the floor plan to view its schedule & reserve.</p>
        </div>
        <div class="res-detail" id="res-detail">
            <span class="detail-zone-badge" id="detail-zone">Zone</span>
            <div class="detail-table-name" id="detail-name">—</div>
            <div class="detail-cap-row">
                <div id="detail-seats"></div>
                <span id="detail-cap-text"></span>
            </div>



            <form class="res-form" id="res-form" novalidate>
                <input type="hidden" id="selected-id" value="">
                <div class="res-fgroup">
                    <label>Full Name *</label>
                    <input type="text" id="f-name" placeholder="John Doe" required>
                </div>
                <div class="res-fgroup">
                    <label>Email Address *</label>
                    <input type="email" id="f-email" placeholder="john@example.com" required>
                </div>
                <div class="res-fgroup">
                    <label>Phone Number *</label>
                    <input type="tel" id="f-phone" placeholder="+91 98765 43210" required>
                </div>
                <div class="res-row2">
                    <div class="res-fgroup">
                        <label>Guests</label>
                        <select id="f-guests">
                            <option value="1">1</option>
                            <option value="2" selected>2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                            <option value="5">5</option>
                            <option value="6">6</option>
                        </select>
                    </div>
                    <div class="res-fgroup">
                        <label>Window</label>
                        <input type="text" id="f-window" value="2h" readonly style="opacity:0.75;cursor:default;">
                    </div>
                </div>
                <button type="submit" class="res-cta" id="res-submit">
                    <span></span>Confirm Reservation
                </button>
            </form>


        </div>
    </aside>

</div><!-- /res-outer -->

<!-- confirmation modal -->
<div class="modal-backdrop" id="modal-confirm">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('modal-confirm')">&times;</button>
        <span class="modal-icon"></span>
        <div class="modal-title">Reservation Confirmed!</div>
        <div class="confirm-rows">
            <div class="confirm-row"><span class="cf-lbl">Table & Zone</span><span class="cf-val" id="cf-table">—</span>
            </div>
            <div class="confirm-row"><span class="cf-lbl">Guest</span><span class="cf-val" id="cf-name">—</span></div>
            <div class="confirm-row"><span class="cf-lbl">Contact</span><span class="cf-val" id="cf-contact">—</span>
            </div>
            <div class="confirm-row"><span class="cf-lbl">Date & Slot</span><span class="cf-val" id="cf-slot">—</span>
            </div>
            <div class="confirm-row"><span class="cf-lbl">Table Released At</span><span class="cf-val" id="cf-end"
                    style="color:var(--gold);">—</span></div>
        </div>
        <div class="policy-badge">
            ⏱️ <strong>Auto-Release:</strong>If no show after 15 mins (<span id="cf-grace">—</span>), the table is freed
            automatically.
        </div>
        <div class="token-card">
            <div class="token-lbl">Your Cancellation Pass Key</div>
            <div class="token-val" id="cf-token">—</div>
            <button class="btn-copy" onclick="copyToken()">Copy Token</button>
        </div>
        <button class="res-cta" onclick="closeModal('modal-confirm')" style="border-radius:11px;">Done</button>
    </div>
</div>

<!-- cancellation modal -->
<div class="modal-backdrop" id="modal-cancel">
    <div class="modal-box" style="border-color:rgba(255,71,87,0.3);">
        <button class="modal-close" onclick="closeModal('modal-cancel')">&times;</button>
        <span class="modal-icon"></span>
        <div class="modal-title">Cancel a Booking</div>
        <p style="text-align:center;color:var(--muted);font-size:0.84rem;margin-bottom:20px;">Enter your cancellation
            token and email to free your table slot.</p>
        <form class="cancel-form" id="cancel-form">
            <div>
                <label class="cf-label">Cancellation Token *</label>
                <input class="cf-input" type="text" id="cn-token" placeholder="e.g. afc5da053f42…" required
                    style="font-family:monospace;">
            </div>
            <div>
                <label class="cf-label">Email (Optional)</label>
                <input class="cf-input" type="email" id="cn-email" placeholder="john@example.com">
            </div>
            <button type="submit" class="btn-cancel-confirm" id="cn-submit">Confirm Cancellation</button>
        </form>
    </div>
</div>

<!-- schedule modal -->
<div class="modal-backdrop" id="modal-table-schedule">
    <div class="modal-box" style="max-width:620px;">
        <button class="modal-close" onclick="closeModal('modal-table-schedule')">&times;</button>
        <span class="modal-icon"></span>
        <div class="modal-title" id="ts-modal-title">Table Reservation History</div>
        <p style="text-align:center;color:var(--muted);font-size:0.84rem;margin-bottom:16px;" id="ts-modal-sub">
            All logged reservations for this table
        </p>
        <div id="ts-modal-list"
            style="display:flex;flex-direction:column;gap:10px;max-height:360px;overflow-y:auto;padding-right:6px;">
            <div style="text-align:center;padding:24px;color:var(--muted);">Select a table to view history</div>
        </div>
    </div>
</div>

<!-- toast -->
<div class="res-toast" id="res-toast">
    <span id="toast-ico"></span>
    <span id="toast-msg">Done</span>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
    (function () {
        'use strict';

        const API_TABLES = '../api/tables.php';
        const API_CREATE = '../api/reservations/create.php';
        const API_CANCEL = '../api/reservations/cancel.php';
        const API_TODAY = '../api/reservations/today.php';
        const API_TABLE_RES = '../api/reservations/table_reservations.php';

        let selectedId = null;


        // dom elements
        const slotDate = document.getElementById('slot-date');
        const slotTime = document.getElementById('slot-time');
        const slotDur = document.getElementById('slot-dur');
        const statFree = document.getElementById('stat-free');
        const statReserved = document.getElementById('stat-reserved');
        const sidebar = document.getElementById('res-sidebar');
        const sideEmpty = document.getElementById('sidebar-empty');
        const sideDetail = document.getElementById('res-detail');
        const detailZone = document.getElementById('detail-zone');
        const detailName = document.getElementById('detail-name');
        const detailSeats = document.getElementById('detail-seats');
        const detailCap = document.getElementById('detail-cap-text');
        const hiddenId = document.getElementById('selected-id');
        const form = document.getElementById('res-form');
        const submitBtn = document.getElementById('res-submit');
        const fWindow = document.getElementById('f-window');

        // slot sync
        function syncWindowLabel() {
            fWindow.value = slotDur.value + 'h';
        }
        slotDate.addEventListener('change', () => { refreshFloor(); syncWindowLabel(); });
        slotTime.addEventListener('change', () => { refreshFloor(); syncWindowLabel(); });
        slotDur.addEventListener('change', () => { refreshFloor(); syncWindowLabel(); });
        syncWindowLabel();

        // refresh availability
        async function refreshFloor() {
            try {
                const currentSelected = selectedId;
                const r = await fetch(`${API_TABLES}?date=${slotDate.value}&time=${slotTime.value}&duration=${slotDur.value}`);
                const j = await r.json();
                if (!j.success) return;

                let freeN = 0, resN = 0;
                j.data.forEach(t => {
                    const el = document.getElementById('table-' + t.id);
                    if (!el) return;
                    const isRes = t.status === 'RESERVED';
                    isRes ? resN++ : freeN++;

                    const wasSelected = parseInt(currentSelected) === t.id;
                    const newCls = isRes ? 'reserved' : 'free';
                    el.className = `res-table ${newCls}`;
                    el.dataset.status = newCls;

                    if (wasSelected) {
                        el.classList.add('selected');
                    }

                    // lock icon
                    const lock = el.querySelector('.lock-icon');
                    if (isRes && !lock) {
                        const l = document.createElement('span');
                        l.className = 'lock-icon'; l.textContent = '';
                        el.prepend(l);
                    } else if (!isRes && lock) { lock.remove(); }

                    el.setAttribute('tabindex', '0');
                    el.setAttribute('aria-disabled', 'false');
                });

                statFree.textContent = freeN;
                statReserved.textContent = resN;
                attachHandlers();

                if (selectedId) {
                    const currentEl = document.getElementById('table-' + selectedId);
                    if (currentEl) {
                        const isReservedNow = currentEl.dataset.status === 'reserved';
                        submitBtn.disabled = isReservedNow;
                        submitBtn.style.opacity = isReservedNow ? '0.5' : '1';
                        submitBtn.innerHTML = isReservedNow ? ' Reserved for this Slot' : '<span></span>Confirm Reservation';
                    }
                }
            } catch (err) { console.warn('Floor refresh error:', err); }
        }

        function attachHandlers() {
            document.querySelectorAll('.res-table').forEach(el => {
                el.onclick = onTableClick;
                el.onkeydown = e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onTableClick.call(el, e); } };
            });
        }

        function deselectTable() {
            if (selectedId) {
                const prev = document.getElementById('table-' + selectedId);
                if (prev) prev.classList.remove('selected');
            }
            selectedId = null;
            sideDetail.classList.remove('visible');
            sideEmpty.style.display = '';
            sidebar.classList.remove('has-selection');
        }

        function onTableClick(e) {
            const el = e.currentTarget || this;
            const tid = el.dataset.id;
            const isReserved = el.dataset.status === 'reserved';

            if (selectedId) {
                const prev = document.getElementById('table-' + selectedId);
                if (prev && prev !== el) prev.classList.remove('selected');
            }
            el.classList.add('selected');
            selectedId = tid;

            const cap = parseInt(el.dataset.capacity, 10);
            detailZone.textContent = ' ' + el.dataset.zone + ' Zone';
            detailName.textContent = el.dataset.name;
            hiddenId.value = selectedId;

            detailSeats.innerHTML = '';
            for (let i = 0; i < cap; i++) {
                const d = document.createElement('span');
                d.className = 'big-seat-dot';
                detailSeats.appendChild(d);
            }
            detailCap.textContent = ' ' + cap + ' seats';

            if (isReserved) {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.5';
                submitBtn.innerHTML = ' Reserved for this Slot';
            } else {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.innerHTML = '<span></span>Confirm Reservation';
            }

            sideEmpty.style.display = 'none';
            sideDetail.classList.add('visible');
            sidebar.classList.add('has-selection');

            if (window.innerWidth < 1080) sidebar.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // table schedule
        async function loadTableSchedule(tableId, date) {
            const listEl = document.getElementById('table-schedule-list');
            if (!listEl) return;

            listEl.innerHTML = '<div style="text-align:center;padding:10px;color:var(--muted);">Loading schedule…</div>';

            try {
                const res = await fetch(`${API_TABLE_RES}?table_id=${tableId}&date=${date}`);
                const j = await res.json();

                if (!j.success || j.data.length === 0) {
                    listEl.innerHTML = `
                    <div style="background:rgba(46,213,115,0.06);border:1px solid rgba(46,213,115,0.2);color:#2ed573;padding:10px 12px;border-radius:10px;text-align:center;font-size:0.8rem;">
                         No reservations for ${j.table ? j.table.name : 'this table'} on ${date}. Table is free all day!
                    </div>
                `;
                } else {
                    listEl.innerHTML = j.data.map(r => `
                    <div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);border-radius:10px;padding:9px 12px;display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <div>
                            <strong style="color:var(--text);font-size:0.84rem;display:block;">${r.start_fmt} – ${r.end_fmt} (${r.duration_hours}h)</strong>
                            <span style="font-size:0.75rem;color:var(--muted);">${r.customer_name} · ${r.guests} guests</span>
                        </div>
                        <span style="font-size:0.67rem;font-weight:700;padding:2px 8px;border-radius:50px;color:${r.status === 'CONFIRMED' ? '#2ed573' : (r.status === 'CANCELLED' ? '#ff4757' : '#ffa500')};background:${r.status === 'CONFIRMED' ? 'rgba(46,213,115,0.12)' : 'rgba(255,71,87,0.12)'};">
                            ${r.status}
                        </span>
                    </div>
                `).join('');
                }

                fetchFullHistory(tableId);
            } catch (err) {
                listEl.innerHTML = '<div style="color:#ff6b7a;padding:8px;text-align:center;">Failed to load table schedule.</div>';
            }
        }

        async function fetchFullHistory(tableId) {
            const modalTitle = document.getElementById('ts-modal-title');
            const modalSub = document.getElementById('ts-modal-sub');
            const modalList = document.getElementById('ts-modal-list');
            if (!modalList) return;

            try {
                const res = await fetch(`${API_TABLE_RES}?table_id=${tableId}`);
                const j = await res.json();
                if (!j.success) return;

                modalTitle.textContent = `Schedule & Log: ${j.table.name} (${j.table.zone} Zone)`;
                modalSub.textContent = `Total Logged Bookings: ${j.count} · Capacity: ${j.table.capacity} Seats`;

                if (j.data.length === 0) {
                    modalList.innerHTML = '<div style="text-align:center;padding:24px;color:var(--muted);">No booking history recorded for this table yet.</div>';
                } else {
                    modalList.innerHTML = j.data.map(r => `
                    <div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);border-radius:12px;padding:12px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div>
                            <strong style="color:var(--text);font-size:0.9rem;">${r.res_date}</strong>
                            <div style="color:var(--gold);font-size:0.8rem;font-weight:600;margin-top:2px;">${r.start_fmt} – ${r.end_fmt} (${r.duration_hours}h)</div>
                            <div style="color:var(--muted);font-size:0.78rem;margin-top:2px;">Guest: <strong>${r.customer_name}</strong>(${r.guests} guests) · ${r.customer_phone}</div>
                        </div>
                        <span style="font-size:0.72rem;font-weight:700;padding:3px 10px;border-radius:50px;color:${r.status === 'CONFIRMED' ? '#2ed573' : (r.status === 'CANCELLED' ? '#ff4757' : '#ffa500')};background:${r.status === 'CONFIRMED' ? 'rgba(46,213,115,0.12)' : 'rgba(255,71,87,0.12)'};">
                            ${r.status}
                        </span>
                    </div>
                `).join('');
                }
            } catch (e) { /* silent */ }
        }

        // reservation form
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const name = document.getElementById('f-name').value.trim();
            const email = document.getElementById('f-email').value.trim();
            const phone = document.getElementById('f-phone').value.trim();
            if (!name || !email || !phone) { showToast('', 'Name, email, and phone are required.', true); return; }
            if (!selectedId) { showToast('', 'Please select a table first.', true); return; }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Confirming…';

            try {
                const res = await fetch(API_CREATE, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        table_id: selectedId,
                        customer_name: name,
                        customer_email: email,
                        customer_phone: phone,
                        res_date: slotDate.value,
                        start_time: slotTime.value,
                        duration_hours: slotDur.value,
                        guests: document.getElementById('f-guests').value
                    })
                });
                const j = await res.json();

                if (j.success) {
                    const d = j.data;
                    document.getElementById('cf-table').textContent = `${d.table_name} · ${d.zone} Zone`;
                    document.getElementById('cf-name').textContent = d.customer_name;
                    document.getElementById('cf-contact').textContent = `${d.customer_email} · ${d.customer_phone}`;
                    document.getElementById('cf-slot').textContent = `${d.res_date} @ ${d.eta_time} (${d.duration_hours}h)`;
                    document.getElementById('cf-end').textContent = d.end_time;
                    document.getElementById('cf-grace').textContent = d.grace_deadline;
                    document.getElementById('cf-token').textContent = d.cancellation_token;
                    document.getElementById('cn-token').value = d.cancellation_token;
                    document.getElementById('cn-email').value = d.customer_email;

                    openModal('modal-confirm');
                    deselectTable();
                    refreshFloor();
                    loadTodayBookings();
                    showToast('', 'Table reserved successfully!');
                    form.reset();
                    syncWindowLabel();
                } else {
                    showToast('', j.error || 'Booking failed.', true);
                }
            } catch (err) { showToast('', 'Network error.', true); }
            finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span></span>Confirm Reservation';
            }
        });

        // cancellation form
        document.getElementById('cancel-form').addEventListener('submit', async e => {
            e.preventDefault();
            const token = document.getElementById('cn-token').value.trim();
            const email = document.getElementById('cn-email').value.trim();
            const btn = document.getElementById('cn-submit');
            if (!token) { showToast('', 'Cancellation token is required.', true); return; }

            btn.disabled = true; btn.textContent = 'Cancelling…';
            try {
                const res = await fetch(API_CANCEL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ cancellation_token: token, customer_email: email })
                });
                const j = await res.json();
                if (j.success) {
                    closeModal('modal-cancel');
                    refreshFloor();
                    loadTodayBookings();
                    showToast('', j.message || 'Reservation cancelled.');
                } else { showToast('', j.error || 'Invalid token.', true); }
            } catch (err) { showToast('', 'Network error.', true); }
            finally { btn.disabled = false; btn.textContent = 'Confirm Cancellation'; }
        });

        // modal helpers
        window.openModal = id => document.getElementById(id).classList.add('open');
        window.closeModal = id => document.getElementById(id).classList.remove('open');
        window.copyToken = () => {
            navigator.clipboard.writeText(document.getElementById('cf-token').textContent)
                .then(() => showToast('', 'Token copied!'));
        };

        // toast
        function showToast(ico, msg, isError = false) {
            document.getElementById('toast-ico').textContent = ico;
            document.getElementById('toast-msg').textContent = msg;
            const t = document.getElementById('res-toast');
            t.style.borderColor = isError ? 'rgba(255,71,87,0.4)' : 'rgba(46,213,115,0.4)';
            t.classList.add('visible');
            setTimeout(() => t.classList.remove('visible'), 4000);
        }

        // live bookings ticker
        const REFRESH_MS = 30000;
        let timerInterval, timerRemaining = REFRESH_MS / 1000;

        async function loadTodayBookings() {
            const spin = document.getElementById('refresh-spin');
            spin.classList.add('spinning');
            try {
                const res = await fetch(API_TODAY);
                const j = await res.json();
                renderBookings(j);
            } catch (e) { /* silent */ }
            finally { spin.classList.remove('spinning'); }
        }

        function renderBookings(j) {
            const body = document.getElementById('live-body');
            if (!j.success || j.count === 0) {
                body.innerHTML = '<div class="live-empty"><span></span>No confirmed bookings for today yet.</div>';
                return;
            }
            body.innerHTML = j.data.map(r => `
            <div class="booking-ticker-row ${r.is_current ? 'is-current' : ''}">
                <div class="btick-table">${r.table_name}</div>
                <div class="btick-info">
                    <div class="btick-name">${r.customer_name}</div>
                    <div class="btick-meta">${r.zone} · ${r.guests} guests</div>
                </div>
                <div class="btick-time">
                    <div class="btick-time-val">${r.start_fmt}</div>
                    <div class="btick-time-sub">→ ${r.end_fmt}</div>
                    ${r.is_current ? '<span class="btick-now">NOW</span>' : ''}
                </div>
            </div>
        `).join('');
        }

        function startCountdown() {
            clearInterval(timerInterval);
            timerRemaining = REFRESH_MS / 1000;
            timerInterval = setInterval(() => {
                timerRemaining--;
                const pct = (timerRemaining / (REFRESH_MS / 1000)) * 100;
                const bar = document.getElementById('live-timer-bar');
                if (bar) bar.style.width = pct + '%';
                if (timerRemaining <= 0) {
                    loadTodayBookings();
                    timerRemaining = REFRESH_MS / 1000;
                }
            }, 1000);
        }

        // init
        refreshFloor();
        loadTodayBookings();
        startCountdown();
    })();
</script>
</body>

</html>