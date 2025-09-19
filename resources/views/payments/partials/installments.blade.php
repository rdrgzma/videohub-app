@forelse ($installments as $installment)
    @dd($installment)
    @php $valor_real = $installment['installment_value'] / 100; @endphp
    <option value="{{ $installment['installments'] }}">
        {{ $installment['installments'] }} x R$ {{ number_format($valor_real, 2, ",", ".") }} {{ $installment['interest_free'] ? 'sem juros' : '' }}
    </option>
@empty
    <option value="1">1x (sem parcelamento)</option>
@endforelse
