import { useEffect, useState } from 'react';

import useAppStore from '@form-builder/hooks/useAppStore';
import { Button, Icon } from '@verbb/plugin-kit-react/components';
import { cn } from '@verbb/plugin-kit-react/utils';
import { copyToClipboardWithMeta } from '@utils/copyToClipboard';

// Section and Summary fields have no Handle setting, so their generated handle isn't shown.
const shouldShowFieldHandle = (handle, fieldType, showFieldHandles) => {
    return Boolean(showFieldHandles && handle && fieldType?.hasHandle !== false);
};

const FieldBuilderHandle = ({ handle, fieldType, className, isAnyDragActive = false }) => {
    const showFieldHandles = useAppStore((state) => { return state.showFieldHandles; });
    const [hasCopied, setHasCopied] = useState(false);

    useEffect(() => {
        if (!hasCopied) {
            return undefined;
        }

        const timeoutId = window.setTimeout(() => {
            setHasCopied(false);
        }, 2000);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [hasCopied]);

    if (!shouldShowFieldHandle(handle, fieldType, showFieldHandles)) {
        return null;
    }

    return (
        <Button
            type="button"
            variant="outline"
            size="none"
            className={cn(
                'form-builder-field-handle',
                'absolute right-0 top-1/2 z-10 -translate-y-1/2',
                'text-[10px] font-mono',
                'pointer-events-auto transition-opacity',
                !isAnyDragActive && 'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100',
                isAnyDragActive && 'opacity-0',
                hasCopied && !isAnyDragActive && 'opacity-100',
                className,
            )}
            title={Craft.t('app', 'Copy to clipboard')}
            onMouseDown={(event) => {
                event.stopPropagation();
            }}
            onClick={(event) => {
                event.stopPropagation();
                event.preventDefault();

                copyToClipboardWithMeta(handle);
                setHasCopied(true);
            }}
        >
            {/* Long handles, such as `sectionHandle` plus a hash on upgraded forms, are cut short; the full handle is copied and shown on hover. */}
            <span className="block max-w-[32ch] truncate" title={handle} aria-hidden="true">{handle}</span>
            <span className="sr-only">{Craft.t('app', 'Copy to clipboard')}</span>
            <Icon slot="end" icon={hasCopied ? 'check' : 'copy-outline'} className="form-builder-field-handle-icon" aria-hidden="true" />
        </Button>
    );
};

export { FieldBuilderHandle, shouldShowFieldHandle };
