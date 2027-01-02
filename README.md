# The landing page of jez

One page in PHP, without a build step or libraries, for the [jez](https://github.com/jez-lang/jez) programming language.

- `site` is what the server gets. `index.php` has the texts and links, and `samples` the programs with their output.
- `site/version.txt` has the version of jez that the downloads use.
- The benchmarks in `index.php` are from `benchmarks/README.md` and `benchmarks/web/README.md` in `jez-lang/jez`, at the commit in `$measured`. `site/benchmarks.txt` is the output of `benchmarks/run.py --kernels` there, for the comparison with C.

- `site/playground` has the compiler of jez as JavaScript, made from `web` in `jez-lang/jez`. Nobody should change it by hand. `site/start.js` loads it once somebody uses it.

## The playground

```sh
./playground.sh ../jez 0.10.0   # the folder with the source of jez, and its version or commit
```

This builds and tests `site/playground`. It needs Java, sbt, Node 22, clang and `wasm-ld`. `node examples.mjs` runs `site/samples` in it, compares what they print, and writes the list of examples. Do that after changing a sample.

## The documentation

https://jezlang.org/docs/ is made from `docs` in `jez-lang/jez`, which has its texts and its look. When the tests there have passed, `ci.yml` puts the finished pages into the branch `docs` of this repository, which always has one commit. [A workflow](.github/workflows/docs.yml) then uploads them. To try it again, start the last run of it once more.

## Look at it

```sh
php -S localhost:8000 -t site
```

`./check.sh` runs the samples, and checks that all downloads exist. It needs Node 22.

## Publish it

[The workflow](.github/workflows/website.yml) uploads the site after each push to `main`. It also looks for a new release of jez then, and every half hour. The release workflow of jez starts it with an empty commit, once its store `website` is [set up](https://github.com/jez-lang/jez/blob/main/tools/RELEASE.md). For a new release, it changes `site/version.txt`, builds the playground of that version, checks the downloads, uploads the site and commits all that. If only the playground fails, the site keeps the one before. If a download is missing, the run fails and the site stays as it is.

It needs the secrets `SFTP_HOST`, `SFTP_USER`, `SFTP_PASS` and `SFTP_DIR`, the folder that `www` is in. With the same names in a file `.env`, `./deploy.sh` uploads from your own computer. `known_hosts` has the key of the server, under the name `website`.

GitHub pauses the half-hourly check after 60 days without a commit here. **Actions | Website | Enable workflow** starts it again.
