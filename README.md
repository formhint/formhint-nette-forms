# formhint for Nette Forms

Address autocomplete and field checks for [Nette Forms](https://doc.nette.org/en/forms), with the free [formhint](https://formhint.com/) widget. You mark the fields in the form definition, add one script to the layout, and the street field starts suggesting streets with their postcode and town. A pick fills in the rest. When the customer leaves a field, a short note points out an address whose parts don't fit together, an email address that can't receive mail, a phone number its country doesn't have, or a name that looks like keyboard mash. For a typing slip in the city, the street, the email's domain or the name, and for a wrong postcode, the note offers the right one as a button. Once the @ is typed, the email field lists gmail.com and the usual mailbox services of the country.

No JavaScript to write. The notes never change what the customer typed and never stop a submit: Nette's own rules still decide what the server accepts.

## Install

```sh
composer require formhint/nette-forms
```

Create a free account at [formhint.com](https://formhint.com/register/), create an API key and add your site's domain to it (`localhost` works for development). The key is public by design: it is answered only for pages on the domains you list.

## Set it up

```neon
# config/common.neon
extensions:
	formhint: Formhint\Nette\DI\FormhintExtension

formhint:
	key: pk_your_key
	country: cz     # optional: the country when a form has no country field
```

The extension gives Latte the function `{formhintSrc()}`, the widget's address with your settings. Put the script in the layout once:

```latte
{* app/UI/@layout.latte *}
<script src={formhintSrc()} defer n:nonce></script>
```

Without Latte, `Formhint\Nette\WidgetScript` (a service of the extension) gives the same address with `getUrl()`.

| Setting | Default | |
| --- | --- | --- |
| `key` | `''` | The site's public API key. |
| `country` | `null` | Two-letter code used when a form has no country field. Without it, the visitor's network decides. |
| `checks` | `true` | `false` checks only the fields you mark, not the name, email and phone fields the widget finds by their `autocomplete` tokens. |
| `autofill` | `true` | `false` loads the widget without attaching it, for pages that call `FormHint.attach()` themselves. |
| `api` | `https://api.formhint.com` | The origin of a self-hosted formhint server. |

## Mark the fields

```php
use Formhint\Nette\Formhint;

protected function createComponentCheckoutForm(): Form
{
	$form = new Form;
	$form->addText('name', 'Name')->setRequired();
	$form->addEmail('email', 'Email')->setRequired();
	$form->addText('phone', 'Phone')->setHtmlType('tel');
	$form->addSelect('country', 'Country', ['CZ' => 'Czechia', 'SK' => 'Slovakia']);
	$form->addText('street', 'Street')->setRequired();
	$form->addText('number', 'House number');
	$form->addText('zip', 'Postcode')->setRequired();
	$form->addText('city', 'City')->setRequired();
	$form->addSubmit('send', 'Continue');

	Formhint::mark($form, ['name', 'email', 'phone', 'country', 'street', 'number', 'zip', 'city']);
	Formhint::messages($form, 'cs');

	return $form;
}
```

`Formhint::mark()` takes control names; a name alone means the control's mark is the same word. Give a mark of its own where the names differ, and reach into containers with a path:

```php
Formhint::mark($form, [
	'billing-street' => 'street',
	'billing-psc' => 'zip',
	'billing-mesto' => 'city',
	'gsm' => 'phone',
]);
```

The marks are the address parts `street`, `number`, `zip`, `city`, `state` and `country`, the checked fields `name`, `first-name`, `last-name`, `company`, `email`, `phone` and `iban`, and `locate` for a button that offers the streets around the customer. Once a form has one mark, the widget reads only the marks in it. `{control checkoutForm}` renders the form as before.

The country select needs the two-letter code as its value (`CZ` or `cz`). A shop that sells to one country can leave the select out and call `Formhint::country($form, 'cz')`.

## Notes in Czech and Slovak

The widget's notes are in English unless the form gives its own. `Formhint::messages($form, 'cs')` and `'sk'` put the Czech or Slovak texts on the form, `'en'` the English ones. Pass an array to use your own texts or your translator's; an empty text hides that note:

```php
use Formhint\Nette\Messages;

Formhint::messages($form, ['zip' => ''] + Messages::of('cs'));
```

The notes are `city`, `street`, `number`, `zip`, `email`, `emailDisposable` (off unless you give a text), `phone`, `iban`, `name` and `company`. Five more name what was most likely meant, as a button that puts it in: `cityTypo` (`{city}` in the text becomes the button), `streetTypo` (`{street}`), `zipTypo` (`{zip}`), `emailTypo` (`{email}`) and `nameTypo` (`{name}`).

- Hiding `city`, `street`, `zip` or `name` as above hides the ready-made text of its correction too. To show only the correction, word it yourself: `['zip' => '', 'zipTypo' => 'Patří k adrese PSČ {zip}?'] + Messages::of('cs')`.
- Mistyped names are looked up in ten European countries, Czechia and Slovakia among them, with one more request per check, and only when the form has a `nameTypo` text. `['nameTypo' => ''] + Messages::of('cs')` turns that off.

Word them as questions. Real delivered addresses still get a note now and then: in our audit of real checkout addresses, 96% of Czech and 90% of Slovak ones passed without one. "Zkontrolujte prosím" asks; "Neplatná adresa" accuses a customer who did nothing wrong.

## Billing and shipping in one form

One `<form>` is one address block, unless you draw borders. Render the form by hand and wrap each address in an element with `data-formhint-block`:

```latte
{form checkoutForm}
	<fieldset data-formhint-block>
		{formContainer billing}{input street} {input zip} {input city}{/formContainer}
	</fieldset>
	<fieldset data-formhint-block>
		{formContainer shipping}{input street} {input zip} {input city}{/formContainer}
	</fieldset>
{/form}
```

## Naja and redrawn snippets

Nothing to add. The widget watches the page and, 100 ms after the DOM stops changing, attaches to new fields and lets go of the ones that left.

## Coordinates

Autofill has no callback. To store the coordinates of the picked street in hidden fields, set `autofill: false`, keep the script, and call `FormHint.attach()` with `onSelect`. [Address autocomplete in Nette Forms](https://formhint.com/blog/nette-forms-address-autocomplete/) has the whole example, with Naja.

## Content Security Policy

```neon
http:
	csp:
		script-src: [nonce, strict-dynamic, self]
		connect-src: [self, 'https://api.formhint.com']
		style-src: [self, unsafe-inline]
```

`connect-src` covers every request the widget makes. The suggestion list inserts its own `<style>` element at runtime, without a nonce, so `style-src` needs `'unsafe-inline'`. Keep `nonce` out of `style-src`: with a nonce there, browsers ignore `'unsafe-inline'` and the list loses its styles. Try the policy with `cspReportOnly` first.

## Keep Nette's validation

The notes are hints. Keep the server rules loose for the address, don't make the house number required, and don't use `addInteger()` for it: Czech addresses carry numbers like `681/14`.

## Requirements

- PHP 8.1 or later. Releases of `nette/http` without a security advisory need PHP 8.3, and Composer refuses the others by default.
- `nette/forms` and `nette/di` 3.2 or later, Latte 3 for `{formhintSrc()}`.
- A formhint API key. The free plan has up to 5 keys with 50,000 requests a day each. An address typed from scratch takes several requests.

[Widget reference](https://formhint.com/docs/#widget) · [Autofill rules](https://formhint.com/docs/#autofill) · [Privacy](https://formhint.com/privacy/) · [Terms](https://formhint.com/terms/)

## License

MIT. See [LICENSE](LICENSE).
