# Translations

Use SMS Manager in the Control Panel language your team already works in, or override individual labels with Craft's normal static-translation mechanism. The plugin ships the same interface keys in 12 languages.

## Supported languages

| Language | Code |
|----------|------|
| English | `en` |
| German | `de` |
| French | `fr` |
| Dutch | `nl` |
| Spanish | `es` |
| Arabic | `ar` |
| Italian | `it` |
| Portuguese | `pt` |
| Japanese | `ja` |
| Swedish | `sv` |
| Danish | `da` |
| Norwegian Bokmål | `nb` (also `no`) |

Translations are automatically applied based on the user's preferred language in Craft's Control Panel settings.

Choose **Norwegian Bokmål** in your Craft account. For custom wording in the control panel, use `translations/nb/sms-manager.php`. Sites using `nb-NO` also fall back to `nb`. Existing `no` and `no-NO` sites keep their `no` overrides. Nynorsk (`nn`) is a separate language.

## Overriding translations

You can override any translation string by creating a static translation file in your project:

```
translations/
└── de/
    └── sms-manager.php
```

```php
<?php

return [
    'Providers' => 'Anbieter',  // Override the default
];
```

Only the keys you include in your override file are replaced — all other strings use the plugin's built-in translations.

See [Craft's Static Translation Strings](https://craftcms.com/docs/5.x/system/sites.html#static-message-translations) for more details.

## Contributing translations

If you find a translation error or want to improve a translation, please [open an issue](https://github.com/LindemannRock/craft-sms-manager/issues) with:

- The language affected
- The current (incorrect) string
- Your suggested correction
