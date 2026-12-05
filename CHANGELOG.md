# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0.
- The plugin no longer has the method `beforeCatchException()`: in developer mode, `aroundLaunch()` handles every
  exception of a request before it reaches it.
- The test address `/whoops/error` causes a PHP warning instead of calling an unknown function, which threw the same
  kind of error as `/whoops/throwable`.

### Fixed

- Fatal errors in developer mode, other than running out of memory, showed an empty page: Whoops only handles them
  when it is registered as the error handler of PHP, which the module does not do. They are now shown like other
  errors.
- The test address `/whoops/fatal` loaded the product with the ID 68 in an endless loop; in stores without that
  product, the request ran until the web server gave up. It now exceeds a time limit of one second.
- After Whoops had shown the error of a request, the request would have been run a second time if Whoops had not
  ended it.

### Changed

- AJAX requests get the errors as JSON instead of the HTML page, as do errors of REST and GraphQL that these do not
  answer themselves, like fatal errors.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.

### Added

- The test address `/whoops/memory`, which runs out of memory.

## 1.0.3

- Message only if a fatal error happens in production mode.
