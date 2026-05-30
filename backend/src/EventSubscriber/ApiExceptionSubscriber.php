<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Turns every exception thrown under /api into a consistent JSON error body:
 *   { "status": 422, "message": "...", "violations": [{ "field": "title", "message": "..." }] }.
 */
final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.debug%')]
        private readonly bool $debug,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // run before the security firewall's ExceptionListener (priority 1) would redirect/convert
        return [KernelEvents::EXCEPTION => ['onException', 0]];
    }

    public function onException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api') || str_starts_with($request->getPathInfo(), '/api/doc')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = 500;
        $headers = [];
        $body = [];

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $headers = $exception->getHeaders();
        } elseif ($exception instanceof AccessDeniedException) {
            $status = 403;
        }

        $validation = $this->findValidationFailure($exception);
        if (null !== $validation) {
            $status = 422;
            $body['violations'] = $this->formatViolations($validation->getViolations());
        }

        $body = [
            'status' => $status,
            'message' => $this->messageFor($status, $exception),
            ...$body,
        ];

        if ($status >= 500) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);
            if ($this->debug) {
                $body['debug'] = ['class' => $exception::class, 'message' => $exception->getMessage()];
            }
        }

        $event->setResponse(new JsonResponse($body, $status, $headers));
    }

    private function findValidationFailure(\Throwable $e): ?ValidationFailedException
    {
        for ($current = $e; null !== $current; $current = $current->getPrevious()) {
            if ($current instanceof ValidationFailedException) {
                return $current;
            }
        }

        return null;
    }

    /**
     * @return list<array{field: string, message: string}>
     */
    private function formatViolations(ConstraintViolationListInterface $violations): array
    {
        $out = [];
        foreach ($violations as $violation) {
            $out[] = [
                'field' => $violation->getPropertyPath(),
                'message' => (string) $violation->getMessage(),
            ];
        }

        return $out;
    }

    private function messageFor(int $status, \Throwable $e): string
    {
        return match (true) {
            422 === $status => 'Validation failed.',
            400 === $status => $e->getMessage() ?: 'Bad request.',
            401 === $status => 'Authentication required.',
            403 === $status => 'You are not allowed to perform this action.',
            404 === $status => 'Resource not found.',
            405 === $status => 'Method not allowed.',
            409 === $status => $e->getMessage() ?: 'Conflict.',
            $status >= 500 => 'An unexpected error occurred.',
            default => $e->getMessage() ?: 'Error.',
        };
    }
}
