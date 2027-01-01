# The landing page of jez

One page in PHP, without a build step or libraries, for the [jez](https://github.com/jez-lang/jez) programming language.

- `site` is what the server gets. `index.php` has the texts and links, and `samples` the programs with their output.
- `site/version.txt` has the version of jez that the downloads use.
- `site/benchmarks.txt` is the output of `benchmarks/run.py` in `jez-lang/jez`. The chosen numbers are in `$benchmarks` in `index.php`.

## Look at it

```sh
php -S localhost:8000 -t site
```

`./check.sh` checks that all downloads exist.

## Publish it

[The workflow](.github/workflows/website.yml) uploads the site after each push to `main`. Every half hour it also looks for a new release of jez. It then changes `site/version.txt`, checks the downloads, uploads the site and commits the version. If a download is missing, the run fails and the site stays as it is.

It needs the secrets `SFTP_HOST`, `SFTP_USER`, `SFTP_PASS` and `SFTP_DIR`, the folder that `www` is in. With the same names in a file `.env`, `./deploy.sh` uploads from your own computer. `known_hosts` has the key of the server, under the name `website`.

GitHub pauses the half-hourly check after 60 days without a commit here. **Actions | Website | Enable workflow** starts it again.
