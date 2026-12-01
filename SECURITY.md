# Security Policy

To report a security vulnerability, please do so using [Private vulnerability reporting](https://github.com/PrinsFrank/pdfparser/security/advisories/new)

Make sure to keep your reports brief, someone has to read it. Don't use AI to generate reports for you. Please type out your understanding of the issue.
If you can't explain the issue you found in one or two sentences you don't properly understand what you're reporting and the issues should probably not be reported.
Don't add information that is already known by someone maintaining the codebase. Don't explain the code or CVSS scores to the maintainer.
Keep in mind that the maintainer of this library also has access to LLMs, and can generate text as well if needed.

## Supported versions

Security updates are provided for recent major versions that still represent significant downloads.

As a guideline, as long as [more than 5% of downloads](https://packagist.org/packages/prinsfrank/pdfparser/stats) are for a major version it is considered supported.

In practice that means that currently v2, v3 and v4 get security updates. Supported versions are reviewed periodically and will be updated here as usage patterns change.

## Untrusted PDFs

PDFs may be created by malicious users. Applications using this library should [implement appropriate resource limits](README.md#safely-parsing-untrusted-pdfs) when parsing untrusted files.

Both maliciously crafted and legitimate PDF files might result in usage of a lot of memory or CPU. As such, this library doesn't enforce either, applications should configure sensible memory_limit and max_execution_time limits for their use.
