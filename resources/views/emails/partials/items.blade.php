{{-- $items : liste de [name, qty, total, image, options] ; $totals : liste de [libellé, valeur, fort?] --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:16px 0;">
    @foreach ($items as $item)
        <tr>
            <td class="line" width="72" valign="top" style="padding:12px 12px 12px 0;border-bottom:1px solid #e6e8f2;">
                @if (!empty($item['image']))
                    <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" width="64" height="64" style="display:block;width:64px;height:64px;border-radius:8px;border:0;">
                @endif
            </td>
            <td class="line txt" valign="top" style="padding:12px 0;border-bottom:1px solid #e6e8f2;font:15px/22px Arial,Helvetica,sans-serif;">
                <strong>{{ $item['name'] }}</strong><br>
                <span class="txt-soft" style="color:#6b7089;font-size:13px;">Quantité : {{ $item['qty'] }}@if (!empty($item['options'])) · {{ $item['options'] }}@endif</span>
            </td>
            <td class="line txt" valign="top" align="right" style="padding:12px 0 12px 12px;border-bottom:1px solid #e6e8f2;font:15px/22px Arial,Helvetica,sans-serif;white-space:nowrap;">
                {{ $item['total'] }}
            </td>
        </tr>
    @endforeach
    @foreach ($totals as $row)
        @php $strong = !empty($row[2]); @endphp
        <tr>
            <td colspan="2" align="right" class="txt" style="padding:{{ $strong ? '14px' : '6px' }} 12px 0 0;font:{{ $strong ? '700 17px' : '14px' }}/22px Arial,Helvetica,sans-serif;">{{ $row[0] }}</td>
            <td align="right" class="txt" style="padding:{{ $strong ? '14px' : '6px' }} 0 0;font:{{ $strong ? '700 17px' : '14px' }}/22px Arial,Helvetica,sans-serif;white-space:nowrap;">{{ $row[1] }}</td>
        </tr>
    @endforeach
</table>
