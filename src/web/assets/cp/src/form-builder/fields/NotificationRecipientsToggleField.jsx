import { useEngineField, FieldLayout } from '@verbb/plugin-kit-react/forms';
import { Lightswitch } from '@verbb/plugin-kit-react/components';
import { TO_MODE_ALWAYS } from '@form-builder/utils/notificationRecipients';

// Turns conditional recipients on and off. Notifications store this as `recipients`
// ('email' or 'conditions'), which the lightswitch maps to a boolean.
function NotificationRecipientsToggleField({ field, form }) {
    const { value, setValue, errors } = useEngineField(form, field.name);
    const { value: toMode, setValue: setToMode } = useEngineField(form, 'toMode');

    const checked = value === 'conditions';

    return (
        <FieldLayout
            name={field.name}
            label={field.label}
            instructions={field.instructions}
            warning={field.warning}
            errors={errors}
        >
            <Lightswitch
                checked={checked}
                onCheckedChange={(nextChecked) => {
                    setValue(nextChecked ? 'conditions' : 'email');

                    if (nextChecked && !toMode) {
                        setToMode(TO_MODE_ALWAYS);
                    }
                }}
                aria-label={field.label}
            />
        </FieldLayout>
    );
}

export { NotificationRecipientsToggleField };
