import { expect } from '@playwright/test';
import type { AddressProvider } from './types';

// Formie calls Mapbox's Search Box API itself, so only its two endpoints are faked: suggestions as the visitor types,
// then the full address for the one they pick.
const SUGGESTIONS = {
    suggestions: [{
        name: '10 Smith Street',
        mapbox_id: 'dXJuOm1ieGFkcjpzeW50aGV0aWM',
        feature_type: 'address',
        full_address: '10 Smith Street, Collingwood Victoria 3066, Australia',
        place_formatted: 'Collingwood Victoria 3066, Australia',
    }],
    attribution: '© 2026 Mapbox and its suppliers.',
};

const FEATURE = {
    type: 'FeatureCollection',
    features: [{
        type: 'Feature',
        geometry: { type: 'Point', coordinates: [144.98, -37.8] },
        properties: {
            name: '10 Smith Street',
            mapbox_id: 'dXJuOm1ieGFkcjpzeW50aGV0aWM',
            feature_type: 'address',
            full_address: '10 Smith Street, Collingwood Victoria 3066, Australia',
            context: {
                country: { name: 'Australia', country_code: 'AU' },
                region: { name: 'Victoria', region_code: 'VIC' },
                postcode: { name: '3066' },
                place: { name: 'Collingwood' },
                address: { name: '10 Smith Street', address_number: '10', street_name: 'Smith Street' },
            },
        },
    }],
};

// The module turns the auto-complete input into a combobox with its own suggestion list.
export const mapbox: AddressProvider = {
    name: 'Mapbox',
    routes: {
        '**/search/searchbox/v1/suggest**': { contentType: 'application/json', body: JSON.stringify(SUGGESTIONS) },
        '**/search/searchbox/v1/retrieve/**': { contentType: 'application/json', body: JSON.stringify(FEATURE) },
    },
    mounted: async (field) => {
        await expect(field.locator('[data-formie-address-autocomplete-input]')).toHaveAttribute('role', 'combobox', { timeout: 15000 });
    },
    pick: async (field, page) => {
        const input = field.locator('[data-formie-address-autocomplete-input]');
        await input.pressSequentially('10 Smith');
        await expect(input).toHaveAttribute('aria-expanded', 'true');
        // Choose it with the keyboard, which mustn't submit the form.
        await input.press('ArrowDown');
        await expect(page.locator('.fui-mapbox-option[aria-selected="true"]')).toContainText('10 Smith Street');
        await input.press('Enter');
        await expect(field.locator('[data-formie-address-city-input]')).toHaveValue('Collingwood');
    },
};
