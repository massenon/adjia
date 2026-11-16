/* Traduction française et réglages communs des DataTables de l'administration (chargé avant l'initialisation des tables). */
(function ($) {
    'use strict';
    if (!$ || !$.fn || !$.fn.dataTable) { return; }
    $.extend(true, $.fn.dataTable.defaults, {
        language: {
            decimal: ',',
            thousands: ' ',
            search: 'Rechercher :',
            searchPlaceholder: 'Tapez pour filtrer',
            lengthMenu: 'Afficher _MENU_ lignes',
            info: 'Lignes _START_ à _END_ sur _TOTAL_',
            infoEmpty: 'Aucune ligne',
            infoFiltered: '(filtré sur _MAX_ lignes)',
            zeroRecords: 'Aucun résultat',
            emptyTable: 'Aucune donnée disponible',
            loadingRecords: 'Chargement…',
            processing: 'Chargement…',
            paginate: { first: 'Début', previous: 'Précédent', next: 'Suivant', last: 'Fin' },
            aria: { sortAscending: ' : trier par ordre croissant', sortDescending: ' : trier par ordre décroissant' }
        }
    });
})(window.jQuery);
