<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $dataset['title'] }}</title>
    <style>
        @page {
            margin: 18mm 14mm 18mm 14mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #202124;
            line-height: 1.35;
        }
        .header {
            border-bottom: 1.5px solid #465B78;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            font-size: 13pt;
            margin: 0 0 3px 0;
            color: #202124;
        }
        .header p {
            margin: 0;
            font-size: 9pt;
            color: #6B7280;
        }
        .meta {
            margin-top: 4px;
            font-size: 8pt;
            color: #6B7280;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
            font-size: 8.5pt;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th {
            background-color: #F1F3F5;
            color: #202124;
            font-weight: bold;
            text-align: left;
            padding: 6px 7px;
            border: 1px solid #D1D5DB;
            word-wrap: break-word;
        }
        td {
            padding: 5px 7px;
            border: 1px solid #E5E7EB;
            word-wrap: break-word;
        }
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 8pt;
            color: #6B7280;
            border-top: 1px solid #E5E7EB;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $dataset['title'] }}</h1>
        <p>{{ $dataset['subtitle'] }}</p>
        <p class="meta">Studora &bull; Tanggal cetak: {{ $printedAt }}</p>
    </div>

    @if (empty($dataset['rows']))
        <p>Tidak ada data yang sesuai dengan filter yang dipilih.</p>
    @else
        <table>
            <thead>
                <tr>
                    @foreach ($dataset['headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($dataset['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <script type="text/php">
        if (isset($pdf)) {
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $font = $fontMetrics->get_font("DejaVu Sans", "normal");
            $size = 8;
            $width = $pdf->get_width();
            $height = $pdf->get_height();
            $pdf->page_text($width - 115, $height - 22, $text, $font, $size, [0.42, 0.45, 0.5]);
        }
    </script>
</body>
</html>
