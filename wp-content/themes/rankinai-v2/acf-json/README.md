# acf-json

ACF field groups for this theme are registered in code in `inc/acf-fields.php`
(Options page "RankinAI Settings", "Page settings" and the Flexible Content field
`sections`), so they deploy with the theme and need no import.

This folder is the ACF JSON load/save path. Leave it empty unless a field group is
deliberately created in wp-admin; ACF then writes its JSON here so it can be
committed.
