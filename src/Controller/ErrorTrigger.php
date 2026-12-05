<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Whoops\Controller;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\State;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use Throwable;

/**
 * Base of the test addresses under /whoops/, which cause an error in developer mode to check how errors are shown. In
 * other modes, they show the page "not found".
 */
abstract class ErrorTrigger implements HttpGetActionInterface
{
    /**
     * @param State $state
     * @param ForwardFactory $forwardFactory
     */
    public function __construct(protected State $state, protected ForwardFactory $forwardFactory)
    {
    }

    /**
     * Causes the error in developer mode, otherwise forwards to the page "not found".
     *
     * @return Forward
     * @throws Throwable
     */
    public function execute(): Forward
    {
        if ($this->state->getMode() === State::MODE_DEVELOPER) {
            $this->causeError();
        }

        return $this->forwardFactory->create()->forward('noroute');
    }

    /**
     * Causes the error of this address.
     *
     * @return void
     * @throws Throwable
     */
    abstract protected function causeError(): void;
}
