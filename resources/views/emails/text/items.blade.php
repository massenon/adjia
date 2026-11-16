@foreach ($items as $item)
- {!! $item['qty'] !!} x {!! $item['name'] !!}@if (!empty($item['options'])) ({!! $item['options'] !!})@endif : {!! $item['total'] !!}
@endforeach
@foreach ($totals as $row)
{!! $row[0] !!} : {!! $row[1] !!}
@endforeach
