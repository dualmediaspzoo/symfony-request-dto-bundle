<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Feature\Resolver;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Metadata\Model\NotFound;
use DualMedia\DtoRequestBundle\Resolve\DtoResolver;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\NotFoundDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Dto\NotFoundParentDto;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;
use DualMedia\DtoRequestBundle\Tests\PHPUnit\KernelTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;

/**
 * #[NotFound]: non-null input matching no entity is a field violation; missing / null input is not.
 */
#[Group('feature')]
#[Group('resolver')]
class NotFoundTest extends KernelTestCase
{
    private DtoResolver $resolver;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->resolver = static::getService(DtoResolver::class);
        $this->em = static::getService(EntityManagerInterface::class);

        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        (new SchemaTool($this->em))->dropSchema($this->em->getMetadataFactory()->getAllMetadata());

        parent::tearDown();
    }

    public function testUnknownIdAddsViolationWithDefaults(): void
    {
        $dto = $this->resolve(NotFoundDto::class, ['entityId' => 999]);

        static::assertFalse($dto->isValid());
        static::assertNull($dto->entity);

        $violations = static::getConstraintViolationsMappedToPropertyPaths($dto->getConstraintViolationList());

        static::assertSame(['entityId'], array_keys($violations));
        static::assertCount(1, $violations['entityId']);

        $violation = $violations['entityId'][0];
        $cause = $violation->getCause();

        static::assertSame('Object not found.', $violation->getMessage());
        static::assertSame(NotFound::NOT_FOUND_ERROR, $violation->getCode());
        static::assertSame(['id' => 999], $violation->getInvalidValue());
        static::assertInstanceOf(NotFound::class, $cause);
        static::assertSame(422, $cause->statusCode);
    }

    public function testCustomStatusAndMessage(): void
    {
        $dto = $this->resolve(NotFoundDto::class, ['customId' => 999]);

        $violations = static::getConstraintViolationsMappedToPropertyPaths($dto->getConstraintViolationList());
        $violation = $violations['customId'][0];
        $cause = $violation->getCause();

        static::assertSame('Custom not found.', $violation->getMessage());
        static::assertInstanceOf(NotFound::class, $cause);
        static::assertSame(404, $cause->statusCode);
    }

    public function testWithErrorPath(): void
    {
        $dto = $this->resolve(NotFoundDto::class, ['otherId' => 999]);

        $violations = static::getConstraintViolationsMappedToPropertyPaths($dto->getConstraintViolationList());

        static::assertSame(['customError'], array_keys($violations));
    }

    public function testExplicitNullIsValidAndVisited(): void
    {
        $dto = $this->resolve(NotFoundDto::class, ['entityId' => null]);

        static::assertTrue($dto->isValid());
        static::assertNull($dto->entity);
        static::assertTrue($dto->visitedVirtualProperty('entity', 'id'));
    }

    public function testMissingKeyIsValid(): void
    {
        $dto = $this->resolve(NotFoundDto::class, []);

        static::assertTrue($dto->isValid());
        static::assertFalse($dto->visitedVirtualProperty('entity', 'id'));
    }

    public function testExistingIdIsValid(): void
    {
        $entity = new SimpleEntity();
        $this->em->persist($entity);
        $this->em->flush();

        $dto = $this->resolve(NotFoundDto::class, ['entityId' => $entity->getId()]);

        static::assertTrue($dto->isValid());
        static::assertSame($entity->getId(), $dto->entity?->getId());
    }

    public function testReportedTogetherWithOtherViolations(): void
    {
        $dto = $this->resolve(NotFoundDto::class, ['entityId' => 999, 'count' => -1]);

        $violations = static::getConstraintViolationsMappedToPropertyPaths($dto->getConstraintViolationList());

        static::assertArrayHasKey('entityId', $violations);
        static::assertArrayHasKey('count', $violations);
    }

    public function testNestedPathIsPrefixed(): void
    {
        $dto = $this->resolve(NotFoundParentDto::class, ['child' => ['entityId' => 999]]);

        $violations = static::getConstraintViolationsMappedToPropertyPaths($dto->getConstraintViolationList());

        static::assertSame(['child.entityId'], array_keys($violations));
    }

    /**
     * @template T of AbstractDto
     *
     * @param class-string<T> $class
     * @param array<string, mixed> $body
     *
     * @return T
     */
    private function resolve(
        string $class,
        array $body
    ): AbstractDto {
        $dto = $this->resolver->resolve($class, new Request(request: $body));
        assert($dto instanceof $class);

        return $dto;
    }
}
