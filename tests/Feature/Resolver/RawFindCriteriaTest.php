<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Feature\Resolver;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Event\ActionEvent;
use DualMedia\DtoRequestBundle\Dto\Event\InvalidEvent;
use DualMedia\DtoRequestBundle\Dto\Event\ResolvedEvent;
use DualMedia\DtoRequestBundle\Resolve\DtoResolver;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\Action\NotFoundActionDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\NullableFindDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;
use DualMedia\DtoRequestBundle\Tests\PHPUnit\KernelTestCase;
use DualMedia\DtoRequestBundle\Validator\WhenVisited;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

#[Group('feature')]
#[Group('resolver')]
class RawFindCriteriaTest extends KernelTestCase
{
    private DtoResolver $resolver;

    private EntityManagerInterface $em;

    private EventDispatcherInterface $dispatcher;

    /** @var list<ActionEvent> */
    private array $actionEvents = [];

    protected function setUp(): void
    {
        $this->resolver = static::getService(DtoResolver::class);
        $this->em = static::getService(EntityManagerInterface::class);
        $this->dispatcher = static::getService(EventDispatcherInterface::class);
        $this->actionEvents = [];

        $this->dispatcher->addListener(ActionEvent::class, function (ActionEvent $event): void {
            $this->actionEvents[] = $event;
        });

        new SchemaTool($this->em)->createSchema(
            $this->em->getMetadataFactory()->getAllMetadata()
        );
    }

    protected function tearDown(): void
    {
        new SchemaTool($this->em)->dropSchema(
            $this->em->getMetadataFactory()->getAllMetadata()
        );

        parent::tearDown();
    }

    public function testSentNullIsValidAndKeptInRaw(): void
    {
        $dto = $this->resolver->resolve(NullableFindDto::class, new Request(request: ['inputId' => null]));

        static::assertTrue($dto->isValid());
        static::assertNull($dto->entity);
        static::assertSame(['id' => null], $dto->getRaw('entity'));
    }

    public function testSentMissingIdIsInvalidWithStatusCode(): void
    {
        $dto = $this->resolver->resolve(NullableFindDto::class, new Request(request: ['inputId' => '999']));

        static::assertFalse($dto->isValid());
        static::assertNull($dto->entity);
        static::assertSame(['id' => '999'], $dto->getRaw('entity'));

        $violations = $dto->getConstraintViolationList();
        static::assertCount(1, $violations);
        static::assertSame('inputId', $violations[0]->getPropertyPath());
        static::assertSame(['statusCode' => 404], $violations[0]->getCause());
        static::assertInstanceOf(WhenVisited::class, $violations[0]->getConstraint());
        static::assertSame(404, new InvalidEvent([$dto], new Request(), HttpKernelInterface::MAIN_REQUEST)->getStatusCode());
    }

    public function testSentExistingIdLoadsEntity(): void
    {
        $entity = $this->createEntity();

        $dto = $this->resolver->resolve(NullableFindDto::class, new Request(request: ['inputId' => (string)$entity->getId()]));

        static::assertTrue($dto->isValid());
        static::assertSame($entity->getId(), $dto->entity?->getId());
    }

    public function testNothingSentIsValidWithEmptyRaw(): void
    {
        $dto = $this->resolver->resolve(NullableFindDto::class, new Request());

        static::assertTrue($dto->isValid());
        static::assertSame([], $dto->getRaw('entity'));
    }

    public function testNotFoundClosureActionFiresOnlyForUnknownId(): void
    {
        $entity = $this->createEntity();

        $this->resolveAndDispatch(NotFoundActionDto::class, new Request(request: ['inputId' => null]));
        $this->resolveAndDispatch(NotFoundActionDto::class, new Request());
        $this->resolveAndDispatch(NotFoundActionDto::class, new Request(request: ['inputId' => (string)$entity->getId()]));
        static::assertCount(0, $this->actionEvents);

        $this->resolveAndDispatch(NotFoundActionDto::class, new Request(request: ['inputId' => '999']));
        static::assertCount(1, $this->actionEvents);
        static::assertSame(404, $this->actionEvents[0]->getAction()->statusCode);
    }

    private function createEntity(): SimpleEntity
    {
        $entity = new SimpleEntity();
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    /**
     * @param class-string<AbstractDto> $class
     */
    private function resolveAndDispatch(
        string $class,
        Request $request
    ): void {
        $dto = $this->resolver->resolve($class, $request);

        $this->dispatcher->dispatch(new ResolvedEvent($dto));

        $kernel = static::$kernel;
        assert($kernel instanceof HttpKernelInterface);

        $this->dispatcher->dispatch(
            new ControllerArgumentsEvent($kernel, static fn () => null, [$dto], $request, HttpKernelInterface::MAIN_REQUEST),
            KernelEvents::CONTROLLER_ARGUMENTS
        );
    }
}
