<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Tests\Core;

use PcComponentes\Apixception\Core\ApixceptionDispatcher;
use PcComponentes\Apixception\Core\Transformer\JsonSerializableTransformer;
use PcComponentes\Apixception\Core\Transformer\NoSerializableTransformer;
use PcComponentes\Apixception\Tests\Core\Transformer\SerializableExceptionTested;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class ApixceptionDispatcherTest extends TestCase
{
    #[Test]
    public function given_matching_parent_class_when_dispatching_then_return_configured_json_response(): void
    {
        $dispatcher = new ApixceptionDispatcher();
        $dispatcher->add(\DomainException::class, 409, NoSerializableTransformer::class);
        $dispatcher->add(\RuntimeException::class, 503, NoSerializableTransformer::class);
        $event = $this->dispatch($dispatcher, new \OverflowException('Service unavailable'));

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame(
            ['exception' => \OverflowException::class, 'message' => 'Service unavailable'],
            \json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
        $this->assertTrue($event->isAllowingCustomResponseCode());
    }

    #[Test]
    public function given_serializable_exception_when_dispatching_then_include_its_data_in_the_response(): void
    {
        $dispatcher = new ApixceptionDispatcher();
        $dispatcher->add(SerializableExceptionTested::class, 404, JsonSerializableTransformer::class);
        $event = $this->dispatch($dispatcher, new SerializableExceptionTested('Resource not found', 42));

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame(
            ['message' => 'Resource not found', 'data' => ['code' => 42]],
            \json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function given_multiple_matching_rules_when_dispatching_then_use_the_first_rule(): void
    {
        $dispatcher = new ApixceptionDispatcher();
        $dispatcher->add(\Throwable::class, 500, NoSerializableTransformer::class);
        $dispatcher->add(\DomainException::class, 409, NoSerializableTransformer::class);
        $event = $this->dispatch($dispatcher, new \DomainException());

        $response = $event->getResponse();
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(500, $response->getStatusCode());
    }

    #[Test]
    public function given_no_matching_rule_when_dispatching_then_leave_the_event_without_a_response(): void
    {
        $dispatcher = new ApixceptionDispatcher();
        $dispatcher->add(\DomainException::class, 409, NoSerializableTransformer::class);
        $event = $this->dispatch($dispatcher, new \RuntimeException());

        $this->assertNull($event->getResponse());
        $this->assertFalse($event->isAllowingCustomResponseCode());
    }

    #[Test]
    public function given_unknown_exception_class_when_adding_rule_then_reject_it(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MissingException should be a class or an interface');

        (new ApixceptionDispatcher())->add('MissingException', 400, NoSerializableTransformer::class);
    }

    #[Test]
    public function given_unknown_transformer_class_when_adding_rule_then_reject_it(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MissingTransformer should be a class');

        (new ApixceptionDispatcher())->add(\RuntimeException::class, 400, 'MissingTransformer');
    }

    private function dispatch(ApixceptionDispatcher $subscriber, \Throwable $exception): ExceptionEvent
    {
        $event = new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            Request::create('/'),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber($subscriber);

        return $dispatcher->dispatch($event, KernelEvents::EXCEPTION);
    }
}
