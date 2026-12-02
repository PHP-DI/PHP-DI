<?php

declare(strict_types=1);

namespace DI\Test\IntegrationTest\Definitions;

use DI\ContainerBuilder;
use DI\Test\IntegrationTest\BaseContainerTest;
use DI\Test\IntegrationTest\Definitions\CreateDefinitionTest\ConstructorInjection;
use DI\Test\IntegrationTest\Definitions\CreateDefinitionTest\MethodInjection;
use DI\Test\IntegrationTest\Definitions\CreateDefinitionTest\PrivatePropertyInjection;
use DI\Test\IntegrationTest\Definitions\CreateDefinitionTest\PrivatePropertyInjectionSubClass;
use DI\Test\IntegrationTest\Definitions\CreateDefinitionTest\Property;
use DI\Test\IntegrationTest\Definitions\CreateDefinitionTest\PropertyInjection;
use DI\Test\IntegrationTest\Definitions\ObjectDefinition\Class1;
use DI\Test\IntegrationTest\Definitions\ObjectDefinition\Class2;
use DI\Test\IntegrationTest\Definitions\ObjectDefinition\Class3;
use DI\Test\IntegrationTest\Definitions\ObjectDefinition\ClassWithStaticMethod;
use ProxyManager\Proxy\LazyLoadingInterface;
use function DI\create;
use function DI\get;
use DI\Definition\Exception\InvalidDefinition;

/**
 * Test object definitions.
 */
class CreateDefinitionTest extends BaseContainerTest
{
    public static function setUpBeforeClass(): void
    {
        if (PHP_VERSION_ID < 80400) {
            require_once __DIR__ . '/CreateDefinition/class-php83.php';
        } else {
            require_once __DIR__ . '/CreateDefinition/class.php';
        }
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_create_simple_object(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            // with the same name
            'stdClass' => create('stdClass'),
            // with name inferred
            Class1::class => create(),
            // with a different name
            'object' => create(Class1::class),
        ]);
        $container = $builder->build();

        self::assertEntryIsCompiled($container, 'stdClass');
        $this->assertInstanceOf('stdClass', $container->get('stdClass'));
        self::assertEntryIsCompiled($container, Class1::class);
        $this->assertInstanceOf(Class1::class, $container->get(Class1::class));
        self::assertEntryIsCompiled($container, 'object');
        $this->assertInstanceOf(Class1::class, $container->get('object'));
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_constructor_injection(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            ConstructorInjection::class => create()
                ->constructor(
                    123,
                    get('foo'),
                    get(\stdClass::class),
                    get('lazyService'),
                    get(\stdClass::class),
                ),
            'foo' => 'bar',
            'lazyService' => create(\stdClass::class)->lazy(),
        ]);
        $container = $builder->build();

        $object = $container->get(ConstructorInjection::class);

        self::assertEquals(123, $object->value);
        self::assertEquals('bar', $object->scalarValue);
        self::assertEquals(new \stdClass, $object->typedValue);
        self::assertEquals(new \stdClass, $object->typedOptionalValue);
        self::assertInstanceOf(\stdClass::class, $object->lazyService);

        if (PHP_VERSION_ID < 80400) {
            self::assertInstanceOf(LazyLoadingInterface::class, $object->lazyService);
            self::assertFalse($object->lazyService->isProxyInitialized());
        }

        self::assertEquals('hello', $object->optionalValue);
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_property_injection(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            PropertyInjection::class => create()
                // Inject value
                ->property('value', 'foo')
                // Inject other entry
                ->property('entry', get('foo'))
                // Inject lazy object
                ->property('lazyService', get('lazyService')),
            'foo' => 'bar',
            'lazyService' => create(\stdClass::class)->lazy(),
        ]);
        $container = $builder->build();

        $object = $container->get(PropertyInjection::class);

        self::assertEquals('foo', $object->value);
        self::assertEquals('bar', $object->entry);
        self::assertInstanceOf(\stdClass::class, $object->lazyService);

        if (PHP_VERSION_ID < 80400) {
            self::assertInstanceOf(LazyLoadingInterface::class, $object->lazyService);
            self::assertFalse($object->lazyService->isProxyInitialized());
        }
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_method_injection(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            MethodInjection::class => create()
                ->method(
                    'method',
                    123,
                    get('foo'),
                    get(\stdClass::class),
                    get('lazyService'),
                    get(\stdClass::class),
                ),
            'foo' => 'bar',
            'lazyService' => create(\stdClass::class)->lazy(),
        ]);
        $container = $builder->build();

        $object = $container->get(MethodInjection::class);

        self::assertEquals(123, $object->value);
        self::assertEquals('bar', $object->scalarValue);
        self::assertEquals(new \stdClass, $object->typedValue);
        self::assertEquals(new \stdClass, $object->typedOptionalValue);
        self::assertInstanceOf(\stdClass::class, $object->lazyService);

        if (PHP_VERSION_ID < 80400) {
            self::assertInstanceOf(LazyLoadingInterface::class, $object->lazyService);
            self::assertFalse($object->lazyService->isProxyInitialized());
        }

        self::assertEquals('hello', $object->optionalValue);
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_singleton(ContainerBuilder $builder)
    {
        $container = $builder->addDefinitions([
            'stdClass' => create(),
        ])->build();

        self::assertSame($container->get('stdClass'), $container->get('stdClass'));
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_overrides_the_previous_entry(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            'foo' => create(Class2::class)
                ->property('bar', 123),
        ]);
        $builder->addDefinitions([
            'foo' => create(Class2::class)
                ->property('bim', 456),
        ]);
        $container = $builder->build();

        $foo = $container->get('foo');
        self::assertNull($foo->bar, 'The "bar" property is not set');
        self::assertEquals(456, $foo->bim, 'The "bim" property is set');
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_has_entry(ContainerBuilder $builder)
    {
        $container = $builder->addDefinitions([
            Class1::class => create(),
        ])->build();
        self::assertTrue($container->has(Class1::class));
    }

    /**
     * It should not inherit the definition from autowiring.
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_does_not_trigger_autowiring(ContainerBuilder $builder)
    {
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessage('Parameter $parameter of __construct() has no value defined or guessable');
        $builder->useAutowiring(true);
        $builder->addDefinitions([
            Class3::class => create(),
        ]);
        $container = $builder->build();
        $container->get(Class3::class);
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_same_method_can_be_called_multiple_times(ContainerBuilder $builder)
    {
        $builder->useAutowiring(false);
        $builder->addDefinitions([
            Class1::class => create()
                ->method('increment')
                ->method('increment'),
        ]);
        $container = $builder->build();

        $class = $container->get(Class1::class);
        $this->assertEquals(2, $class->count);
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_method_injection_on_static_method(ContainerBuilder $builder)
    {
        ClassWithStaticMethod::$staticItems = [];

        $builder->useAutowiring(false);
        $builder->addDefinitions([
            ClassWithStaticMethod::class => create()
                ->method('addStatic', 'static')
                ->method('add', 'instance'),
        ]);
        $container = $builder->build();

        // Invoking a static method with an object is deprecated as of PHP 8.6
        $deprecations = [];
        set_error_handler(function (int $errno, string $errstr) use (&$deprecations) {
            $deprecations[] = $errstr;

            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);
        try {
            $object = $container->get(ClassWithStaticMethod::class);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame(['static'], ClassWithStaticMethod::$staticItems);
        self::assertSame(['instance'], $object->items);
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_create_lazy_object(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            Property::class => create()
                ->property('foo', 'bar')
                ->lazy(),
        ]);
        $container = $builder->build();

        $object = $container->get(Property::class);

        self::assertEntryIsCompiled($container, Property::class);
        self::assertInstanceOf(Property::class, $object);

        if (PHP_VERSION_ID < 80400) {
            self::assertInstanceOf(LazyLoadingInterface::class, $object);
            self::assertFalse($object->isProxyInitialized());
        }

        self::assertEquals('bar', $object->foo);

        if (PHP_VERSION_ID < 80400) {
            self::assertTrue($object->isProxyInitialized());
        }
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_property_injection_in_private_properties(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            PrivatePropertyInjection::class => create()
                ->property('private', 'foo')
                ->property('protected', 'bar'),
        ]);
        $container = $builder->build();

        $object = $container->get(PrivatePropertyInjection::class);

        self::assertEquals('foo', $object->getPrivate());
        self::assertEquals('bar', $object->getProtected());
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_property_injection_in_private_properties_of_parent_class(ContainerBuilder $builder)
    {
        $builder->addDefinitions([
            PrivatePropertyInjection::class => create()
                ->property('private', 'parent')
                ->property('protected', 'bar'),
            PrivatePropertyInjectionSubClass::class => create()
                ->property('private', 'child')
                ->property('protected', 'overloaded'),
        ]);
        $container = $builder->build();

        $object = $container->get(PrivatePropertyInjectionSubClass::class);

        self::assertEntryIsCompiled($container, PrivatePropertyInjection::class);
        self::assertEntryIsCompiled($container, PrivatePropertyInjectionSubClass::class);
        // For now it's not possible to define private properties in parent classes using array config
        self::assertNull($object->getPrivate());
        self::assertEquals('overloaded', $object->getProtected());
        self::assertEquals('child', $object->getSubClassPrivate());
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_property_injection_in_unknown_property(ContainerBuilder $builder)
    {
        $this->expectException('Exception');
        $this->expectExceptionMessage('Property stdClass::$foo does not exist');
        $builder->addDefinitions([
            \stdClass::class => create()
                ->property('foo', 'bar'),
        ]);
        $container = $builder->build();
        $container->get(\stdClass::class);
    }

    /**
     * @dataProvider provideContainer
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideContainer')]
    public function test_create_in_array(ContainerBuilder $builder)
    {
        $container = $builder->addDefinitions([
            'foo' => [
                'bar' => create(Property::class),
            ],
        ])->build();

        self::assertEntryIsCompiled($container, 'foo');
        self::assertInstanceOf(Property::class, $container->get('foo')['bar']);
    }
}
