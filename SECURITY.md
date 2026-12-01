# Security Policy

To report a security vulnerability, please do so using [Private vulnerability reporting](https://github.com/PrinsFrank/pdfparser/security/advisories/new)

## Supported versions

Security updates are provided for recent major versions that still represent significant downloads.

As a guideline, as long as [more than 5% of downloads](https://packagist.org/packages/prinsfrank/pdfparser/stats) are for a major version it is considered supported.

In practice that means that currently v2, v3 and v4 get security updates. Supported versions are reviewed periodically and will be updated here as usage patterns change.

## Untrusted PDFs

PDFs may be created by malicious users. Applications using this library should [implement appropriate resource limits](README.md#safely-parsing-untrusted-pdfs) when parsing untrusted files.

Both maliciously crafted and legitimate PDF files might result in usage of a lot of memory or CPU. As such, this library doesn't enforce either, applications should configure sensible memory_limit and max_execution_time limits for their use.
