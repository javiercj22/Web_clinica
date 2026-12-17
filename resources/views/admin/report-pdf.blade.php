<!doctype html>
<html lang="es"><meta charset="utf-8">
<style>
body {font: 10pt "DejaVu Sans"; color:#103c50}
h1 {font-size:18pt} table {width:100%;border-collapse: collapse;table-layout:fixed}
th,td {text-align:left; padding:7px; border-bottom:1px solid #dbe7ea; word-wrap:break-word}
th {background:#007c91;color:white} td:last-child {text-align:right}
</style>
<body>
<h1>{{ $title }}</h1><p>{{ $summary }}</p><p>Total del período · {{ $total }}</p>
<table><thead><tr>@foreach($headers as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
</body></html>
