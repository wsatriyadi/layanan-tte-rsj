<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px 56px 56px 56px; }
    body { font-family: "Times New Roman", Times, serif; font-size: 15px; line-height: 1.45; color: #000; }
    table { font-size: 15px; }
    th, td { padding: 5px 7px; }
</style>
</head>
<body>
@include('surat.isi', ['untukPdf' => true])
</body>
</html>
