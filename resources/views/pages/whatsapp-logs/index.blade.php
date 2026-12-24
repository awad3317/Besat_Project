@extends('layouts.app')

@section('title', 'سجلات رسائل الواتساب')
@section('Breadcrumb', 'سجلات رسائل الواتساب')

@section('style')
    <style>
        .wal-stack > * + * {
            margin-top: 1.25rem;
        }
        .wal-kpi-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.875rem;
        }
        @media (min-width: 768px) {
            .wal-kpi-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (min-width: 1280px) {
            .wal-kpi-grid {
                grid-template-columns: repeat(6, minmax(0, 1fr));
            }
        }
        .wal-kpi-card {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: space-between;
            padding: 1rem;
            border-radius: 0.875rem;
            background-color: #ffffff;
            border: 1px solid #e4e7ec;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
            text-align: right;
        }
        .wal-kpi-card:hover {
            box-shadow: 0 4px 12px rgba(16, 24, 40, 0.08);
            transform: translateY(-1px);
        }
        .dark .wal-kpi-card {
            background-color: rgba(255, 255, 255, 0.03);
            border-color: #1f2937;
        }
        .dark .wal-kpi-card:hover {
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
        }
        .wal-kpi-card.is-active {
            border: 2px solid #dc6803;
            box-shadow: 0 0 0 3px rgba(220, 104, 3, 0.1);
        }
        .wal-kpi-card.is-warning {
            background-color: #fffbfa;
            border-color: #fda29b;
        }
        .dark .wal-kpi-card.is-warning {
            background-color: rgba(240, 68, 56, 0.08);
            border-color: rgba(240, 68, 56, 0.4);
        }
        .wal-kpi-card.is-warning.is-active {
            border: 2px solid #d92d20;
            box-shadow: 0 0 0 3px rgba(217, 45, 32, 0.14);
        }
        .wal-kpi-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.625rem;
            background-color: #f2f4f7;
            color: #475467;
        }
        .dark .wal-kpi-icon {
            background-color: #1d2939;
            color: #d0d5dd;
        }
        .wal-kpi-icon.is-brand {
            background-color: #fffaeb;
            color: #dc6803;
        }
        .dark .wal-kpi-icon.is-brand {
            background-color: rgba(220, 104, 3, 0.18);
            color: #fdb022;
        }
        .wal-kpi-icon.is-success {
            background-color: #ecfdf3;
            color: #067647;
        }
        .dark .wal-kpi-icon.is-success {
            background-color: rgba(18, 183, 106, 0.16);
            color: #6ce9a6;
        }
        .wal-kpi-icon.is-danger {
            background-color: #fef3f2;
            color: #d92d20;
        }
        .dark .wal-kpi-icon.is-danger {
            background-color: rgba(240, 68, 56, 0.18);
            color: #fda29b;
        }
        .wal-kpi-icon.is-amber {
            background-color: #fef0c7;
            color: #b54708;
        }
        .dark .wal-kpi-icon.is-amber {
            background-color: rgba(247, 144, 9, 0.2);
            color: #fdb022;
        }
        .wal-panel {
            border-radius: 1rem;
            border: 1px solid #e4e7ec;
            background-color: #ffffff;
        }
        .dark .wal-panel {
            border-color: #1f2937;
            background-color: rgba(255, 255, 255, 0.03);
        }
        .wal-filters-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .wal-filters-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .wal-filters-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .wal-search-col {
            grid-column: span 1 / span 1;
        }
        @media (min-width: 640px) {
            .wal-search-col {
                grid-column: span 2 / span 2;
            }
        }
        .wal-bypass-label {
            color: #b42318;
        }
        .dark .wal-bypass-label {
            color: #fda29b;
        }
        .wal-bypass-value {
            color: #d92d20;
        }
        .dark .wal-bypass-value {
            color: #f97066;
        }
        .wal-input, .wal-select {
            width: 100%;
            height: 2.375rem;
            padding: 0 0.75rem;
            font-size: 0.8125rem;
            color: #1d2939;
            background-color: #ffffff;
            border: 1px solid #d0d5dd;
            border-radius: 0.5rem;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .wal-input:focus, .wal-select:focus {
            border-color: #dc6803;
            box-shadow: 0 0 0 3px rgba(220, 104, 3, 0.12);
        }
        .dark .wal-input, .dark .wal-select {
            color: #f2f4f7;
            background-color: #101828;
            border-color: #344054;
        }
        .dark .wal-input:focus, .dark .wal-select:focus {
            border-color: #fdb022;
            box-shadow: 0 0 0 3px rgba(253, 176, 34, 0.14);
        }
        .wal-label {
            display: block;
            margin-bottom: 0.3rem;
            font-size: 0.72rem;
            font-weight: 600;
            color: #475467;
        }
        .dark .wal-label {
            color: #98a2b3;
        }
        .wal-preset-btn {
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 0.5rem;
            border: 1px solid #d0d5dd;
            background-color: #f9fafb;
            color: #344054;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wal-preset-btn:hover {
            border-color: #dc6803;
            color: #dc6803;
        }
        .wal-preset-btn.is-active {
            background-color: #dc6803;
            border-color: #dc6803;
            color: #ffffff;
        }
        .dark .wal-preset-btn {
            background-color: #1d2939;
            border-color: #344054;
            color: #d0d5dd;
        }
        .dark .wal-preset-btn.is-active {
            background-color: #dc6803;
            border-color: #dc6803;
            color: #ffffff;
        }
        .wal-reset-btn {
            padding: 0.35rem 0.85rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 0.5rem;
            border: 1px solid #fecdca;
            background-color: #fef3f2;
            color: #b42318;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wal-reset-btn:hover {
            background-color: #fee4e2;
        }
        .dark .wal-reset-btn {
            background-color: rgba(240, 68, 56, 0.14);
            border-color: rgba(240, 68, 56, 0.35);
            color: #fda29b;
        }
        .wal-table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
            font-size: 0.78rem;
        }
        .wal-table thead th {
            padding: 0.65rem 0.75rem;
            font-size: 0.7rem;
            font-weight: 700;
            color: #475467;
            background-color: #f9fafb;
            border-bottom: 1px solid #e4e7ec;
            white-space: nowrap;
        }
        .dark .wal-table thead th {
            color: #98a2b3;
            background-color: rgba(255, 255, 255, 0.02);
            border-bottom-color: #1f2937;
        }
        .wal-table tbody td {
            padding: 0.6rem 0.75rem;
            border-bottom: 1px solid #f2f4f7;
            vertical-align: middle;
        }
        .dark .wal-table tbody td {
            border-bottom-color: #1f2937;
        }
        .wal-table tbody tr:hover {
            background-color: #f9fafb;
        }
        .dark .wal-table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.025);
        }
        .wal-table tbody tr.is-bypass-row {
            background-color: rgba(240, 68, 56, 0.04);
        }
        .dark .wal-table tbody tr.is-bypass-row {
            background-color: rgba(240, 68, 56, 0.07);
        }
        .wal-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.18rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.69rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .wal-badge-sent, .wal-badge-verified {
            background-color: #ecfdf3;
            color: #067647;
            border: 1px solid #abefc6;
        }
        .dark .wal-badge-sent, .dark .wal-badge-verified {
            background-color: rgba(18, 183, 106, 0.16);
            color: #6ce9a6;
            border-color: rgba(18, 183, 106, 0.35);
        }
        .wal-badge-failed, .wal-badge-bypassed {
            background-color: #fef3f2;
            color: #b42318;
            border: 1px solid #fecdca;
        }
        .dark .wal-badge-failed, .dark .wal-badge-bypassed {
            background-color: rgba(240, 68, 56, 0.18);
            color: #fda29b;
            border-color: rgba(240, 68, 56, 0.4);
        }
        .wal-badge-pending {
            background-color: #fffaeb;
            color: #b54708;
            border: 1px solid #fedf89;
        }
        .dark .wal-badge-pending {
            background-color: rgba(247, 144, 9, 0.18);
            color: #fdb022;
            border-color: rgba(253, 176, 34, 0.38);
        }
        .wal-badge-neutral {
            background-color: #f2f4f7;
            color: #344054;
            border: 1px solid #e4e7ec;
        }
        .dark .wal-badge-neutral {
            background-color: #1d2939;
            color: #d0d5dd;
            border-color: #344054;
        }
        .wal-badge-info {
            background-color: #eff8ff;
            color: #175cd3;
            border: 1px solid #b2ddff;
        }
        .dark .wal-badge-info {
            background-color: rgba(46, 144, 250, 0.16);
            color: #84caff;
            border-color: rgba(46, 144, 250, 0.35);
        }
        .wal-detail-btn {
            padding: 0.3rem 0.65rem;
            font-size: 0.72rem;
            font-weight: 600;
            border-radius: 0.45rem;
            border: 1px solid #d0d5dd;
            background-color: #ffffff;
            color: #344054;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .wal-detail-btn:hover {
            border-color: #dc6803;
            color: #dc6803;
            background-color: #fffaf5;
        }
        .dark .wal-detail-btn {
            background-color: #1d2939;
            border-color: #344054;
            color: #e4e7ec;
        }
        .dark .wal-detail-btn:hover {
            border-color: #fdb022;
            color: #fdb022;
            background-color: rgba(220, 104, 3, 0.12);
        }
        .wal-profile-link {
            color: #475467;
            transition: color 0.15s ease;
        }
        .dark .wal-profile-link {
            color: #d0d5dd;
        }
        .wal-profile-link:hover {
            color: #dc6803 !important;
            text-decoration: underline;
        }
        /* Explicit Light / Dark Typography & Borders (never rely on missing Tailwind dark:* classes) */
        .wal-text-primary {
            color: #101828;
        }
        .dark .wal-text-primary {
            color: #f9fafb;
        }
        .wal-text-strong {
            color: #1d2939;
        }
        .dark .wal-text-strong {
            color: #eaecf0;
        }
        .wal-text-body {
            color: #344054;
        }
        .dark .wal-text-body {
            color: #d0d5dd;
        }
        .wal-text-muted {
            color: #667085;
        }
        .dark .wal-text-muted {
            color: #98a2b3;
        }
        .wal-text-subtle {
            color: #98a2b3;
        }
        .dark .wal-text-subtle {
            color: #667085;
        }
        .wal-border-b {
            border-bottom: 1px solid #e4e7ec;
        }
        .dark .wal-border-b {
            border-bottom-color: #1f2937;
        }
        .wal-code-inline {
            background-color: #f2f4f7;
            color: #1d2939;
            border: 1px solid #e4e7ec;
            padding: 0.15rem 0.45rem;
            border-radius: 0.35rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.72rem;
        }
        .dark .wal-code-inline {
            background-color: #1d2939;
            color: #f2f4f7;
            border-color: #344054;
        }
        .wal-error-label {
            color: #b42318;
        }
        .dark .wal-error-label {
            color: #fda29b;
        }
        .wal-pagination button,
        .wal-pagination span {
            color: #344054;
        }
        .dark .wal-pagination {
            border-top-color: #1f2937;
        }
        .dark .wal-pagination button {
            background-color: #1d2939;
            color: #e4e7ec;
            border: 1px solid #344054;
        }
        .dark .wal-pagination button:hover:not(:disabled) {
            background-color: #344054;
            color: #ffffff;
        }
        .dark .wal-pagination button:disabled {
            background-color: #101828;
            color: #475467;
            border-color: #1f2937;
        }
        .dark .wal-pagination span.bg-brand-500 {
            background-color: #dc6803;
            color: #ffffff;
        }
        .dark .wal-pagination span:not(.bg-brand-500) {
            color: #98a2b3;
        }
        /* Modal */
        .wal-modal-backdrop {
            background-color: rgba(16, 24, 40, 0.5);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        .dark .wal-modal-backdrop {
            background-color: rgba(0, 0, 0, 0.72);
        }
        .wal-modal-box {
            background-color: #ffffff;
            border: 1px solid #e4e7ec;
            border-radius: 1rem;
            box-shadow: 0 24px 48px -12px rgba(16, 24, 40, 0.25);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        }
        .dark .wal-modal-box {
            background-color: #101828;
            border-color: #344054;
            box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.7);
        }
        .wal-code-block {
            background-color: #0c111d;
            color: #e4e7ec;
            border: 1px solid #1f2937;
            border-radius: 0.625rem;
            padding: 0.875rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.72rem;
            line-height: 1.55;
            overflow-x: auto;
            max-height: 260px;
            white-space: pre-wrap;
            word-break: break-word;
            text-align: left;
        }
        .wal-meta-box {
            padding: 0.75rem;
            border-radius: 0.625rem;
            background-color: #f9fafb;
            border: 1px solid #eaecf0;
        }
        .dark .wal-meta-box {
            background-color: #1d2939;
            border-color: #344054;
        }
        .wal-chain-item {
            padding: 0.65rem 0.85rem;
            border-radius: 0.625rem;
            border: 1px solid #e4e7ec;
            background-color: #ffffff;
        }
        .dark .wal-chain-item {
            background-color: #101828;
            border-color: #344054;
        }
        .wal-chain-item.is-current {
            border-color: #dc6803;
            background-color: #fffaf5;
        }
        .dark .wal-chain-item.is-current {
            border-color: #fdb022;
            background-color: rgba(220, 104, 3, 0.1);
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
@endsection

@section('content')
    <livewire:whatsapp-logs.index />
@endsection
