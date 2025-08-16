<?php

namespace App\Serializer;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
        private readonly EntityManagerInterface $em,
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
                        if (is_array($value)) {
                            $value = $this->processCollection($value, $builtinType->getCollectionValueTypes()[0] ?? null);
                        }
                    } elseif ($targetClass = $builtinType->getClassName()) {
                        if (is_scalar($value) && $this->resourceClassResolver->isResourceClass($targetClass)) {
                            // Load entity from DB
                            $entity = $this->resolveEntity($targetClass, $value);
                            $value = $this->iriConverter->getIriFromResource($entity);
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
                $entity = $this->resolveEntity($targetClass, $item);

                return $this->iriConverter->getIriFromResource($entity);
            }

            return $item;
        }, $collection);
    }

    /**
     * @throws \ReflectionException
     */
    private function resolveEntity(string $class, mixed $id): object
    {
        $entity = $this->em->getRepository($class)->find($id);

        if (!$entity) {
            $shortName = (new \ReflectionClass($class))->getShortName();
            throw new NotFoundHttpException(sprintf('%s with id %s does not exist.', $shortName, $id));
        }

        return $entity;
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
