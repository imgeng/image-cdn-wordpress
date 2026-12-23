<?php

declare(strict_types=1);

namespace ImageEngine\PhpSdk\Api;

use Exception;
use ImageEngine\PhpSdk\Config\APIData;
use ImageEngine\PhpSdk\Exception\ApiException;
use ImageEngine\PhpSdk\Sdk;

final class Authentication extends AbstractApi
{
    /**
     * Sent on register. sm-auth-service defaults to scientiamobile, which picks the
     * ScientiaMobile Slack alert (and verification email, for a sign-up that gets one).
     */
    private const BRAND = 'imageengine';

    protected Sdk $sdk;

    private const TOKEN = APIData::TOKEN;

    /**
     * The token sent on register. It must be in sm-auth-service's SM_AUTH_LOGIN_TOKENS so the
     * account is confirmed immediately (no reCAPTCHA, no verification email).
     */
    private const REGISTER_TOKEN = APIData::TOKEN;

    public function __construct(Sdk $sdk)
    {
        $this->sdk = $sdk;
        $this->sdk->setBaseUri('sm-auth-service');
    }

    /**
     *
     * @return array|string
     *
     * @throws Exception
     *
     */
    public function login(string $username, string $password)
    {
        return $this->post('/api/v1/login', [
            'username' => $username,
            'password' => $password,
            'token' => self::TOKEN,
        ]);
    }

    /**
     * Create an ImageEngine account with sm-auth-service POST /api/v1/register. The country
     * is not sent: sm-auth-service sets it from the request's IP.
     *
     * @return array|string the created user (with "id") on 201
     *
     * @throws ApiException on a 4xx or 5xx response: 400 (invalid request or token), 409 (the
     *     email already has an account), 429 (too many attempts from this IP), 5xx
     * @throws \Http\Client\Exception
     *
     */
    public function register(string $email, string $password)
    {
        return $this->postOrThrow('/api/v1/register', [
            'email' => $email,
            'password' => $password,
            'token' => self::REGISTER_TOKEN,
            'brand' => self::BRAND,
        ]);
    }

    /**
     *
     * @return array|string
     *
     * @throws Exception
     *
     */
    public function token(string $refresh_token)
    {
        return $this->post('/api/v1/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refresh_token,
        ]);
    }
}
