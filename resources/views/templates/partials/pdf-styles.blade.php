<style>
/* Base PDF styles shared across documents */
@page {
  margin: 18mm 14mm 18mm 14mm;
}

/* Embed Inter UI fonts for Dompdf */
@font-face {
  font-family: 'Inter';
  font-style: normal;
  font-weight: 400;
  src: url('{{ storage_path('fonts/Inter-UI-Regular.ttf') }}') format('truetype'),
       url('{{ storage_path('fonts/Inter-UI-Regular.otf') }}') format('opentype');
}
@font-face {
  font-family: 'Inter';
  font-style: normal;
  font-weight: 500;
  src: url('{{ storage_path('fonts/Inter-UI-Medium.ttf') }}') format('truetype'),
       url('{{ storage_path('fonts/Inter-UI-Medium.otf') }}') format('opentype');
}
@font-face {
  font-family: 'Inter';
  font-style: normal;
  font-weight: 600;
  src: url('{{ storage_path('fonts/Inter-UI-SemiBold.ttf') }}') format('truetype'),
       url('{{ storage_path('fonts/Inter-UI-SemiBold.otf') }}') format('opentype');
}
@font-face {
  font-family: 'Inter';
  font-style: normal;
  font-weight: 700;
  src: url('{{ storage_path('fonts/Inter-UI-Bold.ttf') }}') format('truetype'),
       url('{{ storage_path('fonts/Inter-UI-Bold.otf') }}') format('opentype');
}
@font-face {
  font-family: 'Inter';
  font-style: italic;
  font-weight: 700;
  src: url('{{ storage_path('fonts/Inter-UI-BoldItalic.ttf') }}') format('truetype'),
       url('{{ storage_path('fonts/Inter-UI-BoldItalic.otf') }}') format('opentype');
}

* { box-sizing: border-box; }

html, body {
  font-family: 'Inter', 'DejaVu Sans', Arial, sans-serif;
  color: #1f2937;
  line-height: 1.45;
}

h1, h2, h3, h4 {
  color: #153b7c;
  margin: 0 0 6px 0;
  font-weight: 600;
}

p { margin: 0 0 8px 0; }

.table {
  width: 100%;
  border-collapse: collapse;
  background: #ffffff;
}
.table th,
.table td {
  border: 1px solid #e5e7eb;
  padding: 8px 10px;
  font-size: 12px;
}
.table thead { display: table-header-group; }
.table tfoot { display: table-row-group; }
.table tr { page-break-inside: avoid; }

.section {
  margin-bottom: 14px;
  page-break-inside: avoid;
}

.badge {
  display: inline-block;
  background: #153b7c;
  color: #ffffff;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
}

.muted { color: #6b7280; }
.small { font-size: 11px; }

.header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.hr { height: 1px; background: #e5e7eb; border: 0; margin: 8px 0; }
</style>

