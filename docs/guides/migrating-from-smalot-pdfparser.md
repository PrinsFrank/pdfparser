# Migrating from `smalot/pdfparser`

Migrating from `smalot/pdfparser` to this library is very simple, as most basic methods are the same.

## A. Adding this library

First, add this library as a dependency:

```bash
composer require prinsfrank/pdfparser
```

## B. Replacing current usages

Then search for any usages of `\Smalot\PdfParser\Parser` and replace them with `\PrinsFrank\PdfParser\PdfParser`.
If you have `use` statements at the top of your classes, you'll also need to replace all instances of `Parser` (that reference the PdfParser) with `PdfParser`. For example:

```diff
- use Smalot\PdfParser\Parser;
+ use PrinsFrank\PdfParser\PdfParser;

- $parser = new Parser();
+ $parser = new PdfParser();
```

If you are not using `use` statements, things will be simpler:

```diff
- $parser = new \Smalot\PdfParser\Parser();
+ $parser = new \PrinsFrank\PdfParser\PdfParser();
```

## C. Removing dependency to smalot/pdfparser

Finally, you can remove the reference to `smalot/pdfparser`!

```bash
composer remove smalot/pdfparser
```
