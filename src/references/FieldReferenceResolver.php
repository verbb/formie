<?php
namespace verbb\formie\references;

use verbb\formie\base\ElementField;
use verbb\formie\base\FieldInterface;
use verbb\formie\base\ParentFieldInterface;
use verbb\formie\base\RepeatableParentFieldInterface;
use verbb\formie\fields\Address;
use verbb\formie\fields\Group;
use verbb\formie\fields\Payment;
use verbb\formie\fields\Phone;
use verbb\formie\fields\Repeater;
use verbb\formie\fields\Table;
use verbb\formie\fields\definitions\FieldReferenceValue;
use verbb\formie\fields\definitions\FieldValueType;
use verbb\formie\helpers\ElementReferenceHelper;
use verbb\formie\helpers\RepeaterReferenceHelper;
use verbb\formie\helpers\Variables;
use verbb\formie\models\Notification;
use verbb\formie\models\ReferenceExpression;

use craft\helpers\Html;

/** Resolves form-local identity and selectors through the owning fields. */
final class FieldReferenceResolver
{
    // Public Methods
    // =========================================================================

    public function resolve(ReferenceExpression $expression, ReferenceContext $context): ResolvedReference
    {
        if (!$context->form || !$context->submission) {
            throw new ReferenceException(ReferenceDiagnostic::MissingField);
        }

        $entry = $this->findField($expression->identifier, $context);

        if (!$entry) {
            throw new ReferenceException(ReferenceDiagnostic::MissingField);
        }

        $field = $entry['field'];
        $selector = $expression->selector;
        $params = $expression->transformerParams;

        // Formie 3 wrote a whole Repeater, Table or Payment as its block in HTML content. None has a single readable value.
        if ($selector === '' && !$params && $context->outputContext === ReferenceOutputContext::Html && ($field instanceof Repeater || $field instanceof Table || $field instanceof Payment) && !$this->_hasRowMarker($entry)) {
            $html = $field->getReferenceBlockHtml($context->submission, $context->notification ?? new Notification(), $context->submission->getFieldValue($entry['path']));

            return new ResolvedReference($expression, (string)$html, new ReferenceDefinition('field:' . $field->reference, $field->label, 'fields', FieldValueType::string(), shape: ReferenceShape::Block, allowTransforms: false), field: $field, fieldProjection: 'summary');
        }

        $projection = $selector === '' && !isset($params['scope']) ? 'value' : 'none';
        // A Table column can have the handle `summary`, but a column always has a row scope.
        $isSummary = $selector === 'summary' && ($field instanceof Group || $field instanceof Repeater || ($field instanceof Table && !$params));
        $referenceValue = $this->_referenceValue($field, $selector, $isSummary);

        // A Table only offers its columns, but integration mappings saved before them send the whole table.
        if (!$referenceValue && $selector === '' && !isset($params['scope']) && $field instanceof Table && $context->usage === ReferenceUsage::Integration) {
            $referenceValue = FieldReferenceValue::primary(types: [ReferenceType::List], allowTransforms: false);
        }

        if (!$referenceValue || !$referenceValue->appliesTo($field)) {
            throw new ReferenceException($selector === '' ? ReferenceDiagnostic::InvalidType : ReferenceDiagnostic::InvalidSelector);
        }

        $definition = new ReferenceDefinition(
            'field:' . $field->reference,
            $field->label,
            'fields',
            $isSummary ? FieldValueType::string() : $field->valueType(),
            browser: $referenceValue->supportsBrowser,
            types: $referenceValue->types,
            shape: $referenceValue->shape,
            allowTransforms: $referenceValue->allowTransforms,
        );
        $definition->assertAvailable($context);

        if ($isSummary) {
            // A formatted container is the complete field, independently of existing child/row selectors.
            if ($params || $this->_hasRowMarker($entry)) {
                throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
            }

            return new ResolvedReference($expression, $this->_summary($field, $entry['path'], $context), $definition, field: $field, fieldProjection: 'summary');
        }

        if ($this->_hasRowMarker($entry) && isset($params['scope'])) {
            [$value, $projection] = $this->_nestedCollection($entry, $selector, $params, $context);
        } else {
            $path = $this->_scopedPath($entry['path'], $context);
            $value = $context->submission->getFieldValue($path);
        }

        if (!$this->_hasRowMarker($entry) && !$field instanceof RepeatableParentFieldInterface && !$field instanceof Table && (isset($params['scope']) || isset($params['rows']) || (isset($params['index']) && !$field instanceof ElementField))) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        if (!$this->_hasRowMarker($entry) && ($field instanceof RepeatableParentFieldInterface || $field instanceof Table)) {
            if ($selector !== '' || isset($params['scope'])) {
                // The form builder used to save a column of a Table inside a Group without a row, where it saves the first row for others.
                if ($field instanceof Table && count($entry['parts']) > 1 && !array_intersect_key($params, array_flip(['scope', 'index', 'rows']))) {
                    $params['scope'] = 'first';
                }

                $rowCount = is_array($value) ? count($value) : 0;
                $value = $this->_collection($field, $value, $selector, $params, $context);

                if ($field instanceof RepeatableParentFieldInterface) {
                    [$childPath] = RepeaterReferenceHelper::parseSelectorAndScope($selector, $params);

                    if ($childPath !== '') {
                        $field = $this->findField($entry['path'] . '.' . $childPath, $context)['field'] ?? $field;
                        $scope = $params['scope'] ?? '';
                        $projection = $scope === 'all' || ($scope === 'rows' && count(RepeaterReferenceHelper::parseRowsExpression($params['rows'] ?? '', $rowCount)) !== 1) ? 'collection' : ($scope === 'count' ? 'none' : 'value');
                    }
                }
            }
        } elseif (!$this->_hasRowMarker($entry) && $selector !== '') {
            $value = $this->_select($field, $value, $selector, $params, $context);
        }

        return new ResolvedReference($expression, $value, $definition, field: $field, fieldProjection: $projection);
    }

    public function findField(string $identifier, ReferenceContext $context): ?array
    {
        $entries = [];
        $this->_index($context->form?->getFields() ?? [], [], $entries);

        // Exact persisted identity always wins; readable selectors are form-local and unambiguous.
        foreach (['reference', 'uid', 'path', 'handle'] as $key) {
            $matches = array_values(array_filter($entries, static fn(array $entry): bool => $entry[$key] === $identifier));

            if (count($matches) > 1) {
                throw new ReferenceException(ReferenceDiagnostic::AmbiguousField);
            }

            if ($matches) {
                return $matches[0];
            }
        }

        return null;
    }


    // Private Methods
    // =========================================================================

    private function _index(array $fields, array $path, array &$entries): void
    {
        foreach ($fields as $field) {
            $parts = [...$path, $field->handle];
            $entries[] = ['field' => $field, 'reference' => (string)$field->reference, 'uid' => (string)$field->uid, 'handle' => $field->handle, 'path' => implode('.', array_filter($parts, 'is_string')), 'parts' => $parts];

            if ($field instanceof ParentFieldInterface) {
                // Row markers carry the persisted parent reference, never an inferred row number.
                $this->_index($field->getFields(), $field instanceof RepeatableParentFieldInterface ? [...$parts, ['row' => (string)$field->reference]] : $parts, $entries);
            }
        }
    }

    private function _summary(FieldInterface $field, string $path, ReferenceContext $context): string
    {
        $notification = $context->notification ?? new Notification();
        $html = Variables::getFieldSummary($context->submission, $notification, $field);

        if (!$field instanceof Table || $context->usage !== ReferenceUsage::Integration || trim($html) === '') {
            return $html;
        }

        if ($context->summaryOutputContext === ReferenceOutputContext::PlainText) {
            $rows = $field->getRowSummaryHtml($field->getValueForReferenceBlock($context->submission->getFieldValue($path), $notification, $context->submission));

            // Without rows, the summary is the same placeholder other fields use.
            return $rows === '' ? $html : Html::tag('p', Html::tag('strong', Html::encode($field->label))) . $rows;
        }

        // The template's indentation repeats for every cell, which counts towards a provider's length limit.
        return trim(preg_replace('/\s+/', ' ', $html));
    }

    private function _referenceValue(FieldInterface $field, string $selector, bool $isSummary = false): ?object
    {
        foreach ($field->referenceValues() as $value) {
            // A Table column can share the formatted summary's selector, but only the summary is a block.
            if ($field instanceof Table && ($value->shape === ReferenceShape::Block) !== $isSummary) {
                continue;
            }

            if ($value->matchesSelector($selector)) {
                return $value;
            }
        }

        return null;
    }

    private function _hasRowMarker(array $entry): bool
    {
        foreach ($entry['parts'] as $part) {
            if (is_array($part)) {
                return true;
            }
        }

        return false;
    }

    private function _nestedCollection(array $entry, string $selector, array $params, ReferenceContext $context): array
    {
        $markerIndex = null;

        foreach ($entry['parts'] as $index => $part) {
            if (is_array($part)) {
                $markerIndex = $index;

                break;
            }
        }

        if ($markerIndex === null) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        $marker = $entry['parts'][$markerIndex];
        $parent = $this->findField($marker['row'], $context)['field'] ?? null;

        if (!$parent instanceof RepeatableParentFieldInterface) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        $parentPath = implode('.', array_slice($entry['parts'], 0, $markerIndex));
        $childPath = implode('.', array_filter(array_slice($entry['parts'], $markerIndex + 1), 'is_string'));
        $rows = $context->submission->getFieldValue($parentPath);
        $value = $this->_collection($parent, $rows, $childPath, $params, $context);
        $scope = $params['scope'] ?? '';
        $collection = $scope === 'all' || ($scope === 'rows' && is_array($value) && array_is_list($value));

        if ($selector !== '') {
            $field = $entry['field'];
            $value = $collection
                ? array_map(fn(mixed $item): mixed => $this->_select($field, $item, $selector, $params, $context), $value)
                : $this->_select($field, $value, $selector, $params, $context);
        }

        return [$value, $scope === 'count' ? 'none' : ($collection ? 'collection' : 'value')];
    }

    private function _select(FieldInterface $field, mixed $value, string $selector, array $params, ReferenceContext $context): mixed
    {
        if ($field instanceof ElementField) {
            return ElementReferenceHelper::resolveFromValue($field, $value, $selector, $params);
        }

        if ($field instanceof Phone) {
            return $field->resolveNormalizedValuePath($value, $selector);
        }

        if ($field instanceof Address && in_array($selector, ['country.label', 'country.value'], true)) {
            return $field->resolveCountryPath($value, $selector);
        }

        return $context->submission->getContentManager()->resolvePathValue($value, str_replace(':', '.', $selector));
    }

    private function _scopedPath(string $path, ReferenceContext $context): string
    {
        $entries = [];
        $this->_index($context->form->getFields(), [], $entries);

        foreach ($entries as $entry) {
            if ($entry['path'] !== $path) {
                continue;
            }

            $parts = [];

            foreach ($entry['parts'] as $part) {
                if (is_array($part)) {
                    $row = $context->rows[$part['row']] ?? null;

                    if (!is_int($row) || $row < 0) {
                        throw new ReferenceException(ReferenceDiagnostic::MissingRowScope);
                    }

                    $parentRows = $context->submission->getFieldValue(implode('.', $parts));

                    if (!is_array($parentRows) || !array_key_exists($row, $parentRows)) {
                        throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
                    }

                    $parts[] = $row;
                } else {
                    $parts[] = $part;
                }
            }

            return implode('.', $parts);
        }

        return $path;
    }

    private function _collection(FieldInterface $field, mixed $rows, string $selector, array $params, ReferenceContext $context): mixed
    {
        if (isset($params['index']) && !preg_match('/^\d+$/D', (string)$params['index'])) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        if (isset($params['scope']) && !in_array($params['scope'], ['first', 'last', 'index', 'all', 'count', 'rows', 'current'], true)) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        if (($params['scope'] ?? '') === 'rows' && !preg_match('/^(?:even|odd|every:[1-9]\d*|[1-9]\d*(?:\s*-\s*[1-9]\d*)?(?:\s*,\s*[1-9]\d*(?:\s*-\s*[1-9]\d*)?)*)$/D', (string)($params['rows'] ?? ''))) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        [$path, $scope, $index] = RepeaterReferenceHelper::parseSelectorAndScope($selector, $params);

        if (($params['scope'] ?? '') === 'current') {
            $scope = 'index';
            $index = $context->rows[(string)$field->reference] ?? null;
        }

        if ($scope === null) {
            throw new ReferenceException(ReferenceDiagnostic::MissingRowScope);
        }

        $rows = is_array($rows) ? array_values($rows) : [];

        if ($scope === 'count') {
            return count($rows);
        }

        if ($scope === 'index' && (!is_int($index) || $index < 0 || !array_key_exists($index, $rows))) {
            throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope);
        }

        if ($path !== '') {
            if ($field instanceof Table) {
                $columns = array_filter($field->columns, static fn(array $column, $key): bool => (string)$key === $path || ($column['handle'] ?? '') === $path, ARRAY_FILTER_USE_BOTH);

                if (count($columns) !== 1) {
                    throw new ReferenceException(ReferenceDiagnostic::InvalidSelector);
                }

                $path = (string)array_key_first($columns);
            } else {
                $children = [];
                $this->_index($field->getFields(), [], $children);
                $matches = array_filter($children, static fn(array $entry): bool => $entry['path'] === $path);

                if (!$matches) {
                    throw new ReferenceException(ReferenceDiagnostic::InvalidSelector);
                }
            }
        }

        $values = array_map(function($row) use ($path, $context) {
            return $path === '' ? $row : $context->submission->getContentManager()->resolvePathValue($row, $path);
        }, $rows);

        return match ($scope) {
            'first' => $values[0] ?? null,
            'last' => $values ? $values[array_key_last($values)] : null,
            'index' => $values[$index],
            'all' => $values,
            'rows' => $this->_selectedRows($values, (string)($params['rows'] ?? '')),
            default => throw new ReferenceException(ReferenceDiagnostic::InvalidRowScope),
        };
    }

    private function _selectedRows(array $values, string $selection): mixed
    {
        $indices = RepeaterReferenceHelper::parseRowsExpression($selection, count($values));
        $selected = array_map(static fn(int $index) => $values[$index], $indices);

        return count($selected) === 1 ? $selected[0] : $selected;
    }
}
