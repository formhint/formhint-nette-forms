<?php

declare(strict_types=1);

namespace Formhint\Nette\DI;

use Formhint\Nette\Latte\FormhintLatteExtension;
use Formhint\Nette\WidgetScript;
use Nette\Bridges\ApplicationLatte\LatteFactory;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\FactoryDefinition;
use Nette\DI\Definitions\Statement;
use Nette\Schema\Expect;
use Nette\Schema\Schema;


/**
 * extensions:
 *     formhint: Formhint\Nette\DI\FormhintExtension
 *
 * formhint:
 *     key: pk_your_key        # the site's public key from https://formhint.com/dashboard/
 *     country: cz             # optional: the country when the form has no country field
 *     checks: true            # false: check only the fields marked data-formhint
 *     api: https://api.formhint.com
 *
 * Registers WidgetScript, and with Latte the template function {formhintSrc()}.
 */
final class FormhintExtension extends CompilerExtension
{
	public function getConfigSchema(): Schema
	{
		return Expect::structure([
			'key' => Expect::string('')->dynamic(),
			'api' => Expect::string(WidgetScript::DefaultApi),
			'country' => Expect::string()->nullable(),
			'autofill' => Expect::bool(true),
			'checks' => Expect::bool(true),
		]);
	}


	public function loadConfiguration(): void
	{
		$config = $this->getConfig();
		$this->getContainerBuilder()->addDefinition($this->prefix('script'))
			->setFactory(WidgetScript::class, [
				'key' => $config->key,
				'api' => $config->api,
				'country' => $config->country,
				'autofill' => $config->autofill,
				'checks' => $config->checks,
			]);
	}


	public function beforeCompile(): void
	{
		if (!interface_exists(LatteFactory::class)) {
			return;
		}
		// findByType, not getByType: autowiring isn't resolved yet in beforeCompile.
		foreach ($this->getContainerBuilder()->findByType(LatteFactory::class) as $factory) {
			if ($factory instanceof FactoryDefinition) {
				$factory->getResultDefinition()->addSetup('addExtension', [
					new Statement(FormhintLatteExtension::class, ['@' . $this->prefix('script')]),
				]);
			}
		}
	}
}
