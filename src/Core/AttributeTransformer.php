<?php

declare(strict_types=1);

namespace KaririCode\Transformer\Core;

use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Transformer\Attribute\Transform;
use KaririCode\Transformer\Core\Result\TransformedObject;

// ── Core: AttributeTransformer ───────────────────────────────────────
// Transforms an object by the #[Transform] attributes on its properties.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads an object's #[Transform] attributes through a kariricode/contract
 * PropertyInspector, transforms the property values with the engine, and
 * writes the changed values to a copy through a PropertyChangeApplier,
 * so readonly DTOs work (kariricode/property-inspector 3 implements
 * both). The object passed in is never modified.
 *
 * Preconditions: the inspector decides what an unreadable property means;
 * kariricode/property-inspector's ReflectionPropertyInspector throws for
 * an uninitialized one.
 *
 * Thread-safety: immutable; one AttributeRules per call.
 *
 * Side effects: none beyond the inspector's reads, the applier's copy and
 * the engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Contract\Inspection\PropertyAttributeHandler;
 * use KaririCode\Contract\Inspection\PropertyChangeApplier;
 * use KaririCode\Contract\Inspection\PropertyInspector;
 * use KaririCode\Transformer\Attribute\Transform;
 * use KaririCode\Transformer\Core\AttributeTransformer;
 * use KaririCode\Transformer\Core\TransformerEngine;
 *
 * $signUp = new class {
 *     #[Transform('cpf_to_digits')]
 *     public string $cpf = '123.456.789-09';
 * };
 *
 * // kariricode/property-inspector ships both ports; these two are the shortest ones that work
 * $inspector = new class implements PropertyInspector {
 *     public function inspect(
 *         object $object,
 *         string $attributeClass,
 *         PropertyAttributeHandler $handler,
 *     ): void {
 *         foreach (new ReflectionObject($object)->getProperties() as $property) {
 *             foreach ($property->getAttributes($attributeClass) as $attribute) {
 *                 $handler->handleAttribute(
 *                     $property->getName(),
 *                     $attribute->newInstance(),
 *                     $property->getValue($object),
 *                 );
 *             }
 *         }
 *     }
 * };
 * $applier = new class implements PropertyChangeApplier {
 *     public function applyChanges(object $object, array $changes): object
 *     {
 *         $copy = clone $object;
 *         foreach ($changes as $property => $value) {
 *             $copy->{$property} = $value;
 *         }
 *
 *         return $copy;
 *     }
 * };
 *
 * $transformer = new AttributeTransformer(new TransformerEngine(), $inspector, $applier);
 * $converted = $transformer->transform($signUp)->object;
 *
 * assert($converted->cpf === '12345678909');
 * assert($signUp->cpf === '123.456.789-09');
 * ```
 *
 * References: kariricode/property-inspector ADR-006, ADR-008 and ADR-009; ADR-003.
 *
 * @api
 */
final readonly class AttributeTransformer
{
    public function __construct(
        private TransformerEngine $engine,
        private PropertyInspector $inspector,
        private PropertyChangeApplier $applier,
    ) {}

    public function transform(object $object): TransformedObject
    {
        $rules = new AttributeRules();
        $this->inspector->inspect(object: $object, attributeClass: Transform::class, handler: $rules);
        $values = $rules->values();
        $result = $this->engine->transform($values, $rules->fieldRules());
        $changes = [];

        /** @var mixed $original Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($values as $property => $original) {
            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $result->get($property);

            if ($value !== $original) {
                $changes += [$property => $value];
            }
        }

        return new TransformedObject(object: $changes === [] ? $object : $this->applier->applyChanges($object, $changes), result: $result);
    }
}
