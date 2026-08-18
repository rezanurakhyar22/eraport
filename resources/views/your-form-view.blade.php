<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
<form action="/import/excel" method="post" enctype="multipart/form-data">
@method('post')   
@csrf
    <input type="file" name="excel_file">
    <button type="submit">Import Excel</button>
</form>

<!-- Tampilkan data hasil import -->

</body>
</html>