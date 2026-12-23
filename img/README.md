# KreaAccess artwork

Kreativität Works prepared the navy and mint K shield, wordmark and banner for KreaAccess using OpenAI image generation. The PNG exports retain transparency. The existing Kreativität Works publisher signature is separate.

| Asset | Use |
| --- | --- |
| `kreaaccess.png` | 32 px Dolibarr page and menu icon |
| `object_kreaaccess.png` | 96 px module card and help icon resolved by Dolibarr |
| `shield.png` | 354 px enrollment mark and default login image, displayed up to 118 px |
| `kreaaccess-logo.png` | Horizontal wordmark on the Google sign-in information page |
| `kreaaccess-banner.webp` | Project README banner |
| `logo.png` | Kreativität Works publisher signature on the About page |

The descriptor uses `kreaaccess.png@krea2factorauth`. Keep both native icon filenames because Dolibarr adds the `object_` prefix only in certain views. Company uploads remain outside the module and take precedence on the login form. Update the installer allowlist and package regression when changing bundled artwork.
