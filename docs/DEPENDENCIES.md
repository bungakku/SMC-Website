# Dependencies

## Runtime
- PHP 8.1+ (`pdo_mysql`, `mbstring`, `gd` with WebP, `dom`, `fileinfo`)
- MySQL/MariaDB
- Apache/LiteSpeed + `.htaccess`

## Libraries
None. No Composer, npm, jQuery or CDN at runtime.

## Bundled assets
| Asset | Source | Licence |
|---|---|---|
| Fraunces variable (woff2) | Fontsource `@fontsource-variable/fraunces` 5.3.0 | SIL OFL 1.1 |
| Inter variable (woff2) | Fontsource `@fontsource-variable/inter` 5.3.0 | SIL OFL 1.1 |
| School emblem (logo, favicon, share card) | Supplied by the school | School's own |
| Placeholder banners/photos | Generated gradients | Replace with school's own |

## Browser support
Current Chrome, Edge, Firefox, Safari (iOS 15+). Uses `<dialog>`, `IntersectionObserver`, CSS `@view-transition` (progressive).
