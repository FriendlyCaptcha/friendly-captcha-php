<?php

declare(strict_types=1);

namespace FriendlyCaptcha\SDK\Test;

use FriendlyCaptcha\SDK\{Client, ClientConfig, VerifyResponse};
use Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

const MOCK_SERVER_URL = "http://localhost:1090";

function loadSiteverifySDKTestsFromServer(string $serverURL)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $serverURL . "/api/v1/captcha/siteverifyTests");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    if ($response === false) {
        throw new Exception("Failed to load tests from server " . curl_error($ch) . " " . curl_errno($ch));
    }
    curl_close($ch);
    $json = json_decode($response, true);
    return $json;
}


final class VerifyTest extends TestCase
{
    public function testNonEncodeableResponse(): void
    {
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key");
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse("\xB1\x31"); // This fails to encode to JSON in PHP.

        $this->assertTrue($result->isEncodeError());
        $this->assertFalse($result->shouldAccept());
        $this->assertFalse($result->isClientError());
        $this->assertFalse($result->isRequestError());
        $this->assertFalse($result->isDecodeError());
        $this->assertTrue($result->wasAbleToVerify());
    }

    public function testTooLongResponseIsSent(): void
    {
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key")->setApiEndpoint("https://localhost:9999"); // Assuming there's nothing running on that port..
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse(str_repeat("A", 3 * 1024 * 1024));

        $this->assertTrue($result->isRequestError());
        $this->assertFalse($result->isResponseTooLongError());
    }

    public function testNonReachableEndpoint(): void
    {
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key")->setApiEndpoint("https://localhost:9999"); // Assuming there's nothing running on that port..
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse("my-response");

        $this->assertTrue($result->isRequestError());
        $this->assertTrue($result->shouldAccept());
        $this->assertFalse($result->isClientError());
        $this->assertFalse($result->isEncodeError());
        $this->assertFalse($result->isDecodeError());
    }



    public function testRequestFunctionIsUsed(): void
    {
        $calls = array();
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key")->setSitekey("some-sitekey")->setApiEndpoint("eu")->setTimeout(7)->setConnectTimeout(3)
            ->setRequestFunction(function (string $url, array $headers, string $body, int $connectTimeout, int $timeout) use (&$calls) {
                $calls[] = func_get_args();
                return ['status' => 200, 'body' => '{"success":true,"data":{"event_id":"ev_123","challenge":{"timestamp":"2024-01-01T00:00:00Z","origin":"https://example.com"}}}'];
            });
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse("my-response");

        $this->assertCount(1, $calls);
        list($url, $headers, $body, $connectTimeout, $timeout) = $calls[0];
        $this->assertEquals("https://eu.frcapi.com/api/v2/captcha/siteverify", $url);
        $this->assertEquals("some-key", $headers["X-Api-Key"]);
        $this->assertEquals("application/json", $headers["Content-Type"]);
        $this->assertStringStartsWith("friendly-captcha-php@", $headers["Frc-Sdk"]);
        $this->assertEquals(array("response" => "my-response", "sitekey" => "some-sitekey"), json_decode($body, true));
        $this->assertEquals(3, $connectTimeout);
        $this->assertEquals(7, $timeout);

        $this->assertTrue($result->wasAbleToVerify());
        $this->assertTrue($result->shouldAccept());
        $this->assertEquals(200, $result->status);
        $this->assertEquals("ev_123", $result->getResponse()->data->event_id);
    }

    public function testRequestFunctionClientError(): void
    {
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key")->setRequestFunction(function () {
            return ['status' => 401, 'body' => '{"success":false,"error":{"error_code":"auth_invalid","detail":"invalid key"}}'];
        });
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse("my-response");

        $this->assertFalse($result->wasAbleToVerify());
        $this->assertTrue($result->isClientError());
        $this->assertEquals(401, $result->status);
    }

    public function testRequestFunctionFailure(): void
    {
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key")->setRequestFunction(function () {
            return null;
        });
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse("my-response");

        $this->assertTrue($result->isRequestError());
        $this->assertTrue($result->shouldAccept());
        $this->assertEquals(-1, $result->status);
    }

    public static function sdkMockTestsProvider(): array
    {
        $cases = loadSiteverifySDKTestsFromServer(MOCK_SERVER_URL)["tests"];
        $testCases = array();
        foreach ($cases as $case) {
            $testCases[$case["name"]] = array($case);
        }
        return $testCases;
    }

    /**
     * @dataProvider sdkMockTestsProvider
     */
    #[DataProvider('sdkMockTestsProvider')]
    public function testSDKTestServerCase($test): void
    {
        $opts = new ClientConfig();
        $opts->setAPIKey("some-key")->setApiEndpoint(MOCK_SERVER_URL)->setStrict($test["strict"]);
        $client = new Client($opts);
        $result = $client->verifyCaptchaResponse($test["response"]);

        $expectWasAbleToVerify = $test["expectation"]["was_able_to_verify"];
        $expectShouldAccept = $test["expectation"]["should_accept"];
        $expectIsClientError = $test["expectation"]["is_client_error"];
        $shouldAccept = $result->shouldAccept();
        $wasAbleToVerify = $result->wasAbleToVerify();
        $isClientError = $result->isClientError();

        $this->assertEquals($expectShouldAccept, $shouldAccept,
            "'should_accept' is not as expected, should accept: " . json_encode($shouldAccept) . " result: " . print_r($result, true));

        $this->assertEquals($expectWasAbleToVerify, $wasAbleToVerify,
            "'was_able_to_verify' is not as expected, was able to verify: " . json_encode($wasAbleToVerify) . " result: " . print_r($result, true));

        $this->assertEquals($expectIsClientError, $isClientError,
            "'is_client_error' is not as expected, is client error: " . json_encode($isClientError) . " result: " . print_r($result, true));


        if ($wasAbleToVerify) {
            $this->assertEquals($result->shouldAccept(), $result->getResponse()->success, "shouldAccept and response->success should be the same in case of succesful verification");
        } else {
            if ($result->isStrict()) {
                $this->assertTrue($result->shouldReject(), "strict mode should reject when not able to verify");
            } else {
                $this->assertTrue($result->shouldAccept(), "non-strict mode should accept when not able to verify");
            }
        }

        $expectedResponse = VerifyResponse::fromJson(json_encode($test["siteverify_response"]));
        $actualResponse = $result->getResponse();
        $this->assertEquals($expectedResponse, $actualResponse);
    }
}
