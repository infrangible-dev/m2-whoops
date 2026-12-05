<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Test\Unit\Controller;

use Error;
use Infrangible\Whoops\Controller\Error\Index as ErrorIndex;
use Infrangible\Whoops\Controller\ErrorTrigger;
use Infrangible\Whoops\Controller\Exception\Index as ExceptionIndex;
use Infrangible\Whoops\Controller\Fatal\Index as FatalIndex;
use Infrangible\Whoops\Controller\Memory\Index as MemoryIndex;
use Infrangible\Whoops\Controller\Throwable\Index as ThrowableIndex;
use Magento\Framework\App\State;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

/**
 * Tests the test addresses, which cause errors in developer mode only.
 */
class ErrorTriggerTest extends TestCase
{
    /**
     * Returns the test address of the given class for a store in the given mode.
     *
     * @param class-string<ErrorTrigger> $className
     * @param string $mode
     * @param Forward|null $forward
     *
     * @return ErrorTrigger
     */
    private function createController(string $className, string $mode, ?Forward $forward = null): ErrorTrigger
    {
        $state = $this->createStub(State::class);
        $state->method('getMode')->willReturn($mode);

        $forwardFactory = $this->createStub(ForwardFactory::class);
        $forwardFactory->method('create')->willReturn($forward ?? $this->createStub(Forward::class));

        return new $className($state, $forwardFactory);
    }

    /**
     * Returns the classes of all test addresses.
     *
     * @return array<string, array{class-string<ErrorTrigger>}>
     */
    public static function getControllerClassNames(): array
    {
        return [
            'error'     => [ErrorIndex::class],
            'exception' => [ExceptionIndex::class],
            'fatal'     => [FatalIndex::class],
            'memory'    => [MemoryIndex::class],
            'throwable' => [ThrowableIndex::class]
        ];
    }

    /**
     * @dataProvider getControllerClassNames
     *
     * @param class-string<ErrorTrigger> $className
     *
     * @return void
     * @throws Throwable
     */
    #[DataProvider('getControllerClassNames')]
    public function testShowsThePageNotFoundOutsideOfDeveloperMode(string $className): void
    {
        $forward = $this->createMock(Forward::class);
        $forward->expects($this->once())->method('forward')->with('noroute')->willReturnSelf();

        $this->assertSame($forward, $this->createController($className, State::MODE_PRODUCTION, $forward)->execute());
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testThrowsAnExceptionInDeveloperMode(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Some exception occurred');

        $this->createController(ExceptionIndex::class, State::MODE_DEVELOPER)->execute();
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function testThrowsAnErrorInDeveloperMode(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Some error occurred');

        $this->createController(ThrowableIndex::class, State::MODE_DEVELOPER)->execute();
    }
}
