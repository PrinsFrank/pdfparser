# Contributing

The content of this file is leading. If you don't follow this your PR might be closed. If you don't agree with some part of this file, you're free to open a PR with what you'd change in a separate PR from any other code changes.

## Use of comments

Code should be self-documenting, and if something can be clarified by giving a method, variable or class a clearer name or writing code more explicitly that should be done instead of adding comments.

Content in comments should not replicate content in code. There is no way to guarantee that the comment gets updated when the code gets updated.

If there are edge cases a piece of code accounts for, there should be a test with that explicit edge case instead of a comment. This way, the test case can be considered living documentation, and it has to be considered when the code under test is updated.

There are some acceptable reasons to add comments:
- Something is done in a specific way that is not intuitive. In this case, the considerations should be put in the comments.
- A unit of code can be referenced by multiple names. A comment can clarify the alternative name.
    - For example: a parameter for `characterSpace` is named `Tc`. To clarify the name, this package uses `characterSpace` internally. A comment clarifying that this references `Tc` in the specification makes sense.

## Pull request size guidelines

Pull requests should be **reviewable in under an hour**. This means:
- Less than 200 lines of actual code changes (excluding tests)
- Single logical change. Either one new feature or one bugfix per PR

## Handling of edge cases

This library is written without assumptions and following the PDF specification for a conforming reader. If there is a scenario that is not as expected, we throw an exception and halt operations. This way, we prevent PDFs from being read partially or incorrectly.

There are some fallbacks for PDFs that have been created incorrectly. In those cases, we must have a sample of the incorrectly generated PDF available. This parser doesn't handle scenarios that are not occurring in the real world.

Keep that in mind when writing new code or adapting existing code: If there is something that needs to be checked to prevent continuing on assumptions, do the check and throw an exception if something is not in an expected state, and only try recovery from those states when we have real-world examples of how we could recover.

As such, please don't add fallback logic for hypothetical scenarios or artificially corrupted test files.

## Other development resources

Other relevant information is present in the development documentation. This includes these guides:

- [Acquiring the PDF specification](./docs/development/acquiring-the-pdf-specification.md)
- [Adding a sample to prevent regression](./docs/development/adding-a-sample-to-prevent-regression.md)
- [Debugging file encryption keys](./docs/development/debugging-file-encryption-keys.md)
- [Debugging text element dimensions](./docs/development/debugging-text-element-dimensions.md)
- [Profiling specific PDFs](./docs/development/profiling-specific-pdfs.md)
