# Test fonts

These fonts are used only by `tests/e2e/visual.spec.ts`. They make the screenshots independent of the fonts installed on a machine. `/tests` is excluded from the plugin ZIP, so they are not shipped.

| Files | Font | Source | Licence |
| --- | --- | --- | --- |
| `Inter-*.woff2` | Inter 4.0, subset to Latin-1 and common punctuation | https://github.com/rsms/inter | SIL OFL 1.1 (`OFL-Inter.txt`) |
| `NotoSansDevanagari-*.woff2` | Noto Sans Devanagari (hinted), subset to the Devanagari blocks | https://github.com/notofonts/devanagari | SIL OFL 1.1 (`OFL-NotoSansDevanagari.txt`) |

I made the subsets with `pyftsubset` (fonttools). They are Modified Versions under the OFL and are served under the CSS family name `AVB Visual Sans`.
