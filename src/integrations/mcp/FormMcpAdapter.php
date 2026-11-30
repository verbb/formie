<?php
namespace verbb\formie\integrations\mcp;

use verbb\formie\Formie;
use verbb\formie\elements\Form;
use verbb\formie\helpers\McpHelper;

use craft\base\ElementInterface;
use craft\elements\db\ElementQueryInterface;
use craft\elements\User;
use craft\mcp\ElementQueryCriteria;
use craft\mcp\elements\BaseElementAdapter;

use Mcp\Exception\ToolCallException;

/**
 * Exposes forms through Craft's `elements_*` MCP tools (Craft 5.12.1+), for reading only. Forms are built
 * and edited in the form builder.
 */
class FormMcpAdapter extends BaseElementAdapter
{
    // Static Methods
    // =========================================================================

    public static function handle(): string
    {
        return 'formie-forms';
    }

    public static function elementType(): string
    {
        return Form::class;
    }

    /**
     * Returns the attributes MCP shows for a form, wherever Craft serializes one. Craft's default is every
     * attribute, which includes the form's settings and integration configuration.
     */
    public static function data(Form $form, bool $public = false): array
    {
        $data = [
            'type' => Form::class,
            ...$form->toArray(['id', 'uid', 'title', 'handle']),
            'status' => $form->getStatus(),
        ];

        if ($public) {
            return $data;
        }

        return [
            ...$data,
            ...$form->toArray(['siteId', 'groupId', 'dateCreated', 'dateUpdated']),
            'formStatus' => $form->getFormStatusModel()?->handle,
            'groupHandle' => $form->getGroup()?->handle,
        ];
    }


    // Public Methods
    // =========================================================================

    public function listQuery(User $actor): ElementQueryInterface
    {
        $query = Form::find()->orderBy('elements.id');
        $formIds = Formie::$plugin->getPermissions()->getAccessibleFormIds($actor);

        // Page only the forms the user can view, so the next offset doesn't count the others.
        if ($formIds !== null) {
            $query->andWhere(['formie_forms.id' => $formIds]);
        }

        return $query;
    }

    public function canDelete(User $actor, ElementInterface $element): bool
    {
        return false;
    }

    public function serialize(ElementInterface $element, ?array $fields = null, bool $summary = false): array
    {
        /* @var Form $element */
        $data = self::data($element);

        if (!$summary) {
            $data['formFields'] = McpHelper::describeFields($element->getFields());
        }

        return $this->elementSerializer->serialize($element, data: $data, fields: $fields);
    }

    public function fieldSchemaElement(?ElementInterface $element, array $context, User $actor): ElementInterface
    {
        throw $this->_readOnly();
    }

    public function update(ElementInterface $element, array $attributes, array $fields, User $actor): array
    {
        throw $this->_readOnly();
    }

    public function prepareValidation(ElementInterface $element, array $attributes, array $fields, User $actor): void
    {
        throw $this->_readOnly();
    }


    // Protected Methods
    // =========================================================================

    protected function criteriaProperties(): array
    {
        return [
            'handle' => [...ElementQueryCriteria::StringOrStringsSchema, 'description' => 'Form handle or handles.'],
            'groupId' => [...ElementQueryCriteria::IntegerOrIntegersSchema, 'description' => 'Form group ID or IDs.'],
        ];
    }

    protected function updateAttributesSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [],
            'additionalProperties' => false,
        ];
    }

    protected function notes(): array
    {
        return [
            'Forms are read-only here. Build and edit them in the Formie form builder.',
            'formFields lists the field handles a form’s submissions use. Read submissions with the formie-submissions type.',
            'formie_forms_list lists every form you can work with, including forms whose submissions you can view without viewing the form itself.',
        ];
    }

    protected function findQuery(): ElementQueryInterface
    {
        return Form::find()->status(null);
    }


    // Private Methods
    // =========================================================================

    private function _readOnly(): ToolCallException
    {
        return new ToolCallException('Forms are read-only over MCP. Edit them in the Formie form builder.');
    }
}
