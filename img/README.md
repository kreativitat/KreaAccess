# KreaAccess artwork

KreaAccess uses the Kreativität Works [brand kit](https://www.kreativitat.com/brand/) version 1.0.0. Use Ink `#121212` on Paper `#F6F3EA` or Spark `#FF682B`. Use Newsreader for titles, Geist for controls and a system monospace for labels.

Kreativität Works created the pixel K shield for this product. The halftone illustration was made with OpenAI image generation using the studio's homepage artwork and the product shield as references. Keep the product artwork separate from the official studio signature.

| Asset | Use |
| --- | --- |
| `shield.svg` | Master on a 32 × 32 grid. Export transparent PNGs directly at the sizes below. |
| `kreaaccess.png` | 32 px Dolibarr page and menu icon |
| `object_kreaaccess.png` | 96 px module card and help icon resolved by Dolibarr |
| `shield.png` | 384 px enrollment, setup and default login mark |
| `kreaaccess-logo.png` | Product wordmark on the Google sign-in, privacy and terms pages |
| `kreaaccess-hand.webp` | Illustration for the responsive About cover and wide default login screens |
| `kreaaccess-banner.webp` | README cover with the studio's on-ink wordmark |
| `logo.png` | Transparent studio wordmark for the About signature on light themes |
| `logo-on-ink.png` | Transparent studio wordmark for the same signature in Dolibarr dark mode |

Use the [website masters](https://github.com/kreativitat/www.kreativitat.com/tree/main/site/assets) in `brand/wordmark-on-paper.png` and `brand/wordmark-on-ink.png` unchanged, with the right-facing pixel hand and spark. Allow at least 160 px of display width. Verify the masters and the two Latin WOFF2 fonts against `brand/manifest.json`. Keep both SIL Open Font License files in `fonts/` with the fonts.

The descriptor uses `kreaaccess.png@krea2factorauth`. Keep both native icon filenames because Dolibarr adds the `object_` prefix only in certain views. Company uploads remain outside the module and take precedence on the login form. Update the installer allowlist and package regression when changing bundled artwork.
