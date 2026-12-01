Changelog

Notable changes to this project will be documented in this file.

## 1.7.0

- Require PHP 7.4+ (tested on 7.4 to 8.6) and add a PHPUnit test suite run via GitHub Actions
- Fix PHP 8.5 `$http_response_header` deprecation, PHP 8.1+ `find(null)` deprecation and a `dump_node()` warning
- `file_get_html()`: default `$offset` is now `0`, relative redirects are followed (and redirect loops stop), `$maxLen` is honoured, gzip responses are decoded, and the HTTP status is checked on PHP 8.0 to 8.3
- `load_file()` no longer fails because of an unrelated pending PHP error
- Setting an attribute to `null` (or `removeAttribute()`) now removes it
- `appendChild()` accepts the result of `createElement()`
- Writing `->plaintext` now replaces the element's content with the (escaped) text

## 1.6.1

- Handle null selector value (PHP 8.1)

## 1.6.0

- Merge in changes & patches from https://github.com/samacs/simple_html_dom for php7.3 support
- Some PSR2 updates

## 1.5.1

- Add `SimpleHtmlDom\` namespace
- Allow defining MAX_FILE_SIZE
- Fix [bad find() results because of '{' bug](https://sourceforge.net/p/simplehtmldom/bugs/155/)
