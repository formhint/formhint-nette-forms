<?php

declare(strict_types=1);

use Formhint\Nette\Formhint;
use Formhint\Nette\Messages;
use Nette\Forms\Form;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


function checkoutForm(): Form
{
	$form = new Form('checkout');
	$form->addText('street', 'Street');
	$form->addText('number', 'House number');
	$form->addText('zip', 'Postcode');
	$form->addText('city', 'City');
	$form->addEmail('email', 'Email');
	$form->addText('phone', 'Phone');
	$billing = $form->addContainer('billing');
	$billing->addText('street', 'Street');
	$form->addButton('here', 'Streets around me');
	return $form;
}


test('marks controls by name, alone or with a mark of their own', function () {
	$form = checkoutForm();
	Formhint::mark($form, ['street', 'zip', 'city', 'email', 'phone' => 'phone', 'here' => 'locate']);
	Assert::same('street', $form['street']->getControl()->getAttribute('data-formhint'));
	Assert::same('zip', $form['zip']->getControl()->getAttribute('data-formhint'));
	Assert::same('locate', $form['here']->getControl()->getAttribute('data-formhint'));
	Assert::null($form['number']->getControl()->getAttribute('data-formhint'));
	Assert::contains('data-formhint="email"', (string) $form['email']->getControl());
});


test('marks controls in a container, by path or from the container', function () {
	$form = checkoutForm();
	Formhint::mark($form, ['billing-street' => 'street']);
	Assert::same('street', $form['billing']['street']->getControl()->getAttribute('data-formhint'));

	$form = checkoutForm();
	Formhint::mark($form['billing'], ['street']);
	Assert::same('street', $form['billing']['street']->getControl()->getAttribute('data-formhint'));
});


test('refuses a mark the widget does not know and a control that is not there', function () {
	Assert::exception(fn() => Formhint::mark(checkoutForm(), ['street' => 'address']), InvalidArgumentException::class, "Unknown formhint mark 'address' for 'street'.");
	Assert::exception(fn() => Formhint::mark(checkoutForm(), ['town' => 'city']), Nette\InvalidArgumentException::class);
});


test('puts the notes of a language on the form, with the widget\'s attribute names', function () {
	$form = checkoutForm();
	Formhint::messages($form, 'cs');
	$html = (string) $form->getElementPrototype();
	Assert::contains('data-formhint-message-zip="PSČ neodpovídá adrese."', $html);
	Assert::contains('data-formhint-message-email-typo="Neměli jste na mysli {email}?"', $html);
	Assert::notContains('email-disposable', $html);
});


test('each language has every note but the one that is off, and each correction its own token once', function () {
	foreach (['en', 'cs', 'sk'] as $language) {
		$texts = Messages::of($language);
		Assert::equal([], array_diff(array_keys($texts), Messages::Names), $language);
		Assert::equal(['emailDisposable'], array_values(array_diff(Messages::Names, array_keys($texts))), $language);
		foreach ($texts as $name => $text) {
			preg_match_all('/\{.*?\}/', $text, $tokens);
			Assert::same(str_ends_with($name, 'Typo') ? ['{' . substr($name, 0, -4) . '}'] : [], $tokens[0], "$language $name");
		}
	}
});


test('puts the corrections on the form', function () {
	$form = checkoutForm();
	Formhint::messages($form, 'sk');
	$element = $form->getElementPrototype();
	Assert::same('Nemysleli ste {city}?', $element->getAttribute('data-formhint-message-city-typo'));
	Assert::same('Nemysleli ste {street}?', $element->getAttribute('data-formhint-message-street-typo'));
	Assert::same('PSČ nezodpovedá adrese. Nemysleli ste {zip}?', $element->getAttribute('data-formhint-message-zip-typo'));
	Assert::same('Nemysleli ste {name}?', $element->getAttribute('data-formhint-message-name-typo'));
});


test('a hidden note hides its ready-made correction, not one the form words itself', function () {
	$form = checkoutForm();
	Formhint::messages($form, ['zip' => '', 'name' => '', 'city' => '', 'cityTypo' => 'Myslíte {city}?'] + Messages::of('cs'));
	$element = $form->getElementPrototype();
	Assert::same('', $element->getAttribute('data-formhint-message-zip-typo'));
	Assert::same('', $element->getAttribute('data-formhint-message-name-typo'));
	Assert::same('Myslíte {city}?', $element->getAttribute('data-formhint-message-city-typo'));
	Assert::same('Neměli jste na mysli {street}?', $element->getAttribute('data-formhint-message-street-typo'));
	Assert::same('Neměli jste na mysli {email}?', $element->getAttribute('data-formhint-message-email-typo'));
});


test('texts without a correction leave it to the widget', function () {
	$form = checkoutForm();
	Formhint::messages($form, ['zip' => '']);
	Assert::null($form->getElementPrototype()->getAttribute('data-formhint-message-zip-typo'));
});


test('takes texts of its own, and an empty one hides that note', function () {
	$form = checkoutForm();
	Formhint::messages($form, ['zip' => '', 'emailDisposable' => 'Dočasná adresa?'] + Messages::of('sk'));
	$element = $form->getElementPrototype();
	Assert::same('', $element->getAttribute('data-formhint-message-zip'));
	Assert::same('Dočasná adresa?', $element->getAttribute('data-formhint-message-email-disposable'));
	Assert::same('Túto obec sme nenašli.', $element->getAttribute('data-formhint-message-city'));
});


test('refuses a note or a language it does not know', function () {
	Assert::exception(fn() => Formhint::messages(checkoutForm(), ['postcode' => 'x']), InvalidArgumentException::class, "Unknown formhint note 'postcode'%a%");
	Assert::exception(fn() => Formhint::messages(checkoutForm(), 'de'), InvalidArgumentException::class, "No formhint notes in 'de'%a%");
});


test('sets the country as a lowercase two-letter code', function () {
	$form = checkoutForm();
	Formhint::country($form, 'CZ');
	Assert::same('cz', $form->getElementPrototype()->getAttribute('data-formhint-country'));
	Assert::exception(fn() => Formhint::country(checkoutForm(), 'CZE'), InvalidArgumentException::class);
});
