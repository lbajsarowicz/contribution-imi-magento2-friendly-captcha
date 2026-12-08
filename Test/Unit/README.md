The newsletter template regression test renders the v1/v2 templates and runs their scripts in jsdom without loading either captcha SDK. It requires PHP 8.1+, PHPUnit, Node.js and jsdom.

Set `PHP_BIN` to your PHP executable and `VENDOR_DIR` to a Magento dependency tree containing PHPUnit. Install jsdom in a temporary directory, then run:

```sh
npm install --prefix /tmp/friendly-captcha-dom jsdom --no-audit --no-fund
NODE_PATH=/tmp/friendly-captcha-dom/node_modules "$PHP_BIN" "$VENDOR_DIR/bin/phpunit" --bootstrap "$VENDOR_DIR/autoload.php" --no-coverage --do-not-cache-result Test/Unit/NewsletterTemplateTest.php
```
