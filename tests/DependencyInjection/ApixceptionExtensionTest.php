<?php
declare(strict_types=1);

namespace PcComponentes\Apixception\Tests\DependencyInjection;

use PcComponentes\Apixception\ApixceptionBundle;
use PcComponentes\Apixception\Core\ApixceptionDispatcher;
use PcComponentes\Apixception\Core\Transformer\JsonSerializableTransformer;
use PcComponentes\Apixception\Core\Transformer\NoSerializableTransformer;
use PcComponentes\Apixception\DependencyInjection\ApixceptionExtension;
use PcComponentes\Apixception\Tests\Core\Transformer\SerializableExceptionTested;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ApixceptionExtensionTest extends TestCase
{
    #[Test]
    public function given_configured_rules_when_loading_the_bundle_extension_then_register_them_in_order(): void
    {
        $container = new ContainerBuilder();
        $extension = (new ApixceptionBundle())->getContainerExtension();
        $this->assertInstanceOf(ApixceptionExtension::class, $extension);

        $extension->load([[
            [
                'exception' => SerializableExceptionTested::class,
                'transformer' => JsonSerializableTransformer::class,
                'http_code' => 404,
            ],
            [
                'exception' => \Throwable::class,
                'transformer' => NoSerializableTransformer::class,
                'http_code' => 500,
            ],
        ]], $container);

        $dispatcher = $container->getDefinition(ApixceptionDispatcher::class);

        $this->assertTrue($dispatcher->hasTag('kernel.event_subscriber'));
        $this->assertSame([
            ['add', [SerializableExceptionTested::class, 404, JsonSerializableTransformer::class]],
            ['add', [\Throwable::class, 500, NoSerializableTransformer::class]],
        ], $dispatcher->getMethodCalls());
    }
}
