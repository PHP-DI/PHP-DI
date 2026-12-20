---
layout: documentation
tab: best-practices
current_menu: best-practices
---

# Best practices

This is an opinionated guide on how to use PHP-DI and dependency injection for the best.

While it may not cover every case, and satisfy everybody, it can serve as a canvas to help you
getting started with dependency injection.

If you disagree with anything explained in that guide, that's OK. It's opinionated, and you
should make your own opinion on all these subjects ;). It shouldn't prevent you to use PHP-DI
the way you want.

## Rules for using a container and dependency injection

Here are some basic rules to follow:

1. never get an entry from the container directly (always use dependency injection)
2. more generally, write code decoupled from the container
3. type-hint against interfaces, configure which implementation to use in the container's configuration


## Writing controllers

Controllers can use constructor injection just like services. Avoid injecting the container itself and
calling `$container->get(...)`: that hides what the controller depends on and couples it to the container.

PHP 8 constructor property promotion declares and assigns each property directly in the constructor.
For example:

```php
use Symfony\Component\Form\FormFactoryInterface;

class UserController
{
    public function __construct(private FormFactoryInterface $formFactory)
    {
    }

    public function createForm($type, $data, $options)
    {
        return $this->formFactory->create($type, $data, $options);
    }
}
```

This keeps dependencies explicit and lets you instantiate the controller without a container. When
autowiring an interface, configure which implementation PHP-DI should inject (see the example
under [Writing services](#writing-services)).

If a thin, framework-specific controller is always created by PHP-DI, **property injection**
with an attribute is another option:

```php
use DI\Attribute\Inject;
use Symfony\Component\Form\FormFactoryInterface;

class UserController
{
    #[Inject]
    private FormFactoryInterface $formFactory;

    public function createForm($type, $data, $options)
    {
        return $this->formFactory->create($type, $data, $options);
    }
}
```

Enable [attribute support](attributes.md) in PHP-DI to use this option. Unlike a constructor
parameter, the property is not part of the contract for creating the controller: instantiating it
directly won't initialize it. The attribute also couples the controller to PHP-DI. Keep business
logic in services so it can be tested and reused independently of the framework and container.


## Writing services

Given a service is intended to be reused, tested and independent of your framework, **we do not recommend
using attributes for injecting dependencies**.

Instead, we recommend using **constructor injection and autowiring**:

```php
class OrderService implements OrderServiceInterface
{
    public function __construct(private PaymentServiceInterface $paymentService)
    {
    }

    public function processOrder($order)
    {
        return $this->paymentService->charge($order);
    }
}
```

By using autowiring (enabled by default), you save yourself binding every parameter
of the constructor in the configuration. PHP-DI resolves constructor parameters by their types,
whether the properties are promoted or assigned explicitly.

In some cases, autowiring will not be enough because some parameter will be a scalar (string, int, …).
At that point, you will need to define explicitly what to inject in that scalar parameter, and for this you can either:

- define the whole injection of the method/class (i.e. every parameters) using `DI\create()`.

Example:

```php
<?php
// config.php
return [
    // ...
    OrderService::class => DI\create()
        ->constructor(DI\get(SomeOtherService::class), 'a value'),
];
```

- or define *just the scalar parameter* using `DI\autowire()` and let PHP-DI autowire the rest.

Example:

```php
<?php
// config.php
return [
    // ...
    OrderService::class => DI\autowire()
        ->constructorParameter('paramName', 'a value'),
];
```

This solution is generally preferred given it avoids redefining everything.

*Side note:* as explained in rule n°3, we recommend **type-hinting against interfaces**. In that case,
you will need to map interfaces to the implementation the container should use in the configuration:

```php
<?php
// config.php
return [
    // ...
    OrderServiceInterface::class => DI\get(OrderService::class),
];
```


## Using libraries

When using libraries, like loggers, ORMs, … you sometimes need to configure them.

In that case, we advise you to define these dependencies in your configuration file.
We also recommend using an anonymous function when the configuration gets a bit complex.

**The anonymous function allows you to write real PHP code**, which is great, because you
can use the library's documentation, you get IDE support, and you are a PHP developer so
you already know the language ;).

Here is an example with [Monolog](https://github.com/Seldaek/monolog), a PHP logger:

```php
<?php
// config.php

use Monolog\Logger;
use Monolog\Handler\StreamHandler;

return [
    // ...

    Psr\Log\LoggerInterface::class => DI\factory(function () {
        $logger = new Logger('mylog');

        $fileHandler = new StreamHandler('path/to/your.log', Logger::DEBUG);
        $fileHandler->setFormatter(new LineFormatter());
        $logger->pushHandler($fileHandler);

        return $logger;
    }),
];
```

Of course, as you can see, we used the PSR-3 interface for injections. That way we can replace Monolog
with any PSR-3 logger anytime we want, just by changing this configuration.
