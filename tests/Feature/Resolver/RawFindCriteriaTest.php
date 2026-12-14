<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Feature\Resolver;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Event\ActionEvent;
use DualMedia\DtoRequestBundle\Dto\Event\ResolvedEvent;
use DualMedia\DtoRequestBundle\Resolve\DtoResolver;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\Action\NotFoundActionDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\FindByNameDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\FindOneByNameDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\LiteralAndInputFindDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\NullableFindDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\TwoFieldFindDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\VirtualVisitedFindDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;
use DualMedia\DtoRequestBundle\Tests\PHPUnit\KernelTestCase;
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
        static::assertSame(['id' => null], $dto->getAllRaw('entity'));
    }

    public function testSentMissingIdIsInvalid(): void
    {
        $dto = $this->resolver->resolve(NullableFindDto::class, new Request(request: ['inputId' => '999']));

        static::assertFalse($dto->isValid());
        static::assertNull($dto->entity);
        static::assertSame(['id' => '999'], $dto->getAllRaw('entity'));
        static::assertSame('999', $dto->getRawVirtual('entity', 'id'));

        $violations = $dto->getConstraintViolationList();
        static::assertCount(1, $violations);
        static::assertSame('inputId', $violations[0]->getPropertyPath());
        static::assertSame('Entity not found.', $violations[0]->getMessage());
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
        static::assertSame([], $dto->getAllRaw('entity'));
        static::assertNull($dto->getRawVirtual('entity', 'id'));
    }

    public function testOnlyNullSentSkipsLookupInsteadOfMatchingNullColumn(): void
    {
        $this->createEntity(); // name is NULL in the database

        $dto = $this->resolver->resolve(FindOneByNameDto::class, new Request(request: ['inputName' => null]));

        static::assertNull($dto->entity);
        static::assertSame(['name' => null], $dto->getAllRaw('entity'));
    }

    public function testNullNextToAValueStaysACriterion(): void
    {
        $entity = $this->createEntity(); // name is NULL in the database

        $dto = $this->resolver->resolve(TwoFieldFindDto::class, new Request(request: [
            'inputId' => (string)$entity->getId(),
            'inputName' => null,
        ]));

        static::assertSame($entity->getId(), $dto->entity?->getId());
        static::assertSame(['id' => (string)$entity->getId(), 'name' => null], $dto->getAllRaw('entity'));
    }

    public function testNullNextToAFixedCriterionStaysACriterion(): void
    {
        $entity = $this->createEntity(); // first row: id 1, name is NULL

        $dto = $this->resolver->resolve(LiteralAndInputFindDto::class, new Request(request: ['inputName' => null]));

        static::assertSame($entity->getId(), $dto->entity?->getId());
        static::assertSame(['name' => null], $dto->getAllRaw('entity')); // the literal id was not sent
    }

    public function testFindByKeepsNullAsFilter(): void
    {
        $unnamed = $this->createEntity(); // name is NULL in the database
        $this->em->persist(new SimpleEntity()->setName('named'));
        $this->em->flush();

        $dto = $this->resolver->resolve(FindByNameDto::class, new Request(request: ['inputName' => null]));

        static::assertCount(1, $dto->entities);
        static::assertSame($unnamed->getId(), $dto->entities[0]->getId());
    }

    public function testRawStaysEmptyWhenLookupDidNotRun(): void
    {
        $entity = $this->createEntity();

        $dto = $this->resolver->resolve(TwoFieldFindDto::class, new Request(request: [
            'inputId' => (string)$entity->getId(),
        ]));

        static::assertNull($dto->entity);
        static::assertSame([], $dto->getAllRaw('entity'));
    }

    public function testWhenVisitedVirtualValidatesOnlyWhenVirtualFieldSent(): void
    {
        static::assertTrue($this->resolver->resolve(VirtualVisitedFindDto::class, new Request())->isValid());

        $dto = $this->resolver->resolve(VirtualVisitedFindDto::class, new Request(request: ['inputId' => null]));

        static::assertCount(1, $dto->getConstraintViolationList());
        static::assertSame('inputId', $dto->getConstraintViolationList()[0]->getPropertyPath());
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
