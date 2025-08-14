<?php

namespace App\Serializer;

use App\Entity\Product;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class ProductPriceDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    public function supportsDenormalization($data, $type, $format = null, array $context = []): bool
    {
        return Product::class === $type
            && is_array($data)
            && isset($data['price'])
            && (is_int($data['price']) || is_float($data['price']));
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Product::class => true];
    }

    public function denormalize($data, $type, $format = null, array $context = [])
    {
        $data['price'] = (string) $data['price'];

        return $this->denormalizer->denormalize($data, $type, $format, $context);
    }
}
