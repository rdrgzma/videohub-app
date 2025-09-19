<!DOCTYPE html>
<html>
<head>
    <title>Pagamento com Cartão de Crédito</title>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://assets.pagseguro.com.br/checkout-sdk-js/rc/dist/browser/pagseguro.min.js"></script>
    <style>body{font-family: sans-serif; padding: 2em;} .card-input{margin-bottom: 1em;} label{display: block; margin-bottom: 5px;} input,select{width: 300px; padding: 8px;}</style>
    <script type="text/javascript">
        function mascara(o,f){v_obj=o;v_fun=f;setTimeout("execmascara()",1)}
        function execmascara(){v_obj.value=v_fun(v_obj.value)}
        function mcc(v){v=v.replace(/\D/g,"");v=v.replace(/^(\d{4})(\d)/g,"$1 $2");v=v.replace(/^(\d{4})\s(\d{4})(\d)/g,"$1 $2 $3");v=v.replace(/^(\d{4})\s(\d{4})\s(\d{4})(\d)/g,"$1 $2 $3 $4");return v}
        function id(el){return document.getElementById(el)}
        window.onload = function(){id('cardNumber').onkeypress = function(){mascara(this, mcc)}}
    </script>
</head>
<body>
<h1>Pagamento com Cartão de Crédito - R$ {{ number_format($total_pagar_centavos / 100, 2, ',', '.') }}</h1>
<form method="post" id="myForm">
    <div class="card-form__inner">
        <div class="card-input"><label for="cardNumber">Número do cartão</label><input type="text" id="cardNumber" maxlength="19" name="cardNumber" autocomplete="off"></div>
        <div class="card-input"><label for="cardName">Nome completo</label><input type="text" id="cardName" name="cardName" autocomplete="off"></div>
        <div class="card-form__row">
            <div class="card-form__col"><div class="card-form__group"><label for="cardMonth">Validade</label><select name="cardMonth" id="cardMonth"><option value="" disabled>Mês</option>@foreach(range(1,12) as $month)<option value="{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}">{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}</option>@endforeach</select><select name="cardYear" id="cardYear"><option value="" disabled selected>Ano</option>@foreach(range(date('Y'), date('Y') + 10) as $year)<option value="{{ $year }}">{{ $year }}</option>@endforeach</select></div></div>
            <div class="card-form__col -cvv"><div class="card-input"><label for="cardCvv">CVV</label><input type="text" name="cardCvv" id="cardCvv" maxlength="4" autocomplete="off"></div></div>
        </div>
        <div class="card-input"><label for="cardNparcelas">Parcelas</label><input id="cardNparcelas" name="cardNparcelas"></div>
        <div class="card-input"><label for="cardNcpf">CPF</label><input type="text" id="cardNcpf" name="cardNcpf"></div>
        <div class="card-input"><label for="cardNemail">E-mail</label><input type="email" id="cardNemail" name="cardNemail"></div>
        <div id="resultado" style="margin-top: 1em;"></div>
        <input type="button" name="btnEnviar" id="btnEnviar" class="card-form__button" value="Efetuar pagamento" style="cursor: pointer; padding: 10px 20px; margin-top: 1em;">
    </div>
</form>

<script type="text/javascript">
    $("#btnEnviar").click(function() {
        $("#btnEnviar").val("Processando...").prop("disabled", true);
        const card = PagSeguro.encryptCard({
            publicKey: "{{ $publicKey }}",
            holder: $('#cardName').val(),
            number: $('#cardNumber').val().replace(/\s/g, ''),
            expMonth: $('#cardMonth').val(),
            expYear: $('#cardYear').val(),
            securityCode: $('#cardCvv').val()
        });

        if (card.hasErrors) {
            let errorMsgs = '';
            card.errors.forEach(err => { errorMsgs += `${err.message}<br>`; });
            $("#resultado").html(`<p style="color:red;">${errorMsgs}</p>`);
            $("#btnEnviar").val("Efetuar pagamento").prop("disabled", false);
            return;
        }

        $.ajax({
            type: "POST",
            url: "{{ route('payment.credit_card.process') }}",
            data: {
                _token: '{{ csrf_token() }}',
                encrypted: card.encryptedCard,
                cardName: $('#cardName').val(),
                cardNemail: $('#cardNemail').val(),
                cardNparcelas:1,
                cardNcpf: $('#cardNcpf').val(),
            },
            success: function(response) {
                if (response.error_messages) {
                    $("#resultado").html(`<p style="color:red;"><b>Falha:</b> ${response.error_messages[0].description}</p>`);
                } else {
                    $("#resultado").html(`<p style="color:green;"><b>Sucesso!</b> Pagamento Aprovado. ID: ${response.id}</p>`);
                }
            },
            error: function(err) {
                $("#resultado").html('<p style="color:red;">Ocorreu um erro inesperado. Verifique o console.</p>');
                console.log(err.responseText);
            },
            complete: function() {
                $("#btnEnviar").val("Efetuar pagamento").prop("disabled", false);
            }
        });
    });

    $(document).ready(function () {
        {{--$.ajax({--}}
        {{--    type: "GET",--}}
        {{--    url: "{{ route('api.installments') }}",--}}
        {{--    data: { total: {{ $total_pagar_centavos }} },--}}
        {{--    success: function (data) { $("#cardNparcelas").html(data); },--}}
        {{--    error: function() { $("#cardNparcelas").html("<option>Erro ao carregar</option>"); }--}}
        {{--});--}}
    });
</script>
</body>
</html>
