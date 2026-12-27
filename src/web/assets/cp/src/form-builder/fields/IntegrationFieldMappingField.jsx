import { parseReference } from '@verbb/formie-core';
import { getErrorMessage } from '@verbb/plugin-kit-core';
import {
    memo, useCallback, useEffect, useMemo, useRef, useState,
} from 'react';

import { Button, DropdownItem, Icon, Input } from '@verbb/plugin-kit-react/components';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@utils/formieTable';
import { FieldLayout, useEngineField } from '@verbb/plugin-kit-react/forms';

import { cn } from '@verbb/plugin-kit-react/utils';
import { IntegrationErrorMessage } from './IntegrationErrorMessage';

import { useVariableCategories } from '@form-builder/hooks/useVariableCategories';
import { useFormBuilderApp } from '@form-builder/contexts/FormBuilderAppContext';
import { useFormBuilderForm } from '@form-builder/contexts/FormBuilderFormContext';
import { refreshIntegrationFormSettings } from '@form-builder/hooks/useFormTools';
import useAppStore from '@form-builder/hooks/useAppStore';
import { FormBuilderVariablePickerControl } from '@form-builder/fields/components/FormBuilderVariablePickerControl';
import { VariablePickerActionsMenu } from '@form-builder/fields/components/VariablePickerActionsMenu';
import { VariablePickerInputCell } from '@form-builder/fields/variable-picker/VariablePickerInputCell';
import {
    buildVariableOptionIndex,
    collectSelectableValues,
    getComparableTokenValue,
} from '@form-builder/fields/utils/variablePicker';
import { updateIntegrationSettingMapping } from '@form-builder/utils/integrationSettings';
import {
    MAPPING_VARIABLE_CONFIG,
    SUMMARY_MAPPING_VARIABLE_CONFIG,
    supportsMappingSummaries,
    supportsMappingTableRows,
    withWholeTableOptions,
} from './utils/integrationMappingVariables';

export { MAPPING_VARIABLE_CONFIG } from './utils/integrationMappingVariables';
const PROVIDER_OPTIONS_GROUP = 'providerOptions';
const MODE_FIELD = 'field';
const MODE_CUSTOM = 'custom';
const MODE_LITERAL = 'literal';
const SUCCESS_FEEDBACK_DURATION = 2200;
const INITIAL_VISIBLE_MAPPING_ROWS = 20;
const MAPPING_ROW_RENDER_BATCH_SIZE = 40;

const waitForNextFrame = () => {
    return new Promise((resolve) => {
        if (typeof window === 'undefined' || typeof window.requestAnimationFrame !== 'function') {
            resolve();
            return;
        }

        window.requestAnimationFrame(() => {
            resolve();
        });
    });
};

const normalizeIntegrationOptions = (options) => {
    if (!options) {
        return [];
    }

    if (Array.isArray(options)) {
        return options;
    }

    if (Array.isArray(options.options)) {
        return options.options;
    }

    return [];
};

export const normalizeMappingValue = (rawValue) => {
    if (rawValue && typeof rawValue === 'object' && !Array.isArray(rawValue)) {
        const type = rawValue.type ?? null;
        if (type === 'none') {
            return '';
        }

        const nestedValue = rawValue.value ?? '';
        return typeof nestedValue === 'string' ? nestedValue : String(nestedValue);
    }

    if (rawValue == null) {
        return '';
    }

    return typeof rawValue === 'string' ? rawValue : String(rawValue);
};

const normalizeIntegrationField = (integrationField, fallbackHandle) => {
    const handle = String(integrationField?.handle || fallbackHandle || '');
    if (!handle) {
        return null;
    }

    return {
        handle,
        name: integrationField?.name || handle,
        required: Boolean(integrationField?.required),
        options: normalizeIntegrationOptions(integrationField?.options),
        acceptsSummaries: integrationField?.acceptsSummaries === true,
        acceptsTableRows: integrationField?.acceptsTableRows === true,
    };
};

// The fields of the selected destination, such as an Entry Type, or the saved ones when the selection isn't listed.
export const getMappingIntegrationFields = (field, selectedCollectionValue) => {
    const collections = Array.isArray(field.integrationFieldCollections) ? field.integrationFieldCollections : [];
    const selectedCollection = field.selectedCollectionField && collections.find((collection) => {
        return String(collection?.id ?? '') === String(selectedCollectionValue ?? '');
    });
    const sourceFields = selectedCollection ? selectedCollection.fields : field.integrationFields;

    return (Array.isArray(sourceFields) ? sourceFields : [])
        .map((integrationField, index) => {
            return normalizeIntegrationField(integrationField, `field${index + 1}`);
        })
        .filter(Boolean);
};

// Rows mapped for a destination that's since changed, such as another Entry Type. They have no name any more.
// A Custom Value is sent as text, so one made of a single field loses what the field itself would send.
export const isSingleFieldCustomValue = (mappingValue, fieldOptionValues) => {
    const value = String(mappingValue ?? '').trim();

    return value !== '' && fieldOptionValues.has(value);
};

export const getUnavailableMappingFields = (mapping, integrationFields) => {
    if (!mapping || typeof mapping !== 'object' || Array.isArray(mapping)) {
        return [];
    }

    const handles = new Set(integrationFields.map((integrationField) => { return integrationField.handle; }));

    return Object.keys(mapping)
        .filter((handle) => { return !handles.has(handle) && normalizeMappingValue(mapping[handle]) !== ''; })
        .map((handle) => { return { ...normalizeIntegrationField({ handle }), isUnavailable: true }; });
};

const resolveRefreshDataKey = (field = {}) => {
    const explicitDataKey = String(field?.dataKey || '').trim();
    if (explicitDataKey) {
        return explicitDataKey;
    }

    const name = String(field?.name || '').trim();
    const match = name.match(/^(.*)FieldMapping$/);
    if (match && match[1]) {
        return match[1];
    }

    return '';
};

const buildProviderOptionVariables = (options = []) => {
    return options.reduce((acc, option) => {
        if (!option || option.value == null || option.value === '') {
            return acc;
        }

        const encoded = encodeURIComponent(String(option.value));
        acc.push({
            label: String(option.label ?? option.value),
            value: `{providerOption:${encoded}}`,
        });

        return acc;
    }, []);
};

const getMappingMode = (mappingValue, fieldOptionValues) => {
    if (!String(mappingValue || '').trim()) {
        return MODE_FIELD;
    }

    // Keep unresolved/deleted field references in field-picker mode.
    // This preserves intent when a previously selected field no longer exists.
    if (/^\{field:[^}]+\}$/.test(String(mappingValue))) {
        return MODE_FIELD;
    }

    if (mappingValue && fieldOptionValues.has(mappingValue)) {
        return MODE_FIELD;
    }

    return MODE_CUSTOM;
};

export const getDefaultMappingMode = ({
    mappingKind,
    mappingValue,
    comparableMappingValue,
    fieldOptionValues,
    providerOptionValue,
    isEmptyOnMount,
}) => {
    if (providerOptionValue) {
        return MODE_FIELD;
    }

    // Formie 3 stored unmapped slots as empty strings, which upgrades and form saves keep as empty literals.
    // Show those as unmapped. A row that loaded with a value keeps its input when the value is cleared.
    if (mappingKind && !(isEmptyOnMount && mappingValue === '')) {
        return { reference: MODE_FIELD, literal: MODE_LITERAL }[mappingKind] || MODE_CUSTOM;
    }

    return getMappingMode(comparableMappingValue, fieldOptionValues);
};

export const MappingValueControl = ({
    mappingValue,
    mappingKind,
    onChange,
    variableCategories,
    baseVariableOptionIndex,
    baseFieldOptionValues,
    integrationFieldOptions,
    variableTransformerRegistry,
    globalVariableCategoryLabels,
    variableCategoryOrder,
}) => {
    const providerOptionVariables = useMemo(() => {
        return buildProviderOptionVariables(integrationFieldOptions || []);
    }, [integrationFieldOptions]);

    const mergedVariableCategories = useMemo(() => {
        if (!providerOptionVariables.length) {
            return variableCategories;
        }

        return {
            ...variableCategories,
            [PROVIDER_OPTIONS_GROUP]: providerOptionVariables,
        };
    }, [providerOptionVariables, variableCategories]);

    const mergedVariableCategoryLabels = useMemo(() => {
        return {
            ...globalVariableCategoryLabels,
            [PROVIDER_OPTIONS_GROUP]: Craft.t('formie', 'Provider Options'),
        };
    }, [globalVariableCategoryLabels]);
    const fieldPickerCategories = useMemo(() => {
        return mergedVariableCategories;
    }, [mergedVariableCategories]);
    const variableOptionIndex = useMemo(() => {
        if (!providerOptionVariables.length) {
            return baseVariableOptionIndex;
        }

        const labelByValue = new Map(baseVariableOptionIndex?.labelByValue || []);
        const optionByValue = new Map(baseVariableOptionIndex?.optionByValue || []);

        providerOptionVariables.forEach((option) => {
            if (!option?.value) {
                return;
            }

            const value = String(option.value);
            labelByValue.set(value, String(option.label || value));
            optionByValue.set(value, option);
        });

        return {
            labelByValue,
            optionByValue,
        };
    }, [baseVariableOptionIndex, providerOptionVariables]);

    const fieldOptionValues = useMemo(() => {
        if (!providerOptionVariables.length) {
            return baseFieldOptionValues;
        }

        const nextValues = new Set(baseFieldOptionValues);
        providerOptionVariables.forEach((option) => {
            if (option?.value) {
                nextValues.add(String(option.value));
            }
        });

        return nextValues;
    }, [baseFieldOptionValues, providerOptionVariables]);

    // Provider selections are stored as literals, but the picker identifies them
    // by tokens. Restore that display identity for saved and migrated mappings.
    const providerOptionValue = useMemo(() => {
        if (mappingKind === 'reference') {
            return '';
        }

        const token = `{providerOption:${encodeURIComponent(mappingValue)}}`;
        return providerOptionVariables.some((option) => { return option.value === token; }) ? token : '';
    }, [mappingKind, mappingValue, providerOptionVariables]);
    const pickerValue = providerOptionValue || mappingValue;
    const comparableMappingValue = useMemo(() => {
        return getComparableTokenValue(pickerValue);
    }, [pickerValue]);

    const [selectedMode, setMode] = useState(null);

    // Checked once, so clearing a value while typing keeps its input.
    const [isEmptyOnMount] = useState(() => { return mappingValue === ''; });

    const defaultMode = getDefaultMappingMode({
        mappingKind,
        mappingValue,
        comparableMappingValue,
        fieldOptionValues,
        providerOptionValue,
        isEmptyOnMount,
    });

    const mode = selectedMode ?? defaultMode;

    const handleModeChange = (nextModeValue) => {
        const nextMode = Array.isArray(nextModeValue) ? nextModeValue[0] : nextModeValue;
        if (![MODE_FIELD, MODE_CUSTOM, MODE_LITERAL].includes(nextMode)) {
            return;
        }

        if (nextMode === mode) {
            return;
        }

        setMode(nextMode);

        if (nextMode === MODE_FIELD) {
            onChange(providerOptionValue
                ? { kind: 'literal', value: mappingValue }
                : { kind: 'reference', value: fieldOptionValues.has(comparableMappingValue) ? mappingValue : '' });
        } else {
            onChange({ kind: nextMode === MODE_LITERAL ? 'literal' : 'text', value: mappingValue });
        }
    };

    const modeSwitchTarget = mode === MODE_FIELD ? MODE_CUSTOM : MODE_FIELD;
    const modeSwitchLabel = mode === MODE_FIELD
        ? Craft.t('formie', 'Switch to Custom Value')
        : Craft.t('formie', 'Switch to Field Value');

    return (
        <div className="space-y-2">
            <div className="flex items-center">
                {mode === MODE_FIELD ? (
                    <FormBuilderVariablePickerControl
                        value={pickerValue}
                        onChange={(nextValue) => {
                            const expression = parseReference(String(nextValue || ''));
                            onChange(expression.target === 'providerOption'
                                ? { kind: 'literal', value: expression.identifier }
                                : { kind: 'reference', value: String(nextValue || '') });
                        }}
                        variableCategories={fieldPickerCategories}
                        variableCategoryLabels={mergedVariableCategoryLabels}
                        variableCategoryOrder={variableCategoryOrder}
                        variableOptionIndex={variableOptionIndex}
                        variableTransformerRegistry={variableTransformerRegistry}
                        noneOptionLabel={Craft.t('formie', 'Don\'t Include')}
                        pickerSearchPlaceholder={Craft.t('formie', 'Search values')}
                        includeParentLabel={true}
                        pickerContentClassName="min-w-[260px] max-w-[360px] p-0 overflow-hidden flex flex-col"
                        // Compact xs tokens — host py-* does not pierce pk-button (same as conditions cells).
                        triggerSize="xs"
                        triggerClassName="min-w-0 justify-between"
                        wrapperClassName="w-full min-w-0"
                        renderActionItems={({ canShowSettings, openSettings, t }) => {
                            return (
                                <>
                                    <DropdownItem onPkSelect={() => { handleModeChange(modeSwitchTarget); }}>
                                        {modeSwitchLabel}
                                    </DropdownItem>
                                    {canShowSettings && (
                                        <DropdownItem onPkSelect={openSettings}>
                                            {t('Configure Value')}
                                        </DropdownItem>
                                    )}
                                </>
                            );
                        }}
                    />
                ) : (
                    <>
                        {/*
                         * Bordered TipTap + insert-rail + (same as VariablePickerField / v1).
                         * Do not use fitCell — mapping cells keep padded table chrome.
                         */}
                        {mode === MODE_LITERAL ? (
                            <Input
                                value={mappingValue}
                                aria-label={Craft.t('formie', 'Literal value')}
                                placeholder={Craft.t('formie', 'Use text exactly as entered')}
                                onChange={(event) => onChange({ kind: 'literal', value: event.target.value })}
                                className="min-w-0 flex-1"
                            />
                        ) : <VariablePickerInputCell
                            value={mappingValue}
                            onChange={(nextValue) => onChange({ kind: 'text', value: String(nextValue || '') })}
                            variableCategories={mergedVariableCategories}
                            variableCategoryLabels={mergedVariableCategoryLabels}
                            variableCategoryOrder={variableCategoryOrder}
                            variableTransformerRegistry={variableTransformerRegistry}
                            placeholder={Craft.t('formie', 'Type text or use variables')}
                            fitCell={false}
                            className="min-w-0 flex-1"
                            /*
                             * v1 compact mapping density. [&_.ProseMirror] cannot pierce
                             * shadow DOM — host --pk-tiptap-input-* tokens do.
                             */
                            inputClassName={cn(
                                '[--pk-tiptap-input-height:30px]',
                                '[--pk-tiptap-input-padding-block:6px]',
                                '[--pk-tiptap-input-padding-inline-start:4px]',
                                '[--pk-tiptap-input-padding-inline-end:2.5rem]',
                                '[--pk-tiptap-input-font-size:12px]',
                            )}
                        />}
                        <VariablePickerActionsMenu label={Craft.t('formie', 'More actions')} placement="bottom-start">
                            <DropdownItem onPkSelect={() => { handleModeChange(modeSwitchTarget); }}>
                                {modeSwitchLabel}
                            </DropdownItem>
                            <DropdownItem onPkSelect={() => { handleModeChange(mode === MODE_LITERAL ? MODE_CUSTOM : MODE_LITERAL); }}>
                                {Craft.t('formie', mode === MODE_LITERAL ? 'Use variables in text' : 'Use text exactly as entered')}
                            </DropdownItem>
                        </VariablePickerActionsMenu>
                    </>
                )}
            </div>
            {mode === MODE_CUSTOM && isSingleFieldCustomValue(mappingValue, fieldOptionValues) && (
                <div className="text-xs text-gray-500">
                    {Craft.t('formie', 'Custom Value sends this field as text. To send its full value, such as a link’s label or a table’s rows, choose “Switch to Field Value”.')}
                </div>
            )}
        </div>
    );
};

const MappingRow = memo(({
    integrationField,
    mappingValue,
    mappingKind,
    onMappingValueChange,
    variableCategories,
    baseVariableOptionIndex,
    baseFieldOptionValues,
    variableTransformerRegistry,
    globalVariableCategoryLabels,
    variableCategoryOrder,
}) => {
    const handleChange = useCallback((nextValue) => {
        onMappingValueChange(integrationField.handle, nextValue);
    }, [integrationField.handle, onMappingValueChange]);

    return (
        <TableRow>
            <TableCell className="w-1/2 px-2">
                <div className="flex items-center gap-1">
                    <span className="font-normal">{integrationField.name}</span>
                    {integrationField.required && (
                        <Icon icon="asterisk" className="size-[9px] text-rose-600" title={Craft.t('formie', 'Required')} />
                    )}
                </div>
                {integrationField.isUnavailable && (
                    <div className="text-xs text-rose-700">
                        {Craft.t('formie', 'This field is no longer available, so no existing elements will match. Choose “Don’t Include” to remove it.')}
                    </div>
                )}
            </TableCell>

            <TableCell className="w-1/2 px-2 py-1">
                <MappingValueControl
                    mappingValue={mappingValue}
                    mappingKind={mappingKind}
                    onChange={handleChange}
                    variableCategories={variableCategories}
                    baseVariableOptionIndex={baseVariableOptionIndex}
                    baseFieldOptionValues={baseFieldOptionValues}
                    integrationFieldOptions={integrationField.options || []}
                    variableTransformerRegistry={variableTransformerRegistry}
                    globalVariableCategoryLabels={globalVariableCategoryLabels}
                    variableCategoryOrder={variableCategoryOrder}
                />
            </TableCell>
        </TableRow>
    );
});

MappingRow.displayName = 'MappingRow';

const IntegrationFieldMappingField = ({ form, field }) => {
    const {
        value,
        setValue,
        setTouched,
        errors,
    } = useEngineField(form, field.name);
    const { activeIntegrationHandle, formId } = useFormBuilderApp();
    const { form: parentForm, getValueAtPath } = useFormBuilderForm();
    const [refreshLoading, setRefreshLoading] = useState(false);
    const [refreshError, setRefreshError] = useState(null);
    const [showRefreshSuccess, setShowRefreshSuccess] = useState(false);
    const showRefreshButton = field.showRefreshButton !== false;
    const refreshDataKey = resolveRefreshDataKey(field);
    const successTimeoutRef = useRef(null);
    const renderBatchTimeoutRef = useRef(null);
    const touchTimeoutRef = useRef(null);
    const valueRef = useRef(value);
    const selectedCollectionFieldName = field.selectedCollectionField || `${field.name}.__selectedCollection`;
    const { value: selectedCollectionValue } = useEngineField(form, selectedCollectionFieldName);
    const baseVariableCategories = useVariableCategories(MAPPING_VARIABLE_CONFIG, { form });
    const baseVariableOptionIndex = useMemo(() => {
        return buildVariableOptionIndex(baseVariableCategories, { includeParentLabel: true });
    }, [baseVariableCategories]);
    const baseFieldOptionValues = useMemo(() => {
        return collectSelectableValues(baseVariableCategories);
    }, [baseVariableCategories]);
    const tableRowsVariableCategories = useMemo(() => {
        return withWholeTableOptions(baseVariableCategories);
    }, [baseVariableCategories]);
    const summaryVariableCategories = useVariableCategories(SUMMARY_MAPPING_VARIABLE_CONFIG, { form });
    const summaryVariableOptionIndex = useMemo(() => {
        return buildVariableOptionIndex(summaryVariableCategories, { includeParentLabel: true });
    }, [summaryVariableCategories]);
    const summaryFieldOptionValues = useMemo(() => {
        return collectSelectableValues(summaryVariableCategories);
    }, [summaryVariableCategories]);
    const variableTransformerRegistry = useAppStore((state) => { return state.variableCategoriesConfig?.transformerRegistry || {}; });
    const globalVariableCategoryLabels = useAppStore((state) => { return state.variableCategoryLabels || {}; });
    const variableCategoryOrder = useAppStore((state) => { return state.variableCategoryOrder || []; });

    const getIntegrationSettingsPath = useCallback(() => {
        const integrationHandle = String(activeIntegrationHandle || '').trim();
        return integrationHandle ? `settings.integrations.${integrationHandle}` : '';
    }, [activeIntegrationHandle]);

    const getLiveIntegrationSettings = useCallback((settingsPath) => {
        const liveSettings = parentForm?.getFieldValue?.(settingsPath);
        if (liveSettings && typeof liveSettings === 'object' && !Array.isArray(liveSettings)) {
            return liveSettings;
        }

        const contextSettings = getValueAtPath(settingsPath, {});
        return (contextSettings && typeof contextSettings === 'object' && !Array.isArray(contextSettings)) ? contextSettings : {};
    }, [getValueAtPath, parentForm]);

    const syncIntegrationFieldMapping = useCallback((handle, nextValue, fallbackMapping) => {
        const settingsPath = getIntegrationSettingsPath();
        if (!settingsPath || !parentForm?.setFieldValue || !field.name) {
            return;
        }

        const currentSettings = getLiveIntegrationSettings(settingsPath);
        parentForm.setFieldValue(settingsPath, updateIntegrationSettingMapping(
            currentSettings,
            field.name,
            handle,
            nextValue,
            fallbackMapping,
        ));
    }, [field.name, getIntegrationSettingsPath, getLiveIntegrationSettings, parentForm]);

    const integrationFields = useMemo(() => {
        return getMappingIntegrationFields({
            integrationFields: field.integrationFields,
            integrationFieldCollections: field.integrationFieldCollections,
            selectedCollectionField: field.selectedCollectionField,
        }, selectedCollectionValue);
    }, [field.integrationFields, field.integrationFieldCollections, field.selectedCollectionField, selectedCollectionValue]);
    const [visibleRowCount, setVisibleRowCount] = useState(() => {
        return Math.min(INITIAL_VISIBLE_MAPPING_ROWS, integrationFields.length);
    });
    const visibleIntegrationFields = useMemo(() => {
        return integrationFields.slice(0, visibleRowCount);
    }, [integrationFields, visibleRowCount]);
    const unavailableFields = useMemo(() => {
        return field.showUnavailableFields ? getUnavailableMappingFields(value, integrationFields) : [];
    }, [field.showUnavailableFields, integrationFields, value]);
    const isRenderingRemainingRows = visibleRowCount < integrationFields.length;

    useEffect(() => {
        setVisibleRowCount(Math.min(INITIAL_VISIBLE_MAPPING_ROWS, integrationFields.length));
    }, [integrationFields]);

    useEffect(() => {
        if (renderBatchTimeoutRef.current) {
            clearTimeout(renderBatchTimeoutRef.current);
            renderBatchTimeoutRef.current = null;
        }

        if (visibleRowCount >= integrationFields.length) {
            return undefined;
        }

        // Large provider schemas (HubSpot, etc.) can contain hundreds of mapping rows.
        // Yield between batches so toggling a conditional section can paint quickly.
        renderBatchTimeoutRef.current = setTimeout(() => {
            setVisibleRowCount((currentCount) => {
                return Math.min(currentCount + MAPPING_ROW_RENDER_BATCH_SIZE, integrationFields.length);
            });
            renderBatchTimeoutRef.current = null;
        }, 0);

        return () => {
            if (renderBatchTimeoutRef.current) {
                clearTimeout(renderBatchTimeoutRef.current);
                renderBatchTimeoutRef.current = null;
            }
        };
    }, [integrationFields.length, visibleRowCount]);

    useEffect(() => {
        valueRef.current = value;
    }, [value]);

    useEffect(() => {
        return () => {
            if (successTimeoutRef.current) {
                clearTimeout(successTimeoutRef.current);
            }

            if (renderBatchTimeoutRef.current) {
                clearTimeout(renderBatchTimeoutRef.current);
            }

            if (touchTimeoutRef.current) {
                clearTimeout(touchTimeoutRef.current);
            }
        };
    }, []);

    const updateMappingValue = useCallback((handle, nextValue) => {
        const currentValue = (valueRef.current && typeof valueRef.current === 'object') ? valueRef.current : {};
        const nextMapping = {
            ...currentValue,
            [handle]: nextValue,
        };

        setValue(nextMapping);
        syncIntegrationFieldMapping(handle, nextValue, nextMapping);

        // Mark touched outside the selection-critical path. FormStateStore skips
        // duplicate touched writes, so only the first edit causes this extra notify.
        if (touchTimeoutRef.current) {
            clearTimeout(touchTimeoutRef.current);
        }

        touchTimeoutRef.current = setTimeout(() => {
            setTouched();
            touchTimeoutRef.current = null;
        }, 0);
    }, [setTouched, setValue, syncIntegrationFieldMapping]);

    const handleRefreshMappingFields = async() => {
        const integrationHandle = String(activeIntegrationHandle || '').trim();
        if (refreshLoading) {
            return;
        }

        setShowRefreshSuccess(false);

        if (!integrationHandle) {
            const errorMessage = Craft.t('formie', 'Unable to refresh integration data: missing integration handle.');
            setRefreshError({
                heading: Craft.t('formie', 'Configuration error'),
                text: errorMessage,
                traceAsString: '',
            });
            return;
        }

        setRefreshError(null);

        const settingsPath = `settings.integrations.${integrationHandle}`;
        const currentSettings = getLiveIntegrationSettings(settingsPath);

        setRefreshLoading(true);
        await waitForNextFrame();

        const result = await refreshIntegrationFormSettings(integrationHandle, currentSettings, {
            formId,
            dataKey: refreshDataKey,
        });
        setRefreshLoading(false);

        if (result?.ok === true && parentForm?.setFieldValue && result?.data && typeof result.data === 'object' && !Array.isArray(result.data)) {
            // Keep refreshed provider schemas in the saved integration settings,
            // while preserving the user's unsaved mapping selections.
            const latestSettings = getLiveIntegrationSettings(settingsPath);
            parentForm.setFieldValue(settingsPath, {
                ...latestSettings,
                ...result.data,
            });
        }

        if (typeof window !== 'undefined') {
            window.dispatchEvent(new CustomEvent('formie:integration-settings-refreshed', {
                detail: {
                    handle: integrationHandle,
                    ok: result?.ok === true,
                    error: result?.error || null,
                    actionType: 'refresh',
                },
            }));
        }

        if (result?.ok !== true) {
            const errorMessage = result?.error || Craft.t('formie', 'Failed to refresh integration data.');
            const parsedError = result?.errorObject ? getErrorMessage(result.errorObject) : null;
            setRefreshError(parsedError?.text ? parsedError : {
                heading: Craft.t('formie', 'Internal Server Error'),
                text: errorMessage,
                traceAsString: '',
            });
            return;
        }

        setShowRefreshSuccess(true);

        if (successTimeoutRef.current) {
            clearTimeout(successTimeoutRef.current);
        }

        successTimeoutRef.current = setTimeout(() => {
            setShowRefreshSuccess(false);
            successTimeoutRef.current = null;
        }, SUCCESS_FEEDBACK_DURATION);
    };

    return (
        <FieldLayout
            name={field.name}
            label={field.label}
            instructions={field.instructions}
            required={field.required}
            errors={errors}
            headerEnd={showRefreshButton ? (
                <Button
                    type="button"
                    size="sm"
                    className={cn('relative shrink-0', showRefreshSuccess && 'text-green-600')}
                    onClick={handleRefreshMappingFields}
                    loading={refreshLoading}
                    aria-label={Craft.t('formie', 'Refresh Data')}
                >
                    {/* Slot icons must be direct Button children for WC projection. */}
                    <Icon
                        slot="start"
                        icon="arrows-rotate"
                        className={cn('size-3', showRefreshSuccess && 'invisible')}
                    />
                    <span className={showRefreshSuccess ? 'invisible' : undefined}>
                        {Craft.t('formie', 'Refresh')}
                    </span>

                    {showRefreshSuccess && (
                        <Icon
                            icon="check"
                            className="absolute left-1/2 top-1/2 size-3 -translate-x-1/2 -translate-y-1/2"
                        />
                    )}
                </Button>
            ) : null}
        >
            <div role="group">
                <IntegrationErrorMessage error={refreshError} className="-mt-1 mb-2" />

                {!integrationFields.length && (
                    <div className="rounded-md border border-gray-200 p-6 text-center text-sm text-gray-500">
                        <div className="space-y-2">
                            <p>{Craft.t('formie', 'No fields available.')}</p>

                        </div>
                    </div>
                )}

                {!!integrationFields.length && (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-1/2">{Craft.t('formie', field.integrationLabel || 'Integration Field')}</TableHead>
                                <TableHead className="w-1/2">{Craft.t('formie', 'Value')}</TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {[...visibleIntegrationFields, ...unavailableFields].map((integrationField) => {
                                const mappingValue = normalizeMappingValue(value?.[integrationField.handle]);
                                const summaries = supportsMappingSummaries(integrationField);
                                let variableCategories = summaries ? summaryVariableCategories : baseVariableCategories;

                                if (supportsMappingTableRows(integrationField)) {
                                    variableCategories = tableRowsVariableCategories;
                                }

                                return (
                                    <MappingRow
                                        key={integrationField.handle}
                                        integrationField={integrationField}
                                        mappingValue={mappingValue}
                                        mappingKind={value?.[integrationField.handle]?.kind}
                                        onMappingValueChange={updateMappingValue}
                                        variableCategories={variableCategories}
                                        baseVariableOptionIndex={summaries ? summaryVariableOptionIndex : baseVariableOptionIndex}
                                        baseFieldOptionValues={summaries ? summaryFieldOptionValues : baseFieldOptionValues}
                                        variableTransformerRegistry={variableTransformerRegistry}
                                        globalVariableCategoryLabels={globalVariableCategoryLabels}
                                        variableCategoryOrder={variableCategoryOrder}
                                    />
                                );
                            })}

                            {isRenderingRemainingRows && (
                                <TableRow>
                                    <TableCell colSpan={2} className="px-2 py-3 text-center text-xs text-gray-500">
                                        {Craft.t('formie', 'Loading remaining fields…')}
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                )}
            </div>
        </FieldLayout>
    );
};

export { IntegrationFieldMappingField };
