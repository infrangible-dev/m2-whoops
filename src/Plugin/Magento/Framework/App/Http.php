<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Plugin\Magento\Framework\App;

use ErrorException;
use Magento\Framework\App\Area;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Throwable;
use Whoops\Handler\Handler;
use Whoops\Handler\JsonResponseHandler;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;
use Whoops\Util\Misc;

/**
 * Shows the errors of a request with Whoops while the store runs in developer mode: a page with the error, the code
 * and the calls for requests of the browser, JSON for AJAX, REST and GraphQL requests. Fatal errors, which end the
 * request, are shown when PHP shuts down. In other modes, fatal errors only get a short note instead of an empty page.
 */
class Http
{
    /** @var string[] */
    private const JSON_AREAS = [Area::AREA_WEBAPI_REST, Area::AREA_GRAPHQL];

    /** @var bool */
    private bool $isDeveloperMode = false;

    /**
     * @param State $state
     * @param \Magento\Framework\App\Request\Http $request
     * @param Run $run
     * @param PrettyPageHandler $prettyPageHandler
     * @param JsonResponseHandler $jsonResponseHandler
     */
    public function __construct(
        protected State $state,
        protected \Magento\Framework\App\Request\Http $request,
        protected Run $run,
        protected PrettyPageHandler $prettyPageHandler,
        protected JsonResponseHandler $jsonResponseHandler
    ) {
    }

    /**
     * Runs the request and shows its errors with Whoops in developer mode.
     *
     * @param \Magento\Framework\App\Http $subject
     * @param callable $proceed
     *
     * @phpstan-param callable(): ResponseInterface $proceed
     *
     * @return ResponseInterface
     * @throws Throwable
     *
     * @noinspection PhpUnusedParameterInspection
     */
    public function aroundLaunch(\Magento\Framework\App\Http $subject, callable $proceed): ResponseInterface
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- fatal errors can only be handled when PHP shuts down
        register_shutdown_function($this->handleShutdown(...));

        $this->isDeveloperMode = $this->state->getMode() === State::MODE_DEVELOPER;

        if (! $this->isDeveloperMode) {
            return $proceed();
        }

        try {
            return $proceed();
        } catch (Throwable $throwable) {
            // shows the error and ends the request
            $this->run->pushHandler($this->getHandler());
            $this->run->handleException($throwable);

            throw $throwable;
        }
    }

    /**
     * Shows the fatal error that ended the request, if any.
     *
     * @return void
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();

        if (is_array($error) && Misc::isLevelFatal($error['type'])) {
            $this->handleFatalError($error['type'], $error['message'], $error['file'], $error['line']);
        }
    }

    /**
     * Shows a fatal error.
     *
     * In developer mode, Whoops shows it like other errors, except when the request ran out of memory: a short text
     * with the location then needs no further memory. In other modes, a short note replaces the empty page.
     *
     * @param int $type
     * @param string $message
     * @param string $file
     * @param int $line
     *
     * @return void
     */
    public function handleFatalError(int $type, string $message, string $file, int $line): void
    {
        if (! $this->isDeveloperMode) {
            $this->writeOutput('An error has happened during application run. See PHP log for details.');

            return;
        }

        if (str_contains($message, 'Allowed memory size')) {
            $this->sendContentType('text/plain');
            $this->writeOutput(sprintf('PHP Fatal error: %s in %s on line %d', $message, $file, $line));

            return;
        }

        $handler = $this->getHandler();

        $this->sendContentType($this->getContentType($handler));

        // PHP ends the request after the shutdown functions anyway
        $this->run->allowQuit(false);
        $this->run->pushHandler($handler);
        $this->run->handleException(new ErrorException($message, $type, $type, $file, $line));
    }

    /**
     * Returns the handler of Whoops for the request.
     *
     * JSON with the calls for AJAX requests and the areas of REST and GraphQL, otherwise the page. The area is known
     * once Magento has started to handle the request.
     *
     * @return Handler
     */
    protected function getHandler(): Handler
    {
        if ($this->request->isAjax() || in_array($this->getAreaCode(), self::JSON_AREAS, true)) {
            $this->jsonResponseHandler->addTraceToOutput(true);

            return $this->jsonResponseHandler;
        }

        return $this->prettyPageHandler;
    }

    /**
     * Returns the code of the area of the request, or null if Magento has not set it yet.
     *
     * @return string|null
     */
    protected function getAreaCode(): ?string
    {
        try {
            return $this->state->getAreaCode();
        } catch (LocalizedException) {
            return null;
        }
    }

    /**
     * Returns the content type of the output of the given handler.
     *
     * @param Handler $handler
     *
     * @return string
     */
    protected function getContentType(Handler $handler): string
    {
        return $handler instanceof JsonResponseHandler ? $handler->contentType() : 'text/html';
    }

    /**
     * Sends the given content type if headers can still be sent.
     *
     * @param string $contentType
     *
     * @return void
     */
    protected function sendContentType(string $contentType): void
    {
        if (Misc::canSendHeaders()) {
            // phpcs:ignore Magento2.Functions.DiscouragedFunction -- the response of Magento is gone after a fatal error
            header('Content-Type: ' . $contentType);
        }
    }

    /**
     * Writes the given text to the output.
     *
     * @param string $text
     *
     * @return void
     */
    protected function writeOutput(string $text): void
    {
        // phpcs:ignore Magento2.Security.LanguageConstruct -- the response of Magento is gone after a fatal error
        echo $text;
    }
}
