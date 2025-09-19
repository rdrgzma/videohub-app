<!DOCTYPE html>
<html>
<head>
    <title>Pagamento PIX</title>
    <style>body { font-family: sans-serif; padding: 2em; } pre { background-color: #f4f4f4; padding: 1em; border-radius: 5px; white-space: pre-wrap; word-break: break-all;} img { border: 1px solid #ccc; max-width: 250px; } textarea { width: 100%; box-sizing: border-box; } </style>
</head>
<body>
<h1>Pagamento via PIX</h1>

@if (isset($retornoApi['qr_codes']) && !empty($retornoApi['qr_codes']))
    <p>Utilize o QR Code abaixo para efetuar o pagamento ou copie o código.</p>
    @php
        $qrCodeData = $retornoApi['qr_codes'][0];
        $qrCodeImageUrl = '';
        foreach ($qrCodeData['links'] as $link) {
            if ($link['rel'] === 'QRCODE.PNG') { $qrCodeImageUrl = $link['href']; break; }
        }
    @endphp

    @if ($qrCodeImageUrl) <img src="{{ $qrCodeImageUrl }}" alt="QR Code PIX" /> @endif

    <h3>Código PIX (Copia e Cola):</h3>
    <textarea rows="4" cols="50" readonly>{{ $qrCodeData['text'] ?? 'Código não disponível' }}</textarea>
@else
    <p style="color:red;">Não foi possível gerar o QR Code para o pagamento.</p>
@endif
<hr>
<h3>Depuração da API</h3>
<h4>Dados Enviados:</h4>
<pre>{{ json_encode($dadosEnviados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
<h4>Retorno da API:</h4>
<pre>{{ json_encode($retornoApi, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
</body>
</html>
