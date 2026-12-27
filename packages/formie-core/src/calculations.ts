import * as ExpressionLanguageModule from 'expression-language';

export type CalculationVariable = {
    sourceKey?: string;
    type?: string;
    scope?: string;
    index?: string;
    rows?: string;
    fieldKind?: string;
    numberFormat?: { prefix?: string; suffix?: string };
};

export type CalculationFormula = {
    formula?: string;
    expression?: string;
    variables?: Record<string, CalculationVariable | null>;
};

export type CalculationOptions = {
    formula?: CalculationFormula;
    formatting?: string;
    prefix?: string;
    suffix?: string;
    decimals?: number;
};

export type CalculationVariableEntry = [string, CalculationVariable];

type ExpressionLanguageInstance = {
    register(name: string, compiler: () => string, evaluator: (variables: unknown, ...args: unknown[]) => unknown): void;
    evaluate(expression: string, values?: Record<string, unknown>): unknown;
};

type ExpressionLanguageConstructor = new () => ExpressionLanguageInstance;

let expressionLanguage: ExpressionLanguageInstance | null = null;

function resolveExpressionLanguageConstructor(): ExpressionLanguageConstructor {
    const expressionLanguageModule = ExpressionLanguageModule as {
        ExpressionLanguage?: unknown;
        default?: unknown;
    };

    const ExpressionLanguage = (
        expressionLanguageModule.ExpressionLanguage ||
        expressionLanguageModule.default ||
        ExpressionLanguageModule
    );

    if (typeof ExpressionLanguage !== 'function') {
        throw new TypeError('Unable to resolve expression-language constructor.');
    }

    return ExpressionLanguage as ExpressionLanguageConstructor;
}

function isNumeric(value: unknown): boolean {
    return typeof value === 'number' ? !Number.isNaN(value) : typeof value === 'string' && value.trim() !== '' && !Number.isNaN(Number(value));
}

function toText(value: unknown): string {
    return value == null ? '' : String(value);
}

function isEmptyValue(value: unknown): boolean {
    if (typeof value === 'string') {
        return value.trim() === '';
    }

    return value == null || (typeof value === 'object' && Object.keys(value).length === 0);
}

// The functions the formula tester accepts. `contains` is an operator, so it isn't one of them. Keep these in step with `CalculationExpression::_callFunction()`.
const formulaFunctions: Record<string, (...args: unknown[]) => unknown> = {
    notContains: (subject, pattern) => Array.isArray(subject)
        ? !subject.some((item) => toText(item) === toText(pattern))
        : !toText(subject).includes(toText(pattern)),
    startsWith: (subject, pattern) => toText(subject).startsWith(toText(pattern)),
    endsWith: (subject, pattern) => toText(subject).endsWith(toText(pattern)),
    empty: (subject) => isEmptyValue(subject),
    notEmpty: (subject) => !isEmptyValue(subject),
    sum: (value) => (Array.isArray(value) ? value : [value]).reduce<number>((total, item) => total + (isNumeric(item) ? Number(item) : 0), 0),
};

function getExpressionLanguage(): ExpressionLanguageInstance {
    if (!expressionLanguage) {
        const language = new (resolveExpressionLanguageConstructor())();

        Object.entries(formulaFunctions).forEach(([name, evaluate]) => {
            // Formulas are only evaluated, so the compiler isn't used.
            language.register(name, () => '', (_variables, ...args) => evaluate(...args));
        });

        expressionLanguage = language;
    }

    return expressionLanguage;
}

export function getCalculationFormula(options: CalculationOptions): string {
    return (options.formula?.expression || options.formula?.formula || '').trim();
}

export function getCalculationVariableEntries(options: CalculationOptions): CalculationVariableEntry[] {
    return Object.entries(options.formula?.variables || {}).filter((entry): entry is CalculationVariableEntry => {
        return !!entry[1]?.sourceKey;
    });
}

export function coerceCalculationVariables(
    variables: Record<string, unknown>,
    formatting: string | undefined,
): Record<string, unknown> {
    void formatting;

    // Calculations should treat numeric-looking field values as numbers even when the
    // result is displayed without number formatting, otherwise `1 + 2` becomes `12`.
    Object.entries(variables).forEach(([key, value]) => {
        if (Array.isArray(value)) {
            const coerced = value.map((item) => {
                return typeof item === 'string' && item.trim() !== '' && !Number.isNaN(Number(item)) ? Number(item) : item;
            });
            const numericValues = coerced.filter((item) => typeof item === 'number');

            variables[key] = numericValues.length === coerced.length && coerced.length > 0
                ? numericValues.reduce((total, item) => total + Number(item || 0), 0)
                : coerced;

            return;
        }

        if (typeof value === 'string' && value.trim() !== '' && !Number.isNaN(Number(value))) {
            variables[key] = Number(value);
        }
    });

    return variables;
}

export function formatCalculationValue(value: unknown, options: CalculationOptions): string | number {
    if (options.formatting !== 'number') {
        return typeof value === 'number' || typeof value === 'string' ? value : '';
    }

    let normalized = value;
    if (Array.isArray(normalized)) {
        normalized = normalized.reduce((total, item) => {
            return total + Number(item || 0);
        }, 0);
    }

    const decimals = typeof options.decimals === 'number' ? options.decimals : 0;
    const numericValue = Number(normalized || 0).toFixed(decimals);

    return `${options.prefix || ''}${numericValue}${options.suffix || ''}`;
}

export function readCalculationVariableValue(variable: CalculationVariable, value: string | string[]): unknown {
    if (variable.numberFormat) {
        const { prefix = '', suffix = '' } = variable.numberFormat;
        const readNumber = (formatted: string): number => {
            // Remove only the source field's configured affixes, which may themselves contain digits.
            let numeric = formatted;
            if (prefix && numeric.startsWith(prefix)) numeric = numeric.slice(prefix.length);
            if (suffix && numeric.endsWith(suffix)) numeric = numeric.slice(0, -suffix.length);
            return Number(numeric || 0);
        };
        return Array.isArray(value) ? value.map(readNumber) : readNumber(value);
    }

    const isNumberVariable = variable.type?.endsWith('\\Number');
    const isCheckboxVariable = variable.type?.endsWith('\\Checkboxes');

    if (isCheckboxVariable) {
        if (Array.isArray(value)) {
            return value.length ? value : '';
        }

        return value ? [value] : '';
    }

    if (Array.isArray(value)) {
        return value.length ? (isNumberVariable ? value.map((item) => Number(item || 0)) : value) : '';
    }

    return isNumberVariable ? Number(value || 0) : value;
}

export function evaluateCalculationExpression(
    formula: string,
    variables: Record<string, unknown>,
    options: CalculationOptions,
): string | number {
    return formatCalculationValue(getExpressionLanguage().evaluate(formula, variables), options);
}

