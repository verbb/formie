<?php
namespace verbb\formie\models;

use verbb\formie\helpers\ArrayHelper;

use InvalidArgumentException;

/** Versioned, non-executable builder metadata. Expired data is display-only until refreshed. */
final class IntegrationConfig
{
    // Static Methods
    // =========================================================================

    public static function encode(mixed $value, int $depth = 0): mixed
    {
        $changed = false;

        return self::_encode($value, $depth, $changed);
    }

    public static function decode(mixed $value, int $depth = 0): mixed
    {
        $changed = false;

        return self::_decode($value, $depth, $changed);
    }

    public static function fromStorage(array $value, string $invalidationKey): self
    {
        if (($value['version'] ?? null) !== self::VERSION || ($value['invalidationKey'] ?? '') !== $invalidationKey) {
            return new self([], $invalidationKey, 0);
        }

        return new self((array)($value['data'] ?? []), $invalidationKey, (int)($value['fetchedAt'] ?? 0));
    }

    // Copy only the arrays that change, so unchanged nested data such as option lists shares memory with the input.
    // A large portal caches thousands of fields, and copying all of them at each step runs out of memory.
    private static function _encode(mixed $value, int $depth, bool &$changed): mixed
    {
        if ($depth > 16) {
            throw new InvalidArgumentException('Integration metadata is too deeply nested.');
        }

        if ($value instanceof IntegrationField || $value instanceof IntegrationCollection) {
            $kind = $value instanceof IntegrationField ? 'field' : 'collection';
            $changed = true;
            $attributesChanged = false;

            return ['_kind' => $kind, 'attributes' => self::_encode(get_object_vars($value), $depth + 1, $attributesChanged)];
        }

        if (is_array($value)) {
            $result = $value;

            foreach ($value as $key => $item) {
                if (preg_match('/^(?:class|__class|as .+|on .+|password|clientSecret|apiKey|accessToken|refreshToken|authorization|cookie)$/i', (string)$key)) {
                    unset($result[$key]);
                    $changed = true;

                    continue;
                }

                $itemChanged = false;
                $encoded = self::_encode($item, $depth + 1, $itemChanged);

                if ($itemChanged) {
                    $result[$key] = $encoded;
                    $changed = true;
                }
            }

            return $result;
        }

        if (is_object($value) || is_resource($value)) {
            throw new InvalidArgumentException('Integration metadata must contain only data.');
        }

        return $value;
    }

    private static function _decode(mixed $value, int $depth, bool &$changed): mixed
    {
        if ($depth > 16) {
            $changed = true;

            return null;
        }

        if (!is_array($value)) {
            return $value;
        }

        // Stable cached metadata used class names. Decode only these exact inert
        // models; never invoke a constructor selected by persisted data.
        $kind = $value['_kind'] ?? match ($value['class'] ?? null) {
            IntegrationField::class => 'field',
            IntegrationCollection::class => 'collection',
            default => null,
        };

        if (array_key_exists('class', $value) && $kind === null) {
            throw new InvalidArgumentException('Unsupported legacy integration metadata. Refresh this connection.');
        }

        if ($kind !== null) {
            $model = match ($kind) {
                'field' => new IntegrationField(),
                'collection' => new IntegrationCollection(),
                default => throw new InvalidArgumentException('Unsupported integration metadata kind.'),
            };
            $attributes = $value['attributes'] ?? $value;
            $changed = true;

            foreach (array_keys(get_object_vars($model)) as $property) {
                if (array_key_exists($property, $attributes)) {
                    $propertyChanged = false;
                    $model->$property = self::_decode($attributes[$property], $depth + 1, $propertyChanged);
                }
            }

            return $model;
        }

        $result = $value;

        foreach ($value as $key => $item) {
            $itemChanged = false;
            $decoded = self::_decode($item, $depth + 1, $itemChanged);

            if ($itemChanged) {
                $result[$key] = $decoded;
                $changed = true;
            }
        }

        return $result;
    }


    // Constants
    // =========================================================================

    public const VERSION = 1;
    public const FRESH_SECONDS = 86400;
    // Providers can cache an entire portal's forms and field options in one config.
    public const MAX_BYTES = 16777216;


    // Properties
    // =========================================================================

    public readonly array $data;
    public readonly string $invalidationKey;
    public readonly int $fetchedAt;


    // Public Methods
    // =========================================================================

    public function __construct(array $data = [], string $invalidationKey = '', int $fetchedAt = 0)
    {
        // Round-trip through the storage codec to validate metadata structure and restore known value objects.
        // Field values remain literal; diagnostic redaction must not alter operational metadata.
        $encoded = self::encode($data);

        if (strlen(json_encode($encoded, JSON_THROW_ON_ERROR)) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Integration metadata exceeds the storage limit.');
        }

        $this->data = self::decode($encoded);
        $this->invalidationKey = $invalidationKey;
        $this->fetchedAt = $fetchedAt;
    }

    public function all(): array
    {
        return $this->data;
    }

    public function get(string $key, mixed $default = []): mixed
    {
        return ArrayHelper::getValue($this->data, $key) ?? $default;
    }

    public function isStale(?int $now = null): bool
    {
        return $this->fetchedAt <= 0 || ($now ?? time()) - $this->fetchedAt >= self::FRESH_SECONDS;
    }

    public function toStorage(): array
    {
        return ['version' => self::VERSION, 'fetchedAt' => $this->fetchedAt, 'invalidationKey' => $this->invalidationKey, 'data' => self::encode($this->data)];
    }
}
