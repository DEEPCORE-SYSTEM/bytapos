@if(!empty($receipt_details->sunat_is_cpe))
    @include('sale_pos.receipts.sunat')
@else
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { color: #111; font-family: dejavusans, sans-serif; font-size: 10pt; }
        .row { clear: both; width: 100%; }
        .col-4 { float: left; width: 33.333%; }
        .col-6 { float: left; width: 50%; }
        .col-8 { float: left; width: 66.666%; }
        .col-12, .col-md-12 { width: 100%; }
        .text-center { text-align: center; }
        .text-start { text-align: left; }
        .text-end { text-align: right; }
        .float-start { float: left; }
        .float-end { float: right; }
        .d-block.mx-auto { display: block; margin-left: auto; margin-right: auto; }
        .table { border-collapse: collapse; margin-bottom: 10px; width: 100%; }
        .table th, .table td { border-bottom: 1px solid #bbb; padding: 4px; vertical-align: top; }
        .table-slim th, .table-slim td { border: 0; padding: 2px 4px; }
        .word-wrap { overflow-wrap: anywhere; }
        h2, h3, p { margin: 4px 0; }
        small { font-size: 8pt; }
    </style>
</head>
<body>
    @include('sale_pos.receipts.classic')
</body>
</html>
@endif
