<?php

declare(strict_types=1);

namespace ImageEngine\PhpSdk\HttpClient\Message;

use ImageEngine\PhpSdk\Exception\ApiException;
use Psr\Http\Message\ResponseInterface;

final class ResponseMediator
{
    /**
     * Like getContent(), but any 4xx or 5xx response throws an ApiException that carries
     * the status code and the error message from the body, so callers can tell errors apart.
     *
     * @param ResponseInterface $response
     *
     * @return array|string
     *
     * @throws ApiException
     */
    public static function getContentOrThrow(ResponseInterface $response)
    {
        $status = $response->getStatusCode();
        if ($status >= 400) {
            throw new ApiException(self::errorMessage($response), $status);
        }
        return self::getContent($response);
    }

    /**
     * The error message in a response body: sm-auth-service and ie-microservice send
     * {"success": false, "message": "..."}, some services a bare JSON string, and the
     * proxy in front of them (a 429 from the rate limit, a 502) plain text or HTML.
     */
    private static function errorMessage(ResponseInterface $response): string
    {
        $body = trim($response->getBody()->__toString());
        $content = json_decode($body, true);
        if (is_string($content)) {
            $message = $content;
        } elseif (is_array($content) && isset($content['message']) && is_string($content['message'])) {
            $message = $content['message'];
        } else {
            $message = $body;
        }
        $message = trim($message);
        return $message !== '' ? $message : $response->getReasonPhrase();
    }

    /**
     * @param ResponseInterface $response
     *
     * @return array|string
     */
    public static function getContent(ResponseInterface $response)
    {
        if ($response->getStatusCode() === 401) {
            throw new \Exception('Unauthorized');
        }
        if ($response->getStatusCode() === 403) {
            throw new \Exception('Forbidden');
        }
        if ($response->getStatusCode() === 404) {
            throw new \Exception('Not Found');
        }
        $body = $response->getBody()->__toString();
        //if (strpos($response->getHeaderLine('Content-Type'), 'application/json') === 0
        //  || $response->getStatusCode()===201) {
            $content = json_decode($body, true);
        if (JSON_ERROR_NONE === json_last_error()) {
            return $content;
        }
        //}
        return $body;
    }
}
