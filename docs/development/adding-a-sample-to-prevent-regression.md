## Adding a sample to prevent regressions

In the `tests/Samples/files` directory, create a new directory with a descriptive title. If you don't know what title to use, you can use the issue number like this: `issue-1234`. Place the sample file in this directory, and make sure that the file is named `file.pdf`. To create the `content.yml` file with the expected output, run the following command:

```bash
docker compose exec php composer update-content
```
