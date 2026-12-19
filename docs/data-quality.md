# Data quality notes

Run `php yii bible/audit` against any installed database for a live report
(add `--strict` for CI, `--fix-identical-duplicates` to remove exact copies).

## Status after the 2026 cleanup

- **Identical duplicate verses: 0.** 290 exact copies (2 Chronicles in the
  POL version, inserted twice in `resources/sql/59_verses_POL.sql`) were
  removed from the dump and from installed databases.
- **Divergent duplicates: 471 groups — source-data errors, not auto-fixed.**
  The same (version, book, chapter, verse) appears twice with *different*
  texts, so choosing one is an editorial decision:
  - `POL`: 302 groups;
  - `WLC`: 167 groups in 1 Chronicles (the second copy is Esther text
    attributed to 1 Chronicles);
  - `BBE`: 2 groups (Psalm 76:1 heading stored as a verse; a stray `+` at
    John 1:38).
  Fix these in the source dumps and re-run the audit; a
  `UNIQUE (version_id, book_id, chapter, verse)` constraint can be added
  once they are gone.
- **2 verses have empty text.**
- **Chapter counts:** `books.chapters_count` is a canonical hint only. The
  highest chapter present exceeds it for 22 books (Greek Esther, Psalm 151+,
  alternate versifications and some misattributed source rows), so the
  reader now derives the chapter count per version from the verses table.
