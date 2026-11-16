{{-- $steps : liste de textes ; $current : numéro (à partir de 1) de l'étape en cours --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-soft" style="margin:16px 0;background-color:#f3f4fa;border-radius:8px;">
    @foreach ($steps as $step)
        <tr>
            <td width="36" valign="top" style="padding:12px 0 {{ $loop->last ? '12px' : '0' }} 16px;font:700 14px/22px Arial,Helvetica,sans-serif;color:#2F3BA2;">{{ $loop->iteration }}.</td>
            <td class="txt" style="padding:12px 16px {{ $loop->last ? '12px' : '0' }} 0;font:{{ ($current ?? 0) === $loop->iteration ? '700' : '400' }} 15px/22px Arial,Helvetica,sans-serif;">{{ $step }}</td>
        </tr>
    @endforeach
</table>
