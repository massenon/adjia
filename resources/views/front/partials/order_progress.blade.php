{{-- Frise de progression d'une commande : $order --}}
@php
    $st = $order->Order_Status;
    $steps = [
        ['label' => __('En préparation'), 'done' => true],
        ['label' => __('Expédiée'), 'done' => in_array($st, [ORDER_SHIPPED, ORDER_DELIVERED])],
        ['label' => __('Livrée'), 'done' => $st == ORDER_DELIVERED],
    ];
    $bad = [
        ORDER_CANCELLED => __('Annulée'),
        ORDER_RETURN => __('Retournée'),
        ORDER_DELIVERED_FAILED => __('Livraison échouée'),
    ][$st] ?? null;
@endphp
<ol class="order-timeline" aria-label="{{ __('Suivi de la commande') }}">
    @if ($bad)
        <li class="done">{{ __('En préparation') }}</li>
        <li class="bad" aria-current="step">{{ $bad }}</li>
    @else
        @foreach ($steps as $s)
            <li class="{{ $s['done'] ? 'done' : '' }}" @if ($s['done'] && (!isset($steps[$loop->index + 1]) || !$steps[$loop->index + 1]['done'])) aria-current="step" @endif>{{ $s['label'] }}</li>
        @endforeach
    @endif
</ol>
