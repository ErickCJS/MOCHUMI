<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Exportación demasiado extensa</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f5f7f5;color:#1c2b22;display:grid;place-items:center;min-height:100vh;margin:0}
        main{max-width:560px;padding:32px;background:#fff;border:1px solid #dce5dc;border-radius:16px;text-align:center}
        h1{color:#174d3c;font-size:22px}p{line-height:1.6}
    </style>
</head>
<body>
<main>
    <h1>El reporte supera el límite para PDF</h1>
    <p>Se encontraron {{ number_format($count) }} bienes. Para evitar un PDF difícil de manejar, usa la exportación a Excel o aplica filtros para reducir los resultados.</p>
</main>
</body>
</html>
