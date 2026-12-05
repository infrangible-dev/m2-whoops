<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Test\Unit\Plugin\Magento\Framework\App;

use ErrorException;
use Infrangible\Whoops\Plugin\Magento\Framework\App\Http;
use Magento\Framework\App\Area;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Whoops\Handler\JsonResponseHandler;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;

/**
 * Tests showing the errors of requests with Whoops.
 */
class HttpTest extends TestCase
{
    /** @var Run */
    private Run $run;

    /** @var PrettyPageHandler&MockObject */
    private PrettyPageHandler $prettyPageHandler;

    /** @var JsonResponseHandler&MockObject */
    private JsonResponseHandler $jsonResponseHandler;

    /**
     * Creates Whoops, which neither ends the test nor writes its output, with handlers that only record their calls.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->run = new Run();
        $this->run->allowQuit(false);
        $this->run->writeToOutput(false);

        $this->prettyPageHandler = $this->createMock(PrettyPageHandler::class);
        $this->jsonResponseHandler = $this->createMock(JsonResponseHandler::class);
    }

    /**
     * Returns the plugin for a store in the given mode and a request that is an AJAX request or not, in the given area.
     *
     * @param string $mode
     * @param bool $isAjax
     * @param string|null $areaCode
     *
     * @return Http
     */
    private function createPlugin(string $mode, bool $isAjax = false, ?string $areaCode = Area::AREA_FRONTEND): Http
    {
        $state = $this->createStub(State::class);
        $state->method('getMode')->willReturn($mode);

        if ($areaCode === null) {
            $state->method('getAreaCode')->willThrowException(new LocalizedException(new Phrase('Area code not set')));
        } else {
            $state->method('getAreaCode')->willReturn($areaCode);
        }

        $request = $this->createStub(\Magento\Framework\App\Request\Http::class);
        $request->method('isAjax')->willReturn($isAjax);

        return new Http($state, $request, $this->run, $this->prettyPageHandler, $this->jsonResponseHandler);
    }

    /**
     * Runs a request through the plugin that returns the given response.
     *
     * @param Http $plugin
     * @param ResponseInterface $response
     *
     * @return ResponseInterface
     * @throws Throwable
     */
    private function launch(Http $plugin, ResponseInterface $response): ResponseInterface
    {
        return $plugin->aroundLaunch(
            $this->createStub(\Magento\Framework\App\Http::class),
            fn(): ResponseInterface => $response
        );
    }

    /**
     * Fails like a request whose controller throws an exception.
     *
     * @return ResponseInterface
     * @throws RuntimeException
     */
    private function failRequest(): ResponseInterface
    {
        throw new RuntimeException('Request failed');
    }

    /**
     * Expects that the given handlers of Whoops show nothing.
     *
     * @param MockObject ...$handlers
     *
     * @return void
     */
    private function expectNothingShownBy(MockObject ...$handlers): void
    {
        foreach ($handlers as $handler) {
            $handler->expects($this->never())->method('handle');
        }
    }

    /**
     * Runs a failing request through the plugin and checks that the exception of the request is thrown again.
     *
     * @param Http $plugin
     *
     * @return void
     */
    private function launchFailingRequest(Http $plugin): void
    {
        try {
            $plugin->aroundLaunch($this->createStub(\Magento\Framework\App\Http::class), $this->failRequest(...));

            $this->fail('The exception of the request was expected');
        } catch (Throwable $throwable) {
            $this->assertInstanceOf(RuntimeException::class, $throwable);
            $this->assertSame('Request failed', $throwable->getMessage());
        }
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testLeavesRequestsInProductionModeToMagento(): void
    {
        $this->expectNothingShownBy($this->prettyPageHandler, $this->jsonResponseHandler);
        $plugin = $this->createPlugin(State::MODE_PRODUCTION);
        $response = $this->createStub(ResponseInterface::class);

        $this->assertSame($response, $this->launch($plugin, $response));

        $this->launchFailingRequest($plugin);

        $this->assertSame([], $this->run->getHandlers());
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testReturnsTheResponseOfRequestsWithoutError(): void
    {
        $this->expectNothingShownBy($this->prettyPageHandler, $this->jsonResponseHandler);
        $response = $this->createStub(ResponseInterface::class);

        $this->assertSame($response, $this->launch($this->createPlugin(State::MODE_DEVELOPER), $response));
        $this->assertSame([], $this->run->getHandlers());
    }

    public function testShowsTheExceptionOfARequestAsPage(): void
    {
        $this->expectNothingShownBy($this->jsonResponseHandler);
        $this->prettyPageHandler->expects($this->once())->method('setException')->with(
            $this->callback(
                fn(mixed $exception): bool => $exception instanceof RuntimeException &&
                    $exception->getMessage() === 'Request failed'
            )
        );
        $this->prettyPageHandler->expects($this->once())->method('handle');

        $this->launchFailingRequest($this->createPlugin(State::MODE_DEVELOPER, false, null));

        $this->assertSame([$this->prettyPageHandler], $this->run->getHandlers());
    }

    public function testShowsTheExceptionOfAnAjaxRequestAsJson(): void
    {
        $this->jsonResponseHandler->expects($this->once())->method('addTraceToOutput')->with(true);
        $this->jsonResponseHandler->expects($this->once())->method('handle');
        $this->expectNothingShownBy($this->prettyPageHandler);

        $this->launchFailingRequest($this->createPlugin(State::MODE_DEVELOPER, true));

        $this->assertSame([$this->jsonResponseHandler], $this->run->getHandlers());
    }

    public function testShowsTheExceptionOfARestRequestAsJson(): void
    {
        $this->expectNothingShownBy($this->prettyPageHandler);
        $this->jsonResponseHandler->expects($this->once())->method('handle');

        $this->launchFailingRequest($this->createPlugin(State::MODE_DEVELOPER, false, Area::AREA_WEBAPI_REST));

        $this->assertSame([$this->jsonResponseHandler], $this->run->getHandlers());
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testShowsFatalErrorsInDeveloperModeWithWhoops(): void
    {
        $this->expectNothingShownBy($this->jsonResponseHandler);
        $plugin = $this->createPlugin(State::MODE_DEVELOPER);
        $this->launch($plugin, $this->createStub(ResponseInterface::class));

        $this->prettyPageHandler->expects($this->once())->method('setException')->with(
            $this->callback(
                fn(mixed $exception): bool => $exception instanceof ErrorException &&
                    $exception->getMessage() === 'Maximum execution time of 1 second exceeded' &&
                    $exception->getSeverity() === E_ERROR &&
                    $exception->getFile() === '/var/www/Index.php' &&
                    $exception->getLine() === 27
            )
        );
        $this->prettyPageHandler->expects($this->once())->method('handle');

        $plugin->handleFatalError(E_ERROR, 'Maximum execution time of 1 second exceeded', '/var/www/Index.php', 27);
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testShowsRunningOutOfMemoryInDeveloperModeAsText(): void
    {
        $plugin = $this->createPlugin(State::MODE_DEVELOPER);
        $this->launch($plugin, $this->createStub(ResponseInterface::class));

        $this->expectNothingShownBy($this->prettyPageHandler, $this->jsonResponseHandler);

        $this->expectOutputString(
            'PHP Fatal error: Allowed memory size of 1024 bytes exhausted in /var/www/Index.php on line 32'
        );

        $plugin->handleFatalError(E_ERROR, 'Allowed memory size of 1024 bytes exhausted', '/var/www/Index.php', 32);
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testShowsANoteForFatalErrorsInProductionMode(): void
    {
        $this->expectNothingShownBy($this->prettyPageHandler, $this->jsonResponseHandler);
        $plugin = $this->createPlugin(State::MODE_PRODUCTION);
        $this->launch($plugin, $this->createStub(ResponseInterface::class));

        $this->expectOutputString('An error has happened during application run. See PHP log for details.');

        $plugin->handleFatalError(E_ERROR, 'Maximum execution time of 1 second exceeded', '/var/www/Index.php', 27);
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testIgnoresTheShutdownWithoutFatalError(): void
    {
        $this->expectNothingShownBy($this->prettyPageHandler, $this->jsonResponseHandler);
        $plugin = $this->createPlugin(State::MODE_PRODUCTION);
        $this->launch($plugin, $this->createStub(ResponseInterface::class));

        error_clear_last();

        $this->expectOutputString('');

        $plugin->handleShutdown();
    }
}
