<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Branch Dashboard — DreamPos Membership')</title>

  <!-- Local Bundled Assets (Offline/Intranet Ready) -->
  <link rel="stylesheet" href="{{ asset('vendor/assets/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/assets/fontawesome.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/assets/flatpickr.min.css') }}">
  <script src="{{ asset('vendor/assets/chart.umd.min.js') }}"></script>
  <script src="{{ asset('vendor/assets/qrcode.min.js') }}"></script>
  <script src="{{ asset('vendor/assets/flatpickr.min.js') }}"></script>
  <!-- Optional Tailwind Utilities (preflight disabled) -->
  <script>
    window.tailwind = { config: { corePlugins: { preflight: false } } };
  </script>
  <script src="https://cdn.tailwindcss.com" defer></script>

  <style>
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background-color: #f8fafc;
      color: #0f172a;
      font-size: 14px;
    }
    .table {
      font-variant-numeric: tabular-nums;
    }
    .table-responsive thead th {
      position: sticky;
      top: 0;
      z-index: 2;
      background-color: #f8fafc;
    }
    .sidebar-dark {
      background: #1e293b;
      color: #e2e8f0;
    }
    .sidebar-link {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      border-radius: 8px;
      color: #cbd5e1;
      text-decoration: none;
      font-weight: 500;
      cursor: pointer;
      transition: background .15s, color .15s;
    }
    .sidebar-link:hover { background: #334155; color: #fff; }
    .sidebar-link.active { background: #2563eb; color: #fff; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35); }
    .card-clean {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
      background: #fff;
    }
    /* Local Tailwind-equivalent utility fallbacks for offline/intranet mode */
    .text-xs { font-size: 0.75rem; line-height: 1rem; }
    .text-sm { font-size: 0.875rem; line-height: 1.25rem; }
    .bg-slate-50 { background-color: #f8fafc; }
    .bg-slate-100 { background-color: #f1f5f9; }
    .bg-slate-900 { background-color: #0f172a; }
    .text-slate-200 { color: #e2e8f0; }
    .text-slate-300 { color: #cbd5e1; }
    .text-slate-400 { color: #94a3b8; }
    .text-slate-600 { color: #475569; }
    .text-slate-700 { color: #334155; }
    .text-slate-800 { color: #1e293b; }
    .text-slate-900 { color: #0f172a; }
    .text-indigo-200 { color: #c7d2fe; }
    .text-indigo-600 { color: #4f46e5; }
    .text-amber-300 { color: #fcd34d; }
    .text-violet-300 { color: #c4b5fd; }
    .text-cyan-300 { color: #67e8f9; }
    .text-emerald-300 { color: #6ee7b7; }
    .text-rose-300 { color: #fda4af; }
    .text-sky-300 { color: #7dd3fc; }

    /* P2-3: Eye-Comfort Soft-Slate Theme */
    body.theme-comfort, body.theme-comfort .bg-slate-100 { background-color: #111827 !important; color: #f1f5f9 !important; }
    body.theme-comfort header, body.theme-comfort .card, body.theme-comfort .dash-panel, body.theme-comfort .modal-content {
      background-color: #1e293b !important; color: #f1f5f9 !important; border-color: #334155 !important;
    }
    body.theme-comfort .card-header, body.theme-comfort .card-footer, body.theme-comfort .bg-white, body.theme-comfort .bg-light, body.theme-comfort .bg-slate-50 {
      background-color: #1e293b !important; color: #f1f5f9 !important; border-color: #334155 !important;
    }
    body.theme-comfort .table {
      --bs-table-color: #f1f5f9; --bs-table-bg: #1e293b; --bs-table-hover-color: #ffffff;
      --bs-table-hover-bg: #293548; --bs-table-border-color: #334155; color: #f1f5f9 !important;
    }
    body.theme-comfort .table td, body.theme-comfort .table th { color: #f1f5f9 !important; border-color: #334155 !important; }
    body.theme-comfort .table-light, body.theme-comfort .table-responsive thead th { background-color: #0f172a !important; color: #e2e8f0 !important; border-color: #334155 !important; }
    body.theme-comfort .list-group-item { background-color: #1e293b !important; color: #f1f5f9 !important; border-color: #334155 !important; }
    body.theme-comfort .list-group-item.active { background-color: #2563eb !important; color: #ffffff !important; border-color: #2563eb !important; }
    body.theme-comfort .list-group-item-action:hover { background-color: #293548 !important; }
    body.theme-comfort .form-control, body.theme-comfort .form-select { background-color: #0f172a !important; color: #f8fafc !important; border-color: #475569 !important; }
    body.theme-comfort .text-muted { color: #cbd5e1 !important; }
    body.theme-comfort .text-slate-800, body.theme-comfort .text-slate-900 { color: #f1f5f9 !important; }
    body.theme-comfort h1, body.theme-comfort h2, body.theme-comfort h3, body.theme-comfort .h4, body.theme-comfort .h5, body.theme-comfort .h6 { color: #f8fafc !important; }
    body.theme-comfort .kpi-card { color: #0f172a !important; }
    body.theme-comfort .kpi-card .h4, body.theme-comfort .kpi-card .text-muted, body.theme-comfort .kpi-card .small { color: #1e293b !important; }
    body.theme-comfort .table-warning td { background-color: rgba(245, 158, 11, 0.18) !important; color: #fef3c7 !important; }

    @media print {
      .no-print { display: none !important; }
      #tab-reports .d-md-block { display: block !important; }
      #tab-reports .d-md-none { display: none !important; }
    }
  </style>
  @stack('styles')
</head>
<body>
  @yield('content')

  <!-- Local jQuery 3.7.1 + Bootstrap 5.3.3 Bundle -->
  <script src="{{ asset('vendor/assets/jquery-3.7.1.min.js') }}"></script>
  <script src="{{ asset('vendor/assets/bootstrap.bundle.min.js') }}"></script>
  <script>
    $.ajaxSetup({
      headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });
  </script>
  @stack('scripts')
</body>
</html>
