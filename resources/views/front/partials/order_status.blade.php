{{-- Pastille de statut : $status (constante ORDER_*) --}}
@php
    $map = [
        ORDER_PENDING => [__('En attente'), 'stt-pending'],
        ORDER_PROCESSING => [__('En préparation'), 'stt-pending'],
        ORDER_SHIPPED => [__('Expédiée'), 'stt-delivery'],
        ORDER_DELIVERED => [__('Livrée'), 'stt-completed'],
        ORDER_CANCELLED => [__('Annulée'), 'stt-canceled'],
        ORDER_RETURN => [__('Retournée'), 'stt-canceled'],
        ORDER_DELIVERED_FAILED => [__('Livraison échouée'), 'stt-canceled'],
        ORDER_NOT_PAYMENT_YET => [__('Paiement en attente'), 'stt-pending'],
    ];
    $st = $map[$status] ?? [__('En attente'), 'stt-pending'];
@endphp
<span class="tb-order_status text-label {{ $st[1] }}">{{ $st[0] }}</span>
