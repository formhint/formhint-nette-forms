<?php

declare(strict_types=1);

use Formhint\Nette\DI\FormhintExtension;
use Formhint\Nette\WidgetScript;
use Nette\Bridges\ApplicationDI\LatteExtension;
use Nette\Bridges\ApplicationLatte\LatteFactory;
use Nette\DI;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


function container(array $config, bool $latte): DI\Container
{
	$compiler = new DI\Compiler;
	if ($latte) {
		$compiler->addExtension('latte', new LatteExtension(sys_get_temp_dir()));
	}
	$compiler->addExtension('formhint', new FormhintExtension);
	$compiler->addConfig(['formhint' => $config]);
	$class = 'Container' . md5(serialize([$config, $latte]));
	eval($compiler->setClassName($class)->compile());
	return new $class;
}


test('registers the widget script from the config', function () {
	$container = container(['key' => 'pk_abcdefghijklmnop', 'country' => 'cz'], latte: false);
	Assert::same(
		'https://api.formhint.com/widget.js?autofill=1&key=pk_abcdefghijklmnop&country=cz',
		$container->getByType(WidgetScript::class)->getUrl(),
	);
});


test('adds {formhintSrc()} to Latte, escaped for the attribute', function () {
	$container = container(['key' => 'pk_abcdefghijklmnop', 'checks' => false], latte: true);
	$latte = $container->getByType(LatteFactory::class)->create();
	$latte->setLoader(new Latte\Loaders\StringLoader);
	Assert::same(
		'<script src="https://api.formhint.com/widget.js?autofill=1&amp;key=pk_abcdefghijklmnop&amp;checks=0" defer></script>',
		$latte->renderToString('<script src={formhintSrc()} defer></script>'),
	);
});


test('refuses settings it does not know', function () {
	Assert::exception(fn() => container(['keys' => 'pk_x'], latte: false), Nette\DI\InvalidConfigurationException::class, '%a%keys%a%');
});
