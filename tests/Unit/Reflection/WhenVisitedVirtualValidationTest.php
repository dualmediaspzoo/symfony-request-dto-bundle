<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Unit\Reflection;

use DualMedia\DtoRequestBundle\Coercer\Registry;
use DualMedia\DtoRequestBundle\Coercer\SupportValidator;
use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindOneBy;
use DualMedia\DtoRequestBundle\Reflection\Factory\PropertyFactory;
use DualMedia\DtoRequestBundle\Reflection\MetaReflector;
use DualMedia\DtoRequestBundle\Reflection\Reflector;
use DualMedia\DtoRequestBundle\Reflection\VirtualReflector;
use DualMedia\DtoRequestBundle\Validator\WhenVisited;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolver;
use Symfony\Component\Validator\Constraints\NotNull;

#[Group('unit')]
#[Group('reflection')]
class WhenVisitedVirtualValidationTest extends TestCase
{
    public function testThrowsWhenVirtualIsNotAFieldTarget(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"inputId" is not an input #[Field] target');
        $this->buildReflector()->reflect(WhenVisitedWrongVirtualFixture::class);
    }

    public function testThrowsOnNestedDtoProperty(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"id" is not an input #[Field] target');
        $this->buildReflector()->reflect(WhenVisitedOnNestedDtoFixture::class);
    }

    public function testAcceptsFieldTarget(): void
    {
        $main = $this->buildReflector()->reflect(WhenVisitedRightVirtualFixture::class);

        static::assertArrayHasKey('thing', $main->fields);
    }

    private function buildReflector(): Reflector
    {
        $supportValidator = new SupportValidator(new Registry(new ServiceLocator([])));

        return new Reflector(
            virtualReflector: new VirtualReflector(new PropertyFactory($supportValidator), new MetaReflector()),
            propertyFactory: new PropertyFactory($supportValidator),
            metaReflector: new MetaReflector(),
            typeResolver: TypeResolver::create(),
            groupProviderLocator: new ServiceLocator([]),
            objectProviderLocator: new ServiceLocator([])
        );
    }
}

class WhenVisitedWrongVirtualFixture extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', 'inputId')]
    #[WhenVisited(new NotNull(), virtual: 'inputId')]
    public \stdClass|null $thing = null;
}

class WhenVisitedRightVirtualFixture extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', 'inputId')]
    #[WhenVisited(new NotNull(), virtual: 'id')]
    public \stdClass|null $thing = null;
}

class WhenVisitedOnNestedDtoFixture extends AbstractDto
{
    #[WhenVisited(new NotNull(), virtual: 'id')]
    public WhenVisitedRightVirtualFixture|null $child = null;
}
