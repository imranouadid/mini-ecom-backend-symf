<?php

// src/Serializer/PlainIdentifierDenormalizer.php

namespace App\Serializer;

use ApiPlatform\Metadata\IriConverterInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareDenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;

class PlainIdentifierDenormalizer implements ContextAwareDenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    public function __construct(
        private readonly IriConverterInterface $iriConverter,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function supportsDenormalization($data, $type, $format = null, array $context = []): bool
    {
        return is_array($data)
            && class_exists($type)
            && \in_array($format, ['json', 'jsonld'], true)
            && !isset($context[__CLASS__]);
    }

    public function denormalize($data, $class, $format = null, array $context = [])
    {
        $metadata = $this->em->getClassMetadata($class);

        foreach ($metadata->getAssociationMappings() as $field => $mapping) {
            if (!isset($data[$field])) {
                continue;
            }

            $value = $data[$field];

            // 1️⃣ Single ID -> IRI
            if (is_int($value) || is_string($value)) {
                $data[$field] = $this->iriConverter->getIriFromResource(
                    resource: $mapping['targetEntity'],
                    context: ['uri_variables' => ['id' => $value]]
                );
            }

            // 2️⃣ Nested object or collection
            if (is_array($value)) {
                if ($mapping['type'] & \Doctrine\ORM\Mapping\ClassMetadata::TO_MANY) {
                    // Collection of nested objects
                    foreach ($value as $k => $item) {
                        if (is_array($item)) {
                            $value[$k] = $this->denormalizer->denormalize(
                                $item,
                                $mapping['targetEntity'],
                                $format,
                                $context + [__CLASS__ => true]
                            );
                        }
                    }
                } else {
                    // Single nested object
                    $value = $this->denormalizer->denormalize(
                        $value,
                        $mapping['targetEntity'],
                        $format,
                        $context + [__CLASS__ => true]
                    );
                }
                $data[$field] = $value;
            }
        }

        $context[__CLASS__] = true;

        return $this->denormalizer->denormalize($data, $class, $format, $context);
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['*' => true];
    }
}
