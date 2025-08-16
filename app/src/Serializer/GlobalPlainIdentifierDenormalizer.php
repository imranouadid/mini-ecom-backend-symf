<?php

namespace App\Serializer;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use Symfony\Component\PropertyInfo\Type;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class GlobalPlainIdentifierDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    private const ALREADY_CALLED = 'GLOBAL_PLAIN_IDENTIFIER_DENORMALIZER_ALREADY_CALLED';

    public function __construct(
        private readonly IriConverterInterface $iriConverter,
        private readonly PropertyMetadataFactoryInterface $propertyMetadataFactory,
        private readonly ResourceClassResolverInterface $resourceClassResolver,
    ) {
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $context[self::ALREADY_CALLED] = true;

        $data = $this->processData($data, $type);

        return $this->denormalizer->denormalize($data, $type, $format, $context);
    }

    private function processData(array $data, string $type): array
    {
        foreach ($data as $property => &$value) {
            if (null === $value || is_object($value)) {
                continue;
            }

            try {
                $propertyMetadata = $this->propertyMetadataFactory->create($type, $property);
                $builtinTypes = $propertyMetadata->getBuiltinTypes() ?? [];

                foreach ($builtinTypes as $builtinType) {
                    if ($builtinType->isCollection()) {
                        // Handle array of relations (ToMany)
                        if (is_array($value)) {
                            $value = $this->processCollection($value, $builtinType->getCollectionValueTypes()[0] ?? null);
                        }
                    } elseif ($targetClass = $builtinType->getClassName()) {
                        // Handle single relation (ToOne)
                        if (is_scalar($value) && $this->resourceClassResolver->isResourceClass($targetClass)) {
                            $value = $this->iriConverter->getIriFromResource(
                                resource: $targetClass,
                                context: ['uri_variables' => ['id' => $value]]
                            );
                        }
                    }
                }
            } catch (\InvalidArgumentException) {
                continue;
            }
        }

        return $data;
    }

    private function processCollection(array $collection, ?Type $type): array
    {
        if (!$type || !$targetClass = $type->getClassName()) {
            return $collection;
        }

        return array_map(function ($item) use ($targetClass) {
            if (is_array($item)) {
                return $this->processData($item, $targetClass);
            }

            if (is_scalar($item) && $this->resourceClassResolver->isResourceClass($targetClass)) {
                return $this->iriConverter->getIriFromResource(
                    resource: $targetClass,
                    context: ['uri_variables' => ['id' => $item]]
                );
            }

            return $item;
        }, $collection);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return !isset($context[self::ALREADY_CALLED])
            && in_array($format, ['json', 'jsonld'], true)
            && is_array($data);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            'object' => true,
            '*' => false,
        ];
    }
}
