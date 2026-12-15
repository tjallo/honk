# Translations

English text is the key. In PHP use `__('Text')` or `trans_choice()`; in Svelte use `t('Text')`, `tc()` or `msg()` (for text defined outside a component) from `$lib/i18n`. Add the Dutch line to `lang/nl.json` (informal "je/jouw"). Framework messages and longer texts (categories, legal pages) live in `lang/<locale>/*.php`.

`tests/Unit/TranslationTest.php` fails when a string has no translation or the placeholders differ.

## Adding a language

1. Add the locale to `app/Support/Locale.php` and to the list in `resources/js/components/LanguageChoice.svelte` and copy `lang/nl.json` and `lang/nl/*.php` to the new code.
2. Translate every value; keep `:placeholders` and plural forms intact.
3. Run the tests, then check the pages on a phone and a desktop width, since text length changes.
