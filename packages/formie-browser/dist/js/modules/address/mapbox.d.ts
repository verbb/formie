type MapboxContext = {
    address?: {
        name?: string;
        address_number?: string;
        street_name?: string;
    };
    street?: {
        name?: string;
    };
    postcode?: {
        name?: string;
    };
    place?: {
        name?: string;
    };
    locality?: {
        name?: string;
    };
    region?: {
        name?: string;
        region_code?: string;
    };
    country?: {
        name?: string;
        country_code?: string;
    };
};
type MapboxFeature = {
    properties?: {
        name?: string;
        full_address?: string;
        context?: MapboxContext;
    };
};
export declare function getAddressFromFeature(feature: MapboxFeature): Record<string, string>;
export declare const mapboxModule: import("../../..").BrowserModuleDefinition;
export {};
//# sourceMappingURL=mapbox.d.ts.map