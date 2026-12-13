## Debugging text element dimensions

To debug the dimensions of the resulting text elements during parsing, you can generate an svg:

```bash
docker compose exec php tests/Samples/debug-text-dimensions {sample-name} {optional: pageNumber}
```

```bash
docker compose exec php tests/Samples/debug-text-dimensions markdown-simple
```

You can then see the output svg in `out.svg`, and compare the actual PDF with the generated svg in `compare.html`.
The purple boxes are the calculated text dimensions. The text inside might not match those boxes as not all fonts are supported in svg.
You can drag the svg over the PDF to compare.
