<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class PlanLimitExceededException extends HttpException
{
    public function __construct(string $message = 'Plan limit exceeded.')
    {
        parent::__construct(403, $message);
    }

    public function render($request)
    {
        return response()->json([
            'error' => 'plan_limit',
            'message' => $this->getMessage(),
            'plan' => 'memory',
            'upgrade_url' => '/pricing',
        ], $this->getStatusCode());
    }
}
