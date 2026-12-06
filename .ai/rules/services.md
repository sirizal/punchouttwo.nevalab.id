---
paths:
  - 'app/Services/**ImportService.php'
---

# Services

## CSV importers auto-detect the delimiter
CSV imports must auto-detect the delimiter — Excel/regional exports are frequently semicolon-separated, but openSpout's CSV reader defaults to comma and then parses each line as a single column (every row fails validation). CatalogImportService has makeReader() (builds a CSV\Reader with Options()->FIELD_DELIMITER from detectDelimiter()) + detectDelimiter() (counts , ; tab | in the first line, picks the max, defaults to comma). When adding a new CSV importer, reuse this pair instead of ReaderFactory directly.
