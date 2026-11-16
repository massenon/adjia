@php
    if (!function_exists('adjia_shift_headings')) {
        /** Decale les titres du contenu libre (admin) pour qu'ils commencent a H2 : un seul H1 par page, hierarchie respectee. */
        function adjia_shift_headings($html, $start = 2)
        {
            if (!preg_match_all('/<h([1-6])\b/i', (string) $html, $m)) {
                return $html;
            }
            $shift = $start - min(array_map('intval', $m[1]));
            if ($shift === 0) {
                return $html;
            }
            return preg_replace_callback('/<(\/?)h([1-6])\b/i', function ($x) use ($shift) {
                return '<' . $x[1] . 'h' . max(2, min(6, (int) $x[2] + $shift));
            }, $html);
        }
    }
@endphp
