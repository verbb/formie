import { cn } from '@verbb/plugin-kit-react/utils';
import { Icon } from '@verbb/plugin-kit-react/components';

const FieldBuilderLabelHiddenBadge = ({ enabled, className }) => {
    if (!enabled) {
        return null;
    }

    return (
        <div
            className={cn(
                'inline-flex items-center gap-1',
                'rounded-[10px] border border-[#94a3b8] bg-[#f8fafc]',
                'px-[6px] py-[3px]',
                'text-[10px] font-medium text-[#475569]',
                className,
            )}
        >
            <Icon icon="eye-slash" className="size-3" />
            <span>{Craft.t('formie', 'Label Hidden')}</span>
        </div>
    );
};

export { FieldBuilderLabelHiddenBadge };
