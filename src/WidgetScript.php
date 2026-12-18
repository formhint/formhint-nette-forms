<?php

declare(strict_types=1);

namespace Formhint\Nette;


/**
 * The address of the formhint widget script, with its settings in the query: autofill=1 finds the marked
 * fields by itself, key is the site's public API key, country the default country, checks=0 leaves unmarked
 * fields (name, email, phone found by their autocomplete tokens) unchecked.
 */
final class WidgetScript
{
	public const DefaultApi = 'https://api.formhint.com';

	private string $url;


	public function __construct(
		string $key = '',
		string $api = self::DefaultApi,
		?string $country = null,
		bool $autofill = true,
		bool $checks = true,
	) {
		$api = rtrim(trim($api), '/');
		if (!preg_match('#^https?://[^/?\#\s]+$#i', $api)) {
			throw new \InvalidArgumentException("The formhint API must be an origin such as https://api.formhint.com, not '$api'.");
		}
		if ($country !== null && !preg_match('/^[a-z]{2}$/i', $country)) {
			throw new \InvalidArgumentException("'$country' is not a two-letter country code.");
		}
		$query = array_filter([
			'autofill' => $autofill ? '1' : null,
			'key' => trim($key) === '' ? null : trim($key),
			'country' => $country === null ? null : strtolower($country),
			'checks' => $checks ? null : '0',
		], fn(?string $value): bool => $value !== null);

		$this->url = $api . '/widget.js' . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
	}


	public function getUrl(): string
	{
		return $this->url;
	}


	public function __toString(): string
	{
		return $this->url;
	}
}
