<?php

declare(strict_types=1);

namespace Formhint\Nette;


/**
 * The texts of the notes the widget shows under a field, in a few languages. The widget itself speaks
 * English; a page in another language passes its own texts (Formhint::messages()). An empty text hides
 * that note. {city}, {street}, {zip}, {email} and {name} in the notes ending in Typo become what was most
 * likely meant, as a button that puts it in. Mistyped names are looked up only when nameTypo has a text,
 * with one more request.
 */
final class Messages
{
	/** The notes the widget knows, by the name it gives them. */
	public const Names = [
		'city', 'street', 'number', 'zip', 'cityTypo', 'streetTypo', 'zipTypo', 'email', 'emailTypo', 'emailDisposable',
		'phone', 'iban', 'name', 'nameTypo', 'company',
	];

	/** The notes shown in place of another where the widget knows what was meant. */
	private const Corrections = ['city' => 'cityTypo', 'street' => 'streetTypo', 'zip' => 'zipTypo', 'name' => 'nameTypo'];

	/** The note about a throwaway mailbox is off unless a text is given, so none of these sets has one. */
	private const Languages = [
		'en' => [
			'city' => "We couldn't find this city.",
			'street' => "We couldn't find this street in this city.",
			'number' => "We don't know this house number on this street.",
			'zip' => "This postcode doesn't match the address.",
			'cityTypo' => 'Did you mean {city}?',
			'streetTypo' => 'Did you mean {street}?',
			'zipTypo' => "This postcode doesn't match the address. Did you mean {zip}?",
			'email' => 'Check this email address.',
			'emailTypo' => 'Did you mean {email}?',
			'phone' => 'Check this phone number.',
			'iban' => 'Check this IBAN.',
			'name' => 'Check this name.',
			'nameTypo' => 'Did you mean {name}?',
			'company' => 'Check the company name.',
		],
		'cs' => [
			'city' => 'Tuto obec jsme nenašli.',
			'street' => 'Tuto ulici jsme v této obci nenašli.',
			'number' => 'Toto číslo domu na této ulici neznáme.',
			'zip' => 'PSČ neodpovídá adrese.',
			'cityTypo' => 'Neměli jste na mysli {city}?',
			'streetTypo' => 'Neměli jste na mysli {street}?',
			'zipTypo' => 'PSČ neodpovídá adrese. Neměli jste na mysli {zip}?',
			'email' => 'Zkontrolujte prosím e-mailovou adresu.',
			'emailTypo' => 'Neměli jste na mysli {email}?',
			'phone' => 'Zkontrolujte prosím telefonní číslo.',
			'iban' => 'Zkontrolujte prosím IBAN.',
			'name' => 'Zkontrolujte prosím jméno.',
			'nameTypo' => 'Neměli jste na mysli {name}?',
			'company' => 'Zkontrolujte prosím název firmy.',
		],
		'sk' => [
			'city' => 'Túto obec sme nenašli.',
			'street' => 'Túto ulicu sme v tejto obci nenašli.',
			'number' => 'Toto číslo domu na tejto ulici nepoznáme.',
			'zip' => 'PSČ nezodpovedá adrese.',
			'cityTypo' => 'Nemysleli ste {city}?',
			'streetTypo' => 'Nemysleli ste {street}?',
			'zipTypo' => 'PSČ nezodpovedá adrese. Nemysleli ste {zip}?',
			'email' => 'Skontrolujte, prosím, e-mailovú adresu.',
			'emailTypo' => 'Nemysleli ste {email}?',
			'phone' => 'Skontrolujte, prosím, telefónne číslo.',
			'iban' => 'Skontrolujte, prosím, IBAN.',
			'name' => 'Skontrolujte, prosím, meno.',
			'nameTypo' => 'Nemysleli ste {name}?',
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


	/**
	 * The texts with each hidden note's correction hidden too, where its text is one of this class's:
	 * ['zip' => ''] + Messages::of('cs') hides the postcode note altogether. A text of the form's own stays.
	 *
	 * @param array<string, string> $messages
	 * @return array<string, string>
	 */
	public static function withHidden(array $messages): array
	{
		foreach (self::Corrections as $note => $correction) {
			$shipped = array_column(self::Languages, $correction);
			if (($messages[$note] ?? null) === '' && in_array($messages[$correction] ?? null, $shipped, true)) {
				$messages[$correction] = '';
			}
		}
		return $messages;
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
