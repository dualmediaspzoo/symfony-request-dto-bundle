<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Unit\Validator;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Validator\WhenVisited;
use DualMedia\DtoRequestBundle\Validator\WhenVisitedValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Validator\ContextualValidatorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

#[CoversClass(WhenVisitedValidator::class)]
#[Group('unit')]
#[Group('validator')]
class WhenVisitedValidatorTest extends TestCase
{
    private WhenVisitedValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new WhenVisitedValidator();
    }

    public function testThrowsOnWrongConstraintType(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $this->validator->initialize($context);

        $this->expectException(UnexpectedTypeException::class);
        $this->validator->validate('value', new NotBlank());
    }

    public function testThrowsWhenObjectIsNotAbstractDto(): void
    {
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn(new \stdClass());
        $context->method('getPropertyName')->willReturn('field');

        $this->validator->initialize($context);

        $this->expectException(UnexpectedTypeException::class);
        $this->validator->validate('value', new WhenVisited(new NotBlank()));
    }

    public function testSkipsWhenPropertyNameIsNull(): void
    {
        $dto = new class extends AbstractDto {
            public string $field = '';
        };

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn(null);
        $context->expects(static::never())->method('getValidator');

        $this->validator->initialize($context);
        $this->validator->validate('value', new WhenVisited(new NotBlank()));
    }

    public function testSkipsWhenPropertyNotVisited(): void
    {
        $dto = new class extends AbstractDto {
            public string $field = '';
        };

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn('field');
        $context->expects(static::never())->method('getValidator');

        $this->validator->initialize($context);
        $this->validator->validate('value', new WhenVisited(new NotBlank()));
    }

    public function testDelegatesValidationWhenVisited(): void
    {
        $dto = new class extends AbstractDto {
            public string $field = '';
        };
        $dto->visit('field');

        $innerConstraint = new NotBlank();
        $constraint = new WhenVisited($innerConstraint);

        $innerValidator = $this->createMock(\Symfony\Component\Validator\Validator\ContextualValidatorInterface::class);
        $innerValidator->expects(static::once())
            ->method('validate')
            ->with('', $innerConstraint);

        $symfonyValidator = $this->createMock(\Symfony\Component\Validator\Validator\ValidatorInterface::class);
        $symfonyValidator->method('inContext')
            ->willReturn($innerValidator);

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn('field');
        $context->method('getValidator')->willReturn($symfonyValidator);

        $this->validator->initialize($context);
        $this->validator->validate('', $constraint);
    }

    public function testSkipsVirtualWhenSentNull(): void
    {
        $dto = new class extends AbstractDto {
            public object|null $entity = null;
        };
        $dto->setRaw('entity', ['id' => null]);

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn('entity');
        $context->expects(static::never())->method('getValidator');

        $this->validator->initialize($context);
        $this->validator->validate(null, new WhenVisited(new NotNull(), virtual: 'id'));
    }

    public function testSkipsVirtualWhenNotSent(): void
    {
        $dto = new class extends AbstractDto {
            public object|null $entity = null;
        };

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn('entity');
        $context->expects(static::never())->method('getValidator');

        $this->validator->initialize($context);
        $this->validator->validate(null, new WhenVisited(new NotNull(), virtual: 'id'));
    }

    public function testDelegatesVirtualWhenSentNonNull(): void
    {
        $dto = new class extends AbstractDto {
            public object|null $entity = null;
        };
        $dto->setRaw('entity', ['id' => 999]);

        $innerConstraint = new NotNull();

        $innerValidator = $this->createMock(ContextualValidatorInterface::class);
        $innerValidator->expects(static::once())
            ->method('validate')
            ->with(null, $innerConstraint);

        $symfonyValidator = $this->createMock(ValidatorInterface::class);
        $symfonyValidator->method('inContext')->willReturn($innerValidator);

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn('entity');
        $context->method('getValidator')->willReturn($symfonyValidator);

        $this->validator->initialize($context);
        $this->validator->validate(null, new WhenVisited($innerConstraint, virtual: 'id'));
    }

    public function testStatusCodeIsSetAsViolationCause(): void
    {
        $dto = new class extends AbstractDto {
            public object|null $entity = null;
        };
        $dto->visit('entity');

        $innerConstraint = new NotNull();
        $inner = new ConstraintViolation('msg', 'tpl', ['{{ p }}' => 'x'], null, '', null, null, 'code-1');

        $symfonyValidator = $this->createMock(ValidatorInterface::class);
        $symfonyValidator->expects(static::once())
            ->method('validate')
            ->with(null, $innerConstraint, 'Default')
            ->willReturn(new ConstraintViolationList([$inner]));

        $builder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $builder->method('atPath')->willReturnSelf();
        $builder->method('setInvalidValue')->willReturnSelf();
        $builder->method('setCode')->with('code-1')->willReturnSelf();
        $builder->expects(static::once())->method('setCause')->with(['statusCode' => 404])->willReturnSelf();
        $builder->expects(static::never())->method('setPlural');
        $builder->expects(static::once())->method('addViolation');

        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getObject')->willReturn($dto);
        $context->method('getPropertyName')->willReturn('entity');
        $context->method('getGroup')->willReturn('Default');
        $context->method('getValidator')->willReturn($symfonyValidator);
        $context->expects(static::once())
            ->method('buildViolation')
            ->with('tpl', ['{{ p }}' => 'x'])
            ->willReturn($builder);

        $this->validator->initialize($context);
        $this->validator->validate(null, new WhenVisited($innerConstraint, statusCode: 404));
    }
}
