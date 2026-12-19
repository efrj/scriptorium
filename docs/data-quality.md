# Data quality notes

Run `php yii bible/audit` against any installed database for a live report
(add `--strict` for CI, `--fix-identical-duplicates` to remove exact copies).
A unique index on `(version_id, book_id, chapter, verse)` now guards the
verses table against duplicate references.

## Fixed in the 2026 cleanup (dumps are the source of truth)

All fixes below were applied to `resources/sql/*.sql` and verified by
reimporting from scratch; the audit now reports **0 duplicates and
0 empty texts** across the 75 versions.

- **POL**: 2 Chronicles had been merged from two editions (290 identical
  copies removed earlier, then 302 punctuation-variant copies). Rows of
  1 Chronicles filed under 2 Chronicles were moved back where missing
  (114 verses recovered); 2 Chronicles is now complete (822 verses).
  1 Chronicles remains incomplete in the source (687 of 942 verses) —
  the missing text does not exist anywhere in the dump.
- **YLT**: the whole New Testament was shifted by 7 books (Matthew filed
  as 2 Corinthians, …, Revelation as Baruch). Shifted back; every NT
  book now matches the reference verse counts exactly.
- **WLC**: the book of Esther (167 verses) was filed inside
  1 Chronicles. Moved to book 17; chapter/verse structure matches the
  reference exactly.
- **DRA / HRV**: deuterocanonical books were permuted (Sirach as Tobit,
  1 Maccabees as 2 Maccabees, Judith as Baruch, …). Relabeled by
  structural fingerprint. DRA's Baruch internal chapter/verse
  numbering stays scrambled in the source (its "chapter 1" mixes
  Baruch 1–2); only the book attribution was corrected, plus one
  stray duplicate of Baruch 2:1 removed, and 5 Sirach-prologue rows
  ride along as its final "chapter 6".
- **DAN / SWE**: the catholic epistles were rotated by one book
  (James as 1 Peter, …, James again as 3 John). Rotated back; in DAN,
  Jude was additionally merged as "1 John chapter 5" and was
  extracted to its own book. DAN's source lacks 1 John 5, 2 John and
  3 John entirely.
- **BBE**: a Psalm 76 heading stored as verse 1 and a lone `+` at
  John 1:38 were dropped.
- **Empty texts**: separator rows with empty text were dropped from
  all dumps.

## Known remaining source limitations (not fixable locally)

- POL 1 Chronicles is incomplete in the source (255 missing verses).
- DAN lacks 1 John 5, 2 John and 3 John in the source.
- DRA Baruch keeps its source's scrambled internal numbering.
- Several versions are legitimately partial (e.g. New-Testament-only
  SWA/CHR/LAV, WLC is Old-Testament-only by design).
- Some chapter counts legitimately exceed `books.chapters_count`
  (Greek Esther, Psalm 151+, Hebrew Joel numbering, FIN chapter
  splits). The reader derives chapter counts per version, and the
  audit lists these books for awareness only.
