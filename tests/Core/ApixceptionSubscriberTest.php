<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Tests\Core;

use PcComponentes\Apixception\Core\ApixceptionSubscriber;
use PcComponentes\Apixception\Core\Transformer\ExceptionTransformer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ApixceptionSubscriberTest extends TestCase
{
    #[Test]
    public function given_exception_rule_when_used_then_expose_settings_and_delegate_transformation(): void
    {
        $exception = new \RuntimeException('Failure');
        $payload = ['message' => 'Failure'];
        $transformer = $this->createMock(ExceptionTransformer::class);
        $transformer
            ->expects($this->once())
            ->method('transform')
            ->with($this->identicalTo($exception))
            ->willReturn($payload);

        $subscriber = new ApixceptionSubscriber(\RuntimeException::class, 500, $transformer);

        $this->assertSame(\RuntimeException::class, $subscriber->exception());
        $this->assertSame(500, $subscriber->httpCode());
        $this->assertSame($payload, $subscriber->transform($exception));
    }
}
