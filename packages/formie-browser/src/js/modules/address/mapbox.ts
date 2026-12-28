import { defineAddressModule } from '#modules/address/api';
import { ensureModuleStyles } from '#modules/styles';
import { getAddressProviderEventName } from '#utils/event-names';

// Mapbox's Search Box API is called directly, so there's no SDK to load and the suggestion list is Formie's own.
const API_URL = 'https://api.mapbox.com/search/searchbox/v1';
const MIN_QUERY_LENGTH = 3;
const DEBOUNCE_MS = 250;

ensureModuleStyles('mapbox', [`
.fui-mapbox-listbox { position: absolute; z-index: 1000; margin: 2px 0 0; padding: 4px 0; list-style: none; background: #fff; border: 1px solid #d1d5db; border-radius: 4px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12); max-height: 280px; overflow-y: auto; box-sizing: border-box; }
.fui-mapbox-listbox[hidden] { display: none; }
.fui-mapbox-option { padding: 6px 10px; cursor: pointer; line-height: 1.3; }
.fui-mapbox-option[aria-selected="true"], .fui-mapbox-option:hover { background: #f3f4f6; }
.fui-mapbox-option-secondary { display: block; font-size: 0.85em; color: #6b7280; }
`]);

type MapboxProviderOptions = {
    accessToken?: string;
    country?: string;
    language?: string;
};

type MapboxSuggestion = {
    mapbox_id: string;
    name?: string;
    full_address?: string;
    place_formatted?: string;
};

type MapboxContext = {
    address?: { name?: string; address_number?: string; street_name?: string };
    street?: { name?: string };
    postcode?: { name?: string };
    place?: { name?: string };
    locality?: { name?: string };
    region?: { name?: string; region_code?: string };
    country?: { name?: string; country_code?: string };
};

type MapboxFeature = {
    properties?: {
        name?: string;
        full_address?: string;
        context?: MapboxContext;
    };
};

type MapboxWidget = {
    destroy: () => void;
};

function createSessionToken(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    return `${Date.now().toString(16)}-${Math.random().toString(16).slice(2)}`;
}

export function getAddressFromFeature(feature: MapboxFeature): Record<string, string> {
    const properties = feature.properties || {};
    const context = properties.context || {};
    const street = [context.address?.address_number, context.address?.street_name || context.street?.name].filter(Boolean).join(' ');

    return {
        autoComplete: properties.full_address || '',
        address1: street || context.address?.name || properties.name || '',
        city: context.place?.name || context.locality?.name || '',
        state: context.region?.name || '',
        zip: context.postcode?.name || '',
        country: (context.country?.country_code || '').toUpperCase(),
    };
}

export const mapboxModule = defineAddressModule<MapboxProviderOptions, null, MapboxWidget>({
    moduleId: 'formie:mapbox',
    load: async () => null,
    mount: ({ field, services, provider }) => {
        const input = services.input.getAutocomplete();
        const accessToken = provider.accessToken || '';

        if (!input || !accessToken) {
            throw new Error('Mapbox access token is required');
        }

        const options: Record<string, string> = { types: 'address', limit: '5' };

        if (provider.country) {
            options.country = provider.country;
        }

        if (provider.language) {
            options.language = provider.language;
        }

        field.dispatchEvent(
            new CustomEvent(getAddressProviderEventName('mapbox', 'before-init'), {
                bubbles: true,
                detail: { addressProvider: 'mapbox', options },
            }),
        );

        const listId = `${input.id || 'fui-address'}-mapbox-listbox`;
        const listbox = document.createElement('ul');
        listbox.id = listId;
        listbox.className = 'fui-mapbox-listbox';
        listbox.setAttribute('role', 'listbox');
        listbox.hidden = true;
        input.insertAdjacentElement('afterend', listbox);

        const previousAttributes = ['role', 'aria-autocomplete', 'aria-expanded', 'aria-controls', 'aria-activedescendant', 'autocomplete']
            .map((name) => [name, input.getAttribute(name)] as const);

        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', listId);
        input.setAttribute('autocomplete', 'off');

        let suggestions: MapboxSuggestion[] = [];
        let activeIndex = -1;
        let sessionToken = createSessionToken();
        let timer: ReturnType<typeof setTimeout> | null = null;
        let controller: AbortController | null = null;

        const request = async(path: string, params: Record<string, string>): Promise<Record<string, unknown> | null> => {
            controller?.abort();
            controller = new AbortController();

            const url = new URL(`${API_URL}/${path}`);
            Object.entries({ ...params, access_token: accessToken, session_token: sessionToken }).forEach(([key, value]) => {
                url.searchParams.set(key, value);
            });

            try {
                const response = await fetch(url.toString(), { signal: controller.signal });

                return response.ok ? await response.json() as Record<string, unknown> : null;
            } catch {
                // An aborted or failed lookup leaves the visitor to type the address themselves.
                return null;
            }
        };

        const close = () => {
            listbox.hidden = true;
            listbox.replaceChildren();
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        };

        const setActive = (index: number) => {
            const options = Array.from(listbox.children) as HTMLElement[];
            activeIndex = options.length ? (index + options.length) % options.length : -1;

            options.forEach((option, i) => option.setAttribute('aria-selected', i === activeIndex ? 'true' : 'false'));

            if (activeIndex >= 0) {
                input.setAttribute('aria-activedescendant', options[activeIndex].id);
                options[activeIndex].scrollIntoView({ block: 'nearest' });
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        };

        const pick = async(suggestion: MapboxSuggestion) => {
            close();

            const result = await request(`retrieve/${encodeURIComponent(suggestion.mapbox_id)}`, {});
            const features = Array.isArray(result?.features) ? result.features as MapboxFeature[] : [];

            // Mapbox bills suggestions and the retrieve that ends them as one session, so the next search starts another.
            sessionToken = createSessionToken();

            if (!features.length) {
                return;
            }

            const address = getAddressFromFeature(features[0]);

            services.input.setValue('autoComplete', address.autoComplete, suggestion.full_address || suggestion.name);
            services.input.setValue('address1', address.address1);
            services.input.setValue('city', address.city);
            services.input.setValue('state', address.state);
            services.input.setValue('zip', address.zip);
            services.input.setValue('country', address.country);

            field.dispatchEvent(
                new CustomEvent(getAddressProviderEventName('mapbox', 'populate'), {
                    bubbles: true,
                    detail: {
                        addressProvider: 'mapbox',
                        addressComponents: features[0],
                        state: address.state,
                    },
                }),
            );
        };

        const render = () => {
            listbox.replaceChildren(...suggestions.map((suggestion, index) => {
                const option = document.createElement('li');
                option.id = `${listId}-${index}`;
                option.className = 'fui-mapbox-option';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.textContent = suggestion.name || suggestion.full_address || '';

                if (suggestion.place_formatted) {
                    const secondary = document.createElement('span');
                    secondary.className = 'fui-mapbox-option-secondary';
                    secondary.textContent = suggestion.place_formatted;
                    option.appendChild(secondary);
                }

                // Picking on mousedown keeps focus in the input, so the list isn't closed by the blur first.
                option.addEventListener('mousedown', (event) => {
                    event.preventDefault();
                    void pick(suggestion);
                });

                return option;
            }));

            if (!suggestions.length) {
                close();
                return;
            }

            listbox.style.top = `${input.offsetTop + input.offsetHeight}px`;
            listbox.style.left = `${input.offsetLeft}px`;
            listbox.style.width = `${input.offsetWidth}px`;
            listbox.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            activeIndex = -1;
        };

        const search = async() => {
            const query = input.value.trim();

            if (query.length < MIN_QUERY_LENGTH) {
                suggestions = [];
                close();
                return;
            }

            const result = await request('suggest', { ...options, q: query });

            // The visitor may have kept typing while this lookup ran.
            if (input.value.trim() !== query) {
                return;
            }

            suggestions = Array.isArray(result?.suggestions)
                ? (result.suggestions as MapboxSuggestion[]).filter((suggestion) => typeof suggestion?.mapbox_id === 'string')
                : [];

            render();
        };

        const onInput = (event: Event) => {
            // Values Formie sets after a pick are dispatched as input events too, and mustn't search again.
            if (!event.isTrusted) {
                return;
            }

            if (timer) {
                clearTimeout(timer);
            }

            timer = setTimeout(() => void search(), DEBOUNCE_MS);
        };

        const onKeydown = (event: KeyboardEvent) => {
            if (listbox.hidden) {
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(activeIndex + (event.key === 'ArrowDown' ? 1 : -1));
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                // Choosing a suggestion mustn't submit the form.
                event.preventDefault();
                void pick(suggestions[activeIndex]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
        };

        const onBlur = () => {
            close();
        };

        input.addEventListener('input', onInput);
        input.addEventListener('keydown', onKeydown);
        input.addEventListener('blur', onBlur);

        return {
            destroy: () => {
                if (timer) {
                    clearTimeout(timer);
                }

                controller?.abort();
                input.removeEventListener('input', onInput);
                input.removeEventListener('keydown', onKeydown);
                input.removeEventListener('blur', onBlur);
                listbox.remove();

                previousAttributes.forEach(([name, value]) => {
                    if (value === null) {
                        input.removeAttribute(name);
                    } else {
                        input.setAttribute(name, value);
                    }
                });
            },
        };
    },
    unmount: ({ widget }) => {
        widget.destroy();
    },
});
