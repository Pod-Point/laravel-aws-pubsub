<?php

namespace PodPoint\AwsPubSub\Tests;

use Illuminate\Contracts\Broadcasting\Factory as BroadcastManager;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PodPoint\AwsPubSub\EventServiceProvider;
use PodPoint\AwsPubSub\Pub\Broadcasting\Broadcasters\EventBridgeBroadcaster;
use PodPoint\AwsPubSub\Pub\Broadcasting\Broadcasters\SnsBroadcaster;

class EventServiceProviderTest extends TestCase
{
    #[Test]
    /** @test */
    public function it_can_prepare_configuration_credentials()
    {
        $config = EventServiceProvider::prepareConfigurationCredentials([
            'foo' => 'bar',
            'key' => 'some_key',
            'secret' => 'some_secret',
        ]);

        $this->assertEquals([
            'foo' => 'bar',
            'key' => 'some_key',
            'secret' => 'some_secret',
            'credentials' => [
                'key' => 'some_key',
                'secret' => 'some_secret',
            ],
        ], $config);
    }

    #[Test]
    /** @test */
    public function it_can_prepare_configuration_credentials_with_a_token()
    {
        $config = EventServiceProvider::prepareConfigurationCredentials([
            'foo' => 'bar',
            'key' => 'some_key',
            'secret' => 'some_secret',
            'token' => 'some_token',
        ]);

        $this->assertEquals([
            'foo' => 'bar',
            'key' => 'some_key',
            'secret' => 'some_secret',
            'token' => 'some_token',
            'credentials' => [
                'key' => 'some_key',
                'secret' => 'some_secret',
                'token' => 'some_token',
            ],
        ], $config);
    }

    #[Test]
    /** @test */
    public function it_can_make_sure_some_aws_credentials_are_provided_before_preparing_the_credentials()
    {
        $config = EventServiceProvider::prepareConfigurationCredentials([
            'foo' => 'bar',
            'token' => 'some_token',
        ]);

        $this->assertArrayNotHasKey('credentials', $config);
    }

    public static function invalidCredentialsDataProvider()
    {
        return [
            'key_is_empty' => [
                [
                    'key' => '',
                    'secret' => 'some_secret',
                ],
            ],
            'secret_is_empty' => [
                [
                    'key' => 'some_key',
                    'secret' => '',
                ],
            ],
            'key_and_secret_are_empty' => [
                [
                    'key' => '',
                    'secret' => '',
                ],
            ],
            'key_is_null' => [
                [
                    'key' => null,
                    'secret' => 'some_secret',
                ],
            ],
            'secret_is_null' => [
                [
                    'key' => 'some_key',
                    'secret' => null,
                ],
            ],
            'key_and_secret_are_null' => [
                [
                    'key' => null,
                    'secret' => null,
                ],
            ],
            'key_is_empty_and_secret_is_null' => [
                [
                    'key' => '',
                    'secret' => null,
                ],
            ],
            'key_is_null_and_secret_is_empty' => [
                [
                    'key' => null,
                    'secret' => '',
                ],
            ],
        ];
    }

    #[Test]
    /** @test */
    #[DataProvider('invalidCredentialsDataProvider')]
    /** @dataProvider invalidCredentialsDataProvider */
    public function it_can_make_sure_some_aws_credentials_are_provided_and_valid(array $invalidCredentials)
    {
        $config = EventServiceProvider::prepareConfigurationCredentials(array_merge([
            'foo' => 'bar',
        ], $invalidCredentials));

        $this->assertArrayHasKey('foo', $config);
        $this->assertArrayNotHasKey('credentials', $config);
    }

    #[Test]
    /** @test */
    public function it_can_register_listeners_when_listen_array_is_populated()
    {
        $this->app->register(TestPubSubEventServiceProvider::class);

        $this->assertCount(1, Event::getListeners('foo'));
        $this->assertCount(2, Event::getListeners('bar'));
    }

    #[Test]
    /** @test */
    public function it_resolves_the_sns_and_eventbridge_broadcasters()
    {
        $this->app['config']->set('broadcasting.connections.sns', [
            'driver' => 'sns',
            'region' => 'eu-west-1',
        ]);
        $this->app['config']->set('broadcasting.connections.eventbridge', [
            'driver' => 'eventbridge',
            'region' => 'eu-west-1',
        ]);

        $manager = $this->app->make(BroadcastManager::class);

        $this->assertInstanceOf(SnsBroadcaster::class, $manager->connection('sns'));
        $this->assertInstanceOf(EventBridgeBroadcaster::class, $manager->connection('eventbridge'));
    }
}

class TestPubSubEventServiceProvider extends EventServiceProvider
{
    protected $listen = [
        'foo' => ['bar'],
        'bar' => ['baz', 'qux'],
    ];
}
