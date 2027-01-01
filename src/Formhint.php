<?php

declare(strict_types=1);

namespace Formhint\Nette;

use Nette\ComponentModel\IComponent;
use Nette\Forms\Container;
use Nette\Forms\Controls\BaseControl;
use Nette\Forms\Form;


/**
 * Marks a Nette form for the formhint widget's autofill mode (widget.js?autofill=1): which control is the
 * street, the postcode, the email and so on, the texts of its notes and its country. All of it ends up as
 * data-formhint attributes in the form's HTML, so the template doesn't change.
 */
final class Formhint
{
	/** The address parts: the street field suggests, a pick fills the rest. */
	public const AddressMarks = ['street', 'number', 'zip', 'city', 'state', 'country'];

	/** The fields checked when the customer leaves them. */
	public const CheckedMarks = ['name', 'first-name', 'last-name', 'company', 'email', 'phone', 'iban'];

	/** A button that offers the streets around the customer (it asks the browser for the location). */
	public const LocateMark = 'locate';


	/**
	 * Marks controls. Keys are control names (nested ones as 'billing-street'), values the marks; a value
	 * alone means a control named like its mark:
	 *
	 *     Formhint::mark($form, ['street', 'number', 'zip', 'city', 'email', 'phone' => 'phone']);
	 *
	 * @param array<int|string, string> $marks
	 */
	public static function mark(Container $container, array $marks): void
	{
		foreach ($marks as $name => $mark) {
			$name = is_int($name) ? $mark : $name;
			if (!in_array($mark, [...self::AddressMarks, ...self::CheckedMarks, self::LocateMark], true)) {
				throw new \InvalidArgumentException("Unknown formhint mark '$mark' for '$name'.");
			}
			$control = $container->getComponent($name);
			if (!$control instanceof BaseControl) {
				throw new \InvalidArgumentException("'$name' is not a form control.");
			}
			$control->setHtmlAttribute('data-formhint', $mark);
		}
	}


	/**
	 * The texts of the form's notes: a language (en, cs, sk) or the texts by note name. An empty text hides
	 * that note, and with it the ready-made text that offers the right value (zipTypo for zip). To change a
	 * few: Formhint::messages($form, ['zip' => ''] + Messages::of('cs')).
	 *
	 * @param string|array<string, string> $messages
	 */
	public static function messages(Form $form, string|array $messages): void
	{
		$texts = is_string($messages) ? Messages::of($messages) : Messages::withHidden($messages);
		foreach ($texts as $name => $text) {
			$form->setHtmlAttribute(Messages::attribute($name), $text);
		}
	}


	/** The form's country, for a shop that sells to one country and has no country field. */
	public static function country(Form $form, string $code): void
	{
		if (!preg_match('/^[a-z]{2}$/i', $code)) {
			throw new \InvalidArgumentException("'$code' is not a two-letter country code.");
		}
		$form->setHtmlAttribute('data-formhint-country', strtolower($code));
	}
}
