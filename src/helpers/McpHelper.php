<?php
namespace verbb\formie\helpers;

use verbb\formie\Formie;
use verbb\formie\base\Field;
use verbb\formie\base\ParentFieldInterface;
use verbb\formie\elements\Form;

use Craft;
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
