<?php
namespace verbb\formie\helpers;

use verbb\formie\Formie;
use verbb\formie\base\Field;
use verbb\formie\base\ParentFieldInterface;
use verbb\formie\elements\Form;
use verbb\formie\elements\SentNotification;
use verbb\formie\elements\Submission;
use verbb\formie\integrations\mcp\FormMcpAdapter;
use verbb\formie\integrations\mcp\SubmissionMcpAdapter;

use Craft;
use craft\base\ElementInterface;
use craft\elements\User;

/**
 * Shared checks for Formie's support of Craft's MCP server (Craft 5.12.1+).
 */
class McpHelper
{
    // Static Methods
    // =========================================================================

    /**
     * Whether Craft's MCP server is handling the current request, over HTTP or the `mcp/serve` command.
     */
    public static function isMcpRequest(): bool
    {
        return Craft::$app->controller?->getUniqueId() === 'mcp';
    }

    /**
     * Replaces Craft's MCP serialization of a Formie element, which is every attribute it has, with the shape
     * Formie's adapters return. This covers Craft's own `search_query` and nested elements as well as the
     * `elements_*` tools, and keeps only the custom field values Craft or the adapter already added.
     */
    public static function serializedData(ElementInterface $element, array $serializedData, bool $public): ?array
    {
        if ($element instanceof Submission) {
            $handles = $public ? [] : SubmissionMcpAdapter::fieldHandles($element);

            return [...SubmissionMcpAdapter::data($element, $public), ...array_intersect_key($serializedData, array_flip($handles))];
        }

        if ($element instanceof Form) {
            // Form templates can give forms Craft custom fields, which Craft has already filtered for the reader.
            $handles = array_map(static fn($field) => $field->handle, $element->getFieldLayout()?->getCustomFields() ?? []);

            if (!$public) {
                $handles[] = 'formFields';
            }

            return [...FormMcpAdapter::data($element, $public), ...array_intersect_key($serializedData, array_flip($handles))];
        }

        if ($element instanceof SentNotification) {
            return self::sentNotificationData($element, $public);
        }

        return null;
    }

    /**
     * Returns the attributes MCP shows for a sent notification. Its delivery info (the submitter's IP address and
     * user agent, and the mail server's host and username) and the duplicate HTML body are left out.
     */
    public static function sentNotificationData(SentNotification $notification, bool $public = false): array
    {
        if ($public) {
            return ['type' => SentNotification::class, 'id' => $notification->id];
        }

        return [
            'type' => SentNotification::class,
            ...$notification->toArray([
                'id', 'uid', 'title', 'formId', 'submissionId', 'notificationId', 'subject', 'to', 'cc', 'bcc', 'replyTo',
                'replyToName', 'from', 'fromName', 'sender', 'body', 'success', 'message', 'dateCreated',
            ]),
        ];
    }

    /**
     * Returns the IDs of the sites the user can edit, or null when every site is allowed. Craft only lets users
     * view localized elements, such as submissions, on those sites.
     */
    public static function getEditableSiteIds(User $user): ?array
    {
        $sites = Craft::$app->getSites();

        if ($user->admin || !Craft::$app->getIsMultiSite()) {
            return null;
        }

        $siteIds = [];

        foreach ($sites->getAllSites(true) as $site) {
            if ($user->can("editSite:{$site->uid}")) {
                $siteIds[] = $site->id;
            }
        }

        return $siteIds;
    }

    /**
     * Returns the forms the user can view, or whose submissions they can view, with what they can do to
     * those submissions. Forms are loaded without index scoping, since submission access doesn't need form access.
     */
    public static function getFormAccess(User $user): array
    {
        $permissions = Formie::$plugin->getPermissions();
        $access = [];

        foreach (Form::find()->withoutCpIndexScope()->status(null)->all() as $form) {
            $row = [
                'canViewForm' => $permissions->canViewForm($user, $form),
                'canViewSubmissions' => $permissions->canViewSubmissions($user, $form),
                'canSaveSubmissions' => $permissions->canSaveSubmissions($user, $form),
                'canDeleteSubmissions' => $permissions->canDeleteSubmissions($user, $form),
            ];

            if ($row['canViewForm'] || $row['canViewSubmissions']) {
                $access[$form->id] = ['form' => $form, ...$row];
            }
        }

        return $access;
    }

    /**
     * Describes a form's fields, including those inside Group and Repeater fields.
     */
    public static function describeFields(array $fields): array
    {
        $described = [];

        foreach ($fields as $field) {
            if (!$field instanceof Field || $field->getIsCosmetic()) {
                continue;
            }

            $row = [
                'handle' => $field->handle,
                'label' => $field->label,
                'type' => $field::class,
                'required' => $field->required,
            ];

            if ($field instanceof ParentFieldInterface) {
                $row['fields'] = self::describeFields($field->getFields());
            }

            $described[] = $row;
        }

        return $described;
    }
}
