/* Zasloni udruga: bez statusa koje registar ne koristi (privatno, tempirano, čeka recenziju). */
jQuery(function ($) {
  const drop = 'option[value="private"], option[value="future"], option[value="pending"]';
  const clean = () => $('select[name="_status"], #post_status').find(drop).remove();
  clean();
  // brza i grupna izmjena se umeću u tablicu pri otvaranju; ukloni opet
  $(document).on('click', '.editinline, #doaction, #doaction2', () => setTimeout(clean, 0));
  $('#bulk-action-selector-top, #bulk-action-selector-bottom').on('change', clean);
});
