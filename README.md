# vb.lesrubbens.info

BTL website

## Website preview

The website in `v3/` is published with GitHub Pages whenever changes are pushed
to `main`. Once the first deployment has completed, it is available at:

https://crubbens.github.io/vb.lesrubbens.info/

You can also start a local preview from the repository root with:

```sh
python3 -m http.server 8000 --directory v3
```

Then open http://localhost:8000 in a browser.

GitHub Pages serves static files only. The deployment intentionally excludes
`v3/autocomplete.php`; PHP features require a separate PHP-capable server.
