<?php

declare(strict_types=1);

use Formhint\Nette\WidgetScript;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


test('autofill with the key, the country and the checks off', function () {
	$script = new WidgetScript('pk_abcdefghijklmnop', country: 'SK', checks: false);
	Assert::same('https://api.formhint.com/widget.js?autofill=1&key=pk_abcdefghijklmnop&country=sk&checks=0', $script->getUrl());
	Assert::same($script->getUrl(), (string) $script);
});


test('a self-hosted server without a key, and no autofill', function () {
	Assert::same('https://formhint.example.com/widget.js?autofill=1', (new WidgetScript(api: 'https://formhint.example.com/'))->getUrl());
	Assert::same('https://api.formhint.com/widget.js?key=pk_abcdefghijklmnop', (new WidgetScript(' pk_abcdefghijklmnop ', autofill: false))->getUrl());
});


test('encodes what it puts in the query', function () {
	Assert::same('https://api.formhint.com/widget.js?autofill=1&key=pk_a%26b%3Dc', (new WidgetScript('pk_a&b=c'))->getUrl());
});


test('refuses an API that is not an origin and a country that is not a code', function () {
	Assert::exception(fn() => new WidgetScript(api: 'https://api.formhint.com/v1'), InvalidArgumentException::class);
	Assert::exception(fn() => new WidgetScript(api: 'javascript:alert(1)'), InvalidArgumentException::class);
	Assert::exception(fn() => new WidgetScript(country: 'Czechia'), InvalidArgumentException::class);
});
