<?php

declare(strict_types=1);

namespace FriendlyCaptcha\SDK;

use Exception;

class ClientConfig
{
    public $apiKey = "";
    public $sitekey = "";
    public $sdkTrailer = "";
    public $apiEndpoint = "";
    public $siteverifyEndpoint = "";
    public $strict = false;
    public $timeout = 30;
    public $connectTimeout = 20;
    /** @var callable|null */
    public $requestFunction = null;

    public function __construct()
    {
    }

    public function setAPIKey(string $apiKey): self
    {
        $this->apiKey = $apiKey;
        return $this;
    }

    /**
     * For the API you can pass a sitekey, which will allow you to specify the exact sitekey you expect to accept captcha responses for.
     * If you do not pass a sitekey, the API will approve captcha solutions from any sitekey in your account.
     * 
     * @param string $sitekey the sitekey you received from friendlycaptcha.com, starts with `FC`
     */
    public function setSitekey(string $sitekey): self
    {
        $this->sitekey = $sitekey;
        return $this;
    }

    /**
     * An "Frc-Sdk" HTTP header is sent as part of the API request to identify the SDK being used to initiate the request.
     * A downstream SDK might depend on *this* SDK, so this function is provided to allow the downstream SDK to append an
     * identifier to uniquely identify it. For example, this library sends an "Frc-Sdk" header of
     * `friendly-captcha-php@1.2.3`. If `friendly-captcha-wordpress` depends on it, it can add a trailer so that requests
     * will use an "Frc-Sdk" header of `friendly-captcha-php@1.2.3; friendly-captcha-wordpress@4.5.6`.
     *
     * @param string $sdk an identifier that describes the component that depends on this SDK.
     */
    public function setSDKTrailer(string $sdkTrailer): self
    {
        $this->sdkTrailer = $sdkTrailer;
        return $this;
    }

    /**
     * @param string $apiEndpoint a base URL (no path), or the shorthands `"global"` or `"eu"`.
     */
    public function setApiEndpoint(string $apiEndpoint): self
    {
        if ($apiEndpoint != "global" && $apiEndpoint != "eu") {
            $parts = parse_url($apiEndpoint);
            if ($parts === false || empty($parts["scheme"]) || empty($parts["host"])) {
                throw new Exception("Invalid argument '" . $apiEndpoint . "' to setApiEndpoint, it must be a base URL or one of the shorthands 'global' or 'eu'.");
            }
            $apiEndpoint = $parts["scheme"] . "://" . $parts["host"] . (isset($parts["port"]) ? ":" . $parts["port"] : "");
        }
        $this->apiEndpoint = $apiEndpoint;
        return $this;
    }

    /**
     * @param string $siteverifyEndpoint a base URL (no path), or the shorthands `"global"` or `"eu"`.
     *
     * @deprecated Use `setApiEndpoint` instead. $siteverifyEndpoint will be removed in a future version.
     */
    public function setSiteverifyEndpoint(string $siteverifyEndpoint): self
    {
        if ($siteverifyEndpoint != "global" && $siteverifyEndpoint != "eu") {
            $parts = parse_url($siteverifyEndpoint);
            if ($parts === false || empty($parts["scheme"]) || empty($parts["host"])) {
                throw new Exception("Invalid argument '" . $siteverifyEndpoint . "' to setSiteverifyEndpoint, it must be a base URL or one of the shorthands 'global' or 'eu'.");
            }
            $siteverifyEndpoint = $parts["scheme"] . "://" . $parts["host"] . (isset($parts["port"]) ? ":" . $parts["port"] : "");
        }
        $this->siteverifyEndpoint = $siteverifyEndpoint;
        return $this;
    }

    /**
     * In strict mode only strictly verified captcha response are allowed.
     * With strict mode enabled: if your API key is invalid or your server can not reach the API endpoint all requests will be rejected.
     * 
     * This defaults to `false`.
     * @param bool $strict
     */
    public function setStrict(bool $strict): self
    {
        $this->strict = $strict;
        return $this;
    }

    /** Timeout for requests to establish connection in seconds, defaults to 15. */
    public function setConnectTimeout(int $timeout): self
    {
        $this->connectTimeout = $timeout;
        return $this;
    }

    /** Timeout for requests to complete in seconds, defaults to 20. */
    public function setTimeout(int $timeout): self
    {
        $this->timeout = $timeout;
        return $this;
    }

    /**
     * Replaces the cURL request the SDK makes by default, for example to send it through your framework's HTTP client
     * so it uses the proxy configured there.
     *
     * The function is called with these arguments:
     * * `string $url`
     * * `array $headers`, header names mapped to values
     * * `string $body`, the JSON request body
     * * `int $connectTimeout` in seconds
     * * `int $timeout` in seconds
     *
     * It must return `['status' => int, 'body' => string]` when it got an HTTP response of any status, or `null` when
     * the request failed.
     */
    public function setRequestFunction(callable $requestFunction): self
    {
        $this->requestFunction = $requestFunction;
        return $this;
    }
}
