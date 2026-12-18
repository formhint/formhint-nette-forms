<?php

declare(strict_types=1);

namespace Formhint\Nette;


/**
 * The texts of the notes the widget shows under a field, in a few languages. The widget itself speaks
 * English; a page in another language passes its own texts (Formhint::messages()). An empty text hides
 * that note. {email} in emailTypo becomes the address most likely meant, as a button that puts it in.
 */
final class Messages
{
	/** The notes the widget knows, by the name it gives them. */
	public const Names = [
		'city', 'street', 'number', 'zip', 'email', 'emailTypo', 'emailDisposable', 'phone', 'iban', 'name', 'company',
	];

	/** The note about a throwaway mailbox is off unless a text is given, so none of these sets has one. */
	private const Languages = [
		'en' => [
			'city' => "We couldn't find this city.",
			'street' => "We couldn't find this street in this city.",
			'number' => "We don't know this house number on this street.",
			'zip' => "This postcode doesn't match the address.",
			'email' => 'Check this email address.',
			'emailTypo' => 'Did you mean {email}?',
			'phone' => 'Check this phone number.',
			'iban' => 'Check this IBAN.',
			'name' => 'Check this name.',
			'company' => 'Check the company name.',
		],
		'cs' => [
			'city' => 'Tuto obec jsme nenašli.',
			'street' => 'Tuto ulici jsme v této obci nenašli.',
			'number' => 'Toto číslo domu na této ulici neznáme.',
			'zip' => 'PSČ neodpovídá adrese.',
			'email' => 'Zkontrolujte prosím e-mailovou adresu.',
			'emailTypo' => 'Neměli jste na mysli {email}?',
			'phone' => 'Zkontrolujte prosím telefonní číslo.',
			'iban' => 'Zkontrolujte prosím IBAN.',
			'name' => 'Zkontrolujte prosím jméno.',
			'company' => 'Zkontrolujte prosím název firmy.',
		],
		'sk' => [
			'city' => 'Túto obec sme nenašli.',
			'street' => 'Túto ulicu sme v tejto obci nenašli.',
			'number' => 'Toto číslo domu na tejto ulici nepoznáme.',
			'zip' => 'PSČ nezodpovedá adrese.',
			'email' => 'Skontrolujte, prosím, e-mailovú adresu.',
			'emailTypo' => 'Nemysleli ste {email}?',
			'phone' => 'Skontrolujte, prosím, telefónne číslo.',
			'iban' => 'Skontrolujte, prosím, IBAN.',
			'name' => 'Skontrolujte, prosím, meno.',
			'company' => 'Skontrolujte, prosím, názov firmy.',
		],
	];


	/**
	 * The texts in a language: en, cs or sk.
	 * @return array<string, string>
	 */
	public static function of(string $language): array
	{
		return self::Languages[strtolower($language)]
			?? throw new \InvalidArgumentException("No formhint notes in '$language': use en, cs or sk, or pass the texts.");
	}


	/** data-formhint-message-email-typo for emailTypo. */
	public static function attribute(string $name): string
	{
		if (!in_array($name, self::Names, true)) {
			throw new \InvalidArgumentException("Unknown formhint note '$name': use one of " . implode(', ', self::Names) . '.');
		}
		return 'data-formhint-message-' . strtolower((string) preg_replace('/[A-Z]/', '-$0', $name));
	}
}
