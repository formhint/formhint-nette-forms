<?php

declare(strict_types=1);

namespace Formhint\Nette\Latte;

use Formhint\Nette\WidgetScript;
use Latte\Extension;


/**
 * {formhintSrc()}: the widget script's address, for the layout:
 *
 *     <script src={formhintSrc()} defer n:nonce></script>
 */
final class FormhintLatteExtension extends Extension
{
	public function __construct(
		private WidgetScript $script,
	) {
	}


	public function getFunctions(): array
	{
		return [
			'formhintSrc' => fn(): string => $this->script->getUrl(),
		];
	}
}
