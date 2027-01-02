<?php

declare(strict_types=1);

namespace Netgen\Bundle\IbexaFormsBundle\Tests\Form\FieldTypeHandler;

use Ibexa\Core\FieldType\Image\Value as ImageValue;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Netgen\Bundle\IbexaFormsBundle\Form\FieldTypeHandler;
use Netgen\Bundle\IbexaFormsBundle\Form\FieldTypeHandler\Image;
use Netgen\Bundle\IbexaFormsBundle\Tests\Form\Mock\FileMock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilder;
use Symfony\Component\Validator\Constraints\File;

final class ImageTest extends TestCase
{
    public function testAssertInstanceOfFieldTypeHandler(): void
    {
        $image = new Image();

        self::assertInstanceOf(FieldTypeHandler::class, $image);
    }

    public function testConvertFieldValueToForm(): void
    {
        $image = new Image();
        $imageValue = new ImageValue(['fileName' => 'picture.jpeg']);

        $returnedValue = $image->convertFieldValueToForm($imageValue);

        self::assertNull($returnedValue);
    }

    public function testConvertFieldValueFromForm(): void
    {
        $image = new Image();
        $data = new FileMock();

        $returnedData = $image->convertFieldValueFromForm($data);

        self::assertInstanceOf(ImageValue::class, $returnedData);
    }

    public function testConvertFieldValueFromFormWhenDataIsNull(): void
    {
        $image = new Image();
        $returnedData = $image->convertFieldValueFromForm(null);

        self::assertNull($returnedData);
    }

    public function testBuildFieldCreateForm(): void
    {
        $formBuilder = $this->getMockBuilder(FormBuilder::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['add'])
            ->getMock();

        $formBuilder->expects(self::exactly(2))
            ->method('add');

        $fieldDefinition = new FieldDefinition(
            [
                'id' => 123,
                'identifier' => 'identifier',
                'isRequired' => true,
                'descriptions' => ['fre-FR' => 'fre-FR'],
                'names' => ['fre-FR' => 'fre-FR'],
            ]
        );

        $languageCode = 'eng-GB';

        $image = new Image();
        $image->buildFieldCreateForm($formBuilder, $fieldDefinition, $languageCode);
    }

    #[DataProvider('provideFileSizeLimitIsInMegabytesCases')]
    public function testFileSizeLimitIsInMegabytes(float|int|null $limit, ?int $expected): void
    {
        $options = [];
        $formBuilder = $this->getMockBuilder(FormBuilder::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['add'])
            ->getMock();

        $formBuilder->method('add')->willReturnCallback(
            static function (string $child, ?string $type = null, array $childOptions = []) use (&$options, $formBuilder): FormBuilder {
                $options[$child] = $childOptions;

                return $formBuilder;
            }
        );

        $fieldDefinition = new FieldDefinition(
            [
                'id' => 'id',
                'identifier' => 'identifier',
                'isRequired' => false,
                'descriptions' => ['fre-FR' => 'fre-FR'],
                'names' => ['fre-FR' => 'fre-FR'],
                'validatorConfiguration' => ['FileSizeValidator' => ['maxFileSize' => $limit]],
            ]
        );

        (new Image())->buildFieldCreateForm($formBuilder, $fieldDefinition, 'eng-GB');

        $limits = [];
        foreach ($options['identifier']['constraints'] ?? [] as $constraint) {
            if ($constraint instanceof File) {
                $limits[] = $constraint->maxSize;
            }
        }

        self::assertSame($expected === null ? [] : [$expected], $limits);
    }

    /**
     * @return iterable<string, array{float|int|null, int|null}>
     */
    public static function provideFileSizeLimitIsInMegabytesCases(): iterable
    {
        yield 'decimal number, as the core returns it' => [2.0, 2097152];

        yield 'half a megabyte' => [0.5, 524288];

        yield 'whole number' => [1, 1048576];

        yield 'no limit' => [null, null];
    }
}
