# Oleg4cy Request Guard

## Event selection

Use the `main:OnPageStart` event as the guard entry point. In this checkout, `bitrix/modules/main/include.php` dispatches `OnPageStart` at lines 181–188, then dispatches `OnBeforeProlog` at lines 529–536. `bitrix/modules/main/include/prolog_before.php` loads that file at line 19. The site header at `bitrix/header.php:1` includes the main prolog, and `catalog/index.php:1` includes the site header before `catalog/index.php:16` invokes `bitrix:catalog`.

Therefore `OnPageStart` can inspect request filter parameters and stop the request before the catalog component runs. `OnBeforeProlog` also precedes the catalog component, but runs later in the main lifecycle and offers no advantage for this gate. This ordering is verified against the checked-in Bitrix source; other Bitrix versions should be checked separately.

A normal catalog AJAX request that enters through the regular Bitrix prolog will also trigger `OnPageStart`. This is an architectural inference from the common prolog lifecycle, not a guarantee for every AJAX endpoint: endpoints that bootstrap differently or bypass the prolog are not covered. Verify each required AJAX route in this deployment.

## Minimal architecture

Register one module event handler for `main:OnPageStart`. The handler should:

1. Recognize catalog filter requests and measure filter complexity (for example, parameter count and value sizes).
2. Apply request rate limits and concurrent request limits using a shared storage adapter.
3. In monitor mode, record decisions and continue; in enforcement mode, return an appropriate rejection before component execution.
4. Use Redis when configured and available, with a local filesystem fallback. Filesystem storage is local to one host and therefore does not coordinate limits across multiple web servers.

Use native Bitrix module/event registration and standard PHP functionality. Keep configuration small and avoid external dependencies.

## Module files

- `install/index.php` — register/unregister the module and `main:OnPageStart` event handler.
- `install/version.php` — module version metadata (0.1.0).
- `lib/Guard.php` — event handler class `Oleg4cy\RequestGuard\Guard`.
- `README.md` — module notes.
